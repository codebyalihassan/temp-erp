<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CEO Overview KPI aggregate — one response for the React Overview screen.
 *
 * Aligns with existing CEO helpers:
 * - Cash collected → commission month (getSaleAnalysis / payments)
 * - Invoiced → getInvoiceAnalysis eligible set + DATE(created_at)
 * - Outstanding → production pending ledger
 * - Weekly chart collected → payment head `date` (by payment date)
 * - Quotes / win rate → us_customer_order_latests + accepted invoices
 */
trait HandlesOverview
{
    public function overview(Request $request): JsonResponse
    {
        $from = $request->input('from');
        $to = $request->input('to');

        if (($from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $from)) ||
            ($to && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $to))) {
            return $this->error('invalid_parameter', '`from` and `to` must be dates (YYYY-MM-DD)', 422);
        }

        $tz = $this->businessTz();
        $now = Carbon::now($tz);

        if (!$from || !$to) {
            $from = $now->copy()->startOfMonth()->toDateString();
            $to = $now->copy()->endOfMonth()->toDateString();
        }

        try {
            $periodStart = Carbon::createFromFormat('Y-m-d', $from, $tz)->startOfDay();
            $periodEnd = Carbon::createFromFormat('Y-m-d', $to, $tz)->endOfDay();
        } catch (\Exception $e) {
            return $this->error('invalid_parameter', '`from` / `to` could not be parsed', 422);
        }

        if ($periodStart->gt($periodEnd)) {
            return $this->error('invalid_parameter', '`from` must be on or before `to`', 422);
        }

        $days = $periodStart->diffInDays($periodEnd) + 1;

        // Full calendar month → compare to previous calendar month (dashboard MoM).
        // Otherwise → same-length window immediately before `from`.
        if ($periodStart->day === 1
            && $periodEnd->isSameMonth($periodStart)
            && (int) $periodEnd->day === (int) $periodStart->daysInMonth
        ) {
            $prevStart = $periodStart->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay();
            $prevEnd = $prevStart->copy()->endOfMonth()->endOfDay();
        } else {
            $prevEnd = $periodStart->copy()->subDay()->endOfDay();
            $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();
        }

        $currentCash = $this->overviewCashCollected($periodStart, $periodEnd);
        $prevCash = $this->overviewCashCollected($prevStart, $prevEnd);

        $currentInvoiced = $this->overviewInvoiced($periodStart, $periodEnd);
        $prevInvoiced = $this->overviewInvoiced($prevStart, $prevEnd);

        $currentCancelled = $this->invoiceCancelledPeriodStats(
            $periodStart->toDateString(),
            $periodEnd->toDateString()
        );
        $prevCancelled = $this->invoiceCancelledPeriodStats(
            $prevStart->toDateString(),
            $prevEnd->toDateString()
        );

        $outstanding = $this->overviewOutstanding();

        $currentWin = $this->overviewQuoteWin($periodStart, $periodEnd);
        $prevWin = $this->overviewQuoteWin($prevStart, $prevEnd);

        $funnelCurrent = $this->overviewQuoteFunnel($periodStart, $periodEnd);
        $funnelPrev = $this->overviewQuoteFunnel($prevStart, $prevEnd);

        $weeks = $this->overviewWeeklyCashVsInvoiced(10);
        $topAgents = $this->overviewTopSaleAgents($periodStart, $periodEnd, 10);
        $topClients = $this->overviewTopClients($periodStart, $periodEnd, 10);
        $monthsCount = max(1, min(36, (int) $request->input('months', 12)));
        $invoicedPerMonth = $this->overviewInvoicedPerMonth($periodEnd, $monthsCount);

        $currency = $this->currency();

        return $this->itemResponse([
            'period' => [
                'from' => $periodStart->toDateString(),
                'to' => $periodEnd->toDateString(),
                'label' => $this->overviewPeriodLabel($periodStart, $periodEnd, $now),
                'previous_from' => $prevStart->toDateString(),
                'previous_to' => $prevEnd->toDateString(),
            ],
            'currency' => $currency,
            'timezone' => $tz,
            'generated_at' => Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z'),

            'cash_collected' => [
                'amount' => $currentCash['amount'],
                'payment_count' => $currentCash['payment_count'],
                'change_pct' => $this->overviewPctChange($currentCash['amount'], $prevCash['amount']),
                'basis' => 'commission_month',
                'note' => 'by commission month',
                'previous_amount' => $prevCash['amount'],
            ],

            'invoiced' => [
                'amount' => $currentInvoiced['amount'],
                'invoice_count' => $currentInvoiced['invoice_count'],
                'change_pct' => $this->overviewPctChange($currentInvoiced['amount'], $prevInvoiced['amount']),
                'basis' => 'created_at',
                'note' => 'excluding cancelled',
                'previous_amount' => $prevInvoiced['amount'],
            ],

            'cancelled' => [
                'amount' => $currentCancelled['amount'],
                'invoice_count' => $currentCancelled['invoice_count'],
                'change_pct' => $this->overviewPctChange($currentCancelled['amount'], $prevCancelled['amount']),
                'basis' => 'created_at',
                'note' => 'delete_status / status=1 / manual_cancel_tag / soft-deleted; same eligible set as invoiced',
                'previous_amount' => $prevCancelled['amount'],
            ],

            'outstanding' => [
                'amount' => $outstanding['amount'],
                'invoice_count' => $outstanding['invoice_count'],
                'over_90_days' => [
                    'amount' => $outstanding['over_90_amount'],
                    'invoice_count' => $outstanding['over_90_count'],
                ],
                'aging_61_90' => [
                    'amount' => $outstanding['age_61_90_amount'],
                    'invoice_count' => $outstanding['age_61_90_count'],
                ],
                'basis' => 'production_pending_ledger',
                'note' => 'all unpaid production invoices',
            ],

            'unpaid_by_age' => [
                'as_of' => $outstanding['as_of'],
                'basis' => 'invoice_date',
                'note' => 'Production pending ledger; age = days since COALESCE(date, created_at)',
                'buckets' => [
                    [
                        'key' => '0_30',
                        'label' => '0–30 days',
                        'amount' => $outstanding['age_0_30_amount'],
                        'invoice_count' => $outstanding['age_0_30_count'],
                    ],
                    [
                        'key' => '31_60',
                        'label' => '31–60 days',
                        'amount' => $outstanding['age_31_60_amount'],
                        'invoice_count' => $outstanding['age_31_60_count'],
                    ],
                    [
                        'key' => '61_90',
                        'label' => '61–90 days',
                        'amount' => $outstanding['age_61_90_amount'],
                        'invoice_count' => $outstanding['age_61_90_count'],
                    ],
                    [
                        'key' => 'over_90',
                        'label' => 'Over 90 days',
                        'amount' => $outstanding['over_90_amount'],
                        'invoice_count' => $outstanding['over_90_count'],
                    ],
                ],
            ],

            'invoiced_value_per_month' => [
                'months' => $invoicedPerMonth,
                'basis' => 'created_at',
                'note' => 'Eligible invoices by created_at; stacked as Paid / Open (issued+part paid) / Cancelled',
            ],

            'quote_win_rate' => [
                'rate_pct' => $currentWin['rate_pct'],
                'accepted_count' => $currentWin['accepted_count'],
                'quotes_count' => $currentWin['quotes_count'],
                'accepted_amount' => $currentWin['accepted_amount'],
                'change_pts' => $this->overviewPtsChange($currentWin['rate_pct'], $prevWin['rate_pct']),
                'previous_rate_pct' => $prevWin['rate_pct'],
            ],

            'weekly_cash_vs_invoiced' => [
                'weeks' => $weeks,
                'note' => 'Collected by payment date; Invoiced by created_at (eligible, excluding cancelled)',
            ],

            'quote_to_cash' => [
                'quotes_received' => [
                    'count' => $funnelCurrent['quotes_received'],
                    'change_pct' => $this->overviewPctChange(
                        (float) $funnelCurrent['quotes_received'],
                        (float) $funnelPrev['quotes_received']
                    ),
                ],
                'sent_to_customer' => [
                    'count' => $funnelCurrent['sent_to_customer'],
                    'change_pct' => $this->overviewPctChange(
                        (float) $funnelCurrent['sent_to_customer'],
                        (float) $funnelPrev['sent_to_customer']
                    ),
                ],
                'accepted' => [
                    'count' => $funnelCurrent['accepted'],
                    'change_pct' => $this->overviewPctChange(
                        (float) $funnelCurrent['accepted'],
                        (float) $funnelPrev['accepted']
                    ),
                ],
                'invoiced' => [
                    'count' => $funnelCurrent['invoiced'],
                    'change_pct' => $this->overviewPctChange(
                        (float) $funnelCurrent['invoiced'],
                        (float) $funnelPrev['invoiced']
                    ),
                ],
                'fully_paid' => [
                    'count' => $funnelCurrent['fully_paid'],
                    'change_pct' => $this->overviewPctChange(
                        (float) $funnelCurrent['fully_paid'],
                        (float) $funnelPrev['fully_paid']
                    ),
                ],
            ],

            'top_sale_agents' => $topAgents,

            'top_clients' => $topClients,
        ]);
    }

    protected function overviewPeriodLabel(Carbon $start, Carbon $end, Carbon $now): string
    {
        if ($start->isSameMonth($now) && $start->day === 1 && $end->isSameMonth($now)) {
            return 'This Month';
        }

        return $start->toDateString() . ' → ' . $end->toDateString();
    }

    /** @return array{amount: float, payment_count: int} */
    protected function overviewCashCollected(Carbon $start, Carbon $end): array
    {
        $months = $this->commissionMonthsBetween($start->toDateString(), $end->toDateString());
        if (empty($months)) {
            return ['amount' => 0.0, 'payment_count' => 0];
        }

        $q = DB::table('invoice_payment_heads')
            ->whereNull('deleted_at')
            ->whereIn('commision_month', $months);

        if ($this->excludedCustomerIds()) {
            $q->where(function ($w) {
                $w->whereNull('customer_id')
                    ->orWhereNotIn('customer_id', $this->excludedCustomerIds());
            });
        }

        if ($this->excludedRepIds()) {
            $q->where(function ($w) {
                $w->whereNull('sale_rep')
                    ->orWhereNotIn('sale_rep', $this->excludedRepIds());
            });
        }

        $row = $q->selectRaw('COALESCE(SUM(total_amount), 0) as amount, COUNT(*) as payment_count')->first();

        return [
            'amount' => $this->money($row->amount ?? 0),
            'payment_count' => (int) ($row->payment_count ?? 0),
        ];
    }

    /** @return array{amount: float, invoice_count: int} */
    protected function overviewInvoiced(Carbon $start, Carbon $end): array
    {
        $from = $start->toDateString();
        $to = $end->toDateString();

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

        if ($start->day === 1
            && $end->isSameMonth($start)
            && (int) $end->day === (int) $start->daysInMonth
        ) {
            $q->whereYear('i.created_at', (int) $start->year)
                ->whereMonth('i.created_at', (int) $start->month);
        } else {
            $q->whereRaw('DATE(i.created_at) >= ?', [$from])
                ->whereRaw('DATE(i.created_at) <= ?', [$to]);
        }

        $row = $q->selectRaw('COALESCE(SUM(i.total), 0) as amount, COUNT(*) as invoice_count')->first();

        return [
            'amount' => $this->money($row->amount ?? 0),
            'invoice_count' => (int) ($row->invoice_count ?? 0),
        ];
    }

    /**
     * Invoiced value per month — last N calendar months ending at $anchorEnd's month.
     * Each month broken into: Paid / Open (issued + part paid) / Cancelled.
     * Eligible set = same as getInvoiceAnalysis (manual OR production order).
     *
     * @return list<array{
     *   month: string,
     *   label: string,
     *   amount: float,
     *   invoice_count: int,
     *   paid: array{amount: float, invoice_count: int},
     *   open: array{amount: float, invoice_count: int},
     *   cancelled: array{amount: float, invoice_count: int}
     * }>
     */
    protected function overviewInvoicedPerMonth(Carbon $anchorEnd, int $months = 12): array
    {
        $end = $anchorEnd->copy()->endOfMonth();
        $start = $end->copy()->subMonthsNoOverflow($months - 1)->startOfMonth();

        $paidSub = DB::table('us_customer_account_payment_status_detail')
            ->select('invoice_id', DB::raw('SUM(amount) as paid'))
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        $cancelledExpr = '(i.delete_status IS NOT NULL OR i.status = 1 OR COALESCE(i.manual_cancel_tag, 0) = 1 OR i.deleted_at IS NOT NULL)';
        $paidExpr = "(NOT {$cancelledExpr} AND (i.payment_status = 2 OR ((i.total - COALESCE(p.paid, 0)) <= 0.009 AND COALESCE(p.paid, 0) > 0)))";
        $openExpr = "(NOT {$cancelledExpr} AND NOT (i.payment_status = 2 OR ((i.total - COALESCE(p.paid, 0)) <= 0.009 AND COALESCE(p.paid, 0) > 0)))";

        $rows = DB::table('invoices as i')
            ->leftJoinSub($paidSub, 'p', function ($join) {
                $join->on('p.invoice_id', '=', 'i.id');
            })
            ->where(function ($w) {
                $w->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', 3);
                    });
            })
            ->whereRaw('DATE(i.created_at) >= ?', [$start->toDateString()])
            ->whereRaw('DATE(i.created_at) <= ?', [$end->toDateString()])
            ->selectRaw("
                DATE_FORMAT(i.created_at, '%Y-%m') as ym,
                COALESCE(SUM(i.total), 0) as amount,
                COUNT(*) as invoice_count,
                COALESCE(SUM(CASE WHEN {$paidExpr} THEN i.total ELSE 0 END), 0) as paid_amount,
                SUM(CASE WHEN {$paidExpr} THEN 1 ELSE 0 END) as paid_count,
                COALESCE(SUM(CASE WHEN {$openExpr} THEN i.total ELSE 0 END), 0) as open_amount,
                SUM(CASE WHEN {$openExpr} THEN 1 ELSE 0 END) as open_count,
                COALESCE(SUM(CASE WHEN {$cancelledExpr} THEN i.total ELSE 0 END), 0) as cancelled_amount,
                SUM(CASE WHEN {$cancelledExpr} THEN 1 ELSE 0 END) as cancelled_count
            ")
            ->groupBy(DB::raw("DATE_FORMAT(i.created_at, '%Y-%m')"))
            ->get()
            ->keyBy('ym');

        $out = [];
        $cursor = $start->copy();
        for ($i = 0; $i < $months; $i++) {
            $key = $cursor->format('Y-m');
            $row = $rows->get($key);
            $paidAmount = $this->money($row->paid_amount ?? 0);
            $openAmount = $this->money($row->open_amount ?? 0);
            $cancelledAmount = $this->money($row->cancelled_amount ?? 0);
            $paidCount = (int) ($row->paid_count ?? 0);
            $openCount = (int) ($row->open_count ?? 0);
            $cancelledCount = (int) ($row->cancelled_count ?? 0);

            $out[] = [
                'month' => $key,
                'label' => $cursor->format('M Y'),
                'amount' => $this->money($paidAmount + $openAmount + $cancelledAmount),
                'invoice_count' => $paidCount + $openCount + $cancelledCount,
                'paid' => [
                    'amount' => $paidAmount,
                    'invoice_count' => $paidCount,
                ],
                'open' => [
                    'amount' => $openAmount,
                    'invoice_count' => $openCount,
                ],
                'cancelled' => [
                    'amount' => $cancelledAmount,
                    'invoice_count' => $cancelledCount,
                ],
            ];
            $cursor->addMonthNoOverflow();
        }

        return $out;
    }

    /** @return array<string, float|int|string> */
    protected function overviewOutstanding(): array
    {
        $paidSub = DB::table('us_customer_account_payment_status_detail')
            ->select('invoice_id', DB::raw('SUM(amount) as paid'))
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        $asOf = Carbon::now($this->businessTz())->toDateString();

        $row = DB::table('invoices as i')
            ->join('customers as c', 'c.id', '=', 'i.customer_id')
            ->leftJoinSub($paidSub, 'p', function ($join) {
                $join->on('p.invoice_id', '=', 'i.id');
            })
            ->whereNull('i.deleted_at')
            ->where('i.status', 2)
            ->whereRaw('NOT (COALESCE(i.manual_cancel_tag, 0) <=> 1)')
            ->where(function ($q) {
                $q->whereNull('i.po_num')->orWhere('i.po_num', '!=', 'merge');
            })
            ->where(function ($q) {
                $q->where(function ($manual) {
                    $manual->where('i.po_num', 'manual')
                        ->whereNotNull('i.odoo_id')
                        ->where('i.odoo_id', '!=', '');
                })->orWhere(function ($production) {
                    $production->where(function ($notManual) {
                        $notManual->whereNull('i.po_num')->orWhere('i.po_num', '!=', 'manual');
                    })->whereExists(function ($exists) {
                        $exists->select(DB::raw(1))
                            ->from('invoice_details as idet')
                            ->join('us_customer_order as uco', 'uco.invoice_detail_id', '=', 'idet.id')
                            ->whereColumn('idet.invoice_id', 'i.id')
                            ->where('uco.new_status', 3)
                            ->whereNull('uco.deleted_at');
                    });
                });
            })
            ->whereRaw('GREATEST(i.total - COALESCE(p.paid, 0), 0) > 0.009')
            ->selectRaw('
                ROUND(SUM(GREATEST(i.total - COALESCE(p.paid, 0), 0)), 2) as amount,
                COUNT(*) as invoice_count,
                ROUND(SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) BETWEEN 0 AND 30
                    THEN GREATEST(i.total - COALESCE(p.paid, 0), 0) ELSE 0 END), 2) as age_0_30_amount,
                SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) BETWEEN 0 AND 30 THEN 1 ELSE 0 END) as age_0_30_count,
                ROUND(SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) BETWEEN 31 AND 60
                    THEN GREATEST(i.total - COALESCE(p.paid, 0), 0) ELSE 0 END), 2) as age_31_60_amount,
                SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) BETWEEN 31 AND 60 THEN 1 ELSE 0 END) as age_31_60_count,
                ROUND(SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) BETWEEN 61 AND 90
                    THEN GREATEST(i.total - COALESCE(p.paid, 0), 0) ELSE 0 END), 2) as age_61_90_amount,
                SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) BETWEEN 61 AND 90 THEN 1 ELSE 0 END) as age_61_90_count,
                ROUND(SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) > 90
                    THEN GREATEST(i.total - COALESCE(p.paid, 0), 0) ELSE 0 END), 2) as over_90_amount,
                SUM(CASE WHEN DATEDIFF(?, COALESCE(DATE(i.date), DATE(i.created_at))) > 90 THEN 1 ELSE 0 END) as over_90_count
            ', [$asOf, $asOf, $asOf, $asOf, $asOf, $asOf, $asOf, $asOf])
            ->first();

        return [
            'amount' => $this->money($row->amount ?? 0),
            'invoice_count' => (int) ($row->invoice_count ?? 0),
            'as_of' => $asOf,
            'age_0_30_amount' => $this->money($row->age_0_30_amount ?? 0),
            'age_0_30_count' => (int) ($row->age_0_30_count ?? 0),
            'age_31_60_amount' => $this->money($row->age_31_60_amount ?? 0),
            'age_31_60_count' => (int) ($row->age_31_60_count ?? 0),
            'age_61_90_amount' => $this->money($row->age_61_90_amount ?? 0),
            'age_61_90_count' => (int) ($row->age_61_90_count ?? 0),
            'over_90_amount' => $this->money($row->over_90_amount ?? 0),
            'over_90_count' => (int) ($row->over_90_count ?? 0),
        ];
    }

    /** @return array{rate_pct: float, accepted_count: int, quotes_count: int, accepted_amount: float} */
    protected function overviewQuoteWin(Carbon $start, Carbon $end): array
    {
        $funnel = $this->overviewQuoteFunnel($start, $end);
        $quotes = $funnel['quotes_received'];
        $accepted = $funnel['accepted'];
        $rate = $quotes > 0 ? round(($accepted / $quotes) * 100, 1) : 0.0;

        return [
            'rate_pct' => $rate,
            'accepted_count' => $accepted,
            'quotes_count' => $quotes,
            'accepted_amount' => $funnel['accepted_amount'],
        ];
    }

    /**
     * Quote → cash funnel for a period (quotes by created_at).
     *
     * @return array{
     *   quotes_received: int,
     *   sent_to_customer: int,
     *   accepted: int,
     *   invoiced: int,
     *   fully_paid: int,
     *   accepted_amount: float
     * }
     */
    protected function overviewQuoteFunnel(Carbon $start, Carbon $end): array
    {
        $from = $start->toDateString();
        $to = $end->toDateString();

        $quotesQ = DB::table('us_customer_order_latests as q')
            ->whereRaw('DATE(q.created_at) >= ?', [$from])
            ->whereRaw('DATE(q.created_at) <= ?', [$to]);

        if ($this->excludedCustomerIds()) {
            $quotesQ->where(function ($w) {
                $w->whereNull('q.customer_id')
                    ->orWhereNotIn('q.customer_id', $this->excludedCustomerIds());
            });
        }

        $quotesReceived = (int) (clone $quotesQ)->count();

        $sent = (int) (clone $quotesQ)
            ->where(function ($w) {
                $w->whereIn('q.status_order', [4, 5])
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoices as i')
                            ->whereColumn('i.po_num', DB::raw('CAST(q.id AS CHAR)'))
                            ->where('i.invoice_type', 0)
                            ->where('i.status', 2)
                            ->whereNull('i.delete_status')
                            ->whereNull('i.deleted_at');
                    });
            })
            ->count();

        $acceptedRows = DB::table('us_customer_order_latests as q')
            ->join('invoices as i', function ($join) {
                $join->whereColumn('i.po_num', DB::raw('CAST(q.id AS CHAR)'))
                    ->where('i.invoice_type', 0)
                    ->where('i.status', 2)
                    ->whereNull('i.delete_status')
                    ->whereNull('i.deleted_at');
            })
            ->whereRaw('DATE(q.created_at) >= ?', [$from])
            ->whereRaw('DATE(q.created_at) <= ?', [$to]);

        if ($this->excludedCustomerIds()) {
            $acceptedRows->where(function ($w) {
                $w->whereNull('q.customer_id')
                    ->orWhereNotIn('q.customer_id', $this->excludedCustomerIds());
            });
        }

        // One primary invoice per quote (earliest approved) to avoid double-counting totals.
        $acceptedAgg = DB::query()
            ->fromSub(
                (clone $acceptedRows)
                    ->selectRaw('q.id as quote_id, MIN(i.id) as invoice_id')
                    ->groupBy('q.id'),
                'qa'
            )
            ->join('invoices as i', 'i.id', '=', 'qa.invoice_id')
            ->selectRaw('COUNT(*) as accepted_count, COALESCE(SUM(i.total), 0) as accepted_amount')
            ->first();

        $acceptedCount = (int) ($acceptedAgg->accepted_count ?? 0);
        $acceptedAmount = $this->money($acceptedAgg->accepted_amount ?? 0);

        // Invoiced stage = accepted quotes that have an approved invoice (same count on dashboard).
        $invoicedCount = $acceptedCount;

        $paidSub = DB::table('us_customer_account_payment_status_detail')
            ->select('invoice_id', DB::raw('SUM(amount) as paid'))
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        $fullyPaidRow = DB::table('us_customer_order_latests as q')
            ->join('invoices as i', function ($join) {
                $join->whereColumn('i.po_num', DB::raw('CAST(q.id AS CHAR)'))
                    ->where('i.invoice_type', 0)
                    ->where('i.status', 2)
                    ->whereNull('i.delete_status')
                    ->whereNull('i.deleted_at');
            })
            ->leftJoinSub($paidSub, 'p', function ($join) {
                $join->on('p.invoice_id', '=', 'i.id');
            })
            ->whereRaw('DATE(q.created_at) >= ?', [$from])
            ->whereRaw('DATE(q.created_at) <= ?', [$to])
            ->when($this->excludedCustomerIds(), function ($w) {
                $w->where(function ($inner) {
                    $inner->whereNull('q.customer_id')
                        ->orWhereNotIn('q.customer_id', $this->excludedCustomerIds());
                });
            })
            ->where(function ($w) {
                $w->where('i.payment_status', 2)
                    ->orWhereRaw('(i.total - COALESCE(p.paid, 0)) <= 0.009 AND COALESCE(p.paid, 0) > 0');
            })
            ->selectRaw('COUNT(DISTINCT q.id) as fully_paid_count')
            ->first();

        $fullyPaid = (int) ($fullyPaidRow->fully_paid_count ?? 0);
        return [
            'quotes_received' => $quotesReceived,
            'sent_to_customer' => $sent,
            'accepted' => $acceptedCount,
            'invoiced' => $invoicedCount,
            'fully_paid' => $fullyPaid,
            'accepted_amount' => $acceptedAmount,
        ];
    }

    /**
     * Last N weeks (Mon–Sun, America/Chicago). Label = week Monday date.
     *
     * @return list<array{week_start: string, week_end: string, label: string, collected: float, invoiced: float}>
     */
    protected function overviewWeeklyCashVsInvoiced(int $weeks = 10): array
    {
        $tz = $this->businessTz();
        $now = Carbon::now($tz);
        // US-style weeks labeled by Monday start (matches Aug 17 / Aug 24 / Aug 31 pattern in 2026).
        $currentWeekStart = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();

        $rangeStart = $currentWeekStart->copy()->subWeeks($weeks - 1)->startOfDay();
        $rangeEnd = $currentWeekStart->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        $from = $rangeStart->toDateString();
        $to = $rangeEnd->toDateString();

        // Collected by payment date
        $cashQ = DB::table('invoice_payment_heads')
            ->whereNull('deleted_at')
            ->whereRaw('DATE(`date`) >= ?', [$from])
            ->whereRaw('DATE(`date`) <= ?', [$to]);

        if ($this->excludedCustomerIds()) {
            $cashQ->where(function ($w) {
                $w->whereNull('customer_id')
                    ->orWhereNotIn('customer_id', $this->excludedCustomerIds());
            });
        }
        if ($this->excludedRepIds()) {
            $cashQ->where(function ($w) {
                $w->whereNull('sale_rep')
                    ->orWhereNotIn('sale_rep', $this->excludedRepIds());
            });
        }

        $cashRows = $cashQ
            ->selectRaw('DATE(`date`) as d, SUM(total_amount) as amount')
            ->groupBy(DB::raw('DATE(`date`)'))
            ->get()
            ->keyBy('d');

        // Invoiced by created_at (eligible)
        $invRows = DB::table('invoices as i')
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
            })
            ->whereRaw('DATE(i.created_at) >= ?', [$from])
            ->whereRaw('DATE(i.created_at) <= ?', [$to])
            ->selectRaw('DATE(i.created_at) as d, SUM(i.total) as amount')
            ->groupBy(DB::raw('DATE(i.created_at)'))
            ->get()
            ->keyBy('d');

        $out = [];
        for ($i = 0; $i < $weeks; $i++) {
            $weekStart = $rangeStart->copy()->addWeeks($i);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
            $isCurrent = $weekStart->equalTo($currentWeekStart);

            $collected = 0.0;
            $invoiced = 0.0;
            $cursor = $weekStart->copy();
            while ($cursor->lte($weekEnd)) {
                $key = $cursor->toDateString();
                if (isset($cashRows[$key])) {
                    $collected += (float) $cashRows[$key]->amount;
                }
                if (isset($invRows[$key])) {
                    $invoiced += (float) $invRows[$key]->amount;
                }
                $cursor->addDay();
            }

            $out[] = [
                'week_start' => $weekStart->toDateString(),
                'week_end' => $weekEnd->toDateString(),
                'label' => $isCurrent ? 'This wk' : $weekStart->format('M j'),
                'is_current_week' => $isCurrent,
                'collected' => $this->money($collected),
                'invoiced' => $this->money($invoiced),
            ];
        }

        return $out;
    }

    /**
     * Top N reps by cash collected in period (commission month).
     *
     * @return list<array{rep_id: int|null, name: string, amount: float, payment_count: int}>
     */
    protected function overviewTopSaleAgents(Carbon $start, Carbon $end, int $limit = 10): array
    {
        $months = $this->commissionMonthsBetween($start->toDateString(), $end->toDateString());
        if (empty($months)) {
            return [];
        }

        $q = DB::table('invoice_payment_heads as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.sale_rep')
            ->whereNull('h.deleted_at')
            ->whereIn('h.commision_month', $months);

        if ($this->excludedCustomerIds()) {
            $q->where(function ($w) {
                $w->whereNull('h.customer_id')
                    ->orWhereNotIn('h.customer_id', $this->excludedCustomerIds());
            });
        }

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
                COUNT(*) as payment_count
            ')
            ->groupBy('h.sale_rep', 'u.name')
            ->orderByDesc('amount')
            ->limit($limit)
            ->get();

        return $rows->map(function ($row) {
            return [
                'rep_id' => $row->rep_id !== null ? (int) $row->rep_id : null,
                'name' => (string) $row->name,
                'amount' => $this->money($row->amount),
                'payment_count' => (int) $row->payment_count,
            ];
        })->values()->all();
    }

    /**
     * Top N clients by cash collected in period (commission month).
     *
     * @return list<array{customer_id: int, company: string, name: string|null, amount: float, payment_count: int}>
     */
    protected function overviewTopClients(Carbon $start, Carbon $end, int $limit = 10): array
    {
        $months = $this->commissionMonthsBetween($start->toDateString(), $end->toDateString());
        if (empty($months)) {
            return [];
        }

        $q = DB::table('invoice_payment_heads as h')
            ->join('customers as c', 'c.id', '=', 'h.customer_id')
            ->whereNull('h.deleted_at')
            ->whereNotNull('h.customer_id')
            ->whereIn('h.commision_month', $months);

        if ($this->excludedCustomerIds()) {
            $q->whereNotIn('h.customer_id', $this->excludedCustomerIds());
        }

        if ($this->excludedRepIds()) {
            $q->where(function ($w) {
                $w->whereNull('h.sale_rep')
                    ->orWhereNotIn('h.sale_rep', $this->excludedRepIds());
            });
        }

        $rows = $q->selectRaw('
                h.customer_id,
                COALESCE(NULLIF(TRIM(c.company_name), ""), c.name, "Unknown") as company,
                c.name as contact_name,
                COALESCE(SUM(h.total_amount), 0) as amount,
                COUNT(*) as payment_count
            ')
            ->groupBy('h.customer_id', 'c.company_name', 'c.name')
            ->orderByDesc('amount')
            ->limit($limit)
            ->get();

        return $rows->map(function ($row) {
            return [
                'customer_id' => (int) $row->customer_id,
                'company' => (string) $row->company,
                'name' => $row->contact_name !== null && $row->contact_name !== ''
                    ? (string) $row->contact_name
                    : null,
                'amount' => $this->money($row->amount),
                'payment_count' => (int) $row->payment_count,
            ];
        })->values()->all();
    }

    protected function overviewPctChange(float $current, float $previous): ?float
    {
        if (abs($previous) < 0.00001) {
            return null;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    protected function overviewPtsChange(float $current, float $previous): float
    {
        return round($current - $previous, 1);
    }
}
