<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\ReportMylor;
use Illuminate\Http\Request;
use App\Verify;
use Carbon\Carbon;

class MaterialSelectionReportController extends Controller
{
    public function index(Request $request){

        if(@$_REQUEST['test']==1){
//            $dynamicurl=check_ip();
//            dd($dynamicurl);

//            $oneYearAgo = Carbon::now()->subYear();
//            $order = UsCustomerOrder::where('created_at', '>=', $oneYearAgo)->get();
//            foreach ($order as $singleorder){
////                dd($singleorder->order_takingDetail[0]);
//                if(isset($singleorder->order_takingDetail[0]->invoice_detail->json)) {
//                    $order_talking_detail = json_decode($singleorder->order_takingDetail[0]->invoice_detail->json);
//                    $type = 0;
//                    $detail = json_decode($singleorder->order_takingDetail[0]->invoice_detail->json, true);
//                    $type = array_key_exists("type", $detail) && in_array($detail["type"], [1, 2, 3, 4]) ? $detail["type"] : 0;
//
//                    if ($type == 2) {
//                    $product=UsCustomerOrderImg::find($order_talking_detail->image);
//                        $dimension_name=json_decode($product->dimension_name);
//                        $dimensions=json_decode($order_talking_detail->dimension);
//
//
//
//
//                    foreach ($dimensions as $key=>$dimension) {
//                        $dimensionsArr[$dimension_name[$key]] = $dimension;
//                    }
////                    dd($dimensionsArr);
//
//                    $w = $dimensionsArr['W'] ?? ($dimensionsArr['w'] ?? 0);
//                    $h = $dimensionsArr['H'] ?? ($dimensionsArr['h'] ?? 0);
//                    $g = $dimensionsArr['G'] ?? ($dimensionsArr['g'] ?? 0);
//
//
//                    $l = $g ? ($h * 2) + $g : $h * 2;
//
//                    $width = ($w * 25.4) ?: 1;
//                    $length = ($l * 25.4) ?: 1;
//                    $lengthwuthgripper = $length + 20;
//                    $widthwuthgripper = $width + 4;
//
//
//                        $report = new ReportMylor();
//                        $report->job_date = $singleorder->job_date;
//                        $report->job_name = 'Order';
//                        $report->width = $w;
//                        $report->height = $h;
//                        $report->gusset = $g;
//                        $report->lenghtfinal=$lengthwuthgripper;
//                        $report->widthfinal=$widthwuthgripper;
//                        $report->order_id = $singleorder->order_ref;
//                        $report->qty = array_sum(json_decode($singleorder->sku_qty));
//                        $report->save();
//                    }
//                }
//            }
//            dd('ads');
            $sizes=[530];


            $data=ReportMylor::all();
            foreach ($data as $dt){
                $size_used = 0;
                $wastesheet = 10000;
                $ups_on_roll = 0;

                foreach ($sizes as $size) {
                    $final_size_used=$size-15;
                    if($dt->lenghtfinal<$final_size_used) {
                        $total_ups_on_sheet = intval($final_size_used / $dt->lenghtfinal);
                        $waste = $final_size_used - ($dt->lenghtfinal * $total_ups_on_sheet);
                        if ($waste < $wastesheet) {
                            $wastesheet = $waste;
                            $size_used = $size;
                            $ups_on_roll = $total_ups_on_sheet;
                        }
                    }
                }
                $dt->pref_width=$size_used;
                $running_meter=($dt->widthfinal*$dt->qty)/1000;
                if($ups_on_roll==0){
                    $dt->running_meter=0;
                    $dt->waste=0;
                    $dt->no_of_ups=@$total_ups_on_sheet ?? 0;
                    $dt->sqm=0;
                    $dt->sqm_waste=0;
                    $dt->web_width=@$dt->lenghtfinal;
                    $dt->plan="No Plan";
                }else{
                    $dt->running_meter=round($running_meter/$ups_on_roll);
                    $dt->waste=round(($wastesheet*100)/$dt->pref_width);
                    $dt->sqm=round($dt->running_meter*($size_used/1000));
                    $sqm_used_width=$dt->running_meter*(($size_used-$wastesheet)/1000);
                    $dt->sqm_waste=round($dt->sqm-$sqm_used_width);
                    $dt->no_of_ups=round($ups_on_roll ?? 0);
                    $dt->web_width=round($ups_on_roll*$dt->lenghtfinal);
                    $dt->plan="Plan";

                }
                $dt->save();
            }



            dd('as');
        }

    }
    //
}
