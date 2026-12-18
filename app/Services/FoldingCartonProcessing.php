<?php

namespace App\Services;

use App\CheckProcessingRequire;
use App\Http\Controllers\UsCustomers\UsCustomerOrderLatest;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Support\Facades\Http;
use App\Models\UsShipmentTracking;

class FoldingCartonProcessing
{

    public function checkQuoteProcessingRequire($queryid,$request)
    {
        $requestData=$request->all();
        $skuChange=0;
        $qtyChange=0;
        $dimensionChange=0;
        $materialChange=0;
        $isnewProject=0;
        $laminationChange=0;
        $final=0;
        $oldLamination = [];
        $newLamination = [];

        $laminationTypes=['Gloss Finish','Matte Finish','Soft Touch Finish'];
        $quote=UsCustomerOrderLastest::find($queryid);
        if(@$requestData['order_detail_ids']){
        foreach ($requestData['order_detail_ids'] as $key => $detailId) {

            $detail=UsCustomerOrderLatestDetails::find($detailId);
            if(!$detail){
                $isnewProject=1;
            }
            if($detail->no_of_qty!=@$requestData['no_of_sku'][$key]){
                $skuChange=1;
            }
            if(json_decode($detail->sku_qty1,true)!=@$requestData['sku_qty1'][$key]){
                $qtyChange=1;
            }
            if(json_decode($detail->sku_qty2,true)!=@$requestData['sku_qty2'][$key]){
                $qtyChange=1;
            }
            if(json_decode($detail->sku_qty3,true)!=@$requestData['sku_qty3'][$key]){
                $qtyChange=1;
            }
            if(json_decode($detail->dimension,true)!=@$requestData['dimensionall'][$key]){
                $dimensionChange=1;
            }
            if($detail->board_id!=@$requestData['board_id'][$key]){
                $materialChange=1;
            }
            foreach (json_decode($detail->glass ?? '[]', true) ?: [] as $finish) {
                if (in_array($finish, $laminationTypes)) {
                    $oldLamination[$key] = $finish;
                }
            }

            // New lamination from request
            foreach ($requestData['all_finishing'][$key] ?? [] as $finish) {
                if (in_array($finish, $laminationTypes)) {
                    $newLamination[$key]  = $finish;
                }
            }
        }
        }else{
            $isnewProject=1;
        }
        $pattern1=[];
        $checkQuoteNumber1=[];
        foreach ($oldLamination as  $key=>$singlelamination){
            if(in_array($singlelamination,$checkQuoteNumber1)){

            }else{
                $checkQuoteNumber1[]=$singlelamination;
            }
            $index = array_search($singlelamination, $checkQuoteNumber1);
            $pattern1[]=$index;
        }
        $pattern2=[];
        $checkQuoteNumber2=[];
        foreach ($newLamination as  $key=>$singlelamination){
            if(in_array($singlelamination,$checkQuoteNumber2)){

            }else{
                $checkQuoteNumber2[]=$singlelamination;
            }
            $index = array_search($singlelamination, $checkQuoteNumber2);
            $pattern2[]=$index;
        }

        $laminationChange = ($pattern1 !== $pattern2) ? 1 : 0;
//        dd($skuChange,$qtyChange,$dimensionChange,$materialChange,$isnewProject,$laminationChange);

        if($skuChange==1 || $qtyChange==1 || $dimensionChange==1 || $materialChange==1 || $isnewProject==1 || $laminationChange==1){
            $final=1;
        }
        return $final;



    }
}
