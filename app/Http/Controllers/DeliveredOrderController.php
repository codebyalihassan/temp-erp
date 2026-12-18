<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrder;
use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;

class DeliveredOrderController extends Controller
{
    public function index()
    {
        $this->ensureMenuItem();

        $tabs = [
            'packing_list_pending' => 'Packing List Pending',
            'produced_no_shipment' => 'Produced – No Shipment',
            'not_delivered' => 'Not Delivered',
            'partial' => 'Partial',
            'delivered' => 'Delivered',
        ];

        return view('vendor.voyager.delivered-orders.browse', compact('tabs'));
    }

    public function getTableData(Request $request)
    {
        $tab = $request->tab ?? 'packing_list_pending';
        $dateFilters = dateFilters();
        $customer_filter = $request->customer_filter ?? '';
        $date = $request->date_filter ?? array_key_first($dateFilters);

        $query = UsCustomerOrder::query()->where('new_status', 3);

        if ($customer_filter && $customer_filter != 'all' && $customer_filter != '') {
            $query->where('customer_id', $customer_filter);
        }

        if (array_key_exists($date, $dateFilters)) {
            $query->whereBetween('job_date', $dateFilters[$date]);
        }

        $tabCounts = [
            'packing_list_pending' => $this->applyTabFilter(clone $query, 'packing_list_pending')->count(),
            'produced_no_shipment' => $this->applyTabFilter(clone $query, 'produced_no_shipment')->count(),
            'not_delivered' => $this->applyTabFilter(clone $query, 'not_delivered')->count(),
            'partial' => $this->applyTabFilter(clone $query, 'partial')->count(),
            'delivered' => $this->applyTabFilter(clone $query, 'delivered')->count(),
        ];

        $this->applyTabFilter($query, $tab);

        $totalRecords = (clone $query)->count();
        $filteredRecords = $totalRecords;

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($request->filled('search.value')) {
            $searchValue = $request->input('search.value');
            $query->where(function ($q) use ($searchValue) {
                $q->where('ref_order_id', 'like', '%' . $searchValue . '%')
                    ->orWhereHas('customer', function ($customerQuery) use ($searchValue) {
                        $customerQuery->where('company_name', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('order_takingDetail', function ($detailQuery) use ($searchValue) {
                        $detailQuery->where('job_name', 'like', '%' . $searchValue . '%');
                    });
            });
            $filteredRecords = (clone $query)->count();
        }

        $orders = $query->with([
                'customer:id,company_name',
                'sale_represent',
                'order_takingDetail:id,us_customer_order_id,job_name',
            ])
            ->orderBy('id', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        $packingListsByOrder = $this->packingListsByOrder($orders->pluck('id')->all());
        $trackingsByPackingId = $this->trackingsByPackingId(
            $packingListsByOrder->flatMap(function ($lists) {
                return $lists->pluck('id');
            })->unique()->filter()->values()->all()
        );

        $data = [];
        foreach ($orders as $order) {
            $isDelivered = (int) $order->is_delivered === 1;
            $isProdNotShip = (int) ($order->production_not_ship ?? 0) === 1;
            $isPartial = !$isDelivered && !$isProdNotShip
                && ((int) $order->ship_status === 1 || $tab === 'partial');
            $orderPackingLists = $packingListsByOrder->get((string) $order->id, collect());
            if ($isProdNotShip) {
                $statusHtml = '<span class="label" style="background:#7c2d12;">Produced – No Shipment</span>';
            } elseif ($isDelivered) {
                $statusHtml = '<span class="label label-success">Delivered</span>';
            } elseif ($isPartial) {
                $statusHtml = '<span class="label label-info">Partially Delivered</span>';
            } elseif ($tab === 'packing_list_pending') {
                $statusHtml = '<span class="label label-danger">Packing List Pending</span>';
            } else {
                $statusHtml = '<span class="label label-warning">Not Delivered</span>';
            }
            $shipDateHtml = $isProdNotShip
                ? $this->formatProductionNotShipDate($order)
                : $this->formatShipDate($orderPackingLists, $trackingsByPackingId);
            $data[] = [
                'representative' => getUserProfileIcon($order->sale_represent) ?? 'N/A',
                'ref_order_id' => $order->order_ref,
                'packing_list_no' => $this->formatPackingListNos($orderPackingLists),
                'tracking_number' => $this->formatTrackingNumbers($orderPackingLists, $trackingsByPackingId),
                'customer_name' => $order->customer->company_name ?? 'N/A',
                'job_name' => optional($order->order_takingDetail->first())->job_name ?: 'N/A',
                'job_date' => $order->job_date ? date('m-d-Y', strtotime($order->job_date)) : 'N/A',
                'ship_date' => $shipDateHtml,
                'delivery_date' => $this->formatActualDeliveryDate($order, $orderPackingLists, $trackingsByPackingId),
                'status' => $statusHtml,
                'actions' => view('vendor.voyager.delivered-orders.action-buttons', compact('order'))->render(),
            ];
        }

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
            'tabCounts' => $tabCounts,
        ]);
    }

    /**
     * Force an order to Delivered (same fields the delivered-sync cron sets),
     * regardless of packing list / tracking status.
     */
    public function forceDelivered($id)
    {
        abort_unless(checkUserRoles('developer'), 403);

        $order = UsCustomerOrder::findOrFail($id);

        if ((int) $order->is_delivered === 1) {
            return response()->json([
                'status' => 'success',
                'message' => 'Order is already delivered.',
            ]);
        }

        $order->is_delivered = 1;
        $order->ship_status = 2;
        $order->final_status = 3;
        $order->delivery_date = now()->toDateString();
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Order forced to Delivered successfully.',
        ]);
    }

    private function applyTabFilter($query, $tab)
    {
        if ($tab === 'produced_no_shipment') {
            $query->where('production_not_ship', 1);
            return $query;
        }

        $query->where(function ($q) {
            $q->whereNull('production_not_ship')->orWhere('production_not_ship', 0);
        });

        if ($tab === 'packing_list_pending') {
            $this->whereHasNoPackingList($query);
            return $query;
        }

        $this->whereHasPackingList($query);

        if ($tab === 'delivered') {
            $query->where('is_delivered', 1);
        } elseif ($tab === 'partial') {
            // Partial = ship_status flag (set by the sync cron) OR a live partial signal
            // from packing lists / shipments, so it does not depend on the cron being up to date.
            $query->where(function ($q) {
                $q->where('is_delivered', 0)->orWhereNull('is_delivered');
            })->where(function ($q) {
                $q->where('ship_status', 1)
                    ->orWhereRaw($this->partialSignalSql());
            });
        } else {
            $query->where(function ($q) {
                $q->where('is_delivered', 0)->orWhereNull('is_delivered');
            })->where(function ($q) {
                $q->whereNull('ship_status')->orWhere('ship_status', '!=', 1);
            })->whereRaw('NOT ' . $this->partialSignalSql());
        }

        return $query;
    }

    /**
     * EXISTS(...) that is true when any packing list of the order is manually marked
     * partial/delivered or has a shipment tracking that is partially delivered (1) or
     * delivered (3) - while the order itself is not yet fully delivered.
     */
    private function partialSignalSql(): string
    {
        $pairs = 'SELECT order_id AS oid, packing_list_id AS plid FROM us_order_packing_list_orders';
        if (Schema::hasTable('us_customer_order_packing_lists')) {
            $pairs .= ' UNION SELECT us_customer_order_id AS oid, packing_list_id AS plid FROM us_customer_order_packing_lists';
        }

        if (UsShipmentTracking::pivotReady()) {
            $links = 'SELECT us_shipment_tracking_id AS tid, packing_list_id AS plid FROM us_shipment_tracking_packing_lists'
                . ' UNION SELECT id AS tid, packing_id AS plid FROM us_shipment_tracking WHERE packing_id IS NOT NULL';
            $shipJoin = 'LEFT JOIN (' . $links . ') pds_link ON pds_link.plid = pds_pl.id'
                . ' LEFT JOIN us_shipment_tracking pds_st ON pds_st.id = pds_link.tid';
        } else {
            $shipJoin = 'LEFT JOIN us_shipment_tracking pds_st ON pds_st.packing_id = pds_pl.id';
        }

        return 'EXISTS (SELECT 1 FROM (' . $pairs . ') pds_pairs'
            . ' JOIN us_order_packing_lists pds_pl ON pds_pl.id = pds_pairs.plid '
            . $shipJoin
            . ' WHERE pds_pairs.oid = us_customer_order.id'
            . ' AND (pds_pl.manual_delivery_status IN (1, 3) OR pds_st.status IN (1, 3)))';
    }

    private function whereHasPackingList($query)
    {
        $query->where(function ($q) {
            $q->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('us_order_packing_list_orders')
                    ->whereColumn('us_order_packing_list_orders.order_id', 'us_customer_order.id');
            });
            if (Schema::hasTable('us_customer_order_packing_lists')) {
                $q->orWhereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('us_customer_order_packing_lists')
                        ->whereColumn('us_customer_order_packing_lists.us_customer_order_id', 'us_customer_order.id');
                });
            }
        });
    }

    private function whereHasNoPackingList($query)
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

    private function packingListsByOrder(array $orderIds)
    {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
        if (empty($orderIds)) {
            return collect();
        }

        $pairs = collect();
        $this->appendPairsFromTable($pairs, 'us_order_packing_list_orders', 'order_id', 'packing_list_id', $orderIds);
        $this->appendPairsFromTable($pairs, 'us_customer_order_packing_lists', 'us_customer_order_id', 'packing_list_id', $orderIds);

        $packingListIds = $pairs->pluck('packing_list_id')->map(function ($id) {
            return (int) $id;
        })->unique()->filter()->values()->all();

        if (empty($packingListIds)) {
            return collect();
        }

        $packingLists = UsOrderPackingList::query()
            ->whereIn('id', $packingListIds)
            ->get(['id', 'ref_no', 'date', 'customer_pickup', 'manual_delivery_date', 'manual_ship_date'])
            ->keyBy(function ($pl) {
                return (string) $pl->id;
            });

        return $pairs->groupBy(function ($row) {
            return (string) $row->order_id;
        })->map(function ($rows) use ($packingLists) {
            return $rows->map(function ($row) use ($packingLists) {
                return $packingLists->get((string) $row->packing_list_id);
            })->filter()->unique('id')->values();
        });
    }

    private function appendPairsFromTable($pairs, $table, $orderColumn, $packingColumn, array $orderIds)
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        try {
            $rows = DB::table($table)
                ->whereIn($orderColumn, $orderIds)
                ->select([$orderColumn . ' as order_id', $packingColumn . ' as packing_list_id'])
                ->get();
            foreach ($rows as $row) {
                $pairs->push($row);
            }
        } catch (\Throwable $e) {
            // Ignore missing/legacy schema differences.
        }
    }

    private function formatPackingListNos($packingLists)
    {
        if ($packingLists->isEmpty()) {
            return 'N/A';
        }

        return $packingLists
            ->map(function ($packingList) {
                $url = url('admin/us-order-packing-lists/' . $packingList->id);
                return '<a href="' . $url . '" target="_blank">' . e($packingList->packing_ref) . '</a>';
            })
            ->implode('<br>');
    }

    private function trackingsByPackingId(array $packingListIds)
    {
        if (empty($packingListIds)) {
            return collect();
        }

        $shipments = UsShipmentTracking::query()
            ->forPackingLists($packingListIds)
            ->whereNotNull('tracking_number')
            ->where('tracking_number', '!=', '')
            ->with(UsShipmentTracking::pivotReady() ? ['packingLists:id'] : [])
            ->get(['id', 'packing_id', 'tracking_number', 'status', 'delivery_date', 'ship_date']);

        $grouped = collect();
        foreach ($packingListIds as $pid) {
            $pid = (int) $pid;
            $grouped[(string) $pid] = $shipments->filter(function ($row) use ($pid) {
                return in_array($pid, $row->linkedPackingListIds(), true);
            })->values();
        }

        return $grouped;
    }

    private function formatProductionNotShipDate($order): string
    {
        $raw = $order->production_not_ship_at ?? $order->updated_at ?? null;
        if (empty($raw) || $raw === '0000-00-00' || $raw === '0000-00-00 00:00:00') {
            return 'N/A';
        }

        return date('m-d-Y', strtotime($raw));
    }

    private function formatShipDate($packingLists, $trackingsByPackingId)
    {
        $dates = $packingLists
            ->flatMap(function ($packingList) use ($trackingsByPackingId) {
                return $trackingsByPackingId->get((string) $packingList->id, collect());
            })
            ->pluck('ship_date')
            ->filter(function ($date) {
                return !empty($date) && $date !== '0000-00-00' && $date !== '0000-00-00 00:00:00';
            })
            ->map(function ($date) {
                return date('m-d-Y', strtotime($date));
            })
            ->unique()
            ->values();

        if ($dates->isEmpty()) {
            $dates = $packingLists
                ->map(function ($packingList) {
                    $manual = $packingList->manual_ship_date ?? null;
                    if (!empty($manual) && $manual !== '0000-00-00') {
                        return $manual;
                    }
                    return $packingList->date ?? null;
                })
                ->filter(function ($date) {
                    return !empty($date) && $date !== '0000-00-00' && $date !== '0000-00-00 00:00:00';
                })
                ->map(function ($date) {
                    return date('m-d-Y', strtotime($date));
                })
                ->unique()
                ->values();
        }

        if ($dates->isEmpty()) {
            return 'N/A';
        }

        return $dates->implode('<br>');
    }

    private function formatActualDeliveryDate($order, $packingLists, $trackingsByPackingId)
    {
        $dates = $packingLists
            ->flatMap(function ($packingList) use ($trackingsByPackingId) {
                return $trackingsByPackingId->get((string) $packingList->id, collect());
            })
            ->filter(function ($shipment) {
                return (int) $shipment->status === 3 && !empty($shipment->delivery_date);
            })
            ->pluck('delivery_date')
            ->map(function ($date) {
                return date('m-d-Y', strtotime($date));
            })
            ->unique()
            ->values();

        if ($dates->isEmpty()) {
            $pickupDates = $packingLists
                ->filter(function ($packingList) {
                    return in_array((int) $packingList->customer_pickup, [1, 2], true)
                        && !empty($packingList->manual_delivery_date);
                })
                ->pluck('manual_delivery_date')
                ->map(function ($date) {
                    return date('m-d-Y', strtotime($date));
                })
                ->unique()
                ->values();
            if ($pickupDates->isNotEmpty()) {
                return $pickupDates->implode('<br>');
            }
            if ((int) $order->is_delivered === 1 && $order->delivery_date) {
                return date('m-d-Y', strtotime($order->delivery_date));
            }
            return 'N/A';
        }

        return $dates->implode('<br>');
    }

    private function formatTrackingNumbers($packingLists, $trackingsByPackingId)
    {
        $numbers = $packingLists
            ->flatMap(function ($packingList) use ($trackingsByPackingId) {
                return $trackingsByPackingId->get((string) $packingList->id, collect());
            })
            ->pluck('tracking_number')
            ->filter()
            ->unique()
            ->values();

        if ($numbers->isEmpty()) {
            return 'N/A';
        }

        return $numbers
            ->map(function ($trackingNumber) {
                $url = url('admin/us-shipment-tracking/' . $trackingNumber);
                return '<a href="' . $url . '" target="_blank">' . e($trackingNumber) . '</a>';
            })
            ->implode('<br>');
    }

    private function ensureMenuItem()
    {
        $menu = Menu::where('name', 'admin')->first();
        if (!$menu) {
            return;
        }

        $menuItem = MenuItem::firstOrNew([
            'menu_id' => $menu->id,
            'title' => 'Delivered Orders',
            'url' => '/admin/delivered-orders',
        ]);
        if (!$menuItem->exists) {
            $menuItem->fill([
                'target' => '_self',
                'icon_class' => 'voyager-truck',
                'color' => null,
                'parent_id' => null,
                'order' => 99,
                'route' => null,
            ])->save();
        }
    }
}
