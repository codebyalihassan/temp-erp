<?php

namespace App\Http\Controllers;

use App\Models\MylarProductionCombination;
use App\Models\MylarProductionCombinationDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MylarProductionCombinationController extends Controller
{
//    public function index()
//    {
//        if (isset($_GET['make']) && $_GET['make'] === '1') {
//            $us_customer_orders = UsCustomerOrder::whereNotNull('thickness_micro')->pluck('id');
//
//
//            $mylar_production_combination = MylarProductionCombination::all()->groupBy('temp');
//
//
//
//
//            foreach ($mylar_production_combination as $group) {
//
//
//                $id = 0;
//                foreach ($group as $key => $data) {
//
//                    if ($key == 0) {
//                        $id = $data->id;
//
//
//                        MylarProductionCombinationDetail::where('combination_id', $data->id)->update(['combine_id' => $id]);
//
//                    } else {
//
//                        $data->count = 0;
//                        $data->save();
//
//
//                        MylarProductionCombinationDetail::where('combination_id', $data->id)->update(['combine_id' => $id]);
//
//
//                    }
//
//                }
//
//
//                $count = MylarProductionCombinationDetail::where('combine_id', $id)->count();
//
//
//                $combi = MylarProductionCombination::find($id);
//
//                $combi->count = $count;
//                $combi->save();
//            }
//
//
//
//dd($mylar_production_combination);
//            foreach ($mylar_production_combination as $data) {
//                foreach ($data as $dt)
//                {
//
//                    $dt->temp = @$dt->finishes . " " . @$dt->extra_finishes . " " . @$dt->micron;
//                    $dt->save();
//                }
//
//
//
//
//            }
//
//
//
//
//
//            $mylar_production_combination_detail = new MylarProductionCombinationDetail();
//            foreach ($us_customer_orders as $order) {
//                dd($us_customer_orders);
//                $finishes = null;
//                $extra_finishes = null;
//                $micron = null;
////                $finishes = $order->glass;
//                $extra_finishes = $order->cut;
//                $micron = $order->thickness_micro;
//
//                if ($order->glass != null && $order->glass != '') {
//                    $exploded_finishes = explode('+', $order->glass);
//
//                    if (isset($exploded_finishes)) {
//
//                        foreach ($exploded_finishes as $finish) {
//                            if (strpos(strtolower($finish), 'Zipper') !== false) {
//
//                                $finishes = $dt;
//                            } else {
//                                dd('else');
//                            }
////                            dd($finish);
//                            $data = explode('(', $finish);
//                            foreach ($data as $dt) {
//
//                            }
//
//
//                        }
//                    }
//                }
//
//
//                $record_check = new $mylar_production_combination;
//                $combination = $record_check->where('finishes', $finishes)->where('extra_finishes', $extra_finishes)->where('micron', $micron)->first();
//                if (!$combination) {
//                    $combination = clone $mylar_production_combination;
//                    $combination->finishes = $finishes;
//                    $combination->extra_finishes = $extra_finishes;
////                  $combination->micron = $micron;
//                    $combination->count = 1;
//                    $combination->save();
//                } else {
//                    $combination->count = $combination->count + 1;
//                    $combination->save();
//                }
//                $new_detail_record = clone $mylar_production_combination_detail;
//                $new_detail_record->combination_id = $combination->id;
//                $new_detail_record->order_id = $order->id;
//                $new_detail_record->save();
//
//
//            }
//
//
//        }
////        $combinations = MylarProductionCombination::with('productionDetail')->get();
//
//
//        $combination_details = MylarProductionCombinationDetail::with('mylarProduction')->whereNotNull('price')->get();
//
//        //bleow code fetch the price for each order from ICBC
//
////      $details = MylarProductionCombinationDetail::whereNull('price')->get();
////        foreach ($details as $detail) {
////
////            $response = Http::post('https://icbc2.print247.us/api/get-invoice-prices', [
////                "order_ids" => [$detail->order_id]
////            ]);
////
////            $result = $response->json();
////            if (!isset($result[$detail->order_id]['invoice_no']) || !isset($result[$detail->order_id]['price'])) {
////                $errorCode = $response->status();
////                $errorMessage = $response->body();
////                $result = $response->json();
////
////            }
////
////
////            $production_detail = MylarProductionCombinationDetail::find($detail->id);
////            $production_detail->icbc_invoice_no = @$result[$detail->order_id]['invoice_no'];
////            $production_detail->price = @$result[$detail->order_id]['price'];
////            $production_detail->save();
////
////
////        }
//        //above code fetch the price for each order from ICBC
//
//
//        return view('vendor.voyager.mylar-production-combination.browse', compact('combination_details'));
//
//
//    }



    public function index()
    {
        if (isset($_GET['make']) && $_GET['make'] === '1') {


//            $parent=UsCustomerOrder::query()->pluck('id');
//            $childRecords = UsCustomerOrderDetails::query()
//                ->whereNotIn('us_customer_order_id', $parent)
//                ->pluck('us_customer_order_id');
//            dd($childRecords);


            $us_customer_orders = UsCustomerOrder::whereNotNull('thickness_micro')->get();



            $mylar_production_combination = MylarProductionCombination::all();

            foreach ($mylar_production_combination as $data)
            {
                if(!$data->temp)
                {
                    $data->temp= $data->finishes." ".$data->extra_finishes." ".$data->micron;
                    $data->save();
                }

            }

            $mylar_production_combination_detail = new MylarProductionCombinationDetail();
            foreach ($us_customer_orders as $order) {


                $finishes = isset($order->glass) ? $order->glass : null;
                $extra_finishes = isset($order->cut) ? $order->cut : null;
                $micron = isset($order->thickness_micro) ? $order->thickness_micro : null;;
                if($order->glass!=null && $order->glass!='')
                {
                    $exploded_finishes=explode('+',$order->glass);
                    if(isset($exploded_finishes))
                    {
                        foreach ($exploded_finishes as $finish)
                        {
                            if (strpos(strtolower($finish), 'Zipper') !== false) {
                                $finishes=$dt;
                            }else{
//                                dd('else');
                            }
//                            dd($finish);
                            $data=explode('(',$finish);

                            foreach ($data as $dt)
                            {
                            }
                        }
                    }
                }
//                dd($order->glass,$finishes);
                $record_check = new $mylar_production_combination;
                $combination = $record_check->where('finishes', $finishes)->where('extra_finishes', $extra_finishes)->where('micron', $micron)->first();
                if (!$combination) {
                    $combination = new MylarProductionCombination();
                    $combination->finishes = $finishes;
                    $combination->extra_finishes = $extra_finishes;
                  $combination->micron = $micron;
                    $combination->count = 1;

                    $combination->save();
                } else {
                    $combination->count = $combination->count + 1;

                    $combination->save();
                }

                $new_detail_record = clone $mylar_production_combination_detail;
                $new_detail_record->combination_id = $combination->id;
                $new_detail_record->order_id = $order->id;
                $new_detail_record->save();
            }
        }

        $combinations = MylarProductionCombination::with('productionDetail')->get();

        $combination_details = MylarProductionCombinationDetail::with('mylarProduction')->get();
//        $combination_details = MylarProductionCombinationDetail::with('mylarProduction')->get();

        foreach ($combination_details as $detail) {
            if(!$detail->price)
            {

                $order=DB::table('us_customer_order')->where('id',$detail->order_id)->first();

                if (isset($order) && $order->new_status <> 50) {

                    $response = Http::post('https://icbc2.print247.us/api/get-invoice-prices', [
                        "order_ids" => [$detail->order_id]
                    ]);

                    $result = $response->json();
                    dd($detail,$result);

                    if (!isset($result[$detail->order_id]['invoice_no']) || !isset($result[$detail->order_id]['price'])) {
                        $errorCode = $response->status();
                        $errorMessage = $response->body();
                        $result = $response->json();


                    }


                    $production_detail = MylarProductionCombinationDetail::find($detail->id);
                    $production_detail->icbc_invoice_no = @$result[$detail->order_id]['invoice_no'];
                    $production_detail->price = @$result[$detail->order_id]['price'];
                    $production_detail->save();

                } else {


                    DB::table('mylar_bag_production_combination_details')->where('order_id', $detail->order_id)->delete();
                }


            }



        }
        return view('vendor.voyager.mylar-production-combination.browse',compact('combination_details'));
    }
}
