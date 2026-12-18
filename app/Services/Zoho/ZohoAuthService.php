<?php

namespace App\Services\Zoho;


use App\ZohoToken;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class ZohoAuthService
{

    public function updateAccessToken()
    {
        $zohoToken = ZohoToken::where("type", "refresh_token")->first();
        if ($zohoToken) {

            $token = $zohoToken->token;

            
            $client_id = config('services.zoho.oauth_client_id');
            $client_secret = config('services.zoho.oauth_client_secret');

            $payload = [
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $token,
                'grant_type' => 'refresh_token'
            ];
            $multipart = [];
            foreach ($payload as $name => $contents){
                $multipart[] = compact('name','contents');
            }
            $response = Http::asMultipart()->post("https://accounts.zoho.com/oauth/v2/token", $multipart);
            if($response->successful()){
                $response = $response->json();
                if(is_array($response)){
                    if(array_key_exists("access_token",$response)){
                        $zohoToken = ZohoToken::where("type","access_token")->first() ?? new ZohoToken();
                        $zohoToken->token = $response["access_token"];
                        $zohoToken->type = "access_token";
                        $zohoToken->save();
                    }
                }
            }

        }
    }
    public function getAccessToken()
    {
        $zohoToken = ZohoToken::where("type", "access_token")->first();
        if (@$zohoToken) {
            if ($zohoToken->created_at < Carbon::now()->subMinutes(50)) {
                $zohoToken->delete();
                $this->updateAccessToken();
            }
        }else{
            $this->updateAccessToken();
        }
        $zohoToken = ZohoToken::where("type", "access_token")->first();
        if($zohoToken){
            return ["status"=>"success","token"=>$zohoToken->token];
        }else{
            return ["status"=>"error","message"=>"Token Not Found"];
        }
    }

}

?>
