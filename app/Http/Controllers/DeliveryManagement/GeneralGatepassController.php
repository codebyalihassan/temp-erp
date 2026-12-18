<?php

namespace App\Http\Controllers\DeliveryManagement;

use App\Models\Customer;
use App\Models\GeneralGatePass;
use App\Models\GeneralGatePassesDetail;

use App\Models\WhatsappApiMessage;
use App\Models\WhatsappGroup;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;


class GeneralGatepassController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    use Whatsapp;
    public function index()
    {

//        $items=GeneralGatePass::orderBy('id','desc')->get();
//        $factory= Factory::all();


            $items=GeneralGatePass::orderBy('id','desc')
                ->where('created_at', '>', (new \Carbon\Carbon)->submonths(8))
                ->get();
           // dd($items);

        return view('vendor.voyager.general-gate-passes.browse',compact('items'));
        //
    }

    public function duplicate($gatepass_id)
    {
        $max=GeneralGatePass::where('id',$gatepass_id)->max('print_times');
        $max_print_times=$max + 1;
        $general_gate_pass=GeneralGatePass::find($gatepass_id);
        $general_gate_pass->print_times=$max_print_times;




//        $message=new ChatMessage();
////
//        $message->boldHeader('LOCAL GATE PASS ALERT');
//        $message->dotline();
//        $message->detail('Local GatePass # ' .$general_gate_pass->id.date('-m',strtotime($general_gate_pass->date)));
//        $message->nline();
//        $message->detail('Date ' .date('d-m-Y',strtotime($general_gate_pass->date)));
//        $message->nline();
//        $message->bold('Ship To:');
//        $message->detail($general_gate_pass->to_name);
//        $message->nline();
//        $message->dotline();
//        $message->boldHeader('DESCRIPTION');
//
//        $total=0;
//        foreach($general_gate_pass->detail as $detail)
//        {
//
//            $message->detail($detail->item_name);
//            $message->nline();
//            $message->detail($detail->cart_qty);
//            $message->tabSpace();
//            $message->detail(strtoupper($detail->unit));
//
//            $total=$total+$detail->cart_qty;
//        }
//        $message->nline();
//        $message->bold('Total: ');
//        $message->space();
//        $message->detail($total);
//        $message->nline();
//        $message->dotline();
//        $message->bold('Created By: ');
//        $message->detail($general_gate_pass->user->name);
//        $message->nline();
//        $message->bold('Driver Name: ');
//        $message->detail($general_gate_pass->driver_name);
//        $message->nline();
//        $message->bold('Driver Mobile: ');
//        $message->detail($general_gate_pass->mobile);
//        $message->nline();
//        $message->bold('Remarks: ');
//        $message->detail($general_gate_pass->remarks);
//        $message->nline();
//
//
//
//
////        dd($message);
////        $number=['0'=>"923216427610",'1'=>"923453219119",'2'=>"923246406988",'3'=>"923000601746",'4'=>"923216415611",'5'=>"923219625366"];
//        $number=['0'=>"13322018452",'1'=>"923430305830"];
//
//
//
//        foreach ($number as $numb) {
//
//            $post = array('phone' => $numb,"body"=>$message->pre);
//
//
//            $token = '68da9acf-2a2f-4186-aee8-24ae1df5ec69';
//            header('Content-Type: application/json'); // Specify the type of data
//            $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
//            $post = json_encode($post); // Encode the data array into a JSON string
//
//            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json')); // Inject the token into the header
//            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
//            curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
//            curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
//            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
//            $result = curl_exec($ch); // Execute the cURL statement
//            curl_close($ch); // Close the cURL connection
//
//
//        }

        $general_gate_pass->save();

        return $general_gate_pass;

    }
    public function duplicate_get($gatepass_id)
    {
        $max=GeneralGatePass::max('print_times');
        $max_print_times=$max + 1;
        $gate_pass=GeneralGatePass::find($gatepass_id);


        return $gate_pass;

    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

        $id= GeneralGatePass::max('id');

        $mon=date('m').strtotime('');
        $do='GP'.'-'.sprintf('%03d',$id+1).'-'.$mon;

        $customer=Customer::all();

     $user=   Auth::user();

        return view('vendor.voyager.general-gate-passes.create',compact('do','customer','user'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */


    function delivery($idssss,$type,$branch)
    {



        $id=$idssss;
        $do=new DeliveryOrder();

        $do->job_card_id=$id;
        $do->delivery_type=$type;
        $do->save();


//        $status=ProductionReport::where('job_card_id',$id)->first();
////      dd($status);
//        $status->status=1;
//        $status->save();
//        $active=JobCard::find($id);
////        dd($active);
//        $active->complete_job=1;
//        $active->save();

        $gatepass =new GatePass();
        $gatepass->delivery_order_id=$do->id;
        $gatepass->gate_branch=$branch;
        $gatepass->save();
//        dd($status);
        return redirect('admin/production-status');
    }


    public function proceedDo(Request $request)
    {



        $id=$request->completeid;
        $branch = $request->gate_branch;

        $general_order=GeneralOrder::find($id);

        $general_order->g_order_status=1;
        $general_order->save();

        $type="general";
        $this->delivery($id,$type,$branch);


        return redirect('admin/general-orders/')->with('info','Order Created Successfully');


    }

    public function approve(Request $request)
    {
       $id=$request->proid;
       $gatepass=GeneralGatePass::find($id);
       $gatepass->approve='yes';
       $gatepass->save();




       return redirect('admin/general-gate-passes')->with(['message'=>'Gatepass Approved Successfully','alert-type'=>'success']);
    }


    /**
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function store(Request $request)
    {


//        dd($request->all());

        $item=$request->item_name;
        $item_detail=$request->item_detail;
        $cart_qty=$request->cart_qty;
        $total_qty=$request->total_qty;


        //  dd($item_detail[0]);


        $go_form =new GeneralGatePass();
        $go_form->user_id= Auth::user()->id;

        $go_form->to_name=$request->to;
        $go_form->status=0;




        $go_form->date=date('Y-m-d');
        $go_form->remarks=$request->remarks;
        $go_form->mobile=$request->mobile;
        $go_form->driver_name=$request->driver_name;


        $go_form->save();


        foreach ($item as $key => $items)
        {

            $unit="unit/".$key;
            $order_detail= new GeneralGatePassesDetail();
            $order_detail->general_gate_passes_id=$go_form->id;
            $order_detail->item_name=$items;
            $order_detail->item_detail=$item_detail[$key];
            $order_detail->cart_qty=$cart_qty[$key];
            $order_detail->unit=$request->$unit[0];

            $order_detail->save();



        }

        $total=0;


//        $number=['0'=>"13322018452",'1'=>"923430305830"];

        $message=new ChatMessage();
//
        $message->boldHeader('LOCAL GATE PASS ALERT');
        $message->dotline();
        $message->detail('Local GatePass # ' .$go_form->id.date('-m',strtotime($go_form->date)));
        $message->nline();
        $message->detail('Date ' .date('d-m-Y',strtotime($go_form->date)));
        $message->nline();
        $message->bold('Ship To:');
        $message->detail($go_form->to_name);
        $message->nline();
//        $message->bold('Factory:');
//        $message->detail($go_form->factory->new_name);
//        $message->nline();
        $message->dotline();
        $message->boldHeader('DESCRIPTION');

        $total=0;
        foreach($go_form->detail as $detail)
        {
            $message->boldHeader('➡️ '. $detail->item_name);
            $message->detail($detail->item_detail);
            $message->nline();

            $message->detail($detail->cart_qty .' '. strtoupper($detail->unit));


            $message->nline();

            $total=$total+$detail->cart_qty;
        }
        $message->nline();
        $message->bold('Total:');
        $message->space();
        $message->detail($total);
        $message->nline();
        $message->dotline();
        $message->bold('Created By:');
        $message->detail($go_form->user->name);
        $message->nline();
        $message->bold('Driver Name:');
        $message->detail($go_form->driver_name);
        $message->nline();
        $message->bold('Driver Mobile:');
        $message->detail($go_form->mobile);
        $message->nline();
        $message->bold('Remarks:');
        $message->detail($go_form->remarks);
        $message->nline();


//        $number=['0'=>"13322018452",'1'=>"923430305830"];

        $whatsapp_group=WhatsappGroup::where('name','testing')->where('is_active',1)->first();
        $number=($whatsapp_group->groupDetails);





        try{

            foreach ($number as $key1=> $numb) {


                $mobile_no=($numb->number->mobile_no);

                $numb1=(string)$mobile_no;

                $btn_arr = [

                    [
                        "id" => "1",
                        "text" => "Approve"
                    ],
                ];
                if ($numb->approval_right == 1){
                    $post = array('buttons' => $btn_arr,'number' => $numb1.'@c.us',"useTemplateButtons"=>true,"text"=>$message->pre,'token'=>'e575949feaea3f032eef6d6fc719e709','instance'=>'biotech');
                    $msg_response = $this->sendMessageOptions($post);
                }else{
                    $post = array('buttons' => $btn_arr,'number' => $numb1,"useTemplateButtons"=>true,"text"=>$message->pre,'token'=>'e575949feaea3f032eef6d6fc719e709','instance'=>'biotech');
                    $msg_response = $this->sendText($post);
                }




                if ($numb->approval_right == 1 && @$msg_response->status == 'OK') {

                    $whatmessage=  new WhatsappApiMessage();
                    $whatmessage->object_id = $go_form->id;
                    $whatmessage->object_type = "general_gatepass";
                    $whatmessage->message_type = "general_gatepass_approval";
                    $whatmessage->message_id= $msg_response->id;
                    $whatmessage->approval_number= $numb1;
                    $whatmessage->save();
                }
                //   print_r($response->id);exit();
//                echo $response;





            }
        }catch (\Exception $e)
        {
            print_r($e);
        }


        return redirect('admin/general-gate-passes/')->with(['message'=>'Gate Pass Created Successfully','alert-type'=>'success']);





    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public  function show_delivery($id)
    {
        $order = DeliveryOrder::find($id);

        $general_order=GeneralOrder::where('id','=',$order->job_card_id)->with('order_detail')->with('customer')->get();
        $total_cart=0;
        $total_pcs=0;
        foreach ($general_order[0]->order_detail as $orders)
        {
            $total_cart=$total_cart + $orders->cart_qty;
            $total_pcs=$total_pcs + $orders->total_qty;
        }





        $del = $general_order[0];



        $items=OrderDetail::where('general_order_id','=',$id)->get();

        //  dd($del->customer->city);
        $customer=Customer::all();

        return view('vendor.voyager.general-orders.view',compact('order' ,'del','general_order','total_pcs','total_cart','customer'));
    }


    public function show($id)

    {

        $general_gate_pass=GeneralGatePass::where('id','=',$id)->with('detail')->with('user')->first();




        $total_cart=0;
        $total_pcs=0;
        foreach ($general_gate_pass->detail as $order)
        {
            $total_cart=$total_cart + $order->cart_qty;
            $total_pcs=$total_pcs + $order->total_qty;
        }


        $del = $general_gate_pass;

        $items=GeneralGatePassesDetail::where('general_gate_passes_id','=',$id)->get();
        // dd($items);
        //  dd($del->customer->city);
        $customer=Customer::all();
//        $factory=Factory::all();
        $mon=date('m').strtotime('');
        $do='GP'.'-'.sprintf('%03d',$general_gate_pass->id).'-'.$mon;
        $user=   Auth::user();

        return view('vendor.voyager.general-gate-passes.detail_read',compact('general_gate_pass','do','items','user','total_cart','customer'));

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */



    public function generalorderUpdate(Request $request)
    {

        $id=$request->id;
        $po_number = $request->po_number;
        $c_id = $request->customer_id;
        $remarks = $request->order_remarks;

        $data=GeneralOrder::find($id);
        if($data)
        {
            $data->po_number = $po_number;
            $data->customer_id = $c_id;
            $data->order_remarks = $remarks;

            $data->save();
        }
    }

    public function edit($id)
    {

        $general_gate_pass=GeneralGatePass::where('id','=',$id)->with('detail')->with('user')->first();
        $total_cart=0;
        $total_pcs=0;
        foreach ($general_gate_pass->detail as $order)
        {
            $total_cart=$total_cart + $order->cart_qty;
            $total_pcs=$total_pcs + $order->total_qty;
        }


        $del = $general_gate_pass;

        $items=GeneralGatePassesDetail::where('general_gate_passes_id','=',$id)->get();
        // dd($items);
        //  dd($del->customer->city);
        $customer=Customer::all();
//        $factory=Factory::all();
        $mon=date('m').strtotime('');
        $do='GP'.'-'.sprintf('%03d',$general_gate_pass->id).'-'.$mon;
        $user=   Auth::user();

        return view('vendor.voyager.general-gate-passes.detail_browse',compact('general_gate_pass','do','items','user','total_cart','customer'));

    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */


    public function print_view($id)
    {

       $general_gate_pass = GeneralGatePass::with('detail')->with('user')->find($id);
       if ($general_gate_pass->approve == 'yes')
       {
           $general_gate_pass->status=1;
           $general_gate_pass->save();




           return view('vendor.voyager.general-gate-passes.general_gate_pass_content',compact('general_gate_pass'));

       }else
       {
           return redirect()->back()->with(['message'=>'gatepass not Approved','alert-type'=>'error']);

       }

    }


    public function update(Request $request, $id)
    {

        $item=$request->item_name;
        $item_detail=$request->item_detail;
        $cart_qty=$request->cart_qty;
//        $total_qty=array_sum($request->total_qty);
        $item_id=$request->item_id;


        //  dd($item_detail[0]);


        $go_form =GeneralGatePass::find($id);




        $go_form->to_name=$request->to;




        $go_form->remarks=$request->remarks;


        $go_form->save();

//dd($request->all());
foreach ($item as $key => $items)
        {
            $unit="unit/".$key;
            $order_detail=  GeneralGatePassesDetail::find($item_id[$key]);
            $order_detail->general_gate_passes_id=$go_form->id;
            $order_detail->item_name=$items;
            $order_detail->item_detail=$item_detail[$key];
            $order_detail->cart_qty=$cart_qty[$key];
            $order_detail->unit=$request->$unit[0];
            $order_detail->total_qty=null;
            $order_detail->save();



        }

        return back();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request,$id)
    {









        {
            GeneralGatePassesDetail::select('id')->where('general_gate_passes_id','=',$request->deleteid)->delete();
            GeneralGatePass::where('id','=',$request->deleteid)->delete();


            return redirect('admin/general-gate-passes')->with('danger','Deleted Scucessfully');



        }



    }
}
