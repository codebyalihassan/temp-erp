<?php

namespace App\Services;

use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\MylorPlan;
use App\MylorPlanLayout;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Support\Facades\Log;

/**
 * Compares China AI final unit cost with eligible USA (Cw - Digital) unit cost using the same
 * newdevelopment / usaPricingMylorBag / getPercentageOfPrice path as price_calulate_sku,
 * without modifying UsCustomerOrderControllerl or related ERP pricing helpers.
 */
class ChinaAiUsaPriceComparisonService
{
    private const USA_MACHINE = 'Cw - Digital';

    /** Extra premium applied to USA unit cost before China vs USA cheaper pick. */
    private const USA_COMPARE_PREMIUM_PERCENT = 50;

    public function __construct(
        private readonly MylorBagForUsaPricing $usaPricing
    ) {
    }

    /**
     * @param  array<int, array{turnaround_time: string, tiers: array<int, array>}>  $pricingOptions
     * @return array{
     *     pricing_options: array<int, array{turnaround_time: string, tiers: array}>,
     *     meta: array{usa_pricing_attempted: bool, usa_pricing_available: bool, usa_eligible: bool, error: ?string}
     * }
     */
    public function preferCheaperOptions(
        UsCustomerOrderLastest $query,
        UsCustomerOrderLatestDetails $detail,
        array $pricingOptions,
        int $restoreServiceId
    ): array {
        $meta = [
            'usa_pricing_attempted' => true,
            'usa_pricing_available' => false,
            'usa_eligible' => false,
            'usa_22_day_available' => false,
            'error' => null,
        ];

        try {
            $pricedOrder = app(UsCustomerOrderControllerl::class)->newdevelopment($query->id, 1);
        } catch (\Throwable $e) {
            Log::error('ChinaAiUsaPriceComparisonService newdevelopment failed', [
                'query_id' => $query->id,
                'error' => $e->getMessage(),
                'at' => $e->getFile() . ':' . $e->getLine(),
            ]);
            $meta['error'] = $e->getMessage();

            return [
                'pricing_options' => $this->annotateChinaOnly($pricingOptions),
                'meta' => $meta,
            ];
        }

        if ($pricedOrder === 'ups issue' || $pricedOrder === false || !is_object($pricedOrder)) {
            $meta['error'] = is_string($pricedOrder) ? $pricedOrder : 'usa_pricing_unavailable';

            return [
                'pricing_options' => $this->annotateChinaOnly($pricingOptions),
                'meta' => $meta,
            ];
        }

        $detail->refresh();
        $usaByTurnaround = [];

        foreach (ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS as $serviceId => $turnaroundTime) {
            $detail->ups_service = $serviceId;
            $detail->time = $turnaroundTime;
            $detail->save();

            $order = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])->find($query->id);
            if (!$order) {
                continue;
            }

            try {
                $this->usaPricing->usaPricingMylorBag($order);
            } catch (\Throwable $e) {
                Log::error('ChinaAiUsaPriceComparisonService usaPricingMylorBag failed', [
                    'query_id' => $query->id,
                    'shipment_service_id' => $serviceId,
                    'error' => $e->getMessage(),
                ]);
                continue;
            }

            $assembled = $this->assembleUsaPricingForDetail($order, (int) $detail->id);
            if ($assembled !== null) {
                $usaByTurnaround[$turnaroundTime] = $assembled;
                $meta['usa_pricing_available'] = true;
            }
        }

        $restoreTime = ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS[$restoreServiceId] ?? $detail->time;
        $detail->ups_service = $restoreServiceId;
        $detail->time = $restoreTime;
        $detail->save();

        $compared = [];
        foreach ($pricingOptions as $option) {
            $turnaround = $option['turnaround_time'];
            $usaTiers = $usaByTurnaround[$turnaround] ?? null;
            $tiers = [];

            foreach ($option['tiers'] as $index => $chinaTier) {
                $picked = $this->pickCheaperTier($chinaTier, $usaTiers[$index] ?? null, $detail, (int) $index);
                if (!empty($picked['usa']['eligible'])) {
                    $meta['usa_eligible'] = true;
                }
                $tiers[] = $picked;
            }

            $compared[] = [
                'turnaround_time' => $turnaround,
                'tiers' => $tiers,
            ];
        }

        $option22 = $this->build22DayOption($detail, $usaByTurnaround, $compared[0]['tiers'] ?? []);
        if ($option22 !== null) {
            $compared[] = $option22;
            $meta['usa_22_day_available'] = true;
        } else {
            $meta['usa_22_day_available'] = false;
        }

        return ['pricing_options' => $compared, 'meta' => $meta];
    }

    /**
     * Conditional "20 - 22 Business Days" option: only tiers where
     * (USA running_meter / no_of_sku) >= 2000.
     * unit_price = (DEFAULT_FINAL_COST_FOR_22_DAYS * single_unit_weight) / 1000
     *
     * @param  array<string, array<int, array>>  $usaByTurnaround
     * @param  array<int, array>  $referenceTiers  qty/currency from a standard option
     */
    private function build22DayOption(
        UsCustomerOrderLatestDetails $detail,
        array $usaByTurnaround,
        array $referenceTiers
    ): ?array {
        $usaTiers = reset($usaByTurnaround) ?: null;
        if (!is_array($usaTiers) || $usaTiers === []) {
            return null;
        }

        if ((float) $detail->weight <= 0) {
            try {
                weight_calculate_single_detail($detail);
                // $detail->refresh();
            } catch (\Throwable $e) {
                Log::warning('ChinaAiUsaPriceComparisonService weight for 22-day option failed', [
                    'detail_id' => $detail->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $weight = (float) $detail->weight;

        $noOfSkus = max(1, (int) ($detail->no_of_qty ?: 1));
        if ($weight <= 0) {
            return null;
        }

        $unitPrice = round(
            (ChinaAiUnitCostQueryService::DEFAULT_FINAL_COST_FOR_22_DAYS * $weight) / 1000,
            3
        );
        $tiers = [];

        foreach ($usaTiers as $index => $usaTier) {
            $runningMeter = (float) ($usaTier['running_meter'] ?? 0);
            $perSku = $runningMeter / $noOfSkus;
            if ($perSku < ChinaAiUnitCostQueryService::MIN_RUNNING_METER_PER_SKU_FOR_22_DAYS) {
                continue;
            }

            $qtyField = 'sku_qty' . ((int) $index + 1);
            $qty = (int) ($referenceTiers[$index]['qty']
                ?? array_sum((array) json_decode($detail->{$qtyField} ?? '[]', true)));
            if ($qty <= 0) {
                continue;
            }

            $tiers[] = [
                'tier' => (int) $index + 1,
                'qty' => $qty,
                'currency' => $referenceTiers[$index]['currency'] ?? 'USD',
                'unit_cost' => $unitPrice,
                'total_price' => (int) round($unitPrice * $qty),
                'source' => 'usa_22_day',
                'china_ai' => null,
                'usa' => [
                    'running_meter' => $runningMeter,
                    'running_meter_per_sku' => round($perSku, 3),
                    'single_unit_weight' => $weight,
                ],
            ];
        }

        if ($tiers === []) {
            return null;
        }

        return [
            'turnaround_time' => ChinaAiUnitCostQueryService::TURNAROUND_20_22,
            'tiers' => $tiers,
        ];
    }

    /**
     * Keep a stable response shape when USA pricing cannot run.
     *
     * @param  array<int, array{turnaround_time: string, tiers: array}>  $pricingOptions
     * @return array<int, array{turnaround_time: string, tiers: array}>
     */
    private function annotateChinaOnly(array $pricingOptions): array
    {
        return array_map(function (array $option) {
            $option['tiers'] = array_map(function (array $tier) {
                return [
                    'qty' => $tier['qty'] ?? null,
                    'currency' => $tier['currency'] ?? 'USD',
                    'unit_cost' => $tier['unit_cost'] ?? null,
                    'total_price' => $tier['total_price'] ?? null,
                    'source' => 'china_ai',
                    'china_ai' => [
                        'unit_cost' => $tier['unit_cost'] ?? null,
                        'total_price' => $tier['total_price'] ?? null,
                    ],
                    'usa' => null,
                ];
            }, $option['tiers'] ?? []);

            return $option;
        }, $pricingOptions);
    }

    /**
     * Mirrors UsCustomerOrderControllerl calculate-price assembly for "Cw - Digital".
     *
     * @return array<int, array>|null
     */
    private function assembleUsaPricingForDetail(UsCustomerOrderLastest $order, int $detailId): ?array
    {
        $pricingData = $order->pricing_data ?? null;
        if (!is_array($pricingData) || empty($pricingData[$detailId][self::USA_MACHINE])) {
            return null;
        }

        $machine = $pricingData[$detailId][self::USA_MACHINE];
        $layoutUps = MylorPlanLayout::where('query_id', $order->id)->pluck('no_of_ups', 'plan_id')->toArray();
        $tiers = [];

        for ($i = 0; $i < 3; $i++) {
            if (!isset($machine['product_cost'][$i], $machine['shipment_cost'][$i], $machine['plan_id'][$i])) {
                return null;
            }

            $price = (float) $machine['product_cost'][$i] + (float) $machine['shipment_cost'][$i];
            $percentage = getPercentageOfPrice($price, 0);
            $priceWithPremium = $price + (($price / 100) * $percentage);
            $plan = MylorPlan::find($machine['plan_id'][$i]);

            $tiers[$i] = [
                'price' => $price,
                'price_with_premium' => $priceWithPremium,
                'product_cost' => (float) $machine['product_cost'][$i],
                'shipment_cost' => (float) $machine['shipment_cost'][$i],
                'running_meter' => round((float) ($machine['running_meter'][$i] ?? 0), 3),
                'plan_id' => $machine['plan_id'][$i],
                'no_of_ups' => $layoutUps[$machine['plan_id'][$i]] ?? 0,
                'size_used' => $plan->size_used ?? null,
                'compatible' => (int) ($plan->compitable ?? 0),
            ];
        }

        return $tiers;
    }

    /**
     * @param  array{qty?: int, currency?: string, unit_cost?: float|null, total_price?: float|int|null}  $chinaTier
     * @param  array|null  $usaTier
     */
    private function pickCheaperTier(
        array $chinaTier,
        ?array $usaTier,
        UsCustomerOrderLatestDetails $detail,
        int $tierIndex
    ): array {
        $qtyField = 'sku_qty' . ($tierIndex + 1);
        $qty = (int) array_sum((array) json_decode($detail->{$qtyField} ?? '[]', true));
        if ($qty <= 0) {
            $qty = (int) ($chinaTier['qty'] ?? 0);
        }

        $chinaUnit = array_key_exists('unit_cost', $chinaTier) && $chinaTier['unit_cost'] !== null
            ? (float) $chinaTier['unit_cost']
            : null;
        $chinaTotal = array_key_exists('total_price', $chinaTier) && $chinaTier['total_price'] !== null
            ? (int) round((float) $chinaTier['total_price'])
            : null;

        $usaPayload = null;
        $usaUnit = null;
        $usaTotal = null;
        $eligible = false;

        if ($usaTier !== null && $qty > 0) {
            $compatible = (int) ($usaTier['compatible'] ?? 0) === 1;
            $usaUnitBeforePremium = round(((float) $usaTier['price_with_premium']) / $qty, 3);
            $usaUnitCandidate = round(
                $usaUnitBeforePremium * (1 + (self::USA_COMPARE_PREMIUM_PERCENT / 100)),
                3
            );
            $usaTotalCandidate = (int) round($usaUnitCandidate * $qty, 0);
            $usaProductUnit = round(((float) $usaTier['price']) / $qty, 3);

            $usaPayload = [
                'eligible' => $compatible,
                'compatible' => (int) ($usaTier['compatible'] ?? 0),
                'running_meter' => $usaTier['running_meter'],
                'product_cost' => $usaProductUnit,
                'unit_cost_before_premium' => $usaUnitBeforePremium,
                'premium_percent' => self::USA_COMPARE_PREMIUM_PERCENT,
                'unit_cost' => $usaUnitCandidate,
                'total_price' => $usaTotalCandidate,
            ];

            if ($compatible) {
                $eligible = true;
                $usaUnit = $usaUnitCandidate;
                $usaTotal = $usaTotalCandidate;
            }
        }

        $source = 'china_ai';
        $unit = $chinaUnit;
        $total = $chinaTotal;

        if ($eligible && $usaUnit !== null && ($chinaUnit === null || $usaUnit < $chinaUnit)) {
            $source = 'usa';
            $unit = $usaUnit;
            $total = $usaTotal;
        }

        return [
            'qty' => $chinaTier['qty'] ?? $qty,
            'currency' => $chinaTier['currency'] ?? 'USD',
            'unit_cost' => $unit,
            'total_price' => $total,
            'source' => $source,
            'china_ai' => [
                'unit_cost' => $chinaUnit,
                'total_price' => $chinaTotal,
            ],
            'usa' => $usaPayload,
        ];
    }
}
