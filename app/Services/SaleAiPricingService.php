<?php

namespace App\Services;

use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sale AI = Calculate Price "AI Suggestion" (predict-tiers predicted_unit_price).
 * Prefer saved ai_price_suggestions; otherwise live API + 12h cache.
 */
class SaleAiPricingService
{
    private const CACHE_TTL_SECONDS = 43200; // 12h

    /**
     * @return array{unit: float, total: float, qty: float, source: string}|null
     */
    public function suggestionForDetailTier(UsCustomerOrderLatestDetails $detail, int $tier): ?array
    {
        $tier = max(1, min(3, $tier));
        $qty = (float) $detail->kitTierQty($tier);
        if ($qty < 0) {
            $qty = 0;
        }

        $units = $this->resolveTierUnits($detail);
        $unit = isset($units[$tier - 1]) ? (float) $units[$tier - 1] : 0.0;
        if ($unit <= 0) {
            return null;
        }

        return [
            'unit' => round($unit, 4),
            'total' => round($unit * $qty, 2),
            'qty' => $qty,
            'source' => $this->lastSource,
        ];
    }

    private string $lastSource = 'none';

    /**
     * @return float[] length 3 (may contain 0)
     */
    public function resolveTierUnits(UsCustomerOrderLatestDetails $detail): array
    {
        $saved = $this->unitsFromSaved($detail->ai_price_suggestions ?? null);
        if ($this->hasPositive($saved)) {
            $this->lastSource = 'saved';
            return $saved;
        }

        $live = $this->unitsFromLiveApi($detail);
        if ($this->hasPositive($live)) {
            $this->lastSource = 'live';
            return $live;
        }

        $this->lastSource = 'none';

        return [0.0, 0.0, 0.0];
    }

    /**
     * @param  mixed  $raw
     * @return float[]
     */
    public function unitsFromSaved($raw): array
    {
        $decoded = $this->decodeSuggestions($raw);
        $units = [0.0, 0.0, 0.0];

        if ($decoded === []) {
            return $units;
        }

        // Flat [t1, t2, t3]
        if (array_keys($decoded) === range(0, count($decoded) - 1)) {
            for ($i = 0; $i < 3; $i++) {
                $units[$i] = $this->extractUnit($decoded[$i] ?? null);
            }

            return $units;
        }

        // Keyed by 1/2/3 or "tier1" etc.
        for ($tier = 1; $tier <= 3; $tier++) {
            $candidates = [
                $decoded[$tier] ?? null,
                $decoded[(string) $tier] ?? null,
                $decoded['tier' . $tier] ?? null,
                $decoded['t' . $tier] ?? null,
            ];
            foreach ($candidates as $candidate) {
                $unit = $this->extractUnit($candidate);
                if ($unit > 0) {
                    $units[$tier - 1] = $unit;
                    break;
                }
            }
        }

        return $units;
    }

    /**
     * @return float[]
     */
    private function unitsFromLiveApi(UsCustomerOrderLatestDetails $detail): array
    {
        $detailId = (int) $detail->id;
        // Same gate as Calculate Price AI Suggest button (type < 5)
        if ($detailId < 1 || (int) ($detail->type ?? 0) >= 5) {
            return [0.0, 0.0, 0.0];
        }

        $qtyFingerprint = implode('-', [
            (int) round($detail->kitTierQty(1)),
            (int) round($detail->kitTierQty(2)),
            (int) round($detail->kitTierQty(3)),
        ]);
        $cacheKey = sprintf('sale_ai_units:%d:%s', $detailId, $qtyFingerprint);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && count($cached) === 3) {
            return array_map(static function ($v) {
                return (float) $v;
            }, $cached);
        }

        $predictUrl = config('ai_pricing.predict_tiers_url');
        if (empty($predictUrl) || $predictUrl === '/predict-tiers') {
            return [0.0, 0.0, 0.0];
        }

        try {
            $detail->loadMissing([
                'main',
                'material',
                'usOrderdelImg',
                'shipmentService',
                'category_type',
                'all_finishing.finish_name.attribute',
            ]);

            if (!$detail->main) {
                return [0.0, 0.0, 0.0];
            }

            $payload = $this->buildPredictPayload($detail);
            $body = $payload;
            $body['data'] = $payload;

            $response = Http::timeout((int) config('ai_pricing.timeout', 30))
                ->acceptJson()
                ->withHeaders([
                    'X-ERP-Secret-Key' => (string) config('ai_pricing.secret_key'),
                ])
                ->post($predictUrl, $body);

            if (!$response->successful()) {
                return [0.0, 0.0, 0.0];
            }

            $data = $response->json();
            $tiers = is_array($data) ? ($data['tiers'] ?? []) : [];
            if (!is_array($tiers) || $tiers === []) {
                return [0.0, 0.0, 0.0];
            }

            $units = [0.0, 0.0, 0.0];
            for ($i = 0; $i < 3; $i++) {
                $units[$i] = $this->extractUnit($tiers[$i] ?? null);
            }

            if ($this->hasPositive($units)) {
                Cache::put($cacheKey, $units, self::CACHE_TTL_SECONDS);
            }

            return $units;
        } catch (\Throwable $e) {
            Log::warning('SaleAiPricingService failed', [
                'detail_id' => $detailId,
                'error' => $e->getMessage(),
            ]);

            return [0.0, 0.0, 0.0];
        }
    }

    /**
     * Same fields as UsCustomerOrderControllerl::buildPredictTiersPayload (DB values).
     */
    private function buildPredictPayload(UsCustomerOrderLatestDetails $detail): array
    {
        $order = $detail->main;

        $finishesGrouped = $detail->all_finishing
            ->groupBy(function ($f) {
                $class = optional(optional($f->finish_name)->attribute)->class_name;

                return in_array($class, ['extra_finishes', 'glass'], true)
                    ? 'extra_finishes'
                    : 'finishes';
            })
            ->map(function ($group) {
                return $group
                    ->map(function ($f) {
                        $name = optional($f->finish_name)->name;
                        if (!$name) {
                            return null;
                        }

                        return $f->value ? ($name . ' ' . $f->value) : $name;
                    })
                    ->filter()
                    ->implode(', ');
            })
            ->toArray();

        $quantities = [];
        $calculatedUnitCosts = [];
        for ($tier = 1; $tier <= 3; $tier++) {
            $qtyColumn = 'sku_qty' . $tier;
            $costColumn = 'actual_cost' . $tier;
            $qty = array_sum(json_decode($detail->$qtyColumn, true) ?: []);
            $quantities[] = (int) $qty;
            $calculatedUnitCosts[] = $detail->$costColumn !== null
                ? round((float) $detail->$costColumn, 3)
                : null;
        }

        $dimensionName = json_decode($detail->usOrderdelImg->dimension_name ?? '[]', true) ?: [];
        $dimensionValues = json_decode($detail->dimension ?? '[]', true) ?: [];

        return [
            'customer_id' => (int) ($order->customer_id ?? 0),
            'category' => $detail->category_type->name ?? '',
            'product_name' => $detail->usOrderdelImg->img_name ?? '',
            'material_name' => $detail->material->product_name ?? '',
            'shipment_service' => $detail->shipmentService->service ?? '',
            'turnaround_days' => $detail->time ?? '',
            'dimension_name' => $dimensionName,
            'dimension' => $dimensionValues,
            'area' => $detail->area !== null ? (string) round((float) $detail->area, 2) : null,
            'micron' => $detail->thickness_micro,
            'pantone_colors' => $detail->color,
            'num_skus' => (int) ($detail->no_of_qty ?? 0),
            'finishes' => $finishesGrouped['finishes'] ?? '',
            'extra_finishes' => $finishesGrouped['extra_finishes'] ?? '',
            're_order' => (bool) (($order->tags ?? null) == 1 || $detail->old_detail_id),
            're_order_id' => $detail->old_detail_id,
            'quantities' => $quantities,
            'calculated_unit_costs' => $calculatedUnitCosts,
        ];
    }

    /**
     * @param  mixed  $raw
     */
    private function decodeSuggestions($raw): array
    {
        if ($raw === null || $raw === '' || $raw === 'NULL' || $raw === 'null') {
            return [];
        }

        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw)) {
            return [];
        }

        $trimmed = html_entity_decode(trim($raw), ENT_QUOTES);
        $decoded = json_decode($trimmed, true);
        if (is_string($decoded)) {
            // double-encoded
            $decoded = json_decode($decoded, true);
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  mixed  $value
     */
    private function extractUnit($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        if (is_array($value)) {
            foreach (['predicted_unit_price', 'unit_price', 'unit', 'price', 'ai_unit_price'] as $key) {
                if (isset($value[$key]) && is_numeric($value[$key])) {
                    return (float) $value[$key];
                }
            }
        }

        return 0.0;
    }

    /**
     * @param  float[]  $units
     */
    private function hasPositive(array $units): bool
    {
        foreach ($units as $u) {
            if ((float) $u > 0) {
                return true;
            }
        }

        return false;
    }
}
