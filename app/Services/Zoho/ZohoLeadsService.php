<?php

namespace App\Services\Zoho;

use App\Exhibition;
use App\ExhibitionDetail;
use App\Models\Customer;
use App\Models\User;
use App\Services\Zoho\ZohoAuthService;
use Google\Rpc\Context\AttributeContext\Request;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;

class ZohoLeadsService
{
    protected $client;
    protected $zohoAuthService;

    public function __construct()
    {
        $this->zohoAuthService = new ZohoAuthService();
    }

    public function index($data)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->post('https://www.zohoapis.com/crm/v6/Leads', $data);

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Leads Added Successfully"];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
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
            $response = Http::withHeaders($headers)->post('https://www.zohoapis.com/crm/v6/Leads', $data);

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Leads Added Successfully", "data" => $response["data"]];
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

    public function changeLeadOwner($data)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
//        dd($getToken);
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $response = Http::withHeaders($headers)->post("https://www.zohoapis.com/crm/v6/Leads/actions/change_owner", $data);

            if ($response->successful()) {
                $response = $response->json();
//                dd($response);
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    foreach ($response['data'] as $singleres){
                        $id=$singleres['details']['id'];
                       $datadetail=ExhibitionDetail::where('zoho_ref_id',$id)->first();
                       $datadetail->assign_zoho=1;
                       $datadetail->save();


                    }
                    return ["status" => "success", "message" => "Leads Added Successfully", "data" => $response["data"]];
                } else {
                    return ["status" => "error", "message" => "Authentication Error"];
                }
            } else {
                dd("pk", $response, $data);
                return ["status" => "error", "message" => $response->failed()];
            }
        } else {
            return $getToken;
        }
    }

    function changeLeadOwner_R()
    {
        $customersGroupBySaleRep = Customer::with("representative_name")
            ->whereNotNull("zoho_ref_id")
//            ->limit(50)$customer
            ->get()->groupBy("sale_representative");
        $manager = User::find(58);
        foreach ($customersGroupBySaleRep as $customers) {
            if (@$customers->first()->representative_name->zoho_client_id) {
                $owner_id = $customers->first()->representative_name->zoho_client_id;
            } else {
                $owner_id = $manager->zoho_client_id;
            }
            $owner = ["id" => $owner_id];
            $ids = $customers->pluck("zoho_ref_id")->toArray();
            $notify = true;
            $data = compact("owner", "ids", "notify");

            $this->changeLeadOwner($data);
        }

    }

    function sendCustomerToZohoLeads()
    {
        $customerData = [];
        $customers = Customer::where("zoho_ref_id", null)->limit(100)->get();
        foreach ($customers as $customer) {
            $customer_name = $customer->name ?? $customer->company_name;
            $fullName = explode(" ", $customer_name, 2);
            if (array_key_exists(1, $fullName)) {
                $first_name = $fullName[0];
                $last_name = $fullName[1];
            } else {
                $first_name = "Mr";
                $last_name = $customer_name;
            }
            $singleData = [
                "Company" => $customer->company_name,
                "First_Name" => $first_name,
                "Last_Name" => $last_name,
                "ERP_REF_ID" => $customer->id,
                "Type" => "customer",
            ];
            if ($customer->dupli_status == 0) {
                $singleData["Email"] = $customer->email;
                if ($customer->phone_no) {
                    $singleData["Phone"] = $customer->phone_no;
                }
            }
            if ($customer->mobile) {
                $singleData["Mobile"] = $customer->mobile;
            }
            if ($customer->whatsapp) {
                $singleData["Mobile2"] = $customer->whatsapp;
            }
            if ($customer->zipcode) {
                $singleData["Zip_Code"] = $customer->zipcode;
            }
            if ($customer->street) {
                $singleData["Street"] = $customer->street;
            }
            if ($customer->city) {
                $singleData["City"] = $customer->city;
            }
            if ($customer->state) {
                $singleData["State"] = $customer->state;
            }
            if ($customer->country && @$customer->country->country) {
                $singleData["Country"] = $customer->country->country;
            }
            if ($customer->lookup) {
                $singleData["lookup"] = $customer->lookup;
            }
            $customerData[] = $singleData;
        }
        dd($data);
        $data = ["data" => $customerData];
        $response = $this->store($data);
        if ($response["status"] == "success") {
            $responseData = $response["data"];
            foreach ($customerData as $key => $customer) {
                if (array_key_exists("id", $responseData[$key]["details"])) {
                    $customer = Customer::find($customer["ERP_REF_ID"]);
                    $customer->zoho_ref_id = $responseData[$key]["details"]["id"];
                    $customer->zoho_ref_type = "lead";
                    $customer->save();
                } else {
                    dump($responseData[$key]);
                }
            }
        }
    }

    public function tag_add_multiple(Request $request)
    {
        $pid = @$_REQUEST['pid'];
        $exhibition = Exhibition::find($pid);

        $exhibition = Exhibition::find($pid);

        if ($exhibition) {
            $zoho_ref_nums = ExhibitionDetail::where('p_id', $pid)->pluck('zoho_ref_id')->toArray();
            $tags = $exhibition->name;  // Assuming `name` is a single string, like "important,Nurturing Lead"

            if (empty($tags)) {
                dd('Tag name is empty');
            }

            $recordIds = implode(",", $zoho_ref_nums);

            $getToken = $this->zohoAuthService->getAccessToken();
            $accessToken = $getToken["token"];
            $recordIds = explode(',', $recordIds); // Assuming comma-separated IDs
            $chunks = array_chunk($recordIds, 50); // Split into chunks of 50

            foreach ($chunks as $chunk) {
                $ids = implode(',', $chunk);
                $url = 'https://zohoapis.com/crm/v2/Leads/actions/add_tags?ids='
                    . $ids . '&tag_names=' . urlencode($tags);

                dump($url);

                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $accessToken,
                        'Content-Type: application/json'
                    ],
                ]);

                $response = curl_exec($curl);

                if (curl_errno($curl)) {
                    echo 'Error: ' . curl_error($curl);
                } else {
                    dump($response);
//                    dd($response); // Check the response from Zoho
                }

                curl_close($curl);
            }

            } else {
            dd('Exhibition not found');
        }

    }

    function sendleadToZohoLeads()
    {
        $customerData = [];
        $leads = ExhibitionDetail::whereNull("zoho_ref_id")
            ->limit(100)
            ->get();

        foreach ($leads as $lead) {

                $customer_name = $lead->name ?? "Lead ".$lead->id;
                $fullName = explode(" ", $customer_name, 2);
            if (array_key_exists(1, $fullName)) {
                $first_name = $fullName[0];
                $last_name = $fullName[1];
            } else {
                $first_name = "Mr";
                $last_name = $customer_name;
            }
            $singleData = [
                "Company" => $customer_name,
                "First_Name" => $first_name,
                "Last_Name" => $last_name,
                "ERP_REF_ID" => $lead->id,
                "Type" => "leads",
            ];
            if($lead->email && $lead->email!="Null"){
                $singleData["Email"] = $lead->email;
            }
           if ($lead->phone_number && $lead->phone_number!="Null") {
                $singleData["Mobile"] = $lead->phone_number;
            }
            if ($lead->whatsApp_no) {
                $singleData["Mobile2"] = $lead->phone_number;
            }
            $customerData[] = $singleData;

        }
dump($customerData);
            $data = ["data" => $customerData];
            $response = $this->store($data);
            if ($response["status"] == "success") {
                $responseData = $response["data"];
                foreach ($customerData as $key => $customer) {

                    if (array_key_exists("id", $responseData[$key]["details"])) {
                        $customer = ExhibitionDetail::find($customer["ERP_REF_ID"]);
                        $customer->zoho_ref_id = $responseData[$key]["details"]["id"];
                        $customer->zoho_ref_type = "lead";
                        $customer->name=$customer['Company'];
                        $customer->save();
                    } else {
                        dump($responseData[$key]);
                    }
                }
                dd('Data Transfer Success');
            }
        }
    function changeLeadOwner_Exhibition(Request $request)
    {



        $customersGroupBySaleRep = ExhibitionDetail::with("assign_names")->where('assign_zoho',0)
            ->whereNotNull("zoho_ref_id")
//            ->limit(50)
            ->get()->groupBy("assign_id");
/*        dd($customersGroupBySaleRep);*/
//        dd($customersGroupBySaleRep);
        $manager = User::find(58);
        foreach ($customersGroupBySaleRep as $customers) {
            if (@$customers->first()->assign_names->zoho_client_id) {
                $owner_id = $customers->first()->assign_names->zoho_client_id;
            } else {
                $owner_id = $manager->zoho_client_id;
            }
            $owner = ["id" => $owner_id];
            $ids = $customers->pluck("zoho_ref_id")->toArray();
            $length = count($ids); // Get the length of the array

// Determine how many elements to extract
            $limit = ($length <= 99) ? $length : min($length, 100);

// Extract the elements
            $ids = array_slice($ids, 0, $limit);
            $notify = true;
            $data = compact("owner", "ids", "notify");
//            dd($data);

            $this->changeLeadOwner($data);

//            dd("here is dd");
        }

        dd("ok");
    }

}
