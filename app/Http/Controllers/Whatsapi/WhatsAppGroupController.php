<?php

namespace App\Http\Controllers\Whatsapi;

use App\Exhibition;
use App\ExhibitionDetail;
use App\Models\User;
use App\Models\WhatsapiNumber;
use App\Models\WhatsappGroup;
use App\Models\WhatsappGroupDetail;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;


class WhatsAppGroupController extends Controller
{
    use Whatsapp;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
//        $users=Customer::all();
//        dd($users);
//        $exhibitions=ExhibitionDetail::where('status_message',0)->get();
//dd($exhibitions[0]->p_id);


//dd();
        $groups = WhatsappGroup::all();
        return view('vendor.voyager.whatsapp-groups.browse',compact('groups'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $users=User::all();
//        dd($users[0]->role->name);
       $whatsapp= WhatsapiNumber::where('wpcustomer_id',1)->where('is_active',1)->get();
        return view('vendor.voyager.whatsapp-groups.create',compact('whatsapp','users'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      $group= new WhatsappGroup();

      $group->name=$request->name;
      $group->display_name=$request->display_name;
      $group->description=$request->description;
      $group->save();

//        dd($request->contact_id);
$number=array();
      foreach ($request->contact_id as $key=> $number_id)
      {
        $detail= new  WhatsappGroupDetail();
        $detail->contact_id = $number_id;
        $detail->group_id= $group->id;
        $detail->contact_name= WhatsapiNumber::find($number_id)->name;
$number[$key]=WhatsapiNumber::find($number_id)->mobile_no;
        if($request->user_id[$key] != 00){
            $detail->user_id= $request->user_id[$key];
            $detail->user_name= User::find($request->user_id[$key])->name;
        }
        $detail->approval_right=$request->approval_right[$key];
        $detail->save();
      }
        $group_response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post('http://whatsapi.co.uk/api/createGroup', [
            "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
            "instance" => "print247",
            "groupName" =>   $group->display_name,
//                    "groupName" => @$user->name . "- Exhibition Print247",
//                    "numbers" => [@$user->phone]
            "numbers" => $number
        ]);

        $group->description=$group_response->json()['gid']['user'];
$group->save();

        return back();

    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $group=WhatsappGroup::find($id);

        $whatsapp= WhatsapiNumber::where('wpcustomer_id',1)->where('is_active',1)->get();
        return view('vendor.voyager.whatsapp-groups.read',compact('group','whatsapp'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $users=User::all();
        $group=WhatsappGroup::with('groupDetails')->find($id);

//        dd($group);

        $whatsapp= WhatsapiNumber::where('wpcustomer_id',1)->where('is_active',1)->get();
        return view('vendor.voyager.whatsapp-groups.edit',compact('group','whatsapp','users'));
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
//        dd($id);

        $group= WhatsappGroup::find($id);
        $group->name = $request->name;
        $group->display_name=$request->display_name;
        $group->is_active=$request->is_active;
        $group->description = $request->description;
        $group->save();

//        dd(count($request->contact_id));
//        dd($request->detail_id);

        $arr=array();
        $i=0;
              foreach ($request->contact_id as $key=> $number_id) {

                  if ($request->detail_id[$key] == 0)
                  {
                          $addDetails = new WhatsappGroupDetail();
                          $addDetails->group_id = $group->id;
//                          dd($request->contact_id[$i]);
                          $addDetails->contact_id = $number_id;
                      if($request->user_id[$key] != 00){
                          $addDetails->user_id= $request->user_id[$key];
                          $addDetails->user_name= User::find($request->user_id[$key])->name;
                      }
//                          dd($request->approval_right[$i]);
                          $addDetails->contact_name = WhatsapiNumber::find($number_id)->name;
                          $addDetails->approval_right = $request->approval_right[$key];
                          $addDetails->save();

                      $arr[$i]=(int) $addDetails->id;
                      $i++;
                  }
                  else
                  {
                      $detail = WhatsappGroupDetail::find($request->detail_id[$key]);
                      if($request->user_id[$key] != 00){
                          $detail->user_id= $request->user_id[$key];
                          $detail->user_name= User::find(2)->name;
                      }elseif ($request->user_id[$key] == 00 ){
                          $detail->user_id= null;
                          $detail->user_name= null;
                      }
                      $detail->contact_id = $number_id;
                      $detail->group_id = $group->id;
                      $detail->contact_name = WhatsapiNumber::find($number_id)->name;
                      $detail->approval_right = $request->approval_right[$key];
                      $detail->save();
                      $arr[$i]=(int)$detail->id;
                      $i++;
                  }



              }

        WhatsappGroupDetail::where('group_id',$group->id)->whereNotIn('id',$arr)->delete();

//              dd($delet_detail);

              return redirect('admin/whatsapp-groups');
    }
    public function deleteInUpdate($id){

        return 1;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id)
    {
        $id=$request->deleteid;
        WhatsappGroup::find($id)->delete();
        WhatsappGroupDetail::where('group_id','=',$id)->delete();
        return redirect('admin/whatsapp-groups')->with('info','Record Deleted Successfully');
    }
}
