<?php


namespace App\Traits;


use App\Models\Customer;
use App\Models\PaymentTransaction;
use App\Models\UsCustomerInvoice;

trait CustomerLedger
{

    // Methods
   function ledger($customers,$from,$to){
//       $g_customer_ledger = [];

       foreach($customers as $customer){
           $x=0;
           $y=0;
           $customer_id=$customer->id;

           $payment_transactions_before = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'customer')
               ->whereDate('date', '<', $from)->with('customer')->sum('amount');

           $customer_invoices_before = UsCustomerInvoice::where('inv_type', '=', 'invoice')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
               ->whereDate('date', '<', $from)->sum('total');

           $sale_return_before = UsCustomerInvoice::where('inv_type', '=', 'sale_return')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
               ->whereDate('date', '<', $from)->sum('total');

           $payment_refund_before = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'refund')->with('customer')
               ->whereDate('date', '<', $from)->sum('amount');

           $payment_transactions = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'customer')->with('customer', 'invoice')
               ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();

           $customer_invoices = UsCustomerInvoice::where('inv_type', '=', 'invoice')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
               ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();

           $sale_return = UsCustomerInvoice::where('inv_type', '=', 'sale_return')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
               ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();

           $payment_refund = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'refund')->with('customer')
               ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();
           $brought_forward = $customer_invoices_before + $payment_refund_before - $sale_return_before - $payment_transactions_before;
//            dd($brought_forward,$customer_invoices_before,$payment_refund_before,$sale_return_before,$payment_transactions_before);
//            dd($brought_forward,$payment_transactions,$customer_invoices,$sale_return,$payment_refund);


//        $result1 =$payment_transactions->merge($customer_invoices);
//        $result2 =$result1->merge($sale_return);
//        $result =$result2->merge($payment_refund);
           $result12 = $payment_transactions->concat($customer_invoices);
           $result12 = $result12->concat($sale_return);
           $result12 = $result12->concat($payment_refund);
//        dd($result,$result12);

           $result = json_decode($result12, true);
           $this->array_sort_by_column($result, 'date', SORT_ASC);

           $temp = 0;
           $temp = $temp + $brought_forward;
//        $monthly_expense = 0;
           $data = [];
           foreach ($result as $key => $results) {

               if (@$results['amount'] && $results['reference_type'] == 'customer' || @$results['amount'] == '0') {

                   $data[$key]['payment'] = $results['amount'];
                   $temp = $temp - $results['amount'];
                   $data[$key]['balance'] = $temp;
                   $data[$key]['voucher'] = $results['ref_xid'];
                   $data[$key]['created_at'] = $results['date'];
                   $data[$key]['customer_id'] = $results['reference_id'];
                   $data[$key]['reference_number'] = $results['reference_number'];
                   $data[$key]['customer_name'] = $results['customer']["company_name"];
                   $data[$key]['type'] = 'customer_payment';
                   $data[$key]['sr'] = ($key + 1);
                   $y = $y + $results['amount'];

                   if (!empty($results['invoice_no'])) {
                       $data[$key]['narration'] = 'Payment Against' . ' on Inv#' . $results['invoice']['inv_ref'] . '  on' . Date('d-M-Y', strtotime($results['date']));
                   } else {
                       $data[$key]['narration'] = 'Payment Against' . ' on Inv#[] on' . Date('d-M-Y', strtotime($results['date']));

                   }
               } elseif (@$results['total'] && $results['inv_type'] == "invoice" || @$results['total'] == '0') {

                   $data[$key]['inv_amount'] = $results['total'];
                   $temp = $temp + $results['total'];
                   $data[$key]['balance'] = $temp;
                   $data[$key]['voucher'] = 'INV#-' . $results['inv_ref'];
                   $data[$key]['created_at'] = $results['date'];
                   $data[$key]['customer_id'] = $results['customer_id'];
                   $data[$key]['customer_name'] = $results['customer']["company_name"];
                   $data[$key]['type'] = 'invoice';
                   $data[$key]['sr'] = ($key + 1);
                   $data[$key]['id']=$results['id'] ;


                   $data[$key]['narration'] = 'Invoice Sent' . ' on ' . Date('d-M-Y', strtotime($results['date']));
                   $x = $x + $results['total'];
               } elseif (@$results['total'] && $results['inv_type'] == "sale_return" || @$results['total'] == '0') {

                   $data[$key]['return_amount'] = $results['total'];
                   $temp = $temp - $results['total'];
                   $data[$key]['balance'] = $temp;
                   $data[$key]['voucher'] = 'SRT#' . $results['id'];
                   $data[$key]['created_at'] = $results['date'];
                   $data[$key]['customer_id'] = $results['customer_id'];
                   $data[$key]['customer_name'] = $results['customer']["company_name"];
                   $data[$key]['type'] = 'sale_return';
                   $data[$key]['sr'] = ($key + 1);

                   $data[$key]['narration'] = 'Sale Return' . ' on ' . Date('d-M-Y', strtotime($results['date']));
               } elseif (@$results['amount'] && $results['reference_type'] == 'refund' || @$results['amount'] == '0') {

                   $data[$key]['payment'] = $results['amount'];
                   $temp = $temp + $results['amount'];
                   $data[$key]['balance'] = $temp;
                   $data[$key]['voucher'] = $results['ref_xid'];
                   $data[$key]['created_at'] = $results['date'];
                   $data[$key]['customer_id'] = $results['reference_id'];
                   $data[$key]['customer_name'] = $results['customer']["company_name"];
                   $data[$key]['type'] = 'refund';
                   $data[$key]['sr'] = ($key + 1);

                   $data[$key]['narration'] = 'Payment Refund' . ' on ' . Date('d-M-Y', strtotime($results['date']));
               }
           }

//        $customers_ledger = $customers;


           $this->array_sort_by_column($data, 'sr', SORT_ASC);
           $customer_ledgers = $data;

           $group = array();

           foreach ($customer_ledgers as $value) {
               $group[$value['customer_id']][] = $value;
           }


           $g_customer_ledger[$customer_id] = $group;
           $customer2=Customer::find($customer_id);

           $g_customer_ledger[$customer_id]['name']=$customer2;
           $g_customer_ledger[$customer_id]['brought_forward']=$brought_forward;
           $g_customer_ledger[$customer_id]['temp']=$temp;
           $g_customer_ledger[$customer_id]['x']=$x;
           $g_customer_ledger[$customer_id]['y']=$y;


       }

return $g_customer_ledger;
   }
    function array_sort_by_column(&$result, $col, $dir  ) {
        $sort_col = array();
        foreach ($result as $key=> $row) {
            $sort_col[$key] = $row[$col];
        }

        array_multisort($sort_col, $dir, $result);
    }

}
