<?php

namespace App\Http\Controllers\API\Flutter;

use App\Http\Controllers\Controller;
use App\Traits\Twilio;
use App\Traits\TwilioMessages;
use App\TwilioTwimilApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Twilio\Jwt\AccessToken;
use Twilio\Jwt\Grants\VoiceGrant;
use Twilio\Jwt\Grants\ChatGrant;

class TokenController extends Controller
{
    use Twilio;
    function token(Request $request)
    {

//        if(Auth::user()->hasRole('admin')){
//            $user_id = $request->user_id;
//        }
//        else{
            $user_id = 43;
//        }

        $serviceSid = "CRbc9d7dd112b1ce1a09c84c564dde8b43";

        $identity = 'Jack'.$user_id;
        $twimil_app = TwilioTwimilApp::where('user_id', $user_id)->first();
        $twiml_app_id = $twimil_app->app_id;
        $twimil_app->time = time();
        $twimil_app->status = 1;
        $twimil_app->save();

        $twilioConfig = \config('twilio');
        $account_sid = $this->removeEncryption($twilioConfig['twilio_account_sid']);
        $twilio_api_key = $this->removeEncryption($twilioConfig['twilio_api_key']);
        $twilio_api_secret = $this->removeEncryption($twilioConfig['twilio_api_secret']);
        $access_token = new AccessToken(
            $account_sid,
            $twilio_api_key,
            $twilio_api_secret,
            36000,
            $identity
        );
//        dd($account_sid,
//            $twilio_api_key,
//            $twilio_api_secret,
//            36000,
//            $identity);
//        $access_token->setExpiration(time() + 50); // Token expires in 1 hour
        $voiceGrant = new VoiceGrant();
        $voiceGrant->setOutgoingApplicationSid($twiml_app_id);

        $voiceGrant->setIncomingAllow(true);

//        $voiceGrant->setPushCredentialSid($serviceSid);

        $access_token->addGrant($voiceGrant);

//        $chatGrant = new ChatGrant();
//        $chatGrant->setServiceSid($serviceSid);
//
//// Add grant to token
//        $access_token->addGrant($chatGrant);

        $token = $access_token->toJWT();

        return response([
            'identity' => $identity,
            'token' => $token,
        ]);





























//        $user_id = Auth::user()->id;
//        $identity = 'Jack1'.$user_id;
//        $twimil_app = TwilioTwimilApp::where('user_id', $user_id)->first();
//        $twiml_app_id = $twimil_app->app_id;
////        $twimil_app->time = time();
////        $twimil_app->status = 1;
////        $twimil_app->save();
//
//        $twilioConfig = \config('twilio');
//        $account_sid = $this->removeEncryption($twilioConfig['twilio_account_sid']);
//        $twilio_api_key = $this->removeEncryption($twilioConfig['twilio_api_key']);
//        $twilio_api_secret = $this->removeEncryption($twilioConfig['twilio_api_secret']);
//        $access_token = new AccessToken(
//            $account_sid,
//            $twilio_api_key,
//            $twilio_api_secret,
//            86400,
//            $identity
//        );
////        $access_token->setExpiration(time() + 50); // Token expires in 1 hour
//        $voiceGrant = new VoiceGrant();
//        $voiceGrant->setOutgoingApplicationSid($twiml_app_id);
//
//        $voiceGrant->setIncomingAllow(true);
//
//        $access_token->addGrant($voiceGrant);
//
//        $token = $access_token->toJWT();
//
//        echo json_encode([
//            'identity' => $identity,
//            'token' => $token,
//        ]);
    }
}
