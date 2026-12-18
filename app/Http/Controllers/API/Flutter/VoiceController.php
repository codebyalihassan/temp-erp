<?php

namespace App\Http\Controllers\API\Flutter;

use App\Events\ReceiveCallEvent;
use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Twilio\TwiML\VoiceResponse;

class VoiceController extends Controller
{

    public function voice(Request $request)
    {
        \Log::info($request->all());
        $phone = $_REQUEST['To'] ?? null;
        echo $this->get_voice_response($phone,$request);
    }

    function get_voice_response($phone,$request)
    {
        $response = new VoiceResponse();
        $caller_id = "+13239005070";
        $identity = 'Jack1'.$request->user_id;
        if ($phone == $caller_id) {
            event(new ReceiveCallEvent($request->all(),$request->user_id));
            $dial = $response->dial('');
            $dial->client($identity);
        } else if (!empty($phone) && strlen($phone) > 0) {
            $number = htmlspecialchars($phone);
            $dial = $response->dial('', ['callerId' => $caller_id]);
            if (preg_match("/^[\d\+\-\(\) ]+$/", $number)) {
                $dial->number($number);
            } else {
                $dial->client($number);
            }
        } else {
            $response->say("Thanks for calling!");
        }
        return (string)$response;
    }

}
