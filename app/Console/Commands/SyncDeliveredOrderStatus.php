<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncDeliveredOrderStatus extends Command
{
    protected $signature = 'command:sync-delivered-order-status {--limit=500}';

    protected $description = 'Mark complete orders (new_status 3) as delivered or partially delivered from shipment tracking';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $updated = 0;

        $updated += $this->syncFromCustomerPickup($limit);

        $updated += $this->syncFromPivot(
            'us_order_packing_list_orders',
            'order_id',
            'packing_list_id',
            $limit
        );

        $updated += $this->syncFromPivot(
            'us_customer_order_packing_lists',
            'us_customer_order_id',
            'packing_list_id',
            $limit
        );

        $updated += $this->syncFromPackingListJson($limit);

        $this->info("Updated {$updated} orders (delivered / partial).");

        return 0;
    }

    private function syncFromCustomerPickup(int $limit): int
    {
        if (!Schema::hasTable('us_order_packing_lists')) {
            return 0;
        }

        $packingLists = DB::table('us_order_packing_lists')
            ->whereIn('customer_pickup', [1, 2])
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get(['id', 'order_id', 'manual_delivery_date', 'updated_at', 'created_at']);

        $updated = 0;
        foreach ($packingLists as $packingList) {
            $orderIds = $this->parseOrderIds($packingList->order_id);
            if (Schema::hasTable('us_order_packing_list_orders')) {
                $orderIds = array_merge(
                    $orderIds,
                    DB::table('us_order_packing_list_orders')
                        ->where('packing_list_id', $packingList->id)
                        ->pluck('order_id')
                        ->map(function ($id) {
                            return (int) $id;
                        })
                        ->all()
                );
            }
            $orderIds = array_values(array_unique(array_filter($orderIds)));
            if (empty($orderIds)) {
                continue;
            }

            $deliveryDate = $packingList->manual_delivery_date
                ?: Carbon::parse($packingList->updated_at ?: $packingList->created_at)->toDateString();

            $updated += DB::table('us_customer_order')
                ->whereIn('id', $orderIds)
                ->where('new_status', 3)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereNull('is_delivered')->orWhere('is_delivered', '!=', 1);
                })
                ->update([
                    'is_delivered' => 1,
                    'ship_status' => 2,
                    'delivery_date' => $deliveryDate,
                ]);
        }

        return $updated;
    }

    private function syncFromPivot(string $table, string $orderColumn, string $packingColumn, int $limit): int
    {
        if (!Schema::hasTable($table) || !Schema::hasTable('us_shipment_tracking')) {
            return 0;
        }

        $rows = DB::table($table . ' as plo')
            ->join('us_customer_order as o', 'o.id', '=', 'plo.' . $orderColumn);
        applyShipmentTrackingPackingJoin($rows, 'plo.' . $packingColumn, 'st', 'left');
        $rows = $rows
            ->where('o.new_status', 3)
            ->whereNull('o.deleted_at')
            ->where(function ($q) {
                $q->whereNull('o.is_delivered')->orWhere('o.is_delivered', '!=', 1);
            })
            ->select(
                'o.id',
                DB::raw('COUNT(DISTINCT plo.' . $packingColumn . ') as packing_count'),
                DB::raw('COUNT(DISTINCT CASE WHEN st.id IS NOT NULL AND st.status = 3 THEN plo.' . $packingColumn . ' END) as delivered_count'),
                DB::raw('MAX(CASE WHEN st.status = 3 THEN st.delivery_date END) as delivery_date')
            )
            ->groupBy('o.id')
            ->havingRaw('COUNT(DISTINCT CASE WHEN st.id IS NOT NULL AND st.status = 3 THEN plo.' . $packingColumn . ' END) > 0')
            ->limit($limit)
            ->get();

        return $this->applyUpdates($rows);
    }

    private function syncFromPackingListJson(int $limit): int
    {
        if (!Schema::hasTable('us_order_packing_lists') || !Schema::hasTable('us_shipment_tracking')) {
            return 0;
        }

        $rows = DB::table('us_order_packing_lists as pl');
        applyShipmentTrackingPackingJoin($rows, 'pl.id', 'st', 'inner');
        $rows = $rows
            ->where('st.status', 3)
            ->where('st.updated_at', '>=', Carbon::now()->subMonths(6))
            ->select('pl.id', 'pl.order_id', DB::raw('MAX(st.delivery_date) as delivery_date'))
            ->groupBy('pl.id', 'pl.order_id')
            ->limit($limit)
            ->get();

        $byOrder = [];
        $packingCounts = [];
        foreach ($rows as $row) {
            foreach ($this->parseOrderIds($row->order_id) as $orderId) {
                if (!isset($byOrder[$orderId])) {
                    $byOrder[$orderId] = [
                        'id' => $orderId,
                        'delivered_count' => 0,
                        'delivery_date' => $row->delivery_date,
                    ];
                }
                $byOrder[$orderId]['delivered_count']++;
                if ($row->delivery_date && (!$byOrder[$orderId]['delivery_date'] || $row->delivery_date > $byOrder[$orderId]['delivery_date'])) {
                    $byOrder[$orderId]['delivery_date'] = $row->delivery_date;
                }
            }
        }

        foreach (array_keys($byOrder) as $orderId) {
            $packingCounts[$orderId] = DB::table('us_order_packing_lists')
                ->where('order_id', 'like', '%' . $orderId . '%')
                ->count();
        }

        $mapped = collect($byOrder)->map(function ($row) use ($packingCounts) {
            return (object) [
                'id' => $row['id'],
                'packing_count' => max(1, $packingCounts[$row['id']] ?? 1),
                'delivered_count' => $row['delivered_count'],
                'delivery_date' => $row['delivery_date'],
            ];
        })->values();

        return $this->applyUpdates($mapped);
    }

    private function applyUpdates($rows): int
    {
        $updated = 0;
        foreach ($rows as $row) {
            $isFull = (int) $row->delivered_count >= (int) $row->packing_count && (int) $row->packing_count > 0;
            if ($isFull) {
                $payload = ['is_delivered' => 1, 'ship_status' => 2];
            } else {
                $payload = ['ship_status' => 1];
            }

            $query = DB::table('us_customer_order')
                ->where('id', $row->id)
                ->where('new_status', 3)
                ->whereNull('deleted_at');

            if ($isFull) {
                $query->where(function ($q) {
                    $q->whereNull('is_delivered')->orWhere('is_delivered', '!=', 1);
                });
            } else {
                $query->where(function ($q) {
                    $q->whereNull('is_delivered')->orWhere('is_delivered', '!=', 1);
                })->where(function ($q) {
                    $q->whereNull('ship_status')->orWhere('ship_status', '!=', 1);
                });
            }

            $updated += $query->update($payload);
        }

        return $updated;
    }

    private function parseOrderIds($raw): array
    {
        if (is_array($raw)) {
            return array_map('intval', $raw);
        }
        if ($raw === null || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_map('intval', $decoded);
        }
        if (is_numeric($raw)) {
            return [(int) $raw];
        }

        return array_values(array_filter(array_map('intval', explode(',', (string) $raw))));
    }
}
