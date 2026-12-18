<?php

namespace App\Http\Controllers;

use App\ExhibitionDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PendingLeadController extends Controller
{
    public function index()
    {
        $datas = ExhibitionDetail::whereIn('status', [4,5])->orderBy("id", "desc")->get()->groupBy(function ($datas) {
            $date = $datas->created_at;
            $date->modify('-12 hours');
            return Carbon::parse($date)->format('d');
        });
        if (Auth::user()->hasRole('sales')) {
            $datas = ExhibitionDetail::whereIn('status', [4,5])->where('assign_id', Auth::user()->id)->orderBy("id", "desc")->groupBy(function ($datas) {
                $date = $datas->created_at;
                $date->modify('-12 hours');
                return Carbon::parse($date)->format('d');
            });

        }

//        $datas1 = ExhibitionDetail::orderBy("id", "desc")->where(function ($query) {
//            $query->orwhereNull('f_name')
//                ->orwhereNull('company_address')
//                ->orwhereNull('mobile_no')
//                ->orwhereNull('email');
//        })->get()->groupBy(function ($datas) {
//            $date = $datas->created_at;
//            $date->modify('-12 hours');
//            return Carbon::parse($date)->format('d');
//        });
//        if (Auth::user()->hasRole('sales')) {
//            $datas1 = ExhibitionDetail::where('assign_id', Auth::user()->id)->where(function ($query) {
//                $query->orwhereNull('f_name')
//                    ->orwhereNull('company_address')
//                    ->orwhereNull('mobile_no')
//                    ->orwhereNull('email');
//            })->orderBy("id", "desc")->get()->groupBy(function ($datas) {
//                $date = $datas->created_at;
//                $date->modify('-12 hours');
//                return Carbon::parse($date)->format('d');
//            });
//
//        }

        foreach ($datas as $data) {
            foreach ($data as $key => $dt) {

                if ($dt)
                    if ($dt->assign_id) {
                        $user = User::find($dt->assign_id);
                        $dt->assign_name = $user->name;
                    } else {
                        $dt->assign_name = "NOT ASSIGN";
                    }

            }
        }
//        foreach ($datas1 as $data) {
//            foreach ($data as $key1 => $dt) {
//
//                if ($dt)
//                    if ($dt->assign_id) {
//                        $user = User::find($dt->assign_id);
//                        $dt->assign_name = $user->name;
//                    } else {
//                        $dt->assign_name = "NOT ASSIGN";
//                    }
//
//            }
//        }
//        dd($datas1,$datas);


        return view('vendor.voyager.pending_lead.browse', compact('datas'));
    }

    public function change_status(Request $request)
    {
        $id=$request->id;
        $data = ExhibitionDetail::findOrFail($id);
        if($data->status == 4){
            $data->status = 2;
        }elseif($data->status == 5){
            $data->status = 3;
        }else{

        }
        $data->save();
        return redirect(url('admin/pending-leads/'))->with(['message' => 'SucessFully Change Status', 'alert-type' => 'success']);

    }
}
