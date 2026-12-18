<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Services\ChinaAiMylarPricingService;
use App\SkuName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuggestQtyController extends Controller
{
    private const QTY_STEP = 100;
    private const MYLAR_TYPE = 2;

    /**
     * Calculate unit cost for this query detail's specs at a given quantity.
     */
    public function calculate(Request $request, $id)
    {
        if (!function_exists('checkUserRoles') || !checkUserRoles('developer')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'detail_id' => 'required|integer',
            'quantity' => 'required|numeric|min:1',
            'tier' => 'nullable|integer|in:1,2,3',
        ]);

        $order = UsCustomerOrderLastest::find($id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Query not found'], 404);
        }

        $detail = UsCustomerOrderLatestDetails::where('id', (int) $request->detail_id)
            ->where('us_customer_order_id', $order->id)
            ->first();

        if (!$detail) {
            return response()->json(['status' => 'error', 'message' => 'Project detail not found'], 404);
        }

        $targetQty = $this->ceilToHundred((int) round((float) $request->quantity));
        $tier = (int) ($request->input('tier', 1));
        $tier = max(1, min(3, $tier));

        $pricing = $this->resolveCalculatedUnitCost($order, $detail, $targetQty, $tier);
        if ($pricing === null) {
            return response()->json([
                'status' => 'error',
                'feasible' => false,
                'message' => 'Could not calculate unit cost for these specs at this quantity.',
                'suggested_qty' => $targetQty,
                'unit_price' => null,
                'quantity' => $targetQty,
                'current_tiers' => $this->currentTierQtys($detail),
            ]);
        }

        return response()->json([
            'status' => 'success',
            'feasible' => true,
            'message' => $pricing['message'],
            'suggested_qty' => $targetQty,
            'quantity' => $targetQty,
            'unit_price' => $pricing['unit_cost'],
            'breakdown' => $pricing['breakdown'],
            'source' => $pricing['source'],
            'current_tiers' => $this->currentTierQtys($detail),
        ]);
    }

    /**
     * Apply suggested quantity + calculated unit price onto one tier, then client reloads calculate_price.
     */
    public function apply(Request $request, $id)
    {
        if (!function_exists('checkUserRoles') || !checkUserRoles('developer')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'detail_id' => 'required|integer',
            'tier' => 'required|integer|in:1,2,3',
            'quantity' => 'required|numeric|min:1',
            'unit_price' => 'required|numeric|min:0',
        ]);

        $order = UsCustomerOrderLastest::find($id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Query not found'], 404);
        }

        $detail = UsCustomerOrderLatestDetails::where('id', (int) $request->detail_id)
            ->where('us_customer_order_id', $order->id)
            ->first();

        if (!$detail) {
            return response()->json(['status' => 'error', 'message' => 'Project detail not found'], 404);
        }

        $tier = (int) $request->tier;
        $targetQty = $this->ceilToHundred((int) round((float) $request->quantity));
        $unitPrice = round((float) $request->unit_price, 3);

        $qtyColumn = 'sku_qty' . $tier;
        $unitColumn = 'unit_cost' . $tier;
        $priceColumn = 'price' . $tier;
        $finalUnitColumn = 'final_unit_price' . $tier;
        $finalPriceColumn = 'final_price' . $tier;
        $actualColumn = 'actual_cost' . $tier;
        $skuTierColumn = 'tier' . $tier;

        try {
            DB::transaction(function () use (
                $detail,
                $qtyColumn,
                $unitColumn,
                $priceColumn,
                $finalUnitColumn,
                $finalPriceColumn,
                $actualColumn,
                $skuTierColumn,
                $targetQty,
                $unitPrice
            ) {
                $current = json_decode($detail->{$qtyColumn} ?? '[]', true);
                if (!is_array($current) || $current === []) {
                    $skuCount = max(1, (int) ($detail->no_of_qty ?: 1));
                    $current = array_fill(0, $skuCount, 0);
                }

                $distributed = $this->distributeQuantity($targetQty, $current);

                $detail->{$qtyColumn} = json_encode(array_map('intval', $distributed));
                $detail->{$unitColumn} = (string) $unitPrice;
                $detail->{$actualColumn} = (string) $unitPrice;
                $detail->{$finalUnitColumn} = (string) $unitPrice;

                $totalPrice = (int) round($unitPrice * $targetQty);
                $detail->{$priceColumn} = (string) $totalPrice;
                $detail->{$finalPriceColumn} = (string) $totalPrice;
                $detail->save();

                $skus = SkuName::where('query_detail_id', $detail->id)->orderBy('id')->get();
                if ($skus->isNotEmpty()) {
                    foreach ($skus as $index => $sku) {
                        $sku->{$skuTierColumn} = (int) ($distributed[$index] ?? 0);
                        $sku->save();
                    }
                }
            });
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to apply suggested quantity: ' . $e->getMessage(),
            ], 500);
        }

        $device = $request->get('device', 'web');
        $reloadUrl = url("admin/us-customer-order-latests/calculate_price/{$device}/{$order->id}/edit");

        return response()->json([
            'status' => 'success',
            'message' => "Tier {$tier} quantity and unit price applied. Reloading…",
            'tier' => $tier,
            'quantity' => $targetQty,
            'unit_price' => $unitPrice,
            'reload' => true,
            'reload_url' => $reloadUrl,
        ]);
    }

    /**
     * @return array{unit_cost: float, source: string, message: string, breakdown: array}|null
     */
    private function resolveCalculatedUnitCost(
        UsCustomerOrderLastest $order,
        UsCustomerOrderLatestDetails $detail,
        int $qty,
        int $tier
    ): ?array {
        if ((int) ($detail->type ?? 0) === self::MYLAR_TYPE) {
            /** @var ChinaAiMylarPricingService $chinaAi */
            $chinaAi = app(ChinaAiMylarPricingService::class);
            $result = $chinaAi->finalUnitCostForDetailAtQty($detail, $qty);
            if ($result === null || empty($result['final_unit_cost'])) {
                return null;
            }

            $unit = round((float) $result['final_unit_cost'], 3);

            return [
                'unit_cost' => $unit,
                'source' => 'china_ai',
                'message' => 'Calculated via China AI for these specs at the requested qty.',
                'breakdown' => [
                    'ai_unit_cost' => $result['unit_cost'] ?? null,
                    'shipment_cost' => $result['shipment_cost'] ?? null,
                    'unit_with_shipment' => $result['unit_cost_with_shipment'] ?? null,
                    'premium_percent' => $result['premium_percent'] ?? null,
                    'final_unit_cost' => $unit,
                    'total_price' => $result['total_price'] ?? null,
                ],
            ];
        }

        /** @var UsCustomerOrderControllerl $pricingController */
        $pricingController = app(UsCustomerOrderControllerl::class);
        $result = $pricingController->calculatedUnitCostAtQty($order, $detail, $qty, $tier);
        if ($result === null || empty($result['unit_cost'])) {
            return null;
        }

        $unit = round((float) $result['unit_cost'], 3);
        $source = (string) ($result['source'] ?? 'slab');

        return [
            'unit_cost' => $unit,
            'source' => $source,
            'message' => $source === 'folding_live'
                ? 'Calculated from folding layout pricing for these specs at the requested qty.'
                : 'Calculated from weight/shipment slabs for these specs at the requested qty.',
            'breakdown' => [
                'final_unit_cost' => $unit,
                'folding_live' => (bool) ($result['folding_live'] ?? false),
                'error' => $result['error'] ?? null,
            ],
        ];
    }

    /**
     * @return array{1:int,2:int,3:int}
     */
    private function currentTierQtys(UsCustomerOrderLatestDetails $detail): array
    {
        $out = [];
        for ($tier = 1; $tier <= 3; $tier++) {
            $decoded = json_decode($detail->{'sku_qty' . $tier} ?? '[]', true);
            $out[$tier] = is_array($decoded) ? (int) array_sum($decoded) : 0;
        }

        return $out;
    }

    private function ceilToHundred(int $n): int
    {
        if ($n < self::QTY_STEP) {
            return self::QTY_STEP;
        }

        return (int) (ceil($n / self::QTY_STEP) * self::QTY_STEP);
    }

    /**
     * @param  array<int, float|int>  $current
     * @return array<int, int>
     */
    private function distributeQuantity(int $targetQty, array $current): array
    {
        $current = array_values($current);
        $count = count($current);
        if ($count < 1) {
            return [$targetQty];
        }
        if ($count === 1) {
            return [$targetQty];
        }

        $current = array_map(static fn ($q) => max(0, (float) $q), $current);
        $currentTotal = array_sum($current);

        if ($currentTotal <= 0) {
            $base = intdiv($targetQty, $count);
            $remainder = $targetQty % $count;
            $out = array_fill(0, $count, $base);
            for ($i = 0; $i < $remainder; $i++) {
                $out[$i]++;
            }

            return $out;
        }

        $floors = [];
        $fractionals = [];
        foreach ($current as $i => $qty) {
            $share = ($qty / $currentTotal) * $targetQty;
            $floors[$i] = (int) floor($share);
            $fractionals[$i] = $share - $floors[$i];
        }

        $left = $targetQty - array_sum($floors);
        arsort($fractionals);
        foreach (array_keys($fractionals) as $i) {
            if ($left <= 0) {
                break;
            }
            $floors[$i]++;
            $left--;
        }

        if ($targetQty >= $count) {
            foreach ($floors as $i => $val) {
                if ($val < 1) {
                    $floors[$i] = 1;
                }
            }
            $diff = array_sum($floors) - $targetQty;
            if ($diff > 0) {
                arsort($floors);
                foreach (array_keys($floors) as $i) {
                    if ($diff <= 0) {
                        break;
                    }
                    if ($floors[$i] > 1) {
                        $floors[$i]--;
                        $diff--;
                    }
                }
            }
        }

        ksort($floors);

        return array_values($floors);
    }
}
