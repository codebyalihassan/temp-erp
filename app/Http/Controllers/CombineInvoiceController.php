<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Pdf;
use Illuminate\Http\Request;

class CombineInvoiceController extends Controller
{
//    public function
    //
    public function index()
    {
//        dd('combine invoice');
        $inv=Invoice::where('status',2)->get();
        return view('vendor.voyager.combine_invoice.browse',compact('inv'));
    }
    public function store(Request $request)
    {
//        dd($request->all());
$invoice=Invoice::find($request->invoice[0]);
$total_inv_request=count($request->invoice);
        $inv_total=Invoice::wherein('id',$request->invoice)->where('customer_id',$invoice->customer_id)->count();
$sub_total=0;
    $tax_total=0;
    $total=0;
        if($inv_total==$total_inv_request){

            $all_inv=Invoice::wherein('id',$request->invoice)->get();
            foreach ($all_inv as $inv){
                $sub_total+=$inv->sub_total;
                $tax_total+=$inv->tax;
                $total+=$inv->total;
                foreach ($inv->estimate_detail as $inv_detail){
//                    dd($inv_detail);
                    $pdf=Pdf::find(@$inv_detail->pdf_main->id);
                    if($pdf){
                        $pdf->invoice_id=$invoice->id;

                        $pdf->save();
                    }


                    $inv_detail->invoice_id=$invoice->id;
                    $inv_detail->save();
                }
            }
            $invoice->sub_total=$sub_total;
            $invoice->tax=$tax_total;
            $invoice->total=$total;
            $invoice->save();
            $del=Invoice::wherein('id',$request->invoice)->where('id','!=',$invoice->id)->delete();
dd('Invoice combine successfully');
        }
        else{
            dd('Please select same customer invoice');
        }



    }
}
