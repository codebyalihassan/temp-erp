<?php

namespace App\Services\Zoho;


use App\CommercialOrderCategory;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

use function RingCentral\Psr7\str;

class ZohoPaymentsService
{
    public $zohoAuthService;
    public $Module_Base_URL = "https://www.zohoapis.com/crm/v6/Payments";

    public function __construct()
    {
        $this->zohoAuthService = new ZohoAuthService();
    }

    public function index()
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $token = $getToken["token"];
            //            $headers = [
            //                'Authorization' => 'Zoho-oauthtoken ' . $getToken["token"],
            //                'X-com-zoho-invoice-organizationid' => "862239896"
            //            ];
            $headers = [
                'Authorization' => "Bearer $token",
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->get($this->Module_Base_URL);
            if ($response->successful()) {
                $response = $response->json();
                $this->notifyZohoSyncStuck('Payment list response was not handled');
                dd($response, "okok");
                if (is_array($response) && array_key_exists("message", $response) && $response["message"] == "success") {

                    $invoices = $response["invoices"];
                    $this->notifyZohoSyncStuck('Payment list stopped on the invoice payload');
                    dd($invoices);
                }
            }

            $this->notifyZohoSyncStuck('Payment list request failed');
            dd($response, $response->json());
        } else {
            return $getToken;
        }
    }

    public function store($data)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->post($this->Module_Base_URL, $data);

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Invoice Added Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                // $error_message = $response->error();
                $this->notifyZohoSyncStuck('Payment request failed: ' . $response->error());
                dd($response, $response->json(), $data);
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    public function upsert($data)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->post($this->Module_Base_URL . "/upsert", $data);

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Payments Saved In Zoho", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Payment request failed: ' . $response->error());
                return ["status" => "error", "message" => $response->failed()];
            }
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
                    return ["status" => "success", "message" => "Invoice found", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Payment request failed: ' . $response->error());
                dd($response, $response->json());
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    public function update($id, $data)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->put($this->Module_Base_URL . "/$id", $data);
            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Invoice Updated Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Payment request failed: ' . $response->error());
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    function handleInvoicePayments($paymentId = null)
    {
        $payments = UsCustomerAccountPaymentStatusDetail::with("invoice")
            ->whereHas("invoice", function ($query) {
                $query->whereHas("customer", function ($query) {
                    $query->where("zoho_ref_id", "!=", null);
                })
                    ->whereHas("sale_person_name", function ($query) {
                        $query->where("zoho_client_id", "!=", null);
                    });
            })
            ->where("zoho_sync", 0);
        if ($paymentId) {
            $payments->where("id", $paymentId);
        }
        $payments = $payments->limit(100)->get()->groupBy("invoice_id");

        $data = [];
        foreach ($payments as $invoiceId => $payments) {
            $invoice = $payments->first()->invoice;
            if (!$invoice) {
                return ["status" => "error", "message" => "Invoice not found"];
            }
            if ($invoice->delete_status == 3) {
                $inv_status = "Cancelled";
            } else {
                switch ($invoice->inv_status) {
                    case 1:
                        $inv_status = "Approved";
                        break;

                    default:
                        $inv_status = "Created";
                        break;
                }
            }
            $ownerId = @$invoice->sale_person_name->zoho_client_id;
            $customerId = @$invoice->customer->zoho_ref_id;
            $projectId = @$invoice->querymain->project->zoho_ref_id;
            if (!$ownerId || !$customerId) {
                $this->notifyZohoSyncStuck('Owner or Customer not found for payment id: ' . $payment->id);
                return ["status" => "error", "message" => "Owner or Customer not found"];
            }
            $totalAmount = $invoice->total;
            foreach ($payments as $payment) {

                $singlePayment = [
                    "Owner" => [
                        "id" => $ownerId
                    ],
                    "Customer_Name" => [
                        "id" => $customerId
                    ],
                    "Name" => "$invoiceId",
                    "Total_Amount" => $totalAmount,
                    "Amount_Received" => $payment->amount,
                    "Invoice_Status" => $inv_status,
                    "Amount_Receive_Date" => date("Y-m-d", strtotime($payment->payment_date)),
                    "ERP_ID" => "{$payment->id}",
                ];
                if ($payment->zoho_ref_id) {
                    $singlePayment["id"] = $payment->zoho_ref_id;
                }
                if($projectId){
                    $singlePayment["Project_Name"] = [
                        "id" => $projectId
                    ];
                }
                $data[] = $singlePayment;
            }
        }
        // dd($data,'okok');

        $payload = ["data" => $data];
        $response = $this->upsert($payload);

        if ($response["status"] == "success") {
            foreach ($response["data"] as $key => $payment) {
                if (@$payment["code"] == "SUCCESS") {
                    $erpId = @$data[$key]["ERP_ID"];
                    $zohoId = @$payment["details"]["id"];

                    // Update zoho_ref_id for all payments (successful or not)
                    if ($zohoId && $erpId) {
                        $paymentRecord = UsCustomerAccountPaymentStatusDetail::find($erpId);
                        if ($paymentRecord) {
                            $paymentRecord->zoho_ref_id = $zohoId;
                            $paymentRecord->zoho_sync = 1;
                            $paymentRecord->save();
                        }
                    }
                }
            }
        }

        if ($response["status"] == "success") {
            return [
                "status" => "success",
                "message" => "Payments Saved In Zoho",
                "data" => $response["data"],
            ];
        } else {
            $this->notifyZohoSyncStuck('Payments Not Saved In Zoho: ' . json_encode($response));
            return ["status" => "error", "message" => "Payments Not Saved In Zoho", "data" => @$response["data"]];
        }
    }
    function deleteZohoPayments()
    {
        $deletedPaymentIds = DB::table('us_customer_account_payment_status_detail')
            ->whereNotNull("deleted_at")
            ->where("zoho_sync", 0)
            ->limit(100)
            ->pluck("zoho_ref_id")
            ->toArray();


        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
            ];
            $response = Http::withHeaders($headers)->delete($this->Module_Base_URL . "?ids=" . implode(",", $deletedPaymentIds));
            if ($response->successful()) {
                DB::table('us_customer_account_payment_status_detail')->whereIn("zoho_ref_id", $deletedPaymentIds)->update(["zoho_sync" => 1]);
                return ["status" => "success", "message" => "Payments Deleted In Zoho", "data" => $response->json()];
            } else {
                return ["status" => "error", "message" => "Payments Not Deleted In Zoho", "data" => $response->json()];
            }
        } else {
            return ["status" => "error", "message" => "Authentication Error", "data" => $getToken];
        }
    }

    private function notifyZohoSyncStuck(string $reason): void
    {
        zohoCliqSendTextMessageInChannel(
            env('IT_ACKNOWLEDGEMENT_CHANNEL_ID'),
            "Zoho payment sync is stuck.\nReason: " . $reason
        );
    }
}
