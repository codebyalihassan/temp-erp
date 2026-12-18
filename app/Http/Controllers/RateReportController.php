<?php

namespace App\Http\Controllers;

use App\BasePriceParent;
use App\Models\UsCustomerOrderLatestDetails;
use App\RateLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RateReportController extends Controller
{

    public function index()
    {
        $delete=RateLog::truncate();
//        dd($delete);
        $data=[];
        $query = UsCustomerOrderLatestDetails::whereHas('main', function ($query) {
            $query->whereIn('status_order', [4, 5])->whereIn('sale_representative_id', [12,13,15,39,41,38,11,14,23]);
        })->get();
        foreach ($query as $key=>$dt){
            $data[$dt->us_customer_order_id]=$dt;
        }
//        dd($data);


        foreach ($query as $item){

            if($item->unit_cost1>0){
                $item->process=1;
                $item->save();
                $this->weight_calculate($item);

                $rate=new RateLog();
                $rate->type=$item->type;
                $rate->img=$item->image;
                $rate->area=$item->area;
                $rate->quantity=array_sum(json_decode($item->sku_qty1));
                $rate->rate=$item->unit_cost1;
                $rate->sku_type=1;
                $rate->dimension=$item->dimension;
                $rate->customer_id=$item->main->customer_id;
                $rate->query_id=$item->main->id;
                $rate->detail=$item->id;
                $rate->wps=$item->wps[0];
                $rate->save();

                $rate1=new RateLog();
                $rate1->type=$item->type;
                $rate1->img=$item->image;
                $rate1->area=$item->area;
                $rate1->quantity=array_sum(json_decode($item->sku_qty2));
                $rate1->rate=$item->unit_cost2;
                $rate1->sku_type=2;
                $rate1->dimension=$item->dimension;
                $rate1->customer_id=$item->main->customer_id;
                $rate1->query_id=$item->main->id;
                $rate1->detail=$item->id;
                $rate1->wps=$item->wps[1];
                $rate1->save();

                $rate2=new RateLog();
                $rate2->type=$item->type;
                $rate2->img=$item->image;
                $rate2->area=$item->area;
                $rate2->quantity=array_sum(json_decode($item->sku_qty3));
                $rate2->rate=$item->unit_cost3;
                $rate2->sku_type=3;
                $rate2->dimension=$item->dimension;
                $rate2->customer_id=$item->main->customer_id;
                $rate2->query_id=$item->main->id;
                $rate2->detail=$item->id;
                $rate2->wps=$item->wps[2];
                $rate2->save();




            }

        }


        $data = BasePriceParent::with('fileType')->get();

        return view('vendor.voyager.rate_report.browse', compact('data'));
    }
    public function weight_calculate($dt){
        if ($dt->type == 1) {
            $quantity=array();
            $quantity[0] = array_sum(json_decode($dt->sku_qty1));
            $quantity[1] = array_sum(json_decode($dt->sku_qty2));
            $quantity[2] = array_sum(json_decode($dt->sku_qty3));
//dd($quantity);
            $gram = $dt->material->gram;
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($dt->area / 10000) * ($gramage);
//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if ($dt->type == 4) {
            $quantity=array();
            $quantity[0] = array_sum(json_decode($dt->sku_qty1));
            $quantity[1] = array_sum(json_decode($dt->sku_qty2));
            $quantity[2] = array_sum(json_decode($dt->sku_qty3));

            $vol_weight=(((($dt->lenght/10)*($dt->width/10)*($dt->height/10))/5000)*1.10)*1000;
//                dd($newarea,$dt);
//dd($dt->area);
            $area=$dt->area;

            $gram = $dt->material->gram;
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($area / 10000) * ($gramage);
//                if($weight<)
            if($weight>$vol_weight){
                $new_weight=$weight;
            }else{
                $new_weight=$vol_weight;

            }
//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($new_weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->vol_weight = $vol_weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if ($dt->type == 3) {
            $quantity=array();
            $quantity[0] = array_sum(json_decode($dt->sku_qty1));
            $quantity[1] = array_sum(json_decode($dt->sku_qty2));
            $quantity[2] = array_sum(json_decode($dt->sku_qty3));
//dd($quantity);
            $gram = $dt->material->gram;
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($dt->area / 10000) * ($gramage);



//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if ($dt->type == 2) {
            $quantity=array();
            $quantity[0] = array_sum(json_decode($dt->sku_qty1));
            $quantity[1] = array_sum(json_decode($dt->sku_qty2));
            $quantity[2] = array_sum(json_decode($dt->sku_qty3));
//dd($quantity);
            $gram = $dt->thickness_micro;
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($dt->area / 10000) * ($gramage);
//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if($dt->type==5){
            $quantity=array();
            $quantity[0] = array_sum(json_decode($dt->sku_qty1));
            $quantity[1] = array_sum(json_decode($dt->sku_qty2));
            $quantity[2] = array_sum(json_decode($dt->sku_qty3));
            $dt->qty = $quantity;
            $sku_qty1=json_decode($dt->sku_qty1);
            $sku_qty2=json_decode($dt->sku_qty2);
            $sku_qty3=json_decode($dt->sku_qty3);
            $printing_option_check=json_decode($dt->printing_option_check);
            $response=$dt->sinalite_detail;
            $allqty=[];
            foreach ($response['qty'] as $qtycheck){
                $allqty[$qtycheck->name]=$qtycheck->id;
            }
            $rate1=0;
            $rate2=0;
            $rate3=0;
            $weight1=0;
            $weight2=0;
            $weight3=0;
            foreach ($sku_qty1 as $qty){
                array_push($printing_option_check,$allqty[$qty]);
                print_r($printing_option_check);
//                    dd('as');
                $data = json_encode(['productOptions' => $printing_option_check]);
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.sinaliteuppy.com/price/'.$dt->board_id.'/en_us',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS =>$data,
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . config('sensitive.sinalite.bearer_token'),
                        'Cookie: AWSALB=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq; AWSALBCORS=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq'
                    ),
                ));
                $response = curl_exec($curl);
                curl_close($curl);
                $result=json_decode($response);
//                    dd($result);
                if($result->price){
                    $rate1=$rate1+$result->price;
                }else{
                    dd("Error Occur in Response",$response);
                }







            }
            foreach ($sku_qty2 as $qty){
                array_push($printing_option_check,$allqty[$qty]);
                $data = json_encode(['productOptions' => $printing_option_check]);
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.sinaliteuppy.com/price/'.$dt->board_id.'/en_us',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS =>$data,
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . config('sensitive.sinalite.bearer_token'),
                        'Cookie: AWSALB=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq; AWSALBCORS=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq'
                    ),
                ));
                $response = curl_exec($curl);
                curl_close($curl);
                $result=json_decode($response);
                if($result->price){
                    $rate2=$rate2+$result->price;
                }else{
                    dd("Error Occur in Response",$response);
                }
            }
            foreach ($sku_qty3 as $qty){
                array_push($printing_option_check,$allqty[$qty]);
                $data = json_encode(['productOptions' => $printing_option_check]);
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.sinaliteuppy.com/price/'.$dt->board_id.'/en_us',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS =>$data,
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . config('sensitive.sinalite.bearer_token'),
                        'Cookie: AWSALB=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq; AWSALBCORS=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq'
                    ),
                ));
                $response = curl_exec($curl);
                curl_close($curl);
                $result=json_decode($response);
                if($result->price){
                    $rate3=$rate3+$result->price;
                }else{
                    dd("Error Occur in Response",$response);
                }
            }

            $all_printing_option =json_decode($dt->printing_option_check);
            dd($qty,$all_printing_option,array_sum($sku_qty1),array_sum($sku_qty2),array_sum($sku_qty3));
            $curl = curl_init();
//dd($order_taking->shipment_address,$order_taking->shipment_id);
            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://api.sinaliteuppy.com/order/shippingEstimate',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS =>'{
"items": [
{
  "productId": '.$dt->board_id.',
  "options": '.$data.'
}
],
"shippingInfo": {
"ShipState":"'.$order_taking->shipment_address->state.'",
"ShipZip":"'.$order_taking->shipment_address->zipcode.'",
"ShipMethod":"UPS STANDARD",
"ShipCountry": "US"
}
}',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . config('sensitive.sinalite.bearer_token_alt'),
                    'Cookie: AWSALB=fxyk/eUOeRSVCe/bS/8SeN7Vox7RerepGCJFLQEOMp6STawS4zhBKn2R/d2PTXcj2oK0tBTkM1f/UUYVBXLLi1FrurwfkWqo6NzTFoeQVjBdf5n1kfcCR3vKBvGf; AWSALBCORS=fxyk/eUOeRSVCe/bS/8SeN7Vox7RerepGCJFLQEOMp6STawS4zhBKn2R/d2PTXcj2oK0tBTkM1f/UUYVBXLLi1FrurwfkWqo6NzTFoeQVjBdf5n1kfcCR3vKBvGf'
                ),
            ));

            $response = curl_exec($curl);
            dd($response);
            curl_close($curl);
            $dt->weight = 0;
            $dt->wps = [0,0,0];
            $dt->shipment_cost = [0,0,0];
            $dt->qty = $quantity;
            $dt->unit_price = [$rate1/$quantity[0],$rate2/$quantity[1],$rate3/$quantity[2]];




//                dd($allqty,$printing_option_check);





//                dd($dt);
        }

    }

    //
}
