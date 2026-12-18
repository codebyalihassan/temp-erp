<?php

namespace App\Http\Controllers;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\ChinaCostCalculatorLog;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\Traits\MyClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log as Logs2;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

class ChinaCostCalculatorController extends Controller
{
    private const MYLAR_DETAIL_TYPE = 2;
    private const MYLAR_FINISH_FILE_TYPE = 1;

    public function __construct()
    {
        $this->ensureLogsTable();
    }

    /**
     * Standalone China cost calculator browse (all mylar products).
     * Does not create/update RFQ or invoice records.
     */
    public function index()
    {
        if (!auth()->check() || !checkUserRoles('admin', 'query-price', 'it_department', 'developer')) {
            return redirect()->back()->with(['message' => 'Unauthorized.', 'alert-type' => 'error']);
        }

        $mylarImageIds = mylor_plan_product_image_ids();
        $productIds = DB::table('dlux_final_orders')
        ->join('us_customer_order', 'dlux_final_orders.po', '=', 'us_customer_order.ref_order_id')
        ->pluck('us_customer_order.image')
        ->unique()
        ->values();
        $productTypes = UsCustomerOrderImg::with('options')
            ->whereIn('id', $productIds)
            ->whereNotIn('id', [51,55])
            ->where('type', 1)
            ->where('status', 1)
            ->get(['id', 'img_name', 'dimension_name', 'name', 'type'])
            ->sortBy(function ($p) use ($mylarImageIds) {
                $pos = array_search((int) $p->id, $mylarImageIds, true);
                return $pos !== false ? $pos : 99;
            })
            ->values();

        $firstProduct = $productTypes->first();
        $fileType = self::MYLAR_FINISH_FILE_TYPE;

        if ($firstProduct && $firstProduct->options && $firstProduct->options->count() > 0) {
            $allFinishIds = $firstProduct->options->pluck('id')->toArray();
        } else {
            $allFinishIds = FinishingOption::where('file_type', $fileType)->pluck('id')->toArray();
        }

        $finishesGrouped = FinishingOption::with('attribute')
            ->where('pricing', 0)
            ->whereNull('p_finish_id')
            ->whereIn('id', $allFinishIds)
            ->orderBy('order_no', 'asc')
            ->get()
            ->groupBy('finishing_attribute');

        $checkPriority = FinishingAttribute::query()
            ->orderBy('default_piriority', 'asc')
            ->pluck('id', 'default_piriority')
            ->toArray();

        $finishesOrdered = collect($checkPriority)->mapWithKeys(function ($attrId) use ($finishesGrouped) {
            return [$attrId => $finishesGrouped->get($attrId, null)];
        });

        $materials = UsOrderMaterial::where('active', 1)
            ->where('type', $fileType)
            ->orderBy('product_name')
            ->get();

        $selectedFinishes = [];
        $dimensionW = $dimensionL = $dimensionG = '';
        $qty = 1000;
        $noOfSku = 1;
        $subcategory = $firstProduct;

        return view('vendor.voyager.china_cost_calculator.index', compact(
            'productTypes',
            'materials',
            'finishesOrdered',
            'selectedFinishes',
            'subcategory',
            'dimensionW',
            'dimensionL',
            'dimensionG',
            'qty',
            'noOfSku',
            'firstProduct'
        ));
    }

    /**
     * AJAX: call China AI pouch-price API from form input. No RFQ/invoice DB writes.
     */
    public function calculatePrice(Request $request)
    {
        if (!auth()->check() || !checkUserRoles('admin', 'query-price', 'it_department', 'developer')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'material_id' => 'required|integer',
            'product_type' => 'required|integer|in:' . implode(',', mylor_plan_product_image_ids()),
            'dimension_w' => 'nullable|numeric',
            'dimension_l' => 'nullable|numeric',
            'dimension_g' => 'nullable|numeric',
            'thickness_micro' => 'required|numeric|in:' . implode(',', thicknessMicrons()),
            'qty' => 'required|integer|min:1',
            'no_of_sku' => 'nullable|integer|min:1|max:50',
            'finishing_ids' => 'nullable|array',
            'finishing_ids.*' => 'integer',
            'addon_ids' => 'nullable|array',
            'addon_ids.*' => 'integer',
            'single_finish' => 'nullable|array',
            'single_finish.*' => 'integer',
            'lamination_exclusive_id' => 'nullable|integer',
            'zipper' => 'nullable|string',
        ]);

        $productId = (int) $request->product_type;
        $materialId = (int) $request->material_id;
        $qty = max(1, (int) $request->qty);
        $noOfSku = max(1, min(50, (int) ($request->no_of_sku ?? 1)));
        $totalQty = $qty * $noOfSku;
        $micron = $request->thickness_micro !== null && $request->thickness_micro !== ''
            ? (float) $request->thickness_micro
            : null;

        $finishingIds = array_merge(
            $request->finishing_ids ?? [],
            $request->addon_ids ?? []
        );
        foreach ($request->input('single_finish', []) as $fid) {
            if ($fid !== null && $fid !== '') {
                $finishingIds[] = (int) $fid;
            }
        }
        if ($request->filled('lamination_exclusive_id')) {
            $finishingIds[] = (int) $request->lamination_exclusive_id;
        }
        $finishingIds = array_values(array_unique(array_map('intval', $finishingIds)));

        $product = UsCustomerOrderImg::find($productId);
        $material = UsOrderMaterial::find($materialId);
        if (!$product || !$material) {
            return response()->json(['success' => false, 'message' => 'Product or material not found.'], 404);
        }

        $dimension = array_values(array_filter([
            $request->dimension_w !== null && $request->dimension_w !== '' ? (float) $request->dimension_w : null,
            $request->dimension_l !== null && $request->dimension_l !== '' ? (float) $request->dimension_l : null,
            $request->dimension_g !== null && $request->dimension_g !== '' ? (float) $request->dimension_g : null,
        ], fn ($v) => $v !== null));

        if (count($dimension) < 2) {
            return response()->json(['success' => false, 'message' => 'Please enter dimensions.'], 422);
        }

        $payload = $this->buildAiPayload(
            $product,
            $material,
            $dimension,
            $micron,
            $noOfSku,
            $finishingIds,
            $request->zipper,
            $totalQty
        );

        $predictUrl = config('ai_pricing.predict_pouch_price_url');
        if (empty($predictUrl)) {
            return response()->json([
                'success' => false,
                'message' => 'AI_PREDICT_POUCH_PRICE_URL is not configured.',
                'payload' => $payload,
            ], 503);
        }

        try {
            $secretKey = config('ai_pricing.secret_key', env('AI_PRICING_SECRET_KEY'));
            $response = Http::timeout(config('ai_pricing.timeout', 60))
                ->acceptJson()
                ->withHeaders(['X-ERP-Secret-Key' => $secretKey])
                ->post($predictUrl, $payload);

            if (!$response->successful()) {
                $this->writeLog('calculate', $request, $payload, null, [
                    'error' => 'HTTP ' . $response->status(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'AI pouch price service returned HTTP ' . $response->status(),
                    'payload' => $payload,
                ], 502);
            }

            $data = $response->json();
            if (!is_array($data) || empty($data['tiers']) || !is_array($data['tiers'])) {
                $this->writeLog('calculate', $request, $payload, $data, [
                    'error' => 'Invalid tiers response',
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from AI pouch price service (missing tiers).',
                    'payload' => $payload,
                    'raw' => $data,
                ], 502);
            }

            $normalizedTiers = [];
            foreach (array_values($data['tiers']) as $tier) {
                if (!is_array($tier)) {
                    continue;
                }
                $normalizedTiers[] = [
                    'quantity' => isset($tier['quantity']) ? (int) $tier['quantity'] : null,
                    'weight_kg' => isset($tier['weight_kg']) ? (float) $tier['weight_kg'] : null,
                    'predicted_unit_price' => isset($tier['predicted_unit_price'])
                        ? round((float) $tier['predicted_unit_price'], 4)
                        : null,
                    'predicted_total_price' => isset($tier['predicted_total_price'])
                        ? round((float) $tier['predicted_total_price'], 2)
                        : null,
                ];
            }

            if (empty($normalizedTiers)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from AI pouch price service (empty tiers).',
                    'payload' => $payload,
                    'raw' => $data,
                ], 502);
            }

            $primary = $normalizedTiers[0];
            $unitCost = $primary['predicted_unit_price'];
            $totalPrice = $primary['predicted_total_price'];

            $costCalc = [
                'finalCost' => null,
                'weightKg' => null,
                'weight' => null,
                'area' => null,
            ];
            if ($totalPrice !== null && $micron !== null && !empty($dimension)) {
                $costCalc = calculateFinalCost(
                    array_values($dimension),
                    $micron,
                    $productId,
                    $totalQty,
                    (float) $totalPrice
                );
            }

            $weightKg = isset($costCalc['weightKg']) ? (float) $costCalc['weightKg'] : null;
            $finalCost = isset($costCalc['finalCost']) ? (float) $costCalc['finalCost'] : null;

            $log = $this->writeLog('calculate', $request, $payload, [
                'tiers' => $normalizedTiers,
                'cost_calc' => $costCalc,
                'currency' => $data['currency'] ?? 'USD',
                'confidence' => $data['confidence'] ?? null,
                'model' => $data['model'] ?? null,
            ], null, $unitCost, $totalPrice);

            return response()->json([
                'success' => true,
                'log_id' => $log !== null ? $log->id : null,
                'payload' => $payload,
                'total_qty' => $totalQty,
                'weight_kg' => $weightKg !== null ? round($weightKg, 3) : null,
                'weight' => isset($costCalc['weight']) ? round((float) $costCalc['weight'], 4) : null,
                'area' => isset($costCalc['area']) ? round((float) $costCalc['area'], 4) : null,
                'china_unit_cost' => $unitCost,
                'china_product_cost' => $unitCost,
                'china_price' => $totalPrice,
                'china_final_cost_per_kg' => $finalCost !== null ? round($finalCost, 2) : null,
                'data' => [
                    'tiers' => $normalizedTiers,
                    'currency' => $data['currency'] ?? 'USD',
                    'confidence' => $data['confidence'] ?? null,
                    'model' => $data['model'] ?? null,
                    'model_version' => $data['model_version'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            Logs2::error('ChinaCostCalculator calculatePrice failed', [
                'error' => $e->getMessage(),
            ]);
            $this->writeLog('calculate', $request, $payload ?? [], null, [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI pouch price request failed: ' . $e->getMessage(),
                'payload' => $payload ?? null,
            ], 502);
        }
    }

    /**
     * Log share/copy click (same idea as mylar-bag-mobile share-click-log).
     */
    public function logShareClick(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'action' => 'nullable|string|in:share,copy,calculate',
            'share_region' => 'nullable|string|max:20',
            'share_phone' => 'nullable|string|max:30',
            'qty' => 'nullable|numeric',
            'unit_cost' => 'nullable|numeric',
            'total_price' => 'nullable|numeric',
            'share_message' => 'nullable|string',
            'product_type' => 'nullable|integer',
            'material_id' => 'nullable|integer',
            'meta' => 'nullable|array',
        ]);

        $action = $request->input('action', 'share');
        $log = ChinaCostCalculatorLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'product_id' => $request->product_type ? (int) $request->product_type : null,
            'material_id' => $request->material_id ? (int) $request->material_id : null,
            'share_region' => $request->share_region,
            'share_phone' => $request->share_phone,
            'qty' => $request->qty !== null && $request->qty !== '' ? (float) $request->qty : null,
            'unit_cost' => $request->unit_cost !== null && $request->unit_cost !== '' ? (float) $request->unit_cost : null,
            'total_price' => $request->total_price !== null && $request->total_price !== '' ? (float) $request->total_price : null,
            'share_message' => $request->share_message,
            'meta' => [
                'client_snapshot' => $request->meta,
            ],
        ]);

        $message = (string) ($request->share_message ?? '');
        $messageWithLogId = $this->injectLogIdNearHeader($message, (int) $log->id);
        $log->share_message = $messageWithLogId;
        $log->save();

        return response()->json([
            'success' => true,
            'id' => $log->id,
            'message_with_log_id' => $messageWithLogId,
        ]);
    }

    public function clickLogs(Request $request)
    {
        if (!auth()->check() || !checkUserRoles('admin', 'it_department', 'developer')) {
            return redirect()->back()->with(['message' => 'Only admin can access this page.', 'alert-type' => 'error']);
        }

        $logsQuery = ChinaCostCalculatorLog::query()->with(['user:id,name', 'product:id,img_name', 'material:id,product_name']);

        if ($request->filled('id')) {
            $logsQuery->where('id', (int) $request->id);
        }
        if ($request->filled('user_id')) {
            $logsQuery->where('user_id', (int) $request->user_id);
        }
        if ($request->filled('action')) {
            $logsQuery->where('action', $request->action);
        }
        if ($request->filled('share_region')) {
            $logsQuery->where('share_region', $request->share_region);
        }
        if ($request->filled('date_from')) {
            $logsQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $logsQuery->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $logsQuery->latest('id')->paginate(50)->appends($request->query());

        return view('vendor.voyager.china_cost_calculator.click-logs', compact('logs'));
    }

    private function buildAiPayload(
        UsCustomerOrderImg $product,
        UsOrderMaterial $material,
        array $dimension,
        $micron,
        int $skus,
        array $finishingIds,
        $zipper,
        int $totalQty
    ): array {
        $ignoreFinishes = function_exists('notPriceDependentFinishesForMylar')
            ? notPriceDependentFinishesForMylar()
            : [];

        $finishNames = FinishingOption::whereIn('id', $finishingIds)
            ->whereNotIn('id', $ignoreFinishes)
            ->orderBy('order_no')
            ->pluck('name')
            ->filter()
            ->values()
            ->all();

        if ($zipper) {
            $finishNames[] = $zipper;
        }
        $finishes = implode(', ', array_values(array_unique($finishNames)));

        $dimensionName = json_decode($product->dimension_name ?? '[]', true) ?: [];
        $findIndex = function (array $names, array $keywords) {
            foreach ($names as $index => $name) {
                if (in_array(strtolower(trim((string) $name)), $keywords, true)) {
                    return $index;
                }
            }
            return false;
        };

        $wIndex = $findIndex($dimensionName, ['w', 'width']);
        $hIndex = $findIndex($dimensionName, ['h', 'height', 'l', 'length']);
        $gIndex = $findIndex($dimensionName, ['g', 'gusset', 'guzzet']);

        // Form sends W, L, G in order matching product dimension_name count
        $width = $dimension[0] ?? null;
        $height = $dimension[1] ?? null;
        $gusset = $dimension[2] ?? null;
        if ($wIndex !== false && isset($dimension[$wIndex])) {
            $width = $dimension[$wIndex];
        }
        if ($hIndex !== false && isset($dimension[$hIndex])) {
            $height = $dimension[$hIndex];
        }
        if ($gIndex !== false && isset($dimension[$gIndex])) {
            $gusset = $dimension[$gIndex];
        }

        $tempDetail = new UsCustomerOrderLatestDetails();
        $tempDetail->type = self::MYLAR_DETAIL_TYPE;
        $tempDetail->image = $product->id;
        $tempDetail->dimension = json_encode(array_values($dimension));
        $tempDetail->board_id = $material->id;
        $tempDetail->thickness_micro = $micron;
        $tempDetail->no_of_qty = $skus;

        $areaRaw = (new MyClass())->area_calculate($tempDetail);
        $area = is_array($areaRaw) ? ($areaRaw['sa'] ?? $areaRaw['a'] ?? null) : $areaRaw;
        $area = $area !== null ? round((float) $area, 2) : null;

        $unitWeight = (is_numeric($area) && is_numeric($micron))
            ? round(calculateWeightForMylor($area, $micron, $tempDetail, true), 2)
            : 0;

        $quantities = [];
        for ($i = 0; $i < 3; $i++) {
            $tierQty = $i === 0 ? $totalQty : 0;
            $tierWeight = $unitWeight > 0 && $tierQty > 0
                ? (int) ceil(($unitWeight * $tierQty) / 1000)
                : 0;
            $quantities[] = [
                'quantity' => $tierQty,
                'weight_kg' => $tierWeight,
            ];
        }

        return [
            'customer_id' => 0,
            'product' => $product->img_name ?? '',
            'material' => $material->product_name ?? '',
            'width' => $width,
            'height' => $height,
            'gusset' => $gusset,
            'area' => $area,
            'micron' => $micron,
            'skus' => $skus,
            'finishes' => $finishes,
            'quantities' => $quantities,
        ];
    }

    private function writeLog(
        string $action,
        Request $request,
        array $payload,
        $responseData = null,
        ?array $error = null,
        $unitCost = null,
        $totalPrice = null
    ): ?ChinaCostCalculatorLog {
        try {
            return ChinaCostCalculatorLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'product_id' => $request->product_type ? (int) $request->product_type : null,
                'material_id' => $request->material_id ? (int) $request->material_id : null,
                'share_region' => 'china',
                'qty' => $request->qty !== null ? (float) $request->qty * max(1, (int) ($request->no_of_sku ?? 1)) : null,
                'unit_cost' => $unitCost,
                'total_price' => $totalPrice,
                'meta' => [
                    'form' => $request->except(['_token']),
                    'payload' => $payload,
                    'response' => $responseData,
                    'error' => $error,
                ],
            ]);
        } catch (\Throwable $e) {
            Logs2::error('ChinaCostCalculatorLog write failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function injectLogIdNearHeader(string $message, int $logId): string
    {
        if (trim($message) === '') {
            return 'Log ID · ' . $logId;
        }

        $lines = preg_split("/\r\n|\n|\r/", $message);
        if (!is_array($lines) || empty($lines)) {
            return 'Log ID · ' . $logId . "\n" . $message;
        }

        $insertAt = null;
        foreach ($lines as $idx => $line) {
            if (strpos($line, 'Company · ') === 0 || strpos($line, '*Company Name:*') === 0) {
                $insertAt = $idx + 1;
                break;
            }
        }

        if ($insertAt === null) {
            array_unshift($lines, 'Log ID · ' . $logId);
        } else {
            array_splice($lines, $insertAt, 0, ['Log ID · ' . $logId]);
        }

        return implode("\n", $lines);
    }

    private function ensureLogsTable(): void
    {
        if (Schema::hasTable('china_cost_calculator_logs')) {
            return;
        }

        Schema::create('china_cost_calculator_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('action', 30)->default('calculate')->index();
            $table->unsignedInteger('product_id')->nullable()->index();
            $table->unsignedInteger('material_id')->nullable()->index();
            $table->string('share_region', 20)->nullable();
            $table->string('share_phone', 30)->nullable();
            $table->decimal('qty', 14, 2)->nullable();
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->decimal('total_price', 14, 2)->nullable();
            $table->text('share_message')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }
}
