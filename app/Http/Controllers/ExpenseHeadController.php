<?php

namespace App\Http\Controllers;

use App\Models\ExpenseHead;
use App\Models\UsCustomerInvoice;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ExpenseHeadController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $expense_head = ExpenseHead::all();
//        dd($users);
        return view('vendor.voyager.expense-heads.browse', compact('expense_head'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

        $expense_head = ExpenseHead::orderby('account', 'desc')->first();
        return view('vendor.voyager.expense-heads.create', compact('expense_head'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // dd($request->all());

        $expense = ExpenseHead::where('account', $request->account)->first();

        if (!empty($expense) || $request->account > 5999 || $request->account < 5001) {
            $string = 'Invalid Account Number  ' . $request->account;

            return redirect('admin/expense-heads')->with(['message' => $string, 'alert-type' => 'error']);
        } else {

            $data = new ExpenseHead();
            $data->expense_name = $request->expesne_name;

            $data->account = $request->account;

            //dd($data);
            $data->save();
            return redirect('admin/expense-heads')->with(['message' => 'Expesne Added Successfuly', 'alert-type' => 'success']);
        }


    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $expense_head = ExpenseHead::find($id);
//        dd($customer);
        return view('vendor.voyager.expense-heads.read', compact('expense_head'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $expense_head = ExpenseHead::find($id);

        return view('vendor.voyager.expense-heads.edit', compact('expense_head'));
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
        //dd($request->all());
        $expense_head = ExpenseHead::find($id);


        if ($request->account == $expense_head->account) {
            $data = array(
                'expense_name' => $request->expense_name,
                'account' => $request->account,

            );
//        dd($data);
            ExpenseHead::where('id', $id)->update($data);
//            return redirect('admin/expense-heads')->with('info','Expesne Updateds Successfuly');
            return redirect('admin/expense-heads')->with(['message' => 'Expesne Updated Successfuly', 'alert-type' => 'info']);

        }

        $expense = ExpenseHead::where('account', $request->account)->first();

        if (!empty($expense) || $request->account > 5999 || $request->account < 5001) {

            $string = 'Invalid Account Number  ' . $request->account;

            return redirect('admin/expense-heads')->with(['message' => $string, 'alert-type' => 'error']);


        } else {
            $data = array(
                'expense_name' => $request->expense_name,
                'account' => $request->account,

            );
//        dd($data);
            ExpenseHead::where('id', $id)->update($data);
            return redirect('admin/expense-heads')->with(['message' => 'Expesne Updated Successfuly', 'alert-type' => 'info']);

        }


    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id)
    {
        $id = $request->deleteid;
        ExpenseHead::find($id)->delete();
        return redirect('admin/expense-heads')->with(['message' => 'Expense Head Deleted Successfully', 'alert-type' => 'error']);
    }

    public function export_csv()
    {
        $total = ExpenseHead::with('expense_detail')->get();

        return view('vendor.voyager.expense-heads.export', compact('total'));

        //
    }
}
