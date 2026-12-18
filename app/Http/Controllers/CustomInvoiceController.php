<?php

namespace App\Http\Controllers;

use App\Commodity;
use App\CustomInvoice;
use App\CustomInvoiceDetail;
use App\CustomInvoiceVendorInfo;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsCustomers\UsOrderPackingListController;
use App\Models\CustomCompanyDetail;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsOrderPackingList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class CustomInvoiceController extends Controller
{
    public function index()
    {
//    dd('as');
        $invoices = CustomInvoice::all();
//  dd($invoices);
        return view('vendor.voyager.custom_invoices.browse', compact('invoices'));

    }

    public function create(Request $request)
    {
        $order = UsCustomerOrder::where('shipping_id', '>', 0)->where('country', '2')->where('is_approve', 1)->get();
        $company = CustomCompanyDetail::all();
        $commodity = Commodity::all();
        return view('vendor.voyager.custom_invoices.create', compact('company', 'order', 'commodity'));
    }

    public function store(Request $request)
    {
//    dd($request->all());
        $invoice = new CustomInvoice();
        $invoice->order_id = json_encode($request->order_id);
        $invoice->from = $request->from;
        $invoice->to = $request->shipto;
        $invoice->tracking_number = $request->tracking_number;
        $invoice->date = $request->date;
        $invoice->total_pakages = $request->total_pakages;
        $alphabets = range('a', 'z');
        $randomString = '';

        for ($i = 0; $i < 7; $i++) {
            $randomIndex = array_rand($alphabets);
            $randomString .= $alphabets[$randomIndex];
        }
        $invoice->shipment_id = "CI" . $randomString;
        $invoice->total_weight = $request->total_weight;
        $invoice->save();
        foreach ($request->units as $key => $unit) {

            $detail = new CustomInvoiceDetail();
            $detail->p_id = $invoice->id;
            $detail->units = $unit;
            $detail->commodity_id = $request->commodity[$key];
            $detail->amount = $request->price[$key];
            $detail->line_total = $request->line_total[$key];
            $detail->save();

        }
        return redirect('admin/custom-invoices');

    }

    public function show($id)
    {
        $encrypted = Crypt::encryptString($id);
        $invoice = CustomInvoice::with("customer.customer")->find($id);
        return view('vendor.voyager.custom_invoices.read', compact('invoice', 'encrypted'));
    }

    public function edit($id)
    {
        $order = CustomInvoice::find($id);
        $order->close = 1;
        $order->save();
        return redirect('admin/custom-invoices');

    }
    //
}
