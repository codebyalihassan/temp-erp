<?php

namespace App\Http\Controllers;

use App\CategoryName;
use App\Customer;
use App\Http\Controllers\Controller;

//use App\Models\VendorManagement\Vendor;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\State;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Supplier;
use App\Vendor;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class QueryCalculationReportController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index()
    {
        $invoices = Invoice::with("estimate_detail.invoice_main.querymain")
            ->whereHas("customer_payment_status_detail")
            ->whereHas("estimate_detail",function($q){
                $q->where("line_total","!=",0)
                ->where("unit_quantity","!=",0);
            })
            ->where("po_num", ">", 3180)
            ->where("po_num", "!=", "manual")
            ->where("invoice_type", 0)
            ->get();
        $data = [];
        $types = FileType::pluck("name", "id")->toArray();
        $arr = [];
        $ids = [];
        foreach ($invoices as $invoice) {
            foreach ($invoice->estimate_detail as $invoice_detail) {
//                dd($invoice_detail);
                $orderDetail = json_decode($invoice_detail->json);
                $type = $orderDetail->type;
                $type = $type == 1 ? 2 : ($type == 2 ? 1 : $type);
                $type = $types[$type];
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
                $calculatedPriceColumn = "actual_cost" . $tier;
                $calculatedPrice = $orderDetail->$calculatedPriceColumn;
                $suggestedPrice = $invoice_detail->unit_price;

                $calculatedTotalPrice = $qty * $calculatedPrice;
                if($calculatedTotalPrice == 0){
                    continue;
                }
                $invoice_detail->calculated_unit_price = $calculatedPrice;
                $invoice_detail->calculated_price_total = $calculatedTotalPrice;

                if ($calculatedPrice == $suggestedPrice) {
                    $cat = "equal";
                } elseif ($calculatedPrice > $suggestedPrice) {
                    $percentage = (($calculatedTotalPrice - $invoice_detail->line_total) / $calculatedTotalPrice) * 100;
                    $invoice_detail->percentage = $percentage;
                    $invoice_detail->margin = ($percentage / 100) * $calculatedTotalPrice;
                    $cat = "low";
                } else {
                    $percentage = (($invoice_detail->line_total / $calculatedTotalPrice) * 100) - 100;
                    $invoice_detail->percentage = $percentage;
                    $invoice_detail->margin = ($percentage / 100) * $calculatedTotalPrice;
                    $cat = "up";
                }
                $data[$type][$cat][] = $invoice_detail;
            }
        }
        return view("vendor.voyager.query_report.calculation-report", compact("data"));
    }
}
