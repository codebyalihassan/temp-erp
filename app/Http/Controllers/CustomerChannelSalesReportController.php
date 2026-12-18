<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Channel split of admin/reports dashboard sale.
 * Metric filter:
 * - invoices = getInvoiceAnalysis (eligible invoices, created_at)
 * - payments = getSaleAnalysis (invoice_payment_heads, commision_month)
 *
 * Channels (exclusive):
 * 1) BD New / BD Recurring
 * 2) E-comm New / E-comm Recurring
 * 3) Sales
 * New = first invoice (or first payment in payments mode); Recurring = 2nd+.
 */
class CustomerChannelSalesReportController extends Controller
{
    private const CHANNEL_SALES = 'sales';
    private const CHANNEL_ECOMM_NEW = 'ecomm_new';
    private const CHANNEL_ECOMM_RECURRING = 'ecomm_recurring';
    private const CHANNEL_BD_NEW = 'bd_new';
    private const CHANNEL_BD_RECURRING = 'bd_recurring';
    private const PRODUCTION_STATUS = 3;

    private const METRIC_INVOICES = 'invoices';
    private const METRIC_PAYMENTS = 'payments';

    private const CHANNEL_KEYS = [
        self::CHANNEL_SALES,
        self::CHANNEL_ECOMM_NEW,
        self::CHANNEL_ECOMM_RECURRING,
        self::CHANNEL_BD_NEW,
        self::CHANNEL_BD_RECURRING,
    ];

    public function index(Request $request)
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $from = $this->resolveDate($request->input('from'), date('Y-m-01'));
        $to = $this->resolveDate($request->input('to'), date('Y-m-d'));
        $channel = $this->resolveChannel($request->input('channel'));
        $metric = $this->resolveMetric($request->input('metric'));
        $saleReps = $this->resolveSaleReps($request->input('sale_rep'));
        $report = $this->buildReport($from, $to, $channel, $metric, $saleReps);
        $saleRepOptions = $report['sale_rep_options'] ?? [];

        return view('vendor.voyager.customer-channel-sales-report.browse', compact(
            'report',
            'from',
            'to',
            'channel',
            'metric',
            'saleReps',
            'saleRepOptions'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $from = $this->resolveDate($request->input('from'), date('Y-m-01'));
        $to = $this->resolveDate($request->input('to'), date('Y-m-d'));
        $channel = $this->resolveChannel($request->input('channel'));
        $metric = $this->resolveMetric($request->input('metric'));
        $saleReps = $this->resolveSaleReps($request->input('sale_rep'));
        $report = $this->buildReport($from, $to, $channel, $metric, $saleReps);
        $filename = 'customer-channel-sales-' . $metric . '-' . $from . '-to-' . $to . '-' . date('Y-m-d-His') . '.csv';
        $countLabel = $metric === self::METRIC_PAYMENTS ? 'Payments' : 'Invoices';
        $txnRepLabel = $metric === self::METRIC_PAYMENTS ? 'Payment Sale Rep(s)' : 'Invoice Sale Rep(s)';

        return response()->streamDownload(function () use ($report, $from, $to, $metric, $countLabel, $txnRepLabel, $saleReps) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Customer Channel Sales Report']);
            fputcsv($out, ['From', $from, 'To', $to]);
            fputcsv($out, ['Metric', $metric]);
            fputcsv($out, ['Sale Rep filter', empty($saleReps) ? 'all' : implode(',', $saleReps)]);
            fputcsv($out, ['Sale rule', $report['sale_rule']]);
            fputcsv($out, ['Dashboard check', round($report['dashboard_total'], 2)]);
            fputcsv($out, []);
            fputcsv($out, ['Channel', 'Customers', $countLabel, 'Sale $']);

            foreach (self::CHANNEL_KEYS as $key) {
                $row = $report['channels'][$key];
                fputcsv($out, [
                    $row['label'],
                    $row['customers'],
                    $row['invoices'],
                    round($row['sale'], 2),
                ]);
            }

            fputcsv($out, [
                'Total',
                $report['totals']['customers'],
                $report['totals']['invoices'],
                round($report['totals']['sale'], 2),
            ]);

            fputcsv($out, []);
            fputcsv($out, ['Month', 'Sales $', 'E-comm New $', 'E-comm Recurring $', 'BD New $', 'BD Recurring $', 'Total $']);
            foreach ($report['monthly'] as $m) {
                fputcsv($out, [
                    $m['label'],
                    round($m['sales'], 2),
                    round($m['ecomm_new'], 2),
                    round($m['ecomm_recurring'], 2),
                    round($m['bd_new'], 2),
                    round($m['bd_recurring'], 2),
                    round($m['total'], 2),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Company Name', 'Customer', 'Channel', 'First Owner', 'Current Sale Rep', $txnRepLabel, $countLabel, 'Sale $', 'Ordering Since', 'Lifetime Invoices', 'Lifetime Revenue $', 'Lifetime Invoiced $', 'Lifetime Paid $']);
            foreach ($report['details'] as $d) {
                fputcsv($out, [
                    $d['company_name'],
                    $d['customer_name'],
                    $d['channel_label'],
                    $d['first_owner'] ?? '-',
                    $d['current_sale_rep'],
                    $d['txn_sale_reps'],
                    $d['invoices'],
                    round($d['sale'], 2),
                    $d['first_order_label'] ?? '-',
                    $d['lifetime_invoice_count'] ?? 0,
                    round($d['lifetime_revenue'] ?? 0, 2),
                    round($d['lifetime_invoiced'] ?? 0, 2),
                    round($d['lifetime_paid'] ?? 0, 2),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildReport(
        string $from,
        string $to,
        string $channelFilter = 'all',
        string $metric = self::METRIC_INVOICES,
        array $saleReps = []
    ): array {
        $hasEcomm = Schema::hasColumn('customers', 'e-comm');
        $hasBd = Schema::hasColumn('customers', 'bd_id');
        $isPayments = $metric === self::METRIC_PAYMENTS;
        $channelExpr = $this->channelCaseSql($hasEcomm, $hasBd, $isPayments);
        $amountCol = $isPayments ? 'h.total_amount' : 'i.total';
        $idCol = $isPayments ? 'h.id' : 'i.id';
        $customerCol = $isPayments ? 'h.customer_id' : 'i.customer_id';
        $txnRepCol = $isPayments ? 'h.sale_rep' : 'i.sale_rep';
        $monthExpr = $isPayments
            ? 'h.commision_month'
            : "DATE_FORMAT(i.created_at, '%Y-%m')";

        $dashboardTotal = $isPayments
            ? $this->dashboardPaymentTotal($from, $to, $saleReps)
            : $this->dashboardInvoiceTotal($from, $to, $saleReps);
        $base = $isPayments
            ? $this->eligiblePaymentsQuery($from, $to, $saleReps)
            : $this->eligibleInvoicesQuery($from, $to, $saleReps);
        $saleRepOptions = $this->saleRepOptions($from, $to, $metric);

        $aggSelect = [];
        foreach (self::CHANNEL_KEYS as $key) {
            $aggSelect[] = "COUNT(DISTINCT CASE WHEN {$channelExpr} = '{$key}' THEN {$customerCol} END) as {$key}_customers";
            $aggSelect[] = "COUNT(CASE WHEN {$channelExpr} = '{$key}' THEN {$idCol} END) as {$key}_invoices";
            $aggSelect[] = "COALESCE(SUM(CASE WHEN {$channelExpr} = '{$key}' THEN {$amountCol} ELSE 0 END), 0) as {$key}_sale";
        }
        $agg = (clone $base)
            ->selectRaw(implode(",\n                ", $aggSelect))
            ->first();

        $labels = $this->channelLabels();
        $channels = [];
        foreach (self::CHANNEL_KEYS as $key) {
            $channels[$key] = $this->channelPayload($key, $labels[$key], (object) [
                'customers' => $agg->{$key . '_customers'} ?? 0,
                'invoices' => $agg->{$key . '_invoices'} ?? 0,
                'sale' => $agg->{$key . '_sale'} ?? 0,
            ]);
        }

        $totals = [
            'customers' => array_sum(array_column($channels, 'customers')),
            'invoices' => array_sum(array_column($channels, 'invoices')),
            'sale' => array_sum(array_column($channels, 'sale')),
        ];

        foreach ($channels as $key => $channel) {
            $channels[$key]['share'] = $totals['sale'] > 0
                ? round(($channel['sale'] / $totals['sale']) * 100, 1)
                : 0.0;
        }

        $monthlySelect = ["{$monthExpr} as ym"];
        foreach (self::CHANNEL_KEYS as $key) {
            $monthlySelect[] = "COALESCE(SUM(CASE WHEN {$channelExpr} = '{$key}' THEN {$amountCol} ELSE 0 END), 0) as {$key}";
        }
        $monthlySelect[] = "COALESCE(SUM({$amountCol}), 0) as total";

        $monthlyRows = (clone $base)
            ->selectRaw(implode(",\n                ", $monthlySelect))
            ->groupBy(DB::raw($monthExpr))
            ->orderBy('ym')
            ->get();

        $monthly = [];
        foreach ($monthlyRows as $row) {
            $item = [
                'ym' => $row->ym,
                'label' => date('M Y', strtotime($row->ym . '-01')),
                'total' => round((float) $row->total, 2),
            ];
            foreach (self::CHANNEL_KEYS as $key) {
                $item[$key] = round((float) ($row->{$key} ?? 0), 2);
            }
            $monthly[] = $item;
        }

        $curRepName = "COALESCE(NULLIF(TRIM(cur_rep.name), ''), IF(COALESCE(c.sale_representative, 0) = 0, '-', CONCAT('#', c.sale_representative)))";
        $txnRepName = "COALESCE(NULLIF(TRIM(txn_rep.name), ''), IF(COALESCE({$txnRepCol}, 0) = 0, '-', CONCAT('#', {$txnRepCol})))";

        $detailInner = (clone $base)
            ->leftJoin('users as cur_rep', 'cur_rep.id', '=', 'c.sale_representative')
            ->leftJoin('users as txn_rep', 'txn_rep.id', '=', $txnRepCol)
            ->whereNotNull($customerCol)
            ->selectRaw("
                {$customerCol} as customer_id,
                COALESCE(NULLIF(TRIM(c.company_name), ''), CONCAT('Customer #', {$customerCol})) as company_name,
                TRIM(CONCAT(COALESCE(c.name, ''), ' ', COALESCE(c.last_name, ''))) as customer_name,
                {$channelExpr} as channel,
                {$curRepName} as current_sale_rep,
                {$txnRepName} as txn_sale_rep,
                {$idCol} as row_id,
                {$amountCol} as total
            ");

        $detailQuery = DB::query()
            ->fromSub($detailInner, 't');

        if ($channelFilter !== 'all') {
            $detailQuery->where('channel', $channelFilter);
        }

        $detailQuery
            ->selectRaw("
                customer_id,
                company_name,
                customer_name,
                GROUP_CONCAT(DISTINCT channel ORDER BY channel SEPARATOR ',') as channels,
                MAX(current_sale_rep) as current_sale_rep,
                GROUP_CONCAT(DISTINCT txn_sale_rep ORDER BY txn_sale_rep SEPARATOR ', ') as txn_sale_reps,
                COUNT(row_id) as invoices,
                COALESCE(SUM(total), 0) as sale
            ")
            ->groupBy('customer_id', 'company_name', 'customer_name')
            ->orderByDesc(DB::raw('COALESCE(SUM(total), 0)'));

        $detailRows = $detailQuery->get();
        $customerIds = $detailRows->pluck('customer_id')->map(function ($id) {
            return (int) $id;
        })->unique()->filter()->values()->all();

        $firstOwners = $this->firstOwnerNamesByCustomerIds($customerIds);
        $lifetime = $this->customerLifetimeHistory($customerIds);

        $details = [];
        foreach ($detailRows as $row) {
            $cid = (int) $row->customer_id;
            $channelKeys = array_values(array_filter(array_map('trim', explode(',', (string) ($row->channels ?? '')))));
            $channelLabels = [];
            foreach ($channelKeys as $ck) {
                $channelLabels[] = $labels[$ck] ?? $ck;
            }
            $hist = $lifetime[$cid] ?? [
                'first_order_at' => null,
                'first_order_label' => '-',
                'lifetime_revenue' => 0.0,
                'lifetime_invoiced' => 0.0,
                'lifetime_paid' => 0.0,
                'lifetime_invoice_count' => 0,
                'months' => [],
            ];
            $details[] = [
                'customer_id' => $cid,
                'company_name' => (string) $row->company_name,
                'customer_name' => trim((string) $row->customer_name) ?: '-',
                'channel' => implode(',', $channelKeys),
                'channel_label' => $channelLabels ? implode(', ', $channelLabels) : '-',
                'first_owner' => $firstOwners[$cid] ?? '-',
                'current_sale_rep' => (string) ($row->current_sale_rep ?: '-'),
                'txn_sale_reps' => (string) ($row->txn_sale_reps ?: '-'),
                'invoices' => (int) $row->invoices,
                'sale' => round((float) $row->sale, 2),
                'first_order_at' => $hist['first_order_at'],
                'first_order_label' => $hist['first_order_label'],
                'lifetime_revenue' => $hist['lifetime_revenue'],
                'lifetime_invoiced' => $hist['lifetime_invoiced'],
                'lifetime_paid' => $hist['lifetime_paid'],
                'lifetime_invoice_count' => $hist['lifetime_invoice_count'],
                'months' => $hist['months'],
            ];
        }

        return [
            'from' => $from,
            'to' => $to,
            'metric' => $metric,
            'sale_reps' => $saleReps,
            'sale_rep_options' => $saleRepOptions,
            'sale_rule' => $isPayments
                ? 'getSaleAnalysis: invoice_payment_heads.total_amount by commision_month'
                : 'getInvoiceAnalysis: manual OR production, created_at',
            'count_label' => $isPayments ? 'Payments' : 'Invoices',
            'count_short' => $isPayments ? 'pay' : 'inv',
            'txn_rep_label' => $isPayments ? 'Payment Sale Rep' : 'Invoice Sale Rep',
            'channel_filter' => $channelFilter,
            'dashboard_total' => $dashboardTotal,
            'channels' => $channels,
            'totals' => [
                'customers' => (int) $totals['customers'],
                'invoices' => (int) $totals['invoices'],
                'sale' => round((float) $totals['sale'], 2),
            ],
            'monthly' => $monthly,
            'details' => $details,
            'has_ecomm_column' => $hasEcomm,
            'has_bd_column' => $hasBd,
        ];
    }

    private function dashboardInvoiceTotal(string $from, string $to, array $saleReps = []): float
    {
        $q = DB::table('invoices as i')
            ->leftJoin('customers as c', 'c.id', '=', 'i.customer_id')
            ->whereNull('i.delete_status')
            ->where(function ($w) {
                $w->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', self::PRODUCTION_STATUS);
                    });
            });

        $this->applyInvoiceAnalysisDateFilter($q, $from, $to);
        $this->applySaleRepFilter($q, $saleReps, false);

        return round((float) $q->sum('i.total'), 2);
    }

    private function dashboardPaymentTotal(string $from, string $to, array $saleReps = []): float
    {
        $q = DB::table('invoice_payment_heads as h')
            ->leftJoin('customers as c', 'c.id', '=', 'h.customer_id')
            ->whereNull('h.deleted_at');
        $this->applyPaymentDateFilter($q, $from, $to);
        $this->applySaleRepFilter($q, $saleReps, true);

        return round((float) $q->sum('h.total_amount'), 2);
    }

    private function eligibleInvoicesQuery(string $from, string $to, array $saleReps = [])
    {
        $q = DB::table('invoices as i')
            ->leftJoin('customers as c', 'c.id', '=', 'i.customer_id')
            ->whereNull('i.delete_status')
            ->where(function ($w) {
                $w->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', self::PRODUCTION_STATUS);
                    });
            });

        $this->applyInvoiceAnalysisDateFilter($q, $from, $to);
        $this->applySaleRepFilter($q, $saleReps, false);

        return $q;
    }

    private function eligiblePaymentsQuery(string $from, string $to, array $saleReps = [])
    {
        $q = DB::table('invoice_payment_heads as h')
            ->leftJoin('customers as c', 'c.id', '=', 'h.customer_id')
            ->whereNull('h.deleted_at');

        $this->applyPaymentDateFilter($q, $from, $to);
        $this->applySaleRepFilter($q, $saleReps, true);

        return $q;
    }

    /**
     * Match current customer sale_representative OR txn sale_rep (payment/invoice).
     *
     * @param  list<int>  $saleReps
     */
    private function applySaleRepFilter($query, array $saleReps, bool $isPayments): void
    {
        if (empty($saleReps)) {
            return;
        }

        $txnCol = $isPayments ? 'h.sale_rep' : 'i.sale_rep';
        $query->where(function ($w) use ($saleReps, $txnCol) {
            $w->whereIn('c.sale_representative', $saleReps)
                ->orWhereIn($txnCol, $saleReps);
        });
    }

    /**
     * Paid manual (payment_status=2) OR production invoice scope.
     */
    private function applyPaidOrProductionScope($query, string $alias = 'i'): void
    {
        $query->where(function ($w) use ($alias) {
            $w->where(function ($manual) use ($alias) {
                $manual->where("{$alias}.po_num", 'manual')
                    ->where("{$alias}.payment_status", 2);
            })->orWhereExists(function ($sub) use ($alias) {
                $sub->select(DB::raw(1))
                    ->from('invoice_details as d')
                    ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                    ->whereColumn('d.invoice_id', "{$alias}.id")
                    ->where('o.new_status', self::PRODUCTION_STATUS);
            });
        });
    }

    /**
     * Lifetime customer history for collapse panel (paid OR production invoices only).
     *
     * @param  list<int>  $customerIds
     * @return array<int, array{
     *   first_order_at:?string,
     *   first_order_label:string,
     *   lifetime_revenue:float,
     *   lifetime_invoiced:float,
     *   lifetime_paid:float,
     *   lifetime_invoice_count:int,
     *   months:list<array{ym:string,label:string,invoices:int,revenue:float,invoiced:float,paid:float}>
     * }>
     */
    private function customerLifetimeHistory(array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }

        $out = [];
        foreach ($customerIds as $cid) {
            $out[(int) $cid] = [
                'first_order_at' => null,
                'first_order_label' => '-',
                'lifetime_revenue' => 0.0,
                'lifetime_invoiced' => 0.0,
                'lifetime_paid' => 0.0,
                'lifetime_invoice_count' => 0,
                'months' => [],
            ];
        }

        foreach (array_chunk($customerIds, 300) as $chunk) {
            // Paid manual OR production only
            $eligibleQ = DB::table('invoices as i')
                ->whereNull('i.delete_status')
                ->whereIn('i.customer_id', $chunk);
            $this->applyPaidOrProductionScope($eligibleQ, 'i');

            $allInv = (clone $eligibleQ)
                ->selectRaw("
                    i.customer_id,
                    MIN(DATE(i.created_at)) as first_order_at,
                    COUNT(i.id) as invoice_count,
                    COALESCE(SUM(i.total), 0) as invoiced_total
                ")
                ->groupBy('i.customer_id')
                ->get()
                ->keyBy('customer_id');

            $paidRows = DB::table('invoice_payment_heads as h')
                ->whereNull('h.deleted_at')
                ->whereIn('h.customer_id', $chunk)
                ->selectRaw('h.customer_id, COALESCE(SUM(h.total_amount), 0) as paid_total')
                ->groupBy('h.customer_id')
                ->pluck('paid_total', 'customer_id');

            $monthInvQ = DB::table('invoices as i')
                ->whereNull('i.delete_status')
                ->whereIn('i.customer_id', $chunk);
            $this->applyPaidOrProductionScope($monthInvQ, 'i');
            $monthInv = $monthInvQ
                ->selectRaw("
                    i.customer_id,
                    DATE_FORMAT(i.created_at, '%Y-%m') as ym,
                    COUNT(i.id) as invoices,
                    COALESCE(SUM(i.total), 0) as amount
                ")
                ->groupBy('i.customer_id', DB::raw("DATE_FORMAT(i.created_at, '%Y-%m')"))
                ->orderBy('ym')
                ->get();

            $monthPaid = DB::table('invoice_payment_heads as h')
                ->whereNull('h.deleted_at')
                ->whereIn('h.customer_id', $chunk)
                ->selectRaw("
                    h.customer_id,
                    h.commision_month as ym,
                    COALESCE(SUM(h.total_amount), 0) as paid
                ")
                ->groupBy('h.customer_id', 'h.commision_month')
                ->get();

            $paidByKey = [];
            foreach ($monthPaid as $r) {
                $paidByKey[((int) $r->customer_id) . '|' . $r->ym] = (float) $r->paid;
            }

            $monthsByCustomer = [];
            foreach ($monthInv as $r) {
                $cid = (int) $r->customer_id;
                $ym = (string) $r->ym;
                $amount = round((float) $r->amount, 2);
                $monthsByCustomer[$cid][] = [
                    'ym' => $ym,
                    'label' => date('M Y', strtotime($ym . '-01')),
                    'invoices' => (int) $r->invoices,
                    'invoiced' => $amount,
                    'revenue' => $amount,
                    'paid' => round((float) ($paidByKey[$cid . '|' . $ym] ?? 0), 2),
                ];
            }

            foreach ($monthPaid as $r) {
                $cid = (int) $r->customer_id;
                $ym = (string) $r->ym;
                $exists = false;
                foreach ($monthsByCustomer[$cid] ?? [] as $m) {
                    if ($m['ym'] === $ym) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $monthsByCustomer[$cid][] = [
                        'ym' => $ym,
                        'label' => date('M Y', strtotime($ym . '-01')),
                        'invoices' => 0,
                        'invoiced' => 0.0,
                        'revenue' => 0.0,
                        'paid' => round((float) $r->paid, 2),
                    ];
                }
            }

            foreach ($chunk as $cid) {
                $cid = (int) $cid;
                $inv = $allInv->get($cid);
                $firstAt = $inv->first_order_at ?? null;
                $lifetimeInv = round((float) ($inv->invoiced_total ?? 0), 2);
                $months = $monthsByCustomer[$cid] ?? [];
                usort($months, function ($a, $b) {
                    return strcmp($b['ym'], $a['ym']);
                });

                $out[$cid] = [
                    'first_order_at' => $firstAt ? (string) $firstAt : null,
                    'first_order_label' => $firstAt
                        ? date('d M Y', strtotime((string) $firstAt))
                        : '-',
                    'lifetime_revenue' => $lifetimeInv,
                    'lifetime_invoiced' => $lifetimeInv,
                    'lifetime_paid' => round((float) ($paidRows[$cid] ?? 0), 2),
                    'lifetime_invoice_count' => (int) ($inv->invoice_count ?? 0),
                    'months' => $months,
                ];
            }
        }

        return $out;
    }

    /**
     * First owner = first sale_representative ever set (from customer audits).
     *
     * @param  list<int>  $customerIds
     * @return array<int, string> customer_id => user name
     */
    private function firstOwnerNamesByCustomerIds(array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }

        $names = [];
        foreach (array_chunk($customerIds, 500) as $chunk) {
            $firstAuditByCustomer = DB::table('audits')
                ->select('auditable_id', DB::raw('MIN(id) as audit_id'))
                ->where('auditable_type', Customer::class)
                ->whereIn('event', ['created', 'updated'])
                ->whereIn('auditable_id', $chunk)
                ->whereNotNull('new_values')
                ->whereRaw("JSON_EXTRACT(new_values, '$.sale_representative') IS NOT NULL")
                ->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.sale_representative')) AS UNSIGNED) > 0")
                ->groupBy('auditable_id')
                ->pluck('audit_id', 'auditable_id');

            if ($firstAuditByCustomer->isEmpty()) {
                continue;
            }

            $auditRows = DB::table('audits')
                ->whereIn('id', $firstAuditByCustomer->values()->all())
                ->get(['id', 'auditable_id', 'new_values']);

            $saleRepByCustomer = [];
            foreach ($auditRows as $row) {
                $values = json_decode($row->new_values ?? '{}', true) ?: [];
                $saleRep = (int) ($values['sale_representative'] ?? 0);
                if ($saleRep > 0) {
                    $saleRepByCustomer[(int) $row->auditable_id] = $saleRep;
                }
            }

            if (empty($saleRepByCustomer)) {
                continue;
            }

            $userNames = DB::table('users')
                ->whereIn('id', array_values(array_unique($saleRepByCustomer)))
                ->pluck('name', 'id');

            foreach ($saleRepByCustomer as $customerId => $saleRepId) {
                $name = trim((string) ($userNames[$saleRepId] ?? ''));
                $names[$customerId] = $name !== '' ? $name : ('#' . $saleRepId);
            }
        }

        return $names;
    }

    private function saleRepOptions(string $from, string $to, string $metric): array
    {
        if ($metric === self::METRIC_PAYMENTS) {
            $q = DB::table('invoice_payment_heads as h')
                ->leftJoin('customers as c', 'c.id', '=', 'h.customer_id')
                ->whereNull('h.deleted_at');
            $this->applyPaymentDateFilter($q, $from, $to);
            $rows = $q->select('h.sale_rep', 'c.sale_representative')->get();
        } else {
            $q = DB::table('invoices as i')
                ->leftJoin('customers as c', 'c.id', '=', 'i.customer_id')
                ->whereNull('i.delete_status')
                ->where(function ($w) {
                    $w->where('i.po_num', 'manual')
                        ->orWhereExists(function ($sub) {
                            $sub->select(DB::raw(1))
                                ->from('invoice_details as d')
                                ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                                ->whereColumn('d.invoice_id', 'i.id')
                                ->where('o.new_status', self::PRODUCTION_STATUS);
                        });
                });
            $this->applyInvoiceAnalysisDateFilter($q, $from, $to);
            $rows = $q->select('i.sale_rep as sale_rep', 'c.sale_representative')->get();
        }

        $ids = [];
        foreach ($rows as $row) {
            $a = (int) ($row->sale_rep ?? 0);
            $b = (int) ($row->sale_representative ?? 0);
            if ($a > 0) {
                $ids[$a] = true;
            }
            if ($b > 0) {
                $ids[$b] = true;
            }
        }

        if (empty($ids)) {
            return [];
        }

        return DB::table('users')
            ->whereIn('id', array_keys($ids))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    private function applyInvoiceAnalysisDateFilter($query, string $from, string $to): void
    {
        try {
            $start = Carbon::createFromFormat('Y-m-d', $from)->startOfDay();
            $end = Carbon::createFromFormat('Y-m-d', $to)->startOfDay();
        } catch (\Exception $e) {
            $query->whereRaw('DATE(i.created_at) >= ?', [$from])
                ->whereRaw('DATE(i.created_at) <= ?', [$to]);

            return;
        }

        if ($start->day === 1
            && $end->isSameMonth($start)
            && (int) $end->day === (int) $start->daysInMonth
        ) {
            $query->whereYear('i.created_at', (int) $start->year)
                ->whereMonth('i.created_at', (int) $start->month);

            return;
        }

        if ($start->isSameMonth($end)) {
            $query->whereYear('i.created_at', (int) $start->year)
                ->whereMonth('i.created_at', (int) $start->month);

            return;
        }

        $query->whereRaw('DATE(i.created_at) >= ?', [$from])
            ->whereRaw('DATE(i.created_at) <= ?', [$to]);
    }

    /**
     * Payments use commission months covered by from/to (same as getSaleAnalysis).
     */
    private function applyPaymentDateFilter($query, string $from, string $to): void
    {
        try {
            $start = Carbon::createFromFormat('Y-m-d', $from)->startOfMonth();
            $end = Carbon::createFromFormat('Y-m-d', $to)->startOfMonth();
        } catch (\Exception $e) {
            $query->whereRaw('1 = 0');

            return;
        }

        $months = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        if (empty($months)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('h.commision_month', $months);
    }

    /**
     * BD wins over e-comm. New = first invoice/payment ever; Recurring = 2nd+.
     */
    private function channelCaseSql(bool $hasEcomm, bool $hasBd, bool $isPayments = false): string
    {
        $ecommCond = $hasEcomm ? 'COALESCE(c.`e-comm`, 0) = 1' : '0 = 1';
        $bdCond = $hasBd ? 'COALESCE(c.bd_id, 0) > 0' : '0 = 1';

        if ($isPayments) {
            $isFirst = "NOT EXISTS (
                SELECT 1 FROM invoice_payment_heads h_prior
                WHERE h_prior.customer_id = h.customer_id
                  AND h_prior.deleted_at IS NULL
                  AND (
                        DATE(COALESCE(h_prior.date, h_prior.created_at)) < DATE(COALESCE(h.date, h.created_at))
                     OR (
                            DATE(COALESCE(h_prior.date, h_prior.created_at)) = DATE(COALESCE(h.date, h.created_at))
                        AND h_prior.id < h.id
                     )
                  )
            )";
        } else {
            $isFirst = "NOT EXISTS (
                SELECT 1 FROM invoices i_prior
                WHERE i_prior.customer_id = i.customer_id
                  AND i_prior.delete_status IS NULL
                  AND (
                        DATE(i_prior.created_at) < DATE(i.created_at)
                     OR (DATE(i_prior.created_at) = DATE(i.created_at) AND i_prior.id < i.id)
                  )
            )";
        }

        return "CASE
            WHEN {$bdCond} AND {$isFirst} THEN 'bd_new'
            WHEN {$bdCond} THEN 'bd_recurring'
            WHEN {$ecommCond} AND {$isFirst} THEN 'ecomm_new'
            WHEN {$ecommCond} THEN 'ecomm_recurring'
            ELSE 'sales'
        END";
    }

    private function channelLabels(): array
    {
        return [
            self::CHANNEL_SALES => 'Sales',
            self::CHANNEL_ECOMM_NEW => 'E-comm New',
            self::CHANNEL_ECOMM_RECURRING => 'E-comm Recurring',
            self::CHANNEL_BD_NEW => 'BD New',
            self::CHANNEL_BD_RECURRING => 'BD Recurring',
        ];
    }

    private function channelPayload(string $key, string $label, $row): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'customers' => (int) ($row->customers ?? 0),
            'invoices' => (int) ($row->invoices ?? 0),
            'sale' => round((float) ($row->sale ?? 0), 2),
            'share' => 0.0,
        ];
    }

    private function resolveDate($value, string $default): string
    {
        $value = trim((string) $value);
        if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        return $default;
    }

    private function resolveChannel($value): string
    {
        $value = strtolower(trim((string) $value));
        if (in_array($value, self::CHANNEL_KEYS, true)) {
            return $value;
        }

        return 'all';
    }

    private function resolveMetric($value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === self::METRIC_PAYMENTS) {
            return self::METRIC_PAYMENTS;
        }

        return self::METRIC_INVOICES;
    }

    /**
     * @return list<int>
     */
    private function resolveSaleReps($value): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [];
        }

        if (!is_array($value)) {
            $value = [$value];
        }

        $ids = [];
        foreach ($value as $item) {
            $id = (int) $item;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }
}
