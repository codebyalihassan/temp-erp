<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Services\Odoo\PurchaseOrderService;
use App\Vendor;
use App\VendorPo;
use App\VendorPoDetail;
use App\VendorProduct;
use App\VendorStatus;
use App\VendorTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade as PDF;

class VendorPoController extends Controller
{

    public function index()
    {
       $vendorpo=VendorPo::all();
       $vendortags=VendorTag::all();
       $vendorstatus=VendorStatus::all();
        return view('vendor.voyager.vendor_purchase_order.browse', compact('vendorpo','vendorstatus','vendortags'));
    }

    public function create()
    {
            $list_id = VendorPo::max('id');
            $vendor = Vendor::all();
            $vendor_product=VendorProduct::all();
            $customers=Customer::all();

            return view('vendor.voyager.vendor_purchase_order.create', compact('list_id', 'vendor','vendor_product','customers'));
    }



    public function store(Request $request)
    {

//        dd($request->all());
//        dd($array,$us_dollar,$rate_data);

//        dd($request->all());
            $vendor = new VendorPo();
            $vendor->vendor_id = $request->vendor;
            $vendor->customer_id = $request->customer_id;
            $vendor->ship_to = $request->ship_to;
            $vendor->vendor_id = $request->vendor;
            $vendor->date = $request->date;
            $vendor->status =1;
            $vendor->save();


            foreach ($request->product as $key => $dt) {
                if($dt) {
                    $vendordetail = new VendorPoDetail();
                    $vendordetail->vendor_po_id = $vendor->id;
                    $vendordetail->item_id = $request->product[$key];
                    $vendordetail->description = $request->description[$key];
                    $vendordetail->rate = $request->rate[$key];
                    $vendordetail->qty = $request->qty[$key];
                    $vendordetail->line_total = $request->line_total[$key];
                    $vendordetail->save();
                }
            }
            return redirect('admin/vendor-pos')->with(['message' => "Added Successfully", 'alert-type' => 'success']);



    }

    public function edit($id)
    {
        $vendor = Vendor::all();
        $vendorpo = VendorPo::find($id);
        $customers=Customer::all();
        $vendor_product=VendorProduct::all();
        $customer_shipto=CustomerShipTo::where('customer_id',$vendorpo->customer_id)->get();
//dd($customer_shipto);
            return view('vendor.voyager.vendor_purchase_order.edit', compact('vendorpo','customers','vendor','vendor_product','customer_shipto'));
    }

    public function update(Request $request, $id)
    {
        $vendor = VendorPo::find($id);
        $vendor->vendor_id = $request->vendor;
        $vendor->customer_id = $request->customer_id;
        $vendor->ship_to = $request->ship_to;
        $vendor->save();

        $allidused = [];

        foreach ($request->product as $key => $dt) {
            if ($dt) {
                if ($request->editid[$key] === null) { // If it's a new detail
                    $vendordetail = new VendorPoDetail();
                } else { // If it's an existing detail to edit
                    $vendordetail = VendorPoDetail::find($request->editid[$key]);
                    if (!$vendordetail) {
                        continue; // If no record found, skip the update
                    }
                }

                // Update or create the vendor detail
                $vendordetail->vendor_po_id = $vendor->id;
                $vendordetail->item_id = $request->product[$key];
                $vendordetail->description = $request->description[$key];
                $vendordetail->rate = $request->rate[$key];
                $vendordetail->qty = $request->qty[$key];
                $vendordetail->line_total = $request->line_total[$key];
                $vendordetail->save(); // Save the individual record

                $allidused[] = $vendordetail->id;
            }
        }

// Delete any VendorPoDetails not in the $allidused array
        VendorPoDetail::where('vendor_po_id', $id)
            ->whereNotIn('id', $allidused)
            ->delete();

        return redirect('admin/vendor-pos')->with(['message' => "Added Successfully", 'alert-type' => 'success']);


    }

    public function destroy(Request $request)
    {
        $id = ($request->deleteid);
        $vendor = VendorPurchaseOrderDetail::where('vendor_purchase_order_id', $id)->delete();
        $vendor = VendorPurchaseOrder::find($id)->delete();
        return redirect()->back()->with(['message' => "Deleted Successfully", 'alert-type' => 'error']);
    }



    public function show($id)
    {
        $vendorall = Vendor::all();
        $vendors = VendorPo::find($id);

//        $pdf = PDF::loadView('vendor.voyager.vendor_purchase_order.pdf', compact('vendors', 'vendorall'))->setOptions(['defaultFont' => 'Arial']);
//        return $pdf->stream('invoice.pdf/personalpdf');
        $pdf = PDF::loadView('vendor.voyager.vendor_purchase_order.pdf', compact('vendors', 'vendorall'));
        return $pdf->stream($vendors->customer->company_name . ' Purchase Order.pdf');
//        return $pdf->download('as.pdf');

    }
    public function po_update_status(Request $request)
    {
        $vendorpo=VendorPo::find($request->id);
        if($vendorpo){
            $vendorpo->status=$request->status;
            if($request->status == 2){
                $this->sendPOToOdoo($request->id);
            }
            $vendorpo->save();
            return 1;
        }

    }
    public function po_update_tags(Request $request)
    {
        $tags=json_encode($request->status['tags']);
        $id=$request->status['id'];
        $vendorpo=VendorPo::find($id);
        $vendorpo->tags=$tags;
        $vendorpo->save();
        return 1;

    }



    public function sendPOToOdoo($vendorPoId)
    {
        $vendorPo = VendorPo::with("details.product","vendor_name")->find($vendorPoId);
        $partner_id = @$vendorPo->vendor_name->odoo_id;
        if($partner_id){
            $date_order = $vendorPo->date;
            $company_id = 1;
            $order_line = [];
            foreach($vendorPo->details as $detail){
                $name = $detail->product->name;
                $product_id = $detail->product->odoo_id ?? 6;
                $product_qty = (int)$detail->qty;
                $price_unit = (float)$detail->rate;
                $order_line[] = [0,0,compact("name","product_id","product_qty","price_unit")];
            }
            $data = compact("partner_id","company_id","date_order","order_line");
            try {
                $purchaseOrderService = new PurchaseOrderService();
                $response = $purchaseOrderService->store($data);
                if (array_key_exists("result", $response)) {
                    $odoo_id = $response["result"];
                    $vendorPo->odoo_id = $odoo_id;
                    $vendorPo->save();
                }
            } catch (\Exception $e) {}
        }
    }



    //
}
