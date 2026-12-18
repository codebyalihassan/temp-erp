<?php

namespace App\Http\Controllers;

use App\Combination;
use App\FinishingSourcePrice;
use App\Models\UsCustomerOrderLatestDetails;
use App\OrderSkuName;
use Illuminate\Http\Request;

/**
 * HTML pricing sheet for a combination: CMX 4-color / 6-color source prices
 * (aligned with {@see \App\Http\Controllers\API\GoogleSheetController::update} export).
 *
 * Layout, machine, wastage, sheet size, UPS totals, and line qty/UPS come from
 * {@see Combination} / {@see CombinationDetail} / {@see CombinationDetailItem} only.
 * Sheet Used / Total Sheet (per combination_detail) = first line qty/ups + wastage (combination read).
 * CMX is one run per block: variable cost uses total sheets rounded up to the next 1000 (e.g. 2060 → 3000 for pricing);
 * rates from first line order queryDetail. Stripping / straight line gluing variable follows order pricing:
 * `unit_price` × total block qty (not `sheet_price` × sheets).
 * CMX 4 vs 6 (machines 27/28): from query <code>no_of_color</code> (&gt;4 → 6-color), unless URL <code>color=4|6</code> forces.
 *
 * JSON: {@see self::showApi()} — same computed payload as the Blade sheet (no heavy query-detail serialization).
 */
class CombinationCmPricingSheetController extends Controller
{
       const MACHINE_CMX_4_COLOR = 27;

     const MACHINE_CMX_6_COLOR = 28;

    /** Finishing variable on CMX sheet = unit_price × block qty (sum of combination_detail_item qty), not sheet_price × sheets. */
     const FINISHING_DEV_NAMES_UNIT_VARIABLE = [
        'straight_line_gluing',
        'stripping',
    ];

    public function show(Request $request, $id)
    {
        $combination = $this->combinationForCmSheet($id);
        if (! $combination) {
            abort(404);
        }

        return view(
            'vendor.voyager.combinations.cmx-pricing-sheet',
            $this->buildSheetViewDataFromCombination($request, $combination)
        );
    }

    /**
     * Same CMX pricing math as {@see self::show()}, as JSON (for mobile / integrations).
     * Query string <code>color=auto|4|6</code> matches the HTML sheet.
     */
    public function showApi(Request $request, $id)
    {
        $combination = $this->combinationForCmSheet($id);
        if (! $combination) {
            return response()->json([
                'status' => 'error',
                'message' => 'Combination not found',
            ], 404);
        }

        $payload = $this->buildSheetViewDataFromCombination($request, $combination);

        return response()->json([
            'status' => 'success',
            'message' => 'CMX pricing sheet',
            'data' => $this->transformSheetDataForApi($payload),
        ]);
    }

    protected function combinationForCmSheet($id)
    {
        return Combination::with([
            'customer',
            'combination_detail.machine',
            'combination_detail.combination_detail_item.sku_name.order_form.queryDetail.material',
            'combination_detail.combination_detail_item.sku_name.order_form.queryDetail.all_finishing.finish_name',
        ])->find($id);
    }

    /**
     * @return array{
     *     combination: Combination,
     *     sections: list<array<string, mixed>>,
     *     cmx4Id: int,
     *     cmx6Id: int,
     *     manualCmxOverride: int|null,
     *     combination_cmx_total: float,
     *     cmx_pdf_header_left: string,
     *     cmx_pdf_total_pages: int
     * }
     */
    protected function buildSheetViewDataFromCombination(Request $request, Combination $combination)
    {
        // Layout / qty / UPS: combination_detail + combination_detail_items only.
        // CMX rate rows (material + finishings): from each line's order → queryDetail (order_no), not invoice JSON.
        $manualCmxOverride = $this->resolveManualCmxOverride($request);

        $sections = [];
        $seenDieMakingByDieKey = [];
        $seenDieCuttingStartupByDieKey = [];
        $seenComponentStartupByFinishingId = [];
        $seenStraightLineOrders = [];
        $seenAutoBottomOrders = [];
        $finishingRuleState = [
            'seen_die_making' => &$seenDieMakingByDieKey,
            'seen_die_cutting_startup' => &$seenDieCuttingStartupByDieKey,
            'seen_component_startup' => &$seenComponentStartupByFinishingId,
            'seen_straight_line_orders' => &$seenStraightLineOrders,
            'seen_auto_bottom_orders' => &$seenAutoBottomOrders,
        ];
        foreach ($combination->combination_detail as $detailIndex => $detail) {
            $machine = $detail->machine;
            $wastage = (float) ($detail->wastage ?? 0);

            // Same sheet math as `resources/views/vendor/voyager/combinations/read.blade.php`:
            // sheet_used = first line qty / first line ups; total_sheet = wastage + sheet_used.
            $firstLine = $detail->combination_detail_item->first();
            $sheetUsedBlock = null;
            if ($firstLine && (int) $firstLine->ups > 0) {
                $sheetUsedBlock = (float) $firstLine->qty / (float) $firstLine->ups;
            }
            $totalSheetBlock = $sheetUsedBlock !== null ? $sheetUsedBlock + $wastage : null;
            $pressCopiesForBlock = $totalSheetBlock;
            $pressCopiesBilledForCmx = $this->cmxBillableSheetsForPricing($pressCopiesForBlock);

            $blockTotalQty = (int) $detail->combination_detail_item->sum('qty');

            $primarySku = $firstLine ? $firstLine->sku_name : null;
            $primaryQueryDetail = $this->resolveQueryDetailFromCombinationLine($primarySku);
            $primaryMaterialRow = $this->buildMaterialPricingRow($primaryQueryDetail);
            $primaryFinishingRows = $this->buildFinishingPricingRows($primaryQueryDetail);

            $blockCmx = $this->resolveCmxModeForBlock(
                $primaryQueryDetail,
                (int) ($detail->machine_id ?? 0),
                $manualCmxOverride
            );
            $selectedMachineIdForBlock = $blockCmx === 6 ? self::MACHINE_CMX_6_COLOR : self::MACHINE_CMX_4_COLOR;

            $itemsOut = [];
            $blockOrderRefs = [];
            $projectNameSeen = [];
            $projectNameParts = [];
            foreach ($detail->combination_detail_item as $lineItem) {
                $sku = $lineItem->sku_name;
                $lineProject = '';
                if ($sku && $sku->order_form && $sku->order_form->queryDetail) {
                    $qdLine = $sku->order_form->queryDetail;
                    $lineProject = trim((string) ($qdLine->job_name ?? ''));
                    if ($lineProject === '') {
                        $lineProject = trim((string) ($qdLine->query_project_name ?? ''));
                    }
                }
                if ($lineProject === '' && $sku) {
                    $lineProject = trim((string) ($sku->name ?? ''));
                }
                $itemsOut[] = [
                    'sku' => $sku,
                    'sku_label' => $sku ? ($sku->name ?? '') : '',
                    'qty' => (int) $lineItem->qty,
                    'ups' => (int) $lineItem->ups,
                    'order_ref' => $sku && $sku->order_form ? $sku->order_form->order_ref : null,
                    'line_project_name' => $lineProject,
                ];
                $lineOrderRef = $sku && $sku->order_form ? trim((string) ($sku->order_form->order_ref ?? '')) : '';
                if ($lineOrderRef !== '') {
                    $blockOrderRefs[$lineOrderRef] = true;
                }
                if ($sku && $sku->order_form && $sku->order_form->queryDetail) {
                    $qd = $sku->order_form->queryDetail;
                    $pn = trim((string) ($qd->job_name ?? ''));
                    if ($pn === '') {
                        $pn = trim((string) ($qd->query_project_name ?? ''));
                    }
                    if ($pn !== '') {
                        $dedupeKey = function_exists('mb_strtolower') ? mb_strtolower($pn, 'UTF-8') : strtolower($pn);
                        if (! array_key_exists($dedupeKey, $projectNameSeen)) {
                            $projectNameSeen[$dedupeKey] = true;
                            $projectNameParts[] = $pn;
                        }
                    }
                }
            }
            $formNameDisplay = $projectNameParts !== []
                ? implode(', ', $projectNameParts)
                : implode(', ', array_filter(array_column($itemsOut, 'sku_label')));

            $dieKeyForBlock = $this->resolveDieKeyForCombinationDetail($detail);
            $dieMakingUnitQty = $this->resolveDieMakingUnitQtyForCombinationDetail($detail);

            $blockCostBreakdown = $this->buildCostBreakdown(
                $primaryMaterialRow,
                $this->applyCategoryRulesToFinishingRowsForBlock(
                    $primaryFinishingRows,
                    [
                        'die_key' => $dieKeyForBlock,
                        'die_making_unit_qty' => $dieMakingUnitQty,
                        'block_order_refs' => array_keys($blockOrderRefs),
                    ],
                    $finishingRuleState
                ),
                $pressCopiesBilledForCmx,
                $selectedMachineIdForBlock,
                $blockTotalQty
            );
            $blockGrandTotal = 0.0;
            foreach ($blockCostBreakdown as $cl) {
                $blockGrandTotal += (float) $cl['amount'];
            }
            $blockGrandTotal = round($blockGrandTotal, 3);

            $itemsOut = $this->allocateCmxLineItemPrices($itemsOut, $blockGrandTotal);
            $itemsOut = $this->mergeFormItemsByDisplayKey($itemsOut, $blockTotalQty);

            $formUpsSum = (int) $detail->combination_detail_item->sum('ups');

            $orderWiseUps = null;
            if (! empty($detail->order_wise_ups)) {
                $decoded = json_decode($detail->order_wise_ups, true);
                $orderWiseUps = is_array($decoded) ? $decoded : null;
            }

            $sections[] = [
                'index' => $detailIndex + 1,
                'combination_detail_id' => (int) $detail->id,
                'machine_id' => (int) $detail->machine_id,
                'machine_label' => $machine ? trim(($machine->name ?? '') . ' ' . ($machine->model ?? '')) : '',
                /** CMX sheet: pricing press is always 4- vs 6-color (machines 27/28), not the generic XML machine name alone. */
                'press_display' => sprintf('CMX %d-color', $blockCmx),
                'material_display' => $primaryMaterialRow['name'] ?? '—',
                'size_display_mm' => $this->formatSheetSizeMmPdf($detail->sheet_size_width, $detail->sheet_size_cutoff),
                'copies_display' => $this->formatCopiesDisplayPdf($totalSheetBlock, $sheetUsedBlock, $wastage),
                'sheet_width' => $detail->sheet_size_width,
                'sheet_cutoff' => $detail->sheet_size_cutoff,
                'wastage' => $detail->wastage,
                'sheet_used' => $sheetUsedBlock,
                'total_sheet' => $totalSheetBlock,
                'total_ups' => $detail->total_ups,
                'no_of_plate' => $detail->no_of_plate ?? null,
                'ups_file_link' => $detail->ups_file_link ?? null,
                'remarks' => $detail->remarks,
                'order_wise_ups' => $orderWiseUps,
                'press_copies_for_cmx' => $pressCopiesForBlock,
                'press_copies_billed_for_cmx' => $pressCopiesBilledForCmx,
                'block_total_qty' => $blockTotalQty,
                'block_cost_breakdown' => $blockCostBreakdown,
                'primary_query_detail' => $primaryQueryDetail,
                'primary_material_row' => $primaryMaterialRow,
                'primary_finishing_rows' => $primaryFinishingRows,
                'items' => $itemsOut,
                'form_ups_sum' => $formUpsSum,
                'form_name_display' => $formNameDisplay,
                'selected_cmx' => $blockCmx,
                'selected_machine_id' => $selectedMachineIdForBlock,
                'query_color_count' => $primaryQueryDetail !== null ? (int) $primaryQueryDetail->no_of_color : null,
                'block_cmx_subtotal' => $blockGrandTotal,
            ];
        }

        $combinationCmxTotal = round(array_sum(array_column($sections, 'block_cmx_subtotal')), 3);

        $pdfHeaderLeft = trim(implode(' ', array_filter([
            (string) ($combination->combination_ref ?? ''),
            (string) ($combination->view_order_ref ?? ''),
        ])));
        if ($pdfHeaderLeft === '') {
            $pdfHeaderLeft = 'Combination #' . (int) $combination->id;
        }

        $cmxPdfTotalPages = count($sections) > 0 ? count($sections) + 1 : 1;

        $summaryPressLabels = collect($sections)->pluck('press_display')->unique()->filter()->values()->all();

        return [
            'combination' => $combination,
            'sections' => $sections,
            'cmx4Id' => self::MACHINE_CMX_4_COLOR,
            'cmx6Id' => self::MACHINE_CMX_6_COLOR,
            'manualCmxOverride' => $manualCmxOverride,
            'combination_cmx_total' => $combinationCmxTotal,
            'cmx_pdf_header_left' => $pdfHeaderLeft,
            'cmx_pdf_total_pages' => $cmxPdfTotalPages,
            'summary_components' => $this->rollupCmxSummaryComponents($sections),
            'summary_press_labels' => $summaryPressLabels,
            'summary_cost_breakdown' => $this->mergeCmxCostBreakdownForSummary($sections),
        ];
    }

    /**
     * Plan-style SUMMARY "Components": merge all lines by project/SKU name across forms.
     *
     * @param list<array<string, mixed>> $sections
     * @return list<array{name: string, qty: int, total: float, unit_price: float|null}>
     */
    protected function rollupCmxSummaryComponents(array $sections)
    {
        $acc = [];
        foreach ($sections as $sec) {
            foreach ($sec['items'] ?? [] as $it) {
                $cname = trim((string) ($it['line_project_name'] ?? ''));
                if ($cname === '') {
                    $cname = trim((string) ($it['sku_label'] ?? ''));
                }
                if ($cname === '') {
                    $cname = '—';
                }
                $ck = function_exists('mb_strtolower') ? mb_strtolower($cname, 'UTF-8') : strtolower($cname);
                if (! array_key_exists($ck, $acc)) {
                    $acc[$ck] = ['name' => $cname, 'qty' => 0, 'total' => 0.0];
                }
                $acc[$ck]['qty'] += (int) ($it['qty'] ?? 0);
                $acc[$ck]['total'] += (float) ($it['cmx_allocated_total'] ?? 0);
            }
        }
        $out = [];
        foreach ($acc as $row) {
            $q = (int) $row['qty'];
            $t = round((float) $row['total'], 3);
            $out[] = [
                'name' => $row['name'],
                'qty' => $q,
                'total' => $t,
                'unit_price' => $q > 0 ? round($t / $q, 6) : null,
            ];
        }

        return $out;
    }

    /**
     * JSON-safe mirror of the Blade payload (avoids full {@see UsCustomerOrderLatestDetails} serialization).
     *
     * @param array<string, mixed> $payload from {@see self::buildSheetViewDataFromCombination()}
     * @return array<string, mixed>
     */
    protected function transformSheetDataForApi(array $payload)
    {
        /** @var Combination $c */
        $c = $payload['combination'];
        $customer = $c->customer;

        $combinationOut = [
            'id' => (int) $c->id,
            'combination_ref' => $c->combination_ref,
            'view_order_ref' => $c->view_order_ref,
            'date' => $c->date,
            'customer_id' => $c->customer_id !== null ? (int) $c->customer_id : null,
            'customer' => $customer ? [
                'id' => (int) $customer->getKey(),
                'company_name' => $customer->company_name ?? null,
            ] : null,
        ];

        $sectionsOut = [];
        foreach ($payload['sections'] as $section) {
            /** @var UsCustomerOrderLatestDetails|null $qd */
            $qd = $section['primary_query_detail'] ?? null;
            $section['primary_query_detail'] = $qd ? [
                'id' => (int) $qd->id,
                'order_no' => $qd->order_no ?? null,
                'no_of_color' => (int) ($qd->no_of_color ?? 0),
                'query_project_name' => $qd->query_project_name ?? null,
                'job_name' => $qd->job_name ?? null,
                'board_id' => $qd->board_id !== null ? (int) $qd->board_id : null,
            ] : null;
            $section['primary_material_row'] = $this->serializePricingRowForApi($section['primary_material_row'] ?? []);
            $finRows = [];
            foreach ($section['primary_finishing_rows'] ?? [] as $fr) {
                $finRows[] = $this->serializePricingRowForApi($fr);
            }
            $section['primary_finishing_rows'] = $finRows;

            $itemsApi = [];
            foreach ($section['items'] ?? [] as $row) {
                $sku = $row['sku'] ?? null;
                $itemsApi[] = [
                    'line_project_name' => $row['line_project_name'] ?? '',
                    'sku_label' => $row['sku_label'] ?? '',
                    'qty' => (int) ($row['qty'] ?? 0),
                    'ups' => (int) ($row['ups'] ?? 0),
                    'order_ref' => $row['order_ref'] ?? null,
                    'cmx_allocated_total' => array_key_exists('cmx_allocated_total', $row) ? (float) $row['cmx_allocated_total'] : null,
                    'cmx_unit_price' => array_key_exists('cmx_unit_price', $row) && $row['cmx_unit_price'] !== null ? (float) $row['cmx_unit_price'] : null,
                    'cmx_area_percent' => array_key_exists('cmx_area_percent', $row) && $row['cmx_area_percent'] !== null ? (float) $row['cmx_area_percent'] : null,
                    'sku' => $sku ? [
                        'id' => (int) $sku->getKey(),
                        'name' => $sku->name ?? null,
                        'order_id' => $sku->order_id !== null ? (int) $sku->order_id : null,
                    ] : null,
                ];
            }
            $section['items'] = $itemsApi;
            $sectionsOut[] = $section;
        }

        return [
            'combination' => $combinationOut,
            'sections' => $sectionsOut,
            'cmx4_id' => $payload['cmx4Id'],
            'cmx6_id' => $payload['cmx6Id'],
            'manual_cmx_override' => $payload['manualCmxOverride'],
            'combination_cmx_total' => $payload['combination_cmx_total'],
            'cmx_pdf_header_left' => $payload['cmx_pdf_header_left'],
            'cmx_pdf_total_pages' => $payload['cmx_pdf_total_pages'],
            'summary_components' => $payload['summary_components'] ?? [],
            'summary_press_labels' => $payload['summary_press_labels'] ?? [],
            'summary_cost_breakdown' => $payload['summary_cost_breakdown'] ?? [],
        ];
    }

    /**
     * @param array<string, mixed> $row material or finishing row from {@see self::buildMaterialPricingRow()} / {@see self::buildFinishingPricingRows()}
     * @return array<string, mixed>
     */
    protected function serializePricingRowForApi(array $row): array
    {
        $out = $row;
        foreach (['cmx4', 'cmx6'] as $k) {
            $p = $row[$k] ?? null;
            $out[$k] = $p instanceof FinishingSourcePrice ? $p->toArray() : null;
        }

        return $out;
    }

    /**
     * Plan-style component rows: one CMX run per block — allocate block total to each line by qty share.
     *
     * @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    protected function allocateCmxLineItemPrices(array $items, float $blockGrandTotal): array
    {
        if ($items === []) {
            return [];
        }
        $qtySum = 0;
        foreach ($items as $r) {
            $qtySum += (int) ($r['qty'] ?? 0);
        }
        if ($qtySum <= 0) {
            foreach ($items as $k => $_) {
                $items[$k]['cmx_allocated_total'] = 0.0;
                $items[$k]['cmx_unit_price'] = null;
                $items[$k]['cmx_area_percent'] = null;
            }

            return $items;
        }
        $keys = array_keys($items);
        $alloc = [];
        foreach ($keys as $k) {
            $q = (int) ($items[$k]['qty'] ?? 0);
            $alloc[$k] = $blockGrandTotal * ($q / $qtySum);
        }
        $rounded = [];
        foreach ($alloc as $k => $v) {
            $rounded[$k] = round((float) $v, 3);
        }
        $diff = round($blockGrandTotal - array_sum($rounded), 3);
        if ($diff !== 0.0 && $keys !== []) {
            $lastKey = $keys[count($keys) - 1];
            $rounded[$lastKey] = round($rounded[$lastKey] + $diff, 3);
        }
        foreach ($keys as $k) {
            $q = (int) ($items[$k]['qty'] ?? 0);
            $tot = $rounded[$k];
            $items[$k]['cmx_allocated_total'] = $tot;
            $items[$k]['cmx_unit_price'] = $q > 0 ? round($tot / $q, 6) : null;
            $items[$k]['cmx_area_percent'] = round(100.0 * $q / $qtySum, 2);
        }

        return $items;
    }

    /**
     * One Form table row per project/SKU display key (merge lines that share the same name after allocation).
     *
     * @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    protected function mergeFormItemsByDisplayKey(array $items, int $blockTotalQty): array
    {
        if ($items === []) {
            return [];
        }
        $groups = [];
        $order = [];
        foreach ($items as $it) {
            $display = trim((string) ($it['line_project_name'] ?? ''));
            if ($display === '') {
                $display = trim((string) ($it['sku_label'] ?? ''));
            }
            if ($display === '') {
                $display = '—';
            }
            $key = function_exists('mb_strtolower') ? mb_strtolower($display, 'UTF-8') : strtolower($display);
            if (! array_key_exists($key, $groups)) {
                $groups[$key] = [
                    'line_project_name' => trim((string) ($it['line_project_name'] ?? '')) !== ''
                        ? trim((string) $it['line_project_name'])
                        : (trim((string) ($it['sku_label'] ?? '')) !== '' ? trim((string) $it['sku_label']) : '—'),
                    'sku_label' => $it['sku_label'] ?? '',
                    'order_ref' => $it['order_ref'] ?? null,
                    'qty' => 0,
                    'ups' => (int) ($it['ups'] ?? 0),
                    'cmx_allocated_total' => 0.0,
                    'sku' => $it['sku'] ?? null,
                ];
                $order[] = $key;
            }
            $groups[$key]['qty'] += (int) ($it['qty'] ?? 0);
            $groups[$key]['cmx_allocated_total'] += (float) ($it['cmx_allocated_total'] ?? 0);
            if ($groups[$key]['order_ref'] === null && ! empty($it['order_ref'])) {
                $groups[$key]['order_ref'] = $it['order_ref'];
            }
            if ($groups[$key]['sku'] === null && ! empty($it['sku'])) {
                $groups[$key]['sku'] = $it['sku'];
            }
        }
        $merged = [];
        foreach ($order as $key) {
            $row = $groups[$key];
            $q = (int) $row['qty'];
            $t = round((float) $row['cmx_allocated_total'], 3);
            $row['cmx_allocated_total'] = $t;
            $row['cmx_unit_price'] = $q > 0 ? round($t / $q, 6) : null;
            $row['cmx_area_percent'] = $blockTotalQty > 0 ? round(100.0 * $q / $blockTotalQty, 2) : null;
            $merged[] = $row;
        }

        return $merged;
    }

    /**
     * Plan PDF style: "1016mm 712mm" from sheet width + cutoff.
     */
    protected function formatSheetSizeMmPdf($width, $cutoff): string
    {
        $w = trim((string) $width);
        $c = trim((string) $cutoff);
        if ($w === '' && $c === '') {
            return '—';
        }
        $one = static function (string $v): string {
            if ($v === '') {
                return '';
            }
            if (is_numeric($v)) {
                $n = (float) $v;

                return rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.') . 'mm';
            }
            if (stripos($v, 'mm') !== false) {
                return $v;
            }

            return $v . 'mm';
        };

        return trim($one($w) . ' ' . $one($c)) ?: '—';
    }

    /**
     * Plan PDF style: "5701 (5000 + 701)" = total sheets (net + wastage).
     */
    protected function formatCopiesDisplayPdf(?float $totalSheet, ?float $sheetUsed, float $wastage): string
    {
        if ($totalSheet === null) {
            return '—';
        }
        $t = (int) round($totalSheet);
        if ($sheetUsed !== null) {
            $u = (int) round($sheetUsed);
            $w = (int) round($wastage);

            return sprintf('%d (%d + %d)', $t, $u, $w);
        }

        return (string) $t;
    }

    /**
     * @return 4|6|null null = auto from query color count per block
     */
    protected function resolveManualCmxOverride(Request $request): ?int
    {
        $raw = $request->query('color');
        if ($raw === null || $raw === '' || $raw === 'auto') {
            return null;
        }
        if ($raw === '4' || $raw === 4) {
            return 4;
        }
        if ($raw === '6' || $raw === 6) {
            return 6;
        }

        return null;
    }

    /**
     * Pick CMX 4- vs 6-color for one combination_detail block.
     * Query `no_of_color` counts process colors (CMYK / white / pantone) from `first` JSON.
     *
     * @return 4|6
     */
    protected function resolveCmxModeForBlock(
        ?UsCustomerOrderLatestDetails $queryDetail,
        int $detailMachineId,
        ?int $manualOverride
    ): int {
        if ($manualOverride === 4 || $manualOverride === 6) {
            return $manualOverride;
        }

        if ($queryDetail !== null) {
            $n = (int) ($queryDetail->no_of_color ?? 0);
            if ($n > 4) {
                return 6;
            }
            if ($n > 0) {
                return 4;
            }
        }

        if ($detailMachineId === self::MACHINE_CMX_6_COLOR) {
            return 6;
        }
        if ($detailMachineId === self::MACHINE_CMX_4_COLOR) {
            return 4;
        }

        return 4;
    }

    /**
     * Billable sheet count for CMX variable lines: next whole multiple of 1000 (ceil).
     * e.g. 2060 → 3000, 1000 → 1000, 1 → 1000.
     */
    protected function cmxBillableSheetsForPricing(?float $actualTotalSheets): ?float
    {
        if ($actualTotalSheets === null || $actualTotalSheets <= 0) {
            return null;
        }

//        return (float) (ceil($actualTotalSheets / 1000.0) * 1000.0);
        return $actualTotalSheets;
    }

    /**
     * Form-style lines: variable (billable sheets × sheet_price) and "/ Startup" lines, using one CMX press.
     * Some finishings (stripping, straight line gluing) use `unit_price` × blockTotalQty for variable cost.
     *
     * @param array<string, mixed> $materialRow
     * @param list<array<string, mixed>> $finishingRows
     * @param float|null $copies Billable press copies (1000 multiple), not physical sheet count
     * @param int $blockTotalQty Sum of qty on all lines in this combination_detail block
     *
     * @param array<string, int> $startupMeta Optional startup multipliers derived from block-level order counts
     *
     * @return list<array{label: string, amount: float, kind: string, qty: float, unit_rate: float}>
     */
    protected function buildCostBreakdown(array $materialRow, array $finishingRows, ?float $copies, int $machineId, int $blockTotalQty = 0): array
    {
        $lines = [];
        if ($copies === null || $copies <= 0) {
            return $lines;
        }

        $pick = static function (array $row) use ($machineId): ?FinishingSourcePrice {
            if ($machineId === self::MACHINE_CMX_6_COLOR) {
                return $row['cmx6'] ?? null;
            }

            return $row['cmx4'] ?? null;
        };

        $mPrice = $pick($materialRow);
        if ($mPrice) {
            $name = $materialRow['name'] ?? 'Material';
            $sheetRate = (float) $mPrice->sheet_price;
            $var = $sheetRate * $copies;
            $su = (float) $mPrice->startup_price;
            if ($var != 0.0 || $su != 0.0) {
                if ($var != 0.0) {
                    $lines[] = [
                        'label' => $name . ' cost',
                        'amount' => round($var, 3),
                        'kind' => 'variable',
                        'qty' => (float) $copies,
                        'unit_rate' => $sheetRate,
                    ];
                }
                if ($su != 0.0) {
                    $lines[] = [
                        'label' => $name . ' / Startup',
                        'amount' => round($su, 3),
                        'kind' => 'startup',
                        'qty' => 1.0,
                        'unit_rate' => $su,
                    ];
                }
            }
        }

        foreach ($finishingRows as $fr) {
            $p = $pick($fr);
            if (! $p) {
                continue;
            }
            $name = $fr['name'] ?? 'Finishing';
            if ($this->finishingCmxVariableUsesDieLengthQty($fr)) {
                $dieMakingQty = array_key_exists('variable_unit_qty_override', $fr)
                    ? (float) $fr['variable_unit_qty_override']
                    : (float) ($fr['die_making_unit_qty'] ?? 0);
                $allowVar = $dieMakingQty > 0;
                $unitRate = (float) $p->unit_price;
                $qtyLine = $allowVar ? $dieMakingQty : 0.0;
                $var = $unitRate * $qtyLine;
            } elseif ($this->finishingCmxVariableUsesUnitQty($fr)) {
                $unitRate = (float) $p->unit_price;
                $var = $unitRate * (float) $blockTotalQty;
                $qtyLine = (float) $blockTotalQty;
            } else {
                $unitRate = (float) $p->sheet_price;
                $var = $unitRate * $copies;
                $qtyLine = (float) $copies;
            }
            $su = (float) $p->startup_price;
            $startupMultiplier = array_key_exists('startup_multiplier_override', $fr)
                ? (float) $fr['startup_multiplier_override']
                : $this->finishingStartupMultiplierByOrder2Rule($fr, []);
            $su *= $startupMultiplier;
            if ($var == 0.0 && $su == 0.0) {
                continue;
            }
            if ($var != 0.0) {
                $lines[] = [
                    'label' => $name,
                    'amount' => round($var, 3),
                    'kind' => 'variable',
                    'qty' => $qtyLine,
                    'unit_rate' => $unitRate,
                ];
            }
            if ($su != 0.0) {
                $lines[] = [
                    'label' => $name . ' / Startup',
                    'amount' => round($su, 3),
                    'kind' => 'startup',
                    'qty' => 1.0,
                    'unit_rate' => $su,
                ];
            }
        }

        return $lines;
    }

    /**
     * Keep startup behavior aligned with order2::calculatePriceByLayout():
     * straight_line_gluing / auto_bottom startup applies per unique order in the block.
     *
     * @param array<string, mixed> $finishingRow
     * @param array<string, int> $startupMeta
     */
    protected function finishingStartupMultiplierByOrder2Rule(array $finishingRow, array $startupMeta): int
    {
        // Backward-compatible default: if no explicit override is supplied, keep one startup.
        return 1;
    }

    /**
     * die_making follows order2 qty basis:
     * (CuttingLength + CreasingLength + PerforationLength) / 25.4
     * and only first occurrence per same die contributes variable qty.
     *
     * @param array<string, mixed> $finishingRow
     */
    protected function finishingCmxVariableUsesDieLengthQty(array $finishingRow): bool
    {
        $dev = $finishingRow['dev_name'] ?? null;

        return is_string($dev) && $dev === 'die_making';
    }

    /**
     * Apply order-style category/dev rules to finishing rows before costing:
     * - Form(1): per form startup
     * - Component(2): one startup per finishing id across combination
     * - Die(3): one startup per finishing id per die key
     * - straight_line_gluing/auto_bottom: startup by NEW unique orders only
     * - die_making: variable qty by die length formula, one-time per die key
     * - die_cutting: startup one-time per die key
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $context
     * @param array<string, mixed> $state
     * @return list<array<string, mixed>>
     */
    protected function applyCategoryRulesToFinishingRowsForBlock(array $rows, array $context, array &$state): array
    {
        $dieKey = isset($context['die_key']) ? trim((string) $context['die_key']) : '';
        $dieMakingQty = (float) ($context['die_making_unit_qty'] ?? 0);
        $blockOrderRefs = array_values(array_unique(array_filter($context['block_order_refs'] ?? [])));

        $seenDieMaking = &$state['seen_die_making'];
        $seenDieCuttingStartup = &$state['seen_die_cutting_startup'];
        $seenComponentStartup = &$state['seen_component_startup'];
        $seenStraightLineOrders = &$state['seen_straight_line_orders'];
        $seenAutoBottomOrders = &$state['seen_auto_bottom_orders'];

        foreach ($rows as $idx => $row) {
            $fid = (int) ($row['finishing_id'] ?? 0);
            $dev = isset($row['dev_name']) ? trim((string) $row['dev_name']) : '';
            $cat = (int) ($row['category_tag'] ?? 0);
            $isDefaultFormParent = ! empty($row['is_default_form_parent']);

            $rows[$idx]['startup_multiplier_override'] = 1.0;

            if ($dev === 'straight_line_gluing') {
                $newOrders = array_values(array_diff($blockOrderRefs, $seenStraightLineOrders));
                $rows[$idx]['startup_multiplier_override'] = (float) count($newOrders);
                $seenStraightLineOrders = array_values(array_unique(array_merge($seenStraightLineOrders, $newOrders)));
                continue;
            }
            if ($dev === 'auto_bottom') {
                $newOrders = array_values(array_diff($blockOrderRefs, $seenAutoBottomOrders));
                $rows[$idx]['startup_multiplier_override'] = (float) count($newOrders);
                $seenAutoBottomOrders = array_values(array_unique(array_merge($seenAutoBottomOrders, $newOrders)));
                continue;
            }
            if ($dev === 'die_making') {
                $dieFinishKey = $dieKey !== '' ? ($fid . '|' . $dieKey) : '';
                $alreadyDone = $dieFinishKey !== '' && array_key_exists($dieFinishKey, $seenDieMaking);
                $rows[$idx]['variable_unit_qty_override'] = $alreadyDone ? 0.0 : $dieMakingQty;
                $rows[$idx]['die_making_unit_qty'] = $dieMakingQty;
                if (! $alreadyDone && $dieFinishKey !== '') {
                    $seenDieMaking[$dieFinishKey] = true;
                }
                continue;
            }
            if ($dev === 'die_cutting') {
                $dieFinishKey = $dieKey !== '' ? ($fid . '|' . $dieKey) : '';
                $alreadyDone = $dieFinishKey !== '' && array_key_exists($dieFinishKey, $seenDieCuttingStartup);
                $rows[$idx]['startup_multiplier_override'] = $alreadyDone ? 0.0 : 1.0;
                if (! $alreadyDone && $dieFinishKey !== '') {
                    $seenDieCuttingStartup[$dieFinishKey] = true;
                }
                continue;
            }

            // Generic category-tag behavior like order calculation.
            if ($cat === 3 && ! $isDefaultFormParent) {
                $dieFinishKey = $dieKey !== '' ? ($fid . '|' . $dieKey) : '';
                $alreadyDone = $dieFinishKey !== '' && array_key_exists($dieFinishKey, $seenDieCuttingStartup);
                $rows[$idx]['startup_multiplier_override'] = $alreadyDone ? 0.0 : 1.0;
                if (! $alreadyDone && $dieFinishKey !== '') {
                    $seenDieCuttingStartup[$dieFinishKey] = true;
                }
            } elseif ($cat === 2) {
                $alreadyDone = $fid > 0 && array_key_exists($fid, $seenComponentStartup);
                $rows[$idx]['startup_multiplier_override'] = $alreadyDone ? 0.0 : 1.0;
                if (! $alreadyDone && $fid > 0) {
                    $seenComponentStartup[$fid] = true;
                }
            }
        }

        return $rows;
    }

    /**
     * Generate a stable die key from any available combination detail die fields.
     */
    protected function resolveDieKeyForCombinationDetail($detail): ?string
    {
        $orderWiseUpsRaw = $detail->order_wise_ups ?? null;
        $orderWiseUpsNorm = '';
        if ($orderWiseUpsRaw !== null && trim((string) $orderWiseUpsRaw) !== '') {
            $decoded = json_decode((string) $orderWiseUpsRaw, true);
            if (is_array($decoded)) {
                ksort($decoded);
                $orderWiseUpsNorm = (string) json_encode($decoded);
            } else {
                $orderWiseUpsNorm = trim((string) $orderWiseUpsRaw);
            }
        }
        $totalUps = (float) ($detail->total_ups ?? 0);
        $sheetCutoff = (float) ($detail->sheet_size_cutoff ?? 0);
        $sheetWidth = (float) ($detail->sheet_size_width ?? 0);
        if (
            $orderWiseUpsNorm !== ''
            || $totalUps > 0
            || $sheetCutoff > 0
            || $sheetWidth > 0
        ) {
            // Same die rule requested by user:
            // order_wise_ups + total_ups + sheet_size_cutoff + sheet_size_width all equal => same die.
            return 'die-meta:'
                . $orderWiseUpsNorm
                . '|u:' . round($totalUps, 4)
                . '|c:' . round($sheetCutoff, 4)
                . '|w:' . round($sheetWidth, 4);
        }

        foreach (['die_id', 'die_board_id', 'same_die'] as $field) {
            $v = $detail->{$field} ?? null;
            if ($v !== null && trim((string) $v) !== '') {
                return $field . ':' . trim((string) $v);
            }
        }

        return null;
    }

    /**
     * CMX die-making unit qty, aligned with order2 formula.
     */
    protected function resolveDieMakingUnitQtyForCombinationDetail($detail): float
    {
        $cut = (float) ($detail->CuttingLength ?? $detail->cutting_length ?? 0);
        $cre = (float) ($detail->CreasingLength ?? $detail->creasing_length ?? 0);
        $per = (float) ($detail->PerforationLength ?? $detail->perforation_length ?? 0);
        $sum = $cut + $cre + $per;
        if ($sum <= 0) {
            return 0.0;
        }

        return $sum / 25.4;
    }

    /**
     * SUMMARY "Cost Break Down": merge all blocks by narration label; Qty and @ are additive then blended rate.
     *
     * @param list<array<string, mixed>> $sections
     * @return list<array{label: string, total: float, qty: float, unit_rate: float|null}>
     */
    protected function mergeCmxCostBreakdownForSummary(array $sections): array
    {
        $acc = [];
        foreach ($sections as $sec) {
            foreach ($sec['block_cost_breakdown'] ?? [] as $line) {
                $lbl = (string) ($line['label'] ?? '');
                if ($lbl === '') {
                    continue;
                }
                if (! array_key_exists($lbl, $acc)) {
                    $acc[$lbl] = ['label' => $lbl, 'total' => 0.0, 'qty' => 0.0];
                }
                $acc[$lbl]['total'] += (float) ($line['amount'] ?? 0);
                $acc[$lbl]['qty'] += (float) ($line['qty'] ?? 0);
            }
        }
        $out = [];
        foreach ($acc as $row) {
            $t = round($row['total'], 3);
            $q = $row['qty'];
            $out[] = [
                'label' => $row['label'],
                'total' => $t,
                'qty' => $q,
                'unit_rate' => $q > 0 ? round($t / $q, 4) : null,
            ];
        }
        usort($out, static fn ($a, $b) => strcmp((string) $a['label'], (string) $b['label']));

        return $out;
    }

    /**
     * Match order pricing (see \App\Traits\order2): straight line gluing and stripping scale with piece qty, not press sheets.
     *
     * @param array<string, mixed> $finishingRow Row from buildFinishingPricingRows()
     */
    protected function finishingCmxVariableUsesUnitQty(array $finishingRow): bool
    {
        $dev = $finishingRow['dev_name'] ?? null;
        if (is_string($dev) && in_array($dev, self::FINISHING_DEV_NAMES_UNIT_VARIABLE, true)) {
            return true;
        }
        $name = isset($finishingRow['name']) ? strtolower(trim((string) $finishingRow['name'])) : '';
        if ($name !== '') {
            if (stripos($name, 'striping') !== false) {
                return true;
            }
            if (stripos($name, 'straight line gluing') !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Query line for CMX source prices: order linked from combination_detail_items.product_id → order_no match.
     *
     * @param OrderSkuName|null $sku
     */
    protected function resolveQueryDetailFromCombinationLine($sku): ?UsCustomerOrderLatestDetails
    {
        if (!$sku || !$sku->order_form) {
            return null;
        }

        return $sku->order_form->queryDetail;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildMaterialPricingRow(?UsCustomerOrderLatestDetails $qd): array
    {
        if (!$qd || !$qd->board_id) {
            return [
                'label' => 'Material',
                'name' => null,
                'finishing_id' => null,
                'cmx4' => null,
                'cmx6' => null,
            ];
        }

        $name = optional($qd->material)->product_name;

        return [
            'label' => 'Material',
            'name' => $name,
            'finishing_id' => (int) $qd->board_id,
            'cmx4' => $this->fetchSourcePrice((int) $qd->board_id, 'material', self::MACHINE_CMX_4_COLOR),
            'cmx6' => $this->fetchSourcePrice((int) $qd->board_id, 'material', self::MACHINE_CMX_6_COLOR),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function buildFinishingPricingRows(?UsCustomerOrderLatestDetails $qd): array
    {
        if (!$qd) {
            return [];
        }

        $rows = [];
        $finishingNamesByParentID = $qd->all_finishing
            ->where('p_finish_id', '!=', null)
            ->pluck('p_finish_id', 'dev_name')
            ->toArray();
        $defaultID = (int) ($finishingNamesByParentID['diff_for_all_sku'] ?? 0);
        foreach ($qd->all_finishing as $qdf) {
            $fin = $qdf->finish_name;
            $fid = (int) $qdf->finishing_id;
            if ($fid <= 0) {
                continue;
            }
            if ($fin && $fin->dev_name === 'diff_for_all_sku') {
                continue;
            }
            $rows[] = [
                'label' => 'Finishing',
                'name' => $fin ? $fin->name : null,
                'dev_name' => $fin ? $fin->dev_name : null,
                'finishing_id' => $fid,
                'category_tag' => $fin ? (int) ($fin->category_tag ?? 0) : 0,
                'is_default_form_parent' => $defaultID > 0 && $fid === $defaultID,
                'value' => $qdf->value,
                'cmx4' => $this->fetchSourcePrice($fid, 'finishes', self::MACHINE_CMX_4_COLOR),
                'cmx6' => $this->fetchSourcePrice($fid, 'finishes', self::MACHINE_CMX_6_COLOR),
            ];
        }

        return $rows;
    }

    protected function fetchSourcePrice(int $finishingId, string $type, int $machineId): ?FinishingSourcePrice
    {
        return FinishingSourcePrice::where('finishing_id', $finishingId)
            ->where('type', $type)
            ->where('machine_id', $machineId)
            ->first();
    }

    /**
     * Variable sheet cost (startup excluded): sheets × sheet_price for the combination machine when it is CMX.
     *
     * @param array<string, mixed> $materialRow
     * @param list<array<string, mixed>> $finishingRows
     *
     * @return array{label: string, amount: float|null}|null
     */
    protected function sheetCostHint(?float $sheets, int $combinationMachineId, array $materialRow, array $finishingRows): ?array
    {
        $billed = $this->cmxBillableSheetsForPricing($sheets);
        if ($billed === null || $billed <= 0) {
            return null;
        }
        if (!in_array($combinationMachineId, [self::MACHINE_CMX_4_COLOR, self::MACHINE_CMX_6_COLOR], true)) {
            return null;
        }

        $sum = 0.0;
        $has = false;

        $mPrice = $combinationMachineId === self::MACHINE_CMX_4_COLOR
            ? ($materialRow['cmx4'] ?? null)
            : ($materialRow['cmx6'] ?? null);
        if ($mPrice && $mPrice->sheet_price !== null) {
            $sum += $billed * (float) $mPrice->sheet_price;
            $has = true;
        }

        foreach ($finishingRows as $fr) {
            $p = $combinationMachineId === self::MACHINE_CMX_4_COLOR
                ? ($fr['cmx4'] ?? null)
                : ($fr['cmx6'] ?? null);
            if (! $p) {
                continue;
            }
            if ($this->finishingCmxVariableUsesUnitQty($fr)) {
                continue;
            }
            if ($p->sheet_price !== null) {
                $sum += $billed * (float) $p->sheet_price;
                $has = true;
            }
        }

        if (!$has) {
            return null;
        }

        $label = $combinationMachineId === self::MACHINE_CMX_4_COLOR ? 'CMX 4-color (sheet variable est.)' : 'CMX 6-color (sheet variable est.)';

        return ['label' => $label, 'amount' => round($sum, 2)];
    }
}
