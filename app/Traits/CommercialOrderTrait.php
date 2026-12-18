<?php


namespace App\Traits;


use App\CommercialOrderDetail;
use App\CommercialOrderToken;
use App\Models\CustomerShipTo;
use App\Project;
use App\State;
use App\User;
use App\WhatsapiDashboard;
use App\WhatsappApiMessage;
use App\WhatsappGroup;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\CommercialOrder;
use Illuminate\Support\Facades\Http;

trait CommercialOrderTrait
{
    protected  $api_token = 'e575949feaea3f032eef6d6fc719e709';
    protected function storeAndUpdate($request, $id = null, $serial = null)
    {
        $project = false;
        if($serial){
            $project = Project::where("serial",$serial)->first();
            if(!$project){
                return ["status" => false, "message" => "Project Not Found"];
            }else{
                if(!checkUserRoles("admin") && $project->user_id != Auth::user()->id){
                    return ["status" => false, 'message' => 'Project is not related to Auth User'];
                }
            }
        }
        $changed_indexes = json_decode($request->changed_indexes);
        $product_cost_main = $shipment_options_main = $shipment_cost_main = [];
        foreach ($request->job_name as $key => $dt) {

            $order_id = (int)@$request->order_id[$key];
            $detail = CommercialOrderDetail::find($order_id);

            $productCost = @$detail->product_cost ? json_decode($detail->product_cost) : [];
            $shipmentOptions = @$detail->shipment_options ? json_decode($detail->shipment_options) : [];
            $shipmentCost = @$detail->shipment_cost ? json_decode($detail->shipment_cost) : [];
            if (in_array($key, $changed_indexes)) {
                $updatedQtyIndexes = $updatedShipmentIndexes = [];


                $printingOptions = $request->printing_option[$key];
                $board_id = $request->board_id[$key];
                $currentQty = [$request->sku_qty1[$key], $request->sku_qty2[$key], $request->sku_qty3[$key]];

                $qtyChanged = json_encode($currentQty) != @$detail->sku_qty;
                $boardIdChanged = @$detail->board_id!=$board_id;
                $subCatChanged = @$detail->sub_category_id != $request->imageid[$key];
                $shipping_id = $request->shipping_id[$key];
                $shippingAddressChanged = $shipping_id != @$detail->shipping_id;
                $materialOptionsChanged = @$detail->printing_option_check != json_encode($printingOptions);
                if($boardIdChanged || $subCatChanged || $materialOptionsChanged){
                    $updatedShipmentIndexes = $updatedQtyIndexes = [0,1,2];
                }else{
                    if($shippingAddressChanged){
                        $updatedShipmentIndexes = [0,1,2];
                    }
                    if($qtyChanged){
                        $previousQty = json_decode(@$detail->sku_qty);
                        foreach ($previousQty as $qtyKey => $qty)
                        {
                            if($qty != $currentQty[$qtyKey]){
                                $updatedQtyIndexes[] = $qtyKey;
                                if(!$shippingAddressChanged){
                                    $updatedShipmentIndexes[] = $qtyKey;
                                }
                            }
                        }
                    }
                }
                if($updatedShipmentIndexes || $updatedQtyIndexes){
                    $productData = get_object_vars(json_decode($request->product_data[$key]));
                    $states = State::pluck("code","name")->toArray();


                    for($i = 0; $i < 3; $i++){
                        $newPrintingOptions = array_map('intval', $printingOptions);
                        $newPrintingOptions[] = (int)$currentQty[$i];
                        if(in_array($i,$updatedQtyIndexes)){
                            $response = $this->getProductCost($board_id,$newPrintingOptions);

                            if(array_key_exists("price",$response)){
                                $productCost[$i] = $response["price"];
                            }else{
                                return ["status" => false, "message" => "Price: `Null`, Change Finishes or Quantity"];
                            }
                        }
                        if(in_array($i,$updatedShipmentIndexes)){
                            $customer_ship_to = CustomerShipTo::find($shipping_id);
                            $state = $customer_ship_to->state;
                            $state = strlen($state) == 2 ? $state : (array_key_exists("$state",$states) ? $states[$state] : null);
//                            dd($state);
                            $zipcode = $customer_ship_to->zipcode;
                            if($state && $zipcode){
                                $options = $this->getOptionsFromIDs($productData,$newPrintingOptions);
                                $response = $this->getShipmentCost($board_id,$options,$state,$zipcode);

                                $ship_Options = $response["body"];
                                if(!$ship_Options){
                                    return ["status" => false, "message" => "Shipment Cost not calculate"];
                                }
                                $new_Options = [];
//                                dd($ship_Options,$shipmentCost);
//                                if($shipmentCost && $ship_Options){

                                    $shipmentCost[$i] = (string)$ship_Options[0][2];
                                    foreach($ship_Options as $ship_Option)
                                    {
//                                    if($ship_Option[0] == "UPS"){
                                        $price_in_string = "$ship_Option[2]";
                                        $days = $ship_Option[3];
                                        $day_string = $days ? ($days == 1 ? "day" : "days") : "";
                                        $days = !empty($day_string) ? " ($days $day_string)" : "";
                                        $new_Options[$price_in_string] = "$ship_Option[1] - $price_in_string$days";
//                                    }
                                    }
                                    $shipmentOptions[$i] = (object)$new_Options;
//                                }
                            }else{
                                return ["status" => false, "message" => "State or Zipcode is Null"];
                            }
                        }

                    }
                }
            }
            $product_cost_main[$key] = $productCost;
            $shipment_options_main[$key] = $shipmentOptions;
            $shipment_cost_main[$key] = $shipmentCost;
        }
//        dd($shipment_options_main);
        DB::beginTransaction();

        try {
            if ($id) {
                $action = "Updated";
                $commercial_order = CommercialOrder::find($id);
            } else {
                $action = "Created";
                $commercial_order = new CommercialOrder();
            }
            if($project){
                $commercial_order->project_id = $project->id;
            }
            $commercial_order->sale_represent_id = $request->sale_representative_id;
            $commercial_order->customer_id = $request->customer_id;
            $commercial_order->date = $request->job_date;
            $commercial_order->status = 0;
            $commercial_order->save();
            foreach ($request->job_name as $key => $dt) {
                $skuQty = [$request->sku_qty1[$key], $request->sku_qty2[$key], $request->sku_qty3[$key]];
                $order_id = (int)@$request->order_id[$key];
                $detail = CommercialOrderDetail::find($order_id) ?? new CommercialOrderDetail();
                $detail->commercial_order_id = $commercial_order->id;
                $detail->sub_category_id = $request->imageid[$key];
                $detail->project_name = $request->job_name[$key];
                $detail->no_of_sku = 1;
                $detail->sku_name = json_encode([$request->job_name[$key]]);
                $detail->sku_qty = json_encode($skuQty);
                $detail->printing_option_check = json_encode($request->printing_option[$key]);
                $detail->board_id = $request->board_id[$key];
                $detail->shipping_id = $request->shipping_id[$key];
                $detail->product_data = $request->product_data[$key];
                $detail->product_cost = json_encode($product_cost_main[$key]);
                $detail->shipment_options = json_encode($shipment_options_main[$key]);
                $detail->shipment_cost = json_encode($shipment_cost_main[$key]);
                if(!empty($request->ups_option) && array_key_exists($key,$request->ups_option)){
                    $detail->ups_option = $request->ups_option[$key];
                }
                $detail->save();
            }
            DB::commit();
            $message = "Commercial Order $action Successfully";
            $status = true;
        } catch (\Exception|\Throwable $e) {
            $status = false;
            DB::rollback();
            $message = $e->getMessage();
        }
        return ["status" => $status, "message" => $message];
    }

    protected function getOptionsFromIDs($response, $optionIDs)
    {
        $options = [];
        foreach ($response as $key => $val) {
            $intersection = array_intersect($optionIDs, array_keys(get_object_vars($val)));
            if (!empty($intersection)) {
                $options[$key] = (int)reset($intersection);
            }
        }
        return $options;
    }

    protected function getAPIResponse($url,$data)
    {
        $commercialOrderToken = CommercialOrderToken::first("token");

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => "Bearer {$commercialOrderToken->token}",
            ])->post($url,$data);
            if($url == "https://api.sinaliteuppy.com/order/shippingEstimate"){
            }
            return $response->json();
        } catch (\Exception $e) {
            return $e->getMessage();
        }

    }
    protected function getShipmentCost($product_id, $options, $state, $zipcode)
    {
        $url = "https://api.sinaliteuppy.com/order/shippingEstimate";
        $data = [
            'items' => [
                [
                    'productId' => $product_id,
                    'options' => $options
                ]
            ],
            'shippingInfo' => [
                'ShipState' => $state,
                'ShipZip' => $zipcode,
                'ShipCountry' => 'US'
            ]
        ];
        return $this->getAPIResponse($url,$data);
    }

    protected function getProductCost($product_id,$options)
    {
        $url = "https://api.sinaliteuppy.com/price/{$product_id}/en_us";
        $data =['productOptions' => $options];
        return $this->getAPIResponse($url,$data);
    }
}
