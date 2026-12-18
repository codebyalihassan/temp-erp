<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class PDFController extends Controller
{
    public function update_pdf(Request $request){
//        Log::info("pdf file not exist");
        if ($request->hasFile('pdfFile')) {
            $file = $request->file ('pdfFile');
            $fileName = $file->getClientOriginalName();
            $file->storeAs('public/file/',$fileName);

            Log::info($request->all());
            return response('PDF Saved');
            // Process and save the file as needed
        }

        return response('PDF Not Found');
    }

    public function redirectToAdobeAuth()
    {
        $clientId = config('sensitive.adobe.client_id');
        $clientSecret = config('sensitive.adobe.client_secret');
        $redirectUri = config('sensitive.adobe.redirect_uri');
        $scope = 'openid,creative_sdk,profile,address,AdobeID,email,cc_files,cc_libraries';

        $authorizationUrl = 'https://ims-na1.adobelogin.com/ims/authorize';

        $parameters = [
            'client_id' => $clientId,
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'scope' => $scope,
        ];

        return redirect()->to($authorizationUrl . '?' . http_build_query($parameters));
    }

    public function handleAdobeCallback(Request $request)
    {
        $clientId = config('sensitive.adobe.client_id');
        $clientSecret = config('sensitive.adobe.client_secret');
        $redirectUri = config('sensitive.adobe.redirect_uri');

        $tokenUrl = 'https://ims-na1.adobelogin.com/ims/token';

        $response = Http::asForm()->post($tokenUrl, [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $request->input('code'),
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
        ]);
        dd($response->json());

        $accessToken = $response->json()['access_token'];
        $refreshToken = $response->json()['refresh_token'];

        // Store the access token and refresh token securely
        // in your database or session for future API calls

        return redirect()->route('home');
    }

    public function upload(Request $request)
    {

        $apiEndpoint = 'https://pdf-services.adobe.io/assets';
        $apiKey = config('services.adobe.api_key');
        $accessToken = config('services.adobe.access_token');


        // Get the image file from the request
        $image = $request->file('image');
        $client = new Client();
//dd(fopen($image->getPathname(), 'r'),$image->getClientOriginalName());

        // Determine the content type based on the file extension
        $headers = [
            'X-API-Key' => $apiKey,
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type' => 'multipart/form-data',
        ];

        // Prepare the request payload
        $payload = [
            'multipart' => [
                [
                    'name' => 'file',
                    'contents' => fopen($image->getPathname(), 'r'),
                    'filename' => $image->getClientOriginalName(),
                ],
            ],
        ];

//        try {
            // Send the request to upload the file
            $response = $client->post($apiEndpoint, [
                'headers' => $headers,
                'multipart' => $payload,
            ]);

            // Check the response status code
            if ($response->getStatusCode() === 200) {
                // Successful response
                return response()->json(['message' => 'File uploaded successfully']);
            } else {
                // Error response
                return response()->json(['error' => 'Failed to upload file'], $response->getStatusCode());
            }
//        } catch (\Exception $e) {
//            // Error occurred
//            return response()->json(['error' => $e->getMessage()]);
//        }

    }

    public function webhook(Request $request){
        Log::info('hello');
    }

    private function getContentType($extension)
    {
        $contentTypes = [
            'pdf' => 'application/pdf',
        ];

        return $contentTypes[$extension] ?? '';
    }
}
