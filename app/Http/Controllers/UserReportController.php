<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\Models\Audit;
use App\Models\User;
use Illuminate\Http\Request;

class UserReportController extends Controller
{
    public function index(){
//        dd('a');
$filter="all";
        $from_date=date('Y-m-d');
        $to_date=date('Y-m-d');
        $users=User::all();
        foreach ($users as $user){
            $user->total_query=Audit::wherein('auditable_type',['App\Models\UsCustomerOrderLastest','App\Models\App\Models\UsCustomerOrderDetails'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $user->total_pdf=Audit::where('auditable_type','App\Pdf')->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $user->total_estimate=Audit::wherein('auditable_type',['App\Models\UsEstimateInvoice','App\Models\UsEstimateInvoiceDetails'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $user->total_invoice=Audit::wherein('auditable_type',['App\Models\Invoice'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
        }
//        dd($users);

//        $users=$this->detail($users,$from_date,$to_date);
//dd($filter);


        return view('vendor.voyager.user_report.browse',compact('users','from_date','to_date','filter'));


    }
    public function store(Request $request)
    {
//        dd($request->all());
        $from_date = $request->from_date;
        $to_date = $request->end_date;
        $filter = $request->filter;
//        dd($from_date,$to_date);
        $users=User::all();

        if($filter=="all"){
            foreach ($users as $user){
                $user->total_query=Audit::wherein('auditable_type',['App\Models\UsCustomerOrderLastest','App\Models\App\Models\UsCustomerOrderDetails'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
                $user->total_pdf=Audit::where('auditable_type','App\Pdf')->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
                $user->total_estimate=Audit::wherein('auditable_type',['App\Models\UsEstimateInvoice','App\Models\UsEstimateInvoiceDetails'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
                $user->total_invoice=Audit::wherein('auditable_type',['App\Models\Invoice'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            }
            $data=[];

        }else{
            $data=User::find($filter);
            $user=User::find($filter);
//            dd($user->id);
            $data->total_query_cnt=Audit::wherein('auditable_type',['App\Models\UsCustomerOrderLastest'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $data->total_pdf_cnt=Audit::where('auditable_type','App\Pdf')->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $data->total_estimate_cnt=Audit::wherein('auditable_type',['App\Models\UsEstimateInvoice'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $data->total_invoice_cnt=Audit::wherein('auditable_type',['App\Models\Invoice'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $data->total_query=Audit::wherein('auditable_type',['App\Models\UsCustomerOrderLastest'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->get();
            $data->total_pdf=Audit::where('auditable_type','App\Pdf')->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->get();
            $data->total_estimate=Audit::wherein('auditable_type',['App\Models\UsEstimateInvoice'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->get();
            $data->total_invoice=Audit::wherein('auditable_type',['App\Models\Invoice'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->get();
        }



//        dd($data);


        return view('vendor.voyager.user_report.browse',compact('users','from_date','to_date','filter','data'));
    }

    public function detail($users,$from_date,$to_date){
    $users=$this->remove_dublicate($users);
    foreach ($users as $user){
        $user->total_query=Audit::wherein('auditable_type',['App\Models\UsCustomerOrderLastest','App\Models\App\Models\UsCustomerOrderDetails'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
        $user->total_pdf=Audit::where('auditable_type','App\Pdf')->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
        $user->total_estimate=Audit::wherein('auditable_type',['App\Models\UsEstimateInvoice','App\Models\UsEstimateInvoiceDetails'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
        $user->total_invoice=Audit::wherein('auditable_type',['App\Models\Invoice'])->where('user_id',$user->id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
    }
//    dd($users);
//    dd($users);
    return $users;

    }
    public function remove_dublicate($users){
        $uniqueRecords = [];

        foreach ($users as $record) {
            $userId = $record["user_id"];
            if (!array_key_exists($userId, $uniqueRecords)) {
                $uniqueRecords[$userId] = $record;
            }
        }

// Now, $uniqueRecords contains only unique records based on "user_id"
        $uniqueData = array_values($uniqueRecords);
        return $uniqueData;
    }
    //
}
