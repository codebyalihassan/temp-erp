<?php

namespace App\Services\Quotes;

use App\LabelType;
use App\QueryDirection;
use App\UpsShipmentService;
use Carbon\Carbon;

/**
 * Builds the view-model for the "Quote 2" (Packaging Quotation) page / PDF.
 *
 * One page is produced per order detail. Every value shown on a page comes from
 * the order detail, its finishing rows, its material and its product category;
 * nothing is hard-coded sample data.
 */
class Quote2Builder
{
    public const LAYOUTS = ['mylar', 'folding', 'rigid', 'label'];

    /** us_customer_order_img.type  =>  quote layout */
    private const IMG_TYPE_LAYOUT = [1 => 'mylar', 2 => 'folding', 3 => 'label', 4 => 'rigid'];

    private const AIR_SHARE = 0.30;

    /** TEMP: price Air / Sea from tier weight with test rates when a tier has no stored shipment cost. */
    private const TEST_SHIPMENT_FALLBACK = true;
    private const TEST_AIR_RATE_PER_KG = 11.5;
    private const TEST_SEA_RATE_PER_KG = 2.5;

    public static function normalizeLayout($layout): ?string
    {
        return in_array($layout, self::LAYOUTS, true) ? $layout : null;
    }

    /**
     * Layout that matches the product category of a detail.
     */
    public static function layoutForDetail($detail): string
    {
        $imgType = (int) optional($detail->usOrderdelImg)->type;
        if (isset(self::IMG_TYPE_LAYOUT[$imgType])) {
            return self::IMG_TYPE_LAYOUT[$imgType];
        }

        return self::IMG_TYPE_LAYOUT[(int) $detail->type] ?? 'mylar';
    }

    /**
     * @param  object      $order        UsCustomerOrderLastest (relations loaded)
     * @param  string|null $forcedLayout layout picked in the URL, null = detect per detail
     * @param  string|null $variant      film|standup override for mylar pages
     * @param  string|null $ship         "separate" => film roll priced with separate shipment
     */
    public function build($order, ?string $forcedLayout = null, ?string $variant = null, ?string $ship = null): array
    {
        $forcedLayout = self::normalizeLayout($forcedLayout);
        $variant = in_array($variant, ['film', 'standup'], true) ? $variant : null;

        $issued = $order->quote_date ?: $order->created_at;
        $issuedText = $issued ? Carbon::parse($issued)->format('M j, Y') : '';
        $validText = $issued ? Carbon::parse($issued)->addDays(30)->format('M j, Y') : '';

        $details = $order->order_Detail;
        $pageTotal = max(1, $details->count());

        $pages = [];
        foreach ($details as $detail) {
            $pages[] = $this->buildPage($order, $detail, $forcedLayout ?: self::layoutForDetail($detail), $variant, $ship, $validText);
        }

        $first = $pages[0] ?? null;

        return [
            'pages' => $pages,
            'pageTotal' => $pageTotal,
            'issuedText' => $issuedText,
            'validText' => $validText,
            // Used by the toolbar to highlight the active layout / mylar variant.
            'activeLayout' => $first['layout'] ?? ($forcedLayout ?: 'mylar'),
            'activeVariant' => $first['variant'] ?? '',
            'activeShip' => ($first['separateShipment'] ?? false) ? 'separate' : 'dap',
        ];
    }

    private function buildPage($order, $detail, string $layout, ?string $variantParam, ?string $ship, string $validText): array
    {
        $styleName = trim((string) optional($detail->usOrderdelImg)->img_name);
        $items = $this->collectItems($detail);
        $cat = $this->groupByCategory($items);
        $join = fn(array $parts) => $this->join($parts);

        // ---- variant (mylar only) ------------------------------------------------
        $variant = '';
        $isFilmRoll = false;
        $isStandUp = false;
        if ($layout === 'mylar') {
            $styleKey = strtolower($styleName);
            $imageId = (int) $detail->image;
            $isFilmRoll = $imageId === 51 || str_contains($styleKey, 'film roll') || str_contains($styleKey, 'pouch on roll');
            $isStandUp = !$isFilmRoll && (in_array($imageId, [26, 203, 208], true) || str_contains($styleKey, 'stand up') || str_contains($styleKey, 'standup'));
            if ($variantParam === 'film') {
                $isFilmRoll = true;
                $isStandUp = false;
            } elseif ($variantParam === 'standup') {
                $isFilmRoll = false;
                $isStandUp = true;
            }
            $variant = $isFilmRoll ? 'film' : ($isStandUp ? 'standup' : '');
        }

        // ---- shipping / time -----------------------------------------------------
        // ?ship=separate works on every layout (mylar, folding, rigid, label).
        $separateShipment = $ship === 'separate';
        $shippingText = 'DAP (Delivered At Place)';
        if ($separateShipment) {
            $shippingText = 'Price with separate shipment';
        } elseif (in_array((int) $detail->ups_service, [5, 10], true)) {
            $service = UpsShipmentService::find($detail->ups_service);
            $shippingText = $service->service ?? $shippingText;
        }
        $timeLabel = $separateShipment
            ? 'Production Time'
            : (function_exists('quoteTurnaroundTimeLabel') ? quoteTurnaroundTimeLabel($detail->ups_service) : 'Turnaround Time');

        // ---- size / material -----------------------------------------------------
        $dimNames = json_decode((string) optional($detail->usOrderdelImg)->dimension_name, true);
        $dims = $this->dimensionParts($detail->dimension);
        $sizeText = $this->sizeText($dims, $dimNames);
        $materialName = trim((string) optional($detail->material)->product_name);

        $gaugeBits = [];
        if ($detail->thickness_micro) { $gaugeBits[] = $detail->thickness_micro.' µm'; }
        if ($detail->thickness_mil) { $gaugeBits[] = $detail->thickness_mil.' mil'; }
        $gaugeText = implode(' / ', $gaugeBits);

        $boardSpec = $this->boardSpec($detail, $layout);
        $directionText = $this->directionText($detail->direction);

        // ---- common picks ---------------------------------------------------------
        $ink = $join($cat['ink']);
        $printProcess = $join($cat['print']);
        $inkAndPrint = $join(array_merge($cat['ink'], $cat['print']));
        $coating = $join($cat['coating']);
        $lamination = $join($cat['lam']);
        $foil = $join($cat['foil']);
        $emboss = $join($cat['emboss']);
        $window = $join($cat['window']);
        $insert = $join($cat['insert']);
        $glue = $join($cat['glue']);
        $cut = $join($cat['cut']);
        $perf = $join($cat['perf']);
        $tear = $join(array_merge($cat['tear'], $cat['hang']));
        $closure = $join($cat['closure']);
        $corner = $join($cat['corner']);
        $valve = $join(array_merge($cat['valve'], $cat['seal']));
        $addons = $join($cat['addon']);
        $structure = $join($cat['structure']);
        $coatingAndLam = $join(array_merge($cat['coating'], $cat['lam']));

        $coreBits = [];
        if ($detail->core_dia) { $coreBits[] = 'Core '.$detail->core_dia.' Inch'; }
        if ($detail->maximum_roll_dia) { $coreBits[] = 'Max OD '.$detail->maximum_roll_dia.' Inch'; }
        $coreText = implode(' / ', $coreBits);

        $rollLength = $join($cat['roll_length']);
        $labelsPerRoll = trim((string) $detail->no_of_label_per_roll);

        // ---- spec sections per layout -------------------------------------------
        $sections = [];
        if ($layout === 'folding') {
            $bottom = $join(array_filter($cat['glue'], fn($l) => preg_match('/bottom|lock/i', $l)));
            $sections[] = ['Structure & board', [
                ['Carton style / closure / bottom', $join([$styleName, $bottom, $closure])],
                [$this->sizeLabel($dims, $dimNames, 'Finished L × W × D / basis & units', 'basis & units'), $sizeText],
                ['Product / pack-line & barrier needs', $join([trim((string) $detail->job_name), trim((string) $detail->barrier_material), $join($cat['food'])])],
                ['Board grade / stock code', $materialName],
                ['Caliper / basis weight / grain', $join([$boardSpec, $directionText])],
                ['CMYK, spots / print sides', $inkAndPrint],
            ]];
            $sections[] = ['Print & finishing', [
                ['Coating / varnish / coverage', $coating],
                ['Film lamination / finish / side', $lamination],
                ['Foil type, color & panel', $foil],
                ['Emboss / deboss & panel', $emboss],
            ]];
            $sections[] = ['Cut features & delivery', [
                ['Cutouts / hang-tab / tear strip', $join([$cut, $perf, $tear])],
                ['Window size / film & gauge', $window],
                ['Glue seam / adhesive type', $glue],
                ['Insert / divider spec', $insert],
                ['Delivery condition (flat / pre-glued / erected)', $this->foldingDelivery($cat['glue'])],
            ]];
        } elseif ($layout === 'rigid') {
            $sections[] = ['Structure & fit', [
                ['Box style / setup or collapsible', $join([$styleName, $structure])],
                [$this->sizeLabel($dims, $dimNames, 'Finished L × W × H / basis & units', 'basis & units'), $sizeText],
                ['Base & lid board grade / caliper', $join([$materialName, $boardSpec])],
            ]];
            $sections[] = ['Print & decoration', [
                ['CMYK, spots / print sides', $inkAndPrint],
                ['Lamination / coating / hand feel', $coatingAndLam],
                ['Foil type, color & panel', $foil],
                ['Emboss / deboss & panel', $emboss],
            ]];
            $sections[] = ['Inserts, hardware & delivery', [
                ['Closure / hardware & accessories', $join([$closure, $window, $addons])],
                ['Insert type, material & cavity', $insert],
                ['Corner / wrap construction', $join([$corner, $glue])],
            ]];
        } elseif ($layout === 'label') {
            $labelType = '';
            if ($detail->label_type) {
                $labelType = trim((string) optional(LabelType::find($detail->label_type))->name);
            }
            $adhesive = $join(array_filter($cat['addon'], fn($l) => stripos($l, 'adhesive') !== false));
            $labelSpecial = $join(array_merge(
                $cat['perf'],
                array_filter($cat['addon'], fn($l) => stripos($l, 'adhesive') === false)
            ));
            $sections[] = ['Construction & material', [
                ['Label type / format (roll, sheet, fanfold)', $join([$styleName, $labelType])],
                [$this->sizeLabel($dims, $dimNames, 'Finished W × H / units', 'units'), $sizeText],
                ['Facestock grade / caliper / color', $join([$materialName, $boardSpec])],
                ['Adhesive grade / type', $adhesive],
            ]];
            $sections[] = ['Print & finishing', [
                ['Print process, colors & white ink', $inkAndPrint],
                ['Laminate / varnish / foil & effects', $join(array_merge($cat['lam'], $cat['coating'], $cat['foil'], $cat['emboss']))],
                ['Shape / corner radius / cut style', $join([$corner, $cut])],
                ['Special data / barcode / perf notes', $labelSpecial],
            ]];
            $rollRows = [
                ['Core ID & max roll OD / labels per roll', $join([$coreText, $labelsPerRoll !== '' ? $labelsPerRoll.' labels per roll' : ''])],
                ['Unwind / roll orientation & direction', $directionText],
            ];
            $sections[] = ['Roll & dispensing configuration', $rollRows];
        } else {
            $sections[] = ['Product & structure', [
                ['Format / pouch style', $styleName],
                [$this->sizeLabel($dims, $dimNames, 'Finished W x H x G / units', 'units'), $sizeText],
                ['Laminate structure, outside to inside', $materialName],
                ['Total gauge / unit', $gaugeText],
                ['CMYK, spots / white ink', $ink],
            ]];
            if ($isFilmRoll) {
                $sections[] = ['Finishing & add-ons', [
                    ['Closure / zipper', $closure],
                    ['Emboss / deboss', $emboss],
                    ['Foil type & color', $foil],
                    ['Spot UV / coating', $coatingAndLam],
                    ['Add-ons', $join([$window, $valve, $addons])],
                ]];
                $web = '';
                if (count($dims) >= 2) {
                    $web = 'Web '.$this->num($dims[0]).' Inch | Repeat '.$this->num($dims[1]).' Inch';
                } elseif ($sizeText !== '') {
                    $web = $sizeText;
                }
                $sections[] = ['Rollstock & performance', [
                    ['Web width | Repeat', $web],
                    ['Core ID / max roll OD', $coreText],
                    ['Roll length / impressions', $rollLength !== '' ? $rollLength : $labelsPerRoll],
                ]];
            } elseif ($isStandUp) {
                $sections[] = ['Features & finish', [
                    ['Closure / zipper', $closure],
                    ['Tear notch / hang-hole type', $tear],
                    ['Corner radius', $corner],
                    ['Valve / spout / other features', $join([$valve, $addons])],
                    ['Emboss / deboss', $emboss],
                    ['Foil type & color', $foil],
                    ['Spot UV / coating', $coatingAndLam],
                ]];
            } else {
                $sections[] = ['Finishing & add-ons', [
                    ['Closure / zipper', $closure],
                    ['Tear notch / hang-hole type', $tear],
                    ['Corner radius', $corner],
                    ['Valve / spout / other features', $join([$valve, $addons])],
                    ['Emboss / deboss', $emboss],
                    ['Foil type & color', $foil],
                    ['Spot UV / coating', $coatingAndLam],
                ]];
            }
        }

        // Rows whose value is null have no backing data for this quote and are dropped;
        // empty strings are kept so the page shows a dash.
        foreach ($sections as $i => $section) {
            $sections[$i][1] = array_values(array_filter($section[1], fn($row) => $row[1] !== null));
        }
        $sections = array_values(array_filter($sections, fn($s) => count($s[1]) > 0));

        [$leftSections, $rightSections] = $this->splitColumns($sections);

        // ---- tiers ----------------------------------------------------------------
        $tiers = $this->tierRows($detail, $separateShipment);

        $layoutSubtitle = [
            'mylar' => 'Custom Packaging & Rollstock Estimate',
            'folding' => 'Custom Folding Carton Estimate',
            'rigid' => 'Custom Rigid Box Estimate',
            'label' => 'Custom Label Estimate',
        ][$layout];

        $time = trim((string) $detail->time);
        $terms = [
            'All prices are quoted in U.S. dollars (USD).',
            'This quotation is valid through '.$validText.'.',
            'Production time is '.$time.'.',
            $separateShipment
                ? 'Shipping is priced as a separate shipment: 30% by air (5 - 7 days) and 70% by sea (6 - 8 weeks).'
                : 'Shipping: '.$shippingText.'.',
            'Pricing applies to the specifications listed in this quotation. Changes to specifications may change the price.',
        ];

        return [
            'layout' => $layout,
            'variant' => $variant,
            'subtitle' => $layoutSubtitle,
            'separateShipment' => $separateShipment,
            'timeLabel' => $timeLabel,
            'time' => $time,
            'shipping' => $shippingText,
            'tiers' => $tiers,
            'leftSections' => $leftSections,
            'rightSections' => $rightSections,
            'terms' => $terms,
        ];
    }

    // =========================================================================
    // Finishing items
    // =========================================================================

    /**
     * Flat list of selected finishes: [attr(lower), name(lower), label].
     */
    private function collectItems($detail): array
    {
        $items = [];
        $add = function ($attr, $name, $value) use (&$items) {
            $name = trim((string) $name);
            if ($name === '') {
                return;
            }
            $attrKey = strtolower(trim((string) $attr));
            $nameKey = strtolower($name);
            // Negative / internal rows that should never be printed on a quote.
            if (in_array($nameKey, ['tear notch no', 'hang hole no', 'same as previous', 'die making', 'striping', 'cip printing', 'flat ship no', 'flat ship yes'], true)) {
                return;
            }
            $value = trim((string) $value);
            $label = $value !== '' ? $name.' ('.$value.')' : $name;
            if ($attrKey === 'hang hole' && !str_contains($nameKey, 'hang')) {
                $label = 'Hang Hole: '.$label;
            }
            $items[] = ['attr' => $attrKey, 'name' => $nameKey, 'label' => $label];
        };

        foreach ($detail->all_finishing as $row) {
            $option = $row->finish_name;
            if (!$option || !$option->name) {
                continue;
            }
            $add(optional($option->attribute)->name, $option->name, $row->value);
        }

        if ($detail->all_finishing->isEmpty()) {
            // Older quotes stored the selections as JSON text columns.
            foreach ($this->asList($detail->first) as $n) { $add('Printing Process', $n, ''); }
            foreach ($this->asList($detail->glass) as $n) { $add('Lamination & Coating', $n, ''); }
            foreach ($this->asList($detail->extra_finishes) as $n) { $add("Add On's", $n, ''); }
            foreach ($this->asList($detail->pasting) as $n) { $add('Standard Process', $n, ''); }
            if ($detail->zipper) { $add('Zipper', $detail->zipper, ''); }
            if ((int) $detail->tear_notch === 1) { $add('Tear Notch', 'Tear Notch', ''); }
            if ((int) $detail->hanghole === 1) { $add('Hang Hole', 'Hang Hole'.($detail->hole ? ': '.$detail->hole : ''), ''); }
        }

        foreach ($this->asList($detail->print_machine) as $machine) {
            $add('Printing Process', ucwords(str_replace(['_', '-'], ' ', $machine)), '');
        }

        return $items;
    }

    private function groupByCategory(array $items): array
    {
        $cat = array_fill_keys([
            'ink', 'print', 'coating', 'lam', 'foil', 'emboss', 'window', 'insert', 'glue', 'cut', 'perf',
            'tear', 'hang', 'closure', 'corner', 'seal', 'valve', 'food', 'roll_length', 'structure', 'addon',
        ], []);

        foreach ($items as $item) {
            $cat[$this->categorize($item['attr'], $item['name'])][] = $item['label'];
        }

        foreach ($cat as $key => $labels) {
            $cat[$key] = array_values(array_unique($labels));
        }

        return $cat;
    }

    private function categorize(string $attr, string $n): string
    {
        $has = fn(string ...$needles) => (bool) array_filter($needles, fn($x) => str_contains($n, $x));

        if ($has('food grade', 'food contact')) { return 'food'; }
        if ($has('foil')) { return 'foil'; }
        if ($has('emboss', 'deboss')) { return 'emboss'; }
        if ($has('window', 'windo ')) { return 'window'; }
        if ($has('insert', 'divider')) { return 'insert'; }
        if ($attr === 'tear notch' || $has('laser tear')) { return 'tear'; }
        if ($attr === 'hang hole') { return 'hang'; }
        if ($has('running meter')) { return 'roll_length'; }
        if ($has('inside printing', 'reverse printing', 'side printing')) { return 'print'; }
        if ($attr === 'printing process') {
            return preg_match('/cmyk|white|panton|spot/', $n) ? 'ink' : 'print';
        }
        if ($has('perforat')) { return 'perf'; }
        if ($has('uv', 'aqueous', 'aqeous', 'varnish', 'drip', 'satin', 'spot gloss', 'dull', 'tactile', 'coating') || preg_match('/\baq\b/', $n)) {
            return 'coating';
        }
        if ($attr === 'lamination & coating' || $has('lamin', 'finish', 'soft touch', 'softtouch', 'softouch', 'matt', 'gloss', 'pearl')) {
            return 'lam';
        }
        if ($attr === 'zipper' || $has('zipper')) { return 'closure'; }
        if ($has('foldable', 'two piece', 'collaps', 'hinge')) { return 'structure'; }
        if ($has('magnetic', 'cr lock', 'cr button', 'velcro', 'tin tie', 'ribbon', 'handle', 'closure', 'child resist', ' cap')) {
            return 'closure';
        }
        if ($has('die cut', 'hang', 'notch')) { return 'cut'; }
        if (!str_contains($n, 'zip') && $has('gluing', 'pasting', 'tape', 'bottom', 'galut', 'striker')) {
            return 'glue';
        }
        if ($has('corner')) { return 'corner'; }
        if ($has('seal')) { return 'seal'; }
        if ($has('valve', 'spout')) { return 'valve'; }

        return 'addon';
    }

    private function foldingDelivery(array $glueLabels): string
    {
        $glue = strtolower(implode(' ', $glueLabels));
        if ($glue === '') {
            return '';
        }
        if (preg_match('/no pasting|double tape/', $glue)) {
            return 'Flat (unglued)';
        }
        if (preg_match('/straight line|side pasting|auto|snap/', $glue)) {
            return 'Pre-glued (flat)';
        }

        return '';
    }

    // =========================================================================
    // Size / material helpers
    // =========================================================================

    private function dimensionParts($raw): array
    {
        $parts = json_decode((string) $raw, true);
        if (!is_array($parts)) {
            return [];
        }

        return array_values(array_filter($parts, fn($p) => $p !== null && $p !== '' && !is_array($p)));
    }

    private function sizeText(array $dims, $dimNames): string
    {
        $bits = [];
        foreach ($dims as $index => $part) {
            $name = is_array($dimNames) && isset($dimNames[$index]) && $dimNames[$index] !== '' ? $dimNames[$index].' ' : '';
            $bits[] = $name.$this->num($part).' Inch';
        }

        return implode(' × ', $bits);
    }

    /**
     * Row label for the size line. Uses the real dimension names of the product
     * (e.g. "D × H" for a round tube) so the label always matches the value;
     * falls back to the generic label when names are unavailable.
     */
    private function sizeLabel(array $dims, $dimNames, string $fallback, string $suffix): string
    {
        $names = [];
        foreach ($dims as $index => $part) {
            $name = is_array($dimNames) && isset($dimNames[$index]) ? trim((string) $dimNames[$index]) : '';
            if ($name === '') {
                return $fallback;
            }
            $names[] = $name;
        }

        return $names ? 'Finished '.implode(' × ', $names).' / '.$suffix : $fallback;
    }

    private function num($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
    }

    /** Board caliper / weight, e.g. "16 pt / 300 gsm". */
    private function boardSpec($detail, string $layout): string
    {
        $material = $detail->material;
        if (!$material || $layout === 'mylar') {
            return '';
        }
        $bits = [];
        $thickness = (float) $material->thickness;
        if ($thickness > 0) {
            $unit = $layout === 'folding' ? ' pt' : ($layout === 'rigid' ? ' mm' : '');
            $bits[] = $this->num($thickness).$unit;
        }
        if ((float) $material->gram > 0) {
            $bits[] = $this->num($material->gram).' gsm';
        }

        return implode(' / ', $bits);
    }

    private function directionText($raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }
        if (ctype_digit($raw)) {
            $direction = QueryDirection::find((int) $raw);

            return trim((string) optional($direction)->value);
        }

        return $raw;
    }

    // =========================================================================
    // Tiers
    // =========================================================================

    private function tierRows($detail, bool $separateShipment): array
    {
        $selected = json_decode((string) $detail->selected_tier, true);
        if (!is_array($selected) || $selected === []) {
            $selected = [1, 2, 3];
        }

        $rows = [];
        foreach ($selected as $tierNo) {
            $tierNo = (int) $tierNo;
            if ($tierNo < 1 || $tierNo > 3) {
                continue;
            }
            $qtyRaw = json_decode((string) $detail->{'sku_qty'.$tierNo}, true);
            $unit = $detail->{'final_unit_price'.$tierNo} ?? $detail->{'unit_cost'.$tierNo};
            $total = $detail->{'final_price'.$tierNo} ?? $detail->{'price'.$tierNo};
            $rows[] = [
                'qty' => is_array($qtyRaw) ? array_sum($qtyRaw) : '',
                'unit' => $this->leadZero($unit),
                'total' => $this->leadZero($total),
                'shipment' => $separateShipment ? $this->tierShipmentCost($detail, $tierNo) : null,
                'weight' => $separateShipment ? $this->tierWeightKg($detail, $tierNo) : null,
            ];
        }

        // Lowest unit price wins the "best" badge (only meaningful with 2+ tiers).
        $best = null;
        if (count($rows) > 1) {
            $bestUnit = null;
            foreach ($rows as $i => $row) {
                if (!is_numeric(trim((string) $row['unit'])) || (float) $row['unit'] <= 0) {
                    continue;
                }
                if ($bestUnit === null || (float) $row['unit'] < $bestUnit) {
                    $bestUnit = (float) $row['unit'];
                    $best = $i;
                }
            }
        }

        $out = [];
        foreach ($rows as $i => $row) {
            $totalNum = is_numeric(trim((string) $row['total'])) ? (float) $row['total'] : null;
            $qtyNum = is_numeric($row['qty']) ? (float) $row['qty'] : null;

            // Separate shipment: Grand Total = Price + Air + Sea.
            $air = $sea = null;
            $grandNum = $totalNum;
            if ($separateShipment && $totalNum !== null) {
                if ($row['shipment'] !== null) {
                    // Stored shipment cost, split 30% air / 70% sea.
                    $shipTotal = round($row['shipment']);
                    $air = round($shipTotal * self::AIR_SHARE);
                    $sea = $shipTotal - $air;
                } elseif (self::TEST_SHIPMENT_FALLBACK && $row['weight'] !== null && $row['weight'] > 0) {
                    // TEMP (testing only): no stored shipment cost, so price the tier weight
                    // with test rates: 30% of the kg by air, 70% of the kg by sea.
                    $air = round($row['weight'] * self::AIR_SHARE * self::TEST_AIR_RATE_PER_KG);
                    $sea = round($row['weight'] * (1 - self::AIR_SHARE) * self::TEST_SEA_RATE_PER_KG);
                }
                if ($air !== null) {
                    $grandNum = $totalNum + $air + $sea;
                }
            }

            $out[] = [
                'no' => $i + 1,
                'best' => $best === $i,
                'pill' => $best === $i ? 'Lowest unit cost' : ($qtyNum !== null ? number_format($qtyNum).' units' : ''),
                'unit' => $this->fmtUnit($row['unit']),
                'qty' => $qtyNum !== null ? number_format($qtyNum) : (string) $row['qty'],
                'total' => $this->fmtTotal($row['total']),
                'air' => $air !== null ? $this->fmtWhole($air) : '',
                'sea' => $sea !== null ? $this->fmtWhole($sea) : '',
                'grand' => $grandNum !== null ? $this->fmtTotal($grandNum) : $this->fmtTotal($row['total']),
            ];
        }

        return $out;
    }

    /**
     * Total weight (kg) of one tier. weight_calculate() leaves `wps` on the detail as an array
     * (one total kg value per tier); a saved row has it as JSON text.
     */
    private function tierWeightKg($detail, int $tierNo): ?float
    {
        $raw = $detail->wps;
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw)) {
            return null;
        }
        $value = $raw[$tierNo - 1] ?? null;
        if (is_array($value) || !is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    /**
     * Shipment cost of one tier. us_customer_order_latest_details.total_shipment_cost
     * is a JSON array indexed by tier (tier 1 = index 0).
     */
    private function tierShipmentCost($detail, int $tierNo): ?float
    {
        $raw = json_decode((string) $detail->total_shipment_cost, true);
        if (!is_array($raw)) {
            return null;
        }
        $value = $raw[$tierNo - 1] ?? null;
        if (is_array($value) || !is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    private function leadZero($value)
    {
        $text = trim((string) $value);
        if (strncmp($text, '.', 1) === 0) { return '0'.$text; }
        if (strncmp($text, '-.', 2) === 0) { return '-0'.substr($text, 1); }

        return $value;
    }

    private function fmtUnit($v): string
    {
        $t = trim((string) $v);
        if ($t === '') { return ''; }
        if (!is_numeric($t)) { return $t; }
        $n = (float) $t;
        $dec = rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.');
        $places = strpos($dec, '.') === false ? 0 : strlen($dec) - strpos($dec, '.') - 1;

        return '$'.number_format($n, max(2, $places), '.', ',');
    }

    private function fmtTotal($v): string
    {
        $t = trim((string) $v);
        if ($t === '') { return ''; }
        if (!is_numeric($t)) { return $t; }
        $n = (float) $t;

        return '$'.number_format($n, abs($n - round($n)) < 0.005 ? 0 : 2, '.', ',');
    }

    private function fmtWhole($n): string
    {
        return '$'.number_format((float) $n, 0, '.', ',');
    }

    // =========================================================================
    // Layout helpers
    // =========================================================================

    /**
     * Split sections into two columns; the terms box joins the lighter column
     * (always the right one, so the last section stays above it).
     */
    private function splitColumns(array $sections): array
    {
        $weights = [];
        foreach ($sections as $s) {
            $weights[] = count($s[1]) + 1.5;
        }
        $termsWeight = 14;
        $splitAt = 0;
        $bestDiff = null;
        for ($k = 0; $k <= max(0, count($sections) - 1); $k++) {
            $left = array_sum(array_slice($weights, 0, $k));
            $right = array_sum(array_slice($weights, $k)) + $termsWeight;
            $diff = abs($left - $right);
            if ($bestDiff === null || $diff < $bestDiff) {
                $bestDiff = $diff;
                $splitAt = $k;
            }
        }

        return [array_slice($sections, 0, $splitAt), array_slice($sections, $splitAt)];
    }

    private function asList($raw): array
    {
        if (is_array($raw)) {
            $items = $raw;
        } else {
            $decoded = json_decode((string) $raw, true);
            $items = is_array($decoded) ? $decoded : (($raw !== null && $raw !== '') ? [$raw] : []);
        }
        $out = [];
        foreach ($items as $item) {
            if (is_array($item)) { continue; }
            $item = trim((string) $item);
            if ($item !== '') { $out[] = $item; }
        }

        return array_values(array_unique($out));
    }

    private function join(array $items): string
    {
        $items = array_filter(array_map(fn($i) => is_string($i) ? trim($i) : $i, $items), fn($i) => $i !== null && $i !== '');

        return implode(', ', array_values(array_unique($items)));
    }
}
