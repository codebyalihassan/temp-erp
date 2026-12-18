<?php

namespace App\Http\Controllers;

use App\Models\OrderPrint247;
use Illuminate\Http\Request;

class QuotePrint247Controller extends Controller
{
    public function index(){



        $data=OrderPrint247::with('detail')->where('email','!=',null)->orwhere('phone','!=',null)->orderby('id','desc')->get();

        return view('vendor.voyager.quote.browse',compact('data'));
    }
    public function show ($id){
//        dd($id);
        $data=OrderPrint247::find($id);
//        dd($data->detail);
        return view('vendor.voyager.quote.read',compact('data'));
    }
    //
}
