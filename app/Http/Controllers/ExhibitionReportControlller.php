<?php

namespace App\Http\Controllers;

use App\ExhibitionDetail;
use App\Http\Controllers\Controller;
use App\Log;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExhibitionReportControlller extends Controller
{
    public function index()
    {
        $salerep=User::whereHas('roles', function ($q) {
            $q->where('name','active_agents');
        })->get();

        $reassign=ExhibitionDetail::with('status_name')->where('status',3)->orderBy("id", "desc")->get();

        $hold=ExhibitionDetail::with('status_name')->where('status',2)->orderBy("id", "desc")->get();


        $totallead=ExhibitionDetail::where('status',3)->count();

        return view('vendor.voyager.exhibition-reports.browse',compact('hold','salerep','reassign','totallead'));
    }
    public function table1(Request $request)
    {

        $salerep=User::whereHas('roles', function ($q) {
            $q->where('name','active_agents');
        })->get();
        $id=$request->id;
//        dd($id);
        if($id=="main"){
            $hold=ExhibitionDetail::with('status_name')->where('status',2)->where('email','!=',null)->where('phone_number','!=',null)->orderBy("id", "desc")->get();
            $reassign=ExhibitionDetail::with('status_name')->where('status',3)
                ->whereNotNull('email') // Ensure email is not null
            ->where('email', '!=', '') // Ensure email is not empty
            ->whereNotNull('phone_number') // Ensure phone number is not null
                ->orderBy("id", "desc")->get();
            return view('vendor.voyager.exhibition-reports.t1',compact('hold','reassign','salerep'));

        }else{
            $reassign=ExhibitionDetail::with('status_name')->where('assign_id',$id)->where('status',3)
                ->whereNotNull('email') // Ensure email is not null
                ->where('email', '!=', '') // Ensure email is not empty
                ->whereNotNull('phone_number')
                ->orderBy("id", "desc")->get();
            $hold=ExhibitionDetail::with('status_name')->where('assign_id',$id)
                ->where('status',2)->where('email','!=',null)->where('phone_number','!=',null)
                ->orderBy("id", "desc")->get();

            return view('vendor.voyager.exhibition-reports.t1',compact('reassign','hold','salerep'));

        }
    }
    public function change_status(Request $request){


        if($request->delete=="delete") {
//            dd($request->all());
            $exhibition = ExhibitionDetail::find($request->id);
            $exhibition->status = 10;
            $exhibition->save();

            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();
            $id = $request->userid;
            if ($request->url == "https://erp.print247.us/admin/t1?id=main") {
                $hold = ExhibitionDetail::with('status_name')->where('status', 2)->orderBy("id", "desc")->get();
                $reassign = ExhibitionDetail::with('status_name')->where('status', 3)->orderBy("id", "desc")->get();

                return view('vendor.voyager.exhibition-reports.t1', compact('hold', 'reassign', 'salerep'));

            } else {
                $reassign = ExhibitionDetail::with('status_name')->where('assign_id', $id)->where('status', 3)->orderBy("id", "desc")->get();
//                dd($reassign);
                $hold = ExhibitionDetail::with('status_name')->where('assign_id', $id)->where('status', 2)->orderBy("id", "desc")->get();
                return view('vendor.voyager.exhibition-reports.t1', compact('reassign', 'hold', 'salerep'));

            }
        }else{
            $exhibition = ExhibitionDetail::find($request->id);
            $exhibition->status = 1;
            $exhibition->assign_id = $request->userid;
            $exhibition->save();
            $user = User::find($request->userid);

            $log = new Log();
            $log->user_id = Auth::user()->id;
            $log->value = "Assign to " . $user->name;
            $log->type = "Exhibition Visitor";
            $log->status = "Assign";
            $log->assign_id = $request->userid;
            $log->ref_id = $request->id;
            $log->save();
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();
            $id = $request->userid;
            if ($request->url == "https://erp.print247.us/admin/t1?id=main") {
                $hold = ExhibitionDetail::with('status_name')->where('status', 2)->orderBy("id", "desc")->get();
                $reassign = ExhibitionDetail::with('status_name')->where('status', 3)->orderBy("id", "desc")->get();

                return view('vendor.voyager.exhibition-reports.t1', compact('hold', 'reassign', 'salerep'));

            } else {
                $parts = parse_url($request->url);
                parse_str($parts['query'], $query);
                $id = isset($query['id']) ? $query['id'] : null;

                $reassign = ExhibitionDetail::with('status_name')->where('assign_id', $id)->where('status', 3)->orderBy("id", "desc")->get();
                $hold = ExhibitionDetail::with('status_name')->where('assign_id', $id)->where('status', 2)->orderBy("id", "desc")->get();
                return view('vendor.voyager.exhibition-reports.t1', compact('reassign', 'hold', 'salerep'));

            }
        }


    }

    //
}
