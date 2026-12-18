<?php

namespace App\Http\Controllers\API;


use App\Http\Controllers\Controller;
use App\Models\WhatsapiNumber;
use App\Models\WhatsappGroup;
use App\Traits\ChatMessage;
use App\Models\User;
use App\Models\WhatsappApiMessage;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;

class WhatsAppWebhookController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    use Whatsapp;
    public function index()
    {
        //
    }

    public function webhook_check (Request $request,$msgId,$approval_number)
    {

        $mobile_no="923415288798";

        $numb1=(string)$mobile_no;
        $post = array('number' => $numb1,"text"=>"test",'token'=>"e575949feaea3f032eef6d6fc719e709",'instance'=>'biotech');

        $response=$this->sendText($post);
        return 1;

        $pendingApprovalMessage=WhatsappApiMessage::where('message_id',$msgId)->where('approval_number',$approval_number)->where('response_status',0)->first();

//        return $pendingApprovalMessage;
        $token='e575949feaea3f032eef6d6fc719e709';
        if(@$pendingApprovalMessage->object_type  == 'general_gatepass' && $pendingApprovalMessage->message_type == 'general_gatepass_approval') {

            // dd($pendingApprovalMessage->general_gatepass);
            $gatepass=$pendingApprovalMessage->general_gatepass;

            $whatsapp_number=WhatsapiNumber::where('mobile_no',$approval_number)->first();

            $message= new ChatMessage();
            $message->boldHeader('Approval Alert');
            $message->detail('Local Gatepass #'.($gatepass->id.date('-m',strtotime($gatepass->created_at)))." approved Successfully");
            $message->nline();
            $message->detail('*Approved By:* '.strtoupper($whatsapp_number->name));

            $whatsapp_group=WhatsappGroup::where('name','testing')->where('is_active',1)->first();
            $number=($whatsapp_group->groupDetails);

            foreach ($number as $key1=> $numb)
            {

                $mobile_no=($numb->number->mobile_no);

                $numb1=(string)$mobile_no;
                $post = array('number' => $numb1,"text"=>$message->get_message(),'token'=>$token,'instance'=>'biotech');

                $response=$this->sendText($post);
            }

            $gatepass->approve="yes";
            $gatepass->save();

            $check=WhatsappApiMessage::where('object_id',$gatepass->id)->where("message_type",'general_gatepass_approval')->get();

            foreach ($check as $key=>$gatepass)
            {
                $gatepass->response_status=1;
                $gatepass->save();
            }


        }

        return ['status'=>200];

    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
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
        //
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
