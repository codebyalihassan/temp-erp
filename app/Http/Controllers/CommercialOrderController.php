<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use App\CommercialOrder;
use App\CommercialOrderDetail;
use App\Project;
use App\Services\Zoho\ZohoEstimateService;
use App\Services\Zoho\ZohoProjectService;
use App\Traits\CommercialOrderTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use function PHPUnit\Framework\returnArgument;

class CommercialOrderController extends Controller
{
    use CommercialOrderTrait;

    public $zohoEstimateService;
    public $zohoProjectService;

    public function __construct()
    {
        $this->zohoEstimateService = new ZohoEstimateService();
        $this->zohoProjectService = new ZohoProjectService();
    }

    protected $qty_ids = [];

    public function index(Request $request)
    {
        if (isset($request->shipment)) {
            return $this->checkShipmentOptions($request->shipment);
        }
        return redirect()->route('voyager.us-customer-order-latests.index');
        if (!Auth::user()->hasRole("admin")) {
            return redirect(url("/admin/us-customer-order-latests"));
        }
        $all = CommercialOrder::with('customer', 'order_Detail', 'sale_represent');
        $created = (clone $all)->where("status", 0)->get();
        $pending_sup = (clone $all)->whereIn("status", [1, 2, 3])->get();
        $quote_created = (clone $all)->where("status", 4)->get();
        $estimate = (clone $all)->where("status", 5)->get();
        $cancel = (clone $all)->where("status", 6)->get();
        $all = $all->get();
        return view('vendor.voyager.commercial-orders.browse', compact("created", "pending_sup", "quote_created", "estimate", "cancel", "all"));
    }

    public function create()
    {
        if (checkUserRoles("admin")) {
            $customers = Customer::with("customer_ship_to")->get();
            $sale_represents = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->get();

            $categories = CommercialOrderCategory::with("detail")->get();
            $products = CommercialOrderProduct::all();
            return view("vendor.voyager.commercial-orders.create", compact('customers', "sale_represents", 'products', 'categories'));

        } else {
            return redirect(ur("admin/projects"))->with(["alert-type" => "warning", "message" => "Select Project First"]);
        }
    }

    public function store(Request $request)
    {
        return response($this->storeAndUpdate($request));
    }

    public function show($id)
    {
        $estimate_invoice = UsEstimateInvoice::where("invoice_type", 1)->where("po_num", $id)->first("id");
        if ($estimate_invoice) {
            $url = "/admin/view_order/{$estimate_invoice->id}";
            return redirect(url($url));
        }
        $commercial_order = CommercialOrder::with('customer', 'order_Detail', 'sale_represent')->find($id);

        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $categories = CommercialOrderCategory::with("detail")->get();
        $products = CommercialOrderProduct::all();
        $read = $proceed = true;
        return view("vendor.voyager.commercial-orders.create", compact('read', 'proceed', 'commercial_order', 'customers', "sale_represents", 'products', 'categories'));
    }

    public function edit($id)
    {
        $commercial_order = CommercialOrder::with('customer', 'order_Detail', 'sale_represent')->find($id);
        if ($commercial_order->status != 0) {
            return redirect(url("/admin/commercial-orders/{$id}"));
        }
        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $categories = CommercialOrderCategory::with("detail")->get();
        $products = CommercialOrderProduct::all();
        return view("vendor.voyager.commercial-orders.create", compact('commercial_order', 'customers', "sale_represents", 'categories', 'products'));
    }

    public function update(Request $request, $id)
    {
        return response($this->storeAndUpdate($request, $id));
    }

    public function quote(Request $request, $id)
    {
        $commercial_order = CommercialOrder::with('customer', 'order_Detail.customer_ship_to', 'sale_represent')->find($id);
        return view("vendor.voyager.commercial-orders.quote", compact('commercial_order'));
    }


    public function estimate_invoice(Request $request, $id)
    {
        $customers = Customer::all();
        $query = CommercialOrder::with('order_Detail')->find($id);
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();

        return view('vendor.voyager.commercial-orders.estimate-invoice', compact('customers', 'query', 'sale_represents'));
    }

    public function create_estimate_invoice(Request $request, $id)
    {
        if (isset($request->editid)) {
            foreach ($request->editid as $key => $editid) {
                $data = CommercialOrderDetail::find($editid);
                $data->project_name = $request->job_name[$key];
                $data->save();
            }
        }

        $checkbox = $request->checkbox0;
        if (!$checkbox) {
            return redirect("/admin/commercial-orders/$id/estimate-invoice");
        }
        $checkBoxTier = $request->checkboxtier;

        $maxId = UsEstimateInvoice::max('id');
        $quotation = CommercialOrder::find($id);
        $orders = CommercialOrderDetail::whereIn('id', $checkbox)->get();

        $customers = Customer::where('type', 'usa')->get();
        return view('vendor.voyager.commercial-orders.create-estimate-invoice', compact('quotation', 'customers', 'maxId', 'id', 'orders', 'checkBoxTier'));
    }

    public function store_estimate_invoice(Request $request, $id)
    {
        $mainquery = CommercialOrder::find($request->id);
        DB::beginTransaction();
        try {
            $us_customer_inv = new UsEstimateInvoice();
            $us_customer_inv->inv_type = "estimate";
            $sale_person = User::where('name', $request->sale_person)->first();
            $us_customer_inv->sale_rep = @$sale_person->id;
            $us_customer_inv->customer_id = $request->customer_id;
            $us_customer_inv->banks = $request->bank;
            $us_customer_inv->payment_terms = @$request->payment_terms;
            $us_customer_inv->ship_to = null;
            $time = date('H:i:s');
            $date = $request->date;
            $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
            $us_customer_inv->date = $combinedDT;
            $us_customer_inv->sale_person = $sale_person->name;
            $us_customer_inv->po_num = $request->id;
            $us_customer_inv->ship_via = "air";
            $us_customer_inv->sub_total = $request->sub_total;
            $us_customer_inv->tax_per = 0;
            $us_customer_inv->tax = 0;
            $us_customer_inv->discount_amount = 0;
            $us_customer_inv->total = $request->total;
            $us_customer_inv->terms = null;
            $us_customer_inv->json = json_encode($mainquery);
            $us_customer_inv->invoice_type = 1;
            $us_customer_inv->save();

            foreach ($request->heading as $key => $heading) {
                $us_customer_inv_detail = new UsEstimateInvoiceDetails();
                $us_customer_inv_detail->invoice_id = $us_customer_inv->id;
                $us_customer_inv_detail->heading = $heading;
                $us_customer_inv_detail->detail = $request->detail[$key];
                $us_customer_inv_detail->unit_quantity = $request->unit_quantity[$key];
                $us_customer_inv_detail->unit_price = $request->unit_price[$key];
                $us_customer_inv_detail->line_total = $request->line_total[$key];
                $us_customer_inv_detail->query_detail_id = $request->detailid[$key];
                $data = CommercialOrderDetail::with('subcategory', 'product', 'customer_ship_to')->find($request->detailid[$key]);
                $us_customer_inv_detail->json = json_encode($data);
                $us_customer_inv_detail->save();
            }
            $mainquery->status = 5;
            $mainquery->save();

//            $this->zohoEstimateService->sendEstimateInvoicesToZohoEstimate($us_customer_inv->id);



            DB::commit();

            return redirect('admin/us-estimate-invoice')->with(['message' => 'Successfully Saved', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            dd($e, 'as');
            return view('errors.404');
        }
    }


    public function calculate_price(Request $request, $id)
    {
        $commercial_order = CommercialOrder::with('customer', 'order_Detail', 'sale_represent')->find($id);
//        dd($commercial_order);
        if ($commercial_order->status > 3) {
            return redirect("admin/commercial-orders/$id/view-prices");
        }
        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $categories = CommercialOrderCategory::with("detail")->get();
        $products = CommercialOrderProduct::all();
        $read = $calculate_price = true;
        return view("vendor.voyager.commercial-orders.create", compact('calculate_price', 'read', 'commercial_order', 'customers', "sale_represents", 'products', 'categories'));
    }

    public function view_prices(Request $request, $id)
    {
        $commercial_order = CommercialOrder::with('customer', 'order_Detail', 'sale_represent')->find($id);

        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $categories = CommercialOrderCategory::with("detail")->get();
        $products = CommercialOrderProduct::all();
        $read = $calculate_price = $view_prices = true;
        return view("vendor.voyager.commercial-orders.create", compact('view_prices', 'calculate_price', 'read', 'commercial_order', 'customers', "sale_represents", 'products', 'categories'));
    }

    public function proceed(Request $request, $id)
    {
        $commercial_order = CommercialOrder::find($id);
        if ($commercial_order) {
            $commercial_order->status = 2;
            $commercial_order->save();
            return redirect(url("/admin/us-customer-order-latests"))->with(["alert-type" => "success", "message" => "Query Proceed"]);
        }
        return redirect()->back()->with(["alert-type" => "error", "message" => "Query Not Found"]);
    }

    public function store_calculate_price(Request $request, $id)
    {
        if (in_array(0, $request->markup1) || in_array(0, $request->markup2) || in_array(0, $request->markup3)) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Please Enter Correct Markup"]);
        }
        $commercialOrder = CommercialOrder::find($id);
        if (!in_array($commercialOrder->status, [2, 3])) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Prices Already Calculated"]);
        }
        if (!$commercialOrder) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Query Not Found"]);
        }
        if (!empty($request->order_id)) {
            if (is_array($request->order_id)) {
                if (count($request->order_id)) {
                    foreach ($request->order_id as $key => $order_id) {
                        $commercialOrderDetail = CommercialOrderDetail::where("commercial_order_id", $id)->where("id", $order_id)->first();
                        if ($commercialOrderDetail) {
                            $shipmentCost = [$request->shipment_cost1[$key], $request->shipment_cost2[$key], $request->shipment_cost3[$key]];
                            $markup = [$request->markup1[$key], $request->markup2[$key], $request->markup3[$key]];
                            $commercialOrderDetail->shipment_cost = json_encode($shipmentCost);
                            $commercialOrderDetail->markup = json_encode($markup);
                            $commercialOrderDetail->save();
                        } else {
                            return redirect()->back()->with(["alert-type" => "error", "message" => "Commercial Order '" . $order_id . "' Not found"]);
                        }
                    }
                    $commercialOrder->status = 4;
                    $commercialOrder->save();
                    return redirect("admin/us-customer-order-latests")->with(["alert-type" => "success", "message" => "Prices Update Successfully"]);
                }
            }
        }
        return redirect()->back()->with(["alert-type" => "error", "message" => "No Projects Found"]);
    }

    public function dublicateCommercialOrder($id,$serial)
    {
        DB::beginTransaction();
        try{
            $project = Project::where("serial",$serial)->first();
            if(!$project){
                return redirect()->back()->with(["alert-type" => "error", "message" => "Project Not Found"]);
            }
            $commercial_order = CommercialOrder::find($id);
            $maxId = CommercialOrder::max('id');

            $duplicated_order = new CommercialOrder();
            $duplicated_order->id = $maxId + 1;
            $duplicated_order->sale_represent_id = $commercial_order->sale_represent_id;
            $duplicated_order->customer_id = $commercial_order->customer_id;
            $duplicated_order->date = date('Y-m-d');
            $duplicated_order->status = 0;
            $duplicated_order->project_id = $project->id;
            $duplicated_order->save();


            $original_details = $commercial_order->order_Detail;

            foreach ($original_details as $original_detail) {
                $duplicated_detail = new CommercialOrderDetail();
                $duplicated_detail->commercial_order_id = $duplicated_order->id;
                $duplicated_detail->sub_category_id = @$original_detail->sub_category_id;
                $duplicated_detail->project_name = @$original_detail->project_name;
                $duplicated_detail->no_of_sku = @$original_detail->no_of_sku;
                $duplicated_detail->sku_name = @$original_detail->sku_name;
                $duplicated_detail->sku_qty = @$original_detail->sku_qty;
                $duplicated_detail->printing_option_check = @$original_detail->printing_option_check;
                $duplicated_detail->board_id = @$original_detail->board_id;
                $duplicated_detail->shipping_id = @$original_detail->shipping_id;
                $duplicated_detail->product_data = @$original_detail->product_data;
                $duplicated_detail->product_cost = @$original_detail->product_cost;
                $duplicated_detail->shipment_options = @$original_detail->shipment_options;
                $duplicated_detail->save();

            }
            DB::commit();
            return redirect()->back()->with(['message' => 'Order Dublicated Successfully', 'alert-type' => 'success']);

        }catch (\Exception $e){
            DB::rollback();
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    protected function checkShipmentOptions($id)
    {
        $commercialDetail = CommercialOrderDetail::with("customer_ship_to")->find($id);
        $qty = json_decode($commercialDetail->sku_qty);
        $printingOptions = json_decode($commercialDetail->printing_option_check);
        $zip = $commercialDetail->customer_ship_to->zipcode;
        $state = $commercialDetail->customer_ship_to->state;
        $productData = get_object_vars(json_decode($commercialDetail->product_data));
        foreach ($qty as $single_qty) {
            $options = array_merge($printingOptions, [$single_qty]);
            $options = $this->getOptionsFromIDs($productData, $options);
            return $this->getShipmentCost($commercialDetail->board_id, $options, $state, $zip);
        }
    }

}
