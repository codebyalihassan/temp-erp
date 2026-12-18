<?php

namespace App\Http\Controllers;

use App\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuditController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $modelList = [];
        $modelList1 = [];
        $path = app_path() . "/Models";
        $results = scandir($path);

        foreach ($results as $result) {
            if ($result === '.' or $result === '..') continue;
            $filename = $result;

            if (is_dir($filename)) {
                $modelList = array_merge($modelList, getModels($filename));
            }else{
                $modelList[] = substr($filename,0,-4);
            }
        }

        $path = app_path();
        $results = scandir($path);
        foreach ($results as $result) {
            if ($result === '.' or $result === '..') continue;
            $filename = $result;

            if (is_dir($filename)) {
                $modelList = array_merge($modelList, getModels($filename));
            }else{
                $modelList1[] = substr($filename,0,-4);
            }
        }

        $allModels = array_merge($modelList, $modelList1);
        if(@$allModels)
        {
            $mod = array();
            foreach ($allModels as $mo)
            {
                if($mo != "")
                {
                    $mod[] = $mo;
                }
                else{}
            }
        }

        $allModels = $mod;
//        dd($allModels);

        $audits = Audit::orderBy('id', 'desc')->where('created_at', '>', (new \Carbon\Carbon)->submonths(1))->get();
        $users = User::all();
        foreach ($audits as $audit) {

            $auditable = $audit->auditable_type;

            $auditable = str_replace("App", "", $auditable);
            $auditable = str_replace("'\'", "", $auditable);
            $auditable = substr($auditable, 1);

            $audit->auditable_type = $auditable;
            $oldvalue = $audit->old_values;

            $oldvalue = str_replace('{', '', $oldvalue);
            $oldvalue = str_replace('}', '', $oldvalue);
            $oldvalue = str_replace('_', ' ', $oldvalue);
            $oldvalue = str_replace('"', '', $oldvalue);
            $oldvalue = str_replace(',', ' , ', $oldvalue);
            $oldvalue = str_replace(':', ' = ', $oldvalue);
            $oldvalue = ucwords($oldvalue);
            $audit->old_values = $oldvalue;


            $newvalue = $audit->new_values;

            $newvalue = str_replace('{', '', $newvalue);
            $newvalue = str_replace('}', '', $newvalue);
            $newvalue = str_replace('_', ' ', $newvalue);
            $newvalue = str_replace('"', '', $newvalue);
            $newvalue = str_replace(',', ' , ', $newvalue);
            $newvalue = str_replace(':', ' = ', $newvalue);
            $newvalue = ucwords($newvalue);
            $audit->new_values = $newvalue;

            $type = $audit->auditable_type;
            $change = $audit->event;
            if ($type == 'User' && $change == 'updated') {
                $change = 'logout';
            }

            $final = $type . ' is ' . $change;
            $audit->event = $final;

        }
        return view('vendor.voyager.audits.browse', compact('audits', 'users', 'allModels'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
//
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $modelList = [];
        $modelList1 = [];
        $path = app_path() . "/Models";
        $results = scandir($path);

        foreach ($results as $result) {
            if ($result === '.' or $result === '..') continue;
            $filename = $result;

            if (is_dir($filename)) {
                $modelList = array_merge($modelList, getModels($filename));
            }else{
                $modelList[] = substr($filename,0,-4);
            }
        }

        $path = app_path();
        $results = scandir($path);
        foreach ($results as $result) {
            if ($result === '.' or $result === '..') continue;
            $filename = $result;

            if (is_dir($filename)) {
                $modelList = array_merge($modelList, getModels($filename));
            }else{
                $modelList1[] = substr($filename,0,-4);
            }
        }

        $allModels = array_merge($modelList, $modelList1);
        if(@$allModels)
        {
            $mod = array();
            foreach ($allModels as $mo)
            {
                if($mo != "")
                {
                    $mod[] = $mo;
                }
                else{}
            }
        }

        $allModels = $mod;

        $users = User::all();
        $data = array();

        if(@$request->start_date) {
            $s_date = $request->start_date;
            $e_date = $request->end_date;
            $data['start_date'] = $s_date;
            $data['end_date'] = $e_date;

            $records = Audit::with('user_name')->whereDate('created_at','>=', $s_date)->whereDate('created_at','<=', $e_date)->orderBy('id', 'desc');
            if($request->auditable_type != null)
            {
                $data['auditable_type'] = $request->auditable_type;
                $records=$records->where('auditable_type','like','%'.$request->auditable_type);
            }

            if($request->user_id != null)
            {
                $data['user_id'] = $request->user_id;
                $records=$records->where('user_id',$request->user_id);
            }

            if($request->record_id != null)
            {
                $data['record_id'] = $request->record_id;
                $records=$records->where('auditable_id',$request->record_id);
            }

            $audits =$records->get();
            foreach ($audits as $audit) {

                $auditable = $audit->auditable_type;

                $auditable = str_replace("App", "", $auditable);
                $auditable = str_replace("'\'", "", $auditable);
                $auditable = substr($auditable, 1);

                $audit->auditable_type = $auditable;
                $oldvalue = $audit->old_values;

                $oldvalue = str_replace('{', '', $oldvalue);
                $oldvalue = str_replace('}', '', $oldvalue);
                $oldvalue = str_replace('_', ' ', $oldvalue);
                $oldvalue = str_replace('"', '', $oldvalue);
                $oldvalue = str_replace(',', ' , ', $oldvalue);
                $oldvalue = str_replace(':', ' = ', $oldvalue);
                $oldvalue = ucwords($oldvalue);
                $audit->old_values = $oldvalue;


                $newvalue = $audit->new_values;

                $newvalue = str_replace('{', '', $newvalue);
                $newvalue = str_replace('}', '', $newvalue);
                $newvalue = str_replace('_', ' ', $newvalue);
                $newvalue = str_replace('"', '', $newvalue);
                $newvalue = str_replace(',', ' , ', $newvalue);
                $newvalue = str_replace(':', ' = ', $newvalue);
                $newvalue = ucwords($newvalue);
                $audit->new_values = $newvalue;

                $type = $audit->auditable_type;
                $change = $audit->event;
                if ($type == 'User' && $change == 'updated') {
                    $change = 'logout';
                }

                $final = $type . ' is ' . $change;
                $audit->event = $final;

            }

            return view('vendor.voyager.audits.browse', compact('audits', 'users', 'allModels', 'data'));
        }
        else {
            $this->index();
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
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
