<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\LabelPriceApiLog;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LabelPriceController extends Controller
{
    private const LABEL_TYPE = 3;

    public function products($id = null)
    {
        $query = UsCustomerOrderImg::query()
            ->where('type', self::LABEL_TYPE)
            ->where('status', 1)
            ->orderBy('img_name');

        if ($id !== null) {
            if (!ctype_digit((string) $id) || (int) $id < 1) {
                return $this->notFound('Label product not found.');
            }

            $product = $query->find((int) $id);
            if (!$product) {
                return $this->notFound('Label product not found.');
            }

            return response()->json([
                'status' => 'success',
                'data' => $this->productPayload($product),
            ]);
        }

        $products = $query
            ->get(['id', 'img_name', 'name', 'dimension_name', 'material_name_chinese'])
            ->map(function ($product) {
                return $this->productPayload($product);
            })
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => $products,
        ]);
    }

    public function materials()
    {
        $materials = UsOrderMaterial::query()
            ->where('type', self::LABEL_TYPE)
            ->where('active', 1)
            ->whereNotNull('gram')
            ->where('gram', '>', 0)
            ->orderBy('product_name')
            ->get(['id', 'product_name', 'gram'])
            ->map(function ($material) {
                return [
                    'id' => (int) $material->id,
                    'name' => $material->product_name,
                    'gram' => (float) $material->gram,
                ];
            })
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => $materials,
        ]);
    }

    public function getPrice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => ['required', 'integer', 'min:1'],
            'dimensions' => ['required', 'array', 'min:1', 'max:3'],
            'dimensions.*' => ['required', 'numeric', 'gt:0'],
            'material_id' => ['required', 'integer', 'min:1'],
            'no_of_skus' => ['required', 'integer', 'min:1', 'max:10000'],
            'qty' => ['required', 'array', 'min:1', 'max:20'],
            'qty.*' => ['required', 'integer', 'min:1', 'max:1000000000', 'distinct'],
        ]);

        if ($validator->fails()) {
            return $this->loggedJson($request, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $product = UsCustomerOrderImg::query()
            ->where('type', self::LABEL_TYPE)
            ->where('status', 1)
            ->find((int) $request->input('product_id'));
        if (!$product) {
            return $this->validationError($request, 'product_id', 'The selected product is not an active label product.');
        }

        $material = UsOrderMaterial::query()
            ->where('type', self::LABEL_TYPE)
            ->where('active', 1)
            ->find((int) $request->input('material_id'));
        if (!$material || !is_numeric($material->gram) || (float) $material->gram <= 0) {
            return $this->validationError($request, 'material_id', 'The selected material is not an active label material with a valid grammage.');
        }

        $shipmentServiceId = defaultShipmentServiceId();

        $dimensions = array_map('floatval', array_values($request->input('dimensions')));
        $quantities = array_map('intval', array_values($request->input('qty')));
        $numberOfSkus = (int) $request->input('no_of_skus');
        $area = calculateAreaForLabel($dimensions);
        $weight = calculateWeightForLabel($area, (float) $material->gram);
        $wpsValues = calculateWps($weight, $quantities);

        if (!$this->hasPricingConfigurationFor($wpsValues)) {
            return $this->loggedJson($request, [
                'status' => 'error',
                'message' => 'Pricing is not configured for one or more requested quantities.',
            ], 422);
        }

        try {
            $tiers = [];
            foreach ($quantities as $index => $quantity) {
                $tiers[] = [
                    'qty' => $quantity,
                    'area' => $area,
                    'weight' => $weight,
                    'wps' => $wpsValues[$index],
                ];
            }

            $tiers = getProductAndShipemntBasePriceForLabels($tiers);
            $tiers = addStartupChargesForLabels($tiers, $numberOfSkus);
            // No shipment service is part of this API contract, so carrier-specific freight remains zero.
            $tiers = addShipmentCostInLabels($tiers, $shipmentServiceId);
            $tiers = setUnitPriceforLabels($tiers);

            $prices = array_map(function (array $tier): array {
                $rawUnitPrice = (float) $tier['unit_price'];

                return [
                    'qty' => (int) $tier['qty'],
                    'unit_price' => round($rawUnitPrice, 4),
                    'total_price' => round($rawUnitPrice * (int) $tier['qty'], 2),
                ];
            }, $tiers);

            return $this->loggedJson($request, [
                'status' => 'success',
                'data' => [
                    'product_id' => (int) $product->id,
                    'material_id' => (int) $material->id,
                    'dimensions' => $dimensions,
                    'area' => $area,
                    'unit_weight' => round($weight, 6),
                    'currency' => 'USD',
                    'no_of_skus' => $numberOfSkus,
                    'assumptions' => [
                        'carrier_shipment_cost_included' => false,
                    ],
                    'prices' => $prices,
                ],
            ]);
        } catch (\Throwable $exception) {
            Log::error('Label price API calculation failed.', [
                'product_id' => $product->id,
                'material_id' => $material->id,
                'quantities' => $quantities,
                'exception' => $exception,
            ]);

            return $this->loggedJson($request, [
                'status' => 'error',
                'message' => 'Unable to calculate label pricing at this time.',
            ], 500);
        }
    }

    private function hasPricingConfigurationFor(array $wpsValues): bool
    {
        $basePrices = DB::table('base_prices')
            ->where('type', self::LABEL_TYPE)
            ->whereIn('base_price_name', ['shipment_cost', 'product_base'])
            ->get(['base_price_name', 'from', 'to']);

        foreach ($wpsValues as $wps) {
            foreach (['shipment_cost', 'product_base'] as $priceName) {
                $hasRange = $basePrices->contains(function ($price) use ($priceName, $wps) {
                    return $price->base_price_name === $priceName
                        && (float) $price->from <= $wps
                        && (float) $price->to >= $wps;
                });
                if (!$hasRange) {
                    return false;
                }
            }
        }

        return true;
    }

    private function productPayload(UsCustomerOrderImg $product): array
    {
        $dimensionNames = json_decode((string) $product->dimension_name, true);

        return [
            'id' => (int) $product->id,
            'name' => $product->img_name,
            'image' => $product->name,
            'dimension_names' => is_array($dimensionNames) ? array_values($dimensionNames) : [],
            'china_name' => $product->material_name_chinese,
        ];
    }

    private function notFound(string $message)
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 404);
    }

    private function validationError(Request $request, string $field, string $message)
    {
        return $this->loggedJson($request, [
            'status' => 'error',
            'message' => 'The given data is invalid.',
            'errors' => [$field => [$message]],
        ], 422);
    }

    private function loggedJson(Request $request, array $payload, int $status = 200)
    {
        try {
            LabelPriceApiLog::create([
                'user_id' => optional($request->user())->id,
                'request_payload' => $request->only([
                    'product_id',
                    'dimensions',
                    'material_id',
                    'no_of_skus',
                    'qty',
                ]),
                'response_payload' => $payload,
                'response_status' => $status,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $loggingException) {
            Log::error('Label price API log could not be saved.', [
                'response_status' => $status,
                'exception' => $loggingException,
            ]);
        }

        return response()->json($payload, $status);
    }
}
