<?php

namespace App\Http\Controllers\API;

use App\ExhibitionDetail;
use App\Http\Controllers\Controller;
use App\Traits\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExhibitionDetailController extends Controller
{
    use Notification;
    public function index(){
        $leads=ExhibitionDetail::wherein('p_id',[43,44,45,46])->get();
//        dd($leads);
        return view('vendor.voyager.website.browse',compact('leads'));
    }
    public function create(){
        return view('vendor.voyager.website.create');

    }
    public function store(Request $request){
        $record=$request->all();
//        dd($record);
        if($request->type==1){
            $pid=43;
        }elseif($request->type==2){
            $pid=44;
        }elseif($request->type==3){
            $pid=45;
        }elseif($request->type==4){
            $pid=46;
        }
//        $exhibition=ExhibitionDetail::where('phone_number',$request->phone_number)->first();
//        if(!$exhibition){
            $exhibition=new ExhibitionDetail();
        $exhibition->p_id=$pid;
        $exhibition->name=$request->name;
        $exhibition->phone_number=$request->phone_number;
        $exhibition->email=$request->email;
        $exhibition->f_name=$request->name;
        $exhibition->save();
       return redirect('/admin/website-queries');
    }


    public function addLeadToPortal(Request $request)
    {
        if ($request->all()) {
            $data = [
                "p_id" => (int)$request->p_id ? $request->p_id : 37,
                "name" => $request->p_id ? $request->name : "Website Lead",
                "email" => $request->email,
                "phone_number" => $request->phone,
                "f_name" => $request->p_id ? $request->name : "Website",
                "l_name" => $request->p_id ? "" : "Lead",
                "assign_id" => (int)$request->p_id ? null : 58,
                "user_id" => (int)$request->p_id ? null : 58,
                "business_address" => $request->business_address,
                "front_img_url" => $request->front_img_url,
                "company_name" => $request->company_name,
                "website" => $request->website,
            ];
            $lead = !empty($request->front_img_url) ? ExhibitionDetail::where("front_img_url", $request->front_img_url)->first() : null;
            if (!$lead) {
                ExhibitionDetail::create($data);
            } else {
                ExhibitionDetail::find($lead->id)->update($data);
            }
        }
    }
}
