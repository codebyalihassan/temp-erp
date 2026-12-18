<?php


namespace App\Traits;


use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;

trait pettycashledger
{


    public function libertycashinhand($account_id = null)
    {
        if ($account_id) {

            // dd($account_id);

            //  $account_id=1;
            $temp = 0;
            $payment_transactions_before_in = PaymentTransaction::
            where('reference_type', 'customer')->where('transaction_type', 'payment_in')->where('account_id', $account_id)->sum('amount');

            $payment_transactions_before_out = PaymentTransaction::where('transaction_type', '=', 'payment_out')
//            ->wherehas('general_expense.expense_detail, function($query) use ($account_id){
//                $query->where('account_id',$account_id);
//            })
                ->whereHas('general_expense.expense_detail', function ($query) use ($account_id) {
                    $query->where('account_id', $account_id);
                })
                ->where('status', 1)
                ->sum('amount');

            $payment_transactions_before_refund_out = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_type', 'refund')->where('status', 1)->where('account_id', $account_id)
                ->sum('amount');


//        $payment_transactions_in = PaymentTransaction::where('transaction_type','=','payment_in')->where('account_id',$account_id)->with('customer')
//          ->get();
//
//        $payment_transactions_out = PaymentTransaction::where('transaction_type','=','payment_out')->with(['customer','general_expense.expense_detail'=>function($query) use ($account_id){
//           $query->where('account_id',$account_id);
//        }])->where('status',1)
//        ->get();
            //   dd($payment_transactions_out);

            $brought_forward = $payment_transactions_before_in - $payment_transactions_before_out - $payment_transactions_before_refund_out;

//       dd($brought_forward,$payment_transactions_before_in,$payment_transactions_before_out,$payment_transactions_before_refund_out,$account_id);

//        $result =$payment_transactions_in->merge($payment_transactions_out);
//
//        $result = json_decode($result,true);

            $temp = $temp + $brought_forward;
            // dd($temp);


            return $temp;
        } else {
            $temp = 0;
            $payment_transactions_before_in = PaymentTransaction::
            where('reference_type', 'customer')->where('transaction_type', 'payment_in')->sum('amount');

            $payment_transactions_before_out = PaymentTransaction::where('transaction_type', '=', 'payment_out')->where('status', 1)
                ->sum('amount');

            $payment_transactions_before_refund_out = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_type', 'refund')->where('status', 1)
                ->sum('amount');


            $payment_transactions_in = PaymentTransaction::where('transaction_type', '=', 'payment_in')->with('customer')
                ->get();

            $payment_transactions_out = PaymentTransaction::where('transaction_type', '=', 'payment_out')->with('customer', 'general_expense')->where('status', 1)
                ->get();

            $brought_forward = $payment_transactions_before_in - $payment_transactions_before_out - $payment_transactions_before_refund_out;

//        dd($brought_forward,$payment_transactions_before_in,$payment_transactions_before_out,$payment_transactions_before_refund_out);

            $result = $payment_transactions_in->concat($payment_transactions_out);

            $result = json_decode($result, true);

            $temp = $temp + $brought_forward;


            return $temp;
        }
    }


}
