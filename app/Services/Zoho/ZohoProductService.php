<?php

namespace App\Services\Zoho;

use App\Models\FileType;
use App\Models\User;
use GuzzleHttp\Client;
use App\Services\Zoho\ZohoAuthService;
use Illuminate\Support\Facades\Http;

class ZohoProductService
{
    protected $client;
    protected $zohoAuthService;

    public function __construct()
    {
        $this->zohoAuthService = new ZohoAuthService();
        $this->client = new Client([
            'base_uri' => 'https://www.zohoapis.com/',
        ]);
    }

    public function store($data)
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
//            dd(json_encode($data));
            $response = Http::withHeaders($headers)->post("https://www.zohoapis.com/crm/v6/Products", $data);

            if ($response->successful()) {
                $response = $response->json();
                if (is_array($response) && (array_key_exists("data", $response) || (array_key_exists("code", $response) && $response["code"] == "SUCCESS"))) {
                    return ["status" => "success", "message" => "Products Added Successfully", "data" => $response["data"]];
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

    public function createProductsInZoho()
    {
        $types = FileType::all();
        $types_To_Create = [];
        $manager = User::find(58);
        foreach($types as$type){
            $types_To_Create[] = ["Product_Name"=>$type->name,"Owner"=>["id"=>$manager->zoho_client_id]];
        }
        $data = ["data"=>$types_To_Create];

        $response = $this->store($data);
        if ($response["status"] == "success") {
            $responseData = $response["data"];
            foreach ($types_To_Create as $key => $type) {
                if (array_key_exists("id", $responseData[$key]["details"])) {
//                    $fileType = FileType::find($type["ERP_REF_ID"]);
                    $fileType = FileType::where("name",$type["Product_Name"])->first();
                    $fileType->zoho_ref_id = $responseData[$key]["details"]["id"];
                    $fileType->save();
                } else {
                    dump($responseData[$key]);
                }
            }
        }
    }

}
