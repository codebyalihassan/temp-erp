<?php

namespace App\Services;

use App\AdminSetting;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\PremiumOnUsaPrice;
use App\Traits\order;
use App\UpsShipmentService;
use App\XmlMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\UsShipmentTracking;
use App\Services\MylorBagForUsaPricing;
use mysql_xdevapi\Exception;
use Illuminate\Http\Request;
class MylorBagPricing
{
    use order;
    protected $mylorBagForUsaPrice;
    public function __construct(MylorBagForUsaPricing $mylorBagForUsaPrice)
    {
        $this->mylorBagForUsaPrice=$mylorBagForUsaPrice;
    }
    public function priceCalculateMylor($id, $custommylorbag = null)
    {
        try {
            $order_taking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])
                ->when(@$_REQUEST['ref'] == 1, function ($query) use ($id) {
                    return $query->where('ref_order_id', $id);
                })->find($id);
            $detail = $order_taking->order_Detail;

            $responseplancreate = null;

            // Status 5 (estimate): use existing DB plans — do not reassign machines or recreate plans.
            if ((int) $order_taking->status_order !== 5) {
                //   check Machine Assign
                $this->mylarMachineSelected($detail);

                // Complete Query Get Again for Updated
                $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf")->find($id);

                // Create Plan
                $responseplancreate = mylorplancreate($order_taking);

                // Complete Query Get Again for Updated
                $order_taking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])
                    ->when(@$_REQUEST['ref'] == 1, function ($query) use ($id) {
                        return $query->where('ref_order_id', $id);
                    })->find($id);
            }

            // Weight Calculate
            $this->weight_calculate($order_taking);

            // Shipment Calculate
            $this->shipment_cost2($order_taking);

            $details = $order_taking->order_Detail;
            $usa_price_used = 1;
            if(@$responseplancreate=="ups issue") {
                $usa_price_used=0;
            }
            if($usa_price_used==1) {
                foreach ($details as $singleDetail) {
                    $machine_used = json_decode($singleDetail->machineused);
                    if (in_array('Cw - Digital', $machine_used, true)) {
                        // The machine exists and its value is truthy
                    } else {
                        $usa_price_used = 0;
                    }
                }
            }

            $this->chinaPrices($order_taking);
            $pricing_final = [];
            if ($usa_price_used == 1) {
                $this->mylorBagForUsaPrice->usaPricingMylorBag($order_taking);
                $this->usaPrices($order_taking);
                foreach ($order_taking->order_Detail as $dt) {
                    $usa_prices = $dt->pricing_data_usa;
                    $china_prices = $dt->pricing_china;
                    if ($usa_prices['unit_price'][0] > $china_prices['unit_price'][0]) {
                        $pricing_final = $china_prices;
                    } else {
                        $pricing_final = $usa_prices;
                    }
                }
            } else {
                $pricing_final = $order_taking->order_Detail[0]->pricing_china;
            }
            $qty=json_decode($order_taking->order_Detail[0]->sku_qty1,true);

            $pricing_final['weight_check']= $order_taking->order_Detail[0]->weight * array_sum($qty);

            $payload = [
                'status' => true,
                'data' => $pricing_final,
            ];
            if ($order_taking->order_Detail->isNotEmpty()) {
                $firstDetail = $order_taking->order_Detail->first();
                if (!empty($firstDetail->pricing_china)) {
                    $payload['data_china'] = $firstDetail->pricing_china;
                }
                if ($usa_price_used == 1 && !empty($firstDetail->pricing_data_usa)) {
                    $payload['data_usa'] = $firstDetail->pricing_data_usa;
                }
            }
           return response()->json($payload);
        }catch (\Exception $e){
            return response()->json([
                'status' => false,
            ]);;
        }
    }




    public function mylarMachineSelected($detail)
    {
        foreach ($detail as $dt) {
            $machineused = [];
            $x = 0;
            $usedfinish = $dt->all_finishing->pluck('finishing_id')->toArray();
            $usedfinish = removeValueFromArray($usedfinish, 102);
            $usedfinish = removeValueFromArray($usedfinish, 103);
            $usedfinish = removeValueFromArray($usedfinish, 104);
            $usedfinish = removeValueFromArray($usedfinish, 105);
            $type = ($dt->type == 1) ? 2 : 1;

            $machines = XmlMachine::where('file_type', $type)->where('status', 1)->get();
            foreach ($machines as $machine) {
                $finish = $machine->location->location_wise_finishing->pluck('finishing_id')->toArray();
                $all_in_machine = true;

                foreach ($usedfinish as $value) {
                    if (!in_array($value, $finish) && !(checkUserRoles('developer') && $machine->id == 4)) {
                        // ddWithUserId(43, "fnish not found", $usedfinish, $finish,$machine);
                        $all_in_machine = false;
                        break;
                    }
                }

                // ddWithUserId(43,'w4',$finish,$value,$all_in_machine);


                $checkboard = $machine->location->location_wise_material->where('material_id', $dt->board_id)->first();
                if (!$checkboard) {
                    $all_in_machine = false;
                }

                if (!is_mylor_plan_product($dt,$machine->name)) {
                    $all_in_machine = false;
                }



                if ($all_in_machine) {
                    $machineused[$x] = $machine->name;
                    $x++;
                }
            }
            if($dt->us_customer_order_id == 17486){
                // ddWithUserId(43,'w4',$machineused);
            }
            if ($dt->type == 2) {
                $dt->machineused = json_encode($machineused);
                $dt->save();
            }
        }
    }
    public function chinaPrices($order_taking)
    {
        foreach ($order_taking->order_Detail as $dt) {
            $pricingChina = (array) $dt->pricing_china;
            $unitPrices = is_string($dt->unit_price)
                ? json_decode($dt->unit_price, true)
                : (array) $dt->unit_price;
            $skuQty = [
                json_decode($dt->sku_qty1, true),
                json_decode($dt->sku_qty2, true),
                json_decode($dt->sku_qty3, true),
            ];
            $pricingChina['unit_price'] = $unitPrices;
            $pricingChina['price'] = [];
            foreach ($unitPrices as $index => $unitPrice) {
                $pricingChina['price'][$index] =
                    (float) $unitPrice * array_sum($skuQty[$index] ?? []);
            }
            $dt->pricing_china = $pricingChina;
        }
    }
    public function usaPrices($order_taking)
    {
        $defaultMachine = "Cw - Digital";
        $pricing_data   = $order_taking->pricing_data;
        $pricing_data_usa = [];

        foreach ($order_taking->order_Detail as $detail) {

            $detailId = $detail->id;

            // Decode SKU quantities
            $skuQty = [
                json_decode($detail->sku_qty1, true) ?? [],
                json_decode($detail->sku_qty2, true) ?? [],
                json_decode($detail->sku_qty3, true) ?? [],
            ];

            foreach ($skuQty as $index => $qtyArray) {

                $totalQty = array_sum($qtyArray);

                if ($totalQty <= 0) {
                    $pricing_data_usa['unit_cost'][$index] = 0;
                    $pricing_data_usa['price'][$index]     = 0;
                    continue;
                }

                $finalCost = $pricing_data[$detailId][$defaultMachine]['final_cost'][$index] ?? 0;
                $percentage = $this->PercentageOfPrice($finalCost);
                $totalwithPremium= round(($finalCost + (($finalCost / 100) * $percentage)), 3);

                $unitCost = $finalCost / $totalQty;
                $unitCostwithPremium = $totalwithPremium / $totalQty;


                $pricing_data_usa['product_cost'][$index] = $unitCost;
                $pricing_data_usa['unit_price'][$index] = $unitCostwithPremium;
                $pricing_data_usa['price'][$index] = $unitCostwithPremium * $totalQty;
            }

            $detail->pricing_data_usa=$pricing_data_usa;
        }
    }
  public  function AllPremiumPercentage()
    {
        $premium=PremiumOnUsaPrice::find(1);
        $request = request();
        if ($request->routeIs('get_price_for_custom_mylor_bag') || $request->routeIs('get_price_for_custom_mylor_bag_preview')) {
            $premium=PremiumOnUsaPrice::where('name','custom-mylor-bag')->first();

            $percentage = $premium->max_percentage;
            $minimumPercentage =  $premium->min_percentage;

        }elseif($request->routeIs('get_price_for_sale_rep_print247')){
            $premium=PremiumOnUsaPrice::where('name','get_price_for_sale_rep_print247')->first();

            $percentage = $premium->max_percentage;
            $minimumPercentage =  $premium->min_percentage;
        }
        else{
            $percentage = $premium->max_percentage;
            $minimumPercentage =  $premium->min_percentage;

        }


        $data = [];

        // URL se 'percentageadd' parameter lena
        $percentageAdd = isset($_GET['percentageadd']) ? (int)$_GET['percentageadd'] : 0;
        $percentage += $percentageAdd;

        $value = 0;

        // Pehle 3000 tak har 75 ka step
        while ($value < 3000) {
            $from = $value;
            $value += 75;
            $to = $value;

            $data[] = [
                'from' => $from,
                'to' => $to,
                'percentage' => max($percentage, $minimumPercentage)
            ];

            $percentage--;
        }

        // 3000 se 9990 tak har 233 ka step
        while ($value < 9990) {
            $from = $value;
            $value += 233;
            $to = $value;

            $data[] = [
                'from' => $from,
                'to' => $to,
                'percentage' => max($percentage, $minimumPercentage)
            ];

            $percentage--;
        }

        // Last range 9990 se 10000000 tak
        $data[] = [
            'from' => 9990,
            'to' => 10000000,
            'percentage' => max($percentage, $minimumPercentage)
        ];

        return $data;
    }
   public function PercentageOfPrice($amount)
    {
//        if ($custommylorbag == 1) {
//            return 250;
//        }
        foreach ($this->AllPremiumPercentage() as $item) {
            if ($amount <= $item['to'] && $amount >= $item['from']) {
                return $item['percentage'];
            }
        }
        return null;
    }

}
