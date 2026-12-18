<?php

namespace App\Http\Controllers;

use App\CustomerProduct;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;


class CustomerProductController extends Controller
{
    public function index(){

//      $data=CustomerProduct::query()->delete();
        $data=CustomerProduct::all();
        return view('vendor.voyager.customer_product.browse',compact('data'));
    }
    public function create()
    {
        $customer=Customer::where('type','usa')->get();
        return view('vendor.voyager.customer_product.create',compact('customer'));

    }
    public  function store(Request $request){
//        dd($request->all());

        foreach ($request->name as $key=>$name) {
//            dd($request->file('image'));
            if(@$request->file('image')[$key]) {
                $file = $request->file('image')[$key];
                $background_image = rand(11111, 99999) . '.' . $file->getClientOriginalExtension();
                $request->file('image')[$key]->move("storage", $background_image);
            }
            if($name!=null){
                $data = new CustomerProduct();
                $data->product = $request->name[$key]." ".$request->c1[$key]." ".$request->c2[$key]." ".$request->c3[$key];
                $data->name = $request->name[$key];
                $data->customer_id = $request->cus_id;
                $data->c1 = $request->c1[$key];
                $data->c2 = $request->c2[$key];
                $data->c3 = $request->c3[$key];
                if (@$request->file('image')[$key]) {

                    $data->image = $background_image;
                }
                $data->save();
            }

        }

        return redirect('admin/customer-products')->with(['message' => ' Added Successfuly', 'alert-type' => 'success']);

    }

    public function edit($id){
        $cus_product=CustomerProduct::find($id);
        $customer=Customer::where('type','usa')->get();
        return view('vendor.voyager.customer_product.edit',compact('customer','cus_product'));

    }
    public function update(Request $request,$id){
//        dd($request->all(),$id);
        if(@$request->file('image')) {
            $file = $request->file('image');
            $background_image = rand(11111, 99999) . '.' . $file->getClientOriginalExtension();
            $request->file('image')->move("storage", $background_image);
        }
        $data=CustomerProduct::find($id);
        $data->name = $request->product;
        $data->product = $request->product." ".$request->c1." ".$request->c2." ".$request->c3;
        $data->customer_id = $request->cus_id;
        $data->c1 = $request->c1;
        $data->c2 = $request->c2;
        $data->c3 = $request->c3;
        if (@$request->file('image')) {

            $data->image = $background_image;
        }
        $data->save();

        return redirect('admin/customer-products')->with(['message' => ' Update Successfuly', 'alert-type' => 'success']);


    }

    //
}
