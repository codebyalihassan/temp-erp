<?php

namespace App\Services;

use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\XmlMachine;
use Illuminate\Support\Collection;

class UsaOrderDynamicJobsPricingService
{
    protected $mylorBagPricing;
    protected $mylorBagForUsaPricing;

    public function __construct(MylorBagPricing $mylorBagPricing, MylorBagForUsaPricing $mylorBagForUsaPricing)
    {
        $this->mylorBagPricing = $mylorBagPricing;
        $this->mylorBagForUsaPricing = $mylorBagForUsaPricing;
    }

    /**
     * @param array<int, int> $tierByDetailId
     * @param array           $input jobs, size_used, total_ups_on_roll
     */
    public function buildWithDynamicJobs(int $queryId, array $tierByDetailId, array $input): array
    {
        try {
            $jobsInput = isset($input['jobs']) ? $input['jobs'] : [];
            if (empty($jobsInput) || !is_array($jobsInput)) {
                return ['status' => false, 'message' => 'jobs array is required.'];
            }

            $orderTaking = UsCustomerOrderLastest::with([
                'order_Detail.material',
                'order_Detail.all_finishing',
                'order_Detail.usOrderdelImg',
            ])->find($queryId);

            if (!$orderTaking) {
                return ['status' => false, 'message' => 'Query not found.'];
            }

            $details = $orderTaking->order_Detail;
            if (!empty($tierByDetailId)) {
                $details = $details->filter(function ($d) use ($tierByDetailId) {
                    return isset($tierByDetailId[$d->id]);
                })->values();
            }

            if ($details->isEmpty()) {
                return ['status' => false, 'message' => 'No matching project for this order form.'];
            }

            $detail = $details->first();
            $tier   = 1;
            if (isset($tierByDetailId[$detail->id])) {
                $tier = (int) $tierByDetailId[$detail->id];
            }

            $planMeta = $this->resolvePlanMeta($detail, $input);
            if (isset($planMeta['status']) && $planMeta['status'] === false) {
                return $planMeta;
            }

            $built = $this->buildLayoutsFromDynamicJobs($jobsInput, $tier, $planMeta);
            if (isset($built['status']) && $built['status'] === false) {
                return $built;
            }

            $machine = XmlMachine::where('name', 'Cw - Digital')->first();
            if (!$machine) {
                return ['status' => false, 'message' => 'Machine Cw - Digital not found.'];
            }

            $this->mylorBagPricing->weight_calculate($orderTaking);
            $this->mylorBagPricing->shipment_cost2($orderTaking);

            $planMeta['query_detail_id'] = (int) $detail->id;
            $planMeta['plan_ref'] = trim((string) ($orderTaking->order_ref ?? 'plan')) . '-CW';

            $plan = $this->makeInMemoryPlan($detail, $machine, $tier, $built['layouts'], $planMeta);

            $pricingData = $this->mylorBagForUsaPricing->CalculateMylorPlanPrice($plan, []);
            $machineName = 'Cw - Digital';
            $tierIndex   = $tier - 1;
            $machineData = isset($pricingData[$detail->id][$machineName])
                ? $pricingData[$detail->id][$machineName]
                : null;

            if (!$machineData || empty($machineData['plan_id'][$tierIndex])) {
                return [
                    'status'   => false,
                    'message'  => 'Unable to calculate USA pricing for dynamic jobs.',
                    'blockers' => collectMylorBagUsaPricingBlockers($orderTaking, $orderTaking, true),
                ];
            }

            $productCost  = (float) (isset($machineData['product_cost'][$tierIndex]) ? $machineData['product_cost'][$tierIndex] : 0);
            $shipmentCost = (float) (isset($machineData['shipment_cost'][$tierIndex]) ? $machineData['shipment_cost'][$tierIndex] : 0);
            $totalCost    = $productCost + $shipmentCost;
            $percentage   = getPercentageOfPrice($totalCost, 0);
            $premiumTotal = $totalCost + (($totalCost / 100) * $percentage);
            $qtyColumn    = 'sku_qty' . $tier;
            $skuQtyRaw    = isset($detail->$qtyColumn) ? $detail->$qtyColumn : '[]';
            $skuQty       = json_decode($skuQtyRaw, true);
            if (!is_array($skuQty)) {
                $skuQty = [];
            }
            $qty = array_sum($skuQty);

            $logs = [];
            $summary = isset($machineData['summary'][$tierIndex]) ? $machineData['summary'][$tierIndex] : [];
            foreach ($summary as $line) {
                $logs[] = [
                    'narration'   => isset($line['narration']) ? $line['narration'] : null,
                    'total_price' => isset($line['total_price']) ? round((float) $line['total_price'], 3) : null,
                    'qty'         => isset($line['qty']) ? $line['qty'] : null,
                    'unit'        => isset($line['unit']) ? $line['unit'] : null,
                    'cost'        => isset($line['cost']) ? $line['cost'] : null,
                    'qty_logs'    => isset($line['qty_logs']) ? $line['qty_logs'] : null,
                ];
            }

            return [
                'status'             => true,
                'order_id'           => $orderTaking->id,
                'order_ref'          => $orderTaking->order_ref,
                'ref_order_id'       => $orderTaking->ref_order_id,
                'detail_id'          => $detail->id,
                'job_name'           => isset($detail->job_name) ? $detail->job_name : null,
                'tier'               => $tier,
                'qty'                => $qty,
                'no_of_jobs'          => count($built['jobs']),
                'jobs'                => $built['jobs'],
                'total_click'         => isset($built['total_click']) ? $built['total_click'] : 0,
                'total_waste'         => isset($built['total_waste']) ? $built['total_waste'] : 0,
                'total_running_meter' => isset($built['total_running_meter']) ? $built['total_running_meter'] : 0,
                'size_used'           => $planMeta['size_used'],
                'total_ups_on_roll'  => $planMeta['total_ups_on_roll'],
                'product_cost'       => round($productCost, 3),
                'shipment_cost'      => round($shipmentCost, 3),
                'total_cost'         => round($totalCost, 3),
                'percentage'         => $percentage,
                'price_with_premium' => round($premiumTotal, 3),
                'unit_cost'          => $qty > 0 ? round($totalCost / $qty, 3) : 0,
                'unit_price'         => $qty > 0 ? round($premiumTotal / $qty, 3) : 0,
                'running_meter'      => isset($machineData['running_meter'][$tierIndex]) ? $machineData['running_meter'][$tierIndex] : 0,
                'logs'               => $logs,
            ];
        } catch (\Exception $e) {
            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Overlay ColorWing planning jobs onto the real USA CW Digital plan
     * so the cost sheet PDF matches usa-order-pricing-plan layout.
     *
     * @param array<string, mixed> $input
     * @return array{status: bool, plan?: \App\MylorPlan, pricingData?: array, message?: string}
     */
    public function overlayColorwingJobsOnPlan($plan, array $input): array
    {
        try {
            $jobsInput = isset($input['jobs']) ? $input['jobs'] : [];
            if (empty($jobsInput) || !is_array($jobsInput)) {
                return ['status' => false, 'message' => 'jobs array is required.'];
            }

            $detail = $plan->details;
            if (! $detail) {
                return ['status' => false, 'message' => 'Plan detail not found.'];
            }

            $detail->loadMissing(['all_finishing', 'usOrderdelImg', 'material']);

            $repeatSize = (float) ($input['repeat_size'] ?? 0);
            if ($repeatSize <= 0) {
                $repeatSize = (float) $plan->width_with_gripper;
            }

            $sizeUsedInput = (int) ($input['size_used'] ?? 0);
            $sizeUsedCalc = $sizeUsedInput > 0
                ? mylor_plan_calc_roll_size($sizeUsedInput)
                : (int) $plan->size_used;

            $totalUps = (int) ($input['total_ups_on_roll'] ?? 0);
            if ($totalUps <= 0) {
                $totalUps = (int) $plan->total_ups_on_roll;
            }

            $planMeta = [
                'width' => (float) $plan->width,
                'length' => (float) $plan->lenght,
                'width_with_gripper' => $repeatSize,
                'length_with_gripper' => (float) $plan->lenght_with_gripper,
                'size_used' => function_exists('mylor_plan_actual_roll_size')
                    ? mylor_plan_actual_roll_size($sizeUsedCalc)
                    : $sizeUsedCalc,
                'size_used_calc' => $sizeUsedCalc,
                'total_ups_on_roll' => $totalUps,
                'query_detail_id' => (int) $plan->query_detail_id,
            ];

            $built = $this->buildLayoutsFromDynamicJobs($jobsInput, (int) $plan->tier, $planMeta);
            if (isset($built['status']) && $built['status'] === false) {
                return $built;
            }

            $working = $plan->replicate();
            $working->id = $plan->id;
            $working->query_id = $plan->query_id;
            $working->query_detail_id = $plan->query_detail_id;
            $working->size_used = $sizeUsedCalc;
            $working->total_ups_on_roll = $totalUps;
            $working->width_with_gripper = $repeatSize;
            $working->impression_size = ((float) $plan->lenght_with_gripper) * $totalUps;
            $working->setRelation('details', $detail);
            $working->setRelation('machine_name', $plan->machine_name);
            $working->setRelation('main_query', $plan->main_query);
            $working->setRelation('layouts', $built['layouts']);

            $orderTaking = $plan->main_query;
            if ($orderTaking) {
                $this->mylorBagPricing->weight_calculate($orderTaking);
                $this->mylorBagPricing->shipment_cost2($orderTaking);
            }

            $pricingData = $this->mylorBagForUsaPricing->CalculateMylorPlanPrice($working, []);

            return [
                'status' => true,
                'plan' => $working,
                'pricingData' => $pricingData,
            ];
        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * In-memory ColorWing plan + pricing for the same PDF as usa-order-pricing-plan.
     *
     * @param array<int, int> $tierByDetailId
     */
    public function buildPlanPdfContext(int $queryId, array $tierByDetailId, array $input): array
    {
        try {
            $jobsInput = isset($input['jobs']) ? $input['jobs'] : [];
            if (empty($jobsInput) || !is_array($jobsInput)) {
                return ['status' => false, 'message' => 'jobs array is required.'];
            }

            $orderTaking = UsCustomerOrderLastest::with([
                'order_Detail.material',
                'order_Detail.all_finishing',
                'order_Detail.usOrderdelImg',
            ])->find($queryId);

            if (!$orderTaking) {
                return ['status' => false, 'message' => 'Query not found.'];
            }

            $details = $orderTaking->order_Detail;
            if (!empty($tierByDetailId)) {
                $details = $details->filter(function ($d) use ($tierByDetailId) {
                    return isset($tierByDetailId[$d->id]);
                })->values();
            }

            if ($details->isEmpty()) {
                return ['status' => false, 'message' => 'No matching project for this order form.'];
            }

            $detail = $details->first();
            $tier   = 1;
            if (isset($tierByDetailId[$detail->id])) {
                $tier = (int) $tierByDetailId[$detail->id];
            }

            $planMeta = $this->resolvePlanMeta($detail, $input);
            if (isset($planMeta['status']) && $planMeta['status'] === false) {
                return $planMeta;
            }

            $built = $this->buildLayoutsFromDynamicJobs($jobsInput, $tier, $planMeta);
            if (isset($built['status']) && $built['status'] === false) {
                return $built;
            }

            $machine = XmlMachine::where('name', 'Cw - Digital')->first();
            if (!$machine) {
                return ['status' => false, 'message' => 'Machine Cw - Digital not found.'];
            }

            $this->mylorBagPricing->weight_calculate($orderTaking);
            $this->mylorBagPricing->shipment_cost2($orderTaking);

            $planMeta['query_detail_id'] = (int) $detail->id;
            $planMeta['plan_ref'] = trim((string) ($orderTaking->order_ref ?? 'plan')) . '-CW';

            $plan = $this->makeInMemoryPlan($detail, $machine, $tier, $built['layouts'], $planMeta);
            $pricingData = $this->mylorBagForUsaPricing->CalculateMylorPlanPrice($plan, []);

            return [
                'status'      => true,
                'plan'        => $plan,
                'pricingData' => $pricingData,
                'query'       => $orderTaking,
                'detail'      => $detail,
            ];
        } catch (\Exception $e) {
            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function resolvePlanMeta(UsCustomerOrderLatestDetails $detail, array $input)
    {
        $dimensionsArr = [];
        foreach ($detail->dimensions_as_array as $dimension) {
            $dimensionsArr[$dimension['name']] = $dimension['inch'];
        }

        $w = isset($dimensionsArr['W']) ? $dimensionsArr['W'] : (isset($dimensionsArr['w']) ? $dimensionsArr['w'] : 0);
        $h = isset($dimensionsArr['H']) ? $dimensionsArr['H'] : (isset($dimensionsArr['h']) ? $dimensionsArr['h'] : 0);
        $g = isset($dimensionsArr['G']) ? $dimensionsArr['G'] : (isset($dimensionsArr['g']) ? $dimensionsArr['g'] : 0);

        if ($detail->image == 51) {
            $l = $w;
            $w = $h;
        } else {
            $l = $g ? ($h * 2) + $g : $h * 2;
        }

        $width  = ($w * 25.4) ?: 1;
        $length = ($l * 25.4) ?: 1;

        $lengthwithgripper = $length + 0;
        $widthwithgripper  = $input['repeat_size'];

        if ($widthwithgripper > 1100) {
            return ['status' => false, 'message' => 'Bag width exceeds USA limit (1100 mm).'];
        }

        $sizeUsedInput    = isset($input['size_used']) ? (int) $input['size_used'] : 0;
        $sizeUsedCalc     = $sizeUsedInput > 0 ? mylor_plan_calc_roll_size($sizeUsedInput) : 0;
        $totalUpsOnRoll   = isset($input['total_ups_on_roll']) ? (int) $input['total_ups_on_roll'] : 0;

        if ($sizeUsedCalc <= 0 || $totalUpsOnRoll <= 0) {
            $sizes = [490, 620, 745];

            $wastesheet = 10000;
            foreach ($sizes as $size) {
                $ups   = intval($size / $lengthwithgripper);
                $waste = $size - ($lengthwithgripper * $ups);
                if ($waste < $wastesheet) {
                    $wastesheet       = $waste;
                    $sizeUsedCalc     = $size;
                    $totalUpsOnRoll   = $ups;
                }
            }
        }

        if ($totalUpsOnRoll <= 0) {
            return ['status' => false, 'message' => 'Unable to determine roll ups for this bag size.'];
        }

        return [
            'width'              => $width,
            'length'             => $length,
            'width_with_gripper' => $widthwithgripper,
            'length_with_gripper'=> $lengthwithgripper,
            'size_used'          => mylor_plan_actual_roll_size($sizeUsedCalc),
            'size_used_calc'     => $sizeUsedCalc,
            'total_ups_on_roll'  => $totalUpsOnRoll,
        ];
    }

    private function buildLayoutsFromDynamicJobs(array $jobsInput, $tier, array $planMeta)
    {
        $tierkey            = 'tier' . $tier;
        $widthwithgripper   = $planMeta['width_with_gripper'];
        $sizeUsed           = $planMeta['size_used_calc'] ?? mylor_plan_calc_roll_size((int) $planMeta['size_used']);
        $totalUpsOnRoll     = $planMeta['total_ups_on_roll'];
        $frameSize          = 1117.6;
        $upsOnFrame         = (int) ($frameSize / $widthwithgripper);
        $totalQtyUpsFrame   = $upsOnFrame * $totalUpsOnRoll;

        $rawJobs = [];
        foreach ($jobsInput as $idx => $jobInput) {
            if (empty($jobInput['skus']) || !is_array($jobInput['skus'])) {
                return ['status' => false, 'message' => 'Each job must include a skus array.'];
            }

            $batch = [];
            $totalQty = 0;
            foreach ($jobInput['skus'] as $skuIdx => $sku) {
                if (!isset($sku['qty'])) {
                    return ['status' => false, 'message' => 'Each sku must include qty.'];
                }
                $qty = (int) $sku['qty'];
                $totalQty += $qty;
                $name = isset($sku['sku_name']) ? $sku['sku_name'] : (isset($sku['name']) ? $sku['name'] : ('sku_' . ($skuIdx + 1)));
                $batch[] = [
                    $tierkey        => $qty,
                    'id'            => isset($sku['sku_id']) ? $sku['sku_id'] : ($skuIdx + 1),
                    'name'          => $name,
                    'ComponentName' => isset($sku['component_name']) ? $sku['component_name'] : $name,
                ];
            }

            $skuCount = count($batch);

            if (!isset($jobInput['click'])) {
                return ['status' => false, 'message' => 'Job #' . ($idx + 1) . ': click is required.'];
            }
            if (!isset($jobInput['waste'])) {
                return ['status' => false, 'message' => 'Job #' . ($idx + 1) . ': waste is required.'];
            }


            $waste           = (int) $jobInput['waste'];
            $totalUpsOnClick = isset($jobInput['total_ups_on_click'])
                ? (int) $jobInput['total_ups_on_click']
                : $totalQtyUpsFrame;
            $click           = (int) $jobInput['click'];
            $noOfUps = isset($jobInput['no_of_ups']) ? (int) $jobInput['no_of_ups'] : 0;
            if ($noOfUps <= 0 && $skuCount > 0 && $totalUpsOnRoll % $skuCount === 0) {
                $noOfUps = (int) ($totalUpsOnRoll / $skuCount);
            }

            $qtyPrintFinal = $click * $totalUpsOnClick;
            $impression    = $totalUpsOnRoll > 0 ? ($qtyPrintFinal / $totalUpsOnRoll) : 0;
            $runningMeter  = (int) (($impression * $widthwithgripper) / 1000);
            $totalRunningMeter = $runningMeter + $waste;
            $sqm           = (int) ($totalRunningMeter * ($sizeUsed / 1000));

            $rawJobs[] = [
                'job_no'              => isset($jobInput['job_no']) ? (int) $jobInput['job_no'] : ($idx + 1),
                'batch'               => $batch,
                'no_of_ups'           => $noOfUps,
                'running_meter'       => $runningMeter,
                'impression'          => $impression,
                'click'               => $click,
                'waste'               => $waste,
                'total_running_meter' => $totalRunningMeter,
                'sqm'                 => $sqm,
                'total_ups_on_click'  => $totalUpsOnClick,
            ];
        }

        $layouts = [];
        $jobsOut = [];
        $totalClick = 0;
        $totalWaste = 0;
        $totalRunningMeterSum = 0;

        foreach ($rawJobs as $singleJob) {
            $layoutDetails = new Collection();
            foreach ($singleJob['batch'] as $sku) {
                $layoutDetails->push((object) [
                    'qty' => $sku[$tierkey],
                    'sku_name' => $sku['name'],
                ]);
            }

            $layouts[] = (object) [
                'job_no'              => $singleJob['job_no'],
                'total_running_meter' => $singleJob['total_running_meter'],
                'running_meter'       => $singleJob['running_meter'],
                'sqm'                 => $singleJob['sqm'],
                'click'               => $singleJob['click'],
                'impression'          => $singleJob['impression'],
                'waste'               => $singleJob['waste'],
                'no_of_ups'           => $singleJob['no_of_ups'],
                'total_ups_on_click'  => $singleJob['total_ups_on_click'],
                'created_at'          => date('Y-m-d H:i:s'),
                'layout_details'      => $layoutDetails,
            ];

            $skusOut = [];
            foreach ($singleJob['batch'] as $sku) {
                $skusOut[] = [
                    'sku_id'         => $sku['id'],
                    'sku_name'       => $sku['name'],
                    'qty'            => $sku[$tierkey],
                    'component_name' => $sku['ComponentName'],
                ];
            }

            $jobsOut[] = [
                'job_no'              => $singleJob['job_no'],
                'no_of_ups'           => $singleJob['no_of_ups'],
                'running_meter'       => $singleJob['running_meter'],
                'waste'               => $singleJob['waste'],
                'total_running_meter' => $singleJob['total_running_meter'],
                'sqm'                 => $singleJob['sqm'],
                'click'               => $singleJob['click'],
                'impression'          => $singleJob['impression'],
                'total_ups_on_click'  => $singleJob['total_ups_on_click'],
                'skus'                => $skusOut,
            ];

            $totalClick += (int) $singleJob['click'];
            $totalWaste += (int) $singleJob['waste'];
            $totalRunningMeterSum += (int) $singleJob['total_running_meter'];
        }

        return [
            'layouts'             => new Collection($layouts),
            'jobs'                => $jobsOut,
            'total_click'         => $totalClick,
            'total_waste'         => $totalWaste,
            'total_running_meter' => $totalRunningMeterSum,
        ];
    }

    private function makeInMemoryPlan($detail, $machine, $tier, Collection $layouts, array $planMeta)
    {
        return new class($detail, $machine, $tier, $layouts, $planMeta) {
            public $id = 1;
            public $details;
            public $machine;
            public $machine_name;
            public $tier;
            public $layouts;
            public $total_ups_on_roll;
            public $width_with_gripper;
            public $impression_size;
            public $size_used;
            public $width;
            public $lenght;
            public $query_detail_id;
            public $plan_ref;
            public $compitable = 1;

            public function __construct($details, $machine, $tier, $layouts, $planMeta)
            {
                $this->details            = $details;
                $this->machine            = (int) $machine->id;
                $this->machine_name       = $machine;
                $this->tier               = (int) $tier;
                $this->layouts            = $layouts;
                $this->total_ups_on_roll  = (int) $planMeta['total_ups_on_roll'];
                $this->width_with_gripper = (float) $planMeta['width_with_gripper'];
                $this->impression_size    = (float) $planMeta['width_with_gripper'];
                $this->size_used          = (int) ($planMeta['size_used_calc'] ?? mylor_plan_calc_roll_size((int) $planMeta['size_used']));
                $this->width              = (float) $planMeta['width'];
                $this->lenght             = (float) $planMeta['length'];
                $this->query_detail_id    = (int) ($planMeta['query_detail_id'] ?? $details->id);
                $this->plan_ref           = (string) ($planMeta['plan_ref'] ?? 'CW-plan');
            }
        };
    }
}
