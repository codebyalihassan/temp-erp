<?php

namespace App\Http\Controllers;

use App\InvoicePaymentHead;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CanadaShowReportController extends Controller
{
    public function index(Request $request)
    {
        $agentFilter = $request->input('agent', 'all');
        $agents = $this->getAgents();
        $report = $this->buildReport($agentFilter);

        return view('vendor.voyager.canada-show-report.browse', compact(
            'report',
            'agents',
            'agentFilter'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $agentFilter = $request->input('agent', 'all');
        $report = $this->buildReport($agentFilter);
        $filename = 'canadian-customers-report-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Customer ID',
                'Client Name',
                'Company Name',
                'Email',
                'Phone',
                'Country',
                'Agent Name',
                'Total Business',
            ]);

            foreach ($report['rows'] as $row) {
                fputcsv($out, [
                    $row['customer_id'],
                    $row['client_name'],
                    $row['company_name'],
                    $row['email'],
                    $row['phone'],
                    $row['country_name'],
                    $row['agent_name'],
                    $row['total_business'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function getAgents(): Collection
    {
        return User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['active_agents', 'sales', 'usa-sale-agent']);
        })->whereDoesntHave('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->orderBy('name')->get();
    }

    private function buildReport(string $agentFilter): array
    {
        $query = Customer::query()
            ->with(['representative_name:id,name', 'country:id,country'])
            ->where(function ($q) {
                $q->where('country_id', 3)
                    ->orWhereHas('country', function ($countryQuery) {
                        $countryQuery->where('country', 'like', '%canada%');
                    });
            });

        $this->excludeEcommerceCustomers($query);

        if ($agentFilter !== 'all') {
            $query->where('sale_representative', $agentFilter);
        }

        $customers = $query->orderBy('company_name')->get();
        $customerIds = $customers->pluck('id')->all();

        $businessByCustomer = [];
        if (!empty($customerIds)) {
            $businessByCustomer = InvoicePaymentHead::query()
                ->whereNull('deleted_at')
                ->whereIn('customer_id', $customerIds)
                ->groupBy('customer_id')
                ->select('customer_id', DB::raw('SUM(total_amount) as total_business'))
                ->pluck('total_business', 'customer_id')
                ->all();
        }

        $rows = $customers->map(function ($customer) use ($businessByCustomer) {
            $contactParts = array_filter([
                $customer->phone_no,
                $customer->email,
            ]);

            return [
                'customer_id' => $customer->id,
                'client_name' => trim($customer->name . ' ' . ($customer->last_name ?? '')) ?: 'N/A',
                'company_name' => $customer->company_name ?? 'N/A',
                'email' => $customer->email ?? 'N/A',
                'phone' => $customer->phone_no ?? $customer->mobile ?? 'N/A',
                'contact_details' => implode(' | ', $contactParts) ?: 'N/A',
                'country_name' => optional($customer->country)->country ?? 'Canada',
                'agent_name' => optional($customer->representative_name)->name ?? 'N/A',
                'total_business' => round((float) ($businessByCustomer[$customer->id] ?? 0), 2),
            ];
        });

        $totalBusiness = round(array_sum($businessByCustomer), 2);

        return [
            'total_customers' => $customers->count(),
            'customers_with_business' => $rows->filter(function ($row) {
                return $row['total_business'] > 0;
            })->count(),
            'total_business' => $totalBusiness,
            'rows' => $rows,
        ];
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
