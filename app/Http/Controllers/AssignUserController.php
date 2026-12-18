<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Verify;
use Illuminate\Support\Facades\Validator;

class AssignUserController extends Controller
{
    public function index(Request $request){
        $users = User::with("children")->get();
        $saleReps = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->pluck("name","id")->toArray();
//        dd($users->first());

        return view("vendor.voyager.assign-users.browse",compact("users","saleReps"));
    }
    public function store(Request $request){
        $validator = Validator::make($request->all(), [
            "parent_id"=>  "required|integer",
            "child_users" => "required|array"
        ]);
        if($validator->fails()){
            return redirect()->back()->with(["alert-type" => "error", "message" => "Parent user is required"]);
        }
        $parentId = $request->parent_id;
        if(!empty($parentId)){
            $user = User::find($parentId);
            $user->children()->sync($request->child_users);
            return redirect(url("admin/assign-users"))->with(["alert-type" => "success", "message" => "User assigned successfully"]);
        }else{
            return redirect()->back()->with(["alert-type" => "error", "message" => "Parent user is required"]);
        }
    }
}
