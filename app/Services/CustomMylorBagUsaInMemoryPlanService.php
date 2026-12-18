<?php

namespace App\Services;

use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLatestDetails;
use App\Services\MylorBagForUsaPricing;
use App\XmlMachine;
use Illuminate\Support\Collection;

class CustomMylorBagUsaInMemoryPlanService
{
    /**
     * Calculate USA pricing using an in-memory dynamic plan.
     * - No DB writes.
     * - Uses only "Cw - Digital" machine.
     * - Uses the same size-selection, job-building and waste logic as mylorplancreate().
     *
     * @return array{status:bool, http_code:int, message?:string, data_usa?:array, unit_cost?:string, total_product_cost?:string}
     */
    public function calculateUsaPrice(UsCustomerOrderLatestDetails $detail): array
    {
        $machine = XmlMachine::where('name', 'Cw - Digital')->first();
        if (!$machine) {
            return [
                'status'    => false,
                'http_code' => 500,
                'message'   => 'Machine `Cw - Digital` not found',
            ];
        }

        $product = UsCustomerOrderImg::find((int) ($detail->image ?? 0));
        if (!$product) {
            return [
                'status'    => false,
                'http_code' => 400,
                'message'   => 'Invalid product image',
            ];
        }
        $detail->setRelation('usOrderdelImg', $product);

        // ── Machine compatibility check (mirrors mylarMachineSelected logic) ────
        // 1. Product must be in Cw - Digital allow-list (36 / 26 / 51 / 78 / 79)
        if (!is_mylor_plan_product($detail, 'Cw - Digital')) {
            return [
                'status'    => false,
                'http_code' => 422,
                'message'   => 'Product not compatible with Cw - Digital',
            ];
        }

        // 2. Material (board_id) must be in machine's location_wise_material
        $machine->load('location.location_wise_material', 'location.location_wise_finishing');

        $checkboard = $machine->location->location_wise_material
            ->where('material_id', $detail->board_id)
            ->first();
        if (!$checkboard) {
            return [
                'status'    => false,
                'http_code' => 422,
                'message'   => 'Material not compatible with Cw - Digital',
            ];
        }

        // 3. All used finishes (except 102,103,104,105) must be in machine's location_wise_finishing
        $usedFinishIds = $detail->all_finishing->pluck('finishing_id')->toArray();
        foreach ([102, 103, 104, 105] as $excludeId) {
            $usedFinishIds = array_values(array_filter($usedFinishIds, fn($id) => $id != $excludeId));
        }
        $machineFinishIds = $machine->location->location_wise_finishing->pluck('finishing_id')->toArray();
        foreach ($usedFinishIds as $finishId) {
            if (!in_array($finishId, $machineFinishIds)) {
                return [
                    'status'    => false,
                    'http_code' => 422,
                    'message'   => "Finishing ID {$finishId} not compatible with Cw - Digital",
                ];
            }
        }
        // ────────────────────────────────────────────────────────────────────────

        // Ensure a stable id for array keys in pricing_data.
        if (!$detail->id) {
            $detail->id = 1;
        }

        $pricingData    = [];
        $usaPlanPricing = app(MylorBagForUsaPricing::class);

        // Build one in-memory plan per tier (1..3) using the same logic as mylorplancreate()
        for ($tier = 1; $tier <= 3; $tier++) {

            // mylor_plan_layout_for_detail() mirrors mylorplancreate():
            //   - same sizes [600,760] / [600,785]
            //   - minimum-waste size selection
            //   - same job-building loop (sameQtySkus, ups-per-sku, click, impression)
            //   - same waste + sqm calculation
            $planData = mylor_plan_layout_for_detail($detail, $tier, $machine);

            if ($planData === null) {
                // incompatible bag (widthwithgripper > 1100) or no jobs built
                continue;
            }

            $layouts = new Collection(
                array_map(fn($l) => $l, $planData['layouts'])
            );

            if ($layouts->isEmpty()) {
                continue;
            }

            $plan = new class(
                $detail,
                $machine,
                $tier,
                $layouts,
                $planData['total_ups_on_sheet'],
                $planData['width_with_gripper'],
                $planData['size_used']
            ) {
                public int    $id                 = 1;
                public        $details;           // UsCustomerOrderLatestDetails
                public int    $machine;
                public        $machine_name;      // XmlMachine
                public int    $tier;
                public Collection $layouts;
                public int    $total_ups_on_roll;
                public float  $width_with_gripper;
                public int    $size_used;

                public function __construct(
                    $details,
                    $machine,
                    int $tier,
                    Collection $layouts,
                    int $upsOnRoll,
                    float $widthWithGripper,
                    int $sizeUsed
                ) {
                    $this->details            = $details;
                    $this->machine            = (int) $machine->id;
                    $this->machine_name       = $machine;
                    $this->tier               = $tier;
                    $this->layouts            = $layouts;
                    $this->total_ups_on_roll  = $upsOnRoll;
                    $this->width_with_gripper = $widthWithGripper;
                    $this->size_used          = $sizeUsed;
                }
            };

            $pricingData = $usaPlanPricing->CalculateMylorPlanPrice($plan, $pricingData);
        }

        if (empty($pricingData[$detail->id]['Cw - Digital']['final_cost'] ?? null)) {
            return [
                'status'    => false,
                'http_code' => 422,
                'message'   => 'Unable to calculate USA plan pricing',
            ];
        }

        // Reuse existing USA premium/price formatting logic.
        $orderLike = new class($detail, $pricingData) {
            public array      $pricing_data;
            public Collection $order_Detail;

            public function __construct($detail, array $pricing_data)
            {
                $this->pricing_data = $pricing_data;
                $this->order_Detail = new Collection([$detail]);
            }
        };

        $pricing = app(MylorBagPricing::class);
        $pricing->usaPrices($orderLike);

        $dataUsa     = $detail->pricing_data_usa ?? null;
        $unit        = (float) ($dataUsa['unit_price'][0]   ?? 0);
        $productCost = (float) ($dataUsa['product_cost'][0] ?? $unit);

        return [
            'status'             => true,
            'http_code'          => 200,
            'unit_cost'          => number_format($unit,        3, '.', ''),
            'total_product_cost' => number_format($productCost, 3, '.', ''),
            'data_usa'           => $dataUsa,
        ];
    }
}
