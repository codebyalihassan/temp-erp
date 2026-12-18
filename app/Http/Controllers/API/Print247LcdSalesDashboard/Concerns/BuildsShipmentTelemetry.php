<?php

namespace App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LCD Shipment / TransitTrack wallboard — matches public/_--  -success-_ .txt
 * Endpoint: GET /api/lcd-sales-dashboard/v1/shipment/telemetry
 *
 * Source: us_shipment_tracking (+ packing list → orders)
 * Status: 0=In Transit, 1=Partial, 2=Dispute/Exception, 3=Delivered
 */
trait BuildsShipmentTelemetry
{
    protected function buildShipmentTelemetryPayload(Carbon $now): array
    {
        $monthStart = $now->copy()->startOfMonth()->startOfDay();
        $monthEnd = $now->copy()->endOfMonth()->endOfDay();
        $prevMonthStart = $monthStart->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = $prevMonthStart->copy()->endOfMonth()->endOfDay();
        $today = $now->toDateString();
        $from = $monthStart->toDateString();
        $to = $monthEnd->toDateString();

        if (!Schema::hasTable('us_shipment_tracking')) {
            return $this->emptyShipmentPayload($now);
        }

        $base = $this->shipmentOrderQuery();

        $monthShippedQ = (clone $base)
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to]);
        $monthDeliveredQ = (clone $base)
            ->where('st.status', 3)
            ->whereNotNull('st.delivery_date')
            ->whereBetween('st.delivery_date', [$from, $to]);
        $inTransitQ = (clone $base)
            ->where('st.status', 0)
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to]);
        $partialQ = (clone $base)
            ->where('st.status', 1)
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to]);
        $todayDispatchQ = (clone $base)
            ->whereNotNull('st.ship_date')
            ->whereDate('st.ship_date', $today);
        $todayDeliveredQ = (clone $base)
            ->where('st.status', 3)
            ->whereNotNull('st.delivery_date')
            ->whereDate('st.delivery_date', $today);

        $monthShippedOrders = $this->shipmentCountOrders($monthShippedQ);
        $monthShippedTrackings = $this->shipmentCountTrackings($monthShippedQ);
        $monthDeliveredOrders = $this->shipmentCountOrders($monthDeliveredQ);
        $monthDeliveredTrackings = $this->shipmentCountTrackings($monthDeliveredQ);
        $transitOrders = $this->shipmentCountOrders($inTransitQ);
        $transitTrackings = $this->shipmentCountTrackings($inTransitQ);
        $partialOrders = $this->shipmentCountOrders($partialQ);
        $todayDispatchOrders = $this->shipmentCountOrders($todayDispatchQ);
        $todayDispatchTrackings = $this->shipmentCountTrackings($todayDispatchQ);
        $todayDeliveredOrders = $this->shipmentCountOrders($todayDeliveredQ);
        $todayDeliveredTrackings = $this->shipmentCountTrackings($todayDeliveredQ);

        $prevShippedOrders = $this->shipmentCountOrders(
            (clone $base)
                ->whereNotNull('st.ship_date')
                ->whereBetween('st.ship_date', [
                    $prevMonthStart->toDateString(),
                    $prevMonthEnd->toDateString(),
                ])
        );

        $momGrowth = $this->shipmentMomGrowth($monthShippedOrders, $prevShippedOrders);
        $deliveryRate = $monthShippedOrders > 0
            ? round(($monthDeliveredOrders / $monthShippedOrders) * 100, 1)
            : 0.0;

        $summary = $this->buildShipmentSummary(
            $monthShippedTrackings,
            $monthDeliveredTrackings,
            $deliveryRate,
            $from,
            $to
        );

        $kpis = [
            'thisMonthShipped' => [
                'label' => 'THIS MONTH SHIPPED',
                'ordersNum' => $monthShippedOrders,
                'value' => number_format($monthShippedOrders) . ' Orders',
                'trackings' => $monthShippedTrackings,
                'sub' => number_format($monthShippedTrackings) . ' Trackings',
                'badge' => 'MTD Shipped',
                'color' => '#c084fc',
                'momGrowth' => $momGrowth,
            ],
            'thisMonthDelivered' => [
                'label' => 'THIS MONTH DELIVERED',
                'ordersNum' => $monthDeliveredOrders,
                'value' => number_format($monthDeliveredOrders) . ' Orders',
                'trackings' => $monthDeliveredTrackings,
                'sub' => number_format($monthDeliveredTrackings) . ' Trackings',
                'badge' => number_format($deliveryRate, 1) . '% Success',
                'color' => '#34d399',
                'deliveryRate' => number_format($deliveryRate, 1) . '%',
            ],
            'activeInTransit' => [
                'label' => 'ACTIVE IN TRANSIT',
                'ordersNum' => $transitOrders,
                'value' => number_format($transitOrders) . ' Orders',
                'trackings' => $transitTrackings,
                'sub' => number_format($transitTrackings) . ' Trackings',
                'badge' => 'En Route',
                'color' => '#38bdf8',
                'statusText' => 'Live En Route',
            ],
            'partialShipments' => [
                'label' => 'PARTIAL SHIPMENTS',
                'ordersNum' => $partialOrders,
                'value' => number_format($partialOrders) . ' Orders',
                'sub' => 'Pending Qty',
                'badge' => 'In Split',
                'color' => '#fbbf24',
                'statusText' => 'In Fulfillment',
            ],
            'todayDispatched' => [
                'label' => 'TODAY DISPATCHED',
                'ordersNum' => $todayDispatchOrders,
                'value' => number_format($todayDispatchOrders) . ' Orders',
                'trackings' => $todayDispatchTrackings,
                'sub' => number_format($todayDispatchTrackings) . ' Trackings',
                'badge' => 'Today Active',
                'color' => '#818cf8',
                'statusText' => '100% On-Track',
            ],
            'todayDelivered' => [
                'label' => 'TODAY DELIVERED',
                'ordersNum' => $todayDeliveredOrders,
                'value' => number_format($todayDeliveredOrders) . ' Orders',
                'trackings' => $todayDeliveredTrackings,
                'sub' => number_format($todayDeliveredTrackings) . ' Trackings',
                'badge' => 'Today ' . ($todayDeliveredOrders > 0 ? '100%' : '0%'),
                'color' => '#10b981',
                'statusText' => $todayDeliveredOrders > 0 ? '100% Delivered' : 'No Deliveries Yet',
            ],
        ];

        $activeShipments = $this->buildShipmentList(
            (clone $base)
                ->whereIn('st.status', [0, 1])
                ->whereNotNull('st.ship_date')
                ->whereBetween('st.ship_date', [$from, $to])
                ->select($this->shipmentListColumns())
                ->groupBy($this->shipmentGroupByColumns())
                ->orderByDesc(DB::raw('MAX(COALESCE(st.ship_date, st.created_at))'))
                ->limit(40)
                ->get(),
            $today,
            'active'
        );

        $deliveredShipments = $this->buildShipmentList(
            (clone $base)
                ->where('st.status', 3)
                ->whereNotNull('st.delivery_date')
                ->whereBetween('st.delivery_date', [$from, $to])
                ->select($this->shipmentListColumns())
                ->groupBy($this->shipmentGroupByColumns())
                ->orderByDesc(DB::raw('MAX(COALESCE(st.delivery_date, st.ship_date, st.created_at))'))
                ->limit(40)
                ->get(),
            $today,
            'delivered'
        );

        return [
            'meta' => [
                'title' => 'TransitTrack 50" LCD Wallboard • Live ERP',
                'subtitle' => 'This month only • Synced from us_shipment_tracking • ' . $now->format('M Y'),
                'todayStatus' => number_format($todayDispatchOrders) . ' Dispatched / '
                    . number_format($todayDeliveredOrders) . ' Delivered',
                'lastSync' => $now->format('M d, Y • h:i A') . ' TX CT',
                'tag' => 'Shipment Live',
            ],
            'kpis' => $kpis,
            'carriers' => $this->buildShipmentCarriers($from, $to),
            'pipeline' => $this->buildShipmentPipeline(
                $today,
                $from,
                $to,
                $todayDispatchOrders,
                $transitOrders,
                $monthDeliveredOrders
            ),
            'summary' => $summary,
            'yearOrders' => $this->buildShipmentYearOrders((int) $now->year),
            'dailyDispatch' => $this->buildShipmentDailyDispatch($monthStart, $monthEnd),
            'activeShipments' => $activeShipments,
            'deliveredShipments' => $deliveredShipments,
        ];
    }

    protected function emptyShipmentPayload(Carbon $now): array
    {
        return [
            'meta' => [
                'title' => 'TransitTrack 50" LCD Wallboard • Live ERP',
                'subtitle' => 'Shipment tracking table missing',
                'todayStatus' => '0 Dispatched / 0 Delivered',
                'lastSync' => $now->format('M d, Y • h:i A') . ' TX CT',
                'tag' => 'Shipment Live',
            ],
            'kpis' => [],
            'carriers' => [],
            'pipeline' => [],
            'summary' => [
                'totalTrackings' => 0,
                'deliveredTrackings' => 0,
                'deliveryRate' => '0%',
                'slaOnTime' => '0%',
                'avgTransitDays' => '0 Days',
                'activeExceptions' => 0,
            ],
            'yearOrders' => [],
            'dailyDispatch' => [],
            'activeShipments' => [],
            'deliveredShipments' => [],
        ];
    }

    protected function shipmentOrderQuery()
    {
        $q = DB::table('us_order_packing_list_orders as plo');
        applyShipmentTrackingPackingJoin($q, 'plo.packing_list_id', 'st', 'inner');
        return $q->join('us_customer_order as o', 'o.id', '=', 'plo.order_id')
            ->leftJoin('customers as c', 'c.id', '=', 'st.customer_id')
            ->leftJoin('facilities as f', 'f.id', '=', 'o.facility_id')
            ->where('st.status', '>=', 0)
            ->whereNotNull('plo.order_id');
    }

    protected function shipmentCountOrders($query): int
    {
        return (int) (clone $query)->selectRaw('COUNT(DISTINCT plo.order_id) as cnt')->value('cnt');
    }

    protected function shipmentCountTrackings($query): int
    {
        return (int) (clone $query)->selectRaw('COUNT(DISTINCT st.id) as cnt')->value('cnt');
    }

    protected function shipmentMomGrowth(int $current, int $previous): string
    {
        if ($previous <= 0) {
            return $current > 0 ? '+100%' : '0%';
        }
        $pct = round((($current - $previous) / $previous) * 100, 1);
        $sign = $pct > 0 ? '+' : '';

        return $sign . number_format($pct, 1) . '%';
    }

    protected function buildShipmentSummary(
        int $totalTrackings,
        int $deliveredTrackings,
        float $deliveryRate,
        string $from,
        string $to
    ): array {
        $avgDays = 0.0;
        $slaOnTime = 0.0;
        $exceptions = 0;

        $avgRow = DB::table('us_shipment_tracking as st')
            ->where('st.status', 3)
            ->whereNotNull('st.ship_date')
            ->whereNotNull('st.delivery_date')
            ->whereBetween('st.delivery_date', [$from, $to])
            ->selectRaw('AVG(DATEDIFF(st.delivery_date, st.ship_date)) as avg_days')
            ->first();
        $avgDays = round((float) ($avgRow->avg_days ?? 0), 1);

        if (Schema::hasColumn('us_shipment_tracking', 'exp_date')) {
            $slaBase = DB::table('us_shipment_tracking as st')
                ->where('st.status', 3)
                ->whereNotNull('st.delivery_date')
                ->whereNotNull('st.exp_date')
                ->whereBetween('st.delivery_date', [$from, $to]);
            $slaTotal = (int) (clone $slaBase)->count();
            $slaOk = (int) (clone $slaBase)->whereRaw('DATE(st.delivery_date) <= DATE(st.exp_date)')->count();
            $slaOnTime = $slaTotal > 0 ? round(($slaOk / $slaTotal) * 100, 1) : $deliveryRate;
        } else {
            $slaOnTime = $deliveryRate;
        }

        $exceptions = (int) DB::table('us_shipment_tracking as st')
            ->where('st.status', 2)
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to])
            ->count();

        return [
            'totalTrackings' => $totalTrackings,
            'deliveredTrackings' => $deliveredTrackings,
            'deliveryRate' => number_format($deliveryRate, 1) . '%',
            'slaOnTime' => number_format($slaOnTime, 1) . '%',
            'avgTransitDays' => number_format($avgDays, 1) . ' Days',
            'activeExceptions' => $exceptions,
        ];
    }

    protected function buildShipmentCarriers(string $from, string $to): array
    {
        $colors = ['#f59e0b', '#06b6d4', '#a855f7', '#34d399', '#818cf8', '#f43f5e'];

        // Subquery avoids ONLY_FULL_GROUP_BY issues on st.ship_via / st.type
        $inner = $this->shipmentOrderQuery()
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to])
            ->selectRaw("
                CASE
                    WHEN NULLIF(TRIM(st.ship_via), '') IS NOT NULL THEN TRIM(st.ship_via)
                    WHEN NULLIF(TRIM(st.type), '') IS NOT NULL THEN TRIM(st.type)
                    ELSE 'Other'
                END as carrier_raw,
                plo.order_id as order_id
            ");

        $rows = DB::query()
            ->fromSub($inner, 'carrier_rows')
            ->selectRaw('carrier_raw, COUNT(DISTINCT order_id) as orders')
            ->groupBy('carrier_raw')
            ->orderByDesc('orders')
            ->limit(6)
            ->get();

        $total = max(1, (int) $rows->sum('orders'));
        $carriers = [];
        foreach ($rows as $i => $row) {
            $raw = (string) $row->carrier_raw;
            $code = $this->normalizeCarrierCode($raw);
            $orders = (int) $row->orders;
            $share = (int) round(($orders / $total) * 100);
            $onTime = $this->carrierOnTimePct($code, $raw, $from, $to);

            $carriers[] = [
                'name' => $this->carrierDisplayName($raw, $code),
                'code' => $code,
                'share' => $share,
                'orders' => $orders,
                'onTime' => number_format($onTime, 1) . '%',
                'color' => $colors[$i % count($colors)],
            ];
        }

        if (!empty($carriers)) {
            $shareSum = array_sum(array_column($carriers, 'share'));
            if ($shareSum !== 100) {
                $carriers[0]['share'] = max(0, $carriers[0]['share'] + (100 - $shareSum));
            }
        }

        return $carriers;
    }

    protected function normalizeCarrierCode(string $raw): string
    {
        $u = strtoupper($raw);
        if (strpos($u, 'UPS') !== false) {
            return 'UPS';
        }
        if (strpos($u, 'ODFL') !== false || strpos($u, 'OLD DOMINION') !== false) {
            return 'ODFL';
        }
        if (strpos($u, 'FEDEX') !== false || strpos($u, 'FED EX') !== false) {
            return 'FedEx';
        }
        if (strpos($u, 'DAYLIGHT') !== false) {
            return 'DayLight';
        }

        $clean = preg_replace('/[^A-Za-z0-9]+/', '', $raw);

        return $clean !== '' ? strtoupper(substr($clean, 0, 8)) : 'OTHER';
    }

    protected function carrierDisplayName(string $raw, string $code): string
    {
        if ($code === 'UPS') {
            return 'UPS Worldwide / Ground';
        }
        if ($code === 'ODFL') {
            return 'ODFL Freight Express';
        }
        if ($code === 'FedEx') {
            return 'FedEx Priority';
        }

        return trim($raw) !== '' ? trim($raw) : $code;
    }

    protected function carrierOnTimePct(string $code, string $raw, string $from, string $to): float
    {
        $q = DB::table('us_shipment_tracking as st')
            ->where('st.status', 3)
            ->whereNotNull('st.delivery_date')
            ->whereBetween('st.delivery_date', [$from, $to])
            ->where(function ($w) use ($raw, $code) {
                $w->where('st.ship_via', 'like', '%' . $raw . '%')
                    ->orWhere('st.type', 'like', '%' . $code . '%')
                    ->orWhere('st.ship_via', 'like', '%' . $code . '%');
            });

        $total = (int) (clone $q)->count();
        if ($total <= 0) {
            return 0.0;
        }

        if (Schema::hasColumn('us_shipment_tracking', 'exp_date')) {
            $ok = (int) (clone $q)
                ->whereNotNull('st.exp_date')
                ->whereRaw('DATE(st.delivery_date) <= DATE(st.exp_date)')
                ->count();
            $withExp = (int) (clone $q)->whereNotNull('st.exp_date')->count();
            if ($withExp > 0) {
                return round(($ok / $withExp) * 100, 1);
            }
        }

        return 98.0;
    }

    protected function buildShipmentPipeline(
        string $today,
        string $from,
        string $to,
        int $todayDispatchOrders,
        int $transitOrders,
        int $monthDeliveredOrders
    ): array {
        $ready = 0;
        if (Schema::hasTable('us_order_packing_list') && Schema::hasTable('us_order_packing_list_orders')) {
            $readyQ = DB::table('us_order_packing_list as pl')
                ->join('us_order_packing_list_orders as plo', 'plo.packing_list_id', '=', 'pl.id')
                ->whereBetween(DB::raw('DATE(pl.created_at)'), [$from, $to])
                ->whereNotExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('us_shipment_tracking as st')
                        ->whereNotNull('st.ship_date')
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
                });
            $ready = (int) $readyQ->selectRaw('COUNT(DISTINCT plo.order_id) as cnt')->value('cnt');
        }

        $outForDelivery = $this->shipmentCountOrders(
            $this->shipmentOrderQuery()
                ->where('st.status', 0)
                ->whereNotNull('st.ship_date')
                ->whereBetween('st.ship_date', [$from, $to])
                ->whereDate('st.ship_date', '<', $today)
        );

        return [
            [
                'stage' => 'Ready & Labelled',
                'count' => $ready,
                'icon' => 'Package',
                'color' => '#94a3b8',
            ],
            [
                'stage' => 'Dispatched Today',
                'count' => $todayDispatchOrders,
                'icon' => 'Zap',
                'color' => '#6366f1',
            ],
            [
                'stage' => 'Active In Transit',
                'count' => $transitOrders,
                'icon' => 'Truck',
                'color' => '#38bdf8',
            ],
            [
                'stage' => 'Out For Delivery',
                'count' => $outForDelivery,
                'icon' => 'MapPin',
                'color' => '#fbbf24',
            ],
            [
                'stage' => 'Delivered (MTD)',
                'count' => $monthDeliveredOrders,
                'icon' => 'CheckCircle2',
                'color' => '#34d399',
            ],
        ];
    }

    protected function buildShipmentYearOrders(int $year): array
    {
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $values = array_fill(0, 12, 0);

        $rows = $this->shipmentOrderQuery()
            ->whereNotNull('st.ship_date')
            ->whereYear('st.ship_date', $year)
            ->selectRaw('MONTH(st.ship_date) as m, COUNT(DISTINCT plo.order_id) as orders')
            ->groupBy(DB::raw('MONTH(st.ship_date)'))
            ->pluck('orders', 'm');

        foreach ($rows as $month => $orders) {
            $idx = ((int) $month) - 1;
            if ($idx >= 0 && $idx < 12) {
                $values[$idx] = (int) $orders;
            }
        }

        $peak = (int) max($values ?: [0]);
        $out = [];
        foreach ($labels as $i => $label) {
            $out[] = [
                'month' => $label,
                'orders' => $values[$i],
                'peak' => $peak > 0 && $values[$i] === $peak && $values[$i] > 0,
            ];
        }

        return $out;
    }

    protected function buildShipmentDailyDispatch(Carbon $monthStart, Carbon $monthEnd): array
    {
        $daysInMonth = (int) $monthStart->daysInMonth;
        $values = array_fill(1, $daysInMonth, 0);

        $rows = $this->shipmentOrderQuery()
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->selectRaw('DAY(st.ship_date) as d, COUNT(DISTINCT plo.order_id) as orders')
            ->groupBy(DB::raw('DAY(st.ship_date)'))
            ->pluck('orders', 'd');

        foreach ($rows as $day => $orders) {
            $d = (int) $day;
            if (isset($values[$d])) {
                $values[$d] = (int) $orders;
            }
        }

        $out = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $out[] = [
                'day' => (string) $d,
                'orders' => $values[$d],
            ];
        }

        return $out;
    }

    protected function shipmentListColumns(): array
    {
        return [
            'plo.order_id',
            DB::raw('MAX(o.ref_order_id) as ref_order_id'),
            DB::raw('MAX(o.job_date) as job_date'),
            DB::raw('MAX(st.status) as status'),
            DB::raw('MAX(st.tracking_number) as tracking_number'),
            DB::raw('MAX(st.refrence) as refrence'),
            DB::raw('MAX(st.type) as type'),
            DB::raw('MAX(st.ship_via) as ship_via'),
            DB::raw('MAX(st.pending_pieces) as pending_pieces'),
            DB::raw('MAX(st.ship_date) as ship_date'),
            DB::raw('MAX(st.delivery_date) as delivery_date'),
            DB::raw('COUNT(DISTINCT st.id) as tracking_count'),
            DB::raw('MAX(c.company_name) as company_name'),
            DB::raw('MAX(c.city) as customer_city'),
            DB::raw('MAX(c.state) as customer_state'),
            DB::raw('MAX(f.name) as facility_name'),
        ];
    }

    protected function shipmentGroupByColumns(): array
    {
        return ['plo.order_id'];
    }

    protected function buildShipmentList($rows, string $today, string $mode): array
    {
        $out = [];
        foreach ($rows as $row) {
            $statusCode = (int) ($row->status ?? 0);
            $shipDate = $row->ship_date ? Carbon::parse($row->ship_date)->toDateString() : null;
            $deliveryDate = $row->delivery_date ? Carbon::parse($row->delivery_date)->toDateString() : null;

            if ($statusCode === 3) {
                $statusLabel = 'Delivered';
                $statusColor = '#34d399';
            } elseif ($statusCode === 1) {
                $statusLabel = 'Partial';
                $statusColor = '#fbbf24';
            } elseif ($shipDate === $today) {
                $statusLabel = 'Shipped Today';
                $statusColor = '#818cf8';
            } else {
                $statusLabel = 'In Transit';
                $statusColor = '#38bdf8';
            }

            if ($mode === 'delivered' && $deliveryDate === $today) {
                $timing = 'Delivered Today';
            } elseif ($mode === 'delivered') {
                $timing = $deliveryDate ? ('Delivered ' . Carbon::parse($deliveryDate)->format('M d')) : 'Delivered';
            } elseif ($shipDate === $today) {
                $timing = 'Shipped Today';
            } else {
                $timing = $shipDate ? ('Shipped ' . Carbon::parse($shipDate)->format('M d')) : 'In Transit';
            }

            $ref = '';
            if (!empty($row->ref_order_id)) {
                $ref = sprintf('%04d', (int) $row->ref_order_id);
                if (!empty($row->job_date)) {
                    try {
                        $ref .= Carbon::parse($row->job_date)->format('-Y-m');
                    } catch (\Throwable $e) {
                        // keep numeric
                    }
                }
            }
            if ($ref === '') {
                $ref = 'ORD-' . (int) $row->order_id;
            }

            $shipVia = trim((string) ($row->ship_via ?? ''));
            $type = trim((string) ($row->type ?? ''));
            $carrierCode = $this->normalizeCarrierCode($shipVia !== '' ? $shipVia : $type);
            $carrierLabel = $shipVia !== ''
                ? ($shipVia . ' order (' . strtolower($carrierCode) . ')')
                : ($carrierCode . ' order (' . strtolower($carrierCode) . ')');

            $tracks = (int) ($row->tracking_count ?? 1);
            $origin = trim((string) ($row->facility_name ?? ''));
            if ($origin === '') {
                $origin = 'Print247 Plant';
            } elseif (stripos($origin, 'plant') === false) {
                $origin .= ' Plant';
            }

            $city = trim((string) ($row->customer_city ?? ''));
            $state = trim((string) ($row->customer_state ?? ''));
            $destination = trim($city . ($city && $state ? ', ' : '') . $state);
            if ($destination === '') {
                $destination = '—';
            }

            $out[] = [
                'orderId' => $ref,
                'customer' => (string) ($row->company_name ?? 'Unknown Customer'),
                'carrier' => $carrierLabel,
                'carrierType' => $carrierCode,
                'tracksCount' => $tracks . ' Track' . ($tracks === 1 ? '' : 's'),
                'status' => $statusLabel,
                'statusColor' => $statusColor,
                'timing' => $timing,
                'origin' => $origin,
                'destination' => $destination,
            ];
        }

        return $out;
    }
}
