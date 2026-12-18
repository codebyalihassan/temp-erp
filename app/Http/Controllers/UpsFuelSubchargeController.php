<?php

namespace App\Http\Controllers;

use App\ExhibitionDetail;
use App\HrmLeaveApplication;
use App\Http\Controllers\Controller;
use App\Log;
use App\Models\User;
use App\UpsFuelSubcharge;
use Illuminate\Container\RewindableGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UpsFuelSubchargeController extends Controller
{
    public function index()
    {
        $subCharges = UpsFuelSubcharge::get();
        return view('vendor.voyager.ups-fuel-subcharges.browse',compact('subCharges'));
    }

    public function create()
    {
        $last = UpsFuelSubcharge::latest()->first();
//        dd($last);
        if(@$last->to){
            $last_date=$last->to;

        }else{
            $last_date=date('Y-m-d');

        }
        $last_date=date('Y-m-d', strtotime($last_date . ' +1 day'));

        return view('vendor.voyager.ups-fuel-subcharges.create-edit',compact('last_date'));
    }

    public function store(Request $request)
    {
        $response = $this->saveAndUpdate($request->all());
        if ($response["alert-type"] == "success") {
            return redirect("/admin/ups-fuel-subcharges")->with($response);
        }
        return redirect()->back()->with($response);
    }

    public function edit($id)
    {


        $subCharge = UpsFuelSubcharge::findOrFail($id);
        return view('vendor.voyager.ups-fuel-subcharges.create-edit',compact('subCharge'));
    }

    public function update(Request $request, $id)
    {

        $response = $this->saveAndUpdate($request->all(), $id);
        if ($response["alert-type"] == "success") {
            return redirect("/admin/ups-fuel-subcharges")->with($response);
        }
        return redirect()->back()->with($response);
    }

    protected function saveAndUpdate($data, $id = null): array
    {
        if ($id) {
            $currentLeave = UpsFuelSubcharge::find($id);
        } else {
            $currentLeave = new UpsFuelSubcharge();
        }
        $currentLeave->from = $data["from"];
        $currentLeave->to = $data["to"];
        $currentLeave->rate = $data["rate"];
        $currentLeave->save();
        return ['message' => "SubCharge " . ($id ? 'Updated' : 'Added') . " Successfully", 'alert-type' => "success"];
    }
}
