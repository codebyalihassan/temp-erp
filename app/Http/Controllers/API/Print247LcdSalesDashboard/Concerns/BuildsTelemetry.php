<?php

namespace App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * LCD Sales wallboard telemetry — matches docs/LCD_SALES_DASHBOARD_API.md
 * SalesScreen.js contract: raw numbers only, customerRatio, today/monthly KPI prefixes.
 */
trait BuildsTelemetry
{
    /**
     * @return array{daily: array, monthly: array, latestInvoices: array}
     */
    protected function buildTelemetryPayload(Carbon $now): array
    {
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $monthStart = $now->copy()->startOfMonth()->startOfDay();
        $prevMonthStart = $monthStart->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay();
        $prevMonthEnd = $prevMonthStart->copy()->endOfMonth()->endOfDay();
        $yesterdayStart = $todayStart->copy()->subDay();
        $yesterdayEnd = $yesterdayStart->copy()->endOfDay();

        // Same calendar day last month (capped to that month's length) — fair MoM for MTD revenue
        $prevMtdDay = min((int) $now->day, (int) $prevMonthStart->daysInMonth);
        $prevMtdEnd = $prevMonthStart->copy()->day($prevMtdDay)->endOfDay();

        // Sale totals: skip unpaid manual invoices (daily + monthly)
        $mtdInvoiced = $this->invoicedBetween($monthStart, $todayEnd, true);
        $prevMtdInvoiced = $this->invoicedBetween($prevMonthStart, $prevMtdEnd, true);
        $todayInvoiced = $this->invoicedBetween($todayStart, $todayEnd, true);
        $yesterdayInvoiced = $this->invoicedBetween($yesterdayStart, $yesterdayEnd, true);

        $todayCash = $this->cashByPaymentDate($todayStart, $todayEnd);
        $yesterdayCash = $this->cashByPaymentDate($yesterdayStart, $yesterdayEnd);
        $mtdCash = $this->cashByCommissionMonths([$now->format('Y-m')]);
        $prevMtdCash = $this->cashByCommissionMonths([$prevMonthStart->format('Y-m')]);

        // Same 5-bucket ratio as LCD wallboard /sales-dashboard (company-wide snapshot)
        $segments = $this->buildCustomerSegments($now);
        $customerRatio = $this->buildCustomerRatio($segments);

        // Period-specific New / Reorder among buyers (not company-wide Running 4m)
        $mixToday = $this->periodBuyerMix($todayStart, $todayEnd);
        $mixMtd = $this->periodBuyerMix($monthStart, $todayEnd);

        $monthlyTarget = $this->monthlyTarget();
        $dailyTarget = $this->dailyTarget();

        $todayTargetAchievement = $dailyTarget > 0
            ? (int) round(($todayInvoiced['amount'] / $dailyTarget) * 100)
            : 0;
        $mtdTargetPct = $monthlyTarget > 0
            ? (int) round(($mtdInvoiced['amount'] / $monthlyTarget) * 100)
            : 0;

        return [
            'daily' => [
                'meta' => [
                    'title' => 'Daily Operations Telemetry',
                    'subtitle' => 'Real-time production velocity, daily quota & live invoices',
                    'tag' => 'Daily Live Update',
                    'chartXAxisTitle' => 'Hourly Production Velocity (Today)',
                    'barChartTitle' => 'Daily Target vs Actual (This Week)',
                    'barChartSubtitle' => 'Weekday production quota execution',
                ],
                'kpi' => $this->buildDailyKpi([
                    'revenue' => $todayInvoiced['amount'],
                    'revenuePrev' => $yesterdayInvoiced['amount'],
                    'orders' => $todayInvoiced['invoice_count'],
                    'todayPayments' => $todayCash['amount'],
                    'todayPaymentsCount' => $todayCash['payment_count'],
                    'yesterdayPayments' => $yesterdayCash['amount'],
                    'mix' => $mixToday,
                    'deadCount' => (int) ($segments['dead'] ?? 0),
                    'target' => $dailyTarget,
                    'targetAchievement' => $todayTargetAchievement,
                ]),
                'todayInvoices' => $this->invoicesForPeriod($todayStart, $todayEnd, $now, null, true),
                'revenueTrend' => $this->hourlyRevenueTrend($todayStart, $now, $dailyTarget),
                'customerRatio' => $customerRatio,
                'targetVsActual' => $this->weekdayTargetVsActual($now, $dailyTarget),
                'topAgents' => $this->buildTopAgents([$now->format('Y-m')], 10, $dailyTarget / 3),
            ],
            'monthly' => [
                'meta' => [
                    'title' => 'Monthly Cumulative Print Performance (MTD)',
                    'subtitle' => 'Month-to-date packaging volume, quarterly press quota & customer distribution',
                    'tag' => 'Monthly Update',
                    'chartXAxisTitle' => 'Monthly Production Trajectory (30 Days)',
                    'barChartTitle' => 'Monthly Target vs Actual',
                    'barChartSubtitle' => 'Quarterly press quota benchmark',
                ],
                'kpi' => $this->buildMonthlyKpi([
                    'revenue' => $mtdInvoiced['amount'],
                    'revenuePrev' => $prevMtdInvoiced['amount'],
                    'orders' => $mtdInvoiced['invoice_count'],
                    'monthlyPayments' => $mtdCash['amount'],
                    'monthlyPaymentsCount' => $mtdCash['payment_count'],
                    'monthlyPaymentsPrev' => $prevMtdCash['amount'],
                    'mix' => $mixMtd,
                    'deadCount' => (int) ($segments['dead'] ?? 0),
                    'target' => $monthlyTarget,
                    'targetPct' => $mtdTargetPct,
                ]),
                'revenueTrend' => $this->mtdBucketRevenueTrend($monthStart, $now, $monthlyTarget),
                'customerRatio' => $customerRatio,
                'targetVsActual' => $this->monthlyTargetVsActual($now, $monthlyTarget),
                'topAgents' => $this->buildTopAgents([$now->format('Y-m')], 10, $monthlyTarget / 3),
            ],
            'latestInvoices' => $this->invoicesForPeriod(null, null, $now, 12),
        ];
    }

    protected function buildDailyKpi(array $p): array
    {
        $mix = $p['mix'];
        $growth = $this->pctChange((float) $p['revenue'], (float) $p['revenuePrev']);

        return [
            'todayRevenue' => $this->money($p['revenue']),
            'todayGrowth' => $this->formatSignedPct($growth),
            'todayPayments' => $this->money($p['todayPayments']),
            'todayPaymentsCount' => (int) $p['todayPaymentsCount'],
            'yesterdayPayments' => $this->money($p['yesterdayPayments']),
            'todayReceived' => $this->money($p['todayPayments']),
            'todayOrders' => (int) $p['orders'],
            'todayReordersRate' => number_format((float) ($mix['reorder_rate'] ?? 0), 1) . '%',
            'todayReordersCount' => (int) ($mix['reorder_count'] ?? 0),
            'todayNewCount' => (int) ($mix['new_count'] ?? 0),
            'todayDeadCount' => (int) ($p['deadCount'] ?? 0),
            'winBackAccounts' => (int) ($mix['winback_count'] ?? 0),
            'todayTarget' => $this->money($p['target']),
            'todayTargetAchievement' => (int) $p['targetAchievement'],
        ];
    }

    protected function buildMonthlyKpi(array $p): array
    {
        $mix = $p['mix'];
        $growth = $this->pctChange((float) $p['revenue'], (float) $p['revenuePrev']);
        $payGrowth = $this->pctChange(
            (float) $p['monthlyPayments'],
            (float) $p['monthlyPaymentsPrev']
        );

        return [
            'monthlyRevenue' => $this->money($p['revenue']),
            'monthlyGrowth' => $this->formatSignedPct($growth),
            'monthlyPayments' => $this->money($p['monthlyPayments']),
            'monthlyPaymentsCount' => (int) $p['monthlyPaymentsCount'],
            'monthlyPaymentsGrowth' => $this->formatSignedPct($payGrowth),
            'monthlyReceived' => $this->money($p['monthlyPayments']),
            'monthlyOrders' => (int) $p['orders'],
            'monthlyReordersRate' => number_format((float) ($mix['reorder_rate'] ?? 0), 1) . '%',
            'monthlyReordersCount' => (int) ($mix['reorder_count'] ?? 0),
            'monthlyNewCount' => (int) ($mix['new_count'] ?? 0),
            'monthlyDeadCount' => (int) ($p['deadCount'] ?? 0),
            'winBackAccounts' => (int) ($mix['winback_count'] ?? 0),
            'monthlyTarget' => $this->money($p['target']),
            'monthlyTargetPercent' => ((int) $p['targetPct']) . '%',
        ];
    }

    /**
     * Buyers in date range split into New vs Reorder (production orders, new_status=3).
     * Reorder = ordered in range AND had at least one production order before range start.
     * New = first-ever production order falls inside range.
     *
     * @return array{reorder_count: int, new_count: int, winback_count: int, reorder_rate: float}
     */
    protected function periodBuyerMix(Carbon $start, Carbon $end): array
    {
        $from = $start->toDateString();
        $to = $end->toDateString();

        $buyersInRange = $this->customerIdsWithOrder($start, $end);
        if ($buyersInRange->isEmpty()) {
            return [
                'reorder_count' => 0,
                'new_count' => 0,
                'winback_count' => 0,
                'reorder_rate' => 0.0,
            ];
        }

        $priorLastDates = DB::table('us_customer_order as o')
            ->join('customers as c', 'c.id', '=', 'o.customer_id')
            ->where('o.new_status', 3)
            ->whereIn('o.customer_id', $buyersInRange->all())
            ->whereRaw('DATE(COALESCE(o.job_date, o.created_at)) < ?', [$from])
            ->when($this->excludedCustomerIds(), function ($q) {
                $q->whereNotIn('c.id', $this->excludedCustomerIds());
            })
            ->when($this->excludedRepIds(), function ($q) {
                $q->whereNotIn('c.sale_representative', $this->excludedRepIds());
            })
            ->selectRaw('o.customer_id, MAX(DATE(COALESCE(o.job_date, o.created_at))) as last_date')
            ->groupBy('o.customer_id')
            ->pluck('last_date', 'customer_id');

        $reorder = 0;
        $new = 0;
        $winback = 0;

        foreach ($buyersInRange as $cid) {
            // First-ever order in this window → New; otherwise Reorder
            if (!isset($priorLastDates[$cid])) {
                $new++;
                continue;
            }

            $reorder++;
            try {
                if (Carbon::parse($priorLastDates[$cid])->diffInDays(Carbon::parse($from)) >= 180) {
                    $winback++;
                }
            } catch (\Exception $e) {
                // ignore
            }
        }

        $active = max(1, $reorder + $new);

        return [
            'reorder_count' => $reorder,
            'new_count' => $new,
            'winback_count' => $winback,
            'reorder_rate' => round(($reorder / $active) * 100, 1),
        ];
    }

    /**
     * LCD wallboard donut — exact 5 labels + same checks as SalesDashboardController::buildSegments.
     *
     * @return list<array{name: string, value: int, percentage: int, color: string}>
     */
    protected function buildCustomerRatio(array $segments): array
    {
        return [
            [
                'name' => 'New (1st order)',
                'value' => (int) ($segments['new'] ?? 0),
                'percentage' => (int) ($segments['new_pct'] ?? 0),
                'color' => '#8b5cf6',
            ],
            [
                'name' => 'Running (4m)',
                'value' => (int) ($segments['running'] ?? 0),
                'percentage' => (int) ($segments['running_pct'] ?? 0),
                'color' => '#10b981',
            ],
            [
                'name' => 'Dead (4m)',
                'value' => (int) ($segments['dead'] ?? 0),
                'percentage' => (int) ($segments['dead_pct'] ?? 0),
                'color' => '#f43f5e',
            ],
            [
                'name' => 'Quote Recent',
                'value' => (int) ($segments['quote_recent'] ?? 0),
                'percentage' => (int) ($segments['quote_recent_pct'] ?? 0),
                'color' => '#f59e0b',
            ],
            [
                'name' => 'Quote Lifetime',
                'value' => (int) ($segments['quote_lifetime_other'] ?? 0),
                'percentage' => (int) ($segments['quote_lifetime_pct'] ?? 0),
                'color' => '#64748b',
            ],
        ];
    }

    /**
     * Same logic as Lcd\SalesDashboardController::buildSegments.
     * - New: first production order this calendar month
     * - Running: ordered in last 4 months, excluding New
     * - Dead: ordered ever, but not in last 4 months
     * - Quote Recent: never ordered, quoted in last 3 months
     * - Quote Lifetime (other): never ordered, quoted ever, excluding Quote Recent
     */
    protected function buildCustomerSegments(Carbon $now): array
    {
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $threeMonthsAgo = $now->copy()->subMonths(3)->startOfDay();
        $fourMonthsAgo = $now->copy()->subMonths(4)->startOfDay();

        $orderedEver = $this->customerIdsWithOrder(null, null);
        $orderedLast4m = $this->customerIdsWithOrder($fourMonthsAgo, null);
        $newIds = $this->customerIdsWithFirstOrderInRange($monthStart, $monthEnd);

        $runningIds = $orderedLast4m->diff($newIds)->values();
        $deadIds = $orderedEver->diff($orderedLast4m)->values();

        $neverOrdered = $this->baseCustomerQuery()
            ->whereNotIn('c.id', $orderedEver->all() ?: [0])
            ->pluck('c.id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->values();

        $quotedLast3m = $this->customerIdsWithQuote($threeMonthsAgo, null);
        $quotedEver = $this->customerIdsWithQuote(null, null);

        $quoteRecentIds = $neverOrdered->intersect($quotedLast3m)->values();
        $quoteLifetimeIds = $neverOrdered->intersect($quotedEver)->diff($quoteRecentIds)->values();

        $new = $newIds->count();
        $running = $runningIds->count();
        $dead = $deadIds->count();
        $quoteRecent = $quoteRecentIds->count();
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
            'quote_lifetime_other' => $quoteLifetimeOther,
            'new_pct' => $pcts[0],
            'running_pct' => $pcts[1],
            'dead_pct' => $pcts[2],
            'quote_recent_pct' => $pcts[3],
            'quote_lifetime_pct' => $pcts[4],
        ];
    }

    protected function baseCustomerQuery()
    {
        $q = DB::table('customers as c');
        if ($this->excludedCustomerIds()) {
            $q->whereNotIn('c.id', $this->excludedCustomerIds());
        }
        if ($this->excludedRepIds()) {
            $q->whereNotIn('c.sale_representative', $this->excludedRepIds());
        }

        return $q;
    }

    /** Production orders (new_status = 3), optional DATE(COALESCE(job_date, created_at)) window. */
    protected function customerIdsWithOrder(?Carbon $from, ?Carbon $to)
    {
        $q = DB::table('us_customer_order as o')
            ->join('customers as c', 'c.id', '=', 'o.customer_id')
            ->where('o.new_status', 3)
            ->whereNotNull('o.customer_id');

        if ($this->excludedCustomerIds()) {
            $q->whereNotIn('c.id', $this->excludedCustomerIds());
        }
        if ($this->excludedRepIds()) {
            $q->whereNotIn('c.sale_representative', $this->excludedRepIds());
        }

        if ($from) {
            $q->whereRaw('DATE(COALESCE(o.job_date, o.created_at)) >= ?', [$from->toDateString()]);
        }
        if ($to) {
            $q->whereRaw('DATE(COALESCE(o.job_date, o.created_at)) <= ?', [$to->toDateString()]);
        }

        return $q->distinct()->pluck('o.customer_id')->map(function ($id) {
            return (int) $id;
        })->values();
    }

    /** First-ever production order falls in range (current-month New). */
    protected function customerIdsWithFirstOrderInRange(Carbon $from, Carbon $to)
    {
        $q = DB::table('us_customer_order as o')
            ->join('customers as c', 'c.id', '=', 'o.customer_id')
            ->where('o.new_status', 3)
            ->whereNotNull('o.customer_id');

        if ($this->excludedCustomerIds()) {
            $q->whereNotIn('c.id', $this->excludedCustomerIds());
        }
        if ($this->excludedRepIds()) {
            $q->whereNotIn('c.sale_representative', $this->excludedRepIds());
        }

        return $q->select(
                'o.customer_id',
                DB::raw('MIN(DATE(COALESCE(o.job_date, o.created_at))) as first_order_date')
            )
            ->groupBy('o.customer_id')
            ->havingRaw(
                'MIN(DATE(COALESCE(o.job_date, o.created_at))) >= ? AND MIN(DATE(COALESCE(o.job_date, o.created_at))) <= ?',
                [$from->toDateString(), $to->toDateString()]
            )
            ->pluck('customer_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->values();
    }

    /** Customers with quote in us_customer_order_latests. */
    protected function customerIdsWithQuote(?Carbon $from, ?Carbon $to)
    {
        $q = DB::table('us_customer_order_latests as q')
            ->join('customers as c', 'c.id', '=', 'q.customer_id')
            ->whereNotNull('q.customer_id');

        if ($this->excludedCustomerIds()) {
            $q->whereNotIn('c.id', $this->excludedCustomerIds());
        }
        if ($this->excludedRepIds()) {
            $q->whereNotIn('c.sale_representative', $this->excludedRepIds());
        }

        if ($from) {
            $q->where('q.created_at', '>=', $from->copy()->timezone(config('app.timezone')));
        }
        if ($to) {
            $q->where('q.created_at', '<=', $to->copy()->endOfDay()->timezone(config('app.timezone')));
        }

        return $q->distinct()->pluck('q.customer_id')->map(function ($id) {
            return (int) $id;
        })->values();
    }

    /**
     * Cumulative hourly invoiced velocity for today (08:00–22:00).
     *
     * @return list<array{period: string, revenue: float, target: float, orders: int}>
     */
    protected function hourlyRevenueTrend(Carbon $todayStart, Carbon $now, float $dailyTarget): array
    {
        $q = $this->eligibleInvoiceQuery()
            ->whereRaw('DATE(i.created_at) = ?', [$todayStart->toDateString()]);
        $this->applyExcludeUnpaidManual($q);

        $rows = $q->selectRaw('HOUR(i.created_at) as hr, COALESCE(SUM(i.total), 0) as amount, COUNT(*) as cnt')
            ->groupBy(DB::raw('HOUR(i.created_at)'))
            ->orderBy('hr')
            ->get()
            ->keyBy('hr');

        $slots = [];
        for ($h = 8; $h <= 22; $h += 2) {
            $slots[] = $h;
        }

        $cumRevenue = 0.0;
        $cumOrders = 0;
        $out = [];
        $hoursInDay = 14;

        foreach ($slots as $idx => $hour) {
            for ($h = ($idx === 0 ? 0 : $slots[$idx - 1] + 1); $h <= $hour; $h++) {
                $row = $rows->get($h);
                $cumRevenue += (float) ($row->amount ?? 0);
                $cumOrders += (int) ($row->cnt ?? 0);
            }
            $progress = min(1, ($hour - 8 + 2) / $hoursInDay);
            $out[] = [
                'period' => sprintf('%02d:00', $hour),
                'revenue' => $this->money($cumRevenue),
                'target' => $this->money($dailyTarget * $progress),
                'orders' => $cumOrders,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{label: string, actual: float, target: float}>
     */
    protected function weekdayTargetVsActual(Carbon $now, float $dailyTarget): array
    {
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $out = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);
            $label = $day->format('D');
            if ($day->isSameDay($now)) {
                $label .= ' (Today)';
            }

            $stats = $this->invoicedBetween($day->copy()->startOfDay(), $day->copy()->endOfDay(), true);
            $actual = $day->gt($now->copy()->endOfDay()) ? 0.0 : $stats['amount'];

            $out[] = [
                'label' => $label,
                'actual' => $this->money($actual),
                'target' => $this->money($dailyTarget),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{period: string, revenue: float, target: float, orders: int}>
     */
    protected function mtdBucketRevenueTrend(Carbon $monthStart, Carbon $now, float $monthlyTarget): array
    {
        $daysInMonth = $monthStart->daysInMonth;
        $bucketSize = 5;
        $out = [];
        $cumRevenue = 0.0;
        $cumOrders = 0;

        for ($startDay = 1; $startDay <= $daysInMonth; $startDay += $bucketSize) {
            $endDay = min($startDay + $bucketSize - 1, $daysInMonth);
            $bucketStart = $monthStart->copy()->day($startDay)->startOfDay();
            $bucketEnd = $monthStart->copy()->day($endDay)->endOfDay();

            if ($bucketStart->gt($now)) {
                break;
            }

            $rangeEnd = $bucketEnd->lt($now) ? $bucketEnd : $now->copy();
            $stats = $this->invoicedBetween($bucketStart, $rangeEnd, true);
            $cumRevenue += $stats['amount'];
            $cumOrders += $stats['invoice_count'];

            $progress = min(1, $endDay / max(1, $daysInMonth));
            $out[] = [
                'period' => 'Day ' . $startDay . '-' . $endDay,
                'revenue' => $this->money($cumRevenue),
                'target' => $this->money($monthlyTarget * $progress),
                'orders' => $cumOrders,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{label: string, actual: float, target: float}>
     */
    protected function monthlyTargetVsActual(Carbon $now, float $monthlyTarget): array
    {
        $out = [];
        $cursor = $now->copy()->startOfMonth()->subMonthsNoOverflow(5);

        for ($i = 0; $i < 6; $i++) {
            $start = $cursor->copy()->startOfMonth()->startOfDay();
            $end = $cursor->isSameMonth($now)
                ? $now->copy()
                : $cursor->copy()->endOfMonth()->endOfDay();
            $stats = $this->invoicedBetween($start, $end, true);

            $out[] = [
                'label' => $cursor->format('M'),
                'actual' => $this->money($stats['amount']),
                'target' => $this->money($monthlyTarget),
            ];
            $cursor->addMonthNoOverflow();
        }

        return $out;
    }

    /**
     * Top agents ranked by payments received for the given commission month(s).
     *
     * @param  list<string>  $months  YYYY-MM values matching invoice_payment_heads.commision_month
     * @return list<array{
     *   rank: int, name: string, role: string, revenue: float,
     *   orders: int, quota: int, target: float, avatar: string, badge: string
     * }>
     */
    protected function buildTopAgents(array $months, int $limit, float $perAgentTarget): array
    {
        if (empty($months)) {
            return [];
        }

        $q = DB::table('invoice_payment_heads as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.sale_rep')
            ->whereNull('h.deleted_at')
            ->whereIn('h.commision_month', $months);

        if ($this->excludedRepIds()) {
            $q->where(function ($w) {
                $w->whereNull('h.sale_rep')
                    ->orWhereNotIn('h.sale_rep', $this->excludedRepIds());
            });
        }

        $rows = $q->selectRaw('
                h.sale_rep as rep_id,
                COALESCE(u.name, "Unassigned") as name,
                COALESCE(SUM(h.total_amount), 0) as amount,
                COUNT(h.id) as payment_count
            ')
            ->groupBy('h.sale_rep', 'u.name')
            ->orderByDesc('amount')
            ->limit($limit)
            ->get();

        $out = [];
        $rank = 1;

        foreach ($rows as $row) {
            $revenue = $this->money($row->amount);
            $target = $this->money($perAgentTarget);

            $out[] = [
                'rank' => $rank,
                'name' => (string) $row->name,
                'role' => 'Sales Rep',
                'revenue' => $revenue,
                'orders' => (int) $row->payment_count,
                'quota' => $target > 0 ? (int) round(($revenue / $target) * 100) : 0,
                'target' => $target,
                'avatar' => $this->initials((string) $row->name),
                'badge' => $this->agentBadge($rank),
            ];
            $rank++;
        }

        return $out;
    }

    /**
     * Eligible invoices for a date window (same set as todayRevenue).
     * Paid amount from us_customer_account_payment_status_detail (manual + production).
     *
     * @return list<array{
     *   id: string, client: string, invoiceFor: string, amount: float,
     *   amountPaid: float, balance: float, method: string, date: string,
     *   timestamp: string, status: string, poNum: string|null,
     *   repId: int|null, repName: string|null
     * }>
     */
    protected function invoicesForPeriod(?Carbon $start, ?Carbon $end, Carbon $now, ?int $limit = null, bool $excludeUnpaidManual = false): array
    {
        // Same table ERP uses for all invoice payments (manual + production)
        $paidSub = DB::table('us_customer_account_payment_status_detail')
            ->select('invoice_id', DB::raw('SUM(amount) as paid'))
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        $firstLine = DB::table('invoice_details as d')
            ->select('d.invoice_id', DB::raw('MIN(d.id) as first_detail_id'))
            ->where('d.status', 1)
            ->groupBy('d.invoice_id');

        $q = $this->eligibleInvoiceQuery()
            ->leftJoin('customers as c', 'c.id', '=', 'i.customer_id')
            ->leftJoinSub($paidSub, 'p', function ($join) {
                $join->on('p.invoice_id', '=', 'i.id');
            })
            ->leftJoinSub($firstLine, 'fl', function ($join) {
                $join->on('fl.invoice_id', '=', 'i.id');
            })
            ->leftJoin('invoice_details as d', 'd.id', '=', 'fl.first_detail_id')
            ->leftJoin('users as u', 'u.id', '=', 'i.sale_rep');

        if ($excludeUnpaidManual) {
            $this->applyExcludeUnpaidManual($q);
        }

        if ($start && $end) {
            $q->whereRaw('DATE(i.created_at) >= ?', [$start->toDateString()])
                ->whereRaw('DATE(i.created_at) <= ?', [$end->toDateString()]);
        }

        $fetchLimit = $limit !== null ? max($limit * 2, $limit) : 500;

        $rows = $q->orderByDesc('i.created_at')
            ->orderByDesc('i.id')
            ->limit($fetchLimit)
            ->selectRaw('
                i.id,
                i.total,
                i.created_at,
                i.payment_status,
                i.po_num,
                COALESCE(i.discount_amount, 0) as discount_amount,
                i.sale_rep,
                COALESCE(u.name, "") as rep_name,
                COALESCE(NULLIF(TRIM(c.company_name), ""), c.name, "Unknown") as client,
                COALESCE(NULLIF(TRIM(d.heading), ""), CONCAT("Invoice #", i.id)) as invoice_for,
                COALESCE(p.paid, 0) as paid
            ')
            ->get();

        $seen = [];
        $out = [];

        foreach ($rows as $row) {
            $id = (int) $row->id;
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;

            $amount = $this->money($row->total);
            $discount = $this->money($row->discount_amount ?? 0);
            $paid = $this->money($row->paid);
            $due = max(0.0, $amount - $discount);
            $balance = $this->money(max(0.0, $due - $paid));
            $paymentStatus = (int) ($row->payment_status ?? 0);
            $created = $row->created_at
                ? Carbon::parse($row->created_at)->timezone($this->businessTz())
                : null;

            // Prefer ledger paid from us_customer_account_payment_status_detail;
            // fall back to invoices.payment_status (0 unpaid / 1 partial / 2 paid)
            if ($paymentStatus === 2 || ($paid > 0 && $balance <= 0.009)) {
                $status = 'Paid';
            } elseif ($paymentStatus === 1 || $paid > 0.009) {
                $status = 'Part paid';
            } else {
                $status = 'Unpaid';
            }

            $poNum = $row->po_num !== null ? (string) $row->po_num : null;
            $method = $this->latestPaymentMethod($id);
            if (!$method) {
                $method = ($poNum === 'manual') ? 'Manual' : 'Invoice';
            }

            $out[] = [
                'id' => 'INV-' . $id,
                'client' => (string) $row->client,
                'invoiceFor' => (string) $row->invoice_for,
                'amount' => $amount,
                'amountPaid' => $paid,
                'balance' => $balance,
                'method' => $method,
                'date' => $this->relativeTime($created, $now),
                'timestamp' => $created
                    ? $created->copy()->utc()->format('Y-m-d\TH:i:s.000\Z')
                    : Carbon::now('UTC')->format('Y-m-d\TH:i:s.000\Z'),
                'status' => $status,
                'poNum' => $poNum,
                'repId' => $row->sale_rep !== null ? (int) $row->sale_rep : null,
                'repName' => $row->rep_name !== '' ? (string) $row->rep_name : null,
            ];

            if ($limit !== null && count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * Latest payment method for an invoice from us_customer_account_payment_status_detail
     * (+ payment head / method). Manual heads without a method → "Manual".
     */
    protected function latestPaymentMethod(int $invoiceId): ?string
    {
        $row = DB::table('us_customer_account_payment_status_detail as d')
            ->leftJoin('invoice_payment_heads as h', 'h.id', '=', 'd.payment_head_id')
            ->leftJoin('customer_payment_methods as m', 'm.id', '=', 'h.customer_payment_method_id')
            ->where('d.invoice_id', $invoiceId)
            ->whereNull('d.deleted_at')
            ->orderByDesc('d.id')
            ->selectRaw('m.name as method_name, h.manually_paid, d.amount')
            ->first();

        if (!$row) {
            return null;
        }

        $name = $row->method_name ?? null;
        if ($name) {
            $lower = strtolower((string) $name);
            if (str_contains($lower, 'ach')) {
                return 'ACH Transfer';
            }
            if (str_contains($lower, 'wire')) {
                return 'Wire Transfer';
            }
            if (str_contains($lower, 'stripe') || str_contains($lower, 'card') || str_contains($lower, 'credit')) {
                return 'Stripe Online';
            }
            if (str_contains($lower, 'check')) {
                return 'Check';
            }
            if (str_contains($lower, 'manual')) {
                return 'Manual';
            }

            return (string) $name;
        }

        if (!empty($row->manually_paid) || (float) ($row->amount ?? 0) > 0) {
            return 'Manual';
        }

        return null;
    }
}
