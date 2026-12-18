<?php

namespace App\Http\Controllers\stripe;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\UsCustomerInvoice;
use Illuminate\Http\Request;

class CreatePaymentLinkController extends Controller
{
    //
    Public Function Index($invoiceid){
       // dd($invoiceid);
        $invoice=UsCustomerInvoice::find($invoiceid);
        $payment_link=$invoice->payment_link;
        $description=$invoice->description;
        $detail=$invoice->detail;

      //  dd($invoice);
       // dd($invoice->inv_ref);
        $company_name=Customer::where('id',$invoice->customer_id)->value('company_name');
      //  dd($company_name);

        return view('vendor.voyager.stripe.browse',compact('company_name','invoice','payment_link','description','detail'));
    }

    public function CreatePaymentLink(Request $request){
       //dd($request->all());
       $customer_id=$request->customer_id;

        $stripe = new \Stripe\StripeClient(
            ''
        );

        $p= $stripe->products->create([
             'name'=>$request->description,
            'description'=>$request->detail,
        ]);

        $p2= $stripe->prices->create(
            ['currency' => 'usd', 'unit_amount' => $request->total_amount*100, 'product' => $p->id]
        );

        $p3=$stripe->paymentLinks->create(
            ['line_items' => [['price' => $p2->id, 'quantity' => 1]], "metadata" => ["customer_id" =>$customer_id, "stripe_charged_fee"=>$request->total_amount-$request->invoice_amount]]

        );

        $payment_link=$p3->url;
         $link_id=$p3->id;

        $us_customer_inv=UsCustomerInvoice::find($request->invoice_id);
        $us_customer_inv->payment_link=$payment_link;
        $us_customer_inv->link_id=$link_id;
        $us_customer_inv->stripe_charged_fee=$request->total_amount-$request->invoice_amount;
        $us_customer_inv->detail=$request->detail;
        $us_customer_inv->description=$request->description;
        $us_customer_inv->save();




        $invoice_no=$request->invoice_no;
        $customer_name=$request->customer_name;
        $customer_id=$request->customer_id;
        $invoice_amount=$request->invoice_amount;
        $stripe_fee=$request->stripe_fee;
        $total_amount=$request->total_amount;
        $detail=$request->detail;
        $description=$request->description;



        return view('vendor.voyager.stripe.browse',compact('payment_link','invoice_no','customer_name','customer_id','invoice_amount','stripe_fee','description','detail','total_amount','p3'));
    }
}
