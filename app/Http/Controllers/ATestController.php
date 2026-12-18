<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\Models\Audit;
use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsEstimateInvoice;
use App\ProjectCalculation;
use App\Traits\Xml2;
use App\Traits\XmlOutputsDynamic;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log as Logs2;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class ATestController extends Controller
{
use Xml2;
use XmlOutputsDynamic;
    public function reProcess2(Request $request, $id)
    {

        if (checkUserRoles("admin")) {
            $query = UsCustomerOrderLastest::with("order_Detail")->find($id);
            if ($query) {
                if ($query->id > 4000) {
                    if ($query->order_Detail->first()->type == 1) {
                        if ($query->status_order == 5) {
                            $estimates = UsEstimateInvoice::where("po_num", $id)->where("status", "!=", 1)->count();
                            if ($estimates) {
                                return response()->json(["status" => "error", "message" => "Delete Estimate First"]);
                            }
                            $invoices = Invoice::where("po_num", $id)->where("status", 2)->count();
                            if ($invoices) {
                                return response()->json(["status" => "error", "message" => "Delete Estimate First"]);
                            }
                        }
                        if ($query->status_order == 6) {
                            return response()->json(["status" => "error", "message" => "Query is Cancelled"]);
                        }
                        $hasDxfFilePath = true;
                        foreach ($query->order_Detail as $detail) {
                            if (!$detail->dxf_file_path) {
                                $hasDxfFilePath = false;
                                break;
                            }
                        }
                        if (!$hasDxfFilePath) {
                            return response()->json(["status" => "error", "message" => "DXF not found"]);
                        }
                        $query->processing = 1;
                        $query->status_order = 1;
                        $query->status_for_die = 2;
                        $query->save();
                        $this->createXML2($id);

                        //                        foreach ($query->order_Detail as $detail) {
                        //                            $detail->plans = null;
                        //                            $detail->save();
                        //                        }
                        return response()->json(["status" => "success", "message" => "Query Processing Start."]);
                    }
                    return response()->json(["status" => "error", "message" => "Only Folding Carton queries can be processed."]);
                }
                return response()->json(["status" => "error", "message" => "Only New queries can be processed."]);
            }
            return response()->json(["status" => "error", "message" => "Query Not Found"]);
        }
        return response()->json(["status" => "error", "message" => "Access Error"]);
    }
    function getdataDynamic($name)
    {
        try {


            $project = ProjectCalculation::with("quote")->where('xml_file_name', $name)->first();

            if (@$project) {
//                if ($project->quote && $project->quote->status_order < 2 && $project->status != 5) {
                    $this->outpucheck($project, 1);
                    $project = ProjectCalculation::where('xml_file_name', $name)->first();
                    $project->out_xml_fail_count += 1;
                    $project->post = 1;
                    $project->save();
                    return true;
//                }
            }else{
                return false;

            }
        }catch (\Exception $e) {
            Logs2::info("XML OUTPUT DYNAMIC ERROR FOR FILE NAME: " . $name . " ERROR: " . $e->getMessage());
            return false;
        }
    }
    public function test()
    {
        $project = ProjectCalculation::with("quote")->where('id', 61820)->first();
      $this->createLayout($project);
    }

    //
}
