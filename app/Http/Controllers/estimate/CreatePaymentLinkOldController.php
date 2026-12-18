<?php

namespace App\Http\Controllers\estimate;

use App\Http\Controllers\Controller;
use App\InvPaymentLink;
use App\Models\Customer;
use App\Models\UsCustomerInvoice;
use App\Models\UsEstimateInvoice;
use Illuminate\Http\Request;

class CreatePaymentLinkOldController extends Controller
{
    //
    Public Function Index($invoiceid){
//        dd('working');
//        dd($invoiceid);
        $invoice=UsEstimateInvoice::find($invoiceid);
        $data=InvPaymentLink::where('inv_id',$invoiceid)->get();

      //  dd($invoice);
       // dd($invoice->inv_ref);
      //  dd($company_name);

        return view('vendor.voyager.us-estimate-invoice.payment',compact('invoice','data'));
    }

    public function CreatePaymentLink(Request $request){

        //       dd($request->all());
        $invoice=UsEstimateInvoice::find($request->invoice_id);
        $data = InvPaymentLink::where('inv_id', $request->invoice_id)->get();

        $payment_link=InvPaymentLink::where('inv_id',$request->invoice_id)->where('invoice_amount',$request->invoice_amount)->first();


if(!$payment_link) {
    $customer_id = $request->customer_id;
    $ciphering = "AES-128-CTR";
    $iv_length = openssl_cipher_iv_length($ciphering);
    $options = 0;
    $encryption = "nCBhkOGY7+xt/ygo+24EX+ZZYIN+oH4hyvS5AXTtzodbbR6Zfr/RrBBS9kazy5b+bDDeB6Cp8SPecLV2Z1W/WRKyXtI4Bn61gtHhx8JB3VAyi7MM/elmdv7VsECMC5GTdBc+c40SoyV8iCs=";
    $decryption_iv = '1234567891011121';
    $decryption_key = "print247";
    $apikey = openssl_decrypt($encryption, $ciphering,
        $decryption_key, $options, $decryption_iv);

    $stripe = new \Stripe\StripeClient($apikey);

    $p = $stripe->products->create([
        'name' => $request->description,
        'description' => $request->detail,
    ]);

    $p2 = $stripe->prices->create(
        ['currency' => 'usd', 'unit_amount' => $request->total_amount * 100, 'product' => $p->id]
    );

    $p3 = $stripe->paymentLinks->create(
        ['line_items' => [['price' => $p2->id, 'quantity' => 1]], "metadata" => ["customer_id" => $customer_id, "stripe_charged_fee" => $request->total_amount - $request->invoice_amount]]

    );

    $payment_link = $p3->url;
    $link_id = $p3->id;
//dd($payment_link,$link_id);
    $invoice = UsEstimateInvoice::find($request->invoice_id);
    $data = new InvPaymentLink();
    $data->inv_id = $request->invoice_id;
    $data->payment_link = $payment_link;
    $data->link_id = $link_id;
    $data->stripe_charged_fee = $request->total_amount - $request->invoice_amount;
    $data->detail = $request->detail;
    $data->description = $request->description;
    $data->total_amount = $request->total_amount;
    $data->invoice_amount = $request->invoice_amount;
    $data->save();
    $data = InvPaymentLink::where('inv_id', $request->invoice_id)->get();
}






        return view('vendor.voyager.us-estimate-invoice.payment',compact('invoice','data'));
    }
}
