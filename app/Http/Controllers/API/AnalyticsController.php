<?php

namespace App\Http\Controllers\API;

use App\DesignerPdfLog;
use App\Http\Controllers\Controller;
use App\Http\Controllers\InvoiceController;
use App\InvoicePaymentHead;
use App\Models\Invoice;
use App\Models\UsCustomer;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use Illuminate\Http\Request;
use App\Models\User;
use App\Pdf;
use App\QcReverseLog;
use App\Services\WorkOrderTrackerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnalyticsController extends Controller
{
    public function salesAnalytics(Request $request)
    {
        $requestUserIds = $request->user_ids ?? [];
        if(!empty($requestUserIds)){
            $requestUserIds = explode(",",$requestUserIds);
        }
        $user_ids = User::whereHas("role", function ($q) {
            $q->where("name", "sales");
        })->whereHas("roles", function ($q) {
            $q->where("name", "active_agents")->whereNotIn("name", ["trainer"]);
        })->when($requestUserIds,function($q) use ($requestUserIds){
            $q->whereIn("id",$requestUserIds);
        })->pluck("id")->toArray();

        $currentYear = $request->year ?? date('Y');
        $currentMonth = date('m');
        $salesAnalyticsUserWise = [];

        $topAgents = $this->getTopAgents();

        $ordersReport = $this->getOrdersReport();
        foreach ($user_ids as $userId) {
            $userInfo = User::select(
                'id',
                'name',
                'email',
                DB::raw('DATE_FORMAT(created_at, "%Y") as joining')
            )->find($userId);
            if (!$userInfo) {
                continue;
            }
            $userInfo->user_name = $userInfo->name;
            $agentEfficiency = $this->getAgentEfficiency($currentYear, $userId);
            $salesAnalytics = $this->getSalesAnalytics($currentYear, $userId);
            $workOrdersAnalytics = $this->getWorkOrdersAnalytics($currentYear, $currentMonth, $userId);
            $productAnalytics = $this->getProductAnalytics($currentYear, $currentMonth, $userId);
            $designRequestAnalytics = $this->getDesignRequestAnalytics($currentYear, $currentMonth, $userId);
            $totalInvoicesAnalytics = $this->getTotalInvoicesAnalytics($currentYear, $currentMonth, $userId);
            $totalQuotesAnalytics = $this->getTotalQuotesAnalytics($currentYear, $currentMonth, $userId);
            $cadRequestsAnalytics = $this->getCadRequestsAnalytics($currentYear, $currentMonth, $userId);
            $salesAnalyticsUserWise[$userId] = compact('userInfo', 'salesAnalytics', 'workOrdersAnalytics', 'productAnalytics', 'designRequestAnalytics', 'totalInvoicesAnalytics', 'totalQuotesAnalytics', 'cadRequestsAnalytics', 'agentEfficiency');
        }
        return compact('salesAnalyticsUserWise', 'topAgents', 'ordersReport');
    }
    private function getAgentEfficiency($currentYear, $userId)
    {
        $currentMonth = date('m');
        $lastMonth = Carbon::create($currentYear, $currentMonth, 1)->subMonth();
        $quotesThisMonth = UsCustomerOrderLastest::where("sale_representative_id", $userId)
            ->whereYear("created_at", $currentYear)
            ->whereMonth("created_at", $currentMonth);

        $invoicesThisMonth = Invoice::where("sale_rep", $userId)
            ->whereYear("created_at", $currentYear)
            ->whereMonth("created_at", $currentMonth)
            ->whereNotIn("po_num", ["merge", "manual"]);

        // Use same quote set for versions + count (status 4/5 only)
        $validQuotes = (clone $quotesThisMonth)->whereIn("status_order", [4, 5]);
        $versions = (clone $validQuotes)->sum("version");
        $totalQuotes = (clone $validQuotes)->count();
        $quotesRevised = max(0, $versions - $totalQuotes);

        $totalInvoices = (clone $invoicesThisMonth)->count();
        $quotesConverted = (clone $invoicesThisMonth)->where("status", 2)->count();
        $invoicesCancelled = (clone $invoicesThisMonth)->where("status", 1)->count();

        $artworks = Pdf::where("user_id", $userId)
            ->whereYear("created_at", $currentYear)
            ->whereMonth("created_at", $currentMonth)
            ->where("design_type", "Design")
            ->count();

        $qcErrors = QcReverseLog::whereHas("pdf", function ($q) use ($userId, $currentYear, $currentMonth) {
            $q->where("user_id", $userId)
                ->whereYear("created_at", $currentYear)
                ->whereMonth("created_at", $currentMonth);
        })
            ->where("faults", "agent")
            ->count();

        // Empty base counts score 0 — never invent perfect scores from zero activity
        $revisionScore      = $totalQuotes > 0
            ? max(0, min(1, 1 - ($quotesRevised / $totalQuotes)))
            : 0;
        $conversionScore    = $totalQuotes > 0
            ? max(0, min(1, $quotesConverted / $totalQuotes))
            : 0;
        $invoiceCancelScore = $totalInvoices > 0
            ? max(0, min(1, 1 - ($invoicesCancelled / $totalInvoices)))
            : 0;
        $qcScore            = $artworks > 0
            ? max(0, min(1, 1 - ($qcErrors / $artworks)))
            : 0;

        // No quote/invoice activity this month → efficiency is 0
        if ($totalQuotes === 0 && $totalInvoices === 0) {
            $agentEfficiencyPercent = 0;
        } else {
            $agentEfficiency = (
                ($revisionScore * 0.25) +
                ($conversionScore * 0.30) +
                ($invoiceCancelScore * 0.25) +
                ($qcScore * 0.20)
            );
            $agentEfficiencyPercent = min(100, round($agentEfficiency * 100, 2));
        }

        $fmt = function ($n) {
            return rtrim(rtrim(number_format((float) $n, 4, '.', ''), '0'), '.');
        };
        $pct = function ($score) use ($fmt) {
            return $fmt($score * 100);
        };
        $pts = function ($score, $weight) use ($fmt) {
            return $fmt($score * $weight * 100);
        };

        // Short lines for tooltip / hover (narrow width)
        if ($totalQuotes > 0) {
            $conversionCalc = [
                "{$quotesConverted} / {$totalQuotes}",
                "= {$fmt($conversionScore)}",
                "= {$pct($conversionScore)}%",
            ];
            $revisionCalc = [
                "1 - ({$quotesRevised} / {$totalQuotes})",
                "= {$fmt($revisionScore)}",
                "= {$pct($revisionScore)}%",
            ];
        } else {
            $conversionCalc = ["No quotes", "→ 0%"];
            $revisionCalc   = ["No quotes", "→ 0%"];
        }
        if ($totalInvoices > 0) {
            $invoiceCalc = [
                "1 - ({$invoicesCancelled} / {$totalInvoices})",
                "= {$fmt($invoiceCancelScore)}",
                "= {$pct($invoiceCancelScore)}%",
            ];
        } else {
            $invoiceCalc = ["No invoices", "→ 0%"];
        }
        if ($artworks > 0) {
            $qcCalc = [
                "1 - ({$qcErrors} / {$artworks})",
                "= {$fmt($qcScore)}",
                "= {$pct($qcScore)}%",
            ];
        } else {
            $qcCalc = ["No artworks", "→ 0%"];
        }

        $convPts = $pts($conversionScore, 0.30);
        $revPts  = $pts($revisionScore, 0.25);
        $invPts  = $pts($invoiceCancelScore, 0.25);
        $qcPts   = $pts($qcScore, 0.20);

        $nl = "\n";

        if ($totalQuotes === 0 && $totalInvoices === 0) {
            $efficiencySummary = implode($nl, [
                "AGENT EFFICIENCY = 0%",
                "---------------",
                "STEP 0",
                "Quotes = {$totalQuotes}",
                "Invoices = {$totalInvoices}",
                "",
                "Rule:",
                "If Quotes=0 AND",
                "Invoices=0",
                "→ Efficiency = 0%",
                "",
                "HOW TO CALCULATE",
                "(when there is activity)",
                "---------------",
                "",
                "Raw numbers:",
                "A = Approved invoices",
                "Q = Quotes (4 or 5)",
                "R = Revisions",
                "C = Cancelled invoices",
                "I = Total invoices",
                "F = QC faults",
                "D = Artworks",
                "",
                "Step 1 scores:",
                "Conv = A / Q",
                "Rev  = 1 - (R / Q)",
                "Inv  = 1 - (C / I)",
                "QC   = 1 - (F / D)",
                "(denom 0 → score 0)",
                "",
                "Step 2 points:",
                "Conv pts = Conv x 30",
                "Rev pts  = Rev x 25",
                "Inv pts  = Inv x 25",
                "QC pts   = QC x 20",
                "",
                "Step 3:",
                "Efficiency % =",
                "Conv+Rev+Inv+QC",
                "(max 100)",
                "",
                "This month:",
                "A={$quotesConverted} Q={$totalQuotes}",
                "R={$quotesRevised} C={$invoicesCancelled}",
                "I={$totalInvoices} F={$qcErrors}",
                "D={$artworks}",
                "",
                "Note:",
                "Sales/Revival/",
                "Consistency are",
                "NOT in Efficiency.",
            ]);
        } else {
            $efficiencySummary = implode($nl, array_merge([
                "AGENT EFFICIENCY",
                "= {$agentEfficiencyPercent}%",
                "---------------",
                "",
                "RAW NUMBERS",
                "A Approved = {$quotesConverted}",
                "Q Quotes   = {$totalQuotes}",
                "R Revisions= {$quotesRevised}",
                "C Cancelled= {$invoicesCancelled}",
                "I Invoices = {$totalInvoices}",
                "F QC faults= {$qcErrors}",
                "D Artworks = {$artworks}",
                "",
                "STEP 1 — Scores",
                "---------------",
                "",
                "1) Conversion (x30%)",
                "A / Q",
            ], $conversionCalc, [
                "",
                "2) Revision (x25%)",
                "1 - (R / Q)",
            ], $revisionCalc, [
                "",
                "3) Invoice stability (x25%)",
                "1 - (C / I)",
            ], $invoiceCalc, [
                "",
                "4) QC (x20%)",
                "1 - (F / D)",
            ], $qcCalc, [
                "",
                "STEP 2 — Points",
                "---------------",
                "Conv: {$pct($conversionScore)}% x 0.30",
                "    = {$convPts}",
                "Rev:  {$pct($revisionScore)}% x 0.25",
                "    = {$revPts}",
                "Inv:  {$pct($invoiceCancelScore)}% x 0.25",
                "    = {$invPts}",
                "QC:   {$pct($qcScore)}% x 0.20",
                "    = {$qcPts}",
                "",
                "STEP 3 — Total",
                "---------------",
                "{$convPts}",
                "+ {$revPts}",
                "+ {$invPts}",
                "+ {$qcPts}",
                "= {$agentEfficiencyPercent}%",
                "",
                "Note:",
                "Sales/Revival/",
                "Consistency are",
                "NOT in Efficiency.",
            ]));
        }

        $saleOfRep = UsCustomerAccountPaymentStatusDetail::whereHas("invoice", function ($q) use ($userId) {
            $q->where("status", 2)->where("sale_rep", $userId);
        })->whereNull('deleted_at');

        $salesPreviousMonth = (clone $saleOfRep)
            ->where('commision_month', $lastMonth->format('Y-m'))
            ->sum('amount');

        $thisMonthSales = (clone $saleOfRep)
            ->where('commision_month', Carbon::create($currentYear, $currentMonth, 1)->format('Y-m'))
            ->sum('amount');

        // Sales % = ((Current − Previous) / Previous) × 100
        if ($salesPreviousMonth > 0) {
            $sales = round(
                (($thisMonthSales - $salesPreviousMonth) / $salesPreviousMonth) * 100,
                2
            );
        } else {
            $sales = $thisMonthSales > 0 ? 100 : 0;
        }

        // Revival: inactive = no approved order in last 6 months before report month
        $reportStart = Carbon::now()->startOfMonth();
        $reportEnd   = Carbon::now()->endOfMonth();
        $deathDate   = $reportStart->copy()->subMonths(6);

        $inactiveCustomers = DB::table('customers as c')
            ->where('c.sale_representative', $userId)
            ->whereNotExists(function ($q) use ($deathDate, $reportStart) {
                $q->select(DB::raw(1))
                    ->from('us_customer_order as o')
                    ->where('o.new_status', 3)
                    ->whereColumn('o.customer_id', 'c.id')
                    ->whereBetween('o.created_at', [$deathDate, $reportStart]);
            })
            ->pluck('c.id');

        $revivedCustomers = DB::table('us_customer_order')
            ->where('new_status', 3)
            ->where('sale_rep', $userId)
            ->whereIn('customer_id', $inactiveCustomers)
            ->whereBetween('created_at', [$reportStart, $reportEnd])
            ->distinct()
            ->pluck('customer_id');

        $inactiveCount = $inactiveCustomers->count();
        $revivedCount  = $revivedCustomers->count();

        $revival = $inactiveCount > 0
            ? min(100, round(($revivedCount / $inactiveCount) * 100, 2))
            : 0;

        // Consistency: active payment months in last 6 months (by commission month)
        $commissionMonths = [];
        for ($i = 5; $i >= 0; $i--) {
            $commissionMonths[] = Carbon::now()->subMonths($i)->format('Y-m');
        }

        $activeMonths = (int) DB::table('us_customer_account_payment_status_detail as p')
            ->join('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->where('i.status', 2)
            ->whereNull('p.deleted_at')
            ->where('i.sale_rep', $userId)
            ->whereIn('p.commision_month', $commissionMonths)
            ->where('p.amount', '>', 0)
            ->selectRaw('COUNT(DISTINCT p.commision_month) as active_months')
            ->value('active_months');

        $totalMonths = 6;
        $consistency = min(100, round(($activeMonths / $totalMonths) * 100, 2));

        return [
            "efficiency" => $agentEfficiencyPercent,
            "sales" => $sales,
            "revival" => $revival,
            "consistency" => $consistency,
            "efficiency_summary" => $efficiencySummary,
        ];
    }
    private function getTopAgents()
    {
        $currentMonth = Carbon::now();
        $previousMonth = $currentMonth->copy()->subMonth();
        $userIds = User::whereHas("role", function ($q) {
            $q->where("name", "sales");
        })->whereHas("roles", function ($q) {
            $q->where("name", "active_agents");
        })->pluck("id")->toArray();
        $thisMonthPayments = $this->getAgentWisePayments($userIds, $currentMonth);
        $totalAmount = array_sum($thisMonthPayments);
        $previousMonthPayments = $this->getAgentWisePayments($userIds, $previousMonth);
        $topAgents = [];
        foreach ($thisMonthPayments as $saleAgent => $amount) {
            $previousAmmount = $previousMonthPayments[$saleAgent] ?? 0;
            $comparisonPercentage = $this->getPercentageImprovementByMonth($previousAmmount, $amount);
            $barPercentage = $totalAmount > 0 ? ($amount / $totalAmount) * 100 : 0;
            $topAgents[$saleAgent] = compact("comparisonPercentage", "barPercentage");
        }
        return $topAgents;
    }
    private function getAgentWisePayments($userIds, $carbon)
    {
        return InvoicePaymentHead::join('users', 'users.id', '=', 'invoice_payment_heads.sale_rep')
            ->whereIn('invoice_payment_heads.sale_rep', $userIds)
            ->where('invoice_payment_heads.commision_month', $carbon->format('Y-m'))
            ->select(
                'users.name as agent_name',
                DB::raw('SUM(invoice_payment_heads.total_amount) as total_amount')
            )
            ->orderBy('total_amount', 'desc')
            ->groupBy('users.name')
            ->pluck('total_amount', 'agent_name')
            ->toArray();
    }
    /**
     * Sales analytics order buckets — aligned with:
     * - DeliveredOrderController (packing via pivot, ship_date / manual_ship_date)
     * - Logistics WhatsApp / WorkOrderTrackerService (late = packing missing · past product limit)
     *
     *   lateOrders    => packing missing, past product limit
     *   dispatchToday => actually dispatched/shipped today
     *   inTransit     => tracking number assigned, not delivered, not dispatched today (last 2 months)
     */
    private function getOrdersReport()
    {
        $tracker = app(WorkOrderTrackerService::class);
        $agentMaps = $this->orderAgentNameMaps();
        $today = Carbon::today()->toDateString();
        $minJobDate = Carbon::parse(WorkOrderTrackerService::MIN_JOB_DATE)->toDateString();

        $baseQuery = UsCustomerOrder::query()
            ->where('new_status', 3)
            ->where(function ($q) {
                $q->whereNull('is_delivered')->orWhere('is_delivered', '!=', 1);
            })
            ->where(function ($q) {
                $q->whereNull('production_not_ship')->orWhere('production_not_ship', 0);
            })
            ->where(function ($q) {
                $q->whereNull('on_hold')->orWhere('on_hold', 0);
            })
            ->whereNotNull('job_date')
            ->whereDate('job_date', '>=', $minJobDate)
            ->whereHas('customer', function ($q) use ($tracker) {
                $tracker->applyExcludedCustomerFilter($q);
            });

        $lateOrders = [];
        $dispatchToday = [];
        $inTransit = [];

        // Orders actually dispatched today (shipment ship_date / packing ship date)
        $dispatchedTodayIds = $this->orderIdsDispatchedOn($today);

        if (!empty($dispatchedTodayIds)) {
            $dispatchOrders = UsCustomerOrder::query()
                ->whereIn('id', $dispatchedTodayIds)
                ->where('new_status', 3)
                ->where(function ($q) {
                    $q->whereNull('production_not_ship')->orWhere('production_not_ship', 0);
                })
                ->whereHas('customer', function ($q) use ($tracker) {
                    $tracker->applyExcludedCustomerFilter($q);
                })
                ->select('id', 'sale_representative_id', 'sale_rep', 'customer_id', 'ref_order_id')
                ->get();
            $this->attachCustomerSaleReps($dispatchOrders);

            foreach ($dispatchOrders as $order) {
                $userName = $this->orderAgentName($order, $agentMaps);
                if (!isset($dispatchToday[$userName])) {
                    $dispatchToday[$userName] = [];
                }
                $dispatchToday[$userName][] = $order->ref_order_id;
            }
        }

        // inTransit = tracking number lag chuka, delivered nahi, aaj dispatch nahi (last 2 months)
        $inTransitFrom = Carbon::today()->subMonths(2)->toDateString();
        $inTransitOrders = (clone $baseQuery);
        $this->applyHasTrackingNumberFilter($inTransitOrders);
        $this->applyInTransitLastMonthsFilter($inTransitOrders, $inTransitFrom);
        if (!empty($dispatchedTodayIds)) {
            $inTransitOrders->whereNotIn('id', $dispatchedTodayIds);
        }
        $inTransitOrders = $inTransitOrders
            ->select('id', 'sale_representative_id', 'sale_rep', 'customer_id', 'ref_order_id')
            ->get();
        $this->attachCustomerSaleReps($inTransitOrders);

        foreach ($inTransitOrders as $order) {
            $userName = $this->orderAgentName($order, $agentMaps);
            if (!isset($inTransit[$userName])) {
                $inTransit[$userName] = [];
            }
            $inTransit[$userName][] = $order->ref_order_id;
        }

        // lateOrders = Logistics WhatsApp LATE (packing missing · past product limit)
        $openOrders = (clone $baseQuery);
        $this->applyNoPackingListFilter($openOrders);
        $openOrders = $openOrders
            ->with(['inv_detail', 'queryDetail', 'customer'])
            ->get();

        foreach ($openOrders as $order) {
            if (
                $tracker->isExcludedCustomer($order)
                || $tracker->isColorWingOrder($order)
                || $tracker->isProductionNotShip($order)
                || !$tracker->isLateOrder($order)
            ) {
                continue;
            }

            $userName = $this->orderAgentName($order, $agentMaps);
            if (!isset($lateOrders[$userName])) {
                $lateOrders[$userName] = [];
            }
            $lateOrders[$userName][] = $order->ref_order_id;
        }

        return [
            'lateOrders' => $this->formatOrderGroups($lateOrders),
            'dispatchToday' => $this->formatOrderGroups($dispatchToday),
            'inTransit' => $this->formatOrderGroups($inTransit),
        ];
    }

    /**
     * crm_representatives.id => name, plus users.name for when the order only has sale_rep.
     *
     * @return array{repNames: array<int, string>, repUserIds: array<int, int>, userNames: array<int, string>}
     */
    private function orderAgentNameMaps(): array
    {
        $repNames = [];
        $repUserIds = [];
        foreach (DB::table('crm_representatives')->get(['id', 'representative_name', 'user_id']) as $rep) {
            $name = trim((string) $rep->representative_name);
            if ($name !== '') {
                $repNames[(int) $rep->id] = $name;
            }
            if (!empty($rep->user_id)) {
                $repUserIds[(int) $rep->id] = (int) $rep->user_id;
            }
        }

        $userNames = [];
        foreach (DB::table('users')->pluck('name', 'id') as $id => $name) {
            $name = trim((string) $name);
            if ($name !== '') {
                $userNames[(int) $id] = $name;
            }
        }

        return compact('repNames', 'repUserIds', 'userNames');
    }

    /** @param  \Illuminate\Support\Collection<int, \App\Models\UsCustomerOrder>  $orders */
    private function attachCustomerSaleReps($orders): void
    {
        $customerIds = $orders->pluck('customer_id')->filter()->unique()->values();
        if ($customerIds->isEmpty()) {
            return;
        }

        $map = DB::table('customers')
            ->whereIn('id', $customerIds)
            ->pluck('sale_representative', 'id');

        foreach ($orders as $order) {
            $order->customer_sale_representative = $map[$order->customer_id] ?? null;
        }
    }

    /**
     * Agent label for an order. Work orders store crm id on sale_representative_id,
     * and the user id on sale_rep. A missing crm row used to show as Unknown.
     */
    private function orderAgentName($order, array $maps): string
    {
        $repId = (int) $order->sale_representative_id;
        if ($repId && !empty($maps['repNames'][$repId])) {
            return $maps['repNames'][$repId];
        }

        $linkedUserId = $repId ? ($maps['repUserIds'][$repId] ?? 0) : 0;
        if ($linkedUserId && !empty($maps['userNames'][$linkedUserId])) {
            return $maps['userNames'][$linkedUserId];
        }

        $saleRepUserId = (int) $order->sale_rep;
        if ($saleRepUserId && !empty($maps['userNames'][$saleRepUserId])) {
            return $maps['userNames'][$saleRepUserId];
        }

        if ($repId && !empty($maps['userNames'][$repId])) {
            return $maps['userNames'][$repId];
        }

        $customerUserId = 0;
        if ($order->relationLoaded('customer') && $order->customer) {
            $customerUserId = (int) $order->customer->sale_representative;
        } elseif (!empty($order->customer_sale_representative)) {
            $customerUserId = (int) $order->customer_sale_representative;
        }
        if ($customerUserId && !empty($maps['userNames'][$customerUserId])) {
            return $maps['userNames'][$customerUserId];
        }

        return 'Unknown';
    }

    /**
     * Order IDs dispatched on a given date — same ship-date sources as DeliveredOrderController:
     * 1) shipment tracking ship_date
     * 2) packing manual_ship_date
     * 3) packing date (only when no tracking ship_date exists)
     */
    private function orderIdsDispatchedOn(string $date): array
    {
        $ids = collect();

        if (Schema::hasTable('us_shipment_tracking') && Schema::hasTable('us_order_packing_list_orders')) {
            $ids = $ids->merge(
                tap(DB::table('us_order_packing_list_orders as plo'), function ($q) {
                    applyShipmentTrackingPackingJoin($q, 'plo.packing_list_id', 'st', 'inner');
                })
                    ->whereNotNull('st.ship_date')
                    ->where('st.ship_date', '!=', '0000-00-00')
                    ->whereDate('st.ship_date', $date)
                    ->pluck('plo.order_id')
            );
        }

        if (Schema::hasTable('us_order_packing_lists') && Schema::hasTable('us_order_packing_list_orders')) {
            $ids = $ids->merge(
                DB::table('us_order_packing_lists as pl')
                    ->join('us_order_packing_list_orders as plo', 'plo.packing_list_id', '=', 'pl.id')
                    ->whereNotNull('pl.manual_ship_date')
                    ->where('pl.manual_ship_date', '!=', '0000-00-00')
                    ->whereDate('pl.manual_ship_date', $date)
                    ->pluck('plo.order_id')
            );

            $ids = $ids->merge(
                DB::table('us_order_packing_lists as pl')
                    ->join('us_order_packing_list_orders as plo', 'plo.packing_list_id', '=', 'pl.id')
                    ->whereNotNull('pl.date')
                    ->where('pl.date', '!=', '0000-00-00')
                    ->whereDate('pl.date', $date)
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('us_shipment_tracking as st')
                            ->whereNotNull('st.ship_date')
                            ->where('st.ship_date', '!=', '0000-00-00')
                            ->where(function ($w) {
                                $w->whereColumn('st.packing_id', 'pl.id');
                                if (\App\Models\UsShipmentTracking::pivotReady()) {
                                    $w->orWhereExists(function ($p) {
                                        $p->select(DB::raw(1))
                                            ->from('us_shipment_tracking_packing_lists as ustpl')
                                            ->whereColumn('ustpl.us_shipment_tracking_id', 'st.id')
                                            ->whereColumn('ustpl.packing_list_id', 'pl.id');
                                    });
                                }
                            });
                    })
                    ->pluck('plo.order_id')
            );
        }

        return $ids->map(function ($id) {
            return (int) $id;
        })->filter()->unique()->values()->all();
    }

    /**
     * Order is in transit only when a packing list has a real tracking number
     * (legacy packing_id or pivot). Delivered shipment rows (status 3) do not count.
     */
    private function applyHasTrackingNumberFilter($query)
    {
        if (!Schema::hasTable('us_shipment_tracking') || !Schema::hasTable('us_order_packing_list_orders')) {
            $query->whereRaw('0 = 1');
            return;
        }

        $query->whereExists(function ($sub) {
            $sub->select(DB::raw(1))
                ->from('us_order_packing_list_orders as plo')
                ->whereColumn('plo.order_id', 'us_customer_order.id');
            applyShipmentTrackingPackingJoin($sub, 'plo.packing_list_id', 'st', 'inner');
            $sub->whereNotNull('st.tracking_number')
                ->whereRaw("TRIM(st.tracking_number) <> ''")
                ->where(function ($status) {
                    $status->whereNull('st.status')
                        ->orWhere('st.status', '!=', 3);
                });
        });
    }

    private function applyNoPackingListFilter($query)
    {
        $query->whereNotExists(function ($sub) {
            $sub->select(DB::raw(1))
                ->from('us_order_packing_list_orders')
                ->whereColumn('us_order_packing_list_orders.order_id', 'us_customer_order.id');
        });
        if (Schema::hasTable('us_customer_order_packing_lists')) {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('us_customer_order_packing_lists')
                    ->whereColumn('us_customer_order_packing_lists.us_customer_order_id', 'us_customer_order.id');
            });
        }
    }

    /** In-transit window: packing/ship activity within fromDate..today. */
    private function applyInTransitLastMonthsFilter($query, string $fromDate)
    {
        $query->where(function ($q) use ($fromDate) {
            if (Schema::hasTable('us_order_packing_list_orders') && Schema::hasTable('us_order_packing_lists')) {
                $q->whereExists(function ($sub) use ($fromDate) {
                    $sub->select(DB::raw(1))
                        ->from('us_order_packing_list_orders as plo')
                        ->join('us_order_packing_lists as pl', 'pl.id', '=', 'plo.packing_list_id')
                        ->whereColumn('plo.order_id', 'us_customer_order.id')
                        ->where(function ($d) use ($fromDate) {
                            $d->whereDate('pl.created_at', '>=', $fromDate)
                                ->orWhereDate('pl.date', '>=', $fromDate)
                                ->orWhereDate('pl.manual_ship_date', '>=', $fromDate);
                        });
                });
            }

            if (Schema::hasTable('us_order_packing_list_orders') && Schema::hasTable('us_shipment_tracking')) {
                $q->orWhereExists(function ($sub) use ($fromDate) {
                    $sub->select(DB::raw(1))
                        ->from('us_order_packing_list_orders as plo')
                        ->whereColumn('plo.order_id', 'us_customer_order.id');
                    applyShipmentTrackingPackingJoin($sub, 'plo.packing_list_id', 'st', 'inner');
                    $sub->whereNotNull('st.tracking_number')
                        ->whereRaw("TRIM(st.tracking_number) <> ''")
                        ->where(function ($d) use ($fromDate) {
                            $d->where(function ($ship) use ($fromDate) {
                                $ship->whereNotNull('st.ship_date')
                                    ->where('st.ship_date', '!=', '0000-00-00')
                                    ->whereDate('st.ship_date', '>=', $fromDate);
                            })->orWhereDate('st.created_at', '>=', $fromDate);
                        });
                });
            }
        });
    }

    private function formatOrderGroups($orderGroups)
    {
        $formatted = [];
        foreach ($orderGroups as $userName => $refOrderIds) {
            $formatted[$userName] = "# " . implode(", ", $refOrderIds);
        }
        return $formatted;
    }
    private function getCadRequestsAnalytics($year, $month, $userId = null)
    {
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();
        $daysInMonth = $currentMonth->daysInMonth;
        $today = Carbon::today();
        $currentDay = $today->day;

        // Get daily count data for the entire month
        $dailyData = Pdf::where('dieline_type',1)->whereYear("created_at", $currentMonth->year)->whereMonth("created_at", $currentMonth->month);
        if (!empty($userId)) {
            $dailyData = $dailyData->where("user_id", $userId);
        }
        $dailyData = $dailyData->selectRaw("DAY(created_at) as day, COUNT(*) as count")
            ->groupBy("day")
            ->pluck("count", "day")
            ->toArray();

        // Get previous month data for comparison
        $previousMonthData = Pdf::whereYear("created_at", $previousMonth->year)
            ->whereMonth("created_at", $previousMonth->month);
        if (!empty($userId)) {
            $previousMonthData = $previousMonthData->where("user_id", $userId);
        }
        $previousMonthData = $previousMonthData->selectRaw("DAY(created_at) as day, COUNT(*) as count")
            ->groupBy("day")
            ->pluck("count", "day")
            ->toArray();


        // Build weekly report data
        $weeklyReport = [];
        for ($week = 1; $week <= 4; $week++) {
            $weekDay = $week * 7;
            if ($weekDay <= date("d")) {
                // Calculate current week amount (sum of 7 days)
                $currentWeekAmount = 0;
                $startDay = ($week - 1) * 7 + 1;
                $endDay = min($weekDay, $daysInMonth);

                for ($day = $startDay; $day <= $endDay; $day++) {
                    $currentWeekAmount += $dailyData[$day] ?? 0;
                }

                // Calculate previous month same week amount
                $previousWeekAmount = 0;
                for ($day = $startDay; $day <= $endDay; $day++) {
                    $previousWeekAmount += $previousMonthData[$day] ?? 0;
                }

                // Calculate percentage comparison
                $percentage = $this->getPercentageImprovementByMonth($previousWeekAmount, $currentWeekAmount);
                $percentageFormatted = $percentage >= 0 ? '+' . number_format($percentage, 0) . '%' : number_format($percentage, 0) . '%';

                $weeklyReport[] = [
                    'day' => $weekDay,
                    'amount' => $currentWeekAmount,
                    'percentage' => $percentageFormatted
                ];
            }
        }

        return [
            'dailyData' => $dailyData,
            'weeklyReport' => $weeklyReport
        ];
    }

    private function getTotalQuotesAnalytics($year, $month, $userId = null)
    {
        $target = 200; // Default target
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();

        // This month's data
        $thisMonthData = UsCustomerOrderLastest::whereNotNull("quote_date")->whereYear("quote_date", $currentMonth->year)
            ->whereMonth("quote_date", $currentMonth->month)
            ->selectRaw("
                SUM(CASE WHEN status_order = 5 AND id IN (
                    SELECT po_num
                    FROM invoices
                    WHERE status = 2
                ) THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status_order = 4 OR (status_order = 5 AND id NOT IN (
                    SELECT po_num
                    FROM invoices
                    WHERE status = 2
                )) THEN 1 ELSE 0 END) as inProcess,
                SUM(CASE WHEN status_order = 6 THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status_order IN (4, 5, 6) THEN 1 ELSE 0 END) as total
            ");
        if (!empty($userId)) {
            $thisMonthData = $thisMonthData->where("sale_representative_id", $userId);
        }
        $thisMonthData = $thisMonthData->first();

        // Previous month's data
        $previousMonthData = UsCustomerOrderLastest::whereNotNull("quote_date")->whereYear("quote_date", $previousMonth->year)
            ->whereMonth("quote_date", $previousMonth->month)
            ->selectRaw("
                SUM(CASE WHEN status_order = 5 AND id IN (
                    SELECT po_num
                    FROM invoices
                    WHERE status = 2
                ) THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status_order = 4 OR (status_order = 5 AND id NOT IN (
                    SELECT po_num
                    FROM invoices
                    WHERE status = 2
                )) THEN 1 ELSE 0 END) as inProcess,
                SUM(CASE WHEN status_order = 6 THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status_order IN (4, 5, 6) THEN 1 ELSE 0 END) as total
            ");
        if (!empty($userId)) {
            $previousMonthData = $previousMonthData->where("sale_representative_id", $userId);
        }
        $previousMonthData = $previousMonthData->first();


        // Extract current month values
        $currentApproved = $thisMonthData->approved ?? 0;
        $currentInProcess = $thisMonthData->inProcess ?? 0;
        $currentCancelled = $thisMonthData->cancelled ?? 0;
        $currentTotal = $thisMonthData->total ?? 0;
        if ($currentTotal == 0) {
            $donutData = [
                "approved" => 0,
                "inProcess" => 0,
                "cancelled" => 0,
            ];
        } else {
            $donutData = [
                "approved" => ($currentApproved / $currentTotal) * 100,
                "inProcess" => ($currentInProcess / $currentTotal) * 100,
                "cancelled" => ($currentCancelled / $currentTotal) * 100,
            ];
        }

        // if($userId == 39){
        //     $queries = UsCustomerOrderLastest::where("sale_representative_id",$userId)->whereYear("created_at",$currentMonth->year)->whereMonth("created_at",$currentMonth->month)->get();
        //     dd($donutData,$thisMonthData,$queries,$queries->pluck("ref_order_id")->toArray());
        // }


        // Extract previous month values
        $previousApproved = $previousMonthData->approved ?? 0;
        $previousInProcess = $previousMonthData->inProcess ?? 0;
        $previousCancelled = $previousMonthData->cancelled ?? 0;
        $previousTotal = $previousMonthData->total ?? 0;

        // Build structured response
        return [
            "approved" => [
                "count" => $currentApproved,
                "bar_percentage" => ($currentApproved / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousApproved, $currentApproved)
            ],
            "inProcess" => [
                "count" => $currentInProcess,
                "bar_percentage" => ($currentInProcess / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousInProcess, $currentInProcess)
            ],
            "cancelled" => [
                "count" => $currentCancelled,
                "bar_percentage" => ($currentCancelled / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCancelled, $currentCancelled)
            ],
            "total" => [
                "count" => $currentTotal,
                "bar_percentage" => ($currentTotal / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousTotal, $currentTotal)
            ],
            "donutData" => $donutData
        ];
    }


    private function getTotalInvoicesAnalytics($year, $month, $userId = null)
    {
        $target = 200; // Default target
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();

        // This month's data
        $thisMonthData = Invoice::whereYear("created_at", $currentMonth->year)
            ->whereMonth("created_at", $currentMonth->month)
            ->where("po_num","!=","merge")
            ->selectRaw("
                SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as cancelled,
                COUNT(DISTINCT CASE WHEN status = 1 THEN po_num END) as revision,
                COUNT(*) as total
            ");
        if (!empty($userId)) {
            $thisMonthData = $thisMonthData->where("sale_rep", $userId);
        }
        $thisMonthData = $thisMonthData->first();

        // Previous month's data
        $previousMonthData = Invoice::whereYear("created_at", $previousMonth->year)
            ->whereMonth("created_at", $previousMonth->month)
            ->selectRaw("
                SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as cancelled,
                COUNT(DISTINCT CASE WHEN status = 1 THEN po_num END) as revision,
                COUNT(*) as total
            ");
        if (!empty($userId)) {
            $previousMonthData = $previousMonthData->where("sale_rep", $userId);
        }
        $previousMonthData = $previousMonthData->first();

        // Extract current month values
        $currentApproved = $thisMonthData->approved ?? 0;
        $currentCancelled = $thisMonthData->cancelled ?? 0;
        $currentRevision = $thisMonthData->revision ?? 0;
        $currentTotal = $thisMonthData->total ?? 0;

        // Extract previous month values
        $previousApproved = $previousMonthData->approved ?? 0;
        $previousCancelled = $previousMonthData->cancelled ?? 0;
        $previousRevision = $previousMonthData->revision ?? 0;
        $previousTotal = $previousMonthData->total ?? 0;

        // Build structured response
        return [
            "approved" => [
                "count" => $currentApproved,
                "bar_percentage" => ($currentApproved / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousApproved, $currentApproved)
            ],
            "cancelled" => [
                "count" => $currentCancelled,
                "bar_percentage" => ($currentCancelled / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCancelled, $currentCancelled)
            ],
            "revision" => [
                "count" => $currentRevision,
                "bar_percentage" => ($currentRevision / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousRevision, $currentRevision)
            ],
            "total" => [
                "count" => $currentTotal,
                "bar_percentage" => ($currentTotal / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousTotal, $currentTotal)
            ]
        ];
    }


    private function getDesignRequestAnalytics($year, $month, $userId = null)
    {
        $target = 200; // Default target
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();

        // This month's data
        $thisMonthData = Pdf::where("design_type", "Design_Manual")
            ->whereYear("created_at", $currentMonth->year)
            ->whereMonth("created_at", $currentMonth->month)
            ->selectRaw("
                SUM(CASE WHEN (file IS NULL OR status = 3 OR status = 0) THEN 1 ELSE 0 END) as inProcess,
                SUM(CASE WHEN status = 4 THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as completed,
                COUNT(*) as total
            ");
        if (!empty($userId)) {
            $thisMonthData = $thisMonthData->where("user_id", $userId);
        }
        $thisMonthData = $thisMonthData->first();

        // Previous month's data
        $previousMonthData = Pdf::where("design_type", "Design_Manual")
            ->whereYear("created_at", $previousMonth->year)
            ->whereMonth("created_at", $previousMonth->month)
            ->selectRaw("
                SUM(CASE WHEN (file IS NULL OR status = 3) THEN 1 ELSE 0 END) as inProcess,
                SUM(CASE WHEN status = 4 THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as completed,
                COUNT(*) as total
            ");
        if (!empty($userId)) {
            $previousMonthData = $previousMonthData->where("user_id", $userId);
        }
        $previousMonthData = $previousMonthData->first();

        // Extract current month values
        $currentInProcess = $thisMonthData->inProcess ?? 0;
        $currentCancelled = $thisMonthData->cancelled ?? 0;
        $currentCompleted = $thisMonthData->completed ?? 0;
        $currentTotal = $thisMonthData->total ?? 0;

        // Extract previous month values
        $previousInProcess = $previousMonthData->inProcess ?? 0;
        $previousCancelled = $previousMonthData->cancelled ?? 0;
        $previousCompleted = $previousMonthData->completed ?? 0;
        $previousTotal = $previousMonthData->total ?? 0;

        // Build structured response
        return [
            "inProcess" => [
                "count" => $currentInProcess,
                "bar_percentage" => ($currentInProcess / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousInProcess, $currentInProcess)
            ],
            "cancelled" => [
                "count" => $currentCancelled,
                "bar_percentage" => ($currentCancelled / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCancelled, $currentCancelled)
            ],
            "completed" => [
                "count" => $currentCompleted,
                "bar_percentage" => ($currentCompleted / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCompleted, $currentCompleted)
            ],
            "total" => [
                "count" => $currentTotal,
                "bar_percentage" => ($currentTotal / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousTotal, $currentTotal)
            ]
        ];
    }


    private function getProductAnalytics($year, $month, $userId = null)
    {
        $target = 200;
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();

        $approvedQuery = DB::table('invoices')->whereNotIn('po_num', ['merge','manual'])->where('status', 2);
        if (!empty($userId)) {
            $approvedQuery->where('sale_rep', $userId);
        }

        $approved = (array) $approvedQuery
            ->selectRaw("
        SUM(CASE WHEN YEAR(date) = ? AND MONTH(date) = ? THEN (
            SELECT COUNT(*)
            FROM invoice_details
            WHERE invoice_details.invoice_id = invoices.id
              AND invoice_details.status = 1
        ) ELSE 0 END) as thisMonth,

        SUM(CASE WHEN YEAR(date) = ? AND MONTH(date) = ? THEN (
            SELECT COUNT(*)
            FROM invoice_details
            WHERE invoice_details.invoice_id = invoices.id
              AND invoice_details.status = 1
        ) ELSE 0 END) as lastMonth
    ", [
                $currentMonth->year,
                $currentMonth->month,
                $previousMonth->year,
                $previousMonth->month
            ])
            ->first();

        $quotedQuery = DB::table('us_customer_order_latests')
            ->whereIn('status_order', [4,5]);
        if (!empty($userId)) {
            $quotedQuery->where('sale_representative_id', $userId);
        }

        $quoted = (array) $quotedQuery
            ->selectRaw("
    SUM(CASE WHEN YEAR(quote_date) = ? AND MONTH(quote_date) = ? THEN (
        SELECT COUNT(*)
        FROM us_customer_order_latest_details
        WHERE us_customer_order_latest_details.us_customer_order_id = us_customer_order_latests.id
          AND us_customer_order_latest_details.deleted_at IS NULL
    ) ELSE 0 END) as thisMonth,

    SUM(CASE WHEN YEAR(quote_date) = ? AND MONTH(quote_date) = ? THEN (
        SELECT COUNT(*)
        FROM us_customer_order_latest_details
        WHERE us_customer_order_latest_details.us_customer_order_id = us_customer_order_latests.id
          AND us_customer_order_latest_details.deleted_at IS NULL
    ) ELSE 0 END) as lastMonth
", [
                $currentMonth->year,
                $currentMonth->month,
                $previousMonth->year,
                $previousMonth->month
            ])
            ->first();

        // Extract current month values
        $currentApproved = $approved['thisMonth'] ?? 0;
        $currentQuoted = $quoted['thisMonth'] ?? 0;
        $currentTotal = $currentApproved + $currentQuoted;

        // Extract previous month values
        $previousApproved = $approved['lastMonth'] ?? 0;
        $previousQuoted = $quoted['lastMonth'] ?? 0;
        $previousTotal = $previousApproved + $previousQuoted;

        // Build structured response
        return [
            "approved" => [
                "count" => $currentApproved,
                "bar_percentage" => ($currentApproved / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousApproved, $currentApproved)
            ],
            "quoted" => [
                "count" => $currentQuoted,
                "bar_percentage" => ($currentQuoted / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousQuoted, $currentQuoted)
            ],
            "total" => [
                "count" => $currentTotal,
                "bar_percentage" => ($currentTotal / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousTotal, $currentTotal)
            ]
        ];
    }
    private function getWorkOrdersAnalytics($year, $month, $userId = null)
    {
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();

        // This month's work orders
        $thisMonthWorkOrders = Pdf::where("design_type","Design")->where('dieline_type', 0)->whereYear("created_at", $currentMonth->year)
            ->whereMonth("created_at", $currentMonth->month);
        if (!empty($userId)) {
            $thisMonthWorkOrders = $thisMonthWorkOrders->where("user_id", $userId);
        }

        $inProcess = (clone $thisMonthWorkOrders)->where(function ($q) {
            $q->where("file", null)->orWhere("status", 3);
        })->where('status','!=',4)->count();

        $cancelled = (clone $thisMonthWorkOrders)->where("status", 4)->count();
        $completed = (clone $thisMonthWorkOrders)->where("status", 1)->count();

        $total = $inProcess + $cancelled + $completed;

        // Previous month's completed work orders for comparison
        $previousMonthCompleted = Pdf::whereYear("created_at", $previousMonth->year)
            ->whereMonth("created_at", $previousMonth->month)
            ->where("status", 1);
        if (!empty($userId)) {
            $previousMonthCompleted = $previousMonthCompleted->where("user_id", $userId);
        }
        $previousMonthCompleted = $previousMonthCompleted->count();


        $percentage = $this->getPercentageImprovementByMonth($previousMonthCompleted, $completed);
        return compact("inProcess", "cancelled", "completed", "total", "percentage");
    }
    private function totalWorkOrderForSummary($year, $month, $userId = null)
    {
        $target = 200; // Default target
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();

        // This month's work orders
        $thisMonthWorkOrders = Pdf::whereYear("created_at", $currentMonth->year)
            ->whereMonth("created_at", $currentMonth->month)->whereIn('design_type', ['Design', 'Design_Manual']);
        if (!empty($userId)) {
            $thisMonthWorkOrders = $thisMonthWorkOrders->where("user_id", $userId);
        }

        $currentInProcess = (clone $thisMonthWorkOrders)->where(function ($q) {
            $q->where("file", null)->orWhere("status", 3);
        })->count();

        $currentCancelled = (clone $thisMonthWorkOrders)->where("status", 4)->count();
        $currentCompleted = (clone $thisMonthWorkOrders)->where("status", 1)->count();
        $currentTotal = $currentInProcess + $currentCancelled + $currentCompleted;

        // Previous month's work orders for comparison
        $previousMonthWorkOrders = Pdf::whereYear("created_at", $previousMonth->year)
            ->whereMonth("created_at", $previousMonth->month)->whereIn('design_type', ['Design', 'Design_Manual']);
        if (!empty($userId)) {
            $previousMonthWorkOrders = $previousMonthWorkOrders->where("user_id", $userId);
        }

        $previousInProcess = (clone $previousMonthWorkOrders)->where(function ($q) {
            $q->where("file", null)->orWhere("status", 3);
        })->count();

        $previousCancelled = (clone $previousMonthWorkOrders)->where("status", 4)->count();
        $previousCompleted = (clone $previousMonthWorkOrders)->where("status", 1)->count();
        $previousTotal = $previousInProcess + $previousCancelled + $previousCompleted;

        // Build structured response
        return [
            "inProcess" => [
                "count" => $currentInProcess,
                "bar_percentage" => ($currentInProcess / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousInProcess, $currentInProcess)
            ],
            "cancelled" => [
                "count" => $currentCancelled,
                "bar_percentage" => ($currentCancelled / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCancelled, $currentCancelled)
            ],
            "completed" => [
                "count" => $currentCompleted,
                "bar_percentage" => ($currentCompleted / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCompleted, $currentCompleted)
            ],
            "total" => [
                "count" => $currentTotal,
                "bar_percentage" => ($currentTotal / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousTotal, $currentTotal)
            ]
        ];
    }

    private function getPercentageImprovementByMonth($previous, $current)
    {
        if ($previous == 0 && $current == 0) {
            return 0;
        } elseif ($previous == 0 && $current != 0) {
            return 100;
        } elseif ($previous != 0 && $current == 0) {
            return -100;
        } else {
            return (($current / $previous) * 100) - 100;
        }
    }
    private function getSalesAnalytics($year, $userId = null)
    {
        // Peak month uses commission month (same as agent sales / efficiency)
        $highestMonthSale = UsCustomerAccountPaymentStatusDetail::selectRaw('commision_month as month, SUM(amount) as total')
            ->whereHas('invoice', function ($q) use ($userId) {
                $q->where('status', 2);
                if (!empty($userId)) {
                    $q->where('sale_rep', $userId);
                }
            })
            ->whereNotNull('commision_month')
            ->where('commision_month', '!=', '')
            ->groupBy('commision_month')
            ->orderByRaw('SUM(amount) DESC')
            ->first();

        $highestSale = $highestMonthSale ? (float) $highestMonthSale->total : 0;

        $thisYear = $this->getSalesAnalyticsByYear($year, $highestSale, $userId);
        $lastYear = $this->getSalesAnalyticsByYear($year - 1, $highestSale, $userId);

        return compact("thisYear", "lastYear");
    }

    private function getSalesAnalyticsByYear($year, $maxAmount, $userId)
    {
        $results = UsCustomerAccountPaymentStatusDetail::selectRaw("CAST(SUBSTRING(commision_month, 6, 2) AS UNSIGNED) as month, SUM(amount) as total")
            ->whereHas('invoice', function ($q) use ($userId) {
                $q->where('status', 2);
                if (!empty($userId)) {
                    $q->where('sale_rep', $userId);
                }
            })
            ->whereNotNull('commision_month')
            ->where('commision_month', '!=', '')
            ->where('commision_month', 'like', $year . '-%')
            ->groupByRaw("CAST(SUBSTRING(commision_month, 6, 2) AS UNSIGNED)")
            ->orderByRaw("CAST(SUBSTRING(commision_month, 6, 2) AS UNSIGNED)")
            ->get()
            ->pluck("total", "month")
            ->toArray();

        $resultsWithPercentage = [];
        $currentMonth = date('Y-m');

        foreach (range(1, 12) as $month) {
            $monthName = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT);

            // Skip future months for the selected/current year
            if ($monthName > $currentMonth) {
                continue;
            }

            $amount = (float) ($results[$month] ?? 0);
            // Chart % of peak month: zero sales = 0 (not -100)
            $resultsWithPercentage[$month] = $maxAmount > 0
                ? round(($amount / $maxAmount) * 100, 2)
                : 0;
        }

        return $resultsWithPercentage;
    }
    public function base64Img()
    {
        $data = "data:image/jpeg;base64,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";
        $img = '<div style="width:100%;text-align:center;"><img style="width:40%" src="' . $data . '">';
        return html_entity_decode($img);
    }

    public function salesSummary(Request $request)
    {

        $currentYear = $request->year ?? date('Y');
        $currentMonth = date('m');
        $totalQuotesAnalytics = $this->getTotalQuotesAnalytics($currentYear, $currentMonth);
        $totalInvoicesAnalytics = $this->getTotalInvoicesAnalytics($currentYear, $currentMonth);
        $workOrdersAnalytics = $this->totalWorkOrderForSummary($currentYear, $currentMonth);
        $cadRequestsAnalytics = $this->getCadRequestsAnalytics($currentYear, $currentMonth);
        return compact('totalQuotesAnalytics', 'totalInvoicesAnalytics', 'workOrdersAnalytics', 'cadRequestsAnalytics');
    }

    public function designAnalytics(Request $request)
    {
        $year = date("Y");
        $month = date("m");
        $designGraph = $this->designGraph($year);
        $designQuickStats = $this->totalWorkOrderForSummary($year, $month);
        $topDesigners = $this->getTopDesigners();
        $dieQuickStats = $this->dieQuickStats($year, $month);
        $topDieMaker = $this->getTopDieMakers();
        $designTeamOverview = $this->designTeamOverview($year, $month);
        $dielineTeamOverview = $this->dielineTeamOverview($year, $month);
        $data = compact('designQuickStats', 'topDesigners', 'dieQuickStats', 'topDieMaker', 'designTeamOverview', 'dielineTeamOverview', 'designGraph');
        return $data;
    }

    public function designGraph($year)
    {
        // Single optimized query to get both completed and QC data
        $monthlyData = Pdf::whereYear("created_at", $year)
            ->whereIn("design_type", ['Design', 'Design_Manual'])
            ->where("status", 1)
            ->selectRaw("
                MONTH(created_at) as month,
                COUNT(*) as completed_designs,
                SUM(CASE WHEN ap_status = 2 THEN 1 ELSE 0 END) as qc_designs
            ")
            ->groupByRaw("MONTH(created_at)")
            ->get()
            ->keyBy('month');

        $data = [];

        // Build complete data for all 12 months
        for ($month = 1; $month <= 12; $month++) {
            $monthData = $monthlyData->get($month);
            $data[] = [
                'month' => $month,
                'month_name' => date('F', mktime(0, 0, 0, $month, 1)),
                'completed_designs' => $monthData->completed_designs ?? 0,
                'qc_designs' => $monthData->qc_designs ?? 0
            ];
        }

        return $data;
    }

    public function designTeamOverview($currentYear, $currentMonth)
    {
        $designers = User::whereHas("role", function ($q) {
            $q->where("name", "Designer");
        })->whereHas("roles", function ($q) {
            $q->where("name", "active_designer");
        })->select("id", "name")->get();

        $designerIds = $designers->pluck('id')->toArray();
        $designerData = [];

        // Get all designer PDF data in one query
        $pdfData = Pdf::whereYear("created_at", $currentYear)
            ->whereMonth("created_at", $currentMonth)
            ->whereIn("design_type", ['Design', 'Design_Manual'])
            ->whereIn("designer_name", $designerIds)
            ->where("is_approve", 1)
            ->selectRaw("
                designer_name,
                COUNT(*) as assigned,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN (status IN (0,3)) THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 4 THEN 1 ELSE 0 END) as cancelled
            ")
            ->groupBy('designer_name')
            ->get()
            ->keyBy('designer_name');
        $activeStatus = DesignerPdfLog::whereIn('user_id', $designerIds)
            ->whereIn('id', function ($query) use ($designerIds) {
                $query->selectRaw('MAX(id)')
                    ->from('designer_pdf_logs')
                    ->whereIn('user_id', $designerIds)
                    ->groupBy('user_id');
            })
            ->pluck('status', 'user_id')
            ->toArray();

        $range = DB::table('pdfs')
            ->selectRaw("
                MIN(file_versions) as min_v,
                MAX(file_versions) as max_v
            ")
            ->first();
        $designersEfficiency = DB::table('pdfs')->whereIn('designer_name', $designerIds)
            ->selectRaw("
                designer_name,
                COUNT(*) as total_orders,
                SUM(file_versions) as total_file_versions,
                ROUND(AVG(file_versions), 2) as avg_versions,
                SUM(CASE WHEN file_versions = 1 THEN 1 ELSE 0 END) as first_time_ok,
                SUM(CASE WHEN file_versions >= 3 THEN 1 ELSE 0 END) as heavy_revision_orders
            ")
            ->groupBy('designer_name')
            ->get()
            ->map(function ($d) use ($range) {
                $d->efficiency_score = round(
                    ($range->max_v - $d->avg_versions) /
                        max(($range->max_v - $range->min_v), 1) * 100,
                    2
                );
                return $d;
            });

        foreach ($designers as $designer) {
            $designerPdfData = $pdfData->get($designer->id);
            $designerStatus = @$activeStatus[$designer->id];
            $isActive = in_array($designerStatus, ["start", "resume"]);

            $designerRecord = $designersEfficiency->where('designer_name', $designer->id)->first();

            $efficiency = $designerRecord ? $designerRecord->efficiency_score : 0;

            $designerData[] = [
                "designer" => $designer,
                "assigned" => $designerPdfData->assigned ?? 0,
                "completed" => $designerPdfData->completed ?? 0,
                "pending" => $designerPdfData->pending ?? 0,
                "cancelled" => $designerPdfData->cancelled ?? 0,
                "isActive" => $isActive,
                "efficiency" => $efficiency
            ];
        }
        return $designerData;
    }

    public function dielineTeamOverview($currentYear, $currentMonth)
    {
        $dielineTeam = User::whereHas("role", function ($q) {
            $q->where("name", "Designer");
        })->whereHas("roles", function ($q) {
            $q->where("name", "dieline");
        })->select("id", "name")->get();

        $designerIds = $dielineTeam->pluck('id')->toArray();
        $dielineTeamData = [];

        // Get all designer dieline data in one query
        $pdfData = Pdf::whereYear("created_at", $currentYear)
            ->whereMonth("created_at", $currentMonth)
            ->where('dieline_type', 1)
            ->whereIn("designer_name", $designerIds)
            ->whereNotIn("send_to_dieline", [0, 1])
            ->selectRaw("
                designer_name,
                COUNT(*) as assigned,
                SUM(CASE WHEN send_to_dieline IN (3,4,5,6) THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN send_to_dieline IN (2) THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN send_to_dieline = 7 THEN 1 ELSE 0 END) as cancelled
            ")
            ->groupBy('designer_name')
            ->get()
            ->keyBy('designer_name');

        // Get active status for all designers in one query
        $activeStatus = DesignerPdfLog::whereIn('user_id', $designerIds)
            ->whereIn('id', function ($query) use ($designerIds) {
                $query->selectRaw('MAX(id)')
                    ->from('designer_pdf_logs')
                    ->whereIn('user_id', $designerIds)
                    ->groupBy('user_id');
            })
            ->pluck('status', 'user_id')
            ->toArray();

        foreach ($dielineTeam as $designer) {
            $designerPdfData = $pdfData->get($designer->id);
            $designerStatus = @$activeStatus[$designer->id];
            $isActive = in_array($designerStatus, ["start", "resume"]);
            $efficiency = rand(0, 100);

            $dielineTeamData[] = [
                "designer" => $designer,
                "assigned" => $designerPdfData->assigned ?? 0,
                "completed" => $designerPdfData->completed ?? 0,
                "pending" => $designerPdfData->pending ?? 0,
                "cancelled" => $designerPdfData->cancelled ?? 0,
                "isActive" => $isActive,
                "efficiency" => $efficiency
            ];
        }
        return $dielineTeamData;
    }

    private function getTopDieMakers()
    {
        $currentMonth = Carbon::now();
        $previousMonth = $currentMonth->copy()->subMonth();

        $designer_ids = User::whereHas("role", function ($q) {
            $q->where("name", "Designer");
        })->whereHas("roles", function ($q) {
            $q->where("name", "dieline");
        })->pluck("id")->toArray();

        // Get designer-wise completed designs totals with user names
        $thisMonthDielines = $this->getDesignerWiseCompletedDielines($designer_ids, $currentMonth);
        $totalDesigns = array_sum($thisMonthDielines);
        $previousMonthDielines = $this->getDesignerWiseCompletedDielines($designer_ids, $previousMonth);
        $topDesigners = [];
        foreach ($thisMonthDielines as $designerName => $dielineCount) {
            $previousCount = $previousMonthDielines[$designerName] ?? 0;
            $comparisonPercentage = $this->getPercentageImprovementByMonth($previousCount, $dielineCount);
            $barPercentage = $totalDesigns > 0 ? ($dielineCount / $totalDesigns) * 100 : 0;
            $topDesigners[$designerName] = compact("comparisonPercentage", "barPercentage", "dielineCount");
        }
        return $topDesigners;
    }

    private function getTopDesigners()
    {
        $currentMonth = Carbon::now();
        $previousMonth = $currentMonth->copy()->subMonth();

        $designer_ids = User::whereHas("role", function ($q) {
            $q->where("name", "Designer");
        })->whereHas("roles", function ($q) {
            $q->where("name", "active_designer");
        })->pluck("id")->toArray();

        // Get designer-wise completed designs totals with user names
        $thisMonthDesigns = $this->getDesignerWiseCompletedDesigns($designer_ids, $currentMonth);
        $totalDesigns = array_sum($thisMonthDesigns);
        $previousMonthDesigns = $this->getDesignerWiseCompletedDesigns($designer_ids, $previousMonth);
        $topDesigners = [];
        foreach ($thisMonthDesigns as $designerName => $designCount) {
            $previousCount = $previousMonthDesigns[$designerName] ?? 0;
            $comparisonPercentage = $this->getPercentageImprovementByMonth($previousCount, $designCount);
            $barPercentage = $totalDesigns > 0 ? ($designCount / $totalDesigns) * 100 : 0;
            $topDesigners[$designerName] = compact("comparisonPercentage", "barPercentage", "designCount");
        }

        return $topDesigners;
    }

    private function dieQuickStats($year, $month, $userId = null)
    {
        $target = 200; // Default target
        $currentMonth = Carbon::create($year, $month, 1);
        $previousMonth = $currentMonth->copy()->subMonth();

        // This month's dielines
        $thisMonthDielines = Pdf::whereYear("created_at", $currentMonth->year)
            ->whereMonth("created_at", $currentMonth->month)
            ->where('dieline_type', 1)
            ->where("designer_name", "!=", null);
        if (!empty($userId)) {
            $thisMonthDielines = $thisMonthDielines->where("designer_name", $userId);
        }

        $currentInProcess = (clone $thisMonthDielines)->whereIn('send_to_dieline', [1, 2])->count();
        $currentCancelled = (clone $thisMonthDielines)->where('send_to_dieline', 7)->count();
        $currentCompleted = (clone $thisMonthDielines)->whereIn('send_to_dieline', [3, 4, 5, 6])->count();
        $currentTotal = $currentInProcess + $currentCancelled + $currentCompleted;

        // dd($currentInProcess,$currentCancelled,$currentCompleted);

        // Previous month's dielines for comparison
        $previousMonthDielines = Pdf::whereYear("created_at", $previousMonth->year)
            ->whereMonth("created_at", $previousMonth->month)
            ->where('dieline_type', 1);
        if (!empty($userId)) {
            $previousMonthDielines = $previousMonthDielines->where("designer_name", $userId);
        }

        $previousInProcess = (clone $previousMonthDielines)->whereIn('send_to_dieline', [1, 2])->count();
        $previousCancelled = (clone $previousMonthDielines)->where('send_to_dieline', 7)->count();
        $previousCompleted = (clone $previousMonthDielines)->whereIn('send_to_dieline', [3, 4, 5, 6])->count();
        $previousTotal = $previousInProcess + $previousCancelled + $previousCompleted;

        // Build structured response
        return [
            "inProcess" => [
                "count" => $currentInProcess,
                "bar_percentage" => ($currentInProcess / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousInProcess, $currentInProcess)
            ],
            "cancelled" => [
                "count" => $currentCancelled,
                "bar_percentage" => ($currentCancelled / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCancelled, $currentCancelled)
            ],
            "completed" => [
                "count" => $currentCompleted,
                "bar_percentage" => ($currentCompleted / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousCompleted, $currentCompleted)
            ],
            "total" => [
                "count" => $currentTotal,
                "bar_percentage" => ($currentTotal / $target) * 100,
                "comparison_percentage" => $this->getPercentageImprovementByMonth($previousTotal, $currentTotal)
            ]
        ];
    }

    private function getDesignerWiseCompletedDielines($designer_ids, $carbon)
    {

        // Get designer-wise completed designs totals with user names
        return DB::table('pdfs')
            ->join('users', 'users.id', '=', 'pdfs.designer_name')
            ->where('pdfs.dieline_type', 1)
            ->whereIn('pdfs.send_to_dieline', [3, 4, 5, 6]) // Completed status
            ->whereMonth('pdfs.created_at', $carbon->month)
            ->whereYear('pdfs.created_at', $carbon->year)
            ->whereIn('pdfs.designer_name', $designer_ids)
            ->select(
                'users.name as designer_name',
                DB::raw('COUNT(*) as total_designs')
            )
            ->groupBy('pdfs.designer_name', 'users.name')
            ->orderBy('total_designs', 'desc')
            ->pluck('total_designs', 'designer_name')
            ->toArray();
    }

    private function getDesignerWiseCompletedDesigns($designer_ids, $carbon)
    {
        // Get designer-wise completed designs totals with user names
        return DB::table('pdfs')
            ->join('users', 'users.id', '=', 'pdfs.designer_name')
            ->where('pdfs.status', 1) // Completed status
            ->whereMonth('pdfs.created_at', $carbon->month)
            ->whereYear('pdfs.created_at', $carbon->year)
            ->whereIn('pdfs.designer_name', $designer_ids)
            ->select(
                'users.name as designer_name',
                DB::raw('COUNT(*) as total_designs')
            )
            ->groupBy('pdfs.designer_name', 'users.name')
            ->orderBy('total_designs', 'desc')
            ->pluck('total_designs', 'designer_name')
            ->toArray();
    }
    private function monthWiseCompletedDesigns($currentYear, $currentMonth)
    {
        // Single optimized query to get all months data at once
        $monthlyData = Pdf::whereYear("created_at", $currentYear)
            ->where("status", 1) // Completed status
            ->selectRaw("MONTH(created_at) as month, COUNT(*) as completed_designs")
            ->groupByRaw("MONTH(created_at)")
            ->pluck("completed_designs", "month")
            ->toArray();
        dd($monthlyData);

        $data = [];
        // dd($monthlyData);

        // Build complete data for all 12 months
        for ($month = 1; $month <= 12; $month++) {
            $data[] = [
                'month' => $month,
                'month_name' => date('F', mktime(0, 0, 0, $month, 1)),
                'completed_designs' => $monthlyData[$month] ?? 0
            ];
        }

        return $data;
    }

    public function saleAgents()
    {
        $users = User::whereHas("role", function ($q) {
            $q->where("name", "sales");
        })->whereHas("roles", function ($q) {
            $q
            // ->where("name", "active_agents")
            ->whereNotIn("name", ["trainer"]);
        })->select("id","name")->get();
        return response()->json(["status" => 'success', "message" => "Sale agents fetched successfully", "data" => $users]);
    }
}
