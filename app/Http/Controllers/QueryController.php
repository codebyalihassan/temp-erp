<?php

namespace App\Http\Controllers;

use App\Log;
use App\Models\Customer;
use App\Models\LamitechBoard;
use App\Models\LamitechPattern;
use App\Models\Representative;
use App\Models\UsCustomerOrderImg;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Traits\order;

use Illuminate\Http\Request;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
class QueryController extends Controller
{
    use order;

    public function index()
    {
        $type = UsCustomerOrderImg::where('status',1)->select()->get()->groupBY('type');
        $customers = Customer::with('product')->where('type', 'usa')->get();
        $material = UsOrderMaterial::all();
        $sale_represents = Representative::where('type', 'us')->get();;
        $orderId = UsCustomerOrderLastest::max('ref_order_id');
        $data = array();
        $data["type"] = $type;
        $data["customers"] = $customers;
        $data["material"] = $material;
        $data["sale_represents"] = $sale_represents;
        $data["max_order_id"] = $orderId;

        return json_encode($data);
    }

    public function customer_store(Request $request)
    {
        if ($request->name) {
//        return 1;
            $biotech_customer = new Customer();

            $biotech_customer->setConnection('mysql2');


            $biotech_customer->name = $request->name;
            $biotech_customer->company_name = $request->company_name;
            $biotech_customer->address = $request->address;
            $biotech_customer->city = $request->city;
            $biotech_customer->zipcode = $request->zipcode;
            $biotech_customer->phone_no = $request->phone_no;
            $biotech_customer->email = $request->email;
            $biotech_customer->website = $request->website;
            $biotech_customer->state = $request->state;
            $biotech_customer->type = 'usa';
            $biotech_customer->save();

            $customer = new Customer();

            $customer->name = $request->name;
            $customer->company_name = $request->company_name;
            $customer->address = $request->address;
            $customer->city = $request->city;
            $customer->zipcode = $request->zipcode;
            $customer->phone_no = $request->phone_no;
            $customer->email = $request->email;
            $customer->website = $request->website;
            $customer->state = $request->state;
            $customer->currency_id = 2;
            $customer->country_id = 2;
            $customer->type = 'usa';
            $customer->biotech_id = $biotech_customer->id;
            $customer->save();

            return json_encode($customer);
        }
    }

    public function query_store(Request $request)
    {
//        dd($request->all());
//        return 1;
        try {
            if($request->customer_id) {
                $orderId = UsCustomerOrderLastest::max('ref_order_id');

                $order_taking = new UsCustomerOrderLastest();

                $orderform_id = $orderId + 1;
                $order_taking->ref_order_id = $orderform_id;
                $order_taking->job_date = $request->job_date;
//                $order_taking->expected_delivery_date = $request->expected_delivery_date;
                $order_taking->customer_id = $request->customer_id;
                $order_taking->sale_representative_id = $request->sale_representative_id;
                $order_taking->special_requirement = $request->special_requirement;
//        $order_taking->type = $request->type;
                $order_taking->save();

                foreach ($request->job_name as $key => $job_name) {


                    $order_taking_details = new UsCustomerOrderLatestDetails();
                    $order_taking_details->job_name = $job_name;
                    $order_taking_details->us_customer_order_id = $order_taking->id;
                    $order_taking_details->job_type = $request->job_type[$key];
                    $order_taking_details->board_id = $request->board_id[$key];

                    $order_taking_details->benchMark_sample = $request->benchMark_sample[$key];
                    $order_taking_details->dimension = json_encode($request->dimensionall[$key]);
                    $order_taking_details->image = $request->img[$key];
                    if (!empty($request->glass[$key])) {
                        $order_taking_details->glass = json_encode($request->glass[$key]);
                    }
                    if (!empty($request->cut[$key])) {
                        $order_taking_details->cut = json_encode($request->cut[$key]);
                    }
                    if (!empty($request->bossing[$key])) {
                        $order_taking_details->bossing = json_encode($request->bossing[$key]);
                    }
                    if (!empty($request->past[$key])) {
                        $order_taking_details->pasting = json_encode($request->past[$key]);


                    }
                    if (!empty($request->colour[$key])) {
                        $order_taking_details->first = json_encode($request->colour[$key]);
                    }


                    $order_taking_details->type = $request->type[$key];
                    $order_taking_details->color = $request->color[$key];
//            $order_taking_details->order_urgency = $request->order_urgency[$key];
//            $order_taking_details->child_resistant = $request->child_resistant[$key];
                    $order_taking_details->tear_notch = $request->tear_notch[$key];
                    $order_taking_details->zipper = $request->zipper[$key];
                    $order_taking_details->hanghole = $request->hanghole[$key];
                    $order_taking_details->hole = $request->hole[$key];

//            $order_taking_details->layer_no = $request->layer_no[$key];
//                    $order_taking_details->thickness = $request->thickness[$key];

                    $order_taking_details->unit = "mm";
                    $order_taking_details->sku_name = json_encode($request->sku_name[$key]);
                    $order_taking_details->sku_qty1 = json_encode($request->sku_qty1[$key]);
                    $order_taking_details->sku_qty2 = json_encode($request->sku_qty2[$key]);
                    $order_taking_details->sku_qty3 = json_encode($request->sku_qty3[$key]);
                    $order_taking_details->no_of_qty = $request->no_of_sku[$key];
                    if ($request->main_type[$key]) {
                        $order_taking_details->main_type = json_encode($request->main_type[$key]);

                    }

                    $order_taking_details->extra_finishes = json_encode($request->extra_finishes[$key]);
                    $order_taking_details->barrier_material = json_encode($request->barrier_material[$key]);
                    $order_taking_details->sample_img = json_encode($request->sample_img[$key]);
                    $order_taking_details->thickness_micro = $request->thickness_micro[$key];
                    $order_taking_details->thickness_mil = $request->thickness_mil[$key];
                    $order_taking_details->direction = $request->direction[$key];
                    $order_taking_details->core_dia = $request->core_dia[$key];
//return 1;
//dd($order_taking_details);
                    $order_taking_details->save();
                }
                return "Add Successfully";
            }
        }catch (\Exception $e){
            return $e;
        }
    }

    public function query_update(Request $request)
    {
//        dd('as');
//       return $request->all();
try {
    $ii = 0;

    $order_taking = UsCustomerOrderLastest::find($request->order_id);


    $order_taking->job_date = $request->job_date;
//    $order_taking->expected_delivery_date = $request->expected_delivery_date;
    $order_taking->customer_id = $request->customer_id;
    $order_taking->sale_representative_id = $request->sale_representative_id;
    $order_taking->special_requirement = $request->special_requirement;
//        $order_taking->type = $request->type;


    $order_taking->save();


//        dd($order_taking);


    $arr = $request->job_name;


//    if(  is_array($arr))
//    {
//        return 1;
//    }else{
//        return 2;
//    }

//        \Log::info(gettype($arr));
//        return $arr[0];

    foreach ($arr as $key => $job_name) {


//            return $job_name;
        if ($request->editid[$key] != null) {
            $order_taking_detail_id[$ii] = $request->editid[$key];

            $order_taking_details = UsCustomerOrderLatestDetails::find($request->editid[$key]);
            $order_taking_details->job_name = $job_name;
            $order_taking_details->us_customer_order_id = $order_taking->id;
            $order_taking_details->job_type = $request->job_type[$key];
            $order_taking_details->board_id = $request->board_id[$key];

            $order_taking_details->benchMark_sample = $request->benchMark_sample[$key];
            $order_taking_details->dimension = json_encode($request->dimensionall[$key]);
            $order_taking_details->image = $request->img[$key];
            if (!empty($request->glass[$key])) {
                $order_taking_details->glass = json_encode($request->glass[$key]);
            }
            if (!empty($request->cut[$key])) {
                $order_taking_details->cut = json_encode($request->cut[$key]);
            }
            if (!empty($request->bossing[$key])) {
                $order_taking_details->bossing = json_encode($request->bossing[$key]);
            }
            if (!empty($request->past[$key])) {
                $order_taking_details->pasting = json_encode($request->past[$key]);
            }
            if (!empty($request->colour[$key])) {
                $order_taking_details->first = json_encode($request->colour[$key]);
            }

//                if (!empty($request->layer[$key])) {
//                    $order_taking_details->layer = json_encode($request->layer[$key]);
//                }

            $order_taking_details->type = $request->type[$key];
//                $order_taking_details->order_urgency = $request->order_urgency[$key];
//                $order_taking_details->child_resistant = $request->child_resistant[$key];
            $order_taking_details->tear_notch = $request->tear_notch[$key];
            $order_taking_details->zipper = $request->zipper[$key];
            $order_taking_details->hanghole = $request->hanghole[$key];
            $order_taking_details->hole = $request->hole[$key];
//                $order_taking_details->main_type = json_encode($order_taking_details->main_type[$key]);
            $order_taking_details->extra_finishes = json_encode($request->extra_finishes[$key]);
            $order_taking_details->barrier_material = json_encode($request->barrier_material[$key]);
            $order_taking_details->sample_img = json_encode($request->sample_img[$key]);
            $order_taking_details->thickness_micro = $request->thickness_micro[$key];
            $order_taking_details->thickness_mil = $request->thickness_mil[$key];
            $order_taking_details->direction = $request->direction[$key];
            $order_taking_details->core_dia = $request->core_dia[$key];

//                $order_taking_details->layer_no = $request->layer_no[$key];
            $order_taking_details->thickness = $request->thickness[$key];

            $order_taking_details->unit = "mm";
            $order_taking_details->sku_name = json_encode($request->sku_name[$key]);
            $order_taking_details->sku_qty1 = json_encode($request->sku_qty1[$key]);
            $order_taking_details->sku_qty2 = json_encode($request->sku_qty2[$key]);
            $order_taking_details->sku_qty3 = json_encode($request->sku_qty3[$key]);
            $order_taking_details->no_of_qty = $request->no_of_sku[$key];


//dd($order_taking_details);
            $order_taking_details->save();
            $ii++;

        } else {

            $order_taking_details = new UsCustomerOrderLatestDetails();
            $order_taking_details->job_name = $job_name;
            $order_taking_details->us_customer_order_id = $order_taking->id;
            $order_taking_details->job_type = $request->job_type[$key];
            $order_taking_details->board_id = $request->board_id[$key];

            $order_taking_details->benchMark_sample = $request->benchMark_sample[$key];
            $order_taking_details->dimension = json_encode($request->dimensionall[$key]);
            $order_taking_details->image = $request->img[$key];
            if (!empty($request->glass[$key])) {
                $order_taking_details->glass = json_encode($request->glass[$key]);
            }
            if (!empty($request->cut[$key])) {
                $order_taking_details->cut = json_encode($request->cut[$key]);
            }
            if (!empty($request->bossing[$key])) {
                $order_taking_details->bossing = json_encode($request->bossing[$key]);
            }
            if (!empty($request->past[$key])) {
                $order_taking_details->pasting = json_encode($request->past[$key]);
            }
            if (!empty($request->colour[$key])) {
                $order_taking_details->first = json_encode($request->colour[$key]);
            }

            if (!empty($request->layer[$key])) {
                $order_taking_details->layer = json_encode($request->layer[$key]);
            }

            $order_taking_details->type = $request->type[$key];
            $order_taking_details->order_urgency = $request->order_urgency[$key];
            $order_taking_details->child_resistant = $request->child_resistant[$key];
            $order_taking_details->tear_notch = $request->tear_notch[$key];
            $order_taking_details->zipper = $request->zipper[$key];
            $order_taking_details->hanghole = $request->hanghole[$key];
            $order_taking_details->hole = $request->hole[$key];
            $order_taking_details->main_type = json_encode($request->main_type[$key]);
            $order_taking_details->extra_finishes = json_encode($request->extra_finishes[$key]);
            $order_taking_details->barrier_material = json_encode($request->barrier_material[$key]);
            $order_taking_details->sample_img = json_encode($request->sample_img[$key]);
            $order_taking_details->thickness_micro = $request->thickness_micro[$key];
            $order_taking_details->thickness_mil = $request->thickness_mil[$key];
            $order_taking_details->direction = $request->direction[$key];
            $order_taking_details->core_dia = $request->core_dia[$key];
            $order_taking_details->color = $request->color[$key];

            $order_taking_details->layer_no = $request->layer_no[$key];
            $order_taking_details->thickness = $request->thickness[$key];

            $order_taking_details->unit = "mm";
            $order_taking_details->sku_name = json_encode($request->sku_name[$key]);
            $order_taking_details->sku_qty1 = json_encode($request->sku_qty1[$key]);
            $order_taking_details->sku_qty2 = json_encode($request->sku_qty2[$key]);
            $order_taking_details->sku_qty3 = json_encode($request->sku_qty3[$key]);
            $order_taking_details->no_of_qty = $request->no_of_sku[$key];
            $order_taking_detail_id[$ii] = $order_taking_details->id;

//dd($order_taking_details);
            $order_taking_details->save();
            $ii++;

        }
    }


    $data = UsCustomerOrderLatestDetails::where('us_customer_order_id', $request->order_id)->whereNotIn('id', $order_taking_detail_id)->delete();

    return "Update Successfully";
}catch (\Exception $e){
    return $e;
}
    }

    public function query_show(Request $request)
    {
        $id = $request->id;
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($id);
        return json_encode($order_taking);
    }

    public function dieline_update(Request $request)
    {
//dd($request);
        try {
            if ($request->order_id) {
                $id = $request->order_id;
                $order_taking = UsCustomerOrderLastest::find($id);
                $order_taking->status_order = 2;
                $order_taking->save();


                foreach ($request->editid as $key => $detailid) {

                    $order_taking_details = UsCustomerOrderLatestDetails::find($detailid);
                    $order_taking_details->area = $request->area[$key];
                    $order_taking_details->file = $request->img[$key];
                    $order_taking_details->save();

                }
                return "Update Dieline";
            }
        }
        catch (\Exception $e){
            return $e;
        }

        //
    }

    public function calculate_price(Request $request)
    {
//dd('as');
        $id = $request->id;
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->with('usOrderImg')->find($id);
        $sale_represents = Representative::where('type', 'us')->get();

        $this->weight_calculate($order_taking);
        $this->shipment_cost2($order_taking);


        return json_decode($order_taking);
    }

    public function calculate_price_update(Request $request)
    {
//dd($request->all());
        try {
            $id = $request->id;
//dd($id);


            $order_taking = UsCustomerOrderLastest::find($id);
            $order_taking->status_order = 4;
            $order_taking->save();


            foreach ($request->editid as $key => $detailid) {

                $order_taking_details = UsCustomerOrderLatestDetails::find($detailid);
                $order_taking_details->unit_cost1 = $request->unit_price1[$key];
                $order_taking_details->unit_cost2 = $request->unit_price2[$key];
                $order_taking_details->unit_cost3 = $request->unit_price3[$key];
                $order_taking_details->actual_cost1 = $request->actual_cost1[$key];
                $order_taking_details->actual_cost2 = $request->actual_cost2[$key];
                $order_taking_details->actual_cost3 = $request->actual_cost3[$key];
                $order_taking_details->price1 = $request->price1[$key];
                $order_taking_details->price2 = $request->price2[$key];
                $order_taking_details->price3 = $request->price3[$key];

                $order_taking_details->save();


            }

            return "Save Successfully";
        }catch (\Exception $e){
            return $e;
        }
    }

    public function queryForm(Request $request)
    {


        if( 1)
        {



        $user=User::find($request->user_id);

        $query_form = UsCustomerOrderLastest::with('order_Detail','customer','sale_represent')->with('usOrderImg')->get();



        foreach ($query_form as $que)
        {

            $que->browse_edit_btn=$user->hasPermission('browse_edit_btn');
            $que->browse_view_btn=$user->hasPermission('browse_view_btn');
            $que->browse_dieline_btn=$user->hasPermission('browse_dieline_btn');
            $que->browse_price_calculator_btn=$user->hasPermission('browse_price_calculator_btn');
            $que->est_inv_btn=$user->hasPermission('est_inv_btn');
            $que->browse_est_inv_view_btn=$user->hasPermission('browse_est_inv_view_btn');

            if ($user->hasRole('sales'))

            {
                if($que->status_order > 0 && $que->browse_edit_btn )
                {
                    $que->browse_edit_btn = false;
                };

                if($que->status_order < 4 && $que->est_inv_btn )
                {
                    $que->est_inv_btn = false;
                    $que->browse_est_inv_view_btn = false;
                };


            }


            if ($user->hasRole('admin'))

            {


                if($que->status_order < 2 && $que->browse_price_calculator_btn )
                {
                    $que->browse_price_calculator_btn = false;

                };

                if($que->status_order < 3 && $que->est_inv_btn )
                {
                    $que->est_inv_btn = false;
                    $que->browse_est_inv_view_btn = false;

                };


            }


            if ($user->hasRole('dieline'))

            {


                if($que->status_order < 1 && $que->browse_dieline_btn )
                {
                    $que->browse_dieline_btn = false;

                };


                if($que->status_order > 1 && $que->browse_dieline_btn )
                {
                    $que->browse_dieline_btn = false;

                };



            }


            if ($user->hasRole('manager'))

            {


                if($que->status_order < 2  &&  $que->browse_price_calculator_btn )
                {
                    $que->browse_price_calculator_btn = false;

                };
                if($que->status_order > 3  && $que->browse_price_calculator_btn )
                {
                    $que->browse_price_calculator_btn = false;

                };

                if($que->status_order < 3 && $que->browse_est_inv_view_btn )
                {
                    $que->est_inv_btn = false;
                    $que->browse_est_inv_view_btn = false;

                };



            }



        }

        }




//        $query_form = UsCustomerOrderLastest::with('order_Detail','customer','sale_represent')->with('usOrderImg')->get();
        return $query_form;
    }


    public function queryFormold(Request $request)
    {
        $query_form = UsCustomerOrderLastest::with('order_Detail','customer','sale_represent')->with('usOrderImg')->get();
        return $query_form;
    }
    public function proceed_to_dieline(Request $request){
$id=$request->id;
        $order_taking = UsCustomerOrderLastest::find($id);
        $order_taking->status_order =1;
        $order_taking->save();

        return $order_taking;
    }
    public function estimate_store(Request $request)
    {

        try {

            if($request->id) {
                $order = UsCustomerOrderLastest::find($request->id);
                $order->estimate_status = 1;
                $order->save();
                $qty = [];
                $cost = [];
                $price = [];
                foreach ($order->order_Detail as $key12 => $dt) {
                    $name = "sku_qty" . $request->tier[$key12];
                    $unit_cost = "unit_cost" . $request->tier[$key12];
                    $price_all = "price" . $request->tier[$key12];
                    $qty[$key12] = array_sum(json_decode($dt->$name));
                    $cost[$key12] = $dt->$unit_cost;
                    $price[$key12] = $dt->$price_all;
                }
    dd(array_sum($qty),array_sum($cost),array_sum($price),$cost,$price,$qty,$order->order_Detail);


                try {
                    $us_customer_inv = new UsEstimateInvoice();
                    $us_customer_inv->inv_type = "estimate";
                    $us_customer_inv->customer_id = $order->customer_id;
                    $us_customer_inv->ship_to = $order->customer_id;
                    $time = date('H:i:s');
                    $date = $order->job_date;
                    $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
                    $us_customer_inv->date = $combinedDT;
                    $us_customer_inv->sale_person = $order->sale_represent->representative_name;
                    $us_customer_inv->po_num = $order->id;
                    $us_customer_inv->ship_via = "ups";
//                    $us_customer_inv->expected_delivery_date = $order->expected_delivery_date;
                    $us_customer_inv->sub_total = array_sum($price);
                    $us_customer_inv->tax_per = 0;
                    $us_customer_inv->tax = 0;
                    $us_customer_inv->discount_amount = 0;
                    $us_customer_inv->total = array_sum($price);
//            $us_customer_inv->terms=json_encode($request->terms);
                    $us_customer_inv->save();
//            dd($request);


                    foreach ($order->order_Detail as $key123 => $detail) {
                $var = NULL;
                    $first=json_decode($detail->first, true);
                      if(empty($first)){
                          $first=array($var);
                      }

                    $glass=json_decode($detail->glass, true);
                       if(empty($glass)){
                          $glass=array($var);
                      }
                       $pasting=json_decode($detail->pasting, true);
                           if(empty($pasting)){
                               $pasting=array($var);
                           }
                           $bossing=json_decode($detail->bossing, true);
                           if(empty($bossing)){
                               $bossing=array($var);
                           }
                           $barrier_material=json_decode($detail->barrier_material, true);
                           if(empty($barrier_material)){
                               $barrier_material=array($var);
                           }
                        if($detail->type==3){

                            $extra_finishes=json_decode($detail->extra_finishes, true);
//            dd($extra_finishes);
                            $extra_finishes=array($extra_finishes);

                        }else {
                            $extra_finishes = json_decode($detail->extra_finishes, true);
                            if (empty($extra_finishes)) {
                                $extra_finishes = array($var);
                            }
                        }
                           $cut=json_decode($detail->cut, true);
                           if(empty($cut)){
                               $cut=array($var);
                           }
                           $zipper=array($detail->zipper);
                           if($detail->tear_notch==1){
                               $tear_notch=array("Tear Notch");
                           }else{
                               $tear_notch=array();
                           }
                        if($detail->hanghole==1){
                            $hang_hole=array("Hang Hole ($detail->hole)");
                        }else{
                            $hang_hole=array();
                        }

            //               dd($zipper);
                    $a=array_merge($first,$pasting,$bossing,$cut,$zipper,$barrier_material,$tear_notch,$glass,$extra_finishes,$hang_hole);
                   $a=array_filter($a);
                   $a=array_values($a);
                                              $count1=count($a);

                                            $x=0;
                    $end=12;
                    $text="";

if($detail->material->product_name){
    $text=$text." Material: ".$detail->material->product_name;
}if($detail->no_of_qty){
    $text=$text." No of Sku: ".$detail->no_of_qty;
}
//dd($text);

                $data=json_decode($detail->dimension);
                        $dimension="";
              foreach($data as $key=>$dt){

                  $dimension=$dimension."$dt";
               if((count($data)-1>$key)){
                   $dimension=$dimension." x ";

               }}
                        if($dimension){
                            $text=$text." Dimension: ".$dimension;
                        }
//              dd($dimension);




                                        while($x<$count1) {
                                            if ($count1 == $x + 1) {

                                                $text =$text." $a[$x]";
                                            } else {
                                                $text =$text." $a[$x] +";
                                            }
                                            $x++;
                                        }



//dd($text);

//                dd($detail);
                        $us_customer_inv_detail = new UsEstimateInvoiceDetails();
                        $us_customer_inv_detail->invoice_id = $us_customer_inv->id;
                        $us_customer_inv_detail->heading = $detail->job_name;
                        $us_customer_inv_detail->detail = $text;
                        $us_customer_inv_detail->unit_quantity = $qty[$key123];
                        $us_customer_inv_detail->query_detail_id = $detail->id;

                        if ($cost[$key123] == null) {
                            $us_customer_inv_detail->unit_price = 0;

                        } else {
                            $us_customer_inv_detail->unit_price = $cost[$key123];
                        }
                        $us_customer_inv_detail->line_total = ($qty[$key123] * $cost[$key123]);
                        $us_customer_inv_detail->save();
                    }

                    return "Success";
                } catch (\Exception $e) {
                    dd($e);
                    return view('errors.404');
                }
            }
        } catch (\Exception $e) {
            dd($e);
            return view('errors.404');
        }
    }
    public function estimate_browse(){
        $invoices=UsEstimateInvoice::with('estimate_detail','customer','customer_ship_to','querymain')->orderBy('id','desc')->where('inv_type','estimate')->get();
return $invoices;
    }


    //
}
