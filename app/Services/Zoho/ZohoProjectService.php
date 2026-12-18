<?php

namespace App\Services\Zoho;


use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Project;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use function RingCentral\Psr7\str;

class ZohoProjectService
{
    public $zohoAuthService;
    public $Module_Base_URL = "https://www.zohoapis.com/crm/v6/Deals";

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
                'Authorization' => 'Zoho-oauthtoken ' . $getToken["token"],
                'X-com-zoho-invoice-organizationid' => "862239896"
            ];
            $response = Http::withHeaders($headers)->get($this->Module_Base_URL);
            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && array_key_exists("message", $response) && $response["message"] == "success") {

                    $invoices = $response["invoices"];
                    dd($invoices);
                }
            }

            dd($response, $response->json());
        } else {
            return $getToken;
        }
    }

    public function store($data)
    {
        //
    }

    public function upsert($data)
    {
        //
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
                dd($response);
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Invoice Updated Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                dd($response, $response->json(), $data);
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
                dd($response, $response->json(), $data);
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    function updateProjectInZoho($id)
    {
        $project = Project::with("queries.activeInvoices.estimate_detail", "commercialOrders.activeInvoices.estimate_detail")->find($id);
        if ($project) {
            $invoices = Invoice::where("id", 0)->get();
            foreach ($project->queries as $query) {
                $invoices = $invoices->merge($query->activeInvoices);
            }
            foreach ($project->commercialOrders as $query) {
                $invoices = $invoices->merge($query->activeInvoices);
            }
            $total_amount = 0;
            $paidAmount = 0;
            foreach ($invoices as $invoice) {
                $paidAmount += $invoice->customer_payment_status_detail->sum("amount");
                $total_amount += $invoice->estimate_detail->sum("line_total");
            }
            if (Auth::user()->id == 43) {

//                dd($project->queries->count(),$paidAmount);
                $data = [
                    [
                        "Amount" => $total_amount,
                        "RQF_Count" => $project->queries->count(),
                        "Estimate_Count" => $project->zoho_ref_id,
                        "Invoice_Count" => $invoices->count(),
                        "Invoice_Amount_Paid" => $paidAmount,
                    ]
                ];
                dd($data);

            } else {
                $data = [["Amount" => $total_amount]];
            }
            $this->update($project->zoho_ref_id, compact("data"));
        }
    }

    function destroy($ids)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            if (is_array($ids)) {
                $urlParams = "?id=";
                $ids = implode(",", $ids);
                $urlParams .= $ids;
            } else {
                $urlParams = "/$ids";
            }
            $response = Http::withHeaders($headers)->delete($this->Module_Base_URL . $urlParams);
            dd($response);

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Invoice Added Successfully", "data" => $response["data"]];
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

    function destroyAllInvoices()
    {
        $invoice_ids = Invoice::where("zoho_ref_id", "!=", null)->limit(100)->pluck("zoho_ref_id")->toArray();
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
            ];
            $ids = implode(",", $invoice_ids);
            $urlParams = "?ids=" . $ids;
            $url = $this->Module_Base_URL . $urlParams;
            $response = Http::withHeaders($headers)->delete($url);
            if ($response->successful()) {
                Invoice::where("zoho_ref_id", "!=", null)->limit(100)->update(["zoho_ref_id" => null]);
                InvoiceDetail::where("zoho_ref_id", "!=", null)->update(["zoho_ref_id" => null]);
            } else {
                dd($response, $response->json());
            }
        } else {
            return $getToken;
        }
    }

}

?>
