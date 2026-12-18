<?php

namespace App\Http\Controllers;

use App\ChineseLayer;
use App\ChineseLayerDetail;
use App\MaterialLayer;
use App\Models\ChangingInvoice;
use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class QuoteController extends Controller
{
    public function showForm(Request $request)
    {
        $token = Session::get('quote_token');

        if (!empty($token)) {
            return redirect()->route('quote.submit');
        }

        $captchaResponse = Http::post("https://quote-systems.vercel.app/api/fetch-captcha");
//dd($captchaResponse->body());
        if (!$captchaResponse->ok()) {
            return redirect()->route('quote.form')->with('error', 'Failed to fetch captcha.');
        }

        $imageBase64 = base64_encode($captchaResponse->body());
        return view('quote', ['captcha' => $imageBase64]);
    }

    public function submitForm(Request $request)
    {
        $token = Session::get('quote_token');
        $id = request()->input('id');
        if (!empty($id)) {
//            dump('update session');
            Session::put('detail_id', $id);
        }


            if (!empty($token)) {
                $quoteResponse = $this->sendQuote($token);

                if ($quoteResponse->ok()) {
                    $finalResponse = json_decode($quoteResponse->body(),true);
                    if($finalResponse['success'] == false){
                        Session::forget('quote_token');

                        return redirect()->route('quote.form')->with('error', 'Quote generation failed: ' . $finalResponse['message']);
                    }
                    $quoteBody = $quoteResponse->body();
//dd($quoteBody);
                    // Uncomment the line below to debug the response
//                    dd($finalResponse);
                    $decodedJson = json_decode($quoteBody);
                    $decodedArray = json_decode($quoteBody, true);

                    $fixedJson = '{' . $decodedJson->externalResponse . '}';
                    $externalResponse = json_decode($fixedJson, true);

                    $translatedResponse = [
                        'Serial Number' => $externalResponse['自动报价']['流水号'] ?? '',
                        'Total Material Weight' => $externalResponse['自动报价']['物料总重'] ?? '',
                        'Discount Rate' => $externalResponse['自动报价']['折扣率'] ?? '',
                        'Unit Price' => $externalResponse['自动报价']['单价'] ?? '',
                        'Discounted Unit Price' => $externalResponse['自动报价']['折扣单价'] ?? '',
                        'Discounted Sales Price' => $externalResponse['自动报价']['折扣售价'] ?? '',
                        'Total Order Price' => $externalResponse['自动报价']['本单总价'] ?? '',
                        'Save Result' => $externalResponse['自动报价']['保存结果'] ?? ''
                    ];

                    return view('quote_result', [
                        'mainData' => $decodedArray['data'],
                        'externalData' => $translatedResponse
                    ]);
                }

                return redirect()->route('quote.form')->with('error', 'Session expired. Please enter captcha again.');
            }elseif(empty($request->captcha_code)){
//                dd('submit form1');

                return redirect()->route('quote.form')->with('error', 'Login failed. Please check captcha.');

            }
//        dd('submit form2');

            $request->validate([
                'captcha_code' => 'required|string',
            ]);

            $loginResponse = Http::post("https://quote-systems.vercel.app/api/login", [
                'captchaCode' => $request->captcha_code,
            ]);

            $token = $loginResponse->json('token') ?? null;

            if (!$loginResponse->ok() || empty($token)) {
                return redirect()->route('quote.form')->with('error', 'Login failed. Please check captcha.');
            }

            Session::put('quote_token', $token);

            $quoteResponse = $this->sendQuote($token);

            if (!$quoteResponse->ok()) {
                return redirect()->route('quote.form')->with('error', 'Quote generation failed after login.');
            }

        return redirect()->route('quote.submit');


    }

    private function sendQuote($token)
    {
        $detail_id = Session::get('detail_id');
        $detail_id=explode('-', $detail_id);
        $query_id = $detail_id[0];
        $skuid = $detail_id[1] ?? null;
        $shipment_price = $detail_id[2] ?? null;
        $calculated_cost = $detail_id[3] ?? null;
        $query=UsCustomerOrderLatestDetails::find($query_id);
        $column="sku_qty".$skuid;
        $quantity = array_sum(json_decode($query->$column));
         $product_name= $query->usOrderdelImg->material_name_chinese;
         $dimension_name=json_decode($query->usOrderdelImg->dimension_name);
         $dimension_value=json_decode($query->dimension);
         $keycount=0;
        $length=0;
        $width =0;
        $gusset = 0;
        foreach ($dimension_name as $key => $value) {
            $keycount++;
            if ($value == 'w' || $value == 'W') {
                $width = $dimension_value[$keycount - 1];
            }else if ($value == 'H' || $value == 'h') {
                $length = $dimension_value[$keycount - 1];
            }elseif ($value == 'G' || $value == 'g') {
                $gusset = $dimension_value[$keycount - 1];
            }
        }
//        $length=6;


        $material_layer=MaterialLayer::where('material_id',$query->board_id)->first();
//        dd($material_layer->thickness1,$material_layer->thickness2,$material_layer->thickness3,$material_layer);
        $materials = array_filter([
            $material_layer->layer_1 ?? null,
            $material_layer->layer_2 ?? null,
            $material_layer->layer_3 ?? null,
        ]);
        $crm_material_name=$material_layer->crm_name ?? '';



        $thicknesses = array_filter([
            $material_layer->thickness_1 ?? null,
            $material_layer->thickness_2 ?? null,
            $material_layer->thickness_3 ?? null,
        ]);
        $composite_layers=count($materials);
        $composite_layers=$composite_layers-1;
        $thicknesses[$composite_layers] =$query->thickness_micro - array_sum($thicknesses);


        if (empty($materials)) {
            $z_Layer_Material_Number = null;
            $z_Layer_thickness = null;
        } else {
            $z_Layer_Material_Number = implode(',', $materials);
            $z_Layer_thickness = implode('|', $thicknesses);
        }

//        dd($material_layer);
//        $quantity=10;
        $payload = [
            "serial_number" => "LS3328515",
            "Time_Date" => $query->created_at->format('Y-m-d H:i:s'),
            "operator" => "席小姐",
            "khbhao" => "",
            "thumb" => "/common/static/images/nopic.jpg",
            "bag_wide_to" => "false",
            "Bag_type_name" => $product_name,
            "discount" => "1",
            "Order_Quantity" => $quantity,
            "Product_dimensions" => "",
            "khmcheng" => "",
            "lxren" => "",
            "ywyuan" => "",
            "shjhma" => "",
            "Mold_selection_input" => "",
            "Number_patterns" => $query->no_of_qty,
            "Overprint_white" => "0",
            "bag_wide" => number_format($width*25.4,2),
            "bag_long" => number_format($length*25.4,2),
            "Bag_thickness" => "120",
            "Plate_width" => "746",
            "Version_Same" => "1120",
            "z_Layer_Material_Number" => $z_Layer_Material_Number,
            "z_Layer_thickness" => $z_Layer_thickness,
            "Printing_type" => "1",
            "composite_layers" => $composite_layers,
            "Including" => "13%",
        ];

        if($gusset) {
            $payload['Bottom_exhibition'] = number_format(($gusset/2)*25.4,2);
        }

        $usedfinish = $query->all_finishing->pluck('finishing_id')->toArray();
        if (in_array(9, $usedfinish)) { //spot UV
            $payload['part_number1'] = "48";
            $payload['z_part_1'] = "true";
            $payload['b_part_1'] = "undefined";
            $payload['d_part_1'] = "undefined";
            $payload['c_part_1'] = "undefined";
        }
        if (in_array(14, $usedfinish)) { // window
            $payload['opening_window_number'] = "undefined";
            $payload['Die_cutting_encoding'] = "undefined";
        }





        $zipper = "";
        foreach ($query->all_finishing as $finishing){
            if($finishing->finish_name->finishing_attribute==12){
                $payload['Zipper_coding']= $finishing->finish_name->china_id;
                $zipper= $finishing->finish_name->china_name;
            }
        }
//        dd($query->all_finishing);
//        $zipper=$query->all_finishing
//
//        Zipper_coding
        $payload['erp_material'] = $crm_material_name;
        $payload['erp_box_type'] = $query->usOrderdelImg->img_name ?? '';
        $payload['zipper'] = $zipper ?? '';
        $payload['shipment'] = $shipment_price ?? 0;
        $payload['calculated'] = $calculated_cost ?? 0;

//        dump(json_encode($payload));


//        $payload = [
//            "serial_number" => "LS3312030",
//            "Time_Date" => "2025-06-25 06:12:15",
//            "operator" => "席小姐",
//            "khbhao" => "3EDWZ5332",
//            "thumb" => "/common/static/images/nopic.jpg",
//            "bag_wide_to" => "false",
//            "Bag_type_name" => "自立袋",
//            "discount" => "1",
//            "Order_Quantity" => $quantity,
//            "Standard_product_name" => "K16#",
//            "Quantity_price" => "0.00",
//            "Product_dimensions" => "",
//            "Bottom_exhibition" => "40",
//            "khmcheng" => "",
//            "lxren" => "",
//            "ywyuan" => "",
//            "shjhma" => "",
//            "Mold_selection_input" => "",
//            "Number_patterns" => $query->no_of_qty,
//            "Overprint_white" => "0",
//            "bag_wide" => "160",
//            "bag_long" => "230",
//            "Bag_thickness" => "120",
//            "Plate_width" => "746",
//            "Version_Same" => "1120",
//            "z_Layer_Material_Number" => "120,111,12",
//            "z_Layer_thickness" => "25|12|63",
//            "product_name" => "K16#",
//            "Printing_type" => "1",
//            "composite_layers" => "3",
//            "Including" => "13%"
//        ];

//        dump($payload);

        return Http::withToken($token)->post("https://quote-systems.vercel.app/api/generate-quote", $payload);
    }

}
