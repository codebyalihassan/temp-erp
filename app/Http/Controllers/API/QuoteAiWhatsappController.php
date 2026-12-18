<?php

namespace App\Http\Controllers\API;

use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Http\Controllers\CustomQuoteController;
use App\Http\Controllers\UsCustomers\UsCustomerOrderLatest;
use App\Models\FileType;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\QueryDetailFinishing;
use App\SkuName;
use App\Traits\order;
use App\UpsShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class QuoteAiWhatsappController extends Controller
{
    use order;

    protected $CustomQuoteController;
    public function __construct()
    {
        $this->CustomQuoteController = new CustomQuoteController();
    }
    public function getPriceForWhatsapp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file_type'           => 'required|exists:file_types,id',
            'product_id'          => 'required|exists:us_customer_order_img,id',
            'material_id'         => 'required|exists:us_order_materials,id',

            'quantities'          => 'required|array',
            'quantities.*'        => 'required|numeric|min:1',

            'dimensions'          => 'required|array',
            'dimensions.*'        => 'required|numeric|min:0',

            'finishes'            => 'required|array',
            'finishes.*.id'       => 'required|exists:finishing_options,id'
        ]);


        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        $fileType = FileType::find($request->file_type);
        $product = UsCustomerOrderImg::find($request->product_id);
        if($product->type != $fileType->id){
            return response()->json([
                'status' => "false",
                'message' => 'Product is not belong to Category',
            ], 404);
        }
        $material = UsOrderMaterial::find($request->material_id);
        if($material->type != $fileType->id){
            return response()->json([
                'status' => "false",
                'message' => 'Material is not belong to Category',
            ], 404);
        }

        $finishingIds = array_column($request->finishes, 'id');
        $finishings = FinishingOption::whereIn('id', $finishingIds)->pluck('file_type','id')->toArray();
        $fileTypeId = $fileType->id;
        $filtered = array_filter($finishings, function ($value) use ($fileTypeId) {
            return $value !== $fileTypeId;
        });
        if(count($filtered) > 0){
            $finishingIds = implode(", ", array_keys($filtered));
            return response()->json([
                'status' => "false",
                'message' => "Finishings $finishingIds is not belong to Category",
            ], 404);
        }

        $quantities = $request->quantities;
        if (is_array($quantities) && count($quantities) == 1) {
            $quantities = [
                $quantities[0],           // Original
                $quantities[0] * 2,       // Double
                $quantities[0] * 4        // Double again
            ];
        }
        
        $upsShipmetService = UpsShipmentService::find(9);
        $refOrderId = UsCustomerOrderLastest::max('ref_order_id');
        DB::beginTransaction();
        try {
            $order_taking = new UsCustomerOrderLastest();
            $order_taking->job_date = $request->job_date;
            $order_taking->ref_order_id = $refOrderId + 1;
            $order_taking->status_order = 0;
            $order_taking->status_active = 0;
            $order_taking->save();


            $order_taking_details = new  UsCustomerOrderLatestDetails();




            $order_taking_details->dimension = json_encode($request->dimensions);



            $order_taking_details->us_customer_order_id = $order_taking->id;
            $order_taking_details->board_id = $request->material_id;
            $order_taking_details->image = $request->product_id;
            $order_taking_details->type = $fileType->type;
            $order_taking_details->shipping = 0;
            $order_taking_details->shipping_charges = 0;
            $order_taking_details->no_of_qty = 1;
            $order_taking_details->unit = "mm";
            $order_taking_details->sku_name = json_encode(["Sku Name 1"]);
            $order_taking_details->sku_qty1 = json_encode([$quantities[0]]);
            $order_taking_details->sku_qty2 = json_encode([$quantities[1]]);
            $order_taking_details->sku_qty3 = json_encode([$quantities[2]]);

            $order_taking_details->time = @$upsShipmetService->time;
            $order_taking_details->ups_service = $upsShipmetService->id;

            // $order_taking_details->direction = @$request->direction;
            // $order_taking_details->core_dia = @$request->core_dia;
            // $order_taking_details->maximum_roll_dia = @$request->maximum_roll_dia;
            // $order_taking_details->no_of_label_per_roll = @$request->no_of_label_per_roll;
            // $order_taking_details->label_type = @$request->label_type;




            $order_taking_details->hanghole = 1;
            $order_taking_details->hole = "Euro"; // Euro or Round;

            $order_taking_details->tear_notch = 1;


            // $order_taking_details->first = json_encode(["First 1"]);
            // $order_taking_details->pasting = json_encode(@$new_finishes['pasting']);
            // $order_taking_details->glass = json_encode(@$new_finishes['glass']);
            // $order_taking_details->extra_finishes = json_encode(@$new_finishes['extra_finishes']);
            // $order_taking_details->zipper = @$new_finishes['zipper'][0];
            $order_taking_details->save();
            $finishingIds = array_column($request->finishes, 'id');

            $finishingIds = array_merge($finishingIds, [97, 98, 101, 100]);
            QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->whereNotIn("finishing_id", $finishingIds)->delete();

            foreach ($request->finishes as $finish) {
                $finishing_id = $finish['id'];
                if ($finishing_id != 97 && $finishing_id != 98 && $finishing_id != 101 && $finishing_id != 100) {
                    $finishing = QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->where("finishing_id", $finishing_id)->first() ?? new QueryDetailFinishing();
                    $finishing->finishing_id = $finishing_id;
                    $finishing->value = $finish["value"];
                    $finishing->query_detail_id = $order_taking_details->id;

                    $finishing->status = 1;
                    $finishing->save();
                }
            }


            $skuName = new SkuName();
            $skuName->query_detail_id = $order_taking_details->id;
            $skuName->name = "SkuName 1";
            $skuName->tier1 = $quantities[0];
            $skuName->tier2 = $quantities[1];
            $skuName->tier3 = $quantities[2];
            $skuName->ComponentName = $order_taking_details->order_no . "_" . 1;
            $skuName->save();


            $order_taking->save();
            // dd("as");

            // $query = UsCustomerOrderLastest::with('order_Detail.all_finishing')->find($order_taking->id);
            $response = $this->CustomQuoteController->newdevelopment($order_taking->id);
            $response = json_decode($response);
            if(!is_array($response) && !is_object($response)){
                return response()->json([
                    'status' => "false",
                    'message' => 'Something Went Wrong',
                ], 404); // 404 Not Found
            }

            DB::commit();
            return response()->json([
                'status' => 'success',
                'qty' => $response->qty,
                'unit_cost' => $response->cal_unit_cost_without_shipment,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
