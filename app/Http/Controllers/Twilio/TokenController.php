<?php

namespace App\Http\Controllers\Twilio;

use App\Http\Controllers\Controller;
use App\Traits\Twilio;
use App\TwilioTwimilApp;
use Twilio\Jwt\AccessToken;
use Twilio\Jwt\Grants\VoiceGrant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class TokenController extends Controller
{
    use Twilio;
    function token(Request $request)
    {
        if(Auth::user()->hasRole('admin')){
            $user_id = $request->user_id;
        }
        else{
            $user_id = Auth::user()->id;
        }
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
            30,
            $identity
        );
        $voiceGrant = new VoiceGrant();
        $voiceGrant->setOutgoingApplicationSid($twiml_app_id);

        $voiceGrant->setIncomingAllow(true);

        $access_token->addGrant($voiceGrant);

        $token = $access_token->toJWT();

        echo json_encode([
            'identity' => $identity,
            'token' => $token,
        ]);
    }
}
