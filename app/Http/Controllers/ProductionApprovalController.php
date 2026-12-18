<?php

namespace App\Http\Controllers;


use App\Traits\Checkdata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Pdf;

class ProductionApprovalController extends Controller
{
    use Checkdata;
    public function index(Request $request)
    {
//        $audit = Audit::all();


        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $users1 = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();


            $complete = Pdf::with('designer')->where('design_type','Design')->where('change_artwork_status', 1)->get();



        return view('vendor.voyager.production_approval.browse', compact( 'complete', 'users', 'users1'));

    }


    public function updateStatus(Request $request,$id){
//        dd($id);
        $order_taking = Pdf::find($id);
        $order_taking->change_artwork_status =$request->status;
        $order_taking->save();
return $order_taking;

    }


}
