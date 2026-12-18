<?php

namespace App\Http\Controllers;

use App\FinishingOption;
use App\FinishingOptionFiletype;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\UsCustomerOrderImg;
use App\Traits\TwilioHelper;
use App\UsCustomerOrderImgFinishingOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UsCustomerOrderImgController extends Controller
{
    use TwilioHelper;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $volumaticweightoption=UsCustomerOrderImg::$volumaticshowarray;

        $products = UsCustomerOrderImg::where('status', 1)->with('filetype')->get();
        return view('vendor.voyager.us-customer-order-img.browse', compact( 'products','volumaticweightoption'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $filetype = FileType::all();
        $attributes = FileType::where("id", 2)->first()->all_attributes;
        $attributes = $attributes ? json_decode($attributes) : [];
        return view('vendor.voyager.us-customer-order-img.create', compact('filetype', 'attributes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->storeAndUpdate($request);
        return redirect(url('admin/us-customer-order-img/'));

    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $us = UsCustomerOrderImg::with('filetype')->find($id);
        return view('vendor.voyager.us-customer-order-img.read', compact('us'));        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if(@$_REQUEST['volumatic_show']){
            $option=UsCustomerOrderImg::$volumaticshowarray;
            $img = UsCustomerOrderImg::with("options","finishingOptionsPivot")->find($id);
            return view('vendor.voyager.us-customer-order-img.edit', compact('img', 'option'));
        }

        $img = UsCustomerOrderImg::with("options","finishingOptionsPivot")->find($id);
        $filetype = FileType::all();
        $attributes = FileType::where("id", $img->type)->first()->all_attributes_all;
        $attributes = $attributes ? json_decode($attributes) : [];
        return view('vendor.voyager.us-customer-order-img.create', compact('img', 'filetype', 'attributes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if(@$request->volumatic_weight){
            $product=UsCustomerOrderImg::find($id);
            $product->volumatic_show=$request->volumatic_show;
            $product->save();
        }else{
            $this->storeAndUpdate($request,$id);

        }


        return redirect(url('admin/us-customer-order-img/'));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function storeAndUpdate($request,$id = null)
    {
        $base64 = $request->image;
        $fileName = $request->image_name;
        $filePath = !empty($base64) ? getBase64ImagePath($base64,$fileName,"product-images") : null;

        $selectedOptions = $request->options ?? [];
//        ddWithUserId(43,$request->all(),$selectedOptions);
        $type_id = $request->type;
        $fileType = FileType::where("id", $type_id)->first();
        $selectedOptions = array_merge($selectedOptions,$fileType->permanent_selected_option_ids);

        $dimension_name = json_encode($request->dimension_name);

        $us = UsCustomerOrderImg::find($id) ?? new UsCustomerOrderImg();
        if ($filePath) {
            $us->name = $filePath;
        }else{
            if(!$id){
            $us->name = "null";
        }
        }
        $us->img_name = $request->name;
        $us->type = $request->type;
        $us->dimension = $request->dimension;
        $us->dimension_name = $dimension_name;
        $us->status = 1;
        $us->save();

        if (!empty($selectedOptions)) {
            $option_details = $request->option_detail;
//
//            if ($id) {
//                $us->options()->sync($selectedOptions);
//            } else {
//                $us->options()->attach($selectedOptions);
//            }
            $recordid=[];

//            dd($selectedOptions);
            foreach ($selectedOptions as $option) {
                $record = UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id',$us->id)->where('finishing_option_id',$option)->first();
                if (!$record) {
                    $record = new UsCustomerOrderImgFinishingOption();
                    $record->us_customer_order_img_id = $us->id;
                    $record->finishing_option_id = $option;
                }
                $record->select_type = $option_details[$option];
                $record->save();
                $recordid[]=$record->id;
            }
//            dd($recordid);
            UsCustomerOrderImgFinishingOption::whereNotIn('id', $recordid)
                ->where('us_customer_order_img_id', $us->id)
                ->delete();

        } else {
            $rows = UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $us->id)->get();

            foreach ($rows as $row) {
                $row->delete(); // this triggers audit
            }
        }
    }

}
