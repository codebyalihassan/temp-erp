<?php

namespace App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns;

use App\Models\UsCustomerOrder;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * LCD Production Center telemetry — matches public/Print247 LCD .txt contract.
 * Facilities are defined by the production plan hub list; orders keyed by facility_id.
 */
trait BuildsProductionTelemetry
{
    /**
     * @return array{
     *   meta: array,
     *   kpis: array,
     *   hubs: array,
     *   statusMix: array,
     *   topProducts: array,
     *   yearlyFacilityLoad: array,
     *   tickerInsight: string
     * }
     */
    protected function buildProductionTelemetryPayload(Carbon $now): array
    {
        $monthStart = $now->copy()->startOfMonth()->startOfDay();
        $monthEnd = $now->copy()->endOfDay();
        $yearStart = $now->copy()->startOfYear()->startOfDay();
        $yearEnd = $now->copy()->endOfYear()->endOfDay();

        $mtdOrders = $this->loadProductionOrders($monthStart, $monthEnd);
        $yearOrders = $this->loadProductionOrders($yearStart, $yearEnd);

        $hubs = $this->buildProductionHubs($mtdOrders);
        $kpis = $this->buildProductionKpis($mtdOrders, $hubs);
        $statusMix = $this->buildProductionStatusMix($mtdOrders);
        $topProducts = $this->buildProductionTopProducts($mtdOrders);
        $yearlyFacilityLoad = $this->buildYearlyFacilityLoad($yearOrders, (int) $now->year);
        $tickerInsight = $this->buildProductionTickerInsight($hubs, $topProducts);

        return [
            'meta' => [
                'title' => 'Print247 Production Center • LCD Live',
                'subtitle' => 'Facility organogram, multi-hub workload, plant capacity & monthly dispatch status',
                'tag' => 'Production Live',
            ],
            'kpis' => $kpis,
            'hubs' => $hubs,
            'statusMix' => $statusMix,
            'topProducts' => $topProducts,
            'yearlyFacilityLoad' => $yearlyFacilityLoad,
            'tickerInsight' => $tickerInsight,
        ];
    }

    protected function productionOrdersBaseQuery()
    {
        return UsCustomerOrder::query()
            ->where('type', 5)
            ->where('new_status', 3)
            ->whereNotNull('facility_id')
            ->where('facility_id', '>', 0);
    }

    protected function loadProductionOrders(Carbon $from, Carbon $to): Collection
    {
        return $this->productionOrdersBaseQuery()
            ->whereNotNull('job_date')
            ->whereDate('job_date', '>=', $from->toDateString())
            ->whereDate('job_date', '<=', $to->toDateString())
            ->with([
                'facility:id,name,code,region',
                'queryDetail:id,type',
                'inv_detail:id,line_total,unit_quantity,unit_price,shipping',
            ])
            ->get();
    }

    /** Hubs from active `facilities` rows only. */
    protected function buildProductionHubs(Collection $orders): array
    {
        $defs = $this->hubDefinitions();
        $totals = [];
        foreach ($defs as $hub) {
            $totals[$hub['id']] = [
                'orders' => 0,
                'sales' => 0.0,
                'weightKg' => 0.0,
            ];
        }

        $matchedOrders = 0;
        foreach ($orders as $order) {
            $hubId = $this->resolveHubId($order->facility, (int) $order->facility_id);
            if ($hubId === null || !isset($totals[$hubId])) {
                continue;
            }
            $totals[$hubId]['orders']++;
            $totals[$hubId]['sales'] += $this->orderSaleAmount($order);
            $totals[$hubId]['weightKg'] += $this->orderWeightKg($order);
            $matchedOrders++;
        }

        $totalOrders = max(1, $matchedOrders);
        $hubs = [];

        foreach ($defs as $hub) {
            $id = $hub['id'];
            $row = $totals[$id];
            $ordersCount = (int) $row['orders'];
            $share = $matchedOrders > 0
                ? (int) round(($ordersCount / $totalOrders) * 100)
                : 0;
            $sales = $this->money($row['sales']);
            $weightKg = round((float) $row['weightKg'], 2);

            $hubs[] = [
                'id' => $id,
                'name' => $hub['name'],
                'country' => $hub['country'],
                'flag' => $hub['flag'],
                'share' => $share,
                'orders' => $ordersCount,
                'sales' => $sales,
                'salesFormatted' => $this->formatUsd($sales, 0),
                'weightKg' => $weightKg,
                'weightFormatted' => $this->formatWeightKg($weightKg),
                'color' => $hub['color'],
                'status' => $this->hubStatusLabel($id, $ordersCount, $share, $hub['country']),
                'activeBadge' => $hub['activeBadge'],
            ];
        }

        if ($matchedOrders > 0) {
            $shareSum = array_sum(array_column($hubs, 'share'));
            if ($shareSum !== 100 && !empty($hubs)) {
                $maxIdx = 0;
                foreach ($hubs as $i => $h) {
                    if ($h['orders'] > $hubs[$maxIdx]['orders']) {
                        $maxIdx = $i;
                    }
                }
                $hubs[$maxIdx]['share'] = max(0, $hubs[$maxIdx]['share'] + (100 - $shareSum));
            }
        }

        return $hubs;
    }

    protected function buildProductionKpis(Collection $orders, array $hubs): array
    {
        $totalOrders = (int) $orders->count();
        $activeFacilities = collect($hubs)->where('orders', '>', 0)->count();

        $highest = collect($hubs)->sortByDesc('orders')->first();
        $highestName = $highest['name'] ?? '—';
        $highestShare = (int) ($highest['share'] ?? 0);
        $highestOrders = (int) ($highest['orders'] ?? 0);

        $totalWeight = round($orders->sum(function ($order) {
            return $this->orderWeightKg($order);
        }), 2);
        $avgWeight = $totalOrders > 0 ? (int) round($totalWeight / $totalOrders) : 0;

        $totalSales = $this->money($orders->sum(function ($order) {
            return $this->orderSaleAmount($order);
        }));
        $avgSales = $totalOrders > 0 ? (int) round($totalSales / $totalOrders) : 0;

        $deliveredOrders = (int) $orders->where('final_status', 3)->count()
            + (int) $orders->where('final_status', 4)->count();
        $inProductionOrders = (int) $orders->where('final_status', 0)->count();
        $deliveredPct = $totalOrders > 0
            ? round(($deliveredOrders / $totalOrders) * 100, 1)
            : 0.0;

        return [
            'activeFacilities' => [
                'value' => $activeFacilities,
                'valueFormatted' => $activeFacilities . ' Hub' . ($activeFacilities === 1 ? '' : 's'),
                'sub' => number_format($totalOrders) . ' orders',
                'totalOrders' => $totalOrders,
                'label' => 'ACTIVE FACILITIES',
                'badge' => $activeFacilities . ' Active Plant' . ($activeFacilities === 1 ? '' : 's'),
            ],
            'highestLoadPlant' => [
                'name' => $highestName,
                'share' => $highestShare,
                'valueFormatted' => $highestName . ' (' . $highestShare . '%)',
                'orders' => $highestOrders,
                'totalOrders' => $totalOrders,
                'sub' => number_format($highestOrders) . ' of ' . number_format($totalOrders) . ' orders',
                'label' => 'HIGHEST LOAD PLANT',
                'badge' => 'Leading Capacity',
            ],
            'ordersWeight' => [
                'orders' => $totalOrders,
                'valueFormatted' => (string) $totalOrders,
                'totalWeightKg' => $totalWeight,
                'avgWeightPerOrderKg' => $avgWeight,
                'sub' => number_format($totalWeight, 0, '.', ',') . ' kg total',
                'label' => 'ORDERS / WEIGHT',
                'badge' => 'Avg ' . $avgWeight . ' kg/ord',
            ],
            'periodSales' => [
                'totalSales' => $totalSales,
                'valueFormatted' => $this->formatUsd($totalSales, 0),
                'avgSalesPerOrder' => $avgSales,
                'sub' => 'Avg ' . $this->formatUsd($avgSales, 0) . ' / order',
                'label' => 'PERIOD SALES',
                'badge' => 'MTD Gross Output',
            ],
            'deliveredClosed' => [
                'percentage' => $deliveredPct,
                'valueFormatted' => number_format($deliveredPct, 1) . '%',
                'deliveredOrders' => $deliveredOrders,
                'totalOrders' => $totalOrders,
                'inProductionOrders' => $inProductionOrders,
                'sub' => number_format($deliveredOrders) . ' of ' . number_format($totalOrders) . ' closed',
                'label' => 'DELIVERED / CLOSED',
                'badge' => number_format($inProductionOrders) . ' In Production',
            ],
        ];
    }

    protected function buildProductionStatusMix(Collection $orders): array
    {
        $total = max(1, (int) $orders->count());
        $mix = [];

        foreach ($this->statusMixDefinitions() as $def) {
            $statusOrders = $orders->where('final_status', (int) $def['key']);
            $count = (int) $statusOrders->count();
            $value = $this->money($statusOrders->sum(function ($order) {
                return $this->orderSaleAmount($order);
            }));
            $percentage = $orders->count() > 0
                ? (int) round(($count / $total) * 100)
                : 0;

            $mix[] = [
                'name' => $def['name'],
                'count' => $count,
                'percentage' => $percentage,
                'value' => $value,
                'valueFormatted' => $this->formatUsd($value, 0),
                'color' => $def['color'],
            ];
        }

        if ($orders->count() > 0) {
            $pctSum = array_sum(array_column($mix, 'percentage'));
            if ($pctSum !== 100 && !empty($mix)) {
                $maxIdx = 0;
                foreach ($mix as $i => $row) {
                    if ($row['count'] > $mix[$maxIdx]['count']) {
                        $maxIdx = $i;
                    }
                }
                $mix[$maxIdx]['percentage'] = max(0, $mix[$maxIdx]['percentage'] + (100 - $pctSum));
            }
        }

        return $mix;
    }

    protected function buildProductionTopProducts(Collection $orders): array
    {
        $colors = $this->productColors();
        $totalOrders = max(1, (int) $orders->count());

        $grouped = $orders->groupBy(function ($order) {
            return $this->orderCategoryName($order);
        })->map(function ($rows, $name) {
            return [
                'name' => (string) $name,
                'orders' => $rows->count(),
                'sales' => $this->money($rows->sum(function ($order) {
                    return $this->orderSaleAmount($order);
                })),
            ];
        })->sortByDesc('sales')->take(3)->values();

        $out = [];
        foreach ($grouped as $i => $row) {
            $share = $orders->count() > 0
                ? (int) round(($row['orders'] / $totalOrders) * 100)
                : 0;
            $out[] = [
                'name' => $row['name'],
                'orders' => (int) $row['orders'],
                'sales' => $row['sales'],
                'salesFormatted' => $this->formatUsd($row['sales'], 0),
                'share' => $share,
                'color' => $colors[$i % count($colors)],
            ];
        }

        return $out;
    }

    /** Exact 12 months Jan–Dec for current calendar year. */
    protected function buildYearlyFacilityLoad(Collection $yearOrders, int $year): array
    {
        $defs = $this->hubDefinitions();
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $bucket = ['month' => Carbon::create($year, $m, 1)->format('M')];
            foreach ($defs as $hub) {
                $bucket[$hub['chartKey']] = 0;
            }
            $bucket['total'] = 0;
            $months[$m] = $bucket;
        }

        foreach ($yearOrders as $order) {
            $jobDate = $order->job_date ? Carbon::parse($order->job_date) : null;
            if (!$jobDate || (int) $jobDate->year !== $year) {
                continue;
            }
            $hubId = $this->resolveHubId($order->facility, (int) $order->facility_id);
            if ($hubId === null) {
                continue;
            }
            $chartKey = null;
            foreach ($defs as $hub) {
                if ($hub['id'] === $hubId) {
                    $chartKey = $hub['chartKey'];
                    break;
                }
            }
            if ($chartKey === null) {
                continue;
            }
            $m = (int) $jobDate->month;
            if (!isset($months[$m][$chartKey])) {
                continue;
            }
            $months[$m][$chartKey]++;
            $months[$m]['total']++;
        }

        return array_values($months);
    }

    protected function buildProductionTickerInsight(array $hubs, array $topProducts): string
    {
        $sorted = collect($hubs)->sortByDesc('orders')->values();
        $lead = $sorted->get(0);
        $next = $sorted->get(1);
        $usaOrders = collect($hubs)->where('country', 'USA')->sum('orders');
        $topProduct = $topProducts[0] ?? null;

        $parts = [];
        if ($lead && $lead['orders'] > 0) {
            $parts[] = $lead['name'] . ' leads with ' . number_format($lead['orders'])
                . ' orders (' . $lead['share'] . '%) • ' . $this->formatUsd($lead['sales'], 0);
        }
        if ($next && $next['orders'] > 0) {
            $parts[] = 'Next: ' . $next['name'] . ' (' . number_format($next['orders']) . ')';
        }
        $parts[] = 'USA hubs: ' . number_format((int) $usaOrders);
        if ($topProduct) {
            $parts[] = 'Top product: ' . $topProduct['name'] . ' (' . $this->formatUsd($topProduct['sales'], 0) . ')';
        }

        return implode(' • ', $parts);
    }
}
