<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Verify;
class VerifyController extends Controller
{
    public function index(){
        $id=$_REQUEST['id'];
        $data=Verify::where('id',$id)->first();
        $data->count=$data->count+1;
        $data->save();
        dd('Count is '.$data->count);

    }
    //
}
