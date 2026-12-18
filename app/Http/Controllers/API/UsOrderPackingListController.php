<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\UsCustomerOrder;
use App\Models\UsOrderPackingList;
use App\Models\UsOrderPackingListDetail;
use App\OrderSkuName;
use App\PendingVerificationNfc;
use App\SkuPackingListDetail;
use App\UsOrderPackingListOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UsOrderPackingListController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer|exists:customers,id',
            'order_id' => 'required|array|min:1',
            'order_id.*' => 'required|integer|exists:us_customer_order,id',
            'date' => 'required|date',
            'ship_via' => 'nullable|string|max:255',
            'waybill_no' => 'nullable|string|max:255',
            'special_requirement' => 'nullable|string',
            'ship_to' => 'nullable|integer|exists:customer_ship_tos,id',
            'country_type' => 'nullable|integer|in:1,2,3',
            'details' => 'required|array|min:1',
            'details.*.no_of_ctn' => 'required|numeric|min:1',
            'details.*.wt_per_ctn' => 'nullable|numeric|min:0',
            'details.*.box_type_id' => 'nullable',
            'details.*.dimsL' => 'nullable|numeric|min:0',
            'details.*.dimsW' => 'nullable|numeric|min:0',
            'details.*.dimsH' => 'nullable|numeric|min:0',
            'details.*.commodities' => 'required|array|min:1',
            'details.*.commodities.*.sku_id' => 'required|integer|exists:order_sku_names,id',
            'details.*.commodities.*.qty' => 'required|numeric|min:0',
            'details.*.commodities.*.name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $orderIds = array_values(array_unique(array_map('intval', $request->order_id)));
        $orders = UsCustomerOrder::whereIn('id', $orderIds)->get();

        if ($orders->count() !== count($orderIds)) {
            return response()->json([
                'success' => false,
                'message' => 'One or more order IDs are invalid.',
            ], 422);
        }

        $invalidOrders = $orders->where('customer_id', '!=', (int) $request->customer_id);
        if ($invalidOrders->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'All orders must belong to the selected customer.',
            ], 422);
        }

        $skuIds = collect($request->details)
            ->flatMap(fn ($detail) => collect($detail['commodities'])->pluck('sku_id'))
            ->unique()
            ->values()
            ->all();

        $skus = OrderSkuName::whereIn('id', $skuIds)->get()->keyBy('id');
        foreach ($skuIds as $skuId) {
            $sku = $skus->get($skuId);
            if (!$sku || !in_array((int) $sku->order_id, $orderIds, true)) {
                return response()->json([
                    'success' => false,
                    'message' => "SKU ID {$skuId} does not belong to the selected orders.",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $refNo = (int) UsOrderPackingList::withTrashed()->max('ref_no') + 1;

            $packingList = new UsOrderPackingList();
            $packingList->customer_id = $request->customer_id;
            $packingList->order_id = json_encode($orderIds);
            $packingList->ref_no = $refNo;
            $packingList->date = date('Y-m-d', strtotime($request->date));
            $packingList->ship_via = $request->ship_via;
            $packingList->waybill_no = $request->waybill_no;
            $packingList->special_requirement = $request->special_requirement;
            if ($request->filled('ship_to')) {
                $packingList->ship_to = $request->ship_to;
                $packingList->change_shipment = 1;
            }
            if ($request->filled('country_type')) {
                $packingList->country_type = $request->country_type;
            }
            $packingList->save();

            $detailPayload = [];
            foreach ($request->details as $detailData) {
                $commodityNames = [];
                $quantities = [];
                $commoditySkuIds = [];

                foreach ($detailData['commodities'] as $commodity) {
                    $sku = $skus->get($commodity['sku_id']);
                    if (!empty($commodity['name'])) {
                        $name = $commodity['name'];
                    } else {
                        $cleaned = preg_replace('/[^A-Za-z0-9\s]/', '', (string) $sku->name);
                        $name = $cleaned !== '' ? $cleaned : $sku->name;
                    }

                    $commodityNames[] = $name;
                    $quantities[] = $commodity['qty'];
                    $commoditySkuIds[] = (int) $commodity['sku_id'];
                }

                $packingListDetail = new UsOrderPackingListDetail();
                $packingListDetail->us_packing_list_id = $packingList->id;
                $packingListDetail->commodity = json_encode($commodityNames);
                $packingListDetail->qty = json_encode($quantities);
                $packingListDetail->wt_per_ctn = $detailData['wt_per_ctn'] ?? null;
                $packingListDetail->dimsL = $detailData['dimsL'] ?? null;
                $packingListDetail->dimsW = $detailData['dimsW'] ?? null;
                $packingListDetail->dimsH = $detailData['dimsH'] ?? null;
                $packingListDetail->box_type_id = $detailData['box_type_id'] ?? null;
                $packingListDetail->no_of_ctn = $detailData['no_of_ctn'];
                $packingListDetail->save();

                $skuRows = [];
                foreach ($commoditySkuIds as $index => $skuId) {
                    $skuPackingListDetail = new SkuPackingListDetail();
                    $skuPackingListDetail->detail_id = $packingListDetail->id;
                    $skuPackingListDetail->sku_id = $skuId;
                    $skuPackingListDetail->no_of_ctn = $packingListDetail->no_of_ctn;
                    $skuPackingListDetail->qty = $quantities[$index];
                    $skuPackingListDetail->save();

                    $skuRows[] = [
                        'id' => $skuPackingListDetail->id,
                        'sku_id' => $skuId,
                        'qty' => $skuPackingListDetail->qty,
                        'no_of_ctn' => $skuPackingListDetail->no_of_ctn,
                    ];
                }

                $detailPayload[] = [
                    'id' => $packingListDetail->id,
                    'no_of_ctn' => $packingListDetail->no_of_ctn,
                    'wt_per_ctn' => $packingListDetail->wt_per_ctn,
                    'box_type_id' => $packingListDetail->box_type_id,
                    'dimsL' => $packingListDetail->dimsL,
                    'dimsW' => $packingListDetail->dimsW,
                    'dimsH' => $packingListDetail->dimsH,
                    'commodities' => $skuRows,
                ];
            }

            foreach ($orderIds as $orderId) {
                $exists = UsOrderPackingListOrder::where('packing_list_id', $packingList->id)
                    ->where('order_id', $orderId)
                    ->exists();
                if (!$exists) {
                    $packingListOrder = new UsOrderPackingListOrder();
                    $packingListOrder->packing_list_id = $packingList->id;
                    $packingListOrder->order_id = $orderId;
                    $packingListOrder->save();
                }
            }

            // Re-save so ship_status boot logic sees SKU packing details
            $packingList->save();

            $nfcOrderIds = UsCustomerOrder::whereIn('id', $orderIds)
                ->where(function ($q) {
                    $q->where('cut', 'like', '%Nfc Embedded%')->orWhere('image', 180);
                })
                ->pluck('ref_order_id', 'id')
                ->toArray();

            if ($nfcOrderIds) {
                foreach ($nfcOrderIds as $nfcOrderId => $ref) {
                    $record = new PendingVerificationNfc();
                    $record->order_id = $nfcOrderId;
                    $record->save();
                }

                $refs = implode(' -- ', $nfcOrderIds);
                $message = "NFC Order # $refs\nPacking List Created, Please Verify";
                $channelId = 'P5692462000001915029';
                zohoCliqSendTextMessageInChannel($channelId, $message);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order packing list created successfully.',
                'data' => [
                    'id' => $packingList->id,
                    'ref_no' => $packingList->ref_no,
                    'packing_ref' => $packingList->packing_ref,
                    'customer_id' => $packingList->customer_id,
                    'order_id' => $orderIds,
                    'date' => $packingList->date,
                    'ship_via' => $packingList->ship_via,
                    'waybill_no' => $packingList->waybill_no,
                    'special_requirement' => $packingList->special_requirement,
                    'ship_to' => $packingList->ship_to,
                    'country_type' => $packingList->country_type,
                    'details' => $detailPayload,
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
