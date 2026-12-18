<?php

namespace App\Http\Controllers\Flutter;

use App\Http\Controllers\Controller;
use App\TwilioTwimilApp;
use Twilio\Jwt\AccessToken;
use Twilio\Jwt\Grants\VoiceGrant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class TokenController extends Controller
{
    function token(Request $request)
    {
        $twilio_number = "19035182730";
        $identity = 'Jack'.$twilio_number;
//        $twimil_app = TwilioTwimilApp::where('user_id', $user_id)->first();
//        $twiml_app_id = $twimil_app->app_id;
//        $twimil_app->time = time();
//        $twimil_app->status = 1;
//        $twimil_app->save();

//        $twilioConfig = \config('twilio');
//        $account_sid = $this->removeEncryption($twilioConfig['twilio_account_sid']);
//        $twilio_api_key = $this->removeEncryption($twilioConfig['twilio_api_key']);
//        $twilio_api_secret = $this->removeEncryption($twilioConfig['twilio_api_secret']);


        $account_sid = 'twilio_account_sid';
        $twilio_api_key = 'twilio_api_key';
        $twilio_api_secret = 'twilio_api_secret';


        $access_token = new AccessToken(
            $account_sid,
            $twilio_api_key,
            $twilio_api_secret,
            36000,
            $identity
        );
//        $access_token->setExpiration(time() + 50); // Token expires in 1 hour
        $voiceGrant = new VoiceGrant();
        $voiceGrant->setOutgoingApplicationSid('application_sid');

        $voiceGrant->setIncomingAllow(true);

        $access_token->addGrant($voiceGrant);

        $token = $access_token->toJWT();

        return response([
            'identity' => $identity,
            'token' => $token,
        ]);
    }
}
