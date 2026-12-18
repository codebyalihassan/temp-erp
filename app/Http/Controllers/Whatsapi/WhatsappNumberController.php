<?php

namespace App\Http\Controllers\Whatsapi;

use App\Http\Controllers\Controller;
use App\Traits\Whatsapp;
use App\Models\WhatsapiNumber;
use GuzzleHttp\Client;
use Illuminate\Http\Request;

class WhatsappNumberController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    use Whatsapp;
    public function index()
    {
        $numbers = WhatsapiNumber::where('wpcustomer_id',1)->orderBy('id','desc')->get();
        return view('vendor.voyager.whatsapi-numbers.browse',compact('numbers'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
        return view('vendor.voyager.whatsapi-numbers.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
//        dd($request->all());
        $number = new WhatsapiNumber();

        if($request->exists('contact_type')){
            $number->type = $request->contact_type;
        }else{
            $number->type = 'contact';
        }
        $number->mobile_no = $request->mobile_no;
        $number->name = $request->name;
        $number->contact_name = $request->contact_name;
        $number->is_active = $request->is_active;
        $number->priority = $request->priority;
        $number->wpcustomer_id = 1;
        $number->save();

        return redirect('admin/whatsapi-numbers');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {

        $number = WhatsapiNumber::find($id);
        if ($number->type == 'group') {
            $group_id = $number->mobile_no;
            $grp_details = $this->getGroupMembers($group_id);
            $numbers = WhatsapiNumber::all();

//            dd($numbers);

            return view('vendor.voyager.whatsapi-numbers.read',compact('number','grp_details','numbers'));
        }
        return view('vendor.voyager.whatsapi-numbers.read',compact('number'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $number = WhatsapiNumber::find($id);
        return view('vendor.voyager.whatsapi-numbers.edit',compact('number'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $number = WhatsapiNumber::find($id);
//        dd($number);
        if($request->exists('contact_type')){
            $number->type = $request->contact_type;
        }else{
            $number->type = 'contact';
        }
        $number->mobile_no = $request->mobile_no;
        $number->name = $request->name;
        $number->contact_name = $request->contact_name;
        $number->is_active = $request->is_active;
        $number->priority = $request->priority;
        $number->save();

        return redirect('admin/whatsapi-numbers');
//        dd($request->all(),$id);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        WhatsapiNumber::find($request->deleteid)->delete();
        return back();
    }
}
