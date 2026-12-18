<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use App\Models\UsCity;
use App\Models\UsExhibition;
use App\Models\UsExhibitionLead;
use App\Models\WhatsappApiMessage;
use App\Models\WhatsappGroup;
use Doctrine\DBAL\Driver\IBMDB2\DB2Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use phpDocumentor\Descriptor\Tag\ReturnDescriptor;

class UsExhibitionLeadsController extends Controller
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

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    public function comment(Request $request,$lead_id){
       // dd($request->all(),$lead_id,array_filter($request->comments),json_encode($request->comments));
        $exhibition_lead=UsExhibitionLead::find($lead_id);

//        $exhibition_lead->company_name=$request->company_name;
//        $exhibition_lead->contact_person_name=$request->contact_person_name;
//        $exhibition_lead->office_number=$request->office_number;
//        $exhibition_lead->mobile_number=$request->mobile_number;
//        $exhibition_lead->email=$request->email;
//        $exhibition_lead->website=$request->website;
//        $exhibition_lead->address=$request->address;
//        $exhibition_lead->city=$request->city;
//        $exhibition_lead->zipcode=$request->zipcode;
//        $exhibition_lead->state=$request->state;
        $exhibition_lead->interested_in=json_encode($request->interested_in);
        $exhibition_lead->priority=($request->priority);
        $array=array_filter($request->comments);
        $exhibition_lead->comments=json_encode($array);
        $exhibition_lead->save();

        return redirect('admin/us-exhibition-leads/'.$exhibition_lead->exhibition_id)->with(['message'=>'Lead Added Successfully','alert-type'=>'success']);

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $front_check=0;
        $back_check=0;
        if ($request->hasFile('front_picture')) {
            $file = $request->file('front_picture');
            $timestamp = str_replace([' ', ':'], '-', Carbon::now()->toDateTimeString());
            $front_picture = $timestamp. '-' .$file->getClientOriginalName();
            $file->move(public_path().'/images/front_picture/', $front_picture);
            $front_check=1;
        }
        if ($request->hasFile('back_picture')) {
            $file = $request->file('back_picture');
            $timestamp = str_replace([' ', ':'], '-', Carbon::now()->toDateTimeString());
            $back_picture = $timestamp. '-' .$file->getClientOriginalName();
            $file->move(public_path().'/images/back_picture/', $back_picture);
            $back_check=1;
        }
        $exhibition_lead=new UsExhibitionLead();
        $exhibition_lead->exhibition_id=$request->exhibition_id;
        $exhibition_lead->company_name=$request->company_name;
        $exhibition_lead->contact_person_name=$request->contact_person_name;
        $exhibition_lead->office_number=$request->office_number;
        $exhibition_lead->mobile_number=$request->mobile_number;
        $exhibition_lead->email=$request->email;
        $exhibition_lead->website=$request->website;
        $exhibition_lead->address=$request->address;
        $exhibition_lead->city=$request->city;
        $exhibition_lead->zipcode=$request->zipcode;
        $exhibition_lead->state=$request->state;
        $exhibition_lead->interested_in=json_encode($request->interested_in);
        $exhibition_lead->priority=($request->priority);
        if($front_check == 1){
            $exhibition_lead->front_picture=($front_picture);
        }
        if ($back_check == 1){
            $exhibition_lead->back_picture=($back_picture);
        }
        $exhibition_lead->save();

     //  dd($exhibition_lead);
        $front_message=new ChatMessage();
//
        $front_message->boldHeader('BUSINESS LEAD ALERT (FRONT)');
        $front_message->dotline();
        $front_message->detail('Lead # ' .$exhibition_lead->id);
        $front_message->nline();
        $front_message->bold('Customer Name:');
        $front_message->detail($exhibition_lead->company_name);
        $front_message->nline();
        $front_message->dotline();

        $back_message=new ChatMessage();
        $back_message->boldHeader('BUSINESS LEAD ALERT (BACK)');
        $back_message->dotline();
        $back_message->detail('Lead # ' .$exhibition_lead->id);
        $back_message->nline();
        $back_message->bold('Customer Name:');
        $back_message->detail($exhibition_lead->company_name);
        $back_message->nline();
        $back_message->dotline();
       // dd($front_message,$back_message);
        $whatsapp_group=WhatsappGroup::where('name','image_to_code')->where('is_active',1)->first();
        $number=($whatsapp_group->groupDetails);


        try{

            foreach ($number as $key1=> $numb) {


                $mobile_no=($numb->number->mobile_no);

                $numb1=(string)$mobile_no;



                $f_post = array('groupId' => $numb1,"text"=>$front_message->pre,'token'=>'e575949feaea3f032eef6d6fc719e709','instance'=>'biotech');
                $b_post = array('groupId' => $numb1,"text"=>$back_message->pre,'token'=>'e575949feaea3f032eef6d6fc719e709','instance'=>'biotech');


                $f_msg_response = $this->sendTextGroup($f_post);
                $b_msg_response = $this->sendTextGroup($b_post);

                if ($numb->approval_right == 1 && @$f_msg_response->status == 'OK') {

                    $whatmessage=  new WhatsappApiMessage();
                    $whatmessage->object_id = $exhibition_lead->id;
                    $whatmessage->object_type = "lead_front_image";
                    $whatmessage->message_type = "lead_front_image_approval";
                    $whatmessage->message_id= $f_msg_response->id;
                    $whatmessage->approval_number= "923258578711";
                    $whatmessage->save();
                }
                if ($numb->approval_right == 1 && @$b_msg_response->status == 'OK') {

                    $whatmessage=  new WhatsappApiMessage();
                    $whatmessage->object_id = $exhibition_lead->id;
                    $whatmessage->object_type = "lead_back_image";
                    $whatmessage->message_type = "lead_back_image_approval";
                    $whatmessage->message_id= $b_msg_response->id;
                    $whatmessage->approval_number= "923258578711";
                    $whatmessage->save();
                }
                //   print_r($response->id);exit();
//                echo $response;





            }
        }catch (\Exception $e)
        {
            print_r($e);
        }

        return redirect('admin/us-exhibition-leads/'.$exhibition_lead->exhibition_id)->with(['message'=>'Lead Added Successfully','alert-type'=>'success']);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {

       $exhibition_id=$id;
       $us_exhibition=UsExhibition::with('exhibition_leads')->find($id);
       $leads_count=UsExhibitionLead::where('exhibition_id',$id)->count();
       return view('vendor.voyager.us-exhibition-leads.browse',compact('exhibition_id','us_exhibition','leads_count'));

    }

    public function view($id)
    {
       $lead=UsExhibitionLead::find($id);
       return view('vendor.voyager.us-exhibition-leads.read',compact('lead'));
    }

    public function create_leads($exhibition_id){
        $us_cities=UsCity::orderBy('id','desc')->get();

       return view('vendor.voyager.us-exhibition-leads.create',compact('us_cities','exhibition_id'));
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
