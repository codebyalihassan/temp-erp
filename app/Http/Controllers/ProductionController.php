<?php

namespace App\Http\Controllers;

use App\AdminSetting;
use App\DynamicQrCode;
use App\LogsPdf;
use App\Models\UsCustomerOrder;
use App\Models\User;
use App\InventoryStock;
use App\Mold;
use App\OrderSkuName;
use App\Pdf;
use App\QcReverseLog;
use App\Services\ColorwingProductionRouteService;
use App\Services\Zoho\ZohoAuthService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class ProductionController extends Controller
{
    private const SKU_ROLL_PRODUCT_ID = 256;

    protected $custom_tabs;
    protected $columns;


    public function __construct()
    {

        $this->middleware(function ($request, $next) {

            $this->columns = [
                'representative' => 'Representative',
                'id' => 'ID',
                'invoice' => 'Invoice',
                'order_no' => 'Order No',
                'customer' => 'Customer',
                'job' => 'Job',
                'designer' => 'Designer',
                'url' => 'URL',
                'created_at' => 'Created At',
                'approved_at' => 'Approved At',
                'status' => 'Status',
                'country' => 'Country',
                'comments' => 'Comments',
                'revisions' => 'Revisions',
            ];
            // if (checkUserRoles('developer')) {

            $this->columns = [
                'representative' => 'Representative',
                'id' => 'ID',
                'invoice' => 'Invoice',
                'order_no' => 'Order No',
                'customer' => 'Customer',
                'job' => 'Job',
                'designer' => 'Designer',
                'url' => 'URL',
                'created_at' => 'Created At',
                'approved_at' => 'Approved At',
                'status' => 'Status',
                'country' => 'Country',
                'comments' => 'Comments',
                'revisions' => 'Revisions',
                'qr_code' => 'QR Code'
            ];
            // OCR keyword report (hemp/THC/...) created after sales-rep approval.
            // productions browse is the QC screen; those users have the production role.
            if (checkUserRoles('admin', 'artwork_qc', 'developer', 'production')) {
                $this->columns['keyword_scan'] = 'Keyword Scan';
            }
            // }
            $this->custom_tabs = ["pending_files" => "Pending Files", "pending" => "Pending", "completed" => "Completed", "all" => "All"];
            app(ColorwingProductionRouteService::class)->ensureColumns();

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $tabs = $this->custom_tabs;
        $columns = $this->columns;
        return view('vendor.voyager.production.browse-booster', compact('tabs', 'columns'));
    }

    public function upload_file(Request $request, $id)
    {
        if ($request->file) {
            $pdf = Pdf::where("serial", $id)->first();
            if ($pdf->status == 1) {
                $pdf->source_file = $request->file;
                $pdf->save();

                $check = new LogsPdf();
                $check->pdf_id = $pdf->id;
                $check->user_id = Auth::user()->id;
                $check->user_type = Auth::user()->role->name;
                $check->status = "source_file_upload";
                $check->save();
            }
        }
        return redirect('admin/productions');
    }

    public function data_finishes($detail)
    {
        return getFinishesFromQueryDetail($detail);
    }

    public function data_extra_finishes($detail)
    {
        return getExtraFinishesFromQueryDetail($detail);
    }

    public function updateStatus(Request $request, $id)
    {
        //        dd($id);
        $pdf = Pdf::with('usCustomerOrder')->find($id);
        $order = $pdf->usCustomerOrder;
        $order->qc_approve = 2;
        $order->save();
        $pdf->ap_status = 2;
        $pdf->qc_approved_at = Carbon::now();
        $pdf->qc_approved_by = Auth::user()->id;
        $pdf->save();
        return $pdf->id;
    }

    public function edit($id)
    {
        $pdf = Pdf::where("serial", $id)->first();

        return view('vendor.voyager.production.edit', compact('pdf'));
    }

    public function update(Request $request, $id)
    {
        $pdf = Pdf::where("serial", $id)->first();
        if ($pdf->change_artwork_status == 0) {
            $pdf->remarks = $request->remarks;
            $pdf->change_artwork_status = 1;
            $pdf->save();
        }
        if ($pdf->change_artwork_status == 2) {
            $pdf->b_artwork_file = $request->file;
            $pdf->change_artwork_status = 3;
            $pdf->save();
        }

        return redirect('admin/productions');
    }

    public function removeProductionFile($id)
    {
        $user = Auth::user();
        if ($user->hasRole('admin')) {
            $pdf = Pdf::where("serial", $id)->first();
            if ($pdf) {
                $pdf->server_source_file = null;
                $pdf->ap_status = 1;
                $pdf->qc_approved_at = null;
                $pdf->qc_approved_by = null;
                $pdf->save();
                return redirect()->back()->with('success', 'Production file reversed');
            }
            return redirect()->back()->with('error', 'No PDF Found');
        }
        return redirect()->back()->with('error', 'You are not authorized to do this.');
    }

    public function uploadArtwork($serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        $adminSettings = AdminSetting::where("name", "upload_artwork_to_firebase")->first();
        if ($adminSettings && $adminSettings->status == 0) {
            $invoice_id = @$pdf->invoice_id;
            $designer = @$pdf->designer->name;
            $customer = @$pdf->customer->company_name;
            $job_name = @$pdf->name;
            $rep = @$pdf->sale->name;
            $data = [
                'file' => $pdf->server_source_file == null ? 0 : 1,
                'status' => $pdf->ap_status,
                'invoice_id' => $invoice_id,
                'designer' => $designer,
                'job_name' => $job_name,
                'customer' => $customer,
                'rep' => $rep
            ];
            return view("vendor.voyager.production.upload-artwork", compact("data", "pdf"));
        } else {
            $user = Auth::user();
            $id = $pdf->id;
            $user_id = $user->id;

            $randomPrefix = rand(1000, 9999);
            $modifiedID = $randomPrefix . $id . $randomPrefix;
            $encryptedID = $modifiedID * 66;

            $encryptedID .= '7689';

            $encryptedID .= '-' . $user_id;
            $url = 'http://upload.print247.us?token=' . $encryptedID;
            return redirect($url);
        }
    }

    public function attachFileLinks(Request $request, $serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        $link = $request->link;
        if ($pdf->ap_status < 2 && !empty($request->link)) {
            $pdf->server_source_file = $link;
            $pdf->save();
        }
        if ($pdf) {
            $response = [
                'code' => 200
            ];

            header('Content-Type: application/json');
            echo json_encode($response);
        } else {
            http_response_code(500);
        }
    }

    private function requiresSkuRollDetails(?Pdf $pdf): bool
    {
        return $pdf
            && $pdf->usCustomerOrder
            && (int) $pdf->usCustomerOrder->image === self::SKU_ROLL_PRODUCT_ID;
    }

    private function moldStockConfirmPhrase($totalQty): string
    {
        $qty = is_numeric($totalQty) ? (float) $totalQty : 0;

        if (floor($qty) == $qty) {
            return ((int) $qty) . ' quantity use from stock';
        }

        return rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.') . ' quantity use from stock';
    }

    private function calculateMoldStockOrderQty(int $customerQty): int
    {
        $usedQty = max(1, $customerQty * 0.02);
        $addQty = min(100, $usedQty);

        return (int) ($customerQty + $addQty);
    }

    private function calculateMoldStockTotalOrderQty($order): int
    {
        return array_sum(json_decode($order->customer_qty, true));
    }

    private function getMoldAvailableQty(int $moldId): int
    {
        $stock = InventoryStock::where('mold_id', $moldId)->first();

        return $stock ? (int) $stock->available_quantity : 0;
    }

    private function getMoldsForOrder($order)
    {
        return Mold::with('stock')
            ->where('ct_size', $order->mold_count)
            ->where('status', 'active')
            ->orderBy('mm')
            ->get()
            ->map(function ($mold) {
                return [
                    'id' => $mold->id,
                    'ct_size' => (int) $mold->ct_size,
                    'mm' => (int) $mold->mm,
                    'label' => $mold->mold_name,
                    'available_qty' => $mold->stock ? (int) $mold->stock->available_quantity : 0,
                ];
            })
            ->values();
    }

    public function getMoldStockSkus($id)
    {
        $pdf = Pdf::with('usCustomerOrder')->find($id);

        if (!$pdf || !$pdf->usCustomerOrder) {
            return response()->json([
                'success' => false,
                'message' => 'Mold stock is not available for this order',
            ], 403);
        }

        $order = $pdf->usCustomerOrder;
        $customerQty = json_decode($order->customer_qty, true);

        if (!is_array($customerQty)) {
            return response()->json([
                'success' => false,
                'message' => 'Customer quantity is invalid for this order',
            ], 422);
        }

        $skus = OrderSkuName::where('order_id', $order->id)
            ->orderBy('id')
            ->get(['id', 'name', 'qty'])
            ->values()
            ->map(function ($sku, $key) use ($customerQty) {
                $sku->qty = (int) ($customerQty[$key] ?? $sku->qty);

                return $sku;
            });

        if (count($customerQty) !== $skus->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Customer quantity and sku count do not match',
            ], 422);
        }

        $totalQty = (int) $skus->sum('qty');
        $molds = $this->getMoldsForOrder($order);
        $selectedMoldId = (int) ($order->mold_id ?? 0);
        $selectedMold = $molds->firstWhere('id', $selectedMoldId) ?? $molds->first();
        $availableQty = $selectedMold ? (int) $selectedMold['available_qty'] : 0;
        $canUseStock = $molds->isNotEmpty() && $availableQty >= $totalQty;

        return response()->json([
            'success' => true,
            'skus' => $skus,
            'total_qty' => $totalQty,
            'confirm_phrase' => $this->moldStockConfirmPhrase($totalQty),
            'mold_count' => (int) $order->mold_count,
            'molds' => $molds,
            'selected_mold_id' => $selectedMold ? $selectedMold['id'] : null,
            'available_qty' => $availableQty,
            'can_use_stock' => $canUseStock,
            'use_stock' => (int) ($order->mold_id ? 1 : 0),
        ]);
    }

    public function assignMoldStock(Request $request, $id)
    {
        try {
            $pdf = Pdf::with('usCustomerOrder')->find($id);

            if (!$pdf) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mold stock is not available for this order',
                ], 403);
            }

            $request->validate([
                'use_stock' => 'required|in:0,1',
            ]);

            $order = $pdf->usCustomerOrder;
            $useStock = (int) $request->input('use_stock');

            if ($useStock === 1) {
                $request->validate([
                    'confirm_text' => 'required|string',
                    'mold_id' => 'required|exists:molds,id',
                ]);

                $mold = Mold::with('stock')->find($request->input('mold_id'));

                if (!$mold || (int) $mold->ct_size !== (int) $order->mold_count) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Selected mold does not match order blister count.',
                    ], 422);
                }

                $totalOrderQty = $this->calculateMoldStockTotalOrderQty($order);
                $availableQty = $this->getMoldAvailableQty($mold->id);

                if ($availableQty < $totalOrderQty) {
                    return response()->json([
                        'success' => false,
                        'message' => "Insufficient mold stock. Available: {$availableQty}, required: {$totalOrderQty}.",
                    ], 422);
                }

                $expectedPhrase = $this->moldStockConfirmPhrase($totalOrderQty);

                if (trim($request->input('confirm_text')) !== $expectedPhrase) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Confirmation text must be: ' . $expectedPhrase,
                    ], 422);
                }

                $order->mold_id = $mold->id;
            } else {
                $order->mold_id = null;
            }
            $order->save();

            return response()->json([
                'success' => true,
                'message' => $useStock === 1
                    ? 'Mold stock usage saved successfully.'
                    : 'Order marked as not using mold stock.',
                'use_stock' => $useStock,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error saving mold stock: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getOrderSkuRollDetails($id)
    {
        $pdf = Pdf::with('usCustomerOrder')->find($id);

        if (!$pdf || !$this->requiresSkuRollDetails($pdf)) {
            return response()->json(['success' => false, 'message' => 'SKU roll details not required for this product'], 403);
        }

        if (!$pdf->usCustomerOrder) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found for this production file',
                'skus' => [],
            ], 404);
        }

        $skus = OrderSkuName::where('order_id', $pdf->usCustomerOrder->id)
            ->orderBy('id')
            ->get(['id', 'name', 'no_of_rolls', 'running_meter', 'web_width']);

        return response()->json([
            'success' => true,
            'skus' => $skus,
        ]);
    }

    public function getStripDetails($id)
    {
        $pdf = Pdf::with('usCustomerOrder')->find($id);

        if (!$pdf) {
            return response()->json([
                'success' => false,
                'message' => 'Production record not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'order_no' => optional($pdf->usCustomerOrder)->order_ref ?: $pdf->serial,
            'strip_length' => $pdf->strip_length,
            'strip_width' => $pdf->strip_width,
            'no_of_strips' => $pdf->no_of_strips,
        ]);
    }

    public function saveStripDetails(Request $request, $id)
    {
        try {
            $pdf = Pdf::with('usCustomerOrder')->find($id);

            if (!$pdf) {
                return response()->json([
                    'success' => false,
                    'message' => 'Production record not found',
                ], 404);
            }

            $validated = $request->validate([
                'strip_length' => 'required|numeric|min:0.01',
                'strip_width' => 'required|numeric|min:0.01',
                'no_of_strips' => 'required|integer|min:1',
            ]);

            $pdf->strip_length = $validated['strip_length'];
            $pdf->strip_width = $validated['strip_width'];
            $pdf->no_of_strips = $validated['no_of_strips'];
            $pdf->save();

            return response()->json([
                'success' => true,
                'message' => 'Strip details saved successfully.',
                'data' => [
                    'strip_length' => $pdf->strip_length,
                    'strip_width' => $pdf->strip_width,
                    'no_of_strips' => $pdf->no_of_strips,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error saving strip details: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function saveColorwingDesignFile(Request $request, $id)
    {
        try {
            $pdf = Pdf::find($id);

            if (!$pdf) {
                return response()->json([
                    'success' => false,
                    'message' => 'PDF not found'
                ], 404);
            }

            $designFileUrl = $request->input('design_file_url');
            if (empty($designFileUrl)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No design file URL provided'
                ], 400);
            }

            $pdf->artwork = $designFileUrl;
            $pdf->save();

            $check = new LogsPdf();
            $check->pdf_id = $pdf->id;
            $check->user_id = Auth::user()->id;
            $check->user_type = Auth::user()->role->name;
            $check->status = "colorwing_design_file_upload";
            $check->save();

            return response()->json([
                'success' => true,
                'message' => 'Colorwing design file saved successfully',
                'design_file_url' => $designFileUrl,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error saving design file: ' . $e->getMessage()
            ], 500);
        }
    }

    public function syncColorwingDesignSkusFile(Request $request, $id)
    {
        try {
            if (!checkUserRoles('admin', 'design-manager')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            $pdf = Pdf::with(['usCustomerOrder.shareApprove', 'usCustomerOrder.sku_name_all_with_select'])->find($id);
            if (!$pdf) {
                return response()->json([
                    'success' => false,
                    'message' => 'PDF not found',
                ], 404);
            }

            $order = $pdf->usCustomerOrder;
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found for this production record',
                ], 404);
            }

            $colorWingOrderId = $order->color_wing_order_id;
            if (empty($colorWingOrderId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This order is not synced with Colorwing yet (color_wing_order_id is empty).',
                ], 422);
            }

            $shareApprove = $order->shareApprove;
            $designFile = $pdf->artwork
                ?: optional($shareApprove)->artwork
                ?: optional($shareApprove)->file;

            if (empty($designFile)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No design/artwork file found to sync. Upload a Colorwing design file first.',
                ], 422);
            }

            $sourceFiles = [];
            if ($shareApprove) {
                $sourceFiles = json_decode($shareApprove->server_source_file, true) ?? [];
                if (!$sourceFiles) {
                    $cloudSourceFile = $shareApprove->cloud_source_file;
                    $decodedCloud = json_decode($cloudSourceFile, true);
                    $sourceFiles = $decodedCloud ?? ($cloudSourceFile ? [$cloudSourceFile] : []);
                    $sourceFiles = is_array($sourceFiles) ? $sourceFiles : [$sourceFiles];
                }
            }
            if (empty($sourceFiles) && !empty($pdf->cloud_source_file)) {
                $decodedPdfCloud = json_decode($pdf->cloud_source_file, true);
                $sourceFiles = $decodedPdfCloud ?? [$pdf->cloud_source_file];
                $sourceFiles = is_array($sourceFiles) ? $sourceFiles : [$sourceFiles];
            }

            $skus = [];
            if ($order->relationLoaded('sku_name_all_with_select') || method_exists($order, 'sku_name_all_with_select')) {
                $skuRows = $order->sku_name_all_with_select ?? collect();
                $skus = collect($skuRows)->map(function ($sku) {
                    return [
                        'id' => $sku->id ?? null,
                        'name' => $sku->name ?? null,
                        'qty' => $sku->qty ?? null,
                    ];
                })->values()->all();
            }

            $payload = [
                'artwork' => $pdf->artwork ?: optional($shareApprove)->artwork,
            ];

            $url = 'https://portal.colorwing.com/api/' . $colorWingOrderId . '/update-design-skus-file';
            $response = Http::timeout(60)->post($url, $payload);

            if ($response->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to sync design/SKU file with Colorwing.',
                    'data' => $response->json() ?: $response->body(),
                ], 500);
            }

            $responseJson = $response->json();
            $log = new LogsPdf();
            $log->pdf_id = $pdf->id;
            $log->user_id = Auth::id();
            $log->user_type = optional(Auth::user()->role)->name;
            $log->status = 'colorwing_design_skus_file_sync';
            $log->save();

            return response()->json([
                'success' => true,
                'message' => data_get($responseJson, 'message') ?: 'Design/SKU file synced with Colorwing successfully.',
                'color_wing_order_id' => $colorWingOrderId,
                'data' => $responseJson,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error syncing with Colorwing: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function saveFirebaseUrls(Request $request, $id)
    {
        try {
            $pdf = Pdf::with('usCustomerOrder')->find($id);

            if (!$pdf) {
                return response()->json([
                    'success' => false,
                    'message' => 'PDF not found'
                ], 404);
            }

            $urls = $request->input('urls', []);

            if (empty($urls) || !is_array($urls)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No URLs provided'
                ], 400);
            }

            if ($this->requiresSkuRollDetails($pdf) && $pdf->usCustomerOrder) {
                $skuCount = OrderSkuName::where('order_id', $pdf->usCustomerOrder->id)->count();
                if ($skuCount > 0) {
                    $request->validate([
                        'web_width' => 'required|numeric|min:0',
                        'skus' => 'required|array|min:1',
                        'skus.*.id' => 'required|integer|exists:order_sku_names,id',
                        'skus.*.no_of_rolls' => 'required|numeric|min:0',
                        'skus.*.running_meter' => 'required|numeric|min:0',
                    ]);
                }
            }

            if (count($urls) === 1) {
                $pdf->cloud_source_file = $urls[0];
            } else {
                $pdf->cloud_source_file = json_encode($urls);
            }
            $pdf->ap_status = 1;
            $artworkUrl = $request->input('artwork_url');
            if ($request->boolean('attach_colorwing_artwork') && !empty($artworkUrl)) {
                $pdf->artwork = $artworkUrl;
            }

            $pdf->save();

            if ($this->requiresSkuRollDetails($pdf) && $pdf->usCustomerOrder && $request->filled('skus')) {
                $orderId = $pdf->usCustomerOrder->id;
                $webWidth = $request->input('web_width');

                foreach ($request->input('skus', []) as $skuRow) {
                    $sku = OrderSkuName::where('id', $skuRow['id'])
                        ->where('order_id', $orderId)
                        ->first();

                    if (!$sku) {
                        continue;
                    }

                    $sku->no_of_rolls = $skuRow['no_of_rolls'];
                    $sku->running_meter = $skuRow['running_meter'];
                    $sku->web_width = $webWidth;
                    $sku->save();
                }
            }

            $check = new LogsPdf();
            $check->pdf_id = $pdf->id;
            $check->user_id = Auth::user()->id;
            $check->user_type = Auth::user()->role->name;
            $check->status = "firebase_cloud_upload";
            $check->save();

            if ($request->boolean('attach_colorwing_artwork') && !empty($artworkUrl)) {
                $colorwingLog = new LogsPdf();
                $colorwingLog->pdf_id = $pdf->id;
                $colorwingLog->user_id = Auth::user()->id;
                $colorwingLog->user_type = Auth::user()->role->name;
                $colorwingLog->status = "colorwing_artwork_upload";
                $colorwingLog->save();
            }
            $orderNo = $pdf->usCustomerOrder->order_ref;

            //check has QRCodes
            $hasQRs = DynamicQrCode::where('order_id', $pdf->usCustomerOrder->ref_order_id)->count();
            if ($hasQRs > 0) {
                $message = "✅QR File Attached\nOrder no: *$orderNo*\nPlz verify the QR codes";
                zohoCliqSendTextMessageInChannel(env("QR_CODE_CHANNEL_ID"), $message);
            }
            return response()->json([
                'success' => true,
                'message' => 'Firebase URLs saved successfully',
                'urls' => $urls,
                'artwork_url' => $artworkUrl ?? null,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error saving URLs: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTableData(Request $request)
    {

        $dateFilters = dateFilters();
        $tab = $request->tab ?? 0;
        $date = $request->date_filter ?? array_key_first($dateFilters);
        $customer = $request->customer_filter ?? 'all';
        $saleRep = $request->sale_rep_filter;
        $designer = $request->designer_filter ?? 'all';
        $product_filter = $request->product_filter ?? 'all';
        if (is_string($product_filter) && substr(trim($product_filter), 0, 1) === '[') {
            $decoded = json_decode($product_filter, true);
            $product_filter = is_array($decoded) ? ($decoded[0] ?? 'all') : $product_filter;
        }
        $typeFilter = 'all';
        if (checkUserRoles('developer')) {
            $typeFilter = trim((string) $request->input('type_filter', 'all'));
            if ($typeFilter === '' || $typeFilter === 'all' || !DB::table('file_types')->where('type', $typeFilter)->exists()) {
                $typeFilter = 'all';
            }
        }
        if ($tab === 'colorwing_pending') {
            $tab = 'all';
        }
        $searchWithRefNo = $request->searchWithRefNo;
        if (!empty($searchWithRefNo)) {
            $customer = $saleRep = $designer = $date = $tab = "all";
            $product_filter = 'all';
            $typeFilter = 'all';
        }
        $dateRange = null;
        if ($date === 'custom') {
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            if ($fromDate && $toDate && strtotime($toDate) >= strtotime($fromDate)) {
                $dateRange = [Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'), Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s')];
            }
        } elseif (array_key_exists($date, $dateFilters)) {
            $dateRange = $dateFilters[$date] ?? null;
        }


        $tabConditions = [
            'pending_files' => function ($query) {
                $query->whereNull('cloud_source_file')->where('ap_status', '!=', 2);
            },
            'pending' => function ($query) {
                $query->whereNotNull('cloud_source_file')->where('ap_status', '!=', 2);
            },
            'completed' => function ($query) {
                $query->where('ap_status', 2);
            },
            'all' => function ($query) {}
        ];

        $usCustomerOrderSelect = 'id,pdf_id,ref_order_id,new_status,job_date,qc_approve,is_delivered,ship_status,order_no,combination_id,old_order_no,duplicate_remarks,image,order_type,color_wing_order_id,country,secondary_facility,colorwing_route,colorwing_dev_pending,colorwing_dev_cleared_at,colorwing_auto_status,colorwing_auto_message';


        $artworks = Pdf::with([
            "designer:id,name",
            "sale:id,name,color,whatsapp",
            "invoice:id,date",
            "usCustomerOrder:" . $usCustomerOrderSelect,
            "usCustomerOrder.queryDetail:id,order_no,type,us_customer_order_id",
            "usCustomerOrder.queryDetail.main:id,p_id,ref_order_id,job_date",
            "usCustomerOrder.oldOrder:id,ref_order_id,job_date,pdf_id",
            "usCustomerOrder.oldOrder.shareApprove:id,serial",
            "invoice_detail:id,pdf_id,expected_country,print_machine",
            "customer:id,company_name",
            "approve:pdf_id,status,created_at",
            "revision:pdf_id,description,created_at",
            "qcReverseLogs:id"
        ])
            ->whereHas('usCustomerOrder')
            ->where('design_type', 'Design')
            ->where('dieline_type', '!=', 1)
            ->where('status', 1)
            ->whereNotNull('approved_at');

        // Apply date filter
        if ($dateRange) {

            // }
            // if (array_key_exists($date, $dateFilters)) {
            $artworks = $artworks->whereBetween('approved_at', $dateRange);
        }
        //apply customer filter
        if ($customer && $customer != 'all' && $customer != '') {
            $artworks = $artworks->where('customer_id', $customer);
        }
        //sale rep filter
        if ($saleRep && $saleRep != 'all' && $saleRep != '') {
            //also check for child ids just liek other modiules
            // $userIds = getChildSaleRepIds();
            // $userIds[] = $saleRep;
            $artworks = $artworks->where('user_id', $saleRep);
        }
        if ($designer && $designer != 'all') {
            $artworks = $artworks->where('designer_name', $designer);
        }
        if ($product_filter && $product_filter != 'all' && $product_filter != '') {
            $artworks = $artworks->whereHas('usCustomerOrder', function ($query) use ($product_filter) {
                $query->where('image', $product_filter);
            });
        }
        if ($typeFilter !== 'all') {
            $artworks = $artworks->where(function ($query) use ($typeFilter) {
                $query->where('product_type', $typeFilter)
                    ->orWhereHas('usCustomerOrder.queryDetail', function ($detail) use ($typeFilter) {
                        $detail->where('type', $typeFilter);
                    })
                    ->orWhereHas('invoice_detail', function ($detail) use ($typeFilter) {
                        $detail->where('type', $typeFilter);
                    });
            });
        }
        $counts = collect($tabConditions)->mapWithKeys(function ($condition, $key) use ($artworks) {
            return [$key => (clone $artworks)->where($condition)->count()];
        });
        $artworks->where($tabConditions[$tab]);
        $searchValue = $request->input('search.value', '');
        $totalRecords = $counts[$tab];
        if (!empty($searchValue)) {
            if (!empty($searchWithRefNo)) {
                $artworks->where(function ($query) use ($searchValue) {
                    $query->where('serial', 'like', '%' . $searchValue . '%')
                        ->orWhereHas('usCustomerOrder', function ($q) use ($searchValue) {
                            $q = searchWithRefNo($q, 'ref_order_id', 'job_date', $searchValue);
                        });
                });
            } else {
                $artworks->where(function ($query) use ($searchValue, $tab) {
                    $query->where('serial', 'like', '%' . $searchValue . '%')
                        ->orWhereHas('sale', function ($q) use ($searchValue) {
                            $q->where('name', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhereHas('invoice', function ($q) use ($searchValue) {
                            $q = searchWithRefNo($q, 'id', 'date', $searchValue);
                        })
                        ->orWhereHas('usCustomerOrder', function ($q) use ($searchValue) {
                            $q->where(function ($inner) use ($searchValue) {
                                if ($searchValue == "No Order Type") {
                                    $inner->whereNull('order_type');
                                } else {
                                    searchWithRefNo($inner, 'ref_order_id', 'job_date', $searchValue);
                                    $inner->orWhere('order_type', 'like', '%' . $searchValue . '%');
                                    if (stripos($searchValue, 'colorwing') !== false) {
                                        $inner->orWhere('secondary_facility', 'colorwing');
                                    }
                                }
                            });
                        })
                        ->orWhereHas('customer', function ($q) use ($searchValue) {
                            $q->where('company_name', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhere('name', 'like', '%' . $searchValue . '%')
                        ->orWhereHas('designer', function ($q) use ($searchValue) {
                            $q->where('name', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhereHas('invoice_detail', function ($q) use ($searchValue) {
                            $q->where('expected_country', 'like', '%' . $searchValue . '%');
                        });
                });
            }
        }
        $filteredRecords = (clone $artworks)->count();

        $forPrint = $request->boolean('for_print');
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        if ($forPrint && $filteredRecords > 0) {
            $length = $filteredRecords;
        }
        $artworks = $artworks->orderBy('approved_at', 'desc')->skip($start)->take($length)->get();
        $data = [];
        $countries = [
            "1" => "pakistan",
            "2" => "china",
            "3" => "usa",
        ];
        $allQrs = collect();
        $orderIds = $artworks->map(function ($artwork) {
            return $artwork->usCustomerOrder->ref_order_id;
        });
        $allQrs = \App\DynamicQrCode::whereIn('order_id', $orderIds)->get();

        $qrRedirectDomain = qrRedirectDomain();
        $showKeywordScan = checkUserRoles('admin', 'artwork_qc', 'developer', 'production') && \App\Models\ArtworkKeywordScan::tableReady();
        $keywordScans = $showKeywordScan
            ? \App\Models\ArtworkKeywordScan::whereIn('pdf_id', $artworks->pluck('id'))->get()->keyBy('pdf_id')
            : collect();
        foreach ($artworks as $artwork) {
            $canComplete = true;
            if (!empty($artwork->usCustomerOrder->old_order_no)) {
                $canComplete = false;
                if ($artwork->reorder_approval == 1) {
                    $canComplete = true;
                }
            }
            $qrs = $allQrs->where('order_id', $artwork->usCustomerOrder->ref_order_id);
            $artwork->hasQrs = $qrs->count() > 0;
            $artwork->sku_wise_qr = $qrs->count() > 1;
            $artwork->order_wise_qr = $qrs->count() == 1;

            if ($canComplete) {
                if ($artwork->hasQrs && $artwork->qr_verify == 0) {
                    $canComplete = false;
                }
            }
            $artwork->canComplete = $canComplete;
            if (!@$artwork->usCustomerOrder) {
                continue;
            }
            if ($forPrint) {
                $data[] = [
                    'representative' => @$artwork->sale->name ?? '-',
                    'customer' => @$artwork->customer->company_name ?? '-',
                    'job' => $artwork->name,
                    'designer' => @$artwork->designer->name ?? '-',
                    'created_at' => $this->formatPrintDate($artwork->created_at),
                    'approved_at' => $artwork->status == 1 ? $this->formatPrintDate($artwork->approved_at) : $this->formatPrintDate(null),
                    'comments' => strip_tags($this->makeCommentsHTML($artwork)),
                ];
                continue;
            }
            $viewOrderUrl = url("admin/pdfs/{$artwork->serial}/view_order");
            $oldOrder = @$artwork->usCustomerOrder->oldOrder;
            $oldOrderHtml = $additinalInfoForJob = $additinalInforDesigner = $duplicateQueryHtml = "";
            if ($oldOrder) {
                $viewOldOrderUrl = url("admin/pdfs/{$oldOrder->shareApprove->serial}/view_order");
                $oldOrderHtml = "<a target='_blank' style='text-decoration: none; color: blue;' href='$viewOldOrderUrl'>{$oldOrder->order_ref}</a>";
            }
            // Show whether the source RFQ was created via Duplicate Query (p_id)
            if (checkUserRoles('admin', 'developer')) {
                $queryMain = @$artwork->usCustomerOrder->queryDetail->main;
                if ($queryMain && !empty($queryMain->p_id)) {
                    $duplicateQueryHtml = "<br><span style='background-color: orangered;padding: 3px 8px;font-weight: 600;color: white;border-radius: 16px;font-size:11px;'>Duplicate</span>";
                }
            }
            if ($artwork->invoice_detail->print_machine == "gravure") {
                $additinalInfoForJob .= "<br><span class='badge badge-success'>Gravure</span>";
            }
            $orderType = @$artwork->usCustomerOrder->order_type;
            if ($orderType) {
                $orderTypeBadge = orderTypeBadgeClass($orderType);
                $additinalInforDesigner .= "<br><span class='badge {$orderTypeBadge}'>" . e($orderType) . "</span>";
            }
            $country = @$artwork->usCustomerOrder->country;
            if ($country) {
                $country = $countries[$country];
            } else {
                $country = @$artwork->invoice_detail->expected_country ?? null;
            }
            $country = $country == "pakistan" ? "china" : $country;
            $countryImage = $country ? "/images/$country.png" : null;

            $orderId = @$artwork->usCustomerOrder->ref_order_id;
            $hasDynamicQrs = $orderId ? $allQrs->where('order_id', $orderId)->count() > 0 : false;

            $singleRow = [
                "representative" => getUserProfileIcon($artwork->sale),
                "id" => "<button type='button' class='btn btn-sm copy-serial-btn' data-serial='{$artwork->serial}' title='Click to copy serial'>Copy</button>",
                "invoice" => @$artwork->invoice->inv_ref ?? '-',
                "order_no" => "<span>" . $artwork->usCustomerOrder->order_ref . "</span>" . $duplicateQueryHtml . "<br><span style='margin-top: 15px;'>" . getOrderStatus($artwork->usCustomerOrder) . "</span>" . $oldOrderHtml,
                "customer" => @$artwork->customer->company_name ?? '-',
                'job' => "<a target='_blank' style='text-decoration: none; color: #000;' href='$viewOrderUrl'>{$artwork->name}</a>" . $additinalInfoForJob,
                'designer' => $artwork->designer->name . $additinalInforDesigner,
                'url' => $this->getURLHTML($artwork),
                'created_at' => date('m-d-Y H:i:s', strtotime($artwork->created_at)),
                'approved_at' => $artwork->status == 1 ? date('m-d-Y H:i:s', strtotime($artwork->approved_at)) : "",
                'status' => $this->getCompleteTaskHTML($artwork, $tab),
                'country' => $countryImage
                    ? ("<img class='imgclassmain' data-id='1' src='$countryImage' width='50px' height='30px' style='border: 1px solid black;'>"
                        . (strtolower(trim((string) (@$artwork->usCustomerOrder->secondary_facility ?? ''))) === 'colorwing'
                            ? "<div style='font-size:10px;font-weight:700;color:#0f766e;line-height:1;margin-top:2px;'>ColorWing</div>"
                            : ''))
                    : "",
                'comments' => $this->makeCommentsHTML($artwork),
                'revisions' => $this->makeRevisionsHTML($artwork),
                'actions' => view('vendor.voyager.production.action-buttons', [
                    'artwork' => $artwork,
                    'hasDynamicQrs' => $hasDynamicQrs,
                ])->render(),
            ];
            $singleRow['keyword_scan'] = $showKeywordScan
                ? \App\Models\ArtworkKeywordScan::badgeHtml($keywordScans->get($artwork->id), $artwork)
                : '';
            // if (checkUserRoles('developer')) {
            $singleRow['qr_code'] = [
                'request' => $artwork->cloud_source_file == null,
                'artwork_id' => $artwork->id,
                'need_qr' => (int) ($artwork->need_qr ?? 0),
            ];

            if ($orderId) {
                $qrs = $allQrs->where('order_id', $orderId);
                if ($qrs->count() === 1) {
                    $qr = $qrs->first();
                    $encryptedSkuId = "/" . $qr->encrypted_sku_id;
                    $link = $qrRedirectDomain . "/qrcode/{$artwork->customer_id}/{$qr->encrypted_order_id}" . $encryptedSkuId;
                    $singleRow['qr_code'] = [
                        'data' => $link,
                        'serial' => $qr->serial_number,
                        'order_no' => @$artwork->usCustomerOrder->order_ref
                    ];
                } elseif ($qrs->count() > 1) {
                    $singleRow['qr_code'] = [
                        'view_qrs' => true,
                        'view_url' => url("admin/dynamic-qr-codes/{$artwork->serial}"),
                    ];
                }
            }
            // }
            $data[] = $singleRow;
        }
        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
            'overAllCounts' => $counts
        ]);

        return view('vendor.voyager.production.table-data', compact('artworks'))->render();
    }

    private function formatPrintDate($datetime)
    {
        if (empty($datetime)) {
            return '—';
        }
        $dt = Carbon::parse($datetime);
        return $dt->format('m/d/y') . ' ' . $dt->format('h:i A');
    }

    public function getURLHTML($artwork)
    {
        $serial = $artwork->serial;
        return "<a target='_blank' style='text-decoration: none; color: #000;' href='https://approve.print247.us/pdf/approve/$serial'>
        <i class='fa-solid fa-external-link'></i></a> &nbsp;
    <a class='copyLink' style='cursor: pointer !important;' data-action='https://approve.print247.us/pdf/approve/$serial'>
    <i class='fas fa-clipboard'></i>Copy Link</a>";
    }
    public function getCompleteTaskHTML($artwork)
    {
        $html = "";
        if ($artwork->ap_status == 2) {
            $html = '<span class="task-status"><i class="fa fa-check-circle task-completed"></i></span>';
        } else {
            if ($artwork->cloud_source_file != null && $artwork->canComplete) {
                $html = '<span data-id="' . $artwork->id . '" class="complete-task task-status"><i class="fas fa-arrow-up task-action"></i></span>';
            }
        }
        return $html;
    }
    public function makeCommentsHTML($artwork)
    {
        $revisions = $artwork->revision
            ->pluck('description', 'created_at')
            ->toArray();
        if ($revisions) {
            $revArr = [];
            foreach ($revisions as $created_at => $des) {
                $revArr[] =
                    '<span style="color: #38b0f1;">' .
                    $created_at .
                    '</span>: ' .
                    $des;
            }
            $revisionText = implode(',<br>', $revArr);
            return '<span class="tooltips">Comments<span class="tooltiptext">' . $revisionText . '</span></span>';
        }
        return '<span class="tooltips-no ">No Comments</span>';
    }
    public function makeRevisionsHTML($artwork)
    {
        $qcReverseLogs = $artwork->qcReverseLogs ?? collect();
        if ($qcReverseLogs->count() > 0) {
            return "<button class='btn btn-sm btn-warning view-qc-logs-btn'
                        data-id='{$artwork->id}'
                        data-order='{$artwork->usCustomerOrder->order_ref}'
                        data-serial='{$artwork->serial}'>
                    Revisions ({$qcReverseLogs->count()})
                </button>";
        } else {
            return "<span style='color: #999;'>No Logs</span>";
        }
    }

    public function markColorwingRoute(Request $request, $id)
    {
        $pdf = Pdf::with('usCustomerOrder', 'customer')->find($id);
        if (!$pdf) {
            return response()->json(['status' => 'error', 'message' => 'Production record not found.'], 404);
        }

        $go = $request->input('go');
        if (!in_array((string) $go, ['0', '1'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Choose whether this order goes to Colorwing.'], 422);
        }

        $result = app(ColorwingProductionRouteService::class)->mark($pdf, (string) $go === '1');

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['code']);
    }

    public function colorwingPending()
    {
        if (!checkUserRoles('admin', 'developer')) {
            abort(403, 'You are not allowed to open this page.');
        }

        app(ColorwingProductionRouteService::class)->ensureColumns();

        $orders = UsCustomerOrder::with(['customer:id,company_name', 'shareApprove:id,name,serial'])
            ->where('colorwing_dev_pending', 1)
            ->whereNull('colorwing_dev_cleared_at')
            ->orderByDesc('id')
            ->get();

        return view('vendor.voyager.colorwing-pending.browse', compact('orders'));
    }

    public function clearColorwingPending(Request $request, $id)
    {
        $pdf = Pdf::with('usCustomerOrder')->find($id);
        if (!$pdf) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Production record not found.'], 404);
            }
            return redirect()->route('admin.colorwing-pending')->with(['message' => 'Production record not found.', 'alert-type' => 'error']);
        }

        $result = app(ColorwingProductionRouteService::class)->clear($pdf);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => $result['status'],
                'message' => $result['message'],
            ], $result['code']);
        }

        return redirect()->route('admin.colorwing-pending')->with([
            'message' => $result['message'],
            'alert-type' => $result['status'] === 'success' ? 'success' : 'error',
        ]);
    }

    public function removeProductionFiles(Request $request, $id)
    {
        // try {
        $pdf = Pdf::find($id);

        if (!$pdf) {
            return response()->json([
                'success' => false,
                'message' => 'PDF not found'
            ], 404);
        }

        $deleteTypes = $request->input('delete_type', []);

        if (empty($deleteTypes) || !is_array($deleteTypes)) {
            return response()->json([
                'success' => false,
                'message' => 'No delete type specified'
            ], 400);
        }

        if (in_array('server', $deleteTypes)) {
            $pdf->server_source_file = null;
        }

        if (in_array('cloud', $deleteTypes)) {
            $pdf->cloud_source_file = null;
        }

        $pdf->save();

        // Log the action
        $check = new LogsPdf();
        $check->pdf_id = $pdf->id;
        $check->user_id = Auth::user()->id;
        $check->user_type = Auth::user()->role->name;
        $check->status = "remove_production_files";
        $check->save();

        return response()->json([
            'success' => true,
            'message' => 'Files removed successfully',
            'deleted_types' => $deleteTypes
        ]);

        // } catch (\Exception $e) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Error removing files: ' . $e->getMessage()
        //     ], 500);
        // }
    }

    public function reverseQC(Request $request, $serial)
    {
        $user = Auth::user();
        if (!checkUserRoles("design-manager", 'admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to do this.'
            ], 403);
        }
        $pdf = Pdf::with('usCustomerOrder')->where("serial", $serial)->first();
        if (!$pdf) {
            return response()->json([
                'status' => 'error',
                'message' => 'Not Found'
            ], 404);
        }
        if ($pdf->ap_status != 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'QC can only be reversed for approved artworks.'
            ], 400);
        }
        if ($pdf->usCustomerOrder) {
            if ($pdf->usCustomerOrder->new_status == 3) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'QC cannot be reversed for completed orders.'
                ], 400);
            } elseif ($pdf->usCustomerOrder->new_status == 50) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'QC cannot be reversed for cancelled orders.'
                ], 400);
            }
        }

        $validator = Validator::make($request->all(), [
            'comments' => 'required|string',
            'faults' => 'required|array|min:1',
            'faults.*' => 'in:agent,customer,designer'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 400);
        }
        $pdf->ap_status = 1;
        $pdf->qr_verify = 0;
        $pdf->save();
        $reverceQcLof = new QcReverseLog();
        $reverceQcLof->pdf_id = $pdf->id;
        $reverceQcLof->user_id = $user->id;
        $reverceQcLof->comments = $request->comments;
        $reverceQcLof->faults = implode(",", $request->faults);
        $reverceQcLof->save();
        return response()->json([
            'status' => 'success',
            'message' => 'QC Reversed Successfully'
        ]);
    }

    public function getQcLogs($id)
    {
        try {
            $pdf = Pdf::with(['qcReverseLogs.user'])->find($id);

            if (!$pdf) {
                return response()->json([
                    'success' => false,
                    'message' => 'PDF not found'
                ], 404);
            }

            $logs = $pdf->qcReverseLogs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'created_at' => $log->created_at->format('M d, Y H:i:s'),
                    'user_name' => $log->user ? $log->user->name : 'Unknown',
                    'comments' => $log->comments,
                    'faults' => $log->faults
                ];
            });

            return response()->json([
                'success' => true,
                'logs' => $logs
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching logs: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateReorderRemarks(Request $request, $id)
    {
        if (!checkUserRoles('design-manager', 'admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to do this.'
            ], 403);
        }
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'remarks' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 400);
        }

        $order = \App\Models\UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found'
            ], 404);
        }

        $order->duplicate_remarks = $request->remarks;
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Remarks updated successfully'
        ]);
    }

    public function approveReorderInfo($id)
    {
        if (!checkUserRoles('design-manager', 'admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to do this.',
            ], 403);
        }

        $pdf = \App\Pdf::with('usCustomerOrder')->find($id);
        if (!$pdf) {
            return response()->json([
                'status' => 'error',
                'message' => 'Artwork not found',
            ], 404);
        }

        if (empty($pdf->usCustomerOrder->old_order_no)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This order has no re-order information.',
            ], 400);
        }

        if ((int) $pdf->reorder_approval === 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Re-order info is already approved.',
            ], 400);
        }

        $pdf->reorder_approval = 1;
        $pdf->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Re-order info approved successfully',
        ]);
    }

    public function compareQrs($id)
    {
        if (!checkUserRoles('design-manager', 'admin')) {
            abort(403, 'You are not authorized to view this page.');
        }

        $pdf = Pdf::with('usCustomerOrder:id,ref_order_id,job_date')->findOrFail($id);

        return view('vendor.voyager.production.compare-qrs', compact('pdf'));
    }

    public function verifyQr($id)
    {
        if (!checkUserRoles('developer')) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to verify QRs.',
            ], 403);
        }

        $pdf = Pdf::with('usCustomerOrder:id,ref_order_id,pdf_id')->find($id);

        if (!$pdf) {
            return response()->json([
                'success' => false,
                'message' => 'Production record not found.',
            ], 404);
        }

        if ((int) $pdf->qr_verify === 1) {
            return response()->json([
                'success' => true,
                'message' => 'QRs are already verified.',
                'qr_verify' => 1,
            ]);
        }

        $orderId = optional($pdf->usCustomerOrder)->ref_order_id;
        $hasQrs = $orderId
            ? DynamicQrCode::where('order_id', $orderId)->exists()
            : false;

        if (!$hasQrs) {
            return response()->json([
                'success' => false,
                'message' => 'No dynamic QR codes found for this order.',
            ], 422);
        }

        $pdf->qr_verify = 1;
        $pdf->save();

        $message = "✅QR Verified\nOrder no: *" . $pdf->usCustomerOrder->order_ref . '*';
        zohoCliqSendTextMessageInChannel(env("QR_CODE_CHANNEL_ID"), $message);

        return response()->json([
            'success' => true,
            'message' => 'QRs verified successfully.',
            'qr_verify' => 1,
        ]);
    }

    public function requestQr($id)
    {
        $pdf = Pdf::find($id);

        if (!$pdf) {
            return response()->json([
                'success' => false,
                'message' => 'Production record not found.',
            ], 404);
        }

        if ((int) ($pdf->need_qr ?? 0) === 1) {
            return response()->json([
                'success' => true,
                'message' => 'QR already requested.',
                'need_qr' => 1,
            ]);
        }

        $pdf->need_qr = 1;
        $pdf->save();

        //send message to developer on cliq that qr QR Request recived messahe like request recied /n Order no: {order_no}
        $message = "📥QR Request Received \nOrder no: *" . $pdf->usCustomerOrder->order_ref . '*';
        zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);

        return response()->json([
            'success' => true,
            'message' => 'QR requested successfully.',
            'need_qr' => 1,
        ]);
    }

    public function scanCompareQrs($id)
    {
        // dd($id);
        if (!checkUserRoles('design-manager', 'admin', 'developer')) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to do this.',
            ], 403);
        }

        $pdf = Pdf::findOrFail($id);
        $baseUrl = rtrim(config('ai_file_reader.base_url', 'https://ali0343hassan-qr-reader-from-files.hf.space'), '/');
        $timeout = (int) config('ai_file_reader.timeout', 120);

        if (empty($pdf->file) && empty($pdf->cloud_source_file)) {
            return response()->json([
                'status' => 'error',
                'message' => 'No artwork or illustrator files are available to scan.',
            ], 422);
        }

        $illustratorUrls = $this->parseCloudSourceFiles($pdf->cloud_source_file);
        $allUrls = array_values(array_unique(array_filter(array_merge(
            !empty($pdf->file) ? [$pdf->file] : [],
            $illustratorUrls
        ))));

        if (empty($allUrls)) {
            return response()->json([
                'status' => 'error',
                'message' => 'No artwork or illustrator files are available to scan.',
            ], 422);
        }

        $response = Http::timeout($timeout)->post("{$baseUrl}/run", [
            'urls' => $allUrls,
        ]);

        return response()->json($this->parseCompareQrScanResponse($response));
    }

    private function parseCloudSourceFiles(?string $cloudSourceFile): array
    {
        if (empty($cloudSourceFile)) {
            return [];
        }

        $decoded = json_decode($cloudSourceFile, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_values(array_filter($decoded, function ($url) {
                return is_string($url) && trim($url) !== '';
            }));
        }

        return [trim($cloudSourceFile)];
    }

    private function parseCompareQrScanResponse($httpResponse): array
    {
        $errorSide = function (string $message, array $sourceUrls = []) {
            return [
                'status' => 'error',
                'message' => $message,
                'source_url' => count($sourceUrls) === 1 ? $sourceUrls[0] : null,
                'source_urls' => $sourceUrls,
                'qr_codes' => [],
                'by_url' => [],
            ];
        };

        if (!$httpResponse || !$httpResponse->successful()) {
            $message = 'AI file reader request failed.';
            if ($httpResponse) {
                $body = $httpResponse->json();
                $message = $body['message'] ?? $body['error'] ?? $message;
            }

            return [
                'status' => 'error',
                'message' => $message,
                'design' => $errorSide($message),
                'illustrator' => $errorSide($message),
            ];
        }

        $body = $httpResponse->json();
        if (($body['status'] ?? '') !== 'success') {
            $message = $body['message'] ?? 'QR scan failed.';

            return [
                'status' => 'error',
                'message' => $message,
                'design' => $errorSide($message),
                'illustrator' => $errorSide($message),
                'raw' => $body,
            ];
        }

        $designSourceUrls = [];
        $illustratorSourceUrls = [];
        $designQrCodes = [];
        $illustratorQrCodes = [];
        $designByUrl = [];
        $illustratorByUrl = [];

        foreach ($body['by_url'] ?? [] as $urlResult) {
            if (!is_array($urlResult)) {
                continue;
            }

            $url = $urlResult['url'] ?? '';
            $data = is_array($urlResult['data'] ?? null) ? $urlResult['data'] : [];
            $fileType = strtolower((string) ($data['file_type'] ?? ''));
            $qrCodes = is_array($data['qr_codes'] ?? null) ? $data['qr_codes'] : [];

            $entry = [
                'url' => $url,
                'status' => $urlResult['status'] ?? 'error',
                'file_type' => $fileType,
                'file_name' => $data['file_name'] ?? null,
                'qr_count' => $data['qr_count'] ?? count($qrCodes),
                'qr_codes' => $qrCodes,
            ];

            if ($fileType === 'pdf') {
                $designSourceUrls[] = $url;
                $designQrCodes = array_merge($designQrCodes, $qrCodes);
                $designByUrl[] = $entry;
            } else {
                $illustratorSourceUrls[] = $url;
                $illustratorQrCodes = array_merge($illustratorQrCodes, $qrCodes);
                $illustratorByUrl[] = $entry;
            }
        }

        $illustratorQrCodes = $this->enrichIllustratorQrDestinations($illustratorQrCodes);
        $illustratorByUrl = array_map(function ($entry) {
            $entry['qr_codes'] = $this->enrichIllustratorQrDestinations($entry['qr_codes'] ?? []);

            return $entry;
        }, $illustratorByUrl);

        return [
            'status' => 'success',
            'summary' => [
                'total' => $body['total'] ?? count($body['by_url'] ?? []),
                'succeeded' => $body['succeeded'] ?? 0,
                'failed' => $body['failed'] ?? 0,
                'qr_count' => $body['qr_count'] ?? count($body['qr_codes'] ?? []),
            ],
            'design' => $this->buildCompareQrSide($designSourceUrls, $designQrCodes, $designByUrl),
            'illustrator' => $this->buildCompareQrSide($illustratorSourceUrls, $illustratorQrCodes, $illustratorByUrl),
        ];
    }

    /**
     * For illustrator QR URLs, resolve destination from dynamic_qr_codes.qr_data
     * using the last path segment as encrypted_sku_id / encrypted_order_id.
     */
    private function enrichIllustratorQrDestinations(array $qrCodes): array
    {
        if (empty($qrCodes)) {
            return $qrCodes;
        }

        $ids = [];
        foreach ($qrCodes as $item) {
            $url = $item['qr_data'] ?? $item['data'] ?? '';
            $id = $this->extractEncryptedIdFromQrUrl($url);
            if ($id !== null) {
                $ids[] = $id;
            }
        }

        $ids = array_values(array_unique($ids));
        if (empty($ids)) {
            return $qrCodes;
        }

        $records = DynamicQrCode::query()
            ->where(function ($q) use ($ids) {
                $q->whereIn('encrypted_sku_id', $ids)
                    ->orWhereIn('encrypted_order_id', $ids);
            })
            ->get(['id', 'encrypted_sku_id', 'encrypted_order_id', 'qr_data', 'sku_id', 'qr_type']);

        $bySku = [];
        $byOrder = [];
        foreach ($records as $record) {
            if (!empty($record->encrypted_sku_id)) {
                $bySku[$record->encrypted_sku_id] = $record;
            }
            if (!empty($record->encrypted_order_id)) {
                $byOrder[$record->encrypted_order_id] = $record;
            }
        }

        foreach ($qrCodes as &$item) {
            $url = $item['qr_data'] ?? $item['data'] ?? '';
            $id = $this->extractEncryptedIdFromQrUrl($url);
            $item['encrypted_id'] = $id;
            $item['destination'] = null;

            if ($id === null) {
                continue;
            }

            $match = $bySku[$id] ?? $byOrder[$id] ?? null;
            if ($match) {
                $item['destination'] = $match->qr_data;
                $item['destination_qr_type'] = $match->qr_type;
                $item['destination_sku_id'] = $match->sku_id;
            }
        }
        unset($item);

        return $qrCodes;
    }

    private function extractEncryptedIdFromQrUrl($url): ?string
    {
        if (!is_string($url) || trim($url) === '') {
            return null;
        }

        $path = parse_url(trim($url), PHP_URL_PATH);
        if ($path === null || $path === '') {
            // Not a valid URL — still try last slash segment of raw string
            $path = trim($url);
        }

        $path = rtrim($path, '/');
        if ($path === '') {
            return null;
        }

        $parts = explode('/', $path);
        $last = end($parts);
        $last = is_string($last) ? trim($last) : '';

        return $last !== '' ? $last : null;
    }

    private function buildCompareQrSide(array $sourceUrls, array $qrCodes, array $byUrl): array
    {
        if (empty($sourceUrls)) {
            return [
                'status' => 'missing',
                'message' => 'File not uploaded yet.',
                'source_url' => null,
                'source_urls' => [],
                'qr_codes' => [],
                'by_url' => [],
            ];
        }

        $failedEntries = array_filter($byUrl, function ($entry) {
            return ($entry['status'] ?? '') !== 'success';
        });

        if (!empty($failedEntries) && count($failedEntries) === count($byUrl)) {
            return [
                'status' => 'error',
                'message' => 'QR scan failed for all files in this section.',
                'source_url' => count($sourceUrls) === 1 ? $sourceUrls[0] : null,
                'source_urls' => $sourceUrls,
                'qr_codes' => $qrCodes,
                'by_url' => $byUrl,
            ];
        }

        return [
            'status' => 'success',
            'message' => 'Scan completed successfully.',
            'source_url' => count($sourceUrls) === 1 ? $sourceUrls[0] : null,
            'source_urls' => $sourceUrls,
            'qr_codes' => $qrCodes,
            'by_url' => $byUrl,
        ];
    }
}
