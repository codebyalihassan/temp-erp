<?php


namespace App\Traits;

use App\ActivityLog;
use App\CountrySource;
use App\DhlFuelSubcharge;
use App\FinishingOption;
use App\FixCharge;
use App\HpIndigoPricing;
use App\Http\Controllers\UsCustomers\UsCustomerOrderLatest;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\NewBasePrice;
use App\Models\PaymentTransaction;
use App\Models\UpsShipmentCost;
use App\Models\UsCustomerInvoice;
use App\Models\BasePrice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\PendingApproval;
use App\PerSkuCharge;
use App\PressSize;
use App\ProjectCalculation;
use App\QueryShipmentCost;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use App\UserUser;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait order
{
    use PlanCalculate;

    public $default;

    public function __construct()
    {
        $this->default = @$_REQUEST['type'] ?? 2;
    }

    // 1 for ali hassan
    // 2 for abdullah

    // Type=1 Box
    // Type=2 Mylor
    // Type=3 Label
    // Type=4 Rigid Box


    public function finishing_price($order_taking) {}


    public function weight_calculate($order_taking)
    {
        foreach ($order_taking->order_Detail as $key12 => $dt) {
            weight_calculate_single_detail($dt);
        }
    }

    public function weight_calculateNew($order_detail)
    {
        weight_calculate_single_detail($order_detail);
    }

    public function shipment_cost2($order_taking)
    {

        foreach ($order_taking->order_Detail as $key12 => $dt) {
            if ($dt->type == 1) {
                $dt = $this->get_price(2, $dt);
                $dt = $this->startup_charges('folding', $dt);
                $dt = $this->ups_shipment_cost($dt);
                $dt = $this->set_price($dt);
            }
            if ($dt->type == 4) {
                $dt = $this->get_price(2, $dt);
                $dt = $this->startup_charges('rigid', $dt);
                $dt = $this->ups_shipment_cost($dt);
                $dt = $this->set_price($dt);
            }
            if ($dt->type == 3) {
                $dt = $this->get_price(3, $dt);
                $dt = $this->startup_charges('label', $dt);
                $dt = $this->ups_shipment_cost($dt);
                $dt = $this->set_price($dt);
            }
            if ($dt->type == 2) {
                $dt = $this->get_price(1, $dt);
                $dt = $this->startup_charges('mylor', $dt);
                $dt = $this->ups_shipment_cost($dt);
                $dt = $this->set_price($dt);
            }
            if ($dt->type > 4) {
                $dt = $this->get_price('others', $dt);
                $dt = $this->startup_charges('others', $dt);
                $dt = $this->ups_shipment_cost($dt);
                $dt = $this->set_price($dt);
            }
            //            if(auth()->user()->id==54){
        }
    }


    public function get_price($type, $dt)
    {
        $arr = [];
        $dicount_on_ecomm = [];
        if ($type != "others") {

            //            if ($dt->usOrderdelImg->id == 156) {
            //                $data = $dt->wps2;
            //            } else {
            $qty = [
                array_sum(json_decode($dt->sku_qty1)),
                array_sum(json_decode($dt->sku_qty2)),
                array_sum(json_decode($dt->sku_qty3))
            ];
            if ($dt->type == 4) {
                $qty = [
                    array_sum(json_decode($dt->sku_qty1)),
                    array_sum(json_decode($dt->sku_qty2)),
                    array_sum(json_decode($dt->sku_qty3))
                ];
                $data[0] = ($dt->weight * $qty[0]) / 1000;
                $data[1] = ($dt->weight * $qty[1]) / 1000;
                $data[2] = ($dt->weight * $qty[2]) / 1000;
            } else {
                $data = $dt->wps;
            }
            //            }
            $wps = $data;
            $extra_dollor_for_nylon = 0;
            if ($dt->board_id == 265) {
                $extra_dollor_for_nylon = 3;
            }


            $baseprice = BasePrice::where('base_price_name', 'shipment_cost')->where('type', $type)->where('from', '<=', $wps[0])->where('to', '>=', $wps[0])->first();
            $arr[0] = $baseprice->price + $extra_dollor_for_nylon;

            $dicount_on_ecomm[0] = $baseprice->e_comm_discount;
            $baseprice = BasePrice::where('base_price_name', 'shipment_cost')->where('type', $type)->where('from', '<=', $wps[1])->where('to', '>=', $wps[1])->first();
            $arr[1] = $baseprice->price + $extra_dollor_for_nylon;

            $dicount_on_ecomm[1] = $baseprice->e_comm_discount;
            $baseprice = BasePrice::where('base_price_name', 'shipment_cost')->where('type', $type)->where('from', '<=', $wps[2])->where('to', '>=', $wps[2])->first();
            $arr[2] = $baseprice->price + $extra_dollor_for_nylon;

            $dicount_on_ecomm[2] = $baseprice->e_comm_discount;
            // ddWithUserId(43,$type,$dt->id,$wps,$arr);
            $dt->shipment_cost = $arr;
            $arr = [];
            $baseprice = BasePrice::where('base_price_name', 'product_base')->where('type', $type)->where('from', '<=', $wps[0])->where('to', '>=', $wps[0])->first();
            $arr[0] = $baseprice->price;
            $baseprice = BasePrice::where('base_price_name', 'product_base')->where('type', $type)->where('from', '<=', $wps[1])->where('to', '>=', $wps[1])->first();
            $arr[1] = $baseprice->price;
            $baseprice = BasePrice::where('base_price_name', 'product_base')->where('type', $type)->where('from', '<=', $wps[2])->where('to', '>=', $wps[2])->first();
            $arr[2] = $baseprice->price;
            $dt->product_base = $arr;
            $dt->discount_on_ecomm = $dicount_on_ecomm;
        } else {
            $arr[0] = 0;
            $arr[1] = 0;
            $arr[2] = 0;
            $dt->shipment_cost = $arr;
            $dt->product_base = $arr;
        }

        return $dt;
    }

    public function startup_charges($type, $dt)
    {
        $arr = [];
        $startup_charges1 = 0;
        $startup_charges2 = 0;
        $startup_charges3 = 0;
        if ($type != "others") {
            $charges = PerSkuCharge::where('name', $type)->first();
            if ($dt->no_of_qty > 1) {
                $fee = (($charges->rate * ($dt->no_of_qty - 1)) / array_sum(json_decode($dt->sku_qty1)));
                $startup_charges1 = $startup_charges1 + $fee;
                $fee = (($charges->rate * ($dt->no_of_qty - 1)) / array_sum(json_decode($dt->sku_qty2)));
                $startup_charges2 = $startup_charges2 + $fee;
                $fee = (($charges->rate * ($dt->no_of_qty - 1)) / array_sum(json_decode($dt->sku_qty3)));
                $startup_charges3 = $startup_charges3 + $fee;
            }
        }
        $startup_charges = array($startup_charges1, $startup_charges2, $startup_charges3);
        $dt->startup_charges = $startup_charges;
        return $dt;
    }

    public function set_price($dt)
    {
        $arr = [];


        if ($dt->image == 232 && $dt->type == 3) {
            $check = $dt->all_finishing->where('finishing_id', 287)->first();
            if ($check && is_numeric($check->value)) {
                $no_of_layers = intval($check->value);
                $extra_dollor_for_layer_in_label = 0;
                $extra_dollor_for_layer_in_label = $no_of_layers * 0.02;
                $skuQty1 = array_sum(json_decode($dt->sku_qty1, true) ?? []);
                $skuQty2 = array_sum(json_decode($dt->sku_qty2, true) ?? []);
                $skuQty3 = array_sum(json_decode($dt->sku_qty3, true) ?? []);
                $unitWeightKg = $dt->weight / 1000;
                $productBase = $dt->product_base; // get array

                $productBase[0] = $productBase[0] + ($extra_dollor_for_layer_in_label * $skuQty1) / ($unitWeightKg * $skuQty1);
                $productBase[1] = $productBase[1] + ($extra_dollor_for_layer_in_label * $skuQty2) / ($unitWeightKg * $skuQty2);
                $productBase[2] = $productBase[2] + ($extra_dollor_for_layer_in_label * $skuQty3) / ($unitWeightKg * $skuQty3);


                $dt->product_base = $productBase; // re-assign
                //                dump($productBase);

            } else {
                dd('Please Add No of Layers Finish');
            }
        }
        //  Tin Tie Finishing
        if ($dt->type == 2) {
            $check = $dt->all_finishing->where('finishing_id', 288)->first();
            if ($check) {

                $extra_dollor_for_tin_tie = 0.10;
                $skuQty1 = array_sum(json_decode($dt->sku_qty1, true) ?? []);
                $skuQty2 = array_sum(json_decode($dt->sku_qty2, true) ?? []);
                $skuQty3 = array_sum(json_decode($dt->sku_qty3, true) ?? []);
                $unitWeightKg = $dt->weight / 1000;
                $productBase = $dt->product_base; // get array

                $productBase[0] = $productBase[0] + ($extra_dollor_for_tin_tie * $skuQty1) / ($unitWeightKg * $skuQty1);
                $productBase[1] = $productBase[1] + ($extra_dollor_for_tin_tie * $skuQty2) / ($unitWeightKg * $skuQty2);
                $productBase[2] = $productBase[2] + ($extra_dollor_for_tin_tie * $skuQty3) / ($unitWeightKg * $skuQty3);


                $dt->product_base = $productBase; // re-assign
                //                dump($productBase);

            } else {
            }
        }



        if (@$dt->type == 4) {
            //            if ($dt->vol_weight > $dt->weight) {
            //                $arr[0] = $dt->vol_weight * (($dt->shipment_cost[0]) / 1000);
            //                $arr[1] = $dt->vol_weight * (($dt->shipment_cost[1]) / 1000);
            //                $arr[2] = $dt->vol_weight * (($dt->shipment_cost[2]) / 1000);
            //
            //            } else {
            $arr[0] = $dt->weight * (($dt->shipment_cost[0]) / 1000);
            $arr[1] = $dt->weight * (($dt->shipment_cost[1]) / 1000);
            $arr[2] = $dt->weight * (($dt->shipment_cost[2]) / 1000);
            /*            }*/
        } else {
            /*            dd($dt);*/
            $arr[0] = $dt->weight * (($dt->shipment_cost[0] + $dt->product_base[0]) / 1000);
            $arr[1] = $dt->weight * (($dt->shipment_cost[1] + $dt->product_base[1]) / 1000);
            $arr[2] = $dt->weight * (($dt->shipment_cost[2] + $dt->product_base[2]) / 1000);
        }

        $qty_nfc[0]['qty'] = 0;
        $qty_nfc[1]['qty'] = 0;
        $qty_nfc[2]['qty'] = 0;
        $qty_nfc[0]['price'] = 0;
        $qty_nfc[1]['price'] = 0;
        $qty_nfc[2]['price'] = 0;
        //        if(@$_REQUEST['userid']==54){
        foreach ($dt->all_finishing as $finishing) {
            if ($finishing->finishing_id == 181) {
                $qty = [
                    array_sum(json_decode($dt->sku_qty1)),
                    array_sum(json_decode($dt->sku_qty2)),
                    array_sum(json_decode($dt->sku_qty3))
                ];
                $qty_nfc[0]['qty'] = selectMylorSlab($qty[0]);
                $qty_nfc[1]['qty'] = selectMylorSlab($qty[1]);
                $qty_nfc[2]['qty'] = selectMylorSlab($qty[2]);
                $qty_nfc[0]['price'] = ($qty_nfc[0]['qty'] * 0.10) / $qty[0];
                $qty_nfc[1]['price'] = ($qty_nfc[1]['qty'] * 0.10) / $qty[1];
                $qty_nfc[2]['price'] = ($qty_nfc[2]['qty'] * 0.10) / $qty[2];
            }
        }
        //        }
        $arr[0] = $arr[0] + $qty_nfc[0]['price'];
        $arr[1] = $arr[1] + $qty_nfc[1]['price'];
        $arr[2] = $arr[2] + $qty_nfc[2]['price'];

        $arr2 = array();
        $arr2[0] = $arr[0] + $dt->startup_charges[0] + $dt->ship_cost[0];
        $arr2[1] = $arr[1] + $dt->startup_charges[1] + $dt->ship_cost[1];
        $arr2[2] = $arr[2] + $dt->startup_charges[2] + $dt->ship_cost[2];
        $dt->unit_price = $arr2;

        if ($dt->unit_cost1 == null) {
            $dt->unit_cost1 = $arr[0] + $dt->startup_charges[0] + $dt->ship_cost[0];
            $dt->unit_cost2 = $arr[1] + $dt->startup_charges[1] + $dt->ship_cost[1];
            $dt->unit_cost3 = $arr[2] + $dt->startup_charges[2] + $dt->ship_cost[2];
        }
        //        if($dt->type>4){
        ////            $dt->unit_price = [0,0,0];
        //            $dt->unit_cost1=0;
        //            $dt->unit_cost2=0;
        //            $dt->unit_cost3=0;
        //        }


        //        if ($dt->unit_cost1 == null) {
        //            $dt->unit_costold1 = $arr[0] + $dt->startup_charges[0] + $dt->ship_cost[0];
        //            $dt->unit_costold2 = $arr[1] + $dt->startup_charges[1] + $dt->ship_cost[1];
        //            $dt->unit_costold3 = $arr[2] + $dt->startup_charges[2] + $dt->ship_cost[2];
        //        }
        return $dt;
    }

    public function ups_shipment_cost($dt)
    {
        $ship_cost_all = $ship_cost = [];

        $data = $dt->wps;
        // dd($data);
        foreach ($data as $keyWpsClone => $perWps) {
            //            $perWpsFloat = $perWps * 2.20462;
            //            $perWps = (int)$perWpsFloat;
            //            if ($perWps < 1) {
            //                $perWps = $perWpsFloat = 1;
            //            }
            //            $check = UpsShipmentCost::where('from', '<=', $perWps)->where('to', '>=', $perWps)->first();
            //            if (in_array($dt->type, [2, 3, 4])) {
            //                $rate = $check->china_rate * $perWpsFloat;
            //            } else {
            //                if (!@$check->pak_rate) {
            //                    dd($dt, $check, $perWps);
            //                }
            //                $rate = $check->pak_rate * $perWpsFloat;
            //            }
            //            $date = date('Y-m-d');
            //            $new_rate = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first();
            //            if (!$new_rate) {
            //                $old_rate = UpsFuelSubcharge::latest()->first();
            //                $new_rate = $old_rate;
            //            }
            //            $rate_fuel = $new_rate->rate;
            //            $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
            //            $rateNew = $rate + ($rate * ($fix_rate_misc->percentage / 100));
            //            $rateNew = $rateNew + ($rateNew * $rate_fuel / 100);
            $index = $keyWpsClone + 1;
            ////            if(auth()->user()->id == 43){
            ////                dd($dt,$dt["sku_qty$index"]);
            ////            }
            ///
            $singleSkuTotal = array_sum(json_decode($dt["sku_qty$index"]));
            //
            //            $ship_cost_all[$keyWpsClone] = $rateNew;

            $check = $this->new_rate($dt, $data[$keyWpsClone]);
            if ($perWps != 0) {
                $ship_cost[$keyWpsClone] = $singleSkuTotal ? $check / $singleSkuTotal : 0;
                $ship_cost_all[$keyWpsClone] = $check;
            } else {
                $ship_cost[$keyWpsClone] = 0;
                $ship_cost_all[$keyWpsClone] = 0;
            }

        }
        $dt->ship_cost = $ship_cost;
        $dt->ship_cost_all = $ship_cost_all;
        return $dt;
        //        dd($check);


    }

    public function new_rate($dt, $weight)
    {
        $shipment_type = $dt->ups_service;

        if ($shipment_type && ($shipment_type != 5 && $shipment_type != 10)) {

            $total_weight = $weight;


            $shipmentRate = UpsShipmentService::find($shipment_type);
            if ($shipmentRate) {
                $total_weight_new = $shipmentRate->unit == "lb" ? $total_weight * 2.20462 : $total_weight;
            } else {
                $total_weight_new = $total_weight;
            }
            $total_weight_new = (int)$total_weight_new + 1;

            $queryshipmentcost = QueryShipmentCost::where('query_shipment_id', $shipment_type)->where("from", "<=", $total_weight_new)->where("to", ">=", $total_weight_new)->first();


            $rate = $queryshipmentcost->pak_total ?? 0;

            if ($shipment_type == 9) {
//                                    dd($rate,$total_weight_new);
                if (@$total_weight_new > 70) {
                    $rate *= $total_weight_new;
                    $rate = $rate * 2;
                    //                        dd($value_new,$countryRate);
                }
                $date = date('Y-m-d');

                $fuelSubCharge = DhlFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate");
                if (!$fuelSubCharge) {
                    $fuelSubCharge = DhlFuelSubcharge::latest()->first();
                }
                $rate_fuel = $fuelSubCharge->rate;
                $total = $rate + (($rate / 100) * $rate_fuel);
                return $total;
            }
            if ($shipment_type == 2) {
                $rate *= $total_weight_new;
                //                    dd($rate);
                return $rate;
            } else {
                if (@$queryshipmentcost->from > 150) {
                    $rate *= $total_weight_new;
                }
            }
            //                if(Auth::user()->id == 43){
            //                    dump($rate);
            //                }
            //dd($rate);

            $date = date('Y-m-d');
            $fuelSubCharge = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate");
            if (!$fuelSubCharge) {
                $fuelSubCharge = UpsFuelSubcharge::latest()->first();
            }
            $rate_fuel = $fuelSubCharge->rate;
            $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
            $total_rate = rate_fuel($rate, $fix_rate_misc, $rate_fuel);
            //                if(Auth::user()->id == 43){
            //                    dd($shipmentRate,$shipment_type,$total_rate);
            //                }
            return (int)$total_rate;
        }
    }


    public function calculate_rate($query, $planname = null)
    {

        $this->weight_calculate($query);
        $weight = $query->order_Detail->pluck("weight", "order_no")->toArray();

        $plan = ProjectCalculation::with('layouts')->where('query_id', $query->id)->get();
        // Machine 29 children (291) share the parent plan name and would replace its price.
        // Price the finished ColorWing plan itself: the combined parent, or a single-project plan.
        $plan = $plan->filter(function ($row) {
            if ((int) $row->machine_id === 29 && (int) $row->processing_type === 291) {
                return false;
            }
            if ((int) $row->machine_id === 29) {
                return (int) $row->active === 1 || (int) $row->status === 5;
            }

            return (int) $row->active === 1;
        })->values();
        if ($plan->count() == 0) {
            $priceCalculation = [
                "PK_SM102_29X41_5_color_5_individual" => [],
                //                "US_KAMORI_29X41_5_color_5_individual" => []
            ];
            $best = [];
            foreach ($priceCalculation as $key => $singleplan) {
                foreach ($query->order_Detail as $detail) {
                    for ($i = 1; $i < 4; $i++) {
                        $qtyname = "sku_qty" . $i;
                        $data = [
                            "job_name"       => $detail->job_name,
                            "qty"            => array_sum(json_decode($detail->$qtyname)),
                            "total"          => 0,
                            "weight_overall" => 0,
                            "weight"         => 0,
                            "shipment"       => 0,
                            "main_total"     => 0,
                        ];
                        $best["bestPlans"][$i][$detail->order_no] = $key;
                        $best["indBest"][$i][$detail->order_no] = $key;
                        $priceCalculation[$key][$i]["individual"][$detail->order_no] = $data;
                        $priceCalculation[$key][$i]["id"] = $detail->order_no;
                    }
                }
            }
            //            dd($priceCalculation);
            $query->calculate = $priceCalculation;
            $query->best = $best;
        } else {
            $response = $this->calculatePriceByLayout($plan, $weight);

            if (is_array($response) && array_key_exists("status", $response) && !$response["status"]) {
                return $response;
            }
            $this->getPlanPriceIndividualAndAll($plan, $query);
            $query->all_plan = $plan;
        }
    }

    public function check_data($query)
    {

        $mainalldata = $query->all_data;
        foreach ($mainalldata as $machineName => $allorderdetailid) {
            $project_calculate = ProjectCalculation::where('query_id', $query->id)->where('plan_method', $machineName)->first();
            //            dd($project_calculate->xml_machine->country);
            foreach ($allorderdetailid as $detailid => $singledetailid) {
                $orderdetails = UsCustomerOrderLatestDetails::where('order_no', $detailid)->first();

                $this->weight_calculateNew($orderdetails);

                $this->shipmentPriceOfCountry($orderdetails, $project_calculate->xml_machine->country);
                $cost[0] = $orderdetails['shipment_rate1'];
                $cost[1] = $orderdetails['shipment_rate2'];
                $cost[2] = $orderdetails['shipment_rate3'];
                //                dd($cost);

                $mainalldata[$machineName][$detailid]['shipment_cost'] = $cost;
                $mainalldata[$machineName][$detailid]['details'] = $orderdetails;
            }
        }

        $query->all_data = $mainalldata;
    }


    public function calculatePriceByLayout($plans, $details_weight = [])
    {
        if (@$_REQUEST['ali_hassan'] == 1) {

            $plans = $this->plannew1($plans, $details_weight);
        } else {
            $plans = $this->plannew($plans, $details_weight);
        }
    }

    public function plannew1($plans, $details_weight)
    {


        if (!$plans->count()) {
            return ["status" => false, "message" => "Plan not found"];
        }
        try {
            /*            dd('as');*/
            $usPrintingName = "CIP 1";
            $categoryTags = DB::table("finishing_category_tags")->select("name", "id")->get()->toArray();

            foreach ($plans as $plan) {
                $nfc = 0;
                $query_id = $plan->query_id;
                $query = UsCustomerOrderLastest::where('id', $query_id)->first();
                $total_qty_nfc = 0;
                $total_qty_used_nfc = 0;
                $nfc_detail = [];
                foreach ($query->order_Detail as $singledetail) {
                    $tier = $plan->tier;
                    $tiername = "sku_qty$tier";
                    foreach ($singledetail->all_finishing as $singlefinish) {
                        if ($singlefinish->finishing_id == 182) {
                            $nfc = 1;
                            $detailqtynfc = array_sum(json_decode($singledetail->$tiername));
                            $this_nfc_used = selectMylorSlab($detailqtynfc);;
                            $price_nfc = ($this_nfc_used * 0.10) / $detailqtynfc;
                            $nfc_detail[$singledetail->order_no]['unit_cost'] = $price_nfc;
                            $nfc_detail[$singledetail->order_no]['total_price'] = $price_nfc * $detailqtynfc;
                            $nfc_detail[$singledetail->order_no]['qty_exact'] = $detailqtynfc;
                            $nfc_detail[$singledetail->order_no]['qty_used'] = $this_nfc_used;
                        }
                    }
                }



                $isPantonColorGreaterThan6 = 0;
                $isUS = strpos($plan->plan_method, "US") !== false;

                $country_id = $plan->xml_machine->country;
                $latestDetailsTotalCost =
                    $sameDieLayouts =
                    $sameMaterialInPlan =
                    $planFinishes =
                    $sameComponentFinishes =
                    $sameComponentLayouts =
                    $calculationOfCPIPrinting =
                    $overAllComponents = [];
                $sameStraitLineGluingInPlan = 0;
                $sameAutoBottomInPlan = 0;

                $panton = 0;
                $mainlayout = [];

                foreach ($plan->layouts as $layoutkey => $layout) {
                    $sameDie = $layout->same_die;
                    if (!array_key_exists($sameDie, $sameDieLayouts)) {
                        $sameDieLayouts[$sameDie] = [];
                    }
                    $query_details = $layout->placedObjects->first()->query_detail;

                    $noOfColorsInDetail = $query_details ? $query_details->no_of_color : 0;
                    if (@$_REQUEST["id"] == 12) {
                        dump($noOfColorsInDetail);
                    }
                    $total_layout_qty = $layout->placedObjects->sum("RequiredCopies");
                    // $qty = $layout->placedObjects->sum("RequiredCopies");
                    $layoutSheets = $layout->Copies - $layout->WastageCopies;
                    $totalSheets = $layout->Copies;
                    $material = @$query_details->material;
                    $materialPrice = @$material->finishing_source_prices->where("country_source_id", $country_id)->where("machine_id", $plan->machine_id)->first();

                    $cutSheetSize = explode(" ", $layout->CutSheetSize);
                    $width = (int)$cutSheetSize[0] / 1000;
                    $length = (int)$cutSheetSize[1] / 1000;
                    $sheetSqm = $width * $length;
                    $weight = ($material->gram * $sheetSqm) / 1000;
                    $material->width = $width;
                    $material->length = $length;
                    $material->sheetSqm = $sheetSqm;
                    $material->weight = $weight;
                    //                    dd($materialPrice,$weight,$material,$query_details,$layout->placedObjects->first());
                    $material->sheet_cost = $weight * $materialPrice->kg_price;
                    $material->material_cost = ($weight * $materialPrice->kg_price) * $totalSheets;
                    $allFinishing = $query_details->all_finishing_name;

                    $planMaterial = [
                        "name" => $material->product_name,
                        //                        "qty" => (@$sameMaterialInPlan[$material->id]["qty"] ?? 0) + 1,
                        //                        "cost" => $material->material_cost,
                        "total" => (@$sameMaterialInPlan[$material->id]["total"] ?? 0) + $material->material_cost,
                        "sheets" => (@$sameMaterialInPlan[$material->id]["sheets"] ?? 0) + $totalSheets,
                        "sheet_cost" => $material->sheet_cost,
                    ];
                    $sameMaterialInPlan[$material->id] = $planMaterial;
                    $layout->material = $material;
                    $finishingNamesByParentID = $allFinishing->where("p_finish_id", "!=", null)->pluck("p_finish_id", "dev_name")->toArray();
                    $defaultID = @$finishingNamesByParentID["diff_for_all_sku"] ?? 0;
                    $finishingDevNames = $allFinishing->where("dev_name", "!=", null)->pluck("dev_name")->toArray();
                    $startupCountForAutoBottom = $startupCountForStraitLine = 0;
                    $orderNos = $layout->placedObjects->pluck('order_no')->unique()->values()->toArray();


                    $finishall = $this->getAllFinish($layout);


                    $finishall = array_unique($finishall);
                    $allFinishing = FinishingOption::wherein('id', $finishall)->get();
                    $allfinishname = $allFinishing->pluck('name')->toArray();
                    $allfinishnameOld = $allFinishing->pluck('finish_name_old')->toArray();


                    foreach ($allFinishing as $finishing) {
                        //                        dd($finishing);
                        $namekey = str_replace(" ", "_", $finishing->name);
                        $processedOrders = [];
                        $qtyused = 0;
                        foreach ($layout->placedObjects as $singleplaceobject) {
                            $orderNo = $singleplaceobject->query_detail->order_no;

                            $finishid = $singleplaceobject->query_detail->all_finishing->pluck('finishing_id')->toArray();

                            if (in_array(44, $finishid)) {
                                if (($key = array_search(43, $finishid)) !== false) {
                                    unset($finishid[$key]);
                                }
                            }


                            if (in_array($finishing->id, $finishid)) {
                                $qtyused += $singleplaceobject->RequiredCopies;
                                $processedOrders[$orderNo] = $orderNo;
                            }
                        }
                        $mainlayout[$layoutkey][$namekey]['usedorder'] = $processedOrders;
                        $mainlayout[$layoutkey][$namekey]['usedqty'] = $qtyused;


                        if ($finishing->category_tag == 1) {
                            //                           $this->category_one($finishing,$allfinishname,$mainlayout,$namekey,$layoutkey,$isUS,$query_details);

                            if ("3D Raised Spot UV" == $finishing->finish_name_old) {
                                if (in_array("Diff for All Sku 3D Raised Spot UV", $allfinishnameOld)) {
                                    $newarray = [];
                                    foreach ($mainlayout as $singlelayout) {
                                        if (@$singlelayout[$finishing->name]['mainorder']) {
                                            if (is_array(@$singlelayout[$finishing->name]['mainorder'])) {
                                                $newarray = array_merge($newarray, @$singlelayout[$namekey]['mainorder']);
                                            }
                                        }
                                    }
                                    $result = array_unique($newarray);
                                    $resultnew = [];
                                    if ($newarray) {
                                        $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $newarray);
                                    } else {
                                        $resultnew = $singlelayout[$namekey]['usedorder'];
                                    }
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                                    $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } elseif ("Spot UV" == $finishing->finish_name_old) {

                                if (in_array("Diff for All Sku SpotUv", $allfinishnameOld)) {
                                    $newarray = [];
                                    foreach ($mainlayout as $singlelayout) {
                                        if (@$singlelayout[$finishing->name]['mainorder']) {
                                            if (is_array(@$singlelayout[$namekey]['mainorder'])) {
                                                //                                            dd($singlelayout);
                                                $newarray = array_merge($newarray, @$singlelayout[$finishing->dev_name]['mainorder']);
                                            }
                                        }
                                    }
                                    $result = array_unique($newarray);
                                    /*                                    $resultnew=[];*/
                                    //                                    if($newarray) {
                                    $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $newarray);
                                    //                                    }else{
                                    //                                        $resultnew=$singlelayout[$namekey]['usedorder'];
                                    //                                    }
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                                    $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } elseif ("cmyk" == $finishing->dev_name) {
                                if ($isUS) {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 0;
                                    $mainlayout[$layoutkey][$namekey]['sheet'] = 0;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } elseif ("panton" == $finishing->dev_name) {
                                if (!$isUS) {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 0;
                                    $mainlayout[$layoutkey][$namekey]['sheet'] = 0;
                                }
                                //                                dd($query_details->no_of_color);
                            } elseif ("us_printing" == $finishing->name) {
                                if (!$isUS) {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 0;
                                    $mainlayout[$layoutkey][$namekey]['usedqty'] = 0;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } else {
                                $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                            }
                        } else if ($finishing->category_tag == 2) {
                            $newarray = [];
                            foreach ($mainlayout as $singlelayout) {
                                if (@$singlelayout[$namekey]['mainorder']) {
                                    if (is_array($singlelayout[$namekey]['mainorder'])) {
                                        $newarray = array_merge($newarray, @$singlelayout[$namekey]['mainorder']);
                                    }
                                }
                            }
                            $result = array_unique($newarray);
                            $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $result);

                            $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                            $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                        } else if ($finishing->category_tag == 4 || $finishing->category_tag == 5) {
                            $newarray = [];

                            foreach ($mainlayout as $singlelayout) {
                                if (@$singlelayout[$namekey]['mainorder']) {
                                    if (is_array(@$singlelayout[$namekey]['mainorder'])) {
                                        $newarray = array_merge($newarray, @$singlelayout[$namekey]['mainorder']);
                                    }
                                }
                            }

                            $result = array_unique($newarray);
                            $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $result);

                            //dd($resultnew);
                            $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                            $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                            if ($finishing->finish_name_old == "Straight Line Gluing") {
                                $sum = count($resultnew);
                                $sameStraitLineGluingInPlan = $sameStraitLineGluingInPlan + $sum;
                            }
                            if ($finishing->finish_name_old == "Auto Bottom") {
                                $sum = count($resultnew);
                                $sameAutoBottomInPlan = $sameAutoBottomInPlan + $sum;
                            }
                        } elseif ($finishing->category_tag == 3) {

                            $CuttingLength = $layout->CuttingLength;
                            $CreasingLength = $layout->CreasingLength;
                            $PerforationLength = $layout->PerforationLength;


                            $newarray = [];
                            $x = 1;
                            $machine29 = (int) $plan->machine_id === 29;
                            $isDieCharge = $machine29 && in_array((string) $finishing->dev_name, ['die_making', 'die_cutting'], true);
                            $dieProjects = '';
                            if ($machine29 && !$isDieCharge) {
                                $dieProjects = $layout->placedObjects->pluck('order_no')->filter(function ($orderNo) {
                                    return $orderNo !== null && $orderNo !== '';
                                })->unique()->sort()->values()->implode(',');
                            }
                            foreach ($mainlayout as $singlelayout) {
                                if (!@$singlelayout[$namekey]['die']['CuttingLength']) {
                                    continue;
                                }
                                if ($singlelayout[$namekey]['die']['CuttingLength'] != $CuttingLength) {
                                    continue;
                                }
                                if ($singlelayout[$namekey]['die']['CreasingLength'] != $CreasingLength) {
                                    continue;
                                }
                                if ($singlelayout[$namekey]['die']['PerforationLength'] != $PerforationLength) {
                                    continue;
                                }
                                if ($isDieCharge || !$machine29 || ((string) (@$singlelayout[$namekey]['die']['projects'] ?? '') === $dieProjects)) {
                                    $x = 0;
                                    break;
                                }
                            }
                            $mainlayout[$layoutkey][$namekey]['mainstartup'] = $x;
                            $mainlayout[$layoutkey][$namekey]['die']['CuttingLength'] = $CuttingLength;
                            $mainlayout[$layoutkey][$namekey]['die']['CreasingLength'] = $CreasingLength;
                            $mainlayout[$layoutkey][$namekey]['die']['PerforationLength'] = $PerforationLength;
                            $mainlayout[$layoutkey][$namekey]['die']['projects'] = $dieProjects;
                            if ($finishing->finish_name_old == "Die Making" && $x == 1) {
                                $mainlayout[$layoutkey][$namekey]['usedqty'] = ($layout->CuttingLength + $layout->CreasingLength + $layout->PerforationLength) / 25.4;
                                //    2000 inch add by us
                                if ($isUS) {
                                    $mainlayout[$layoutkey][$namekey]['usedqty'] = $mainlayout[$layoutkey][$namekey]['usedqty'] + 200;
                                }
                            } else {
                                if ($finishing->finish_name_old == "Die Making") {
                                    $mainlayout[$layoutkey][$namekey]['usedqty'] = 0;
                                }
                            }
                        }
                    }

                    foreach ($allFinishing as $finishing) {

                        if (($plan->machine_id == 18 || $plan->machine_id == 23) && $finishing->dev_name == "cmyk") {
                            $cutSheetSize = explode(" ", $layout->CutSheetSize);
                            $max_size_cut_sheet = (int)$cutSheetSize[0];
                            $min_size_cut_sheet = (int)$cutSheetSize[1];
                            $single_sheet_sqm = ($min_size_cut_sheet / 1000) * ($max_size_cut_sheet / 1000);
                            $single_sheet_sqm = $single_sheet_sqm * $layoutSheets;
                            $press = PressSize::where('from_size', '=', $min_size_cut_sheet)
                                ->where('to_size', '=', $max_size_cut_sheet)
                                ->first();
                            //                            dump($press,$min_size_cut_sheet,$max_size_cut_sheet);
                            //                            dd(getHidelbergPrices($layout->placedObjects->pluck('query_detail'),$layoutSheets,$press->id,$single_sheet_sqm));
                            $heidelprices = getHidelbergPrices($layout->placedObjects->pluck('query_detail'), $layoutSheets, $press->id, $single_sheet_sqm);
                            $sheets = $layoutSheets;
                            $sheetCost = ($heidelprices / $layoutSheets ?? 2);
                            $unitCost = 0;
                            $startUpCost = $actualStartUpCost =   0;
                        } else if ($plan->machine_id == 19 && $finishing->dev_name == "cmyk") {
                            $cutSheetSize = explode(" ", $layout->CutSheetSize);
                            $min_size_cut_sheet = (int)$cutSheetSize[0];
                            $max_size_cut_sheet = (int)$cutSheetSize[1];
                            /*                            dd($finishing, $layoutSheets, $layout,$layout->material);*/

                            if ($finishing->dev_name == "cmyk") {
                                $hp_prices = HpIndigoPricing::where('min', '<=', $layoutSheets)
                                    ->where('max', '>=', $layoutSheets)
                                    ->where('min_gram', '<=', $layout->material->gram)
                                    ->where('max_gram', '>=', $layout->material->gram)
                                    ->where('size_from', '>=', $min_size_cut_sheet)
                                    ->where('size_to', '>=', $max_size_cut_sheet)
                                    ->first();
                                if ($layout->material != null) {
                                    $grammage = $layout->material->biotech_gramage;
                                } else {
                                    $grammage = $layout->material->gram;
                                }
                                //                                dd($hp_prices,$grammage);
                                $sheetCost = ($hp_prices->price ?? 0);
                                $unitCost = 0;
                                if ($layoutSheets <= 9) {
                                    $startUpCost = $actualStartUpCost =  $hp_prices->starting_price ?? 0;
                                } else {
                                    $startUpCost = $actualStartUpCost =   0;
                                }
                                $sheets = $layoutSheets;
                                //                            dd($hp_prices);
                            } else {
                                $sheets = $layoutSheets;
                                $sourcePrice = $finishing->finishing_source_prices->where("country_source_id", $country_id)->where("machine_id", $plan->machine_id)->where('type', 'finishes')->first();
                                $sheetCost = @$sourcePrice->sheet_price ?? 0;
                                $unitCost = @$sourcePrice->unit_price ?? 0;
                                $startUpCost = $actualStartUpCost = @$sourcePrice->startup_price ?? 0;
                            }
                        } else {
                            $sheets = $layoutSheets;
                            $sourcePrice = $finishing->finishing_source_prices->where("country_source_id", $country_id)->where("machine_id", $plan->machine_id)->where('type', 'finishes')->first();
                            $sheetCost = @$sourcePrice->sheet_price ?? 0;
                            $unitCost = @$sourcePrice->unit_price ?? 0;
                            $startUpCost = $actualStartUpCost = @$sourcePrice->startup_price ?? 0;
                        }



                        $finishing->sheet_cost = (float)$sheetCost;
                        $finishing->unit_cost = (float)$unitCost;
                        $finishing->no_of_sheet = $sheets;
                        $finishing->unit_qty = $total_layout_qty;
                        $namekey = str_replace(" ", "_", $finishing->name);
                        if (@$mainlayout[$layoutkey][$namekey]) {
                            $startUpCostcheck = @$mainlayout[$layoutkey][$namekey]['mainstartup'] ?? 0;
                            $usedqty = @$mainlayout[$layoutkey][$namekey]['usedqty'] ?? 0;
                            $sheetnew = $mainlayout[$layoutkey][$namekey]['sheet'] ?? $finishing->no_of_sheet;
                        } else {
                            $startUpCostcheck = 0;
                            $usedqty = 0;
                            $sheetnew = 0;
                        }
                        $startUpCost = $startUpCostcheck * $startUpCost;



                        if ($finishing->finish_name_old == "Panton color") {
                            $totalCost = $query_details->color * ($sheetCost * $finishing->no_of_sheet) + ($unitCost * $usedqty);
                        } else if ($finishing->dev_name == "magnetic_closure") {
                            $finishnewval = $query_details->all_finishing->where("finishing_id", $finishing->id)->first();
                            if ($finishnewval) {
                                $finishValue = $finishnewval->value;
                            } else {
                                $finishValue = 0;
                            }
                            $totalCost = $unitCost * $finishValue * $usedqty;
                        } else {
                            $totalCost = ($sheetCost * $sheetnew) + ($unitCost * $usedqty);
                        }
                        if ((int) $plan->machine_id === 29 && stripos((string) $finishing->name, 'CIP') !== false) {
                            $totalCost = 0;
                            $startUpCost = 0;
                            $actualStartUpCost = 0;
                        }
                        // Machine 29: Double Tape is charged per sqm (machine29_plan), not per unit.
                        // Startup stays charged once per project by machine29_apply_plan.
                        if ((int) $plan->machine_id === 29 && stripos((string) $finishing->name, 'double tape') !== false) {
                            $totalCost = 0;
                        }
                        // Machine 29: Per-Punch Cost (blister) is charged in machine29_plan (ct x ups x 2 x rate).
                        if ((int) $plan->machine_id === 29 && stripos((string) $finishing->name, 'punch') !== false) {
                            $totalCost = 0;
                            $startUpCost = 0;
                            $actualStartUpCost = 0;
                        }
                        $finishing->unit_qty = $usedqty;
                        $finishing->samedie = $startUpCostcheck;
                        $uniqueOrdersForFinish = array_key_exists($finishing->id, $planFinishes) ? array_merge($planFinishes[$finishing->id]["orders"], $orderNos) : $orderNos;
                        $planSingleFinish = [
                            "id" => $finishing->id,
                            "name" => $finishing->name,
                            "qty" => (@$planFinishes[$finishing->id]["qty"] ?? 0) + ($unitCost != 0 ? $finishing->unit_qty : $sheets),
                            "cost" => $unitCost != 0 ? $unitCost : $sheetCost,
                            "total" => (@$planFinishes[$finishing->id]["total"] ?? 0) + $totalCost,
                            "startUp" => $actualStartUpCost,
                            "category" => $defaultID == $finishing->id ? 1 : $finishing->category_tag,
                            "orders" => $uniqueOrdersForFinish,
                            "dev_name" => $finishing->dev_name,
                        ];
                        if ($finishing->dev_name == "us_printing" && $isUS && $noOfColorsInDetail > 6) {
                            $calculationOfCPIPrinting = [
                                "name" => $usPrintingName,
                                "qty" => (@$calculationOfCPIPrinting["qty"] ?? 0) + $sheets,
                                "cost" => $sheetCost,
                                "total" => (@$calculationOfCPIPrinting["total"] ?? 0) + $totalCost,
                            ];
                            $isPantonColorGreaterThan6 += 1;
                        }

                        $finishing->startup_cost = $startUpCost;
                        $finishing->totalCost = $totalCost;

                        $planFinishes[$finishing->id] = $planSingleFinish;
                    }


                    $layout->material_cost = $material->material_cost;
                    $layout->placed_object_counts = $layout->placedObjects->count();
                    $updatedAllFinishing = [];

                    foreach ($allFinishing->toArray() as $finish) {
                        $updatedAllFinishing[] = $finish;
                        if ($finish["dev_name"] == "us_printing") {
                            if ($noOfColorsInDetail > 6) {
                                $finish["name"] = $usPrintingName;
                                $updatedAllFinishing[] = $finish;
                            }
                        }
                    }
                    $layout->finishes = $updatedAllFinishing;


                    $newarrvalues = [];
                    foreach ($layout->finishes as $single_placeobject) {
                        if ($single_placeobject['totalCost'] > 0) {
                            $newdatav['name'] = $single_placeobject['name'];
                            $newdatav['sheet_cost'] = $single_placeobject['sheet_cost'];
                            $newdatav['unit_cost'] = $single_placeobject['unit_cost'];
                            $newdatav['no_of_sheet'] = $single_placeobject['no_of_sheet'];
                            $newdatav['unit_qty'] = $single_placeobject['unit_qty'];
                            $newdatav['startup_cost'] = $single_placeobject['startup_cost'];
                            $newdatav['samedie'] = @$single_placeobject['samedie'] ?? 0;
                            $newdatav['totalCost'] = $single_placeobject['totalCost'];

                            array_push($newarrvalues, $newdatav);
                        }
                    }
                    $layout->calculate_new_values = $newarrvalues;

                    $totalcostfinish = array_sum(array_column($newarrvalues, 'totalCost'));
                    $totalcoststartup = array_sum(array_column($newarrvalues, 'startup_cost'));
                    $layout->total_cost = $totalcoststartup + $totalcostfinish + $material->material_cost;




                    //                    if(@$_REQUEST['misc']==5){
                    if ($isUS) {
                        $layout->total_cost = round((($totalcoststartup + $totalcostfinish + $material->material_cost) * 1.05), 3);
                        $misc = round((($totalcoststartup + $totalcostfinish + $material->material_cost) * 0.05), 3);
                        $newdatav['name'] = "Misc Charges (5%)";
                        $newdatav['totalCost'] = $misc;
                        $newdatav['unit_qty'] = 0;
                        $newdatav['unit_cost'] = 0;
                        $newdatav['no_of_sheet'] = 0;
                        $newdatav['sheet_cost'] = 0;
                        array_push($newarrvalues, $newdatav);
                    }
                    $firstplacedObjectDetail = $layout->placedObjects->first()->query_detail;
                    if ($firstplacedObjectDetail->image == 166) {
                        $layout->total_cost = 0;
                        $newarrvalues = [];
                    }




                    $layout->calculate_new_values = $newarrvalues;
                    //                    }

                    foreach ($layout->placedObjects as $placedObject) {
                        $placedObject->total_cost = ($layout->total_cost * ($placedObject->AreaUsage / 100));
                        $placedObject->unit_cost = ($placedObject->total_cost / $placedObject->ProducedCopies);
                    }


                    $details = $layout->placedObjects->groupBy("order_no");
                    $query_details = [];
                    foreach ($details as $order_no => $project_detail) {
                        //                        dd($project_detail);
                        $firstProject = $project_detail->first();
                        $detail = $firstProject->query_detail;
                        $tier = "tier$plan->tier";
                        $qty = $detail->sku_all->sum($tier);
                        $totalCost = $project_detail->sum("total_cost");
                        $detailSingle = (object)[
                            "ProducedCopies" => $project_detail->sum("ProducedCopies"),
                            "RequiredCopies" => $project_detail->sum("RequiredCopies"),
                            "Ups" => $project_detail->sum("Ups"),
                            "AreaUsage" => $project_detail->sum("AreaUsage"),
                            "total_cost" => $project_detail->sum("total_cost"),
                            "unit_cost" => $firstProject->unit_cost,
                            "job_name" => $detail->job_name,
                        ];
                        $nfccostthisorder = 0;
                        //                        if(@$_REQUEST['userid']==54){
                        foreach ($nfc_detail as $keynfc => $value) {
                            if ($keynfc == $order_no) {
                                $nfccostthisorder = $value['unit_cost'] * $project_detail->sum("RequiredCopies");
                            }
                        }
                        //                        }
                        $job_name = $detail->job_name;
                        if ($nfccostthisorder > 0) {
                            $job_name = $job_name . " (NFC Cost: $" . $nfccostthisorder . ")";
                        }

                        $overAllComponents[$order_no] = [
                            "job_name" => $job_name,
                            "qty" => $qty,
                            "total" => (array_key_exists($order_no, $overAllComponents) ? $overAllComponents[$order_no]["total"] : 0) + $project_detail->sum("total_cost") + $nfccostthisorder,
                            "weight_overall" => @$details_weight[$order_no] ?? 0,
                            "weight" => ((@$details_weight[$order_no] ?? 0) * $qty) / 1000,
                        ];
                        $query_details[$order_no] = $detailSingle;

                        if (array_key_exists($order_no, $latestDetailsTotalCost)) {
                            $latestDetailsTotalCost[$order_no] += $totalCost;
                        } else {
                            $latestDetailsTotalCost[$order_no] = $totalCost;
                        }
                    }
                    //                    dd($query_details);
                    $layout->Components = $query_details;
                    //

                }


                $plan->components = $overAllComponents;
                $plan->placed_objects_count = $plan->layouts->sum("placed_object_counts");
                $plan->total_cost = $plan->layouts->sum("total_cost");
                $plan->query_detail_cost = $latestDetailsTotalCost;
                $plan->same_die_count = $sameDieLayouts;
                $plan->plan_materials = $sameMaterialInPlan;
                //                dd($plan);
                $plan->categories = ["", $plan->layouts->count(), $plan->quote->order_Detail->count(), count($plan->same_die_count), $sameStraitLineGluingInPlan, $sameAutoBottomInPlan];
                if ($isUS) {
                    $plan->total_weight = 0;
                    $plan->shipment_price = $plan->total_cost / 10;
                }

                $planFinishesNew_1 = $planFinishesNew = [];
                foreach ($planFinishesNew_1 as $finish) {
                    $planFinishesNew[] = $finish;
                    if ($isPantonColorGreaterThan6 && $finish["dev_name"] == "us_printing" && $calculationOfCPIPrinting) {
                        $finish["name"] = $calculationOfCPIPrinting["name"];
                        $finish["qty"] = $calculationOfCPIPrinting["qty"];
                        $finish["cost"] = $calculationOfCPIPrinting["cost"];
                        $finish["total"] = $calculationOfCPIPrinting["total"];
                        $finish["category_count"] = $isPantonColorGreaterThan6;

                        $planFinishesNew[] = $finish;
                    }
                }
                $plan->plan_finishes = $planFinishesNew;
                $newCategoryTags = [];
                foreach ($categoryTags as $tag) {
                    $tag = get_object_vars($tag);
                    $tag["count"] = @$plan->categories[$tag["id"]] ?? 0;
                    $newCategoryTags[] = $tag;
                }
                $plan->category_tag = $newCategoryTags;


                // summary

                $finaltotal = 0;


                /////   Summary plan Material
                foreach ($plan->plan_materials as $key200 => $singlematerial) {
                    $singlematerial = is_array($singlematerial)
                        ? $singlematerial
                        : (array) $singlematerial;
                    $slug = (string) ($singlematerial['name'] ?? '');
                    if ($slug === '') {
                        continue;
                    }
                    // PHP 8+: array keys must be int|string — never use the material array as offset
                    $summary[$slug]['norration'] = $singlematerial['name'] ?? null;
                    $summary[$slug]['qty'] = !empty($singlematerial['unit_cost'])
                        ? ($singlematerial['unit_qty'] ?? null)
                        : ($singlematerial['sheets'] ?? null);
                    $summary[$slug]['cost'] = !empty($singlematerial['unit_cost'])
                        ? ($singlematerial['unit_cost'] ?? null)
                        : ($singlematerial['sheet_cost'] ?? null);
                    $summary[$slug]['unit'] = !empty($singlematerial['unit_cost']) ? 'unit' : 'sheet';
                    $summary[$slug]['total'] = $singlematerial['total'] ?? null;
                }

                foreach ($plan->layouts as $singlelayput) {
                    foreach ($singlelayput->calculate_new_values as $finishdetail) {
                        $slug = strtolower(str_replace(' ', '_', $finishdetail['name']));
                        $slug2 = strtolower(str_replace(' ', '_', $finishdetail['name'] . "_startup"));
                        $name2 = $finishdetail['name'] . " / Startup";

                        if (@$summary[$slug]) {
                            $summary[$slug]['norration'] = @$finishdetail['name'];
                            $summary[$slug]['qty'] += @$finishdetail['sheet_cost'] > 0 ? @$finishdetail['no_of_sheet'] : @$finishdetail['unit_qty'];
                            $summary[$slug]['cost'] = @$finishdetail['sheet_cost'] > 0 ? @$finishdetail['sheet_cost'] : @$finishdetail['unit_cost'];
                            $summary[$slug]['unit'] = @$finishdetail['unit_cost'] > 0 ? 'unit' : 'sheet';
                            $summary[$slug]['total'] = @$summary[$slug]['total'] + @$finishdetail['totalCost'];
                        } else {
                            $summary[$slug]['norration'] = $finishdetail['name'];
                            $summary[$slug]['qty'] = @$finishdetail['unit_cost'] > 0 ? @$finishdetail['unit_qty'] : @$finishdetail['no_of_sheet'];
                            $summary[$slug]['cost'] = @$finishdetail['unit_cost'] > 0 ? @$finishdetail['unit_cost'] : @$finishdetail['sheet_cost'];
                            $summary[$slug]['unit'] = @$finishdetail['unit_cost'] > 0 ? 'unit' : 'sheet';
                            $summary[$slug]['total'] = @$finishdetail['totalCost'];
                        }

                        if (@$summary[$slug2]) {
                            $summary[$slug2]['norration'] = @$name2;
                            $summary[$slug2]['qty'] += @$finishdetail['samedie'] > 0 ? @$finishdetail['samedie'] : 0;
                            $summary[$slug2]['cost'] += @$finishdetail['startup_cost'] > 0 ? @$finishdetail['startup_cost'] : 0;
                            $summary[$slug2]['unit'] = 'unit';
                            $summary[$slug2]['total'] = @$summary[$slug2]['cost'];
                        } else {
                            $summary[$slug2]['norration'] = $name2;
                            $summary[$slug2]['qty'] = @$finishdetail['samedie'] > 0 ? @$finishdetail['samedie'] : 0;
                            $summary[$slug2]['cost'] = @$finishdetail['startup_cost'] > 0 ? @$finishdetail['startup_cost'] : 0;
                            $summary[$slug2]['unit'] = 'unit';
                            $summary[$slug2]['total'] = @$summary[$slug2]['cost'];
                        }
                    }
                }

                foreach ($summary as $key123 => $singlesum) {
                    $string = $singlesum['norration'];
                    if (strpos($string, 'Startup') !== false) {
                        if (@$singlesum['qty']) {
                            $qty = 1;
                        }
                        $summary[$key123]['cost'] = $qty ? $singlesum['total'] / $qty : 0;
                    }
                }
                //                if(@$_REQUEST['userid']==54){
                if ($nfc == 1) {
                    $unit_costs = array_column($nfc_detail, 'unit_cost');
                    $qty_exacts = array_column($nfc_detail, 'qty_exact');
                    $total_price = array_column($nfc_detail, 'total_price');

                    $summary['nfc_embedded']['norration'] = 'NFC Embedded';
                    $summary['nfc_embedded']['qty'] = array_sum($qty_exacts);
                    $summary['nfc_embedded']['cost'] = array_sum($unit_costs) / count($unit_costs);
                    $summary['nfc_embedded']['total'] = array_sum($total_price);
                }
                //                }

                $finaltotal = 0;
                foreach ($summary as $item) {
                    $finaltotal += $item['total'];
                }


                //                if(@$_REQUEST['misc']==5) {
                //                    $summary['misc']['norration'] = "Misc Charges";
                //                    $summary['misc']['qty'] = 1;
                //                    $summary['misc']['cost'] =(int)(  $finaltotal * 0.05);
                //                    $summary['misc']['total'] =(int)( $finaltotal * 0.05);
                //                    $finaltotal = (int)($finaltotal + ($finaltotal * 0.05));
                ////                    dd($summary);
                //                }

                [$summary, $finaltotal] = \machine29_apply_plan($plan, $summary, $finaltotal);

                $plan->finaltotal = $finaltotal;
                $plan->summary = $summary;
            }

            return $plans;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function plannew($plans, $details_weight)
    {


        if (!$plans->count()) {
            return ["status" => false, "message" => "Plan not found"];
        }
        try {
            /*            dd('as');*/
            $usPrintingName = "CIP 1";
            $categoryTags = DB::table("finishing_category_tags")->select("name", "id")->get()->toArray();

            foreach ($plans as $plan) {
                $nfc = 0;
                $query_id = $plan->query_id;
                $query = UsCustomerOrderLastest::where('id', $query_id)->first();
                $total_qty_nfc = 0;
                $total_qty_used_nfc = 0;
                $nfc_detail = [];
                foreach ($query->order_Detail as $singledetail) {
                    $tier = $plan->tier;
                    $tiername = "sku_qty$tier";
                    foreach ($singledetail->all_finishing as $singlefinish) {
                        if ($singlefinish->finishing_id == 182) {
                            $nfc = 1;
                            $detailqtynfc = array_sum(json_decode($singledetail->$tiername));
                            $this_nfc_used = selectMylorSlab($detailqtynfc);;
                            $price_nfc = ($this_nfc_used * 0.10) / $detailqtynfc;
                            $nfc_detail[$singledetail->order_no]['unit_cost'] = $price_nfc;
                            $nfc_detail[$singledetail->order_no]['total_price'] = $price_nfc * $detailqtynfc;
                            $nfc_detail[$singledetail->order_no]['qty_exact'] = $detailqtynfc;
                            $nfc_detail[$singledetail->order_no]['qty_used'] = $this_nfc_used;
                        }
                    }
                }



                $isPantonColorGreaterThan6 = 0;
                $isUS = strpos($plan->plan_method, "US") !== false;

                $country_id = $plan->xml_machine->country;
                $latestDetailsTotalCost =
                    $sameDieLayouts =
                    $sameMaterialInPlan =
                    $planFinishes =
                    $sameComponentFinishes =
                    $sameComponentLayouts =
                    $calculationOfCPIPrinting =
                    $overAllComponents = [];
                $sameStraitLineGluingInPlan = 0;
                $sameAutoBottomInPlan = 0;

                $panton = 0;
                $mainlayout = [];

                foreach ($plan->layouts as $layoutkey => $layout) {
                    $sameDie = $layout->same_die;
                    if (!array_key_exists($sameDie, $sameDieLayouts)) {
                        $sameDieLayouts[$sameDie] = [];
                    }
                    $query_details = $layout->placedObjects->first()->query_detail;

                    $noOfColorsInDetail = $query_details ? $query_details->no_of_color : 0;
                    if (@$_REQUEST["id"] == 12) {
                        dump($noOfColorsInDetail);
                    }
                    $total_layout_qty = $layout->placedObjects->sum("RequiredCopies");
                    // $qty = $layout->placedObjects->sum("RequiredCopies");
                    $layoutSheets = $layout->Copies - $layout->WastageCopies;
                    $totalSheets = $layout->Copies;
                    $material = @$query_details->material;
                    $materialPrice = @$material->finishing_source_prices->where("country_source_id", $country_id)->where("machine_id", $plan->machine_id)->first();

                    $cutSheetSize = explode(" ", $layout->CutSheetSize);
                    $width = (int)$cutSheetSize[0] / 1000;
                    $length = (int)$cutSheetSize[1] / 1000;
                    $sheetSqm = $width * $length;
                    $weight = ($material->gram * $sheetSqm) / 1000;
                    $material->width = $width;
                    $material->length = $length;
                    $material->sheetSqm = $sheetSqm;
                    $material->weight = $weight;
                    //                    dd($materialPrice,$weight,$material,$query_details,$layout->placedObjects->first());
                    $material->sheet_cost = $weight * $materialPrice->kg_price;
                    $material->material_cost = ($weight * $materialPrice->kg_price) * $totalSheets;
                    $allFinishing = $query_details->all_finishing_name;

                    $planMaterial = [
                        "name" => $material->product_name,
                        //                        "qty" => (@$sameMaterialInPlan[$material->id]["qty"] ?? 0) + 1,
                        //                        "cost" => $material->material_cost,
                        "total" => (@$sameMaterialInPlan[$material->id]["total"] ?? 0) + $material->material_cost,
                        "sheets" => (@$sameMaterialInPlan[$material->id]["sheets"] ?? 0) + $totalSheets,
                        "sheet_cost" => $material->sheet_cost,
                    ];
                    $sameMaterialInPlan[$material->id] = $planMaterial;
                    $layout->material = $material;
                    $finishingNamesByParentID = $allFinishing->where("p_finish_id", "!=", null)->pluck("p_finish_id", "dev_name")->toArray();
                    $defaultID = @$finishingNamesByParentID["diff_for_all_sku"] ?? 0;
                    $finishingDevNames = $allFinishing->where("dev_name", "!=", null)->pluck("dev_name")->toArray();
                    $startupCountForAutoBottom = $startupCountForStraitLine = 0;
                    $orderNos = $layout->placedObjects->pluck('order_no')->unique()->values()->toArray();


                    $finishall = $this->getAllFinish($layout);


                    $finishall = array_unique($finishall);
                    $allFinishing = FinishingOption::wherein('id', $finishall)->get();
                    $allfinishname = $allFinishing->pluck('name')->toArray();

                    foreach ($allFinishing as $finishing) {
                        //                        dd($finishing);
                        $namekey = str_replace(" ", "_", $finishing->name);
                        $processedOrders = [];
                        $qtyused = 0;
                        foreach ($layout->placedObjects as $singleplaceobject) {
                            $orderNo = $singleplaceobject->query_detail->order_no;

                            $finishid = $singleplaceobject->query_detail->all_finishing->pluck('finishing_id')->toArray();

                            if (in_array(44, $finishid)) {
                                if (($key = array_search(43, $finishid)) !== false) {
                                    unset($finishid[$key]);
                                }
                            }


                            if (in_array($finishing->id, $finishid)) {
                                $qtyused += $singleplaceobject->RequiredCopies;
                                $processedOrders[$orderNo] = $orderNo;
                            }
                        }
                        $mainlayout[$layoutkey][$namekey]['usedorder'] = $processedOrders;
                        $mainlayout[$layoutkey][$namekey]['usedqty'] = $qtyused;


                        if ($finishing->category_tag == 1) {
                            //                           $this->category_one($finishing,$allfinishname,$mainlayout,$namekey,$layoutkey,$isUS,$query_details);

                            if ("3D Raised Spot UV" == $finishing->name) {
                                if (in_array("Diff for All Sku 3D Raised Spot UV", $allfinishname)) {
                                    $newarray = [];
                                    foreach ($mainlayout as $singlelayout) {
                                        if (@$singlelayout[$finishing->name]['mainorder']) {
                                            if (is_array(@$singlelayout[$finishing->name]['mainorder'])) {
                                                $newarray = array_merge($newarray, @$singlelayout[$namekey]['mainorder']);
                                            }
                                        }
                                    }
                                    $result = array_unique($newarray);
                                    $resultnew = [];
                                    if ($newarray) {
                                        $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $newarray);
                                    } else {
                                        $resultnew = $singlelayout[$namekey]['usedorder'];
                                    }
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                                    $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } elseif ("Spot UV" == $finishing->name) {
                                if (in_array("Diff for All Sku SpotUv", $allfinishname)) {
                                    $newarray = [];
                                    foreach ($mainlayout as $singlelayout) {
                                        if (@$singlelayout[$finishing->name]['mainorder']) {
                                            if (is_array(@$singlelayout[$namekey]['mainorder'])) {
                                                //                                            dd($singlelayout);
                                                $newarray = array_merge($newarray, @$singlelayout[$finishing->dev_name]['mainorder']);
                                            }
                                        }
                                    }
                                    $result = array_unique($newarray);
                                    /*                                    $resultnew=[];*/
                                    //                                    if($newarray) {
                                    $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $newarray);
                                    //                                    }else{
                                    //                                        $resultnew=$singlelayout[$namekey]['usedorder'];
                                    //                                    }
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                                    $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } elseif ("cmyk" == $finishing->dev_name) {
                                if ($isUS) {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 0;
                                    $mainlayout[$layoutkey][$namekey]['sheet'] = 0;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } elseif ("panton" == $finishing->dev_name) {
                                if (!$isUS) {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 0;
                                    $mainlayout[$layoutkey][$namekey]['sheet'] = 0;
                                }
                                //                                dd($query_details->no_of_color);
                            } elseif ("us_printing" == $finishing->name) {
                                if (!$isUS) {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 0;
                                    $mainlayout[$layoutkey][$namekey]['usedqty'] = 0;
                                } else {
                                    $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                                }
                            } else {
                                $mainlayout[$layoutkey][$namekey]['mainstartup'] = 1;
                            }
                        } else if ($finishing->category_tag == 2) {
                            $newarray = [];
                            foreach ($mainlayout as $singlelayout) {
                                if (@$singlelayout[$namekey]['mainorder']) {
                                    if (is_array($singlelayout[$namekey]['mainorder'])) {
                                        $newarray = array_merge($newarray, @$singlelayout[$namekey]['mainorder']);
                                    }
                                }
                            }
                            $result = array_unique($newarray);
                            $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $result);

                            $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                            $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                        } else if ($finishing->category_tag == 4 || $finishing->category_tag == 5) {
                            $newarray = [];

                            foreach ($mainlayout as $singlelayout) {
                                if (@$singlelayout[$namekey]['mainorder']) {
                                    if (is_array(@$singlelayout[$namekey]['mainorder'])) {
                                        $newarray = array_merge($newarray, @$singlelayout[$namekey]['mainorder']);
                                    }
                                }
                            }

                            $result = array_unique($newarray);
                            $resultnew = array_diff($singlelayout[$namekey]['usedorder'], $result);

                            //dd($resultnew);
                            $mainlayout[$layoutkey][$namekey]['mainstartup'] = count($resultnew);
                            $mainlayout[$layoutkey][$namekey]['mainorder'] = $resultnew;
                            if ($finishing->name == "Straight Line Gluing") {
                                $sum = count($resultnew);
                                $sameStraitLineGluingInPlan = $sameStraitLineGluingInPlan + $sum;
                            }
                            if ($finishing->name == "Auto Bottom") {
                                $sum = count($resultnew);
                                $sameAutoBottomInPlan = $sameAutoBottomInPlan + $sum;
                            }
                        } elseif ($finishing->category_tag == 3) {

                            $CuttingLength = $layout->CuttingLength;
                            $CreasingLength = $layout->CreasingLength;
                            $PerforationLength = $layout->PerforationLength;


                            $newarray = [];
                            $x = 1;
                            $machine29 = (int) $plan->machine_id === 29;
                            $isDieCharge = $machine29 && in_array((string) $finishing->dev_name, ['die_making', 'die_cutting'], true);
                            $dieProjects = '';
                            if ($machine29 && !$isDieCharge) {
                                $dieProjects = $layout->placedObjects->pluck('order_no')->filter(function ($orderNo) {
                                    return $orderNo !== null && $orderNo !== '';
                                })->unique()->sort()->values()->implode(',');
                            }
                            foreach ($mainlayout as $singlelayout) {
                                if (!@$singlelayout[$namekey]['die']['CuttingLength']) {
                                    continue;
                                }
                                if ($singlelayout[$namekey]['die']['CuttingLength'] != $CuttingLength) {
                                    continue;
                                }
                                if ($singlelayout[$namekey]['die']['CreasingLength'] != $CreasingLength) {
                                    continue;
                                }
                                if ($singlelayout[$namekey]['die']['PerforationLength'] != $PerforationLength) {
                                    continue;
                                }
                                if ($isDieCharge || !$machine29 || ((string) (@$singlelayout[$namekey]['die']['projects'] ?? '') === $dieProjects)) {
                                    $x = 0;
                                    break;
                                }
                            }
                            $mainlayout[$layoutkey][$namekey]['mainstartup'] = $x;
                            $mainlayout[$layoutkey][$namekey]['die']['CuttingLength'] = $CuttingLength;
                            $mainlayout[$layoutkey][$namekey]['die']['CreasingLength'] = $CreasingLength;
                            $mainlayout[$layoutkey][$namekey]['die']['PerforationLength'] = $PerforationLength;
                            $mainlayout[$layoutkey][$namekey]['die']['projects'] = $dieProjects;
                            if ($finishing->name == "Die Making" && $x == 1) {
                                $mainlayout[$layoutkey][$namekey]['usedqty'] = ($layout->CuttingLength + $layout->CreasingLength + $layout->PerforationLength) / 25.4;
                                //    2000 inch add by us
                                if ($isUS) {
                                    $mainlayout[$layoutkey][$namekey]['usedqty'] = $mainlayout[$layoutkey][$namekey]['usedqty'] + 200;
                                }
                            } else {
                                if ($finishing->name == "Die Making") {
                                    $mainlayout[$layoutkey][$namekey]['usedqty'] = 0;
                                }
                            }
                        }
                    }

                    foreach ($allFinishing as $finishing) {

                        if (($plan->machine_id == 18 || $plan->machine_id == 23) && $finishing->dev_name == "cmyk") {
                            $cutSheetSize = explode(" ", $layout->CutSheetSize);
                            $max_size_cut_sheet = (int)$cutSheetSize[0];
                            $min_size_cut_sheet = (int)$cutSheetSize[1];
                            $single_sheet_sqm = ($min_size_cut_sheet / 1000) * ($max_size_cut_sheet / 1000);
                            $single_sheet_sqm = $single_sheet_sqm * $layoutSheets;
                            $press = PressSize::where('from_size', '=', $min_size_cut_sheet)
                                ->where('to_size', '=', $max_size_cut_sheet)
                                ->first();
                            //                            dump($press,$min_size_cut_sheet,$max_size_cut_sheet);
                            //                            dd(getHidelbergPrices($layout->placedObjects->pluck('query_detail'),$layoutSheets,$press->id,$single_sheet_sqm));
                            $heidelprices = getHidelbergPrices($layout->placedObjects->pluck('query_detail'), $layoutSheets, $press->id, $single_sheet_sqm);
                            $sheets = $layoutSheets;
                            $sheetCost = ($heidelprices / $layoutSheets ?? 2);
                            $unitCost = 0;
                            $startUpCost = $actualStartUpCost =   0;
                        } else if ($plan->machine_id == 19 && $finishing->dev_name == "cmyk") {
                            $cutSheetSize = explode(" ", $layout->CutSheetSize);
                            $min_size_cut_sheet = (int)$cutSheetSize[0];
                            $max_size_cut_sheet = (int)$cutSheetSize[1];
                            /*                            dd($finishing, $layoutSheets, $layout,$layout->material);*/

                            if ($finishing->dev_name == "cmyk") {
                                $hp_prices = HpIndigoPricing::where('min', '<=', $layoutSheets)
                                    ->where('max', '>=', $layoutSheets)
                                    ->where('min_gram', '<=', $layout->material->gram)
                                    ->where('max_gram', '>=', $layout->material->gram)
                                    ->where('size_from', '>=', $min_size_cut_sheet)
                                    ->where('size_to', '>=', $max_size_cut_sheet)
                                    ->first();
                                if ($layout->material != null) {
                                    $grammage = $layout->material->biotech_gramage;
                                } else {
                                    $grammage = $layout->material->gram;
                                }
                                //                                dd($hp_prices,$grammage);
                                $sheetCost = ($hp_prices->price ?? 0);
                                $unitCost = 0;
                                if ($layoutSheets <= 9) {
                                    $startUpCost = $actualStartUpCost =  $hp_prices->starting_price ?? 0;
                                } else {
                                    $startUpCost = $actualStartUpCost =   0;
                                }
                                $sheets = $layoutSheets;
                                //                            dd($hp_prices);
                            } else {
                                $sheets = $layoutSheets;
                                $sourcePrice = $finishing->finishing_source_prices->where("country_source_id", $country_id)->where("machine_id", $plan->machine_id)->where('type', 'finishes')->first();
                                $sheetCost = @$sourcePrice->sheet_price ?? 0;
                                $unitCost = @$sourcePrice->unit_price ?? 0;
                                $startUpCost = $actualStartUpCost = @$sourcePrice->startup_price ?? 0;
                            }
                        } else {
                            $sheets = $layoutSheets;
                            $sourcePrice = $finishing->finishing_source_prices->where("country_source_id", $country_id)->where("machine_id", $plan->machine_id)->where('type', 'finishes')->first();
                            $sheetCost = @$sourcePrice->sheet_price ?? 0;
                            $unitCost = @$sourcePrice->unit_price ?? 0;
                            $startUpCost = $actualStartUpCost = @$sourcePrice->startup_price ?? 0;
                        }



                        $finishing->sheet_cost = (float)$sheetCost;
                        $finishing->unit_cost = (float)$unitCost;
                        $finishing->no_of_sheet = $sheets;
                        $finishing->unit_qty = $total_layout_qty;
                        $namekey = str_replace(" ", "_", $finishing->name);
                        if (@$mainlayout[$layoutkey][$namekey]) {
                            $startUpCostcheck = @$mainlayout[$layoutkey][$namekey]['mainstartup'] ?? 0;
                            $usedqty = @$mainlayout[$layoutkey][$namekey]['usedqty'] ?? 0;
                            $sheetnew = $mainlayout[$layoutkey][$namekey]['sheet'] ?? $finishing->no_of_sheet;
                        } else {
                            $startUpCostcheck = 0;
                            $usedqty = 0;
                            $sheetnew = 0;
                        }
                        $startUpCost = $startUpCostcheck * $startUpCost;



                        if ($finishing->name == "Panton color") {
                            $totalCost = $query_details->color * ($sheetCost * $finishing->no_of_sheet) + ($unitCost * $usedqty);
                        } else if ($finishing->dev_name == "magnetic_closure") {
                            $finishnewval = $query_details->all_finishing->where("finishing_id", $finishing->id)->first();
                            if ($finishnewval) {
                                $finishValue = $finishnewval->value;
                            } else {
                                $finishValue = 0;
                            }
                            $totalCost = $unitCost * $finishValue * $usedqty;
                        } else {
                            $totalCost = ($sheetCost * $sheetnew) + ($unitCost * $usedqty);
                        }
                        if ((int) $plan->machine_id === 29 && stripos((string) $finishing->name, 'CIP') !== false) {
                            $totalCost = 0;
                            $startUpCost = 0;
                            $actualStartUpCost = 0;
                        }
                        // Machine 29: Double Tape is charged per sqm (machine29_plan), not per unit.
                        // Startup stays charged once per project by machine29_apply_plan.
                        if ((int) $plan->machine_id === 29 && stripos((string) $finishing->name, 'double tape') !== false) {
                            $totalCost = 0;
                        }
                        // Machine 29: Per-Punch Cost (blister) is charged in machine29_plan (ct x ups x 2 x rate).
                        if ((int) $plan->machine_id === 29 && stripos((string) $finishing->name, 'punch') !== false) {
                            $totalCost = 0;
                            $startUpCost = 0;
                            $actualStartUpCost = 0;
                        }
                        $finishing->unit_qty = $usedqty;
                        $finishing->samedie = $startUpCostcheck;
                        $uniqueOrdersForFinish = array_key_exists($finishing->id, $planFinishes) ? array_merge($planFinishes[$finishing->id]["orders"], $orderNos) : $orderNos;
                        $planSingleFinish = [
                            "id" => $finishing->id,
                            "name" => $finishing->name,
                            "qty" => (@$planFinishes[$finishing->id]["qty"] ?? 0) + ($unitCost != 0 ? $finishing->unit_qty : $sheets),
                            "cost" => $unitCost != 0 ? $unitCost : $sheetCost,
                            "total" => (@$planFinishes[$finishing->id]["total"] ?? 0) + $totalCost,
                            "startUp" => $actualStartUpCost,
                            "category" => $defaultID == $finishing->id ? 1 : $finishing->category_tag,
                            "orders" => $uniqueOrdersForFinish,
                            "dev_name" => $finishing->dev_name,
                        ];
                        if ($finishing->dev_name == "us_printing" && $isUS && $noOfColorsInDetail > 6) {
                            $calculationOfCPIPrinting = [
                                "name" => $usPrintingName,
                                "qty" => (@$calculationOfCPIPrinting["qty"] ?? 0) + $sheets,
                                "cost" => $sheetCost,
                                "total" => (@$calculationOfCPIPrinting["total"] ?? 0) + $totalCost,
                            ];
                            $isPantonColorGreaterThan6 += 1;
                        }

                        $finishing->startup_cost = $startUpCost;
                        $finishing->totalCost = $totalCost;

                        $planFinishes[$finishing->id] = $planSingleFinish;
                    }


                    $layout->material_cost = $material->material_cost;
                    $layout->placed_object_counts = $layout->placedObjects->count();
                    $updatedAllFinishing = [];

                    foreach ($allFinishing->toArray() as $finish) {
                        $updatedAllFinishing[] = $finish;
                        if ($finish["dev_name"] == "us_printing") {
                            if ($noOfColorsInDetail > 6) {
                                $finish["name"] = $usPrintingName;
                                $updatedAllFinishing[] = $finish;
                            }
                        }
                    }
                    $layout->finishes = $updatedAllFinishing;


                    $newarrvalues = [];
                    foreach ($layout->finishes as $single_placeobject) {
                        if ($single_placeobject['totalCost'] > 0) {
                            $newdatav['name'] = $single_placeobject['name'];
                            $newdatav['sheet_cost'] = $single_placeobject['sheet_cost'];
                            $newdatav['unit_cost'] = $single_placeobject['unit_cost'];
                            $newdatav['no_of_sheet'] = $single_placeobject['no_of_sheet'];
                            $newdatav['unit_qty'] = $single_placeobject['unit_qty'];
                            $newdatav['startup_cost'] = $single_placeobject['startup_cost'];
                            $newdatav['samedie'] = @$single_placeobject['samedie'] ?? 0;
                            $newdatav['totalCost'] = $single_placeobject['totalCost'];

                            array_push($newarrvalues, $newdatav);
                        }
                    }
                    $layout->calculate_new_values = $newarrvalues;

                    $totalcostfinish = array_sum(array_column($newarrvalues, 'totalCost'));
                    $totalcoststartup = array_sum(array_column($newarrvalues, 'startup_cost'));
                    $layout->total_cost = $totalcoststartup + $totalcostfinish + $material->material_cost;




                    //                    if(@$_REQUEST['misc']==5){
                    if ($isUS) {
                        $layout->total_cost = round((($totalcoststartup + $totalcostfinish + $material->material_cost) * 1.05), 3);
                        $misc = round((($totalcoststartup + $totalcostfinish + $material->material_cost) * 0.05), 3);
                        $newdatav['name'] = "Misc Charges (5%)";
                        $newdatav['totalCost'] = $misc;
                        $newdatav['unit_qty'] = 0;
                        $newdatav['unit_cost'] = 0;
                        $newdatav['no_of_sheet'] = 0;
                        $newdatav['sheet_cost'] = 0;
                        array_push($newarrvalues, $newdatav);
                    }
                    $firstplacedObjectDetail = $layout->placedObjects->first()->query_detail;
                    if ($firstplacedObjectDetail->image == 166) {
                        $layout->total_cost = 0;
                        $newarrvalues = [];
                    }




                    $layout->calculate_new_values = $newarrvalues;
                    //                    }

                    foreach ($layout->placedObjects as $placedObject) {
                        $placedObject->total_cost = ($layout->total_cost * ($placedObject->AreaUsage / 100));
                        $placedObject->unit_cost = ($placedObject->total_cost / $placedObject->ProducedCopies);
                    }


                    $details = $layout->placedObjects->groupBy("order_no");
                    $query_details = [];
                    foreach ($details as $order_no => $project_detail) {
                        //                        dd($project_detail);
                        $firstProject = $project_detail->first();
                        $detail = $firstProject->query_detail;
                        $tier = "tier$plan->tier";
                        $qty = $detail->sku_all->sum($tier);
                        $totalCost = $project_detail->sum("total_cost");
                        $detailSingle = (object)[
                            "ProducedCopies" => $project_detail->sum("ProducedCopies"),
                            "RequiredCopies" => $project_detail->sum("RequiredCopies"),
                            "Ups" => $project_detail->sum("Ups"),
                            "AreaUsage" => $project_detail->sum("AreaUsage"),
                            "total_cost" => $project_detail->sum("total_cost"),
                            "unit_cost" => $firstProject->unit_cost,
                            "job_name" => $detail->job_name,
                        ];
                        $nfccostthisorder = 0;
                        //                        if(@$_REQUEST['userid']==54){
                        foreach ($nfc_detail as $keynfc => $value) {
                            if ($keynfc == $order_no) {
                                $nfccostthisorder = $value['unit_cost'] * $project_detail->sum("RequiredCopies");
                            }
                        }
                        //                        }
                        $job_name = $detail->job_name;
                        if ($nfccostthisorder > 0) {
                            $job_name = $job_name . " (NFC Cost: $" . $nfccostthisorder . ")";
                        }

                        $overAllComponents[$order_no] = [
                            "job_name" => $job_name,
                            "qty" => $qty,
                            "total" => (array_key_exists($order_no, $overAllComponents) ? $overAllComponents[$order_no]["total"] : 0) + $project_detail->sum("total_cost") + $nfccostthisorder,
                            "weight_overall" => @$details_weight[$order_no] ?? 0,
                            "weight" => ((@$details_weight[$order_no] ?? 0) * $qty) / 1000,
                        ];
                        $query_details[$order_no] = $detailSingle;

                        if (array_key_exists($order_no, $latestDetailsTotalCost)) {
                            $latestDetailsTotalCost[$order_no] += $totalCost;
                        } else {
                            $latestDetailsTotalCost[$order_no] = $totalCost;
                        }
                    }
                    //                    dd($query_details);
                    $layout->Components = $query_details;
                    //

                }


                $plan->components = $overAllComponents;
                $plan->placed_objects_count = $plan->layouts->sum("placed_object_counts");
                $plan->total_cost = $plan->layouts->sum("total_cost");
                $plan->query_detail_cost = $latestDetailsTotalCost;
                $plan->same_die_count = $sameDieLayouts;
                $plan->plan_materials = $sameMaterialInPlan;
                //                dd($plan);
                $plan->categories = ["", $plan->layouts->count(), $plan->quote->order_Detail->count(), count($plan->same_die_count), $sameStraitLineGluingInPlan, $sameAutoBottomInPlan];
                if ($isUS) {
                    $plan->total_weight = 0;
                    $plan->shipment_price = $plan->total_cost / 10;
                }

                $planFinishesNew_1 = $planFinishesNew = [];
                foreach ($planFinishesNew_1 as $finish) {
                    $planFinishesNew[] = $finish;
                    if ($isPantonColorGreaterThan6 && $finish["dev_name"] == "us_printing" && $calculationOfCPIPrinting) {
                        $finish["name"] = $calculationOfCPIPrinting["name"];
                        $finish["qty"] = $calculationOfCPIPrinting["qty"];
                        $finish["cost"] = $calculationOfCPIPrinting["cost"];
                        $finish["total"] = $calculationOfCPIPrinting["total"];
                        $finish["category_count"] = $isPantonColorGreaterThan6;

                        $planFinishesNew[] = $finish;
                    }
                }
                $plan->plan_finishes = $planFinishesNew;
                $newCategoryTags = [];
                foreach ($categoryTags as $tag) {
                    $tag = get_object_vars($tag);
                    $tag["count"] = @$plan->categories[$tag["id"]] ?? 0;
                    $newCategoryTags[] = $tag;
                }
                $plan->category_tag = $newCategoryTags;


                // summary

                $finaltotal = 0;


                /////   Summary plan Material
                foreach ($plan->plan_materials as $key200 => $singlematerial) {
                    $singlematerial = is_array($singlematerial)
                        ? $singlematerial
                        : (array) $singlematerial;
                    $slug = (string) ($singlematerial['name'] ?? '');
                    if ($slug === '') {
                        continue;
                    }
                    // PHP 8+: array keys must be int|string — never use the material array as offset
                    $summary[$slug]['norration'] = $singlematerial['name'] ?? null;
                    $summary[$slug]['qty'] = !empty($singlematerial['unit_cost'])
                        ? ($singlematerial['unit_qty'] ?? null)
                        : ($singlematerial['sheets'] ?? null);
                    $summary[$slug]['cost'] = !empty($singlematerial['unit_cost'])
                        ? ($singlematerial['unit_cost'] ?? null)
                        : ($singlematerial['sheet_cost'] ?? null);
                    $summary[$slug]['unit'] = !empty($singlematerial['unit_cost']) ? 'unit' : 'sheet';
                    $summary[$slug]['total'] = $singlematerial['total'] ?? null;
                }

                foreach ($plan->layouts as $singlelayput) {
                    foreach ($singlelayput->calculate_new_values as $finishdetail) {
                        $slug = strtolower(str_replace(' ', '_', $finishdetail['name']));
                        $slug2 = strtolower(str_replace(' ', '_', $finishdetail['name'] . "_startup"));
                        $name2 = $finishdetail['name'] . " / Startup";

                        if (@$summary[$slug]) {
                            $summary[$slug]['norration'] = @$finishdetail['name'];
                            $summary[$slug]['qty'] += @$finishdetail['sheet_cost'] > 0 ? @$finishdetail['no_of_sheet'] : @$finishdetail['unit_qty'];
                            $summary[$slug]['cost'] = @$finishdetail['sheet_cost'] > 0 ? @$finishdetail['sheet_cost'] : @$finishdetail['unit_cost'];
                            $summary[$slug]['unit'] = @$finishdetail['unit_cost'] > 0 ? 'unit' : 'sheet';
                            $summary[$slug]['total'] = @$summary[$slug]['total'] + @$finishdetail['totalCost'];
                        } else {
                            $summary[$slug]['norration'] = $finishdetail['name'];
                            $summary[$slug]['qty'] = @$finishdetail['unit_cost'] > 0 ? @$finishdetail['unit_qty'] : @$finishdetail['no_of_sheet'];
                            $summary[$slug]['cost'] = @$finishdetail['unit_cost'] > 0 ? @$finishdetail['unit_cost'] : @$finishdetail['sheet_cost'];
                            $summary[$slug]['unit'] = @$finishdetail['unit_cost'] > 0 ? 'unit' : 'sheet';
                            $summary[$slug]['total'] = @$finishdetail['totalCost'];
                        }

                        if (@$summary[$slug2]) {
                            $summary[$slug2]['norration'] = @$name2;
                            $summary[$slug2]['qty'] += @$finishdetail['samedie'] > 0 ? @$finishdetail['samedie'] : 0;
                            $summary[$slug2]['cost'] += @$finishdetail['startup_cost'] > 0 ? @$finishdetail['startup_cost'] : 0;
                            $summary[$slug2]['unit'] = 'unit';
                            $summary[$slug2]['total'] = @$summary[$slug2]['cost'];
                        } else {
                            $summary[$slug2]['norration'] = $name2;
                            $summary[$slug2]['qty'] = @$finishdetail['samedie'] > 0 ? @$finishdetail['samedie'] : 0;
                            $summary[$slug2]['cost'] = @$finishdetail['startup_cost'] > 0 ? @$finishdetail['startup_cost'] : 0;
                            $summary[$slug2]['unit'] = 'unit';
                            $summary[$slug2]['total'] = @$summary[$slug2]['cost'];
                        }
                    }
                }

                foreach ($summary as $key123 => $singlesum) {
                    $string = $singlesum['norration'];
                    if (strpos($string, 'Startup') !== false) {
                        if (@$singlesum['qty']) {
                            $qty = 1;
                        }
                        $summary[$key123]['cost'] = $qty ? $singlesum['total'] / $qty : 0;
                    }
                }
                //                if(@$_REQUEST['userid']==54){
                if ($nfc == 1) {
                    $unit_costs = array_column($nfc_detail, 'unit_cost');
                    $qty_exacts = array_column($nfc_detail, 'qty_exact');
                    $total_price = array_column($nfc_detail, 'total_price');

                    $summary['nfc_embedded']['norration'] = 'NFC Embedded';
                    $summary['nfc_embedded']['qty'] = array_sum($qty_exacts);
                    $summary['nfc_embedded']['cost'] = array_sum($unit_costs) / count($unit_costs);
                    $summary['nfc_embedded']['total'] = array_sum($total_price);
                }
                //                }

                $finaltotal = 0;
                foreach ($summary as $item) {
                    $finaltotal += $item['total'];
                }


                //                if(@$_REQUEST['misc']==5) {
                //                    $summary['misc']['norration'] = "Misc Charges";
                //                    $summary['misc']['qty'] = 1;
                //                    $summary['misc']['cost'] =(int)(  $finaltotal * 0.05);
                //                    $summary['misc']['total'] =(int)( $finaltotal * 0.05);
                //                    $finaltotal = (int)($finaltotal + ($finaltotal * 0.05));
                ////                    dd($summary);
                //                }

                [$summary, $finaltotal] = \machine29_apply_plan($plan, $summary, $finaltotal);

                $plan->finaltotal = $finaltotal;
                $plan->summary = $summary;
            }

            return $plans;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function shipmentPriceOfCountry($order_detail, $country_id)
    {
        $countries = ["pak", "china", "usa"];
        $country = CountrySource::find($country_id);
        $countryName = strtolower($country->name);

        $selectedCountry = array_filter($countries, function ($country) use ($countryName) {
            return strpos($countryName, $country) !== false;
        });
        $selectedCountry = array_values($selectedCountry);
        $country = $selectedCountry[0];
        $weight = $order_detail->wps;
        foreach ($weight as $key => $value) {
            $qty = $order_detail->qty[$key];
            $newShipment = [];
            $shipmentRate = UpsShipmentService::where("status", "active")->get();
            foreach ($shipmentRate as $rate) {
                $value_new = $rate->unit == "lb" ? $value * 2.20462 : (int)$value;
                $value_new = (int)$value_new;
                $value_new = $value_new + 1;
                $shipmentCost = $rate->shipmentCosts->where("from", "<=", $value_new)->where("to", ">=", $value_new)->first();
                if (!$shipmentCost) {

                    $shipmentCost = $rate->shipmentCosts->where("from", $value_new)->where("to", $value_new)->first();
                }
                $countryRate = @$shipmentCost[$country . "_total"];

                if ($rate->id == 9) {
                    if (@$value_new > 70) {
                        $countryRate *= $value_new;
                        $countryRate = $countryRate * 2;
                        //                        dd($value_new,$countryRate);
                    }
                    $date = date('Y-m-d');

                    $fuelSubCharge = DhlFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate") ?? DhlFuelSubcharge::latest()->first("rate");
                    $rate_fuel = $fuelSubCharge->rate;
                    $total = $countryRate + (($countryRate / 100) * $rate_fuel);
                    //                    dd($total);
                    $newShipment[$rate->id] = $total;
                } elseif ($rate->id == 2) {
                    $countryRate *= $value_new;
                    //                    dd($rate);
                    $newShipment[$rate->id] = $countryRate;
                } else {
                    if (@$shipmentCost->from >= 151) {
                        $countryRate *= $value_new;
                    }
                    $countryRate /= $qty;
                    $date = date('Y-m-d');
                    $fuelSubCharge = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate") ?? UpsFuelSubcharge::latest()->first("rate");
                    $rate_fuel = $fuelSubCharge->rate;
                    $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
                    $countryRate = rate_fuel($countryRate, $fix_rate_misc, $rate_fuel) * $qty;

                    $newShipment[$rate->id] = $countryRate;
                }
            }
            $sku = $key + 1;
            $order_detail["shipment_rate$sku"] = $newShipment;
        }
    }

    public function getPlanPriceIndividualAndAll($plans, $query)
    {
        $plans_A = $countries = [];

        foreach ($plans as $plan) {
            $isUS = strpos($plan->plan_method, "US") !== false;
            $cost['sub_total'] = $plan->total_cost;
            $totalproductcost = $cost['sub_total'];
            $cost['shipment'] = \machine29_best_shipment(
                $plan,
                (float) $totalproductcost,
                $isUS ? $totalproductcost / 10 : (float) $plan->shipment_price
            );
            $cost['total'] = $cost['sub_total'] + $cost['shipment'];
            foreach ($plan->components as $orderNo => $detail) {
                //                    dd($plan->total_weight);
                $weightPerKg = $plan->shipment_price / $plan->total_weight;
                $shipment = $detail["weight"] * $weightPerKg;
                $all_Components_Details[$orderNo] = $detail;
                if ($isUS) {
                    $shipment = $detail["total"] / 10;
                }
                $all_Components_Details[$orderNo]["shipment"] = \machine29_best_shipment($plan, (float) $detail["total"], (float) $shipment);

                $all_Components_Details[$orderNo]["main_total"] = $all_Components_Details[$orderNo]["total"] + $all_Components_Details[$orderNo]["shipment"];
                $plans_A[$plan->plan_method][$plan->tier]["individual"][$orderNo]["shipment"] = $all_Components_Details[$orderNo]["shipment"];
                $plans_A[$plan->plan_method][$plan->tier]["individual"][$orderNo]["sub_total"] = $all_Components_Details[$orderNo]["main_total"];
            }


            $cost["details"] = $all_Components_Details;
            $plans_A[$plan->plan_method][$plan->tier]["all"] = $cost;
            $plans_A[$plan->plan_method][$plan->tier]["individual"] = $all_Components_Details;
            $plans_A[$plan->plan_method][$plan->tier]["id"] = $plan->id;
            //                dd($cost,$all_Components_Details,$plans_A);
        }
        $query->calculate = $plans_A;
        // Machine 29 stays in the cost sheet. It is not a pricing plan and cannot be the best plan.
        $plansForBest = [];
        foreach ($plans as $plan) {
            if ((int) ($plan->machine_id ?? 0) === 29) {
                continue;
            }
            $method = (string) $plan->plan_method;
            if (isset($plans_A[$method])) {
                $plansForBest[$method] = $plans_A[$method];
            }
        }
        $query->best = count($plansForBest)
            ? $this->chooseBestPlans2($plansForBest)
            : ['bestPlans' => null, 'indBest' => []];
    }


    public function chooseBestPlans2($plans_A)
    {

        $indLowest = $allLowest = $all_A = $ind = $indTotalPrice = $allTotalPrice = [];
        /*        dd($plans_A);*/
        foreach ($plans_A as $machine => $plan) {
            if (strpos($machine, "_individual") !== false) {
                foreach ($plan as $tier => $planDetail) {
                    $individual = $planDetail["individual"];
                    foreach ($individual as $orderNo => $detail) {
                        //                        dd($detail);
                        $ind[$tier][$orderNo][$machine] = $detail["main_total"];
                    }
                }
            } else {
                foreach ($plan as $tier => $planDetail) {
                    $all = $planDetail["all"];
                    $all_A[$tier][$machine] = $all["total"];
                }
            }
        }
        //        dd($all_A,$ind,$plans_A);
        foreach ($all_A as $tier => $prices) {
            $min = min($prices);
            $plan = array_search($min, $prices);
            $allLowest[$tier][$plan] = $min;
        }
        foreach ($ind as $tier => $orders) {
            foreach ($orders as $orderNo => $prices) {
                $min = min($prices);
                $plan = array_search($min, $prices);
                $indLowest[$tier][$orderNo][$plan] = $min;
            }
        }
        foreach ($indLowest as $tier => $orders) {
            $total = 0;
            foreach ($orders as $price) {
                $total += array_sum($price);
            }
            $indTotalPrice[$tier] = $total;
        }
        if ($allLowest) {
            foreach ($allLowest as $tier => $price) {
                $total = array_sum($price);
                $allTotalPrice[$tier] = $total;
            }
        } else {
            $allTotalPrice = [1 => 0, 2 => 0, 3 => 0];
        }


        $bestPlans = $indBest = [];

        foreach ($indLowest as $tier => $orders) {
            $orders = $indLowest[$tier];
            foreach ($orders as $orderNo => $plans) {
                $indBest[$tier][$orderNo] = array_key_first($plans);
            }
        }
        //        ddWithUserId(54,$allTotalPrice,$indTotalPrice,$allLowest,$all_A,$ind,$plans_A);


        foreach ($allTotalPrice as $tier => $price) {
            if ($price && $price < $indTotalPrice[$tier]) {
                $bestPlans[$tier] = array_key_first($allLowest[$tier]);
            } else {
                $bestPlans[$tier] = $indBest[$tier];
            }
        }
        //        dd($plans_A);
        //        dd($indTotalPrice,$allTotalPrice,$bestPlans,$indBest,$plans_A);
        return compact('bestPlans', 'indBest');
    }
}
