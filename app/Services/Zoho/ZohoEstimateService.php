<?php

namespace App\Services\Zoho;

use App\CommercialOrder;
use App\CommercialOrderCategory;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\Services\Zoho\ZohoAuthService;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ZohoEstimateService
{
    protected $zohoAuthService;
    protected $zohoInvoiceService;
    public $Module_Base_URL = "https://www.zohoapis.com/crm/v6/Quotes";

    public function __construct()
    {
        $this->zohoAuthService = new ZohoAuthService();
        $this->zohoInvoiceService = new ZohoInvoiceService();
    }

    public function index($optionalParams = "")
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $url = $this->Module_Base_URL . $optionalParams;
//            dd($url);

            $response = Http::withHeaders($headers)->get($url);

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Leads Added Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Quote list request failed');
                dd($response, $response->json(), $url, $headers);
                return ["status" => "error", "message" => $response->failed()];
            }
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
            $response = Http::withHeaders($headers)->post('https://www.zohoapis.com/crm/v6/Quotes', $data);
            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Estimates Added Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Quote create request failed');
                dd($response, $response->json(), $data, "this is just testing");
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
//            dd($data);
            $response = Http::withHeaders($headers)->post('https://www.zohoapis.com/crm/v6/Quotes/upsert', $data);
            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Records Updated Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Quote upsert request failed');
                dd($response, $response->json(), $data, "this is just testing");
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
//                'Content-Type' => 'application/json',
            ];
            $url = $this->Module_Base_URL . "/" . $id;
            $response = Http::withHeaders($headers)->get($url);
            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Estimates Fetched Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Quote fetch request failed');
                dd($response, $response->json(), $url);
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
            $response = Http::withHeaders($headers)->put("https://www.zohoapis.com/crm/v6/Quotes/$id", $data);
            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Estimates Added Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                $this->notifyZohoSyncStuck('Quote update request failed');
                dd($response, $response->json());
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    function sendEstimateInvoicesToZohoEstimate($id = null)
    {
//        return true;

        $types = FileType::pluck("zoho_ref_id", "id")->toArray();
        $commercialTypes = CommercialOrderCategory::whereNotNull("zoho_ref_id")->pluck("zoho_ref_id", "id")->toArray();

        $estimateInvoiceData = [];
        $estimates = UsEstimateInvoice::with("sinalitequerymain", "querymain", "customer", "sale_person_name", "estimate_detail.query_detail")
            ->whereHas("customer")
            ->where("zoho_ref_id", null)
//            ->where("invoice_type", 0)
            ->whereNotIn("sale_rep", [2, 10])
            ->where("po_num", "!=", "manual");

        if ($id) {
            $estimates = $estimates->where("id", $id);
        }
        $estimates = $estimates->limit(100)->get();
        $manager = User::find(58);
        $otherTypeId = 10;
        foreach ($estimates as $estimate) {
            $items = [];
            foreach ($estimate->estimate_detail as $detail) {


                $json = $detail->json ? json_decode($detail->json) : null;
                if ($estimate->po_num == "manual") {
                    $type_id = $otherTypeId;
                } else {

                    if ($json) {
                        if ($estimate->invoice_type == 1) {
                            $type_id = @$json->sub_category_id;
                        } else {
                            $type_id = @$json->type;
                            if (!$type_id) {
                                dump($detail, $json);
                            }
                        }
                    } else {
                        $type_id = @$detail->query_detail->type;
                        if (!$type_id) {
                            continue;
                        }
                    }
                }
                if ($estimate->invoice_type == 1) {
                    if (!array_key_exists($type_id, $commercialTypes)) {
                        continue;
                    }
                    $product_name_id = $commercialTypes[$type_id];
                } else {
                    $type_id = $type_id == 1 ? 2 : ($type_id == 2 ? 1 : $type_id);
                    if (!array_key_exists($type_id, $types)) {
                        continue;
                    }
                    $product_name_id = $types[$type_id];
                }
                $items[] = [
                    "Product_Name" => [
                        "id" => $product_name_id
                    ],
                    "Quantity" => $detail->unit_quantity,
                    "Description" => $detail->detail,
                    "List_Price" => $detail->unit_price,
                ];
            }
            if (isExWorkInvoice($estimate)) {
                $items[] = [
                    "Product_Name" => [
                        "id" => getShipmentChargesZohoProductId()
                    ],
                    "Quantity" => 1,
                    "Description" => "",
                    "List_Price" => $estimate->estimate_detail->sum("air_shipment_price"),
                ];
            }
            switch ($estimate->status) {
                case 1:
                    $inv_status = "Cancelled";
                    break;
                case 2:
                    $inv_status = "Confirmed";
                    break;
                default:
                    $inv_status = "Draft";
                    break;
            }
            $customerZohoRefId = @$estimate->customer->zoho_ref_id;
            if (!$customerZohoRefId) {
                $this->notifyZohoSyncStuck('Estimate customer has no Zoho id');
                dd($estimate);
            }


            $subject = implode(", ", $estimate->estimate_detail->pluck("heading")->toArray());
            $modifiedSubject = limitString($subject);
            $singleData = [
                "Account_Name" => [
                    "id" => $customerZohoRefId
                ],
                "Description" => @$estimate->payment_terms ?? "",
                "Carrier" => "DHL",
                "Quote_Stage" => $inv_status,
                "Quoted_Items" => $items,
                "Subject" => $modifiedSubject,
                "REF_ID" => "{$estimate->id}",
                "erp_link" => "https://erp.print247.us/admin/us-estimate-invoice/" . $estimate->id,
            ];
//            if (@$estimate->sale_person_name->zoho_client_id) {
            if ($estimate->invoice_type == 1) {
                $project_id = @$estimate->sinalitequerymain->project->zoho_ref_id;
            } else {
                $project_id = @$estimate->querymain->project->zoho_ref_id;

            }
            if ($project_id) {
                $singleData["Deal_Name"] = [
                    "id" => $project_id
                ];
//                }
            }
            $singleData["Owner"] = [
                "id" => @$estimate->sale_person_name->zoho_client_id ?? $manager->zoho_client_id
            ];
//            }
            $estimateInvoiceData[] = $singleData;
        }
//        ddWithUserId(43,$estimateInvoiceData);
        if ($estimateInvoiceData) {
            $data = ["data" => $estimateInvoiceData];
            $response = $this->store($data);
            if ($response["status"] == "success") {
                $responseData = $response["data"];
                foreach ($estimateInvoiceData as $key => $estimate) {
                    if (array_key_exists("id", $responseData[$key]["details"])) {
                        $estimate_response = $responseData[$key]["details"];
                        $us_estimate_invoice = UsEstimateInvoice::find($estimate["REF_ID"]);
                        $us_estimate_invoice->zoho_ref_id = $estimate_response["id"];
                        $us_estimate_invoice->zoho_ref_type = "estimate";
                        $us_estimate_invoice->save();
                    }
                }
            }
        }
    }


    function changeEstimateInvoiceStatusInZoho($id)
    {
        $estimate = UsEstimateInvoice::with("customer", "sale_person_name", "estimate_detail.query_detail")
            ->whereHas("customer")
//            ->where("zoho_ref_id", "!=", null)
            ->where("invoice_type", 0)
//            ->where("sale_person", "!=", "test")
            ->where("po_num", "!=", "manual")
            ->where("id", $id)->first();
//        \Log::info("estimate- found ".$estimate->id);
        if ($estimate) {
            switch ($estimate->status) {
                case 1:
                    $inv_status = "Cancelled";
                    break;
                case 2:
                    $inv_status = "Confirmed";
                    break;
                default:
                    $inv_status = "Draft";
                    break;
            }
//            $data = $this->getDataFromQuote($estimate->querymain);
//            ddWithUserId(43, $data);
            $singleData = [
                "Quote_Stage" => $inv_status,
                "REF_ID" => "{$estimate->id}"
            ];
            $estimateInvoiceData[] = $singleData;

            $data = ["data" => $estimateInvoiceData];
            $response = $this->update($estimate->zoho_ref_id, $data);
            if ($response["status"] == "success") {
                $responseData = $response["data"];
                foreach ($estimateInvoiceData as $key => $estimate) {
                    if (array_key_exists("id", $responseData[$key]["details"])) {
                        $estimate_response = $responseData[$key]["details"];

                        $us_estimate_invoice = UsEstimateInvoice::find($estimate["REF_ID"]);
                        $us_estimate_invoice->zoho_ref_id = $estimate_response["id"];
                        $us_estimate_invoice->zoho_ref_type = "estimate";
                        $us_estimate_invoice->save();
                    }
                }
            }
            if (@$inv_status == "Confirmed") {
                $invoice = Invoice::find($id);
                if (!$invoice->zoho_ref_id) {
                    $this->zohoInvoiceService->sendInvoicesToZohoInvoice($id);
                }
            }
        }

//        dd($estimateInvoiceData);
    }


    function updateInvoice($id = null)
    {
        $types = FileType::pluck("zoho_ref_id", "id")->toArray();
        $otherTypeId = 10;
        $invoices = UsEstimateInvoice::with("customer", "customer_ship_to", "sale_person_name", "estimate_detail")
            ->whereHas("customer")
            ->whereHas("estimate_detail")
            ->where("zoho_ref_id", "!=", null)
            ->where("invoice_type", 0)
//            ->where("sale_person", "!=", "test")
            ->where("sync", 0)
//            ->where(100)
            ->where("po_num", "!=", "manual");
        if ($id) {
            $invoices = $invoices->where("id", $id);
        }
        $invoices = $invoices->get();
        // \Log::info("estimate:  " . $invoices->id);
        $estimateInvoiceData = [];
        if ($invoices->count()) {
            foreach ($invoices as $invoice) {
                $owner_id = @$invoice->sale_person_name->zoho_client_id;
                if ($owner_id) {
                    switch ($invoice->status) {
                        case 1:
                            $inv_status = "Cancelled";
                            break;
                        case 2:
                            $inv_status = "Confirmed";
                            break;
                        default:
                            $inv_status = "Draft";
                            break;
                    }
                    $customerZohoRefId = @$invoice->customer->zoho_ref_id;
                    if (!$customerZohoRefId) {
                        $this->notifyZohoSyncStuck('Invoice customer has no Zoho id');
                        dd($invoice);
                    }

                    $subject = implode(", ", $invoice->estimate_detail->pluck("heading")->toArray());
                    $modifiedSubject = limitString($subject);
                    $singleData = [
                        "Account_Name" => [
                            "id" => $customerZohoRefId
                        ],
                        "Description" => @$invoice->payment_terms ?? "",
                        "Carrier" => "DHL",
                        "Quote_Stage" => $inv_status,
                        "Subject" => $modifiedSubject,
                        "REF_ID" => "{$invoice->id}",
                        "erp_link" => "https://erp.print247.us/admin/us-estimate-invoice/" . $invoice->id,
                        "Owner" => ["id" => @$invoice->sale_person_name->zoho_client_id]
                    ];
                    if (!$invoice->zoho_ref_id) {
                        $items = [];
                        foreach ($invoice->estimate_detail as $detail) {

                            $json = $detail->json ? json_decode($detail->json) : null;
                            if ($invoice->po_num == "manual") {
                                $type_id = $otherTypeId;
                            } else {

                                if ($json) {
                                    $type_id = @$json->type;
                                    if (!$type_id) {
                                        dump($detail, $json);
                                    }
                                } else {
                                    $type_id = @$detail->query_detail->type;
                                    if (!$type_id) {
                                        continue;
                                    }
                                }
                            }
                            $type_id = $type_id == 1 ? 2 : ($type_id == 2 ? 1 : $type_id);
                            if (!array_key_exists($type_id, $types)) {
                                continue;
                            }
                            $product_name_id = $types[$type_id];
                            $items[] = [
                                "Product_Name" => [
                                    "id" => $product_name_id
                                ],
                                "Quantity" => $detail->unit_quantity,
                                "Description" => $detail->detail,
                                "List_Price" => $detail->unit_price,
                            ];
                        }
                        $singleData["Quoted_Items"] = $items;
                    } else {
                        $singleData["id"] = $invoice->zoho_ref_id;
                    }
                    $project_id = @$invoice->querymain->project->zoho_ref_id;
                    if ($project_id) {
                        $singleData["Deal_Name"] = [
                            "id" => $project_id
                        ];
                    }
                    $estimateInvoiceData[] = $singleData;
                }
            }
            if ($estimateInvoiceData) {
                $data = ["data" => $estimateInvoiceData];
                $response = $this->store($data);
                if ($response["status"] == "success") {
                    $responseData = $response["data"];
                    foreach ($estimateInvoiceData as $key => $inv) {
                        if (array_key_exists("id", $responseData[$key]["details"])) {
                            $estimate_response = $responseData[$key]["details"];

                            $us_estimate_invoice = UsEstimateInvoice::find($estimate_response["REF_ID"]);
                            $us_estimate_invoice->zoho_ref_id = $estimate_response["id"];
                            $us_estimate_invoice->zoho_ref_type = "estimate";
                            $us_estimate_invoice->sync = 1;
                            $us_estimate_invoice->save();
                        }
                    }
                    $invoice->sync = 1;
                    $invoice->save();
//                    dd($invoice,",,,");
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


    function syncQuoteInZoho($id = null)
    {
        $duplicate = DB::table("us_customer_order_latests")->select('zoho_ref_id', DB::raw('COUNT(*) as total'))
            ->where('zoho_ref_id', "!=", null)
            ->groupBy('zoho_ref_id')
            ->having('total', '>', 1)
            ->first();
        if ($duplicate) {
            // \Log::info("---Duplicate found " . $duplicate->zoho_ref_id);
            $this->notifyZohoSyncStuck('Duplicate Zoho ref id: ' . $duplicate->zoho_ref_id);
            dd("Duplicate found", $duplicate);
        }

        $quotes = UsCustomerOrderLastest::with("order_Detail")
            ->whereNotIn("id", [4507, 4479, 4458, 4420, 582, 688, 233])
            ->whereHas('customer',function ($query) {
                $query->whereNotNull('zoho_ref_id');
            })
            ->whereHas('sale_represent',function ($query) {
                $query->whereNotNull('zoho_client_id');
            })
//            ->where("id", ">", 8010)
            ->whereIn("zoho_sync", [1,2,3]);
        if ($id) {
            $quotes = $quotes->where("id", $id);
        }
        $quotes = $quotes->orderBy("id", "DESC")->limit(100)->get();
//        dd($quotes);
//        $occupiedIds = DB::table("zoho_quote_ids")->orderBy("id","DESC")->limit(100)->pluck("id")->toArray();
//        if(count($occupiedIds) != count(array_unique($occupiedIds))) {
//            dd("accupied duplicate",$occupiedIds);
//        }

//        dd($quotes->first());

        $MakingData = $this->getDataFromQuotes($quotes);
//        $MakingData = [];
//        foreach ($quotes as $key => $quote) {
//            $zohoId = @$occupiedIds[$key];
//            $MakingData[] = $this->getDataFromQuote($quotes, $occupiedIds);
//        }
        if ($MakingData) {
            $syncAbleIds = [];

//            $invoiceIds = [];

            foreach ($MakingData as $data) {
//                if ($data["Quote_Stage"] == "Confirmed") {
//                    $invoiceIds[] = $data["REF_ID"];
//                }
                $Quoted_Items = $data["Quoted_Items"];
                foreach ($Quoted_Items as $Quoted_Item) {

                    if (!array_key_exists("id", $Quoted_Item)) {
                        $syncAbleIds[] = $data["Quote_Id1"];
                        break;
                    }
                }
            }
            $data = ["data" => $MakingData];
            $ids = array_column($MakingData, 'Quote_Id1');
            $zohoIds = array_column($MakingData, 'id');
//            dd($zohoIds);
            if (count($zohoIds) != count(array_unique($zohoIds))) {
                // \Log::info("--- zoho id duplicate issue found " . (json_encode($zohoIds)));
                $this->notifyZohoSyncStuck('Zoho ref id duplicate in the quote batch');
                dd($zohoIds, "zoho ref_id duplicate");
            }


            $issuedQueryIds = DB::table("us_customer_order_latests")
                ->whereIn("zoho_ref_id", $zohoIds)
                ->whereNotIn("id", $ids)
                ->pluck("zoho_ref_id")->toArray();
            if ($issuedQueryIds) {
                $this->resetZohoIdsInQuote($issuedQueryIds);
                // \Log::info("Try again ".json_encode($issuedQueryIds));
                $this->notifyZohoSyncStuck('Zoho ref ids already used by other quotes');
                dd("Try again",$issuedQueryIds);
            }

//            ddWithUserId(43,$MakingData);
            $response = $this->upsert($data);

            // \Log::info("--- total " . count($MakingData));
            if ($response["status"] == "success") {
                $responseData = $response["data"];
//                dd($MakingData,$responseData);
                $found = 0;
                $ownerIdIssue = [];
                $quotedItemsIssue = [];
                $customerIssue = [];
                $addQuoteTag = $addEstimateTag = $removeEstimateTag = [];
                foreach ($MakingData as $key => $row) {
                    if (array_key_exists("id", $responseData[$key]["details"])) {
                        $found++;
                        $response_detail = $responseData[$key]["details"];
//                        dd($response_detail,$row);
                        $query = UsCustomerOrderLastest::find($row["Quote_Id1"]);
//                        $query->zoho_ref_id = $response_detail["id"];
//                        if (in_array($row["Quote_Id1"], $syncAbleIds)) {
                        $duplicateFound = DB::table("us_customer_order_latests")->where("zoho_ref_id", $response_detail["id"])->where("id", "!=", $query->id)->first();
                        if ($duplicateFound) {

                            $this->resetZohoIdsInQuote($response_detail["id"]);

                            // \Log::info("Try again ".$response_detail["id"]);
                            $this->notifyZohoSyncStuck('Zoho response id already belongs to another quote: ' . $response_detail["id"]);
                            dd("Try again",$response_detail["id"],$duplicateFound,$query,$row,$key);
                        }
                        DB::table("us_customer_order_latests")->where("id", $query->id)->update(["zoho_ref_id" => $response_detail["id"]]);
                        DB::table("zoho_quote_ids")->where("id", $response_detail["id"])->delete();

                        if (in_array($query->zoho_sync, [2, 3])) {
//                            \Log::info("---" . $query->id . " ---sync 2");
                            $this->syncQuoteDetailInZoho($query->id);
                        } else {
                            DB::table("us_customer_order_latests")->where("id", $query->id)->update(["zoho_sync" => 0]);

                        }
                        DB::table("us_estimate_invoice")->where("po_num", $row["Quote_Id1"])->update(["zoho_ref_id" => $response_detail["id"], "zoho_ref_type" => "estimate"]);
//                        $newFound = DB::table("zoho_quote_ids")->find($response_detail["id"]);
//                        if (!$newFound) {
                            $newFound = !array_key_exists("id", $row);
//                        }
                        if ($newFound) {
                            $addQuoteTag[] = $response_detail["id"];
                        }
                        if ($row["REF_ID"] != "" && $row["REF_ID"] != null) {
                            $addEstimateTag[] = $response_detail["id"];
                        } else {
                            $removeEstimateTag[] = $response_detail["id"];
                        }
//                        } else {
//                            DB::table("us_customer_order_latests")->where("id", $query->id)->update(["zoho_sync" => 0]);

//                        }

//                        if (@$row["REF_ID"]) {
//                            $us_estimate_invoice = UsEstimateInvoice::find($row["REF_ID"]);
//                            if ($us_estimate_invoice) {
//                                $us_estimate_invoice->zoho_ref_id = $response_detail["id"];
//                                $us_estimate_invoice->zoho_ref_type = "estimate";
//                                $us_estimate_invoice->save();
//                            }
//                        }
                        usleep(100000); // sleeps for 10 milliseconds = 0.010 seconds

                    } else {
                        $str = json_encode($responseData[$key]);
                        if (strpos($str, "Owner.id") !== false) {
                            $ownerIdIssue[] = $row["Quote_Id1"];
                        } elseif (strpos($str, "Quoted_Items") !== false) {
                            $quotedItemsIssue[] = $row["Quote_Id1"];
                        } elseif (strpos($str, "Account_Name") !== false) {
                            $customerIssue[] = $row["Quote_Id1"];
                        }
                        // \Log::info("---" . json_encode($responseData[$key]));
                    }

                }
//                dd($addQuoteTag);
                if ($addQuoteTag) {
                    $this->handleEstimateTag($addQuoteTag, ["Quote"], "add_tags");
                }
                if ($addEstimateTag) {
                    $this->handleEstimateTag($addEstimateTag, ["Estimate"], "add_tags");
                }
                if ($removeEstimateTag) {
                    $this->handleEstimateTag($removeEstimateTag, ["Estimate"], "remove_tags");
                }
//                dd("ok");
                DB::table("us_customer_order_latests")->whereIn("id", $ownerIdIssue)->update(["zoho_sync" => 4]);
                // \Log::info("--- owner id issue " . implode(",", $ownerIdIssue));
                // \Log::info("--- quoted_items issue " . implode(",", $quotedItemsIssue));
                // \Log::info("--- customer issue " . implode(",", $customerIssue));
                // \Log::info("--- found " . $found);
            }
//            DB::table("zoho_quote_ids")->whereIn("id", $zohoIds)->delete();
        }
    }

    function resetZohoIdsInQuote($ids)
    {
        $ids = is_array($ids) ? $ids : explode(',', $ids);

        DB::table("us_customer_order_latests")
            ->whereIn("zoho_ref_id", $ids)
            ->update([
                "zoho_ref_id" => null,
                "zoho_sync" => 3,
            ]);

        $foundIds = DB::table("zoho_quote_ids")
            ->whereIn("id", $ids)
            ->pluck("id")
            ->toArray();

        $remainingIds = array_diff($ids, $foundIds);

        if (!empty($remainingIds)) {
            $insertIds = array_map(function ($id) {
                return ['id' => $id];
            }, $remainingIds);

            DB::table("zoho_quote_ids")->insert($insertIds);
        }
    }

    function syncQuoteDetailInZoho($id)
    {
        $query = UsCustomerOrderLastest::with("order_Detail")->find($id);
        if ($query->zoho_ref_id) {
            $response = $this->show($query->zoho_ref_id);
            $Quoted_Items = $response["data"][0]["Quoted_Items"];
            $Quoted_Items_Count = count($Quoted_Items);
            $detailCount = $query->order_Detail->count();
            if ($Quoted_Items_Count <= $detailCount) {
                foreach ($Quoted_Items as $key => $Quoted_Item) {
                    $refId = $Quoted_Item["id"];
                    $detail = $query->order_Detail[$key];
                    DB::table("us_customer_order_latest_details")->where("id", $detail->id)->update(["zoho_ref_id" => $refId]);
                }
                $syncStatus = 0;
            } else {
                // \Log::info("--- again " . $id);
                $syncStatus = 3;
            }
            DB::table("us_customer_order_latests")->where("id", $id)->update(["zoho_sync" => $syncStatus]);
        }
    }


    function getDataFromQuoteDetails($types, $orderDetail, $estimateFound)
    {
        $estimateDetail = ($estimateFound && $estimateFound->status != 1) ? $estimateFound->estimate_detail->where("query_detail_id", $orderDetail->id)->first() : null;
        if ($estimateDetail) {
            $description = $estimateDetail->detail;
            $Quantity = $estimateDetail->unit_quantity;
            $List_Price = $estimateDetail->unit_price;
        } else {
            $description = getDescriptionFromQueryDetail($orderDetail);
            $selectedTiers = @$orderDetail->selected_tier ? json_decode($orderDetail->selected_tier) : [1,2,3];
            $firstSelectedTier = $selectedTiers[0];
            $qtyColumn = "sku_qty".$firstSelectedTier;
            $priceColumn = "final_unit_price".$firstSelectedTier;
            $sku1 = json_decode($orderDetail->$qtyColumn);
            if (!is_array($sku1)) {
                $this->notifyZohoSyncStuck('SKU quantity is not an array on detail ' . $orderDetail->id);
                dd($orderDetail, "sku issue");
            }
            $Quantity = array_sum($sku1);
            $List_Price = $orderDetail->$priceColumn ?? 0;
        }
        $type_id = $orderDetail->type;
        $type_id = $type_id == 1 ? 2 : ($type_id == 2 ? 1 : $type_id);
        if (!array_key_exists($type_id, $types)) {
            $this->notifyZohoSyncStuck('Unknown product type ' . $type_id . ' on detail ' . $orderDetail->id);
            dd($orderDetail, "type issue");
        }
        $product_name_id = $types[$type_id];
        return [
            "Product_Name" => [
                "id" => $product_name_id
            ],
            "Quantity" => $Quantity,
            "Description" => $description,
            "List_Price" => $List_Price,
        ];
    }

    function getDataFromQuotes($quotes)
    {
        $occupiedIds = DB::table("zoho_quote_ids")->orderBy("id", "DESC")->limit($quotes->count())->pluck("id")->toArray();
        if (count($occupiedIds) != count(array_unique($occupiedIds))) {
            $this->notifyZohoSyncStuck('Duplicate ids in the Zoho quote id pool');
            dd("accupied duplicate", $occupiedIds);
        }
//        dd($occupiedIds);
//        dd("here we go");
        $issueFoundIds = DB::table("us_customer_order_latests")->whereIn('zoho_ref_id', $occupiedIds)->pluck("zoho_ref_id")->toArray();
        if ($issueFoundIds) {
            $this->resetZohoIdsInQuote($issueFoundIds);
            // \Log::info("Try again ".json_encode($issueFoundIds));
            $this->notifyZohoSyncStuck('Zoho quote ids are already assigned');
            dd("Try again issueFoundIds",$issueFoundIds);
        }

//        $currentQuotesIds = $quotes->pluck("id")->toArray();
        $allData = [];
        foreach ($quotes as $__key => $quote) {
            $Zoho_Quote_Id = $quote->zoho_ref_id;
            $Zoho_Quote_Id = $Zoho_Quote_Id == "" ? null : $Zoho_Quote_Id;



            if (!$Zoho_Quote_Id) {
                if (!is_array($occupiedIds)) {
                    $this->notifyZohoSyncStuck('Zoho quote id pool is not a list');
                    dd($occupiedIds);
                }
//                if($quote->id == 9517){
//                    dd($Zoho_Quote_Id,$quote,$__key,$occupiedIds);
//                }
                if (count($occupiedIds) > 0) {
                    $Zoho_Quote_Id = array_shift($occupiedIds);
                }
            }
            $estimateFound = UsEstimateInvoice::with("estimate_detail")->where("po_num", $quote->id)->where("invoice_type", 0)->orderBy("id", "DESC")->first();


            $types = FileType::pluck("zoho_ref_id", "id")->toArray();
            $estimateStatus = "None";
            $erp_link = "";
            $REF_ID = "";
            $quoteStatus = $quote->status_order;
            if ($quoteStatus == 5) {
                if ($estimateFound) {
                    $REF_ID = $estimateFound->id;
                    if ($estimateFound->status != 1) {
                        switch ($estimateFound->status) {
                            case 2:
                                $estimateStatus = "Confirmed";
                                break;
                            default:
                                $estimateStatus = "Draft";
                                break;
                        }
                        $erp_link = "https://erp.print247.us/admin/us-estimate-invoice/" . $REF_ID;
                    } else {
                        $estimateStatus = "Cancelled";
                    }
                }
            }

            $Quoted_Items = [];
            if ($quote->zoho_sync == 3) {
//                \Log::info("---" . $quote->id . " ---sync 3");
                if ($Zoho_Quote_Id) {
                    $fetchedData = $this->show($Zoho_Quote_Id);
                    $Quoted_Items = $fetchedData["data"][0]["Quoted_Items"];
                }
            }
            $countOfQuotedItems = count($Quoted_Items);
            $countOfOrderDetails = $quote->order_Detail->count();
            $items = [];

            if ($countOfQuotedItems) {
                foreach ($Quoted_Items as $key => $Quoted_Item) {
                    $orderDetail = $countOfOrderDetails > $key ? $quote->order_Detail[$key] : null;
                    if ($orderDetail) {
                        $single_item = $this->getDataFromQuoteDetails($types, $orderDetail, $estimateFound);
                        $single_item["id"] = $Quoted_Item["id"];
                    } else {

                        $single_item = [
                            "id" => $Quoted_Item["id"],
                            "_delete" => null
                        ];
                    }
                    $items[] = $single_item;
                }
            } else {
                foreach ($quote->order_Detail as $orderDetail) {
                    $single_item = $this->getDataFromQuoteDetails($types, $orderDetail, $estimateFound);
                    if ($orderDetail->zoho_ref_id) {
                        $single_item["id"] = $orderDetail->zoho_ref_id;
                    }
                    $items[] = $single_item;
                }
            }

            if (isExWorkQuery($quote)) {
                $single_item = ["Product_Name" => ["id" => getShipmentChargesZohoProductId()],
                    "Quantity" => 1,
                    "Description" => "",
                    "List_Price" => 0
                ];
                if ($Zoho_Quote_Id && $quote->zoho_ref_id_for_shipment_charges) {
                    $single_item["id"] = $quote->zoho_ref_id_for_shipment_charges;
                }
                $items[] = $single_item;
            }

            $quoteStagesArr = ["Created", "Processing", "Pending Manager", "Pending Ceo", "Quote Created", "Estimate", "Cancelled"];

            $quote_stages = @$quoteStagesArr[$quoteStatus] ?? "Created";
            $customerZohoRefId = @$quote->customer->zoho_ref_id;
            if (!$customerZohoRefId) {
                $this->notifyZohoSyncStuck('Quote ' . $quote->id . ' customer has no Zoho id');
                dd($quote, "customer issue");
            }
//        dd($items);


            $subject = $quote->order_ref." - ";
            $subject .= implode(", ", $quote->order_Detail->pluck("job_name")->toArray());
            $modifiedSubject = limitString($subject);
//            if ($modifiedSubject == "") {
//                $modifiedSubject = $quote->order_ref;
//            }
            $data = [
                "Account_Name" => [
                    "id" => $customerZohoRefId
                ],
                "Description" => "",
                "Carrier" => "DHL",
                "Quote_Stage" => $estimateStatus,
                "Quote_Stages" => $quote_stages,
                "Quoted_Items" => $items,
                "Subject" => $modifiedSubject,
                "REF_ID" => "$REF_ID",
                "erp_link" => $erp_link,
                "Quote_Link" => $quoteStatus > 3 ? "https://erp.print247.us/admin/us-customer-order-latests/" . $quote->id . "/quote" : "",
                "Quote_Id1" => "{$quote->id}",
                "Quote_Ref" => $quote->order_ref,
                "ERP_Created_At" => $quote->created_at
                    ? Carbon::parse($quote->created_at)->format('Y-m-d\TH:i:sP')
                    : null,
                "ERP_Updated_At" => $quote->updated_at
                    ? Carbon::parse($quote->updated_at)->format('Y-m-d\TH:i:sP')
                    : null,
                "ERP_Quote_Date" => $quote->quote_date
                    ? Carbon::parse($quote->quote_date)->format('Y-m-d\TH:i:sP')
                    : null,
            ];
            if ($Zoho_Quote_Id) {
                $data["id"] = $Zoho_Quote_Id;
            }
            if (@$quote->sale_represent->zoho_client_id) {
                $project_id = @$quote->project->zoho_ref_id;
                if ($project_id) {
                    $data["Deal_Name"] = [
                        "id" => $project_id
                    ];
                }
            }
            $data["Owner"] = [
                "id" => @$quote->sale_represent->zoho_client_id
            ];
            if($quote->querytag){
                $data["ERP_Quote_Tags"] = @$quote->querytag->name;
            }
            // ddWithUserId(43,$data);
            $allData[] = $data;
        }
        return $allData;
    }

    function handleEstimateTag($ids, $tags, $action)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Zoho-oauthtoken ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $ids = implode(",", $ids);
            $tags = implode(",", $tags);
            $response = Http::withHeaders($headers)->post("https://zohoapis.com/crm/v2/Quotes/actions/$action?ids=$ids&tag_names=$tags", []);

            if ($response->successful()) {
                return array_merge(["status" => "success"], $response->json());
            } else {
                return ["status" => "error", "message" => $response->body()];
            }
        }
        return $getToken;
    }

    private function notifyZohoSyncStuck(string $reason): void
    {
        zohoCliqSendTextMessageInChannel(
            env('IT_ACKNOWLEDGEMENT_CHANNEL_ID'),
            "Zoho quote sync is stuck.\nReason: " . $reason
        );
    }

}
