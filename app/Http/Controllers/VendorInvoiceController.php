<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\VendorInvoice;
use App\Traits\Biotechapi;
class VendorInvoiceController extends Controller
{
    use Biotechapi;
    public function index(){
//        $invoice=VendorInvoice::with('paking_list')->get();
//        $data=   $this->api($invoice);
//        $data=json_decode($data);
//foreach ($data as $dt){
//    $invoice=VendorInvoice::find($dt->id);
//    $invoice->biotech_id=$dt->biotech_id;
//    $invoice->save();
//}
        $invoice=VendorInvoice::all();
//dd($invoice);
        return view('vendor.voyager.vendor_invoice.browse',compact('invoice'));
    }
    //
}
