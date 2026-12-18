<?php

namespace App\Http\Controllers;

use App\DynamicQrCode;
use App\Models\UsCustomerOrder;
use App\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DynamicQrCodeController extends Controller
{


    public function index(Request $request)
    {

        return view('vendor.voyager.dynamic-qr-codes.read', ['order_ref' => ""]);
    }


    public function show(Request $request, $serial)
    {
        if ($request->ajax()) {
            $order = getOrderDetails($serial);
            if (!$order) {
                return response()->json(['success' => false, 'message' => 'Order not found'], 404);
            }
            $existingQrs = DynamicQrCode::with('sku')
                ->where(function ($q) use ($order) {
                    $q->where('order_id', $order->ref_order_id);
                    if (!empty($order->id)) {
                        $q->orWhere('order_id', $order->id);
                    }
                })
                ->get();
            $html = view('vendor.voyager.dynamic-qr-codes.partials.order-content', compact('order', 'existingQrs', 'serial'))->render();
            return response()->json(['success' => true, 'html' => $html]);
        }
        if ($serial) {
            $order_ref = optional(optional(Pdf::with('usCustomerOrder:id,ref_order_id,pdf_id,job_date')->where("serial", $serial)->first())->usCustomerOrder)->order_ref;
            return view('vendor.voyager.dynamic-qr-codes.read', compact('order_ref'));
        }

        return view('vendor.voyager.dynamic-qr-codes.read', ['serial' => $serial]);
    }

    public function store(Request $request)
    {
        $payload = $request->json()->all();
        $order_id = $payload['order_id'] ?? null;

        if (!$order_id) {
            return response()->json(['success' => false, 'message' => 'Order ID is required'], 400);
        }

        // Check if QR codes already exist for this order
        $exists = DynamicQrCode::where('order_id', $order_id)->exists();
        if ($exists) {
            return response()->json(['success' => false, 'message' => 'QR codes already exist for this order'], 400);
        }

        try {
            DB::beginTransaction();

            foreach ($payload['codes'] as $codeData) {
                $qr = new DynamicQrCode();
                $qr->customer_id = $codeData['customer_id'];
                $qr->order_id = $codeData['order_id'];
                $qr->encrypted_order_id = $codeData['encrypted_order_id'];
                $qr->qr_type = $codeData['qr_type'];
                $qr->qr_data = $codeData['qr_data'];
                $qr->sku_id = $codeData['sku_id'] ?? null;
                $qr->encrypted_sku_id = $codeData['encrypted_sku_id'] ?? null;
                $qr->save();
            }

            DB::commit();

            $orderNo = UsCustomerOrder::where('id', $order_id)->first()->order_ref;

            //send message  to channel to acknowledge desiner that Qr Codes Generated
            $message = "📥QR Codes Generated\nOrder no: *$orderNo*";
            zohoCliqSendTextMessageInChannel(env("QR_CODE_CHANNEL_ID"), $message);

            // Sync with backend API
            $order_no = $payload['order_no'] ?? '';
            $order_details = getOrderDetails($order_no);

            $this->syncWithExternalBackend([
                'order_no' => $order_no,
                'qr_mode' => $payload['qr_mode'] ?? '',
                'codes' => $payload['codes'],
                'order_detail' => $order_details
            ]);

            return response()->json(['success' => true, 'message' => 'QR codes saved successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($order_id)
    {
        if (!checkUserRoles("developer")) {
            return response()->json(['success' => false, 'message' => 'You are not authorized to delete QR codes']);
        }
        try {
            DynamicQrCode::where('order_id', $order_id)->delete();
            return response()->json(['success' => true, 'message' => 'QR codes deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function searchOrderNo(Request $request)
    {
        $order_no = $request->order_no;
        $type = $request->type;

        if ($request->ajax() && $type == 'ref') {
            $order = getOrderDetails($order_no);

            if (!$order) {
                return response()->json(['success' => false, 'message' => 'Order not found'], 404);
            }

            $existingQrs = DynamicQrCode::with('sku')
                ->where(function ($q) use ($order) {
                    $q->where('order_id', $order->id);
                    if (!empty($order->ref_order_id)) {
                        $q->orWhere('order_id', $order->ref_order_id);
                    }
                })
                ->get();

            $html = view('vendor.voyager.dynamic-qr-codes.partials.order-content', compact('order', 'existingQrs'))->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'order_id' => $order->id,
                'order_ref' => $order->order_ref,
                'serial' => $order->serial
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid request'], 400);
    }

    private function syncWithExternalBackend($payload)
    {
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->post('https://dynamic-qr-backend-nu.vercel.app/api/qrcodes', $payload);
            if (!$response->successful()) {
                \Log::error('External QR Sync Failed: ' . $response->body());
            }
            return $response->successful();
        } catch (\Exception $e) {
            \Log::error('External QR Sync Exception: ' . $e->getMessage());
            return false;
        }
    }
}
