<?php

namespace App\Services\Zoho;

use App\Models\User;
use GuzzleHttp\Client;
use App\Services\Zoho\ZohoAuthService;
use Illuminate\Support\Facades\Http;

class ZohoUserService
{
    protected $client;
    protected $zohoAuthService;

    public function __construct(ZohoAuthService $zohoAuthService)
    {
        $this->zohoAuthService = $zohoAuthService;
        $this->client = new Client([
            'base_uri' => 'https://www.zohoapis.com/',
        ]);
    }

    public function syncUsers($users)
    {
        $getToken = $this->zohoAuthService->getAccessToken();


        if ($getToken["status"] == "success") {
            $token = $getToken["token"];
            $headers = [
                'Authorization' => 'Zoho-oauthtoken ' . $token,
            ];

            $responses = []; // Initialize an array to collect responses

            foreach ($users as $user) {



                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://zohoapis.com/crm/v2/users',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 30, // Set a timeout value
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => json_encode(array(
                        'users' => array(
                            array(
                                'role' => '6110347000000026008',
                                'first_name' => $user->name,
                                'email' => $user->email,
                                'profile' => '6110347000000026014',
                                'Currency' => 'PKR',
                                'last_name'=>'test'
                            )
                        )
                    )),
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json',
                        "Authorization: Bearer $token", // Include the token in the header
                        'Cookie: _zcsr_tmp=9c8169f4-b6f3-452c-bcf9-1053a4c049a1; crmcsr=9c8169f4-b6f3-452c-bcf9-1053a4c049a1; zalb_1ccad04dca=b13f29b80337275633ee296dd14e08be'
                    ),
                ));

                $response = curl_exec($curl);

                if (curl_errno($curl)) {
                    echo 'cURL error: ' . curl_error($curl);
                } else {
                    // Handle the response
                   dd($response);
                }

                curl_close($curl);


//                $response = Http::withHeaders($headers)->post('https://www.zohoapis.com/crm/v2/Users', [
//                    'data' => [
//                        [
//                            'role' => '6110347000000026008',
//                            'first_name' => $user['name'],
//                            'email' => $user['email'],
//                            'profile' => '6110347000000026014',
//                        ],
//                    ],
//                ]);
//                dd($response);

                if ($response->successful()) {
                    // Collect response data if successful
                    $responses[] = $response->json();
                } else {
                    // Collect error response if not successful
                    $responses[] = [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ];
                }
            }

            return $responses;
        } else {
            return $getToken; // Return token retrieval error
        }
    }


    public function updateUser($user)
    {
        $this->client->put('crm/v2/Users/' . $user->zoho_id, [
            'json' => [
                'data' => [
                    [
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'email' => $user->email,
                    ],
                ],
            ],
        ]);
    }
    public function userupdatetoken()
    {
        $getToken = $this->zohoAuthService->getAccessToken();

        $token = $getToken["token"];
//        $headers = [
//            'Authorization' => 'Zoho-oauthtoken ' . $token,
//        ];
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://zohoapis.com/crm/v2/users',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer $token",
                'Cookie: _zcsr_tmp=9c8169f4-b6f3-452c-bcf9-1053a4c049a1; crmcsr=9c8169f4-b6f3-452c-bcf9-1053a4c049a1; zalb_1ccad04dca=b13f29b80337275633ee296dd14e08be'
            ),
        ));

        $response = curl_exec($curl);
        $data=json_decode($response);
        if(@$data->users){
            $users=$data->users;
            foreach ($users as $user){
                $checkuser = User::where('email',$user->email)->first();
                if(@$checkuser) {
//                dd($checkuser,$user->zuid);
                    $checkuser->zoho_client_id = $user->id;
                    $checkuser->save();
                }
            }


            curl_close($curl);
            dd($users);
        }else{
            dd($response);
        }


    }

//    public function tag_update()
//    {
//        $getToken = $this->zohoAuthService->getAccessToken();
//        $token = $getToken["token"];
//        $tagname = urlencode("Erp Data"); // URL encode the tag name
//        $leadid = "6374650000001516099";
//
//        $curl = curl_init();
//
//        curl_setopt_array($curl, array(
//            CURLOPT_URL => "https://www.zohoapis.com/crm/v2/Leads/$leadid/actions/add_tags?tag_names=$tagname",
//            CURLOPT_RETURNTRANSFER => true,
//            CURLOPT_ENCODING => '',
//            CURLOPT_MAXREDIRS => 10,
//            CURLOPT_TIMEOUT => 0,
//            CURLOPT_FOLLOWLOCATION => true,
//            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//            CURLOPT_CUSTOMREQUEST => 'POST',
//            CURLOPT_HTTPHEADER => array(
//                "Authorization: $token",
//                'Cookie: _zcsr_tmp=6fbbac3a-3c7a-43fd-9d85-af2af1f491d5; crmcsr=6fbbac3a-3c7a-43fd-9d85-af2af1f491d5; zalb_1a99390653=cf1af5bd11d238cae52ce89fbd714eb4'
//            ),
//        ));
//
//        $response = curl_exec($curl);
//
//        if ($response === false) {
//            // Handle cURL error
//            $error = curl_error($curl);
//            $errorCode = curl_errno($curl);
//            dd("cURL Error: $error, Code: $errorCode");
//        }
//
//        curl_close($curl);
//        dd($response);
//
//    }

}
