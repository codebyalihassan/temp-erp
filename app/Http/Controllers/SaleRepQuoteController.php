<?php

namespace App\Http\Controllers;

use App\Exhibition;
use App\ExhibitionDetail;
use App\Log;
use App\Models\ExhibitionDetailStatus;
use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\QuoteReport;
use App\Traits\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaleRepQuoteController extends Controller
{
    public function index(Request $request)
    {
        if($request->type != "ajax" && empty($request->date) && empty($request->month)){
            return redirect("/admin/sale-rep-quotes?date=".date("Y-m-d"));
        }
        $quote_ids = DB::table("quote_reports")->where("status",1);
        if(!empty($request->date)){
            $strToTime = strtotime($request->date);
            $date = date("Y-m-d",$strToTime);
            $viewDate = date("M d, Y - l",$strToTime);
            $quote_ids = $quote_ids->whereDate("created_at",$date);
        }elseif(!empty($request->month)){
            $month = strtotime($request->month);
            $date = "";
            $viewDate = date("F Y",$month);
            $quote_ids = $quote_ids->whereMonth("created_at",date("m",$month))->whereYear("created_at",date("Y",$month));
        }else{
            $date = $viewDate = "";
            $quote_ids = $quote_ids->where("id",0);
        }
        $quote_ids = $quote_ids->pluck("created_at","query_id")->toArray();
        $ids = array_keys($quote_ids);
        $quotes = DB::table("us_customer_order_latests")
            ->select("us_customer_order_latests.id", "status_order", "users.name as user_name", "users.avatar", "sale_representative_id", "customers.company_name", "customer_id", "job_date", "ref_order_id")
            ->leftJoin('users', 'us_customer_order_latests.sale_representative_id', 'users.id')
            ->leftJoin('customers', 'customers.id', 'us_customer_order_latests.customer_id')
            ->whereIn("us_customer_order_latests.id", $ids)
            ->get();
        $saleReps = [];
        foreach ($quotes as $quote) {
            $saleReps[$quote->sale_representative_id][] = $quote;
        }
        $saleReps = $this->sortedByHighestQuotes($saleReps);
        $statusArr = [
            -3 => "Soft Edited",
            0 => "Created",
            1 => "Processing",
            2 => "Pending Manager",
            3 => "Pending Ceo",
            4 => "Quote Created",
            5 => "Estimate",
            6 => "Cancel",
        ];
        if($request->type == "ajax"){
            return view('vendor.voyager.sale-rep-quotes.quote-data', compact('saleReps',"statusArr"))->render();
        }
        return view('vendor.voyager.sale-rep-quotes.browse', compact('saleReps',"statusArr","date","viewDate"));
    }

    protected function sortedByHighestQuotes($saleReps): array
    {
        $subArrayCounts = array_map('count', $saleReps);
        arsort($subArrayCounts);
        $sortedKeys = array_keys($subArrayCounts);
        $sortedArray = [];
        foreach ($sortedKeys as $key) {
            $sortedArray[$key] = $saleReps[$key];
        }
        return $sortedArray;
    }
    protected function createQuoteCreatedRecords()
    {
        QuoteReport::truncate();
        $audits = DB::table("audits")->where("auditable_type", "App\Models\UsCustomerOrderLastest ")
            ->whereJsonContains('new_values', ['status_order' => 4])
            ->orWhereJsonContains('old_values', ['status_order' => 4])
            ->get(["auditable_id", "new_values", "old_values", "created_at"]);
        foreach ($audits as $audit) {
            $newValue = json_decode($audit->new_values);
            if (@$newValue->status_order && $newValue->status_order === 4) {
                DB::table("quote_reports")->insert(["query_id" => $audit->auditable_id, "created_at" => $audit->created_at]);
            } else {
                $oldValue = json_decode($audit->old_values);
                if (@$oldValue->status_order && $oldValue->status_order === 4) {
                    $quote = QuoteReport::where("query_id", $audit->auditable_id)->orderBy("id", "DESC")->first();
                    $quote->status = 0;
                    $quote->reverse_status = $newValue->status_order;
                    $quote->save();
                }
            }

        }
    }
}
