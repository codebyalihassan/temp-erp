<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use App\Models\ShippingLabel;

class ShippingLabelController extends Controller
{
    public function index()
    {


//        dd('as');

        $data = ShippingLabel::all();
        return view('vendor.voyager.shipping_label.browse', compact('data'));

    }

    public function create()
    {

        $customers = Customer::where('type', 'usa')->get();
//dd($customers);
        return view('vendor.voyager.shipping_label.create', compact('customers'));

    }

    public function store(Request $request)
    {
        $data = new ShippingLabel();
        $data->company_name = $request->customer_id;
        $data->product_name = $request->product_name;
        $data->sku_number = $request->sku_number;
        $data->total_quantity = $request->quantity;
        $data->total_box = $request->total_box;
        $data->save();

        return redirect('admin/shipping-labels');
//
    }

    public function edit($id)
    {
        $customers = Customer::where('type', 'usa')->get();
        $data = ShippingLabel::find($id);

        return view('vendor.voyager.shipping_label.edit', compact('customers', 'data'));

    }

    public function show($id)
    {
        $customers = Customer::where('type', 'usa')->get();
        $data = ShippingLabel::find($id);

        return view('vendor.voyager.shipping_label.read', compact('customers', 'data'));

    }

    public function update(Request $request, $id)
    {
        $data = ShippingLabel::find($id);
        $data->company_name = $request->customer_id;
        $data->product_name = $request->product_name;
        $data->sku_number = $request->sku_number;
        $data->total_quantity = $request->quantity;
        $data->total_box = $request->total_box;
        $data->save();
        return redirect('admin/shipping-labels');


        //
    }


    //
}
