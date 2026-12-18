<?php

namespace App\Http\Controllers;

use App\AiGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiGroupController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $ai_groups=AiGroup::all();
        return view('vendor.voyager.ai-groups.browse',compact('ai_groups'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('vendor.voyager.ai-groups.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {


//        $response = Http::get('http://whatsapi.co.uk/api/checkNumberStatus/biotech/'.@$request->phone.'/e575949feaea3f032eef6d6fc719e709');
        $group_response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post('http://whatsapi.co.uk/api/createGroup', [
            "token" => "e575949feaea3f032eef6d6fc719e709",
            "instance" => "biotech",
            "groupName" => @$request->group_name,
            "numbers" => [@$request->phone]

        ]);
        $group_id = $group_response->json()['gid']['user'];




        $ai_groups = new AiGroup();
        $ai_groups->name = $request->name;
        $ai_groups->group_name = @$request->group_name;
        $ai_groups->phone = @$request->phone;
        $ai_groups->group_id = $group_id;
        $ai_groups->save();
        return redirect(url('admin/ai-groups/'));

    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {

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
