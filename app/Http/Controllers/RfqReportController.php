<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\FinishingOption;
use App\Models\Audit;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\Pdf;
use App\QueryDirection;
use App\UsEstimateInvoiceFinishing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RfqReportController extends Controller
{
    public function index(Request $request)
    {


        if (@$_REQUEST['report'] == 2) {
            $dataall = [];

            $salerep = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_agents');
            })->get();

            $from_date = $request->from_date ?? date('Y-m-01'); // First day of the current month
            $to_date = $request->end_date ?? date('Y-m-t');    // Last day of the current month


            $query = UsCustomerOrderLastest::query()
                ->whereBetween('created_at', [$from_date, $to_date])
                ->whereIn('status_order', [4, 5])
                ->orderBy('created_at', 'desc')
                ->get()->groupBY('sale_representative_id');

            foreach ($query as $key => $salerepquery) {
                $estimatetotal = $salerepquery->where('status_order', 5)->count();
                $quotetotal = $salerepquery->where('status_order', 4)->count();
                $total = $estimatetotal + $quotetotal;
                if (@$total == 0) {
                    $total = 1;
                }
                $percentage = ($estimatetotal * 100) / $total;
                $dataall[$key]['query'] = $salerepquery;
                $dataall[$key]['total_quote'] = $total;
                $dataall[$key]['quote'] = $quotetotal;
                $dataall[$key]['estimate'] = $estimatetotal;
                $dataall[$key]['percentage'] = round($percentage, 2);
                $dataall[$key]['name'] = $salerepquery[0]->sale_represent->name;
                $dataall[$key]['total_customer'] = Customer::where('sale_representative', $key)
                    ->whereDate('created_at', '<', $from_date)
                    ->count();
                dd($dataall[$key]['total_customer'], $from_date);
                $dataall[$key]['customer_this_range'] = Customer::where('sale_representative', $key)
                    ->whereBetween('created_at', [$from_date, $to_date])
                    ->count();

            }
            uasort($dataall, function ($a, $b) {
                if ($a['percentage'] == $b['percentage']) {
                    return 0;
                }
                return ($a['percentage'] > $b['percentage']) ? -1 : 1;
            });
//            dd($dataall);


            return view('vendor.voyager.query-report-all.browse', compact('salerep', 'from_date', 'to_date', 'query', 'dataall'));
        }

//        $customers = Customer::where('status_active', 1)->find(1488);
//        dd($customers);


        if (@$_REQUEST['report'] == 1) {

            if (checkUserRoles("it_department")) {

                $startDate = $request->from;
                $endDate = $request->to;
                $error = false;

                if (!empty($startDate) && !empty($endDate)) {
                    $startDate = date("Y-m-d", strtotime($startDate));
                    $endDate = date("Y-m-d", strtotime($endDate));

                    $start = new \DateTime($startDate);
                    $end = new \DateTime($endDate);

                    if ($end < $start) {
                        $startDate = date("Y-m-01");
                        $endDate = date("Y-m-d");
                        $error = true;
                    }
                } else {
                    $startDate = date("Y-m-01");
                    $endDate = date("Y-m-d");
                }
                $startDate .= " 00:00:00";
                $endDate .= " 23:59:59";
                $dateFilter = [$startDate, $endDate];

                $users = [
                    17 => 'Kashif',
                    18 => 'Shoaib',
                    19 => 'Haroon',
                ];

                $results = [];

                $excludeSelRep = [84, 41];

                foreach ($users as $quoteBy => $name) {
                    $baseQuery = UsCustomerOrderLastest::where('id', '>', 4078)
                        ->where('quote_by', $quoteBy)
                        ->whereBetween('updated_at', $dateFilter);

                    $quoteEcomm = clone $baseQuery;
                    $quoteNotEcomm = clone $baseQuery;

                    $quoteidecomm = $quoteEcomm->whereHas('customer', function ($q) {
                        $q->where('zoho_lead_source', 'Ecommerce');
                    })->whereIn('status_order', [4, 5])->pluck('id')->toArray();

                    $quoteidecommfinal = $quoteEcomm->whereHas('customer', function ($q) {
                        $q->where('zoho_lead_source', 'Ecommerce');
                    })->whereIn('status_order', [5])->pluck('id')->toArray();

                    $quoteid = $quoteNotEcomm->whereHas('customer', function ($q) {
                        $q->where('zoho_lead_source', '!=', 'Ecommerce');
                    })->whereIn('status_order', [4, 5])
                        ->whereNotIn("sale_representative_id", $excludeSelRep)
                        ->pluck('id')->toArray();

                    $quoteidfinal = $quoteNotEcomm->whereHas('customer', function ($q) {
                        $q->where('zoho_lead_source', '!=', 'Ecommerce');
                    })->whereIn('status_order', [5])
                        ->whereNotIn("sale_representative_id", $excludeSelRep)
                        ->pluck('id')->toArray();

                    $estimateApproveEcomm = UsEstimateInvoice::whereIn('po_num', $quoteidecomm)
                        ->where('status', 2)
                        ->sum('total');

                    $estimateApprove = UsEstimateInvoice::whereIn('po_num', $quoteid)
                        ->where('status', 2)
                        ->sum('total');

                    $invoice = Invoice::whereIn('po_num', $quoteid)
                        ->where('status', 2)
                        ->sum('total');

                    $invoicePaid = Invoice::with('customer_payment_status_detail')
                        ->whereIn('po_num', $quoteid)
                        ->whereHas('customer_payment_status_detail')
                        ->where('status', 2)
                        ->sum('total');

                    $results[] = [
                        'name' => $name,
                        'Total Ecommerce Quote' => count($quoteidecomm),
                        'Total Ecommerce Quote Complete' => count($quoteidecommfinal),
                        'Total Traditional Quote' => count($quoteid),
                        'Total Traditional Quote Complete' => count($quoteidfinal),
                        'Estimate Traditional Invoice' => $estimateApprove,
                        'Estimate Ecommerce Invoices' => $estimateApproveEcomm,
                        'Total Invoice' => $invoice,
                        'Total Payment Link Invoice' => $invoicePaid,
                    ];
                }
                return view('vendor.voyager.rfq-reports.report', compact("results"));

// Generate a text summary for all users
                $text = "";

                foreach ($results as $result) {
                    $text .= $result['name'] . "\n";
                    $text .= "Total Traditional Quote: " . $result['Total Traditional Quote'] . "\n";
                    $text .= "Total Traditional Quote Complete: " . $result['Total Traditional Quote Complete'] . "\n";
                    $text .= "Estimate  Traditional Invoice: " . $result['Estimate Traditional Invoice'] . "\n";
                    $text .= "Total Ecommerce Quote: " . $result['Total Ecommerce Quote'] . "\n";
                    $text .= "Total Ecommerce Quote Complete: " . $result['Total Ecommerce Quote Complete'] . "\n";
                    $text .= "Estimate  Ecommerce Invoices: " . $result['Estimate Ecommerce Invoices'] . "\n";
                    $text .= "Total  Invoice: " . $result['Total Invoice'] . "\n";
                    $text .= "Total Payment Link Invoice: " . $result['Total Payment Link Invoice'] . "\n";
                    $text .= "-----------------------------\n";
                }

                dd($text);
            }

        }


        $invoiceallid = Invoice::where('status', 2)->pluck('id')->toArray();

        $quote = "";
        $estimate_invoice = "";
        $invoice = "";
        $openurl = "";
        $openurltype = "";
        $orderIds = [];


        if ($request->record_id) {
            if ($request->module == 1) {
                if ($request->type == 'ref') {
                    $quote = UsCustomerOrderLastest::where('ref_order_id', $request->record_id)->first();
                    if (!$quote) {
                        return redirect()->back()->with(['message' => 'Not Found', 'alert-type' => 'error']);
                    }
                    $openurl = "https://erp.print247.us/admin/us-customer-order-latests/" . $quote->id . "/quote?iframe=1";
                    $openurltype = "html";
                } else {
                    $quote = UsCustomerOrderLastest::find($request->record_id);
                    if (!$quote) {
                        return redirect()->back()->with(['message' => 'Not Found', 'alert-type' => 'error']);
                    }
                    $openurl = "https://erp.print247.us/admin/us-customer-order-latests/" . $quote->id . "/quote?iframe=1";
                    $openurltype = "html";
                }
            }
            if ($request->module == 2) {
                $inv = UsEstimateInvoice::find($request->record_id);
                if (!$inv) {
                    return redirect()->back()->with(['message' => 'Not Found', 'alert-type' => 'error']);
                }

                $openurl = "https://erp.print247.us/admin/us-estimate-invoice/" . $inv->id;
                $openurltype = "pdf";
                $quote = UsCustomerOrderLastest::where('id', $inv->po_num)->first();
            }
            if ($request->module == 3) {
                $inv = Invoice::find($request->record_id);
                if (!$inv) {
                    return redirect()->back()->with(['message' => 'Not Found', 'alert-type' => 'error']);
                }
                $openurl = "https://erp.print247.us/admin/query-account/" . $inv->id;
                $openurltype = "pdf";
                $quote = UsCustomerOrderLastest::where('id', $inv->po_num)->first();
            }
            if ($request->module == 4) {
                $pdf = Pdf::where('serial', $request->record_id)->first();
                if (!$pdf) {
                    return redirect()->back()->with(['message' => 'Not Found', 'alert-type' => 'error']);
                }
                $openurl = "https://erp.print247.us/admin/pdfs/{$pdf->serial}/preview";
                $openurltype = "pdf";

                $inv = Invoice::find($pdf->invoice_id);
                $quote = UsCustomerOrderLastest::where('id', $inv->po_num)->first();
            }
            if ($request->module == 5) {
                if ($request->type == 'ref') {
                    $order = UsCustomerOrder::where('ref_order_id', $request->record_id)->first();
                    if (!$order) {
                        return redirect()->back()->with(['message' => 'Not Found', 'alert-type' => 'error']);
                    }
                    $openurl = "https://erp.print247.us/admin/portal-complete-orders/pdf/" . $order->id;
                    $openurltype = "pdf";

                    $inv_id = $order->inv_detail->invoice_id;
                    $inv = Invoice::find($inv_id);
                    $quote = UsCustomerOrderLastest::where('id', $inv->po_num)->first();
                } else {
                    $order = UsCustomerOrder::find($request->record_id);
                    if (!$order) {

                        return redirect()->back()->with(['message' => 'Not Found', 'alert-type' => 'error']);
                    }
                    $openurl = "https://erp.print247.us/admin/portal-complete-orders/pdf/" . $order->id;
                    $openurltype = "pdf";
                    $inv_id = $order->inv_detail->invoice_id;
                    $inv = Invoice::find($inv_id);
                    $quote = UsCustomerOrderLastest::where('id', $inv->po_num)->first();
                }
            }


            $estimate_invoice = UsEstimateInvoice::where('po_num', $quote->id)->get();
            $invoice = Invoice::where('po_num', $quote->id)->get();

        }
        
        if(@$inv){
            $orderIds = UsCustomerOrder::where('inv_no', $inv->id)->pluck('ref_order_id')->toArray();   
        }
//        dd($openurl);
        $recordid = $request->record_id ?? null;
        $module = $request->module ?? null;
        $type = $request->type ?? null;
        // $orderIds = [8939,8832,8888,8892,8837,8823,8793];

        return view("vendor.voyager.rfq-reports.browse", compact('quote', 'estimate_invoice', 'invoice', 'module', 'type', 'recordid', 'invoiceallid', 'openurl', 'openurltype','orderIds'));
    }

    public function getPaymentData($id)
    {
        $paymentData = DB::table('us_customer_account_payment_status_detail')
            ->select('id', 'amount', 'image', 'created_at')
            ->where('invoice_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($paymentData);
    }

    public function getOrdersShipmentTags(Request $request)
    {
        $orderIds = $request->ids;
        $shipmentTagController = new ShipmentTagController();
        $orders = $shipmentTagController->getShipmentTags($request,$orderIds);
        $html = "<div class='row' id='orders-container'>";
        $columnClass = "6";
        $logisticInfo = logisticInfo();
        foreach($orders as $order){
            $html .= view('vendor.voyager.shipment-tags.shipment-tag', compact('order','columnClass','logisticInfo'))->render();
        }
        $html .= "</div>";
        return response()->json(['status' => true, 'html' => $html]);
    }
}
