<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\UsCustomerOrder;
use App\Models\UsOrderPackingList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FacilityController extends Controller
{
    /**
     * Suggest AI-based unit price for a given us_customer_order_latest_detail row.
     *
     * Ye function khud hi quote_versions ka historical data use karke
     * "on-the-fly training" karta hai (median pricing model).
     *
     * Optional filters: customer_id, from_date, to_date (same as dataset).
     */
    public function facilities(Request $request)
    {
        Validator::make($request->only(['from_date', 'to_date']), [
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
        ])->validate();

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        if ($fromDate && $toDate && strtotime((string) $toDate) < strtotime((string) $fromDate)) {
            throw ValidationException::withMessages([
                'to_date' => ['to_date must be on or after from_date.'],
            ]);
        }

        $facilities = Facility::all();
        // Pipeline states + delivery_metrics: dono par same job_date window (from_date / to_date)
        $ordersQuery = UsCustomerOrder::where('new_status', 3)
            ->where('final_status', '!=', 3)
            ->whereNotNull('facility_id')
            ->with('queryDetail');
        if ($fromDate || $toDate) {
            $ordersQuery->whereNotNull('job_date');
            if ($fromDate && $toDate) {
                $ordersQuery->whereBetween('job_date', [
                    Carbon::parse($fromDate)->startOfDay(),
                    Carbon::parse($toDate)->endOfDay(),
                ]);
            } elseif ($fromDate) {
                $ordersQuery->where('job_date', '>=', Carbon::parse($fromDate)->startOfDay());
            } else {
                $ordersQuery->where('job_date', '<=', Carbon::parse($toDate)->endOfDay());
            }
        }
        $orders = $ordersQuery->get()->groupBy('facility_id');

        $deliveredQuery = UsCustomerOrder::where('new_status', 3)
            ->where('final_status', 3)
            ->whereNotNull('facility_id')
            ->with('queryDetail');
        if ($fromDate || $toDate) {
            $deliveredQuery->whereNotNull('job_date');
            if ($fromDate && $toDate) {
                $deliveredQuery->whereBetween('job_date', [
                    Carbon::parse($fromDate)->startOfDay(),
                    Carbon::parse($toDate)->endOfDay(),
                ]);
            } elseif ($fromDate) {
                $deliveredQuery->where('job_date', '>=', Carbon::parse($fromDate)->startOfDay());
            } else {
                $deliveredQuery->where('job_date', '<=', Carbon::parse($toDate)->endOfDay());
            }
        }

        $deliveredOrdersByFacility = $deliveredQuery->get()->groupBy('facility_id');
        $stateNames = [
            "In Production",
            "Packing List Created",
            "In Transit",
            "Delivered",
            "Partial Delivered",
        ];

        $productionStageSortingOrder = [
            'Printing',
            'Lamination',
            'Cutting',
            'Finishes',
            'Finishes (UV, Gloss ,Matt etc)',
            'Die cutting',
            'Die cutting/ On roll',
            'Pouch making',
            'Double tape',
            'Machine gluing',
            'Packing'
        ];
        foreach ($facilities as $facility) {
            $region = $facility->region;
            $facility->country_flag = "https://erp.print247.us/images/$region.png";
            $states = [];
            $facilityOrders = $orders[$facility->id] ?? collect([]);

            // On-time delivery metrics (Delivered orders only)
            $deliveredOrders = $deliveredOrdersByFacility[$facility->id] ?? collect([]);

            $deliveredOrderIds = $deliveredOrders->pluck('id')->filter()->all();
            $packingListsByOrderId = [];
            if (!empty($deliveredOrderIds)) {
                $packingListsForOrders = UsOrderPackingList::with(['us_shipment', 'packingDetail'])
                    ->where(function ($q) use ($deliveredOrderIds) {
                        foreach ($deliveredOrderIds as $oid) {
                            $q->orWhere('order_id', 'like', '%' . $oid . '%');
                        }
                    })
                    ->get();
                foreach ($packingListsForOrders as $pl) {
                    $ids = json_decode($pl->order_id, true);
                    if (!is_array($ids)) {
                        continue;
                    }
                    foreach ($ids as $oid) {
                        if (!isset($packingListsByOrderId[$oid])) {
                            $packingListsByOrderId[$oid] = [];
                        }
                        $packingListsByOrderId[$oid][$pl->id] = $pl;
                    }
                }
            }

            $deliveredWithDates = $deliveredOrders->filter(function ($order) {
                $upsServiceId = optional($order->queryDetail)->ups_service;
                return !empty($order->delivery_date) && !empty($order->job_date) && !empty($upsServiceId);
            });
            $deliveredOnTime = $deliveredWithDates->filter(function ($order) {
                $upsServiceId = optional($order->queryDetail)->ups_service;
                $expectedDate = getDeliveryDateFromShipmentService($upsServiceId, $order->job_date);
                return strtotime((string) $order->delivery_date) <= strtotime((string) $expectedDate);
            });

            $facility->delivery_metrics = [
                'delivered_total' => $deliveredOrders->count(),
                'delivered_with_dates' => $deliveredWithDates->count(),
                'delivered_on_time' => $deliveredOnTime->count(),
                'on_time_percent' => $deliveredWithDates->count() > 0
                    ? round(($deliveredOnTime->count() / $deliveredWithDates->count()) * 100, 2)
                    : 0,
                'delivered_orders' => $deliveredOrders->map(function ($order) use ($packingListsByOrderId) {
                    $upsServiceId = optional($order->queryDetail)->ups_service;
                    $expectedDeliveryDate = null;
                    if (!empty($order->job_date) && !empty($upsServiceId)) {
                        try {
                            $expectedDeliveryDate = getDeliveryDateFromShipmentService(
                                $upsServiceId,
                                $order->job_date
                            );
                        } catch (\Throwable $e) {
                            $expectedDeliveryDate = null;
                        }
                    }

                    $onTimeStatus = null;
                    if (!empty($order->delivery_date) && $expectedDeliveryDate !== null) {
                        $onTimeStatus = strtotime((string) $order->delivery_date) <= strtotime((string) $expectedDeliveryDate)
                            ? 'on time'
                            : 'late';
                    }

                    $qtyMetrics = $this->computeDeliveredShipmentQtyMetrics(
                        array_values($packingListsByOrderId[$order->id] ?? []),
                        $expectedDeliveryDate
                    );

                    return [
                        'id' => $order->id,
                        'order_ref' => $order->order_ref,
                        'job_date' => $order->job_date
                            ? Carbon::parse($order->job_date)->toDateString()
                            : null,
                        'delivery_date' => $order->delivery_date
                            ? Carbon::parse($order->delivery_date)->toDateString()
                            : null,
                        'expected_delivery_date' => $expectedDeliveryDate,
                        'on_time_status' => $onTimeStatus,
                        'delivered_qty_metrics' => $qtyMetrics,
                    ];
                })->values()->all(),
            ];

            $stateWiseOrders = $facilityOrders->groupBy('final_status');
            foreach ($stateWiseOrders as $finalState => $__stateWiseOrders) {
                if ($finalState === 0) {
                    $productionStageWiseOrders = $__stateWiseOrders->groupBy(function ($order) {
                        $stage = $order->production_stage ?? null;
                        if ($stage === null || trim((string) $stage) === '') {
                            return 'Printing';
                        }
                        return $stage;
                    });
            
                    // groupBy keys are stage names; each value is a Collection of orders (not a model)
                    $productionStageWiseOrders = $productionStageWiseOrders->sortBy(
                        function ($ordersGroup, string $stageKey) use ($productionStageSortingOrder) {
                            $pos = array_search($stageKey, $productionStageSortingOrder, true);
                            return $pos === false ? PHP_INT_MAX : $pos;
                        }
                    );

                    foreach ($productionStageWiseOrders as $productionStage => $__productionStageWiseOrders) {
                        $productionStageName = $productionStage;
                        $states[] = [
                            "name" => $productionStageName,
                            "orders" => $__productionStageWiseOrders->count(),
                        ];
                    }
                } else {
                    $stateName = $stateNames[$finalState];
                    $states[] = [
                        "name" => $stateName,
                        "orders" => $__stateWiseOrders->count(),
                    ];
                }
            }
            $facility->states = $states;
        }

        return response()->json([
            'status' => true,
            'message' => 'Facilities fetched successfully.',
            'filters' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'production_entry_column' => 'job_date',
                'date_rule' => 'Jab dono hon: job_date us range mein (startOfDay..endOfDay). Sirf from_date: job_date >= from. Sirf to_date: job_date <= to. Bina date: sab.',
                'states_scope' => 'states + delivery_metrics dono job_date par filter (jab from_date/to_date ho).',
            ],
            'data' => $facilities,
        ]);
    }

    /**
     * Sirf calculated qty + shipment counts — packing/shipment detail nahi.
     * Multi-order PL par is order ka share = PL shipped qty / orders on PL.
     * Har shipment ki qty: pending_pieces, warna no_of_packages, warna share / shipments count.
     */
    private function computeDeliveredShipmentQtyMetrics(array $packingLists, ?string $expectedDeliveryDate): array
    {
        $qtyOnTime = 0;
        $qtyLate = 0;
        $qtyUnknown = 0;
        $totalShippedQty = 0;
        $shipmentsOnTime = 0;
        $shipmentsLate = 0;
        $shipmentsUnknown = 0;

        foreach ($packingLists as $pl) {
            $orderIds = json_decode($pl->order_id, true);
            $orderCount = is_array($orderIds) ? count($orderIds) : 0;
            $plShippedQty = $this->sumPackingListShippedQty($pl);
            $orderShare = $orderCount > 0 ? (int) round($plShippedQty / $orderCount) : $plShippedQty;
            $totalShippedQty += $orderShare;

            $shipments = $pl->us_shipment ?? collect();
            $nShip = $shipments->count();

            if ($nShip === 0) {
                $qtyUnknown += $orderShare;
                continue;
            }

            foreach ($shipments as $shipment) {
                $pieceQty = $this->shipmentAttributedQty($shipment, $orderShare, $nShip);

                $deliveryDateStr = null;
                if (!empty($shipment->delivery_date)) {
                    $deliveryDateStr = Carbon::parse($shipment->delivery_date)->toDateString();
                }

                if ($deliveryDateStr !== null && $expectedDeliveryDate !== null) {
                    $isOnTime = strtotime($deliveryDateStr) <= strtotime((string) $expectedDeliveryDate);
                    if ($isOnTime) {
                        $qtyOnTime += $pieceQty;
                        $shipmentsOnTime++;
                    } else {
                        $qtyLate += $pieceQty;
                        $shipmentsLate++;
                    }
                } else {
                    $qtyUnknown += $pieceQty;
                    $shipmentsUnknown++;
                }
            }
        }

        $timedQty = $qtyOnTime + $qtyLate;

        return [
            'total_shipped_qty' => $totalShippedQty,
            'qty_on_time' => $qtyOnTime,
            'qty_late' => $qtyLate,
            'qty_unknown_timing' => $qtyUnknown,
            'on_time_qty_percent' => $timedQty > 0 ? round(($qtyOnTime / $timedQty) * 100, 2) : null,
            'shipment_counts' => [
                'on_time' => $shipmentsOnTime,
                'late' => $shipmentsLate,
                'unknown_timing' => $shipmentsUnknown,
            ],
        ];
    }

    /**
     * @param int $orderShare This order's allocated qty from the packing list
     */
    private function shipmentAttributedQty($shipment, int $orderShare, int $shipmentsOnPl): int
    {
        $p = (int) ($shipment->pending_pieces ?? 0);
        if ($p > 0) {
            return $p;
        }
        $n = (int) ($shipment->no_of_packages ?? 0);
        if ($n > 0) {
            return $n;
        }
        if ($shipmentsOnPl > 0 && $orderShare > 0) {
            return (int) max(1, round($orderShare / $shipmentsOnPl));
        }

        return 0;
    }

    private function sumPackingListShippedQty(UsOrderPackingList $pl): int
    {
        $shippedQty = 0;
        foreach ($pl->packingDetail ?? collect() as $detail) {
            $detailQty = is_string($detail->qty) ? json_decode($detail->qty, true) : $detail->qty;
            if (is_array($detailQty)) {
                $shippedQty += array_sum($detailQty);
            } else {
                $shippedQty += (int) ($detailQty ?? 0);
            }
        }

        return $shippedQty;
    }

}
