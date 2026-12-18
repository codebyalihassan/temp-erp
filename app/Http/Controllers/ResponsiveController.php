<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use Illuminate\Http\Request;
use App\Verify;
use Illuminate\Support\Facades\Auth;

class ResponsiveController extends Controller
{
    public function responsive()
    {


        $us = UsCustomerOrderImg::all();
        if (Auth::user()->hasRole('sales')) {
            $customer_orders = UsCustomerOrderLastest::where('sale_representative_id', Auth::user()->id);
        } else {
            $customer_orders = UsCustomerOrderLastest::query();
        }


        $customer_orders1= clone $customer_orders;
        $pending_sups=$customer_orders1->whereIn('status_order',[2,3])->get();
        $customer_orders2= clone $customer_orders;
        $pending_dies=$customer_orders2->where('status_order',1)->get();
        $customer_orders3= clone $customer_orders;
        $createds=$customer_orders3->where('status_order',0)->get();
        $customer_orders4= clone $customer_orders;
        $ests=$customer_orders4->where('status_order',5)->get();
        $customer_orders5= clone $customer_orders;
        $q_createds=$customer_orders5->where('status_order',4)->get();
        $customer_orders6= clone $customer_orders;
        $cancels=$customer_orders6->where('status_order',6)->get();
        $customer_orders7= clone $customer_orders;
        $customer_orders=$customer_orders7->orderByRaw("FIELD(status_order,2,3,1,0,5,4,6)")->get();
        return view('responsive.index',get_defined_vars());
    }
}
