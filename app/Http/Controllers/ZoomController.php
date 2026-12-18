<?php

namespace App\Http\Controllers;

use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ZoomController extends Controller
{

   public function index(){
       return view('zoom.home');
   }
   public function endCall($caller_id){
       $client = new Client();
       $apiKey = config('sensitive.zoom.api_key');
       $apiSecret = config('sensitive.zoom.api_secret');

       $accessToken =self::generateAccessToken($apiKey, $apiSecret);

       $apiEndpoint = 'https://api.zoom.us/v2/phone/users/phone/call_logs';
       $apiEndpoint = 'https://applications.zoom.us/api/v1/integration/phone/embeddablephone/callCtrl/end_call';
//       $apiEndpoint = "https://api.zoom.us/v2/phone/calls/$caller_id/actions/end";
//       $apiEndpoint = "https://api.zoom.us/v2/phone/call_logs";
//       $apiEndpoint = "https://api.zoom.us/v2/phone/calling_plans";
//       $apiEndpoint = "https://api.zoom.us/v2/phone/calls/$caller_id/status";
//       $apiEndpoint = "https://api.zoom.us/v2/accounts/7032527155/phone/call_logs?page_size=30&from=2022-07-01&to=2022-07-03&type=all&time_type=endTime";
//       $apiEndpoint = "https://api.zoom.us/v2/phone/users/7032527155";



       $fromNumber = '+16615190915';
       $toNumber = '+14244789733';
       $callerIdName = 'IT dept';
       $callerIdNumber = '';

       $client = new Client();

//       $response = $client->post('https://api.zoom.us/v2/phone/callOut', [
//           'headers' => [
//               'Authorization' => 'Bearer ' . $accessToken,
//               'Content-Type' => 'application/json',
//           ],
//           'json' => [
//               'from' => $fromNumber,
//               'to' => $toNumber,
//               'caller_id_name' => $callerIdName,
//               'caller_id_number' => $callerIdNumber,
//               'redirect_uri' => 'https://your-redirect-uri.com',
//           ],
//       ]);
//dd($response);
//       $statusCode = $response->getStatusCode();
//       $responseData = json_decode($response->getBody(), true);

       // Handle the response as per your application's requirements
//       if ($statusCode === 200) {
           // Outbound call initiated successfully
           // Access the response data in $responseData
//       } else {
           // Handle the error scenario
           // Access the error response in $responseData
//       }
//   }

















// Make API request
       $payload = [
           'callId' => 654656565465,
//           'status' => 'completed',
//           'first_name' => 'John',
//           'last_name' => 'Doe',
           // Add other desired properties for the user
       ];
       $response = $client->get($apiEndpoint, [
           'headers' => [
               'Authorization' => 'Bearer ' . $accessToken,
               'Content-Type' => 'application/json',
           ],
           'json' => $payload,
       ]);
       dd($response);
       if ($response->getStatusCode() === 200) {
           $data = json_decode($response->getBody(), true);
           // Process the returned data
           // ...
       } else {
           // Handle the error
           // ...
       }
   }
    function generateAccessToken($apiKey, $apiSecret)
    {
        $client = new Client();
        $response = $client->post('https://zoom.us/oauth/token', [
            'form_params' => [
                'grant_type' => 'client_credentials',
                'client_id' => $apiKey,
                'client_secret' => $apiSecret,
            ],
        ]);

        $data = json_decode($response->getBody(), true);

        return $data['access_token'];
    }


    public function makeCall(){


// Find your Account SID and Auth Token at twilio.com/console
// and set the environment variables. See http://twil.io/secure
        $sid = getenv("TWILIO_ACCOUNT_SID");
        $token = getenv("TWILIO_AUTH_TOKEN");
        $twilio = new Client($sid, $token);

        $call = $twilio->calls
            ->create("+14155551212", // to
                "+15017122661", // from
                ["url" => "http://demo.twilio.com/docs/voice.xml"]
            );

        print($call->sid);
    }

}
