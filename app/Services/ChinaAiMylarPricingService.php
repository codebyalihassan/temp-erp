<?php

namespace App\Services;

use App\DhlFuelSubcharge;
use App\FinishingOption;
use App\FixCharge;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\QueryShipmentCost;
use App\Traits\MyClass;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChinaAiMylarPricingService
{
    /** Flat markup on unit+shipment for China AI unit-cost API (no tiered premium table). */
    public const MIN_PREMIUM_PERCENT = 10;
    public const SHIPMENT_WEIGHT_FACTOR = 1.13;
    private const MYLAR_DETAIL_TYPE = 2;

    /**
     * China AI Final Unit Cost for one RFQ project detail + tier (same math as calculate-price UI).
     * Cached 12h so reports stay usable.
     *
     * @return array{
     *     unit_cost: float,
     *     shipment_cost: float,
     *     unit_cost_with_shipment: float,
     *     premium_percent: float,
     *     final_unit_cost: float,
     *     total_price: float,
     *     qty: int
     * }|null
     */
    public function finalUnitCostForDetailTier(UsCustomerOrderLatestDetails $detail, int $tier): ?array
    {
        if ((int) ($detail->type ?? 0) !== self::MYLAR_DETAIL_TYPE) {
            return null;
        }

        $tier = max(1, min(3, $tier));
        $qty = (int) round($detail->kitTierQty($tier));
        if ($qty < 1) {
            return null;
        }

        return $this->finalUnitCostForDetailAtQty($detail, $qty, $tier);
    }

    /**
     * China AI Final Unit Cost for a detail's specs at an arbitrary qty (not necessarily a stored tier).
     *
     * @return array{
     *     unit_cost: float,
     *     shipment_cost: float,
     *     unit_cost_with_shipment: float,
     *     premium_percent: float,
     *     final_unit_cost: float,
     *     total_price: float,
     *     qty: int
     * }|null
     */
    public function finalUnitCostForDetailAtQty(
        UsCustomerOrderLatestDetails $detail,
        int $qty,
        ?int $cacheTier = null
    ): ?array {
        if ((int) ($detail->type ?? 0) !== self::MYLAR_DETAIL_TYPE) {
            return null;
        }

        $qty = max(1, $qty);
        $cacheTier = $cacheTier !== null ? max(1, min(3, $cacheTier)) : 0;
        $cacheKey = sprintf(
            'china_ai_final_unit:%d:t%d:q%d',
            (int) $detail->id,
            $cacheTier,
            $qty
        );

        $cached = Cache::get($cacheKey);
        if (is_array($cached)
            && isset($cached['final_unit_cost'], $cached['unit_cost'], $cached['unit_cost_with_shipment'], $cached['premium_percent'])
        ) {
            return $cached;
        }

        $detail->loadMissing(['usOrderdelImg', 'material', 'all_finishing', 'shipmentService']);
        $product = $detail->usOrderdelImg;
        $material = $detail->material;
        if (!$product || !$material) {
            return null;
        }

        $dimension = json_decode($detail->dimension ?? '[]', true) ?: [];
        if (!is_array($dimension) || count($dimension) < 2) {
            return null;
        }

        $micron = (float) ($detail->thickness_micro ?? 0);
        if ($micron <= 0) {
            return null;
        }

        $finishingIds = $detail->all_finishing
            ->pluck('finishing_id')
            ->filter()
            ->map(function ($id) {
                return (int) $id;
            })
            ->values()
            ->all();

        $noOfSku = max(1, (int) ($detail->no_of_qty ?? 1));
        $shipmentServiceId = $detail->ups_service
            ? (int) $detail->ups_service
            : (int) (optional($detail->shipmentService)->id ?: 0);

        $result = $this->quote(
            $product,
            $material,
            array_values($dimension),
            $micron,
            $qty,
            $noOfSku,
            $finishingIds,
            $detail->zipper ? (string) $detail->zipper : null,
            null,
            null,
            $shipmentServiceId > 0 ? $shipmentServiceId : null
        );

        if (empty($result['ok']) || !isset($result['body']['data']['final_unit_cost'])) {
            return null;
        }

        $data = $result['body']['data'];
        $out = [
            'unit_cost' => round((float) ($data['unit_cost'] ?? 0), 4),
            'shipment_cost' => round((float) ($data['shipment_cost'] ?? 0), 4),
            'unit_cost_with_shipment' => round((float) ($data['unit_cost_with_shipment'] ?? 0), 4),
            'premium_percent' => round((float) ($data['premium_percent'] ?? 0), 2),
            'final_unit_cost' => round((float) $data['final_unit_cost'], 4),
            'total_price' => round((float) ($data['total_price'] ?? 0), 2),
            'qty' => $qty,
        ];

        Cache::put($cacheKey, $out, now()->addHours(12));

        return $out;
    }

    /**
     * China AI Final Unit Cost (china-production-cost-new.blade.php math).
     *
     * @param  int[]|null  $tierTotalQtys  Optional total qtys for tiers 1..3 (full AI quantities payload)
     * @return array{ok: bool, status: int, body: array, ai_payload?: array, ai_response?: array, unit_cost?: float|null, total_price?: float|null}
     */
    public function quote(
        UsCustomerOrderImg $product,
        UsOrderMaterial $material,
        array $dimension,
        float $micron,
        int $qty,
        int $noOfSku,
        array $finishingIds,
        ?string $zipper,
        ?float $shipmentCostOverride,
        ?float $premiumOverride,
        ?int $shipmentServiceId = null,
        ?array $tierTotalQtys = null
    ): array {
        $totalQty = max(1, $qty * max(1, $noOfSku));
        // Same request shape as UsCustomerOrderControllerl::predictPouchPriceV2ForDetail
        $payload = $this->buildAiPayload(
            $product,
            $material,
            $dimension,
            $micron,
            max(1, $noOfSku),
            $finishingIds,
            $zipper,
            $totalQty,
            $tierTotalQtys
        );
        $dataPayload = $payload['data'] ?? $payload;

        $predictUrl = (string) config('ai_pricing.v2_predict_tiers_url');
        $bearerToken = trim((string) config('ai_pricing.v2_bearer_token'));
        if (empty($predictUrl) || $predictUrl === '/predict-tiers') {
            return [
                'ok' => false,
                'status' => 503,
                'ai_payload' => $payload,
                'body' => [
                    'status' => 'error',
                    'message' => 'China AI v2 pricing is not configured (AI_PRICING_V2_HOST).',
                ],
            ];
        }
        if ($bearerToken === '') {
            return [
                'ok' => false,
                'status' => 503,
                'ai_payload' => $payload,
                'body' => [
                    'status' => 'error',
                    'message' => 'AI_PRICING_V2_BEARER_TOKEN is not configured.',
                ],
            ];
        }
        if (stripos($bearerToken, 'Bearer ') === 0) {
            $bearerToken = trim(substr($bearerToken, 7));
        }

        try {
            $response = Http::timeout(config('ai_pricing.timeout', 60))
                ->acceptJson()
                ->withToken($bearerToken)
                ->post($predictUrl, $payload);
        } catch (\Throwable $e) {
            Log::error('China AI mylar price request failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 502,
                'ai_payload' => $payload,
                'body' => [
                    'status' => 'error',
                    'message' => 'AI pouch price request failed.',
                ],
            ];
        }

        if (!$response->successful()) {
            $failedBody = $response->json();
            return [
                'ok' => false,
                'status' => 502,
                'ai_payload' => $payload,
                'ai_response' => is_array($failedBody)
                    ? $failedBody
                    : ['raw' => $response->body(), 'http_status' => $response->status()],
                'body' => [
                    'status' => 'error',
                    'message' => 'AI pouch price service returned HTTP ' . $response->status(),
                ],
            ];
        }

        $data = $response->json();
        $tier = $this->firstTier($data);
        if ($tier === null) {
            return [
                'ok' => false,
                'status' => 502,
                'ai_payload' => $payload,
                'ai_response' => is_array($data) ? $data : ['raw' => $data],
                'body' => [
                    'status' => 'error',
                    'message' => 'Invalid response from AI pouch price service (missing tiers).',
                ],
            ];
        }

        $unitCost = isset($tier['predicted_unit_price'])
            ? round((float) $tier['predicted_unit_price'], 4)
            : null;
        if ($unitCost === null) {
            return [
                'ok' => false,
                'status' => 502,
                'ai_payload' => $payload,
                'ai_response' => is_array($data) ? $data : ['raw' => $data],
                'body' => [
                    'status' => 'error',
                    'message' => 'AI pouch price service did not return a unit price.',
                ],
            ];
        }

        $tierQty = isset($tier['quantity']) && (int) $tier['quantity'] > 0
            ? (int) $tier['quantity']
            : $totalQty;

        $weightKg = isset($tier['weight_kg']) ? (float) $tier['weight_kg'] : null;
        if ($weightKg === null || $weightKg <= 0) {
            $weightKg = (float) ($dataPayload['quantities'][0]['weight_kg'] ?? 0);
        }

        $shipmentWeightKg = $this->billedShipmentWeightKg(
            $product,
            $material,
            $dimension,
            $micron,
            $tierQty,
            $dataPayload['area'] ?? null
        );
        if ($shipmentWeightKg <= 0 && $weightKg > 0) {
            $shipmentWeightKg = round($weightKg * self::SHIPMENT_WEIGHT_FACTOR, 4);
        }

        $shipmentServiceId = $shipmentServiceId ?: (int) defaultShipmentServiceId();
        if ($shipmentCostOverride !== null) {
            $shipmentCost = round((float) $shipmentCostOverride, 4);
        } else {
            $shipmentCost = $this->chinaShipmentPerUnit($shipmentWeightKg, $tierQty, $shipmentServiceId);
        }

        $priced = $this->applyFinalUnitCost(
            $unitCost,
            $shipmentCost,
            $tierQty,
            $premiumOverride
        );

        return [
            'ok' => true,
            'status' => 200,
            'ai_payload' => $payload,
            'ai_response' => is_array($data) ? $data : ['raw' => $data],
            'unit_cost' => $priced['unit_cost'],
            'total_price' => $priced['total_price'],
            'body' => [
                'status' => 'success',
                'payload' => $payload,
                'data' => array_merge([
                    'product_id' => (int) $product->id,
                    'material_id' => (int) $material->id,
                    'qty' => $tierQty,
                    'no_of_sku' => max(1, $noOfSku),
                    'dimensions' => array_values($dimension),
                    'micron' => $micron,
                    'currency' => $data['currency'] ?? 'USD',
                    'weight_kg' => $weightKg > 0 ? $weightKg : null,
                    'shipment_weight_kg' => $shipmentWeightKg > 0 ? $shipmentWeightKg : null,
                    'printing_machine' => isset($tier['printing_machine'])
                        ? strtolower((string) $tier['printing_machine'])
                        : null,
                    'shipment_service_id' => $shipmentServiceId,
                    'assumptions' => [
                        'min_premium_percent' => self::MIN_PREMIUM_PERCENT,
                        'carrier_shipment_cost_included' => $shipmentCost > 0,
                        'shipment_rate' => 'pak_total',
                        'shipment_weight_factor' => self::SHIPMENT_WEIGHT_FACTOR,
                    ],
                ], $priced),
            ],
        ];
    }

    public function applyFinalUnitCost(
        float $unitCost,
        float $shipmentCost,
        int $qty,
        ?float $premiumOverride
    ): array {
        $unitWithShip = round($unitCost + $shipmentCost, 4);
        $safeQty = max(1, $qty);

        // Flat % on unit+shipment only (no getPercentageOfPrice tier table).
        if ($premiumOverride !== null && is_numeric($premiumOverride) && (float) $premiumOverride >= 0) {
            $percent = (float) $premiumOverride;
        } else {
            $percent = (float) self::MIN_PREMIUM_PERCENT; // 10%
        }

        $finalUnit = round($unitWithShip * (1 + ($percent / 100)), 4);
        $totalPremium = $finalUnit * $safeQty;

        return [
            'unit_cost' => round($unitCost, 4),
            'shipment_cost' => round($shipmentCost, 4),
            'unit_cost_with_shipment' => $unitWithShip,
            'premium_percent' => $percent,
            'final_unit_cost' => $finalUnit,
            'total_price' => (int) round($totalPremium),
        ];
    }

    /**
     * Re-price every AI tier for a shipment service (same math as quote() body.data).
     *
     * @param  array  $aiResponse  Raw AI JSON (must include tiers[].predicted_unit_price)
     * @param  array  $dataPayload  Request data block (area + quantities[].weight_kg)
     * @return array<int, array{
     *   qty:int,
     *   unit_cost:float,
     *   shipment_cost:float,
     *   unit_cost_with_shipment:float,
     *   premium_percent:float,
     *   final_unit_cost:float,
     *   total_price:int
     * }|null>
     */
    public function priceAiResponseTiersForShipment(
        array $aiResponse,
        array $dataPayload,
        UsCustomerOrderImg $product,
        UsOrderMaterial $material,
        array $dimension,
        float $micron,
        int $shipmentServiceId
    ): array {
        $rawTiers = array_values($aiResponse['tiers'] ?? []);
        $payloadQtys = array_values($dataPayload['quantities'] ?? []);
        $area = $dataPayload['area'] ?? null;
        $out = [];

        for ($i = 0; $i < 3; $i++) {
            $tier = $rawTiers[$i] ?? null;
            if (!is_array($tier) || !isset($tier['predicted_unit_price'])) {
                $out[$i] = null;
                continue;
            }

            $aiUnit = round((float) $tier['predicted_unit_price'], 4);
            $qty = isset($tier['quantity']) && (int) $tier['quantity'] > 0
                ? (int) $tier['quantity']
                : (int) ($payloadQtys[$i]['quantity'] ?? 0);
            if ($qty < 1) {
                $out[$i] = null;
                continue;
            }

            $weightKg = isset($tier['weight_kg']) ? (float) $tier['weight_kg'] : 0.0;
            if ($weightKg <= 0) {
                $weightKg = (float) ($payloadQtys[$i]['weight_kg'] ?? 0);
            }

            $shipmentWeightKg = $this->billedShipmentWeightKg(
                $product,
                $material,
                $dimension,
                $micron,
                $qty,
                $area
            );
            if ($shipmentWeightKg <= 0 && $weightKg > 0) {
                $shipmentWeightKg = round($weightKg * self::SHIPMENT_WEIGHT_FACTOR, 4);
            }

            $shipmentCost = $this->chinaShipmentPerUnit($shipmentWeightKg, $qty, $shipmentServiceId);
            $priced = $this->applyFinalUnitCost($aiUnit, $shipmentCost, $qty, null);
            $priced['qty'] = $qty;
            $out[$i] = $priced;
        }

        return $out;
    }

    /**
     * ERP type-2 wps: unit grams already include 1.13, then (grams * qty) / 1000.
     * Do not ceil to kg before the 1.13 factor — that picks the wrong QueryShipmentCost bracket.
     */
    private function billedShipmentWeightKg(
        UsCustomerOrderImg $product,
        UsOrderMaterial $material,
        array $dimension,
        float $micron,
        int $qty,
        $area
    ): float {
        if (!is_numeric($area) || $qty < 1) {
            return 0.0;
        }

        $tempDetail = new UsCustomerOrderLatestDetails();
        $tempDetail->type = self::MYLAR_DETAIL_TYPE;
        $tempDetail->image = $product->id;
        $tempDetail->dimension = json_encode(array_values($dimension));
        $tempDetail->board_id = $material->id;
        $tempDetail->thickness_micro = $micron;
        $tempDetail->no_of_qty = 1;

        $unitGramsWithMargin = (float) calculateWeightForMylor($area, $micron, $tempDetail, false);

        return $unitGramsWithMargin > 0
            ? round(($unitGramsWithMargin * $qty) / 1000, 4)
            : 0.0;
    }

    /**
     * Same as order::new_rate + ups_shipment_cost: QueryShipmentCost pak_total / qty.
     */
    public function chinaShipmentPerUnit(float $weightKg, int $qty, int $shipmentServiceId): float
    {
        $qty = max(1, $qty);
        if ($weightKg <= 0 || in_array($shipmentServiceId, [5, 10], true)) {
            return 0.0;
        }

        $totalShipment = $this->erpNewShipmentTotal($weightKg, $shipmentServiceId);
        if ($totalShipment <= 0) {
            return 0.0;
        }

        return round($totalShipment / $qty, 4);
    }

    private function erpNewShipmentTotal(float $weightKg, int $shipmentServiceId): float
    {
        $shipmentRate = UpsShipmentService::find($shipmentServiceId);
        $totalWeightNew = $weightKg;
        if ($shipmentRate && ($shipmentRate->unit ?? '') === 'lb') {
            $totalWeightNew = $weightKg * 2.20462;
        }
        $totalWeightNew = (int) $totalWeightNew + 1;

        $row = QueryShipmentCost::where('query_shipment_id', $shipmentServiceId)
            ->where('from', '<=', $totalWeightNew)
            ->where('to', '>=', $totalWeightNew)
            ->first();
        if (!$row) {
            return 0.0;
        }

        $rate = (float) ($row->pak_total ?? 0);
        $date = date('Y-m-d');

        if ($shipmentServiceId == 9) {
            if ($totalWeightNew > 70) {
                $rate *= $totalWeightNew;
                $rate *= 2;
            }
            $fuel = DhlFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first(['rate'])
                ?: DhlFuelSubcharge::latest()->first(['rate']);
            $rateFuel = (float) ($fuel->rate ?? 0);

            return $rate + (($rate / 100) * $rateFuel);
        }

        if ($shipmentServiceId == 2) {
            return $rate * $totalWeightNew;
        }

        if ((float) ($row->from ?? 0) > 150) {
            $rate *= $totalWeightNew;
        }

        $fuel = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first(['rate'])
            ?: UpsFuelSubcharge::latest()->first(['rate']);
        $rateFuel = (float) ($fuel->rate ?? 0);
        $misc = FixCharge::where('key_name', 'misc_charge')->first();

        return (float) (int) rate_fuel($rate, $misc, $rateFuel);
    }

    private function firstTier($data): ?array
    {
        if (!is_array($data) || empty($data['tiers']) || !is_array($data['tiers'])) {
            return null;
        }

        foreach (array_values($data['tiers']) as $tier) {
            if (is_array($tier)) {
                return $tier;
            }
        }

        return null;
    }

    /**
     * Exact body POSTed to China AI v2 (same shape as predictPouchPriceV2ForDetail):
     * { "data": {...}, "model": "pouch_cost_3" }
     *
     * @param  int[]|null  $tierTotalQtys  When set, fills quantities[0..2] with these total qtys
     */
    public function buildAiPayload(
        UsCustomerOrderImg $product,
        UsOrderMaterial $material,
        array $dimension,
        $micron,
        int $skus,
        array $finishingIds,
        $zipper,
        int $totalQty,
        ?array $tierTotalQtys = null
    ): array {
        $ignoreFinishes = function_exists('notPriceDependentFinishesForMylar')
            ? notPriceDependentFinishesForMylar()
            : [];

        $finishNames = FinishingOption::whereIn('id', $finishingIds)
            ->whereNotIn('id', $ignoreFinishes)
            ->orderBy('order_no')
            ->pluck('name')
            ->filter()
            ->values()
            ->all();

        if ($zipper) {
            $finishNames[] = $zipper;
        }
        $finishes = implode(', ', array_values(array_unique($finishNames)));

        $dimensionName = json_decode($product->dimension_name ?? '[]', true) ?: [];
        $findIndex = function (array $names, array $keywords) {
            foreach ($names as $index => $name) {
                if (in_array(strtolower(trim((string) $name)), $keywords, true)) {
                    return $index;
                }
            }
            return false;
        };

        $wIndex = $findIndex($dimensionName, ['w', 'width']);
        $hIndex = $findIndex($dimensionName, ['h', 'height', 'l', 'length']);
        $gIndex = $findIndex($dimensionName, ['g', 'gusset', 'guzzet']);

        $width = $dimension[0] ?? null;
        $height = $dimension[1] ?? null;
        $gusset = $dimension[2] ?? null;
        if ($wIndex !== false && isset($dimension[$wIndex])) {
            $width = $dimension[$wIndex];
        }
        if ($hIndex !== false && isset($dimension[$hIndex])) {
            $height = $dimension[$hIndex];
        }
        if ($gIndex !== false && isset($dimension[$gIndex])) {
            $gusset = $dimension[$gIndex];
        }

        $tempDetail = new UsCustomerOrderLatestDetails();
        $tempDetail->type = self::MYLAR_DETAIL_TYPE;
        $tempDetail->image = $product->id;
        $tempDetail->dimension = json_encode(array_values($dimension));
        $tempDetail->board_id = $material->id;
        $tempDetail->thickness_micro = $micron;
        $tempDetail->no_of_qty = $skus;

        $areaRaw = (new MyClass())->area_calculate($tempDetail);
        $area = is_array($areaRaw) ? ($areaRaw['sa'] ?? $areaRaw['a'] ?? null) : $areaRaw;
        $area = $area !== null ? round((float) $area, 2) : null;

        $unitWeight = (is_numeric($area) && is_numeric($micron))
            ? round(calculateWeightForMylor($area, $micron, $tempDetail, true), 2)
            : 0;

        $qtyList = [];
        if (is_array($tierTotalQtys) && $tierTotalQtys !== []) {
            $qtyList = array_values(array_map('intval', $tierTotalQtys));
        }
        while (count($qtyList) < 3) {
            $qtyList[] = count($qtyList) === 0 ? max(1, (int) $totalQty) : 0;
        }
        $qtyList = array_slice($qtyList, 0, 3);

        $quantities = [];
        foreach ($qtyList as $tierQty) {
            $tierQty = max(0, (int) $tierQty);
            $tierWeight = $unitWeight > 0 && $tierQty > 0
                ? (int) ceil(($unitWeight * $tierQty) / 1000)
                : 0;
            $quantities[] = [
                'quantity' => $tierQty,
                'printing_machine' => 'digital',
                'weight_kg' => $tierWeight,
            ];
        }

        $dataPayload = [
            'product' => $product->img_name ?? '',
            'material' => $material->product_name ?? '',
            'width' => $width !== null ? (float) $width : null,
            'height' => $height !== null ? (float) $height : null,
            'gusset' => $gusset !== null ? (float) $gusset : null,
            'area' => $area,
            'micron' => is_numeric($micron) ? (float) $micron : $micron,
            'skus' => (int) $skus,
            'finishes' => $finishes,
            'quantities' => $quantities,
        ];

        return [
            'data' => $dataPayload,
            'model' => 'pouch_cost_3',
        ];
    }
}
