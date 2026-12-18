<?php

namespace App\Http\Controllers;

use App\RequestChangeShipment;
use Illuminate\Http\Request;
use App\Verify;

class RequestChangeShipmentController extends Controller
{
    public function index(Request $request)
    {
        $requests = RequestChangeShipment::with("invoice")->get();
        $data = ["all" => $requests];
        $statuses = ["pending", "approved", "rejected"];
        foreach ($statuses as $key => $status) {
            $data[$status] = $requests->where("status", $key);
        }
        return view("vendor.voyager.request-change-shipment.browse", compact('data'));
    }

    public function show(Request $request, $id)
    {
        $requestChangeShipment = RequestChangeShipment::with("invoice")->find($id);
        if (!$requestChangeShipment) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Request Not Found"]);
        }
//        if($request->status == 2){
//            return redirect()->back()->with(["alert-type" => "error", "message" => "Request Canceled"]);
//        }

        $status = $requestChangeShipment->status == 0 ? 'Pending' : ($requestChangeShipment->status == 1 ? 'Approved' : 'Rejected');
        $statusColor = $requestChangeShipment->status == 0 ? 'warning' : ($requestChangeShipment->status == 1 ? 'success' : 'danger');
        $invoice = $requestChangeShipment->invoice;
        $percentage = json_decode($requestChangeShipment->json, true);
        return view("vendor.voyager.request-change-shipment.read", compact('requestChangeShipment', 'invoice', 'percentage', 'status', 'statusColor'));
    }

    public function reject(Request $request, $id)
    {
        $requestChangeShipment = RequestChangeShipment::with("invoice")->find($id);
        if (!$requestChangeShipment) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Request Not Found"]);
        }
        $requestChangeShipment->status = 2;
        $requestChangeShipment->save();
        return redirect(url("admin/request-change-shipments"))->with(["alert-type" => "success", "message" => "Request Rejected Successfully"]);
    }

    public function edit(Request $request, $id)
    {
        $requestChangeShipment = RequestChangeShipment::with("invoice")->find($id);
        if (!$requestChangeShipment) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Request Not Found"]);
        }
        if (!checkUserRoles("admin")) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Access Denied"]);
        }
        if ($requestChangeShipment->status == 2) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Request Rejected"]);
        }
        if ($requestChangeShipment->status == 1) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Request Already Approved"]);
        }
        $invoice = $requestChangeShipment->invoice;
        return view("vendor.voyager.request-change-shipment.edit", compact('requestChangeShipment','invoice'));
    }
}
