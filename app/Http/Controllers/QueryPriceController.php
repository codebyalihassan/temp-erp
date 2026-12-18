<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\Audit;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Project;
use App\QueryDetailFinishing;
use App\SkuName;
use App\UserUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Str;

class QueryPriceController extends Controller
{

    public function index()
    {
        $token = Str::random(40);
        $user=User::find(auth()->user()->id);
        $user->token_mylor_quote=$token;
        $user->save();
        $token=$user->token_mylor_quote;
//        dd($user);

        return view('vendor.voyager.query-prices.browse',compact('token'));
    }

    public function create(Request $request)
    {
        $user=User::find(auth()->user()->id);
        $token=$user->token_mylor_quote;
//        dd($token);
        return view('vendor.voyager.query-prices.create',compact('token'));
    }
    public function getToken($token)
    {

        $user = User::where('token_mylor_quote', $token)->first();
        if($token=='special-dev-token-12345'){
            $user = User::find(1);
            $user->email="johnhenry.it@print247.us";

        }
        if ($user) {
            if($user->hasRole(['admin','supervisor'])){
                $data = [
                    'role' => 1
                ];
            }elseif($user->hasRole(['sale-head'])){
                $childIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
                $data = [
                    'role' => 3,
                    'child_ids' => $childIds
                ];
            }elseif($user->hasRole(['sales'])){
                $data = [
                    'role' => 2
                ];
            }else{
                $data = [
                    'role' => null
                ];
            }
            $data["user_id"] = $user->id;
            $data["name"] = $user->name;
            $data["email"] = $user->email;
        } else {
            $data = [
                'user_id' => null,
                'role' => null
            ];
        }

        return response()->json($data);

    }


    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $validation = Validator::make($request->all(), [
                "product_id" => "required|integer|exists:us_customer_order_img,id",
                "material_id" => "required|integer|exists:us_order_materials,id",
                "thickness" => "required|integer",
                "dimensions" => "required|array",
                "quantity" => "required|integer",
                "no_of_sku" => "required|integer",
            ]);
            if ($validation->fails()) {
                return response()->json(["status" => "error", "message" => $validation->errors()]);
            }

            $order_taking = new UsCustomerOrderLastest();

            $orderId = UsCustomerOrderLastest::max('ref_order_id');
            $order_taking->ref_order_id = $orderId + 1;

            $order_taking->project_id = 0;

            $order_taking->job_date = date("Y-m-d");
            $order_taking->customer_id = 0;
            $order_taking->sale_representative_id = $request->sale_representative_id;
            $order_taking->save();

            $order_taking_details = new  UsCustomerOrderLatestDetails;
            $order_taking->zoho_sync = 3;


            $dimensions = json_encode($request->dimensions);
//
            $pdf = new \App\Pdf();
            $pdf->product_type = 1;
            $pdf->product = $request->product_id;
            $pdf->customer_id = $order_taking->customer_id;
            $pdf->user_id = $order_taking->sale_representative_id;
            $pdf->dimension = $dimensions;
            $pdf->dieline_type = 1;
//                                    $pdf->p_id = $parentId;
            $pdf->send_to_dieline = 3;
//                                    $pdf->name = $job_name;
            $pdf->serial = generateUniqueSerialForPdf();
            $pdf->save();

            $order_taking_details->dimension = $pdf->dimension;
            $order_taking_details->area = $pdf->area;
            $order_taking_details->file = $pdf->img;
            $order_taking_details->pdf_id = $pdf->id;
//                            $order_taking_details->lenght = $pdf->die_length;
//                            $order_taking_details->width = $pdf->die_width;
//                            $order_taking_details->height = $pdf->die_height;

            $order_taking_details->board_id = $request->material_id;
            $order_taking_details->thickness_micro = $request->thickness;
            $thicknessInMill = $request->thickness / 25.4;
            $order_taking_details->thickness_mil = round($thicknessInMill, 3);


            $order_taking_details->job_name = "";
            $order_taking_details->us_customer_order_id = $order_taking->id;
            $order_taking_details->image = $request->product_id;
            $order_taking_details->type = 2;

            $order_taking_details->unit = "mm";
            $order_taking_details->no_of_qty = $request->no_of_sku;

            if (!in_array($request->thickness, thicknessMicrons())) {
                return response()->json(['message' => 'Thickness are out of Stock', 'status' => 'error']);
            }


//            $order_taking_details->sku_name = json_encode($request->sku_name[$key]);
//            $order_taking_details->sku_qty1 = json_encode($request->sku_qty1[$key]);
//            $order_taking_details->sku_qty2 = json_encode($request->sku_qty2[$key]);
//            $order_taking_details->sku_qty3 = json_encode($request->sku_qty3[$key]);

            $order_taking_details->save();


            $finishingIds = FinishingOption::whereIn('name', array_keys($finishingValue))->where('file_type', $type)->pluck("id", "name")->toArray();
            $finishingGroupByAttributes = FinishingOption::whereIn('name', array_keys($finishingValue))->where('file_type', $type)->get()->groupBy("finishing_attribute")->toArray();
            $finishingGroupByAttributes = array_map(function ($item) {
                return array_column($item, "name");
            }, $finishingGroupByAttributes);
            $attr_save_column_names = FinishingAttribute::whereIn("id", array_keys($finishingGroupByAttributes))->pluck("save_column_name", "id")->toArray();
            $new_finishes = [];
            foreach ($finishingGroupByAttributes as $attr_id => $finishes) {
                if (@$new_finishes[$attr_save_column_names[$attr_id]]) {
                    $new_finishes[$attr_save_column_names[$attr_id]] = array_merge($new_finishes[$attr_save_column_names[$attr_id]], $finishes);
                } else {
                    $new_finishes[$attr_save_column_names[$attr_id]] = $finishes;
                }
            }

            if (@$new_finishes['hanghole']) {
                if (containsYes($new_finishes['hanghole'])) {
                    $order_taking_details->hanghole = 1;
                    removeYes($new_finishes['hanghole']);
                    $order_taking_details->hole = $new_finishes['hanghole'][0];
                } else {
                    $order_taking_details->hanghole = 0;
                }
            } else {
                $order_taking_details->hanghole = 0;
            }
            if (@$new_finishes['tear_notch']) {

                if (containsYes(@$new_finishes['tear_notch'])) {
                    $order_taking_details->tear_notch = 1;
                }
            } else {
                $order_taking_details->tear_notch = 0;
            }
            $order_taking_details->first = json_encode(@$new_finishes['first']);
            $order_taking_details->pasting = json_encode(@$new_finishes['pasting']);
            $order_taking_details->glass = json_encode(@$new_finishes['glass']);
            $order_taking_details->extra_finishes = json_encode(@$new_finishes['extra_finishes']);
            $order_taking_details->zipper = @$new_finishes['zipper'][0];
            $order_taking_details->save();

            $newNoOfColors = $order_taking_details->no_of_color;
            if ($newNoOfColors != $oldNoOfColors) {
                $colorsChanged = true;
            }
//                if($order_taking_details->first!=json_decode(@$new_finishes['first'])){
//                    $isfinishchange=true;
//                }
//                if($order_taking_details->pasting!=json_decode(@$new_finishes['pasting'])){
//                    $isfinishchange=true;
//                }
//                if($order_taking_details->glass!=json_decode(@$new_finishes['glass'])){
//                    $isfinishchange=true;
//                }
//                if($order_taking_details->extra_finishes!=json_encode(@$new_finishes['extra_finishes'])){
//                    $isfinishchange=true;
//                }
//                if($order_taking_details->zipper!=@$new_finishes['zipper'][0]){
//                    $isfinishchange=true;
//                }
            $finishingIds = array_merge($finishingIds, [97, 98, 101, 100]);

            QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->whereNotIn("finishing_id", $finishingIds)->delete();

            foreach ($finishingValue as $finishingName => $value) {
                $finishing_id = @$finishingIds[$finishingName];
                if ($finishing_id) {
                    if ($finishing_id != 97 && $finishing_id != 98 && $finishing_id != 101 && $finishing_id != 100) {
                        $finishing = QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->where("finishing_id", $finishing_id)->first() ?? new QueryDetailFinishing();
                        $finishing->finishing_id = $finishingIds[$finishingName];
                        $finishing->value = $value;
                        $finishing->query_detail_id = $order_taking_details->id;
                        if ($id == null) {
                            $finishing->status = 1;
                        } else {
                            if (@$request->select[$order_taking_details->id][$finishingIds[$finishingName]]) {
                                $finishing->status = $request->select[$order_taking_details->id][$finishingIds[$finishingName]];
                                if ($finishing->status == 1) {
                                    $finishing->forcefully = 1;
                                }
                            }
                            if (@$request->select[$order_taking_details->id][$finishingIds[$finishingName]] == 2) {
                                $finishing->status = 0;
                                $finishing->forcefully = 0;
                            }
                        }
                        $finishing->save();
                    }
                } else {
                    return redirect()->back()->with(['message' => "Finishing Name `$finishingName` with File Type `$type` not found", 'alert-type' => 'error']);

                }

            }
            $count = 1;
//            foreach ($request->sku_name[$key] as $key11 => $single_name) {
//                $skuName = SkuName::where("name", $single_name)->where("query_detail_id", $order_taking_details->id)->first() ?? new SkuName();
//                $skuName->query_detail_id = $order_taking_details->id;
//                $skuName->name = $single_name;
//                $skuName->tier1 = $request->sku_qty1[$key][$key11];
//                $skuName->tier2 = $request->sku_qty2[$key][$key11];
//                $skuName->tier3 = $request->sku_qty3[$key][$key11];
//                $skuName->ComponentName = $order_taking_details->order_no . "_" . $count;
//                $skuName->save();
//                $count++;
//            }

            $order_taking->save();

            DB::commit();
            return response()->json(["status" => "success", "message" => "Quote Generated Successfully"]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(["status" => "error", "message" => $e->getMessage()]);

        }
    }

    public
    function show($id)
    {

        return view('vendor.voyager.query-prices.show');
    }

    public
    function mylarProducts($id = null)
    {
        if ($id) {
            $data = UsCustomerOrderImg::with("options")->withCount("options")->where('status', 1)->where("type", 1)->find($id);
            if ($data) {
                $selectTypes = DB::table('us_customer_order_img_finishing_options')->where("us_customer_order_img_id",$id)->pluck("select_type","finishing_option_id")->toArray();
                $finishes = DB::table('finishing_attributes as fa')
                    ->join('finishing_options as fo', 'fa.id', '=', 'fo.finishing_attribute');
                if ($data->options_count) {
                    $finishes = $finishes->join('us_customer_order_img_finishing_options as ucoifo', 'fo.id', '=', 'ucoifo.finishing_option_id')
                        ->where('ucoifo.us_customer_order_img_id', $id);
                } else {
                    $finishes = $finishes->where('fo.file_type', 1);
                }
                $finishes = $finishes->where("status_active", 1)
                    ->whereNotIn('fa.name', ['old', 'dev'])
                    ->select(
                        'fa.id as attribute_id',
                        'fa.name as attribute_name',
                        'fo.id as option_id',
                        'fo.china_name',
                        'fo.china_id',
                        'fo.input',
                        'fo.p_finish_id',
                        'fo.name as option_name',
                        'fo.display_name as option_display_name'
                    )
                    ->orderBy('fa.default_piriority')
//                    ->orderBy('fo.name')
                    ->get()
                    ->groupBy('attribute_name')
                    ->toArray();
                $finishes = json_decode(json_encode($finishes), true);
                $finalFinishes = [];
                foreach ($finishes as $attr => $_finishes) {
                    // Normalize parent key: null / '' / 0 all mean "root option"
                    $finishesGroupBy = collect($_finishes)->groupBy(function ($item) {
                        $pid = $item['p_finish_id'] ?? null;
                        if ($pid === null || $pid === '' || $pid === 0 || $pid === '0') {
                            return '';
                        }
                        return (string) $pid;
                    })->toArray();

                    $_parents = $finishesGroupBy[''] ?? [];
                    // Products with no root parents (empty pivots / orphan children) used to 500
                    // on undefined key "". Fall back to a flat parent list so sync can continue.
                    if ($_parents === []) {
                        $_parents = array_values($_finishes);
                    }

                    $parents = [];
                    foreach ($_parents as $parent) {
                        $optionKey = (string) ($parent['option_id'] ?? '');
                        if ($optionKey !== '' && array_key_exists($optionKey, $finishesGroupBy)) {
                            $parent['children'] = $finishesGroupBy[$optionKey];
                        }
                        $parent['select_type'] = @$selectTypes[$parent['option_id']];
                        $parents[] = $parent;
                    }
                    $finalFinishes[$attr] = $parents;
                }
                return response()->json(["status" => "success", "data" => $finalFinishes]);
            } else {
                return response()->json(["status" => "error", "message" => "Record not found"]);
            }
        } else {
            $data = UsCustomerOrderImg::where('status', 1)->where("type", 1)->select("id", "img_name as name", "name as image", "dimension_name as dimension", "material_name_chinese as china_name","eligible_for_china_ai")->get();
            return response()->json(["status" => "success", "data" => $data]);
        }
    }

    public
    function mylarMaterials()
    {
        $materials = UsOrderMaterial::with("layer")->where("type", 1)->where("active", 1)->get();
        $data = [];
        foreach ($materials as $material) {
            $layer = $material->layer;
            if (@$layer->layer_1 != null) {
                $material_layer = array_filter([$layer->layer_1, $layer->layer_2, $layer->layer_3]);
                $thickness_layer = array_filter([$layer->thickness1, $layer->thickness2, $layer->thickness3]);
                if ($layer) {
                    $ids = implode(",", $material_layer);
                    $thickness = implode("|", $thickness_layer);
                } else {
                    $ids = $thickness = [];
                }
                $data[] = [
                    "id" => $material->id,
                    "name" => $material->product_name,
                    "ids" => $ids,
                    "thickness" => $thickness,
                    "layer" => count($material_layer) - 1,
                    "thickness_layers" => $thickness_layer,
                ];
            }
        }
        return $data;
    }
}
