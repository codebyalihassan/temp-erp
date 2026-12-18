<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\PaymentTransaction;
use App\Models\UsCustomer;
use App\Models\UsCustomerInvoice;
use App\Models\UsCustomerOrderImg;
use Illuminate\Http\Request;

class PaymentTransactionController extends Controller
{
    public function index(){

        $detail=PaymentTransaction::with('account','customer')->where('transaction_type','payment_in')
            ->where('reference_type','customer')->orderBy('date', 'desc')->get();
        return view('vendor.voyager.payment_transaction.browse',compact('detail'));


    }
    public function create()
    {
        $max=PaymentTransaction::max('xid');
//        dd($max);
        $account=Account::all();
        $customers=Customer::uscustomer()->with('open_invoices')->get();
/*        dd(@$customer[2]->open_invoices);*/
        foreach ($customers as $customer) {
            if (!empty($customer->open_invoices)) {
//                dd('as');
                foreach ($customer->open_invoices as $cust) {

                    $id = $cust->id;
                    $receive_amount = Customer::where('type', 'usa')->with(['open_close_payments' => function ($q) use ($id) {
                        $q->where('invoice_no', $id);
                    }])->find($cust->customer_id);
                    $receive_amount = $receive_amount->open_close_payments->sum('amount');
                    $cust->totalasamount = $receive_amount;
//                    dd($cust);

                }
            }
        }
$customer=$customers;

        return view('vendor.voyager.payment_transaction.create',compact('account','customer','max'));
    }
    public function store(Request $request)
    {
//dd($request->all());
//        if($request->ajax()){
//          $currency_id=  $request->currency_id;
//          $accounts=Account::where('currency_id',$currency_id)->get();
//          return $accounts->toJson();
//        }

        if ($request->img) {
            $img = $request->img;
        } else {
            $img = 'no_image.jpg';
        }
//dd($request);
        $max=PaymentTransaction::max('xid');

        $payment_transaction=new PaymentTransaction();
        $payment_transaction->proof=$img;
        $payment_transaction->xid=$max+1;
        $payment_transaction->transaction_type="payment_in";
        $payment_transaction->amount=$request->amount;
        $payment_transaction->reference_id=$request->cname;
        $payment_transaction->reference_type="customer";

        $payment_transaction->reference_number=$request->refrense_no;
        $payment_transaction->account_id=$request->accountname;
        $payment_transaction->invoice_no=$request->invoice_no;
        $time=date('H:i:s');

        $date=$request->date;

        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $payment_transaction->date=$combinedDT;
        $payment_transaction->save();

        return redirect(url('admin/payment-transactions'));

    }
    public function show($id)
    {
        $transaction=PaymentTransaction::with('account','customer')->find($id);
        return view('vendor.voyager.payment_transaction.read',compact('transaction'));        //
    }
    public function edit($id)
    {
        $account=Account::all();
        $customer=Customer::uscustomer()->get();
        $transaction=PaymentTransaction::with('account','customer')->find($id);
        $invoice_filter =UsCustomerInvoice::with('invoice_detail')->where('customer_id',$transaction->reference_id)->where('inv_type','invoice')->get();
//dd($invoice_filter,$transaction->reference_id);
        foreach ($invoice_filter as $del) {

//         dd($del->quot_ref);
            foreach ($del->invoice_detail as $key => $detail) {
                if ($key < 2) {
                    $del->heading=$detail->heading;
                }
            }

        }


        return view('vendor.voyager.payment_transaction.edit',compact('transaction','customer','account','invoice_filter'));
        //
    }
    public function update(Request $request, $id)
    {

        $transaction=PaymentTransaction::find($id);
        if ($request->img) {
            $transaction->proof = $request->img;
        }
//        dd($request->inv_no);
        $transaction->amount=$request->amount;
        $transaction->reference_id=$request->cname;
        $transaction->reference_number=$request->refrense_no;
        $transaction->account_id=$request->accountname;
        $transaction->invoice_no=$request->inv_no;

        $time=date('H:i:s');
        $date=$request->date;
        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $transaction->date=$combinedDT;
//        dd($transaction);
        $transaction->save();
        return redirect(url('admin/payment-transactions/'));
    }

    public function destroy($id)
    {
        //
        //  dd('ok');
        PaymentTransaction::find($id)->delete();


        return redirect('admin/payment-transactions')->with(['message'=>'Successfully Deleted','alert-type'=>'info']);

    }


    //
}
