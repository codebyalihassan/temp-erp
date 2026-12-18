<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrderLatestDetails;
use App\Services\ChinaAiMylarPricingService;
use App\Services\EcomSaleRepHistory;
use App\Services\SaleAiPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FirstTimeQuotationReportController extends Controller
{
    private const MONTH_LABELS = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];

    private const STATUS_LABELS = [
        -3 => 'Soft Edited',
        0 => 'Created',
        1 => 'Processing',
        2 => 'Pending Manager',
        3 => 'Pending CEO',
        4 => 'Quote Created',
        5 => 'Estimate',
        6 => 'Cancel',
    ];

    private const PRODUCTION_STATUS = 3;

    public function index(Request $request)
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $month = $this->resolveMonth($request->input('month'));
        $year = $this->resolveYear($request->input('year'));
        $groupBy = $this->resolveGroupBy($request->input('group_by'));
        $includeAi = $this->resolveIncludeAi($request->input('ai_price'));
        $report = $this->buildReport($month, $year, $groupBy, $includeAi);

        return view('vendor.voyager.first-time-quotation-report.browse', compact(
            'report',
            'month',
            'year',
            'groupBy',
            'includeAi'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $month = $this->resolveMonth($request->input('month'));
        $year = $this->resolveYear($request->input('year'));
        $groupBy = $this->resolveGroupBy($request->input('group_by'));
        $includeAi = $this->resolveIncludeAi($request->input('ai_price'));
        $report = $this->buildReport($month, $year, $groupBy, $includeAi);
        $slug = strtolower(self::MONTH_LABELS[$month] ?? 'september');
        $filename = "first-time-quotations-{$slug}-{$year}-" . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Quote Number',
                'Customer',
                'Company',
                'Customer Created',
                'Agent',
                'Quote Date',
                'Quote $',
                'Invoice No',
                'Invoice $',
                'Paid Invoice $',
            ]);

            foreach ($report['groups'] as $group) {
                foreach ($group['rows'] as $row) {
                    $hasInvoice = !empty($row['invoice_nos']) || (float) ($row['invoice_total'] ?? 0) > 0;
                    $quoteAmount = round((float) ($row['quotation_amount'] ?? 0), 2);
                    $invoiceAmount = $hasInvoice ? round((float) ($row['invoice_total'] ?? 0), 2) : 0.0;
                    $paidAmount = round((float) ($row['paid_invoice_value'] ?? 0), 2);
                    $company = trim((string) ($row['company_name'] ?? ''));
                    if ($company === '' || strtoupper($company) === 'N/A') {
                        $company = '';
                    }

                    fputcsv($out, [
                        $row['job_number'],
                        $row['customer_name'],
                        $company,
                        $row['customer_created_at'] ?? 'N/A',
                        $row['agent_name'],
                        $row['quote_date'] ?? 'N/A',
                        $quoteAmount,
                        $hasInvoice ? ($row['invoice_nos'] ?? '') : '',
                        $hasInvoice ? $invoiceAmount : '',
                        $paidAmount > 0 ? $paidAmount : '',
                    ]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveGroupBy($groupByInput): string
    {
        $value = strtolower(trim((string) $groupByInput));

        return in_array($value, ['customer', 'sale_rep', 'agent'], true)
            ? ($value === 'agent' ? 'sale_rep' : $value)
            : 'sale_rep';
    }

    private function resolveMonth($monthInput): int
    {
        if (is_numeric($monthInput)) {
            $m = (int) $monthInput;
            if ($m >= 1 && $m <= 12) {
                return $m;
            }
        }

        $slug = strtolower(trim((string) $monthInput));
        foreach (self::MONTH_LABELS as $num => $name) {
            if ($slug === strtolower($name) || $slug === strtolower(substr($name, 0, 3))) {
                return $num;
            }
        }

        return 9; // September default
    }

    private function resolveYear($yearInput): int
    {
        $y = is_numeric($yearInput) ? (int) $yearInput : 0;
        if ($y >= 2020 && $y <= 2100) {
            return $y;
        }

        return (int) date('Y');
    }

    /**
     * ai_price=1 → load China/Sale AI (slow). Default / ai_price=0 → fast, no AI calls.
     */
    private function resolveIncludeAi($aiPriceInput): bool
    {
        $value = strtolower(trim((string) $aiPriceInput));

        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    private function buildReport(int $month, int $year, string $groupBy = 'sale_rep', bool $includeAi = false): array
    {
        $monthStart = sprintf('%04d-%02d-01 00:00:00', $year, $month);
        $monthEnd = date('Y-m-d H:i:s', strtotime($monthStart . ' +1 month'));
        $periodLabel = (self::MONTH_LABELS[$month] ?? 'September') . ' ' . $year;

        $empty = [
            'period_label' => $periodLabel,
            'month_start' => $monthStart,
            'month_end' => $monthEnd,
            'group_by' => $groupBy,
            'group_by_label' => $groupBy === 'customer' ? 'Customer' : 'Sale Rep',
            'include_ai' => $includeAi,
            'total_quotations' => 0,
            'total_amount' => 0.0,
            'aov' => 0.0,
            'converted_count' => 0,
            'conversion_rate' => 0.0,
            'paid_invoice_count' => 0,
            'paid_invoice_value' => 0.0,
            'production_count' => 0,
            'production_value' => 0.0,
            'total_china_ai_cost' => 0.0,
            'total_sale_ai_cost' => 0.0,
            'total_sale_price' => 0.0,
            'rows' => [],
            'groups' => [],
        ];

        $ecomRepIds = app(EcomSaleRepHistory::class)->idsActiveDuring($monthStart, $monthEnd);
        if (empty($ecomRepIds)) {
            return $empty;
        }

        // All quotes in period for customers also created in the same period (e-comm reps)
        $quotes = DB::table('us_customer_order_latests as q')
            ->join('customers as c', 'c.id', '=', 'q.customer_id')
            ->leftJoin('users as u', 'u.id', '=', 'q.sale_representative_id')
            ->where('q.created_at', '>=', $monthStart)
            ->where('q.created_at', '<', $monthEnd)
            ->whereIn('q.sale_representative_id', $ecomRepIds)
            ->where('c.created_at', '>=', $monthStart)
            ->where('c.created_at', '<', $monthEnd)
            ->where(function ($q) {
                $q->whereNull('c.deleted_at');
            })
            ->orderBy('q.created_at')
            ->orderBy('q.id')
            ->select([
                'q.id',
                'q.ref_order_id',
                'q.customer_id',
                'q.sale_representative_id',
                'q.status_order',
                DB::raw('q.created_at as quote_created_at'),
                'q.job_date',
                DB::raw('c.name as customer_first_name'),
                DB::raw('c.last_name as customer_last_name'),
                DB::raw('c.company_name as company_name'),
                DB::raw('c.created_at as customer_created_at'),
                DB::raw('u.name as agent_name'),
            ])
            ->get();

        if ($quotes->isEmpty()) {
            return $empty;
        }

        $quoteIds = $quotes->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();

        // Reliable lookup — avoids join alias / soft-delete quirks on created_at
        $customerIds = $quotes->pluck('customer_id')->filter()->unique()->values()->all();
        $customerCreatedById = [];
        if (!empty($customerIds)) {
            $customerCreatedById = DB::table('customers')
                ->whereIn('id', $customerIds)
                ->pluck('created_at', 'id')
                ->all();
        }

        $projectsByQuote = $this->projectsByQuoteIds($quoteIds, $includeAi);
        $conversionByQuote = $this->conversionStatsByQuoteIds($quoteIds, $monthStart, $monthEnd);

        $rows = [];
        $totalAmount = 0.0;
        $convertedCount = 0;
        $paidInvoiceCount = 0;
        $paidInvoiceValue = 0.0;
        $productionCount = 0;
        $productionValue = 0.0;
        $totalChinaAi = 0.0;
        $totalSaleAi = 0.0;
        $totalSalePrice = 0.0;

        foreach ($quotes as $quote) {
            $quoteId = (int) $quote->id;
            $projects = $projectsByQuote[$quoteId] ?? [];
            $amount = 0.0;
            $chinaAiSum = 0.0;
            $saleAiSum = 0.0;
            $salePriceSum = 0.0;
            foreach ($projects as $project) {
                $amount += (float) ($project['sale_price'] ?? 0);
                $chinaAiSum += (float) ($project['china_ai_cost'] ?? 0);
                $saleAiSum += (float) ($project['sale_ai_cost'] ?? 0);
                $salePriceSum += (float) ($project['sale_price'] ?? 0);
            }
            $amount = round($amount, 2);
            $totalAmount += $amount;
            $totalChinaAi += $chinaAiSum;
            $totalSaleAi += $saleAiSum;
            $totalSalePrice += $salePriceSum;

            $conv = $conversionByQuote[$quoteId] ?? [
                'paid_invoice_count' => 0,
                'paid_invoice_value' => 0.0,
                'invoice_nos' => '',
                'invoice_total' => 0.0,
                'production_count' => 0,
                'production_value' => 0.0,
                'converted' => false,
            ];

            if ($conv['converted']) {
                $convertedCount++;
            }
            $paidInvoiceCount += (int) $conv['paid_invoice_count'];
            $paidInvoiceValue += (float) $conv['paid_invoice_value'];
            $productionCount += (int) $conv['production_count'];
            $productionValue += (float) $conv['production_value'];

            $customerName = trim(($quote->customer_first_name ?? '') . ' ' . ($quote->customer_last_name ?? ''));
            if ($customerName === '') {
                $customerName = 'N/A';
            }

            $statusOrder = (int) ($quote->status_order ?? 0);
            $jobNumber = $quote->ref_order_id ? (string) $quote->ref_order_id : (string) $quoteId;

            $cid = $quote->customer_id ? (int) $quote->customer_id : null;
            $rawCustomerCreated = $cid
                ? ($customerCreatedById[$cid] ?? $customerCreatedById[(string) $cid] ?? $quote->customer_created_at ?? null)
                : ($quote->customer_created_at ?? null);
            $customerCreatedLabel = 'N/A';
            if (!empty($rawCustomerCreated) && $rawCustomerCreated !== '0000-00-00 00:00:00') {
                $ts = strtotime((string) $rawCustomerCreated);
                if ($ts) {
                    $customerCreatedLabel = date('Y-m-d H:i', $ts);
                }
            }

            $quoteCreatedRaw = $quote->quote_created_at ?? $quote->created_at ?? null;

            $rows[] = [
                'quote_id' => $quoteId,
                'job_number' => $jobNumber,
                'customer_id' => $cid,
                'customer_name' => $customerName,
                'company_name' => $quote->company_name ?: 'N/A',
                'customer_created_at' => $customerCreatedLabel,
                'sale_representative_id' => $quote->sale_representative_id
                    ? (int) $quote->sale_representative_id
                    : null,
                'agent_name' => $quote->agent_name ?: 'N/A',
                'quote_date' => $quoteCreatedRaw
                    ? date('Y-m-d H:i', strtotime($quoteCreatedRaw))
                    : 'N/A',
                'status_order' => $statusOrder,
                'status_label' => self::STATUS_LABELS[$statusOrder] ?? ('Status ' . $statusOrder),
                'quotation_amount' => $amount,
                'china_ai_cost' => round($chinaAiSum, 2),
                'sale_ai_cost' => round($saleAiSum, 2),
                'sale_price' => round($salePriceSum, 2),
                'projects' => $projects,
                'converted' => (bool) $conv['converted'],
                'paid_invoice_count' => (int) $conv['paid_invoice_count'],
                'paid_invoice_value' => round((float) $conv['paid_invoice_value'], 2),
                'invoice_nos' => (string) ($conv['invoice_nos'] ?? ''),
                'invoice_total' => round((float) ($conv['invoice_total'] ?? 0), 2),
                'production_count' => (int) $conv['production_count'],
                'production_value' => round((float) $conv['production_value'], 2),
                'calculate_price_url' => url(
                    'admin/us-customer-order-latests/calculate_price/web/' . $quoteId . '/edit'
                ),
            ];
        }

        $count = count($rows);
        $totalAmount = round($totalAmount, 2);
        $paidInvoiceValue = round($paidInvoiceValue, 2);
        $productionValue = round($productionValue, 2);
        $groups = $this->groupRows($rows, $groupBy);

        return [
            'period_label' => $periodLabel,
            'month_start' => $monthStart,
            'month_end' => $monthEnd,
            'group_by' => $groupBy,
            'group_by_label' => $groupBy === 'customer' ? 'Customer' : 'Sale Rep',
            'include_ai' => $includeAi,
            'total_quotations' => $count,
            'total_amount' => $totalAmount,
            'aov' => $count > 0 ? round($totalAmount / $count, 2) : 0.0,
            'converted_count' => $convertedCount,
            'conversion_rate' => $count > 0 ? round(($convertedCount / $count) * 100, 2) : 0.0,
            'paid_invoice_count' => $paidInvoiceCount,
            'paid_invoice_value' => $paidInvoiceValue,
            'production_count' => $productionCount,
            'production_value' => $productionValue,
            'total_china_ai_cost' => round($totalChinaAi, 2),
            'total_sale_ai_cost' => round($totalSaleAi, 2),
            'total_sale_price' => round($totalSalePrice, 2),
            'rows' => $rows,
            'groups' => $groups,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function groupRows(array $rows, string $groupBy): array
    {
        $buckets = [];

        foreach ($rows as $row) {
            if ($groupBy === 'customer') {
                $key = (string) ($row['customer_id'] ?? 'none');
                $label = trim(($row['company_name'] ?? 'N/A') . ' — ' . ($row['customer_name'] ?? 'N/A'));
            } else {
                $key = (string) ($row['sale_representative_id'] ?? 'none');
                $label = $row['agent_name'] ?: 'N/A';
            }

            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'count' => 0,
                    'total_amount' => 0.0,
                    'aov' => 0.0,
                    'converted_count' => 0,
                    'paid_invoice_count' => 0,
                    'paid_invoice_value' => 0.0,
                    'production_count' => 0,
                    'production_value' => 0.0,
                    'rows' => [],
                ];
            }

            $buckets[$key]['rows'][] = $row;
            $buckets[$key]['count']++;
            $buckets[$key]['total_amount'] += (float) $row['quotation_amount'];
            if (!empty($row['converted'])) {
                $buckets[$key]['converted_count']++;
            }
            $buckets[$key]['paid_invoice_count'] += (int) ($row['paid_invoice_count'] ?? 0);
            $buckets[$key]['paid_invoice_value'] += (float) ($row['paid_invoice_value'] ?? 0);
            $buckets[$key]['production_count'] += (int) ($row['production_count'] ?? 0);
            $buckets[$key]['production_value'] += (float) ($row['production_value'] ?? 0);
        }

        foreach ($buckets as &$bucket) {
            $bucket['total_amount'] = round($bucket['total_amount'], 2);
            $bucket['paid_invoice_value'] = round($bucket['paid_invoice_value'], 2);
            $bucket['production_value'] = round($bucket['production_value'], 2);
            $bucket['aov'] = $bucket['count'] > 0
                ? round($bucket['total_amount'] / $bucket['count'], 2)
                : 0.0;
        }
        unset($bucket);

        uasort($buckets, function ($a, $b) {
            if ($a['count'] === $b['count']) {
                return $b['total_amount'] <=> $a['total_amount'];
            }

            return $b['count'] <=> $a['count'];
        });

        return array_values($buckets);
    }

    /**
     * Project-wise costs per quote (selected tier).
     * When $includeAi is false (default / ai_price=0): only sale price — no China/Sale AI API.
     *
     * @param  int[]  $quoteIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function projectsByQuoteIds(array $quoteIds, bool $includeAi = false): array
    {
        if (empty($quoteIds)) {
            return [];
        }

        $chinaService = $includeAi ? app(ChinaAiMylarPricingService::class) : null;
        $saleAiService = $includeAi ? app(SaleAiPricingService::class) : null;

        $query = UsCustomerOrderLatestDetails::query()
            ->whereIn('us_customer_order_id', $quoteIds)
            ->orderBy('order_no')
            ->orderBy('id');

        if ($includeAi) {
            $query->with([
                'main',
                'material',
                'usOrderdelImg',
                'shipmentService',
                'category_type',
                'all_finishing.finish_name.attribute',
            ]);
        }

        $details = $query->get();

        $byQuote = [];
        foreach ($details as $detail) {
            $quoteId = (int) $detail->us_customer_order_id;
            $tier = $this->quoteDetailTier($detail->selected_tier ?? null);
            $qty = (float) $detail->kitTierQty($tier);
            $salePrice = round((float) ($detail->{'final_price' . $tier} ?? $detail->final_price1 ?? 0), 2);

            $saleAiUnit = 0.0;
            $saleAiCost = 0.0;
            $detailType = (int) ($detail->type ?? 0);
            $showChinaAi = $includeAi && $detailType === 2;
            $chinaUnit = 0.0;
            $chinaTotal = 0.0;

            if ($includeAi && $saleAiService) {
                try {
                    $saleAi = $saleAiService->suggestionForDetailTier($detail, $tier);
                    if ($saleAi) {
                        $saleAiUnit = (float) $saleAi['unit'];
                        $saleAiCost = (float) $saleAi['total'];
                    }
                } catch (\Throwable $e) {
                    // leave 0
                }
            }

            if ($showChinaAi && $chinaService) {
                try {
                    $china = $chinaService->finalUnitCostForDetailTier($detail, $tier);
                    if ($china) {
                        $chinaUnit = (float) $china['final_unit_cost'];
                        $chinaTotal = (float) ($china['total_price'] ?? round($chinaUnit * max($qty, 0), 2));
                    }
                } catch (\Throwable $e) {
                    // leave 0
                }
            }

            $projectName = trim((string) ($detail->job_name ?: $detail->query_project_name ?: ''));
            if ($projectName === '') {
                $projectName = 'Project #' . $detail->id;
            }

            $byQuote[$quoteId][] = [
                'detail_id' => (int) $detail->id,
                'project_name' => $projectName,
                'tier' => $tier,
                'qty' => $qty,
                'detail_type' => $detailType,
                'show_china_ai' => $showChinaAi,
                'china_ai_cost' => $showChinaAi ? round($chinaTotal, 2) : null,
                'china_ai_unit' => $showChinaAi ? round($chinaUnit, 4) : null,
                'sale_ai_cost' => $saleAiCost,
                'sale_ai_unit' => round($saleAiUnit, 4),
                'sale_price' => $salePrice,
                'sale_unit_price' => round((float) ($detail->{'final_unit_price' . $tier}
                    ?? $detail->{'unit_cost' . $tier}
                    ?? 0), 4),
            ];
        }

        return $byQuote;
    }

    /**
     * Conversion against each query (invoices.po_num = quote id):
     * - Only invoices dated/created in the selected month (same scope as ecom month sale)
     * - Paid: payment on linked invoices (capped / fully-paid = invoice total)
     * - Production: new_status=3 — line_total preferred; invoice total only once;
     *   production $ skipped when that invoice is already in Paid (no Paid+Prod double)
     *
     * @param  int[]  $quoteIds
     * @return array<int, array<string, mixed>>
     */
    private function conversionStatsByQuoteIds(array $quoteIds, string $monthStart, string $monthEnd): array
    {
        $stats = [];
        foreach ($quoteIds as $quoteId) {
            $stats[(int) $quoteId] = [
                'paid_invoice_count' => 0,
                'paid_invoice_value' => 0.0,
                'invoice_nos' => '',
                'invoice_total' => 0.0,
                'invoice_no_list' => [],
                'production_count' => 0,
                'production_value' => 0.0,
                'converted' => false,
            ];
        }

        if (empty($quoteIds)) {
            return $stats;
        }

        $poKeys = array_map('strval', $quoteIds);
        $paidInvoiceIds = []; // invoice ids already counted in Paid $

        $invoicesQuery = DB::table('invoices')
            ->whereIn('po_num', $poKeys)
            ->whereNull('deleted_at')
            ->where(function ($q) {
                // Not cancelled / deleted
                $q->whereNull('delete_status')
                    ->orWhere('delete_status', 0)
                    ->orWhere('delete_status', '');
            })
            // status 1 = cancelled (InvoiceController cancel flow)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 1);
            })
            ->where(function ($q) {
                $q->whereNull('invoice_type')->orWhere('invoice_type', 0);
            })
            // Same month only: invoice date OR created_at in period
            ->where(function ($q) use ($monthStart, $monthEnd) {
                $q->where(function ($q2) use ($monthStart, $monthEnd) {
                    $q2->where('date', '>=', $monthStart)->where('date', '<', $monthEnd);
                })->orWhere(function ($q3) use ($monthStart, $monthEnd) {
                    $q3->where('created_at', '>=', $monthStart)->where('created_at', '<', $monthEnd);
                });
            });

        if (\Illuminate\Support\Facades\Schema::hasColumn('invoices', 'manual_cancel_tag')) {
            $invoicesQuery->where(function ($q) {
                $q->whereNull('manual_cancel_tag')
                    ->orWhere('manual_cancel_tag', 0)
                    ->orWhere('manual_cancel_tag', '');
            });
        }

        $invoices = $invoicesQuery
            ->orderBy('id')
            ->get(['id', 'po_num', 'total', 'payment_status', 'date']);

        // Unique by invoice id — never count same invoice twice
        $uniqueInvoices = [];
        foreach ($invoices as $invoice) {
            $uniqueInvoices[(int) $invoice->id] = $invoice;
        }

        $invoiceIds = array_keys($uniqueInvoices);

        $paidByInvoice = [];
        if (!empty($invoiceIds)) {
            $paidByInvoice = DB::table('us_customer_account_payment_status_detail')
                ->whereIn('invoice_id', $invoiceIds)
                ->whereNull('deleted_at')
                ->groupBy('invoice_id')
                ->select('invoice_id', DB::raw('COALESCE(SUM(amount),0) as paid_amount'))
                ->pluck('paid_amount', 'invoice_id')
                ->all();
        }

        foreach ($uniqueInvoices as $invoiceId => $invoice) {
            $quoteId = (int) $invoice->po_num;
            if (!isset($stats[$quoteId])) {
                continue;
            }

            $invoiceTotal = (float) ($invoice->total ?? 0);
            $stats[$quoteId]['invoice_total'] += $invoiceTotal;
            $stats[$quoteId]['invoice_no_list'][] = $this->invoiceRefLabel($invoice);

            $paymentStatus = (int) ($invoice->payment_status ?? 0);
            $paidFromLedger = (float) ($paidByInvoice[$invoiceId] ?? $paidByInvoice[(string) $invoiceId] ?? 0);

            // Fully paid → invoice total; else ledger capped at invoice total (no 2x ledger)
            if ($paymentStatus === 2) {
                $paid = $invoiceTotal > 0 ? $invoiceTotal : max(0.0, $paidFromLedger);
            } elseif ($paidFromLedger > 0) {
                $paid = $invoiceTotal > 0 ? min($paidFromLedger, $invoiceTotal) : $paidFromLedger;
            } else {
                $paid = 0.0;
            }

            if ($paid > 0) {
                $stats[$quoteId]['paid_invoice_count']++;
                $stats[$quoteId]['paid_invoice_value'] += $paid;
                $stats[$quoteId]['converted'] = true;
                $paidInvoiceIds[$invoiceId] = true;
            }
        }

        // Production: prefer detail line_total; fall back to invoice total at most once per invoice.
        // If invoice already in Paid $, do not add production $ (avoids Paid+Production double).
        // Skip cancelled invoices (status=1 / delete_status / manual_cancel_tag / soft-delete).
        $productionRows = DB::table('us_customer_order as o')
            ->leftJoin('invoices as i', function ($join) {
                $join->on('i.id', '=', 'o.inv_no');
                $this->applyNotCancelledInvoiceJoin($join, 'i');
            })
            ->leftJoin('invoice_details as d', 'd.id', '=', 'o.invoice_detail_id')
            ->leftJoin('invoices as i2', function ($join) {
                $join->on('i2.id', '=', 'd.invoice_id');
                $this->applyNotCancelledInvoiceJoin($join, 'i2');
            })
            ->where('o.new_status', self::PRODUCTION_STATUS)
            ->whereNull('o.deleted_at')
            ->where(function ($q) use ($poKeys) {
                $q->whereIn('i.po_num', $poKeys)
                    ->orWhereIn('i2.po_num', $poKeys);
            })
            ->select([
                'o.id as order_id',
                DB::raw('COALESCE(i.po_num, i2.po_num) as po_num'),
                DB::raw('COALESCE(i.id, i2.id) as invoice_id'),
                DB::raw('COALESCE(d.line_total, 0) as line_total'),
                DB::raw('COALESCE(i.total, i2.total, 0) as invoice_total'),
            ])
            ->get();

        $seenOrders = [];
        $invoiceTotalUsedInProd = [];

        foreach ($productionRows as $row) {
            $orderId = (int) $row->order_id;
            if (isset($seenOrders[$orderId])) {
                continue;
            }
            $seenOrders[$orderId] = true;

            $quoteId = (int) $row->po_num;
            if (!isset($stats[$quoteId])) {
                continue;
            }

            $invoiceId = (int) ($row->invoice_id ?? 0);
            // Same month only — production must be on an invoice dated/created in period
            if ($invoiceId <= 0 || !isset($uniqueInvoices[$invoiceId])) {
                continue;
            }

            $stats[$quoteId]['production_count']++;
            $stats[$quoteId]['converted'] = true;

            $lineTotal = (float) ($row->line_total ?? 0);
            $invTotal = (float) ($row->invoice_total ?? 0);

            // Already counted as paid → skip $ (count still recorded above)
            if ($invoiceId > 0 && isset($paidInvoiceIds[$invoiceId])) {
                continue;
            }

            if ($lineTotal > 0) {
                $stats[$quoteId]['production_value'] += $lineTotal;
                continue;
            }

            // Full invoice total fallback — only once per invoice
            if ($invoiceId > 0) {
                if (isset($invoiceTotalUsedInProd[$invoiceId])) {
                    continue;
                }
                $invoiceTotalUsedInProd[$invoiceId] = true;
            }

            if ($invTotal > 0) {
                $stats[$quoteId]['production_value'] += $invTotal;
            }
        }

        foreach ($stats as $quoteId => $row) {
            $nos = array_values(array_unique($row['invoice_no_list'] ?? []));
            sort($nos, SORT_STRING);
            $stats[$quoteId]['invoice_nos'] = implode(', ', $nos);
            unset($stats[$quoteId]['invoice_no_list']);
            $stats[$quoteId]['invoice_total'] = round((float) $row['invoice_total'], 2);
            $stats[$quoteId]['paid_invoice_value'] = round((float) $row['paid_invoice_value'], 2);
            $stats[$quoteId]['production_value'] = round((float) $row['production_value'], 2);
        }

        return $stats;
    }

    /**
     * Same display as Invoice::getinvRefAttribute — e.g. 0123-2026-09
     */
    private function invoiceRefLabel($invoice): string
    {
        $id = (int) ($invoice->id ?? 0);
        $dateRaw = $invoice->date ?? null;
        $ts = $dateRaw ? strtotime((string) $dateRaw) : false;
        $ym = $ts ? date('-Y-m', $ts) : '';

        return sprintf('%04d', $id) . $ym;
    }

    /**
     * Join-time filters so cancelled invoices do not match (status=1 / delete_status / manual_cancel / soft-delete).
     */
    private function applyNotCancelledInvoiceJoin($join, string $alias): void
    {
        $join->whereNull($alias . '.deleted_at')
            ->where(function ($q) use ($alias) {
                $q->whereNull($alias . '.delete_status')
                    ->orWhere($alias . '.delete_status', 0)
                    ->orWhere($alias . '.delete_status', '');
            })
            ->where(function ($q) use ($alias) {
                $q->whereNull($alias . '.status')
                    ->orWhere($alias . '.status', '!=', 1);
            });

        if (\Illuminate\Support\Facades\Schema::hasColumn('invoices', 'manual_cancel_tag')) {
            $join->where(function ($q) use ($alias) {
                $q->whereNull($alias . '.manual_cancel_tag')
                    ->orWhere($alias . '.manual_cancel_tag', 0)
                    ->orWhere($alias . '.manual_cancel_tag', '');
            });
        }
    }

    private function quoteDetailTier($selectedTier): int
    {
        $tier = 1;
        if (!empty($selectedTier)) {
            $selected = is_array($selectedTier)
                ? $selectedTier
                : (json_decode($selectedTier, true) ?: []);
            if (!empty($selected[0])) {
                $tier = (int) $selected[0];
            }
        }

        return max(1, min(3, $tier));
    }
}
