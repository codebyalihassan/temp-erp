<?php

namespace App\Http\Controllers\API\US;

use App\Http\Controllers\Controller;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Repositories\OrderFromErpToBiotechRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;


class CustomerOrderController extends Controller
{

    public function __construct(OrderFromErpToBiotechRepository $orderFromErpToBiotechRepository)
    {
        $this->order_from_erp_to_biotech=$orderFromErpToBiotechRepository;
    }
    public function show($id)
    {

        $customer_order = UsCustomerOrder::with(['order_takingDetail' => function ($query) {
            $query->with(['job_process' => function ($query1) {
                $query1->with('job_processName');
            }]);
        }])->with('usOrderImg')
            ->where('ref_order_id', $id)->first();
        if ($customer_order != null) {


            if ($customer_order->type == 1) {
                $html = view('vendor.voyager.us_customer_order.mylor_pdf', compact('customer_order'));

            } else {
                $html = view('vendor.voyager.us_customer_order.folding_pdf', compact('customer_order'));
            }
//    dd($html);
            $html2 = $html;
            return $html2;
        } else {
            return "invalid";
        }


        //        dd($order_taking);
//        $job_processes=BasePrice::where('type','finshing')->orwhere('type','finshing-1')->orwhere('type','finshing-emb')->orwhere('type','printing')->get();
    }

    public function getProducts(Request $request)
    {

        $validator =Validator::make($request->all(), [
            'product' => 'required',
        ]);
        if($validator->fails())
        {
            return response()->json([
                'data'=>false,
                'response'=>null,
                'message'=>'Not Authorized'
            ],400);
        }

        $order_images=UsCustomerOrderImg::where('status',1)->whereIn('type',[2])->get();
        return response()->json([
            'data'=>true,
            'response'=>$order_images,
            'message'=>'Products List'
        ],200);
    }

    public function updateQueryFromOrderForm(Request $request)
    {
        $payload=$request->all();
        $order_id=$payload['order_id'];

        $order = UsCustomerOrder::with('detail.invoice_detail')->where('id', $order_id)->first();

        $json_response = null;

        if ($order->country==1) {

            if (isset($order->order_takingDetail[0]->invoice_detail->json) && json_decode($order->order_takingDetail[0]->invoice_detail->json)->type == 1) //folding carton only goes to biotech
            {
                $json_response = $this->order_from_erp_to_biotech->sendOrderToBiotech($order);
                if(isset($json_response['data'])  && $json_response==true)
                {
                    return response()->json(['data'=>true,'message'=>'query updated']);
                }else{
                    return response()->json(['data'=>false,'message'=>'query not updated']);
                }

            }

        }else{
            return response()->json(['data'=>false,'message'=>'Coutnry or Type Do not matched']);
        }



    }
}
