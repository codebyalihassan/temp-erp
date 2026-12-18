<?php

namespace App\Services\Zoho;


use App\CommercialOrderCategory;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use function RingCentral\Psr7\str;

class ZohoInvoiceService
{
    public $zohoAuthService;
    public $Module_Base_URL = "https://www.zohoapis.com/crm/v6/Invoices";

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
                dd($response);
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
                    return ["status" => "success", "message" => "Invoice Added Successfully", "data" => $response["data"]];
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
                dd($response, $response->json(), $data);
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    function sendInvoicesToZohoInvoice($id = null)
    {
        $types = FileType::pluck("zoho_ref_id", "id")->toArray();

        $commercialTypes = CommercialOrderCategory::whereNotNull("zoho_ref_id")->pluck("zoho_ref_id", "id")->toArray();

        $estimateInvoiceData = [];
        $invoices = Invoice::with("querymain.project", "sinalitequerymain.project", "customer", "customer_ship_to", "sale_person_name", "estimate_detail", "estimate.estimate_detail.query_detail")
            ->whereHas("customer")->where("po_num", "!=", "merge");
        $invoices = $invoices->where("zoho_ref_id", null);

        if ($id) {
            $invoices = $invoices->where("id", $id);
        }
        $invoices = $invoices->limit(100)->get();
        $manager = User::find(58);
        $otherTypeId = 10;
        $manualInvProductId = "6374650000038855036";
        foreach ($invoices as $invoice) {
            $items = [];
            foreach ($invoice->estimate_detail as $detailKey => $detail) {
                $product_name_id = null;
                $json = $detail->json ? json_decode($detail->json) : null;
                if ($invoice->po_num == "manual") {
                    $product_name_id = $manualInvProductId;
                } else {
                    if ($json) {
                        if ($invoice->invoice_type == 1) {
                            $type_id = @$json->sub_category_id;

                            if (!array_key_exists($type_id, $commercialTypes)) {
                                continue;
                            }
                            $product_name_id = $commercialTypes[$type_id];     
                        } else {
                            $type_id = @$json->type;
                            if (!$type_id) {
                                dump($detail, $json);
                            }
                            if (!array_key_exists($type_id, $types)) {
                                continue;
                            }
                            $product_name_id = $types[$type_id];
                        }
                    }else{
                        continue;
                    }
                }
                if(!@$product_name_id){
                    continue;
                }
                $items[] = [
                    "Product_Name" => [
                        "id" => $product_name_id
                    ],
                    "Quantity" => $detail->unit_quantity,
                    "Description" => $detail->id . "-" . $detail->detail,
                    "List_Price" => $detail->unit_price,
                ];
            }
            if (isExWorkInvoice($invoice)) {
                $items[] = [
                    "Product_Name" => [
                        "id" => getShipmentChargesZohoProductId()
                    ],
                    "Quantity" => 1,
                    "Description" => "",
                    "List_Price" => $invoice->shipping,
                ];
            }
            if (!$items) {
                continue;
            }
            switch ($invoice->status) {
                case 1:
                    $inv_status = "Approved";
                    break;
                default:
                    $inv_status = "Created";
                    break;
            }
            $customerZohoRefId = @$invoice->customer->zoho_ref_id;
            $subject = implode(", ", $invoice->estimate_detail->pluck("heading")->toArray());
            $modifiedSubject = limitString($subject);
            $Amount_Paid = $invoice->customer_payment_status_detail_count->sum("amount");
            $singleData = [
                "Account_Name" => [
                    "id" => $customerZohoRefId
                ],
                "Description" => @$invoice->payment_terms ?? "",
//                "Carrier" => "DHL",
                "Invoice_Date" => date("Y-m-d", strtotime($invoice->date)),
                "Status" => $inv_status,
                "Invoiced_Items" => $items,
                "Subject" => $modifiedSubject,
                "REF_ID" => "{$invoice->id}",
                "ERP_Link" => "https://erp.print247.us/admin/invoices/" . $invoice->id,
//                "Subject" => $modifiedSubject,
                "Amount_Paid" => "$Amount_Paid"
            ];

            $project_id = @$invoice->querymain->project->zoho_ref_id;
            if ($project_id) {
                $singleData["Deal_Name__s"] = [
                    "id" => $project_id
                ];
            }

            $singleData["Owner"] = [
                "id" => @$invoice->sale_person_name->zoho_client_id ?? $manager->zoho_client_id
            ];
            if ($invoice->customer) {
                $street = ($invoice->customer->street ?? $invoice->customer->lookup) ?? $invoice->customer->address;
                if ($street) {
                    $singleData["Billing_Street"] = $street;
                }
                if ($invoice->customer->zipcode) {
                    $singleData["Billing_Code"] = $invoice->customer->zipcode;
                }
                if ($invoice->customer->city) {
                    $singleData["Billing_City"] = $invoice->customer->city;
                }
                if ($invoice->customer->state) {
                    $singleData["Billing_State"] = $invoice->customer->state;
                }
                if (@$invoice->customer->country->country) {
                    $singleData["Billing_Country"] = $invoice->customer->country->country;
                }
            }


            if ($invoice->customer_ship_to) {
                $street = ($invoice->customer_ship_to->street ?? $invoice->customer_ship_to->lookup) ?? $invoice->customer_ship_to->address;
                if ($street) {
                    $singleData["Shipping_Street"] = $street;
                }
                if ($invoice->customer_ship_to->zipcode) {
                    $singleData["Shipping_Code"] = $invoice->customer_ship_to->zipcode;
                }
                if ($invoice->customer_ship_to->city) {
                    $singleData["Shipping_City"] = $invoice->customer_ship_to->city;
                }
                if ($invoice->customer_ship_to->state) {
                    $singleData["Shipping_State"] = $invoice->customer_ship_to->state;
                }
                if (@$invoice->customer_ship_to->country) {
                    $singleData["Shipping_Country"] = $invoice->customer_ship_to->country;
                }
            }

            $estimateInvoiceData[] = $singleData;
        }
        if ($estimateInvoiceData) {

            $data = ["data" => $estimateInvoiceData];
            $response = $this->store($data);

            if ($response["status"] == "success") {
                $responseData = $response["data"];
                foreach ($estimateInvoiceData as $key => $estimate) {
                    if (array_key_exists("id", $responseData[$key]["details"])) {
                        $estimate_response = $responseData[$key]["details"];

                        $invoice = Invoice::find($estimate["REF_ID"]);
                        $invoice->zoho_ref_id = $estimate_response["id"];
                        $invoice->zoho_ref_type = "invoice";
                        $invoice->save();
                        sleep(10);
                        $this->fetchAndUpdateDetailIds($estimate["REF_ID"]);
                    } else {
                        dump($responseData[$key]);
                    }
                }
            }
        }
//        dd($estimateInvoiceData);
    }

    function updateInvoice($id = null)
    {
        $invoices = Invoice::with("customer", "customer_ship_to", "sale_person_name", "estimate_detail")
            ->whereHas("customer")
            ->where("zoho_ref_id", "!=", null)
            ->where("invoice_type", 0)
            ->where("sale_person", "!=", "test")
            ->where("sync", 0)
            ->where("has_zoho_owner", 1)
            ->limit(100)
            ->whereNotIn("po_num", ["merge","manual"]);
        if ($id) {
            $invoices = $invoices->where("id", $id);
        }
        $invoices = $invoices->limit(100)->get();
        // ddWithUserId(43,$invoices,"okok");
//        \Log::info("invoice:  " . $invoice->id);
        $estimateInvoiceData = [];
        if ($invoices->count()) {
            foreach ($invoices as $invoice) {
                // \Log::info("invoice-going-to-zoho:  " . $invoice->id);
                $owner_id = @$invoice->sale_person_name->zoho_client_id;
                if ($owner_id) {
                    $estimateInvoiceData[] = $this->makeInvoiceData($invoice);
                } else {
                    $invoice->has_zoho_owner = 0;
                    $invoice->save();
                }
            }
            if ($estimateInvoiceData) {
                $data = ["data" => $estimateInvoiceData];
                // \Log::info('invoice sending');
                $response = $this->upsert($data);
                if ($response["status"] == "success") {
                    $responseData = $response["data"];
                    foreach ($estimateInvoiceData as $key => $estimate) {
                        if (array_key_exists("id", $responseData[$key]["details"])) {
                            $invoice = Invoice::find($estimate["REF_ID"]);
                            $invoice->sync = 1;
                            $invoice->save();
                        }
                    }
                    return true;
                } else {
                    return false;
                }
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    function makeInvoiceData($invoice)
    {
        $owner_id = @$invoice->sale_person_name->zoho_client_id;
        $items = [];
        foreach ($invoice->estimate_detail as $detailKey => $detail) {
            $items[] = [
                "Quantity" => $detail->unit_quantity,
                "Description" => $detail->id . "-" . $detail->detail,
                "List_Price" => $detail->unit_price,
                "id" => $detail->zoho_ref_id
            ];
        }
        if (isExWorkInvoice($invoice)) {
            $items[] = [
                "Product_Name" => [
                    "id" => getShipmentChargesZohoProductId()
                ],
                "Quantity" => 1,
                "Description" => "",
                "List_Price" => $invoice->estimate_detail->sum("air_shipment_price"),
                "id" => $invoice->zoho_ref_id_for_shipment_charges,
            ];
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
        $customerZohoRefId = @$invoice->customer->zoho_ref_id;
        if (!$customerZohoRefId) {
            dd($invoice, "customer not found in zoho");
        }
        $subject = implode(", ", $invoice->estimate_detail->pluck("heading")->toArray());
        $modifiedSubject = limitString($subject);
        $amountPaid = $invoice->customer_payment_status_detail_count->sum("amount");
        $singleData = [
            "Account_Name" => [
                "id" => $customerZohoRefId
            ],
            "Description" => @$invoice->payment_terms ?? "",
            "Invoice_Date" => date("Y-m-d", strtotime($invoice->date)),
            "Status" => $inv_status,
            "Invoiced_Items" => $items,
            "Subject" => $modifiedSubject,
            "REF_ID" => "{$invoice->id}",
            "Owner" => ["id" => $owner_id],
            "Amount_Paid" => "$amountPaid",
            "Amount_Received" => $amountPaid
        ];
        if(!empty($invoice->zoho_ref_id)){
            $singleData["id"] = "{$invoice->zoho_ref_id}";
        }

        $project_id = @$invoice->querymain->project->zoho_ref_id;
        if ($project_id) {
            $singleData["Deal_Name__s"] = [
                "id" => $project_id
            ];
        }
        if ($invoice->customer) {
            $street = ($invoice->customer->street ?? $invoice->customer->lookup) ?? $invoice->customer->address;
            if ($street) {
                $singleData["Billing_Street"] = $street;
            }
            if ($invoice->customer->zipcode) {
                $singleData["Billing_Code"] = $invoice->customer->zipcode;
            }
            if ($invoice->customer->city) {
                $singleData["Billing_City"] = $invoice->customer->city;
            }
            if ($invoice->customer->state) {
                $singleData["Billing_State"] = $invoice->customer->state;
            }
            if (@$invoice->customer->country->country) {
                $singleData["Billing_Country"] = $invoice->customer->country->country;
            }
        }


        if ($invoice->customer_ship_to) {
            $street = ($invoice->customer_ship_to->street ?? $invoice->customer_ship_to->lookup) ?? $invoice->customer_ship_to->address;
            if ($street) {
                $singleData["Shipping_Street"] = $street;
            }
            if ($invoice->customer_ship_to->zipcode) {
                $singleData["Shipping_Code"] = $invoice->customer_ship_to->zipcode;
            }
            if ($invoice->customer_ship_to->city) {
                $singleData["Shipping_City"] = $invoice->customer_ship_to->city;
            }
            if ($invoice->customer_ship_to->state) {
                $singleData["Shipping_State"] = $invoice->customer_ship_to->state;
            }
            if (@$invoice->customer_ship_to->country) {
                $singleData["Shipping_Country"] = $invoice->customer_ship_to->country;
            }
        }
        return $singleData;
    }

    function fetchAndUpdateDetailIds($id = null)
    {
        $invoice = Invoice::with("estimate_detail")
            ->whereHas("estimate_detail", function ($q) {
                $q->where("zoho_ref_id", null);
            })
            ->whereHas("customer")
            ->where("zoho_ref_id", "!=", null);
        if ($id) {
            $invoice = $invoice->where("id", $id);
        }
        $invoice = $invoice->first();
//        ddWithUserId(43,$invoice);

        if ($invoice) {

            // \Log::info($invoice->id . " found");
            $details = $invoice->estimate_detail;

            $fetchInvoiceFromZoho = $this->show($invoice->zoho_ref_id);
            $items = $fetchInvoiceFromZoho["data"][0]["Invoiced_Items"];
            foreach ($items as $item) {
                $product_id = $item["Product_Name"]["id"];
                if ($product_id == getShipmentChargesZohoProductId()) {
                    $invoice->zoho_ref_id_for_shipment_charges = $item["id"];
                    $invoice->save();
                } else {
                    $description = $item["Description"];
                    $position = strpos($description, '-');
                    if ($position !== false) {
                        $detail_id = substr($description, 0, $position);
                    } else {
                        $detail_id = $description;
                    }
                    $inv_detail = $details->where("id", $detail_id)->first();
                    $inv_detail->zoho_ref_id = $item["id"];
                    $inv_detail->save();
                }


            }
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
