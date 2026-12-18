<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\Models\UsExhibition;
use Illuminate\Http\Request;

class UsExhibitionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $exhibitions=UsExhibition::orderby('id','desc')->get();
        return view('vendor.voyager.us-exibitions.browse',compact('exhibitions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

        return view('vendor.voyager.us-exibitions.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $exhibition=new UsExhibition();
        $exhibition->name=$request->name;
        $exhibition->country=$request->country;
        $exhibition->color=$request->color;
        $exhibition->bg_color=$request->bg_color;
        $exhibition->icon=$request->icon;
        $exhibition->from=$request->from;
        $exhibition->to=$request->to;
        $exhibition->save();
        return redirect('admin/us-exhibitions')->with(['message'=>'Exhibition added Successfully','alert-type'=>'success']);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        dd('ok',$id);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $exhibition=UsExhibition::find($id);
        return view('vendor.voyager.us-exibitions.edit',compact('exhibition'));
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

        $exhibition=UsExhibition::find($id);

        $exhibition->name=$request->name;
        $exhibition->country=$request->country;
        $exhibition->color=$request->color;
        $exhibition->bg_color=$request->bg_color;
        $exhibition->icon=$request->icon;
        $exhibition->from=$request->from;
        $exhibition->to=$request->to;
        $exhibition->save();
        return redirect('admin/us-exhibitions')->with(['message'=>'Exhibition Updated Successfully','alert-type'=>'info']);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
