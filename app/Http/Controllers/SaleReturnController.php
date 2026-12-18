<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\FileType;
use App\Models\PaymentTransaction;
use App\Models\UsCustomerInvoice;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerQuotation;
use Illuminate\Http\Request;

class SaleReturnController extends Controller
{
    public function index(){

        $invoices=UsCustomerInvoice::orderBy('id','desc')->where('inv_type','sale_return')->get();
        foreach ($invoices as $invoice){

            $new=UsCustomerInvoice::find($invoice->parent_id);
            $invoice->parent_inv=$new->inv_ref;
        }
//        dd($invoices);
        return view('vendor.voyager.sale_return.browse',compact('invoices'));


    }
    public function create()
    {
//        dd('as');
        $customer=Customer::where('type','usa')->get();

        return view('vendor.voyager.sale_return.create',compact('customer'));
    }
    public function myformAjax($id)
{
//    dd($id);
    $invoice =UsCustomerInvoice::with('invoice_detail')->where('customer_id',$id)->where('inv_type','invoice')->get();
    foreach ($invoice as $del) {

//         dd($del->inv_ref);
        foreach ($del->invoice_detail as $key => $detail) {
            if ($key < 2) {
                $del->heading=$detail->heading;
            }
        }

    }

        return json_encode($invoice);
}    public function myformAjax2($id)
{
//    dd($id);
    $invoice = UsCustomerQuotation::with('quotation_detail')->where('customer_id',$id)->get();
    foreach ($invoice as $del) {

//         dd($del->inv_ref);
        foreach ($del->quotation_detail as $key => $detail) {
            if ($key < 2) {
                $del->heading=$detail->heading;
            }
        }

    }

        return json_encode($invoice);
}
    public function store(Request $request){


        //dd($request->all());
       // $file=$request->file('img');

        if ($request->img) {
//            $img = time() . $file->getClientOriginalName();
//            $file->move('storage', $img);
            $img=$request->img;
        } else {
            $img = 'no_image.jpg';
        }

//dd($request->all());
        $us=new UsCustomerInvoice();
        $time=date('H:i:s');
        $date=$request->date;
        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $us->customer_id=$request->cname;
        $us->date=$combinedDT;
        $us->inv_type="sale_return";

        $us->attach_proof=$img;
        $us->Refrense_number=$request->ref_no;
        $us->parent_id=$request->inv_no;
        $us->total=$request->amount;
        $us->expected_delivery_date=$combinedDT;
        $us->sub_total="0";

        $us->save();


        return redirect(url('admin/sale_return/'));

    }
    public function edit($id)
    {
        $invoice=UsCustomerInvoice::find($id);
        $customer=Customer::where('type','usa')->get();
        $invoice_filter =UsCustomerInvoice::with('invoice_detail')->where('customer_id',$invoice->customer_id)->where('inv_type','invoice')->get();

        foreach ($invoice_filter as $del) {

//         dd($del->quot_ref);
            foreach ($del->invoice_detail as $key => $detail) {
                if ($key < 2) {
                    $del->heading=$detail->heading;
                }
            }

        }
        return view('vendor.voyager.sale_return.edit',compact('customer','invoice','invoice_filter'));



    }
    public function update(Request $request, $id)
    {

        if ($request->img) {

//            $img = time() . $file->getClientOriginalName();
//            $file->move('storage', $img);
            $img=$request->img;
        } else {
            $img = 'no_image.jpg';
        }

        $us=UsCustomerInvoice::find($id);
        if ($request->img) {

            $us->attach_proof = $img;
        }
        $time=date('H:i:s');
        $date=$request->date;
        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $us->customer_id=$request->cname;
        $us->date=$combinedDT;
        $us->inv_type="sale_return";

        $us->Refrense_number=$request->ref_no;
        $us->parent_id=$request->inv_no;
        $us->total=$request->amount;
        $us->expected_delivery_date=$combinedDT;
        $us->sub_total="0";

        $us->save();

        return redirect(url('admin/sale_return/'));
    }
    public function show($id){

        $invoice=UsCustomerInvoice::find($id);

            $new=UsCustomerInvoice::find($invoice->parent_id);
            $invoice->parent_inv=$new->inv_ref;

        return view('vendor.voyager.sale_return.READ',compact('invoice'));

    }


    //
}
