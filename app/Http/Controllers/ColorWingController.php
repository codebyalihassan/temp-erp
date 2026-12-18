<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\FinishingOption;
use App\Models\Audit;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\MylorPlan;
use App\ReportMylor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ColorWingController extends Controller
{
    public function sendOrderColorWing($id, $safe = false)
    {

        //        if(@$_REQUEST['dev']==10){
        //            dd('for test');
        //        }else{
        //            dd('for live');
        //        }


        DB::beginTransaction();
        try {
            $order = UsCustomerOrder::with('order_takingDetail', "shipment_address", "sale_represent", "shareApprove")->find($id);
            // ddWithUserId(43, $order);
            if (!$order) {
                return $this->colorwingSendError("Order Not Found");
            }
            $saleRep = $order->sale_represent;
            if (!$saleRep) {
                return $this->colorwingSendError("Sale Rep Not Found");
            }
            $order_talking_detail = json_decode($order->order_takingDetail[0]->invoice_detail->json);
            $fileType = $order_talking_detail->type;
            $fileType = $fileType == 1 ? 2 : ($fileType == 2 ? 1 : $fileType);
            if ($fileType > 3) {
                return $this->colorwingSendError("Order not sent, because in-valid file type");
            }
            $material = DB::table("us_order_materials")->where("id", $order_talking_detail->board_id)->first();
            if (!$material || !$material->color_wing_ref_id) {
                return $this->colorwingSendError("Order not sent, Material Is In-Valid");
            }
            $category = DB::table("file_types")->where("id", $fileType)->first();
            $subCategory = $order_talking_detail->us_orderdel_img;
            if (!property_exists($subCategory, "color_wing_ref_id") || !$subCategory->color_wing_ref_id) {
                $subCategory = DB::table("us_customer_order_img")->where("id", $order_talking_detail->image)->first();
            }
            $subCategoryId = $subCategory->color_wing_ref_id;
            //            dd($subCategory);
            if (!$subCategoryId) {
                return $this->colorwingSendError("Sub Category Not Found");
            }
            $area = $order_talking_detail->area;
            $dimensions = $order_talking_detail->dimensions_as_array;
            $dimensionsArr = [];
            foreach ($dimensions as $dimension) {
                $dimensionsArr[$dimension->name] = $dimension->inch;
            }
            $first = json_decode($order_talking_detail->first, true) ?: [];
            $extra_finishes = json_decode($order_talking_detail->extra_finishes, true) ?: [];
            $glass = json_decode($order_talking_detail->glass, true) ?: [];
            $pasting = json_decode($order_talking_detail->pasting, true) ?: [];
            $zipper = [$order_talking_detail->zipper];
            $hangHole = "Hang Hole ";
            $hangHole .= (int)$order_talking_detail->hanghole ? "Yes" : "No";
            if (@$order_talking_detail->hanghole == 1) {
                $hangHole = [$hangHole, $order_talking_detail->hole];
            } else {
                $hangHole = [$hangHole];
            }
            $tearNotch = "Tear Notch ";
            $tearNotch .= (int)$order_talking_detail->tear_notch ? "Yes" : "No";
            $tearNotch = [$tearNotch];
            $all_finishes = array_merge($first, $extra_finishes, $glass, $pasting, $zipper, $hangHole, $tearNotch);
            $finishing = FinishingOption::where("file_type", $fileType)->whereIn('name', $all_finishes)->get();
            $finishingIdsWithNames = $finishing->pluck("color_wing_ref_id", "name")->toArray();
            $valuable_finishes = property_exists($order_talking_detail, "valuable_finishes") && is_object($order_talking_detail->valuable_finishes) ? get_object_vars($order_talking_detail->valuable_finishes) : [];
            //            dd($valuable_finishes,$order_talking_detail);

            $products = [];
            foreach ($finishingIdsWithNames as $finishName => $colorWingId) {
                if ($colorWingId == null || $colorWingId == 0 || $colorWingId == "") {
                    return $this->colorwingSendError("$finishName Not Sync With Color Wing");
                }
                $product = ["id" => $colorWingId];
                if (array_key_exists($finishName, $valuable_finishes)) {
                    $product["value"] = $valuable_finishes[$finishName];
                }
                $products[] = $product;
            }
            $orderShipment = $order->shipment_address;
            $shipmentAddress = $orderShipment->address;
            if (!$shipmentAddress) {
                $shipmentAddress = $orderShipment->street . ", " . $orderShipment->city . ", " . $orderShipment->state . ", " . $orderShipment->zipcode;
            }

            $sorceFiles = json_decode($order->shareApprove->server_source_file) ?? [];
            if (!$sorceFiles) {
                $cloudSourceFile = $order->shareApprove->cloud_source_file;
                $sorceFiles = json_decode($cloudSourceFile) ?? $cloudSourceFile;
                $sorceFiles = is_array($sorceFiles) ? $sorceFiles : [$sorceFiles];
            }

            $customerQty = json_decode($order->customer_qty);

            $skus = $order->sku_name_all_with_select->toArray();
            $skus = array_map(function ($sku, $key) use ($customerQty) {
                $sku["qty"] = $customerQty[$key] ?? $sku["qty"];
                unset($sku["order_id"]);
                // dd($sku, $key, $customerQty[$key]);
                return $sku;
            }, $skus, array_keys($skus));


            //            $products[] = ["id" => $material->color_wing_ref_id];
            //            dd(json_encode(array_column($products,"id")));
            $data = [
                "order_ref_no" => $order->ref_order_id,
                "order_ref_id" => $order->id,
                "order_date" => $order->job_date,
                "job_name" => $order_talking_detail->job_name,
                "customer_id" => 1,
                "customer_ref_id" => $order->customer_id,
                "customer_name" => $order->customer->company_name,
                "ship_to" => $shipmentAddress,
                "order_category_id" => $category->color_wing_ref_id,
                "order_sub_category_id" => $subCategoryId,
                "sale_rep_name" => $saleRep->name,
                "sale_rep_id" => $saleRep->id,
                "area" => $area,
                "dimensions" => $dimensionsArr,
                "thickness_micron" => $order_talking_detail->thickness_micro,
                "thickness_mil" => $order_talking_detail->thickness_mil,
                "special_requirement" => $order_talking_detail->special_requirement,
                "skus" => $skus,
                "products" => $products,
                "design_file" => $order->shareApprove->file,
                "material_id" => $material->color_wing_ref_id,
                "source_files" => $sorceFiles,
                "pdf_id" => $order->pdf_id,
                "artwork" => @$order->shareApprove->artwork,
            ];
            if ($order->shareApprove->film_roll) {
                $data["film_roll"] = [
                    "outer_diameter" => $order->shareApprove->outer_diameter,
                    "core_diameter" => $order->shareApprove->core_diameter,
                    "ups_on_roll" => $order->shareApprove->ups_on_roll,
                    "eyemark" => ucwords(str_replace("_", " ", $order->shareApprove->eye_mark)),
                    "direction" => $order->shareApprove->roll_direction,
                ];
            }
            $labelType = $order_talking_detail->label_type;
            if ($labelType) {
                $data["label_type_id"] = DB::table("label_types")->where("id", $labelType)->first("color_wing_ref_id")->color_wing_ref_id;
                $labelQueryDirection = $order_talking_detail->direction;
                if ($labelQueryDirection) {
                    $data["label_direction_id"] = DB::table("query_directions")->where("value", $labelQueryDirection)->first("color_wing_ref_id")->color_wing_ref_id;
                }
            }
            $data["core_dia"] = $order_talking_detail->core_dia;
            $data["no_of_label_per_roll"] = $order_talking_detail->no_of_label_per_roll;
            // $data["shipto"] = $order->shipment_address->except("id");
            $data["shipto"] = optional($order->shipment_address)
                ? collect($order->shipment_address->toArray())->except("production_flow_system_id")
                : null;
            $server = "Live";
            $domain = "portal";
            if (@$_REQUEST['dev'] == 10) {
                $server = "Dev";
                $domain = "dev";
            }

            if (!empty($order->old_order_no)) {
                $data["old_order_no"] = $order->old_order_no;
                $data["duplicate_remarks"] = $order->duplicate_remarks;
            }
            $planData = $this->getPlanDataForOrder($order);
            $data["plan"] = $planData ?: null;

            $response = Http::post("https://$domain.colorwing.com/api/orders", $data);
            $response = $response->json();
            if (is_array($response) && ($response["status"] ?? '') == "success") {
                if ($domain == "portal") {
                    $order->color_wing_order_id = $response["result"];
                    $order->save();
                    // $query = UsCustomerOrderLastest::where("estimate_status",$order->inv_no)->first();
                    // if($query){
                    //     $tags = $query->additional_tags ? (json_decode($query->additional_tags) ?? []) : [];
                    //     $tags[] = "Print in Colorwing";
                    //     $query->additional_tags = json_encode($tags);
                    //     $query->save();
                    // }
                }
                DB::commit();
                return ["status" => "success", "message" => "Order Sent To $server Successfully"];
            } else {
                if (!$safe) {
                    ddWithUserId(43, $response);
                }
                $apiMessage = is_array($response)
                    ? ($response["error_message"] ?? $response["message"] ?? json_encode($response))
                    : 'Colorwing rejected the order.';
                return $this->colorwingSendError("Error From API: " . $apiMessage);
            }
        } catch (\Exception $e) {
            return $this->colorwingSendError($e->getMessage());
        }
    }

    private function colorwingSendError(string $message): array
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        return ["status" => "error", "message" => $message];
    }

    public function getPlanDataForOrder($order)
    {
        $queryDetail = UsCustomerOrderLatestDetails::where('order_no', $order->order_no)->first();
        if (!$queryDetail) {
            return null;
        }
        $selectedTier = optional($order->inv_detail)->selectedtier;
        $CountryWiseMachineIds = countryWiseMachinesForMylar();
        $machineId = $CountryWiseMachineIds[$order->country] ?? null;

        $plan = MylorPlan::with('layouts')->where('query_detail_id', $queryDetail->id)->where('machine', $machineId)->where('tier', $selectedTier)->first();

        return $plan ? $plan->toArray() : null;
    }

    public function subCategoriesForColorWing()
    {
        return UsCustomerOrderImg::whereIn("type", [1, 2, 3])->select("id as erp_ref_id", "name as image", "img_name as name", "type as order_category_id", "dimension_name as dimensions")->get()->toArray();
    }

    public function updateColorWingRefIdOfUsCustomerOrderImg(Request $request)
    {
        $subCategories = $request->all();
        if ($subCategories && is_array($subCategories)) {
            foreach ($subCategories as $subCategory) {
                $image = UsCustomerOrderImg::find($subCategory["id"]);
                $image->color_wing_ref_id = $subCategory["color_wing_ref_id"];
                $image->save();
            }
        }
        return 1;
    }

}
