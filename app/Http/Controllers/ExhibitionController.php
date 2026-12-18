<?php

namespace App\Http\Controllers;

use App\Dictionary;
use App\Exhibition;
use App\ExhibitionDetail;
use App\ExhibitionProductCategory;
use App\Log;
use App\Models\ExhibitionDetailStatus;
use App\Models\User;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Carbon\Carbon;
use Google\Cloud\Vision\V1\Image;
use Google\Cloud\Vision\V1\ImageAnnotatorClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Swift_Mailer;
use Swift_Message;
use Swift_SmtpTransport;
use App\Models\WhatsapiNumber;
use App\Models\WhatsappGroup;
use App\Models\WhatsappGroupDetail;


class ExhibitionController extends Controller
{

    use Whatsapp;

    public function index()
    {
        /*        $transport = (new Swift_SmtpTransport('smtp-relay.sendinblue.com', 465, 'ssl'))
                    ->setUsername('amran6421@gmail.com')
                    ->setPassword('SChaIcKL7t51syNz');

                $mailer = new Swift_Mailer($transport);
                $message = (new Swift_Message('Welcome to Transactional Mail'))
                    ->setfrom(['olivia@print247.us' => 'Olivia Kenzi'])
        //                ->setto(['amran6421@gmail.com','olivia@print247.us','hkashifarshad@gmail.com','ceo@biotechprint.com','hazel.iris@print247us.com','seoprint247@gmail.com'])
                    ->setto(['amran6421@gmail.com','hkashifarshad@gmail.com','seoprint247@gmail.com'])
                    ->setBody(" <p>Thank you for showing your interest in Print 247. Us</p><p>The details provided by you have been noted at our end</p><p>Soon you will be contacted back by one of the representatives with the quote, and other details that you require.</p>", 'text/html');


                $result = $mailer->send($message);*/


//        $apiKey = '';
//        $sg = new \SendGrid($apiKey);
//        $email = new \SendGrid\Mail\Mail();
//        $email->setFrom("email@biztekapps.com", "From Name");
//        $email->setSubject("Subject");
//        $email->addTo("amran6421@gmail.com", "Asad");
//        $email->addContent("text/plain", "Body");
//        try {
//            $response = $sg->send($email);
//            print $response->statusCode();
//            print_r($response->headers());
//            print $response->body();
//            dd('as');
//        } catch (Exception $e) {
//            echo 'Caught exception: ',  $e->getMessage(), "\n";
//        }

//        dd('as');
//        $exhibition=ExhibitionDetail::where('status_message',0)->first();
//dd($exhibition);
        $data = Exhibition::all();
        $date = date('Y-m-d');
        $data1 = [];
        $data2 = [];
        $data3 = [];
        foreach ($data as $key => $dt) {
//    dd($dt);
            if ($dt->end >= $date && $dt->from <= $date) {
                $data1[] = $dt;
            }
            if ($dt->end < $date && $dt->from < $date) {
                $data2[] = $dt;
            }
            if ($dt->end > $date && $dt->from > $date) {
                $data3[] = $dt;
            }


        }
//        dd($data1,$data2,$data3);

        return view('vendor.voyager.exhibition.browse', compact('data1', 'data2', 'data3'));
    }

    public function create()
    {

        $exi_product_cat = ExhibitionProductCategory::all();
        return view('vendor.voyager.exhibition.create', compact('exi_product_cat'));
    }

    public function store(Request $request)
    {
//        dd($request->all());
        $exhibition = new Exhibition();
        $exhibition->name = $request->name;
        $exhibition->from = $request->start_date;
        $exhibition->end = $request->end_date;
        $exhibition->status = $request->status;
        $exhibition->logo = $request->img;
        $exhibition->cat_id = $request->cat_id;
        $exhibition->address = $request->address;
        $exhibition->save();

//        $userid=["11","15","13"];
        $userid=[];

        foreach ($userid as $id) {
            $user=User::find($id);


            $group = new WhatsappGroup();

            $group->name = "$request->name _ $user->name";
            $group->display_name = "$request->name _ $user->name";
            $group->description = $request->description;
            $group->save();

            $whatnumber=WhatsapiNumber::where('mobile_no',@$user->phone)->first();

//        dd($request->contact_id);
            $number = array();
                $detail = new  WhatsappGroupDetail();
                $detail->contact_id = $whatnumber->id;
                $detail->group_id = $group->id;
                $detail->contact_name = $whatnumber->name;
                $number[0] = $whatnumber->mobile_no;
                    $detail->user_id = $user->id;
                    $detail->user_name =$user->name;
                $detail->approval_right = 0;
                $detail->save();

            $group_response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post('http://whatsapi.co.uk/api/createGroup', [
                "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                "instance" => "print247",
                "groupName" => $group->display_name,
//                    "groupName" => @$user->name . "- Exhibition Print247",
//                    "numbers" => [@$user->phone]
                "numbers" => $number
            ]);

            $group->description = $group_response->json()['gid']['user'];
            $group->save();

        }

//        $custom_participents = User::whereIn('id', [3, 18, 19])->pluck('phone')->toArray();
//        $group_response = Http::withHeaders([
//            'Content-Type' => 'application/json',
//            'Accept' => 'application/json',
//        ])->post('http://whatsapi.co.uk/api/createGroup', [
//            "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
//            "instance" => "print247",
//            "groupName" =>   $request->name,
////                    "groupName" => @$user->name . "- Exhibition Print247",
////                    "numbers" => [@$user->phone]
//            "numbers" => $custom_participents
//        ]);
//        $exhibition->whatsapp_group_id=$group_response->json()['gid']['user'];
//        $exhibition->save();


        return redirect(url('admin/exhibitions'));
    }

    public function edit($id)
    {
        $data = Exhibition::find($id);
        $exi_product_cat = ExhibitionProductCategory::all();
        return view('vendor.voyager.exhibition.edit', compact('data', 'exi_product_cat'));
        //
    }

    public function show($id)
    {
        $salerep=User::whereHas('roles', function ($q) {
            $q->where('name','active_agents');
        })->get();
//        dd($salerep);
        $exhibitions=ExhibitionDetail::with('status_name')->orderBy("id", "desc")->where('p_id', $id)->get();
        $group=ExhibitionDetail::with('status_name')->where('group_id',null)->where('whatsApp_no','!=',null)->orderBy("id", "desc")->where('p_id', $id)->get();
        $no_group=ExhibitionDetail::with('status_name')->where('group_id',null)->where('whatsApp_no',null)->orderBy("id", "desc")->where('p_id', $id)->get();
        $not_assign=ExhibitionDetail::with('status_name')->where('assign_id',null)->orderBy("id", "desc")->where('p_id', $id)->get();
        $assign=ExhibitionDetail::with('status_name')->where('assign_id','!=',null)->orderBy("id", "desc")->where('p_id', $id)->get();
        $reassign=ExhibitionDetail::with('status_name')->where('assign_id',0)->orderBy("id", "desc")->where('p_id', $id)->get();



        if (Auth::user()->hasRole('sales')) {
            $exhibitions = ExhibitionDetail::with('status_name')->orderBy("id", "desc")->where('p_id', $id)->where('assign_id', Auth::user()->id)->get();
            $group = ExhibitionDetail::with('status_name')->where('group_id',null)->where('whatsApp_no','!=',null)->orderBy("id", "desc")->where('p_id', $id)->where('assign_id', Auth::user()->id)->get();
            $no_group = ExhibitionDetail::with('status_name')->where('group_id',null)->where('whatsApp_no',null)->orderBy("id", "desc")->where('p_id', $id)->where('assign_id', Auth::user()->id)->get();
            $not_assign = ExhibitionDetail::with('status_name')->where('assign_id',null)->orderBy("id", "desc")->where('p_id', $id)->where('assign_id', Auth::user()->id)->get();
            $assign=ExhibitionDetail::with('status_name')->where('assign_id','!=',null)->orderBy("id", "desc")->where('p_id', $id)->where('assign_id', Auth::user()->id)->get();
            $reassign=ExhibitionDetail::with('status_name')->where('assign_id',0)->orderBy("id", "desc")->where('p_id', $id)->where('assign_id', Auth::user()->id)->get();
        }
        $status = ExhibitionDetailStatus::where('active', 1)->get();

        return view('vendor.voyager.exhibition_detail.browse', compact( 'exhibitions','group','no_group','not_assign','status','assign','reassign','salerep'));
    }

    public function update(Request $request, $id)
    {
        $exhibition = Exhibition::find($id);
        $exhibition->name = $request->name;
        $exhibition->from = $request->start_date;
        $exhibition->end = $request->end_date;
        $exhibition->status = $request->status;
        $exhibition->cat_id = $request->cat_id;
        if ($request->img) {
            $exhibition->logo = $request->img;

        }
        $exhibition->address = $request->address;
        $exhibition->save();
        return redirect(url('admin/exhibitions'));

    }

    public function api_browse_api()
    {
        $data = Exhibition::where('status', 1)->get();

        foreach ($data as $ex) {
            if ($ex->cat_id == null) {
                $ex->cat_id = "";
            }

        }

        return $data;

    }

    public function api_exhibition(Request $request, $id)
    {

//        dd($id);
        $data = Exhibition::find($id);
        $count = ExhibitionDetail::where('p_id', $id)->count() + 1;

        return view('exhibition_from', compact('data', 'count'));

    }

    public function api_exhibition_api_new(Request $request, $id)
    {

//        dd($id);


//        $response = Http::get('https://www.biotechpackages.com/odoo/cur.php');
//
//        print_r($response);
//        exit();
//        dd($response);
//
//            $data=[];
//            $data[]=$_SERVER;
//            $data[]=$request->ip();
//
//        return $data;

        $data = Exhibition::with("ex_product_category", "ex_product")->find($id);
        $paginate = 20;


//        $data->ex_visitors=ExhibitionDetail::where("p_id",$id)->paginate(20);


        $ex_visitors = ExhibitionDetail::orderBy('id', 'DESC')->where("p_id", $id);
        if ($request->query_string != null) {


            $query_string = $request->query_string;


            $ex_visitors = $ex_visitors->where(function ($query) use ($query_string) {
                $query->orwhere('name', 'LIKE', $query_string . '%')->orwhere('email', 'LIKE', $query_string . '%');
            });
        }


        if ($request->tab == "2") {
            $ex_visitors = $ex_visitors->where('vf_status', 'incomplete');
            $paginate = 1000;
        } else if ($request->tab == "3") {
            $ex_visitors = $ex_visitors->where('vf_status', 'complete');
        }


        $ex_visitors = $ex_visitors->paginate($paginate);


        $data->ex_visitors = $ex_visitors;


//        $exvisitor=ExhibitionDetail::where("p_id",9)->paginate(5);


        foreach ($data->ex_visitors as $vistor) {


            $representative_name = User::where('id', $vistor->assign_id)->first();
            $vistor->sale_representative = @$representative_name->name;

            $vistor->contact_by = json_decode($vistor->contact_by, true);

            $vistor->position_in_company = json_decode($vistor->position_in_company, true);
            $vistor->notes = json_decode($vistor->notes, true);
            $vistor->interested_products = json_decode($vistor->interested_products, true);
            $vistor->product_category = json_decode($vistor->product_category, true);
            $vistor->sample_to_customer = json_decode($vistor->sample_to_customer, true);
            $vistor->sample_from_customer = json_decode($vistor->sample_from_customer, true);
            $vistor->is_important = $vistor->is_important == 1 ? true : false;


        }


        $dt['exhibition'] = $data;
        $dt['count'] = count($data->ex_visitors);
        $total=ExhibitionDetail::where('p_id',$id)->count();
        $dt['total_count'] =$total;

        return $dt;

    }


    public function api_exhibition_api(Request $request, $id)
    {

//        dd($id);
        $data = Exhibition::with("ex_product_category", "ex_product", "ex_visitors")->find($id);
//        $data->ex_visitors=ExhibitionDetail::where("p_id",$id)->paginate(5);
////        $exvisitor=ExhibitionDetail::where("p_id",9)->paginate(5);

//        dd($exvisitor);


//        foreach ($data->ex_visitors as $vistor) {
//            $vistor->contact_by = json_decode($vistor->contact_by, true);
//            $vistor->position_in_company = json_decode($vistor->position_in_company, true);
//            $vistor->notes = json_decode($vistor->notes, true);
//            $vistor->interested_products = json_decode($vistor->interested_products, true);
//            $vistor->product_category = json_decode($vistor->product_category, true);
//            $vistor->sample_to_customer = json_decode($vistor->sample_to_customer, true);
//            $vistor->sample_from_customer = json_decode($vistor->sample_from_customer, true);
//
//
//        }


        $dt['data'] = $data;
        $dt['count'] =0;
        return $dt;

    }

    public function api_store(Request $request)
    {
//        dd($request->all());
        $exhibition = new ExhibitionDetail();
        $exhibition->name = $request->name;
        $exhibition->p_id = $request->p_id;
        $exhibition->email = $request->email;
        $exhibition->phone_number = $request->phone;
        $exhibition->image = $request->front;
        $exhibition->back_image = $request->back;
        $exhibition->business_address = $request->address;
        $exhibition->company_name = $request->company_name;
        $exhibition->save();

        $ex = Exhibition::find($request->p_id);


        $transport = (new Swift_SmtpTransport('mail.print247.us', 465, 'ssl'))
            ->setUsername('contact@print247.us')
            ->setPassword('s?I@NEW&cwTk');

        $mailer = new Swift_Mailer($transport);

        $message = (new Swift_Message('Introduction to Print247 - A Solution for Your Brands Packaging!'))
            ->setfrom(['contact@print247.us' => 'Print247 Sale Team'])
            ->setto(['amran6421@gmail.com', $exhibition->email])
            ->setBody('Hello Customer! Print247 is a leading provider of custom packaging and mylar bags in the United States. We focus on providing high-quality, durable, and reliable packaging solutions to meet the unique needs of our customers. We offer a wide range of custom packaging options, including mylar bags that can be customized to your specific needs. Our team of experienced designers and printers will work with you to create a custom design that reflects your brands personality. Print247 sets itself apart by using the finest materials and the latest printing technology to create premium packaging solutions that protect your products and enhance your brand image. We are committed to always providing excellent customer service and delivering custom packaging solutions on time. We can be your reliable and trustworthy custom packaging and mylar bags supplier, listening to your needs and making suggestions because your satisfaction and success are our number one priority. If you have any questions or would like to place an order, we look forward to serving you soon.
        Thanks!', 'text/html');


        $result = $mailer->send($message);

        $chat_message = new ChatMessage();
        $chat_message->boldHeader('Exhibition');
        $chat_message->bold($ex->name);
        $chat_message->nline();
        $chat_message->dotline();
        $chat_message->bold('Name:');
        $chat_message->detail($request->name);

        $chat_message->nline();
        $chat_message->bold('Date:');
        $chat_message->detail(date('d-M-Y', strtotime($exhibition->created_at)));

        $chat_message->nline();
        $chat_message->bold('Email:');
        $chat_message->detail($request->email);
        $chat_message->nline();
        $chat_message->bold('Company Name:');

        $chat_message->detail($request->company_name);
        $chat_message->nline();
        $chat_message->bold('Address:');
        $chat_message->detail($request->address);
        $chat_message->nline();


        $post = array(
            'groupId' => $ex->whatsapp_group_id,

            "text" => $chat_message->pre,
            'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8',
            'instance' => 'print247'
        );
//        $response = $this->sendTextGroup($post);


        $btn_arr = [

            [
                "text" => "View Detail"
            ],
        ];
        $post = array('buttons' => $btn_arr, 'number' => $ex->whatsapp_group_id . '@g.us', "useTemplateButtons" => true, "text" => $chat_message->pre, 'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8', 'instance' => 'print247');
        $msg_response = $this->sendMessageOptions($post);


//        die('Sent Successfully');

        dd($ex->whatsapp_group_id);

//        dd('as');
        return redirect(url('exhibition_detail/' . $request->p_id))->with(['message' => ' Generated Successfully', 'alert-type' => 'success']);;

    }

    public function api_store_api(Request $request)
    {
        \Log::info(@$request->all());

//        dd($request->all());
//        try {
        $group_id = null;
        $exhibition = ExhibitionDetail::where('v_id', $request->v_id)->first();
            if (isset($request->shouldCreateGroup) && $request->shouldCreateGroup ) {
                $representative = User::where('id', $request->saleReprestativeId)->first();
                if (@$request->companyName) {
                    $group_name = "$request->companyName - Print247";
                }
                if (@$request->f_name) {
                    $group_name = "$request->f_name - Print247";
                } else {
                    $group_name = "Print247";

                }
//            $group_name=@$request->companyName!=null ? @$request->companyName . "- Print247" : @$request->f_name . "- Print247";
                $group_response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->post('http://whatsapi.co.uk/api/createGroup', [
                    "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                    "instance" => "print247",
                    "groupName" => $group_name,
                    "numbers" => [@$representative->phone]
                ]);
                \Log::info(@$group_name);
                \Log::info(@$group_response->json());
                \Log::info(@$request->companyName);
                \Log::info(@$request->f_name . "- Print247");
                \Log::info(@$request->all());

                $group_id = $group_response->json()['gid']['user'];

                $message_response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->post('http://whatsapi.co.uk/api/sendMessageGroup', [
                    "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                    "instance" => "print247",
                    "groupId" => $group_id,
                    "text" => @$request->whatsApp_no,
                ]);
                $user = User::select('id', 'phone')->whereHas('role', function ($q) {
                    $q->where('name', 'sales');
                })->get();
                if($request->p_id!="11") {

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
                }
                $add_response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->post('http://whatsapi.co.uk/api/addParticipant', [
                    "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                    "instance" => "print247",
                    "groupId" => $group_id,
                    "participantId" => @$request->whatsApp_no,
                ]);


            }

        if (!$exhibition) {
            $exhibition = new ExhibitionDetail();
        }

        if (isset($exhibition->create_whatsapp_group) && $exhibition->create_whatsapp_group != null) {

            //run on 2nd and 3rd  step

            $exhibition->create_whatsapp_group = $exhibition->create_whatsapp_group;
            $exhibition->group_id = $exhibition->group_id;


        } else {

            //run on 1st step

            if ($request->shouldCreateGroup) {
                $exhibition->create_whatsapp_group = 1;
                $exhibition->group_id = $group_id;

            } else {
                $exhibition->create_whatsapp_group = 0;
                $exhibition->group_id = $group_id;

            }
        }
if($request->front_img_url==null){
    $exhibition->front_img_url="https://firebasestorage.googleapis.com/v0/b/exhibitions-b3fe8.appspot.com/o/nocardpic%2Fno-photo-available.png?alt=media&token=f7a96ba3-dfb6-401c-8d44-1ade8fff22ec";
}else{
    $exhibition->front_img_url=$request->front_img_url;

}
        if (isset($request->is_important) && $request->is_important != false) {
            $exhibition->is_important = 1;
        }else{
            $exhibition->is_important = 0;
        }
        $exhibition->phone_number = $request->phone_number;
        $exhibition->v_id = $request->v_id;
        $exhibition->company_name = @$request->companyName;
        $exhibition->p_id = $request->p_id;
//        $exhibition->front_img_url = @$request->front_img_url!=null ? @$request->front_img_url : 'https://firebasestorage.googleapis.com/v0/b/exhibitions-b3fe8.appspot.com/o/nocardpic%2Fno-photo-available.png?alt=media&token=f7a96ba3-dfb6-401c-8d44-1ade8fff22ec';
        $exhibition->back_img_url = $request->back_img_url;
        $exhibition->back_img_url = $request->back_img_url;
        $exhibition->front_img_AI_data = $request->front_img_ai_data;
        $exhibition->back_img_ai_data = $request->back_img_ai_data;
        $exhibition->f_name = $request->f_name;
        $exhibition->l_name = $request->l_name;
        $exhibition->name = $request->name;
        $exhibition->email = $request->email;
        $exhibition->company_address = $request->company_address;
        $exhibition->mobile_no = $request->mobile_no;
        $exhibition->whatsApp_no = $request->whatsApp_no;
        $exhibition->position_in_company = json_encode($request->position_in_company);

        $exhibition->contact_by = json_encode($request->contact_by);

        $exhibition->refer_status = $request->refer_status;
        $exhibition->r_name = $request->r_name;
        $exhibition->r_mobile = $request->r_mobile;
        $exhibition->lat = $request->lat;
        $exhibition->lng = $request->lng;
        $exhibition->step_no = $request->step_no;
        $exhibition->vf_status = $request->vf_status;
        $exhibition->notes = json_encode($request->notes);

        $exhibition->interested_products = json_encode($request->interested_products);
        $exhibition->product_category = json_encode($request->product_category);
        $exhibition->sample_to_customer = json_encode($request->sample_to_customer);
        $exhibition->sample_from_customer = json_encode($request->sample_from_customer);
        $exhibition->r_email = $request->r_email;
        $exhibition->user_id = $request->user_id;
        if ($request->saleReprestativeId) {
            $exhibition->assign_id = $request->saleReprestativeId;
        }
        $exhibition->save();

        if ($request->saleReprestativeId) {

            $user = User::find($request->saleReprestativeId);

            $log = new Log();
            $log->user_id = $request->user_id;
            $log->value = "Assign to " . $user->name;
            $log->type = "Exhibition Visitor";
            $log->status = "Assign";
            $log->ref_id = $exhibition->id;
            $log->save();
            if (isset($request->shouldCreateGroup) && $request->shouldCreateGroup) {

            } else {
                $chat_message = new ChatMessage();
                $chat_message->boldHeader('Assign Alert');
                $chat_message->bold('Print247.us LLC ');
                $chat_message->nline();
                $chat_message->dotline();
                $chat_message->bold('New Visitor Assigned');
                $chat_message->dotline();
                $chat_message->bold('Name: ' . $exhibition->name);

                $numb = $user->phone;
//            $numb = "923094410441";

                $numb1 = (string)$numb;
                $post = array('number' => $numb1, "text" => $chat_message->pre, 'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8', 'instance' => 'print247');

                $response = $this->sendText($post);
            }


        }

        if ($exhibition->vf_status == "complete") {

            $log = new Log();
            $log->user_id = $request->user_id;
            $log->value = "New Visitor Created";
            $log->type = "Exhibition Visitor";
            $log->status = "Visitor Created";
            $log->ref_id = $exhibition->id;
            $log->save();


        }


        return 1;


    }

    public
    function api_store_api_old(Request $request)
    {

        try {
            $exhibition = new ExhibitionDetail();
            $exhibition->name = $request->name;
            $exhibition->p_id = $request->p_id;
            $exhibition->email = $request->email;
            $exhibition->phone_number = $request->phone;
            $exhibition->image = $request->front;
            $exhibition->back_image = $request->back;
            $exhibition->business_address = $request->address;
            $exhibition->company_name = $request->company_name;
            $exhibition->save();

            $ex = Exhibition::find($request->p_id);


            $transport = (new Swift_SmtpTransport('mail.print247.us', 465, 'ssl'))
                ->setUsername('contact@print247.us')
                ->setPassword('s?I@NEW&cwTk');

            $mailer = new Swift_Mailer($transport);

            $message = (new Swift_Message('Welcome to Print247'))
                ->setfrom(['contact@print247.us' => 'Print247 Sale Team'])
                ->setto(['amran6421@gmail.com', $exhibition->email])
                ->setBody($exhibition, 'text/html');


            $result = $mailer->send($message);

            $chat_message = new ChatMessage();
            $chat_message->boldHeader('Exhibition');
            $chat_message->bold($ex->name);
            $chat_message->nline();
            $chat_message->dotline();
            $chat_message->bold('Name:');
            $chat_message->detail($request->name);

            $chat_message->nline();
            $chat_message->bold('Date:');
            $chat_message->detail(date('d-M-Y', strtotime($exhibition->created_at)));

            $chat_message->nline();
            $chat_message->bold('Email:');
            $chat_message->detail($request->email);
            $chat_message->nline();
            $chat_message->bold('Company Name:');

            $chat_message->detail($request->company_name);
            $chat_message->nline();
            $chat_message->bold('Address:');
            $chat_message->detail($request->address);
            $chat_message->nline();


            $post = array(
                'groupId' => $ex->whatsapp_group_id,

                "text" => $chat_message->pre,
                'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8',
                'instance' => 'print247'
            );
//        $response = $this->sendTextGroup($post);


            $btn_arr = [

                [
                    "text" => "View Detail"
                ],
            ];
            $post = array('buttons' => $btn_arr, 'number' => $ex->whatsapp_group_id . '@g.us', "useTemplateButtons" => true, "text" => $chat_message->pre, 'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8', 'instance' => 'print247');
            $msg_response = $this->sendMessageOptions($post);


//        die('Sent Successfully');

//        dd($ex->whatsapp_group_id);

            $data = "success";
            return $data;
        } catch (\Exception $e) {
            return $e;
        }

    }

    public
    function exhibitions_view($id)
    {
        $data = ExhibitionDetail::find($id);
        return view('exhibition_view', compact('data'));

    }


    public
    function ex_dictionary($key)

    {
        if ($key == "all") {
            $data = Dictionary::all();
            if (count($data) > 0) {


                return $data;
            } else {
                return "Record Not Found";
            }


        } else {
            $data = Dictionary::where('name', $key)->first();
            if ($data) {


                $data->data = json_decode($data->data, true);


                return $data;
            } else {
                return "Record Not Found";
            }
        }


    }

    public
    function getSaleRepresentative($exhibition_id)
    {
        $user = User::select('id', 'name')->whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
//            foreach ($user as $key=>$dt) {
//                if (@$dt->role->name == "sales") {
//
//                } else {
//
//                    unset($user[$key]);
//                }
//            }


        foreach ($user as $key11 => $us) {


            $data = ExhibitionDetail::where('assign_id', $us->id)->where('p_id', $exhibition_id)->count();

            $us->name = "$us->name ( $data )";

        }

        return response($user);
    }

    public
    function getCustomerCardData(Request $request)
    {
        $image_string = @$request->imgbase64;
        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . storage_path('app/credentials/google-card.json'));
        $phone = '';
        $website = '';
        $address = '';
        $name = '';
        $email = '';
        $result = [];

        $decoded_data = base64_decode(substr($image_string, strpos($image_string, ',') + 1));


        $imageAnnotator = new ImageAnnotatorClient();


        $imageData = base64_decode($image_string);
        $image = (new Image())
            ->setContent($imageData);


        $response = $imageAnnotator->documentTextDetection($image);
        $labels = $response->getFullTextAnnotation();


        $regex = "/([a-zA-Z]+[ \t]+[a-zA-Z]+)|([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/";
        $phone_pattern = '/(\+?1[-. ]?)?\(?\d{3,4}\)?[- ]?\d{3,4}[- ]?\d{4}/';
        $address_pattern = '/\b\d{4,5}\b.*?(AK|AL|AR|AZ|CA|CO|CT|DC|DE|FL|GA|HI|IA|ID|IL|IN|KS|KY|LA|MA|MD|ME|MI|MN|MO|MS|MT|NC|ND|NE|NH|NJ|NM|NV|NY|OH|OK|OR|PA|RI|SC|SD|TN|TX|UT|VA|VT|WA|WI|WV|WY|US|street|block|avenue)\b/i';
        $website_pattern = '/((?:https?:\/\/)?(?:www\.)?(?:[\w-]+\.[\w]{2,}|\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3})(?:\/[\w-]*)*(?:\?.*)?(?:#\S*)?)/';


        if (preg_match_all($phone_pattern, $labels->getText(), $phone_matches)) {
            if (!empty($phone_matches[0])) {
                foreach ($phone_matches[0] as $rec) {
                    $phone .= $rec . '  ';

                }
            }


        }
        if (preg_match_all($website_pattern, $labels->getText(), $website_matches)) {


            if (!empty($website_matches[0])) {
                foreach ($website_matches[0] as $rec) {
                    $website .= $rec . '  ';

                }
            }
        }

        if (preg_match_all($address_pattern, $labels->getText(), $address_matches)) {

            if (!empty($address_matches[0])) {
                foreach ($address_matches[0] as $rec) {
                    $address .= $rec . '  ';

                }
            }


        }

        if (preg_match_all($regex, $labels->getText(), $matches)) {
            $names = $matches[1];
            $emails = $matches[2];

            if (!empty($names)) {
                foreach ($names as $rec) {
                    $name .= $rec . '  ';

                }
            }

            if (!empty($emails)) {

                foreach ($emails as $rec) {
                    $email .= $rec . '  ';
                }
            }
        }
        $result = ['Name' => @$name, 'Email' => @$email, 'Address' => @$address, 'Phone' => @$phone, 'website' => @$website];
        return $result;


    }

    public function addSalesePersonToGroup()
    {

        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $users = [923150029928];
        foreach ($users as $user) {
//            if (isset($user->phone) && $user->phone != null){
            $group_response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post('http://whatsapi.co.uk/api/createGroup', [
                "token" => "ddd7547c6c757ad9882375e0fdc7e2b8",
                "instance" => "print247",
                "groupName" => "test - Exhibition Print247",
//                    "groupName" => @$user->name . "- Exhibition Print247",
//                    "numbers" => [@$user->phone]
                "numbers" => [923150029928]
            ]);

//            }

        }


    }


    //
}
