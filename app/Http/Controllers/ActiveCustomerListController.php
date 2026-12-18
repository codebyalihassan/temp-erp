<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActiveCustomerListController extends Controller
{
    public function index(Request $request)
    {
        $agentFilter = $request->input('agent', 'all');
        $months = $this->resolveMonths($request);
        $period = $this->getPeriodRange($months);
        $monthLabels = $period['month_labels'];
        $monthKeys = $period['month_keys'];
        $fromDate = $period['from_date'];
        $toDate = $period['to_date'];

        $agents = $this->getAgents();
        $customers = $this->getActiveCustomers($agentFilter, $months, $monthKeys, $fromDate, $toDate);

        return view('vendor.voyager.active-customer-list.browse', compact(
            'customers',
            'agents',
            'agentFilter',
            'months',
            'monthLabels',
            'monthKeys',
            'fromDate',
            'toDate'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $agentFilter = $request->input('agent', 'all');
        $months = $this->resolveMonths($request);
        $period = $this->getPeriodRange($months);
        $monthKeys = $period['month_keys'];
        $monthLabels = $period['month_labels'];
        $customers = $this->getActiveCustomers($agentFilter, $months, $monthKeys, $period['from_date'], $period['to_date']);
        $filename = 'active-customer-list-' . $months . 'm-excl-current-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($customers, $monthLabels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $header = [
                'Customer ID',
                'Client Name',
                'Sales Person',
                'Company Name',
                'Contact Details',
                'Status of Business',
                'Active Months',
            ];
            foreach ($monthLabels as $label) {
                $header[] = $label;
            }
            $header[] = 'Invoice Total';
            fputcsv($out, $header);

            foreach ($customers as $row) {
                $line = [
                    $row['id'],
                    $row['client_name'],
                    $row['agent_name'],
                    $row['company_name'],
                    $row['contact_details'],
                    $row['business_status'],
                    $row['active_months_label'],
                ];
                foreach ($row['month_activity'] as $activity) {
                    $line[] = $activity['has_business'] ? 'Yes' : 'No';
                }
                $line[] = $row['period_invoice_total'];
                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveMonths(Request $request): int
    {
        $months = (int) $request->input('months', 3);

        return in_array($months, [2, 3], true) ? $months : 3;
    }

    private function getAgents(): Collection
    {
        return User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['active_agents', 'sales', 'usa-sale-agent']);
        })->whereDoesntHave('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->orderBy('name')->get();
    }

    private function getPeriodRange(int $months): array
    {
        $labels = [];
        $keys = [];

        for ($i = $months; $i >= 1; $i--) {
            $date = Carbon::now()->subMonths($i);
            $labels[] = $date->format('M Y');
            $keys[] = $date->format('Y-m');
        }

        return [
            'from_date' => Carbon::now()->subMonths($months)->startOfMonth()->format('Y-m-d'),
            'to_date' => Carbon::now()->subMonth()->endOfMonth()->format('Y-m-d'),
            'month_labels' => $labels,
            'month_keys' => $keys,
        ];
    }

    private function invoiceBaseQuery()
    {
        return Invoice::query()
            ->whereNull('deleted_at')
            ->where('status', 2)
            ->where('invoice_type', 0);
    }

    private function getActiveCustomers(string $agentFilter, int $periodMonths, array $monthKeys, string $fromDate, string $toDate): Collection
    {
        $invoiceCustomerIds = $this->invoiceBaseQuery()
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->distinct()
            ->pluck('customer_id')
            ->filter()
            ->values()
            ->all();

        if (empty($invoiceCustomerIds)) {
            return collect();
        }

        $query = Customer::query()
            ->with(['representative_name:id,name', 'dynamicStatus:id,title'])
            ->where('status_active', 1)
            ->whereIn('id', $invoiceCustomerIds);

        $this->excludeEcommerceCustomers($query);

        if ($agentFilter !== 'all') {
            $query->where('sale_representative', $agentFilter);
        }

        $customers = $query->get();
        $customerIds = $customers->pluck('id')->all();

        $monthlyInvoices = $this->invoiceBaseQuery()
            ->whereIn('customer_id', $customerIds)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->select(
                'customer_id',
                DB::raw("DATE_FORMAT(date, '%Y-%m') as inv_month"),
                DB::raw('COUNT(*) as inv_count'),
                DB::raw('SUM(total) as inv_total')
            )
            ->groupBy('customer_id', 'inv_month')
            ->get()
            ->groupBy('customer_id');

        $invoiceTotals = $this->invoiceBaseQuery()
            ->whereIn('customer_id', $customerIds)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->groupBy('customer_id')
            ->select('customer_id', DB::raw('SUM(total) as period_invoice_total'))
            ->pluck('period_invoice_total', 'customer_id');

        $rows = $customers->map(function ($customer) use ($monthKeys, $monthlyInvoices, $invoiceTotals, $periodMonths) {
            $contactParts = array_filter([
                $customer->phone_no,
                $customer->email,
                $customer->complete_address,
            ]);

            $customerMonths = ($monthlyInvoices[$customer->id] ?? collect())->keyBy('inv_month');
            $monthActivity = [];
            $activeMonthCount = 0;

            foreach ($monthKeys as $monthKey) {
                $hasBusiness = isset($customerMonths[$monthKey]);
                if ($hasBusiness) {
                    $activeMonthCount++;
                }

                $monthActivity[] = [
                    'month_key' => $monthKey,
                    'has_business' => $hasBusiness,
                    'invoice_count' => $hasBusiness ? (int) $customerMonths[$monthKey]->inv_count : 0,
                    'invoice_total' => $hasBusiness ? round((float) $customerMonths[$monthKey]->inv_total, 2) : 0,
                ];
            }

            $activeMonthsLabel = $activeMonthCount . ' of ' . $periodMonths . ' months';

            return [
                'id' => $customer->id,
                'client_name' => trim($customer->name . ' ' . ($customer->last_name ?? '')),
                'agent_name' => $customer->representative_name->name ?? 'N/A',
                'company_name' => $customer->company_name ?? 'N/A',
                'contact_details' => implode(' | ', $contactParts) ?: 'N/A',
                'business_status' => $customer->dynamicStatus->title ?? $activeMonthsLabel,
                'active_months_count' => $activeMonthCount,
                'active_months_label' => $activeMonthsLabel,
                'month_activity' => $monthActivity,
                'period_invoice_total' => round((float) ($invoiceTotals[$customer->id] ?? 0), 2),
            ];
        });

        return $rows->sort(function ($a, $b) {
            $agentCompare = strcasecmp($a['agent_name'], $b['agent_name']);
            if ($agentCompare !== 0) {
                return $agentCompare;
            }

            return strcasecmp($a['company_name'], $b['company_name']);
        })->values();
    }

    private function excludeEcommerceCustomers($query): void
    {
        $ecommerceUserIds = User::whereHas('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck('id')->toArray();

        if (!empty($ecommerceUserIds)) {
            $query->where(function ($q) use ($ecommerceUserIds) {
                $q->whereNull('sale_representative')
                    ->orWhereNotIn('sale_representative', $ecommerceUserIds);
            });
        }

        $query->where(function ($q) {
            $q->where(function ($q2) {
                $q2->whereNull('zoho_lead_source')
                    ->orWhere('zoho_lead_source', '!=', 'Ecommerce');
            })->where(function ($q3) {
                $q3->whereNull('zoho_tags')
                    ->orWhere(function ($q4) {
                        $q4->where('zoho_tags', 'not like', '%e-commerce%')
                            ->where('zoho_tags', 'not like', '%"e-commerce"%');
                    });
            });
        });
    }
}
