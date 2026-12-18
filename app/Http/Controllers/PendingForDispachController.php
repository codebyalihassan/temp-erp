<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Representative;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Models\WhatsappGroup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PendingForDispachController extends Controller
{
    public function index(Request $request)
    {
        $orders = UsCustomerOrder::where('type', 5)->where('new_status', 3)->orderBy('id', 'desc')->get();
        return view('vendor.voyager.pending-for-dispaches.browse', compact('orders'));
    }

    public function update(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if($order->new_status === 3){
            $order->is_approve = 1;
            $order->save();
            return response(["status"=>true,"message"=>"Order is Approved"]);
        }else{
            return response(["status"=>false,"message"=>"Order is not in Production"]);
        }
    }
}
