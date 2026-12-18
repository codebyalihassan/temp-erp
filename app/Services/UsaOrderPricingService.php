<?php

namespace App\Services;

use App\Models\UsCustomerOrderLastest;
use App\MylorPlan;
use App\MylorPlanLayout;

class UsaOrderPricingService
{
    private const COMPARE_MACHINES = ['Cw - Digital', 'MylorMachine'];

    public const MACHINE_RATE_EXPORT_FIELDS = [
        'unit_price',
        'product_cost_unit_price',
        'unit_cost',
        'product_cost',
        'shipment_cost',
        'total_cost',
        'percentage',
        'price_with_premium',
        'plan_id',
        'running_meter',
    ];

    protected $mylorBagPricing;
    protected $mylorBagForUsaPricing;

    public function __construct(MylorBagPricing $mylorBagPricing, MylorBagForUsaPricing $mylorBagForUsaPricing)
    {
        $this->mylorBagPricing = $mylorBagPricing;
        $this->mylorBagForUsaPricing = $mylorBagForUsaPricing;
    }

    /**
     * Cw - Digital aur MylorMachine dono ka DPP (dollars per piece) return karta hai.
     *
     * @param array<int, int> $tierByDetailId query_detail_id => tier (1|2|3)
     */
    public function buildMachineRates(int $queryId, array $tierByDetailId = []): array
    {
        try {
            $orderTaking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])->find($queryId);
            if (!$orderTaking) {
                return ['status' => false, 'message' => 'Order not found'];
            }

            $planResponse = null;
            if ((int) $orderTaking->status_order !== 5) {
                $this->mylorBagPricing->mylarMachineSelected($orderTaking->order_Detail);
                $this->ensureMachinesAssignedForComparison($orderTaking->order_Detail);
                $orderTaking = UsCustomerOrderLastest::with('order_Detail.pdf')->find($queryId);
                $planResponse = mylorplancreate($orderTaking);
            }
            $orderTaking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])->find($queryId);

            $this->mylorBagPricing->weight_calculate($orderTaking);
            $this->mylorBagPricing->shipment_cost2($orderTaking);

            if ($planResponse === 'ups issue') {
                return [
                    'status'   => false,
                    'message'  => 'UPS shipment issue — machine rate comparison unavailable.',
                    'blockers' => collectMylorBagUsaPricingBlockers($orderTaking, 'ups issue', false),
                ];
            }

            $targetDetails = $this->resolveTargetDetails($orderTaking->order_Detail, $tierByDetailId);

            if ($targetDetails->isEmpty()) {
                return [
                    'status'  => false,
                    'message' => 'No matching project found for this order form tier.',
                ];
            }

            $this->mylorBagForUsaPricing->usaPricingMylorBag($orderTaking);
            $pricingData = $orderTaking->pricing_data;
            if (!is_array($pricingData)) {
                $pricingData = [];
            }

            $projects = [];

            foreach ($targetDetails as $detail) {
                $detailId      = $detail->id;
                $selectedTiers = $this->resolveSelectedTiersForDetail($detail, $tierByDetailId);
                $builtTiers    = [];

                foreach ($selectedTiers as $tierNum) {
                    $i         = $tierNum - 1;
                    $qtyColumn = 'sku_qty' . $tierNum;
                    $skuQtyRaw = isset($detail->$qtyColumn) ? $detail->$qtyColumn : '[]';
                    $skuQty    = json_decode($skuQtyRaw, true);
                    if (!is_array($skuQty)) {
                        $skuQty = [];
                    }
                    $qty = array_sum($skuQty);

                    $machines = [];
                    foreach (self::COMPARE_MACHINES as $machineName) {
                        $machines[$machineName] = $this->buildMachineRateRow(
                            $pricingData,
                            $detailId,
                            $machineName,
                            $i,
                            $qty
                        );
                    }

                    $builtTiers[] = [
                        'tier'     => $tierNum,
                        'qty'      => $qty,
                        'machines' => $machines,
                    ];
                }

                if (count($builtTiers) === 1) {
                    $projects[] = array_merge(
                        [
                            'detail_id' => $detailId,
                            'job_name'  => isset($detail->job_name) ? $detail->job_name : null,
                        ],
                        $builtTiers[0]
                    );
                } else {
                    $projects[] = [
                        'detail_id' => $detailId,
                        'job_name'  => isset($detail->job_name) ? $detail->job_name : null,
                        'tiers'     => $builtTiers,
                    ];
                }
            }

            if (empty($projects)) {
                return [
                    'status'  => false,
                    'message' => 'No machine rates could be calculated for this order.',
                ];
            }

            return [
                'status'       => true,
                'order_id'     => $orderTaking->id,
                'order_ref'    => $orderTaking->order_ref,
                'ref_order_id' => $orderTaking->ref_order_id,
                'projects'     => $projects,
            ];
        } catch (\Exception $e) {
            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param array<int, int> $tierByDetailId query_detail_id => tier (1|2|3)
     * @return array<string, array<string, float|int|null>>
     */
    public function extractMachineRatesForExport(int $queryId, array $tierByDetailId = []): array
    {
        $rates = [];
        foreach (self::COMPARE_MACHINES as $machineName) {
            $rates[$machineName] = array_fill_keys(self::MACHINE_RATE_EXPORT_FIELDS, null);
        }

        $payload = $this->buildMachineRates($queryId, $tierByDetailId);

        if (empty($payload['status']) || empty($payload['projects'])) {
            return $rates;
        }

        $project = $payload['projects'][0];
        $machines = $project['machines'] ?? null;
        if (!is_array($machines) && !empty($project['tiers'][0]['machines'])) {
            $machines = $project['tiers'][0]['machines'];
        }

        if (!is_array($machines)) {
            return $rates;
        }

        foreach (self::COMPARE_MACHINES as $machineName) {
            $row = $machines[$machineName] ?? null;
            if (!is_array($row) || empty($row['available'])) {
                continue;
            }

            foreach (self::MACHINE_RATE_EXPORT_FIELDS as $field) {
                $rates[$machineName][$field] = $row[$field] ?? null;
            }
        }

        return $rates;
    }

    /**
     * @param array<int, int> $tierByDetailId query_detail_id => tier (1|2|3)
     * @return array<string, array{unit_price: float|null, product_cost_unit_price: float|null}>
     */
    public function extractMachineUnitPrices(int $queryId, array $tierByDetailId = []): array
    {
        $rates = $this->extractMachineRatesForExport($queryId, $tierByDetailId);
        $prices = [];

        foreach (self::COMPARE_MACHINES as $machineName) {
            $row = $rates[$machineName] ?? [];
            $prices[$machineName] = [
                'unit_price'              => $row['unit_price'] ?? null,
                'product_cost_unit_price' => $row['product_cost_unit_price'] ?? null,
            ];
        }

        return $prices;
    }

    /**
     * @param array<int, int> $tierByDetailId query_detail_id => tier (1|2|3)
     */
    public function buildWithLogs(int $queryId, array $tierByDetailId = []): array
    {
        try {
            $orderTaking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])->find($queryId);
            if (!$orderTaking) {
                return ['status' => false, 'message' => 'Order not found'];
            }

            $planResponse = null;
            if ((int) $orderTaking->status_order !== 5) {
                $this->mylorBagPricing->mylarMachineSelected($orderTaking->order_Detail);
                $orderTaking = UsCustomerOrderLastest::with('order_Detail.pdf')->find($queryId);
                $planResponse = mylorplancreate($orderTaking);
            }
            $orderTaking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])->find($queryId);

            $this->mylorBagPricing->weight_calculate($orderTaking);
            $this->mylorBagPricing->shipment_cost2($orderTaking);

            if ($planResponse === 'ups issue') {
                return [
                    'status'   => false,
                    'message'  => 'UPS shipment issue — USA pricing unavailable.',
                    'blockers' => collectMylorBagUsaPricingBlockers($orderTaking, 'ups issue', false),
                ];
            }

            $targetDetails = $this->resolveTargetDetails($orderTaking->order_Detail, $tierByDetailId);

            if ($targetDetails->isEmpty()) {
                return [
                    'status'  => false,
                    'message' => 'No matching project found for this order form tier.',
                ];
            }

            foreach ($targetDetails as $singleDetail) {
                $machineUsed = json_decode($singleDetail->machineused, true);
                if (!is_array($machineUsed)) {
                    $machineUsed = [];
                }
                if (!in_array('Cw - Digital', $machineUsed, true)) {
                    return [
                        'status'   => false,
                        'message'  => 'Cw - Digital machine not assigned — USA pricing unavailable.',
                        'blockers' => collectMylorBagUsaPricingBlockers($orderTaking, null, false),
                    ];
                }
            }

            $this->mylorBagForUsaPricing->usaPricingMylorBag($orderTaking);
            $pricingData = $orderTaking->pricing_data;
            if (!is_array($pricingData)) {
                $pricingData = [];
            }

            $layoutUps = MylorPlanLayout::where('query_id', $orderTaking->id)
                ->pluck('no_of_ups', 'plan_id')
                ->toArray();

            $machine  = 'Cw - Digital';
            $projects = [];
            $notmatch = 0;

            foreach ($targetDetails as $detail) {
                $detailId      = $detail->id;
                $machineData   = isset($pricingData[$detailId][$machine]) ? $pricingData[$detailId][$machine] : null;
                $selectedTiers = $this->resolveSelectedTiersForDetail($detail, $tierByDetailId);
                $builtTiers    = [];
                $tierLogsKeyed = [];

                foreach ($selectedTiers as $tierNum) {
                    $i      = $tierNum - 1;
                    $planId = ($machineData && isset($machineData['plan_id'][$i])) ? $machineData['plan_id'][$i] : null;

                    if (!$machineData || !$planId) {
                        $notmatch = 1;
                        continue;
                    }

                    $productCost  = (float) (isset($machineData['product_cost'][$i]) ? $machineData['product_cost'][$i] : 0);
                    $shipmentCost = (float) (isset($machineData['shipment_cost'][$i]) ? $machineData['shipment_cost'][$i] : 0);
                    $totalCost    = $productCost + $shipmentCost;
                    $percentage   = getPercentageOfPrice($totalCost, 0);
                    $premiumTotal = $totalCost + (($totalCost / 100) * $percentage);
                    $qtyColumn    = 'sku_qty' . $tierNum;
                    $skuQtyRaw    = isset($detail->$qtyColumn) ? $detail->$qtyColumn : '[]';
                    $skuQty       = json_decode($skuQtyRaw, true);
                    if (!is_array($skuQty)) {
                        $skuQty = [];
                    }
                    $qty       = array_sum($skuQty);
                    $mylorPlan = MylorPlan::with(['layouts.layout_details'])->find($planId);
                    $jobData   = $this->formatPlanJobs($mylorPlan);

                    $builtTiers[] = [
                        'tier'               => $tierNum,
                        'qty'                => $qty,
                        'no_of_jobs'         => $jobData['no_of_jobs'],
                        'jobs'               => $jobData['jobs'],
                        'product_cost'       => round($productCost, 3),
                        'shipment_cost'      => round($shipmentCost, 3),
                        'total_cost'         => round($totalCost, 3),
                        'percentage'         => $percentage,
                        'price_with_premium' => round($premiumTotal, 3),
                        'unit_cost'          => $qty > 0 ? round($totalCost / $qty, 3) : 0,
                        'unit_price'         => $qty > 0 ? round($premiumTotal / $qty, 3) : 0,
                        'running_meter'      => isset($machineData['running_meter'][$i]) ? $machineData['running_meter'][$i] : 0,
                        'plan_id'            => $planId,
                        'no_of_ups'          => isset($layoutUps[$planId]) ? $layoutUps[$planId] : 0,
                        'size_used'          => $mylorPlan ? $mylorPlan->size_used : null,
                        'compitable'         => $mylorPlan ? $mylorPlan->compitable : null,
                    ];

                    $summary = isset($machineData['summary'][$i]) ? $machineData['summary'][$i] : [];
                    $lines   = [];
                    foreach ($summary as $line) {
                        $lines[] = [
                            'narration'   => isset($line['narration']) ? $line['narration'] : null,
                            'total_price' => isset($line['total_price']) ? round((float) $line['total_price'], 3) : null,
                            'qty'         => isset($line['qty']) ? $line['qty'] : null,
                            'unit'        => isset($line['unit']) ? $line['unit'] : null,
                            'cost'        => isset($line['cost']) ? $line['cost'] : null,
                            'qty_logs'    => isset($line['qty_logs']) ? $line['qty_logs'] : null,
                        ];
                    }
                    $tierLogsKeyed['tier' . $tierNum] = $lines;
                }

                if (count($builtTiers) === 1) {
                    $projects[] = array_merge(
                        [
                            'detail_id' => $detailId,
                            'job_name'  => isset($detail->job_name) ? $detail->job_name : null,
                        ],
                        $builtTiers[0],
                        ['logs' => isset($tierLogsKeyed['tier' . $builtTiers[0]['tier']]) ? $tierLogsKeyed['tier' . $builtTiers[0]['tier']] : []]
                    );
                } else {
                    $projects[] = [
                        'detail_id' => $detailId,
                        'job_name'  => isset($detail->job_name) ? $detail->job_name : null,
                        'tiers'     => $builtTiers,
                        'logs'      => $tierLogsKeyed,
                    ];
                }
            }

            if ($notmatch || empty($projects)) {
                return [
                    'status'   => false,
                    'message'  => empty($projects)
                        ? 'No matching project found for this order form tier.'
                        : 'USA pricing incomplete for the selected tier.',
                    'blockers' => collectMylorBagUsaPricingBlockers($orderTaking, $orderTaking, true),
                ];
            }

            return [
                'status'       => true,
                'order_id'     => $orderTaking->id,
                'order_ref'    => $orderTaking->order_ref,
                'ref_order_id' => $orderTaking->ref_order_id,
                'projects'     => $projects,
            ];
        } catch (\Exception $e) {
            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * When invoiced tiers are provided (customer order), only those query lines are planned.
     *
     * @param array<int, int> $tierByDetailId
     */
    private function resolveTargetDetails($orderDetails, array $tierByDetailId)
    {
        if (empty($tierByDetailId)) {
            return $orderDetails;
        }

        return $orderDetails->filter(function ($d) use ($tierByDetailId) {
            return isset($tierByDetailId[$d->id]);
        })->values();
    }

    /**
     * @return int[]
     */
    private function resolveSelectedTiersForDetail($detail, array $tierByDetailId): array
    {
        $detailId = (int) $detail->id;

        if (isset($tierByDetailId[$detailId])) {
            return [(int) $tierByDetailId[$detailId]];
        }

        if (!empty($detail->selected_tier)) {
            $decoded = json_decode($detail->selected_tier, true);
            if (is_array($decoded) && !empty($decoded)) {
                return array_values(array_filter(
                    array_map('intval', $decoded),
                    function ($t) {
                        return $t >= 1 && $t <= 3;
                    }
                ));
            }
        }

        return [1];
    }

    private function ensureMachinesAssignedForComparison($orderDetails): void
    {
        foreach ($orderDetails as $detail) {
            if ((int) $detail->type !== 2) {
                continue;
            }

            $machineUsed = json_decode($detail->machineused, true);
            if (!is_array($machineUsed)) {
                $machineUsed = [];
            }

            foreach (self::COMPARE_MACHINES as $machineName) {
                if (!in_array($machineName, $machineUsed, true)) {
                    $machineUsed[] = $machineName;
                }
            }

            $detail->machineused = json_encode(array_values($machineUsed));
            $detail->save();
        }
    }

    private function buildMachineRateRow(array $pricingData, int $detailId, string $machineName, int $tierIndex, int $qty): array
    {
        $machineData = isset($pricingData[$detailId][$machineName]) ? $pricingData[$detailId][$machineName] : null;
        $planId      = ($machineData && isset($machineData['plan_id'][$tierIndex])) ? $machineData['plan_id'][$tierIndex] : null;

        if (!$machineData || !$planId) {
            return [
                'available' => false,
                'message'   => 'Plan not available for ' . $machineName . '.',
            ];
        }

        $productCost  = (float) (isset($machineData['product_cost'][$tierIndex]) ? $machineData['product_cost'][$tierIndex] : 0);
        $shipmentCost = (float) (isset($machineData['shipment_cost'][$tierIndex]) ? $machineData['shipment_cost'][$tierIndex] : 0);
        $totalCost    = $productCost + $shipmentCost;
        $percentage   = getPercentageOfPrice($totalCost, 0);
        $premiumTotal = $totalCost + (($totalCost / 100) * $percentage);

        $unitPrice = $qty > 0 ? round($premiumTotal / $qty, 4) : 0;
        $productCostUnitPrice = $qty > 0 ? round($productCost / $qty, 4) : 0;

        return [
            'available'               => true,
            'unit_price'              => $unitPrice,
            'dpp'                     => $unitPrice,
            'product_cost_unit_price' => $productCostUnitPrice,
            'unit_cost'               => $qty > 0 ? round($totalCost / $qty, 4) : 0,
            'product_cost'       => round($productCost, 3),
            'shipment_cost'      => round($shipmentCost, 3),
            'total_cost'         => round($totalCost, 3),
            'percentage'         => $percentage,
            'price_with_premium' => round($premiumTotal, 3),
            'plan_id'            => $planId,
            'running_meter'      => isset($machineData['running_meter'][$tierIndex]) ? $machineData['running_meter'][$tierIndex] : 0,
        ];
    }

    private function formatPlanJobs($plan): array
    {
        if (!$plan) {
            return ['no_of_jobs' => 0, 'jobs' => []];
        }

        $jobs = [];
        foreach ($plan->layouts->sortBy('job_no') as $layout) {
            $skus = [];
            foreach ($layout->layout_details as $detail) {
                $skus[] = [
                    'sku_id'         => $detail->sku_id,
                    'sku_name'       => $detail->sku_name,
                    'qty'            => $detail->qty,
                    'component_name' => $detail->ComponentName,
                ];
            }

            $jobs[] = [
                'job_no'              => $layout->job_no,
                'layout_id'           => $layout->id,
                'no_of_ups'           => $layout->no_of_ups,
                'running_meter'       => $layout->running_meter,
                'waste'               => $layout->waste,
                'total_running_meter' => $layout->total_running_meter,
                'sqm'                 => $layout->sqm,
                'click'               => $layout->click,
                'impression'          => $layout->impression,
                'total_ups_on_click'  => $layout->total_ups_on_click,
                'skus'                => $skus,
            ];
        }

        return [
            'no_of_jobs' => count($jobs),
            'jobs'       => $jobs,
        ];
    }
}
