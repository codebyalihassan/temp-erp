<?php

namespace App\Http\Controllers;

use App\AdminSetting;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Pdf;
use App\Traits\order;
use App\UpsShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RealtimePricingController extends Controller
{
    use order;

    private $controllerl;

    public function __construct()
    {
        $this->controllerl = app(UsCustomerOrderControllerl::class);
    }
    public function index(Request $request)
    {
        $allnew = UsCustomerOrderImg::where('status', 1)->get();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $quotesCreated = UsCustomerOrderLastest::whereIn("status_order", [4, 5])->orderBy("id", "desc")->get();
        $customer_id = 1;

            $cads = Pdf::with(["manual_design:id,cad_id,name"])
                ->selectRaw("
        id,product,product_type,cad_no,cad_id,name,
        CASE
            WHEN JSON_VALID(dimension) THEN
                CONCAT_WS(',',
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[0]')),
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[1]')),
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[2]')),
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[3]'))
                )
            ELSE '0,0,0'
        END as dimension
    ")
                ->where("customer_id", $customer_id)
                ->where("dieline_type", 1)
                ->whereNotNull("product_type")
                ->whereNotNull("product")
                ->get();
            $manual_design = DB::table("pdfs")->select("id", "cad_id", "name", "product")
                ->where("customer_id", $customer_id)
                ->where("design_type", 'Design_Manual')
                ->whereNotNull("product_type")
                ->whereNotNull("product")
                ->whereNotNull("file")
                ->get();



        return view('vendor.voyager.projects.create-rfq', compact(
            'allnew',
            'ups_shipment_services',
            'sale_represents',
            // "serial",
            // "project",
            "cads",
            "quotesCreated",
            "manual_design"
        ));
    }

    public function store(Request $request)
    {
        $id = 12663;
        $query = UsCustomerOrderLastest::with("order_Detail")->where("id", $id)->orderBy('id', 'desc')->first();
        $order_detail_ids = [];
        foreach ($request->job_name as $key => $name) {
            // $key = $key +2;
            $detail_id = @$query->order_Detail[$key]->id;
            $order_detail_ids[] = $detail_id;
        }
        $__filtered = array_filter($order_detail_ids, function ($value) {
            return !is_null($value);
        });
        UsCustomerOrderLatestDetails::whereNotIn('id', $__filtered)->where('us_customer_order_id', $id)->delete();
        $request->merge(['order_detail_ids' => $order_detail_ids]);
        $request->merge(['status_active' => 0]);
        $request->merge(['save_type' => "save_and_proceed"]);
        $response = $this->controllerl->storeAndUpdate($request, $id)->getData();
        if($response->success){
            

            
                $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
                $admin_setting = AdminSetting::select('status')->where('name', 'query_folding_carton_new_view')->first();
                
                if ($admin_setting->status == 0 && $order_taking->order_Detail[0]->type == 1 && $order_taking->id > 3100) {
                    $response = $this->calculate_rate($order_taking);
                    if (is_array($response) && !$response['status']) {
                        return [
                            'message' => $response['message'],
                            'success' => false
                        ];
                    }
                    $this->shipment_cost2($order_taking);
                    $data = [];
                    return [
                        'success' => true,
                        'data' => $data
                    ];
                } else {
                    $this->weight_calculate($order_taking);
                    $this->shipment_cost2($order_taking);
                    $projects = [];
                    foreach ($order_taking->order_Detail as $detail) {
                        $weight = $detail->weight;
                        $singleProject = ['name'=>$detail->job_name];
                        foreach($detail->unit_price as $key => $price){
                            $tier = 'tier'.($key+1);
                            $qty = $detail->qty[$key];
                            $cost_per_kg = ($weight > 0) ? (int)($price / $weight * 1000) : 0;
                            $singleProject[$tier.'_qty'] = $qty;
                            $singleProject[$tier.'_unit_cost'] = round($price,3);
                            $singleProject[$tier.'_estimate'] = (int)($price * $qty);
                            $singleProject[$tier.'_cost_per_kg'] = $cost_per_kg;
                        } 
                        $projects[] = $singleProject;
                    }

                    $data = [];
                    return [
                        'success' => true,
                        'projects' => $projects
                    ];
                }
        }else{
            return response()->json([
                'success' => false,
                'message' => $response->message,
            ]);
        }
        
    }

}
