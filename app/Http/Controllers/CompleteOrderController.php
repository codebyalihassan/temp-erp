<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderPackingList;
use App\Models\WhatsappGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\UsCustomerOrder;
use Carbon\Carbon;

class CompleteOrderController extends Controller
{
    public function index()
    {
        $us=UsCustomerOrderImg::all();
        if(Auth::user()->hasRole('director')){
            $order_takings=UsCustomerOrder::where('type',1)->where('new_status',3)->orderBy('id','desc')->get();

        }else {
            $order_takings = UsCustomerOrder::where('new_status', 3)->orderBy('id', 'desc')->whereBetween('created_at', [
                Carbon::now()->subDays(15)->startOfDay(),
                Carbon::now()->endOfDay()
            ])->get();
            $orders = UsCustomerOrder::where('new_status', 3)->where('created_at', '<', Carbon::now()->subDays(15))
                ->get();
foreach ($order_takings as $order){
   $order->check=1;
}
            $order_takings=$order_takings->concat($orders);

        }
//dd($order_takings);

//dd($order_takings[1]);

        $whatsapp_group=WhatsappGroup::where('name','order_share_on_whatsapp')->where('is_active',1)->first();
        $numbers=(@$whatsapp_group->groupDetails);

        return view('vendor.voyager.complete_order.browse',compact('order_takings','numbers'));
    }
    //
}
