<?php

namespace App\Http\Controllers\API;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Models\ChinaAiUnitCostApiLog;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\QueryDetailFinishing;
use App\Services\ChinaAiMylarPricingService;
use App\Services\ChinaAiUnitCostQueryService;
use App\Services\CustomMylorBagUsaInMemoryPlanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * China AI Unit Cost API — China prices from AI v2 (predicted + ship + 10%);
 * USA compared via CustomMylorBagUsaInMemoryPlanService; cheaper wins per tier.
 * Does not create or save a query/detail. Request/response still logged.
 */
class ChinaAiUnitCostController extends Controller
{
    private const LOG_TABLE = 'china_ai_unit_cost_api_logs';

    private ?int $apiUserId = null;
    private const DEFAULT_MICRON = 80;
    private const DEFAULT_SHIPMENT_SERVICE_ID = 9;
    private const MYLAR_TYPE = 1;
    private const MYLAR_DETAIL_TYPE = 2;
    private const MYLAR_FINISH_FILE_TYPE = 1;
    private const TIER_MULTIPLIERS = [1 => 1, 2 => 2, 3 => 4];

    public function getUnitCost(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $this->apiUserId = optional($request->user())->id;
        $this->ensureLogTable();

        $creatingCustomer = is_array($request->input('customer')) && $request->input('customer.customer_id') === null;

        $validator = Validator::make($request->all(), [
            'product_id' => [
                'required', 'integer', 'min:1',
                Rule::exists('us_customer_order_img', 'id')
                    ->where('type', self::MYLAR_TYPE)
                    ->where('status', 1)
                    ->where('eligible_for_china_ai', 1),
            ],
            'material_id' => [
                'required', 'integer', 'min:1',
                Rule::exists('us_order_materials', 'id')->where('type', self::MYLAR_TYPE)->where('active', 1),
            ],
            'dimension' => ['required'],
            'no_of_skus' => ['nullable', 'integer', 'min:1', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'finish_ids' => ['required', 'array'],
            'finish_ids.*' => [
                'required', 'integer',
                Rule::exists('finishing_options', 'id')->where('file_type', self::MYLAR_FINISH_FILE_TYPE),
            ],
            'micron' => ['nullable', 'numeric', 'in:' . implode(',', thicknessMicrons())],
            'shipment_service_id' => ['nullable', 'integer', Rule::in(array_keys(ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS))],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'sale_representative_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'customer' => ['nullable', 'array'],
            'customer.customer_id' => ['nullable', 'integer', 'min:1', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'customer.name' => [Rule::requiredIf($creatingCustomer), 'nullable', 'string', 'max:191'],
            'customer.company_name' => ['nullable', 'string', 'max:500'],
            'customer.email' => [Rule::requiredIf($creatingCustomer), 'nullable', 'email', 'max:191'],
            'customer.phone' => ['nullable', 'string', 'max:191'],
            'representative' => ['nullable', 'array'],
            'representative.id' => ['nullable', 'integer', 'min:1', Rule::exists('users', 'id')],
            'job_name' => ['nullable', 'string', 'max:191'],
        ], [
            'product_id.exists' => 'The selected product is not an active mylar product eligible for China AI.',
            'material_id.exists' => 'The selected material is not an active mylar material.',
            'finish_ids.*.exists' => 'Finish id :input does not exist for mylar.',
            'customer_id.exists' => 'The selected customer was not found.',
            'sale_representative_id.exists' => 'The selected sale representative was not found.',
            'customer.customer_id.exists' => 'The selected customer was not found.',
            'representative.id.exists' => 'The selected sale representative was not found.',
            'shipment_service_id.in' => 'Shipment service must be one of: ' . implode(', ', array_keys(ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS)) . '.',
        ]);

        if ($validator->fails()) {
            return $this->respond($request, $startedAt, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $product = $this->resolveProduct($request);
        if (!$product) {
            return $this->respond($request, $startedAt, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => ['product_id' => ['The selected product is not an active mylar product.']],
            ], 422);
        }

        $material = $this->resolveMaterial($request);
        if (!$material) {
            return $this->respond($request, $startedAt, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => ['material_id' => ['The selected material is not an active mylar material.']],
            ], 422, ['product_id' => $product->id]);
        }

        $dimension = $this->parseDimension($request->input('dimension'));
        $expectedDimensions = (int) $product->dimension;
        $dimensionError = null;
        if ($dimension === null) {
            $dimensionError = 'Dimension must contain only positive numbers, e.g. "3 x 4 x 2".';
        } elseif ($expectedDimensions > 0 && count($dimension) !== $expectedDimensions) {
            $dimensionNames = json_decode($product->dimension_name ?? '[]', true) ?: [];
            $dimensionError = sprintf(
                'Dimension must have exactly %d values for %s%s.',
                $expectedDimensions,
                $product->img_name,
                $dimensionNames ? ' (' . implode(' x ', $dimensionNames) . ')' : ''
            );
        } elseif ($expectedDimensions <= 0 && (count($dimension) < 2 || count($dimension) > 3)) {
            $dimensionError = 'Dimension must have 2 or 3 values, e.g. "3 x 4 x 2".';
        }

        if ($dimensionError !== null) {
            return $this->respond($request, $startedAt, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => ['dimension' => [$dimensionError]],
            ], 422, ['product_id' => $product->id, 'material_id' => $material->id]);
        }

        $finishIds = $this->resolveFinishIds($request);
        $quantity = (int) $request->input('quantity');
        $noOfSkus = max(1, (int) ($request->input('no_of_skus') ?? 1));
        $micron = $request->filled('micron') ? (float) $request->input('micron') : (float) self::DEFAULT_MICRON;
        $shipmentServiceId = $request->filled('shipment_service_id')
            ? (int) $request->input('shipment_service_id')
            : self::DEFAULT_SHIPMENT_SERVICE_ID;
        $context = ['product_id' => $product->id, 'material_id' => $material->id];

        $customerId = is_array($request->input('customer'))
            ? $request->input('customer.customer_id')
            : $request->input('customer_id');
        $saleRepresentativeId = $request->input('representative.id')
            ?? $request->input('sale_representative_id');
        $jobName = $request->filled('job_name')
            ? (string) $request->input('job_name')
            : trim($product->img_name . ' ' . implode(' x ', $dimension));

        try {
            $built = $this->buildInMemoryDetail(
                $product,
                $material,
                $dimension,
                $micron,
                $quantity,
                $noOfSkus,
                $finishIds,
                $shipmentServiceId
            );
        } catch (\Throwable $e) {
            Log::error('ChinaAiUnitCostController in-memory detail build failed', [
                'error' => $e->getMessage(),
                'at' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return $this->respond($request, $startedAt, [
                'status' => 'error',
                'message' => $e->getMessage() ?: 'Unable to build pricing detail.',
            ], 400, $context + [
                'query_info' => $this->buildQueryInfoSnapshot(
                    $request,
                    $product,
                    $material,
                    $dimension,
                    $micron,
                    $quantity,
                    $noOfSkus,
                    $finishIds,
                    $shipmentServiceId,
                    $customerId,
                    $saleRepresentativeId,
                    $jobName,
                    null
                ),
            ]);
        }

        $detail = $built['detail'];
        $skuqty = $built['skuqty'];
        $qtysInput = $built['qtys'];
        $queryInfo = $this->buildQueryInfoSnapshot(
            $request,
            $product,
            $material,
            $dimension,
            $micron,
            $quantity,
            $noOfSkus,
            $finishIds,
            $shipmentServiceId,
            $customerId,
            $saleRepresentativeId,
            $jobName,
            $detail,
            $skuqty,
            $qtysInput
        );
        $context['query_info'] = $queryInfo;

        // China AI v2 quote — china side of pricing_options MUST use these finals (not slab set_price).
        $aiBreakdown = null;
        /** @var ChinaAiMylarPricingService $chinaAi */
        $chinaAi = app(ChinaAiMylarPricingService::class);
        try {
            $tierTotalQtys = array_values(array_map('intval', $qtysInput));
            while (count($tierTotalQtys) < 3) {
                $tierTotalQtys[] = (int) ($tierTotalQtys[0] ?? ($quantity * $noOfSkus));
            }
            $tierTotalQtys = array_slice($tierTotalQtys, 0, 3);

            $aiQuote = $chinaAi->quote(
                $product,
                $material,
                array_values($dimension),
                $micron,
                $quantity,
                $noOfSkus,
                $finishIds,
                $detail->zipper ? (string) $detail->zipper : null,
                null,
                null,
                $shipmentServiceId,
                $tierTotalQtys
            );
            $context['ai_payload'] = json_decode(json_encode($aiQuote['ai_payload'] ?? null), true);
            $context['ai_response'] = json_decode(json_encode(
                $aiQuote['ai_response'] ?? null
            ), true);

            if (empty($aiQuote['ok']) || empty($context['ai_response']['tiers'])) {
                return $this->respond($request, $startedAt, [
                    'status' => 'error',
                    'message' => $aiQuote['body']['message'] ?? 'Unable to get China AI unit cost.',
                ], (int) ($aiQuote['status'] ?? 502), $context + [
                    'calculation' => ['ai' => ['status' => 'error', 'message' => $aiQuote['body']['message'] ?? null]],
                    'query_info' => $queryInfo,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('ChinaAiUnitCostController AI quote failed', ['error' => $e->getMessage()]);

            return $this->respond($request, $startedAt, [
                'status' => 'error',
                'message' => 'Unable to calculate the unit cost right now. Please try again later.',
                'error' => $e->getMessage(),
            ], 500, $context + [
                'calculation' => ['ai' => ['status' => 'error', 'message' => $e->getMessage()]],
                'query_info' => $queryInfo,
            ]);
        }

        try {
            $pricingOptions = [];
            $tierSourcesByService = [];
            $aiDataPayload = is_array($context['ai_payload']['data'] ?? null)
                ? $context['ai_payload']['data']
                : [];
            $aiResponse = is_array($context['ai_response']) ? $context['ai_response'] : [];

            foreach (ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS as $serviceId => $turnaroundTime) {
                // China = AI predicted + shipment(service) + 10%
                $chinaTiers = $chinaAi->priceAiResponseTiersForShipment(
                    $aiResponse,
                    $aiDataPayload,
                    $product,
                    $material,
                    array_values($dimension),
                    $micron,
                    (int) $serviceId
                );

                // USA = same in-memory USA plan as CustomMylorBag (for cheaper pick only)
                $usaPriced = $this->usaUnitsInMemory($detail, $skuqty, $qtysInput, (int) $serviceId);

                $tiers = [];
                $sources = [];
                foreach (self::TIER_MULTIPLIERS as $tier => $multiplier) {
                    $idx = $tier - 1;
                    $tierQty = (int) ($qtysInput[$idx] ?? ($quantity * $multiplier * $noOfSkus));
                    $china = $chinaTiers[$idx] ?? null;
                    $chinaUnit = is_array($china) ? round((float) $china['final_unit_cost'], 4) : null;
                    $chinaTotal = is_array($china)
                        ? (float) ($china['total_price'] ?? round($chinaUnit * $tierQty, 2))
                        : null;

                    $usaUnit = isset($usaPriced['unit'][$idx]) ? round((float) $usaPriced['unit'][$idx], 4) : 0.0;
                    $usaTotal = isset($usaPriced['total'][$idx]) ? (float) $usaPriced['total'][$idx] : 0.0;

                    if ($usaUnit > 0 && $chinaUnit !== null && $usaUnit < $chinaUnit) {
                        $unitCost = $usaUnit;
                        $totalPrice = $usaTotal > 0 ? $usaTotal : round($usaUnit * $tierQty, 3);
                        $source = 'usa';
                    } else {
                        $unitCost = $chinaUnit;
                        $totalPrice = $chinaTotal;
                        $source = 'china';
                    }

                    if (($totalPrice === null || $totalPrice <= 0) && $unitCost !== null && $tierQty > 0) {
                        $totalPrice = round($unitCost * $tierQty, 3);
                    }

                    $tiers[] = [
                        'tier' => $tier,
                        'qty' => is_array($china) ? (int) ($china['qty'] ?? $tierQty) : $tierQty,
                        'currency' => 'USD',
                        'unit_cost' => $unitCost,
                        'total_price' => $totalPrice,
                        'source' => $source,
                    ];
                    $sources[$idx] = $source;
                }

                $pricingOptions[] = [
                    'turnaround_time' => $turnaroundTime,
                    'tiers' => $tiers,
                ];
                $tierSourcesByService[$serviceId] = $sources;
            }

            // ai:{} = China AI breakdown for saved shipment service (tier 1 = requested qty)
            $aiForSaved = $chinaAi->priceAiResponseTiersForShipment(
                $aiResponse,
                $aiDataPayload,
                $product,
                $material,
                array_values($dimension),
                $micron,
                $shipmentServiceId
            );
            $aiTier1 = $aiForSaved[0] ?? null;
            $aiBreakdown = is_array($aiTier1) ? [
                'qty' => $aiTier1['qty'] ?? ($quantity * $noOfSkus),
                'shipment_service_id' => $shipmentServiceId,
                'unit_cost' => $aiTier1['unit_cost'] ?? null,
                'shipment_cost' => $aiTier1['shipment_cost'] ?? null,
                'unit_cost_with_shipment' => $aiTier1['unit_cost_with_shipment'] ?? null,
                'premium_percent' => $aiTier1['premium_percent'] ?? (float) ChinaAiMylarPricingService::MIN_PREMIUM_PERCENT,
                'final_unit_cost' => $aiTier1['final_unit_cost'] ?? null,
                'total_price' => $aiTier1['total_price'] ?? null,
                'tiers' => $aiForSaved,
            ] : [
                'status' => 'error',
                'message' => 'AI tier pricing unavailable for saved shipment service.',
            ];
        } catch (\Throwable $e) {
            Log::error('ChinaAiUnitCostController pricing failed', [
                'error' => $e->getMessage(),
                'at' => $e->getFile() . ':' . $e->getLine(),
                'trace' => $this->appTrace($e),
            ]);

            return $this->respond($request, $startedAt, [
                'status' => 'error',
                'message' => 'Unable to calculate the unit cost right now. Please try again later.',
                'error' => $e->getMessage(),
            ], 500, $context + [
                'calculation' => [
                    'exception' => $e->getMessage(),
                    'ai' => $aiBreakdown,
                ],
                'query_info' => $queryInfo,
            ]);
        }

        $finishNames = $queryInfo['finishes'] ?? [];

        $publicPricingOptions = $this->publicPricingOptions($pricingOptions);
        $preferred = $this->tierPricesForShipment($pricingOptions, $shipmentServiceId);

        $context['calculation'] = [
            'source' => 'china_ai_v2_plus_usa_compare',
            'saved_shipment_service_id' => $shipmentServiceId,
            'pricing_options' => $pricingOptions,
            'tier_sources' => $tierSourcesByService,
            'ai' => $aiBreakdown,
        ];
        $context['final_unit_cost'] = $preferred[1]['unit_cost'] ?? null;
        $context['query_info'] = $queryInfo;

        return $this->respond($request, $startedAt, [
            'status' => 'success',
            'data' => [
                'product' => $product->img_name,
                'product_id' => (int) $product->id,
                'material' => $material->product_name,
                'material_id' => (int) $material->id,
                'dimension' => implode(' x ', $dimension),
                'micron' => $micron,
                'no_of_skus' => $noOfSkus,
                'quantity' => $quantity,
                'total_quantity' => $quantity * $noOfSkus,
                'finishes' => $finishNames,
                'finish_ids' => $finishIds,
                'pricing_options' => $publicPricingOptions,
            ],
        ], 200, $context);
    }

    /**
     * Full in-memory query/detail snapshot for china_ai_unit_cost_api_logs.
     *
     * @param  float[]  $dimension
     * @param  int[]  $finishIds
     * @param  array<int, int[]>|null  $skuqty
     * @param  int[]|null  $qtysInput
     */
    private function buildQueryInfoSnapshot(
        Request $request,
        UsCustomerOrderImg $product,
        UsOrderMaterial $material,
        array $dimension,
        float $micron,
        int $quantity,
        int $noOfSkus,
        array $finishIds,
        int $shipmentServiceId,
        $customerId,
        $saleRepresentativeId,
        string $jobName,
        ?UsCustomerOrderLatestDetails $detail = null,
        ?array $skuqty = null,
        ?array $qtysInput = null
    ): array {
        $finishOptions = FinishingOption::whereIn('id', $finishIds ?: [0])
            ->orderBy('order_no')
            ->get(['id', 'name', 'finishing_attribute', 'file_type']);

        $finishNames = $finishOptions->pluck('name')->values()->all();
        $allFinishing = $finishOptions->map(function (FinishingOption $opt) {
            return [
                'id' => (int) $opt->id,
                'name' => $opt->name,
                'finishing_attribute' => $opt->finishing_attribute,
            ];
        })->values()->all();

        $decodeJson = static function ($value) {
            if (is_array($value)) {
                return $value;
            }
            if ($value === null || $value === '') {
                return null;
            }
            if (is_string($value)) {
                $decoded = json_decode($value, true);

                return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
            }

            return $value;
        };

        $extraFinishes = $detail ? $decodeJson($detail->extra_finishes) : null;
        $first = $detail ? $decodeJson($detail->first) : null;
        $pasting = $detail ? $decodeJson($detail->pasting) : null;
        $glass = $detail ? $decodeJson($detail->glass) : null;

        return [
            'product_id' => (int) $product->id,
            'product' => $product->img_name,
            'material_id' => (int) $material->id,
            'material' => $material->product_name,
            'board_id' => (int) $material->id,
            'imageid' => (int) $product->id,
            'dimension' => array_values($dimension),
            'dimensionall' => array_values($dimension),
            'micron' => $micron,
            'micro' => $micron,
            'mil' => $detail ? (float) $detail->thickness_mil : round($micron / 25.4, 3),
            'no_of_skus' => $noOfSkus,
            'no_of_sku' => $noOfSkus,
            'quantity' => $quantity,
            'qtys' => $qtysInput ?? [
                $quantity * $noOfSkus,
                $quantity * 2 * $noOfSkus,
                $quantity * 4 * $noOfSkus,
            ],
            'sku_qty' => $skuqty,
            'sku_qty1' => $detail ? $decodeJson($detail->sku_qty1) : ($skuqty[1] ?? null),
            'sku_qty2' => $detail ? $decodeJson($detail->sku_qty2) : ($skuqty[2] ?? null),
            'sku_qty3' => $detail ? $decodeJson($detail->sku_qty3) : ($skuqty[3] ?? null),
            'shipment_service_id' => $shipmentServiceId,
            'ship' => $shipmentServiceId,
            'job_name' => $jobName,
            'customer_id' => $customerId === null ? null : (int) $customerId,
            'sale_representative_id' => $saleRepresentativeId === null ? null : (int) $saleRepresentativeId,
            'customer' => $request->input('customer'),
            'representative' => $request->input('representative'),
            'finish_ids' => array_values(array_map('intval', $finishIds)),
            'finishes' => $finishNames,
            'all_finishing' => $allFinishing,
            'extra_finishes' => $extraFinishes,
            'first' => $first,
            'pasting' => $pasting,
            'glass' => $glass,
            'zipper' => $detail?->zipper,
            'hanghole' => $detail ? (int) ($detail->hanghole ?? 0) : 0,
            'hole' => $detail?->hole,
            'tear_notch' => $detail ? (int) ($detail->tear_notch ?? 0) : 0,
            'type' => self::MYLAR_DETAIL_TYPE,
            'unit' => $detail?->unit ?? 'mm',
            'area' => $detail?->area,
            'weight' => $detail?->weight,
            'wps' => $detail?->wps,
            'production_country' => $detail?->production_country ?? 2,
        ];
    }

    /**
     * Build UsCustomerOrderLatestDetails in memory (no DB write) — same technique as
     * CustomMylorBagPriceController::calculate.
     *
     * @param  float[]  $dimension
     * @param  int[]  $finishIds
     * @return array{detail: UsCustomerOrderLatestDetails, skuqty: array<int, int[]>, qtys: int[]}
     */
    private function buildInMemoryDetail(
        UsCustomerOrderImg $product,
        UsOrderMaterial $material,
        array $dimension,
        float $micron,
        int $quantity,
        int $noOfSkus,
        array $finishIds,
        int $shipmentServiceId
    ): array {
        $noOfSkus = max(1, $noOfSkus);
        $quantity = max(1, $quantity);

        $qtysInput = [];
        $skuqty = [];
        foreach (self::TIER_MULTIPLIERS as $tier => $multiplier) {
            $perSku = $quantity * $multiplier;
            $totalQty = $perSku * $noOfSkus;
            $qtysInput[] = $totalQty;
            $skuqty[$tier] = array_fill(0, $noOfSkus, $perSku);
        }

        $detail = new UsCustomerOrderLatestDetails();
        $detail->type = self::MYLAR_DETAIL_TYPE;
        $detail->image = $product->id;
        $detail->dimension = json_encode(array_values($dimension));
        $detail->board_id = $material->id;
        $detail->no_of_qty = $noOfSkus;
        $detail->ups_service = $shipmentServiceId;
        $detail->thickness_micro = $micron;
        $detail->thickness_mil = round($micron / 25.4, 3);
        $detail->unit = 'mm';
        $detail->production_country = 2;
        $detail->shipping = 0;
        $detail->shipping_charges = 0;
        $detail->sku_qty1 = json_encode($skuqty[1] ?? []);
        $detail->sku_qty2 = json_encode($skuqty[2] ?? $skuqty[1] ?? []);
        $detail->sku_qty3 = json_encode($skuqty[3] ?? $skuqty[2] ?? $skuqty[1] ?? []);

        $detail->setRelation('material', $material);
        $detail->setRelation('usOrderdelImg', $product);

        $this->applyFinishesInMemory($detail, $finishIds);

        try {
            $detail->area = $detail->area_calculate_check;
        } catch (\Throwable $e) {
            // Area is optional for pricing; weight_calculate will still run.
        }

        weight_calculate_single_detail($detail);

        return [
            'detail' => $detail,
            'skuqty' => $skuqty,
            'qtys' => $qtysInput,
        ];
    }

    /**
     * Apply finish_ids onto the in-memory detail (columns + all_finishing relation). No DB writes.
     *
     * @param  int[]  $finishIds
     */
    private function applyFinishesInMemory(UsCustomerOrderLatestDetails $detail, array $finishIds): void
    {
        $finishIds = array_values(array_unique(array_filter(array_map('intval', $finishIds))));

        $finishingOptions = FinishingOption::whereIn('id', $finishIds ?: [0])
            ->where('file_type', self::MYLAR_FINISH_FILE_TYPE)
            ->get();

        if ($finishingOptions->isEmpty() && $finishIds !== []) {
            throw new \RuntimeException('No valid mylar finishes found for the given finish_ids.');
        }

        $finishesByAttribute = $finishingOptions->groupBy('finishing_attribute')->map(function ($items) {
            return $items->pluck('name')->values()->all();
        })->toArray();

        $saveColumns = FinishingAttribute::whereIn('id', array_keys($finishesByAttribute))
            ->pluck('save_column_name', 'id')
            ->toArray();

        $newFinishes = [];
        foreach ($finishesByAttribute as $attrId => $names) {
            $col = $saveColumns[$attrId] ?? null;
            if (!$col) {
                continue;
            }
            $newFinishes[$col] = isset($newFinishes[$col])
                ? array_merge($newFinishes[$col], $names)
                : $names;
        }

        $detail->hanghole = 0;
        $detail->tear_notch = 0;
        $detail->hole = null;

        if (!empty($newFinishes['tear_notch']) && containsYes($newFinishes['tear_notch'])) {
            $detail->tear_notch = 1;
        }
        if (!empty($newFinishes['hanghole']) && containsYes($newFinishes['hanghole'])) {
            $detail->hanghole = 1;
            removeYes($newFinishes['hanghole']);
            if (!empty($newFinishes['hanghole'][0])) {
                $detail->hole = $newFinishes['hanghole'][0] ?? null;
            } else {
                throw new \RuntimeException('Hang Hole Type Not Selected');
            }
        }

        $detail->first = json_encode($newFinishes['first'] ?? null);
        $detail->pasting = json_encode($newFinishes['pasting'] ?? null);
        $detail->glass = json_encode($newFinishes['glass'] ?? null);
        $detail->extra_finishes = json_encode($newFinishes['extra_finishes'] ?? null);
        $detail->zipper = $newFinishes['zipper'][0] ?? null;

        $finishingModels = collect();
        foreach ($finishingOptions as $option) {
            $row = new QueryDetailFinishing();
            $row->finishing_id = (int) $option->id;
            $row->value = null;
            $row->status = 1;
            $finishingModels->push($row);
        }
        $detail->setRelation('all_finishing', $finishingModels);
    }

    /**
     * USA in-memory plan units only (CustomMylorBagUsaInMemoryPlanService) — used to pick cheaper vs China AI.
     *
     * @param  array<int, int[]>  $skuqty
     * @param  int[]  $qtysInput
     * @return array{unit: float[], total: float[]}
     */
    private function usaUnitsInMemory(
        UsCustomerOrderLatestDetails $detail,
        array $skuqty,
        array $qtysInput,
        int $shipmentServiceId
    ): array {
        $usaService = app(CustomMylorBagUsaInMemoryPlanService::class);
        $allUsaUnit = [];
        $allUsaTotal = [];

        $chunks = array_chunk(array_values($qtysInput), 3);
        foreach ($chunks as $chunkIdx => $chunkQtys) {
            while (count($chunkQtys) < 3) {
                $chunkQtys[] = end($chunkQtys);
            }

            $d = clone $detail;
            $d->ups_service = $shipmentServiceId;
            $d->sku_qty1 = json_encode($skuqty[($chunkIdx * 3) + 1] ?? $skuqty[array_key_last($skuqty)]);
            $d->sku_qty2 = json_encode($skuqty[($chunkIdx * 3) + 2] ?? $skuqty[array_key_last($skuqty)]);
            $d->sku_qty3 = json_encode($skuqty[($chunkIdx * 3) + 3] ?? $skuqty[array_key_last($skuqty)]);

            $d->setRelation('all_finishing', $detail->getRelation('all_finishing'));
            $d->setRelation('material', $detail->getRelation('material'));
            $usOrderImg = UsCustomerOrderImg::find((int) ($d->image ?? 0));
            if ($usOrderImg) {
                $d->setRelation('usOrderdelImg', $usOrderImg);
            }

            weight_calculate_single_detail($d);

            $usaResult = $usaService->calculateUsaPrice($d);
            $chunkDataUsa = (($usaResult['status'] ?? false) === true)
                ? ($usaResult['data_usa'] ?? null)
                : null;

            $actualCount = count(array_chunk(array_values($qtysInput), 3)[$chunkIdx]);
            for ($i = 0; $i < $actualCount; $i++) {
                $globalIdx = ($chunkIdx * 3) + $i;
                $allUsaUnit[$globalIdx] = (float) ($chunkDataUsa['unit_price'][$i] ?? 0);
                $allUsaTotal[$globalIdx] = (float) ($chunkDataUsa['product_cost'][$i] ?? 0);
            }
        }

        return [
            'unit' => $allUsaUnit,
            'total' => $allUsaTotal,
        ];
    }

    /**
     * Public response only includes the requested (tier 1) qty/unit/total.
     * Options are sorted fastest→slowest; a slower option is hidden when its unit cost
     * is not cheaper than a faster option already shown.
     *
     * @param  array<int, array{turnaround_time: string, tiers: array}>  $pricingOptions
     * @return array<int, array{turnaround_time: string, tiers: array}>
     */
    private function publicPricingOptions(array $pricingOptions): array
    {
        $turnaroundOrder = [
            ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS[9] => 1,
            ChinaAiUnitCostQueryService::TURNAROUND_20_22 => 2,
            ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS[2] => 3,
        ];

        $options = [];
        foreach ($pricingOptions as $option) {
            $tiers = [];
            foreach ($option['tiers'] ?? [] as $index => $tier) {
                if (!is_array($tier)) {
                    continue;
                }
                $tierNumber = (int) ($tier['tier'] ?? ($index + 1));
                if ($tierNumber !== 1) {
                    continue;
                }

                $public = [
                    'qty' => $tier['qty'] ?? null,
                    'currency' => $tier['currency'] ?? 'USD',
                    'unit_cost' => $tier['unit_cost'] ?? null,
                    'total_price' => $tier['total_price'] ?? null,
                ];
                if (isset($tier['tier'])) {
                    $public['tier'] = $tierNumber;
                }
                $tiers[] = $public;
            }

            if ($tiers === []) {
                continue;
            }

            $options[] = [
                'turnaround_time' => $option['turnaround_time'],
                'tiers' => $tiers,
            ];
        }

        usort($options, static function (array $a, array $b) use ($turnaroundOrder) {
            $left = $turnaroundOrder[$a['turnaround_time']] ?? 99;
            $right = $turnaroundOrder[$b['turnaround_time']] ?? 99;

            return $left <=> $right;
        });

        $visible = [];
        $bestUnitCost = null;
        foreach ($options as $option) {
            $unitCost = $option['tiers'][0]['unit_cost'] ?? null;
            if ($unitCost === null || !is_numeric($unitCost)) {
                continue;
            }
            $unitCost = (float) $unitCost;

            if ($bestUnitCost !== null && $unitCost >= $bestUnitCost) {
                continue;
            }

            $visible[] = $option;
            $bestUnitCost = $unitCost;
        }

        return $visible;
    }

    /**
     * @param  array<int, array{turnaround_time: string, tiers: array}>  $pricingOptions
     * @return array<int, array{unit_cost: float|null, total_price: float|int|null}>
     */
    private function tierPricesForShipment(array $pricingOptions, int $shipmentServiceId): array
    {
        $turnaround = ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS[$shipmentServiceId] ?? null;
        $option = collect($pricingOptions)->firstWhere('turnaround_time', $turnaround);
        $tierPrices = [];
        foreach (self::TIER_MULTIPLIERS as $tier => $multiplier) {
            $priced = $option['tiers'][$tier - 1] ?? [];
            $tierPrices[$tier] = [
                'unit_cost' => $priced['unit_cost'] ?? null,
                'total_price' => $priced['total_price'] ?? null,
            ];
        }

        return $tierPrices;
    }

    /**
     * @return string[]
     */
    private function appTrace(\Throwable $e): array
    {
        $frames = [];
        foreach ($e->getTrace() as $frame) {
            $file = $frame['file'] ?? '';
            if ($file !== '' && strpos(str_replace('\\', '/', $file), '/app/') !== false) {
                $frames[] = basename($file) . ':' . ($frame['line'] ?? '?') . ' ' . ($frame['function'] ?? '');
            }
        }

        return array_slice($frames, 0, 15);
    }

    private function resolveProduct(Request $request): ?UsCustomerOrderImg
    {
        $query = UsCustomerOrderImg::query()
            ->where('type', self::MYLAR_TYPE)
            ->where('status', 1)
            ->where('eligible_for_china_ai', 1);

        if ($request->filled('product_id')) {
            return $query->find((int) $request->input('product_id'));
        }

        return $query->where('img_name', trim((string) $request->input('product')))->first();
    }

    private function resolveMaterial(Request $request): ?UsOrderMaterial
    {
        $query = UsOrderMaterial::query()
            ->where('type', self::MYLAR_TYPE)
            ->where('active', 1);

        if ($request->filled('material_id')) {
            return $query->find((int) $request->input('material_id'));
        }

        return $query->where('product_name', trim((string) $request->input('material')))->first();
    }

    /**
     * @return float[]|null
     */
    private function parseDimension($raw): ?array
    {
        $parts = is_array($raw)
            ? array_values($raw)
            : preg_split('/\s*(?:x|×|\*|,)\s*/iu', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($parts) || empty($parts)) {
            return null;
        }

        $dimension = [];
        foreach ($parts as $part) {
            if (!is_numeric($part) || (float) $part <= 0) {
                return null;
            }
            $dimension[] = (float) $part;
        }

        return $dimension;
    }

    /**
     * @return int[]
     */
    private function resolveFinishIds(Request $request): array
    {
        $ids = array_filter(array_map('intval', (array) $request->input('finish_ids', [])));

        if (empty($ids)) {
            $names = array_filter(array_map(function ($name) {
                return trim((string) $name);
            }, (array) $request->input('finishes', [])));

            if (!empty($names)) {
                $ids = FinishingOption::query()
                    ->where('file_type', self::MYLAR_FINISH_FILE_TYPE)
                    ->whereIn('name', $names)
                    ->pluck('id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->all();
            }
        }

        return array_values(array_unique($ids));
    }

    private function respond(Request $request, float $startedAt, array $body, int $status, array $context = []): JsonResponse
    {
        $log = $this->writeLog($request, $body, $status, $startedAt, $context);
        if ($log) {
            $body['reference_id'] = (int) $log->id;
        }

        return response()->json($body, $status);
    }

    private function writeLog(Request $request, array $body, int $status, float $startedAt, array $context): ?ChinaAiUnitCostApiLog
    {
        try {
            $info = is_array($context['query_info'] ?? null) ? $context['query_info'] : [];
            $log = $context['pricing_log'] ?? new ChinaAiUnitCostApiLog();
            $log->fill([
                'user_id' => $this->apiUserId,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'product_id' => $context['product_id'] ?? ($info['product_id'] ?? null),
                'material_id' => $context['material_id'] ?? ($info['material_id'] ?? null),
                'quantity' => $request->filled('quantity') && is_numeric($request->input('quantity'))
                    ? (int) $request->input('quantity')
                    : ($info['quantity'] ?? null),
                'no_of_skus' => $info['no_of_skus'] ?? null,
                'micron' => $info['micron'] ?? null,
                'mil' => $info['mil'] ?? null,
                'shipment_service_id' => $info['shipment_service_id'] ?? null,
                'customer_id' => $info['customer_id'] ?? null,
                'sale_representative_id' => $info['sale_representative_id'] ?? null,
                'job_name' => $info['job_name'] ?? null,
                'dimension' => $info['dimension'] ?? null,
                'qtys' => $info['qtys'] ?? null,
                'finish_ids' => $info['finish_ids'] ?? null,
                'finishes' => $info['finishes'] ?? null,
                'all_finishing' => $info['all_finishing'] ?? null,
                'extra_finishes' => $info['extra_finishes'] ?? null,
                'first' => $info['first'] ?? null,
                'pasting' => $info['pasting'] ?? null,
                'glass' => $info['glass'] ?? null,
                'zipper' => $info['zipper'] ?? null,
                'hanghole' => $info['hanghole'] ?? null,
                'hole' => $info['hole'] ?? null,
                'tear_notch' => $info['tear_notch'] ?? null,
                'sku_qty1' => $info['sku_qty1'] ?? null,
                'sku_qty2' => $info['sku_qty2'] ?? null,
                'sku_qty3' => $info['sku_qty3'] ?? null,
                'query_info' => $info !== [] ? $info : null,
                'final_unit_cost' => $context['final_unit_cost'] ?? null,
                'query_id' => $context['query_id'] ?? null,
                'query_detail_id' => $context['query_detail_id'] ?? null,
                'query_error' => $context['query_error'] ?? null,
                'request_payload' => $request->except(['token']),
                'calculation' => $context['calculation'] ?? null,
                'response_payload' => $body,
                'response_status' => $status,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            // Set AI fields explicitly so the complete posted body is never dropped by fill()
            $log->ai_payload = $context['ai_payload'] ?? null;
            $log->ai_response = $context['ai_response'] ?? null;
            $log->save();

            return $log;
        } catch (\Throwable $e) {
            Log::error('china_ai_unit_cost_api_logs save failed', [
                'response_status' => $status,
                'exception' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function ensureLogTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }

        try {
            if (!Schema::hasTable(self::LOG_TABLE)) {
                Schema::create(self::LOG_TABLE, function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('ip_address', 45)->nullable();
                    $table->string('user_agent', 500)->nullable();
                    $table->unsignedInteger('product_id')->nullable()->index();
                    $table->unsignedInteger('material_id')->nullable()->index();
                    $table->unsignedBigInteger('quantity')->nullable();
                    $table->unsignedInteger('no_of_skus')->nullable();
                    $table->decimal('micron', 10, 3)->nullable();
                    $table->decimal('mil', 10, 3)->nullable();
                    $table->unsignedInteger('shipment_service_id')->nullable()->index();
                    $table->unsignedBigInteger('customer_id')->nullable()->index();
                    $table->unsignedBigInteger('sale_representative_id')->nullable()->index();
                    $table->string('job_name', 191)->nullable();
                    $table->json('dimension')->nullable();
                    $table->json('qtys')->nullable();
                    $table->json('finish_ids')->nullable();
                    $table->json('finishes')->nullable();
                    $table->json('all_finishing')->nullable();
                    $table->json('extra_finishes')->nullable();
                    $table->json('first')->nullable();
                    $table->json('pasting')->nullable();
                    $table->json('glass')->nullable();
                    $table->string('zipper', 191)->nullable();
                    $table->unsignedTinyInteger('hanghole')->nullable();
                    $table->string('hole', 191)->nullable();
                    $table->unsignedTinyInteger('tear_notch')->nullable();
                    $table->json('sku_qty1')->nullable();
                    $table->json('sku_qty2')->nullable();
                    $table->json('sku_qty3')->nullable();
                    $table->json('query_info')->nullable();
                    $table->decimal('final_unit_cost', 14, 4)->nullable();
                    $table->unsignedBigInteger('query_id')->nullable()->index();
                    $table->unsignedBigInteger('query_detail_id')->nullable()->index();
                    $table->text('query_error')->nullable();
                    $table->json('request_payload')->nullable();
                    $table->json('ai_payload')->nullable();
                    $table->json('ai_response')->nullable();
                    $table->json('calculation')->nullable();
                    $table->json('response_payload')->nullable();
                    $table->unsignedSmallInteger('response_status')->nullable()->index();
                    $table->unsignedInteger('duration_ms')->nullable();
                    $table->timestamps();
                });
            } else {
                $columns = [
                    'query_id' => fn (Blueprint $t) => $t->unsignedBigInteger('query_id')->nullable()->index(),
                    'query_detail_id' => fn (Blueprint $t) => $t->unsignedBigInteger('query_detail_id')->nullable()->index(),
                    'query_error' => fn (Blueprint $t) => $t->text('query_error')->nullable(),
                    'no_of_skus' => fn (Blueprint $t) => $t->unsignedInteger('no_of_skus')->nullable(),
                    'micron' => fn (Blueprint $t) => $t->decimal('micron', 10, 3)->nullable(),
                    'mil' => fn (Blueprint $t) => $t->decimal('mil', 10, 3)->nullable(),
                    'shipment_service_id' => fn (Blueprint $t) => $t->unsignedInteger('shipment_service_id')->nullable()->index(),
                    'customer_id' => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->nullable()->index(),
                    'sale_representative_id' => fn (Blueprint $t) => $t->unsignedBigInteger('sale_representative_id')->nullable()->index(),
                    'job_name' => fn (Blueprint $t) => $t->string('job_name', 191)->nullable(),
                    'dimension' => fn (Blueprint $t) => $t->json('dimension')->nullable(),
                    'qtys' => fn (Blueprint $t) => $t->json('qtys')->nullable(),
                    'finish_ids' => fn (Blueprint $t) => $t->json('finish_ids')->nullable(),
                    'finishes' => fn (Blueprint $t) => $t->json('finishes')->nullable(),
                    'all_finishing' => fn (Blueprint $t) => $t->json('all_finishing')->nullable(),
                    'extra_finishes' => fn (Blueprint $t) => $t->json('extra_finishes')->nullable(),
                    'first' => fn (Blueprint $t) => $t->json('first')->nullable(),
                    'pasting' => fn (Blueprint $t) => $t->json('pasting')->nullable(),
                    'glass' => fn (Blueprint $t) => $t->json('glass')->nullable(),
                    'zipper' => fn (Blueprint $t) => $t->string('zipper', 191)->nullable(),
                    'hanghole' => fn (Blueprint $t) => $t->unsignedTinyInteger('hanghole')->nullable(),
                    'hole' => fn (Blueprint $t) => $t->string('hole', 191)->nullable(),
                    'tear_notch' => fn (Blueprint $t) => $t->unsignedTinyInteger('tear_notch')->nullable(),
                    'sku_qty1' => fn (Blueprint $t) => $t->json('sku_qty1')->nullable(),
                    'sku_qty2' => fn (Blueprint $t) => $t->json('sku_qty2')->nullable(),
                    'sku_qty3' => fn (Blueprint $t) => $t->json('sku_qty3')->nullable(),
                    'query_info' => fn (Blueprint $t) => $t->json('query_info')->nullable(),
                    'ai_response' => fn (Blueprint $t) => $t->json('ai_response')->nullable(),
                ];

                foreach ($columns as $name => $define) {
                    if (!Schema::hasColumn(self::LOG_TABLE, $name)) {
                        Schema::table(self::LOG_TABLE, function (Blueprint $table) use ($define) {
                            $define($table);
                        });
                    }
                }
            }
            $checked = true;
        } catch (\Throwable $e) {
            Log::error('china_ai_unit_cost_api_logs table check failed', ['exception' => $e->getMessage()]);
        }
    }
}
