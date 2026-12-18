<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncWhatsappQuoteFinishes extends Controller
{

    public function getProductCategories(Request $request)
    {
        return response()->json(DB::table("file_types")->select("id", "name", "sub_names")->whereIn("id", [1, 2, 3, 4])->get());
    }

    public function getProducts(Request $request)
    {
        $data = DB::table("us_customer_order_img")->select("id", "name as image", "img_name as name", "dimension_name as dimension","type as product_category_id")->where("status", 1);
        if($request->product_category_id){
            $data = $data->where("type", $request->product_category_id);
        }
        $data = $data->get();
        return response()->json($data);
    }

    public function getMaterials(Request $request)
    {
        $data = DB::table("us_order_materials")->select("id", "product_name as name","type as product_category_id")->where("active", 1);
        if($request->product_category_id){
            $data = $data->where("type", $request->product_category_id);
        }
        $data = $data->get();
        return response()->json($data);
    }
    public function getFinishes(Request $request)
    {
        $data = DB::table("finishing_options")
        ->join("finishing_attributes", "finishing_options.finishing_attribute", "=", "finishing_attributes.id")
        ->select("finishing_options.id", "finishing_options.name","finishing_options.display_name", "finishing_options.file_type as product_category_id", "finishing_attributes.name as attribute")
        ->where("finishing_options.status_active", 1);
        if($request->product_category_id){
            $data = $data->where("finishing_options.file_type", $request->product_category_id);
        }
        $data = $data->get();
        return response()->json($data);
    }

    public function getShipmentServices(Request $request)
    {
        $data = DB::table("ups_shipment_services")->select("id", "service",'time')->where("status", 'active')->get();
        return response()->json(["status" => 'success', "message" => "Shipment services fetched successfully","data" => $data,]);
    }

    public function attributeWiseFinishes(Request $request, $file_type)
    {
        $response = [];
        $data = DB::table("finishing_options")
        ->join("finishing_attributes", "finishing_options.finishing_attribute", "=", "finishing_attributes.id")
        ->select("finishing_options.id", "finishing_options.name", "finishing_options.file_type as product_category_id", "finishing_attributes.name as attribute")
        ->where("finishing_options.status_active", 1)
        ->where("finishing_options.file_type", $file_type)
        ->where("finishing_attributes.name", "!=", "old")
        ->get();
        foreach($data as $item){
            $response[$item->attribute][] = $item->name;
        }
        return response()->json($response);
    }
}
