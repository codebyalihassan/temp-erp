<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\PaymentTransaction;
use App\Models\RefundForm;
use App\RefundType;
use Illuminate\Http\Request;

class PaymentRefundController extends Controller
{
    public function index(){

        $detail=PaymentTransaction::with('account','customer')->where('transaction_type','payment_in')
            ->where('reference_type','refund')->get();

        return view('vendor.voyager.payment_refund.browse',compact('detail'));


    }
    public function create()
    {
        $max=PaymentTransaction::max('xid');
//        dd($max);
        $account=Account::all();
        $customer=Customer::uscustomer()->get();
        $refund_types=RefundType::all();
//        dd($refund_type);
        return view('vendor.voyager.payment_refund.create',compact('account','customer','max','refund_types'));
    }
    public function store(Request $request)
    {
//        dd($request->all());

        if ($request->img) {
            $img = $request->img;
        } else {
            $img = 'no_image.jpg';
        }
//dd($img);
        $max=PaymentTransaction::max('xid');

        $payment_transaction=new PaymentTransaction();
        $payment_transaction->proof=$img;
        $payment_transaction->xid=$max+1;
        $payment_transaction->transaction_type="payment_in";
        $payment_transaction->amount=$request->amount;
        $payment_transaction->reference_id=$request->cname;
        $payment_transaction->reference_type="refund";

        $payment_transaction->reference_number=$request->refrense_no;
        $payment_transaction->account_id=$request->accountname;
        $time=date('H:i:s');

        $date=$request->date;

        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $payment_transaction->date=$combinedDT;
        $payment_transaction->refund_type=$request->refundtype;
        $payment_transaction->invoice_no=$request->invno;
        $payment_transaction->reason=$request->reason;
        $payment_transaction->save();

        return redirect(url('admin/payment-refunds'));

    }
    public function show($id)
    {
        $transaction=PaymentTransaction::with('account','customer')->find($id);
        return view('vendor.voyager.payment_refund.read',compact('transaction'));        //
    }
    public function edit($id)
    {
        $account=Account::all();
        $customer=Customer::uscustomer()->get();
        $transaction=PaymentTransaction::with('account','customer')->find($id);
        $refund_types=RefundType::all();

        return view('vendor.voyager.payment_refund.edit',compact('transaction','customer','account','refund_types'));
        //
    }
    public function update(Request $request, $id)
    {


        $transaction=PaymentTransaction::find($id);
        if ($request->img) {
            $transaction->proof = $request->img;
        }
        $transaction->amount=$request->amount;
        $transaction->reference_id=$request->cname;
        $transaction->reference_number=$request->refrense_no;
        $transaction->account_id=$request->accountname;
        $time=date('H:i:s');
        $date=$request->date;
        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $transaction->date=$combinedDT;
        $transaction->refund_type=$request->refundtype;
        $transaction->invoice_no=$request->invno;
        $transaction->reason=$request->reason;

        $transaction->save();
        return redirect(url('admin/payment-refunds'));
    }
    //
}
