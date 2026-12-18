<?php

namespace App\Http\Controllers\UsCustomers;

use App\BoxSize;
use App\Events\UpdateCartonsEvent;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Http\Controllers\Controller;
use App\Models\PackingList;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerQuotation;
use App\Models\UsOrderPackingList;
use App\Models\UsPackingListDetail;
use App\Models\UsPackingList;

//use Barryvdh\DomPDF\Facade as PDF;
use App\Models\UsShipmentTracking;
use App\PackingListsCarton;
use App\Traits\ShipmentTracking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UsPackingListController extends Controller
{
    use ShipmentTracking;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $packing_lists = UsPackingList::where('id','>',214)->orderBy('id', 'desc')->get();
//        dd($packing_lists);
        return view('vendor.voyager.us-packing-lists.browse', compact('packing_lists'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $customers = Customer::where('type', 'usa')->get();
        $list_id = UsPackingList::max('ref_no');
        $box_size = BoxSize::all();
        return view('vendor.voyager.us-packing-lists.create', compact('customers', 'list_id', 'box_size'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
//        dd($request->all());
        $ref_no = UsPackingList::max('ref_no');
        $ref_no = ($ref_no + 1);


        $packing_list = new UsPackingList();
        $packing_list->customer_id = $request->customer_id;
        $packing_list->ship_to = $request->ship_to;
        $packing_list->ref_no = $ref_no;
        $packing_list->date = date('Y-m-d', strtotime($request->date));
        $packing_list->ship_via = ($request->ship_via);
        $packing_list->waybill_no = ($request->waybill_no);
        $packing_list->special_requirement = ($request->special_requirement);

        $packing_list->save();


//        dd(array_filter($request->description));
        foreach (array_filter($request->commodity) as $key => $commodity) {
            $packing_list_detail = new UsPackingListDetail();
            $packing_list_detail->us_packing_list_id = $packing_list->id;
            $packing_list_detail->commodity = $commodity;
            $packing_list_detail->type = $request->type[$key];

            // $packing_list_detail->hs_code=$request->hs_code[$key];
            $packing_list_detail->box_type_id = $request->box_type_id[$key];
            $packing_list_detail->no_of_ctn = $request->no_of_ctn[$key];
            $packing_list_detail->qty_per_ctn = $request->qty_per_ctn[$key];
            $packing_list_detail->wt_per_ctn = $request->wt_per_ctn[$key];
            $packing_list_detail->dimsL = $request->dimsL[$key];
            $packing_list_detail->dimsW = $request->dimsW[$key];
            $packing_list_detail->dimsH = $request->dimsH[$key];
            $packing_list_detail->save();

        }
        return redirect('admin/us-packing-lists')->with(['message' => 'Added Successfully', 'alert-type' => 'success']);
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {

        $list_id = UsPackingList::max('ref_no');
        $packing_list = UsPackingList::with('packingDetail')->find($id);
        $this->chargable_weight($packing_list);

        return view('vendor.voyager.us-packing-lists.read', compact('list_id', 'packing_list'));
    }

    public function download_pdf($id)
    {
        $packing_list = UsPackingList::with('packingDetail')->find($id);
        $this->chargable_weight($packing_list);
//        return view('vendor.voyager.us-packing-lists.pdf',compact('packing_list'));
        $pdf = PDF::loadView('vendor.voyager.us-packing-lists.pdf', compact('packing_list'))->setPaper('a4', 'landscape');
//        dd($pdf);
        return $pdf->download($packing_list->customer->company_name . ' PACKING LIST.pdf');

    }

    public function new_download_pdf($id)
    {
        $packing_list = UsPackingList::with('packingDetail')->find($id);
        $this->chargable_weight($packing_list);
//        return view('vendor.voyager.us-packing-lists.new-pdf',compact('packing_list'));
        $pdf = PDF::loadView('vendor.voyager.us-packing-lists.new-pdf', compact('packing_list'))->setPaper('a4', 'landscape');
//        dd($pdf);
        return $pdf->download($packing_list->customer->company_name . ' PACKING LIST.pdf');

    }

    public function chargable_weight($packing_list)
    {
        $total_weight = 0;
        foreach ($packing_list->packingDetail as $list) {
            $weight = $list->no_of_ctn * $list->wt_per_ctn;
            $volume1 = ($list->dimsL) * ($list->dimsW) * ($list->dimsH);
            $volume2 = $volume1 * $list->no_of_ctn;
            $volume = $volume2 / 5000;

            if ($volume > $weight) {
                $total_weight = $total_weight + $volume;
            } elseif ($weight > $volume) {
                $total_weight = $total_weight + $weight;
            } elseif ($weight > $volume) {
                $total_weight = $total_weight + $volume;
            }
        }
        $packing_list->chargable_weight = $total_weight;
    }

    public function print_shipping_marks($id)
    {

        $list_id = UsPackingList::max('ref_no');
        $packing_list = UsPackingList::with('packingDetail')->find($id);
        //dd($packing_list,$packing_list->packingDetail);
        $total_ctn = $packing_list->packingDetail->sum('no_of_ctn');
        $arr = [];
        $count = 0;

        foreach ($packing_list->packingDetail as $key1 => $detail) {
//dd($packing_list->customer->company_name);
            for ($i = 0; $i < $detail->no_of_ctn; $i++) {
                $arr[$count]['commodity'] = $detail->commodity;
                $arr[$count]["qty_per_ctn"] = ($detail->qty_per_ctn);

                $arr[$count]["tracking_no"] = $packing_list->packing_ref;
                $arr[$count]["item_wise_ctn"] = $detail->no_of_ctn;
                $arr[$count]["packing_detail_id"] = $detail->id;
                $arr[$count]["company"] = $packing_list->customer->company_name;
                $arr[$count]["type"] = $detail->type;

                $count++;


            }
        }

        return view('vendor.voyager.us-packing-lists.print_shipping_marks', compact('list_id', 'packing_list', 'total_ctn', 'arr'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $list_id = UsPackingList::max('ref_no');
        $packing_list = UsPackingList::with('packingDetail')->find($id);
        $customers = Customer::where('type', 'usa')->get();
        $ship_tos = CustomerShipTo::orderBy('id', 'desc')->get();
        $box_size = BoxSize::all();
        $shipments = UsShipmentTracking::where(function ($query) {
            $query->where('status', 0)->orwhere('status', 1);
        })->where('customer_id', $packing_list->customer_id)->get();
        return view('vendor.voyager.us-packing-lists.edit', compact('list_id', 'packing_list', 'customers', 'ship_tos', 'box_size', 'shipments'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
//        dd($request->all());
        $packing_list = UsPackingList::find($id);
        $packing_list->customer_id = $request->customer_id;
        $packing_list->ship_to = $request->ship_to;

        $packing_list->date = date('Y-m-d', strtotime($request->date));
        $packing_list->special_requirement = ($request->special_requirement);
        $packing_list->shipment_id = ($request->shipment_id);
        $packing_list->ship_via = ($request->ship_via);
        $packing_list->waybill_no = ($request->waybill_no);
        $packing_list->save();


//        dd(array_filter($request->description));
        foreach (array_filter($request->commodity) as $key => $commodity) {
            if ($request->packing_detail_id[$key]) {
                $packing_list_detail = UsPackingListDetail::find($request->packing_detail_id[$key]);
                $packing_list_detail->us_packing_list_id = $packing_list->id;
                $packing_list_detail->commodity = $commodity;
                $packing_list_detail->no_of_ctn = $request->no_of_ctn[$key];
                $packing_list_detail->qty_per_ctn = $request->qty_per_ctn[$key];
                $packing_list_detail->wt_per_ctn = $request->wt_per_ctn[$key];
                $packing_list_detail->type = $request->type[$key];

                $packing_list_detail->dimsL = $request->dimsL[$key];
                $packing_list_detail->dimsW = $request->dimsW[$key];
                $packing_list_detail->dimsH = $request->dimsH[$key];
                $packing_list_detail->save();
            } elseif ($request->packing_detail_id[$key] == null) {
                $packing_list_detail = new UsPackingListDetail();
                $packing_list_detail->us_packing_list_id = $packing_list->id;
                $packing_list_detail->commodity = $commodity;
                $packing_list_detail->no_of_ctn = $request->no_of_ctn[$key];
                $packing_list_detail->qty_per_ctn = $request->qty_per_ctn[$key];
                $packing_list_detail->type = $request->type[$key];

                $packing_list_detail->wt_per_ctn = $request->wt_per_ctn[$key];
                $packing_list_detail->dimsL = $request->dimsL[$key];
                $packing_list_detail->dimsW = $request->dimsW[$key];
                $packing_list_detail->dimsH = $request->dimsH[$key];
                $packing_list_detail->save();
            }


        }
        return redirect('admin/us-packing-lists')->with(['message' => 'Updated Successfully', 'alert-type' => 'info']);

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function updatepack($inv, $pack_id)
    {
        $data = UsPackingList::find($pack_id);
        $data->inv_no = $inv;
        $data->save();
        return true;
    }

    public function cartonsScanning($id)
    {
        $packing_list = UsOrderPackingList::withCount('cartons')->withSum('packingDetail', 'no_of_ctn')->with('packingDetail', 'cartons')->find($id);
        return view('vendor.voyager.us-order-packing-lists.cartons-only', compact('packing_list'));
    }

    public function shipmentScanning($id)
    {
        $packing_list = UsOrderPackingList::withCount('cartons')->withSum('packingDetail', 'no_of_ctn')->with('packingDetail', 'cartons')->find($id);
        return view('vendor.voyager.us-order-packing-lists.cartons', compact('packing_list'));
    }

    public function cartons_delete($id)
    {
        $packing_list = UsOrderPackingList::find($id);
        if ($packing_list) {
            PackingListsCarton::where("packing_list_id", $id)->delete();
            $data = ['message' => 'Scanning Deleted Successfully', 'alert-type' => 'success'];
        } else {
            $data = ['message' => 'Packing List Not Found', 'alert-type' => 'error'];
        }
        return redirect()->back()->with($data);
    }
}
