<?php

namespace App\Http\Controllers\UsCustomers;

//use App\Models\BasePrice;
use App\Models\Customer;
use App\CustomerProduct;
use App\Models\CustomerShipTo;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\LamitechBoard;
use App\Models\LamitechPattern;
use App\Models\Representative;
use App\Models\UsCusOrderDetailJobProcesses;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderPackingList;
use App\Models\WhatsappGroup;
use App\Traits\order;
use App\Traits\Whatsapp;
use App\UsCustomerOrderProduct;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use function React\Promise\all;
use App\Models\User;
use App\Models\UsOrderMaterial;

class pendingAddressController extends Controller
{
    use Whatsapp, order;

    public function index(Request $request)
    {
        $date = @$request->date_filter ?? "last_3_month";
        return $this->getOrders($date,"pending_addresses");
    }

    public function quote_price($quotations)
    {
        foreach ($quotations as $quotation) {
            $temp = 0;
            foreach ($quotation->quotation_detail as $detail) {
                $temp = $temp + ($detail->line_total);

            }
            $quotation->quoted_price = $temp;
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return string
     */

    public function send_for_approval(Request $request)
    {
        $id = $request->quotation_id;
        $quotation_send_for_approval = CrmQuotation::find($id);
        $quotation_send_for_approval->status = $request->status;
        $quotation_send_for_approval->save();
        return redirect('admin/crm-quotations')->with(['message' => 'Quotation send for aprroval', 'alert-type', 'info']);
    }

    public function download_pdf($id)
    {
        $customer_order = UsCustomerOrder::with(['order_takingDetail' => function ($query) {
            $query->with(['job_process' => function ($query1) {
                $query1->with('job_processName');
            }]);
        }])->with('usOrderImg')
            ->find($id);
        if ($customer_order->type == 1) {
            $pdf = PDF::loadView('vendor.voyager.portal_customer_order.mylor_pdf', compact('customer_order'));
        } else {
            $pdf = PDF::loadView('vendor.voyager.portal_customer_order.folding_pdf', compact('customer_order'));
        }

        return $pdf->stream($customer_order->customer->company_name . ' ORDER FORM.pdf');
    }

    public function share_on_whatsapp(Request $request)
    {
        $id = $request->order_id;
        $numbers = $request->contact_id;
        $customer_order = UsCustomerOrder::with(['order_takingDetail' => function ($query) {
            $query->with(['job_process' => function ($query1) {
                $query1->with('job_processName');
            }]);
        }])->with('usOrderImg')
            ->find($id);

        $file = "/" . $customer_order->customer->company_name . '_ORDER_FORM.pdf';

        if ($customer_order->type == 1) {
            $pdf = PDF::loadView('vendor.voyager.portal_customer_order.mylor_pdf', compact('customer_order'));
        } else {
            $pdf = PDF::loadView('vendor.voyager.portal_customer_order.folding_pdf', compact('customer_order'));
        }

        Storage::disk('order_pdf')->put($file, $pdf->output());
        $file1 = url('order_pdf/' . $customer_order->customer->company_name . '_ORDER_FORM.pdf');
        foreach ($numbers as $number) {
            $post = array(
                'number' => $number,
                "imagePath" => $file1,
                "fileName" => $customer_order->customer->company_name . '_ORDER_FORM',
                "caption" => 'text',
                'token' => 'e575949feaea3f032eef6d6fc719e709',
                'instance' => 'biotech'
            );
            $this->sendImage($post);
        }


        return redirect()->back()->with(['message' => 'Document share on WhatsApp', 'alert-type' => 'success']);


    }

    public function send_email(Request $request)
    {
        $id = $request->quotation_id;
        $quotation = CrmQuotation::find($id);
        $data["email"] = $request->get("email");
        $data["cc"] = $request->get("email_cc");
        $data["bcc"] = $request->get("email_bcc");
        $data["quotation"] = $quotation;
        $data["subject"] = 'Quotation';
        $data["client_name"] = '';
        $pdf = PDF::loadView('vendor.voyager.crm_quotation.pdf', $data);

        Mail::send('vendor.voyager.crm_quotation.email', $data, function ($message) use ($data, $pdf) {
            $message->to($data["email"], $data["client_name"])->cc($data["cc"])->cc($data["bcc"])
                ->subject($data["subject"])->attachData($pdf->output(), "quotation.pdf");
            $message->from('quotation@biotecherp.work', 'Biotech Customer Quotation');

        });
        return redirect('admin/crm-order-taking-forms')->with(['message' => 'Mail sent', 'alert-type' => 'success']);
    }


    public function create_order(Request $request)
    {
        $type = $request->img;
        $orderimg = UsCustomerOrderImg::where('type', $type)->get();
        $customers = Customer::where('type', 'usa')->get();
        $boards = LamitechBoard::all();
        $patterns = LamitechPattern::all();
        $sale_represents = Representative::where('type', 'us')->get();;
        $orderId = UsCustomerOrder::max('ref_order_id');

        if ($type == 1) {
            return view('vendor.voyager.portal_customer_order.create2', compact('customers', 'boards', 'patterns'
                , 'sale_represents', 'orderId', 'orderimg', 'type'));
        } else {

            return view('vendor.voyager.portal_customer_order.create', compact('customers', 'boards', 'patterns'
                , 'sale_represents', 'orderId', 'orderimg', 'type'));
        }

    }

    public function order_takingFormSelection($id)
    {
        $crm_order_taking_formselect = CrmOrderTakingForm::where('customer_id', $id)->where('quotation_status', 0)->with('order_takingDetail')->get();
        return json_encode($crm_order_taking_formselect);
    }


    public function select_order(Request $request)
    {

        $crm_quotation_ref_no = CrmQuotation::max('quotation_ref_no');
        $crm_quotation_ref_no = $crm_quotation_ref_no + 1;
        $id = $request->order_taking_form_id;
        $crm_order_taking_form = CrmOrderTakingForm::with('order_takingDetail')->with('customer')->with('sale_represent')->find($id);
        return view('vendor.voyager.crm_quotation.select_order', compact('crm_quotation_ref_no', 'crm_order_taking_form'));

    }


    public function order_taking($id)
    {
        $crm_order_taking_form = CrmOrderTakingForm::with('order_takingDetail')->with('customer')->with('sale_represent')->find($id);
        return json_encode($crm_order_taking_form);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */

//    otf stands for order taking form
    public function store(Request $request)
    {
        $glass = json_encode($request->glass);
        $past = json_encode($request->past);
        $first = json_encode($request->first);
        $sku_name = json_encode($request->sku_name);
        $sku_qty = json_encode($request->sku_qty);
        foreach ($request->dimensionall as $as) {
            $b = $as;
            $arr[] = $b;

        }
        $dimension = json_encode($arr);

        $orderId = UsCustomerOrder::max('ref_order_id');

        $order_taking = new UsCustomerOrder();

        $orderform_id = $orderId + 1;
        $order_taking->ref_order_id = $orderform_id;
        $order_taking->job_date = $request->job_date;
        $order_taking->expected_delivery_date = $request->expected_delivery_date;
        $order_taking->customer_id = $request->customer_id;
        $order_taking->sale_representative_id = $request->sale_representative_id;
        $order_taking->special_requirement = $request->special_requirement;
        $order_taking->dimension = $dimension;
        $order_taking->image = $request->img2;
        $order_taking->glass = $glass;
        $order_taking->cut = $request->cut;
        $order_taking->pasting = $past;
        $order_taking->bossing = $request->bossing;
        $order_taking->first = $first;
        $order_taking->color = $request->color;
        $order_taking->type = $request->type;
        $order_taking->unit = $request->radio;
        $order_taking->sku_name = $sku_name;
        $order_taking->sku_qty = $sku_qty;
        if ($request->thickness) {
            $order_taking->thickness = $request->thickness;
        }
        if ($request->order_urgency) {
            $order_taking->order_urgency = $request->order_urgency;
        }
        if ($request->child_resistant) {
            $order_taking->child_resistant = $request->child_resistant;
        }
        if ($request->tear_notch) {
            $order_taking->tear_notch = $request->tear_notch;
        }
        if ($request->zipper) {
            $order_taking->zipper = $request->zipper;
        }
        if ($request->hanghole) {
            $order_taking->hanghole = $request->hanghole;
        }
        if ($request->hole) {
            $order_taking->hole = $request->hole;
        }
        if (@$request->layer_no) {
            $order_taking->layer_no = $request->layer_no;
        }
        if ($request->layer) {
            $order_taking->layer = json_encode($request->layer);
        }
        if ($request->unit) {
            $order_taking->unit = $request->unit;
        }
        $order_taking->save();
        foreach ($request->job_name as $key => $job_name) {

            $order_taking_details = new UsCustomerOrderDetails();
            $order_taking_details->job_name = $job_name;
            $order_taking_details->us_customer_order_id = $order_taking->id;
            if (@$request->job_type[$key]) {
                $order_taking_details->job_type = $request->job_type[$key];
            }
            if (@$request->board_id[$key]) {
                $order_taking_details->board_id = $request->board_id[$key];
            }
            if (@$request->pattern_id[$key]) {
                $order_taking_details->pattern_id = $request->pattern_id[$key];
            }
            if (@$request->gram[$key]) {
                $order_taking_details->gram = $request->gram[$key];
            }
            $order_taking_details->benchMark_sample = $request->benchMark_sample[$key];

            $order_taking_details->save();
        }

        return redirect('admin/us-customer-order')->with(['message' => 'Order Generated Successfully', 'alert-type' => 'success']);


    }


    public function approve_by_customer(Request $request)
    {

        $quotation = CrmQuotation::find($request->quotation_id);

        $quotation->approve_by_cus = 1;
        $quotation->save();
        return redirect('admin/crm-order-taking-forms')->with(['message' => 'Quotation Approved By Customer', 'alert-type' => 'success']);
    }

    public function update(Request $request, $id)
    {
        $glass = json_encode($request->glass);
        $past = json_encode($request->past);
        $first = json_encode($request->first);
        $sku_name = json_encode($request->sku_name);
        $sku_qty = json_encode($request->sku_qty);
        foreach ($request->dimensionall as $as) {
            $b = $as;
            $arr[] = $b;

        }
        $dimension = json_encode($arr);

        $order_taking = UsCustomerOrder::find($id);

        $order_taking->expected_delivery_date = $request->expected_delivery_date;
        $order_taking->customer_id = $request->customer_id;
        $order_taking->sale_representative_id = $request->sale_representative_id;
        $order_taking->special_requirement = $request->special_requirement;
        $order_taking->glass = $glass;
        $order_taking->cut = $request->cut;
        $order_taking->pasting = $past;
        $order_taking->bossing = $request->bossing;
        $order_taking->first = $first;
        $order_taking->color = $request->color;
        $order_taking->dimension = $dimension;
        $order_taking->image = $request->img2;
        $order_taking->unit = $request->radio;
        $order_taking->sku_name = $sku_name;
        $order_taking->sku_qty = $sku_qty;
        if ($order_taking->new_status == 3) {
            $order_taking->new_status = 2;
        }

        if ($request->thickness) {
            $order_taking->thickness = $request->thickness;
        }
        if ($request->order_urgency) {
            $order_taking->order_urgency = $request->order_urgency;
        } else {
            $order_taking->order_urgency = 0;
        }
        if ($request->child_resistant) {
            $order_taking->child_resistant = $request->child_resistant;
        } else {
            $order_taking->child_resistant = 0;
        }
        if ($request->tear_notch) {
            $order_taking->tear_notch = $request->tear_notch;
        } else {
            $order_taking->tear_notch = 0;
        }
        if ($request->zipper) {
            $order_taking->zipper = $request->zipper;
        } else {
            $order_taking->zipper = 0;
        }
        if ($request->hanghole) {
            $order_taking->hanghole = $request->hanghole;
        } else {
            $order_taking->hanghole = 0;
        }
        if ($request->hole) {
            $order_taking->hole = $request->hole;
        }
        if ($request->layerno) {
//            dd(layerno);
            $order_taking->layer_no = $request->layerno;
        }
        if ($request->layer) {
            $order_taking->layer = json_encode($request->layer);
        }
        if ($request->unit) {
            $order_taking->unit = $request->unit;
        }

        $order_taking->save();
        $i = 0;
        foreach ($request->job_name as $key => $job_name) {

            if ($request->detail_id[$key] != null) {
                $order_taking_detail_id[$i] = $request->detail_id[$key];

                $order_taking_details = UsCustomerOrderDetails::find($request->detail_id[$key]);
//                dd($order_taking_details,$job_name);
                $order_taking_details->job_name = $job_name;
                $order_taking_details->us_customer_order_id = $order_taking->id;
                if (@$request->job_type[$key]) {
                    $order_taking_details->job_type = $request->job_type[$key];
                }
                if (@$request->board_id[$key]) {
                    $order_taking_details->board_id = $request->board_id[$key];
                }
                if (@$request->pattern_id[$key]) {
                    $order_taking_details->pattern_id = $request->pattern_id[$key];
                }

//                $order_taking_details->unit_quantity = $request->unit_quantity[$key];
                if (@$request->gram[$key]) {
                    $order_taking_details->gram = $request->gram[$key];
                }
                $order_taking_details->benchMark_sample = $request->benchMark_sample[$key];
                $order_taking_details->save();
                $i++;
            } else {
                $order_taking_details = new UsCustomerOrderDetails();

                $order_taking_details->job_name = $job_name;
                $order_taking_details->us_customer_order_id = $order_taking->id;
                $order_taking_details->job_type = $request->job_type[$key];
                $order_taking_details->board_id = $request->board_id[$key];
                if ($request->pattern_id[$key]) {
                    $order_taking_details->pattern_id = $request->pattern_id[$key];
                }

//                $order_taking_details->unit_quantity = $request->unit_quantity[$key];

                if ($request->gram[$key]) {
                    $order_taking_details->gram = $request->gram[$key];
                }
                $order_taking_details->benchMark_sample = $request->benchMark_sample[$key];
                $order_taking_details->save();

                $order_taking_detail_id[$i] = $order_taking_details->id;
                $i++;
            }
        }

        return redirect('admin/us-customer-order')->with(['message' => 'Order Updated Successfully', 'alert-type' => 'success']);

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        $id = $request->order_taking_id;
        $order_taking = UsCustomerOrder::with('order_takingDetail')->find($id);
        $order_taking_detail = UsCustomerOrderDetails::with('job_process')->where('us_customer_order_id', $order_taking->id)->get();
        if ($order_taking->order_quotation == null) {

            if ($order_taking_detail) {
                foreach ($order_taking_detail as $detail) {
                    foreach ($detail->job_process as $process) {
                        ($process->delete());
                    }
                    $detail->delete();
                }

            }

        } else {

            if ($order_taking_detail) {
                foreach ($order_taking_detail as $detail) {
                    foreach ($detail->job_process as $process) {
                        ($process->delete());
                    }
                    $detail->delete();
                }

            }


        }
        $order_taking->delete();

        return redirect('admin/us-customer-order')->with(['message' => 'Deleted Successfully', 'alert-type' => 'error']);

    }

    public function send_for_approval_order($id)
    {


        $data = UsCustomerOrder::find($id);
        $data->new_status = 1;
        $data->save();
        return redirect('admin/us-customer-order')->with(['message' => 'Send for Approval Successfully', 'alert-type' => 'success']);
    }

    public function send_for_production(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        $order->special_requirement = $request->special_requirement;

        $invoice = InvoiceDetail::find($order->invoice_detail_id);
        $order_talking = json_decode($invoice->json);
        $order_talking->thickness_micro = @$request->micro[0][0];
        $order_talking->thickness_mil = @$request->mil[0][0];
        $order_talking->sku_name = json_encode($request->sku_name);
        $invoice->json = json_encode($order_talking);

        $invoice->save();

        $order->sku_name = json_encode($request->sku_name);
        $order->country = $request->imageid;
        $oldShippingId = (int) $order->shipping_id;
        $order->shipping_id = $request->shipping_id;
        $order->new_status = 3;
        $order->job_date = date('Y-m-d');
        $order->thickness_micro = @$request->micro[0][0];
        $order->thickness_mil = @$request->mil[0][0];
        $order->save();
        if ((int) $order->shipping_id > 0 && function_exists('replaceOrderShipmentAddress')) {
            replaceOrderShipmentAddress((int) $order->id, (int) $order->shipping_id, $oldShippingId);
        }
        return redirect('admin/customer-orders')->with(['message' => 'Send for Production Successfully', 'alert-type' => 'success']);
    }

    public function change_address(Request $request, $id)
    {

        $data = UsCustomerOrder::find($id);

        $shipto = CustomerShipTo::where('customer_id', $data->customer_id)->get();


        $pdf = \App\Pdf::find($data->pdf_id);
        $invoice = Invoice::find($pdf->invoice_id);
        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();
        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        return view('vendor.voyager.portal_customer_order.confirm_address', compact('pdf', 'shipto', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'invoice', 'data'));

    }

    public function change_address_update(Request $request, $id)
    {
        $data = UsCustomerOrder::find($id);
        $oldShippingId = (int) $data->shipping_id;
        $data->shipping_id = $request->shipping_id;
        $data->change_shipment = $request->change_shipment;
        $data->shipment_status = 1;
        $data->save();
        if ((int) $data->shipping_id > 0 && function_exists('replaceOrderShipmentAddress')) {
            replaceOrderShipmentAddress((int) $data->id, (int) $data->shipping_id, $oldShippingId);
        }
        return redirect('admin/customer-orders')->with(['message' => 'Address Change Successfully', 'alert-type' => 'success']);
    }

}
