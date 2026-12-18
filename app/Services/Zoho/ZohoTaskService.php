<?php

namespace App\Services\Zoho;


use App\CommercialOrderCategory;
use App\Models\ActiveScope;
use App\Models\Audit;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrder;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\PendingApproval;
use App\State;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use function RingCentral\Psr7\str;

class ZohoTaskService
{
    public $zohoAuthService;
    public $Module_Base_URL = "https://www.zohoapis.com/crm/v6/Tasks";
    public $fields = [
        "id",
        "Owner", // User ID
        '$se_module',
        "New_Address",
        "Old_Address",
        "Description",
        "Status", // Completed, In Progress, Cancelledr
        "Priority", // High
        "ERP_Order_No",
        "Subject", //Shipping Address Modification Confirmation
        "What_Id", // Customer ID
        "Who_Id", //Contact ID
        "ERP_REF_TYPE",
        "ERP_REF_ID",
        "US_States",
        "State_Outside_US",
    ];

    public function __construct()
    {
        $this->zohoAuthService = new ZohoAuthService();

    }

    public function index()
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $token = $getToken["token"];
            $headers = [
                'Authorization' => "Bearer $token",
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->get($this->Module_Base_URL,["fields" => implode(",",$this->fields)]);
            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && array_key_exists("data", $response) && array_key_exists("info", $response)) {
                    return ["status" => "success", "message" => "Tasks found", "data" => $response["data"]];

                    $invoices = $response["invoices"];
                    dd($invoices);
                }
            }
        

            dd($response, $response->json());
        } else {
            return $getToken;
        }
    }

    public function show($id)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->get($this->Module_Base_URL . "/$id");

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Tasks found", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                dd($response, $response->json());
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    function createOrUpdate($pendingApprovalId)
    {
        $requestForData = $this->makeTaskData($pendingApprovalId);
        if($requestForData["status"] == "error"){
            return $requestForData;
        }
        $payloadData = $requestForData["data"];
        $pendingApproval = PendingApproval::find($pendingApprovalId);
        if(!$pendingApproval){
            return ["status" => "error", "message" => "Pending Approval not found"];
        }
        $id = null;
        if($pendingApproval->zoho_ref_id){
            $id = $pendingApproval->zoho_ref_id;
        }

        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $request = Http::withHeaders($headers);
            if($id){
                $response = (clone $request)->put($this->Module_Base_URL . "/$id", $payloadData);
            }else{
                $response = (clone $request)->post($this->Module_Base_URL, $payloadData);
            }
            
            if ($response->successful()) {
                $response = $response->json();

                if (is_array($response) && array_key_exists("data", $response)) {
                    $responseData = $response["data"];
                    foreach($responseData as $key => $data){
                        if(@$data["code"] == "SUCCESS"){
                            $id = $data["details"]["id"];
                            $erpId = $payloadData["data"][$key]["ERP_REF_ID"];
                            //Do it with DB
                            DB::table("pending_approvals")->where("id", $erpId)->update(["zoho_ref_id" => $id]);
                        }
                    }
                    return ["status" => "success", "message" => "Tasks Sync Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                dd($response, $response->json(), json_encode($response->json()), $payloadData,json_encode($payloadData));
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    function makeTaskData($approvalId)
    {
        $data = [];
     
        $pendingApproval = PendingApproval::with([
            'user' => function ($query) {
                $query->withoutGlobalScope(ActiveScope::class)
                      ->select('id', 'zoho_client_id');
            },
        ])->find($approvalId);
        if(!$pendingApproval){
            return ["status" => "error", "message" => "Pending Approval not found"];
        }
        $order = UsCustomerOrder::find($pendingApproval->module_id);
        if(!$order){
            return ["status" => "error", "message" => "Order not found"];
        }
        if($order->new_status == 50){
            return ["status" => "error", "message" => "Order has been Cancelled"];
        }
        if($pendingApproval->zoho_ref_id){
            $data["id"] = $pendingApproval->zoho_ref_id;
        }
        $data["Owner"] = [
            "id" => $pendingApproval->user->zoho_client_id
        ];
        $data['$se_module'] = "Accounts";
        $paylaod = json_decode($pendingApproval->request_payload);
        if(!property_exists($paylaod, "address_id")){
            return ["status" => "error", "message" => "New Address Id not found"];
        }
        $newAddressId = $paylaod->address_id;
        $oldAddressId = $order->shipping_id;
        if($newAddressId == $oldAddressId){
            $audit = Audit::where("event", "updated")
            ->where("auditable_type", "App\Models\UsCustomerOrder")
            ->where("auditable_id", $order->id)
            ->where("new_values","like", "%shipping_id%")
            ->where("created_at", ">", $pendingApproval->created_at)
            ->first();
            if($audit){
                $oldAddressId = json_decode($audit->old_values)->shipping_id;
            }
        }
        $NewAddress = CustomerShipTo::find($newAddressId);
        if(!$NewAddress){
            return ["status" => "error", "message" => "New Address not found"];
        }
        $data["New_Address"] = $NewAddress->address . " " . $NewAddress->city . " " . $NewAddress->state . " " . $NewAddress->zipcode;
        $OldAddress = CustomerShipTo::find($oldAddressId);
        if(!$OldAddress){
            return ["status" => "error", "message" => "Old Address not found"];
        }
        $data["Old_Address"] = $OldAddress->address . " " . $OldAddress->city . " " . $OldAddress->state . " " . $OldAddress->zipcode;
        $statuses = ["In Progress","Cancelled","Completed"];
        $data["Subject"] = "Shipping Address Modification Confirmation";
        $data["Description"] = $pendingApproval->comments ?? "Description";
        $data["Status"] = $statuses[$pendingApproval->status];
        $data["Priority"] = "High";
        $data["ERP_Order_No"] = $order->ref_order_id;
        $customer = Customer::find($order->customer_id);
        $data["What_Id"] = ["id" => $customer->zoho_ref_id];
        // $data["Who_Id"] = ["id" => $customer->contact_first->zoho_id];
        $data["ERP_REF_TYPE"] = "pending_approval";
        $erpRefId = $pendingApproval->id;
        $data["ERP_REF_ID"] = "$erpRefId";
        if($NewAddress->state){
            $state = State::where("code", $NewAddress->state)->orWhere("name", $NewAddress->state)->first();
            if(!$state){
                return ["status" => "error", "message" => "State not found"];
            }
            $data["US_States"] = $state->name;
        }
        $data["Due_Date"] = date("Y-m-d",strtotime("+5 days"));
        $data = ["data" => [$data]];
        return ["status" => "success", "data" => $data];
    }
}