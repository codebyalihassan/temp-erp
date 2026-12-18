<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\UsCustomerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FacilityWiseOrderOrganogramController extends Controller
{
    public function index()
    {
        return response()
            ->view('vendor.voyager.facility-wise-orders.organogram', [
                'dataUrl' => route('facility-wise-orders.organogram.data'),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function data(Request $request)
    {
        try {
            $facilityId = (int) $request->query('facility_id', 0);
            $finalStatus = (int) $request->query('final_status', -1);
            $productionStage = trim((string) $request->query('production_stage', ''));
            $period = trim((string) $request->query('period', 'this_month'));

            $facilities = Facility::query()
                ->orderBy('region')
                ->orderBy('sort_order')
                ->get(['id', 'name', 'region']);

            $facilityIds = $facilities->pluck('id')->map(function ($id) {
                return (int) $id;
            })->all();

            $statusLabels = $this->facilityStatusLabels();

            $baseQuery = UsCustomerOrder::query()
                ->where('type', 5)
                ->where('sale_rep', '!=', 10)
                ->where('new_status', 3)
                ->whereNotNull('facility_id')
                ->where('facility_id', '>', 0);

            // All statuses (production + delivered + transit, etc.) unless a specific status is selected.
            if ($finalStatus >= 0) {
                $baseQuery->where('final_status', $finalStatus);
            }

            if ($finalStatus === 0) {
                $this->applyProductionStageFilter($baseQuery, $productionStage);
            }

            // Period filter is always by order job_date.
            [$periodFrom, $periodTo] = $this->periodBounds($period);
            if ($periodFrom && $periodTo) {
                $baseQuery
                    ->whereNotNull('job_date')
                    ->whereDate('job_date', '>=', $periodFrom->toDateString())
                    ->whereDate('job_date', '<=', $periodTo->toDateString());
            }

            $orders = (clone $baseQuery)
                ->with([
                    'customer:id,company_name',
                    'sale_represent:id,name',
                    'facility:id,name,region',
                    'queryDetail.category',
                    'inv_detail.invoice_main',
                ])
                ->orderBy('facility_id')
                ->orderBy('final_status')
                ->orderByDesc('job_date')
                ->orderByDesc('id')
                ->get();

            $orderFacilityIds = $orders->pluck('facility_id')->map(function ($id) {
                return (int) $id;
            })->unique()->filter()->values();
            $knownIds = $facilities->pluck('id')->map(function ($id) {
                return (int) $id;
            });
            $unknownIds = $orderFacilityIds->diff($knownIds)->values();
            if ($unknownIds->isNotEmpty()) {
                $extra = Facility::query()
                    ->whereIn('id', $unknownIds->all())
                    ->get(['id', 'name', 'region']);
                $facilities = $facilities->concat($extra);
                $knownIds = $facilities->pluck('id')->map(function ($id) {
                    return (int) $id;
                });
                foreach ($unknownIds as $unknownId) {
                    if (!$knownIds->contains((int) $unknownId)) {
                        $ghost = new Facility();
                        $ghost->id = (int) $unknownId;
                        $ghost->name = 'Third Party';
                        $ghost->region = 'third_party';
                        $facilities->push($ghost);
                    }
                }
            }

            $facilityNodes = [];
            foreach ($facilities as $facility) {
                $facilityOrders = $orders->where('facility_id', $facility->id)->values();

                if ($facilityOrders->isEmpty()) {
                    continue;
                }

                $node = $this->makeSummaryNode(
                    'facility-' . $facility->id,
                    $this->facilityDisplayName($facility->name),
                    $this->facilitySubtitle($facility),
                    $facilityOrders->count(),
                    $this->facilityColor((int) $facility->id),
                    []
                );
                $node['region'] = (string) $facility->region;
                $node['country'] = $this->facilityCountry($facility);
                $node['sales'] = round($facilityOrders->sum(function ($order) {
                    return $this->orderSaleAmount($order);
                }), 2);
                $node['weight'] = round($facilityOrders->sum(function ($order) {
                    return $this->orderWeightKg($order);
                }), 2);
                $facilityNodes[] = $node;
            }

            $totalOrders = $orders->count();
            $reportOrders = $orders;
            if ($facilityId > 0) {
                $reportOrders = $reportOrders->where('facility_id', $facilityId)->values();
            }

            $activeFacility = $facilityId > 0 ? $facilities->firstWhere('id', $facilityId) : null;
            $report = $this->buildReportData($reportOrders, $period);
            $report['analytics'] = $this->buildAnalyticsChart(
                $this->loadYearChartOrders($facilityIds, $finalStatus, $productionStage, $period, $facilityId),
                $this->chartYearForPeriod($period)
            );

            $root = $this->makeSummaryNode(
                'orders-root',
                'Orders Facility Wise Reports',
                'Facility wise report',
                $totalOrders,
                '#5b4cdb',
                $facilityNodes
            );
            $root['sales'] = round($orders->sum(function ($order) {
                return $this->orderSaleAmount($order);
            }), 2);
            $root['weight'] = round($orders->sum(function ($order) {
                return $this->orderWeightKg($order);
            }), 2);

            return response()->json([
                'success' => true,
                'data' => [
                    'title' => 'Orders Facility Wise Reports',
                    'subtitle' => $totalOrders . ' facility orders',
                    'total_orders' => $totalOrders,
                    'generated_at' => now()->format('d-M-Y h:i A'),
                    'selected_facility_id' => $facilityId,
                    'selected_facility_name' => $activeFacility ? $this->facilityDisplayName($activeFacility->name) : 'All Facilities',
                    'selected_period' => $period,
                    'periods' => $this->reportPeriods(),
                    'facilities' => $facilities->map(function ($facility) {
                        return [
                            'id' => (int) $facility->id,
                            'name' => $this->facilityDisplayName($facility->name),
                        ];
                    })->values(),
                    'statuses' => collect($statusLabels)->map(function ($label, $id) {
                        return [
                            'id' => (int) $id,
                            'name' => $label,
                        ];
                    })->values(),
                    'root' => $root,
                    'report' => $report,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('FacilityWiseOrderOrganogramController@data: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Unable to load facility wise orders report.',
            ], 500);
        }
    }

    private function applyProductionStageFilter($query, string $productionStage): void
    {
        if ($productionStage === '') {
            return;
        }

        if ($productionStage === 'Printing') {
            $query->where(function ($q) {
                $q->where('production_stage', 'Printing')
                    ->orWhereNull('production_stage')
                    ->orWhere('production_stage', '');
            });
            return;
        }

        $query->where('production_stage', $productionStage);
    }

    private function facilityStatusLabels(): array
    {
        return [
            0 => 'In Production',
            1 => 'Packing List Created',
            2 => 'In Transit',
            3 => 'Delivered',
            4 => 'Partial Delivered',
        ];
    }

    private function productionStageLabels(): array
    {
        return [
            'Printing',
            'Lamination',
            'Finishes',
            'Die cutting',
            'Double tape',
            'Machine gluing',
            'Cutting',
            'Pouch making',
            'Die cutting/ On roll',
            'Finishes (UV, Gloss ,Matt etc)',
            'Packing',
        ];
    }

    private function makeStatusNodes(int $facilityId, $facilityOrders, array $statusLabels, array $stageLabels): array
    {
        $statusNodes = [];

        foreach ($statusLabels as $statusId => $statusLabel) {
            $statusOrders = $facilityOrders->where('final_status', $statusId)->values();
            if ($statusOrders->isEmpty()) {
                continue;
            }

            $children = (int) $statusId === 0
                ? $this->makeStageNodes($facilityId, $statusId, $statusOrders, $stageLabels)
                : $this->makeOrderNodes($statusOrders);

            $statusNodes[] = $this->makeSummaryNode(
                'status-' . $facilityId . '-' . $statusId,
                $statusLabel,
                $statusOrders->count() . ' orders',
                $statusOrders->count(),
                $this->statusColor((int) $statusId),
                $children
            );
        }

        return $statusNodes;
    }

    private function makeStageNodes(int $facilityId, int $statusId, $statusOrders, array $stageLabels): array
    {
        $stageNodes = [];

        foreach ($stageLabels as $stageLabel) {
            $stageOrders = $statusOrders->filter(function ($order) use ($stageLabel) {
                $stage = trim((string) $order->production_stage);
                return $stageLabel === 'Printing'
                    ? ($stage === '' || $stage === 'Printing')
                    : $stage === $stageLabel;
            })->values();

            if ($stageOrders->isEmpty()) {
                continue;
            }

            $stageNodes[] = $this->makeSummaryNode(
                'stage-' . $facilityId . '-' . $statusId . '-' . md5($stageLabel),
                $stageLabel,
                'Production stage',
                $stageOrders->count(),
                '#0f766e',
                $this->makeOrderNodes($stageOrders)
            );
        }

        return $stageNodes;
    }

    private function statusColor(int $statusId): string
    {
        return [
            0 => '#111827',
            1 => '#1d4ed8',
            2 => '#f59e0b',
            4 => '#65a30d',
        ][$statusId] ?? '#64748b';
    }

    private function makeOrderNodes($orders): array
    {
        $shown = $orders->take(18)->map(function ($order) {
            $businessDays = (int) ($order->business_days ?? 0);

            return [
                'id' => 'order-' . $order->id,
                'type' => 'order',
                'name' => $order->order_ref,
                'subtitle' => optional($order->customer)->company_name ?: 'No customer',
                'count' => null,
                'badge' => $businessDays === 1 ? 'Today' : $businessDays . ' days',
                'meta' => [
                    'Order Ref' => $order->order_ref,
                    'Customer' => optional($order->customer)->company_name ?: '-',
                    'Sale Rep' => optional($order->sale_represent)->name ?: '-',
                    'Facility' => optional($order->facility)->name ?: '-',
                    'Date' => $order->job_date ? date('d-M-Y', strtotime($order->job_date)) : '-',
                    'Production Type' => $order->production_type_name,
                    'Production Stage' => $order->production_stage_current ?: 'Printing',
                    'Business Days' => $businessDays === 1 ? 'Arrived today' : $businessDays . ' Business Days',
                ],
                'url' => null,
                'children' => [],
            ];
        })->values()->all();

        $remaining = $orders->count() - count($shown);
        if ($remaining > 0) {
            $shown[] = [
                'id' => 'more-' . md5($orders->pluck('id')->implode('-')),
                'type' => 'more',
                'name' => '+' . $remaining . ' more orders',
                'subtitle' => 'Use the table report for the full list',
                'count' => $remaining,
                'badge' => null,
                'meta' => [],
                'url' => null,
                'children' => [],
            ];
        }

        return $shown;
    }

    private function reportPeriods(): array
    {
        return [
            ['id' => 'this_month', 'name' => 'This Month'],
            ['id' => 'last_month', 'name' => 'Last Month'],
            ['id' => 'last_3_months', 'name' => 'Last 3 Months'],
            ['id' => 'last_6_months', 'name' => 'Last 6 Months'],
            ['id' => 'last_12_months', 'name' => 'Last 12 Months'],
            ['id' => 'current_year', 'name' => 'Current Year'],
            ['id' => 'last_year', 'name' => 'Last Year'],
            ['id' => 'all', 'name' => 'All Time'],
        ];
    }

    private function filterOrdersByPeriod($orders, string $period)
    {
        [$from, $to] = $this->periodBounds($period);

        if (!$from && !$to) {
            return $orders->values();
        }

        return $orders->filter(function ($order) use ($from, $to) {
            if (empty($order->job_date)) {
                return false;
            }

            $date = \Carbon\Carbon::parse($order->job_date)->startOfDay();

            return (!$from || !$date->lt($from)) && (!$to || !$date->gt($to));
        })->values();
    }

    private function periodBounds(string $period): array
    {
        $today = now()->startOfDay();

        if ($period === 'this_month') {
            return [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()];
        }

        if ($period === 'last_month') {
            return [
                $today->copy()->subMonthNoOverflow()->startOfMonth(),
                $today->copy()->subMonthNoOverflow()->endOfMonth(),
            ];
        }

        if ($period === 'last_3_months') {
            return [$today->copy()->subMonths(2)->startOfMonth(), $today->copy()->endOfDay()];
        }

        if ($period === 'last_6_months') {
            return [$today->copy()->subMonths(5)->startOfMonth(), $today->copy()->endOfDay()];
        }

        if ($period === 'current_year') {
            return [$today->copy()->startOfYear(), $today->copy()->endOfDay()];
        }

        if ($period === 'last_year') {
            return [$today->copy()->subYear()->startOfYear(), $today->copy()->subYear()->endOfYear()];
        }

        if ($period === 'all') {
            return [null, null];
        }

        return [$today->copy()->subMonths(11)->startOfMonth(), $today->copy()->endOfDay()];
    }

    private function buildReportData($orders, string $period): array
    {
        $monthly = $this->monthlyReportRows($orders, $period);
        $facilityBars = $this->facilityReportRows($orders);
        $totalOrders = $orders->count();
        $totalSales = round($orders->sum(function ($order) {
            return $this->orderSaleAmount($order);
        }), 2);
        $totalWeight = round($orders->sum(function ($order) {
            return $this->orderWeightKg($order);
        }), 2);

        return [
            'summary' => [
                'orders' => $totalOrders,
                'sales' => $totalSales,
                'weight' => $totalWeight,
                'avg_sale' => $totalOrders > 0 ? round($totalSales / $totalOrders, 2) : 0,
                'facilities' => $orders->pluck('facility_id')->filter()->unique()->count(),
            ],
            'monthly' => $monthly,
            'facility_bars' => $facilityBars,
            'facility_legend' => $this->facilityLegend($orders),
            'categories' => $this->topCategories($orders),
            'statuses' => $this->topStatuses($orders),
            'fast_facts' => [
                ['label' => 'Highest Month', 'value' => $this->highestMonthLabel($monthly)],
                ['label' => 'Most Orders Category', 'value' => $this->topValueLabel($this->topCategories($orders))],
                ['label' => 'Active Facilities', 'value' => (string) $orders->pluck('facility_id')->filter()->unique()->count()],
                ['label' => 'Period Orders', 'value' => number_format($totalOrders)],
                ['label' => 'Total Weight', 'value' => number_format($totalWeight, 2) . ' kg'],
            ],
        ];
    }

    private function monthlyReportRows($orders, string $period): array
    {
        $rows = [];
        [$from, $to] = $this->periodBounds($period);

        if (!$from || !$to) {
            $orders->groupBy(function ($order) {
                return $order->job_date ? date('Y-m', strtotime($order->job_date)) : 'No Date';
            })->sortKeys()->each(function ($monthOrders, $key) use (&$rows) {
                $rows[] = $this->monthlyRow($key, $monthOrders);
            });

            return $rows;
        }

        $cursor = $from->copy()->startOfMonth();
        $end = $to->copy()->startOfMonth();
        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m');
            $monthOrders = $orders->filter(function ($order) use ($key) {
                return $order->job_date && date('Y-m', strtotime($order->job_date)) === $key;
            });
            $rows[] = $this->monthlyRow($key, $monthOrders);
            $cursor->addMonth();
        }

        return $rows;
    }

    private function monthlyRow(string $key, $orders): array
    {
        $stacks = $orders->groupBy(function ($order) {
            return (int) $order->facility_id;
        })->map(function ($facilityOrders, $facilityId) {
            $facility = optional($facilityOrders->first())->facility;

            return [
                'id' => (int) $facilityId,
                'name' => $facility ? $this->facilityDisplayName($facility->name) : ('Facility #' . $facilityId),
                'orders' => $facilityOrders->count(),
                'sales' => round($facilityOrders->sum(function ($order) {
                    return $this->orderSaleAmount($order);
                }), 2),
                'weight' => round($facilityOrders->sum(function ($order) {
                    return $this->orderWeightKg($order);
                }), 2),
                'color' => $this->facilityColor((int) $facilityId),
            ];
        })->sortByDesc('orders')->values()->all();

        return [
            'key' => $key,
            'label' => $key === 'No Date' ? 'No Date' : date('M Y', strtotime($key . '-01')),
            'orders' => $orders->count(),
            'sales' => round($orders->sum(function ($order) {
                return $this->orderSaleAmount($order);
            }), 2),
            'weight' => round($orders->sum(function ($order) {
                return $this->orderWeightKg($order);
            }), 2),
            'stacks' => $stacks,
        ];
    }

    private function facilityReportRows($orders): array
    {
        return $orders->groupBy(function ($order) {
            return (int) $order->facility_id;
        })->map(function ($facilityOrders, $facilityId) {
            $facility = optional($facilityOrders->first())->facility;

            return [
                'id' => (int) $facilityId,
                'name' => $facility ? $this->facilityDisplayName($facility->name) : ('Facility #' . $facilityId),
                'orders' => $facilityOrders->count(),
                'sales' => round($facilityOrders->sum(function ($order) {
                    return $this->orderSaleAmount($order);
                }), 2),
                'weight' => round($facilityOrders->sum(function ($order) {
                    return $this->orderWeightKg($order);
                }), 2),
                'color' => $this->facilityColor((int) $facilityId),
            ];
        })->sortByDesc('orders')->values()->all();
    }

    private function facilityLegend($orders): array
    {
        return $this->facilityReportRows($orders);
    }

    private function chartYearForPeriod(string $period): int
    {
        if ($period === 'last_year') {
            return (int) now()->subYear()->year;
        }

        return (int) now()->year;
    }

    private function loadYearChartOrders(array $facilityIds, int $finalStatus, string $productionStage, string $period, int $facilityId)
    {
        $year = $this->chartYearForPeriod($period);
        $from = sprintf('%04d-01-01', $year);
        $to = sprintf('%04d-12-31', $year);

        $query = UsCustomerOrder::query()
            ->where('type', 5)
            ->where('new_status', 3)
            ->whereNotNull('facility_id')
            ->where('facility_id', '>', 0)
            ->whereNotNull('job_date')
            ->whereDate('job_date', '>=', $from)
            ->whereDate('job_date', '<=', $to);

        if ($facilityId > 0) {
            $query->where('facility_id', $facilityId);
        }

        if ($finalStatus >= 0) {
            $query->where('final_status', $finalStatus);
        }

        if ($finalStatus === 0) {
            $this->applyProductionStageFilter($query, $productionStage);
        }

        return $query
            ->with([
                'facility:id,name,region',
                'inv_detail.invoice_main',
            ])
            ->get();
    }

    private function buildAnalyticsChart($orders, int $year): array
    {
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $facilityGroups = $orders->groupBy(function ($order) {
            return (int) $order->facility_id;
        })->sortBy(function ($facilityOrders) {
            return optional($facilityOrders->first()->facility)->name ?: '';
        });

        $salesDatasets = [];
        $ordersDatasets = [];
        $weightDatasets = [];
        $monthlySalesTotals = array_fill(0, 12, 0.0);
        $monthlyOrdersTotals = array_fill(0, 12, 0);
        $monthlyWeightTotals = array_fill(0, 12, 0.0);

        foreach ($facilityGroups as $facilityId => $facilityOrders) {
            $facility = optional($facilityOrders->first())->facility;
            $name = $facility ? $this->facilityDisplayName($facility->name) : ('Facility #' . $facilityId);
            $color = $this->facilityColor((int) $facilityId);
            $salesData = [];
            $ordersData = [];
            $weightData = [];

            for ($month = 1; $month <= 12; $month++) {
                $key = sprintf('%04d-%02d', $year, $month);
                $monthOrders = $facilityOrders->filter(function ($order) use ($key) {
                    return $order->job_date && date('Y-m', strtotime($order->job_date)) === $key;
                });
                $sales = round($monthOrders->sum(function ($order) {
                    return $this->orderSaleAmount($order);
                }), 2);
                $count = $monthOrders->count();
                $weight = round($monthOrders->sum(function ($order) {
                    return $this->orderWeightKg($order);
                }), 2);
                $salesData[] = $sales;
                $ordersData[] = $count;
                $weightData[] = $weight;
                $monthlySalesTotals[$month - 1] += $sales;
                $monthlyOrdersTotals[$month - 1] += $count;
                $monthlyWeightTotals[$month - 1] += $weight;
            }

            $salesDatasets[] = [
                'label' => $name,
                'data' => $salesData,
                'backgroundColor' => $color,
                'stack' => 'facilities',
            ];
            $ordersDatasets[] = [
                'label' => $name,
                'data' => $ordersData,
                'backgroundColor' => $color,
                'stack' => 'facilities',
            ];
            $weightDatasets[] = [
                'label' => $name,
                'data' => $weightData,
                'backgroundColor' => $color,
                'stack' => 'facilities',
            ];
        }

        $maxSales = max($monthlySalesTotals) ?: 0;
        $maxOrders = max($monthlyOrdersTotals) ?: 0;
        $maxWeight = max($monthlyWeightTotals) ?: 0;

        return [
            'title' => 'Facility Analytics',
            'range_label' => 'January ' . $year . ' - December ' . $year,
            'year' => $year,
            'labels' => $labels,
            'sales_datasets' => array_values($salesDatasets),
            'orders_datasets' => array_values($ordersDatasets),
            'weight_datasets' => array_values($weightDatasets),
            'y_max_sales' => $maxSales > 0 ? $maxSales * 1.08 : 1000,
            'y_max_orders' => $maxOrders > 0 ? (int) ceil($maxOrders * 1.08) : 10,
            'y_max_weight' => $maxWeight > 0 ? $maxWeight * 1.08 : 100,
        ];
    }

    private function facilityColor(int $facilityId): string
    {
        $palette = [
            1 => '#0d9488',
            2 => '#2563eb',
            3 => '#f59e0b',
            4 => '#8b5cf6',
            5 => '#ef4444',
            6 => '#06b6d4',
            7 => '#ec4899',
            8 => '#84cc16',
        ];

        if (isset($palette[$facilityId])) {
            return $palette[$facilityId];
        }

        $fallback = array_values($palette);

        return $fallback[abs($facilityId) % count($fallback)];
    }

    private function topCategories($orders): array
    {
        return $orders->groupBy(function ($order) {
            return $this->orderCategoryName($order);
        })->map(function ($categoryOrders, $name) {
            return [
                'name' => $name,
                'orders' => $categoryOrders->count(),
                'sales' => round($categoryOrders->sum(function ($order) {
                    return $this->orderSaleAmount($order);
                }), 2),
            ];
        })->sortByDesc('orders')->take(5)->values()->all();
    }

    private function orderCategoryName($order): string
    {
        $type = trim((string) ($order->production_type_name ?: ''));
        if ($type !== '') {
            return $type;
        }

        return 'Others';
    }

    private function topStatuses($orders): array
    {
        $labels = $this->facilityStatusLabels();

        return $orders->groupBy('final_status')->map(function ($statusOrders, $status) use ($labels) {
            return [
                'name' => $labels[(int) $status] ?? 'Other',
                'orders' => $statusOrders->count(),
                'sales' => round($statusOrders->sum(function ($order) {
                    return $this->orderSaleAmount($order);
                }), 2),
            ];
        })->sortByDesc('orders')->take(5)->values()->all();
    }

    private function highestMonthLabel(array $monthly): string
    {
        $best = collect($monthly)->sortByDesc('orders')->first();

        return $best ? ($best['label'] . ' (' . number_format($best['orders']) . ')') : '-';
    }

    private function topValueLabel(array $rows): string
    {
        $first = $rows[0] ?? null;

        return $first ? ($first['name'] . ' (' . number_format($first['orders']) . ')') : '-';
    }

    private function orderSaleAmount($order): float
    {
        $detail = $order->inv_detail;
        if (!$detail) {
            return 0.0;
        }

        $line = is_numeric($detail->line_total) ? (float) $detail->line_total : 0.0;
        if ($line <= 0 && is_numeric($detail->unit_quantity) && is_numeric($detail->unit_price)) {
            $line = (float) $detail->unit_quantity * (float) $detail->unit_price;
        }

        $shipping = is_numeric($detail->shipping ?? null) ? (float) $detail->shipping : 0.0;

        return round(max(0, $line + $shipping), 2);
    }

    private function orderWeightKg($order): float
    {
        // Plastic Mold (image 166): qty × 1.3g → kg
        if ((int) ($order->image ?? 0) === 166) {
            $qty = $this->orderQty($order->customer_qty ?? null);
            if ($qty <= 0) {
                $qty = $this->orderQty($order->sku_qty ?? null);
            }

            return round(max(0, ($qty * 1.3) / 1000), 2);
        }

        $weight = is_numeric($order->weight ?? null) ? (float) $order->weight : 0.0;

        return round(max(0, $weight), 2);
    }

    private function orderQty($skuQty): int
    {
        if (is_array($skuQty)) {
            return (int) array_sum($skuQty);
        }
        if (is_numeric($skuQty)) {
            return (int) $skuQty;
        }
        $decoded = json_decode((string) $skuQty, true);
        if (is_array($decoded)) {
            return (int) array_sum($decoded);
        }

        return (int) $skuQty;
    }

    private function facilityDisplayName(?string $name): string
    {
        $clean = trim((string) $name);
        $clean = preg_replace('/\s*\([^)]*\)/', '', $clean);

        return trim(preg_replace('/\s+/', ' ', (string) $clean));
    }

    private function facilitySubtitle($facility): string
    {
        $name = strtolower(trim((string) optional($facility)->name));
        $region = strtolower(trim((string) optional($facility)->region));
        if (strpos($name, 'third') !== false || strpos($name, '3rd') !== false
            || in_array($region, ['third_party', 'third-party', 'third party', 'other', 'others'], true)) {
            return 'Third party facility';
        }
        if ($region === '') {
            return 'Facility';
        }

        return ucfirst((string) optional($facility)->region) . ' facility';
    }

    private function facilityFlagCode($facility): ?string
    {
        $name = strtolower(trim((string) optional($facility)->name));
        $region = strtolower(trim((string) optional($facility)->region));
        if (strpos($name, 'third') !== false || strpos($name, '3rd') !== false
            || in_array($region, ['third_party', 'third-party', 'third party', 'other', 'others'], true)) {
            return 'tp';
        }
        if (in_array($region, ['china', 'cn', 'prc'], true) || strpos($name, 'shenzhen') !== false || strpos($name, 'wenzhou') !== false) {
            return 'cn';
        }
        if (in_array($region, ['usa', 'us', 'united states', 'united states of america', 'america'], true)
            || strpos($name, 'westcott') !== false
            || strpos($name, 'colorwing') !== false) {
            return 'us';
        }

        return null;
    }

    private function facilityCountry($facility): string
    {
        $code = $this->facilityFlagCode($facility);
        if ($code === 'cn') {
            return 'China';
        }
        if ($code === 'us') {
            return 'USA';
        }
        if ($code === 'tp') {
            return 'Third party';
        }
        $region = trim((string) optional($facility)->region);

        return $region !== '' ? ucfirst($region) : 'Facility';
    }

    private function makeSummaryNode(string $id, string $name, string $subtitle, int $count, string $color, array $children): array
    {
        return [
            'id' => $id,
            'type' => 'summary',
            'name' => $name,
            'subtitle' => $subtitle,
            'count' => $count,
            'badge' => number_format($count),
            'color' => $color,
            'meta' => [],
            'url' => null,
            'children' => $children,
        ];
    }
}
