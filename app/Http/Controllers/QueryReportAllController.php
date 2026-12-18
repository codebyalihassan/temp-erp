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
use App\QueryTag;
use App\UsEstimateInvoiceFinishing;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class QueryReportAllController extends Controller
{
    public function index(Request $request)
    {
//        $query = UsCustomerOrderLastest::where('id', '>', 1)->get();
//
//        $query=UsCustomerOrderLastest::where('id','>',1)->get();
//        foreach ($query as $singlequery){
//            $count = Audit::where(function($query) {
//                $query->where('old_values', 'LIKE', '%"status_order":3%')
//                    ->orWhere('old_values', 'LIKE', '%"status_order":2%');
//            })
//                ->where('new_values', 'LIKE', '%"status_order":4%')
//                ->where('auditable_type', 'App\Models\UsCustomerOrderLastest')
//                ->where('auditable_id', $singlequery->id)
//                ->count(); // Gets the total count
//
//            if(@$count) {
//                $singlequery->version = $count;
//                $singlequery->timestamps = false;
//                $singlequery->save();
//                $singlequery->timestamps = true;
//
//            }
//        }
//        dd('as');




        $dataall = [];

        $salerepall = User::whereHas('roles', fn($q) => $q->where('name', 'active_agents'))->get();

        $from_date = $request->from_date ?? date('Y-m-01', strtotime('first day of last month'));
        $to_date = $request->to_date ?? date('Y-m-t', strtotime('last day of last month'));
        $salerep = $request->salerep ?? "all";

        $query = UsCustomerOrderLastest::query()
            ->whereBetween('created_at', [$from_date, $to_date])
            ->whereIn('status_order', [4, 5])
            ->when($salerep !== "all", fn($q) => $q->where('sale_representative_id', $salerep))
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('sale_representative_id');
//        ddWithUserId(43,$query,$salerep);

        foreach ($query as $key => $salerepquery) {
            $estimatetotal = $salerepquery->where('status_order', 5)->count();
            $estimateids=$salerepquery->where('status_order', 5)->pluck('id')->toArray();
            $invoicepaid=Invoice::wherehas('customer_payment_status_detail')->wherein('po_num',$estimateids)->count();
            $totalcustomersuccess=Invoice::wherehas('customer_payment_status_detail')->wherein('po_num',$estimateids)->pluck('customer_id')->toArray();
            $totalcustomersuccess=array_unique($totalcustomersuccess);
//            dd($totalcustomersuccess);
            $successcustomer=count($totalcustomersuccess);
            $invoicepaidtotal=Invoice::wherehas('customer_payment_status_detail')->wherein('po_num',$estimateids)->where('status',2)->sum('total');
            $quotetotal = $salerepquery->where('status_order', 4)->count();
            $reorder = $salerepquery->where('status_order', 5)->whereNotNull('p_id')->count();
            $total = max($estimatetotal + $quotetotal, 1);

            foreach ($salerepquery as $singlequery) {
                $invoice = $singlequery->main_invoices->last();
                if (!$invoice) continue;

                $disc = $totalcalculate = $totalsuggested = $totalproductcost = 0;

                foreach ($invoice->estimate_detail as $invoice_detail) {
                    $orderDetail = json_decode($invoice_detail->json);
                    $qty = $invoice_detail->unit_quantity;

                    if ((int)$qty === array_sum(json_decode($orderDetail->sku_qty1))) {
                        $tier = 1;
                    } elseif ((int)$qty === array_sum(json_decode($orderDetail->sku_qty2))) {
                        $tier = 2;
                    } elseif ((int)$qty === array_sum(json_decode($orderDetail->sku_qty3))) {
                        $tier = 3;
                    } else {
                        continue;
                    }

                    $calculatedPrice = $orderDetail->{"actual_cost$tier"};
                    $totalunitprice = json_decode($orderDetail->total_unit_price)[$tier - 1] ?? $calculatedPrice;
                    $suggestedPrice = $invoice_detail->unit_price;

                    $totalcalculate += $qty * $calculatedPrice;
                    $totalsuggested += $qty * $suggestedPrice;
                    $totalproductcost += $qty * $totalunitprice;
                    $disc += $qty * ($calculatedPrice - $totalunitprice);
                }

                $totalproductcost = max($totalproductcost, 1);
                $margin = (($totalsuggested * 100) / $totalproductcost) - 100;

                $singlequery->product_cost = $totalproductcost;
                $singlequery->total_calculate = $totalcalculate;
                $singlequery->total_suggested = $totalsuggested;
                $singlequery->disc = $disc;
                $singlequery->margin = $margin;
            }

            $allid = $salerepquery->pluck('id')->toArray();
            $allcustomerid = $salerepquery->pluck('customer_id')->toArray();
            $deadcustomer=Customer::where('sale_representative', $key)->whereNotIn('id',$allcustomerid)->count();
            $active_customer=Customer::where('sale_representative', $key)->whereIn('id',$allcustomerid)->count();




            $customer_ids = Invoice::where('status', 2)->whereIn('po_num', $allid)->pluck('customer_id')->toArray();

            $customernewbuss = Customer::where('sale_representative', $key)->whereIn('id', $customer_ids)
                ->whereBetween('created_at', ["$from_date 00:00:00", "$to_date 23:59:59"])
                ->count();
            $customernewbussid = Customer::where('sale_representative', $key)->whereIn('id', $customer_ids)
                ->whereBetween('created_at', ["$from_date 00:00:00", "$to_date 23:59:59"])
                ->pluck('id')->toArray();

            $invoicesumbuss = Invoice::where('status', 2)->wherehas('customer_payment_status_detail')
                ->whereBetween('created_at', ["$from_date 00:00:00", "$to_date 23:59:59"])
                ->whereIn('customer_id', $customernewbussid)
                ->sum('total');

            $dataall[$key] = [
                'new_business_customer' => $customernewbuss,
                'new_business_amount' =>(int) $invoicesumbuss,
                'dead_customer' =>(int) $deadcustomer,
                'active_customer' =>(int) $active_customer,
                'success_customer' =>(int) $successcustomer,
                'query' => $salerepquery,
                'invoice_paid_count' => $invoicepaid,
                'invoice_paid_total' =>(int) $invoicepaidtotal,
                'reorder' => $reorder,
                'total_quote' => $total,
                'quote' => $quotetotal,
                'estimate' => $estimatetotal,
                'percentage' => round(($estimatetotal * 100) / $total, 2),
                'name' => @$salerepquery[0]->sale_represent->name,
                'total_customer' => Customer::where('sale_representative', $key)
                    ->whereDate('created_at', '<=', $from_date)
                    ->count(),

                'customer_this_range' => Customer::where('sale_representative', $key)
                    ->whereBetween('created_at', ["{$from_date} 00:00:00", "{$to_date} 23:59:59"])
                    ->count(),

            ];

            foreach (QueryTag::all() as $singlequerytag) {
                $dataall[$key]['tag'][$singlequerytag->name] = $salerepquery->where('tag', $singlequerytag->id)->count();
            }
        }

        uasort($dataall, function ($a, $b) {
            if ($a['percentage'] == $b['percentage']) {
                return 0;
            }
            return ($a['percentage'] > $b['percentage']) ? -1 : 1;
        });

        return view('vendor.voyager.query-report-all.browse', compact('salerepall', 'from_date', 'to_date','salerep', 'query', 'dataall'));
    }
    public function quickview($id)
    {
        $query=UsCustomerOrderLastest::find($id);
        return view('vendor.voyager.query-report-all.quickview',compact('query'));
    }



}
