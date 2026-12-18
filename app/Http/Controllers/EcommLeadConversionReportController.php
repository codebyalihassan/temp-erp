<?php

namespace App\Http\Controllers;

use App\Exports\EcommLeadConversionReportExport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EcommLeadConversionReportController extends Controller
{
    private const LEAD_FILE_URL = 'https://erp.print247.us/storage/ecomm-lead.xlsx';
    private const LEAD_FILE_NAME = 'ecomm-lead.xlsx';
    private const PRODUCTION_STATUS = 3;
    private const CANCELLED_STATUS = 50;
    /** Same test customer excluded from get-payments API */
    private const TEST_CUSTOMER_IDS = [1283];
    /** Customers created before the report month = Repeat (fallback only) */
    private const REPORT_MONTH_START = '2025-01-01 00:00:00';
    /** Excel leads start from this year — list/detail support year switcher */
    private const LEAD_START_YEAR = 2025;
    private const REPORT_YEAR = 2026;

    private const MONTH_SLUGS = [
        1 => 'january', 2 => 'february', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'august',
        9 => 'september', 10 => 'october', 11 => 'november', 12 => 'december',
    ];

    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
    ];

    public function index(Request $request)
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $year = $this->resolveReportYear($request->input('year'));

        // No month = 1 summary table (Jan–Dec) with View button
        if (!$request->filled('month')) {
            $yearMonths = $this->buildYearMonthOverview($year, null);
            return view('vendor.voyager.ecomm-lead-conversion-report.list', [
                'yearMonths' => $yearMonths,
                'year' => $year,
                'availableYears' => $this->availableReportYears(),
            ]);
        }

        $filter = $request->input('filter', 'converted');
        $month = $this->resolveReportMonth($request->input('month'));
        $report = $this->buildReport($filter, $month, $year);

        return view('vendor.voyager.ecomm-lead-conversion-report.browse', compact('report', 'filter', 'month', 'year'));
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $filter = $request->input('filter', 'converted');
        $month = $this->resolveReportMonth($request->input('month'));
        $year = $this->resolveReportYear($request->input('year'));
        $report = $this->buildReport($filter, $month, $year);
        $slug = self::MONTH_SLUGS[$month] ?? 'september';
        $filename = 'ecomm-lead-' . $slug . '-' . $year . '-conversion-report-' . date('Y-m-d-His') . '.xlsx';

        return Excel::download(new EcommLeadConversionReportExport($report), $filename);
    }

    private function resolveReportMonth($monthInput): int
    {
        if (is_numeric($monthInput)) {
            $m = (int) $monthInput;
            if ($m >= 1 && $m <= 12) {
                return $m;
            }
        }
        $slug = strtolower(trim((string) $monthInput));
        foreach (self::MONTH_SLUGS as $num => $name) {
            if ($slug === $name || $slug === self::MONTH_LABELS[$num] || $slug === strtolower(self::MONTH_LABELS[$num])) {
                return $num;
            }
        }
        // Default: September
        return 9;
    }

    /** Years with Excel leads: LEAD_START_YEAR (2025) through current calendar year. */
    private function availableReportYears(): array
    {
        $end = max((int) date('Y'), self::LEAD_START_YEAR);
        $years = [];
        for ($y = self::LEAD_START_YEAR; $y <= $end; $y++) {
            $years[] = $y;
        }
        return $years;
    }

    private function resolveReportYear($yearInput): int
    {
        $years = $this->availableReportYears();
        $y = is_numeric($yearInput) ? (int) $yearInput : 0;
        if (in_array($y, $years, true)) {
            return $y;
        }
        // Default: earliest year that has leads (2025), so 2025 data is visible
        return self::LEAD_START_YEAR;
    }

    private function buildReport(string $filter = 'converted', int $month = 9, ?int $year = null): array
    {
        $year = $year ?: self::LEAD_START_YEAR;
        $monthStart = sprintf('%04d-%02d-01 00:00:00', $year, $month);
        $monthEnd = date('Y-m-d H:i:s', strtotime($monthStart . ' +1 month'));
        $monthStartTs = strtotime($monthStart);
        $monthLabel = (self::MONTH_LABELS[$month] ?? 'Sep') . ' ' . $year;
        $monthSlug = self::MONTH_SLUGS[$month] ?? 'september';

        $leads = $this->loadLeadsForReportMonth($month, $year);
        $customersByEmail = $this->customersByEmail();
        $customersByPhone = $this->customersByPhone();

        $matchedCustomerIds = [];
        $newConvertedCustomerIds = [];
        $matchedEcomCustomerIds = [];
        $rows = [];
        $unsuccessfulRows = [];
        $ecomRepIds = $this->ecommerceSaleRepIds($monthStart, $monthEnd);
        $ecomRepLookup = array_flip($ecomRepIds);

        foreach ($leads as $lead) {
            $customer = $this->matchCustomer($lead, $customersByEmail, $customersByPhone);
            if (!$customer) {
                // Exclude test/dummy leads from unsuccessful list
                if ($this->isTestEmail($lead['email'] ?? '') || $this->isTestPhone($lead['phone'] ?? '')) {
                    continue;
                }
                $unsuccessfulRows[] = array_merge($this->emptyLeadRow($lead), [
                    'sale_rep_name' => '',
                    'is_repeat' => false,
                    'is_unsuccessful' => true,
                    'invoice_count' => 0,
                    'invoice_total' => 0.0,
                    'invoice_nos' => '',
                    'payment_count' => 0,
                    'payment_received' => 0.0,
                    'has_payment' => 'No',
                    'production_order_count' => 0,
                    'production_amount' => 0.0,
                    'production_order_nos' => '',
                ]);
                continue;
            }

            $customerTs = $customer->created_at ? strtotime((string) $customer->created_at) : false;
            // Customer created before selected month = repeat
            $isRepeat = ($customerTs && $monthStartTs && $customerTs < $monthStartTs);

            $matchedCustomerIds[(int) $customer->id] = true;
            $repId = (int) ($customer->sale_representative ?? 0);
            $isEcomRep = $repId > 0 && isset($ecomRepLookup[$repId]);
            if ($isEcomRep) {
                $matchedEcomCustomerIds[(int) $customer->id] = true;
            }
            // Converted = new customer this month under an e-comm sale rep only
            if (!$isRepeat && $isEcomRep) {
                $newConvertedCustomerIds[(int) $customer->id] = true;
            }

            $rows[] = [
                'lead_name' => $lead['full_name'],
                'lead_owner' => $lead['lead_owner'],
                'lead_phone' => $lead['phone'],
                'lead_email' => $lead['email'],
                'lead_source' => $lead['lead_source'],
                'lead_created_time' => $lead['created_time'],
                'customer_id' => (int) $customer->id,
                'customer_name' => trim(($customer->name ?? '') . ' ' . ($customer->last_name ?? '')),
                'company_name' => $customer->company_name ?? '',
                'customer_email' => $customer->email ?? '',
                'customer_phone' => $customer->phone_no ?: ($customer->mobile ?? ''),
                'customer_created_at' => $customer->created_at
                    ? date('M j, Y g:i A', strtotime((string) $customer->created_at))
                    : '',
                'sale_rep_id' => $repId,
                'is_ecom_rep' => $isEcomRep,
                'match_by' => $lead['_match_by'] ?? '',
                'is_repeat' => $isRepeat,
            ];
        }

        // Finance for all non-repeat matched customers (any sale rep) — same cohort as list Converted
        $customerIdsForFinance = [];
        foreach ($rows as $r) {
            $cid = (int) ($r['customer_id'] ?? 0);
            if ($cid > 0 && empty($r['is_repeat'])) {
                $customerIdsForFinance[$cid] = true;
            }
        }
        $customerIdsForFinance = array_keys($customerIdsForFinance);
        $invoiceStats = $this->invoiceStats($customerIdsForFinance);
        $paymentStats = $this->paymentStats($customerIdsForFinance);
        $monthInvoiceStats = $this->invoiceStats($customerIdsForFinance, $monthStart, $monthEnd);
        $monthPaymentStats = $this->paymentStats($customerIdsForFinance, $monthStart, $monthEnd);
        $productionStats = $this->productionStats($customerIdsForFinance);
        $saleRepNames = $this->saleRepNames(
            collect($rows)->pluck('sale_rep_id')->filter()->unique()->values()->all()
        );

        $finalRows = [];
        foreach ($rows as $row) {
            if (empty($row['customer_id'])) {
                $finalRows[] = array_merge($row, [
                    'sale_rep_name' => '',
                    'is_repeat' => false,
                    'invoice_count' => 0,
                    'invoice_total' => 0.0,
                    'invoice_nos' => '',
                    'payment_count' => 0,
                    'payment_received' => 0.0,
                    'has_payment' => 'No',
                    'month_invoice_count' => 0,
                    'month_invoice_total' => 0.0,
                    'month_payment_count' => 0,
                    'month_payment_received' => 0.0,
                    'production_order_count' => 0,
                    'production_amount' => 0.0,
                    'production_order_nos' => '',
                ]);
                continue;
            }

            $isRepeat = !empty($row['is_repeat']);
            $cid = $row['customer_id'];

            // Repeat (customer existed before lead month) — blank financials
            if ($isRepeat) {
                $invoiceTotal = 0.0;
                $paymentReceived = 0.0;
                $productionAmount = 0.0;
                $invoiceCount = 0;
                $paymentCount = 0;
                $productionCount = 0;
                $invoiceNos = '';
                $productionOrderNos = '';
                $monthInvoiceTotal = 0.0;
                $monthPaymentReceived = 0.0;
                $monthInvoiceCount = 0;
                $monthPaymentCount = 0;
            } else {
                $inv = $invoiceStats[$cid] ?? null;
                $pay = $paymentStats[$cid] ?? null;
                $prod = $productionStats[$cid] ?? null;
                $mInv = $monthInvoiceStats[$cid] ?? null;
                $mPay = $monthPaymentStats[$cid] ?? null;

                $invoiceTotal = (float) ($inv->invoice_total ?? 0);
                $paymentReceived = (float) ($pay->payment_received ?? 0);
                $productionAmount = (float) ($prod->production_amount ?? 0);
                $invoiceCount = (int) ($inv->invoice_count ?? 0);
                $paymentCount = (int) ($pay->payment_count ?? 0);
                $productionCount = (int) ($prod->production_order_count ?? 0);
                $invoiceNos = $inv->invoice_nos ?? '';
                $productionOrderNos = $prod->production_order_nos ?? '';
                $monthInvoiceTotal = (float) ($mInv->invoice_total ?? 0);
                $monthPaymentReceived = (float) ($mPay->payment_received ?? 0);
                $monthInvoiceCount = (int) ($mInv->invoice_count ?? 0);
                $monthPaymentCount = (int) ($mPay->payment_count ?? 0);
            }

            $finalRows[] = array_merge($row, [
                'sale_rep_name' => $saleRepNames[$row['sale_rep_id']] ?? '',
                'invoice_count' => $invoiceCount,
                'invoice_total' => round($invoiceTotal, 2),
                'invoice_nos' => $invoiceNos,
                'payment_count' => $paymentCount,
                'payment_received' => round($paymentReceived, 2),
                'has_payment' => $paymentReceived > 0 ? 'Yes' : 'No',
                'month_invoice_count' => $monthInvoiceCount,
                'month_invoice_total' => round($monthInvoiceTotal, 2),
                'month_payment_count' => $monthPaymentCount,
                'month_payment_received' => round($monthPaymentReceived, 2),
                'production_order_count' => $productionCount,
                'production_amount' => round($productionAmount, 2),
                'production_order_nos' => $productionOrderNos,
            ]);
        }

        $repeatRows = $this->uniqueRowsByCustomerId(array_values(array_filter($finalRows, function ($r) {
            return !empty($r['is_repeat']) && !empty($r['customer_id']);
        })));

        $ecomCustomers = $this->newCustomersBySaleRepType($matchedCustomerIds, true, $monthStart, $monthEnd);
        $otherRepCustomers = $this->newCustomersBySaleRepType($matchedCustomerIds, false, $monthStart, $monthEnd);
        // Same A/B as year list; A/B sale = this month's invoices/payments
        $ecomSaleSplit = $this->buildEcomSaleSplit($ecomCustomers['rows'], $monthStart, $monthEnd, $ecomRepIds, $leads);
        $ecomCustomers['rows'] = $this->applyLeadSplitFlagsToRows(
            $ecomCustomers['rows'],
            $ecomSaleSplit['from_lead_ids'] ?? []
        );

        // E-comm A+B candidates (for A/B/C counts — same as list New Converted count)
        $convertedRows = $this->buildConvertedRowsFromLeadSplit(
            $finalRows,
            $ecomCustomers['rows'],
            $ecomSaleSplit['from_lead_ids'] ?? [],
            $ecomSaleSplit['without_lead_ids'] ?? []
        );
        $ecomFromLookup = array_fill_keys(array_map('intval', $ecomSaleSplit['from_lead_ids'] ?? []), true);
        $ecomWithoutLookup = array_fill_keys(array_map('intval', $ecomSaleSplit['without_lead_ids'] ?? []), true);
        // E-comm only — other sale reps never enter Converted / A/B/C (lead mein hon ya na hon)

        // All eligible invoices on/after lead month (Sep leads → Sep ki sari sale + later)
        $convertedIds = [];
        foreach ($convertedRows as $cr) {
            $cid = (int) ($cr['customer_id'] ?? 0);
            if ($cid > 0) {
                $convertedIds[$cid] = true;
            }
        }
        $yearInvs = $this->yearInvoiceTotalsByMonth(array_keys($convertedIds), $year);
        foreach ($convertedRows as $i => $cr) {
            $cid = (int) ($cr['customer_id'] ?? 0);
            $byMonth = $yearInvs[$cid] ?? $yearInvs[(string) $cid] ?? [];
            $totalAfter = 0.0;
            $firstMonth = null;
            $firstAmt = 0.0;
            for ($pm = $month; $pm <= 12; $pm++) {
                $amt = (float) ($byMonth[$pm] ?? 0);
                if ($amt <= 0) {
                    continue;
                }
                if ($firstMonth === null) {
                    $firstMonth = $pm;
                    $firstAmt = $amt;
                }
                $totalAfter += $amt;
            }
            $sameMonthAmt = (float) ($byMonth[$month] ?? 0);
            $convertedRows[$i]['first_pay_month'] = $firstMonth;
            $convertedRows[$i]['first_pay_amount'] = round($totalAfter, 2); // all invoice $ after lead month
            $convertedRows[$i]['first_invoice_month'] = $firstMonth;
            $convertedRows[$i]['first_invoice_amount'] = round($totalAfter, 2);
            $convertedRows[$i]['same_month_invoice'] = round($sameMonthAmt, 2);
            $convertedRows[$i]['has_payment'] = $totalAfter > 0 ? 'Yes' : 'No';
        }

        // A/B/C new counts = e-comm only (before invoice filter)
        $allFromLeadConverted = array_values(array_filter($convertedRows, function ($r) use ($ecomFromLookup) {
            $cid = (int) ($r['customer_id'] ?? 0);
            return ($r['from_lead'] ?? '') === 'Yes' && isset($ecomFromLookup[$cid]);
        }));
        $allWithoutLeadConverted = array_values(array_filter($convertedRows, function ($r) use ($ecomWithoutLookup) {
            $cid = (int) ($r['customer_id'] ?? 0);
            return ($r['from_lead'] ?? '') === 'No' && isset($ecomWithoutLookup[$cid]);
        }));

        // Converted tab = any eligible invoice on/after lead month
        $convertedRows = array_values(array_filter($convertedRows, function ($r) {
            return (float) ($r['first_invoice_amount'] ?? 0) > 0;
        }));
        $fromLeadConverted = array_values(array_filter($convertedRows, function ($r) use ($ecomFromLookup) {
            $cid = (int) ($r['customer_id'] ?? 0);
            return ($r['from_lead'] ?? '') === 'Yes' && isset($ecomFromLookup[$cid]);
        }));
        $withoutLeadConverted = array_values(array_filter($convertedRows, function ($r) use ($ecomWithoutLookup) {
            $cid = (int) ($r['customer_id'] ?? 0);
            return ($r['from_lead'] ?? '') === 'No' && isset($ecomWithoutLookup[$cid]);
        }));

        $fromInv = round((float) collect($fromLeadConverted)->sum('first_invoice_amount'), 2);
        $withoutInv = round((float) collect($withoutLeadConverted)->sum('first_invoice_amount'), 2);
        $overallInv = round($fromInv + $withoutInv, 2);
        $sameMonthFrom = round((float) collect($fromLeadConverted)->sum('same_month_invoice'), 2);
        $sameMonthWithout = round((float) collect($withoutLeadConverted)->sum('same_month_invoice'), 2);
        $sameMonthInv = round($sameMonthFrom + $sameMonthWithout, 2);

        $ecomSaleSplit['from_leads'] = [
            'count' => count($allFromLeadConverted),
            'paid_count' => count($fromLeadConverted),
            'invoice_total' => $fromInv,
            'payment_received' => $fromInv,
            'month_payment_received' => $fromInv,
            'first_pay_amount' => $fromInv,
            'same_month_paid' => $sameMonthFrom,
        ];
        $ecomSaleSplit['without_leads'] = [
            'count' => count($allWithoutLeadConverted),
            'paid_count' => count($withoutLeadConverted),
            'invoice_total' => $withoutInv,
            'payment_received' => $withoutInv,
            'month_payment_received' => $withoutInv,
            'first_pay_amount' => $withoutInv,
            'same_month_paid' => $sameMonthWithout,
        ];
        $ecomSaleSplit['overall_new'] = [
            'count' => count($allFromLeadConverted) + count($allWithoutLeadConverted),
            'paid_count' => count($fromLeadConverted) + count($withoutLeadConverted),
            'invoice_total' => $overallInv,
            'payment_received' => $overallInv,
            'month_payment_received' => $overallInv,
            'first_pay_amount' => $overallInv,
            'same_month_paid' => $sameMonthInv,
        ];
        $ecomSaleSplit['list_same_month_paid'] = $sameMonthInv;

        // Per-customer sale + payment for selected month (e-comm reps) — new tab
        $monthSaleRows = $this->ecomMonthSaleCustomerRows($monthStart, $monthEnd, $ecomRepIds);

        $exportRows = $convertedRows;
        if ($filter === 'repeat') {
            $exportRows = $repeatRows;
        } elseif ($filter === 'unsuccessful') {
            $exportRows = $unsuccessfulRows;
        } elseif ($filter === 'ecom') {
            $exportRows = $this->mapCustomerRowsForExport($ecomCustomers['rows']);
        } elseif ($filter === 'other_reps') {
            $exportRows = $this->mapCustomerRowsForExport($otherRepCustomers['rows']);
        } elseif ($filter === 'month_sale') {
            $exportRows = $this->mapMonthSaleRowsForExport($monthSaleRows, $monthLabel);
        } elseif ($filter === 'with_invoice') {
            $exportRows = array_values(array_filter($convertedRows, function ($r) {
                return ($r['invoice_count'] ?? 0) > 0;
            }));
        } elseif ($filter === 'with_payment') {
            $exportRows = array_values(array_filter($convertedRows, function ($r) {
                return ($r['payment_received'] ?? 0) > 0;
            }));
        } elseif ($filter === 'with_production') {
            $exportRows = array_values(array_filter($convertedRows, function ($r) {
                return ($r['production_order_count'] ?? 0) > 0;
            }));
        }

        $totalLeads = count($leads);
        $convertedCount = count($convertedRows);
        $repeatCount = collect($finalRows)->where('is_repeat', true)->pluck('customer_id')->unique()->count();
        $matchedFromLeads = count($matchedCustomerIds);
        $unsuccessfulCount = count($unsuccessfulRows);

        $summary = [
            'total_leads' => $totalLeads,
            'matched_from_leads' => $matchedFromLeads,
            'converted_customers' => $convertedCount,
            'repeat_customers' => $repeatCount,
            'unsuccessful_leads' => $unsuccessfulCount,
            'conversion_rate' => $totalLeads > 0
                ? round(($convertedCount / $totalLeads) * 100, 2)
                : 0,
            'match_rate' => $totalLeads > 0
                ? round(($matchedFromLeads / $totalLeads) * 100, 2)
                : 0,
            'ecom_new_customers' => count($ecomCustomers['rows']),
            'ecom_new_customers_in_leads' => (int) ($ecomSaleSplit['from_leads']['count'] ?? 0),
            'ecom_by_user' => $ecomCustomers['by_user'],
            'ecom_by_user_sales' => $ecomCustomers['by_user_sales'],
            'ecom_totals' => $ecomCustomers['totals'],
            // E-comm only: from leads / without leads / overall month
            'ecom_from_leads' => $ecomSaleSplit['from_leads'],
            'ecom_without_leads' => $ecomSaleSplit['without_leads'],
            'ecom_overall_new' => $ecomSaleSplit['overall_new'],
            'ecom_month_period_sale' => $ecomSaleSplit['month_period_sale'],
            'month_sale_customers' => count($monthSaleRows),
            'month_sale_total' => round((float) collect($monthSaleRows)->sum('month_invoice_total'), 2),
            'month_paid_total' => round((float) collect($monthSaleRows)->sum('month_payment_received'), 2),
            'other_rep_new_customers' => count($otherRepCustomers['rows']),
            'other_rep_new_customers_in_leads' => collect($otherRepCustomers['rows'])->where('in_lead_file', 'Yes')->count(),
            'other_rep_by_user' => $otherRepCustomers['by_user'],
            'other_rep_by_user_sales' => $otherRepCustomers['by_user_sales'],
            'other_rep_totals' => $otherRepCustomers['totals'],
            'customers_with_invoice' => collect($convertedRows)->where('invoice_count', '>', 0)->count(),
            'customers_with_payment' => collect($convertedRows)->where('payment_received', '>', 0)->count(),
            'customers_with_production' => collect($convertedRows)->where('production_order_count', '>', 0)->count(),
            'total_invoice_amount' => round((float) collect($convertedRows)->sum('invoice_total'), 2),
            'total_payment_received' => round((float) collect($convertedRows)->sum('first_pay_amount'), 2),
            'total_month_invoice_amount' => round((float) collect($convertedRows)->sum('month_invoice_total'), 2),
            'total_month_payment_received' => round((float) collect($convertedRows)->sum('month_payment_received'), 2),
            'total_production_amount' => round((float) collect($convertedRows)->sum('production_amount'), 2),
            'lead_file' => $this->resolveLeadFilePathForSlug($monthSlug)
                ?: ($month === 9
                    ? self::LEAD_FILE_URL
                    : ('https://erp.print247.us/storage/ecomm-lead-' . $monthSlug . '.xlsx')),
            'period' => $monthLabel,
            'selected_month' => $month,
            'selected_month_label' => $monthLabel,
            'matched_ecom_from_leads' => count($matchedEcomCustomerIds),
            'year' => $year,
            // List/year matrix not needed on month View (avoids 12× funnel on every View)
            'year_months' => null,
            // Same With Lead / Without Lead payment-month breakdown as main list
            'lead_conversion_by_month' => $this->leadConversionByPaymentMonth($leads, $year, $month, $ecomSaleSplit['without_lead_ids'] ?? []),
        ];

        return [
            'summary' => $summary,
            'converted_rows' => $convertedRows,
            'repeat_rows' => $repeatRows,
            'unsuccessful_rows' => $unsuccessfulRows,
            'ecom_rows' => $ecomCustomers['rows'],
            'other_rep_rows' => $otherRepCustomers['rows'],
            'month_sale_rows' => $monthSaleRows,
            'rows' => $exportRows,
        ];
    }

    /**
     * View page conversion breakdown — SAME rules as main list:
     * first payment month within report year + amount paid that month.
     * Split: With Lead (matched) / Without Lead (e-comm new, paid).
     */
    private function leadConversionByPaymentMonth(
        array $leads,
        int $reportYear,
        int $leadMonth = 0,
        array $withoutLeadIds = []
    ): array {
        $customersByEmail = $this->customersByEmail();
        $customersByPhone = $this->customersByPhone();

        $matchedIds = [];
        $unsuccessful = 0;
        $totalLeads = count($leads); // all Excel leads for the month

        $fromMonth = ($leadMonth >= 1 && $leadMonth <= 12) ? $leadMonth : 1;
        $leadMonthStartTs = ($fromMonth >= 1)
            ? strtotime(sprintf('%04d-%02d-01 00:00:00', $reportYear, $fromMonth))
            : false;
        $monthStart = sprintf('%04d-%02d-01 00:00:00', $reportYear, $fromMonth);
        $monthEnd = date('Y-m-d H:i:s', strtotime($monthStart . ' +1 month'));
        $ecomRepLookup = array_flip($this->ecommerceSaleRepIds($monthStart, $monthEnd));

        foreach ($leads as &$lead) {
            if ($this->isTestEmail($lead['email'] ?? '') || $this->isTestPhone($lead['phone'] ?? '')) {
                continue;
            }
            $customer = $this->matchCustomer($lead, $customersByEmail, $customersByPhone);
            if (!$customer) {
                $unsuccessful++;
                continue;
            }
            $cid = (int) $customer->id;
            $repId = (int) ($customer->sale_representative ?? 0);
            $isEcom = $repId > 0 && isset($ecomRepLookup[$repId]);
            // With-Lead convert = e-comm only + customer created in lead month+
            $cTs = $customer->created_at ? strtotime((string) $customer->created_at) : false;
            $isNewForLeadMonth = ($cTs !== false && ($leadMonthStartTs === false || $cTs >= $leadMonthStartTs));
            $matchedIds[$cid] = [
                'is_new' => $isNewForLeadMonth,
                'is_ecom' => $isEcom,
            ];
        }
        unset($lead);

        $matchedIdList = array_keys($matchedIds);
        $newMatchedIds = [];
        foreach ($matchedIds as $cid => $info) {
            $isNew = is_array($info) ? !empty($info['is_new']) : (bool) $info;
            $isEcom = is_array($info) ? !empty($info['is_ecom']) : true;
            // Converted WITH LEAD: e-comm only (other sale reps excluded even if in lead file)
            if ($isNew && $isEcom) {
                $newMatchedIds[] = (int) $cid;
            }
        }
        $withoutLeadIds = array_values(array_unique(array_map('intval', $withoutLeadIds)));
        // Don't double-count IDs already matched from leads
        $withoutLeadIds = array_values(array_filter($withoutLeadIds, function ($cid) use ($matchedIds) {
            return !isset($matchedIds[$cid]);
        }));

        $allIds = array_values(array_unique(array_merge($matchedIdList, $withoutLeadIds)));
        $yearInvs = $this->yearInvoiceTotalsByMonth($allIds, $reportYear);

        $withCounts = [];
        $withAmounts = [];
        $withoutCounts = [];
        $withoutAmounts = [];
        for ($m = 1; $m <= 12; $m++) {
            $withCounts[$m] = 0;
            $withAmounts[$m] = 0.0;
            $withoutCounts[$m] = 0;
            $withoutAmounts[$m] = 0.0;
        }

        $withTotal = 0;
        $withPaid = 0.0;
        $withoutTotal = 0;
        $withoutPaid = 0.0;
        $notConverted = 0;

        $withLeadConvertedIds = [];
        foreach ($newMatchedIds as $cid) {
            $byMonth = $yearInvs[$cid] ?? $yearInvs[(string) $cid] ?? null;
            $hasAny = false;
            if (is_array($byMonth)) {
                for ($pm = $fromMonth; $pm <= 12; $pm++) {
                    if ((float) ($byMonth[$pm] ?? 0) > 0) {
                        $hasAny = true;
                        break;
                    }
                }
            }
            if (!$hasAny) {
                $notConverted++;
                continue;
            }
            $withLeadConvertedIds[] = (int) $cid;
        }
        foreach ($matchedIds as $cid => $info) {
            $isNew = is_array($info) ? !empty($info['is_new']) : (bool) $info;
            $isEcom = is_array($info) ? !empty($info['is_ecom']) : true;
            if (!$isNew || !$isEcom) {
                $notConverted++;
            }
        }

        $withoutLeadConvertedIds = [];
        foreach ($withoutLeadIds as $cid) {
            $byMonth = $yearInvs[$cid] ?? $yearInvs[(string) $cid] ?? null;
            $hasAny = false;
            if (is_array($byMonth)) {
                for ($pm = $fromMonth; $pm <= 12; $pm++) {
                    if ((float) ($byMonth[$pm] ?? 0) > 0) {
                        $hasAny = true;
                        break;
                    }
                }
            }
            if ($hasAny) {
                $withoutLeadConvertedIds[] = (int) $cid;
            }
        }

        $withLeadConvertedIds = array_values(array_unique($withLeadConvertedIds));
        $withoutLeadConvertedIds = array_values(array_unique($withoutLeadConvertedIds));
        $withTotal = count($withLeadConvertedIds);
        $withoutTotal = count($withoutLeadConvertedIds);

        // Each month: SUM all eligible invoices (2 sales for same customer = both in sum)
        for ($pm = $fromMonth; $pm <= 12; $pm++) {
            $pStart = sprintf('%04d-%02d-01 00:00:00', $reportYear, $pm);
            $pEnd = date('Y-m-d H:i:s', strtotime($pStart . ' +1 month'));

            $wStats = $this->invoiceStats($withLeadConvertedIds, $pStart, $pEnd);
            foreach ($withLeadConvertedIds as $cid) {
                $amt = (float) (($wStats[$cid] ?? $wStats[(string) $cid] ?? null)->invoice_total ?? 0);
                if ($amt > 0) {
                    $withCounts[$pm]++;
                    $withAmounts[$pm] += $amt;
                    $withPaid += $amt;
                }
            }

            $bStats = $this->invoiceStats($withoutLeadConvertedIds, $pStart, $pEnd);
            foreach ($withoutLeadConvertedIds as $cid) {
                $amt = (float) (($bStats[$cid] ?? $bStats[(string) $cid] ?? null)->invoice_total ?? 0);
                if ($amt > 0) {
                    $withoutCounts[$pm]++;
                    $withoutAmounts[$pm] += $amt;
                    $withoutPaid += $amt;
                }
            }
        }

        $partsWith = [];
        $partsWithout = [];
        $rows = []; // combined (backward compatible)
        for ($m = 1; $m <= 12; $m++) {
            if ($withCounts[$m] > 0) {
                $part = [
                    'month' => $m,
                    'label' => (self::MONTH_LABELS[$m] ?? '') . ' ' . $reportYear,
                    'customers' => $withCounts[$m],
                    'count' => $withCounts[$m],
                    'paid_amount' => round($withAmounts[$m], 2),
                    'amount' => round($withAmounts[$m], 2),
                    'from_lead' => 'Yes',
                ];
                $partsWith[] = $part;
                $rows[] = $part;
            }
            if ($withoutCounts[$m] > 0) {
                $part = [
                    'month' => $m,
                    'label' => (self::MONTH_LABELS[$m] ?? '') . ' ' . $reportYear,
                    'customers' => $withoutCounts[$m],
                    'count' => $withoutCounts[$m],
                    'paid_amount' => round($withoutAmounts[$m], 2),
                    'amount' => round($withoutAmounts[$m], 2),
                    'from_lead' => 'No',
                ];
                $partsWithout[] = $part;
            }
        }

        return [
            'total_leads' => $totalLeads,
            'matched' => count($matchedIdList),
            'unsuccessful' => $unsuccessful,
            'not_converted' => $notConverted,
            'converted_total' => $withTotal + $withoutTotal,
            'converted_with_lead' => $withTotal,
            'converted_with_lead_amount' => round($withPaid, 2),
            'converted_without_lead' => $withoutTotal,
            'converted_without_lead_amount' => round($withoutPaid, 2),
            'parts_with_lead' => $partsWith,
            'parts_without_lead' => $partsWithout,
            'rows' => $rows,
            'lead_month' => $leadMonth,
        ];
    }

    private function loadLeadsForReportMonth(int $month, int $year): array
    {
        // One file (ecomm-lead.xlsx); keep only leads whose Created Time is in this month
        return $this->filterLeadsByCreatedMonth($this->loadAllLeadsCached(), $month, $year);
    }

    /** Keep leads whose Excel "Created Time" falls in the given month/year. */
    private function filterLeadsByCreatedMonth(array $leads, int $month, int $year): array
    {
        $start = strtotime(sprintf('%04d-%02d-01 00:00:00', $year, $month));
        $end = strtotime('+1 month', $start);
        if ($start === false || $end === false) {
            return [];
        }

        return array_values(array_filter($leads, function ($lead) use ($start, $end) {
            $raw = trim((string) ($lead['created_time'] ?? ''));
            if ($raw === '') {
                return false;
            }
            $ts = strtotime(str_replace('/', '-', $raw));
            if ($ts === false) {
                return false;
            }

            return $ts >= $start && $ts < $end;
        }));
    }

    /**
     * E-comm only — same A/B split as year list (splitEcomNewCustomersByLeads):
     * 1) New e-comm customers whose email/phone is in this month's lead file
     * 2) New e-comm customers this month not in the lead file
     * 3) Overall e-comm new (1+2)
     * 4) Overall e-comm month period sale = invoices dated this month (e-comm reps)
     */
    private function buildEcomSaleSplit(
        array $ecomRows,
        string $monthStart,
        string $monthEnd,
        array $ecomRepIds,
        array $leads = []
    ): array {
        $ecomCustomerIds = [];
        foreach ($ecomRows as $row) {
            $cid = (int) ($row['customer_id'] ?? 0);
            if ($cid > 0) {
                $ecomCustomerIds[] = $cid;
            }
        }
        $ecomCustomerIds = array_values(array_unique($ecomCustomerIds));

        $split = $this->splitEcomNewCustomersByLeads($ecomCustomerIds, $leads, $monthStart, $monthEnd);

        $fromLeads = [
            'count' => count($split['from_lead_ids']),
            'invoice_total' => round((float) $split['from_leads_sale'], 2),
            'payment_received' => round((float) $split['from_leads_paid'], 2),
        ];
        $withoutLeads = [
            'count' => count($split['without_lead_ids']),
            'invoice_total' => round((float) $split['without_leads_sale'], 2),
            'payment_received' => round((float) $split['without_leads_paid'], 2),
        ];

        $overallNew = [
            'count' => $fromLeads['count'] + $withoutLeads['count'],
            'invoice_total' => round($fromLeads['invoice_total'] + $withoutLeads['invoice_total'], 2),
            'payment_received' => round($fromLeads['payment_received'] + $withoutLeads['payment_received'], 2),
        ];

        $monthPeriodSale = $this->ecomMonthPeriodSale($monthStart, $monthEnd, $ecomRepIds);

        return [
            'from_leads' => $fromLeads,
            'without_leads' => $withoutLeads,
            'overall_new' => $overallNew,
            'month_period_sale' => $monthPeriodSale,
            'from_lead_ids' => $split['from_lead_ids'],
            'without_lead_ids' => $split['without_lead_ids'],
        ];
    }

    /** Align E-comm tab In Lead File flag with the shared A/B email/phone split. */
    private function applyLeadSplitFlagsToRows(array $rows, array $fromLeadIds): array
    {
        $fromLookup = array_fill_keys(array_map('intval', $fromLeadIds), true);
        foreach ($rows as $i => $row) {
            $cid = (int) ($row['customer_id'] ?? 0);
            $rows[$i]['in_lead_file'] = isset($fromLookup[$cid]) ? 'Yes' : 'No';
        }

        return $rows;
    }

    /**
     * Converted rows = A (from leads) + B (e-comm new, no lead, converted/paid).
     * Prefer lead-match row; else build from e-comm customer row.
     */
    private function buildConvertedRowsFromLeadSplit(
        array $finalRows,
        array $ecomRows,
        array $fromLeadIds,
        array $withoutLeadIds = []
    ): array {
        $fromLookup = array_fill_keys(array_map('intval', $fromLeadIds), true);
        $withoutLookup = array_fill_keys(array_map('intval', $withoutLeadIds), true);
        $byId = [];

        foreach ($finalRows as $row) {
            if (!empty($row['is_repeat']) || empty($row['customer_id'])) {
                continue;
            }
            $cid = (int) $row['customer_id'];
            if (!isset($fromLookup[$cid])) {
                continue;
            }
            if (!isset($byId[$cid])) {
                $byId[$cid] = array_merge($row, [
                    'from_lead' => 'Yes',
                    'lead_source' => $row['lead_source'] ?? 'Lead file',
                ]);
            }
        }

        foreach ($ecomRows as $er) {
            $cid = (int) ($er['customer_id'] ?? 0);
            if ($cid < 1 || isset($byId[$cid])) {
                continue;
            }

            $fromLead = isset($fromLookup[$cid]);
            $withoutLead = isset($withoutLookup[$cid]);
            if (!$fromLead && !$withoutLead) {
                continue;
            }

            // B (no lead): only if converted (any payment or month sale/payment)
            if ($withoutLead && !$fromLead) {
                $paid = (float) ($er['payment_received'] ?? 0);
                $monthPaid = (float) ($er['month_payment_received'] ?? 0);
                $monthSale = (float) ($er['month_invoice_total'] ?? 0);
                if ($paid <= 0 && $monthPaid <= 0 && $monthSale <= 0) {
                    continue;
                }
            }

            $byId[$cid] = [
                'lead_name' => $er['customer_name'] ?? '',
                'lead_owner' => '',
                'lead_phone' => $er['customer_phone'] ?? '',
                'lead_email' => $er['customer_email'] ?? '',
                'lead_source' => $fromLead ? 'Lead file match' : 'E-comm (no lead match)',
                'lead_created_time' => '',
                'customer_id' => $cid,
                'customer_name' => $er['customer_name'] ?? '',
                'company_name' => $er['company_name'] ?? '',
                'customer_email' => $er['customer_email'] ?? '',
                'customer_phone' => $er['customer_phone'] ?? '',
                'customer_created_at' => $er['customer_created_at'] ?? '',
                'sale_rep_id' => 0,
                'sale_rep_name' => $er['sale_rep'] ?? ($er['ecom_user'] ?? ''),
                'is_ecom_rep' => true,
                'match_by' => $fromLead ? 'email/phone' : 'ecom-only',
                'from_lead' => $fromLead ? 'Yes' : 'No',
                'is_repeat' => false,
                'invoice_count' => (int) ($er['invoice_count'] ?? 0),
                'invoice_total' => (float) ($er['invoice_total'] ?? 0),
                'invoice_nos' => $er['invoice_nos'] ?? '',
                'payment_count' => (int) ($er['payment_count'] ?? 0),
                'payment_received' => (float) ($er['payment_received'] ?? 0),
                'has_payment' => ((float) ($er['payment_received'] ?? 0)) > 0 ? 'Yes' : 'No',
                'month_invoice_count' => (int) ($er['month_invoice_count'] ?? 0),
                'month_invoice_total' => (float) ($er['month_invoice_total'] ?? 0),
                'month_payment_count' => (int) ($er['month_payment_count'] ?? 0),
                'month_payment_received' => (float) ($er['month_payment_received'] ?? 0),
                'production_order_count' => (int) ($er['production_order_count'] ?? 0),
                'production_amount' => (float) ($er['production_amount'] ?? 0),
                'production_order_nos' => $er['production_order_nos'] ?? '',
            ];
        }

        return array_values($byId);
    }

    /**
     * Split this month's new e-comm customer IDs into A (in lead file) / B (not in lead file) by email/phone.
     * When $from/$to given, sale/paid = invoices & payments dated in that period (not lifetime).
     */
    private function splitEcomNewCustomersByLeads(
        array $ecomCustomerIds,
        array $leads,
        ?string $from = null,
        ?string $to = null
    ): array {
        $ecomCustomerIds = array_values(array_map('intval', $ecomCustomerIds));
        $empty = [
            'from_lead_ids' => [],
            'without_lead_ids' => $ecomCustomerIds,
            'from_leads_sale' => 0.0,
            'from_leads_paid' => 0.0,
            'without_leads_sale' => 0.0,
            'without_leads_paid' => 0.0,
        ];

        if (empty($ecomCustomerIds)) {
            return $empty;
        }

        $leadEmails = [];
        $leadPhones = [];
        foreach ($leads as $lead) {
            if ($this->isTestEmail($lead['email'] ?? '') || $this->isTestPhone($lead['phone'] ?? '')) {
                continue;
            }
            $em = $this->normalizeEmail($lead['email'] ?? '');
            if ($em !== '') {
                $leadEmails[$em] = true;
            }
            $ph = $this->normalizePhone($lead['phone'] ?? '');
            if ($ph !== '') {
                $leadPhones[$ph] = true;
            }
        }

        $customers = DB::table('customers')
            ->select('id', 'email', 'phone_no', 'mobile', 'whatsapp')
            ->whereIn('id', $ecomCustomerIds)
            ->get()
            ->keyBy(function ($c) {
                return (int) $c->id;
            });

        $fromLeadIds = [];
        $withoutLeadIds = [];
        foreach ($ecomCustomerIds as $cid) {
            $c = $customers->get($cid);
            $matched = false;
            if ($c) {
                $em = $this->normalizeEmail($c->email ?? '');
                if ($em !== '' && !$this->isTestEmail($em) && isset($leadEmails[$em])) {
                    $matched = true;
                }
                if (!$matched) {
                    foreach ([$c->phone_no, $c->mobile, $c->whatsapp] as $phone) {
                        $ph = $this->normalizePhone($phone);
                        if ($ph !== '' && !$this->isTestPhone($ph) && isset($leadPhones[$ph])) {
                            $matched = true;
                            break;
                        }
                    }
                }
            }
            if ($matched) {
                $fromLeadIds[] = $cid;
            } else {
                $withoutLeadIds[] = $cid;
            }
        }

        $sumSale = function (array $ids) use ($from, $to) {
            $sale = 0.0;
            $paid = 0.0;
            if (empty($ids)) {
                return [$sale, $paid];
            }
            $inv = $this->invoiceStats($ids, $from, $to);
            $pay = $this->paymentStats($ids, $from, $to);
            foreach ($ids as $cid) {
                $sale += (float) ($inv[$cid]->invoice_total ?? 0);
                $paid += (float) ($pay[$cid]->payment_received ?? 0);
            }
            return [round($sale, 2), round($paid, 2)];
        };

        [$fromSale, $fromPaid] = $sumSale($fromLeadIds);
        [$withoutSale, $withoutPaid] = $sumSale($withoutLeadIds);

        return [
            'from_lead_ids' => $fromLeadIds,
            'without_lead_ids' => $withoutLeadIds,
            'from_leads_sale' => $fromSale,
            'from_leads_paid' => $fromPaid,
            'without_leads_sale' => $withoutSale,
            'without_leads_paid' => $withoutPaid,
        ];
    }

    /**
     * Per e-comm customer: sale + payment in the selected month (filter period).
     * Includes any e-comm-rep customer with invoice or payment dated in that month.
     */
    private function ecomMonthSaleCustomerRows(string $monthStart, string $monthEnd, array $ecomRepIds): array
    {
        if (empty($ecomRepIds)) {
            return [];
        }

        $invoiceQuery = DB::table('invoices as i')
            ->join('customers as c', 'c.id', '=', 'i.customer_id')
            ->whereIn('c.sale_representative', $ecomRepIds)
            ->whereNull('i.deleted_at');
        $this->applyEligibleSaleInvoiceScope($invoiceQuery, 'i');
        $invoiceRows = $invoiceQuery
            ->where(function ($q) use ($monthStart, $monthEnd) {
                $q->where(function ($q2) use ($monthStart, $monthEnd) {
                    $q2->where('i.date', '>=', $monthStart)->where('i.date', '<', $monthEnd);
                })->orWhere(function ($q3) use ($monthStart, $monthEnd) {
                    $q3->where('i.created_at', '>=', $monthStart)->where('i.created_at', '<', $monthEnd);
                });
            })
            ->groupBy('c.id')
            ->select(
                'c.id as customer_id',
                DB::raw('COUNT(DISTINCT i.id) as month_invoice_count'),
                DB::raw('COALESCE(SUM(i.total),0) as month_invoice_total')
            )
            ->get()
            ->keyBy('customer_id');

        // Payment $ by payment head (h.sale_rep), same rules as get-payments / Month Paid
        $paymentRows = DB::table('invoice_payment_heads as h')
            ->whereIn('h.sale_rep', $ecomRepIds)
            ->whereNotIn('h.customer_id', self::TEST_CUSTOMER_IDS)
            ->whereNull('h.deleted_at')
            ->where('h.date', '>=', $monthStart)
            ->where('h.date', '<', $monthEnd)
            ->groupBy('h.customer_id')
            ->select(
                'h.customer_id as customer_id',
                DB::raw('COUNT(*) as month_payment_count'),
                DB::raw('COALESCE(SUM(h.total_amount),0) as month_payment_received')
            )
            ->get()
            ->keyBy('customer_id');

        $customerIds = array_values(array_unique(array_merge(
            $invoiceRows->keys()->map(function ($id) {
                return (int) $id;
            })->all(),
            $paymentRows->keys()->map(function ($id) {
                return (int) $id;
            })->all()
        )));

        if (empty($customerIds)) {
            return [];
        }

        $customers = DB::table('customers')
            ->select('id', 'name', 'last_name', 'company_name', 'email', 'phone_no', 'mobile', 'sale_representative', 'created_at')
            ->whereIn('id', $customerIds)
            ->get()
            ->keyBy('id');

        $repIds = $customers->pluck('sale_representative')->filter()->unique()->values()->all();
        $repNames = empty($repIds)
            ? []
            : DB::table('users')->whereIn('id', $repIds)->pluck('name', 'id')->all();

        $rows = [];
        foreach ($customerIds as $cid) {
            $c = $customers->get($cid);
            if (!$c) {
                continue;
            }
            $inv = $invoiceRows->get($cid);
            $pay = $paymentRows->get($cid);
            $sale = round((float) ($inv->month_invoice_total ?? 0), 2);
            $paid = round((float) ($pay->month_payment_received ?? 0), 2);
            if ($sale <= 0 && $paid <= 0) {
                continue;
            }
            $rows[] = [
                'customer_id' => (int) $c->id,
                'customer_name' => trim(($c->name ?? '') . ' ' . ($c->last_name ?? '')),
                'company_name' => $c->company_name ?? '',
                'customer_email' => $c->email ?? '',
                'customer_phone' => $c->phone_no ?: ($c->mobile ?? ''),
                'customer_created_at' => $c->created_at ? date('M j, Y g:i A', strtotime((string) $c->created_at)) : '',
                'sale_rep' => $c->sale_representative
                    ? ($repNames[$c->sale_representative] ?? ('User #' . $c->sale_representative))
                    : 'Unassigned',
                'month_invoice_count' => (int) ($inv->month_invoice_count ?? 0),
                'month_invoice_total' => $sale,
                'month_payment_count' => (int) ($pay->month_payment_count ?? 0),
                'month_payment_received' => $paid,
            ];
        }

        usort($rows, function ($a, $b) {
            return $b['month_invoice_total'] <=> $a['month_invoice_total'];
        });

        return $rows;
    }

    private function mapMonthSaleRowsForExport(array $rows, string $monthLabel): array
    {
        return array_map(function ($r) use ($monthLabel) {
            return [
                'lead_name' => $r['customer_name'] ?? '',
                'lead_owner' => '',
                'lead_phone' => '',
                'lead_email' => '',
                'lead_source' => $monthLabel . ' sale/payment',
                'match_by' => '',
                'customer_id' => $r['customer_id'] ?? '',
                'customer_name' => $r['customer_name'] ?? '',
                'company_name' => $r['company_name'] ?? '',
                'customer_email' => $r['customer_email'] ?? '',
                'customer_phone' => $r['customer_phone'] ?? '',
                'customer_created_at' => $r['customer_created_at'] ?? '',
                'sale_rep_name' => $r['sale_rep'] ?? '',
                'month_invoice_total' => $r['month_invoice_total'] ?? 0,
                'month_payment_received' => $r['month_payment_received'] ?? 0,
                'invoice_total' => $r['month_invoice_total'] ?? 0,
                'payment_received' => $r['month_payment_received'] ?? 0,
                'invoice_count' => $r['month_invoice_count'] ?? 0,
                'invoice_nos' => '',
                'payment_count' => $r['month_payment_count'] ?? 0,
                'has_payment' => (($r['month_payment_received'] ?? 0) > 0) ? 'Yes' : 'No',
                'production_order_count' => 0,
                'production_amount' => 0,
                'production_order_nos' => '',
            ];
        }, $rows);
    }

    /** Invoices dated in this month for customers under e-comm sale reps (overall e-comm month sale). */
    private function ecomMonthPeriodSale(string $monthStart, string $monthEnd, array $ecomRepIds): array
    {
        if (empty($ecomRepIds)) {
            return ['invoice_count' => 0, 'invoice_total' => 0.0, 'payment_received' => 0.0];
        }

        $invoiceQuery = DB::table('invoices as i')
            ->join('customers as c', 'c.id', '=', 'i.customer_id')
            ->whereIn('c.sale_representative', $ecomRepIds)
            ->whereNull('i.deleted_at');
        $this->applyEligibleSaleInvoiceScope($invoiceQuery, 'i');
        $invoiceRow = $invoiceQuery
            ->where(function ($q) use ($monthStart, $monthEnd) {
                $q->where(function ($q2) use ($monthStart, $monthEnd) {
                    $q2->where('i.date', '>=', $monthStart)->where('i.date', '<', $monthEnd);
                })->orWhere(function ($q3) use ($monthStart, $monthEnd) {
                    $q3->where('i.created_at', '>=', $monthStart)->where('i.created_at', '<', $monthEnd);
                });
            })
            ->selectRaw('COUNT(DISTINCT i.id) as invoice_count, COALESCE(SUM(i.total),0) as invoice_total')
            ->first();

        // Month Paid = payment heads only (same as get-payments): h.date + h.sale_rep + h.total_amount
        $paymentByRepRows = DB::table('invoice_payment_heads as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.sale_rep')
            ->whereIn('h.sale_rep', $ecomRepIds)
            ->whereNotIn('h.customer_id', self::TEST_CUSTOMER_IDS)
            ->whereNull('h.deleted_at')
            ->where('h.date', '>=', $monthStart)
            ->where('h.date', '<', $monthEnd)
            ->groupBy('h.sale_rep', 'u.name')
            ->select(
                'h.sale_rep as sale_rep_id',
                'u.name as sale_rep_name',
                DB::raw('COUNT(*) as payment_count'),
                DB::raw('COUNT(DISTINCT h.customer_id) as customer_count'),
                DB::raw('COALESCE(SUM(h.total_amount),0) as payment_received')
            )
            ->orderByDesc(DB::raw('COALESCE(SUM(h.total_amount),0)'))
            ->get();

        $paymentByRep = [];
        $paymentReceived = 0.0;
        foreach ($paymentByRepRows as $row) {
            $amt = round((float) ($row->payment_received ?? 0), 2);
            $paymentReceived += $amt;
            $repId = (int) ($row->sale_rep_id ?? 0);
            $paymentByRep[] = [
                'sale_rep_id' => $repId,
                'sale_rep' => $row->sale_rep_name ?: ($repId ? ('User #' . $repId) : 'Unassigned'),
                'payment_count' => (int) ($row->payment_count ?? 0),
                'customer_count' => (int) ($row->customer_count ?? 0),
                'payment_received' => $amt,
            ];
        }

        return [
            'invoice_count' => (int) ($invoiceRow->invoice_count ?? 0),
            'invoice_total' => round((float) ($invoiceRow->invoice_total ?? 0), 2),
            'payment_received' => round($paymentReceived, 2),
            'payment_by_rep' => $paymentByRep,
        ];
    }

    /**
     * Main list page (no ?month=): Jan–Dec funnel for LEADS BY MONTH table.
     */
    private function buildYearMonthOverview(int $year, ?array $septemberLeadStats = null): array
    {
        $allLeadsFromFile = $this->loadAllLeadsCached();
        $byEmail = $this->customersByEmail();
        $byPhone = $this->customersByPhone();
        $yearStart = sprintf('%04d-01-01 00:00:00', $year);
        $yearEnd = sprintf('%04d-01-01 00:00:00', $year + 1);
        $ecomIds = $this->ecommerceSaleRepIds($yearStart, $yearEnd);

        // Pre-match every lead once (email/phone → customer_id).
        // Total Leads = all Excel rows by Created Time (including test); test only skipped for match/unsuccessful.
        $ecomLookup = array_flip(array_map('intval', $ecomIds));
        $matchedLeadMeta = [];
        foreach ($allLeadsFromFile as $idx => $lead) {
            $isTest = $this->isTestEmail($lead['email'] ?? '') || $this->isTestPhone($lead['phone'] ?? '');
            $customer = null;
            if (!$isTest) {
                $customer = $this->matchCustomer($lead, $byEmail, $byPhone);
            }
            $repId = $customer ? (int) ($customer->sale_representative ?? 0) : 0;
            $matchedLeadMeta[$idx] = [
                'is_test' => $isTest,
                'customer_id' => $customer ? (int) $customer->id : null,
                'customer_created_at' => $customer && !empty($customer->created_at)
                    ? (string) $customer->created_at
                    : null,
                'sale_rep_id' => $repId,
                'is_ecom' => ($repId > 0 && isset($ecomLookup[$repId])),
                'created_time' => $lead['created_time'] ?? '',
            ];
        }

        $months = [];
        $ytd = [
            'total_leads' => 0,
            'matched_customers' => 0,
            'converted_paid' => 0,
            'converted_paid_amount' => 0.0,
            'new_converted' => 0,
            'new_converted_amount' => 0.0,
            'quotes_sent' => 0,
            'invoices_sent' => 0,
            'unsuccessful' => 0,
            'converted' => 0,
            'matched_ecom' => 0,
            'ecom_from_leads_count' => 0,
            'ecom_from_leads_sale' => 0.0,
            'ecom_without_leads_count' => 0,
            'ecom_without_leads_sale' => 0.0,
            'ecom_customers_created' => 0,
            'ecom_invoice_total' => 0.0,
            'ecom_payment_received' => 0.0,
            'ecom_month_period_sale' => 0.0,
            'ecom_month_period_paid' => 0.0,
        ];

        $now = time();
        $currentYear = (int) date('Y', $now);
        $currentMonth = (int) date('n', $now);

        // Per lead-month: matched customer ids (for funnel + conversion-by-month)
        $monthMatchedIds = [];
        $monthLeadCounts = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthMatchedIds[$m] = [];
            $monthLeadCounts[$m] = ['total' => 0, 'unsuccessful' => 0, 'has_leads' => false];
        }

        $allMatchedIds = [];
        for ($m = 1; $m <= 12; $m++) {
            $isFuture = ($year > $currentYear) || ($year === $currentYear && $m > $currentMonth);
            if ($isFuture) {
                continue;
            }
            $startTs = strtotime(sprintf('%04d-%02d-01 00:00:00', $year, $m));
            $endTs = strtotime('+1 month', $startTs);
            if ($startTs === false || $endTs === false) {
                continue;
            }
            foreach ($matchedLeadMeta as $meta) {
                $raw = trim((string) ($meta['created_time'] ?? ''));
                if ($raw === '') {
                    continue;
                }
                $ts = strtotime(str_replace('/', '-', $raw));
                if ($ts === false || $ts < $startTs || $ts >= $endTs) {
                    continue;
                }
                $monthLeadCounts[$m]['has_leads'] = true;
                $monthLeadCounts[$m]['total']++; // all Excel leads for this Created Time month
                if (!empty($meta['is_test'])) {
                    continue; // counted in total only
                }
                if (empty($meta['customer_id'])) {
                    $monthLeadCounts[$m]['unsuccessful']++;
                } else {
                    $cid = (int) $meta['customer_id'];
                    // Keep earliest known customer created_at; flag e-comm for Converted filter
                    if (!isset($monthMatchedIds[$m][$cid])) {
                        $monthMatchedIds[$m][$cid] = [
                            'created_at' => $meta['customer_created_at'] ?? null,
                            'is_ecom' => !empty($meta['is_ecom']),
                        ];
                    } elseif (empty($monthMatchedIds[$m][$cid]['created_at']) && !empty($meta['customer_created_at'])) {
                        $monthMatchedIds[$m][$cid]['created_at'] = $meta['customer_created_at'];
                    }
                    $allMatchedIds[$cid] = true;
                }
            }
        }

        // E-comm customers created this year (for without-lead converted)
        $ecomCreatedByMonth = [];
        for ($m = 1; $m <= 12; $m++) {
            $ecomCreatedByMonth[$m] = [];
        }
        if (!empty($ecomIds)) {
            $yearStart = sprintf('%04d-01-01 00:00:00', $year);
            $yearEnd = sprintf('%04d-01-01 00:00:00', $year + 1);
            $ecomCreatedRows = DB::table('customers')
                ->select('id', 'email', 'phone_no', 'mobile', 'whatsapp', 'created_at')
                ->whereIn('sale_representative', $ecomIds)
                ->where('created_at', '>=', $yearStart)
                ->where('created_at', '<', $yearEnd)
                ->get();
            foreach ($ecomCreatedRows as $ec) {
                $cTs = strtotime((string) $ec->created_at);
                if ($cTs === false) {
                    continue;
                }
                $cm = (int) date('n', $cTs);
                $cy = (int) date('Y', $cTs);
                if ($cy !== $year || $cm < 1 || $cm > 12) {
                    continue;
                }
                $ecomCreatedByMonth[$cm][(int) $ec->id] = $ec;
                $allMatchedIds[(int) $ec->id] = true; // include in first-invoice lookup
            }
        }

        // All year eligible invoices once; per lead-month first invoice ON/AFTER that month
        $yearInvoicesByCustomer = $this->yearInvoiceTotalsByMonth(array_keys($allMatchedIds), $year);

        for ($m = 1; $m <= 12; $m++) {
            $start = sprintf('%04d-%02d-01 00:00:00', $year, $m);
            $end = date('Y-m-d H:i:s', strtotime($start . ' +1 month'));
            $label = self::MONTH_LABELS[$m];
            $isFuture = ($year > $currentYear) || ($year === $currentYear && $m > $currentMonth);

            $monthMatchedMap = $monthMatchedIds[$m] ?? [];
            $matchedIds = array_map('intval', array_keys($monthMatchedMap));
            $totalLeads = (int) ($monthLeadCounts[$m]['total'] ?? 0);
            $unsuccessful = (int) ($monthLeadCounts[$m]['unsuccessful'] ?? 0);
            $hasLeads = !empty($monthLeadCounts[$m]['has_leads']);

            $funnel = $isFuture
                ? [
                    'total_leads' => 0,
                    'matched_customers' => 0,
                    'converted_paid' => 0,
                    'converted_paid_amount' => 0.0,
                    'quotes_sent' => 0,
                    'invoices_sent' => 0,
                    'unsuccessful' => 0,
                ]
                : $this->funnelStatsForMatchedIds($matchedIds, $totalLeads, $unsuccessful, $start, $end);

            // Converted: customer created in lead month+ AND first pay on/after lead month
            // (Jan customer + Sep lead = repeat, NOT Sep convert)
            $withCounts = [];
            $withAmounts = [];
            $withoutCounts = [];
            $withoutAmounts = [];
            for ($pm = 1; $pm <= 12; $pm++) {
                $withCounts[$pm] = 0;
                $withAmounts[$pm] = 0.0;
                $withoutCounts[$pm] = 0;
                $withoutAmounts[$pm] = 0.0;
            }
            $withTotal = 0;
            $withPaidAmount = 0.0;
            $withoutTotal = 0;
            $withoutPaidAmount = 0.0;
            $convertedPartsWithLead = [];
            $convertedPartsWithoutLead = [];
            $countedIds = [];
            $withLeadConvertedIds = [];
            $withoutLeadConvertedIds = [];
            $withoutLeadIds = [];
            $fromLeadEcomIds = [];

            $monthSale = 0.0;
            $monthPaid = 0.0;
            $monthPaidByRep = [];

            if (!$isFuture) {
                $leadMonth = $m;
                $leadMonthStartTs = strtotime($start);
                $addConverted = function (int $cid, bool $withLead, ?string $customerCreatedAt = null) use (
                    &$countedIds,
                    &$withLeadConvertedIds,
                    &$withoutLeadConvertedIds,
                    $yearInvoicesByCustomer,
                    $leadMonth,
                    $leadMonthStartTs
                ) {
                    if (isset($countedIds[$cid])) {
                        return;
                    }
                    // With Lead: customer must be NEW in this lead month (not created earlier)
                    if ($withLead) {
                        if ($customerCreatedAt === null || $customerCreatedAt === '') {
                            return;
                        }
                        $cTs = strtotime($customerCreatedAt);
                        if ($cTs === false || ($leadMonthStartTs !== false && $cTs < $leadMonthStartTs)) {
                            return;
                        }
                    }
                    $byMonth = $yearInvoicesByCustomer[$cid] ?? $yearInvoicesByCustomer[(string) $cid] ?? null;
                    if (empty($byMonth) || !is_array($byMonth)) {
                        return;
                    }
                    $hasAny = false;
                    for ($pm = $leadMonth; $pm <= 12; $pm++) {
                        if ((float) ($byMonth[$pm] ?? 0) > 0) {
                            $hasAny = true;
                            break;
                        }
                    }
                    if (!$hasAny) {
                        return;
                    }
                    $countedIds[$cid] = true;
                    if ($withLead) {
                        $withLeadConvertedIds[] = $cid;
                    } else {
                        $withoutLeadConvertedIds[] = $cid;
                    }
                };

                // WITH LEAD = e-comm only
                foreach ($monthMatchedMap as $cid => $metaRow) {
                    $isEcom = is_array($metaRow) ? !empty($metaRow['is_ecom']) : false;
                    if (!$isEcom) {
                        continue;
                    }
                    $custCreatedAt = is_array($metaRow) ? ($metaRow['created_at'] ?? null) : $metaRow;
                    $addConverted((int) $cid, true, $custCreatedAt !== null ? (string) $custCreatedAt : null);
                }

                $monthLeadsForSplit = $this->filterLeadsByCreatedMonth($allLeadsFromFile, $m, $year);
                $ecomCreatedIds = array_map('intval', array_keys($ecomCreatedByMonth[$m] ?? []));
                if (!empty($ecomCreatedIds)) {
                    $split = $this->splitEcomNewCustomersByLeads($ecomCreatedIds, $monthLeadsForSplit, $start, $end);
                    $fromLeadEcomIds = array_map('intval', $split['from_lead_ids'] ?? []);
                    $withoutLeadIds = array_map('intval', $split['without_lead_ids'] ?? []);
                    foreach ($withoutLeadIds as $cid) {
                        $addConverted((int) $cid, false);
                    }
                }

                // Per month: SUM of ALL eligible invoices (2+ sales for same Sep lead+customer all count)
                $withLeadConvertedIds = array_values(array_unique($withLeadConvertedIds));
                $withoutLeadConvertedIds = array_values(array_unique($withoutLeadConvertedIds));
                $withTotal = count($withLeadConvertedIds);
                $withoutTotal = count($withoutLeadConvertedIds);

                for ($pm = $leadMonth; $pm <= 12; $pm++) {
                    $pStart = sprintf('%04d-%02d-01 00:00:00', $year, $pm);
                    $pEnd = date('Y-m-d H:i:s', strtotime($pStart . ' +1 month'));

                    $wStats = $this->invoiceStats($withLeadConvertedIds, $pStart, $pEnd);
                    $wAmt = 0.0;
                    $wCust = 0;
                    foreach ($withLeadConvertedIds as $cid) {
                        $row = $wStats[$cid] ?? $wStats[(string) $cid] ?? null;
                        $amt = (float) ($row->invoice_total ?? 0);
                        if ($amt > 0) {
                            $wCust++;
                            $wAmt += $amt;
                        }
                    }
                    $withCounts[$pm] = $wCust;
                    $withAmounts[$pm] = $wAmt;
                    $withPaidAmount += $wAmt;

                    $bStats = $this->invoiceStats($withoutLeadConvertedIds, $pStart, $pEnd);
                    $bAmt = 0.0;
                    $bCust = 0;
                    foreach ($withoutLeadConvertedIds as $cid) {
                        $row = $bStats[$cid] ?? $bStats[(string) $cid] ?? null;
                        $amt = (float) ($row->invoice_total ?? 0);
                        if ($amt > 0) {
                            $bCust++;
                            $bAmt += $amt;
                        }
                    }
                    $withoutCounts[$pm] = $bCust;
                    $withoutAmounts[$pm] = $bAmt;
                    $withoutPaidAmount += $bAmt;
                }

                for ($pm = 1; $pm <= 12; $pm++) {
                    if ($withCounts[$pm] > 0) {
                        $convertedPartsWithLead[] = [
                            'month' => $pm,
                            'label' => self::MONTH_LABELS[$pm],
                            'count' => $withCounts[$pm],
                            'amount' => round($withAmounts[$pm], 2),
                        ];
                    }
                    if ($withoutCounts[$pm] > 0) {
                        $convertedPartsWithoutLead[] = [
                            'month' => $pm,
                            'label' => self::MONTH_LABELS[$pm],
                            'count' => $withoutCounts[$pm],
                            'amount' => round($withoutAmounts[$pm], 2),
                        ];
                    }
                }

                // Quotes / Invoices / Unsuccessful = With Lead only (matched leads)
                $quotesWithLead = (int) ($funnel['quotes_sent'] ?? 0);
                $invoicesWithLead = (int) ($funnel['invoices_sent'] ?? 0);

                // Month Sale / Month Paid: only reps who were e-comm DURING this month
                // (not the whole year — Oct joiners like Paul/Ethan must not appear in Jan).
                $monthEcomIds = $this->ecommerceSaleRepIds($start, $end);
                $period = $this->ecomMonthPeriodSale($start, $end, $monthEcomIds);
                $monthSale = (float) ($period['invoice_total'] ?? 0);
                $monthPaid = (float) ($period['payment_received'] ?? 0);
                $monthPaidByRep = $period['payment_by_rep'] ?? [];
            } else {
                $quotesWithLead = 0;
                $invoicesWithLead = 0;
            }

            $byMonthCounts = [];
            $byMonthAmounts = [];
            for ($pm = 1; $pm <= 12; $pm++) {
                $byMonthCounts[$pm] = $withCounts[$pm] + $withoutCounts[$pm];
                $byMonthAmounts[$pm] = $withAmounts[$pm] + $withoutAmounts[$pm];
            }
            $convertedTotal = $withTotal + $withoutTotal;
            $convertedPaidAmount = $withPaidAmount + $withoutPaidAmount;
            $convertedParts = array_merge($convertedPartsWithLead, $convertedPartsWithoutLead);

            // New Converted count = View C (A+B).
            // $ = Converted "Invoice in {this month}" (With+Without): Sep lead + Sep customer →
            // us month ki jitni bhi eligible invoices (2, 3, …) sab sum — pehli invoice nahi.
            $newConvertedIds = [];
            $newConvertedAmount = 0.0;
            $newConverted = 0;
            if (!$isFuture) {
                $cohortIds = array_values(array_unique(array_merge($fromLeadEcomIds, $withoutLeadIds)));
                if (!empty($cohortIds)) {
                    $monthInv = $this->invoiceStats($cohortIds, $start, $end);
                    $monthPay = $this->paymentStats($cohortIds, $start, $end);
                    $lifePay = $this->paymentStats($cohortIds);
                    $fromLookup = array_fill_keys($fromLeadEcomIds, true);

                    foreach ($cohortIds as $cid) {
                        $cid = (int) $cid;
                        $mInv = (float) (($monthInv[$cid] ?? $monthInv[(string) $cid] ?? null)->invoice_total ?? 0);
                        $mPay = (float) (($monthPay[$cid] ?? $monthPay[(string) $cid] ?? null)->payment_received ?? 0);
                        $lPay = (float) (($lifePay[$cid] ?? $lifePay[(string) $cid] ?? null)->payment_received ?? 0);
                        $isFromLead = isset($fromLookup[$cid]);
                        if (!$isFromLead && $mInv <= 0 && $mPay <= 0 && $lPay <= 0) {
                            continue;
                        }
                        $newConvertedIds[] = $cid;
                    }
                    $newConverted = count($newConvertedIds);
                }
                // Exact same $ as Converted Invoice-in-{month} (all invoices that month, not first only)
                $newConvertedAmount = round(
                    (float) ($withAmounts[$m] ?? 0) + (float) ($withoutAmounts[$m] ?? 0),
                    2
                );
            }

            $quotesTotal = $quotesWithLead;
            $invoicesTotal = $invoicesWithLead;
            $unsuccessfulCount = (int) ($funnel['unsuccessful'] ?? 0);

            $row = [
                'month' => $m,
                'label' => $label,
                'year_month' => sprintf('%s %d', $label, $year),
                'is_future' => $isFuture,
                'has_lead_file' => $hasLeads,
                'total_leads' => (int) $funnel['total_leads'],
                'matched_customers' => (int) $funnel['matched_customers'],
                // New Converted = same as View C (A+B new e-comm eligible month sale)
                'new_converted' => $newConverted,
                'new_converted_amount' => $newConvertedAmount,
                // Converted total + With Lead / Without Lead breakdown
                'converted_paid' => $convertedTotal,
                'converted_paid_amount' => round($convertedPaidAmount, 2),
                'converted_with_lead' => $withTotal,
                'converted_with_lead_amount' => round($withPaidAmount, 2),
                'converted_without_lead' => $withoutTotal,
                'converted_without_lead_amount' => round($withoutPaidAmount, 2),
                'converted_by_month' => $byMonthCounts,
                'converted_parts' => $convertedParts,
                'converted_parts_with_lead' => $convertedPartsWithLead,
                'converted_parts_without_lead' => $convertedPartsWithoutLead,
                'quotes_sent' => $quotesTotal,
                'quotes_with_lead' => $quotesWithLead,
                'invoices_sent' => $invoicesTotal,
                'invoices_with_lead' => $invoicesWithLead,
                'unsuccessful' => $unsuccessfulCount,
                'converted' => $convertedTotal,
                'matched_ecom' => 0,
                'ecom_customers_created' => 0,
                'ecom_invoice_total' => 0.0,
                'ecom_payment_received' => 0.0,
                'ecom_from_leads_count' => 0,
                'ecom_from_leads_sale' => 0.0,
                'ecom_without_leads_count' => 0,
                'ecom_without_leads_sale' => 0.0,
                'ecom_month_period_sale' => round($monthSale, 2),
                'ecom_month_period_paid' => round($monthPaid, 2),
                'ecom_month_period_paid_by_rep' => $monthPaidByRep,
            ];

            if (!$isFuture) {
                $ytd['total_leads'] += $row['total_leads'];
                $ytd['matched_customers'] += $row['matched_customers'];
                $ytd['new_converted'] += $row['new_converted'];
                $ytd['new_converted_amount'] += $row['new_converted_amount'];
                $ytd['converted_paid'] += $row['converted_paid'];
                $ytd['converted_paid_amount'] += $row['converted_paid_amount'];
                $ytd['quotes_sent'] += $row['quotes_sent'];
                $ytd['invoices_sent'] += $row['invoices_sent'];
                $ytd['unsuccessful'] += $row['unsuccessful'];
                $ytd['converted'] += $row['converted'];
                $ytd['ecom_month_period_sale'] += $row['ecom_month_period_sale'];
                $ytd['ecom_month_period_paid'] += $row['ecom_month_period_paid'];
            }

            $months[] = $row;
        }

        $ytd['converted_paid_amount'] = round($ytd['converted_paid_amount'], 2);
        $ytd['new_converted_amount'] = round($ytd['new_converted_amount'], 2);
        $ytd['ecom_month_period_sale'] = round($ytd['ecom_month_period_sale'], 2);
        $ytd['ecom_month_period_paid'] = round($ytd['ecom_month_period_paid'], 2);

        return [
            'year' => $year,
            'months' => $months,
            'ytd' => $ytd,
        ];
    }

    /**
     * Month lead funnel from Excel Created Time leads:
     * Converted = matched customer with payment in this month (payment date).
     * Quotes / Invoices = matched customers who ever got quote (4/5) / invoice.
     * Unsuccessful = lead with no ERP customer match.
     */
    private function leadMonthFunnelStats(array $leads, string $monthStart, string $monthEnd): array
    {
        $customersByEmail = $this->customersByEmail();
        $customersByPhone = $this->customersByPhone();

        $matchedIds = [];
        $unsuccessful = 0;
        $totalLeads = 0;

        foreach ($leads as &$lead) {
            $totalLeads++; // all Excel leads
            if ($this->isTestEmail($lead['email'] ?? '') || $this->isTestPhone($lead['phone'] ?? '')) {
                continue;
            }
            $customer = $this->matchCustomer($lead, $customersByEmail, $customersByPhone);
            if (!$customer) {
                $unsuccessful++;
                continue;
            }
            $matchedIds[(int) $customer->id] = true;
        }
        unset($lead);

        return $this->funnelStatsForMatchedIds(array_keys($matchedIds), $totalLeads, $unsuccessful, $monthStart, $monthEnd);
    }

    /**
     * Eligible month sale for customers = paid manual OR production invoices (same as View A/B/C).
     */
    private function eligibleMonthSaleSumForCustomers(array $customerIds, ?string $from = null, ?string $to = null): float
    {
        $customerIds = array_values(array_unique(array_map('intval', $customerIds)));
        if (empty($customerIds)) {
            return 0.0;
        }

        try {
            $stats = $this->invoiceStats($customerIds, $from, $to);
            $sum = 0.0;
            foreach ($customerIds as $cid) {
                $row = $stats[$cid] ?? $stats[(string) $cid] ?? null;
                $sum += (float) ($row->invoice_total ?? 0);
            }
            return round($sum, 2);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    /**
     * Per-customer eligible invoice totals by month (within report year).
     * [customer_id => [month => amount, ...]]
     * Invoice date = invoices.date (fallback created_at). Same eligible scope as View A/B/C.
     */
    private function yearInvoiceTotalsByMonth(array $customerIds, int $reportYear): array
    {
        $customerIds = array_values(array_unique(array_map('intval', $customerIds)));
        if (empty($customerIds)) {
            return [];
        }

        $yearStart = sprintf('%04d-01-01 00:00:00', $reportYear);
        $yearEnd = sprintf('%04d-01-01 00:00:00', $reportYear + 1);

        try {
            $query = DB::table('invoices')
                ->whereIn('customer_id', $customerIds)
                ->whereNull('deleted_at');
            $this->applyEligibleSaleInvoiceScope($query, 'invoices');
            $allInvs = $query
                ->where(function ($q) use ($yearStart, $yearEnd) {
                    $q->where(function ($q2) use ($yearStart, $yearEnd) {
                        $q2->where('date', '>=', $yearStart)->where('date', '<', $yearEnd);
                    })->orWhere(function ($q3) use ($yearStart, $yearEnd) {
                        $q3->where(function ($q4) use ($yearStart, $yearEnd) {
                            $q4->whereNull('date')->orWhere('date', '');
                        })->where('created_at', '>=', $yearStart)->where('created_at', '<', $yearEnd);
                    });
                })
                ->select('customer_id', 'date', 'created_at', 'total')
                ->get();
        } catch (\Throwable $e) {
            return [];
        }

        $byCid = [];
        foreach ($allInvs as $inv) {
            $cid = (int) $inv->customer_id;
            $raw = trim((string) ($inv->date ?? ''));
            if ($raw === '') {
                $raw = (string) ($inv->created_at ?? '');
            }
            $ts = strtotime($raw);
            if ($ts === false) {
                continue;
            }
            $pm = (int) date('n', $ts);
            $py = (int) date('Y', $ts);
            if ($py !== $reportYear || $pm < 1 || $pm > 12) {
                continue;
            }
            $byCid[$cid][$pm] = ($byCid[$cid][$pm] ?? 0) + (float) $inv->total;
        }

        return $byCid;
    }

    /**
     * First eligible invoice month on/after $fromMonth + invoice $ that month.
     * Sep leads cannot convert in Jan/Jul — only invoice months >= lead month.
     */
    private function firstInvoiceMonthByCustomers(array $customerIds, int $reportYear, int $fromMonth = 1): array
    {
        $fromMonth = max(1, min(12, $fromMonth));
        $byCid = $this->yearInvoiceTotalsByMonth($customerIds, $reportYear);
        $out = [];
        foreach ($byCid as $cid => $byMonth) {
            for ($pm = $fromMonth; $pm <= 12; $pm++) {
                $amt = (float) ($byMonth[$pm] ?? 0);
                if ($amt <= 0) {
                    continue;
                }
                $out[(int) $cid] = [
                    'month' => $pm,
                    'year' => $reportYear,
                    'amount' => round($amt, 2),
                ];
                break;
            }
        }

        return $out;
    }

    /** @deprecated Use firstInvoiceMonthByCustomers — kept for any leftover callers */
    private function firstPaymentMonthByCustomers(array $customerIds, int $reportYear, int $fromMonth = 1): array
    {
        return $this->firstInvoiceMonthByCustomers($customerIds, $reportYear, $fromMonth);
    }

    /** Count distinct customers with Quote/Estimate (4/5) or invoice among given IDs. */
    private function quotesAndInvoicesCountForCustomers(array $customerIds): array
    {
        $customerIds = array_values(array_unique(array_map('intval', $customerIds)));
        if (empty($customerIds)) {
            return ['quotes' => 0, 'invoices' => 0];
        }

        try {
            $quotes = (int) DB::table('us_customer_order_latests')
                ->whereIn('customer_id', $customerIds)
                ->where('status_order', 4)
                ->selectRaw('COUNT(DISTINCT customer_id) as c')
                ->value('c');

            $invoices = (int) DB::table('invoices')
                ->whereIn('customer_id', $customerIds)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereNull('delete_status')->orWhere('delete_status', 0)->orWhere('delete_status', '');
                })
                ->where('status', 2)
                ->where(function ($q) {
                    $q->whereNull('invoice_type')->orWhere('invoice_type', 0);
                })
                ->selectRaw('COUNT(DISTINCT customer_id) as c')
                ->value('c');
        } catch (\Throwable $e) {
            return ['quotes' => 0, 'invoices' => 0];
        }

        return ['quotes' => $quotes, 'invoices' => $invoices];
    }

    /** Quotes/Invoices = ever (for that month's matched leads). Converted handled separately via first payment. */
    private function funnelStatsForMatchedIds(
        array $matchedIdList,
        int $totalLeads,
        int $unsuccessful,
        string $monthStart,
        string $monthEnd
    ): array {
        $matchedIdList = array_values(array_unique(array_map('intval', $matchedIdList)));
        $convertedPaid = 0;
        $convertedPaidAmount = 0.0;
        $quotesSent = 0;
        $invoicesSent = 0;

        if (!empty($matchedIdList)) {
            try {
                $pay = $this->paymentStats($matchedIdList, $monthStart, $monthEnd);
                foreach ($matchedIdList as $cid) {
                    $row = $pay[$cid] ?? $pay[(string) $cid] ?? null;
                    $amount = (float) ($row->payment_received ?? 0);
                    if ($amount > 0) {
                        $convertedPaid++;
                        $convertedPaidAmount += $amount;
                    }
                }

                // Quote only (status_order = 4) — not Estimate (5)
                $quotesSent = (int) DB::table('us_customer_order_latests')
                    ->whereIn('customer_id', $matchedIdList)
                    ->where('status_order', 4)
                    ->selectRaw('COUNT(DISTINCT customer_id) as c')
                    ->value('c');

                $invoicesSent = (int) DB::table('invoices')
                    ->whereIn('customer_id', $matchedIdList)
                    ->whereNull('deleted_at')
                    ->where(function ($q) {
                        $q->whereNull('delete_status')->orWhere('delete_status', 0)->orWhere('delete_status', '');
                    })
                    ->where('status', 2)
                    ->where(function ($q) {
                        $q->whereNull('invoice_type')->orWhere('invoice_type', 0);
                    })
                    ->selectRaw('COUNT(DISTINCT customer_id) as c')
                    ->value('c');
            } catch (\Throwable $e) {
                // Keep lead/match/unsuccessful counts even if payment/quote queries fail
            }
        }

        return [
            'total_leads' => $totalLeads,
            'matched_customers' => count($matchedIdList),
            'converted_paid' => $convertedPaid,
            'converted_paid_amount' => round($convertedPaidAmount, 2),
            'quotes_sent' => $quotesSent,
            'invoices_sent' => $invoicesSent,
            'unsuccessful' => $unsuccessful,
        ];
    }

    private function loadLeadsForMonth(int $month, int $year): ?array
    {
        $slug = self::MONTH_SLUGS[$month] ?? null;
        if (!$slug) {
            return null;
        }

        $path = $this->resolveLeadFilePathForSlug($slug);
        if (!$path) {
            $fileName = ($slug === 'september') ? self::LEAD_FILE_NAME : ('ecomm-lead-' . $slug . '.xlsx');
            $url = ($slug === 'september')
                ? self::LEAD_FILE_URL
                : ('https://erp.print247.us/storage/ecomm-lead-' . $slug . '.xlsx');
            try {
                $response = Http::timeout(60)->get($url);
                if ($response->successful() && strlen($response->body()) > 100) {
                    $dir = storage_path('app/public');
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    $path = $dir . DIRECTORY_SEPARATOR . $fileName;
                    file_put_contents($path, $response->body());
                }
            } catch (\Throwable $e) {
                $path = null;
            }
        }

        if (!$path || !is_file($path)) {
            return null;
        }

        return $this->parseLeadsFromExcel($path);
    }

    private function resolveLeadFilePathForSlug(string $slug): ?string
    {
        // September (and current lead file) = ecomm-lead.xlsx
        $names = ($slug === 'september')
            ? [self::LEAD_FILE_NAME, 'ecomm-lead-september.xlsx']
            : ['ecomm-lead-' . $slug . '.xlsx'];

        $candidates = [];
        foreach ($names as $name) {
            $candidates[] = public_path('storage/' . $name);
            $candidates[] = storage_path('app/public/' . $name);
            $candidates[] = storage_path('app/' . $name);
            $candidates[] = base_path('storage/' . $name);
        }
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    private function summarizeLeadsAgainstCustomers(array $leads, string $monthStart, string $monthEnd, array $ecomIds): array
    {
        $customersByEmail = $this->customersByEmail();
        $customersByPhone = $this->customersByPhone();
        $ecomLookup = array_flip($ecomIds);
        $monthStartTs = strtotime($monthStart);
        $monthEndTs = strtotime($monthEnd);

        $matched = [];
        $matchedEcom = [];
        $converted = [];
        $convertedEcom = [];
        $repeat = [];
        $unsuccessful = 0;

        foreach ($leads as &$lead) {
            if ($this->isTestEmail($lead['email'] ?? '') || $this->isTestPhone($lead['phone'] ?? '')) {
                continue;
            }
            $customer = $this->matchCustomer($lead, $customersByEmail, $customersByPhone);
            if (!$customer) {
                $unsuccessful++;
                continue;
            }
            $matched[$customer->id] = true;
            $repId = (int) ($customer->sale_representative ?? 0);
            $isEcom = $repId && isset($ecomLookup[$repId]);
            if ($isEcom) {
                $matchedEcom[$customer->id] = true;
            }
            $cTs = $customer->created_at ? strtotime((string) $customer->created_at) : false;
            if ($cTs && $cTs >= $monthStartTs && $cTs < $monthEndTs) {
                $converted[$customer->id] = true;
                if ($isEcom) {
                    $convertedEcom[$customer->id] = true;
                }
            } elseif ($cTs && $cTs < $monthStartTs) {
                $repeat[$customer->id] = true;
            } else {
                $converted[$customer->id] = true;
                if ($isEcom) {
                    $convertedEcom[$customer->id] = true;
                }
            }
        }
        unset($lead);

        // Converted count/sale = e-comm sale rep only (same rule as Converted tab)
        $convertedEcomIds = array_keys($convertedEcom);
        $invoiceTotal = 0.0;
        $paymentReceived = 0.0;
        if (!empty($convertedEcomIds)) {
            $inv = $this->invoiceStats($convertedEcomIds);
            $pay = $this->paymentStats($convertedEcomIds);
            foreach ($convertedEcomIds as $cid) {
                $invoiceTotal += (float) ($inv[$cid]->invoice_total ?? 0);
                $paymentReceived += (float) ($pay[$cid]->payment_received ?? 0);
            }
        }

        return [
            'total_leads' => count($leads),
            'matched_customers' => count($matched),
            'matched_ecom' => count($matchedEcom),
            'converted' => count($convertedEcom),
            'converted_ecom_ids' => $convertedEcomIds,
            'converted_ecom_count' => count($convertedEcomIds),
            'ecom_from_leads_sale' => round($invoiceTotal, 2),
            'ecom_from_leads_paid' => round($paymentReceived, 2),
            'repeat' => count($repeat),
            'unsuccessful' => $unsuccessful,
            'invoice_total' => round($invoiceTotal, 2),
            'payment_received' => round($paymentReceived, 2),
        ];
    }

    private function emptyCustomerSaleBucket(): array
    {
        return [
            'rows' => [],
            'by_user' => [],
            'by_user_sales' => [],
            'totals' => [
                'invoice_count' => 0,
                'invoice_total' => 0.0,
                'payment_received' => 0.0,
                'production_order_count' => 0,
                'production_amount' => 0.0,
                'customers_with_sale' => 0,
            ],
        ];
    }

    /**
     * E-comm sale reps from user_ecom_role_periods (no static name lists).
     * Optional $from/$to = who was e-comm during that period.
     *
     * @return int[]
     */
    private function ecommerceSaleRepIds(?string $from = null, ?string $to = null): array
    {
        return app(\App\Services\EcomSaleRepHistory::class)->idsActiveDuring($from, $to);
    }

    private function mapCustomerRowsForExport(array $rows): array
    {
        return array_map(function ($r) {
            return [
                'lead_name' => '',
                'lead_owner' => '',
                'lead_phone' => '',
                'lead_email' => '',
                'lead_source' => $r['in_lead_file'] === 'Yes' ? 'In lead file' : 'Not in lead file',
                'match_by' => '',
                'customer_id' => $r['customer_id'],
                'customer_name' => $r['customer_name'],
                'company_name' => $r['company_name'],
                'customer_email' => $r['customer_email'],
                'customer_phone' => $r['customer_phone'],
                'customer_created_at' => $r['customer_created_at'],
                'sale_rep_name' => $r['sale_rep'] ?? ($r['ecom_user'] ?? ''),
                'invoice_count' => $r['invoice_count'],
                'invoice_total' => $r['invoice_total'],
                'invoice_nos' => $r['invoice_nos'],
                'payment_count' => $r['payment_count'],
                'payment_received' => $r['payment_received'],
                'has_payment' => $r['payment_received'] > 0 ? 'Yes' : 'No',
                'month_invoice_count' => $r['month_invoice_count'] ?? 0,
                'month_invoice_total' => $r['month_invoice_total'] ?? 0,
                'month_payment_count' => $r['month_payment_count'] ?? 0,
                'month_payment_received' => $r['month_payment_received'] ?? 0,
                'production_order_count' => $r['production_order_count'],
                'production_amount' => $r['production_amount'],
                'production_order_nos' => $r['production_order_nos'],
            ];
        }, $rows);
    }

    /**
     * One row per customer_id. Extra leads for the same customer merge into lead_source.
     */
    private function uniqueRowsByCustomerId(array $rows): array
    {
        $seen = [];
        $out = [];

        foreach ($rows as $row) {
            $cid = (int) ($row['customer_id'] ?? 0);
            if ($cid < 1) {
                $out[] = $row;
                continue;
            }

            if (isset($seen[$cid])) {
                $idx = $seen[$cid];
                $src = trim((string) ($row['lead_source'] ?? ''));
                if ($src !== '') {
                    $existing = trim((string) ($out[$idx]['lead_source'] ?? ''));
                    if ($existing === '') {
                        $out[$idx]['lead_source'] = $src;
                    } elseif (stripos($existing, $src) === false) {
                        $out[$idx]['lead_source'] = $existing . ', ' . $src;
                    }
                }
                $match = trim((string) ($row['match_by'] ?? ''));
                if ($match !== '') {
                    $existingMatch = trim((string) ($out[$idx]['match_by'] ?? ''));
                    if ($existingMatch === '') {
                        $out[$idx]['match_by'] = $match;
                    } elseif (stripos($existingMatch, $match) === false) {
                        $out[$idx]['match_by'] = $existingMatch . ', ' . $match;
                    }
                }
                continue;
            }

            $seen[$cid] = count($out);
            $out[] = $row;
        }

        return $out;
    }

    /**
     * New customers in period: $ecommerceOnly=true => e-comm reps, false => other sale reps.
     */
    private function newCustomersBySaleRepType(
        array $matchedCustomerIds,
        bool $ecommerceOnly,
        ?string $from = null,
        ?string $to = null
    ): array {
        $from = $from ?: self::REPORT_MONTH_START;
        $ecomIds = $this->ecommerceSaleRepIds($from, $to);
        $empty = $this->emptyCustomerSaleBucket();

        $query = DB::table('customers')
            ->select('id', 'name', 'last_name', 'company_name', 'email', 'phone_no', 'mobile', 'sale_representative', 'created_at')
            ->where('created_at', '>=', $from);
        if ($to) {
            $query->where('created_at', '<', $to);
        }

        if ($ecommerceOnly) {
            if (empty($ecomIds)) {
                return $empty;
            }
            $query->whereIn('sale_representative', $ecomIds);
        } else {
            $query->where(function ($q) use ($ecomIds) {
                $q->whereNull('sale_representative');
                if (!empty($ecomIds)) {
                    $q->orWhereNotIn('sale_representative', $ecomIds);
                }
            });
        }

        $customers = $query->orderBy('created_at')->get();
        if ($customers->isEmpty()) {
            return $empty;
        }

        $repIds = $customers->pluck('sale_representative')->filter()->unique()->values()->all();
        $repNames = empty($repIds)
            ? []
            : DB::table('users')->whereIn('id', $repIds)->pluck('name', 'id')->all();

        $ids = $customers->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        $invoiceStats = $this->invoiceStats($ids);
        $paymentStats = $this->paymentStats($ids);
        $monthInvoiceStats = ($from && $to) ? $this->invoiceStats($ids, $from, $to) : [];
        $monthPaymentStats = ($from && $to) ? $this->paymentStats($ids, $from, $to) : [];
        $productionStats = $this->productionStats($ids);

        $rows = [];
        $byUser = [];
        $byUserSales = [];
        $totals = $empty['totals'];
        $totals['month_invoice_total'] = 0.0;
        $totals['month_payment_received'] = 0.0;

        foreach ($customers as $c) {
            $userName = $c->sale_representative
                ? ($repNames[$c->sale_representative] ?? ('User #' . $c->sale_representative))
                : 'Unassigned';
            $byUser[$userName] = ($byUser[$userName] ?? 0) + 1;

            $inv = $invoiceStats[$c->id] ?? null;
            $pay = $paymentStats[$c->id] ?? null;
            $prod = $productionStats[$c->id] ?? null;
            $mInv = $monthInvoiceStats[$c->id] ?? null;
            $mPay = $monthPaymentStats[$c->id] ?? null;

            $invoiceCount = (int) ($inv->invoice_count ?? 0);
            $invoiceTotal = (float) ($inv->invoice_total ?? 0);
            $paymentReceived = (float) ($pay->payment_received ?? 0);
            $productionCount = (int) ($prod->production_order_count ?? 0);
            $productionAmount = (float) ($prod->production_amount ?? 0);
            $monthInvoiceTotal = (float) ($mInv->invoice_total ?? 0);
            $monthPaymentReceived = (float) ($mPay->payment_received ?? 0);
            $monthInvoiceCount = (int) ($mInv->invoice_count ?? 0);
            $monthPaymentCount = (int) ($mPay->payment_count ?? 0);

            $totals['invoice_count'] += $invoiceCount;
            $totals['invoice_total'] += $invoiceTotal;
            $totals['payment_received'] += $paymentReceived;
            $totals['month_invoice_total'] += $monthInvoiceTotal;
            $totals['month_payment_received'] += $monthPaymentReceived;
            $totals['production_order_count'] += $productionCount;
            $totals['production_amount'] += $productionAmount;
            if ($invoiceCount > 0 || $paymentReceived > 0 || $productionCount > 0) {
                $totals['customers_with_sale']++;
            }

            if (!isset($byUserSales[$userName])) {
                $byUserSales[$userName] = [
                    'invoice_total' => 0.0,
                    'payment_received' => 0.0,
                    'month_invoice_total' => 0.0,
                    'month_payment_received' => 0.0,
                    'production_amount' => 0.0,
                ];
            }
            $byUserSales[$userName]['invoice_total'] += $invoiceTotal;
            $byUserSales[$userName]['payment_received'] += $paymentReceived;
            $byUserSales[$userName]['month_invoice_total'] += $monthInvoiceTotal;
            $byUserSales[$userName]['month_payment_received'] += $monthPaymentReceived;
            $byUserSales[$userName]['production_amount'] += $productionAmount;

            $rows[] = [
                'customer_id' => (int) $c->id,
                'customer_name' => trim(($c->name ?? '') . ' ' . ($c->last_name ?? '')),
                'company_name' => $c->company_name ?? '',
                'customer_email' => $c->email ?? '',
                'customer_phone' => $c->phone_no ?: ($c->mobile ?? ''),
                'customer_created_at' => $c->created_at ? date('M j, Y g:i A', strtotime((string) $c->created_at)) : '',
                'sale_rep' => $userName,
                'ecom_user' => $userName,
                'in_lead_file' => isset($matchedCustomerIds[(int) $c->id]) ? 'Yes' : 'No',
                'invoice_count' => $invoiceCount,
                'invoice_total' => round($invoiceTotal, 2),
                'invoice_nos' => $inv->invoice_nos ?? '',
                'payment_count' => (int) ($pay->payment_count ?? 0),
                'payment_received' => round($paymentReceived, 2),
                'month_invoice_count' => $monthInvoiceCount,
                'month_invoice_total' => round($monthInvoiceTotal, 2),
                'month_payment_count' => $monthPaymentCount,
                'month_payment_received' => round($monthPaymentReceived, 2),
                'production_order_count' => $productionCount,
                'production_amount' => round($productionAmount, 2),
                'production_order_nos' => $prod->production_order_nos ?? '',
            ];
        }

        arsort($byUser);
        foreach ($byUserSales as $k => $v) {
            $byUserSales[$k] = array_map(function ($n) {
                return round($n, 2);
            }, $v);
        }

        $totals['invoice_total'] = round($totals['invoice_total'], 2);
        $totals['payment_received'] = round($totals['payment_received'], 2);
        $totals['month_invoice_total'] = round($totals['month_invoice_total'], 2);
        $totals['month_payment_received'] = round($totals['month_payment_received'], 2);
        $totals['production_amount'] = round($totals['production_amount'], 2);

        return ['rows' => $rows, 'by_user' => $byUser, 'by_user_sales' => $byUserSales, 'totals' => $totals];
    }

    private function loadLeads(): array
    {
        $leads = $this->loadAllLeadsCached();
        if ($this->resolveLeadFilePath() === null && empty($leads)) {
            abort(404, 'Lead Excel file not found. Place ecomm-lead.xlsx in public/storage or storage/app/public.');
        }

        return $leads;
    }

    /** Parse ecomm-lead.xlsx once per request (all months filter by Created Time). */
    private function loadAllLeadsCached(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $path = $this->resolveLeadFilePath();
        if (!$path) {
            $path = $this->downloadLeadFile();
        }
        if (!$path || !is_file($path)) {
            $cache = [];
            return $cache;
        }

        $parsed = $this->parseLeadsFromExcel($path);
        if (empty($parsed)) {
            // Corrupt/empty local file — re-download from live URL
            $fresh = $this->downloadLeadFile();
            if ($fresh && is_file($fresh)) {
                $parsed = $this->parseLeadsFromExcel($fresh);
            }
        }

        $cache = $parsed ?: [];

        return $cache;
    }

    private function parseLeadsFromExcel(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        // New format: Lead Name | Company | Lead Owner | Phone | Email | Tag | Lead Source | Created Time
        // Old format: Full Name | Lead Owner | Phone | Email | Lead Source | Created Time
        $headerRow = null;
        foreach ($rows as $idx => $row) {
            $vals = array_map(function ($v) {
                return strtolower(trim((string) $v));
            }, $row);
            $hasName = in_array('lead name', $vals, true) || in_array('full name', $vals, true);
            $hasContact = in_array('email', $vals, true) || in_array('phone', $vals, true);
            if ($hasName && $hasContact) {
                $headerRow = $idx;
                break;
            }
        }

        if ($headerRow === null) {
            return [];
        }

        $map = [];
        foreach ($rows[$headerRow] as $col => $label) {
            $key = strtolower(trim((string) $label));
            if ($key !== '') {
                $map[$key] = $col;
            }
        }

        $nameCol = $map['lead name'] ?? ($map['full name'] ?? null);
        $ownerCol = $map['lead owner'] ?? null;
        $phoneCol = $map['phone'] ?? null;
        $emailCol = $map['email'] ?? null;
        $sourceCol = $map['lead source'] ?? null;
        $createdCol = $map['created time'] ?? null;
        $companyCol = $map['company'] ?? null;
        $tagCol = $map['tag'] ?? null;

        $leads = [];
        foreach ($rows as $idx => $row) {
            if ($idx <= $headerRow) {
                continue;
            }

            $fullName = $nameCol ? trim((string) ($row[$nameCol] ?? '')) : '';
            $email = $emailCol ? trim((string) ($row[$emailCol] ?? '')) : '';
            $phone = $phoneCol ? trim((string) ($row[$phoneCol] ?? '')) : '';

            if ($fullName === '' && $email === '' && $phone === '') {
                continue;
            }

            // Strip trailing " Subscriber" noise from newsletter names when present
            $displayName = preg_replace('/\s+Subscriber$/i', '', $fullName) ?: $fullName;

            $leads[] = [
                'full_name' => $displayName,
                'lead_owner' => $ownerCol ? trim((string) ($row[$ownerCol] ?? '')) : '',
                'phone' => $phone,
                'email' => $email,
                'lead_source' => $sourceCol ? trim((string) ($row[$sourceCol] ?? '')) : '',
                'created_time' => $createdCol ? trim((string) ($row[$createdCol] ?? '')) : '',
                'company' => $companyCol ? trim((string) ($row[$companyCol] ?? '')) : '',
                'tag' => $tagCol ? trim((string) ($row[$tagCol] ?? '')) : '',
            ];
        }

        return $leads;
    }

    private function resolveLeadFilePath(): ?string
    {
        $candidates = [
            public_path('storage/' . self::LEAD_FILE_NAME),
            storage_path('app/public/' . self::LEAD_FILE_NAME),
            storage_path('app/' . self::LEAD_FILE_NAME),
            base_path('storage/' . self::LEAD_FILE_NAME),
            // Legacy filename fallback
            public_path('storage/ecomm-lead-september.xlsx'),
            storage_path('app/public/ecomm-lead-september.xlsx'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function downloadLeadFile(): ?string
    {
        try {
            $response = Http::timeout(120)->get(self::LEAD_FILE_URL);
            if (!$response->successful()) {
                return null;
            }

            $dir = storage_path('app/public');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            $path = $dir . DIRECTORY_SEPARATOR . self::LEAD_FILE_NAME;
            file_put_contents($path, $response->body());

            $publicDir = public_path('storage');
            if (is_dir($publicDir)) {
                @file_put_contents($publicDir . DIRECTORY_SEPARATOR . self::LEAD_FILE_NAME, $response->body());
            }

            return is_file($path) ? $path : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function customersByEmail(): Collection
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $cache = DB::table('customers')
            ->select('id', 'name', 'last_name', 'company_name', 'email', 'phone_no', 'mobile', 'whatsapp', 'sale_representative', 'created_at')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get()
            ->filter(function ($c) {
                return !$this->isTestEmail($c->email);
            })
            ->groupBy(function ($c) {
                return $this->normalizeEmail($c->email);
            });

        return $cache;
    }

    private function customersByPhone(): Collection
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $customers = DB::table('customers')
            ->select('id', 'name', 'last_name', 'company_name', 'email', 'phone_no', 'mobile', 'whatsapp', 'sale_representative', 'created_at')
            ->where(function ($q) {
                $q->whereNotNull('phone_no')->where('phone_no', '!=', '')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('mobile')->where('mobile', '!=', '');
                    })
                    ->orWhere(function ($q3) {
                        $q3->whereNotNull('whatsapp')->where('whatsapp', '!=', '');
                    });
            })
            ->get();

        $map = collect();
        foreach ($customers as $c) {
            foreach ([$c->phone_no, $c->mobile, $c->whatsapp] as $phone) {
                $key = $this->normalizePhone($phone);
                if ($key === '') {
                    continue;
                }
                if (!$map->has($key)) {
                    $map[$key] = collect();
                }
                $map[$key]->push($c);
            }
        }

        $cache = $map;
        return $cache;
    }

    private function matchCustomer(array &$lead, Collection $byEmail, Collection $byPhone)
    {
        $emailKey = $this->normalizeEmail($lead['email'] ?? '');
        // Skip email match for test/dummy emails — avoid wrong customer matches
        if ($emailKey !== '' && !$this->isTestEmail($emailKey) && $byEmail->has($emailKey)) {
            $lead['_match_by'] = 'email';
            return $byEmail[$emailKey]->first();
        }

        $phoneKey = $this->normalizePhone($lead['phone'] ?? '');
        if ($phoneKey !== '' && !$this->isTestPhone($phoneKey) && $byPhone->has($phoneKey)) {
            $lead['_match_by'] = 'phone';
            return $byPhone[$phoneKey]->first();
        }

        return null;
    }

    /**
     * Sale invoice = paid manual (po_num=manual + payment_status=2)
     * OR invoice with order in production (us_customer_order.new_status=3).
     */
    private function applyEligibleSaleInvoiceScope($query, string $alias = 'invoices')
    {
        $c = function (string $col) use ($alias) {
            return $alias . '.' . $col;
        };
        $invoiceId = $c('id');

        $query->where(function ($q) use ($c) {
            $q->whereNull($c('delete_status'))
                ->orWhere($c('delete_status'), 0)
                ->orWhere($c('delete_status'), '');
        })
            ->where($c('status'), 2)
            ->where(function ($q) use ($c) {
                $q->whereNull($c('invoice_type'))->orWhere($c('invoice_type'), 0);
            })
            ->where(function ($q) use ($c) {
                $q->whereNull($c('po_num'))->orWhere($c('po_num'), '!=', 'merge');
            })
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('invoices', 'manual_cancel_tag'),
                function ($q) use ($c) {
                    $q->where(function ($q2) use ($c) {
                        $q2->whereNull($c('manual_cancel_tag'))
                            ->orWhere($c('manual_cancel_tag'), 0)
                            ->orWhere($c('manual_cancel_tag'), '');
                    });
                }
            )
            ->where(function ($q) use ($c, $invoiceId) {
                // 1) Manual invoice that is fully paid
                $q->where(function ($manual) use ($c) {
                    $manual->where($c('po_num'), 'manual')
                        ->where($c('payment_status'), 2);
                })
                // 2) OR invoice whose order went to production
                ->orWhereExists(function ($sub) use ($invoiceId) {
                    $sub->select(DB::raw(1))
                        ->from('invoice_details as d')
                        ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                        ->whereColumn('d.invoice_id', $invoiceId)
                        ->where('o.new_status', self::PRODUCTION_STATUS)
                        ->whereNull('o.deleted_at');
                })
                ->orWhereExists(function ($sub) use ($invoiceId) {
                    $sub->select(DB::raw(1))
                        ->from('us_customer_order as o')
                        ->whereColumn('o.inv_no', $invoiceId)
                        ->where('o.new_status', self::PRODUCTION_STATUS)
                        ->whereNull('o.deleted_at');
                });
            });

        return $query;
    }

    private function invoiceStats(array $customerIds, ?string $from = null, ?string $to = null): array
    {
        if (empty($customerIds)) {
            return [];
        }

        $query = DB::table('invoices')
            ->whereIn('customer_id', $customerIds)
            ->whereNull('deleted_at');
        $this->applyEligibleSaleInvoiceScope($query, 'invoices');

        if ($from && $to) {
            $query->where(function ($q) use ($from, $to) {
                $q->where(function ($q2) use ($from, $to) {
                    $q2->where('date', '>=', $from)->where('date', '<', $to);
                })->orWhere(function ($q3) use ($from, $to) {
                    $q3->where('created_at', '>=', $from)->where('created_at', '<', $to);
                });
            });
        }

        return $query
            ->groupBy('customer_id')
            ->select(
                'customer_id',
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('COALESCE(SUM(total),0) as invoice_total'),
                DB::raw("GROUP_CONCAT(id ORDER BY id SEPARATOR ', ') as invoice_nos")
            )
            ->get()
            ->keyBy('customer_id')
            ->all();
    }

    private function paymentStats(array $customerIds, ?string $from = null, ?string $to = null): array
    {
        if (empty($customerIds)) {
            return [];
        }

        $query = DB::table('invoice_payment_heads')
            ->whereIn('customer_id', $customerIds)
            ->whereNotIn('customer_id', self::TEST_CUSTOMER_IDS)
            ->whereNull('deleted_at');

        // Month payment filter = payment date only (not created_at)
        if ($from && $to) {
            $query->where('date', '>=', $from)->where('date', '<', $to);
        }

        $rows = $query
            ->groupBy('customer_id')
            ->select(
                'customer_id',
                DB::raw('COUNT(*) as payment_count'),
                DB::raw('COALESCE(SUM(total_amount),0) as payment_received')
            )
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->customer_id] = $row;
        }
        return $out;
    }

    private function productionStats(array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }

        // Production orders: new_status = 3. Amount prefers invoice detail line total, else invoice total.
        return DB::table('us_customer_order as o')
            ->leftJoin('invoices as i', 'i.id', '=', 'o.inv_no')
            ->leftJoin('invoice_details as d', 'd.id', '=', 'o.invoice_detail_id')
            ->whereIn('o.customer_id', $customerIds)
            ->where('o.new_status', self::PRODUCTION_STATUS)
            ->whereNull('o.deleted_at')
            ->groupBy('o.customer_id')
            ->select(
                'o.customer_id',
                DB::raw('COUNT(DISTINCT o.id) as production_order_count'),
                DB::raw('COALESCE(SUM(COALESCE(d.line_total, i.total, 0)),0) as production_amount'),
                DB::raw("GROUP_CONCAT(DISTINCT o.id ORDER BY o.id SEPARATOR ', ') as production_order_nos")
            )
            ->get()
            ->keyBy('customer_id')
            ->all();
    }

    private function saleRepNames(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        return DB::table('users')
            ->whereIn('id', $ids)
            ->pluck('name', 'id')
            ->all();
    }

    private function emptyLeadRow(array $lead): array
    {
        return [
            'lead_name' => $lead['full_name'],
            'lead_owner' => $lead['lead_owner'],
            'lead_phone' => $lead['phone'],
            'lead_email' => $lead['email'],
            'lead_source' => $lead['lead_source'],
            'lead_created_time' => $lead['created_time'],
            'customer_id' => null,
            'customer_name' => '',
            'company_name' => '',
            'customer_email' => '',
            'customer_phone' => '',
            'customer_created_at' => '',
            'sale_rep_id' => null,
            'match_by' => '',
        ];
    }

    private function normalizeEmail(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === null || $digits === '') {
            return '';
        }
        // Compare on last 10 digits (US numbers)
        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }
        return strlen($digits) >= 7 ? $digits : '';
    }

    private function isTestEmail(?string $email): bool
    {
        $email = $this->normalizeEmail($email);
        if ($email === '') {
            return false;
        }

        $exact = [
            'test@gmail.com',
            'test@test.com',
            'test@example.com',
            'abc@123.com',
            'asdf@asdf.com',
            'noreply@print247.us',
            'info@print247.us',
        ];
        if (in_array($email, $exact, true)) {
            return true;
        }

        $words = ['print247', 'hammad', 'samama', 'colorwing', 'biztekapps', 'test', 'example', 'dummy', 'fake', 'noreply'];
        foreach ($words as $word) {
            if (strpos($email, $word) !== false) {
                return true;
            }
        }

        // local-part literally "test" / "testing" / "tester"
        $local = explode('@', $email)[0] ?? '';
        if (preg_match('/^(test|testing|tester|demo|sample)(\d+)?$/', $local)) {
            return true;
        }

        return false;
    }

    private function isTestPhone(?string $phone): bool
    {
        $digits = $this->normalizePhone($phone);
        if ($digits === '') {
            return false;
        }

        $blocked = ['4444444444', '3333333333', '1234567890', '0000000000', '1111111111', '9999999999'];
        foreach ($blocked as $b) {
            if ($digits === $b || substr($digits, -strlen($b)) === $b) {
                return true;
            }
        }

        // all same digit e.g. 5555555555
        if (preg_match('/^(\d)\1{6,}$/', $digits)) {
            return true;
        }

        return false;
    }
}
