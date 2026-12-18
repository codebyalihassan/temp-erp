<?php

namespace App\Http\Controllers\UsCustomers;

//use App\Models\BasePrice;
use App\Models\Customer;
use App\CustomerProduct;
use App\Models\LamitechBoard;
use App\Models\LamitechPattern;
use App\Models\Representative;
use App\Models\UsCusOrderDetailJobProcesses;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use App\Models\WhatsappGroup;
use App\Traits\Whatsapp;
use App\UsCustomerOrderProduct;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use phpseclib3\Crypt\Common\AsymmetricKey;
use function React\Promise\all;
use Carbon\Carbon;


class UsCustomerOrderController extends Controller
{
    use Whatsapp;

    public function index()
    {
        $us = UsCustomerOrderImg::all();
        if (Auth::user()->hasRole('director')) {
            $order_takings = UsCustomerOrder::where('type', 1)->where('new_status', '!=', 3)->orderBy('id', 'desc')->get();
        } else {
            $order_takings = UsCustomerOrder::where('type', '!=', 5)->where('new_status', '!=', 3)->orderBy('id', 'desc')->get();
        }
        if (auth()->user()->id == 12 || auth()->user()->hasRole('admin')) {

        } else {
            return redirect('/admin/portal-complete-orders');
        }
        $whatsapp_group = WhatsappGroup::where('name', 'order_share_on_whatsapp')->where('is_active', 1)->first();
        $numbers = (@$whatsapp_group->groupDetails);

        return view('vendor.voyager.us_customer_order.browse', compact('order_takings', 'numbers'));
    }

    public function reverseOrderToPending($order_id)
    {

        $user = Auth::user();
        if ($user->hasRole('admin')) {
            $us_customer_order = \App\Models\UsCustomerOrder::where('id', $order_id)->first();
            if ($us_customer_order->new_status == 3) {
                $us_customer_order->new_status = 0;
                $us_customer_order->on_hold = 0;
                $us_customer_order->hold_reason = null;
                $invoice = Invoice::whereHas("estimate_detail", function ($q) use ($us_customer_order) {
                    $q->where("id", $us_customer_order->invoice_detail_id);
                })->first();
                if ($invoice) {
                    $invoice->last_production_time = null;
                    $invoice->save();
                }
                $us_customer_order->save();
                return response()->json(['code' => true, 'message' => 'Order send to Pending Orders.']);
            } else {
                // $pdf = \App\Pdf::find($us_customer_order->pdf_id);
                // $pdf->ap_status = 0;
                // $pdf->server_source_file = null;
                // $pdf->save();
                // $us_customer_order->is_reversed = 1;
                // $us_customer_order->save();
                return response()->json(['code' => true, 'message' => 'Order Reversed Success']);
            }
        } else {
            return response()->json(['code' => false, 'message' => 'You are not Authorized to do this.']);
        }
    }
    public function show($id)
    {

        $order_taking = UsCustomerOrder::with(['order_takingDetail' => function ($query) {
            $query->with(['job_process' => function ($query1) {
                $query1->with('job_processName');
            }]);
        }])->with('usOrderImg')
            ->find($id);

        if ($order_taking->type == 1) {
            return view('vendor.voyager.us_customer_order.readmylor', compact('order_taking'));

        } elseif ($order_taking->type == 5) {
            return view('vendor.voyager.us_customer_order.readquery', compact('order_taking'));
        } else {
            return view('vendor.voyager.us_customer_order.read', compact('order_taking'));
        }
//        dd($order_taking);
//        $job_processes=BasePrice::where('type','finshing')->orwhere('type','finshing-1')->orwhere('type','finshing-emb')->orwhere('type','printing')->get();
    }
    public function reverseOrderToArtworkQC($order_id)
    {

        $user = Auth::user();
        if ($user->hasRole('admin')) {
            $us_customer_order = \App\Models\UsCustomerOrder::where('id', $order_id)->first();
            $pdf = \App\Pdf::find($us_customer_order->pdf_id);
            $pdf->ap_status = 1;
            $pdf->server_source_file = null;
            $pdf->save();
            $us_customer_order->new_status = 0;
            $us_customer_order->save();
            return response()->json(['code' => true, 'message' => 'Order Reversed Success']);
        } else {
            return response()->json(['code' => false, 'message' => 'You are not Authorized to do this.']);
        }
    }

    public function getOrderDetails($order_ref_id)
    {

        $us_customer_order = DB::table('us_customer_order')->where('ref_order_id', $order_ref_id)->first();
        $us_order_packing_list = [];
        if ($us_customer_order) {
            $order_id = $us_customer_order->id;
            $us_order_packing_list = UsOrderPackingList::where('order_id', 'like', '%' . $order_id . '%')->get();

            foreach ($us_order_packing_list as $packing_list) {

                $us_shipment_tracking = UsShipmentTracking::forPackingList((int) $packing_list->id)->first();
                if ($us_shipment_tracking) {
                    $packing_list->us_shipment_tracking = $us_shipment_tracking;
                }
            }
        }


        $view = View('vendor.voyager.us_customers.get_order_detail', compact('us_customer_order', 'us_order_packing_list'));
        return $view;
    }


}
