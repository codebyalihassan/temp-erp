<?php

/**
 * Mylor / Mylar bag plan helpers (shared core).
 * - Cw - Digital: only [36, 26, 51, 78, 79]
 * - MylorMachine: all active mylar products (type 2)
 */

if (!function_exists('mylor_plan_cw_digital_product_image_ids')) {
    /**
     * Product image IDs allowed on Cw - Digital — fixed list.
     */
    function mylor_plan_cw_digital_product_image_ids(): array
    {
        // flat_pouch (36), gusset_pouch (26), pouch_on_roll (51), custom shape pouch (78), custom shape flat pouch (79)
        return [36, 26, 51, 78, 79];
    }
}

if (!function_exists('mylor_plan_product_image_ids')) {
    /**
     * Product image IDs for MylorMachine — all active mylar (type 2) products.
     */
    function mylor_plan_product_image_ids(): array
    {
        static $ids = null;
        if ($ids === null) {
            $ids = \App\Models\UsCustomerOrderImg::query()
                ->where('type', 1)
                ->where('status', 1)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        return $ids;
    }
}

if (!function_exists('is_mylor_plan_product')) {
    /**
     * Whether this detail (or raw image id) gets a mylor plan.
     * - Cw - Digital / default → [36, 26, 51, 78, 79]
     * - MylorMachine → all active type-2 products
     *
     * @param  object|int|string  $detailOrImage  order detail with ->image, or image id
     * @param  string|object|null $machine        machine name, machine model, or null (= Cw - Digital rules)
     */
    function is_mylor_plan_product($detailOrImage, $machine = null): bool
    {
        $imageId = is_object($detailOrImage)
            ? (int) ($detailOrImage->image ?? 0)
            : (int) $detailOrImage;

        $machineName = '';
        if (is_string($machine)) {
            $machineName = trim($machine);
        } elseif (is_object($machine)) {
            $machineName = trim((string) ($machine->name ?? ''));
        }

        // MylorMachine: all active mylar products
        if (strcasecmp($machineName, 'MylorMachine') === 0) {
            return in_array($imageId, mylor_plan_product_image_ids(), true);
        }

        // Cw - Digital / default: original fixed list only
        return in_array($imageId, mylor_plan_cw_digital_product_image_ids(), true);
    }
}

if (!function_exists('mylor_plan_product_kind')) {
    /**
     * flat_pouch (36, 79) | gusset_pouch (26, 78) | pouch_on_roll (51) | other
     *
     * DB:
     * - 36 Flat Pouch (3 side seal)
     * - 79 Custom Shape Flat Pouch
     * - 26 Stand Up Pouch (gusset)
     * - 78 Custom Shape Pouch
     * - 51 Film Roll / pouch on roll
     */
    function mylor_plan_product_kind($detail): string
    {
        $imageId = (int) (is_object($detail) ? ($detail->image ?? 0) : $detail);

        if ($imageId === 36 || $imageId === 79) {
            return 'flat_pouch';
        }
        if ($imageId === 26 || $imageId === 78) {
            return 'gusset_pouch';
        }
        if ($imageId === 51) {
            return 'pouch_on_roll';
        }

        if (is_object($detail)) {
            if (method_exists($detail, 'loadMissing')) {
                $detail->loadMissing('usOrderdelImg');
            }
            $img = $detail->usOrderdelImg ?? null;
            if ($img) {
                $alt = strtolower(trim((string) ($img->alt_name ?? '')));
                if ($alt === 'flat_pouch') {
                    return 'flat_pouch';
                }
                if ($alt === 'standup_pouch' || $alt === 'gusset_pouch') {
                    return 'gusset_pouch';
                }

                $imgName = strtolower((string) ($img->img_name ?? ''));
                $style = strtolower((string) ($img->style ?? ''));
                $hay = $imgName . ' ' . $style;

                if (str_contains($hay, 'flat pouch') || str_contains($hay, '3 side seal')) {
                    return 'flat_pouch';
                }
                if (str_contains($hay, 'stand up') || str_contains($hay, 'standup') || str_contains($hay, 'gusset')) {
                    return 'gusset_pouch';
                }
                if (str_contains($hay, 'film roll') || str_contains($hay, 'pouch on roll')) {
                    return 'pouch_on_roll';
                }
            }
        }

        return 'other';
    }
}

if (!function_exists('mylor_plan_is_bottom_open_zip')) {
    /**
     * Finish id 17 = Bottom Open (Zip Side Sealed).
     * Finish id 334 = Bottom Open.
     */
    function mylor_plan_is_bottom_open_zip($detail): bool
    {
        if (!$detail) {
            return false;
        }

        if (method_exists($detail, 'loadMissing')) {
            $detail->loadMissing('all_finishing.finish_name');
        }

        foreach ($detail->all_finishing ?? [] as $finish) {
            if (in_array((int) ($finish->finishing_id ?? 0), [17, 334], true)) {
                return true;
            }
            $name = (string) ($finish->finish_name->name ?? '');
            if ( stripos($name, 'Zipp') !== false) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('mylor_plan_is_cw_digital')) {
    /**
     * @param  object|int|string|null  $machine
     */
    function mylor_plan_is_cw_digital($machine = null): bool
    {
        if (is_object($machine)) {
            $name = trim((string) ($machine->name ?? ''));
            if ($name !== '') {
                return strcasecmp($name, 'Cw - Digital') === 0;
            }
        }
        if (is_string($machine) && $machine !== '') {
            return strcasecmp(trim($machine), 'Cw - Digital') === 0;
        }

        // Machine id 17 = Cw - Digital (same as waste config)
        return mylor_plan_resolve_machine_id($machine) === 17;
    }
}

if (!function_exists('mylor_plan_gripper_extras')) {
    /**
     * Pouch-type gripper extras (mm) — Cw - Digital only.
     * Other machines keep legacy: web 26, per_pouch 4.
     *
     * - web  → added to length_with_gripper (ups across roll / web width)
     * - per_pouch → added to width_with_gripper (feed / running meter)
     *
     * flat no zipper: web 44, per pouch 2
     * flat zipper bottom-open: web 46; other zipper: web 36
     * gusset: web 36
     * pouch on roll: web 15, per pouch 8
     *
     * @param  object|int|string|null  $machine
     * @return array{web:int,per_pouch:int}
     */
    function mylor_plan_gripper_extras($detail, $machine = null): array
    {
        // Legacy for non-CW machines
        if (!mylor_plan_is_cw_digital($machine)) {
            return ['web' => 0, 'per_pouch' => 26,'along'=>4];

        }

        $kind = mylor_plan_product_kind($detail);

        if ($kind === 'pouch_on_roll') {
            return ['web' => 15, 'per_pouch' => 8,'along'=>4];
        }

        if ($kind === 'gusset_pouch') {
            return ['web' => 0, 'per_pouch' => 36,'along'=>4];
        }

        if ($kind === 'flat_pouch') {
            if (mylor_plan_is_bottom_open_zip($detail) || mylor_plan_detail_has_zipper($detail)) {
                $per_pouch = mylor_plan_is_bottom_open_zip($detail) ? 46 : 36;

                return ['web' => 0, 'per_pouch' => $per_pouch,'along'=>4];
            }

            return ['web' => 44, 'per_pouch' => 2,'along'=>4];
        }

        // CW but other product → same legacy numbers
        return ['web' => 0,'per_pouch' => 26, 'along'=>4];
    }
}

if (!function_exists('mylor_plan_allows_multi_sku')) {
    /**
     * Single-SKU limits apply only on Cw - Digital.
     * Flat without zipper + pouch on roll → single SKU per job.
     * Flat with zipper + gusset → multiple SKUs allowed.
     *
     * @param  object|int|string|null  $machine
     */
    function mylor_plan_allows_multi_sku($detail, $machine = null)
    {
        if (!mylor_plan_is_cw_digital($machine)) {
            return true;
        }

        $kind = mylor_plan_product_kind($detail);

        if ($kind === 'pouch_on_roll') {
            return false;
        }

        if ($kind === 'flat_pouch') {
            return  mylor_plan_detail_has_zipper($detail);
        }

        // gusset + other → multi SKU ok
        return true;
    }
}

if (!function_exists('mylorBagDimensionMetrics')) {
    /**
     * @param  object|int|string|null  $machine  pouch gripper rules only for Cw - Digital
     */
    function mylorBagDimensionMetrics($detail, $machine = null): array
    {
        $dimensionsArr = [];
        foreach ($detail->dimensions_as_array as $dimension) {
            $dimensionsArr[$dimension['name']] = $dimension['inch'];
        }

        $w = $dimensionsArr['W'] ?? ($dimensionsArr['w'] ?? 0);
        $h = $dimensionsArr['H'] ?? ($dimensionsArr['h'] ?? 0);
        $g = $dimensionsArr['G'] ?? ($dimensionsArr['g'] ?? 0);

        if ((int) $detail->image === 51) {
            $l = $w;
            $w = $h;
        } else {
            $l = $g ? ($h * 2) + $g : $h * 2;
        }

        $width = ($w * 25.4) ?: 1;
        $length = ($l * 25.4) ?: 1;

        $extras = mylor_plan_gripper_extras($detail, $machine);

        return [
            'w_inch' => $w,
            'h_inch' => $h,
            'g_inch' => $g,
            'width_mm' => $width,
            'length_mm' => $length,
            'web' => $extras['web'],
            // per_pouch → feed / frame / running meter
            'width_with_gripper' => $width + $extras['along'],
            // web → ups across roll width
            'length_with_gripper' => $length + $extras['per_pouch'],
        ];
    }
}

if (!function_exists('mylor_plan_actual_roll_size')) {
    /**
     * Map printing (calc) roll width to actual roll width shown in UI.
     */
    function mylor_plan_actual_roll_size(int $calcSize): int
    {
        $map = [
            490 => 500,
            620 => 630,
            745 => 760,
        ];

        return $map[$calcSize] ?? $calcSize;
    }
}

if (!function_exists('mylor_plan_calc_roll_size')) {
    /**
     * Map actual (shown) roll width back to printing size used in calculation.
     */
    function mylor_plan_calc_roll_size(int $actualSize): int
    {
        $map = [
            500 => 490,
            630 => 620,
            760 => 745,
        ];

        return $map[$actualSize] ?? $actualSize;
    }
}

if (!function_exists('mylor_plan_select_best_roll')) {
    /**
     * Pick roll size with minimum waste (same rules as original mylorplancreate).
     *
     * @return array{size_used:int,total_ups_on_sheet:int}|null
     */
    function mylor_plan_select_best_roll(float $lengthwithgripper,$webwidthsubtract,$detail): ?array
    {
        $sizes = [490, 620, 745];


        $size_used = 0;
        $wastesheet = 10000;
        $total_ups_on_sheet = 0;
        $kind=mylor_plan_product_kind($detail);
        $zipper=mylor_plan_is_real_zipper_value($detail);

        foreach ($sizes as $sizenew) {
            $size=$sizenew-$webwidthsubtract;
            $ups = (int) ($size / $lengthwithgripper);
            if($ups>4){
                if($kind==='flat_pouch' && $detail->zipper==null){
                    $ups =4;
                }
            }
            $waste = $size - ($lengthwithgripper * $ups);
            if ($waste < $wastesheet) {
                $wastesheet = $waste;
                $size_used = $sizenew;
                $total_ups_on_sheet = $ups;

            }
        }

        if ($total_ups_on_sheet === 0) {
            return null;
        }

        return [
            'size_used' => $size_used,
            'total_ups_on_sheet' => $total_ups_on_sheet,
        ];
    }
}

if (!function_exists('mylor_plan_roll_for_width')) {
    /**
     * Ups on one chosen roll width (mm), same fit rules as the best-roll picker.
     *
     * @return array{size_used:int,total_ups_on_sheet:int}|null
     */
    function mylor_plan_roll_for_width(float $lengthwithgripper, float $webwidthsubtract, $detail, int $rollMm): ?array
    {
        if ($rollMm <= 0 || $lengthwithgripper <= 0) {
            return null;
        }

        $ups = (int) (($rollMm - $webwidthsubtract) / $lengthwithgripper);
        if ($ups > 4 && mylor_plan_product_kind($detail) === 'flat_pouch' && $detail->zipper == null) {
            $ups = 4;
        }
        if ($ups <= 0) {
            return null;
        }

        return [
            'size_used' => $rollMm,
            'total_ups_on_sheet' => $ups,
        ];
    }
}

if (!function_exists('mylor_plan_job_row_from_batch')) {
    /**
     * @param  array<int, array>  $batch  one or more SKU rows (same tier qty)
     * @return array|string  job row, or "ups issue"
     */
    function mylor_plan_job_row_from_batch(
        array $batch,
        string $tierkey,
        int $total_ups_on_sheet,
        int $total_ups_this,
        int $total_qty_ups_frame,
        float $widthwithgripper
    ) {
        if ($total_ups_this <= 0 || empty($batch)) {
            return 'ups issue';
        }

        $total_qty = (int) ($batch[0][$tierkey] / $total_ups_this) * $total_ups_on_sheet;
        $click = $total_qty / $total_qty_ups_frame;
        $click = (int) $click;
        if ($click < ($total_qty / $total_qty_ups_frame)) {
            $click += 1;
        }
        $qtyprintfinal = $click * $total_qty_ups_frame;
        $impression = $qtyprintfinal / $total_ups_on_sheet;
        $running_meter = (int) (($impression * $widthwithgripper) / 1000);

        $originalQty = 0;
        foreach ($batch as $sku) {
            $originalQty += (int) ($sku[$tierkey] ?? 0);
        }

        return [
            'single_sku_ups' => $total_ups_this,
            'skus' => 'same',
            'batch' => $batch,
            'original_qty' => $originalQty,
            'tier_key' => $tierkey,
            'impression' => $impression,
            'running_meter' => $running_meter,
            'waste' => 0,
            'total_running_meter' => $running_meter,
            'sqm' => 0,
            'total_ups_on_click' => $total_qty_ups_frame,
            'click' => $click,
        ];
    }
}

if (!function_exists('mylor_plan_build_jobs')) {
    /**
     * Build plan jobs from SKU rows (already sorted by tier qty ascending).
     * Each SKU row must include $tierkey, id, name, ComponentName.
     *
     * @param  bool  $allowMultiSku  false → 1 layout pe 1 SKU only (multiple ups of that SKU OK)
     * @return array|string  jobs array, or "ups issue"
     */
    function mylor_plan_build_jobs(
        array $skus,
        string $tierkey,
        int $total_ups_on_sheet,
        float $widthwithgripper,
        bool $allowMultiSku = true
    ) {
        $frame_size = 1117.6;
        $ups_on_frame = (int) ($frame_size / $widthwithgripper);
        $total_qty_ups_frame = $ups_on_frame * $total_ups_on_sheet;

        $job = [];
        $remaining_skus = array_values($skus);

        // Flat no-zip / pouch on roll: each SKU gets its own job (all roll ups for that SKU)
        if (!$allowMultiSku) {
            foreach ($remaining_skus as $sku) {
                $row = mylor_plan_job_row_from_batch(
                    [$sku],
                    $tierkey,
                    $total_ups_on_sheet,
                    $total_ups_on_sheet, // 1 SKU → all ups on the roll
                    $total_qty_ups_frame,
                    $widthwithgripper
                );
                if ($row === 'ups issue') {
                    return 'ups issue';
                }
                $job[] = $row;
            }

            return $job;
        }

        while (!empty($remaining_skus)) {
            if (!isset($remaining_skus[0])) {
                break;
            }

            $skuQty1 = $remaining_skus[0][$tierkey];
            $sameQtySkus = array_values(array_filter(
                $remaining_skus,
                fn($sku) => $sku[$tierkey] === $skuQty1
            ));

            $sameQtyCount = count($sameQtySkus);
            $total_ups_this = 0;

            while ($sameQtyCount > 0) {
                $upsPerSku = $total_ups_on_sheet / $sameQtyCount;
                if (is_int($upsPerSku)) {
                    $total_ups_this = $upsPerSku;
                    break;
                }
                $sameQtyCount--;
                array_pop($sameQtySkus);
            }

            if ($sameQtyCount <= 0) {
                break;
            }

            $row = mylor_plan_job_row_from_batch(
                $sameQtySkus,
                $tierkey,
                $total_ups_on_sheet,
                $total_ups_this,
                $total_qty_ups_frame,
                $widthwithgripper
            );
            if ($row === 'ups issue') {
                return 'ups issue';
            }
            $job[] = $row;

            foreach ($sameQtySkus as $sku) {
                $index = array_search($sku, $remaining_skus, true);
                if ($index === false) {
                    $index = array_search($sku, $remaining_skus);
                }
                if ($index !== false) {
                    array_splice($remaining_skus, $index, 1);
                }
            }
        }

        return $job;
    }
}

if (!function_exists('mylor_plan_resolve_machine_id')) {
    /**
     * @param  object|int|string|null  $machine
     */
    function mylor_plan_resolve_machine_id($machine = null): int
    {
        if (is_object($machine)) {
            return (int) ($machine->id ?? 0);
        }
        if (is_numeric($machine)) {
            return (int) $machine;
        }
        if (is_string($machine) && $machine !== '') {
            $row = \App\XmlMachine::where('name', $machine)->first();
            return (int) ($row->id ?? 0);
        }

        return 0;
    }
}

if (!function_exists('additionalPercentageOnClick')) {
    /**
     * Extra % added on click after waste clicks (CW Digital).
     * AdminSetting name: additional_percentage_on_click (optional).
     */
    function additionalPercentageOnClick(): float
    {

        return 2;
    }
}

if (!function_exists('mylor_plan_job_original_qty')) {
    /**
     * Total SKU qty for the job's active tier.
     * Prefer original_qty / tier_key stored at build time — SKU rows from sku_all
     * contain tier1+tier2+tier3, so picking the first "tier*" key always used tier1
     * and made tier2/tier3 clicks match tier1 after CW waste recalculation.
     */
    function mylor_plan_job_original_qty(array $jobRow, ?string $tierkey = null): int
    {
        if (isset($jobRow['original_qty'])) {
            return (int) $jobRow['original_qty'];
        }

        $tierkey = $tierkey ?? ($jobRow['tier_key'] ?? null);
        $qty = 0;
        foreach ($jobRow['batch'] ?? [] as $sku) {
            if ($tierkey !== null && is_array($sku) && array_key_exists($tierkey, $sku)) {
                $qty += (int) $sku[$tierkey];
                continue;
            }
            // Fake-SKU fallback: only one tier* key exists
            foreach ($sku as $key => $value) {
                if (is_string($key) && strpos($key, 'tier') === 0) {
                    $qty += (int) $value;
                    break;
                }
            }
        }

        return $qty;
    }
}

if (!function_exists('mylor_plan_cw_digital_qty_waste')) {
    /**
     * CW Digital qty waste:
     * 10% of original → round to nearest 50 → clamp min 200 / max 500.
     *
     * Example: 500 → 10%=50 → round50=50 → min200 → waste=200 → final=700
     */
    function mylor_plan_cw_digital_qty_waste(int $originalQty): int
    {
        $waste = (int) (round(($originalQty * 0.10) / 50) * 50);

        return (int) max(200, min($waste, 500));
    }
}

if (!function_exists('mylor_plan_is_real_zipper_value')) {
    /**
     * True only for actual zipper options (not empty / "null" / bottom-open finish).
     */
    function mylor_plan_is_real_zipper_value($value): bool
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '' || strcasecmp($value, 'null') === 0 || $value === '0') {
            return false;
        }

        // Known zipper labels used across order forms / mobile
        $known = [
            'Standard Zipper',
            'CR Zipper',
            'CR Zipper ( Grip & Pull)',
            'CR Zipper (Grip & Pull)',
        ];
        foreach ($known as $label) {
            if (strcasecmp($value, $label) === 0) {
                return true;
            }
        }

        // Fallback: name contains "zipper" but not "no zipper" / "without zipper"
        if (stripos($value, 'zipper') === false) {
            return false;
        }
        if (stripos($value, 'no zipper') !== false || stripos($value, 'without zipper') !== false) {
            return false;
        }

        return true;
    }
}

if (!function_exists('mylor_plan_detail_has_zipper')) {
    function mylor_plan_detail_has_zipper($detail): bool
    {

        if (!$detail) {
            return false;
        }
        if (mylor_plan_is_real_zipper_value($detail->zipper ?? null)) {
            return true;
        }

        if (method_exists($detail, 'loadMissing')) {
            $detail->loadMissing('all_finishing.finish_name');
        }

        foreach ($detail->all_finishing ?? [] as $finish) {
            // Finish 17 / 334 = Bottom Open — handled by mylor_plan_is_bottom_open_zip
            if (in_array((int) ($finish->finishing_id ?? 0), [17, 334], true)) {
                continue;
            }

            $name = (string) ($finish->finish_name->name ?? '');
            $tag = (string) ($finish->finish_name->tag ?? '');

            if (mylor_plan_is_real_zipper_value($name)) {
                return true;
            }
            // Tag "zipper" only when name is not a bottom-open style finish
            if (strcasecmp($tag, 'zipper') === 0 && stripos($name, 'Bottom Open') === false) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('mylor_plan_cw_digital_click_with_waste')) {
    /**
     * CW Digital click waste (machine id 17):
     * checkWaste = ceil(click/10), clamp by product/zipper, + additional %, round up to 10.
     */
    function mylor_plan_cw_digital_click_with_waste(int $baseClick, $detail = null): int
    {
        $checkWaste = (int) ceil($baseClick / 10);
        $productId = (int) (is_object($detail) ? ($detail->image ?? 0) : 0);

        // ColorWing subcategory 48 equivalent → product image 48
        if ($productId === 48) {
            $checkWaste = (int) max(20, min($checkWaste, 50));
        } elseif (mylor_plan_detail_has_zipper($detail)) {
            $checkWaste = (int) max(50, min($checkWaste, 100));
        } else {
            $checkWaste = (int) max(30, min($checkWaste, 80));
        }

        $click = $baseClick + $checkWaste;
        $additionalPercentage = additionalPercentageOnClick();
        $click = $click + ($click * $additionalPercentage / 100);
        $click = (int) (ceil($click / 10) * 10);

        return $click;
    }
}

if (!function_exists('mylor_plan_waste_config_for_machine')) {
    /**
     * Machine-wise waste constants (legacy RM formula for non-CW machines).
     *
     * @param  object|int|string|null  $machine
     */
    function mylor_plan_waste_config_for_machine($machine = null): array
    {
        $default = [
            'mode' => 'legacy_rm',
            'first_job_extra_rm' => 50,
            'first_job_gripper_multi' => 500,
            'last_job_extra_rm' => 60,
            'every_job_extra_rm' => 25,
        ];

        $machineId = mylor_plan_resolve_machine_id($machine);
        if ($machineId === 17) {
            return [
                'mode' => 'cw_digital',
                'machine_id' => 17,
                'qty_waste_min' => 200,
                'qty_waste_max' => 500,
                'qty_waste_round' => 50,
                'qty_waste_percent' => 10,
            ];
        }

        return $default;
    }
}

if (!function_exists('mylor_plan_apply_job_waste')) {
    /**
     * ONE waste formula for dynamic plan + mylorplancreate (machine-wise).
     * Machine 17 (Cw - Digital): qty waste (200–500) + click waste formula.
     * Other machines: legacy running-meter waste.
     *
     * @param  object|int|string|null  $machine
     * @param  object|null             $detail   needed for CW zipper / product rules
     */
    function mylor_plan_apply_job_waste(
        array $job,
        float $widthwithgripper,
        int $size_used,
              $machine = null,
              $detail = null,
        int $total_ups_on_sheet = 0
    ): array {
        $cfg = mylor_plan_waste_config_for_machine($machine);
        $machineId = mylor_plan_resolve_machine_id($machine);

        // ── Cw - Digital (id 17) ──────────────────────────────────────────────
        // 1) Qty waste 10% → final_qty
        // 2) Click RECALCULATED from final_qty
        // 3) Click waste formula on that new click
        // 4) Running meter from final click
        if (($cfg['mode'] ?? '') === 'cw_digital' || $machineId === 17) {
            foreach ($job as $keyjobcheck => $singlejob) {
                $originalQty = mylor_plan_job_original_qty($singlejob);
                $wasteQty = mylor_plan_cw_digital_qty_waste($originalQty);
                $finalQty = $originalQty + $wasteQty;

                $upsOnRoll = $total_ups_on_sheet > 0
                    ? $total_ups_on_sheet
                    : (int) ($singlejob['single_sku_ups'] ?? 0);
                if ($upsOnRoll <= 0) {
                    $upsOnRoll = 1;
                }

                $totalUpsOnClick = (float) ($singlejob['total_ups_on_click'] ?: 1);
                if ($totalUpsOnClick <= 0) {
                    $totalUpsOnClick = 1;
                }

                $baseRunningMeter = (int) $job[$keyjobcheck]['running_meter'];

                // After 10% qty waste → click must update from FINAL qty
                $clickFromFinalQty = (int) ceil($finalQty / $totalUpsOnClick);
                if ($clickFromFinalQty < ($finalQty / $totalUpsOnClick)) {
                    $clickFromFinalQty += 1;
                }

                // Then click-waste formula on the updated click
                $finalClick = mylor_plan_cw_digital_click_with_waste($clickFromFinalQty, $detail);

                // Running meter from FINAL click
                $finalImpression = ($finalClick * $totalUpsOnClick) / $upsOnRoll;
                $finalRunningMeter = (int) (($finalImpression * $widthwithgripper) / 1000);
                $wasteRm = max(0, $finalRunningMeter - $baseRunningMeter);

                $job[$keyjobcheck]['waste_qty'] = $wasteQty;
                $job[$keyjobcheck]['final_qty'] = $finalQty;
                $job[$keyjobcheck]['click'] = $finalClick;
                $job[$keyjobcheck]['impression'] = $finalImpression;
                $job[$keyjobcheck]['waste'] = $wasteRm;
                $job[$keyjobcheck]['total_running_meter'] = $finalRunningMeter;
                $job[$keyjobcheck]['sqm'] = (int) ($finalRunningMeter * ($size_used / 1000));
            }

            return $job;
        }

        // ── Legacy RM waste (other machines) ──────────────────────────────────
        $first = true;
        $lastKey = array_key_last($job);

        foreach ($job as $keyjobcheck => $singlejob) {
            $single_size_waste = $widthwithgripper;
            $waste = 0.0;

            if ($first) {
                $first = false;
                $waste += (float) $cfg['first_job_extra_rm'];
                $waste += ($single_size_waste * (float) $cfg['first_job_gripper_multi']) / 1000;
            }
            if ($keyjobcheck != 0 && $keyjobcheck === $lastKey) {
                $waste += (float) $cfg['last_job_extra_rm'];
            }
            $waste += (float) $cfg['every_job_extra_rm'];

            $waste_impression = round(($waste * 1000) / $single_size_waste, -1);
            $waste = round(($single_size_waste * $waste_impression) / 1000);

            $runningMeter = (int) $job[$keyjobcheck]['running_meter'];
            $totalUpsOnClick = (float) ($job[$keyjobcheck]['total_ups_on_click'] ?: 1);
            $baseClick = (int) $job[$keyjobcheck]['click'];
            $wasteClick = (($waste * 1000) / $widthwithgripper) / $totalUpsOnClick;

            $job[$keyjobcheck]['waste'] = $waste;
            $job[$keyjobcheck]['total_running_meter'] = $runningMeter + $waste;
            $job[$keyjobcheck]['sqm'] = (int) ($job[$keyjobcheck]['total_running_meter'] * ($size_used / 1000));
            $job[$keyjobcheck]['click'] = (int) ($baseClick + $wasteClick);
        }

        return $job;
    }
}

if (!function_exists('mylor_plan_compatibility_flags')) {
    /**
     * USA compatibility flags used when saving MylorPlan rows.
     *
     * @return array{compitable:int,compitable_finish:int,compitable_height:int}
     */
    function mylor_plan_compatibility_flags($detail, array $usedfinish): array
    {
        // Round corner (19) and window (14) are USA-compatible on every bag style.
        $compitableInUsa = 1;

        $compitableInUsa1 = 1;
        if (in_array(80, $usedfinish) || in_array(81, $usedfinish) || in_array(82, $usedfinish)) {
            $metrics = mylorBagDimensionMetrics($detail);
            $compitableInUsa1 = ($metrics['h_inch'] >= 4) ? 1 : 0;
        }

        return [
            'compitable' => ($compitableInUsa === 1 && $compitableInUsa1 === 1) ? 1 : 0,
            'compitable_finish' => $compitableInUsa,
            'compitable_height' => $compitableInUsa1,
        ];
    }
}

if (!function_exists('mylor_plan_fake_skus_for_tier')) {
    /**
     * Build equal-split fake SKU rows from sku_qty{N} (in-memory / custom quote path).
     */
    function mylor_plan_fake_skus_for_tier($detail, int $tier): array
    {
        $tierkey = 'tier' . $tier;
        $skuQtyArr = json_decode($detail->{"sku_qty{$tier}"} ?? '[]', true) ?: [];
        $totalSkuQty = array_sum($skuQtyArr);
        $no_of_sku = count($skuQtyArr);

        $perSkuQty = $no_of_sku > 0 ? (int) ($totalSkuQty / $no_of_sku) : $totalSkuQty;
        $remainder = $no_of_sku > 0 ? ($totalSkuQty % $no_of_sku) : 0;

        $fakeSkus = [];
        for ($i = 0; $i < $no_of_sku; $i++) {
            $qty = $perSkuQty + ($i < $remainder ? 1 : 0);
            $fakeSkus[] = [
                $tierkey => $qty,
                'id' => $i + 1,
                'name' => 'sku_' . ($i + 1),
                'ComponentName' => 'sku_' . ($i + 1),
            ];
        }

        usort($fakeSkus, fn($a, $b) => $a[$tierkey] <=> $b[$tierkey]);

        return $fakeSkus;
    }
}

if (!function_exists('mylor_plan_compute_for_detail')) {
    /**
     * Shared plan computation for one detail + tier (no DB writes).
     * Waste is applied here once via mylor_plan_apply_job_waste() (machine-wise).
     *
     * @param  array|null              $skus     null = fake skus from sku_qty; otherwise real sku_all rows
     * @param  object|int|string|null  $machine  machine for waste formula
     * @param  int|null                $forceRollMm  calculate this roll width instead of the best fit
     * @return array|string|null  plan payload, "ups issue", or null when incompatible / empty
     */
    function mylor_plan_compute_for_detail($detail, int $tier = 1, ?array $skus = null, $machine = null, ?int $forceRollMm = null)
    {
        $metrics = mylorBagDimensionMetrics($detail, $machine);
        $widthwithgripper = $metrics['width_with_gripper'];
        $lengthwithgripper = $metrics['length_with_gripper'];
        $webwidthsubtract = $metrics['web'];

        if ($widthwithgripper > 1100) {
            return 'ups issue';
        }

        $roll = ($forceRollMm !== null && $forceRollMm > 0)
            ? mylor_plan_roll_for_width($lengthwithgripper, $webwidthsubtract, $detail, $forceRollMm)
            : mylor_plan_select_best_roll($lengthwithgripper, $webwidthsubtract, $detail);
        if ($roll === null) {
            return null;
        }

        $tierkey = 'tier' . $tier;
        if ($skus === null) {
            $skus = mylor_plan_fake_skus_for_tier($detail, $tier);
        }

        $allowMultiSku = mylor_plan_allows_multi_sku($detail, $machine);

        $job = mylor_plan_build_jobs(
            $skus,
            $tierkey,
            $roll['total_ups_on_sheet'],
            $widthwithgripper,
            $allowMultiSku
        );

        if ($job === 'ups issue') {
            return 'ups issue';
        }

        // Safety: never persist multi-SKU batches when product forbids it
        if (!$allowMultiSku && is_array($job)) {
            $split = [];
            foreach ($job as $jobRow) {
                $batch = $jobRow['batch'] ?? [];
                if (count($batch) <= 1) {
                    $split[] = $jobRow;
                    continue;
                }
                foreach ($batch as $sku) {
                    $row = mylor_plan_job_row_from_batch(
                        [$sku],
                        $tierkey,
                        $roll['total_ups_on_sheet'],
                        $roll['total_ups_on_sheet'],
                        (int) ($jobRow['total_ups_on_click'] ?? 0),
                        $widthwithgripper
                    );
                    if ($row === 'ups issue') {
                        return 'ups issue';
                    }
                    $split[] = $row;
                }
            }
            $job = $split;
        }

        if (empty($job)) {
            return null;
        }

        $job = mylor_plan_apply_job_waste(
            $job,
            $widthwithgripper,
            $roll['size_used'],
            $machine,
            $detail,
            (int) $roll['total_ups_on_sheet']
        );

        return [
            'width' => $metrics['width_mm'],
            'length' => $metrics['length_mm'],
            'width_with_gripper' => $widthwithgripper,
            'length_with_gripper' => $lengthwithgripper,
            'size_used' => $roll['size_used'],
            'total_ups_on_sheet' => $roll['total_ups_on_sheet'],
            'jobs' => $job,
        ];
    }
}

if (!function_exists('mylor_running_meter_by_roll_sizes')) {
    /**
     * For each roll size, calculate ups / impressions / running meter.
     */
    function mylor_running_meter_by_roll_sizes($detail, $tier = 1, array $roll_sizes_mm = [800, 1000, 1200, 1400])
    {
        $metrics = mylorBagDimensionMetrics($detail);
        $lengthwithgripper = $metrics['length_with_gripper'];
        $widthwithgripper = $metrics['width_with_gripper'];

        $skuqty = array_sum(json_decode($detail->{"sku_qty$tier"} ?? '[]', true) ?: []);
        $finalData = [];

        foreach ($roll_sizes_mm as $size) {
            $total_ups_on_sheet = (int) ($size / $lengthwithgripper);
            if ($total_ups_on_sheet <= 0) {
                continue;
            }
            $waste = $size - ($lengthwithgripper * $total_ups_on_sheet);
            $impressions = ceil($skuqty / $total_ups_on_sheet);
            $finalData[] = [
                'size' => $size,
                'total_ups_on_sheet' => $total_ups_on_sheet,
                'waste' => $waste,
                'impressions' => $impressions,
                'running_meter' => (($impressions * $widthwithgripper) / 1000),
            ];
        }

        return $finalData;
    }
}

if (!function_exists('mylor_running_meter_by_roll_sizes_for_dynamic_plan')) {
    function mylor_running_meter_by_roll_sizes_for_dynamic_plan($detail, $tier = 1)
    {
        $rows = mylor_running_meter_by_roll_sizes($detail, $tier, [490, 620, 745]);

        foreach ($rows as &$row) {
            $row['size'] = mylor_plan_actual_roll_size((int) $row['size']);
        }
        unset($row);

        return $rows;
    }
}

if (!function_exists('mylor_plan_layout_for_detail')) {
    /**
     * In-memory / dynamic plan layout (no DB).
     * Uses same waste formula as mylorplancreate (machine-wise).
     *
     * @param  object|int|string|null  $machine
     * @return array|null
     */
    function mylor_plan_layout_for_detail($detail, $tier = 1, $machine = null)
    {
        $computed = mylor_plan_compute_for_detail($detail, (int) $tier, null, $machine);
        if ($computed === 'ups issue' || $computed === null) {
            return null;
        }

        $tierkey = 'tier' . $tier;
        $layouts = [];
        foreach ($computed['jobs'] as $singlejob) {
            $layoutDetails = collect(array_map(
                fn($sku) => (object) ['qty' => $sku[$tierkey]],
                $singlejob['batch']
            ));

            $layouts[] = (object) [
                'total_running_meter' => $singlejob['total_running_meter'],
                'running_meter' => $singlejob['running_meter'],
                'sqm' => $singlejob['sqm'],
                'click' => $singlejob['click'],
                'impression' => $singlejob['impression'],
                'waste' => $singlejob['waste'],
                'layout_details' => $layoutDetails,
            ];
        }

        return [
            'size_used' => $computed['size_used'],
            'width_with_gripper' => $computed['width_with_gripper'],
            'length_with_gripper' => $computed['length_with_gripper'],
            'total_ups_on_sheet' => $computed['total_ups_on_sheet'],
            'layouts' => $layouts,
        ];
    }
}

if (!function_exists('mylorplancreate')) {
    /**
     * Upsert mylor plans for an order:
     * - existing plan/layout/sku → update
     * - missing → create
     * - extras (old machine/tier/job/sku) → delete
     *
     * @return string|void  "ups issue" on failure
     */
    function mylorplancreate($order_taking)
    {
        // Estimate created (status 5): keep existing DB plans — do not recreate/update.
        if ((int) ($order_taking->status_order ?? 0) === 5 && !in_array($order_taking->id, ignoreIdsForTesting())) {
            // ddWithUserId(43,"make it fast....",$order_taking->id,ignoreIdsForTesting());
            return;
        }

        $keptPlanIds = [];
        $keptLayoutIds = [];
        $keptLayoutDetailIds = [];

        foreach ($order_taking->order_Detail as $detail) {
            $nameMachineUsed = json_decode($detail->machineused) ?? [];
            $machinesInOrder = \App\XmlMachine::whereIn('name', $nameMachineUsed)->get()
                ->filter(fn ($machine) => is_mylor_plan_product($detail, $machine->name))
                ->values();
                // ddWithUserId(43,'w5',$machinesInOrder);

            if ($machinesInOrder->isEmpty()) {
                continue;
            }

            $usedfinish = $detail->all_finishing->pluck('finishing_id')->toArray();
            $compat = mylor_plan_compatibility_flags($detail, $usedfinish);

            foreach ([1, 2, 3] as $singletier) {
                $tierkey = 'tier' . $singletier;
                $sortedSkus = $detail->sku_all->sortBy($tierkey)->values()->toArray();

                foreach ($machinesInOrder as $machine) {
                    $computed = mylor_plan_compute_for_detail(
                        $detail,
                        $singletier,
                        $sortedSkus,
                        $machine
                    );

                    if ($computed === 'ups issue') {
                        return 'ups issue';
                    }
                    if ($computed === null) {
                        continue;
                    }

                    $mylorPlan = \App\MylorPlan::firstOrNew([
                        'query_id' => $order_taking->id,
                        'query_detail_id' => $detail->id,
                        'tier' => $singletier,
                        'machine' => $machine->id,
                    ]);
                    $mylorPlan->total_ups_on_roll = $computed['total_ups_on_sheet'];
                    $mylorPlan->width = $computed['width'];
                    $mylorPlan->size_used = $computed['size_used'];
                    $mylorPlan->lenght = $computed['length'];
                    $mylorPlan->width_with_gripper = $computed['width_with_gripper'];
                    $mylorPlan->lenght_with_gripper = $computed['length_with_gripper'];
                    $mylorPlan->impression_size = $computed['length_with_gripper'] * $computed['total_ups_on_sheet'];
                    $mylorPlan->compitable = $compat['compitable'];
                    $mylorPlan->save();
                    $keptPlanIds[] = $mylorPlan->id;

                    foreach ($computed['jobs'] as $keyjobno => $singlejob) {
                        if (!$singlejob) {
                            continue;
                        }

                        $planlayout = \App\MylorPlanLayout::firstOrNew([
                            'plan_id' => $mylorPlan->id,
                            'job_no' => $keyjobno + 1,
                            'query_id' => $order_taking->id,
                        ]);
                        $planlayout->click = (int) $singlejob['click'];
                        $planlayout->running_meter = $singlejob['running_meter'];
                        $planlayout->sqm = $singlejob['sqm'];
                        $planlayout->impression = $singlejob['impression'];
                        $planlayout->waste = $singlejob['waste'];
                        $planlayout->skus = $singlejob['skus'];
                        $planlayout->no_of_ups = $singlejob['single_sku_ups'];
                        $planlayout->total_ups_on_click = $singlejob['total_ups_on_click'];
                        $planlayout->total_running_meter = $singlejob['total_running_meter'];
                        $planlayout->save();
                        $keptLayoutIds[] = $planlayout->id;

                        foreach ($singlejob['batch'] as $singlebatch) {
                            $jobdetail = \App\MylorPlanLayoutDetail::firstOrNew([
                                'mylor_plan_layout_id' => $planlayout->id,
                                'sku_id' => $singlebatch['id'],
                                'query_id' => $order_taking->id,
                            ]);
                            $jobdetail->sku_name = $singlebatch['name'];
                            $jobdetail->ComponentName = $singlebatch['ComponentName'];
                            $jobdetail->qty = $singlebatch[$tierkey];
                            $jobdetail->save();
                            $keptLayoutDetailIds[] = $jobdetail->id;
                        }
                    }
                }
            }
        }

        // Delete extras only (not full wipe + recreate)
        $planQuery = \App\MylorPlan::where('query_id', $order_taking->id);
        $layoutQuery = \App\MylorPlanLayout::where('query_id', $order_taking->id);
        $detailQuery = \App\MylorPlanLayoutDetail::where('query_id', $order_taking->id);

        if (!empty($keptPlanIds)) {
            $extraPlanIds = (clone $planQuery)->whereNotIn('id', $keptPlanIds)->pluck('id');
            if ($extraPlanIds->isNotEmpty()) {
                $extraLayoutIds = \App\MylorPlanLayout::whereIn('plan_id', $extraPlanIds)->pluck('id');
                if ($extraLayoutIds->isNotEmpty()) {
                    \App\MylorPlanLayoutDetail::whereIn('mylor_plan_layout_id', $extraLayoutIds)->delete();
                    \App\MylorPlanLayout::whereIn('id', $extraLayoutIds)->delete();
                }
                \App\MylorPlan::whereIn('id', $extraPlanIds)->delete();
            }

            $extraLayoutIds = (clone $layoutQuery)->whereNotIn('id', $keptLayoutIds ?: [0])->pluck('id');
            if ($extraLayoutIds->isNotEmpty()) {
                \App\MylorPlanLayoutDetail::whereIn('mylor_plan_layout_id', $extraLayoutIds)->delete();
                \App\MylorPlanLayout::whereIn('id', $extraLayoutIds)->delete();
            }

            (clone $detailQuery)->whereNotIn('id', $keptLayoutDetailIds ?: [0])->delete();
        } else {
            // No valid plans left for this query → clear all
            $allLayoutIds = $layoutQuery->pluck('id');
            if ($allLayoutIds->isNotEmpty()) {
                \App\MylorPlanLayoutDetail::whereIn('mylor_plan_layout_id', $allLayoutIds)->delete();
            }
            $detailQuery->delete();
            $layoutQuery->delete();
            $planQuery->delete();
        }
    }
}

