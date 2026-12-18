<?php

namespace App\Services\Zoho;


use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use DateTime;

class ZohoCustomerService
{
    public $zohoAuthService;
    public $Module_Base_URL = "https://www.zohoapis.com/crm/v6/Accounts";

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
            $allAccounts = [];
            $pageToken = null;

            do {
                $params = [
                    'fields' => 'id,Account_Name,ERP_REF_ID,Last_Activity_Time',
                    'per_page' => 200,
                ];

                if ($pageToken) {
                    $params['page_token'] = $pageToken;
                }

                $response = Http::withHeaders($headers)
                    ->get($this->Module_Base_URL, $params)
                    ->json();

                if (!empty($response['data'])) {
                    $allAccounts = array_merge($allAccounts, $response['data']);
                }

                $pageToken = $response['info']['next_page_token'] ?? null;

            } while (!empty($response['info']['more_records']));
            $data = [];
            foreach ($allAccounts as $key=>$singleAccount) {
                if (isset($singleAccount['ERP_REF_ID']) && isset($singleAccount['Last_Activity_Time'])) {
                    $data[$key]['id'] = $singleAccount['ERP_REF_ID'];
                    $data[$key]['last_activity_time'] = $singleAccount['Last_Activity_Time'];
                }
            }

         return $data;


            dd($response, $response->json());
        } else {
            return $getToken;
        }
    }
    public function store($data)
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
//                dd($response);
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Invoice Updated Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
//                dd($response, $response->json(), $data);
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
                    return ["status" => "success", "message" => "Customer Updated Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
//                dd($response, $response->json(), $data);
                return ["status" => "error", "message" => $response->body()];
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
                    return ["status" => "success", "message" => "Customer Upsert Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
//                dd($response, $response->json(), $data);
                return ["status" => "error", "message" => $response->body()];
            }
        } else {
            return $getToken;
        }
    }

    function updateCustomerInZoho($id)
    {
        $customer = Customer::find($id);
        if ($customer) {
            $data = [["ERP_REF_ID" => $id]];

            return $this->update($customer->zoho_ref_id, compact("data"));
        }
        return ["status" => "error", "message" => "Customer Not Found"];
    }

    /**
     * Change Zoho CRM record owner to match ERP sale representative.
     * Accounts when zoho_ref_type is customer; Leads when type is lead.
     */
    public function syncSaleRepOwner(Customer $customer, User $saleRep): array
    {
        if (empty($customer->zoho_ref_id)) {
            return ["status" => "skipped", "message" => "Customer has no Zoho record id"];
        }

        if (empty($saleRep->zoho_client_id)) {
            return ["status" => "skipped", "message" => "Sale rep has no Zoho user id"];
        }

        $module = (strtolower((string) $customer->zoho_ref_type) === 'lead')
            ? 'Leads'
            : 'Accounts';

        $payload = [
            'ids' => [(string) $customer->zoho_ref_id],
            'owner' => ['id' => (string) $saleRep->zoho_client_id],
            'notify' => true,
        ];

        return $this->changeOwner($module, $payload);
    }

    public function changeOwner(string $module, array $data): array
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] != "success") {
            return $getToken;
        }

        $headers = [
            'Authorization' => 'Bearer ' . $getToken["token"],
            'Content-Type' => 'application/json',
        ];

        $url = "https://www.zohoapis.com/crm/v6/{$module}/actions/change_owner";
        $response = Http::withHeaders($headers)->post($url, $data);

        if ($response->successful()) {
            $json = $response->json();
            if (is_array($json) && (array_key_exists("data", $json) || (array_key_exists("code", $json) && $json["code"] == "SUCCESS"))) {
                return ["status" => "success", "message" => "Owner updated in Zoho", "data" => $json["data"] ?? $json];
            }

            return ["status" => "error", "message" => "Zoho owner change failed", "data" => $json];
        }

        return ["status" => "error", "message" => $response->body()];
    }

    /**
     * Create (or link) a Zoho CRM Account for a Print247 clone and assign the sale rep as owner.
     * Contacts are created against that account. Invalid custom fields are dropped and retried.
     */
    public function syncClonedPrint247Customer(Customer $customer, User $saleRep): array
    {
        if (empty($saleRep->zoho_client_id)) {
            return ["status" => "skipped", "message" => "Sale rep has no Zoho user id"];
        }

        $tokenResult = $this->zohoAuthService->getAccessToken();
        if (($tokenResult["status"] ?? "") !== "success") {
            return $tokenResult;
        }
        $token = $tokenResult["token"];

        $accountId = !empty($customer->zoho_ref_id)
            ? (string) $customer->zoho_ref_id
            : $this->findAccountIdByErpRef($token, $customer->id);

        if (!$accountId) {
            $created = $this->postRecordDroppingInvalidFields(
                $token,
                $this->Module_Base_URL,
                $this->clonedAccountPayload($customer, $saleRep)
            );
            if (($created["status"] ?? "") !== "success") {
                $accountId = $this->findAccountIdByErpRef($token, $customer->id);
                if (!$accountId) {
                    return $created;
                }
            } else {
                $accountId = (string) $created["id"];
            }
        }

        $customer->zoho_ref_id = $accountId;
        $customer->zoho_ref_type = "customer";
        $customer->save();

        $owner = $this->syncSaleRepOwner($customer->fresh(), $saleRep);
        $contacts = $this->syncCloneContacts($token, $customer->fresh(), $saleRep);

        $contactNote = "";
        if (($contacts["failed"] ?? 0) > 0) {
            $contactNote .= " {$contacts["failed"]} contact(s) did not sync.";
        }
        if (($owner["status"] ?? "") !== "success") {
            $contactNote .= " Owner was not updated in CRM (" . ($owner["message"] ?? "failed") . ").";
        }

        return [
            "status" => "success",
            "message" => "CRM account synced." . $contactNote,
            "zoho_ref_id" => $accountId,
            "owner" => $owner,
            "contacts" => $contacts,
        ];
    }

    protected function clonedAccountPayload(Customer $customer, User $saleRep): array
    {
        $name = trim((string) ($customer->company_name ?: $customer->name ?: ("Customer " . $customer->id)));
        $record = [
            "Account_Name" => $name !== "" ? $name : ("Customer " . $customer->id),
            "ERP_REF_ID" => (string) $customer->id,
            "Owner" => ["id" => (string) $saleRep->zoho_client_id],
        ];
        $this->putIfFilled($record, "Phone", $customer->phone_no);
        $this->putIfFilled($record, "Email", $customer->email);
        $this->putIfFilled($record, "Website", $customer->website);
        $this->putIfFilled($record, "Billing_Street", $customer->street ?: $customer->address);
        $this->putIfFilled($record, "Billing_City", $customer->city);
        $this->putIfFilled($record, "Billing_State", $customer->state);
        $this->putIfFilled($record, "Billing_Code", $customer->zipcode);
        $country = optional($customer->country)->country;
        $this->putIfFilled($record, "Billing_Country", $country);

        return $record;
    }

    protected function syncCloneContacts(string $token, Customer $customer, User $saleRep): array
    {
        $contacts = Contact::where("customer_id", $customer->id)->get();
        if ($contacts->isEmpty()) {
            $made = $this->makeLocalContactFromCustomer($customer);
            $contacts = $made ? collect([$made]) : collect();
        }

        $synced = 0;
        $failed = 0;
        foreach ($contacts as $contact) {
            if (!empty($contact->zoho_id)) {
                $synced++;
                continue;
            }
            $lastName = trim((string) ($contact->l_name ?: $contact->f_name ?: $customer->company_name ?: "Customer"));
            $record = [
                "Last_Name" => $lastName !== "" ? $lastName : "Customer",
                "Account_Name" => ["id" => (string) $customer->zoho_ref_id],
                "Owner" => ["id" => (string) $saleRep->zoho_client_id],
            ];
            $this->putIfFilled($record, "First_Name", $contact->f_name);
            $this->putIfFilled($record, "Email", $contact->email);
            $this->putIfFilled($record, "Phone", $contact->phone);
            $this->putIfFilled($record, "Mobile", $contact->mobile);

            $created = $this->postRecordDroppingInvalidFields(
                $token,
                "https://www.zohoapis.com/crm/v6/Contacts",
                $record
            );
            if (($created["status"] ?? "") === "success") {
                $contact->zoho_id = $created["id"];
                $contact->save();
                $synced++;
                continue;
            }

            $failed++;
            Log::warning("Clone customer CRM contact failed", [
                "customer_id" => $customer->id,
                "contact_id" => $contact->id,
                "zoho" => $created,
            ]);
        }

        return ["synced" => $synced, "failed" => $failed];
    }

    protected function makeLocalContactFromCustomer(Customer $customer): ?Contact
    {
        $email = trim((string) $customer->email);
        $phone = trim((string) $customer->phone_no);
        $mobile = trim((string) ($customer->mobile ?: $customer->whatsapp));
        if ($email === "" && $phone === "" && $mobile === "") {
            return null;
        }

        [$first, $last] = $this->splitPersonName(
            trim((string) ($customer->name . " " . $customer->last_name)),
            (string) ($customer->company_name ?: "Customer")
        );

        $contact = new Contact();
        $contact->customer_id = $customer->id;
        $contact->f_name = $first;
        $contact->l_name = $last;
        $contact->email = $email !== "" ? $email : null;
        $contact->phone = $phone !== "" ? $phone : null;
        $contact->mobile = $mobile !== "" ? $mobile : null;
        $contact->save();

        return $contact;
    }

    protected function splitPersonName(string $fullName, string $fallbackLast): array
    {
        $fullName = trim($fullName);
        if ($fullName === "") {
            return ["", $fallbackLast !== "" ? $fallbackLast : "Customer"];
        }
        $parts = preg_split("/\s+/", $fullName, 2);
        $first = $parts[0] ?? "";
        $last = $parts[1] ?? ($fallbackLast !== "" ? $fallbackLast : $first);

        return [$first, $last];
    }

    protected function findAccountIdByErpRef(string $token, $erpId): ?string
    {
        $headers = [
            "Authorization" => "Bearer " . $token,
            "Content-Type" => "application/json",
        ];
        $response = Http::withHeaders($headers)->get($this->Module_Base_URL . "/search", [
            "criteria" => "(ERP_REF_ID:equals:" . $erpId . ")",
        ]);
        $id = $response->json()["data"][0]["id"] ?? null;

        return $id ? (string) $id : null;
    }

    protected function postRecordDroppingInvalidFields(string $token, string $url, array $record): array
    {
        $dropped = [];
        $last = ["status" => "error", "message" => "Zoho request failed"];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $last = $this->postSingleRecord($token, $url, $record);
            if (($last["status"] ?? "") === "success") {
                if ($dropped) {
                    $last["dropped_fields"] = $dropped;
                }
                return $last;
            }
            $apiName = $last["api_name"] ?? null;
            if (!$apiName || !array_key_exists($apiName, $record)) {
                return $last;
            }
            unset($record[$apiName]);
            $dropped[] = $apiName;
        }

        return $last;
    }

    protected function postSingleRecord(string $token, string $url, array $record): array
    {
        $headers = [
            "Authorization" => "Bearer " . $token,
            "Content-Type" => "application/json",
        ];
        $response = Http::withHeaders($headers)->post($url, ["data" => [$record]]);
        $json = $response->json();
        $row = is_array($json) ? ($json["data"][0] ?? null) : null;

        if (is_array($row) && ($row["status"] ?? "") === "success" && !empty($row["details"]["id"])) {
            return [
                "status" => "success",
                "id" => (string) $row["details"]["id"],
                "data" => $row,
            ];
        }

        $message = is_array($row) ? ($row["message"] ?? "Zoho create failed") : $response->body();

        return [
            "status" => "error",
            "message" => $message,
            "code" => is_array($row) ? ($row["code"] ?? null) : null,
            "api_name" => is_array($row) ? ($row["details"]["api_name"] ?? null) : null,
            "data" => $json,
        ];
    }

    protected function putIfFilled(array &$record, string $key, $value): void
    {
        if ($value === null) {
            return;
        }
        $value = is_string($value) ? trim($value) : $value;
        if ($value === "") {
            return;
        }
        $record[$key] = $value;
    }

}

?>
