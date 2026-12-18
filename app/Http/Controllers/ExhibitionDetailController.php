<?php

namespace App\Http\Controllers;

use App\Exhibition;
use App\ExhibitionDetail;
use App\Log;
use App\Models\User;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class ExhibitionDetailController extends Controller
{
    use Whatsapp;

    public function index()
    {

        return redirect(url('admin/exhibitions'));

        $data=ExhibitionDetail::all();
        foreach ($data as $key=>$dt){
            if($dt->assign_id) {
                $user = User::find($dt->assign_id);
                $dt->assign_name=$user->name;
            }else{
                $dt->assign_name="NOT ASSIGN";
            }

        }
        if(Auth::user()->hasRole('sales')){

            $data=ExhibitionDetail::where('assign_id',Auth::user()->id)->get();
            foreach ($data as $key=>$dt){
                if($dt->assign_id) {
                    $user = User::find($dt->assign_id);
                    $dt->assign_name=$user->name;
                }else{
                    $dt->assign_name="NOT ASSIGN";
                }

            }
        }

        return view('vendor.voyager.exhibition_detail.browse',compact('data'));
    }
    public function show($id)
    {
        $data = ExhibitionDetail::find($id);
        $log=Log::where('type','Exhibition Visitor')->where('ref_id',$id)->get();
        return view('vendor.voyager.exhibition_detail.read',compact('data','log'));


    }
    public function edit($id){
        if(@$_REQUEST['group']==1){

            $data=ExhibitionDetail::find($id);
            if($data->assign_id!=null) {
                if($data->companyName!=null) {
                    $groupname = $data->companyName." - Print247";
                }else{
                    $groupname = $data->name." - Print247";

                }
                $group_response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->post('http://whatsapi.co.uk/api/createGroup', [
                    "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                    "instance" => "print247",
                    "groupName" => $groupname,
                    "numbers" => [@$data->assign_names->phone]
                ]);
                $group_id = $group_response->json()['gid']['user'];
                $add_response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->post('http://whatsapi.co.uk/api/addParticipant', [
                    "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                    "instance" => "print247",
                    "groupId" => $group_id,
                    "participantId" => @$data->whatsApp_no,
                ]);
                $custom_participents = User::whereIn('id', [3, 18, 19])->pluck('phone', 'id');
                foreach ($custom_participents as $part) {
                    $add_response = Http::withHeaders([
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                    ])->post('http://whatsapi.co.uk/api/addParticipant', [
                        "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                        "instance" => "print247",
                        "groupId" => $group_id,
                        "participantId" => $part,
                    ]);

                }

                $data->group_id=$group_id;
                $data->save();
                return redirect(url("admin/exhibitions/$data->p_id"));
            }else{
                return redirect(url("admin/exhibitions/$data->p_id"));

            }

        }


        if(@$_REQUEST['edit']){
            dd('as');
        }
        $data=ExhibitionDetail::find($id);
        $user=User::all();
      foreach ($user as $key=>$dt){
          if(@$dt->role->name=="sales"){

          }
          else{

unset($user[$key]);
          }


      }
//      dd($user);
        return view('vendor.voyager.exhibition_detail.edit',compact('user','data'));

    }
    public function update_exhibition_detail(Request $request){

        $exhibition_detail=ExhibitionDetail::find($request->exhi_detail_id);

        $exhibition_detail->f_name=$request->f_name;
        $exhibition_detail->l_name=$request->l_name;
        $exhibition_detail->name=$request->f_name." " .$request->l_name;

        $exhibition_detail->company_address=$request->company_address;
        $exhibition_detail->mobile_no=$request->mobile_no;
        $exhibition_detail->email=$request->email;
        $exhibition_detail->save();
        return redirect('admin/exhibitions/'.$exhibition_detail->p_id);
    }

    public function update(Request $request,$id){

        $data=ExhibitionDetail::find($id);
        $data->assign_id=$request->user_id;
        $data->save();
        $user=User::find($request->user_id);
//dd($user);
        $log=new Log();
         $log->user_id=Auth::user()->id;
         $log->value="Assign to ".$user->name;
         $log->type="Exhibition Visitor";
         $log->status="Assign";
         $log->assign_id=$request->user_id;
         $log->ref_id=$id;
         $log->save();



        $chat_message = new ChatMessage();
        $chat_message->boldHeader('Assign Alert');
        $chat_message->bold('Print247.us LLC ');
        $chat_message->nline();
        $chat_message->dotline();
        $chat_message->bold('New Visitor Assigned');
        $chat_message->dotline();
        $chat_message->bold('Name: '.$data->name);

        $numb = $user->phone;
//            $numb = "923094410441";

        $numb1 = (string)$numb;
        $post = array('number' => $numb1, "text" => $chat_message->pre, 'token' => 'e575949feaea3f032eef6d6fc719e709', 'instance' => 'biotech');

        $response = $this->sendText($post);

        return redirect(url('admin/exhibitions/'.$data->p_id))->with(['message'=>' Generated Successfully','alert-type'=>'success']);


    }
    public function save(Request $request)
    {
        $log=new Log();
        $log->user_id=Auth::user()->id;
        $log->value=$request->data;
        $log->image=$request->img;
        $log->type="Exhibition Visitor";
        $log->status="Comment";
        $log->ref_id=$request->id;
        $log->save();
        return $log;
    }

    public function change_status(Request $request)
    {
        $id=$request->id;
        $data = ExhibitionDetail::findOrFail($id);



            if($request->status == 2){
                $data->status = 2;
            }elseif($request->status == 3){
//                $data->assign_id=0;
                $data->status = 3;
            }else{
                $data->status = $request->status;
            }

        $data->save();
        return redirect(url('admin/exhibitions/' . $data->p_id))->with(['message' => 'SucessFully Change Status', 'alert-type' => 'success']);
    }

    //
}
