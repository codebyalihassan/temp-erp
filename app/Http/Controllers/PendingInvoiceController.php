<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrderImg;
use App\Models\WhatsappGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\UsCustomerOrder;


class PendingInvoiceController extends Controller
{
    public function index()
    {
        $us=UsCustomerOrderImg::all();

        if(Auth::user()->hasRole('director')){
            $order_takings=UsCustomerOrder::where('type',1)->orderBy('id','desc')->get();

        }else{
            $order_takings=UsCustomerOrder::where('new_status',2)->orderBy('id','desc')->get();

        }

        $whatsapp_group=WhatsappGroup::where('name','order_share_on_whatsapp')->where('is_active',1)->first();
        $numbers=(@$whatsapp_group->groupDetails);

        return view('vendor.voyager.pending_invoices.browse',compact('order_takings','numbers'));
    }
    public function show($id)
    {
        $order_taking=UsCustomerOrder::with(['order_takingDetail'=>function($query){
            $query->with(['job_process'=>function($query1){
                $query1->with('job_processName');
            }]);
        }])->with('usOrderImg')
            ->find($id);

        if($order_taking->type==1) {
            return view('vendor.voyager.pending_invoices.readmylor',compact('order_taking'));

        }
        else {

            return view('vendor.voyager.pending_invoices.read',compact('order_taking'));
        }
        //
    }
    public function update(Request $request,$id){
//dd($request->all());
        $data=UsCustomerOrder::find($id);
        $data->inv_image=$request->img;
        $data->inv_ref=$request->inv_ref;
        $data->inv_amount=$request->inv_amount;
        $data->new_status=3;
        $data->save();

        return redirect('admin/pending-invoices')->with(['message'=>'Invoice Create  Successfully','alert-type'=>'success']);


    }


    //
}
