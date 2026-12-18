<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\Models\Audit;
use App\Models\UsCustomerOrder;
use App\OrderStatusLog;
use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    public function index()
    {
        $order = UsCustomerOrder::where('type', 5)->orderBy('id', 'desc')->get();
        $all=array();
        foreach ($order as $key=>$dt){
            $all[$key]=$dt->new_status2;
        }
        $order = UsCustomerOrder::where('type', 5)->where('gateout_clear',0)->where('qc_approve',1)->where('created_at','>',"2024-01-01 00:00:00")->orderBy('id', 'desc')->get();




        return view('vendor.voyager.order-status.browse', compact('order'));


    }

    public function show(Request $request,$id)
    {
        if(!empty($request->status)){
            $logs=new OrderStatusLog();
            $logs->order_id=$id;
            $logs->status=$request->status;
            $logs->user_id=auth()->user()->id;
            $logs->save();
            UsCustomerOrder::where("id",$id)->update(["production_status"=>$request->status]);
            $order = UsCustomerOrder::where('type', 5)->where('gateout_clear',0)->where('qc_approve',1)->where('created_at','>',"2024-01-01 00:00:00")->orderBy('id', 'desc')->get();
            return view('vendor.voyager.order-status.tablebody', compact('order'))->render();
        }
    }
}
