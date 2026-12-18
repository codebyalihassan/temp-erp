<?php

namespace App\Http\Controllers\API;

use App\DesignerPdfLog;
use App\Http\Controllers\Controller;
use App\Http\Controllers\InvoiceController;
use App\InvoicePaymentHead;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\Invoice;
use App\Models\UsCustomer;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsShipmentTracking;
use App\Project;
use App\Referral;
use App\SkuPackingListDetail;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderPackingList;
use App\Pdf;
use App\QcReverseLog;
use App\ReferralPayoutRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DynamicQrCodeController extends Controller
{
    public function order(Request $request, $orderNo)
    {
        $refOrderId = explode('-', $orderNo)[0];
        $order = UsCustomerOrder::with([
            'order_takingDetail:id,us_customer_order_id,job_name',
            'sku_name_all:id,name,qty,order_id',
            'customer:id,company_name',
            'inv_detail:id,invoice_id,query_detail_id,json,order_no,unit_quantity',
            'inv_detail.invoice_main:id,date,po_num',
            'inv_detail.invoice_main.querymain:id,project_id',
            'inv_detail.invoice_main.querymain.project:id,project_no',
        ])
            ->select('id', 'ref_order_id', 'job_date', 'customer_id', 'invoice_detail_id', 'delivery_date')
            ->where('ref_order_id', $refOrderId)
            ->orderBy('created_at', 'desc')->first();
        if (!$order) {
            return response()->json([
                'data' => null,
                'message' => 'Order not found',
            ], 404);
        }
        $detail = $order->inv_detail->MainRfqQueryDetail;
        $finishing = getFinishesFromQueryDetail($detail);
        $extra_finishes = getExtraFinishesFromQueryDetail($detail);
        $material = getMaterialFromQueryDetail($detail);
        $noOfSku = $detail->no_of_qty;
        $dimensions = implode(' x ', json_decode($detail->dimension));
        $turnaround_time = $detail->time ?? "N/A";
        $invoiceId = $order->inv_detail->invoice_main->id;
        $encodedInvoiceId = encodeInvoiceId($invoiceId);
        $skus = $order->sku_name_all->map(function ($sku) {
            return [
                'id' => $sku->id,
                'name' => $sku->name,
                'qty' => $sku->qty,
            ];
        });
        $orderDetail = compact('finishing', 'extra_finishes', 'material', 'noOfSku', 'dimensions', 'turnaround_time', 'skus');
        $projectNo = $order->inv_detail->invoice_main->querymain->project->project_no ?? "";
        return array_merge([
            'id' => $order->id,
            'ref_order_id' => $order->ref_order_id,
            'order_no' => $order->order_ref,
            'job_name' => $order->detail->job_name,
            'project_no' => $projectNo,
            'customer_id' => $order->customer_id,
            'customer_name' => $order->customer->company_name,
        ], $orderDetail);
        return response()->json([
            'data' => $order,
            'message' => 'Order fetched successfully',
        ], 200);
    }

    
    public function getOrderDetails($orderNo)
    {
        $order = getOrderDetails($orderNo);
        if (!$order) {
            return response()->json([
                'data' => null,
                'message' => 'Order not found',
            ], 404);
        }
        return response()->json([
            'data' => $order,
            'message' => 'Order fetched successfully',
        ], 200);
    }

    
}
