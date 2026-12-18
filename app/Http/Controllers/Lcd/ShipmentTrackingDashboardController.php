<?php

namespace App\Http\Controllers\Lcd;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ShipmentTrackingDashboardController extends Controller
{
    /** us_shipment_tracking.status values */
    private const STATUS_TRANSIT = 0;
    private const STATUS_PARTIAL = 1;
    private const STATUS_DISPUTE = 2;
    private const STATUS_DELIVERED = 3;

    /** Business / wall-display timezone (Texas Central). */
    private const TZ = 'America/Chicago';

    public function index(Request $request)
    {
        return response()
            ->view('vendor.voyager.lcd.shipment', [
                'dataUrl' => route('shipment-tracking-dashboard.data'),
                'marqueeUrls' => $this->marqueeUrls(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function data(Request $request)
    {
        $now = Carbon::now(self::TZ);
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $today = $now->toDateString();
        $from = $monthStart->toDateString();
        $to = $monthEnd->toDateString();

        if (!Schema::hasTable('us_shipment_tracking')) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment tracking table missing',
                'generated_at' => $now->toDateTimeString(),
            ], 500);
        }

        $base = $this->orderQuery();

        // KPIs = distinct order counts (not tracking rows), this month only
        $monthShipped = (clone $base)
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to]);

        $monthDelivered = (clone $base)
            ->where('st.status', self::STATUS_DELIVERED)
            ->whereNotNull('st.delivery_date')
            ->whereBetween('st.delivery_date', [$from, $to]);

        $inTransit = (clone $base)
            ->where('st.status', self::STATUS_TRANSIT)
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to]);

        $partial = (clone $base)
            ->where('st.status', self::STATUS_PARTIAL)
            ->whereNotNull('st.ship_date')
            ->whereBetween('st.ship_date', [$from, $to]);

        $todayDispatch = (clone $base)
            ->whereNotNull('st.ship_date')
            ->whereDate('st.ship_date', $today);

        $todayDelivered = (clone $base)
            ->where('st.status', self::STATUS_DELIVERED)
            ->whereNotNull('st.delivery_date')
            ->whereDate('st.delivery_date', $today);

        $kpis = [
            'month_shipped_orders' => $this->countOrders($monthShipped),
            'month_shipped_units' => $this->countTrackings($monthShipped),
            'month_delivered_orders' => $this->countOrders($monthDelivered),
            'month_delivered_units' => $this->countTrackings($monthDelivered),
            'transit_orders' => $this->countOrders($inTransit),
            'transit_units' => $this->countTrackings($inTransit),
            'partial_orders' => $this->countOrders($partial),
            'today_dispatch_orders' => $this->countOrders($todayDispatch),
            'today_dispatch_units' => $this->countTrackings($todayDispatch),
            'today_delivered_orders' => $this->countOrders($todayDelivered),
            'today_delivered_units' => $this->countTrackings($todayDelivered),
            'period_label' => $monthStart->format('M Y'),
        ];

        $shipped = $this->buildOrderList(
            (clone $base)
                ->whereIn('st.status', [self::STATUS_TRANSIT, self::STATUS_PARTIAL])
                ->whereNotNull('st.ship_date')
                ->whereBetween('st.ship_date', [$from, $to])
                ->select($this->orderListColumns())
                ->groupBy($this->orderGroupByColumns())
                ->orderByDesc(DB::raw('MAX(COALESCE(st.ship_date, st.created_at))'))
                ->limit(60)
                ->get(),
            $today,
            'shipped'
        );

        $delivered = $this->buildOrderList(
            (clone $base)
                ->where('st.status', self::STATUS_DELIVERED)
                ->whereNotNull('st.delivery_date')
                ->whereBetween('st.delivery_date', [$from, $to])
                ->select($this->orderListColumns())
                ->groupBy($this->orderGroupByColumns())
                ->orderByDesc(DB::raw('MAX(COALESCE(st.delivery_date, st.ship_date, st.created_at))'))
                ->limit(60)
                ->get(),
            $today,
            'delivered'
        );

        $yearTrend = $this->yearlyMonthlyOrderCount((int) $now->year);
        $dispatchTrend = $this->dailyOrderCountThisMonth($monthStart, $monthEnd, 'ship_date');

        $latestTx = '';
        $latest = $shipped[0] ?? $delivered[0] ?? null;
        if ($latest) {
            $latestTx = '#' . $latest['id'] . ' • ' . $latest['customer']
                . ' · ' . $latest['item']
                . ' (' . $latest['status'] . ')';
        }

        return response()->json([
            'success' => true,
            'generated_at' => $now->toDateTimeString(),
            'timezone' => self::TZ,
            'timezone_label' => 'Texas CT',
            'period' => 'this_month',
            'period_label' => $monthStart->format('M Y'),
            'kpis' => $kpis,
            'year_trend' => $yearTrend,
            'dispatch_trend' => $dispatchTrend,
            'shipped' => $shipped,
            'delivered' => $delivered,
            'latest_tx' => $latestTx,
        ]);
    }

    protected function countOrders($query): int
    {
        return (int) (clone $query)->selectRaw('COUNT(DISTINCT plo.order_id) as cnt')->value('cnt');
    }

    /** Secondary metric: distinct tracking rows linked to those orders. */
    protected function countTrackings($query): int
    {
        return (int) (clone $query)->selectRaw('COUNT(DISTINCT st.id) as cnt')->value('cnt');
    }

    /**
     * Year chart: distinct orders dispatched each calendar month.
     *
     * @return array{labels: string[], values: int[], peak: int, year: int}
     */
    protected function yearlyMonthlyOrderCount(int $year): array
    {
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $values = array_fill(0, 12, 0);

        $rows = $this->orderQuery()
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

        return [
            'labels' => $labels,
            'values' => $values,
            'peak' => (int) max($values ?: [0]),
            'year' => $year,
        ];
    }

    /**
     * Daily distinct order dispatches for the current month.
     *
     * @return array{labels: string[], values: int[], peak: int, month_label: string}
     */
    protected function dailyOrderCountThisMonth(Carbon $monthStart, Carbon $monthEnd, string $column): array
    {
        $daysInMonth = (int) $monthStart->daysInMonth;
        $labels = [];
        $values = array_fill(0, $daysInMonth, 0);
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $labels[] = (string) $d;
        }

        $rows = $this->orderQuery()
            ->whereNotNull('st.' . $column)
            ->whereBetween('st.' . $column, [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->selectRaw('DAY(st.' . $column . ') as d, COUNT(DISTINCT plo.order_id) as orders')
            ->groupBy(DB::raw('DAY(st.' . $column . ')'))
            ->pluck('orders', 'd');

        foreach ($rows as $day => $orders) {
            $idx = ((int) $day) - 1;
            if ($idx >= 0 && $idx < $daysInMonth) {
                $values[$idx] = (int) $orders;
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'peak' => (int) max($values ?: [0]),
            'month_label' => $monthStart->format('M Y'),
        ];
    }

    protected function orderListColumns(): array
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
        ];
    }

    protected function orderGroupByColumns(): array
    {
        return ['plo.order_id'];
    }

    /**
     * Tracking → packing list → distinct orders.
     */
    protected function orderQuery()
    {
        $q = DB::table('us_order_packing_list_orders as plo');
        applyShipmentTrackingPackingJoin($q, 'plo.packing_list_id', 'st', 'inner');
        $q->join('us_customer_order as o', 'o.id', '=', 'plo.order_id')
            ->leftJoin('customers as c', 'c.id', '=', 'st.customer_id')
            ->where('st.status', '>=', 0)
            ->whereNotNull('plo.order_id');

        if (Schema::hasColumn('customers', 'company_id') && function_exists('getCompanyIdForAccountantRole')) {
            try {
                $companyIds = getCompanyIdForAccountantRole();
                if (is_array($companyIds) && count($companyIds)) {
                    $q->where(function ($w) use ($companyIds) {
                        $w->whereIn('c.company_id', $companyIds)
                            ->orWhereNull('st.customer_id');
                    });
                }
            } catch (\Throwable $e) {
                // Wall display: ignore company filter failures
            }
        }

        return $q;
    }

    protected function buildOrderList($rows, string $today, string $mode): array
    {
        $out = [];
        foreach ($rows as $row) {
            $statusCode = (int) ($row->status ?? 0);
            $shipDate = $row->ship_date ? Carbon::parse($row->ship_date)->toDateString() : null;
            $deliveryDate = $row->delivery_date ? Carbon::parse($row->delivery_date)->toDateString() : null;

            if ($statusCode === self::STATUS_DELIVERED) {
                $statusLabel = 'Delivered';
            } elseif ($statusCode === self::STATUS_PARTIAL) {
                $statusLabel = 'Partial';
            } elseif ($shipDate === $today) {
                $statusLabel = 'Shipped Today';
            } else {
                $statusLabel = 'In Transit';
            }

            $type = ($statusCode === self::STATUS_PARTIAL || (int) ($row->pending_pieces ?? 0) > 0)
                ? 'Partial'
                : 'Complete';

            $ref = '';
            if (!empty($row->ref_order_id)) {
                $ref = sprintf('%04d', (int) $row->ref_order_id);
                if (!empty($row->job_date)) {
                    try {
                        $ref .= Carbon::parse($row->job_date)->format('-Y-m');
                    } catch (\Throwable $e) {
                        // keep numeric ref only
                    }
                }
            }
            if ($ref === '') {
                $ref = 'ORD-' . (int) $row->order_id;
            }

            $item = trim((string) ($row->refrence ?? ''));
            if ($item === '') {
                $item = strtoupper((string) ($row->type ?? 'Shipment')) . ' order';
            }

            $courier = trim((string) ($row->ship_via ?? ''));
            if ($courier === '') {
                $courier = strtoupper((string) ($row->type ?? 'Courier'));
            }

            $out[] = [
                'id' => $ref,
                'db_id' => (int) $row->order_id,
                'customer' => (string) ($row->company_name ?? 'Unknown Customer'),
                'item' => $item,
                'qty' => (int) ($row->tracking_count ?? 1),
                'type' => $type,
                'date' => $mode === 'delivered'
                    ? ($deliveryDate ?: ($shipDate ?: ''))
                    : ($shipDate ?: ''),
                'courier' => $courier,
                'status' => $statusLabel,
                'status_code' => $statusCode,
            ];
        }

        return $out;
    }

    protected function marqueeUrls(): array
    {
        return [
            route('facility-wise-orders.lcd'),
            route('sales-dashboard'),
            route('shipment-tracking-dashboard'),
        ];
    }
}
