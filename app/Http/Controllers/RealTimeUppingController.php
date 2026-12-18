<?php

namespace App\Http\Controllers;

use App\FinishingOption;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderMaterial;
use App\Pdf;
use App\RealTimeUpping;
use App\RealTimeUppingCache;
use App\Services\DiecuttemplatesNestingService;
use App\Services\FirebaseStorageService;
use App\Services\RealTimeUppingPricingService;
use DOMDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class RealTimeUppingController extends Controller
{
    private const FOLDING_CARTON_TYPE = 2;

    public function index()
    {
        $products = UsCustomerOrderImg::where('status', 1)
            ->where('type', self::FOLDING_CARTON_TYPE)
            ->orderBy('img_name')
            ->get(['id', 'img_name', 'type', 'dieline_id', 'dimension_name', 'dimension']);

        $rtuProducts = $products->map(function ($product) {
            $dimensionNames = json_decode($product->dimension_name, true) ?: [];

            return [
                'id' => $product->id,
                'name' => $product->img_name,
                'dieline_id' => $product->dieline_id,
                'dimension_names' => $dimensionNames,
                'dimension_count' => (int) ($product->dimension ?: count($dimensionNames)),
                'has_dieline' => !empty($product->dieline_id),
            ];
        })->values();

        $finishes = FinishingOption::where('file_type', self::FOLDING_CARTON_TYPE)
            ->where('pricing', 0)
            ->whereNull('p_finish_id')
            ->orderBy('name')
            ->get(['id', 'name', 'dev_name', 'finishing_attribute']);

        $boards = UsOrderMaterial::where('type', self::FOLDING_CARTON_TYPE)
            ->where('active', 1)
            ->orderBy('product_name')
            ->get(['id', 'product_name', 'gram']);

        return view('vendor.voyager.real-time-uppings.browse', compact('products', 'rtuProducts', 'finishes', 'boards'));
    }

    public function resolveDxf(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer',
            'dimension_values' => 'required|string',
        ]);

        $product = UsCustomerOrderImg::where('id', $request->product_id)
            ->where('type', self::FOLDING_CARTON_TYPE)
            ->where('status', 1)
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid product selected.',
            ], 422);
        }

        if (!$product->dieline_id) {
            return response()->json([
                'success' => false,
                'message' => 'This product has no dieline template. Use existing CAD search or upload a DXF instead.',
            ], 422);
        }

        $dimensionVal = json_decode($request->dimension_values, true);
        if (!is_array($dimensionVal) || empty($dimensionVal)) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter valid dimension values.',
            ], 422);
        }

        $result = getDxfFileForRealtimeUpping($product, $dimensionVal);

        if (($result['status'] ?? '') !== 'success' || empty($result['url'])) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Could not generate DXF for these dimensions.',
                'dct_error' => $result['dct_error'] ?? null,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'DXF generated successfully.',
            'dxf_url' => $result['url'],
            'dieline_id' => $result['dieline_id'] ?? null,
        ]);
    }

    public function searchCads(Request $request)
    {
        $cadNo = trim((string) $request->input('cad_no', ''));
        $dimensionInput = trim((string) $request->input('dimension', ''));
        $productId = $request->input('product_id');

        if (!$productId) {
            return response()->json([
                'success' => true,
                'suggestions' => [],
                'message' => 'Product is required for CAD search.',
            ]);
        }

        $listAll = $request->boolean('list_all') || ($cadNo === '' && $dimensionInput === '');

        $query = Pdf::query()
            ->where('product_type', self::FOLDING_CARTON_TYPE)
            ->where(function ($builder) {
                $builder->whereNotNull('dxf_file1')
                    ->orWhereNotNull('dxf_file2')
                    ->orWhereNotNull('dxf_file3');
            });

        if ($productId) {
            $query->where('product', (int) $productId);
        }

        $dimensionKey = $dimensionInput !== '' ? $this->normalizeDimensionKey($dimensionInput) : null;
        $suggestions = [];

        $cads = $query->orderBy('cad_no')->get(['id', 'cad_no', 'name', 'product', 'dimension', 'dxf_file1', 'dxf_file2', 'dxf_file3']);

        foreach ($cads as $cad) {
            $parsedDimension = $this->parsePdfDimension($cad->dimension);
            $matchesCadNo = $cadNo !== '' && stripos((string) $cad->cad_no, $cadNo) !== false;
            $matchesDimension = $dimensionKey !== null && $parsedDimension['key'] === $dimensionKey;

            if (!$listAll && !$matchesCadNo && !$matchesDimension) {
                continue;
            }

            $dxfUrl = $cad->dxf_file1 ?: ($cad->dxf_file2 ?: $cad->dxf_file3);
            if (!$dxfUrl) {
                continue;
            }

            $suggestions[] = [
                'id' => $cad->id,
                'cad_no' => $cad->cad_no,
                'name' => $cad->name,
                'product_id' => (int) $cad->product,
                'dimension' => $parsedDimension['display'],
                'dimension_entered' => $dimensionInput ?: null,
                'dimension_corrected' => ($dimensionInput !== '' && strcasecmp($dimensionInput, $parsedDimension['display']) !== 0)
                    ? $parsedDimension['display']
                    : null,
                'dxf_url' => $dxfUrl,
                'label' => 'CAD# ' . $cad->cad_no . ' - ' . ($cad->name ?: 'Unnamed') . ' (' . $parsedDimension['display'] . ')',
            ];
        }

        usort($suggestions, function ($a, $b) use ($cadNo) {
            if ($cadNo !== '') {
                $aExact = strcasecmp((string) $a['cad_no'], $cadNo) === 0;
                $bExact = strcasecmp((string) $b['cad_no'], $cadNo) === 0;
                if ($aExact !== $bExact) {
                    return $aExact ? -1 : 1;
                }
            }

            return strcmp((string) $a['cad_no'], (string) $b['cad_no']);
        });

        return response()->json([
            'success' => true,
            'suggestions' => $listAll ? $suggestions : array_slice($suggestions, 0, 15),
        ]);
    }

    public function store(Request $request)
    {

        $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'no_of_design' => 'required|integer|min:1',
            'upping_source' => 'nullable|string|in:dct,imp',
            'dxf_file' => 'nullable|string',
            'dxf_source' => 'nullable|string|in:cad_search,upload,new_dimension',
            'pdf_id' => 'nullable|integer',
            'cad_no' => 'nullable|string',
            'dimension' => 'nullable|string',
            'dimension_values' => 'nullable',
            'finishing_ids' => 'nullable',
            'board_id' => 'nullable|integer',
            'pantone_colors' => 'nullable|integer|min:0|max:12',
        ]);

        $product = UsCustomerOrderImg::where('id', $request->product_id)
            ->where('type', self::FOLDING_CARTON_TYPE)
            ->where('status', 1)
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid folding carton product.',
            ], 422);
        }

        $dxf_file = trim((string) $request->dxf_file);
        $dxf_source = $request->input('dxf_source', 'upload');
        $diecutDielineId = $request->input('dieline_id') ?: $request->input('diecuttemplate_dieline_id');
        $diecutDielineId = $diecutDielineId ? (string) $diecutDielineId : null;
        $dimensionVal = $this->parseDimensionValues($request->input('dimension_values'));
        $uppingSource = $request->input('upping_source', 'imp') === 'dct' ? 'dct' : 'imp';
        $qty = (int) $request->quantity;
        $noOfDesign = max(1, (int) $request->input('no_of_design', 1));
        $qtyPerDesign = (int) floor($qty / $noOfDesign);
        if ($qtyPerDesign < 1) {
            $qtyPerDesign = $qty;
            $noOfDesign = 1;
        }
        $cachePayload = $this->dimensionCachePayload((int) $product->id, $dimensionVal, '', $uppingSource, $noOfDesign);
        $payloadHash = $this->uppingCacheHash($cachePayload);
        $dimensionCache = $this->findUppingCache($payloadHash);
        $cachedNesting = $dimensionCache ? json_decode((string) $dimensionCache->response, true) : null;
        $cachedNesting = is_array($cachedNesting) ? $cachedNesting : null;
        $usedCachedNesting = false;
        $dielineAreaCm2 = (float) ($cachedNesting['dieline_area_cm2'] ?? 0);

        if ($cachedNesting) {
            if (!$diecutDielineId && !empty($cachedNesting['dieline_id'])) {
                $diecutDielineId = (string) $cachedNesting['dieline_id'];
            }
            if ($dxf_file === '' && !empty($cachedNesting['dxf_file'])) {
                $dxf_file = (string) $cachedNesting['dxf_file'];
                $dxf_source = 'new_dimension';
            }
        }

        if ($dxf_file === '') {
            if ($dimensionVal) {
                if (!$product->dieline_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This product has no dieline template. Use CAD search or upload a DXF.',
                    ], 422);
                }

                $result = getDxfFileForRealtimeUpping($product, $dimensionVal);
                if (($result['status'] ?? '') !== 'success' || empty($result['url'])) {
                    return response()->json([
                        'success' => false,
                        'message' => $result['message'] ?? 'Failed to generate DXF from dimensions.',
                        'dct_error' => $result['dct_error'] ?? null,
                    ], 422);
                }

                $dxf_file = $result['url'];
                $dxf_source = 'new_dimension';
                $diecutDielineId = $result['dieline_id'] ?? $diecutDielineId;
                $dielineAreaCm2 = (float) ($result['dieline_area_cm2'] ?? $dielineAreaCm2);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide a DXF: select an existing CAD, enter new dimensions, or upload a file.',
                ], 422);
            }
        }

        if ($request->pdf_id) {
            $dxf_source = 'cad_search';
        }

        if (!$diecutDielineId && $product->dieline_id && $dimensionVal && $dxf_file === '') {
            $result = getDxfFileForRealtimeUpping($product, $dimensionVal);
            if (($result['status'] ?? '') === 'success') {
                $diecutDielineId = $result['dieline_id'] ?? null;
                $dielineAreaCm2 = (float) ($result['dieline_area_cm2'] ?? $dielineAreaCm2);
                if ($dxf_file === '' && !empty($result['url'])) {
                    $dxf_file = $result['url'];
                }
            }
        }

        $cachePayload = $this->dimensionCachePayload((int) $product->id, $dimensionVal, $dxf_file, $uppingSource, $noOfDesign);
        $payloadHash = $this->uppingCacheHash($cachePayload);
        $dimensionCache = $this->findUppingCache($payloadHash);
        $cachedNesting = $dimensionCache ? json_decode((string) $dimensionCache->response, true) : $cachedNesting;
        $cachedNesting = is_array($cachedNesting) ? $cachedNesting : null;
        if ($dielineAreaCm2 <= 0 && is_array($cachedNesting)) {
            $dielineAreaCm2 = (float) ($cachedNesting['dieline_area_cm2'] ?? 0);
        }

        if ($dimensionVal && $product->dieline_id) {
            $areaResult = getDxfFileForRealtimeUpping($product, $dimensionVal, true);
            $freshArea = (float) ($areaResult['dieline_area_cm2'] ?? 0);
            if ($freshArea > 0) {
                $dielineAreaCm2 = $freshArea;
                if ($dimensionCache && is_array($cachedNesting)) {
                    $cachedNesting['dieline_area_cm2'] = $dielineAreaCm2;
                    $dimensionCache->response = json_encode($cachedNesting);
                    $dimensionCache->save();
                }
            }
        }

        $no_of_ups = 0;
        $finishIds = $this->parseIntegerList($request->input('finishing_ids', []));
        if (empty($finishIds)) {
            $finishIds = [\App\Constants\FoldingFinishingIds::CMYK4_0, \App\Constants\FoldingFinishingIds::DIE_CUTTING];
        }
        $pantoneColors = (int) $request->input('pantone_colors', 1);
        $boardId = $request->input('board_id') ? (int) $request->input('board_id') : null;

        $pricingService = app(RealTimeUppingPricingService::class);
        $weightContext = [
            'product_id' => (int) $product->id,
            'dimension_values' => $dimensionVal ?: [],
            'dimension_names' => is_array(json_decode((string) $product->dimension_name, true))
                ? json_decode((string) $product->dimension_name, true)
                : ['L', 'W', 'H'],
            'dct_candidate' => $this->loadDctCandidateForWeight(
                (int) $product->id,
                $dimensionVal,
                $noOfDesign,
                is_array($cachedNesting) ? $cachedNesting : null
            ),
            'dieline_area_cm2' => $dielineAreaCm2,
        ];
        $frontColors = $pricingService->buildFrontColors($finishIds, $pantoneColors);

        $pricing = null;
        $dctNesting = null;
        $xmlContent = null;
        $response = null;
        $curlError = '';
        $httpCode = 0;
        $apiData = [];
        $imagePaths = [];
        $imageUrls = [];
        $xmlPath = null;
        $xmlDetails = null;
        $apiSuccess = false;
        $skuPrefix = $this->uniqueSkuPrefix((int) $product->id, $dimensionVal);
        $allSkus = [];
        for ($i = 0; $i < $noOfDesign; $i++) {
            $allSkus[] = [
                'sku_name' => $skuPrefix . '_D' . ($i + 1),
                'qty' => $qtyPerDesign,
            ];
        }

        if ($uppingSource === 'dct') {
            if (!$diecutDielineId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Die Cut Templates upping needs New Dimensions on a product with a dieline template.',
                ], 422);
            }

            $plates = $pricingService->countPlates($finishIds, $pantoneColors);
            $nestingService = app(DiecuttemplatesNestingService::class);
            $dctCached = $cachedNesting['dct'] ?? $cachedNesting;
            if (!empty($dctCached['candidate']['template_id']) && !empty($dctCached['nesting'])) {
                $dctNesting = $nestingService->assembleFromCache(
                    array_merge($cachedNesting ?: [], $dctCached),
                    $qty,
                    $noOfDesign,
                    $allSkus,
                    $plates
                );
                $usedCachedNesting = !empty($dctNesting['success']);
            }
            if (!$usedCachedNesting) {
                $dctNesting = $nestingService->nestBestLayout(
                    $diecutDielineId,
                    $qty,
                    $noOfDesign,
                    $allSkus,
                    $plates
                );
            }
            if (empty($dctNesting['success']) || empty($dctNesting['xml_details']['layouts'])) {
                return response()->json([
                    'success' => false,
                    'message' => $dctNesting['message'] ?? 'Could not get ups from Die Cut Templates.',
                    'dct_nesting' => $dctNesting,
                    'upping_source' => $uppingSource,
                ], 422);
            }

            $no_of_ups = max(1, (int) ($dctNesting['ups'] ?? 0));
            $dctPreview = array_values(array_filter([$dctNesting['preview_url'] ?? $dctNesting['download_url'] ?? null]));
            if (!$usedCachedNesting) {
                $dctPreview = $this->uploadLayoutImagesToFirebase($dctPreview, (int) $product->id);
            }
            if (!empty($dctPreview[0])) {
                $dctNesting['preview_url'] = $dctPreview[0];
                $dctNesting['download_url'] = $dctPreview[0];
            }
            $imageUrls = $dctPreview;
            $imagePaths = $dctPreview;
            $weightContext['dct_candidate'] = [
                'template_id' => $dctNesting['template_id'] ?? null,
                'num_x' => $dctNesting['num_x'] ?? 1,
                'num_y' => $dctNesting['num_y'] ?? 1,
                'ups' => $dctNesting['ups'] ?? 1,
                'efficiency' => $dctNesting['efficiency'] ?? 0,
                'sheet_width' => $dctNesting['sheet']['width'] ?? null,
                'sheet_height' => $dctNesting['sheet']['height'] ?? null,
            ];
            $pricing = $pricingService->calculate(
                $dctNesting['xml_details'],
                $finishIds,
                $qty,
                $boardId,
                $pantoneColors,
                $dctPreview,
                $weightContext
            );
            if (!empty($pricing['success'])) {
                $pricing['imp_source'] = 'diecuttemplates';
                $pricing['imp_sheet'] = $dctNesting['sheet']['label'] ?? 'PK SM102 1030 x 720 mm';
                $pricing['imp_ups'] = $no_of_ups;
                $pricing['no_of_design'] = $noOfDesign;
            }
            $dctNesting['pricing'] = $pricing;
            $apiSuccess = !empty($pricing['success']);
            if ($apiSuccess && $payloadHash && !$usedCachedNesting) {
                $this->saveDimensionNestingCache($payloadHash, $cachePayload, (int) $product->id, [
                    'source' => 'dct',
                    'dieline_id' => $diecutDielineId,
                    'dxf_file' => $dxf_file,
                    'dieline_area_cm2' => $dielineAreaCm2,
                    'candidate' => [
                        'template_id' => $dctNesting['template_id'] ?? null,
                        'num_x' => $dctNesting['num_x'] ?? 1,
                        'num_y' => $dctNesting['num_y'] ?? 1,
                        'ups' => $dctNesting['ups'] ?? 1,
                        'efficiency' => $dctNesting['efficiency'] ?? 0,
                        'preview_url' => $dctNesting['preview_url'] ?? null,
                        'sheet_label' => $dctNesting['sheet']['label'] ?? null,
                        'sheet_width' => $dctNesting['sheet']['width'] ?? null,
                        'sheet_height' => $dctNesting['sheet']['height'] ?? null,
                    ],
                    'nesting' => [
                        'url' => $dctNesting['preview_url'] ?? $dctNesting['download_url'] ?? null,
                        'sum_of_line_lengths' => $this->lineLengthsForCache($dctNesting),
                    ],
                    'ranked' => $dctNesting['candidates'] ?? [],
                ], 'dct');
            }
        } else {
            $impCached = is_array($cachedNesting['imp'] ?? null) ? $cachedNesting['imp'] : $cachedNesting;
            $canUseImpCache = is_array($impCached)
                && !empty($impCached['xml_details']['layouts'])
                && (int) ($impCached['no_of_design'] ?? 0) === $noOfDesign;

            if ($canUseImpCache) {
                if (empty($weightContext['dct_candidate']) && !empty($impCached['dct_candidate'])) {
                    $weightContext['dct_candidate'] = $impCached['dct_candidate'];
                }
                $xmlDetails = $this->applyQuantityToImpLayouts($impCached['xml_details'], $qty, $allSkus);
                $imageUrls = $impCached['image_urls'] ?? [];
                $imagePaths = $impCached['image_paths'] ?? $imageUrls;
                $no_of_ups = max(1, (int) ($xmlDetails['layouts'][0]['total_ups'] ?? ($impCached['no_of_ups'] ?? 1)));
                $usedCachedNesting = true;
                $apiSuccess = true;
                $httpCode = 200;
            } else {
                $useAutoDxfLayers = $dxf_source === 'new_dimension';
                $blisterMode = (int) $product->id === 47 && $noOfDesign >= 2;
                $xmlContent = $this->createXmlFile($dxf_file, $allSkus, $frontColors, $useAutoDxfLayers, [
                    'blister' => $blisterMode,
                    'die_w' => isset($dimensionVal[0]) ? (float) $dimensionVal[0] : 0.0,
                    'die_h' => isset($dimensionVal[1]) ? (float) $dimensionVal[1] : 0.0,
                ]);
                $serverIp = check_ip();
                $url = $serverIp . '/real_time_upping/api/process_xml.php';
                $payload = json_encode(['xml' => $xmlContent]);

                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 120);
                $response = curl_exec($ch);
                $curlError = curl_error($ch);
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                $decoded = is_string($response) ? json_decode($response, true) : null;
                $apiData = is_array($decoded) ? $decoded : [];
                $imagePaths = $apiData['image_paths'] ?? [];
                $imageUrls = $this->mapImagePathsToUrls(is_array($imagePaths) ? $imagePaths : []);
                $imageUrls = $this->uploadLayoutImagesToFirebase($imageUrls, (int) $product->id);
                $apiSuccess = $response !== false && $httpCode >= 200 && $httpCode < 300 && ($apiData['success'] ?? true);

                $xmlPath = is_array($apiData['xml_paths'] ?? null) ? ($apiData['xml_paths'][0] ?? null) : null;
                $xmlDetails = $xmlPath ? $this->fetchAndParsePlanXml($xmlPath) : null;
            }

            if ($apiSuccess && is_array($xmlDetails) && !empty($xmlDetails['layouts'])) {
                $pricing = $pricingService->calculate($xmlDetails, $finishIds, $qty, $boardId, $pantoneColors, $imageUrls, $weightContext);
                if (!empty($pricing['success'])) {
                    $pricing['imp_source'] = 'imp';
                }
                $no_of_ups = max(1, (int) ($xmlDetails['layouts'][0]['total_ups'] ?? 1));
            }

            if ($no_of_ups < 1) {
                $no_of_ups = 1;
            }

            if (!empty($pricing['success']) && $payloadHash && !$usedCachedNesting && is_array($xmlDetails)) {
                $this->saveDimensionNestingCache($payloadHash, $cachePayload, (int) $product->id, [
                    'source' => 'imp',
                    'dieline_id' => $diecutDielineId,
                    'dxf_file' => $dxf_file,
                    'no_of_design' => $noOfDesign,
                    'no_of_ups' => $no_of_ups,
                    'dieline_area_cm2' => $dielineAreaCm2,
                    'dct_candidate' => $weightContext['dct_candidate'] ?? null,
                    'xml_details' => $xmlDetails,
                    'image_urls' => $imageUrls,
                    'image_paths' => $imagePaths,
                ], 'imp');
            }
        }

        $overallSuccess = $apiSuccess && !empty($pricing['success']);

        $record = RealTimeUpping::create([
            'user_id' => Auth::id(),
            'product_id' => $request->product_id,
            'pdf_id' => $request->pdf_id,
            'cad_no' => $request->cad_no,
            'dimension' => $request->dimension,
            'dxf_file' => $dxf_file,
            'dxf_source' => $dxf_source,
            'quantity' => $qty,
            'no_of_ups' => $no_of_ups,
            'api_success' => $overallSuccess,
            'http_code' => $httpCode,
            'api_product_id' => $apiData['product_id'] ?? null,
            'api_response' => $response,
            'image_paths' => json_encode($imagePaths),
            'image_urls' => json_encode($imageUrls),
            'xml_content' => $xmlContent,
            'xml_output_content' => $xmlPath,
        ]);

        $responseBody = [
            'success' => $overallSuccess,
            'message' => $overallSuccess
                ? ($uppingSource === 'dct'
                    ? 'Die Cut Templates upping processed successfully.'
                    : 'IMP upping processed successfully.')
                : ($curlError ?: 'Upping request failed.'),
            'upping_source' => $uppingSource,
            'http_code' => $httpCode,
            'record_id' => $record->id,
            'data' => $apiData ?: $response,
            'image_paths' => $imagePaths,
            'image_urls' => $imageUrls,
            'xml_details' => $xmlDetails,
            'pricing' => $pricing,
            'dct_nesting' => $dctNesting,
            'no_of_ups' => $no_of_ups,
            'no_of_design' => $noOfDesign,
            'raw_response' => $response,
            'cached' => $usedCachedNesting,
            'request' => [
                'quantity' => $qty,
                'no_of_design' => $noOfDesign,
                'no_of_ups' => $no_of_ups,
                'skus' => $allSkus,
                'finishing_ids' => $finishIds,
                'board_id' => $boardId,
                'front_colors' => $frontColors,
            ],
        ];

        return response()->json($responseBody, $overallSuccess ? 200 : 422);
    }

    private function findUppingCache(string $payloadHash): ?RealTimeUppingCache
    {
        if (!Schema::hasTable('real_time_upping_caches')) {
            return null;
        }
        return RealTimeUppingCache::where('payload_hash', $payloadHash)->first();
    }

    private function saveDimensionNestingCache(string $payloadHash, array $cachePayload, int $productId, array $partial, string $source): void
    {
        if (!Schema::hasTable('real_time_upping_caches')) {
            return;
        }
        RealTimeUppingCache::updateOrCreate(
            ['payload_hash' => $payloadHash],
            [
                'upping_source' => $source,
                'product_id' => $productId,
                'payload' => json_encode($cachePayload),
                'response' => json_encode($partial),
            ]
        );
    }

    private function applyQuantityToImpLayouts(array $xmlDetails, int $qty, array $skus): array
    {
        $layouts = $xmlDetails['layouts'] ?? [];
        foreach ($layouts as $index => $layout) {
            $ups = max(1, (int) ($layout['total_ups'] ?? 1));
            $placed = is_array($layout['placed_objects'] ?? null) ? $layout['placed_objects'] : [];
            $maxCopies = 1;
            if ($placed) {
                $designCount = max(1, count($placed));
                $base = (int) floor($ups / $designCount);
                $remainder = $ups % $designCount;
                foreach ($placed as $skuIndex => $object) {
                    $designUps = max(1, $base + ($skuIndex < $remainder ? 1 : 0));
                    $designQty = max(1, (int) ($skus[$skuIndex]['qty'] ?? $qty));
                    $maxCopies = max($maxCopies, (int) ceil($designQty / $designUps));
                    $layouts[$index]['placed_objects'][$skuIndex]['ups'] = $designUps;
                    $layouts[$index]['placed_objects'][$skuIndex]['required_copies'] = (string) $designQty;
                    $layouts[$index]['placed_objects'][$skuIndex]['produced_copies'] = (string) ($maxCopies * $designUps);
                }
            } else {
                $maxCopies = (int) ceil($qty / $ups);
            }
            $layouts[$index]['copies'] = (string) $maxCopies;
            $layouts[$index]['running_sheets'] = $maxCopies;
        }
        $xmlDetails['layouts'] = $layouts;
        return $xmlDetails;
    }

    private function dimensionCachePayload(int $productId, ?array $dimensionVal, string $dxfFile = '', string $uppingSource = 'imp', int $noOfDesign = 1): array
    {
        $payload = [
            'product_id' => $productId,
            'upping_source' => $uppingSource,
            'no_of_design' => max(1, $noOfDesign),
            'dimension_values' => array_values($dimensionVal ?: []),
        ];
        if (!$dimensionVal && $dxfFile !== '') {
            $payload['dxf_file'] = $dxfFile;
        }
        return $payload;
    }

    private function lineLengthsForCache(array $dctNesting): array
    {
        $layout = $dctNesting['xml_details']['layouts'][0] ?? $dctNesting['layout'] ?? [];
        $rows = [];
        foreach (['Cut' => 'cutting_length', 'Crease' => 'creasing_length', 'Perforation' => 'perforation_length'] as $name => $key) {
            $rows[] = [
                'name' => $name,
                'value' => (float) ($layout[$key] ?? 0),
            ];
        }
        return $rows;
    }

    private function uppingCacheHash(array $payload): string
    {
        return hash('sha256', json_encode($payload));
    }

    /**
     * Shipment weight for a generated DXF uses the Die Cut Templates nest
     * (sheet × efficiency ÷ ups), not IMP's combined 1-up bounding box.
     */
    private function loadDctCandidateForWeight(int $productId, ?array $dimensionVal, int $noOfDesign, ?array $currentCache): ?array
    {
        $fromCurrent = $currentCache['candidate'] ?? ($currentCache['dct']['candidate'] ?? null);
        if (is_array($fromCurrent) && !empty($fromCurrent['sheet_width'])) {
            return $fromCurrent;
        }

        $dctHash = $this->uppingCacheHash(
            $this->dimensionCachePayload($productId, $dimensionVal, '', 'dct', $noOfDesign)
        );
        $row = $this->findUppingCache($dctHash);
        if (!$row) {
            return is_array($fromCurrent) ? $fromCurrent : null;
        }
        $decoded = json_decode((string) $row->response, true);
        $candidate = is_array($decoded) ? ($decoded['candidate'] ?? ($decoded['dct']['candidate'] ?? null)) : null;

        return is_array($candidate) ? $candidate : (is_array($fromCurrent) ? $fromCurrent : null);
    }

    private function uniqueSkuPrefix(int $productId, ?array $dimensionVal): string
    {
        $dims = array_map(function ($value) {
            return preg_replace('/[^0-9A-Za-z.]+/', '', (string) $value);
        }, array_values($dimensionVal ?: []));
        $dimPart = $dims ? implode('x', $dims) : 'nodim';

        return 'P' . $productId . '_' . $dimPart;
    }

    private function uploadLayoutImagesToFirebase(array $urls, int $productId): array
    {
        $uploaded = [];
        $firebase = null;
        foreach ($urls as $url) {
            $url = trim((string) $url);
            if ($url === '') {
                continue;
            }
            if (stripos($url, 'firebasestorage.googleapis.com') !== false) {
                $uploaded[] = $url;
                continue;
            }
            try {
                $firebase = $firebase ?: new FirebaseStorageService();
                $path = parse_url($url, PHP_URL_PATH) ?: '';
                $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
                if (!in_array($ext, ['svg', 'png', 'jpg', 'jpeg', 'pdf', 'webp'], true)) {
                    $ext = (stripos($url, 'svg') !== false) ? 'svg' : ((stripos($url, 'pdf') !== false) ? 'pdf' : 'png');
                }
                $firebasePath = 'real-time-uppings/layouts/' . $productId . '/' . uniqid('layout_', true) . '.' . $ext;
                $uploaded[] = $firebase->uploadFromUrl($url, $firebasePath);
            } catch (\Throwable $e) {
                report($e);
                $uploaded[] = $url;
            }
        }

        return $uploaded;
    }

    private function parseDimensionValues($raw): ?array
    {
        if (is_array($raw)) {
            $values = array_values(array_filter($raw, function ($value) {
                return $value !== null && $value !== '';
            }));
            return $values ?: null;
        }

        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        $values = array_values(array_filter($decoded, function ($value) {
            return $value !== null && $value !== '';
        }));

        return $values ?: null;
    }

    private function parseIntegerList($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $raw);
        }

        return array_values(array_filter(array_map('intval', (array) $raw)));
    }

    private function mapXmlPathToUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $normalized = str_replace('\\', '/', $path);
        $base = rtrim((string) check_ip(), '/');

        if (preg_match('#/htdocs/(.+)$#i', $normalized, $matches)) {
            return $base . '/' . $matches[1];
        }

        if (preg_match('#(real_time_upping/.+)$#i', $normalized, $matches)) {
            return $base . '/' . $matches[1];
        }

        return null;
    }

    private function fetchAndParsePlanXml(?string $xmlPath): ?array
    {
        $url = $this->mapXmlPathToUrl($xmlPath);
        if (!$url) {
            return null;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $xmlBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($xmlBody === false || $httpCode < 200 || $httpCode >= 300 || trim((string) $xmlBody) === '') {
            return [
                'xml_url' => $url,
                'error' => 'Could not fetch plan XML.',
                'layouts' => [],
            ];
        }

        $parsed = $this->parsePlanXml((string) $xmlBody);
        $parsed['xml_url'] = $url;

        return $parsed;
    }

    private function parsePlanXml(string $xmlBody): array
    {
        $xmlBody = preg_replace('/^\xEF\xBB\xBF/', '', $xmlBody);
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlBody);

        if ($xml === false) {
            return [
                'error' => 'Invalid plan XML.',
                'layouts' => [],
            ];
        }

        $planAttrs = $xml->attributes();
        $costSummary = $xml->CostSummary ?? null;
        $costAttrs = $costSummary ? $costSummary->attributes() : null;

        $operations = [];
        if ($costSummary && isset($costSummary->OperationSum)) {
            foreach ($costSummary->OperationSum as $op) {
                $opAttrs = $op->attributes();
                $operations[] = [
                    'name' => (string) ($opAttrs['Name'] ?? ''),
                    'cost' => (string) ($opAttrs['Cost'] ?? ''),
                ];
            }
        }

        $layouts = [];
        if (isset($xml->Layouts->Layout)) {
            foreach ($xml->Layouts->Layout as $layoutNode) {
                $attrs = $layoutNode->attributes();
                $placedObjects = [];
                $totalUps = 0;

                if (isset($layoutNode->PlacedObject)) {
                    foreach ($layoutNode->PlacedObject as $object) {
                        $objAttrs = $object->attributes();
                        $ups = (int) ((string) ($objAttrs['Ups'] ?? 0));
                        $totalUps += $ups;
                        $componentName = (string) ($objAttrs['ComponentName'] ?? '');
                        $orderNo = (string) ($objAttrs['OrderNo'] ?? '');
                        if ($orderNo === '' && strpos($componentName, '_') !== false) {
                            $orderNo = explode('_', $componentName)[0];
                        }
                        $placedObjects[] = [
                            'component_name' => $componentName,
                            'order_no' => $orderNo,
                            'ups' => $ups,
                            'area_usage' => (string) ($objAttrs['AreaUsage'] ?? ''),
                            'required_copies' => (string) ($objAttrs['RequiredCopies'] ?? ''),
                            'produced_copies' => (string) ($objAttrs['ProducedCopies'] ?? ''),
                            'width' => (string) ($objAttrs['Width'] ?? ''),
                            'height' => (string) ($objAttrs['Height'] ?? ''),
                        ];
                    }
                }

                $layoutOps = [];
                if (isset($layoutNode->Operations->Operation)) {
                    foreach ($layoutNode->Operations->Operation as $op) {
                        $opAttrs = $op->attributes();
                        $layoutOps[] = [
                            'name' => (string) ($opAttrs['Name'] ?? ''),
                            'machine' => (string) ($opAttrs['Machine'] ?? ''),
                            'cost' => (string) ($opAttrs['Cost'] ?? ''),
                        ];
                    }
                }

                $cutSheet = trim((string) ($attrs['CutSheetSize'] ?? ''));
                $cutSheetParts = preg_split('/\s+/', $cutSheet) ?: [];

                $layouts[] = [
                    'index' => (string) ($attrs['Index'] ?? ''),
                    'cut_sheet_size' => $cutSheet,
                    'cut_sheet_width' => $cutSheetParts[0] ?? '',
                    'cut_sheet_height' => $cutSheetParts[1] ?? '',
                    'mill_sheet_size' => (string) ($attrs['MillSheetSize'] ?? ''),
                    'copies' => (string) ($attrs['Copies'] ?? ''),
                    'wastage_copies' => (string) ($attrs['WastageCopies'] ?? ''),
                    'sheet_usage' => (string) ($attrs['SheetUsage'] ?? ''),
                    'workstyle' => (string) ($attrs['Workstyle'] ?? ''),
                    'press_name' => (string) ($attrs['PressName'] ?? ''),
                    'grade' => (string) ($attrs['Grade'] ?? ''),
                    'weight' => (string) ($attrs['Weight'] ?? ''),
                    'gripper_margin' => (string) ($attrs['GripperMargin'] ?? ''),
                    'cutting_length' => (string) ($attrs['CuttingLength'] ?? ''),
                    'creasing_length' => (string) ($attrs['CreasingLength'] ?? ''),
                    'perforation_length' => (string) ($attrs['PerforationLength'] ?? ''),
                    'total_stations' => (string) ($attrs['TotalStationsCount'] ?? ''),
                    'cost' => (string) ($attrs['Cost'] ?? ''),
                    'total_ups' => $totalUps,
                    'placed_objects' => $placedObjects,
                    'operations' => $layoutOps,
                ];
            }
        }

        return [
            'plan_name' => (string) ($planAttrs['Name'] ?? ''),
            'total_cost' => (string) ($planAttrs['TotalCost'] ?? ($costAttrs['TotalCost'] ?? '')),
            'material_cost' => (string) ($costAttrs['MaterialCost'] ?? ''),
            'operations' => $operations,
            'layouts' => $layouts,
            'layout_count' => count($layouts),
        ];
    }

    private function normalizeDimensionKey(string $input): string
    {
        $parts = preg_split('/[xX×,\s]+/', strtolower(trim($input)));
        $numbers = [];

        foreach ($parts as $part) {
            if ($part === '' || !is_numeric($part)) {
                continue;
            }
            $numbers[] = (float) $part;
        }

        sort($numbers, SORT_NUMERIC);

        return implode('x', array_map(function ($number) {
            return rtrim(rtrim(number_format($number, 4, '.', ''), '0'), '.');
        }, $numbers));
    }

    private function parsePdfDimension($dimension): array
    {
        $parts = [];

        if (is_string($dimension)) {
            $decoded = json_decode($dimension, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $parts = $decoded;
            } else {
                $parts = preg_split('/[xX×,\s]+/', $dimension);
            }
        } elseif (is_array($dimension)) {
            $parts = $dimension;
        }

        $numbers = [];
        foreach ($parts as $part) {
            if ($part === '' || $part === null || !is_numeric($part)) {
                continue;
            }
            $numbers[] = (float) $part;
        }

        sort($numbers, SORT_NUMERIC);

        $displayParts = array_map(function ($number) {
            return rtrim(rtrim(number_format($number, 4, '.', ''), '0'), '.');
        }, $numbers);

        return [
            'parts' => $numbers,
            'display' => implode('x', $displayParts),
            'key' => implode('x', $displayParts),
        ];
    }

    private function mapImagePathsToUrls(array $imagePaths): array
    {
        $base = rtrim((string) check_ip(), '/');
        $urls = [];
        $additionalProxyBase = 'https://erp.print247.us/image-proxy?url=';

        foreach ($imagePaths as $path) {
            if (!is_string($path) || $path === '') {
                continue;
            }

            $normalized = str_replace('\\', '/', $path);

            if (preg_match('#/htdocs/(.+)$#i', $normalized, $matches)) {
                $urls[] = $base . '/' . $matches[1];
                continue;
            }

            if (preg_match('#(real_time_upping/.+)$#i', $normalized, $matches)) {
                $urls[] = $base . '/' . $matches[1];
            }
        }

        return array_map(function ($url) use ($additionalProxyBase) {
            return $additionalProxyBase . urlencode($url);
        }, $urls);
    }

    public function createXmlFile($dxf, $allSkus, $frontColors = 'CMYK ', $useAutoDxfLayers = false, array $options = [])
    {
        $blister = !empty($options['blister']);
        $xml_file_name = 'real_time_upping_' . time();
        $dom = new DOMDocument('1.0', 'utf-8');
        $product = $dom->createElement('Product');
        $product->setAttribute('Version', 1);
        $product->setAttribute('Copies', 0);
        $product->setAttribute('DueDate', date('m-d-Y'));
        $product->setAttribute('ID', $xml_file_name);
        $product->setAttribute('ProductType', 'Folding CARTON');
        $product->setAttribute('CustomerID', '11111111');
        $product->setAttribute('CustomerName', 'Test Product');

        foreach ($allSkus as $sku) {
            $unboundComponent = $this->unBoundComponent(
                $dom,
                $dxf,
                $sku['sku_name'],
                max(1, (int) $sku['qty']),
                $frontColors,
                $useAutoDxfLayers,
                $blister
            );
            $product->appendChild($unboundComponent);
        }

        $flow = $this->flow($dom, $options);
        $product->appendChild($flow);
        $dom->appendChild($product);

        return $dom->saveXML();
    }

    function flow($dom, array $options = [])
    {
        $blister = !empty($options['blister']);
        $dieW = (float) ($options['die_w'] ?? 0);
        $dieH = (float) ($options['die_h'] ?? 0);

        $flow = $dom->createElement('Flow');
        $flow->setAttribute('Name', 'PK_Planning');
        $flow->setAttribute('InFolder', '');
        $flow->setAttribute('OutFolder', '');
        $flow->setAttribute('AutoStart', 'true');
        $flow->setAttribute('AllowAutoPurge', 'false');
        $flow->setAttribute('AutoStart', 'true');
        $pipe = $dom->createElement('Pipe');
        $importPPXMLAction = $dom->createElement('ImportPPXMLAction');
        $importPPXMLAction->setAttribute('RunEmbeddedFlow', 'false');
        $pipe->appendChild($importPPXMLAction);
        $addComponentsToPlanAction = $dom->createElement('AddComponentsToPlanAction');
        $addComponentsToPlanAction->setAttribute('PlanNameTemplate', 'Plan {id}');
        $addComponentsToPlanAction->setAttribute('MustCreatePlan', 'true');
        $addComponentsToPlanAction->setAttribute('AddAllComponents', 'true');
        $pipe->appendChild($addComponentsToPlanAction);

        $autoPlanJobsAction = $dom->createElement('AutoPlanJobsAction');
        $autoPlanJobsAction->setAttribute('DoAllPlans', 'true');
        $autoPlanJobsAction->setAttribute('PlanAllJobs', 'true');
        $autoPlanJobsAction->setAttribute('FailIfSomeJobsAreNotPlaced', $blister ? 'false' : 'true');
        $autoPlanJobsAction->setAttribute('PushAndPop', 'true');
        $autoPlanJobsAction->setAttribute('PushAndPopTimeOut', $blister ? '90' : '20');
        // Flow PDF: AutoChooseAlgo default true ignores Algo — must be false for Grid.
        $autoPlanJobsAction->setAttribute('AutoChooseAlgo', $blister ? 'false' : 'true');
        // Step1 prove OnlyOneUp (1x2). Grid Rows=2 for 2x2 once sheets are honored.
        $autoPlanJobsAction->setAttribute('Algo', $blister ? 'Rectangular' : 'Irregular');

        $autoSettings = $dom->createElement('AutoSettings');
        $autoSettings->setAttribute('AddMarks', 'true');
        $autoSettings->setAttribute('AllowMultipassPrinting', 'true');
        $autoSettings->setAttribute('AllowPreTrimmingToFit', $blister ? 'false' : 'true');
        $autoSettings->setAttribute('ApplyStandardsAutomatically', 'true');
        $autoSettings->setAttribute('BridgeGap', '4');
        $autoSettings->setAttribute('CommonlineWherePossible', $blister ? 'false' : 'true');
        $autoSettings->setAttribute('CreateNewCombinationsOfColorsAndCoatings', 'true');
        $autoSettings->setAttribute('EnsureLongGrain', 'false');
        $autoSettings->setAttribute('EnsureShortGrain', 'false');
        $autoSettings->setAttribute('GripperOverride', $blister ? '0' : '-1');
        $autoSettings->setAttribute('GroupGap', '0');
        $autoSettings->setAttribute('IsolateGroups', 'false');
        $autoSettings->setAttribute('OneGroupPerStrip', $blister ? 'true' : 'false');
        $autoSettings->setAttribute('IsolateGroups_AcrossLayouts', 'true');
        $autoSettings->setAttribute('Workstyles', $blister ? 'Simplex' : 'SheetWise,WorkTurn,WorkTumble,Simplex');
        $autoSettings->setAttribute('DoNotConsiderPressMargins', $blister ? 'true' : 'false');
        $autoSettings->setAttribute('IgnoreNoPrintMargins', $blister ? 'true' : 'false');
        $autoSettings->setAttribute('IgnoreNoPrintStripsOfPress', 'true');
        $autoSettings->setAttribute('DoNotConsiderDerivedSheetSizes', 'true');
        $autoSettings->setAttribute('EnsureInlineCoating', 'false');
        $autoSettings->setAttribute('OnlyVerticalStacking', 'false');
        $autoSettings->setAttribute('OnlyStandardInterlocking', 'false');
        $autoSettings->setAttribute('OnlyOneJobPerColumn', 'false');
        $autoSettings->setAttribute('OnlyOneJobPerDie', 'false');
        $autoSettings->setAttribute('NoJobOverruns', 'false');
        $autoSettings->setAttribute('AllowStepAndRepeatOfDie', 'false');
        $autoSettings->setAttribute('IgnoreGuillotineCost', 'false');
        $autoSettings->setAttribute('AutoTrimSheet', $blister ? 'true' : 'false');
        $autoSettings->setAttribute('AutoTrimmingMinLength', $blister ? '1' : '5');
        // Blister: false so Imp may use the exact <Sheet> we supply (true was packing full press).
        $autoSettings->setAttribute('DisableAnySheetSize', $blister ? 'false' : 'true');
        $autoSettings->setAttribute('IgnoreMill', 'true');
        $autoSettings->setAttribute('DockItemsToLeft', $blister ? 'true' : 'false');
        $autoSettings->setAttribute('DockItemsToRight', 'false');
        $autoSettings->setAttribute('EnsureStockSufficiency', 'false');
        $autoSettings->setAttribute('RetainHorizontalAlignmentFromComponent', 'false');
        $autoSettings->setAttribute('OffsetJobsToAlignOuterCutEdges', $blister ? 'true' : 'false');
        $autoSettings->setAttribute('IncludePureNesting', $blister ? 'false' : 'true');
        $autoSettings->setAttribute('ContinuousReel', 'false');
        $autoSettings->setAttribute('OnlyOneColumnPerJob', 'false');
        $autoSettings->setAttribute('DontSplitJobsBetweenZones', 'false');
        $autoSettings->setAttribute('GangingRigour', '4');

        $machines = $dom->createElement('Machines');
        $autoSettings->appendChild($machines);
        $presses = $dom->createElement('Presses');
        $machines->appendChild($presses);
        // Blister uses one component per SKU. Prefer ColorWing (cw-digital).
        $pressName = $options['press'] ?? ($blister ? 'cw-digital' : 'PK_SM102_29X41_5_color');
        $dieCut = $options['die_cutting'] ?? ($blister ? 'US Auto Die-Cutting' : 'PK_Auto_Die_Cutting');
        $dieMake = $options['die_making'] ?? ($blister ? 'US_Die_Making' : 'PK_Die_Making');
        $press = $dom->createElement('Press', $pressName);
        $presses->appendChild($press);
        $dieCutting = $dom->createElement('DieCutting');
        $machines->appendChild($dieCutting);
        $dieCutting->appendChild($dom->createElement('Mac', $dieCut));
        $dieMaking = $dom->createElement('DieMaking');
        $machines->appendChild($dieMaking);
        $dieMaking->appendChild($dom->createElement('Mac', $dieMake));

        $autoSettings->appendChild($dom->createElement('GridDefinitions'));

        if ($blister) {
            $gap = 4.0;
            $nestH = min($dieW, $dieH);
            $nestW = max($dieW, $dieH);
            if ($nestH <= 0) {
                $nestH = 105.0;
            }
            if ($nestW <= 0) {
                $nestW = 265.0;
            }
            // One Grid matrix only (2 along). Avoid 2×ERP height that tiled into 5 along.
            $sheetH = (int) ceil($nestH + $gap + 6.0);
            $sheetW = (int) ceil(($nestW + $gap) * 2.0);
            if ($sheetH >= $sheetW) {
                $sheetW = $sheetH + 1;
            }
            $rolls = $dom->createElement('Rolls');
            $sheets = $dom->createElement('Sheets');
            $sheet = $dom->createElement('Sheet');
            $sheet->setAttribute('Width', (string) $sheetW);
            $sheet->setAttribute('Height', (string) max(1, $sheetH));
            $sheet->setAttribute('IsVerticalGrain', 'false');
            $sheets->appendChild($sheet);
            $autoSettings->appendChild($rolls);
            $autoSettings->appendChild($sheets);
            $autoSettings->setAttribute('MaxCutoffOnWebPresses', (string) max(1, $sheetH));
        }

        $outputfolder = 'C:\\xampp\\htdocs\\dynamic_xml\\Output\\testing-query';

        $autoPlanJobsAction->appendChild($autoSettings);
        $pipe->appendChild($autoPlanJobsAction);
        $exportPNGAction = $dom->createElement('ExportPNGAction');
        $exportPNGAction->setAttribute('RootFolder', $outputfolder);
        $exportPNGAction->setAttribute('SubFolderExp', '<<Product.ID>>');
        $exportPNGAction->setAttribute('FileNameExp', '<<Product.ID>>_Form_<<Layout number>>');
        $pipe->appendChild($exportPNGAction);

        $exportPlanXMLAction = $dom->createElement('ExportPlanXMLAction');
        $exportPlanXMLAction->setAttribute('ForFirstPlan', 'true');
        $exportPlanXMLAction->setAttribute('ForPlanWithName', 'false');
        $exportPlanXMLAction->setAttribute('PlanNameExp', '');

        $outFileNameSettings = $dom->createElement('OutFileNameSettings');
        $outFileNameSettings->setAttribute('FileNameTemplate', '{id}');
        $outFileNameSettings->setAttribute('SpecialOutputFolder', $outputfolder);
        $outFileNameSettings->setAttribute('SaveToSpecialOutputFolder', 'true');
        $outFileNameSettings->setAttribute('CreateSubDirectory', 'true');

        $exportPlanXMLAction->appendChild($outFileNameSettings);
        $pipe->appendChild($exportPlanXMLAction);

        $flow->appendChild($pipe);

        return $flow;
    }

    public function unBoundComponent($dom, $dxf_file, $unboundComponentnumber, $qty, $frontColors = 'CMYK ', $useAutoDxfLayers = false, bool $blister = false)
    {
        $unboundComponent = $dom->createElement('UnboundComponent');
        $unboundComponent->setAttribute('FileID', 'TestOrderNo');
        $unboundComponent->setAttribute('Name', $unboundComponentnumber);
        $unboundComponent->setAttribute('DueDate', date('m-d-Y'));
        $unboundComponent->setAttribute('Columns', $blister ? '1' : '148');
        $unboundComponent->setAttribute('Rows', $blister ? '1' : '105');
        $unboundComponent->setAttribute('Bleed', '2 2 2 2');
        $unboundComponent->setAttribute('PageSequence', 1);
        $unboundComponent->setAttribute('Material', $blister ? 'US_DIGITAL, 300gsm' : 'PK - 18PT C1S, 300gsm');
        $unboundComponent->setAttribute('Copies', $qty);
        $unboundComponent->setAttribute('GrainDirection', '');
        $unboundComponent->setAttribute('FrontColors', $frontColors ?: 'CMYK ');
        $unboundComponent->setAttribute('Group', 'G1');
        $unboundComponent->setAttribute('DoNotGang', 'No');
        $importGeoFromDXF = $dom->createElement('ImportGeoFromDXF');
        $importGeoFromDXF->setAttribute('File', $dxf_file);
        $importGeoFromDXF->setAttribute('Unit', 'mm');
        if ($useAutoDxfLayers) {
            $importGeoFromDXF->setAttribute('Cut', '0_CO1');
            $importGeoFromDXF->setAttribute('Crease', '0_CO2');
            $importGeoFromDXF->setAttribute('Perforation', '0_CO3');
        } else {
            $importGeoFromDXF->setAttribute('Cut', 'Design_CO1');
            $importGeoFromDXF->setAttribute('Crease', 'Design_CO2');
            $importGeoFromDXF->setAttribute('Perforation', 'Design_CO3');
        }
        $importGeoFromDXF->setAttribute('ContentOutline', 'Design_CO0');
        $unboundComponent->appendChild($importGeoFromDXF);

        return $unboundComponent;
    }
}
