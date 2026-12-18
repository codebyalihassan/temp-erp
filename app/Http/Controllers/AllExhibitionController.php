<?php

namespace App\Http\Controllers;

use App\Exhibition;
use App\ExhibitionDetail;
use App\Log;
use App\Models\ExhibitionDetailStatus;
use App\Models\User;
use App\Traits\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AllExhibitionController extends Controller
{
    use Notification;

    public function index()
    {
        $salerep = User::whereHas('roles', function ($q) {
            $q->where('name', 'active_agents');
        })->get();

        $data = Exhibition::where('dev', 0)->get();
        $date = date('Y-m-d');
        $data1 = [];
        $data2 = [];
        $data3 = [];
        foreach ($data as $key => $dt) {
//    dd($dt);
            if ($dt->end >= $date && $dt->from <= $date) {
                $data1[] = $dt;
            }
            if ($dt->end < $date && $dt->from < $date) {
                $data2[] = $dt;
            }
            if ($dt->end > $date && $dt->from > $date) {
                $data3[] = $dt;
            }
        }
        $data = array_merge($data1, $data2, $data3);
        $filter[0] = count($data);
        $filter[1] = count($data1);
        $filter[2] = count($data2);
        $filter[3] = count($data3);
        return view('vendor.voyager.all_exhibition.browse', compact('data', 'salerep', 'filter'));

    }

    public function allexhibition(Request $request)
    {
        $salerep = User::whereHas('roles', function ($q) {
            $q->where('name', 'active_agents');
        })->get();

        $filter = $request->filter;
        $data = Exhibition::where('dev', 0)->get();

        $date = date('Y-m-d');
        $data1 = [];
        $data2 = [];
        $data3 = [];
        foreach ($data as $key => $dt) {

            if ($filter == 'past') {
                if ($dt->end < $date && $dt->from < $date) {
                    $data1[] = $dt;
                }
            } elseif ($filter == 'upcoming') {
                if ($dt->end > $date && $dt->from > $date) {
                    $data1[] = $dt;
                }
            } elseif ($filter == 'active') {
                if ($dt->end >= $date && $dt->from <= $date) {
                    $data1[] = $dt;
                }
            } else {
//    dd($dt);
                if ($dt->end >= $date && $dt->from <= $date) {
                    $data1[] = $dt;
                }
                if ($dt->end < $date && $dt->from < $date) {
                    $data2[] = $dt;
                }
                if ($dt->end > $date && $dt->from > $date) {
                    $data3[] = $dt;
                }

            }
        }
        $data = array_merge($data1, $data2, $data3);


        return view('vendor.voyager.all_exhibition.exhibition_table', compact('data', 'salerep'));
    }


    public function show($id)
    {
        $exhibition = Exhibition::find($id);
        $status = ExhibitionDetailStatus::where('active', 1)->get();
        $salerep = User::whereHas('roles', function ($q) {
            $q->where('name', 'active_agents');
        })->get();


        return view('vendor.voyager.all_exhibition.detail', compact('exhibition', 'status', 'salerep'));

    }


    public function changeassign(Request $request)
    {
        $idcolor = $request->id;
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

        $title = $exhibition->head->name;
        $body = "You have a new lead '".$exhibition->name."'";
        $image = $exhibition->head->logo;
        $unread_users = json_encode([$user->id]);
//        \App\Notification::create(compact("title","body","image","unread_users"));
        $salerep = User::whereHas('roles', function ($q) {
            $q->where('name', 'active_agents');
        })->get();

        $status = ExhibitionDetailStatus::where('active', 1)->get();

        $data = ExhibitionDetail::where('p_id', $exhibition->p_id)->get();

        $view = view('vendor.voyager.all_exhibition.table', compact('data', 'salerep', 'status', 'idcolor'))->render();
        return $view;


    }


    public function edit($id)
    {
        $exhibition = ExhibitionDetail::find($id);
        $status = ExhibitionDetailStatus::where('active', 1)->get();
        $salerep = User::whereHas('roles', function ($q) {
            $q->where('name', 'active_agents');
        })->get();


        return view('vendor.voyager.all_exhibition.lead_detail', compact('exhibition', 'status', 'salerep'));

    }


    public function detailajax(Request $request)
    {
        if ($request->filter === 'visitor') {
            $exhibition = ExhibitionDetail::find($request->id);
            $status = ExhibitionDetailStatus::where('active', 1)->get();
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();


            return view('vendor.voyager.all_exhibition.visitor', compact('exhibition', 'status', 'salerep'));
        }
        if ($request->filter === 'follow') {
            $exhibition = ExhibitionDetail::find($request->id);
            $status = ExhibitionDetailStatus::where('active', 1)->get();
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();
            return view('vendor.voyager.all_exhibition.follow_up', compact('exhibition', 'status', 'salerep'));
        }
        if ($request->filter === 'sample') {
            $exhibition = ExhibitionDetail::find($request->id);
            $status = ExhibitionDetailStatus::where('active', 1)->get();
            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();
            return view('vendor.voyager.all_exhibition.sample', compact('exhibition', 'status', 'salerep'));
        }

    }
    //
}
