<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\QuoteVersion;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIPricingController extends Controller
{
    /**
    * Suggest AI-based unit price for a given us_customer_order_latest_detail row.
    *
    * Ye function khud hi quote_versions ka historical data use karke
    * "on-the-fly training" karta hai (median pricing model).
    *
    * Optional filters: customer_id, from_date, to_date (same as dataset).
    */
    public function suggestPrice(Request $request, int $detailId): JsonResponse
    {
        /** @var UsCustomerOrderLatestDetails|null $detail */
        $detail = UsCustomerOrderLatestDetails::with('main')->find($detailId);

        if (! $detail) {
            return response()->json([
                'status'  => false,
                'message' => 'Detail not found.',
            ], 404);
        }

        // Base query: overall data but same core product (type + board)
        // Finishes exact match ki condition hata di, sirf type/board pe depend.
        $query = QuoteVersion::query()
            ->where('type', $detail->type)
            ->where('board_id', $detail->board_id);

        // Thickness band (rough similarity)
        if (! is_null($detail->thickness_micro)) {
            $thickness = (float) $detail->thickness_micro;
            if ($thickness > 0) {
                $query->whereBetween('thickness_micro', [$thickness * 0.7, $thickness * 1.3]);
            }
        }

        // Optional date filter (version created_at)
        if ($from = $request->input('from_date')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->input('to_date')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $versions = $query->orderBy('created_at', 'desc')->limit(3000)->get();

        if ($versions->isEmpty()) {
            // Fallback: current suggested prices on detail
            $fallback = $detail->actual_suggested_price ?? [];
            $recommendations = [];
            foreach ($fallback as $tier => $price) {
                if ($price === null) {
                    continue;
                }
                $recommendations[(int) $tier] = [
                    'tier'                     => (int) $tier,
                    'sample_size'              => 0,
                    'recommended_unit_cost'    => round((float) $price, 3),
                    'recommended_price_per_kg' => null,
                    'basis_version_id'         => null,
                    'total_source_versions'    => 0,
                    'source_version_ids'       => [],
                ];
            }

            return response()->json([
                'status'         => true,
                'message'        => 'No matching history found, fallback used.',
                'detail_id'      => $detail->id,
                'query_id'       => $detail->us_customer_order_id,
                'recommendations'=> array_values($recommendations),
            ]);
        }

        // Optional customer-wise filter (after we know orders)
        $orderIds = $versions->pluck('us_customer_order_id')->filter()->unique()->values()->all();
        $orders = UsCustomerOrderLastest::with('customer')
            ->whereIn('id', $orderIds)
            ->get()
            ->keyBy('id');

        if ($customerId = $request->input('customer_id')) {
            $versions = $versions->filter(function ($version) use ($orders, $customerId) {
                $order = $orders->get($version->us_customer_order_id);
                return $order && (int) $order->customer_id === (int) $customerId;
            })->values();
        }

        if ($versions->isEmpty()) {
            return response()->json([
                'status'         => true,
                'message'        => 'No matching history found for given customer/date filters.',
                'detail_id'      => $detail->id,
                'query_id'       => $detail->us_customer_order_id,
                'recommendations'=> [],
            ]);
        }

        $median = function (array $values): ?float {
            $count = count($values);
            if ($count === 0) {
                return null;
            }
            sort($values, SORT_NUMERIC);
            $middle = (int) floor($count / 2);

            if ($count % 2) {
                return $values[$middle];
            }

            return ($values[$middle - 1] + $values[$middle]) / 2;
        };

        $recommendations = [];

        // Current detail ka WPS (per tier) nikal lo
        $detailWps = [];
        $rawWps = $detail->wps ?? null;
        $decodedWps = is_string($rawWps) ? json_decode($rawWps, true) : $rawWps;
        if (is_array($decodedWps)) {
            $detailWps = array_values($decodedWps);
        }

        // Train simple "per-tier" weight-wise median model from historical data
        foreach ([1, 2, 3] as $tier) {
            $trainingRows = [];

            foreach ($versions as $version) {
                $qtyColumn   = "sku_qty{$tier}";
                $priceColumn = "unit_cost{$tier}";

                $qtyArr = json_decode($version->$qtyColumn ?? '[]', true);
                $qty    = is_array($qtyArr) ? array_sum($qtyArr) : 0;
                if ($qty <= 0) {
                    continue;
                }

                $price = (float) ($version->$priceColumn ?? 0);
                if ($price <= 0) {
                    continue;
                }

                // If wps is array, use same index for this tier
                $wpsArr = json_decode($version->wps ?? '[]', true);
                if (! (is_array($wpsArr) && array_key_exists($tier - 1, $wpsArr))) {
                    continue;
                }

                $wpsVal = (float) $wpsArr[$tier - 1];
                if ($wpsVal <= 0) {
                    continue;
                }

                $trainingRows[] = [
                    'version_id'   => $version->id,
                    'wps'          => $wpsVal,
                    'unit_cost'    => $price,
                    'price_per_kg' => $price / $wpsVal,
                ];
            }

            if (! $trainingRows) {
                continue;
            }

            $targetWps = $detailWps[$tier - 1] ?? null;

            // Agar current detail ka wps mil jaye to uske as-paas ka band lo,
            // warna pure training se global median nikaal lo.
            $rowsForTier = $trainingRows;
            if ($targetWps && $targetWps > 0) {
                $low  = $targetWps * 0.7;
                $high = $targetWps * 1.3;

                $band = array_filter($trainingRows, function (array $row) use ($low, $high) {
                    return $row['wps'] >= $low && $row['wps'] <= $high;
                });

                if (count($band) >= 10) {
                    $rowsForTier = array_values($band);
                }
            }

            // Ek hi detail (quote_version) ko basis bana kar usi ki price suggest karo
            // WPS sabse nazdeek wala row choose karo; agar target WPS na ho to pehla valid row
            $basisRow = null;
            if ($targetWps && $targetWps > 0) {
                $closest = null;
                $minDiff = null;
                foreach ($rowsForTier as $row) {
                    $diff = abs($row['wps'] - $targetWps);
                    if ($minDiff === null || $diff < $minDiff) {
                        $minDiff = $diff;
                        $closest = $row;
                    }
                }
                $basisRow = $closest ?? $rowsForTier[0];
            } else {
                $basisRow = $rowsForTier[0];
            }

            $recommendedUnitCost   = $basisRow['unit_cost'];
            $recommendedPricePerKg = $basisRow['price_per_kg'];
            $basisVersionId        = $basisRow['version_id'];

            $versionIds = array_column($rowsForTier, 'version_id');
            $totalSources = count($versionIds);
            $maxIdsInResponse = 50;
            $recommendations[$tier] = [
                'tier'                     => $tier,
                'sample_size'              => count($rowsForTier),
                'recommended_unit_cost'    => $recommendedUnitCost !== null ? round((float) $recommendedUnitCost, 3) : null,
                'recommended_price_per_kg' => $recommendedPricePerKg !== null ? round((float) $recommendedPricePerKg, 3) : null,
                'basis_version_id'         => $basisVersionId,
                'total_source_versions'    => $totalSources,
                'source_version_ids'       => array_slice($versionIds, 0, $maxIdsInResponse),
            ];
        }

        // Final safety fallback if for some reason no tier produced a value
        if (empty($recommendations)) {
            $fallback = $detail->actual_suggested_price ?? [];
            foreach ($fallback as $tier => $price) {
                if ($price === null) {
                    continue;
                }
                $recommendations[(int) $tier] = [
                    'tier'                     => (int) $tier,
                    'sample_size'              => 0,
                    'recommended_unit_cost'    => round((float) $price, 3),
                    'recommended_price_per_kg' => null,
                    'basis_version_id'         => null,
                    'total_source_versions'    => 0,
                    'source_version_ids'       => [],
                ];
            }
        }

        return response()->json([
            'status'              => true,
            'message'             => 'AI pricing suggestion generated from quote_versions history.',
            'detail_id'           => $detail->id,
            'query_id'            => $detail->us_customer_order_id,
            'basis_description'   => 'Har tier ki recommended price aik hi quote_version (detail) pe based hai: us version ki unit_cost aur price_per_kg use ki gayi hai. Woh version ID basis_version_id me di gayi hai. (WPS current detail ke sabse nazdeek wala version choose kiya gaya hai.)',
            'recommendations'     => array_values($recommendations),
        ]);
    }

    /**
    * Build a historical dataset from quote_versions for AI pricing.
    *
    * Filters: same type/board/finishes as current detail,
    * optional customer_id, from_date, to_date.
    */
    public function historyDataset(Request $request, int $detailId): JsonResponse
    {
        /** @var UsCustomerOrderLatestDetails|null $detail */
        $detail = UsCustomerOrderLatestDetails::with('main')->find($detailId);

        if (! $detail) {
            return response()->json([
                'status'  => false,
                'message' => 'Detail not found.',
            ], 404);
        }

        $query = QuoteVersion::query()
            ->where('type', $detail->type)
            ->where('board_id', $detail->board_id)
            ->where('first', $detail->first)
            ->where('glass', $detail->glass)
            ->where('cut', $detail->cut)
            ->where('pasting', $detail->pasting)
            ->where('extra_finishes', $detail->extra_finishes);

        if ($from = $request->input('from_date')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->input('to_date')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $versions = $query->orderBy('created_at', 'desc')->limit(500)->get();

        if ($versions->isEmpty()) {
            return response()->json([
                'status'  => true,
                'message' => 'No historical quote versions found for this detail.',
                'detail_id' => $detail->id,
                'query_id'  => $detail->us_customer_order_id,
                'data'      => [],
            ]);
        }

        $orderIds = $versions->pluck('us_customer_order_id')->filter()->unique()->values()->all();
        $orders = UsCustomerOrderLastest::with('customer')
            ->whereIn('id', $orderIds)
            ->get()
            ->keyBy('id');

        if ($customerId = $request->input('customer_id')) {
            $versions = $versions->filter(function ($version) use ($orders, $customerId) {
                $order = $orders->get($version->us_customer_order_id);
                return $order && (int) $order->customer_id === (int) $customerId;
            })->values();
        }

        $dataset = $versions->map(function (QuoteVersion $version) use ($orders) {
            $order = $orders->get($version->us_customer_order_id);

            $qty1 = is_array($q1 = json_decode($version->sku_qty1 ?? '[]', true)) ? array_sum($q1) : 0;
            $qty2 = is_array($q2 = json_decode($version->sku_qty2 ?? '[]', true)) ? array_sum($q2) : 0;
            $qty3 = is_array($q3 = json_decode($version->sku_qty3 ?? '[]', true)) ? array_sum($q3) : 0;

            return [
                'version_id'   => $version->id,
                'detail_id'    => $version->query_detail_id,
                'query_id'     => $version->us_customer_order_id,
                'customer_id'  => $order->customer_id ?? null,
                'customer_name'=> optional($order->customer)->company_name ?? null,
                'order_ref'    => $order->order_ref ?? null,
                'order_date'   => optional($order->job_date)->toDateString() ?? null,
                'created_at'   => $version->created_at,
                'area'         => $version->area ?? null,
                'thickness'    => $version->thickness_micro ?? null,
                'wps'          => $version->wps ?? null,
                'finishes'     => [
                    'first'          => json_decode($version->first ?? '[]', true),
                    'glass'          => json_decode($version->glass ?? '[]', true),
                    'cut'            => json_decode($version->cut ?? '[]', true),
                    'pasting'        => json_decode($version->pasting ?? '[]', true),
                    'extra_finishes' => json_decode($version->extra_finishes ?? '[]', true),
                ],
                'qty'          => [
                    1 => $qty1,
                    2 => $qty2,
                    3 => $qty3,
                ],
                'actual_price' => [
                    1 => $version->actual_cost1 ?? null,
                    2 => $version->actual_cost2 ?? null,
                    3 => $version->actual_cost3 ?? null,
                ],
                'suggested_price' => [
                    1 => $version->unit_cost1 ?? null,
                    2 => $version->unit_cost2 ?? null,
                    3 => $version->unit_cost3 ?? null,
                ],
            ];
        })->values();

        return response()->json([
            'status'    => true,
            'message'   => 'Historical quote dataset generated successfully.',
            'detail_id' => $detail->id,
            'query_id'  => $detail->us_customer_order_id,
            'count'     => $dataset->count(),
            'data'      => $dataset,
        ]);
    }
}

