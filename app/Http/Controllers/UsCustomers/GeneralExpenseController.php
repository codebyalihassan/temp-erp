<?php

namespace App\Http\Controllers\UsCustomers;

use App\Models\GeneralExpense;
use App\Models\GeneralExpenseDetail;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\ExpenseHead;
use App\Traits\pettycashledger;
use Composer\DependencyResolver\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class GeneralExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    use pettycashledger;
    public function formclosebysystem()
    {
        $expense=GeneralExpense::where('status','=',0)->where('type','expense')->with('expense_detail')->first();

        if ($expense == NULL)
        {

//            return redirect('admin/branch-factory-exps');
        }
        elseif ((date('d-m-y',strtotime($expense->created_at))) != date('d-m-y'))
        {

            if (count($expense->expense_detail) == 0) {
//                dd('del');
                GeneralExpensephp::where('status','=',0)->where('type','expense')->with('expense_detail')->delete();
            }else
            {
//                dd('ok');
                $expense->status= 4;
                $expense->remarks = 'Auto close by System';
                $expense->save();
            }
//            return redirect('admin/branch-factory-exps');
        }


    }


    public function index()
    {
      //  $this->formclosebysystem();
        $lfes_id = GeneralExpense::max('id');
        $lfes = GeneralExpense::where('status', '!=', 0)->where('type', 'expense')->orderBy('id', 'desc')->get();
        $lfe = GeneralExpense::max('id');
        foreach ($lfes as $data)
            {
                $in = $this->total_lfexpence($data->id);
                $data->expence = $in[0]->total_in;



            }


            return view('vendor.voyager.general_expense.browse',compact('lfes'));

    }
    public function total_lfexpence($id)
    {

        $in= DB::table('general_expense_details')
            ->select('general_expense_id', DB::raw('SUM(amount) as total_in'))
            ->groupBy('general_expense_id')->orderby('general_expense_id','desc')
            ->where('general_expense_id','=',$id)
            ->get() ;

        return $in;

    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

            $balance=$this->libertycashinhand();
//            dd($balance);
        $expense_heads = ExpenseHead::all();

            $expense = GeneralExpense::where('status','=',0)->where('type','expense')->first();
            if(!$expense)
            {
                $expense = new GeneralExpense();
                $expense->type = 'expense';
                $expense->save();


                $payment_transaction=new PaymentTransaction();
                $payment_transaction->proof="as";
                $payment_transaction->xid=null;
                $payment_transaction->transaction_type="payment_out";
                $payment_transaction->amount=0;
                $payment_transaction->reference_id=$expense->id;
                $payment_transaction->reference_type="general";
                $payment_transaction->date=date('Y-m-d H:i:s');

                $payment_transaction->reference_number=null;
                $payment_transaction->account_id=null;
                $payment_transaction->status=0;
                $payment_transaction->save();
            }



            //$lfe_id = LibertyFactoryExp::max('id');
            $general_detail=GeneralExpenseDetail::where('general_expense_id','=',$expense->id)->get();
            $in= DB::table('general_expense_details')
                ->select('general_expense_id', DB::raw('SUM(amount) as total_in'))
                ->groupBy('general_expense_id')->orderby('general_expense_id','desc')
                ->where('general_expense_id',$expense->id)
                ->get();
            if ($in){
                $balance=(int) $balance - (int)@$in[0]->total_in;
            }
            $ids = [];


//        dd($in);
            $exp_id = $expense->id;
        $detailid = GeneralExpenseDetail::max('id');
$detailid=$detailid+1;
        return view('vendor.voyager.general_expense.create',compact('exp_id','general_detail','in','expense_heads','balance','detailid'));


        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $lfe_narration =$request->lfe_narration;
        $file=$request->file('images');
//        dd($request);
        foreach ($lfe_narration  as $key => $data)
        {


            if (!empty($file[$key])) {
                $name = time() . $file[$key]->getClientOriginalName();
                $file[$key]->move('images', $name);
            } else {
                $name = 'no_image.jpg';
            }

            $requisition = 'requisition_id'.$key;

            $expense_name=ExpenseHead::where('account',$request->account)->first();
            $expense = new GeneralExpenseDetail();
            $expense->general_expense_id = $request->liberty_factory_exp_id;
            $expense->narration = $request->lfe_narration[$key];
            $expense->amount = $request->lfe_amount[$key];
            $expense->date = $request->date[$key];
            $expense->expense_name=$expense_name->expense_name;
                $expense->expense_id=$request->account;
            $expense->image=$name;
            // dd($lfe,$request->all());
            $expense->save();

            //dd($bfe);
        }


        return back()->with(['message' => "Added Successfully", 'alert-type' => 'success']);
        dd($request);
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {

        $lfes=GeneralExpense::with('expense_detail')->find($id);
        $in= DB::table('general_expense_details')
            ->select('general_expense_id', DB::raw('SUM(amount) as total_in'))
            ->groupBy('general_expense_id')->orderby('general_expense_id','desc')
            ->where('general_expense_id',$id)
            ->get();
        // dd($in);
        return view('vendor.voyager.general_expense.read',compact('lfes','in'));
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function edit($id)
    {
        $detailid = GeneralExpenseDetail::max('id');
        $detailid=$detailid+1;
        $lfes=GeneralExpense::find($id);
            $expense_heads = ExpenseHead::all();
        $in= DB::table('general_expense_details')
            ->select('general_expense_id', DB::raw('SUM(amount) as total_in'))
            ->groupBy('general_expense_id')->orderby('general_expense_id','desc')
            ->where('general_expense_id',$id)
            ->get();
        $daywise=GeneralExpenseDetail::where('general_expense_id',$id)->get();


            return view('vendor.voyager.general_expense.edit', compact('lfes', 'in','daywise','expense_heads','detailid'));

    }
        function array_remove_null($item)
        {
            if (!is_array($item)) {
                return $item;
            }

            return collect($item)
                ->reject(function ($item) {
                    return is_null($item);
                })
                ->flatMap(function ($item, $key) {

                    return is_numeric($key)
                        ? [$this->array_remove_null($item)]
                        : [$key => $this->array_remove_null($item)];
                })
                ->toArray();
        }        //

    public function editclose_form(Request $request,$id){


        $lfe=GeneralExpense::find($id);
        $lfe->status= 2;
        $lfe->remarks = $request['remarks'];
        $lfe->save();

        $amount=GeneralExpenseDetail::where('general_expense_id',$id)->sum('amount');

        $transaction=PaymentTransaction::where('reference_id',$id)->first();
        $transaction->date=date('Y-m-d H:i:s');
        $transaction->amount=$amount;
        $transaction->status=1;
        $transaction->save();


        return redirect('admin/general-expenses');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
//dd($request->all());
        $id=$request->exp_id;
        $data=GeneralExpenseDetail::find($id);

        $payment_transaction=PaymentTransaction::where('reference_id',$data->general_expense_id)->where('reference_type','general')->first();
        $expense_name=ExpenseHead::where('account',$request->account)->first();

        if ($request->hasFile('image'))
        {
            $file = $request->file('image');
            $timestamp = str_replace([' ', ':'], '-', Carbon::now()->toDateTimeString());
            $name = $timestamp. '-' .$file->getClientOriginalName();
            $data->image = $name;
            $file->move(public_path().'/images/', $name);
        }else{
            $name='no_image.jpg';
        }



        $data->narration = $request['lfe_narration'];
        $data->amount = $request['lfe_amount'];
        $data->expense_name=$expense_name->expense_name;
        $data->expense_id=$request->account;
//        dd($data);
        $data->save();
        $expense = GeneralExpenseDetail::where('general_expense_id', $data->general_expense_id)->get();
        $payment_transaction->amount = $expense->sum('amount');
        $payment_transaction->save();
        return back()->with(['message' => "Updated Successfully", 'alert-type' => 'info']);

        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request,$id)
    {


        $id=$request->deleteid;
//          dd($request);

        $delete=GeneralExpenseDetail::where('id',$id)->first();
//        dd($delete);
        $payment_transaction=PaymentTransaction::where('reference_id',$delete->general_expense_id)->where('reference_type','general')->first();
//        dd($expense->sum('amount'),$payment_transaction);
        $check=GeneralExpenseDetail::where('id',$id)->get();

        if($check) {
            $count = GeneralExpenseDetail::where('general_expense_id', $delete->general_expense_id)->count();

            if($count <2)
            {
                // dd($count);


            }
            else
            {
                $delete->delete();
                $expense = GeneralExpenseDetail::where('general_expense_id', $delete->general_expense_id)->get();
//                dd($expense,$expense->sum('amount') );

                $payment_transaction->amount = $expense->sum('amount');
                $payment_transaction->save();
            }


        }





        //$delete=LfDaywiseExp::where('liberty_factory_exp_id','=',$check->liberty_factory_exp_id);




        // $delete->delete();
        return back()->with(['message' => "Deleted Successfully", 'alert-type' => 'error']);
        //
    }
    public function export_csv()
    {
        dd('as');
    }

}
