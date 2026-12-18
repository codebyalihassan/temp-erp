<?php

namespace App\Http\Controllers;

use App\ExhibitionDetail;
use App\Log;
use App\Models\Invoice;
use App\Models\OrderPrint247;
use App\Models\User;
use Illuminate\Http\Request;

class LeadReportController extends Controller
{
    public function index(){

//        $data=OrderPrint247::with('detail')->where('email','!=',null)->orwhere('phone','!=',null)->orderby('id','desc')->get();foreach ($data as $dt) {
//    $exhibition = new ExhibitionDetail();
//    $exhibition->p_id = 37;
//
//    $exhibition->phone_number = $dt->phone;
//
//    $exhibition->f_name = "Website";
//    $exhibition->l_name = "Lead";
//    $exhibition->name = "Website Lead";
//    $exhibition->email = $dt->email;
//    $exhibition->save();
//
//
//    $log = new Log();
//    $log->user_id = 1;
//    $log->value = "https://erp.print247.us/admin/order-print247/$dt->id";
//    $log->type = "Exhibition Visitor";
//    $log->status = "Visitor Created";
//    $log->ref_id = $exhibition->id;
//    $log->save();
//}
//dd('as');

        $salerep=User::whereHas('roles',function ($q){$q->where('name','active_agents');})->get();
//        $from_date=date('Y-m-d', strtotime(date('Y-m-d') . ' -365 days'));
//        $to_date=date('Y-m-d');
        $leads = ExhibitionDetail::where('status','!=',10)->get();
        return view('vendor.voyager.leads_report.index',compact('salerep','leads'));
    }
    public function filter($salerep,$type){

        $leads = ExhibitionDetail::query();
        if($type=="all"){
            $leads=$leads->where('status','!=',10);
        }elseif ($type=="pending"){
            $leads=$leads->where('status',1);
        }elseif ($type=="processing"){
            $leads=$leads->where('status',2);
        }elseif ($type=="complete"){
            $leads=$leads->where('status',6);
        }elseif ($type=="close"){
            $leads=$leads->where('status',3);
        }elseif ($type == "followup") {
            $leads=$leads->whereNotIn('status',[10,6]);

        }


            if($salerep=="all"){

        }else{
            $leads=$leads->where('assign_id',$salerep);
        }

        $leads = $leads->get();
        if ($leads) {
            if ($type == "followup") {

                foreach ($leads as $dt) {
                    $dt->comment = $dt->logs->value;
                }

                $leadsnew = $leads->filter(function ($lead) {
                    return stristr($lead->comment, 'Assign') !== false;
                });
                $leadsnew2 = $leads->filter(function ($lead) {
                    return stristr($lead->comment, 'Created') !== false;
                });

                $leads = $leadsnew->concat($leadsnew2);

            }
        }
        else{
            $leads=[];
        }
//        dd('as');

        return view('vendor.voyager.leads_report.tableajax',compact('leads'));


    }

    //
}
