<?php

namespace App\Services;

use App\Constants\FoldingFinishingIds;
use App\FinishingOption;
use App\FinishingSourcePrice;
use App\Models\UsOrderMaterial;
use App\Traits\MyClass;
use App\XmlMachine;
use Illuminate\Support\Collection;

class RealTimeUppingPricingService
{
    private const DEFAULT_BOARD_ID = 123; // 18 PT White Card Board
    private const PK_SM_MACHINE_ID = 7;
    private const KOMORI_MACHINE_ID = 2;
    private const DEFAULT_UPS_SERVICE = 9; // DHL

    /** Die Cut Templates nest used for carton area / shipment weight when a DXF exists. */
    private $dctCandidate = null;

    /** One-carton net area from DCT dieline API (part_list.area), cm². */
    private $dielineAreaCm2 = 0.0;

    private $lastCartonAreaCm2 = 0.0;

    /**
     * @param  array  $xmlDetails
     * @param  array<int>  $finishIds
     * @param  int  $quantity
     * @param  int|null  $boardId
     * @param  int  $pantoneColors
     * @param  array<int, string>  $imageUrls
     * @param  array{dimension_values?: array, dimension_names?: array, product_id?: int}  $weightContext
     */
    public function calculate(
        array $xmlDetails,
        array $finishIds,
        int $quantity,
        ?int $boardId = null,
        int $pantoneColors = 1,
        array $imageUrls = [],
        array $weightContext = []
    ): array {
        $layouts = $xmlDetails['layouts'] ?? [];
        if (empty($layouts)) {
            return [
                'success' => false,
                'message' => 'No layouts available for pricing.',
                'prices' => [],
            ];
        }

        $boardId = $boardId ?: self::DEFAULT_BOARD_ID;
        $board = UsOrderMaterial::find($boardId);
        if (!$board) {
            return [
                'success' => false,
                'message' => 'Board/material not found.',
                'prices' => [],
            ];
        }

        $finishIds = array_values(array_unique(array_map('intval', $finishIds)));
        if (empty($finishIds)) {
            $finishIds = [FoldingFinishingIds::CMYK4_0, FoldingFinishingIds::DIE_CUTTING];
        }

        $pricingFinishIds = $this->expandPricingFinishIds($finishIds);
        $finishes = FinishingOption::whereIn('id', $pricingFinishIds)->get()->keyBy('id');

        $machines = [
            'pk_sm' => XmlMachine::find(self::PK_SM_MACHINE_ID),
            'komori' => XmlMachine::find(self::KOMORI_MACHINE_ID),
        ];

        $this->dctCandidate = is_array($weightContext['dct_candidate'] ?? null)
            ? $weightContext['dct_candidate']
            : null;
        $this->dielineAreaCm2 = (float) ($weightContext['dieline_area_cm2'] ?? 0);

        $blankAreaCm2 = $this->foldingSnapAreaCm2(
            $weightContext['dimension_names'] ?? [],
            $weightContext['dimension_values'] ?? [],
            (int) ($weightContext['product_id'] ?? 0)
        );

        $prices = [];
        foreach ($machines as $key => $machine) {
            if (!$machine) {
                continue;
            }
            $prices[$key] = $this->priceForMachine(
                $machine,
                $layouts,
                $finishes,
                $pricingFinishIds,
                $board,
                $quantity,
                $pantoneColors,
                $key === 'komori',
                $imageUrls,
                $finishIds,
                $blankAreaCm2
            );
        }

        return [
            'success' => true,
            'board' => [
                'id' => $board->id,
                'name' => $board->product_name,
                'gram' => $board->gram,
            ],
            'carton_area_cm2' => $this->lastCartonAreaCm2 > 0 ? $this->lastCartonAreaCm2 : null,
            'finish_ids' => $finishIds,
            'pricing_finish_ids' => $pricingFinishIds,
            'prices' => $prices,
        ];
    }

    /**
     * @param  array<int>  $finishIds
     */
    public function buildFrontColors(array $finishIds, int $pantoneColors = 1): string
    {
        $name = '';
        $spotColors = 0;

        foreach ($finishIds as $finishId) {
            $finishId = (int) $finishId;
            if ($finishId === FoldingFinishingIds::WHITE || $finishId === FoldingFinishingIds::DROPOFF_UV) {
                $spotColors++;
            }
            if ($finishId === FoldingFinishingIds::CMYK4_0 || $finishId === FoldingFinishingIds::CMYK4_4) {
                $name = 'CMYK ';
            }
            if ($finishId === FoldingFinishingIds::PANTONE) {
                $spotColors += max(1, $pantoneColors);
            }
        }

        if ($name === '' && $spotColors === 0) {
            return 'CMYK ';
        }

        $y = 1;
        while ($y < $spotColors) {
            $name .= ($y === 1) ? ('+ S' . $y) : (',S' . $y);
            $y++;
        }

        return $name !== '' ? $name : 'CMYK ';
    }

    /**
     * @param  array<int>  $finishIds
     */
    public function countPlates(array $finishIds, int $pantoneColors = 1): int
    {
        $plates = 0;
        foreach ($finishIds as $finishId) {
            $finishId = (int) $finishId;
            if ($finishId === FoldingFinishingIds::CMYK4_0) {
                $plates += 4;
            } elseif ($finishId === FoldingFinishingIds::CMYK4_4) {
                $plates += 8;
            } elseif ($finishId === FoldingFinishingIds::PANTONE) {
                $plates += max(1, $pantoneColors);
            } elseif ($finishId === FoldingFinishingIds::WHITE || $finishId === FoldingFinishingIds::DROPOFF_UV) {
                $plates += 1;
            }
        }

        return $plates;
    }

    /**
     * PK_SM102_29X41_5_color vs US_Komori_29x41_6_color SheetFedPress XML.
     */
    private function dctPressProfile(int $machineId): array
    {
        if ($machineId === self::KOMORI_MACHINE_ID) {
            return [
                'name' => 'US_Komori_29x41_6_color',
                'make_ready' => 100,
                'per_plate' => 60,
                'running_pct' => 0.015,
            ];
        }

        return [
            'name' => 'PK_SM102_29X41_5_color',
            'make_ready' => 100,
            'per_plate' => 50,
            'running_pct' => 0.015,
        ];
    }

    private function applyDctPressWasteToLayout(array $layout, int $machineId, int $plates): array
    {
        $workstyle = (string) ($layout['workstyle'] ?? '');
        if (stripos($workstyle, 'Die Cut') === false && empty($layout['running_sheets'])) {
            return $layout;
        }

        $running = (int) ($layout['running_sheets'] ?? 0);
        if ($running < 1) {
            $copies = (int) ($layout['copies'] ?? 0);
            $wastage = (int) ($layout['wastage_copies'] ?? 0);
            $running = max(0, $copies - $wastage);
            if ($running < 1) {
                $running = $copies;
            }
        }

        $profile = $this->dctPressProfile($machineId);
        $makeReady = (int) $profile['make_ready'];
        $plateWaste = (int) $profile['per_plate'] * max(0, $plates);
        $pressWaste = $makeReady + $plateWaste;
        $runningPct = (float) $profile['running_pct'];
        $runningWaste = (int) round($running * $runningPct);
        $wasteOnWaste = (int) round($pressWaste * $runningPct);
        $totalWaste = $pressWaste + $runningWaste + $wasteOnWaste;

        $layout['running_sheets'] = $running;
        $layout['copies'] = (string) ($running + $totalWaste);
        $layout['wastage_copies'] = (string) $totalWaste;
        $layout['press_name'] = $profile['name'];
        $layout['press_waste'] = [
            'make_ready' => $makeReady,
            'plates' => max(0, $plates),
            'per_plate' => (int) $profile['per_plate'],
            'plate_waste' => $plateWaste,
            'running_sheets' => $running,
            'running_waste' => $runningWaste,
            'waste_on_waste' => $wasteOnWaste,
            'running_pct' => $runningPct,
            'total_waste' => $totalWaste,
            'total_sheets' => $running + $totalWaste,
            'press' => $profile['name'],
        ];

        return $layout;
    }

    /**
     * @param  array<int>  $finishIds
     * @return array<int>
     */
    private function expandPricingFinishIds(array $finishIds): array
    {
        $ids = $finishIds;

        foreach ($finishIds as $finishId) {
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

    private function priceForMachine(
        XmlMachine $machine,
        array $layouts,
        Collection $finishes,
        array $pricingFinishIds,
        UsOrderMaterial $board,
        int $quantity,
        int $pantoneColors,
        bool $isUs,
        array $imageUrls = [],
        array $sourceFinishIds = [],
        float $blankAreaCm2 = 0.0
    ): array {
        $countryId = (int) $machine->country;
        $machineId = (int) $machine->id;
        $plates = $this->countPlates($sourceFinishIds ?: $pricingFinishIds, $pantoneColors);

        $materialPriceRow = FinishingSourcePrice::where('type', 'material')
            ->where('finishing_id', $board->id)
            ->where('machine_id', $machineId)
            ->where('country_source_id', $countryId)
            ->first();

        $kgPrice = (float) ($materialPriceRow->kg_price ?? 0);
        $formDrafts = [];
        $chargedDieKeys = [];
        $planShipmentWeight = 0.0;

        // Order qty per layout (never double-count across forms)
        $layoutQtys = $this->allocateOrderQtyPerLayout($layouts, $quantity);

        foreach ($layouts as $layoutIndex => $layout) {
            $layout = $this->applyDctPressWasteToLayout($layout, $machineId, $plates);
            $copies = (float) ($layout['copies'] ?? 0);
            $wastage = (float) ($layout['wastage_copies'] ?? 0);
            $totalSheets = $copies;
            $layoutSheets = max(0, $copies - $wastage);
            $layoutQty = (int) ($layoutQtys[$layoutIndex] ?? $quantity);

            $cutParts = preg_split('/[x×\s]+/', trim((string) ($layout['cut_sheet_size'] ?? ''))) ?: [];
            $widthMm = (float) ($cutParts[0] ?? 0);
            $heightMm = (float) ($cutParts[1] ?? 0);
            $sizeDisplay = trim(
                ($widthMm ? ($widthMm . 'mm') : '') .
                ($widthMm && $heightMm ? ' x ' : '') .
                ($heightMm ? ($heightMm . 'mm') : '')
            );

            $sheetSqm = ($widthMm / 1000) * ($heightMm / 1000);
            $sheetWeightKg = ((float) $board->gram * $sheetSqm) / 1000;
            $sheetCost = $sheetWeightKg * $kgPrice;
            $materialCost = $sheetCost * $totalSheets;

            // Area from sheet × this row's Area usage ÷ Ups; qty from Required Qty
            $weightQty = $this->requiredQtyForLayout($layout, $layoutQty);
            $shipmentWeight = $this->estimateShipmentWeightKg($layout, $board, $weightQty, $blankAreaCm2);
            $cartonAreaCm2 = $this->lastCartonAreaCm2;
            $planShipmentWeight += $shipmentWeight;

            $finishRows = [];
            $layoutProductTotal = $materialCost;

            $cuttingLen = (float) ($layout['cutting_length'] ?? 0);
            $creasingLen = (float) ($layout['creasing_length'] ?? 0);
            $perfLen = (float) ($layout['perforation_length'] ?? 0);
            $dieKey = round($cuttingLen, 2) . '|' . round($creasingLen, 2) . '|' . round($perfLen, 2);
            $dieInches = ($cuttingLen + $creasingLen + $perfLen) / 25.4;
            if ($isUs) {
                $dieInches += 200;
            }

            foreach ($pricingFinishIds as $finishId) {
                $finish = $finishes->get($finishId);
                if (!$finish) {
                    continue;
                }

                if ($isUs && in_array($finishId, [FoldingFinishingIds::CMYK4_0, FoldingFinishingIds::CMYK4_4, FoldingFinishingIds::PANTONE], true)) {
                    continue;
                }
                if (!$isUs && $finishId === FoldingFinishingIds::CIP_PRINTING) {
                    continue;
                }

                // Die making is once per unique die (not every form)
                $chargeDieMaking = true;
                if ($finishId === FoldingFinishingIds::DIE_MAKING) {
                    if (isset($chargedDieKeys[$dieKey])) {
                        $chargeDieMaking = false;
                    } else {
                        $chargedDieKeys[$dieKey] = true;
                    }
                }

                $sourcePrice = FinishingSourcePrice::where('type', 'finishes')
                    ->where('finishing_id', $finishId)
                    ->where('machine_id', $machineId)
                    ->where('country_source_id', $countryId)
                    ->first();

                if (!$sourcePrice) {
                    $sourcePrice = FinishingSourcePrice::where('type', 'finishes')
                        ->where('finishing_id', $finishId)
                        ->where('machine_id', $machineId)
                        ->first();
                }

                $sheetPrice = (float) ($sourcePrice->sheet_price ?? 0);
                $unitPrice = (float) ($sourcePrice->unit_price ?? 0);
                $startupPrice = (float) ($sourcePrice->startup_price ?? 0);

                // Unit finishes use this form's share of order qty (Straight Line, Striping, etc.)
                $usedQty = $layoutQty;
                if ($finishId === FoldingFinishingIds::DIE_MAKING) {
                    $usedQty = $dieInches;
                }

                $runTotal = 0.0;
                if ($finishId === FoldingFinishingIds::DIE_MAKING && !$chargeDieMaking) {
                    $runTotal = 0.0;
                    $startupPrice = 0.0;
                } elseif ($finishId === FoldingFinishingIds::PANTONE) {
                    $runTotal = $pantoneColors * (($sheetPrice * $layoutSheets) + ($unitPrice * $usedQty));
                } else {
                    $runTotal = ($sheetPrice * $layoutSheets) + ($unitPrice * $usedQty);
                }

                $runQty = $layoutSheets;
                $runRate = $sheetPrice;
                if ($sheetPrice <= 0 && $unitPrice > 0) {
                    $runQty = $usedQty;
                    $runRate = $unitPrice;
                } elseif ($sheetPrice > 0 && $unitPrice > 0 && $finishId === FoldingFinishingIds::DIE_MAKING) {
                    $runQty = $usedQty;
                    $runRate = $unitPrice;
                } elseif ($sheetPrice <= 0 && $unitPrice <= 0 && $runTotal > 0 && $usedQty > 0) {
                    $runQty = $usedQty;
                    $runRate = $runTotal / $usedQty;
                }

                // Form-wise run charge
                if ($runTotal > 0.0001) {
                    $finishRows[] = [
                        'name' => $finish->name,
                        'value' => round($runTotal, 3),
                        'is_money' => true,
                        'scope' => 'form',
                        'qty' => round((float) $runQty, 3),
                        'rate' => round((float) $runRate, 4),
                    ];
                    $layoutProductTotal += $runTotal;
                }

                // Startup once per form (Straight Line / White / CMYK / etc.)
                if ($startupPrice > 0.0001) {
                    $finishRows[] = [
                        'name' => $finish->name . ' / Startup',
                        'value' => round($startupPrice, 3),
                        'is_money' => true,
                        'scope' => 'form',
                        'qty' => 1,
                        'rate' => round($startupPrice, 4),
                    ];
                    $layoutProductTotal += $startupPrice;
                }
            }

            $misc = 0.0;
            if ($isUs) {
                $misc = $layoutProductTotal * 0.05;
                $finishRows[] = [
                    'name' => 'Misc Charges (5%)',
                    'value' => round($misc, 3),
                    'is_money' => true,
                    'scope' => 'form',
                    'qty' => 1,
                    'rate' => round($misc, 4),
                ];
                $layoutProductTotal += $misc;
            }

            $formDrafts[] = [
                'layout_index' => $layoutIndex,
                'layout' => $layout,
                'size_display' => $sizeDisplay,
                'material_cost' => $materialCost,
                'shipment_weight' => $shipmentWeight,
                'carton_area_cm2' => $cartonAreaCm2,
                'finish_rows' => $finishRows,
                'product_total' => $layoutProductTotal,
            ];
        }

        // Plan-level PK shipment from weight tables; US is % form-wise
        $planShipmentTotal = 0.0;
        if ($isUs) {
            foreach ($formDrafts as $draft) {
                $planShipmentTotal += $draft['product_total'] * 0.10;
            }
        } else {
            $planShipmentTotal = $this->calculatePkShipmentCost($planShipmentWeight, $countryId);
        }

        $forms = [];
        $planProductTotal = 0.0;

        foreach ($formDrafts as $draft) {
            $layoutIndex = $draft['layout_index'];
            $layout = $draft['layout'];
            $productTotal = $draft['product_total'];
            $shipmentWeight = $draft['shipment_weight'];
            $planProductTotal += $productTotal;

            if ($isUs) {
                $shipmentCost = $productTotal * 0.10;
            } else {
                $share = $planShipmentWeight > 0 ? ($shipmentWeight / $planShipmentWeight) : (1 / max(1, count($formDrafts)));
                $shipmentCost = $planShipmentTotal * $share;
            }

            // Match plan view: Total Cost = product (incl misc), shipment separate
            $layoutTotal = $productTotal;

            $costRows = [];
            $formCopies = (float) ($layout['copies'] ?? 0);
            $costRows[] = [
                'name' => 'Material Cost',
                'value' => round($draft['material_cost'], 3),
                'is_money' => true,
                'qty' => round($formCopies, 3),
                'rate' => $formCopies > 0 ? round($draft['material_cost'] / $formCopies, 4) : 0,
            ];
            $costRows[] = [
                'name' => 'Area',
                'value' => round((float) ($draft['carton_area_cm2'] ?? 0), 3),
                'is_money' => false,
            ];
            $costRows[] = [
                'name' => 'Shipment Weight',
                'value' => round($shipmentWeight, 3),
                'is_money' => false,
            ];
            $costRows[] = [
                'name' => 'Shipment Cost',
                'value' => round($shipmentCost, 3),
                'is_money' => true,
            ];
            foreach ($draft['finish_rows'] as $row) {
                $costRows[] = $row;
            }
            $costRows[] = [
                'name' => 'Total Cost',
                'value' => round($layoutTotal, 3),
                'is_money' => true,
                'is_total' => true,
            ];

            $placedObjects = $layout['placed_objects'] ?? [];
            $components = [];
            $totalArea = 0.0;
            foreach ($placedObjects as $obj) {
                $totalArea += (float) ($obj['area_usage'] ?? 0);
            }
            if ($totalArea <= 0) {
                $totalUps = 0;
                foreach ($placedObjects as $obj) {
                    $totalUps += (int) ($obj['ups'] ?? 0);
                }
                $totalArea = max(1, $totalUps ?: count($placedObjects) ?: 1);
            }

            foreach ($placedObjects as $obj) {
                $area = (float) ($obj['area_usage'] ?? 0);
                if ($area <= 0) {
                    $area = max(1, (int) ($obj['ups'] ?? 1));
                }
                $share = $area / $totalArea;
                // Plan allocates product cost by area usage
                $compTotal = $layoutTotal * $share;
                $reqQty = (int) ($obj['required_copies'] ?? 0);
                $outQty = (int) ($obj['produced_copies'] ?? $reqQty);
                $compUnit = $reqQty > 0 ? ($compTotal / $reqQty) : 0;

                $components[] = [
                    'name' => $obj['component_name'] ?? 'SKU',
                    'ups' => (int) ($obj['ups'] ?? 0),
                    'required_qty' => $reqQty,
                    'output_qty' => $outQty,
                    'area_usage' => $obj['area_usage'] ?? '',
                    'unit_price' => round($compUnit, 3),
                    'total_price' => round($compTotal, 3),
                ];
            }

            if (empty($components)) {
                $components[] = [
                    'name' => 'SKU_1',
                    'ups' => (int) ($layout['total_ups'] ?? 1),
                    'required_qty' => $quantity,
                    'output_qty' => $quantity,
                    'area_usage' => '100',
                    'unit_price' => round($quantity > 0 ? ($layoutTotal / $quantity) : 0, 3),
                    'total_price' => round($layoutTotal, 3),
                ];
            }

            $copies = (int) ($layout['copies'] ?? 0);
            $wastage = (int) ($layout['wastage_copies'] ?? 0);
            $printCopies = max(0, $copies - $wastage);

            $forms[] = [
                'form_index' => $layoutIndex + 1,
                'sheet' => [
                    'material' => $board->product_name,
                    'size' => $draft['size_display'] ?: (string) ($layout['cut_sheet_size'] ?? ''),
                    'copies' => $copies,
                    'print_copies' => $printCopies,
                    'wastage_copies' => $wastage,
                    'copies_display' => $copies . ' (' . $printCopies . ' + ' . $wastage . ')',
                    'press' => $machine->name,
                    'carton_area_cm2' => round((float) ($draft['carton_area_cm2'] ?? 0), 3),
                ],
                'cost_details' => $costRows,
                'components' => $components,
                'product_total' => round($productTotal, 3),
                'shipment_cost' => round($shipmentCost, 3),
                'shipment_weight' => round($shipmentWeight, 3),
                'carton_area_cm2' => round((float) ($draft['carton_area_cm2'] ?? 0), 3),
                'total_cost' => round($layoutTotal, 3),
                'grand_total' => round($productTotal + $shipmentCost, 3),
                'image_url' => $imageUrls[$layoutIndex] ?? ($imageUrls[0] ?? null),
            ];
        }

        $grandTotal = $planProductTotal + $planShipmentTotal;

        // Same as quote calculator: premium % on (product + shipment)
        $premiumPct = (float) (getPercentageOfPrice($grandTotal, 0) ?? 0);
        $calculatedTotal = $grandTotal + (($grandTotal / 100) * $premiumPct);
        $calculatedUnit = $quantity > 0 ? ($calculatedTotal / $quantity) : 0;

        return [
            'machine_id' => $machineId,
            'machine_name' => $machine->name,
            'press' => $machine->machine_inflow_name,
            'country_id' => $countryId,
            'is_us' => $isUs,
            'product_total' => round($planProductTotal, 2),
            'shipment' => round($planShipmentTotal, 2),
            'shipment_weight' => round($planShipmentWeight, 3),
            'carton_area_cm2' => round($this->lastCartonAreaCm2, 3),
            'total' => round($grandTotal, 2),
            'unit_price' => round($quantity > 0 ? ($grandTotal / $quantity) : 0, 4),
            'premium_percentage' => $premiumPct,
            'premium_amount' => round($calculatedTotal - $grandTotal, 2),
            'calculated_total' => round($calculatedTotal, 2),
            'calculated_unit' => round($calculatedUnit, 4),
            'forms' => $forms,
        ];
    }

    /**
     * Split submitted order qty across layouts without double-counting.
     * If RequiredCopies already partition the order, use them; if they over-count
     * (multi-up / multi-form duplication), apportion $quantity by share.
     *
     * @param  array<int, array>  $layouts
     * @return array<int, int>
     */
    private function allocateOrderQtyPerLayout(array $layouts, int $quantity): array
    {
        $quantity = max(0, $quantity);
        $count = count($layouts);
        if ($count === 0) {
            return [];
        }
        if ($count === 1) {
            return [0 => $quantity];
        }

        $raw = [];
        $totalRaw = 0;
        foreach ($layouts as $i => $layout) {
            $sum = 0;
            foreach ($layout['placed_objects'] ?? [] as $obj) {
                $sum += (int) ($obj['required_copies'] ?? 0);
            }
            if ($sum <= 0) {
                $sum = max(1, (int) ($layout['total_ups'] ?? 1));
            }
            $raw[$i] = $sum;
            $totalRaw += $sum;
        }

        // Required copies already look like a clean partition of the order
        if ($totalRaw > 0 && $totalRaw <= $quantity) {
            $allocated = $raw;
            $remainder = $quantity - $totalRaw;
            if ($remainder > 0) {
                $maxKey = array_keys($raw, max($raw))[0];
                $allocated[$maxKey] += $remainder;
            }
            return $allocated;
        }

        // Over-count: split order qty by relative share
        $allocated = [];
        $assigned = 0;
        $lastKey = array_key_last($raw);
        foreach ($raw as $i => $shareRaw) {
            if ($i === $lastKey) {
                $allocated[$i] = max(0, $quantity - $assigned);
            } else {
                $part = (int) round($quantity * ($shareRaw / max(1, $totalRaw)));
                $allocated[$i] = $part;
                $assigned += $part;
            }
        }

        return $allocated;
    }

    /**
     * Weight qty is the form's Required Qty (placed objects), not leftover order qty.
     */
    private function requiredQtyForLayout(array $layout, int $fallbackQty): int
    {
        $sum = 0;
        foreach ($layout['placed_objects'] ?? [] as $obj) {
            $sum += max(0, (int) ($obj['required_copies'] ?? 0));
        }

        return $sum > 0 ? $sum : max(0, $fallbackQty);
    }

    /**
     * One carton area, then gsm × 1.13 × required qty.
     * DXF jobs use Die Cut Templates nest: sheet × efficiency ÷ ups (same as DCT Get Prices).
     */
    private function estimateShipmentWeightKg(array $layout, UsOrderMaterial $board, int $quantity, float $snapBlankCm2 = 0.0): float
    {
        $gram = (float) ($board->gram ?: 0);
        if ($gram <= 0 || $quantity <= 0) {
            return 0.0;
        }

        $areaCm2 = $this->dielineAreaCm2 > 0
            ? round($this->dielineAreaCm2, 3)
            : $this->oneCartonAreaCm2($layout, $snapBlankCm2);
        $this->lastCartonAreaCm2 = $areaCm2;
        if ($areaCm2 <= 0) {
            return 0.0;
        }

        $pieceGrams = ($areaCm2 / 10000) * $gram * 1.13;

        return ($pieceGrams * $quantity) / 1000;
    }

    /**
     * DCT/IMP often return the whole 2-up DXF area (~2555 cm²). Weight needs one carton.
     */
    private function splitCombinedDielineArea(float $areaCm2, array $layout, float $snapBlankCm2): float
    {
        if ($areaCm2 <= 0) {
            return 0.0;
        }

        $ups = 1;
        if (is_array($this->dctCandidate)) {
            $efficiency = (float) ($this->dctCandidate['efficiency'] ?? 0);
            if ($efficiency > 1) {
                $efficiency = $efficiency / 100;
            }
            $ups = max(
                $ups,
                (int) ($this->dctCandidate['ups'] ?? 0),
                (int) ($this->dctCandidate['num_x'] ?? 0) * max(1, (int) ($this->dctCandidate['num_y'] ?? 1))
            );
            if ($ups < 2 && $efficiency >= 0.5) {
                $ups = 2;
            }
        }
        foreach ($layout['placed_objects'] ?? [] as $obj) {
            $ups = max($ups, (int) ($obj['ups'] ?? 0));
        }
        $ups = max(
            $ups,
            (int) ($layout['nest_ups'] ?? 0),
            (int) ($layout['total_ups'] ?? 0),
            (int) ($layout['num_x'] ?? 0) * max(1, (int) ($layout['num_y'] ?? 1))
        );

        if ($snapBlankCm2 > 50 && $areaCm2 > $snapBlankCm2 * 1.45) {
            $nets = max(2, (int) round($areaCm2 / $snapBlankCm2));
            return round($areaCm2 / $nets, 3);
        }

        if ($areaCm2 >= 1800) {
            $nets = max(2, $ups);
            return round($areaCm2 / $nets, 3);
        }

        return round($areaCm2, 3);
    }

    private function dctOneCartonAreaCm2(?array $candidate): float
    {
        if (!is_array($candidate)) {
            return 0.0;
        }

        $widthMm = (float) ($candidate['sheet_width'] ?? 0);
        $heightMm = (float) ($candidate['sheet_height'] ?? 0);
        $efficiency = (float) ($candidate['efficiency'] ?? 0);
        if ($efficiency > 1) {
            $efficiency = $efficiency / 100;
        }
        $ups = max(
            1,
            (int) ($candidate['ups'] ?? 0),
            (int) ($candidate['num_x'] ?? 0) * max(1, (int) ($candidate['num_y'] ?? 1))
        );
        // 2-up nest is ~69% on the press sheet; cache/XML sometimes stores Ups=1.
        if ($ups < 2 && $efficiency >= 0.5) {
            $ups = 2;
        }
        if ($widthMm < 50 || $heightMm < 50 || $efficiency <= 0) {
            return 0.0;
        }

        return round((($widthMm * $heightMm) / 100) * $efficiency / $ups, 3);
    }

    private function oneCartonAreaCm2(array $layout, float $snapBlankCm2): float
    {
        $dctArea = $this->dctOneCartonAreaCm2($this->dctCandidate);
        if ($dctArea > 0) {
            return $dctArea;
        }

        $dctArea = $this->dctOneCartonAreaCm2([
            'sheet_width' => $layout['cut_sheet_width'] ?? null,
            'sheet_height' => $layout['cut_sheet_height'] ?? null,
            'efficiency' => $layout['sheet_usage'] ?? 0,
            'ups' => $layout['nest_ups'] ?? $layout['total_ups'] ?? 0,
            'num_x' => $layout['num_x'] ?? 0,
            'num_y' => $layout['num_y'] ?? 1,
        ]);
        if ($dctArea > 0 && (stripos((string) ($layout['workstyle'] ?? ''), 'Die Cut') !== false || empty($layout['placed_objects'][0]['width']))) {
            return $dctArea;
        }

        $objectArea = 0.0;
        $reportedUps = 0;
        foreach ($layout['placed_objects'] ?? [] as $obj) {
            $reportedUps += max(0, (int) ($obj['ups'] ?? 0));
            $w = (float) ($obj['width'] ?? 0);
            $h = (float) ($obj['height'] ?? 0);
            if ($w <= 0 || $h <= 0) {
                continue;
            }
            $objectArea += ($w > 80 && $h > 80) ? (($w * $h) / 100.0) : ($w * $h);
        }

        $cartonCount = $this->cartonsOnSheet($layout, $reportedUps, $objectArea, $snapBlankCm2);

        if ($objectArea > 0) {
            return round($objectArea / $cartonCount, 3);
        }

        $sheetCm2 = $this->sheetAreaCm2($layout);
        $usage = $this->usedSheetFraction($layout);
        if ($sheetCm2 <= 0 || $usage <= 0) {
            return $snapBlankCm2 > 0 ? $snapBlankCm2 : 0.0;
        }

        return round(($sheetCm2 * $usage) / $cartonCount, 3);
    }

    private function cartonsOnSheet(array $layout, int $reportedUps, float $objectAreaCm2, float $snapBlankCm2): int
    {
        $dctUps = 0;
        if (is_array($this->dctCandidate)) {
            $dctUps = max(
                (int) ($this->dctCandidate['ups'] ?? 0),
                (int) ($this->dctCandidate['num_x'] ?? 0) * max(1, (int) ($this->dctCandidate['num_y'] ?? 1))
            );
        }

        $count = max(
            $reportedUps,
            $dctUps,
            (int) ($layout['total_ups'] ?? 0),
            (int) ($layout['total_stations'] ?? 0),
            (int) ($layout['nest_ups'] ?? 0),
            (int) ($layout['num_x'] ?? 0) * max(1, (int) ($layout['num_y'] ?? 1))
        );
        $count = max(1, $count);

        // Combined 2-up DXF: IMP Ups=1 but Width×Height is both nets (544.9×469 ≈ 2555 cm²).
        if ($objectAreaCm2 > 50 && $snapBlankCm2 > 50 && $objectAreaCm2 > $snapBlankCm2 * 1.45) {
            $guess = (int) round($objectAreaCm2 / $snapBlankCm2);
            if ($guess >= 2) {
                $count = max($count, $guess);
            }
        }
        if ($count < 2 && $reportedUps <= 1 && $objectAreaCm2 >= 1800) {
            $count = 2;
        }
        // IMP always sends one combined DXF object when Ups=1.
        if ($count < 2 && $reportedUps <= 1 && $objectAreaCm2 > 50 && count($layout['placed_objects'] ?? []) <= 1) {
            $count = 2;
        }

        return $count;
    }

    private function foldingSnapAreaCm2(array $dimensionNames, array $dimensionValues, int $productId): float
    {
        $values = array_values(array_map('floatval', $dimensionValues));
        if (count($values) < 2) {
            return 0.0;
        }

        try {
            $raw = (new MyClass())->area_calculate((object) [
                'type' => 1,
                'image' => $productId,
                'dimension' => json_encode($values),
            ]);
        } catch (\Throwable $e) {
            return 0.0;
        }

        if (is_array($raw)) {
            return round((float) ($raw['sa'] ?? $raw['a'] ?? 0), 3);
        }

        return round((float) $raw, 3);
    }

    private function sheetAreaCm2(array $layout): float
    {
        $cut = $this->sizeStringAreaCm2((string) ($layout['cut_sheet_size'] ?? ''));
        $mill = $this->sizeStringAreaCm2((string) ($layout['mill_sheet_size'] ?? ''));
        if ($cut > 0 && $mill > 0) {
            return min($cut, $mill);
        }

        return $cut > 0 ? $cut : $mill;
    }

    private function sizeStringAreaCm2(string $size): float
    {
        if (trim($size) === '') {
            return 0.0;
        }
        preg_match_all('/\d+(?:\.\d+)?/', $size, $matches);
        $nums = $matches[0] ?? [];
        if (count($nums) < 2) {
            return 0.0;
        }
        $widthMm = (float) $nums[count($nums) - 2];
        $lengthMm = (float) $nums[count($nums) - 1];
        if ($widthMm < 50 || $lengthMm < 50) {
            return 0.0;
        }

        return ($widthMm * $lengthMm) / 100;
    }

    /**
     * Used sheet fraction: this form row's Area usage (e.g. 68.92%).
     */
    private function usedSheetFraction(array $layout): float
    {
        $placedSum = 0.0;
        foreach ($layout['placed_objects'] ?? [] as $obj) {
            $u = (float) ($obj['area_usage'] ?? 0);
            if ($u > 1) {
                $u = $u / 100;
            }
            $placedSum += $u;
        }
        if ($placedSum > 1.5) {
            $placedSum = $placedSum / 100;
        }
        if ($placedSum > 0.01 && $placedSum <= 1.5) {
            return $placedSum;
        }

        $usage = (float) ($layout['sheet_usage'] ?? 0);
        if ($usage > 1) {
            $usage = $usage / 100;
        }
        if ($usage <= 0) {
            return 1.0;
        }

        return $usage;
    }

    /**
     * Pieces on the sheet (placed-object Ups). TotalStationsCount is only used when it
     * matches ups; a lower station count was doubling carton area / weight.
     * Dual-DXF (ComponentName order_no_1_2) still uses 1 station, same as XmlLayout.
     */
    private function stationsForArea(array $layout): int
    {
        $placed = array_values($layout['placed_objects'] ?? []);
        $ups = 0;
        foreach ($placed as $obj) {
            $ups += max(0, (int) ($obj['ups'] ?? 0));
        }
        if ($ups < 1) {
            $ups = (int) ($layout['total_ups'] ?? 0);
        }

        $totalStations = (int) ($layout['total_stations'] ?? 0);
        $dxf2 = 0;
        $orderNo = '';
        if ($placed !== []) {
            $firstName = (string) ($placed[0]['component_name'] ?? '');
            $orderNo = (string) ($placed[0]['order_no'] ?? '');
            if ($orderNo === '' && strpos($firstName, '_') !== false) {
                $orderNo = explode('_', $firstName)[0];
            }
            foreach ($placed as $obj) {
                $componentName = (string) ($obj['component_name'] ?? '');
                $objOrder = (string) ($obj['order_no'] ?? $orderNo);
                if ($objOrder === '') {
                    continue;
                }
                $pattern = '/^' . preg_quote($objOrder, '/') . '_\d+_\d+$/';
                if (preg_match($pattern, $componentName)) {
                    $dxf2 = 1;
                    break;
                }
            }
        }

        if ($dxf2 === 1) {
            return 1;
        }
        if ($totalStations > 0 && ($ups < 1 || $totalStations === $ups)) {
            return $totalStations;
        }

        return max(1, $ups);
    }

    /**
     * PK shipment from QueryShipmentCost (default DHL service 9), same as ProjectCalculation.
     */
    private function calculatePkShipmentCost(float $weightKg, int $countryId): float
    {
        if ($weightKg <= 0) {
            return 0.0;
        }

        $shipmentType = self::DEFAULT_UPS_SERVICE;
        $shipmentRate = \App\UpsShipmentService::find($shipmentType);
        $totalWeightNew = $weightKg;
        if ($shipmentRate && ($shipmentRate->unit ?? '') === 'lb') {
            $totalWeightNew = $weightKg * 2.20462;
        }
        $totalWeightNew = (int) $totalWeightNew + 1;

        $row = \App\QueryShipmentCost::where('query_shipment_id', $shipmentType)
            ->where('from', '<=', $totalWeightNew)
            ->where('to', '>=', $totalWeightNew)
            ->first();

        if (!$row) {
            return 0.0;
        }

        if ($countryId === 1) {
            $rate = (float) ($row->pak_total ?? 0);
        } elseif ($countryId === 2) {
            $rate = (float) ($row->china_total ?? 0);
        } elseif ($countryId === 3) {
            $rate = (float) ($row->usa_total ?? 0);
        } else {
            $rate = (float) ($row->pak_total ?? 0);
        }

        // DHL service 9
        if ($shipmentType == 9) {
            if ($totalWeightNew > 70) {
                $rate *= $totalWeightNew;
                $rate *= 2;
            }
            $fuel = \App\DhlFuelSubcharge::where('from', '<=', date('Y-m-d'))
                ->where('to', '>=', date('Y-m-d'))
                ->first(['rate'])
                ?: \App\DhlFuelSubcharge::latest()->first(['rate']);
            $rateFuel = (float) ($fuel->rate ?? 0);
            return $rate + (($rate / 100) * $rateFuel);
        }

        if ($shipmentType == 2) {
            return $rate * $totalWeightNew;
        }

        if ((float) ($row->from ?? 0) > 150) {
            $rate *= $totalWeightNew;
        }

        $fuel = \App\UpsFuelSubcharge::where('from', '<=', date('Y-m-d'))
            ->where('to', '>=', date('Y-m-d'))
            ->first(['rate'])
            ?: \App\UpsFuelSubcharge::latest()->first(['rate']);
        $rateFuel = (float) ($fuel->rate ?? 0);
        $misc = \App\FixCharge::where('key_name', 'misc_charge')->first();
        $miscPct = (float) ($misc->percentage ?? 0);
        $ratenew = $rate + ($rate * ($miscPct / 100));
        $ratenew = $ratenew + ($ratenew * $rateFuel / 100);

        return (float) (int) $ratenew;
    }
}
