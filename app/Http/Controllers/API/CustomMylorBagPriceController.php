<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\QueryDetailFinishing;
use App\Services\CustomMylorBagUsaInMemoryPlanService;
use App\Services\MylorBagPricing;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\CustomMylorBagPriceLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomMylorBagPriceController extends Controller
{
    public function calculate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'imageid'        => ['required', 'integer'],
            'dimensionall'   => ['required', 'array'],
            'no_of_sku'      => ['required', 'integer', 'min:1'],

            'board_id'       => ['required', 'integer'],
            'all_finishing'  => ['required', 'array'],
            'all_finishing.*'=> ['required', 'string'],
            'micro'          => ['required', 'numeric'],
            'mil'            => ['required', 'numeric'],
            'ship'           => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $requestType = 2; // custom mylor bag
        if ($requestType === 2) {
            if (!in_array($request->micro, thicknessMicrons())) {
                return response()->json([
                    'message' => 'Invalid micron value',
                    'alert-type' => 'error',
                ], 400);
            }
        }

        try {
            $payload = json_decode(json_encode($request->all()));

            $no_of_sku = (int) $payload->no_of_sku;
            $qtysInput = array_values((array) ($payload->qtys ?? [])); // [500, 1000, 2000, ...]
            $totalTiers = count($qtysInput);

            // Build per-tier sku qty arrays
            $skuqty = [];
            foreach ($qtysInput as $idx => $tierQty) {
                $t         = $idx + 1;
                $tierQty   = (int) $tierQty;
                $perSku    = $no_of_sku > 0 ? intval($tierQty / $no_of_sku) : $tierQty;
                $remainder = $no_of_sku > 0 ? ($tierQty % $no_of_sku) : 0;
                $arr       = array_fill(0, max($no_of_sku, 1), $perSku);
                for ($i = 0; $i < $remainder; $i++) {
                    $arr[$i]++;
                }
                $skuqty[$t] = $arr;
            }

            $detail = new UsCustomerOrderLatestDetails();
            $detail->type = 2;
            $detail->image = $payload->imageid ?? null;
            $detail->dimension = json_encode($payload->dimensionall ?? []);
            $detail->board_id = $payload->board_id ?? null;
            $detail->color = $payload->color ?? null;
            $detail->no_of_qty = $no_of_sku;
            $detail->ups_service = $payload->ship ?? null;
            $detail->thickness_micro = $payload->micro ?? null;
            $detail->thickness_mil = $payload->mil ?? null;
            $detail->sku_qty1 = json_encode($skuqty[1] ?? []);
            $detail->sku_qty2 = json_encode($skuqty[2] ?? $skuqty[1] ?? []);
            $detail->sku_qty3 = json_encode($skuqty[3] ?? $skuqty[2] ?? $skuqty[1] ?? []);

            $material = UsOrderMaterial::find((int) ($payload->board_id ?? 0));
            if (!$material) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid material (board_id)',
                ], 400);
            }
            $detail->setRelation('material', $material);

            // Build finishes in-memory (no DB writes)
            $finishingValue = [];
            foreach (($payload->all_finishing ?? []) as $singlefinish) {
                $explode = explode(' | ', $singlefinish);
                if (count($explode) !== 2) {
                    $explode = explode(' |', $explode[0]);
                }
                $finishingValue[$explode[0]] = $explode[1] ?? null;
            }

            $fileType = 1; // requestType 2 => file_type 1
            $finishingIdsByName = FinishingOption::whereIn('name', array_keys($finishingValue))
                ->where('file_type', $fileType)
                ->pluck('id', 'name')
                ->toArray();

            foreach ($finishingValue as $name => $_v) {
                if (!isset($finishingIdsByName[$name])) {
                    return response()->json([
                        'status' => false,
                        'message' => "Finishing Name `$name` with File Type `$fileType` not found",
                    ], 400);
                }
            }

            $finishingGroupByAttributes = FinishingOption::whereIn('name', array_keys($finishingValue))
                ->where('file_type', $fileType)
                ->get()
                ->groupBy('finishing_attribute')
                ->toArray();
            $finishingGroupByAttributes = array_map(function ($item) {
                return array_column($item, 'name');
            }, $finishingGroupByAttributes);
            $attrSaveColumnNames = FinishingAttribute::whereIn('id', array_keys($finishingGroupByAttributes))
                ->pluck('save_column_name', 'id')
                ->toArray();

            $newFinishes = [];
            foreach ($finishingGroupByAttributes as $attrId => $finishes) {
                if (!isset($attrSaveColumnNames[$attrId])) {
                    continue;
                }
                $col = $attrSaveColumnNames[$attrId];
                $newFinishes[$col] = isset($newFinishes[$col])
                    ? array_merge($newFinishes[$col], $finishes)
                    : $finishes;
            }

            $detail->hanghole = 0;
            $detail->tear_notch = 0;
            if (!empty($newFinishes['tear_notch']) && containsYes($newFinishes['tear_notch'])) {
                $detail->tear_notch = 1;
            }
            if (!empty($newFinishes['hanghole']) && containsYes($newFinishes['hanghole'])) {
                $detail->hanghole = 1;
                removeYes($newFinishes['hanghole']);
                if (!empty($newFinishes['hanghole'][0])) {
                    $detail->hole = $newFinishes['hanghole'][0] ?? null;
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Hang Hole Type Not Selected',
                    ], 400);
                }
            }
            $detail->first = json_encode($newFinishes['first'] ?? null);
            $detail->pasting = json_encode($newFinishes['pasting'] ?? null);
            $detail->glass = json_encode($newFinishes['glass'] ?? null);
            $detail->extra_finishes = json_encode($newFinishes['extra_finishes'] ?? null);
            $detail->zipper = $newFinishes['zipper'][0] ?? null;

            $detail->area = $detail->area_calculate_check;

            $finishingModels = collect();
            foreach ($finishingValue as $finishingName => $value) {
                $row = new QueryDetailFinishing();
                $row->finishing_id = (int) $finishingIdsByName[$finishingName];
                $row->value = $value;
                $finishingModels->push($row);
            }
            $detail->setRelation('all_finishing', $finishingModels);

            // Calculate weight + WPS (in-memory)
            weight_calculate_single_detail($detail);

            // ── Pricing: process qtys in chunks of 3 ────────────────────────────
            // Each chunk sets sku_qty1/2/3 and runs the full existing pricing chain.
            // This way tier 4/5 get their own independent wps + BasePrice lookup.
            $pricing        = app(MylorBagPricing::class);
            $usaService     = app(CustomMylorBagUsaInMemoryPlanService::class);
            $chunks         = array_chunk(array_values($qtysInput), 3);
            $allChinaUnit   = [];  // flat: index 0..N-1
            $allChinaTotal  = [];
            $allUsaUnit     = [];
            $allUsaTotal    = [];

            foreach ($chunks as $chunkIdx => $chunkQtys) {
                // Pad chunk to 3 if last chunk has fewer tiers
                while (count($chunkQtys) < 3) {
                    $chunkQtys[] = end($chunkQtys); // repeat last qty as dummy
                }

                // Clone detail and set sku_qty1/2/3 for this chunk
                $d = clone $detail;
                $d->sku_qty1 = json_encode($skuqty[($chunkIdx * 3) + 1] ?? $skuqty[array_key_last($skuqty)]);
                $d->sku_qty2 = json_encode($skuqty[($chunkIdx * 3) + 2] ?? $skuqty[array_key_last($skuqty)]);
                $d->sku_qty3 = json_encode($skuqty[($chunkIdx * 3) + 3] ?? $skuqty[array_key_last($skuqty)]);

                // Restore relations lost during clone
                $d->setRelation('all_finishing', $detail->getRelation('all_finishing'));
                $d->setRelation('material',      $detail->getRelation('material'));
                // usOrderdelImg needed by CalculateMylorPlanPrice — load fresh
                $usOrderImg = \App\Models\UsCustomerOrderImg::find((int) ($d->image ?? 0));
                if ($usOrderImg) {
                    $d->setRelation('usOrderdelImg', $usOrderImg);
                }

                // Run full pricing chain for this chunk
                weight_calculate_single_detail($d);
                $d = $pricing->get_price(1, $d);
                $d = $pricing->startup_charges('mylor', $d);
                $d = $pricing->ups_shipment_cost($d);
                $d = $pricing->set_price($d);

                $chunkUnitPrices = (array) $d->unit_price; // [0,1,2]

                // USA pricing for this chunk
                $usaResult = $usaService->calculateUsaPrice($d);
                $chunkDataUsa = (($usaResult['status'] ?? false) === true)
                    ? ($usaResult['data_usa'] ?? null)
                    : null;

                // Collect results — only for actual tiers in this chunk (not padded)
                $actualCount = count(array_chunk(array_values($qtysInput), 3)[$chunkIdx]);
                for ($i = 0; $i < $actualCount; $i++) {
                    $globalIdx = ($chunkIdx * 3) + $i;
                    $allChinaUnit[$globalIdx]  = (float) ($chunkUnitPrices[$i] ?? 0);
                    $allChinaTotal[$globalIdx] = $allChinaUnit[$globalIdx] * (int) $qtysInput[$globalIdx];
                    $allUsaUnit[$globalIdx]    = (float) ($chunkDataUsa['unit_price'][$i]   ?? 0);
                    $allUsaTotal[$globalIdx]   = (float) ($chunkDataUsa['product_cost'][$i] ?? 0);
                }
            }

            // ── Build response: best of China vs USA per tier ─────────────────────
            $tiers       = [];
            $tierSources = [];
            foreach (array_values($qtysInput) as $idx => $tierQty) {
                $tierNo    = $idx + 1;
                $chinaUnit = $allChinaUnit[$idx]  ?? 0;
                $chinaTotal= $allChinaTotal[$idx] ?? 0;
                $usaUnit   = $allUsaUnit[$idx]    ?? 0;
                $usaTotal  = $allUsaTotal[$idx]   ?? 0;

                if ($usaUnit > 0 && $usaUnit < $chinaUnit) {
                    $bestUnit  = $usaUnit;
                    $bestTotal = $usaTotal;
                    $source    = 'usa';
                } else {
                    $bestUnit  = $chinaUnit;
                    $bestTotal = $chinaUnit;
                    $source    = 'china';
                }

                $tiers["tier{$tierNo}"] = [
                    'unit_cost'          => number_format($bestUnit,  3, '.', ''),
                    'product_cost' => number_format($bestTotal, 3, '.', ''),
                ];
                $tierSources[$tierNo] = $source;
            }

            $payloadOut = ['status' => true] + $tiers;

            // ── DB Log ────────────────────────────────────────────────────────────
            try {
                $tiersLog = [];
                foreach ($tiers as $tierKey => $tierData) {
                    $tierNum    = (int) str_replace('tier', '', $tierKey);
                    $tiersLog[] = [
                        'tier'               => $tierNum,
                        'qty'                => $qtysInput[$tierNum - 1] ?? null,
                        'unit_cost'          => $tierData['unit_cost'],
                        'product_cost' => $tierData['product_cost'],
                        'source'             => $tierSources[$tierNum] ?? 'china',
                    ];
                }
                CustomMylorBagPriceLog::create([
                    'imageid'       => $payload->imageid    ?? null,
                    'board_id'      => $payload->board_id   ?? null,
                    'no_of_sku'     => $payload->no_of_sku  ?? null,
                    'qtys'          => $qtysInput,
                    'micro'         => $payload->micro      ?? null,
                    'mil'           => $payload->mil        ?? null,
                    'ship'          => $payload->ship       ?? null,
                    'dimensionall'  => (array) ($payload->dimensionall  ?? []),
                    'all_finishing' => (array) ($payload->all_finishing ?? []),
                    'tiers'         => $tiersLog,
                    'ip_address'    => $request->ip(),
                    'user_agent'    => $request->userAgent(),
                ]);
            } catch (\Throwable $logEx) {
                \Log::error('CustomMylorBagPriceLog save failed: ' . $logEx->getMessage());
            }

            return response()->json($payloadOut);
        } catch (\Throwable $e) {
            dd($e);
            return response()->json([
                'status' => false,
                'message' => 'Something Went Wrong',
            ], 500);
        }
    }
}

