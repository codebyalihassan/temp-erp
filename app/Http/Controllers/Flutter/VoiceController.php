<?php

namespace app\Http\Controllers\Flutter;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\Models\User;
use GPBMetadata\Google\Api\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Twilio\TwiML\VoiceResponse;
use Illuminate\Http\Request;
use App\TwilioCallLog;
use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioMessagesLog;
class VoiceController extends Controller
{

    public function voice(Request $request)
    {
        \Log::info($request->all());
        $phone = $_REQUEST['To'] ?? null;
        echo $this->get_voice_response($phone);
    }
    function get_voice_response($phone,$request) {
        $response = new VoiceResponse();
        $caller_id = "+13239005070";
        $identity = 'Jack19035182730';
        if ($phone == $caller_id) {
            event(new ReceiveSMSEvent($request->all(),$request->user_id));
            $response = new VoiceResponse();
            $dial = $response->dial('');
            $dial->client($identity);
            $response->record();
        } else if (!empty($phone) && strlen($phone) > 0) {
            $number = htmlspecialchars($phone);
            $dial = $response->dial('', ['callerId' => $caller_id]);
            if (preg_match("/^[\d\+\-\(\) ]+$/", $number)) {
                $dial->number($number);
            } else {
                $dial->client($number);
            }
            $response->record();
        } else {
            $response->say("Thanks for calling!");
        }
        return (string)$response;
    }

}
