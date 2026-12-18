<?php

namespace App\Services;

use App\AdminSetting;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\UpsShipmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\UsShipmentTracking;

class MylorBagForUsaPricing
{

    public function usaPricingMylorBag($order_taking)
    {


        $machineType = ($order_taking->order_Detail[0]->type == 1) ? 2 : 1;
        $availableMachines = \App\XmlMachine::where('status', 1)->where('file_type', $machineType)->get()->keyBy('name');
        $pricingData = [];
        // Eager-load plan graph once — CalculateMylorPlanPrice hits details/layouts/machine per plan.
        $mylorplan = \App\MylorPlan::where('query_id', $order_taking->id)
            ->with([
                'details.usOrderdelImg',
                'details.material',
                'details.all_finishing',
                'machine_name',
                'layouts.layout_details',
            ])
            ->get();

        foreach ($mylorplan as $singleplan) {
            $pricingData = $this->CalculateMylorPlanPrice($singleplan, $pricingData);
        }
        $bestPlans = [];
        foreach ($pricingData as $orderDetailId => $machineData) {
            $bestPlanForOrder = [];
            $numIndexes = count(reset($machineData)['final_cost']);
            for ($i = 0; $i < $numIndexes; $i++) {
                $lowestCost = PHP_INT_MAX;
                $bestMachineCategories = [];
                foreach ($machineData as $machineName => $prices) {
                    $currentCost = $prices['final_cost'][$i];
                    if ($currentCost < $lowestCost) {
                        $lowestCost = $currentCost;
                        $bestMachineCategories = [$machineName];
                    } elseif ($currentCost == $lowestCost) {
                        $bestMachineCategories[] = $machineName;
                    }
                }
                $bestPlanForOrder[$i] = $bestMachineCategories;
            }
            $bestPlans[$orderDetailId] = $bestPlanForOrder;
        }
        // ddWithUserId(43,'w7',$pricingData,$order_taking);

        $order_taking->pricing_data = $pricingData;
        $order_taking->best_plans = $bestPlans;
    }

    public function CalculateMylorPlanPrice($mylorplan, $pricingData)
    {

        $detail = $mylorplan->details;
        weight_calculate_single_detail($detail);
        $product_id = $detail->usOrderdelImg->id;
        $machine_id = $mylorplan->machine;
        $default_product_prices = \App\ProductMachineWisePrice::where('product_id', $product_id)->where('machine_id', $machine_id)->first();


        $machine = $mylorplan->machine_name;
        $wpsValues = $detail->wps;
        $finishings = $detail->all_finishing->sortBy('id');

        $tier = (int)$mylorplan->tier;
        $tier = $tier - 1;
        $singleWps = $wpsValues[$tier];
        $completedata = [];

        if ($machine->id == 4  || $machine->id == 17 || $machine->id == 25 || $machine->id == 26) {
            $running_meter = $mylorplan->layouts->sum('total_running_meter');
            $printing_labour_time = $this->printingLabourTime($detail, $machine, $running_meter, $mylorplan);
            $pouch_labour_time = $this->pouchLabourTime($detail, $machine, $running_meter, $mylorplan);
            $sliting_labour_time = $this->slitingLabourTime($detail, $machine, $running_meter, $mylorplan);
            $completedata[] = $printing_labour_time;
            $completedata[] = $pouch_labour_time;
            $completedata[] = $sliting_labour_time;
            $completedata = $this->finishingPricesColorwing($finishings, $detail, $mylorplan, $completedata, $machine);
            $completedata = array_values($completedata);
            $total_product_price = array_sum(array_column($completedata, 'total_price'));
        } else {
            $total_product_price = 100000;
        }
        $tier = $mylorplan->tier - 1;

        $shipmentType = shipment_rate_find($detail, 2);
        if($detail->ups_service==2){
            $wps=$detail->wps[0];
            $shipmentCost = ($machine->country == 3)
                ? $total_product_price / 10
                : $shipmentType[$tier][$detail->ups_service];
            if ($wps) {
                $shipmentCost -= (2 * $detail->weight);
            }

        }elseif ($detail->ups_service==9){

            $shipmentCost = ($machine->country == 3)
                ? $total_product_price / 10
                : $shipmentType[$tier][$detail->ups_service];

        }else {
            $shipmentCost = ($machine->country == 3)
                ? $total_product_price / 10
                : $shipmentType[$tier][$detail->ups_service];
        }


        $pricingData[$detail->id][$machine->name]['shipment_cost'][$tier] = $shipmentCost;
        $pricingData[$detail->id][$machine->name]['product_cost'][$tier] = $total_product_price;
        $pricingData[$detail->id][$machine->name]['final_cost'][$tier] = $total_product_price + $shipmentCost;
        $pricingData[$detail->id][$machine->name]['plan_id'][$tier] = $mylorplan->id;
        $pricingData[$detail->id][$machine->name]['running_meter'][$tier] = $mylorplan->layouts->sum('total_running_meter');
        $pricingData[$detail->id][$machine->name]['plan'][$tier] = $mylorplan;
        $pricingData[$detail->id][$machine->name]['summary'][$tier] = @$completedata;
        return $pricingData;
    }

    public function printingLabourTime($detail, $machine, $running_meter, $mylorplan)
    {


        $make_ready_time = 0;
        $reduction_time = 0;
        $make_ready_logs = "";
        $reduction_logs = "";
        $finish_used = [];
        $no_of_jobs = $mylorplan->layouts->count();

        $all_finishing_ids = $detail->all_finishing->pluck('finishing_id')->toArray();
        $data = \App\MylarSheetForPricing::where('tag', 'printing')->where('machine_id', $machine->id)->get();

        foreach ($data as $dt) {
            if ($dt->finishing == "Printing digital" || $dt->finishing == "Printing flexo" || in_array($dt->finish_id, $all_finishing_ids)) {

                if ($dt->multiplyer == "per order") {
                    $make_ready_time += $dt->make_ready_time;
                    $reduction_time += $dt->reduction_time;
                    $finishing_label = $dt->finishing == "Printing" ? "printing" : $dt->finishing;
                    $finish_used[] = $finishing_label;

                    $make_ready_logs .= ($make_ready_logs ? " + " : "") . "{$dt->finishing} ({$dt->make_ready_time})";
                    $reduction_logs .= ($reduction_logs ? " + " : "") . "{$dt->finishing} ({$dt->reduction_time})";
                } elseif ($dt->multiplyer == "per job") {
                    $make_ready_time += ($dt->make_ready_time * $no_of_jobs);
                    $reduction_time += $dt->reduction_time;
                    $finishing_label = $dt->finishing == "Printing" ? "printing" : $dt->finishing;
                    $finish_used[] = $finishing_label;

                    $make_ready_logs .= ($make_ready_logs ? " + " : "") . "{$dt->finishing} ({$dt->make_ready_time} * {$no_of_jobs})";
                    $reduction_logs .= ($reduction_logs ? " + " : "") . "{$dt->finishing} ({$dt->reduction_time})";
                }
            }
        }


        $response['make_ready_time'] = $make_ready_time;
        $response['reduction_time'] = $reduction_time;
        $response['make_ready_logs'] = $make_ready_logs;
        $response['reduction_logs'] = $reduction_logs;
        $response['finish_used'] = $finish_used;
        $response['cost'] = $machine->printing_per_min_cost;
        $response['optimum_speed'] = $machine->printing_optimum_speed;
        $response['speed'] = $machine->printing_optimum_speed - $reduction_time;
        $response['running_meter'] = $running_meter;
        $response['production_time'] = round($running_meter / $response['speed'], 3);
        $response['qty'] = $response['production_time'] + $response['make_ready_time'];
        $response['unit'] = "min";
        $response['total_price'] = $response['qty'] * $response['cost'];
        $response['narration'] = "Printing Labour";
        $qtylogs = "Make Ready: ({$make_ready_logs}) = {$make_ready_time}\n" .
            "Running Meter: {$running_meter}\n" .
            "Optimum Speed: {$machine->printing_optimum_speed}\n" .
            "Reduction Speed: ({$reduction_logs}) = {$reduction_time}\n" .
            "Production Speed: ({$machine->printing_optimum_speed} -  {$reduction_time} ) = {$response['speed']}\n" .
            "Production Time: ({$running_meter} / {$response['speed']} ) = {$response['production_time']}\n" .
            "Overall Time:  ({$make_ready_time} + {$response['production_time']} ) = " . round($response['qty'], 3);


        $response['qty_logs'] = $qtylogs;
        return $response;
    }


    public function pouchLabourTime($detail, $machine, $running_meter, $mylorplan)
    {
        $no_of_ups = $mylorplan->total_ups_on_roll;

        $make_ready_time = 0;
        $reduction_time = 0;
        $finish_used = [];
        $make_ready_logs = "";
        $reduction_logs = "";
        $no_of_jobs = $mylorplan->layouts->count();

        $all_finishing_ids = $detail->all_finishing->pluck('finishing_id')->toArray();
        if ($detail->image == 51) {
            $data = \App\MylarSheetForPricing::where('tag', 'pouch')->where('machine_id',$machine->id)->where('finish_id', $detail->image)->get();
            $running_meter = 0;
        } else {
            $data = \App\MylarSheetForPricing::where('tag', 'pouch')->where('machine_id',$machine->id)->get();
        }
$productfind=0;
        foreach ($data as $dt) {
            if ($dt->type == "product") {
                if ($dt->finish_id == $detail->image) {
                    $productfind=1;

                    if ($dt->multiplyer == "per order") {
                        $make_ready_time += $dt->make_ready_time;
                        $reduction_time += $dt->reduction_time;
                        $finish_used[] = $dt->finishing;

                        $make_ready_logs .= ($make_ready_logs ? " + " : "") . "Product ({$dt->finishing}) = {$dt->make_ready_time}";
                        $reduction_logs .= ($reduction_logs ? " + " : "") . "Product ({$dt->finishing}) = {$dt->reduction_time}";
                    } elseif ($dt->multiplyer == "per job") {
                        $make_ready_time += ($dt->make_ready_time * $no_of_jobs);
                        $reduction_time += $dt->reduction_time;
                        $finish_used[] = $dt->finishing;

                        $make_ready_logs .= ($make_ready_logs ? " + " : "") . "Product ({$dt->finishing} * {$no_of_jobs}) = {$dt->make_ready_time}";
                        $reduction_logs .= ($reduction_logs ? " + " : "") . "Product ({$dt->finishing}) = {$dt->reduction_time}";
                    }
                }
            }
            elseif ($dt->type == "finish") {
                if (in_array($dt->finish_id, $all_finishing_ids)) {

                    if ($dt->multiplyer == "per order") {
                        $make_ready_time += $dt->make_ready_time;
                        $reduction_time += $dt->reduction_time;
                        $finish_used[] = $dt->finishing;

                        $make_ready_logs .= ($make_ready_logs ? " + " : "") . "Finish ({$dt->finishing}) = {$dt->make_ready_time}";
                        $reduction_logs .= ($reduction_logs ? " + " : "") . "Finish ({$dt->finishing}) = {$dt->reduction_time}";
                    } elseif ($dt->multiplyer == "per job") {
                        $make_ready_time += ($dt->make_ready_time * $no_of_jobs);
                        $reduction_time += $dt->reduction_time;
                        $finish_used[] = $dt->finishing;

                        $make_ready_logs .= ($make_ready_logs ? " + " : "") . "Finish ({$dt->finishing} * {$no_of_jobs}) = {$dt->make_ready_time}";
                        $reduction_logs .= ($reduction_logs ? " + " : "") . "Finish ({$dt->finishing}) = {$dt->reduction_time}";
                    }
                }
            }
        }
        if($productfind==0){
            $product=UsCustomerOrderImg::find($detail->image);
            $dt = null;
            if ($product) {
                if($product->alt_name=="flat_pouch"){
                   $dt=\App\MylarSheetForPricing::where('finishing', 'Flat Pouch (3 side seal)')->where('machine_id',$machine->id)->first();
                }elseif($product->alt_name=="standup_pouch"){
                    $dt=\App\MylarSheetForPricing::where('finishing', 'Stand Up Pouch')->where('machine_id',$machine->id)->first();
                }else{
                    $dt=\App\MylarSheetForPricing::where('finishing', 'Stand Up Pouch')->where('machine_id',$machine->id)->first();
                }
            }

            if ($dt) {
                $make_ready_time += $dt->make_ready_time;
                $reduction_time += $dt->reduction_time;
                $finish_used[] = $dt->finishing;

                $productLabel = $product ? $product->img_name : ('image_' . $detail->image);
                $make_ready_logs .= ($make_ready_logs ? " + " : "") . "Product ({$productLabel}) = {$dt->make_ready_time}";
                $reduction_logs .= ($reduction_logs ? " + " : "") . "Product ({$productLabel}) = {$dt->reduction_time}";
            }
        }

        $response['make_ready_time'] = $make_ready_time;
        $response['reduction_time'] = $reduction_time;
        $response['make_ready_logs'] = $make_ready_logs;
        $response['reduction_logs'] = $reduction_logs;
        $response['finish_used'] = $finish_used;
        $response['cost'] = $machine->pouch_per_min_cost;
        $response['optimum_speed'] = $machine->pouch_optimum_speed;
        $response['speed'] = $machine->pouch_optimum_speed - $reduction_time;
        $response['running_meter'] = $running_meter * $no_of_ups;
        $response['production_time'] = $response['running_meter'] / $response['speed'];
        $response['qty'] = $response['production_time'] + $response['make_ready_time'];
        $response['unit'] = "min";
        $response['total_price'] = $response['qty'] * $response['cost'];
        $response['narration'] = "Pouch Making Labour";
        $qtylogs = "Make Ready: ({$make_ready_logs}) = {$make_ready_time}\n" .
            "Running Meter: ({$running_meter} * {$no_of_ups}) = {$response['running_meter']}\n" .
            "Optimum Speed: {$machine->pouch_optimum_speed}\n" .
            "Reduction Speed: ({$reduction_logs}) = {$reduction_time}\n" .
            "Production Speed: ( ({$machine->pouch_optimum_speed} - {$reduction_time})) = {$response['speed']}\n" .
            "Production Time: ({$response['running_meter']} / {$response['speed']}) = " . round($response['production_time'], 3) . "\n" .
            "Overall Qty:  ( {$make_ready_time} + " . round($response['production_time'], 3) . " ) " . round($response['qty'], 3);

        $response['qty_logs'] = $qtylogs;

        return $response;
    }

    public function slitingLabourTime($detail, $machine, $running_meter, $mylorplan)
    {
        $make_ready_time = 0;
        $reduction_time = 0;
        $make_ready_logs = "";
        $reduction_logs = "";
        $no_of_jobs = $mylorplan->layouts->count();
        $no_of_ups = $mylorplan->total_ups_on_roll + 1;
        //        $data = \App\SlitingLabourTime::all();
        $data = \App\MylarSheetForPricing::where('tag', 'slitting')->where('machine_id',$machine->id)->get();

        foreach ($data as $dt) {
            if ($dt->finishing == "Per Slit (number of up accross + 1)") {
                if ($dt->multiplyer == "per order") {
                    $make_ready_time += ($dt->make_ready_time * $no_of_ups);
                    $reduction_time += $dt->reduction_time;

                    $make_ready_logs .= ($make_ready_logs ? " + " : "") . "{$dt->finishing} ({$dt->make_ready_time} * { $no_of_ups})";
                    $reduction_logs .= ($reduction_logs ? " + " : "") . "{$dt->finishing} ({$dt->reduction_time})";
                } elseif ($dt->multiplyer == "per job") {
                    $make_ready_time += ($dt->make_ready_time * $no_of_jobs * $no_of_ups);
                    $reduction_time += $dt->reduction_time;

                    $make_ready_logs .= ($make_ready_logs ? " + " : "") . "{$dt->finishing} ({$dt->make_ready_time} * {$no_of_jobs} * {$no_of_ups})";
                    $reduction_logs .= ($reduction_logs ? " + " : "") . "{$dt->finishing} ({$dt->reduction_time})";
                }
            } else {
                if ($dt->multiplyer == "per order") {
                    $make_ready_time += $dt->make_ready_time;
                    $reduction_time += $dt->reduction_time;

                    $make_ready_logs .= ($make_ready_logs ? " + " : "") . "{$dt->finishing} ({$dt->make_ready_time})";
                    $reduction_logs .= ($reduction_logs ? " + " : "") . "{$dt->finishing} ({$dt->reduction_time})";
                } elseif ($dt->multiplyer == "per job") {
                    $make_ready_time += ($dt->make_ready_time * $no_of_jobs);
                    $reduction_time += $dt->reduction_time;

                    $make_ready_logs .= ($make_ready_logs ? " + " : "") . "{$dt->finishing} ({$dt->make_ready_time} * {$no_of_jobs})";
                    $reduction_logs .= ($reduction_logs ? " + " : "") . "{$dt->finishing} ({$dt->reduction_time})";
                }
            }
        }

        $response['make_ready_time'] = $make_ready_time;
        $response['reduction_time'] = $reduction_time;
        $response['make_ready_logs'] = $make_ready_logs;
        $response['reduction_logs'] = $reduction_logs;
        $response['cost'] = $machine->sliting_per_min_cost;
        $response['optimum_speed'] = $machine->sliting_optimum_speed;
        $response['speed'] = $machine->sliting_optimum_speed - $reduction_time;
        $response['running_meter'] = $running_meter;
        $response['production_time'] = $running_meter / $response['speed'];
        $response['qty'] = $response['production_time'] + $response['make_ready_time'];
        $response['unit'] = "min";
        $response['total_price'] = $response['qty'] * $response['cost'];
        $response['narration'] = "Slitting Labour";
        $qtylogs = "Make Ready (($make_ready_logs) = $make_ready_time) + (Running Meter ($running_meter) / ( Optimum Speed( $machine->sliting_optimum_speed) - Reduction Speed(($reduction_logs) = $reduction_time ))) = " . round($response['qty'], 3);
        $response['qty_logs'] = $qtylogs;
        return $response;
    }

    public function finishingPricesColorwing($finishings, $detail, $mylorplan, $completedata, $machine)
    {
        $total_sqm = $mylorplan->layouts->sum('sqm');
        $total_click = $mylorplan->layouts->sum('click');
        $totalQty = $mylorplan->layouts->sum(function ($layout) {
            return collect($layout->layout_details)->sum('qty');
        });
        $key = 20;

        $column = "sku_qty" . $mylorplan->tier;
        $qty = array_sum(json_decode($detail->$column));
        foreach ($finishings as $singlefinish) {
            $finishingPrice = $singlefinish->finish_name->finishing_source_prices
                ->where('country_source_id', $machine->country)
                ->where('machine_id', $machine->id)
                ->first();

            if ($singlefinish->finishing_id == 181) {

                //nfc embedded

                $slabQty = selectMylorSlab($qty);
                //                $nfcPrice = selectMylorSlab($qty);

                $nfcPrice = ($slabQty * 0.10) / $qty;

                $completedata[$key]['narration'] = $singlefinish->finish_name->name;
                $completedata[$key]['qty'] = $qty;
                $completedata[$key]['unit'] = 'unit';
                $completedata[$key]['cost'] = $nfcPrice;
                $completedata[$key]['total_price'] = $nfcPrice * $qty;
                $completedata[$key]['qty_logs'] = "";
                $key++;
                $this->appendMylorStartupLine($completedata, $key, $singlefinish->finish_name->name, $finishingPrice);
                continue;
            }

            if ($finishingPrice) {
//                if($singlefinish->finishing_id == 5){
//                    ddWithUserId(54,$finishingPrice,$machine);
//
//                }

                if($finishingPrice->kg_price!=0 && $machine->id==4){
                    if($singlefinish->finishing_id == 5  || $singlefinish->finishing_id|| $singlefinish->finishing_id == 6){
                        $qtylogs = "";
                        $Totalweight=0;
                        foreach ($mylorplan->layouts as $singlelayout) {
                            $weight=($singlelayout->sqm*35)/1000;
                            $Totalweight=$Totalweight+$weight;
                            $qtylogs .= ($qtylogs ? " + " : "") . $weight;
                        }
                        $qtylogs = $qtylogs . " = " . $Totalweight;

                        $completedata[$key]['narration'] = $singlefinish->finish_name->name;
                        $completedata[$key]['qty'] = $Totalweight;
                        $completedata[$key]['unit'] = 'kg';
                        $completedata[$key]['cost'] = $finishingPrice->kg_price;
                        $completedata[$key]['total_price'] = $finishingPrice->kg_price * $Totalweight;
                        $completedata[$key]['qty_logs'] = $qtylogs;
                        $key++;

                    }else{
                        dd($finishingPrice,"KG PRICE OF ".$singlefinish->finish_name->name);

                    }



                }elseif($finishingPrice->kg_price!=0){
                    dd($finishingPrice,"KG PRICE OF ".$singlefinish->finish_name->name);
                }
                elseif ($finishingPrice->sqm_price != 0) {
                    $qtylogs = "";
                    foreach ($mylorplan->layouts as $singlelayout) {
                        $qtylogs .= ($qtylogs ? " + " : "") . $singlelayout->sqm;
                    }
                    $qtylogs = $qtylogs . " = " . $total_sqm;

                    $completedata[$key]['narration'] = $singlefinish->finish_name->name;
                    $completedata[$key]['qty'] = $total_sqm;
                    $completedata[$key]['unit'] = 'sqm';
                    $completedata[$key]['cost'] = $finishingPrice->sqm_price;
                    $completedata[$key]['total_price'] = $finishingPrice->sqm_price * $total_sqm;
                    $completedata[$key]['qty_logs'] = $qtylogs;

                    $key++;
                } elseif ($finishingPrice->unit_price != 0) {
                    //                    @dump($singlefinish->finish_name->name);
                    if (stripos($singlefinish->finish_name->name, 'zipper') !== false) {
                        //                        @dump("$singlefinish->finish_name->name");

                        $qtylogs = "";

                        $widthtotal = $mylorplan->width_with_gripper * $totalQty;
                        $total_running_meter = $widthtotal / 1000;
                        foreach ($mylorplan->layouts as $singlelayout) {
                            $qtylogs .= ($qtylogs ? " + " : "") . (($singlelayout->layout_details->sum('qty') * $mylorplan->width_with_gripper) / 1000);
                        }
                        $qtylogs = $qtylogs . " = " . $total_running_meter;

                        $completedata[$key]['narration'] = $singlefinish->finish_name->name;
                        $completedata[$key]['qty'] = $total_running_meter;
                        $completedata[$key]['unit'] = 'meter';
                        $completedata[$key]['cost'] = $finishingPrice->unit_price;
                        $completedata[$key]['total_price'] = $finishingPrice->unit_price * $total_running_meter;
                        $completedata[$key]['qty_logs'] = $qtylogs;
                        $key++;
                    } else {
                        $qtylogs = "";
                        foreach ($mylorplan->layouts as $singlelayout) {
                            $qtylogs .= ($qtylogs ? " + " : "") . $singlelayout->layout_details->sum('qty');
                        }
                        $qtylogs = $qtylogs . " = " . $totalQty;

                        $completedata[$key]['narration'] = $singlefinish->finish_name->name;
                        $completedata[$key]['qty'] = $totalQty;
                        $completedata[$key]['unit'] = 'unit';
                        $completedata[$key]['cost'] = $finishingPrice->unit_price;
                        $completedata[$key]['total_price'] = $finishingPrice->unit_price * $totalQty;
                        $completedata[$key]['qty_logs'] = $qtylogs;
                        $key++;
                    }
                }
                if ($finishingPrice->click_price) {
                    $qtylogs = "";
                    foreach ($mylorplan->layouts as $singlelayout) {
                        $qtylogs .= ($qtylogs ? " + " : "") . $singlelayout->click;
                    }
                    $qtylogs = $qtylogs . " = " . $total_click;
                    $completedata[$key]['narration'] = $singlefinish->finish_name->name . " Click";
                    $completedata[$key]['qty'] = $total_click;
                    $completedata[$key]['unit'] = 'click';
                    $completedata[$key]['cost'] = $finishingPrice->click_price;
                    $completedata[$key]['total_price'] = $total_click * $finishingPrice->click_price;
                    $completedata[$key]['qty_logs'] = $qtylogs;
                    $key++;
                }
                $this->appendMylorStartupLine($completedata, $key, $singlefinish->finish_name->name, $finishingPrice);
            }
        }
        $material = $detail->material;

        $finishingPrice = $material->finishing_source_prices
            ->where('country_source_id', $machine->country)
            ->where('machine_id', $machine->id)
            ->first();
        if ($finishingPrice->kg_price!=0 && $machine->id==4) {
            $micron=$detail->thickness_micro-35;
            $qtylogs = "";
            $Totalweight=0;
            foreach ($mylorplan->layouts as $singlelayout) {
                $weight=($singlelayout->sqm*$micron)/1000;
                $Totalweight=$Totalweight+$weight;
                $qtylogs .= ($qtylogs ? " + " : "") . $weight;
            }
            $qtylogs = $qtylogs . " = " . $Totalweight;

            $completedata[$key]['narration'] = $material->product_name;
            $completedata[$key]['qty'] = $Totalweight;
            $completedata[$key]['unit'] = 'kg';
            $completedata[$key]['cost'] = $finishingPrice->kg_price;
            $completedata[$key]['total_price'] = $finishingPrice->kg_price * $Totalweight;
            $completedata[$key]['qty_logs'] = $qtylogs;
            $key++;
            $this->appendMylorStartupLine($completedata, $key, $material->product_name, $finishingPrice);
            return $completedata;
        } elseif($finishingPrice->sqm_price!=0) {
            $qtylogs = "";
            foreach ($mylorplan->layouts as $singlelayout) {
                $qtylogs .= ($qtylogs ? " + " : "") . $singlelayout->sqm;
            }
            $qtylogs = $qtylogs . " = " . $total_sqm;

            $completedata[$key]['narration'] = $material->product_name;
            $completedata[$key]['qty'] = $total_sqm;
            $completedata[$key]['unit'] = 'sqm';
            $completedata[$key]['cost'] = @$finishingPrice->sqm_price;
            $completedata[$key]['total_price'] = @$finishingPrice->sqm_price * $total_sqm;
            $completedata[$key]['qty_logs'] = $qtylogs;
            $key++;
            $this->appendMylorStartupLine($completedata, $key, $material->product_name, $finishingPrice);
            return $completedata;
        }else{
            $keyBeforeStartup = $key;
            $this->appendMylorStartupLine($completedata, $key, $material->product_name, $finishingPrice);
            if ($key !== $keyBeforeStartup) {
                return $completedata;
            }
            dd("No PRICE Material");
        }
    }

    /**
     * One startup charge when finishing-source-prices has a startup for this finish or material.
     */
    private function appendMylorStartupLine(array &$completedata, int &$key, string $name, $finishingPrice): void
    {
        $startup = (float) ($finishingPrice->startup_price ?? 0);
        if ($startup == 0.0) {
            return;
        }

        $completedata[$key]['narration'] = $name . ' Startup';
        $completedata[$key]['qty'] = 1;
        $completedata[$key]['unit'] = 'startup';
        $completedata[$key]['cost'] = $startup;
        $completedata[$key]['total_price'] = $startup;
        $completedata[$key]['qty_logs'] = 'Startup';
        $key++;
    }

}
