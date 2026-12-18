<?php

namespace App\Http\Controllers;

use App\Events\ExhibitionUpdate;
use App\Exhibition;
use App\ExhibitionDetail;
use App\Http\Controllers\Controller;
use App\Models\Audit;
use App\Models\ExhibitionDetailStatus;
use App\Models\Invoice;
use App\Models\User;
use App\Models\UsCustomerOrderLastest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeController extends Controller
{
    public function index(){



        if(Auth::user()->hasRole('admin')  || Auth::user()->hasRole('sana') || Auth::user()->hasRole('supervisor')) {
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();
        }else{
            $id = Auth::user()->id;
           return redirect('admin/employee-reports/'.$id);

        }

        return view('vendor.voyager.employee.browse',compact('salerep'));
    }
    public function show($id){
        if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('supervisor') || Auth::user()->hasRole('sana')) {

            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();

            $user = User::find($id);
            if (@$_REQUEST['dev'] == 1) {
                $exhibition = Exhibition::all();
            } else {
                $exhibition = Exhibition::where('dev', 0)->get();
            }
            $status = ExhibitionDetailStatus::where('active', 1)->get();
            $invoice=array();
            $invoice['created']=Invoice::where('sale_person',$user->name)->count();
            $invoice['approved']=Invoice::where('sale_person',$user->name)->where('status',2)->count();
            $invoice['pay']=Invoice::where('sale_person',$user->name)->whereHas('customer_payment_status_detail_count')->count();
            $invoice['pending']=Invoice::where('sale_person',$user->name)->doesntHave('customer_payment_status_detail_count')->count();
            $invoice['cancel']=Invoice::where('sale_person',$user->name)->where('status',1)->count();

            $query=array();
            $query['total']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->count();
            $query['quote']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->where('status_order',4)->count();
            $query['estimate']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->where('status_order',5)->count();
            $query['cancel']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->where('status_order',6)->count();

            $lead=array();
            $lead['total']=ExhibitionDetail::where('assign_id',$user->id)->count();
            $lead['process']=ExhibitionDetail::where('assign_id',$user->id)->where('status',2)->count();
            $lead['pending']=ExhibitionDetail::where('assign_id',$user->id)->where('status',1)->count();
            $lead['complete']=ExhibitionDetail::where('assign_id',$user->id)->where('status',6)->count();




            return view('vendor.voyager.employee.detail', compact('user', 'exhibition', 'salerep', 'status','invoice','query','lead'));
        }else{
            $id = Auth::user()->id;
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();

            $user = User::find($id);
            if (@$_REQUEST['dev'] == 1) {
                $exhibition = Exhibition::all();
            } else {
                $exhibition = Exhibition::where('dev', 0)->get();
            }
            $status = ExhibitionDetailStatus::where('active', 1)->get();


            $invoice=array();
            $invoice['created']=Invoice::where('sale_person',$user->name)->count();
            $invoice['approved']=Invoice::where('sale_person',$user->name)->where('status',2)->count();
            $invoice['pay']=Invoice::where('sale_person',$user->name)->whereHas('customer_payment_status_detail_count')->count();
            $invoice['pending']=Invoice::where('sale_person',$user->name)->doesntHave('customer_payment_status_detail_count')->count();
            $invoice['cancel']=Invoice::where('sale_person',$user->name)->where('status',1)->count();

            $query=array();
            $query['total']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->count();
            $query['quote']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->where('status_order',4)->count();
            $query['estimate']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->where('status_order',5)->count();
            $query['cancel']=UsCustomerOrderLastest::where('sale_representative_id',$user->id)->where('status_order',6)->count();
            $lead=array();
            $lead['total']=ExhibitionDetail::where('assign_id',$user->id)->count();
            $lead['process']=ExhibitionDetail::where('assign_id',$user->id)->where('status',2)->count();
            $lead['pending']=ExhibitionDetail::where('assign_id',$user->id)->where('status',1)->count();
            $lead['complete']=ExhibitionDetail::where('assign_id',$user->id)->where('status',6)->count();
            return view('vendor.voyager.employee.detail', compact('user', 'exhibition', 'salerep', 'status','invoice','query','lead'));

        }

    }
    public function change_status(Request $request){
        if($request->opentab!=null) {
            event(new ExhibitionUpdate([$request->id, $request->user_id, $request->status, $request->opentab]));

            $data = ExhibitionDetail::where('id', $request->id)->first();
            $data->status = $request->status;
            $data->save();
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();

            $id = $request->user_id;
            $user = User::find($id);
            $opentab = $request->opentab;
            if (@$_REQUEST['dev'] == 1) {
                $exhibition = Exhibition::all();
            } else {
                $exhibition = Exhibition::where('dev', 0)->get();
            }
            $status = ExhibitionDetailStatus::where('active', 1)->get();


            $view = view('vendor.voyager.employee.appendexhibition', compact('user', 'exhibition', 'salerep', 'status'))->render();


            return $view;
        }elseif($request->change==1){
            $data = ExhibitionDetail::where('id', $request->id)->first();
            $data->status = $request->status;
            $data->save();
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();
            $status = ExhibitionDetailStatus::where('active', 1)->get();
            $data=ExhibitionDetail::where('p_id',$data->p_id)->get();

            $view = view('vendor.voyager.all_exhibition.table', compact('data', 'salerep', 'status'))->render();
                 return $view;



        }
        else{

            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();

            $id = $request->user_id;
            $user = User::find($id);
            $opentab = $request->opentab;
            if (@$_REQUEST['dev'] == 1) {
                $exhibition = Exhibition::all();
            } else {
                $exhibition = Exhibition::where('dev', 0)->get();
            }
            $status = ExhibitionDetailStatus::where('active', 1)->get();


            $view = view('vendor.voyager.employee.appendexhibition', compact('user', 'exhibition', 'salerep', 'status'))->render();


            return $view;


        }




    }

    public function saletable(Request $request){
        if($request->sale==1){
        $date= $request->date;
        $datearray=explode('-',$date);
        $month=$datearray[0];
        $year=$datearray[1];
         $user=User::find($request->userid);
//         dd($user);
        $data=Invoice::where('sale_person',$user->name)->whereMonth('created_at', $month)->whereYear('created_at',$year)->where('status',2)->get();

//        dd($data);
return view('vendor.voyager.employee.saletable',compact('data','user'));
            }
        if($request->sale==2) {

            $date= $request->date;
            $datearray=explode('-',$date);
            $month=$datearray[0];
            $year=$datearray[1];
            $user=User::find($request->userid);
//         dd($user);
            $data=Invoice::where('sale_person',$user->name)->whereMonth('created_at', $month)->whereYear('created_at',$year)->where('status',2)->count();

        return $data;
        }       if($request->sale==3) {

            $date= $request->date;
            $datearray=explode('-',$date);
            $month=$datearray[0];
            $year=$datearray[1];
            $user=User::find($request->userid);
//         dd($user);
            $data=Invoice::where('sale_person',$user->name)->whereMonth('created_at', $month)->whereYear('created_at',$year)->where('status',2)->sum('total');

        return $data;
        }




    }


    //
}
