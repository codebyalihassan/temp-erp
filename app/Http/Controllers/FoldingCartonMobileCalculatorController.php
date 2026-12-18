<?php

namespace App\Http\Controllers;

use App\Constants\FoldingFinishingIds;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\UsCustomerOrderImg;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\UpsShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class FoldingCartonMobileCalculatorController extends Controller
{
    /** Folding carton file type on products, materials, and finishes. */
    private const FILE_TYPE = 2;

    public function index()
    {
        return view('vendor.voyager.folding_carton_mobile.index_v2', $this->calculatorViewData());
    }

    public function indexV2()
    {
        return view('vendor.voyager.folding_carton_mobile.index', $this->calculatorViewData());
    }

    private function calculatorViewData(): array
    {
        $products = UsCustomerOrderImg::query()
            ->where('status', 1)
            ->where('type', self::FILE_TYPE)
            ->orderBy('id')
            ->get(['id', 'img_name', 'name', 'dimension_name', 'dimension']);

        $productsPayload = $products->map(function ($product) {
            $dimensionNames = json_decode($product->dimension_name, true);
            if (!is_array($dimensionNames) || empty($dimensionNames)) {
                $dimensionNames = ['L', 'W', 'H'];
            }

            return [
                'id' => (int) $product->id,
                'name' => $product->img_name ?: ('Product #' . $product->id),
                'image' => $product->name ? asset('storage/' . $product->name) : null,
                'dimension_names' => array_values($dimensionNames),
            ];
        })->values();

        $usageSub = DB::table('us_customer_order_latest_details')
            ->select('board_id', DB::raw('COUNT(*) as used_count'))
            ->whereNotNull('board_id')
            ->whereNull('deleted_at')
            ->groupBy('board_id');

        $materialsPayload = UsOrderMaterial::query()
            ->where('us_order_materials.type', self::FILE_TYPE)
            ->where('us_order_materials.active', 1)
            ->leftJoinSub($usageSub, 'material_usage', function ($join) {
                $join->on('us_order_materials.id', '=', 'material_usage.board_id');
            })
            ->orderByDesc(DB::raw('COALESCE(material_usage.used_count, 0)'))
            ->orderBy('us_order_materials.product_name')
            ->get(['us_order_materials.id', 'us_order_materials.product_name', 'us_order_materials.gram'])
            ->map(function ($material) {
                $label = $material->product_name;
                if ($material->gram) {
                    $label .= ' (' . $material->gram . 'g)';
                }

                return [
                    'id' => (int) $material->id,
                    'name' => $label,
                ];
            })
            ->values();

        return [
            'productsPayload' => $productsPayload,
            'materialsPayload' => $materialsPayload,
            'defaultMaterialId' => 123,
        ];
    }

    public function productOptions($id)
    {
        $product = UsCustomerOrderImg::with(['options', 'finishingOptionsPivot'])
            ->where('type', self::FILE_TYPE)
            ->where('status', 1)
            ->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        $dimensionNames = json_decode($product->dimension_name, true);
        if (!is_array($dimensionNames) || empty($dimensionNames)) {
            $dimensionNames = ['L', 'W', 'H'];
        }

        $finishIds = $product->options->pluck('id')->filter()->values()->all();

        $finishesQuery = FinishingOption::with([
            'attribute',
            'children' => function ($q) {
                $q->where('status_active', 1)->orderBy('order_no')->orderBy('name');
            },
        ])
            ->where('file_type', self::FILE_TYPE)
            ->where('pricing', 0)
            ->whereNull('p_finish_id')
            ->where(function ($q) {
                $q->where('status_active', 1)->orWhereNull('status_active');
            })
            ->orderBy('order_no')
            ->orderBy('name');

        if (!empty($finishIds)) {
            $finishesQuery->whereIn('id', $finishIds);
        }

        $selectTypes = $product->options_select_type;
        if (!is_array($selectTypes)) {
            $selectTypes = [];
        }

        $finishes = $finishesQuery->get();

        $priority = FinishingAttribute::query()
            ->orderBy('folding_piriority')
            ->pluck('id')
            ->all();

        $grouped = [];
        foreach ($priority as $attrId) {
            $grouped[$attrId] = [];
        }

        foreach ($finishes as $finish) {
            $attrId = (int) ($finish->finishing_attribute ?: 0);
            if (!isset($grouped[$attrId])) {
                $grouped[$attrId] = [];
            }
            $grouped[$attrId][] = $this->formatFinish($finish, $selectTypes);
        }

        $finishGroups = [];
        foreach ($grouped as $attrId => $items) {
            if (empty($items)) {
                continue;
            }
            $attrName = optional($finishes->firstWhere('finishing_attribute', $attrId))->attribute->name
                ?? 'Finishes';
            $finishGroups[] = [
                'attribute_id' => (int) $attrId,
                'attribute_name' => $attrName,
                'finishes' => $items,
            ];
        }

        return response()->json([
            'success' => true,
            'product' => [
                'id' => (int) $product->id,
                'name' => $product->img_name,
                'dimension_names' => array_values($dimensionNames),
            ],
            'finish_groups' => $finishGroups,
        ]);
    }

    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer',
            'material_id' => 'required|integer',
            'no_of_ups' => 'required|integer|min:1',
            'qty' => 'required|numeric|min:1',
            'dimensions' => 'required|array|min:1',
            'dimensions.*' => 'required|numeric|min:0.001',
            'finishing_ids' => 'nullable|array',
            'finishing_ids.*' => 'integer',
            'upping_source' => 'nullable|string|in:dct,imp',
        ]);

        $product = UsCustomerOrderImg::query()
            ->where('type', self::FILE_TYPE)
            ->where('status', 1)
            ->find($validated['product_id']);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid folding carton product.',
            ], 422);
        }

        $material = UsOrderMaterial::query()
            ->where('type', self::FILE_TYPE)
            ->where('active', 1)
            ->find($validated['material_id']);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid material.',
            ], 422);
        }

        $designCount = (int) $validated['no_of_ups'];
        $qtyPerDesign = (int) $validated['qty'];
        $totalQty = max(1, $designCount * $qtyPerDesign);

        $payload = [
            'product_id' => (int) $product->id,
            'quantity' => $totalQty,
            'qty_per_design' => $qtyPerDesign,
            'no_of_design' => $designCount,
            'upping_source' => ($validated['upping_source'] ?? 'dct') === 'imp' ? 'imp' : 'dct',
            'dimension_values' => array_map('strval', array_values($validated['dimensions'])),
            'finishing_ids' => array_values(array_map('intval', $validated['finishing_ids'] ?? [])),
            'board_id' => (int) $material->id,
            'pantone_colors' => 0,
        ];

        try {
            $apiRequest = Request::create('/api/real-time-uppings', 'POST', [
                'product_id' => $payload['product_id'],
                'quantity' => $payload['quantity'],
                'no_of_design' => $payload['no_of_design'],
                'upping_source' => $payload['upping_source'],
                'dimension_values' => json_encode($payload['dimension_values']),
                'finishing_ids' => $payload['finishing_ids'],
                'board_id' => $payload['board_id'],
            ]);
            $apiRequest->headers->set('Accept', 'application/json');
            $apiRequest->setUserResolver(function () {
                return Auth::user() ?? User::find(1);
            });

            $apiResponse = app(RealTimeUppingController::class)->store($apiRequest);
            $data = json_decode($apiResponse->getContent(), true);
            if (!is_array($data)) {
                $data = ['success' => false, 'message' => 'Invalid upping response.', 'raw' => $apiResponse->getContent()];
            }

            $data['request_payload'] = $payload;

            return response()->json($data, $apiResponse->getStatusCode());
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'request_payload' => $payload,
            ], 500);
        }
    }

    /**
     * Standalone AI unit-price suggestion for the mobile calculator
     * (no saved order detail). Same /predict-tiers service as RFQ.
     */
    public function predictAi(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer',
            'material_id' => 'required|integer',
            'no_of_ups' => 'nullable|integer|min:1',
            'no_of_sku' => 'nullable|integer|min:1',
            'qty' => 'required|numeric|min:1',
            'dimensions' => 'required|array|min:1',
            'dimensions.*' => 'nullable|numeric',
            'finishing_ids' => 'nullable|array',
            'finishing_ids.*' => 'integer',
            'area' => 'nullable|numeric',
            'quantities' => 'nullable|array|size:3',
        ]);

        $product = UsCustomerOrderImg::query()
            ->where('type', self::FILE_TYPE)
            ->where('status', 1)
            ->find($validated['product_id']);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid folding carton product.',
            ], 422);
        }

        $material = UsOrderMaterial::query()
            ->where('type', self::FILE_TYPE)
            ->where('active', 1)
            ->find($validated['material_id']);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid material.',
            ], 422);
        }

        $designCount = (int) ($validated['no_of_ups'] ?? $validated['no_of_sku'] ?? 1);
        $qtyPerDesign = (int) $validated['qty'];
        $totalQty = max(1, $designCount * $qtyPerDesign);

        $dimensionNames = json_decode($product->dimension_name, true);
        if (!is_array($dimensionNames) || empty($dimensionNames)) {
            $dimensionNames = ['L', 'W', 'H'];
        }

        $dims = array_values(array_filter(
            $validated['dimensions'],
            fn ($d) => $d !== null && $d !== '' && is_numeric($d)
        ));

        $finishGroups = $this->finishNamesForAi($validated['finishing_ids'] ?? []);
        $shipment = UpsShipmentService::find(9);

        $payload = [
            'customer_id' => (int) (Auth::id() ?: 0),
            'category' => 'Folding Carton',
            'product_name' => $product->img_name ?? '',
            'material_name' => $material->product_name ?? '',
            'shipment_service' => $shipment->service ?? '9',
            'turnaround_days' => $shipment->time ?? '',
            'dimension_name' => array_values($dimensionNames),
            'dimension' => array_map('strval', $dims),
            'area' => isset($validated['area']) ? (string) round((float) $validated['area'], 2) : null,
            'micron' => null,
            'pantone_colors' => 0,
            'num_skus' => $designCount,
            'finishes' => $finishGroups['finishes'] ?? '',
            'extra_finishes' => $finishGroups['extra_finishes'] ?? '',
            're_order' => false,
            're_order_id' => null,
            'quantities' => [$totalQty, $totalQty, $totalQty],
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
            $ai = $this->requestFoldingAiTiers($predictUrl, $payload);

            if (!$ai) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI service returned no tiers.',
                    'payload' => $payload,
                ], 502);
            }

            $tier = $ai['tiers'][0] ?? (object) [];

            return response()->json([
                'success' => true,
                'payload' => $payload,
                'data' => [
                    'tiers' => [$tier, $tier],
                    'confidence' => $ai['confidence'] ?? null,
                    'model_version' => $ai['model_version'] ?? null,
                    'currency' => $ai['currency'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'AI prediction request failed: ' . $e->getMessage(),
                'payload' => $payload,
            ], 502);
        }
    }

    private function requestFoldingAiTiers(string $predictUrl, array $payload): ?array
    {

        $response = Http::timeout(config('ai_pricing.timeout', 30))
            ->acceptJson()
            ->withHeaders([
                'X-ERP-Secret-Key' => config('ai_pricing.secret_key'),
            ])
            ->post($predictUrl, $payload);

        if (!$response->successful()) {
            return null;
        }

        $data = $response->json();
        if (!is_array($data) || empty($data['tiers']) || !is_array($data['tiers'])) {
            return null;
        }

        return $data;
    }

    /**
     * Same implied pricing finishes the calculator charges (CIP, die making, striping).
     */
    protected function expandPricingFinishIdsForAi(array $finishIds): array
    {
        $ids = $finishIds;
        if (empty($ids)) {
            $ids = [FoldingFinishingIds::CMYK4_0, FoldingFinishingIds::DIE_CUTTING];
        }

        foreach ($ids as $finishId) {
            $finishId = (int) $finishId;
            if (in_array($finishId, [
                FoldingFinishingIds::WHITE,
                FoldingFinishingIds::DROPOFF_UV,
                FoldingFinishingIds::CMYK4_0,
                FoldingFinishingIds::CMYK4_4,
            ], true)) {
                $ids[] = FoldingFinishingIds::CIP_PRINTING;
            }
            if ($finishId === FoldingFinishingIds::DIE_CUTTING) {
                $ids[] = FoldingFinishingIds::STRIPING;
                $ids[] = FoldingFinishingIds::DIE_MAKING;
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    protected function finishNamesForAi(array $finishIds): array
    {
        $ids = $this->expandPricingFinishIdsForAi(
            array_values(array_unique(array_filter(array_map('intval', $finishIds))))
        );

        $finishes = FinishingOption::with('attribute')->whereIn('id', $ids)->get();
        $regular = [];
        $extra = [];
        $pricingIds = onlyPricingFinishIds();

        foreach ($finishes as $finish) {
            $name = $finish->name;
            if (!$name) {
                continue;
            }
            if (in_array((int) $finish->id, $pricingIds, true)) {
                if (!in_array($name, $extra, true)) {
                    $extra[] = $name;
                }
                continue;
            }
            $className = optional($finish->attribute)->class_name;
            if (in_array($className, ['extra_finishes', 'glass'], true)) {
                if (!in_array($name, $extra, true)) {
                    $extra[] = $name;
                }
            } elseif (!in_array($name, $regular, true)) {
                $regular[] = $name;
            }
        }

        return [
            'finishes' => implode(', ', $regular),
            'extra_finishes' => implode(', ', $extra),
        ];
    }

    protected function formatFinish(FinishingOption $finish, array $selectTypes): array
    {
        $selectType = $this->resolveSelectType($finish, $selectTypes);
        $autoSelected = in_array($selectType, ['selected', 'permanent_selected'], true);
        $locked = $selectType === 'permanent_selected';

        $children = $finish->children->map(function ($child) use ($selectTypes) {
            $childType = $this->resolveSelectType($child, $selectTypes);
            $childAuto = in_array($childType, ['selected', 'permanent_selected'], true);

            return [
                'id' => (int) $child->id,
                'name' => $child->display_name ?? $child->name,
                'select_type' => $childType,
                'auto_selected' => $childAuto,
                'locked' => $childType === 'permanent_selected',
            ];
        })->values()->all();

        return [
            'id' => (int) $finish->id,
            'name' => $finish->name,
            'select_type' => $selectType,
            'auto_selected' => $autoSelected,
            'locked' => $locked,
            'default_child_id' => $finish->default_child_id ? (int) $finish->default_child_id : null,
            'children' => $children,
        ];
    }

    protected function resolveSelectType(FinishingOption $finish, array $selectTypes): ?string
    {
        $fromProduct = $selectTypes[$finish->id] ?? $selectTypes[(string) $finish->id] ?? null;
        if (is_string($fromProduct) && $fromProduct !== '') {
            return $fromProduct;
        }

        $fromOption = $finish->select_type ?? null;
        if (is_string($fromOption) && $fromOption !== '') {
            return $fromOption;
        }

        return null;
    }
}
