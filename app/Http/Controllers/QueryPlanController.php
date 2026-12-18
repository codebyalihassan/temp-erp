<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use App\CommercialOrder;
use App\CommercialOrderDetail;
use App\ProjectCalculation;
use App\Services\QueryPlanRetryService;
use App\Traits\CommercialOrderTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QueryPlanController extends Controller
{
    public function index(Request $request)
    {
        if(auth()->user()->id==54  && @$_REQUEST['processing'] == 1){
            processingSizeSameMachine($request->id);

        }
        $plans = ProjectCalculation::where("query_id", $request->id);
        // $endTime = Carbon::now();
        // $inProcessPlan = (clone $plans)
        //     ->where("status", "!=", 5)
        //     ->orderBy("id") // ensure consistent "first 100" records
        //     ->take(100)
        //     ->whereRaw("TIMESTAMPDIFF(MINUTE, COALESCE(retry_start_time, created_at), NOW()) > 15")
        //     ->first();
        // if ($inProcessPlan) {
        //     $message = "Looks Like the query is stuck in processing. Please check & fix the issue.";
        //     $message .= "\n" . url("admin/query-plans/" . $inProcessPlan->id);
        //     zohoCliqSendTextMessageInChannel("channel_id", $message);
        // }
        $plans = $plans->get();
        $timezone = $plans->isNotEmpty() ? ($plans->first()->timezone ?? null) : null;
        $idr_api_status = $this->fetchIdrApiStatus($request->id ?? null, $timezone);
        $this->attachApiStatus($plans, $idr_api_status);
        return view('vendor.voyager.query-plans.table', compact("plans", "idr_api_status"))->render();
    }

    public function create()
    {

    }

    public function store(Request $request)
    {
    }

    public function show($id)
    {
        $plans = ProjectCalculation::where("query_id", $id)->get();
        if ($plans->isEmpty()) {
            if (isAjaxRequest()) {
                return response('', 404);
            }
            return redirect()->back()->with(['message' => 'No plans found', 'alert-type' => 'error']);
        }

        $timezone = $plans->first()->timezone ?? null;
        $idr_api_status = $this->fetchIdrApiStatus($id, $timezone);
        $this->attachApiStatus($plans, $idr_api_status);

        if (isAjaxRequest()) {
            return view('vendor.voyager.query-plans.table', compact("plans", "idr_api_status"))->render();
        }
        $checkbutton = $plans->isNotEmpty() ? UsCustomerOrderLastest::find($plans->first()->query_id) : null;
        return view('vendor.voyager.query-plans.index', compact("plans", "idr_api_status", "checkbutton"));
    }

    public function edit($id)
    {
        $plans = ProjectCalculation::where("query_id", $id)->get();
        return view('vendor.voyager.query-pans.i', compact("plans"));
    }

    public function update(Request $request, $id)
    {
        $project = ProjectCalculation::find($id);
        app(QueryPlanRetryService::class)->retry($project);
        return redirect()->back()->with(['message' => 'Plan is in Processing again', 'alert-type' => 'success']);
    }

    public function view_images(Request $request, $id)
    {
        $project = ProjectCalculation::find($id);
        if (!$project) {
            return redirect()->back()->with(['message' => 'Plan not  found', 'alert-type' => 'error']);
        }
        return view('vendor.voyager.query-plans.view-images', compact("project"));
    }

    private function attachApiStatus($plans, $idrApiStatus): void
    {
        $response = json_decode($idrApiStatus, true);
        $finalStatus = $response['data'] ?? [];

        foreach ($plans as $plan) {
            $matched = collect($finalStatus)->firstWhere('file_name', $plan->xml_file_name);
            $plan->api_status = $matched['status'] ?? '-';
        }
    }

    /**
     * Fetch IDR API status from dynamic_xml/status_fetch.php
     */
    private function fetchIdrApiStatus($queryId, $timezone)
    {

        $dynamicurl = check_ip();
       
        $url = $dynamicurl . '/dynamic_xml/status_fetch.php?query_id=' . (int) $queryId . '&timezone=' . urlencode((string) $timezone);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode >= 200 && $httpCode < 400 && $response !== false) {
            return $response;
        }
        return '-';
    }

    public function approves($id)
    {
        $check = UsCustomerOrderLastest::find($id);
        if (!$check) {
            return redirect()->back()->with(['message' => 'Query not found', 'alert-type' => 'error']);
        }
        if (!queryPlansReadyForPendingManager((int) $id)) {
            return redirect()->back()->with([
                'message' => 'All plans must be complete before this query can go to Pending Manager.',
                'alert-type' => 'error',
            ]);
        }
        if ((int) $check->status_order === 1) {
            $check->status_order = 2;
        }
        $check->processing = 0;
        $check->save();
        return redirect('/admin/us-customer-order-latests')->with(['message' => 'Query is Approved', 'alert-type' => 'success']);
    }

}
