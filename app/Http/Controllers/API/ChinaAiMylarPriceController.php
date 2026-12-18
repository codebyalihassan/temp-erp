<?php

namespace App\Http\Controllers\API;

use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Models\ChatMylarCost;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderMaterial;
use App\Services\ChinaAiMylarPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ChinaAiMylarPriceController extends Controller
{
    public function testPage()
    {
        if ($deny = $this->denyUnlessAdmin()) {
            return $deny;
        }

        $productIds = mylor_plan_product_image_ids();
        $products = UsCustomerOrderImg::query()
            ->whereIn('id', $productIds ?: [0])
            ->where('status', 1)
            ->orderBy('img_name')
            ->get(['id', 'img_name', 'name', 'dimension_name']);

        $materials = UsOrderMaterial::query()
            ->where('active', 1)
            ->orderBy('product_name')
            ->get(['id', 'product_name', 'type']);

        $microns = thicknessMicrons();
        $finishes = FinishingOption::query()
            ->where('file_type', 1)
            ->where('status_active', 1)
            ->orderBy('order_no')
            ->orderBy('name')
            ->get(['id', 'name']);

        $calculateUrl = route('china-ai-mylar-price.test.run');
        $apiUrl = url('/api/mylar/china-ai-price');
        $logsUrl = route('china-ai-mylar-price.logs');

        return view('vendor.voyager.china_ai_mylar_price.test', compact(
            'products',
            'materials',
            'microns',
            'finishes',
            'calculateUrl',
            'apiUrl',
            'logsUrl'
        ));
    }

    public function logs(Request $request)
    {
        if ($deny = $this->denyUnlessAdmin()) {
            return $deny;
        }

        $logs = ChatMylarCost::query()
            ->with(['user:id,name', 'product:id,img_name', 'material:id,product_name'])
            ->latest('id')
            ->paginate(50)
            ->appends($request->query());

        return view('vendor.voyager.china_ai_mylar_price.logs', compact('logs'));
    }

    public function testRun(Request $request, ChinaAiMylarPricingService $pricing)
    {
        if ($deny = $this->denyUnlessAdmin(true)) {
            return $deny;
        }

        return $this->getPrice($request, $pricing);
    }

    public function getPrice(Request $request, ChinaAiMylarPricingService $pricing)
    {
        $micronList = implode(',', thicknessMicrons());
        $productIds = implode(',', mylor_plan_product_image_ids());

        $validator = Validator::make($request->all(), [
            'product_id' => ['required', 'integer', 'min:1', 'in:' . $productIds],
            'material_id' => ['required', 'integer', 'min:1'],
            'dimensions' => ['required', 'array', 'min:2', 'max:3'],
            'dimensions.*' => ['required', 'numeric', 'gt:0'],
            'micron' => ['required', 'numeric', 'in:' . $micronList],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'no_of_sku' => ['nullable', 'integer', 'min:1', 'max:50'],
            'finishing_ids' => ['nullable', 'array'],
            'finishing_ids.*' => ['integer'],
            'zipper' => ['nullable', 'string', 'max:80'],
            'shipment_cost' => ['nullable', 'numeric', 'min:0'],
            'shipment_service_id' => ['nullable', 'integer', 'min:1'],
            'premium_percent' => ['nullable', 'numeric', 'min:0'],
            'chat_id' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->loggedJson($request, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $product = UsCustomerOrderImg::query()
            ->where('status', 1)
            ->find((int) $request->input('product_id'));
        if (!$product) {
            return $this->loggedJson($request, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => ['product_id' => ['The selected product is not an active mylar product.']],
            ], 422);
        }

        $material = UsOrderMaterial::find((int) $request->input('material_id'));
        if (!$material) {
            return $this->loggedJson($request, [
                'status' => 'error',
                'message' => 'The given data is invalid.',
                'errors' => ['material_id' => ['The selected material was not found.']],
            ], 422);
        }

        $result = $pricing->quote(
            $product,
            $material,
            array_map('floatval', array_values($request->input('dimensions'))),
            (float) $request->input('micron'),
            (int) $request->input('qty'),
            (int) ($request->input('no_of_sku') ?? 1),
            array_values(array_unique(array_map('intval', $request->input('finishing_ids', [])))),
            $request->filled('zipper') ? (string) $request->input('zipper') : null,
            $request->filled('shipment_cost') ? (float) $request->input('shipment_cost') : null,
            $request->filled('premium_percent') ? (float) $request->input('premium_percent') : null,
            $request->filled('shipment_service_id') ? (int) $request->input('shipment_service_id') : null
        );

        return $this->loggedJson(
            $request,
            $result['body'],
            $result['status'],
            $result['unit_cost'] ?? null,
            $result['total_price'] ?? null,
            $result['ai_payload'] ?? null
        );
    }

    private function loggedJson(
        Request $request,
        array $payload,
        int $status = 200,
        $unitCost = null,
        $totalPrice = null,
        $aiPayload = null
    ) {
        $log = $this->saveChatMylarCost($request, $payload, $status, $aiPayload);
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        if (($payload['status'] ?? null) === 'success') {
            $out = [
                'status' => 'success',
                'final_unit_cost' => $data['final_unit_cost'] ?? null,
                'total_price' => $data['total_price'] ?? null,
            ];
            if ($log) {
                $out['id'] = (int) $log->id;
                $out['chat_id'] = $log->chat_id;
            }

            return response()->json($out, $status);
        }

        if ($log) {
            $payload['id'] = (int) $log->id;
            $payload['chat_id'] = $log->chat_id;
        }

        return response()->json($payload, $status);
    }

    private function saveChatMylarCost(Request $request, array $payload, int $status, $aiPayload = null): ?ChatMylarCost
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        try {
            return ChatMylarCost::create([
                'chat_id' => $request->filled('chat_id') ? (string) $request->input('chat_id') : null,
                'user_id' => optional($request->user())->id ?: auth()->id(),
                'product_id' => $request->filled('product_id') ? (int) $request->input('product_id') : null,
                'material_id' => $request->filled('material_id') ? (int) $request->input('material_id') : null,
                'dimensions' => $request->input('dimensions'),
                'micron' => $request->input('micron'),
                'qty' => $request->filled('qty') ? (int) $request->input('qty') : null,
                'no_of_sku' => (int) ($request->input('no_of_sku') ?? 1),
                'finishing_ids' => $request->input('finishing_ids', []),
                'zipper' => $request->input('zipper'),
                'shipment_service_id' => $request->filled('shipment_service_id')
                    ? (int) $request->input('shipment_service_id')
                    : null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'shipment_weight_kg' => $data['shipment_weight_kg'] ?? null,
                'unit_cost' => $data['unit_cost'] ?? null,
                'shipment_cost' => $data['shipment_cost'] ?? null,
                'unit_cost_with_shipment' => $data['unit_cost_with_shipment'] ?? null,
                'premium_percent' => $data['premium_percent'] ?? null,
                'final_unit_cost' => $data['final_unit_cost'] ?? null,
                'total_price' => $data['total_price'] ?? null,
                'request_payload' => $request->only([
                    'product_id',
                    'material_id',
                    'dimensions',
                    'micron',
                    'qty',
                    'no_of_sku',
                    'finishing_ids',
                    'zipper',
                    'shipment_cost',
                    'shipment_service_id',
                    'premium_percent',
                    'chat_id',
                ]),
                'ai_payload' => $aiPayload ?? ($payload['payload'] ?? null),
                'response_payload' => $payload,
                'response_status' => $status,
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::error('chat_mylar_costs save failed', [
                'response_status' => $status,
                'exception' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function denyUnlessAdmin(bool $json = false)
    {
        if (auth()->check() && checkUserRoles('admin')) {
            return null;
        }

        if ($json) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized. Admin only.'], 403);
        }

        abort(403, 'Admin only.');
    }
}
