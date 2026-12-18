<?php


namespace App\Traits;

use App\Pdf;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\Representative;

trait UpdateData
{
    use Checkdata;

    public function update_invoice($detail)
    {
        foreach ($detail as $subdetail) {
            $datajson = json_decode($subdetail->json);
            $subdetail->heading = $datajson->job_name;
            $quotation2 = $datajson;
//        $data1="";
//
//        if($quotation2->first){
//            $first=json_decode($quotation2->first);
//
//            foreach ($first as $data){
//                $data1=$data1."".$data.",";
//            }
//        }
//        if($quotation2->pasting){
//            $first=json_decode($quotation2->pasting);
//
//            foreach ($first as $data){
//                $data1=$data1.",".$data;
//            }
//        }
//        if($quotation2->glass){
//            $first=json_decode($quotation2->glass);
//
//            foreach ($first as $data){
//                $data1=$data1.",".$data;
//            }
//        }
//        if($quotation2->bossing){
//            $first=json_decode($quotation2->bossing);
//        }
//        $detail="Material Name:  ".@$quotation2->material->name."\nJob Processing Details\n".$data1;
            $detail = $quotation2;
            $var = NULL;
//        dd(array(NULL));
            $first = json_decode($detail->first, true);
            if (empty($first)) {
                $first = array($var);
            }

            $glass = json_decode($detail->glass, true);
            if (empty($glass)) {
                $glass = array($var);
            }
            $pasting = json_decode($detail->pasting, true);
            if (empty($pasting)) {
                $pasting = array($var);
            }
            $bossing = json_decode($detail->bossing, true);
            if (empty($bossing)) {
                $bossing = array($var);
            }
            $barrier_material = json_decode($detail->barrier_material, true);
            if (empty($barrier_material)) {
                $barrier_material = array($var);
            }
//        if($detail->type==3){
//
//            $extra_finishes=json_decode($detail->extra_finishes, true);
////            dd($extra_finishes);
//            $extra_finishes=array($extra_finishes);
//
//        }else {
            $extra_finishes = json_decode($detail->extra_finishes, true);
            if (empty($extra_finishes)) {
                $extra_finishes = array($var);
            }
//        }
            $cut = json_decode($detail->cut, true);
            if (empty($cut)) {
                $cut = array($var);
            }
            $zipper = array($detail->zipper);
            if ($detail->tear_notch == 1) {
                $tear_notch = array("Tear Notch");
            } else {
                $tear_notch = array();
            }
            if ($detail->hanghole == 1) {
                $hang_hole = array("Hang Hole ($detail->hole)");
            } else {
                $hang_hole = array();
            }

            //               dd($zipper);
            $a = array_merge($first, $pasting, $bossing, $cut, $zipper, $barrier_material, $tear_notch, $glass, $extra_finishes, $hang_hole);
            $a = array_filter($a);
            $a = array_values($a);
            $count1 = count($a);

            $x = 0;
            $end = 12;
            $text = "";
            if (isset($detail->material->product_name)) {
                $text = $text . " Material: " . $detail->material->product_name;
            }
            if (isset($detail->no_of_qty)) {
                $text = $text . " No of Sku: " . $detail->no_of_qty;
            }
//dd($text);

            $data = json_decode($detail->dimension);
            $dimension = "";
            if ($data) {
                foreach ($data as $key => $dt) {

                    $dimension = $dimension . "$dt";
                    if ((count($data) - 1 > $key)) {
                        $dimension = $dimension . " x ";

                    }
                }
                if ($dimension) {
                    $text = $text . " Dimension: " . $dimension;
                }
            }
            /*        dd($a);*/
            while ($x < $count1) {
                if ($count1 == $x + 1) {

                    $text = $text . " $a[$x]";
                } else {
                    $text = $text . " $a[$x] +";
                }
                $x++;
            }
//        $dt->detail=$data->job_name;
            $subdetail->detail = $text;
            $subdetail->save();
        }


    }

    public function update_pdf($detail)
    {
        foreach ($detail as $subdetail) {
            $datajson = json_decode($subdetail->json);
            $finishes = $this->data_finishes($datajson);
            $extra_finishes = $this->data_extra_finishes($datajson);
//        dd($extra_finishes,$finishes,$datajson);
            $pdf = Pdf::find($subdetail->pdf_id);
            if (@$pdf) {
//    dd($pdf);
                $dims = json_decode($datajson->dimension);
                $dims_text = "";
                if ($dims) {
                    foreach ($dims as $key => $dtdims) {
                        if ($key == 0) {
                            $dims_text = $dtdims . '"';

                        } else {
                            $dims_text = $dims_text . " × " . $dtdims . '"';
                        }
                    }
                }

                $pdf->size = $dims_text;
                $pdf->stock = @$datajson->material->product_name;
                $pdf->printing = $finishes;
                $pdf->finishing = $extra_finishes;
                $pdf->name = $datajson->job_name;
                $pdf->quantity = $subdetail->unit_quantity;
                $pdf->save();
            }


        }
    }

    public function order_update($detail)
    {

        foreach ($detail as $subdetail) {
            $est_inv_detail = $subdetail;

            $query = json_decode($subdetail->invoice_main->json);
            $query->detail = json_decode($subdetail->json);

            $extra_finishes = $this->data_extra_finishes($query->detail);
            $finishes = $this->data_finishes($query->detail);


            $order_taking = UsCustomerOrder::where('invoice_detail_id', $est_inv_detail->id)->first();

            $sale_rep = Representative::Where('user_id', $query->sale_representative_id)->first();
//dd($sale_rep,$query->sale_representative_id,$query);

            if ($order_taking) {
                $order_taking->job_date = $query->job_date;
                $order_taking->expected_delivery_date = $query->job_date;
                $order_taking->customer_id = $query->customer_id;
                $order_taking->sale_representative_id = $sale_rep->id;
//        $order_taking->special_requirement = $pdf->design_attribute;
                $order_taking->dimension = $query->detail->dimension;
                $order_taking->image = $query->detail->image;
                $order_taking->glass = $finishes;
                $order_taking->cut = $extra_finishes;
                $order_taking->type = 5;
                $order_taking->unit = "mm";
                $order_taking->sku_name = $query->detail->sku_name;
                if (array_sum(json_decode($query->detail->sku_qty1)) == $est_inv_detail->unit_quantity) {
                    $order_taking->sku_qty = $query->detail->sku_qty1;
                }
                if (array_sum(json_decode($query->detail->sku_qty2)) == $est_inv_detail->unit_quantity) {
                    $order_taking->sku_qty = $query->detail->sku_qty2;
                }
                if (array_sum(json_decode($query->detail->sku_qty3)) == $est_inv_detail->unit_quantity) {
                    $order_taking->sku_qty = $query->detail->sku_qty3;
                }


                $order_taking->thickness_micro = $query->detail->thickness_micro;
                $order_taking->thickness_mil = $query->detail->thickness_mil;
                $order_taking->direction = $query->detail->direction;
                $order_taking->no_of_label_per_roll = @$query->detail->no_of_label_per_roll;
                $order_taking->label_type = @$query->detail->label_type;
                $order_taking->core_dia = $query->detail->core_dia;
                $order_taking->invoice_detail_id = $est_inv_detail->id;
                $order_taking->save();

                $order_taking_details = UsCustomerOrderDetails::where('invoice_detail_id', $est_inv_detail->id)->first();
                if (!$order_taking_details) {
                    $order_taking_details = new UsCustomerOrderDetails();
                }
//    dd($query->detail->job_name,$query,$order_taking_details);
                $order_taking_details->job_name = @$query->detail->job_name;
                $order_taking_details->us_customer_order_id = $order_taking->id;
                $order_taking_details->board_id = $query->detail->board_id;
                $order_taking_details->invoice_detail_id = $est_inv_detail->id;
                $pdf = \App\Pdf::where('detail_id', $est_inv_detail->id)->first();
                $order_taking_details->pdf_id = $pdf->id;
                $order_taking_details->save();
            }

        }
    }


    public function data_finishes($detail)
    {
        return getFinishesFromQueryDetail($detail);
    }

    public function data_extra_finishes($detail)
    {
        return getExtraFinishesFromQueryDetail($detail);

    }


}
