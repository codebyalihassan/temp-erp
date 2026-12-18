<?php


namespace App\Traits;

use App\CountrySource;
use App\FinishingOption;
use App\FinishingSourcePrice;
use App\FixCharge;
use App\Models\Customer;
use App\Models\NewBasePrice;
use App\Models\PaymentTransaction;
use App\Models\UpsShipmentCost;
use App\Models\UsCustomerInvoice;
use App\Models\BasePrice;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\PerSkuCharge;
use App\PremiumPrice;
use App\ProjectCalculation;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use App\XmlLayout;
use App\XmlPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait order2
{
    // Type=1 Box
    // Type=2 Mylor
    // Type=3 Label
    // Type=4 Rigid Box

    public function product_cost($order_detail, $country_id, $sheet)
    {
        $type = $order_detail->type;
        $type = !in_array($type, [1, 2]) == 1 ? $type : ($type == 1 ? 2 : 1);
        $finishing = $order_detail->all_finishing->pluck('finishing_id')->toArray();
        $all_finishing = FinishingOption::wherein('id', $finishing)->where('file_type', $type)->get();
        $all_finishing_id = $all_finishing->pluck('id')->toArray();
        $finishingSourcePrice = FinishingSourcePrice::with('finish_name')->wherein('finishing_id', $all_finishing_id)->where('country_source_id', $country_id)->where('type', 'finishes')->get(["sqm_price", "unit_price", "sheet_price", "startup_price", "kg_price", 'finishing_id']);
        foreach ($finishingSourcePrice as $keysource => $single_source) {
            $finishingSourcePrice[$keysource]['name'] = $single_source->finish_name->name;
        }
        $order_detail->sqm_price = $finishingSourcePrice->where('sqm_price');
        $order_detail->unit_price = $finishingSourcePrice->where('unit_price');
        $order_detail->sheet_price = $finishingSourcePrice->where('sheet_price');
        $order_detail->kg_price = $finishingSourcePrice->where('kg_price');

        $this->sum_sqm($order_detail);
        $this->unit_price($order_detail);
        $this->kg_price($order_detail);
        $this->sheet_price($order_detail, $sheet);
        $this->material_price($order_detail, $country_id, $sheet);
//        $this->basicColorPrints($order_detail, $country_id, $sheet);
        $this->shipmentPriceOfCountry($order_detail, $country_id);
//        $this->startup_charges_new($order_detail,$country_id,$sheet);
        $date = date('Y-m-d');
        $new_rate = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first();
        if (!$new_rate) {
            $new_rate = UpsFuelSubcharge::latest()->first();
        }
        $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
        $order_detail->fuel_rate = $new_rate;
        $order_detail->fix_rate_misc = $fix_rate_misc;
        $productPrice = [];
        foreach ($order_detail->sqm_data as $key_A => $val) {
            $productPrice[$key_A] = $order_detail->sqm_data[$key_A] + $order_detail->unit_data[$key_A] + $order_detail->kg_data[$key_A] + $order_detail->sheet_data[$key_A] + $order_detail->material_cost[$key_A];
        }

        $x = $order_detail->material_cost[0];
        $text = "<p style='font-weight: 800'><span style='color: blue'>Material Price : </span> :    {{$order_detail->material_logs}}     || Total = {$x}</p>";
        $logs = [$order_detail->sqm_price, $order_detail->unit_price, $order_detail->sheet_price, $order_detail->kg_price];
        foreach ($logs as $log) {
            foreach ($log as $check) {
                $textLog = $this->roundFloatsInParagraph($check->total_value1_logs);
                $x = $x + $check->total_value1;
                $text .= "<p style='font-weight: 800'><span style='color: blue'>{$check->finish_name->name} : </span>  {$textLog}    || <span style='font-weight: 800'>Total = " . round($x, 2) . "</span></p>";
            }
        }

        $order_detail->text = $this->roundFloatsInParagraph($text);

        $order_detail->product_cost = $productPrice;
        return $order_detail;
    }

    public function calculatePriceByLayout($plans)
    {
        $categoryTags = DB::table("finishing_category_tags")->select("name", "id")->get()->toArray();

        foreach ($plans as $plan) {

            $country_id = $plan->xml_machine->country;
            $latestDetailsTotalCost =
            $sameDieLayoutsForDieMaking =
            $sameDieLayoutsForDieCutting =
            $sameMaterialInPlan =
            $planFinishes =
            $sameStraitLineGluingInPlan =
            $sameAutoBottomInPlan = [];

            foreach ($plan->layouts as $layout) {

                $sameDie = $layout->same_die;

                $detail = $layout->placedObjects->first()->query_detail;

//                $totalLayoutUps = $layout->placedObjects->sum("Ups");
//                $qty = $layout->placedObjects->sum("ProducedCopies");
//                $sheets = $layout->Copies;
                $qty = $layout->placedObjects->sum("RequiredCopies");
                $sheets = $layout->Copies - $layout->WastageCopies;
                $totalSheets = $layout->Copies;
                $material = @$detail->material;
                $materialPrice = @$material->finishing_source_prices->where("country_source_id", $country_id)->first();

                $cutSheetSize = explode(" ", $layout->CutSheetSize);
                $width = (int)$cutSheetSize[0] / 1000;
                $length = (int)$cutSheetSize[1] / 1000;
                $sheetSqm = $width * $length;
                $weight = ($material->gram * $sheetSqm) / 1000;

                $material->width = $width;
                $material->length = $length;
                $material->sheetSqm = $sheetSqm;
                $material->weight = $weight;
                $material->sheet_cost = $weight * $materialPrice->kg_price;
                $material->material_cost = ($weight * $materialPrice->kg_price) * $totalSheets;

                $allFinishing = $detail->all_finishing_name;

                $planMaterial = [
                    "name" => $material->product_name,
                    "qty" => (@$sameMaterialInPlan[$material->id]["qty"] ?? 0) + 1,
                    "cost" => $material->material_cost,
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

                if (in_array("straight_line_gluing", $finishingDevNames)) {
                    $newOrderNos = array_diff($orderNos, $sameStraitLineGluingInPlan);
                    $startupCountForStraitLine = count($newOrderNos);
                    $sameStraitLineGluingInPlan = array_merge($sameStraitLineGluingInPlan, $newOrderNos);
                }
                if (in_array("auto_bottom", $finishingDevNames)) {
                    $newOrderNos = array_diff($orderNos, $sameAutoBottomInPlan);
                    $startupCountForAutoBottom = count($newOrderNos);
                    $sameAutoBottomInPlan = array_merge($sameAutoBottomInPlan, $newOrderNos);
                }


                foreach ($allFinishing as $finishing) {
                    if ($finishing->dev_name == "diff_for_all_sku") {
                        continue;
                    }

                    $sourcePrice = $finishing->finishing_source_prices->where("country_source_id", $country_id)->first();
                    $sheetCost = @$sourcePrice->sheet_price ?? 0;
                    $unitCost = @$sourcePrice->unit_price ?? 0;
                    $startUpCost = $actualStartUpCost = @$sourcePrice->startup_price ?? 0;


                    $finishing->sheet_cost = (float)$sheetCost;
                    $finishing->unit_cost = (float)$unitCost;
                    $finishing->no_of_sheet = $sheets;
                    $finishing->unit_qty = $qty;

                    switch ($finishing->dev_name) {
                        case 'die_making':
                            if (!in_array($sameDie, $sameDieLayoutsForDieMaking)) {
                                $finishing->unit_qty = ($layout->CuttingLength + $layout->CreasingLength + $layout->PerforationLength) / 25.4;
                                $sameDieLayoutsForDieMaking[] = $sameDie;
                            } else {
                                $finishing->unit_qty = 0;
                            }
                            break;

                        case 'die_cutting':
                            if (!in_array($sameDie, $sameDieLayoutsForDieCutting)) {
                                $sameDieLayoutsForDieCutting[] = $sameDie;
                            } else {
                                $startUpCost = 0;
                            }
                            break;

                        case 'straight_line_gluing':
                            $startUpCost *= $startupCountForStraitLine;
                            break;

                        case 'auto_bottom':
                            $startUpCost *= $startupCountForAutoBottom;
                            break;
                        default:
                            break;
                    }


                    $totalCost = ($sheetCost * $sheets) + ($unitCost * $finishing->unit_qty);

                    $planSingleFinish = [
                        "name" => $finishing->name,
                        "qty" => (@$planFinishes[$finishing->id]["qty"] ?? 0) + ($unitCost != 0 ? $finishing->unit_qty : $sheets),
                        "cost" => $unitCost != 0 ? $unitCost : $sheetCost,
                        "total" => (@$planFinishes[$finishing->id]["total"] ?? 0) + $totalCost,
                        "startUp" => $actualStartUpCost,
                        "category" => $defaultID == $finishing->id ? 1 : $finishing->category_tag,
                    ];

                    $finishing->startup_cost = $startUpCost;
                    $finishing->totalCost = $totalCost;

                    $planFinishes[$finishing->id] = $planSingleFinish;
                }

                $layout->material_cost = $material->material_cost;
                $layout->total_cost = $allFinishing->sum("totalCost") + $allFinishing->sum("startup_cost") + $material->material_cost + $layout->weight_kg + $layout->shipment_cost_check;
                $layout->placed_object_counts = $layout->placedObjects->count();

                $layout->finishes = $allFinishing->toArray();

                foreach ($layout->placedObjects as $placedObject) {
                    $placedObject->total_cost = $layout->total_cost * ($placedObject->AreaUsage / 100);
                    $placedObject->unit_cost = $placedObject->total_cost / $placedObject->ProducedCopies;
                }

                $details = $layout->placedObjects->groupBy("order_no");
                $query_details = [];
                foreach ($details as $order_no => $project_detail) {
                    $firstProject = $project_detail->first();
                    $detail = $firstProject->query_detail;
                    $totalCost = $project_detail->sum("total_cost");
                    $query_details[$order_no] = (object)[
                        "ProducedCopies" => $project_detail->sum("ProducedCopies"),
                        "RequiredCopies" => $project_detail->sum("RequiredCopies"),
                        "Ups" => $project_detail->sum("Ups"),
                        "AreaUsage" => $project_detail->sum("AreaUsage"),
                        "total_cost" => $project_detail->sum("total_cost"),
                        "unit_cost" => $firstProject->unit_cost,
                        "job_name" => $detail->job_name,
                    ];

                    if (array_key_exists($order_no, $latestDetailsTotalCost)) {
                        $latestDetailsTotalCost[$order_no] += $totalCost;
                    } else {
                        $latestDetailsTotalCost[$order_no] = $totalCost;

                    }
                }
                $layout->Components = $query_details;
            }

            $sameDieLayouts = array_unique($sameDieLayoutsForDieMaking);
            $plan->placed_objects_count = $plan->layouts->sum("placed_object_counts");
            $plan->total_cost = $plan->layouts->sum("total_cost");
            $plan->query_detail_cost = $latestDetailsTotalCost;
            $plan->same_die_count = $sameDieLayouts;
            $plan->plan_materials = $sameMaterialInPlan;
            $plan->categories = ["", $plan->layouts->count(), $plan->quote->order_Detail->count(), count($plan->same_die_count), count($sameStraitLineGluingInPlan), count($sameAutoBottomInPlan)];
            $planFinishesNew = [];
            foreach ($planFinishes as $finish) {
                $finish["category_count"] = @$plan->categories[$finish["category"]] ?? 0;
                $planFinishesNew[] = $finish;
            }
            $plan->plan_finishes = $planFinishesNew;
            $newCategoryTags = [];
            foreach ($categoryTags as $tag) {
                $tag = get_object_vars($tag);
                $tag["count"] = @$plan->categories[$tag["id"]] ?? 0;
                $newCategoryTags[] = $tag;
            }
            $plan->category_tag = $newCategoryTags;
        }
        return $plans;
    }


    public function material_price($order_detail, $country_id, $sheets)
    {
        $price = [0, 0, 0];
        $material_price_1_logs = "";
        $total_area = $order_detail->total_area_sq_meter;
        $wps = $order_detail->wps;
        $skus = $order_detail->sku_qty_all;
        $material_price = FinishingSourcePrice::where('finishing_id', $order_detail->board_id)->where('country_source_id', $country_id)->where('type', 'material')->first(["sqm_price", "unit_price", "sheet_price", "startup_price", "kg_price", 'finishing_id']);
        if ($material_price) {
            $sqmPrice = $material_price->sqm_price;
            $unitPrice = $material_price->unit_price;
            $sheetPrice = $material_price->sheet_price;
            $kgPrice = $material_price->kg_price;
            $startup_price = $material_price->startup_price;
            if ($material_price->sqm_price != 0) {
                $price = array_map(function ($item) use ($sqmPrice) {
                    return $item * $sqmPrice;
                }, $total_area);
                $material_price_1_logs = "( " . $total_area[0] . " Total SQM * " . $sqmPrice . " SQM Price ) + " . $startup_price . " Startup Price";

            } elseif ($material_price->unit_price != 0) {
                $price = array_map(function ($item) use ($unitPrice) {
                    return $item * $unitPrice;
                }, $skus);
                $material_price_1_logs = "( " . $skus[0] . " Total SQM * " . $sqmPrice . " SQM Price ) + " . $startup_price . " Startup Price";

            } elseif ($material_price->sheet_price != 0) {
                $price = array_map(function ($item) use ($sheetPrice) {
                    return $item * $sheetPrice;
                }, $sheets);
                $material_price_1_logs = "( " . $sheets[0] . " Total SQM * " . $sqmPrice . " SQM Price ) + " . $startup_price . " Startup Price";

            } elseif ($material_price->kg_price != 0) {
                $price = array_map(function ($item) use ($kgPrice) {
                    return $item * $kgPrice;
                }, $wps);
                $material_price_1_logs = "( " . $wps[0] . " Total SQM * " . $kgPrice . " SQM Price ) + " . $startup_price . " Startup Price";
            }
            $price = array_map(function ($item) use ($startup_price) {
                return $item + $startup_price;
            }, $price);
        }
        $order_detail->material_cost = $price;
        $order_detail->material_logs = $material_price_1_logs;
        return $order_detail;
    }

    public function sheet_price($order_detail, $sheets)
    {
        $single_sheet_price_array = $order_detail->sheet_price;
        foreach ($single_sheet_price_array as $key12 => $dt) {
            foreach ($sheets as $areaKey => $sheet) {
                $t = $areaKey + 1;
                $price = ($dt->sheet_price * $sheet) + $dt->startup_price;
                $single_sheet_price_array[$key12]["total_value$t"] = $price;
                $single_sheet_price_array[$key12]["total_value{$t}_logs"] = "(" . $dt->sheet_price . " Price/Sheet * " . $sheet . " Total Sheets ) + " . $dt->startup_price . " Startup Charges = " . $price . " Total";;
            }
        }
        $order_detail->sheet_data = [$single_sheet_price_array->sum('total_value1'), $single_sheet_price_array->sum('total_value2'), $single_sheet_price_array->sum('total_value3')];
        $order_detail->single_sheet_price_array = $single_sheet_price_array;
    }

    public function kg_price($order_detail)
    {
        $single_kg_price_array = $order_detail->kg_price;
        foreach ($single_kg_price_array as $key12 => $dt) {
            foreach ($order_detail->wps as $areaKey => $wps) {
                $t = $areaKey + 1;
                $price = ($dt->kg_price * $wps) + $dt->startup_price;
                $single_kg_price_array[$key12]["total_value$t"] = $price;
                $single_kg_price_array[$key12]["total_value{$t}_logs"] = "(" . $dt->kg_price . " Price/KG * " . $wps . " Total Weight ) + " . $dt->startup_price . " Startup Charges = " . $price . " Total";;
            }
        }
        $order_detail->kg_data = [$single_kg_price_array->sum('total_value1'), $single_kg_price_array->sum('total_value2'), $single_kg_price_array->sum('total_value3')];
        $order_detail->single_kg_price_array = $single_kg_price_array;


    }

    public function unit_price($order_detail)
    {
//        dd($order_detail->unit_price);
        $single_unit_price_array = $order_detail->unit_price;
        foreach ($single_unit_price_array as $key12 => $dt) {
            $color = $dt->name == "Panton color" ? $order_detail->color : 1;
            $colorLog = $dt->name == "Panton color" ? "* $color Color" : "";
            foreach ($order_detail->sku_qty_all as $areaKey => $sku) {
                $t = $areaKey + 1;
                $price = (($dt->unit_price * $sku) * $color) + $dt->startup_price;
                $single_unit_price_array[$key12]["total_value$t"] = $price;
                $single_unit_price_array[$key12]["total_value{$t}_logs"] = "(" . $dt->unit_price . " Price/Unit * " . $sku . " Total Qty " . $colorLog . ") + " . $dt->startup_price . " Startup Charges = " . $price . " Total";;
            }
        }
        $order_detail->unit_data = [$single_unit_price_array->sum('total_value1'), $single_unit_price_array->sum('total_value2'), $single_unit_price_array->sum('total_value3')];
        $order_detail->single_sqm_price_array = $single_unit_price_array;

    }

    public function sum_sqm($order_detail)
    {
        $area = $order_detail->area;
        $sku[0] = $order_detail->sku_all->sum('tier1');
        $sku[1] = $order_detail->sku_all->sum('tier2');
        $sku[2] = $order_detail->sku_all->sum('tier3');
        $order_detail->sku_qty_all = $sku;
        $area_total = array_map(function ($item) use ($area) {
            return ($item * $area) / 10000;
        }, $sku);
        $order_detail->total_area_sq_meter = $area_total;
        $single_sqm_price_array = $order_detail->sqm_price;
        foreach ($single_sqm_price_array as $key12 => $dt) {
            $color = $dt->name == "Panton color" ? $order_detail->color : 1;
            $colorLog = $dt->name == "Panton color" ? "* $color Color" : "";
            foreach ($area_total as $areaKey => $area) {
                $t = $areaKey + 1;
                $price = (($dt->sqm_price * $area) * $color) + $dt->startup_price;
                $single_sqm_price_array[$key12]["total_value$t"] = $price;
                $single_sqm_price_array[$key12]["total_value{$t}_logs"] = "(" . $dt->sqm_price . " Price/Sqm * " . $area . " Total SQM " . $colorLog . ") + " . $dt->startup_price . " Startup Charges = " . $price . " Total";;
            }
        }
        $order_detail->sqm_data = [$single_sqm_price_array->sum('total_value1'), $single_sqm_price_array->sum('total_value2'), $single_sqm_price_array->sum('total_value3')];
        $order_detail->single_sqm_price_array = $single_sqm_price_array;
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
            if ($dt->type == 6 || $dt->type == 7 || $dt->type == 8 || $dt->type == 9) {

            }
        }
    }


    public function get_price($type, $dt)
    {
        $wps = $dt->wps;
        $arr = [];
        $baseprice = BasePrice::where('base_price_name', 'shipment_cost')->where('type', $type)->where('from', '<=', $wps[0])->where('to', '>=', $wps[0])->first();
        $arr[0] = $baseprice->price;
        $baseprice = BasePrice::where('base_price_name', 'shipment_cost')->where('type', $type)->where('from', '<=', $wps[1])->where('to', '>=', $wps[1])->first();
        $arr[1] = $baseprice->price;
        $baseprice = BasePrice::where('base_price_name', 'shipment_cost')->where('type', $type)->where('from', '<=', $wps[2])->where('to', '>=', $wps[2])->first();
        $arr[2] = $baseprice->price;
        $dt->shipment_cost = $arr;

        $arr = [];
        $baseprice = BasePrice::where('base_price_name', 'product_base')->where('type', $type)->where('from', '<=', $wps[0])->where('to', '>=', $wps[0])->first();
        $arr[0] = $baseprice->price;
        $baseprice = BasePrice::where('base_price_name', 'product_base')->where('type', $type)->where('from', '<=', $wps[1])->where('to', '>=', $wps[1])->first();
        $arr[1] = $baseprice->price;
        $baseprice = BasePrice::where('base_price_name', 'product_base')->where('type', $type)->where('from', '<=', $wps[2])->where('to', '>=', $wps[2])->first();
        $arr[2] = $baseprice->price;
        $dt->product_base = $arr;

        return $dt;


    }

    public function startup_charges($type, $dt)
    {
        $arr = [];
        $startup_charges1 = 0;
        $startup_charges2 = 0;
        $startup_charges3 = 0;
        $charges = PerSkuCharge::where('name', $type)->first();
        if ($dt->no_of_qty > 1) {
            $fee = (($charges->rate * ($dt->no_of_qty - 1)) / array_sum(json_decode($dt->sku_qty1)));
            $startup_charges1 = $startup_charges1 + $fee;
            $fee = (($charges->rate * ($dt->no_of_qty - 1)) / array_sum(json_decode($dt->sku_qty2)));
            $startup_charges2 = $startup_charges2 + $fee;
            $fee = (($charges->rate * ($dt->no_of_qty - 1)) / array_sum(json_decode($dt->sku_qty3)));
            $startup_charges3 = $startup_charges3 + $fee;
        }
        $startup_charges = array($startup_charges1, $startup_charges2, $startup_charges3);
        $dt->startup_charges = $startup_charges;
        return $dt;
    }

    public function set_price($dt)
    {
        $arr = [];
        if (@$dt->type == 4) {
            if ($dt->vol_weight > $dt->weight) {
                $arr[0] = $dt->vol_weight * (($dt->shipment_cost[0]) / 1000);
                $arr[1] = $dt->vol_weight * (($dt->shipment_cost[1]) / 1000);
                $arr[2] = $dt->vol_weight * (($dt->shipment_cost[2]) / 1000);

            } else {
                $arr[0] = $dt->weight * (($dt->shipment_cost[0]) / 1000);
                $arr[1] = $dt->weight * (($dt->shipment_cost[1]) / 1000);
                $arr[2] = $dt->weight * (($dt->shipment_cost[2]) / 1000);
            }
        } else {
            /*            dd($dt);*/
            $arr[0] = $dt->weight * (($dt->shipment_cost[0] + $dt->product_base[0]) / 1000);
            $arr[1] = $dt->weight * (($dt->shipment_cost[1] + $dt->product_base[1]) / 1000);
            $arr[2] = $dt->weight * (($dt->shipment_cost[2] + $dt->product_base[2]) / 1000);
        }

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
        return $dt;
    }

    public function ups_shipment_cost($dt)
    {
        foreach ($dt->wps as $keywpsclone => $perwps) {
//            dd($perwps);

            $perwpsfloat = $perwps * 2.20462;
            $perwps = (int)$perwpsfloat;
            if ($perwps < 1) {
                $perwps = 1;
                $perwpsfloat = 1;
            }
            $check = UpsShipmentCost::where('from', '<=', $perwps)->where('to', '>=', $perwps)->first();
//            dd($check,$perwps);
            if ($dt->type == 2 || $dt->type == 3 || $dt->type == 4) {
                $rate = $check->china_rate * $perwpsfloat;
            } else {
//                dd($check->pak_rate,$perwpsfloat);
                if (@$check->pak_rate) {

                } else {
                    dd($dt, $check, $perwps);
                }

                $rate = $check->pak_rate * $perwpsfloat;
            }
            $fix_rate_fuel = FixCharge::where('key_name', 'fuel_subcharge')->first();
            $date = date('Y-m-d');
            $new_rate = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first();
            if ($new_rate) {

            } else {
                $old_rate = UpsFuelSubcharge::latest()->first();


                $new_rate = $old_rate;
            }
            $rate_fuel = $new_rate->rate;


            $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
            $ratenew = $rate + ($rate * ($fix_rate_misc->percentage / 100));
            $ratenew = $ratenew + ($ratenew * $rate_fuel / 100);
//            dd(1,$ratenew,$rate_fuel);
            if ($keywpsclone == 0) {
                $ship_cost[$keywpsclone] = $ratenew / array_sum(json_decode($dt->sku_qty1));
            } elseif ($keywpsclone == 1) {
                $ship_cost[$keywpsclone] = $ratenew / array_sum(json_decode($dt->sku_qty2));
            } elseif ($keywpsclone == 2) {
                $ship_cost[$keywpsclone] = $ratenew / array_sum(json_decode($dt->sku_qty3));
            }
            $ship_cost_all[$keywpsclone] = $ratenew;
        }
        $dt->ship_cost = $ship_cost;
        $dt->ship_cost_all = $ship_cost_all;
//        $dt->ship_cost=[0,0,0];

        return $dt;
    }




    public function shipmentprice($order_detail)
    {
        $weight = $order_detail->wps;
        foreach ($weight as $key => $value) {
//            dd($weight);
            $newShipment = [];

            $shipmentRate = UpsShipmentService::where("status", "active")->get();
            foreach ($shipmentRate as $rate) {
                $value_new = $rate->unit == "lb" ? $value * 2.20462 : $value;
                $shipmentCosts = $rate->shipmentCosts->where("from", "<=", $value_new)->where("to", ">=", $value_new)->first();
                if (!$shipmentCosts) {
                    $intVal = (int)$value_new;
                    $shipmentCosts = $rate->shipmentCosts->where("from", "<=", $intVal)->where("to", ">=", $intVal)->first();
                }

                if (@$shipmentCosts->from >= 150) {
                    $pak_rate = @$shipmentCosts->pak_total * $value_new / $order_detail->sku_qty_all[$key];
                    $china_rate = @$shipmentCosts->china_total * $value_new / $order_detail->sku_qty_all[$key];
                    $usa_rate = @$shipmentCosts->usa_total * $value_new / $order_detail->sku_qty_all[$key];
                } else {
                    $pak_rate = @$shipmentCosts->pak_total / $order_detail->sku_all->sum('tier1');
                    $china_rate = @$shipmentCosts->china_total / $order_detail->sku_all->sum('tier2');
                    $usa_rate = @$shipmentCosts->usa_total / $order_detail->sku_all->sum('tier3');
                }
//                if($rate->id==3){
//                    dd($pak_rate,$shipmentCosts);
//                }
//                dd($shipmentCosts);
                $rate["rate"] = $value;
                $rate["update_kg_rate"] = $value_new;
                $rate["shipment_rate"] = $shipmentCosts;


                $date = date('Y-m-d');
                $fuel_subcharge = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first();
                if (!$fuel_subcharge) {
                    $fuel_subcharge = UpsFuelSubcharge::latest()->first();
                }
                $rate_fuel = $fuel_subcharge->rate;
                $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
                $rate["rate_new_pak"] = rate_fuel($pak_rate, $fix_rate_misc, $rate_fuel);
                $rate["rate_new_china"] = rate_fuel($china_rate, $fix_rate_misc, $rate_fuel);
                $rate["rate_new_usa"] = rate_fuel($usa_rate, $fix_rate_misc, $rate_fuel);
                $rate["overall_rate_pak"] = (rate_fuel($pak_rate, $fix_rate_misc, $rate_fuel)) * $order_detail->sku_qty_all[$key];
                $rate["overall_rate_china"] = (rate_fuel($china_rate, $fix_rate_misc, $rate_fuel)) * $order_detail->sku_qty_all[$key];
                $rate["overall_rate_usa"] = (rate_fuel($usa_rate, $fix_rate_misc, $rate_fuel)) * $order_detail->sku_qty_all[$key];


                $newShipment[$rate->id] = $rate;
            }
//            dd($newShipment);
            $sku = $key + 1;
            $order_detail["shipment_rate$sku"] = $newShipment;


        }
//        dd($order_detail);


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
//            dd($qty);
            $newShipment = [];
            $shipmentRate = UpsShipmentService::where("status", "active")->get();
            foreach ($shipmentRate as $rate) {
                $value_new = $rate->unit == "lb" ? $value * 2.20462 : (int)$value;
                $shipmentCost = $rate->shipmentCosts->where("from", "<=", $value_new)->where("to", ">=", $value_new)->first();
                $countryRate = @$shipmentCost[$country . "_total"];
                if (@$shipmentCost->from >= 150) {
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
            $sku = $key + 1;
            $order_detail["shipment_rate$sku"] = $newShipment;
        }
    }


    public function roundFloatsInParagraph($paragraph)
    {
        $pattern = '/\b\d+\.\d+\b/';
        $callback = function ($matches) {
            return number_format((float)$matches[0], 2, '.', '');
        };
        return preg_replace_callback($pattern, $callback, $paragraph);
    }


    public function calculate_rate($query, $planname = null)
    {

        $data = [];


        $plan = ProjectCalculation::with('layouts')->where('query_id', $query->id)->get()->groupBy('plan_method');
//        dd($plan,$query);
//            dd($plan);
        foreach ($plan as $singleplan) {

            $project_calculation = ProjectCalculation::with('layouts')->where('query_id', $query->id)->where('plan_method', $singleplan[0]->plan_method)->get();
            $this->calculatePriceByLayout($project_calculation);
            foreach ($project_calculation as $keysingleproject => $single_project) {
//                dd($single_project->query_detail_cost,$single_project);
                foreach ($single_project->query_detail_cost as $keyproduct => $single_product_cost) {
                    $tier = $single_project->tier - 1;
                    if (@$data[$single_project->plan_method][$keyproduct]['product_cost'][$tier]) {
                        $data[$single_project->plan_method][$keyproduct]['product_cost'][$tier] = $data[$single_project->plan_method][$keyproduct]['product_cost'][$tier] + $single_product_cost;
                    } else {
                        $data[$single_project->plan_method][$keyproduct]['product_cost'][$tier] = $single_product_cost;

                    }
                    $data[$single_project->plan_method][$keyproduct]['project_plan_id'][$tier] = $single_project->id;
                }

            }

        }


//dd($data);
        $query->all_data = $data;
        $this->check_data($query);
        $project_calculation_check = ProjectCalculation::where('query_id', $query->id)->first();
//        dd($project_calculation_check);
        $name = @$planname ?? $project_calculation_check->plan_method;
        $query->all_data = $query->all_data[$name];


//        dd($query);

    }

    public function check_data($query)
    {

        $mainalldata = $query->all_data;
        foreach ($mainalldata as $machineName => $allorderdetailid) {
            $project_calculate = ProjectCalculation::where('query_id', $query->id)->where('plan_method', $machineName)->first();
//            dd($project_calculate->xml_machine->country);
            foreach ($allorderdetailid as $detailid => $singledetailid) {
                $orderdetails = UsCustomerOrderLatestDetails::where('order_no', $detailid)->first();

                $this->weight_calculate($orderdetails);

                $this->shipmentPriceOfCountry($orderdetails, $project_calculate->xml_machine->country);
                $cost[0] = $orderdetails['shipment_rate1'];
                $cost[1] = $orderdetails['shipment_rate2'];
                $cost[2] = $orderdetails['shipment_rate3'];

                $mainalldata[$machineName][$detailid]['shipment_cost'] = $cost;
                $mainalldata[$machineName][$detailid]['details'] = $orderdetails;

            }
        }

        $query->all_data = $mainalldata;

    }
}
