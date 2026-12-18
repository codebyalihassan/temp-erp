<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use Illuminate\Http\Request;

class QueryRepController extends Controller
{
    public function index(){
        $salerep=User::whereHas('roles',function ($q){$q->where('name','active_agents');})->get();
        $from_date=date('Y-m-d', strtotime(date('Y-m-d') . ' -30 days'));
        $to_date=date('Y-m-d');
        $query = UsCustomerOrderLastest::whereBetween('job_date', [$from_date, $to_date])->Wherein('status_order',[4,5,6])->get();
        return view('vendor.voyager.query_report.index',compact('salerep','from_date','to_date','query'));
    }
    public function filter($from_date,$to_date,$salerep,$type){

        $query = UsCustomerOrderLastest::whereBetween('job_date', [$from_date, $to_date]);
        if($type=="all"){
            $query=$query;
        }elseif ($type=="quote"){
            $query=$query->where('status_order',4);
        }elseif ($type=="estimate"){
            $query=$query->where('status_order',5);
        }elseif ($type=="cancel"){
            $query=$query->where('status_order',6);
        }

        if($salerep=="all"){

        }else{
            $query=$query->where('sale_representative_id',$salerep);
        }

        $query=$query->get();
        if($query){

        }else{
            $query=[];
        }
//        dd('as');

        return view('vendor.voyager.query_report.tableajax',compact('query'));


    }




    //
}
