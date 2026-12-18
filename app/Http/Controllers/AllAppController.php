<?php

namespace App\Http\Controllers;


use App\UpsFuelSubcharge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class AllAppController extends Controller
{
    public function index(Request $request)
    {
        $apps = all_apps();
        return view('vendor.voyager.all-apps.browse', compact('apps'));
    }
    public function create()
    {
        return view('vendor.voyager.ups-fuel-subcharges.create-edit');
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
        return view('vendor.voyager.ups-fuel-subcharges.create-edit', compact('subCharge'));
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
        $currentLeave->name = $data["name"];
        $currentLeave->save();
        return ['message' => "SubCharge " . ($id ? 'Updated' : 'Added') . " Successfully", 'alert-type' => "success"];
    }

    protected function addPermissionsInRole(){
        $roleIDs = DB::table("roles")->whereNotIn("id",[1,34])->pluck("id")->toArray();
        $data = [];
        foreach ($roleIDs as $roleID){
            $data[] = ["permission_id"=>748,"role_id"=>$roleID];

        }
        DB::table("permission_role")->insert($data);
    }

    public function change_layout(Request $request){
        $user = Auth::user();
        $user->layout = $user->layout === "new" ? "old" : "new";
        $user->save();
        return response(["status" => true]);

    }
}
