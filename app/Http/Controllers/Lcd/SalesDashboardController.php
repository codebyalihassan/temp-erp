<?php

namespace App\Http\Controllers\Lcd;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesDashboardController extends Controller
{
    /**
     * Data aligned with MobileDashboardRepository:
     * - Sale / invoice trend  → getInvoiceAnalysis (eligible invoices + created_at)
     * - Payment / payment trend → getSaleAnalysis (invoice_payment_heads.commision_month)
     */

    private const TEST_CUSTOMER_IDS = [528, 814, 527, 531, 465, 466, 1283, 1509, 519, 523, 1229, 287];
    private const EXCLUDED_SALE_REP = 19;
    private const TZ = 'America/Chicago';

    protected function nowTx(): Carbon
    {
        return Carbon::now(self::TZ);
    }

    protected function txDate(Carbon $c): string
    {
        return $c->copy()->timezone(self::TZ)->toDateString();
    }

    protected function toAppTz(Carbon $c): Carbon
    {
        return $c->copy()->timezone(config('app.timezone'));
    }

    /** Commission-month key YYYY-MM (same as getSaleAnalysis). */
    protected function commissionMonthKey(Carbon $date): string
    {
        return $date->copy()->timezone(config('app.timezone'))->format('Y-m');
    }

    public function index(Request $request)
    {
        return view('vendor.voyager.lcd.sales');
    }

    public function data(Request $request)
    {
        $now = $this->nowTx();
        $appNow = Carbon::now(config('app.timezone'));
        $year = (int) $request->get('year', $appNow->year);
        $month = (int) $request->get('month', $appNow->month);

        // Wall display: company-wide (same as admin roles in repository)
        $saleRepFilter = null;

        $monthStart = Carbon::create($year, $month, 1, 0, 0, 0, config('app.timezone'))->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $todayStart = $appNow->copy()->startOfDay();
        $todayEnd = $appNow->copy()->endOfDay();
        $prevMonthStart = $monthStart->copy()->subMonth()->startOfMonth();
        $prevMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();

        $segments = $this->buildSegments($now, $saleRepFilter);
        $kpis = $this->buildKpis($monthStart, $monthEnd, $prevMonthStart, $prevMonthEnd, $todayStart, $todayEnd, $saleRepFilter, $segments);
        $trend = $this->buildTrend($year, $saleRepFilter);
        $agents = $this->buildAgents($month, $year, $saleRepFilter);
        $invoices = $this->buildLatestInvoices($saleRepFilter, 8);
        $todayPayments = $this->buildTodayPayments($saleRepFilter, 8);

        $latestTx = '';
        if (!empty($todayPayments[0])) {
            $pay = $todayPayments[0];
            $latestTx = '#' . $pay['id'] . ' • ' . $pay['name'] . ' paid $' . number_format($pay['amount'], 0) . ' (' . $pay['status'] . ')';
        } elseif (!empty($invoices[0])) {
            $inv = $invoices[0];
            $latestTx = '#' . $inv['id'] . ' • ' . $inv['name'] . ' ordered ' . $inv['type'] . ' worth $' . number_format($inv['amount'], 0) . ' (' . $inv['status'] . ')';
        }

        return response()->json([
            'success' => true,
            'generated_at' => $now->toDateTimeString(),
            'timezone' => self::TZ,
            'timezone_label' => 'Texas CT',
            'source' => 'mobile_dashboard_repository',
            'invoice_date_field' => 'created_at',
            'payment_date_field' => 'commision_month',
            'today_payment_date_field' => 'date (Texas CT)',
            'kpis' => $kpis,
            'trend' => $trend,
            'agents' => $agents,
            'segments' => $segments,
            'invoices' => $invoices,
            'today_payments' => $todayPayments,
            'latest_tx' => $latestTx,
        ]);
    }

    public function export(Request $request)
    {
        $saleRepFilter = null;

        $rows = $this->buildLatestInvoices($saleRepFilter, 500);
        $filename = 'SalesPulse_DayVision_Report_' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice ID', 'Customer Name', 'Type', 'Amount (USD)', 'Status', 'When']);
            foreach ($rows as $inv) {
                fputcsv($out, [
                    $inv['id'],
                    $inv['name'],
                    $inv['type'],
                    $inv['amount'],
                    $inv['status'],
                    $inv['ago'] ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Same eligible-invoice rules as MobileDashboardRepository::getInvoiceAnalysis.
     */
    protected function eligibleInvoicesQuery($saleRepFilter = null)
    {
        $q = DB::table('invoices as i')
            ->whereNull('i.delete_status')
            ->where(function ($w) {
                $w->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', 3);
                    });
            });

        if ($saleRepFilter) {
            $q->where('i.sale_rep', $saleRepFilter);
        }

        return $q;
    }

    /** Alias used by list builders. */
    protected function invoicesQuery($saleRepFilter = null)
    {
        return $this->eligibleInvoicesQuery($saleRepFilter);
    }

    /**
     * Same payment-heads source as MobileDashboardRepository::getSaleAnalysis.
     */
    protected function paymentHeadsQuery($saleRepFilter = null)
    {
        $q = DB::table('invoice_payment_heads as h')
            ->whereNull('h.deleted_at');

        if ($saleRepFilter) {
            $q->where('h.sale_rep', $saleRepFilter);
        }

        return $q;
    }

    /** Payments for a commission month YYYY-MM (getSaleAnalysis). */
    protected function receivedForCommissionMonth(string $commissionMonth, $saleRepFilter = null): float
    {
        return (float) (clone $this->paymentHeadsQuery($saleRepFilter))
            ->where('h.commision_month', $commissionMonth)
            ->sum('h.total_amount');
    }

    /** Invoice sale total for created_at range (getInvoiceAnalysis). */
    protected function saleForCreatedRange(Carbon $from, Carbon $to, $saleRepFilter = null): float
    {
        return (float) (clone $this->eligibleInvoicesQuery($saleRepFilter))
            ->whereBetween('i.created_at', [$from, $to])
            ->sum('i.total');
    }

    protected function invoiceCountForCreatedRange(Carbon $from, Carbon $to, $saleRepFilter = null): int
    {
        return (int) (clone $this->eligibleInvoicesQuery($saleRepFilter))
            ->whereBetween('i.created_at', [$from, $to])
            ->count();
    }

    /**
     * Today received — invoice_payment_heads.date on Texas CT calendar day
     * (same day rule as DailyTexasSalesWhatsAppService).
     * Null date falls back to DATE(created_at) like CEO payments received_at.
     */
    protected function receivedOnDay(?string $texasDate = null, $saleRepFilter = null): array
    {
        $dayStr = $texasDate ?: $this->txDate($this->nowTx());

        $heads = (clone $this->paymentHeadsQuery($saleRepFilter))
            ->whereRaw('DATE(COALESCE(h.date, h.created_at)) = ?', [$dayStr]);

        $amount = (float) (clone $heads)->sum('h.total_amount');
        $count = (int) (clone $heads)->count();
        $invoiceCount = (int) (clone $heads)
            ->whereNotNull('h.customer_id')
            ->select(DB::raw('COUNT(DISTINCT h.customer_id) as cnt'))
            ->value('cnt');

        return [
            'amount' => round($amount, 2),
            'payment_count' => $count,
            'invoice_count' => $invoiceCount,
            'heads_amount' => round($amount, 2),
            'details_amount' => 0.0,
        ];
    }

    protected function buildKpis(
        Carbon $monthStart,
        Carbon $monthEnd,
        Carbon $prevMonthStart,
        Carbon $prevMonthEnd,
        Carbon $todayStart,
        Carbon $todayEnd,
        $saleRepFilter,
        array $segments = []
    ): array {
        $monthKey = $this->commissionMonthKey($monthStart);
        $prevKey = $this->commissionMonthKey($prevMonthStart);

        // Monthly payments = getSaleAnalysis (commision_month)
        $monthlyRevenue = $this->receivedForCommissionMonth($monthKey, $saleRepFilter);
        $prevRevenue = $this->receivedForCommissionMonth($prevKey, $saleRepFilter);

        // Monthly sale = getInvoiceAnalysis (eligible + created_at)
        $monthlySale = $this->saleForCreatedRange($monthStart, $monthEnd, $saleRepFilter);
        $prevSale = $this->saleForCreatedRange($prevMonthStart, $prevMonthEnd, $saleRepFilter);
        $monthlySaleInvoices = $this->invoiceCountForCreatedRange($monthStart, $monthEnd, $saleRepFilter);
        $saleChangePct = $prevSale > 0
            ? round((($monthlySale - $prevSale) / $prevSale) * 100, 1)
            : ($monthlySale > 0 ? 100 : 0);

        $monthlyInvoices = (int) (clone $this->paymentHeadsQuery($saleRepFilter))
            ->where('h.commision_month', $monthKey)
            ->count();

        $changePct = $prevRevenue > 0
            ? round((($monthlyRevenue - $prevRevenue) / $prevRevenue) * 100, 1)
            : ($monthlyRevenue > 0 ? 100 : 0);

        $target = $prevRevenue > 0 ? $prevRevenue : max($monthlyRevenue, 1);
        $targetPct = (int) min(100, round(($monthlyRevenue / $target) * 100));

        $saleTarget = $prevSale > 0 ? $prevSale : max($monthlySale, 1);
        $saleTargetPct = (int) min(100, round(($monthlySale / $saleTarget) * 100));

        $texasToday = $this->txDate($this->nowTx());
        $today = $this->receivedOnDay($texasToday, $saleRepFilter);

        $todayCreated = $this->invoiceCountForCreatedRange($todayStart, $todayEnd, $saleRepFilter);

        $yearStart = $monthStart->copy()->startOfYear();
        $custInvoiceCounts = (clone $this->eligibleInvoicesQuery($saleRepFilter))
            ->where('i.created_at', '>=', $yearStart)
            ->select('i.customer_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('i.customer_id')
            ->pluck('cnt', 'customer_id');

        $totalBuyers = $custInvoiceCounts->count();
        $repeatBuyers = $custInvoiceCounts->filter(function ($cnt) {
            return (int) $cnt >= 2;
        })->count();
        $reorderRate = $totalBuyers > 0 ? round(($repeatBuyers / $totalBuyers) * 100, 1) : 0;

        return [
            'monthly_sale' => round($monthlySale, 2),
            'monthly_sale_change_pct' => $saleChangePct,
            'monthly_sale_invoices' => $monthlySaleInvoices,
            'monthly_sale_target_pct' => $saleTargetPct,
            'monthly_revenue' => round($monthlyRevenue, 2),
            'monthly_revenue_change_pct' => $changePct,
            'monthly_invoices' => $monthlyInvoices,
            'monthly_target_pct' => $targetPct,
            'today_received' => $today['amount'],
            'today_invoices' => $today['invoice_count'],
            'today_payment_count' => $today['payment_count'],
            'today_created' => $todayCreated,
            'reorder_rate' => $reorderRate,
            'repeat_buyers' => $repeatBuyers,
            'new_customers' => (int) ($segments['new'] ?? 0),
            'running_customers' => (int) ($segments['running'] ?? 0),
            'dead_customers' => (int) ($segments['dead'] ?? 0),
            'quote_recent' => (int) ($segments['quote_recent'] ?? 0),
            'quote_lifetime' => (int) ($segments['quote_lifetime'] ?? 0),
        ];
    }

    protected function buildTrend(int $year, $saleRepFilter): array
    {
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $saleValues = array_fill(0, 12, 0.0);
        $paymentValues = array_fill(0, 12, 0.0);

        // Sale trend — getInvoiceAnalysis (MONTH(created_at) on eligible invoices)
        $saleRows = (clone $this->eligibleInvoicesQuery($saleRepFilter))
            ->whereYear('i.created_at', $year)
            ->select(
                DB::raw('MONTH(i.created_at) as m'),
                DB::raw('SUM(i.total) as total')
            )
            ->groupBy(DB::raw('MONTH(i.created_at)'))
            ->get();
        foreach ($saleRows as $row) {
            $idx = ((int) $row->m) - 1;
            if ($idx >= 0 && $idx < 12) {
                $saleValues[$idx] = round((float) $row->total, 2);
            }
        }

        // Payment trend — getSaleAnalysis (commision_month)
        $payRows = (clone $this->paymentHeadsQuery($saleRepFilter))
            ->whereNotNull('h.commision_month')
            ->whereYear(DB::raw('STR_TO_DATE(CONCAT(h.commision_month, "-01"), "%Y-%m-%d")'), $year)
            ->select(
                DB::raw('MONTH(STR_TO_DATE(CONCAT(h.commision_month, "-01"), "%Y-%m-%d")) as m'),
                DB::raw('SUM(h.total_amount) as total')
            )
            ->groupBy(DB::raw('MONTH(STR_TO_DATE(CONCAT(h.commision_month, "-01"), "%Y-%m-%d"))'))
            ->get();
        foreach ($payRows as $row) {
            $idx = ((int) $row->m) - 1;
            if ($idx >= 0 && $idx < 12) {
                $paymentValues[$idx] = round((float) $row->total, 2);
            }
        }

        $salePeak = max($saleValues ?: [0]);
        $paymentPeak = max($paymentValues ?: [0]);

        $appNow = Carbon::now(config('app.timezone'));
        $ytdThroughMonth = ((int) $year === (int) $appNow->year) ? (int) $appNow->month : 12;
        $saleYtd = array_sum(array_slice($saleValues, 0, $ytdThroughMonth));
        $payYtd = array_sum(array_slice($paymentValues, 0, $ytdThroughMonth));

        $prevYtdSale = 0.0;
        $prevYtdPay = 0.0;
        for ($m = 1; $m <= $ytdThroughMonth; $m++) {
            $from = Carbon::create($year - 1, $m, 1, 0, 0, 0, config('app.timezone'))->startOfDay();
            $to = $from->copy()->endOfMonth();
            $prevYtdSale += $this->saleForCreatedRange($from, $to, $saleRepFilter);
            $prevYtdPay += $this->receivedForCommissionMonth(sprintf('%04d-%02d', $year - 1, $m), $saleRepFilter);
        }

        $saleYoy = $prevYtdSale > 0
            ? round((($saleYtd - $prevYtdSale) / $prevYtdSale) * 100, 1)
            : ($saleYtd > 0 ? 100 : 0);
        $payYoy = $prevYtdPay > 0
            ? round((($payYtd - $prevYtdPay) / $prevYtdPay) * 100, 1)
            : ($payYtd > 0 ? 100 : 0);

        return [
            'year' => $year,
            'labels' => $labels,
            'sale' => [
                'values' => $saleValues,
                'peak' => round($salePeak, 2),
                'yoy_pct' => $saleYoy,
            ],
            'payment' => [
                'values' => $paymentValues,
                'peak' => round($paymentPeak, 2),
                'yoy_pct' => $payYoy,
            ],
            'values' => $paymentValues,
            'peak' => round($paymentPeak, 2),
            'yoy_pct' => $payYoy,
        ];
    }

    protected function buildTodayPayments($saleRepFilter, int $limit = 8): array
    {
        $today = $this->txDate($this->nowTx());
        $monthKey = $this->commissionMonthKey($this->nowTx());

        $base = (clone $this->paymentHeadsQuery($saleRepFilter))
            ->leftJoin('customers as c', 'c.id', '=', 'h.customer_id')
            ->leftJoin('users as u', 'u.id', '=', 'h.sale_rep')
            ->select(
                'h.id',
                'h.total_amount',
                'h.date',
                'h.commision_month',
                'h.created_at',
                'c.company_name',
                'c.name as customer_name',
                'u.name as sale_person'
            );

        $rows = (clone $base)
            ->whereRaw('DATE(COALESCE(h.date, h.created_at)) = ?', [$today])
            ->orderByDesc(DB::raw('COALESCE(h.date, h.created_at)'))
            ->orderByDesc('h.id')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            $rows = (clone $base)
                ->where('h.commision_month', $monthKey)
                ->orderByDesc('h.id')
                ->limit($limit)
                ->get();
        }

        return $rows->map(function ($row) use ($today) {
            $payDateStr = $row->date
                ? Carbon::parse($row->date)->toDateString()
                : ($row->created_at ? Carbon::parse($row->created_at)->toDateString() : '');
            if ($payDateStr === $today) {
                $ago = 'Today';
            } elseif ($payDateStr) {
                $ago = Carbon::parse($payDateStr, self::TZ)->startOfDay()
                    ->diffForHumans($this->nowTx()->copy()->startOfDay());
            } else {
                $ago = $row->commision_month ?: '';
            }

            return [
                'id' => 'PAY-' . $row->id,
                'name' => $row->company_name ?: ($row->customer_name ?: ('Payment #' . $row->id)),
                'agent' => $row->sale_person ?: '',
                'amount' => round((float) $row->total_amount, 2),
                'status' => 'Received',
                'type' => 'Payment',
                'payment_date' => $payDateStr,
                'commision_month' => $row->commision_month,
                'ago' => $ago,
            ];
        })->values()->all();
    }

    protected function buildAgents(int $month, int $year, $saleRepFilter): array
    {
        // Rank by getSaleAnalysis month bucket (commision_month)
        $commissionMonth = sprintf('%04d-%02d', $year, $month);

        $q = (clone $this->paymentHeadsQuery($saleRepFilter))
            ->join('users', 'users.id', '=', 'h.sale_rep')
            ->where('h.commision_month', $commissionMonth)
            ->where('h.sale_rep', '!=', self::EXCLUDED_SALE_REP)
            ->select(
                'users.name as sale_person',
                'users.id as sale_person_id',
                DB::raw('SUM(h.total_amount) as total_amount'),
                DB::raw('COUNT(h.id) as payment_count')
            )
            ->groupBy('users.name', 'users.id')
            ->orderByDesc('total_amount')
            ->limit(10);

        $rows = $q->get();
        $list = [];
        $rank = 1;
        foreach ($rows as $row) {
            $list[] = [
                'rank' => $rank++,
                'id' => (int) $row->sale_person_id,
                'name' => $row->sale_person ?: 'Unknown',
                'amount' => round((float) $row->total_amount, 2),
                'orders' => (int) $row->payment_count,
                'metric' => 'payment',
            ];
        }

        $activeStaff = (int) User::whereHas('role', function ($r) {
            $r->where('name', 'sales');
        })->count();
        if ($activeStaff < 1) {
            $activeStaff = count($list);
        }

        return [
            'list' => $list,
            'active_staff' => $activeStaff,
            'label' => 'This Month Payment (commission month)',
        ];
    }

    /**
     * Customer segments (mutually exclusive for donut):
     * - New: first-ever production order in current calendar month
     * - Running: order in last 4 months (incl. current), but not New
     * - Dead: had order before, none in last 4 months
     * - Quote Recent: quote in last 3 months, never ordered
     * - Quote Lifetime: only quotes ever (no sale), excluding Quote Recent
     */
    protected function buildSegments(Carbon $now, $saleRepFilter): array
    {
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $threeMonthsAgo = $now->copy()->subMonths(3)->startOfDay();
        $fourMonthsAgo = $now->copy()->subMonths(4)->startOfDay();

        $orderedEver = $this->customerIdsWithOrder(null, null, $saleRepFilter);
        $orderedLast4m = $this->customerIdsWithOrder($fourMonthsAgo, null, $saleRepFilter);
        $newIds = $this->customerIdsWithFirstOrderInRange($monthStart, $monthEnd, $saleRepFilter);

        // Running = active in last 4 months / current, excluding first-order-this-month
        $runningIds = $orderedLast4m->diff($newIds)->values();
        $deadIds = $orderedEver->diff($orderedLast4m)->values();

        $neverOrdered = $this->baseCustomerQuery($saleRepFilter)
            ->whereNotIn('c.id', $orderedEver->all() ?: [0])
            ->pluck('c.id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->values();

        $quotedLast3m = $this->customerIdsWithQuote($threeMonthsAgo, null, $saleRepFilter);
        $quotedEver = $this->customerIdsWithQuote(null, null, $saleRepFilter);

        $quoteRecentIds = $neverOrdered->intersect($quotedLast3m)->values();
        $quoteLifetimeIds = $neverOrdered->intersect($quotedEver)->diff($quoteRecentIds)->values();

        $new = $newIds->count();
        $running = $runningIds->count();
        $dead = $deadIds->count();
        $quoteRecent = $quoteRecentIds->count();
        $quoteLifetimeTotal = $neverOrdered->intersect($quotedEver)->count();
        $quoteLifetimeOther = $quoteLifetimeIds->count();

        $counts = [$new, $running, $dead, $quoteRecent, $quoteLifetimeOther];
        $total = max(1, array_sum($counts));
        $pcts = array_map(function ($n) use ($total) {
            return (int) round(($n / $total) * 100);
        }, $counts);
        $pcts[4] = max(0, 100 - $pcts[0] - $pcts[1] - $pcts[2] - $pcts[3]);

        return [
            'new' => $new,
            'running' => $running,
            'dead' => $dead,
            'quote_recent' => $quoteRecent,
            'quote_lifetime' => $quoteLifetimeTotal,
            'quote_lifetime_other' => $quoteLifetimeOther,
            'new_pct' => $pcts[0],
            'running_pct' => $pcts[1],
            'dead_pct' => $pcts[2],
            'quote_recent_pct' => $pcts[3],
            'quote_lifetime_pct' => $pcts[4],
            'reorder' => $running,
            'reorder_pct' => $pcts[1],
            'labels' => ['New', 'Running', 'Dead', 'Quote Recent', 'Quote Lifetime'],
            'values' => $counts,
            'pct_values' => $pcts,
        ];
    }

    protected function baseCustomerQuery($saleRepFilter = null)
    {
        return DB::table('customers as c')
            ->whereNotIn('c.id', self::TEST_CUSTOMER_IDS)
            ->where('c.sale_representative', '!=', self::EXCLUDED_SALE_REP)
            ->when($saleRepFilter, function ($q) use ($saleRepFilter) {
                $q->where('c.sale_representative', $saleRepFilter);
            });
    }

    /** Customers with production order (new_status = 3), optional date window on COALESCE(job_date, created_at). */
    protected function customerIdsWithOrder(?Carbon $from, ?Carbon $to, $saleRepFilter)
    {
        $q = DB::table('us_customer_order as o')
            ->join('customers as c', 'c.id', '=', 'o.customer_id')
            ->where('o.new_status', 3)
            ->whereNotNull('o.customer_id')
            ->whereNotIn('c.id', self::TEST_CUSTOMER_IDS)
            ->where('c.sale_representative', '!=', self::EXCLUDED_SALE_REP)
            ->when($saleRepFilter, function ($q) use ($saleRepFilter) {
                $q->where('c.sale_representative', $saleRepFilter);
            });

        if ($from) {
            $q->whereRaw('DATE(COALESCE(o.job_date, o.created_at)) >= ?', [$this->txDate($from)]);
        }
        if ($to) {
            $q->whereRaw('DATE(COALESCE(o.job_date, o.created_at)) <= ?', [$this->txDate($to)]);
        }

        return $q->distinct()->pluck('o.customer_id')->map(function ($id) {
            return (int) $id;
        })->values();
    }

    /** Customers whose first-ever production order falls inside the given date range (current month New). */
    protected function customerIdsWithFirstOrderInRange(Carbon $from, Carbon $to, $saleRepFilter)
    {
        $firstOrders = DB::table('us_customer_order as o')
            ->join('customers as c', 'c.id', '=', 'o.customer_id')
            ->where('o.new_status', 3)
            ->whereNotNull('o.customer_id')
            ->whereNotIn('c.id', self::TEST_CUSTOMER_IDS)
            ->where('c.sale_representative', '!=', self::EXCLUDED_SALE_REP)
            ->when($saleRepFilter, function ($q) use ($saleRepFilter) {
                $q->where('c.sale_representative', $saleRepFilter);
            })
            ->select(
                'o.customer_id',
                DB::raw('MIN(DATE(COALESCE(o.job_date, o.created_at))) as first_order_date')
            )
            ->groupBy('o.customer_id')
            ->havingRaw('MIN(DATE(COALESCE(o.job_date, o.created_at))) >= ? AND MIN(DATE(COALESCE(o.job_date, o.created_at))) <= ?', [
                $this->txDate($from),
                $this->txDate($to),
            ])
            ->pluck('customer_id');

        return $firstOrders->map(function ($id) {
            return (int) $id;
        })->values();
    }

    /** Customers with a quote/query record in us_customer_order_latests. */
    protected function customerIdsWithQuote(?Carbon $from, ?Carbon $to, $saleRepFilter)
    {
        $q = DB::table('us_customer_order_latests as q')
            ->join('customers as c', 'c.id', '=', 'q.customer_id')
            ->whereNotNull('q.customer_id')
            ->whereNotIn('c.id', self::TEST_CUSTOMER_IDS)
            ->where('c.sale_representative', '!=', self::EXCLUDED_SALE_REP)
            ->when($saleRepFilter, function ($q) use ($saleRepFilter) {
                $q->where('c.sale_representative', $saleRepFilter);
            });

        if ($from) {
            $q->where('q.created_at', '>=', $this->toAppTz($from));
        }
        if ($to) {
            $q->where('q.created_at', '<=', $this->toAppTz($to->copy()->endOfDay()));
        }

        return $q->distinct()->pluck('q.customer_id')->map(function ($id) {
            return (int) $id;
        })->values();
    }

    protected function deadCustomerIds(Carbon $deathCutoff, $saleRepFilter)
    {
        $orderedEver = $this->customerIdsWithOrder(null, null, $saleRepFilter);
        $orderedRecent = $this->customerIdsWithOrder($deathCutoff, null, $saleRepFilter);

        return $orderedEver->diff($orderedRecent)->values();
    }

    /**
     * Latest invoices — same eligible set as getInvoiceAnalysis, ordered by created_at.
     */
    protected function buildLatestInvoices($saleRepFilter, int $limit = 8): array
    {
        $rows = (clone $this->eligibleInvoicesQuery($saleRepFilter))
            ->leftJoin('customers as c', 'c.id', '=', 'i.customer_id')
            ->leftJoin('users as u', 'u.id', '=', 'i.sale_rep')
            ->select(
                'i.id',
                'i.total',
                'i.payment_status',
                'i.status',
                'i.delete_status',
                'i.created_at',
                'i.date',
                'i.customer_id',
                'i.discount_amount',
                'c.company_name',
                'c.name as customer_name',
                'c.created_at as customer_created_at',
                'u.name as sale_person'
            )
            ->orderByDesc('i.created_at')
            ->orderByDesc('i.id')
            ->limit($limit)
            ->get();

        $ids = $rows->pluck('id');
        $paidMap = collect();
        $orderCountMap = collect();
        if ($ids->isNotEmpty()) {
            $paidMap = DB::table('us_customer_account_payment_status_detail')
                ->select('invoice_id', DB::raw('SUM(amount) as paid'))
                ->whereIn('invoice_id', $ids->all())
                ->whereNull('deleted_at')
                ->groupBy('invoice_id')
                ->pluck('paid', 'invoice_id');

            $custIds = $rows->pluck('customer_id')->filter()->unique()->all();
            if ($custIds) {
                $orderCountMap = (clone $this->eligibleInvoicesQuery($saleRepFilter))
                    ->whereIn('i.customer_id', $custIds)
                    ->select('i.customer_id', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('i.customer_id')
                    ->pluck('cnt', 'customer_id');
            }
        }

        return $rows->map(function ($row) use ($paidMap, $orderCountMap) {
            $total = round((float) $row->total, 2);
            $discount = round((float) ($row->discount_amount ?? 0), 2);
            $paid = round((float) ($paidMap[$row->id] ?? 0), 2);
            $balance = round(max(0, $total - $discount - $paid), 2);

            if ($balance <= 0.009 && $paid > 0) {
                $status = 'Paid';
            } elseif ($paid > 0) {
                $status = 'Part paid';
            } else {
                $status = 'Unpaid';
            }

            $custInvoices = (int) ($orderCountMap[$row->customer_id] ?? 0);
            if ($custInvoices >= 5) {
                $type = 'VIP';
            } elseif ($custInvoices >= 2) {
                $type = 'Reorder';
            } else {
                $type = 'New';
            }

            $when = $row->created_at ? Carbon::parse($row->created_at) : null;

            return [
                'id' => 'INV-' . $row->id,
                'invoice_id' => (int) $row->id,
                'name' => $row->company_name ?: ($row->customer_name ?: ($row->sale_person ?: 'Customer')),
                'type' => $type,
                'amount' => $total,
                'paid' => $paid,
                'balance' => $balance,
                'status' => $status,
                'invoice_date' => $when ? $when->toDateString() : '',
                'ago' => $when ? $when->diffForHumans() : '',
            ];
        })->values()->all();
    }
}
