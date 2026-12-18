<?php

namespace App\Http\Controllers;

use App\Models\UsOrderPackingList;
use App\Models\UsOrderPackingListDetail;
use App\Models\WhatsappGroup;
use App\Traits\Biotechapi;
use App\VendorInvoice;
use Illuminate\Http\Request;
use App\Models\UsCustomerOrder;
use Illuminate\Support\Facades\Auth;

class PackingListApprovalController extends Controller
{
    use Biotechapi;

    public function index()
    {
        $user = Auth::user();
        $status = $user->hasRole('supervisor') ? [1] : ($user->hasRole('accountant') ? [0] : [1, 0]);
        $packing_lists = UsOrderPackingList::whereIn('inv_status', $status);
        if (checkUserRoles("approve_packing_list")) {
            // if (checkUserRoles("colorwing")) {
            //     $packing_lists->where('colorwing_approval', 0);
            // } else {
            //     $packing_lists->where('colorwing_approval', 1);
            // }
        }
        if (checkUserRoles("colorwing")) {
            $pak = (clone $packing_lists)->where("id", 0)->where("country_type", 1)->get();
            $china = (clone $packing_lists)->where("id", 0)->where("country_type", 2)->get();
        } else {
            $pak = (clone $packing_lists)->where("country_type", 1)->get();
            $china = (clone $packing_lists)->where("country_type", 2)->get();
        }
        $usa = (clone $packing_lists)->where("country_type", 3)->get();
        $list = compact('pak', 'china', 'usa');
        return view('vendor.voyager.us-order-packing-lists-approval.browse', compact('list'));
    }

    public function show($id)
    {
        //dd('as');
        $list_id = UsOrderPackingList::withTrashed()->max('ref_no');
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        if(checkUserRoles("colorwing") && $packing_list->country_type != 3) {
            return redirect('admin/packing-list-approval')->with(['message' => 'You are not authorized to view this packing list', 'alert-type' => 'error']);
        }
        $total_ctn = 0;
        $total_weight = 0;
        //        dd($packing_list->packingDetail);
        foreach ($packing_list->packingDetail as $dt) {
            //            dd($dt);
            $commoditys = json_decode($dt->commodity);
            $qtys = json_decode($dt->qty);
            $dt->qtytotal = array_sum($qtys);
            $total_ctn = $total_ctn + $dt->no_of_ctn;
            $dt->commodity = $commoditys;
            $total_weight = $total_weight + ((@$dt->wt_per_ctn ?? 0) * (@$dt->no_of_ctn ?? 0));

            $dt->qty = $qtys;
        }
        //        $this->chargable_weight($packing_list);
        //dd('as');
        return view('vendor.voyager.us-order-packing-lists-approval.read', compact('list_id', 'packing_list', 'total_ctn', 'total_weight'));
    }

    public function update(Request $request, $id)
    {


        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        // if (checkUserRoles("colorwing")) {
        //     $packing_list->colorwing_approval = 1;
        //     $packing_list->save();
        //     return redirect('admin/packing-list-approval')->with(['message' => 'Approve Successfully', 'alert-type' => 'success']);
        // }
        $total_ctn = 0;
        $total_weight = 0;
        $productall = [];
        foreach ($packing_list->packingDetail as $dt) {
            $commoditys = json_decode($dt->commodity);
            $qtys = json_decode($dt->qty);
            $dt->qtytotal = array_sum($qtys);
            $total_ctn = $total_ctn + $dt->no_of_ctn;
            foreach ($commoditys as $key1 => $single) {
                $newproduct[$key1] = $single . " || " . $qtys[$key1];
                $single = str_replace("-", " ", $single);

                if (@$productall[$single]) {
                    $productall[$single] = $productall[$single] + ($qtys[$key1] * $dt->no_of_ctn);
                } else {
                    $productall[$single] = $qtys[$key1] * $dt->no_of_ctn;
                }
            }
            $dt->newproduct = $newproduct;
        }
        $summary = array();
        $order_id = json_decode($packing_list->order_id);
        foreach ($productall as $keyproduct => $singleqty) {
            foreach ($order_id as $singleorder) {
                $order = UsCustomerOrder::find($singleorder);
                $skuall = json_decode($order->sku_name);
                $sku_qty = json_decode($order->sku_qty);
                //                dd($order);
                foreach ($skuall as $keyskunew => $singlesku) {
                    $real_name = $singlesku;
                    $singlesku = str_replace("-", " ", $singlesku);
                    if ($keyproduct == $singlesku) {
                        if ($singleqty < $sku_qty[$keyskunew]) {
                            $error = 1;
                        } else {
                        }

                        $summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$real_name] = $singleqty;
                    }
                }
            }
        }
        $status_new = 3;
        //        if (@$error) {
        //            if (Auth::user()->hasRole('admin')) {
        //                $status_new = 3;
        //            } elseif (Auth::user()->hasRole('supervisor') && $packing_list->inv_status == 1) {
        //                $status_new = 3;
        //            } else {
        //                $status_new = 1;
        //            }
        //
        //        } else {
        //            $status_new = 3;
        //
        //        }
        //        dd($status_new);

        $data = UsOrderPackingList::find($id);
        $data->inv_status = $status_new;
                    $data->colorwing_approval = 1;
// 
        $data->save();

        //$pak=UsOrderPackingList::where('id',$id)->get();
        //
        //                foreach ($pak as $singlepacking){
        ////dd($pak);
        //            $qty=0;
        //            $weight=0;
        //            $data=UsOrderPackingListDetail::where('us_packing_list_id',$singlepacking->id)->get();
        //            foreach ($data as $dt){
        //                $weight=$weight+($dt->wt_per_ctn*$dt->no_of_ctn);
        //                $quantity=json_decode($dt->qty);
        //                $quantity=array_sum($quantity);
        //
        //                $qty=$qty+($quantity*$dt->no_of_ctn);
        //
        //
        //            }
        //
        //            $vendor=new VendorInvoice();
        //            $vendor->vendor_id=1;
        //            $vendor->customer_id=$singlepacking->customer_id;
        //            $vendor->total_qty=$qty;
        //            $vendor->total_weight=$weight;
        //            $vendor->total_amount=$weight*2000;
        //            $vendor->paking_id=$singlepacking->id;
        ////            dd($vendor);
        //            $vendor->save();
        //                    $invoice=VendorInvoice::with('paking_list')->where('biotech_id',null)->get();
        //                    $data=   $this->api($invoice);
        //                    $data=json_decode($data);
        //                    if(@$data) {
        //                        foreach ($data as $dt) {
        //                            $invoice = VendorInvoice::find($dt->id);
        //                            $invoice->biotech_id = $dt->biotech_id;
        //                            $invoice->save();
        //                        }
        //                    }
        //
        //
        ////            dd($weight,$quantity,$vendor);
        //
        //        }


        return redirect('admin/packing-list-approval')->with(['message' => 'Approve Successfully', 'alert-type' => 'success']);
    }

    //
}
