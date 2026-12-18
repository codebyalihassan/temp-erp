<?php

namespace App\Http\Controllers;

use App\FinishingAttribute;
use App\FinishingOption;
use App\AdminSetting;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\Models\MylarShareClickLog;
use App\QueryDetailFinishing;
use App\SkuName;
use App\Services\MylorBagPricing;
use App\UpsShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use function GuzzleHttp\json_decode;
use function GuzzleHttp\json_encode;

class MylarBagMobileController extends Controller
{
    /** Order detail type 2 = Mylar bag, type 1 = Box (see dimension_box in UsCustomerOrderControllerl). */
    private const MYLAR_DETAIL_TYPE = 2;

    protected MylorBagPricing $mylorBagPricing;

    public function __construct(MylorBagPricing $mylorBagPricing)
    {
        $this->mylorBagPricing = $mylorBagPricing;
    }

    /**
     * Mylar bag mobile screen: material + finishing selection with price calculation.
     */
    public function index(Request $request)
    {
        if (!auth()->check() || !checkUserRoles('admin','query-price')) {
            return redirect()->back()->with(['message' => 'Only admin can access this page.', 'alert-type' => 'error']);
        }
        $id = 15749;
        $order_taking = UsCustomerOrderLastest::with(['order_Detail.usOrderdelImg', 'order_Detail.material', 'order_Detail.all_finishing'])
            ->find($id);

        if (!$order_taking) {
            return redirect()->back()->with(['message' => 'Query not found', 'alert-type' => 'error']);
        }

        $requestedDetailId = (int) $request->query('detail_id');
        $requestedLogId = (int) $request->query('log_id');
        $selectedLog = null;

        if ($requestedLogId > 0) {
            $selectedLog = MylarShareClickLog::query()
                ->where('id', $requestedLogId)
                ->where('query_id', $order_taking->id)
                ->first();
            if ($selectedLog) {
                $requestedDetailId = (int) $selectedLog->detail_id;
            }
        }

        $firstDetail = $requestedDetailId > 0
            ? $order_taking->order_Detail->firstWhere('id', $requestedDetailId)
            : null;
        if (!$firstDetail) {
            $firstDetail = $order_taking->order_Detail->first();
        }
        if (!$firstDetail || !$this->isMylarDetail($firstDetail)) {
            return redirect()->back()->with(['message' => 'This query is not a Mylar bag order. Need product type Mylar (type 2) and valid dimension.', 'alert-type' => 'error']);
        }

        $subcategory = UsCustomerOrderImg::find($firstDetail->image);
        if (!$subcategory) {
            return redirect()->back()->with(['message' => 'Product not found.', 'alert-type' => 'error']);
        }

        $fileType = $subcategory->type;
        if ($subcategory->options && $subcategory->options->count() > 0) {
            $allFinishIds = $subcategory->options->pluck('id')->toArray();
        } else {
            $allFinishIds = FinishingOption::where('file_type', $fileType)->pluck('id')->toArray();
        }

        $finishesQuery = FinishingOption::with('attribute')
            ->where('pricing', 0)
            ->whereNull('p_finish_id')
            ->whereIn('id', $allFinishIds)
            ->orderBy('order_no', 'asc');

        $finishesGrouped = $finishesQuery->get()->groupBy('finishing_attribute');
        $checkPriority = $fileType == 2
            ? FinishingAttribute::query()->orderBy('folding_piriority', 'asc')->pluck('id', 'folding_piriority')->toArray()
            : FinishingAttribute::query()->orderBy('default_piriority', 'asc')->pluck('id', 'default_piriority')->toArray();

        $finishesOrdered = collect($checkPriority)->mapWithKeys(function ($attrId) use ($finishesGrouped) {
            return [$attrId => $finishesGrouped->get($attrId, null)];
        });

        $addOns = FinishingOption::with('attribute')
            ->where('pricing', 1)
            ->where('file_type', $fileType)
            ->where('status_active', 1)
            ->orderBy('order_no')
            ->orderBy('name')
            ->get();

        $materials = UsOrderMaterial::where('active', 1)
            ->where('type', $fileType)
            ->orderBy('product_name')
            ->get();

        $selectedFinishes = $firstDetail->all_finishing->pluck('value', 'finishing_id')->toArray();

        $mylarImageIds = mylor_plan_product_image_ids();
        $productTypes = UsCustomerOrderImg::whereIn('id', $mylarImageIds)
            ->where('status', 1)
            ->get(['id', 'img_name', 'dimension_name', 'name'])
            ->sortBy(function ($p) use ($mylarImageIds) {
                $pos = array_search((int) $p->id, $mylarImageIds, true);
                return $pos !== false ? $pos : 99;
            })
            ->values();

        $dimensionW = $dimensionL = $dimensionG = '';
        if ($firstDetail->dimension) {
            $decoded = \json_decode($firstDetail->dimension ?? '', true);
            if (is_array($decoded)) {
                $dimensionW = $decoded[0] ?? '';
                $dimensionL = $decoded[1] ?? '';
                $dimensionG = $decoded[2] ?? '';
            }
        }

        $qty = 1000;
        $sq1 = $firstDetail->sku_qty1 ? \json_decode($firstDetail->sku_qty1, true) : null;
        if (is_array($sq1) && !empty($sq1)) {
            $qty =$sq1[0] ?: 1000;
        } elseif ((int) $firstDetail->no_of_qty > 0) {
            $qty = (int) $firstDetail->no_of_qty;
        }
        $noOfSku = (int) ($firstDetail->no_of_qty ?? 1);
        if ($noOfSku < 1 || $noOfSku > 50) {
            $noOfSku = 1;
        }
        // If detail has single slot with total (saved when no_of_sku > 3), we don't reverse to exact no_of_sku; show 1 and qty = total

        $hanghole = (int) ($firstDetail->hanghole ?? 0);
        $tearNotch = (int) ($firstDetail->tear_notch ?? 0);
        $hole = $firstDetail->hole ?? 'Euro';
        $zipper = $firstDetail->zipper ?? '';
        if ($selectedLog && (int) $selectedLog->detail_id !== (int) $firstDetail->id) {
            $selectedLog = null;
        }
        $latestShareLog = $selectedLog ?: MylarShareClickLog::query()
            ->where('query_id', $order_taking->id)
            ->where('detail_id', $firstDetail->id)
            ->latest('id')
            ->first();
        $latestShareMeta = $latestShareLog ? $latestShareLog->meta : null;

        return view('vendor.voyager.mylar_bag_mobile.index', compact(
            'order_taking',
            'firstDetail',
            'materials',
            'finishesOrdered',
            'selectedFinishes',
            'subcategory',
            'productTypes',
            'dimensionW',
            'dimensionL',
            'dimensionG',
            'qty',
            'noOfSku',
            'hanghole',
            'tearNotch',
            'hole',
            'zipper',
            'addOns',
            'latestShareMeta'
        ));
    }

    /**
     * AJAX: update material + finishing for a detail and return calculated price.
     */
    public function calculatePrice(Request $request)
    {
        $request->validate([
            'query_id' => 'nullable|integer',
            'detail_id' => 'nullable|integer',
            'material_id' => 'required|integer',
            'product_type' => 'nullable|integer|in:' . implode(',', mylor_plan_product_image_ids()),
            'dimension_w' => 'nullable|numeric',
            'dimension_l' => 'nullable|numeric',
            'dimension_g' => 'nullable|numeric',
            'thickness_micro' => 'nullable|numeric',
            'thickness_mil' => 'nullable|numeric',
            'qty' => 'required|integer|min:1',
            'no_of_sku' => 'nullable|integer|min:1|max:50',
            'hanghole' => 'nullable|in:0,1',
            'tear_notch' => 'nullable|in:0,1',
            'hole' => 'nullable|string|in:Euro,Round',
            'finishing_ids' => 'nullable|array',
            'finishing_ids.*' => 'integer',
            'addon_ids' => 'nullable|array',
            'addon_ids.*' => 'integer',
            'zipper' => 'nullable|string',
            'single_finish' => 'nullable|array',
            'single_finish.*' => 'integer',
            'lamination_exclusive_id' => 'nullable|integer',
        ]);

        $queryId = 15749;
        $detailId = 111433;
        $materialId = (int) $request->material_id;
        $finishingIds = array_merge(
            $request->finishing_ids ?? [],
            $request->addon_ids ?? []
        );
        foreach ($request->input('single_finish', []) as $fid) {
            if ($fid !== null && $fid !== '') {
                $finishingIds[] = (int) $fid;
            }
        }
        if ($request->filled('lamination_exclusive_id')) {
            $finishingIds[] = (int) $request->lamination_exclusive_id;
        }
        $finishingIdsadd=[91,86.85];
        $finishingIds=array_merge($finishingIds,$finishingIdsadd);


        $finishingIds = array_values(array_unique(array_map('intval', $finishingIds)));
        $productType = $request->product_type ? (int) $request->product_type : null;
        $dimension = array_filter([
            $request->dimension_w !== null && $request->dimension_w !== '' ? (float) $request->dimension_w : null,
            $request->dimension_l !== null && $request->dimension_l !== '' ? (float) $request->dimension_l : null,
            $request->dimension_g !== null && $request->dimension_g !== '' ? (float) $request->dimension_g : null,
        ], function ($v) {
            return $v !== null;
        });
        $thicknessMicro = $request->thickness_micro !== null && $request->thickness_micro !== '' ? (float) $request->thickness_micro : null;
        $thicknessMil = $request->thickness_mil !== null && $request->thickness_mil !== '' ? (float) $request->thickness_mil : null;
        $qty = (int) $request->qty;
        if ($qty < 1) {
            $qty = 1000;
        }
        $noOfSku = (int) ($request->no_of_sku ?? 1);
        if ($noOfSku < 1 ) {
            $noOfSku = 1;
        }
        $hanghole = (int) ($request->hanghole ?? 0);
        $tearNotch = (int) ($request->tear_notch ?? 0);
        $hole = $request->hole && in_array($request->hole, ['Euro', 'Round'], true) ? $request->hole : 'Euro';
        $zipper = $request->zipper && in_array($request->zipper, ['Standard Zipper', 'CR Zipper'], true) ? $request->zipper : null;

        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($queryId);
        if (!$order_taking) {
            return response()->json(['success' => false, 'message' => 'Query not found'], 404);
        }

        $detail = $order_taking->order_Detail->firstWhere('id', $detailId);
        if (!$detail) {
            return response()->json(['success' => false, 'message' => 'Detail not found'], 404);
        }

        if (!$this->isMylarDetail($detail)) {
            return response()->json(['success' => false, 'message' => 'Detail is not Mylar bag. Check product type and dimension.'], 400);
        }

        DB::beginTransaction();
        try {
            $detail->board_id = $materialId;
            if ($productType && is_mylor_plan_product($productType)) {
                $detail->image = $productType;
            }
            if (!empty($dimension)) {
                $detail->dimension = json_encode(array_values($dimension));
            }
            if ($thicknessMicro !== null) {
                $detail->thickness_micro = $thicknessMicro;
            }
            if ($thicknessMil !== null) {
                $detail->thickness_mil = $thicknessMil;
            }
            // no_of_qty = No of SKU (1-50). sku_qty1/2/3 = quantity tiers (separate from SKU count).
            // Total qty goes in Tier 1 only so pricing uses one quantity break.
            $totalQty = $qty * $noOfSku;
            $detail->no_of_qty = $noOfSku;
            // One qty per SKU slot: e.g. qty=200, noOfSku=10 -> [200,200,...,200]
            $detail->sku_qty1 = json_encode(array_fill(0, $noOfSku, $qty));
            $detail->sku_qty2 = json_encode(array_fill(0, $noOfSku, $qty));
            $detail->sku_qty3 = json_encode(array_fill(0, $noOfSku, $qty));
            $existingSkuNames = json_decode($detail->sku_name ?? '[]', true);
            if (!is_array($existingSkuNames)) {
                $existingSkuNames = [];
            }
            $skuNamesForRow = [];
            for ($i = 0; $i < $noOfSku; $i++) {
                $skuNamesForRow[] = $existingSkuNames[$i] ?? ('SKU ' . ($i + 1));
            }
            $detail->sku_name = json_encode($skuNamesForRow);
//            $detail->hanghole = $hanghole;
//            $detail->tear_notch = $tearNotch;
//            $detail->hole = $hanghole ? $hole : null;

            // Match UsCustomerOrderControllerl: map finishes into detail JSON columns + QueryDetailFinishing (mylar type 2 -> FinishingOption file_type 1).
            $fileType = (int) $detail->type === 2 ? 1 : ((int) $detail->type === 1 ? 2 : (int) $detail->type);
            $optionRows = FinishingOption::whereIn('id', $finishingIds)
                ->where('file_type', $fileType)
                ->where('status_active', 1)
                ->get();

            $finishingGroupByAttributes = $optionRows->groupBy('finishing_attribute')->map(function ($group) {
                return array_column($group->all(), 'name');
            })->toArray();

            $attrSaveColumnNames = FinishingAttribute::whereIn('id', array_keys($finishingGroupByAttributes))
                ->pluck('save_column_name', 'id')
                ->toArray();

            $newFinishes = [];
            foreach ($finishingGroupByAttributes as $attrId => $names) {
                if (!isset($attrSaveColumnNames[$attrId])) {
                    continue;
                }
                $col = $attrSaveColumnNames[$attrId];
                if (!empty($newFinishes[$col])) {
                    $newFinishes[$col] = array_merge($newFinishes[$col], $names);
                } else {
                    $newFinishes[$col] = $names;
                }
            }

            $encodeFinCol = function ($key) use ($newFinishes) {
                return !empty($newFinishes[$key]) ? json_encode($newFinishes[$key]) : null;
            };
            $detail->first = $encodeFinCol('first');
            $detail->pasting = $encodeFinCol('pasting');
            $detail->glass = $encodeFinCol('glass');
            $detail->extra_finishes = $encodeFinCol('extra_finishes');
            $detail->zipper = $zipper ?? ($newFinishes['zipper'][0] ?? null);

            $finishingIdsForDb = array_values(array_unique(array_merge($finishingIds, onlyPricingFinishIds())));

            // Keep area in sync with dimension updates (same behavior as UsCustomerOrderControllerl::dimension_box)
            $mylorAutoArea = AdminSetting::where('name', 'mylor_auto_area')->first();
            if ((int) $detail->type === self::MYLAR_DETAIL_TYPE && (!$mylorAutoArea || (int) $mylorAutoArea->status === 0)) {
                $calculatedArea = $detail->area_calculate_check;
                if ($calculatedArea !== null && (int) $calculatedArea !== (int) $detail->area) {
                    $detail->area = $calculatedArea;
                }
            }

            $detail->save();

            // Same as UsCustomerOrderControllerl: keep sku_names rows in sync with sku_qty / sku_name JSON.
            $skuIds = [];
            $skuCount = 1;
            foreach ($skuNamesForRow as $singleName) {
                $skuName = SkuName::where('name', $singleName)->where('query_detail_id', $detailId)->first() ?? new SkuName();
                $skuName->query_detail_id = $detailId;
                $skuName->name = $singleName;
                $skuName->tier1 = $qty;
                $skuName->tier2 = $qty;
                $skuName->tier3 = $qty;
                $skuName->ComponentName = $detail->order_no . '_' . $skuCount;
                $skuName->save();
                $skuIds[] = $skuName->id;
                $skuCount++;
            }
            SkuName::whereNotIn('id', $skuIds)->where('query_detail_id', $detailId)->delete();

            QueryDetailFinishing::where('query_detail_id', $detailId)->whereNotIn('finishing_id', $finishingIdsForDb)->delete();

            foreach ($optionRows as $opt) {
                $fid = (int) $opt->id;
                if (in_array($fid, onlyPricingFinishIds(), true)) {
                    continue;
                }
                $row = QueryDetailFinishing::where('query_detail_id', $detailId)->where('finishing_id', $fid)->first();
                if (!$row) {
                    $row = new QueryDetailFinishing();
                    $row->query_detail_id = $detailId;
                    $row->finishing_id = $fid;
                }
                $row->value = null;
                $row->save();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to update: ' . $e->getMessage()], 500);
        }

        $response = $this->mylorBagPricing->priceCalculateMylor($queryId);
        $data = \json_decode($response->getContent() ?? '', true);

        if (!empty($data['status']) && !empty($data['data'])) {
            $d = $data['data'];
            $totalQty = $qty * $noOfSku;
            $detail->refresh();
            $wpsRaw = $detail->wps;
            $wpsArr = is_string($wpsRaw) ? \json_decode($wpsRaw ?? '', true) : $wpsRaw;
            $wpsTier0 = is_array($wpsArr) && isset($wpsArr[0]) ? (float) $wpsArr[0] : null;
            $weightDecoded = \json_decode($detail->weight ?? '', true);
            $weight = (is_array($weightDecoded) && isset($weightDecoded[0])) ? (float) $weightDecoded[0] : 0;
            $skuQty1 = \json_decode($detail->sku_qty1 ?? '', true);
            $qtySum = is_array($skuQty1) ? array_sum($skuQty1) : 0;
            $weightKg = $data['data']['weight_check']/1000;
            $costTier0 = $d['product_cost'][0] ?? 0;
            $finalCostPerKg = ($weightKg > 0 && $totalQty > 0) ? ($costTier0 * $totalQty) / $weightKg : 0;
            $payload = [
                'success' => true,
                'unit_price' => $d['unit_price'][0] ?? 0,
                'product_cost' => $d['product_cost'][0] ?? 0,
                'price' => $d['price'][0] ?? 0,
                'data' => $d,
                'wps' => $data['data']['weight_check']/1000,
                'final_cost_per_kg' => $finalCostPerKg,
                'weight_kg' => $data['data']['weight_check']/1000,
                'total_qty' => $totalQty,
            ];
            if (!empty($data['data_china'])) {
                $china = $data['data_china'];
                $chinaPriceTotal = $china['price'][0] ?? null;
                $payload['china_price'] = $chinaPriceTotal;
                $payload['china_product_cost'] =$china['unit_price'][0];
                $payload['china_unit_cost'] = $china['unit_price'][0] ?? 0;
                $payload['china_final_cost_per_kg'] = $weightKg > 0 && $chinaPriceTotal !== null ? $chinaPriceTotal / $weightKg : 0;
            }
            if (!empty($data['data_usa'])) {
                $usa = $data['data_usa'];
//                dd($usa);
                $usaPriceTotal = $usa['price'][0] ?? null;
                $payload['usa_unit_cost'] = $usa['unit_price'][0];
                $payload['usa_price'] = $usaPriceTotal;
                $payload['usa_product_cost'] =$usa['product_cost'][0];
                $payload['usa_final_cost_per_kg'] = $weightKg > 0 && $usaPriceTotal !== null ? $usaPriceTotal / $weightKg : 0;
            }
            return response()->json($payload);
        }

        return response()->json(['success' => false, 'message' => 'Price calculation failed'], 422);
    }

    /**
     * Log share click for audit/sync (who shared + which version + payload snapshot).
     */
    public function logShareClick(Request $request)
    {
        $request->validate([
            'query_id' => 'required|integer',
            'detail_id' => 'required|integer',
            'share_region' => 'nullable|string|max:20',
            'share_phone' => 'nullable|string|max:30',
            'qty' => 'nullable|numeric',
            'unit_cost' => 'nullable|numeric',
            'total_price' => 'nullable|numeric',
            'share_message' => 'nullable|string',
            'meta' => 'nullable|array',
        ]);

        $queryId = (int) $request->query_id;
        $detailId = (int) $request->detail_id;

        $order = UsCustomerOrderLastest::with([
            'order_Detail.material',
            'order_Detail.usOrderdelImg',
            'order_Detail.all_finishing',
            'order_Detail.sku_all',
        ])->find($queryId);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Query not found'], 404);
        }

        $detail = $order->order_Detail->firstWhere('id', $detailId);
        if (!$detail) {
            return response()->json(['success' => false, 'message' => 'Detail not found'], 404);
        }

        $metaPayload = [
            'server_snapshot' => [
                'us_customer_order_latest' => $order->toArray(),
                'us_customer_order_latest_details' => $order->order_Detail->toArray(),
                'selected_detail' => $detail->toArray(),
            ],
            'client_snapshot' => $request->meta,
        ];

        $log = MylarShareClickLog::create([
            'query_id' => $queryId,
            'detail_id' => $detailId,
            'user_id' => Auth::id(),
            'share_region' => $request->share_region,
            'share_phone' => $request->share_phone,
            'qty' => $request->qty !== null && $request->qty !== '' ? (float) $request->qty : null,
            'unit_cost' => $request->unit_cost !== null && $request->unit_cost !== '' ? (float) $request->unit_cost : null,
            'total_price' => $request->total_price !== null && $request->total_price !== '' ? (float) $request->total_price : null,
            'share_message' => $request->share_message,
            'meta' => $metaPayload,
        ]);

        $message = (string) ($request->share_message ?? '');
        $messageWithLogId = $this->injectLogIdNearHeader($message, (int) $log->id);
        $log->share_message = $messageWithLogId;
        $log->save();

        return response()->json([
            'success' => true,
            'id' => $log->id,
            'message_with_log_id' => $messageWithLogId,
        ]);
    }

    /**
     * Put Log ID in header block (after Company line), not at message end.
     */
    private function injectLogIdNearHeader(string $message, int $logId): string
    {
        if (trim($message) === '') {
            return 'Log ID · ' . $logId;
        }

        $lines = preg_split("/\r\n|\n|\r/", $message);
        if (!is_array($lines) || empty($lines)) {
            return 'Log ID · ' . $logId . "\n" . $message;
        }

        $insertAt = null;
        foreach ($lines as $idx => $line) {
            if (strpos($line, 'Company · ') === 0 || strpos($line, '*Company Name:*') === 0) {
                $insertAt = $idx + 1;
                break;
            }
        }

        if ($insertAt === null) {
            array_unshift($lines, 'Log ID · ' . $logId);
        } else {
            array_splice($lines, $insertAt, 0, ['Log ID · ' . $logId]);
        }

        return implode("\n", $lines);
    }

    /**
     * Admin listing view for mylar share-click logs.
     */
    public function shareClickLogs(Request $request)
    {
        if (!auth()->check() || !auth()->user()->hasRole('admin')) {
            return redirect()->back()->with(['message' => 'Only admin can access this page.', 'alert-type' => 'error']);
        }

        $logsQuery = MylarShareClickLog::query()
            ->with([
                'user:id,name',
                'order:id,ref_order_id,job_date',
            ]);

        if ($request->filled('id')) {
            $logsQuery->where('id', (int) $request->id);
        }
        if ($request->filled('query_id')) {
            $logsQuery->where('query_id', (int) $request->query_id);
        }
        if ($request->filled('detail_id')) {
            $logsQuery->where('detail_id', (int) $request->detail_id);
        }
        if ($request->filled('user_id')) {
            $logsQuery->where('user_id', (int) $request->user_id);
        }
        if ($request->filled('share_region')) {
            $logsQuery->where('share_region', $request->share_region);
        }
        if ($request->filled('date_from')) {
            $logsQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $logsQuery->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $logsQuery->latest('id')->paginate(50)->appends($request->query());

        return view('vendor.voyager.mylar_bag_mobile.share-click-logs', compact('logs'));
    }

    /**
     * Standalone AI unit-price suggestion (China/USA) for the mobile calculator.
     */
    public function predictAi(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer',
            'material_id' => 'required|integer',
            'no_of_sku' => 'nullable|integer|min:1',
            'qty' => 'required|numeric|min:1',
            'dimensions' => 'required|array|min:1',
            'dimensions.*' => 'nullable|numeric',
            'finishing_ids' => 'nullable|array',
            'finishing_ids.*' => 'integer',
            'micron' => 'nullable',
            'quantities' => 'nullable|array|size:3',
        ]);

        $product = UsCustomerOrderImg::query()->find($validated['product_id']);
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid product.',
            ], 422);
        }

        $material = UsOrderMaterial::query()->find($validated['material_id']);
        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid material.',
            ], 422);
        }

        $designCount = (int) ($validated['no_of_sku'] ?? 1);
        $qtyPerDesign = (int) $validated['qty'];
        $totalQty = max(1, $designCount * $qtyPerDesign);

        $quantities = $validated['quantities'] ?? [$totalQty, $totalQty, $totalQty];
        $quantities = array_map(fn ($qty) => (int) $qty, array_values($quantities));
        while (count($quantities) < 3) {
            $quantities[] = $totalQty;
        }
        $quantities = array_slice($quantities, 0, 3);
        // Same as calculatePrice sku_qty1/2/3: all three qty tiers get the job qty.
        $quantities = array_map(fn ($qty) => $qty > 0 ? $qty : $totalQty, $quantities);

        $dimensionNames = json_decode($product->dimension_name, true);
        if (!is_array($dimensionNames) || empty($dimensionNames)) {
            $dimensionNames = ['W', 'L', 'G'];
        }

        $dims = array_values($validated['dimensions']);
        $finishGroups = $this->finishNamesForAi($validated['finishing_ids'] ?? []);
        $shipment = UpsShipmentService::find(9);

        $payload = [
            'customer_id' => (int) (Auth::id() ?: 0),
            'category' => 'Mylar Bag',
            'product_name' => $product->img_name ?? '',
            'material_name' => $material->product_name ?? '',
            'shipment_service' => $shipment->service ?? '9',
            'turnaround_days' => $shipment->time ?? '',
            'dimension_name' => array_values($dimensionNames),
            'dimension' => array_map('strval', $dims),
            'area' => null,
            'micron' => $validated['micron'] ?? null,
            'pantone_colors' => 0,
            'num_skus' => $designCount,
            'finishes' => $finishGroups['finishes'] ?? '',
            'extra_finishes' => $finishGroups['extra_finishes'] ?? '',
            're_order' => false,
            're_order_id' => null,
            'quantities' => $quantities,
        ];

        $predictUrl = config('ai_pricing.predict_tiers_url');
        if (empty($predictUrl) || $predictUrl === '/predict-tiers') {
            return response()->json([
                'success' => false,
                'message' => 'AI_PREDICT_TIERS_URL is not configured.',
                'payload' => $payload,
            ], 503);
        }

        try {
            $response = Http::timeout(config('ai_pricing.timeout', 30))
                ->acceptJson()
                ->withHeaders([
                    'X-ERP-Secret-Key' => config('ai_pricing.secret_key'),
                ])
                ->post($predictUrl, $payload);

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI service returned HTTP ' . $response->status(),
                    'payload' => $payload,
                ], 502);
            }

            $data = $response->json();
            if (!is_array($data) || !isset($data['tiers']) || !is_array($data['tiers'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from AI service.',
                    'payload' => $payload,
                ], 502);
            }

            return response()->json([
                'success' => true,
                'payload' => $payload,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'AI prediction request failed: ' . $e->getMessage(),
                'payload' => $payload,
            ], 502);
        }
    }

    protected function finishNamesForAi(array $finishIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $finishIds))));
        if (empty($ids)) {
            return ['finishes' => '', 'extra_finishes' => ''];
        }

        $finishes = FinishingOption::with('attribute')->whereIn('id', $ids)->get();
        $regular = [];
        $extra = [];
        foreach ($finishes as $finish) {
            $name = $finish->name;
            if (!$name) {
                continue;
            }
            $className = optional($finish->attribute)->class_name;
            if (in_array($className, ['extra_finishes', 'glass'], true)) {
                $extra[] = $name;
            } else {
                $regular[] = $name;
            }
        }

        return [
            'finishes' => implode(', ', $regular),
            'extra_finishes' => implode(', ', $extra),
        ];
    }

    /**
     * In this codebase: order detail type 2 = Mylar bag; also allow by mylor plan product image ids.
     */
    private function isMylarDetail(UsCustomerOrderLatestDetails $detail): bool
    {
        if ($detail->type == self::MYLAR_DETAIL_TYPE) {
            return true;
        }
        if (is_mylor_plan_product($detail)) {
            return true;
        }
        return false;
    }
}
