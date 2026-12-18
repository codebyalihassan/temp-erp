<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\GeneralExpense;
use App\Models\PaymentTransaction;
use App\Models\UsCustomerInvoice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\Http\Controllers\PettyCashLiberty\array_sort_by_column;

class BankLedgerController extends Controller
{
    public function general_expenses($id)
    {

        $in = DB::table('general_expense_details')
            ->select('general_expense_id', DB::raw('SUM(amount) as total_in'))
            ->groupBy('general_expense_id')->orderby('general_expense_id', 'desc')
            ->where('general_expense_id', '=', $id)
            ->get();

        return $in;

    }


    public function general_exp_reset()
    {
       $genral= GeneralExpense::where('status',2)->with('expense_detail')->get();


        $data=[];
       foreach ($genral as $ex)
       {
//           dd($ex->payment_transaction);
//           if($ex->payment_transaction->amount != $ex->expense_detail->sum('amount'))
//           {
//               dd($ex,$ex->payment_transaction->amount,$ex->expense_detail->sum('amount'));
//           }

             $ac=(int) $ex->payment_transaction->amount;
             $ac1=(int) $ex->expense_detail->sum('amount');

           $ex->payment_transaction->amount=$ex->expense_detail->sum('amount');


                if($ac != $ac1)
                {
                    $data[]=$ex;
                    $ex->payment_transaction->save();
//                    dd($ac,$ac1);
                }

       }


            dd($data);

            dd($genral[0]);

       $payment_transactions_out = PaymentTransaction::where('transaction_type','=','payment_out')
           ->whereNotIn('reference_id',$genral)
           ->where('reference_type',"general")
           ->with('customer','general_expense')->where('status',1)
           ->get();
       dd($payment_transactions_out);

    }

    public function index(Request $request){


//        $this->general_exp_reset();
//        $payment_transactions_before_in = PaymentTransaction::where('reference_type','customer')->where('transaction_type','payment_in')->sum('amount');
//
//        $payment_transactions_before_out = PaymentTransaction::where('reference_type','general')->where('transaction_type','=','payment_out')->where('status',1)->sum('amount');
//        dd($payment_transactions_before_in,$payment_transactions_before_out,$payment_transactions_before_in-$payment_transactions_before_out);


        $from=$request->from_date;
        $to=$request->to_date;

        if ($from == null){
            $from='2021-11-01';
            $to = Carbon::now();

        }
            $payment_transactions_before_in = PaymentTransaction::
                whereDate('date','<',$from)->where('reference_type','customer')->where('transaction_type','payment_in')->sum('amount');

            $payment_transactions_before_out = PaymentTransaction::where('transaction_type','=','payment_out')->where('status',1)
            ->whereDate('date','<',$from)->sum('amount');

            $payment_transactions_before_refund_out = PaymentTransaction::where('transaction_type','=','payment_in')->where('reference_type','refund')->where('status',1)
            ->whereDate('date','<',$from)->sum('amount');


            $payment_transactions_in = PaymentTransaction::where('transaction_type','=','payment_in')->with('customer','invoice')
                ->whereDate('date','>=',$from)->whereDate('date','<=',$to)->get();

            $payment_transactions_out = PaymentTransaction::where('transaction_type','=','payment_out')->with('customer','general_expense')->where('status',1)
                ->whereDate('date','>=',$from)->whereDate('date','<=',$to)->get();

            $brought_forward=$payment_transactions_before_in - $payment_transactions_before_out - $payment_transactions_before_refund_out;
            //dd($brought_forward,$payment_transactions_before_in,$payment_transactions_before_out);

        $result =$payment_transactions_in->concat($payment_transactions_out);

        $result = json_decode($result,true);
        $this->array_sort_by_column($result, 'date', SORT_ASC);

        $temp = 0;
        $temp = $temp + $brought_forward;
//        $monthly_expense = 0;
        $data=[];
        $sr=1;
        $index_key=0;
        $out_amount=0;
        $in_amount=0;
        $monthly_expense=0;
        foreach ($result as $key => $results)
        {
           // dd($result);
            if($results['reference_type']=='refund'){
                $data[$index_key]['out_amount']=$results['amount'];
                $temp=$temp - $results['amount'];
                $out_amount= $out_amount + $results['amount'];
                $data[$index_key]['balance']=$temp;
                $data[$index_key]['voucher']="XID-".sprintf('%04d',$results['xid']);
                $data[$index_key]['sr']=$sr;
                $data[$index_key]['date']=$results['date'];
//                $result[$index_key]['ref_type']=$results['reference_type'];


                if(Date('m-Y',strtotime($results['date'])) == Date('m-Y')){
                    $monthly_expense = $monthly_expense + $results['amount'];
                }


                $data[$index_key]['narration']='Payment refund'.' on '.Date('d-M-Y',strtotime($results['date']));
            }
            if($results['reference_type']=='customer'){
                $data[$index_key]['in_amount']=$results['amount'];
                $temp=$temp+$results['amount'];
                $data[$index_key]['balance']=$temp;
                $data[$index_key]['voucher']="XID-".sprintf('%04d',$results['xid']);
                $data[$index_key]['sr']=$sr;
                $in_amount= $in_amount+ $results['amount'];
                $data[$index_key]['date']=$results['date'];
//                $data[$index_key]['ref_type']=$results['reference_type'];

//                dd($results['invoice']);
                $data[$index_key]['narration']=$results['customer']['company_name']. '(inv # '.$results['invoice_no'].')'.' Payment Received'.' on '.Date('d-M-Y',strtotime($results['date']));
            }
            if($results['reference_type']=='general'){
                foreach($results['general_expense']['expense_detail'] as $detail){
//                    dd($detail);
                    $data[$index_key]['out_amount']=$detail['amount'];
                    $temp=$temp - $detail['amount'];
                    $data[$index_key]['balance']=$temp;
                    $data[$index_key]['voucher']="GE-".sprintf('%04d',$results['general_expense']['id'])."-".sprintf('%02d',$detail["id"]);
                    $data[$index_key]['sr']=$sr;
                    $data[$index_key]['date']=$results['date'];
                    $data[$index_key]['e_date']=$detail['date'];

                    $out_amount= $out_amount+ $detail['amount'];

                    if(Date('m-Y',strtotime($results['date'])) == Date('m-Y')){
                        $monthly_expense = $monthly_expense + $detail['amount'];
                    }
//                    $data[$index_key]['ref_type']=$results['reference_type'];

                    $data[$index_key]['narration1']=$detail["narration"];
                    $data[$index_key]['narration']=$detail["expense_name"].' on '.Date('d-M-Y',strtotime($detail['date']));
                    $sr++;
                    $index_key++;
                }

            }
            else{
               // $result[$index_key]['ref_type']=$results['reference_type'];

               //
                // $result[$index_key]['sr']=$sr;
                $sr++;
                $index_key++;
            }

        }

        $result=$data;
        $this->array_sort_by_column($result, 'sr', SORT_DESC);



        return view('vendor.voyager.bank_ledger.browse', compact('result','brought_forward', 'monthly_expense', 'temp', 'to', 'from', 'in_amount', 'out_amount'));
    }



    public function indexold(Request $request)
    {
$date=date('Y-m-d');
        $m = date('m', strtotime($date));
        $y = date('Y', strtotime($date));

            $sum = PaymentTransaction::where('transaction_type','=','payment_out')->where('reference_type','=','general')->where('status',1)->whereMonth('date',$m)
                ->whereYear('date',$y)
                ->sum('amount');
        $sum2 = PaymentTransaction::where('transaction_type','=','payment_in')->where('reference_type','=','refund')->whereMonth('date',$m)
            ->whereYear('date',$y)
            ->sum('amount');
        $monthly_expense =$sum+$sum2;
        $date_now = Carbon::now();
//
        if ($request->exists('to_date')) {
            $to_date = $request->to_date;
        } else {
            $to_date = $date_now->format('Y-m-d');
        }
        if ($request->exists('from_date')) {
            $from_date = $request->from_date;
        } else {
            $from_date = $date_now->subDays(30)->format('Y-m-d');
        }
//        dd($to_date,$from_date);

            $pt = PaymentTransaction::where('transaction_type','=','payment_in')->where('reference_type','=','customer')->whereDate('date', '>=', $from_date)
                ->whereDate('date', '<=', $to_date)
                ->get();
//        dd($pt);


        $pt2 =PaymentTransaction::where('transaction_type','=','payment_out')->where('reference_type','=','general')->whereDate('date', '>=', $from_date)->whereDate('date', '<=', $to_date)->get();
        $pt_refund =PaymentTransaction::where('transaction_type','=','payment_in')->where('reference_type','=','refund')->whereDate('date', '>=', $from_date)->whereDate('date', '<=', $to_date)->get();

//        dd($uci);



        $result =$pt->concat($pt2);
        $result =$result->concat($pt_refund);

        $result = json_decode($result,true);


        $temp = 0;
        $out_amount=0;
        $in_amount=0;
        $this->array_sort_by_column($result, 'date', SORT_ASC);

        foreach ($result as $key => $results)
        {

            if($results['reference_type']=='refund'){
                $result[$key]['out_amount']=$results['amount'];
                $temp=$temp -$results['amount'];
                $result[$key]['balance']=$temp;
                $result[$key]['voucher']="XID-".sprintf('%04d',$results['xid']);

                $out_amount=$out_amount+$results['amount'];
                $result[$key]['narration']='narration_payment_refund'.' on '.Date('d-M-Y',strtotime($results['date']));
            }
            if($results['reference_type']=='customer'){
                $result[$key]['in_amount']=$results['amount'];
                $temp=$temp+$results['amount'];
                $result[$key]['balance']=$temp;
                $result[$key]['voucher']="XID-".sprintf('%04d',$results['xid']);
                $in_amount=$in_amount+$results['amount'];
                $result[$key]['narration']='narration_payment_received'.' on '.Date('d-M-Y',strtotime($results['date']));
            }
            if($results['reference_type']=='general'){
                $result[$key]['out_amount']=$results['amount'];
                $temp=$temp -$results['amount'];
                $result[$key]['balance']=$temp;
                $result[$key]['voucher']="GE-".sprintf('%04d',$results['id']);
                $out_amount=$out_amount+$results['amount'];
                $result[$key]['narration']='narration_general_expense'.' on '.Date('d-M-Y',strtotime($results['date']));
            }
        }


        $result_filter=$result;

        return view('vendor.voyager.bank_ledger.browse', compact('result', 'monthly_expense', 'temp', 'to_date', 'from_date', 'result_filter', 'in_amount', 'out_amount'));
    }
    function array_sort_by_column(&$result, $col, $dir  ) {
        $sort_col = array();
        foreach ($result as $key=> $row) {
            $sort_col[$key] = $row[$col];
        }

        array_multisort($sort_col, $dir, $result);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
//    private function array_sort_by_column($result, string $string, int $SORT_ASC)
//    {
//    }
}



