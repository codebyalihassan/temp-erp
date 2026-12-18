<?php

namespace App\Http\Controllers;

use App\LfDaywiseExp;
use App\Models\ExpenseHead;
use App\Models\GeneralExpense;
use App\Models\GeneralExpenseDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchGeneralExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (Auth::user()->hasRole('admin') || Auth::user()->hasRole('accountant')) {

            $ExpenseHead= ExpenseHead::where('status','enable')->get();


            return view('vendor.voyager.general_expense.search_expense',compact('ExpenseHead'));
        }
        else{
            return view('vendor.voyager.errors.error');
        }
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
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
if($request->expense_head_id==-1){

    $daywise_exp=GeneralExpenseDetail::groupBy('expense_id','expense_name')->selectRaw('sum(amount) as amount,expense_name,expense_id')->get();
//    dd($daywise_exp);



    $ExpenseHead= ExpenseHead::where('status','enable')->get();
    $expense_head_id=-1;
}else{

    $expense_head_id=$request->expense_head_id;
    $daywise_exp=GeneralExpenseDetail::where('expense_id',$expense_head_id)->orderBy('created_at')->get();

    $ExpenseHead= ExpenseHead::where('status','enable')->get();
}
//dd($expense_head_id);
        return view('vendor.voyager.general_expense.search_expense',compact('ExpenseHead','daywise_exp','expense_head_id'));
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
