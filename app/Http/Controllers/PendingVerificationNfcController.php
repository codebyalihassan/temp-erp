<?php

namespace App\Http\Controllers;


use App\PendingVerificationNfc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use function React\Promise\reduce;


class PendingVerificationNfcController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $all = PendingVerificationNfc::whereHas("usCustomerOrder",function ($q){
            $q->where('new_status','3');
        })->get();
        $groupBy = $all->groupBy('status');
        $statuses = ['Pending','Verified'];
        $data = [];
        foreach ($statuses as $status) {
            if($groupBy->has($status)){
                $data[$status] = $groupBy[$status];
            }else{
                $data[$status] = collect([]);
            }
        }
        $data['All'] = $all;
        return view('vendor.voyager.pending-verification-nfcs.browse',compact('data','statuses'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return redirect(url("admin/pending_verification_nfcs"));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $id = $request->id;
        $status = $request->status;
        $record = PendingVerificationNfc::find($id);
        if($record){
            $record->status = $status;
            $record->verify_by = Auth::user()->id;
            $record->save();
            return response()->json(['status'=>'success','message'=>'Record updated successfully.']);
        }else{
            return response()->json(['status'=>'error','message'=>'Record not found.']);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        return redirect(url("admin/pending_verification_nfcs"));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        return redirect(url("admin/pending_verification_nfcs"));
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
        return redirect(url("admin/pending_verification_nfcs"));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        return redirect(url("admin/pending_verification_nfcs"));
    }
}
