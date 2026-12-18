<?php

namespace App\Http\Controllers\Twilio;

use App\Http\Controllers\Controller;
use Twilio\TwiML\VoiceResponse;
use Illuminate\Http\Request;
use App\TwilioCallLog;
use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioMessagesLog;

class VoiceController_old extends Controller
{

    public function voice(Request $request)
    {
        $user_id = $request->user_id;
        $twimil_app = \App\TwilioTwimilApp::where('user_id', $user_id)->first();
        if (!$twimil_app) {
            return response()->json(['status' => false, 'message' => 'Twimil App not found']);
        }
        $caller_id = $twimil_app->number;
        $status = false;
        if ($twimil_app->status == 1) {
            $status = true;
            $current_time = time();
            $last_time = (int)$twimil_app->time;
            $diff = $current_time - $last_time;
            if ($diff > 30) {
                $twimil_app->status = 0;
                $twimil_app->save();
                $status = false;
            }
        }
        $to = str_replace('+', '', $request->To);
        $customer_number = $to;
        $call_log = ['call_id' => $request->CallSid, 'portal_number' => $caller_id, 'time' => time(), 'date' => date('Y-m-d'), 'user_id' => $user_id];
        $a = strpos($request->From, 'client:Jack');
        if ($a !== false) {
            $call_log['customer_number'] = $customer_number;
            $call_log['direction'] = 'outbound-dial';
            $call_log['role'] = 'child';
        } else {
            $customer_number = str_replace('+', '', $request->From);
            $call_log['customer_number'] = $customer_number;
            $call_log['direction'] = 'inbound';
            $call_log['role'] = 'complete';
            $call_log['status'] = 'missed';
        }

        $contact = TwilioContact::select('id')->where('user_id', $user_id)->where('number', $customer_number)->first();
        if (!$contact) {
            $contact = TwilioContact::create(['user_id' => $user_id, 'number' => $customer_number, 'name' => $customer_number]);
        }
        $call_log['contact_id'] = $contact->id;
        $call = TwilioCallLog::create($call_log);

        $conversation = TwilioConversation::where('contact_id', $contact->id)->where('portal_number', $caller_id)->where('customer_number', $customer_number)->first();
        if (!$conversation) {
            $count = 0;
            if ($call->direction == 'inbound') {
                $count = 1;
            }
            TwilioConversation::create(['contact_id' => $contact->id, 'portal_number' => $caller_id, 'customer_number' => $customer_number, 'last_time' => time(), 'count' => $count]);
        } else {
            $conversation->last_time = time();
            if ($call->direction == 'inbound') {
                $conversation->count = $conversation->count + 1;
            } else {
                $conversation->count = 0;
            }
            $conversation->save();
        }

        $conv_id = $conversation ? $conversation->id : null;


        $identity = 'Jack' . $user_id;
        header('Content-Type: text/xml');
        $phone = $request->To ?? null;
        echo $this->get_voice_response($call, $phone, $caller_id, $identity, $status, $request->From, $conv_id);
    }

    function get_voice_response($call, $phone, $caller_id, $identity, $status, $from = null, $conversation_id = null)
    {
        $numberToCheck = "13239005070";
        $number_exists = false;
        if (strpos($phone, $numberToCheck) !== false || strpos($caller_id, $numberToCheck) !== false) {
            $number_exists = true;
        }


        if (strpos($caller_id, '+') === false) {
            $caller_id = '+' . $caller_id;
        }
        $response = new VoiceResponse();

        if (!$status && $from) {
            $forward_number = '+15104707021';
            $call->update(['role' => 'complete', 'duration' => 0, 'status' => 'missed', 'description' => "Forward to $forward_number", 'is_forward' => 1]);
            if ($call->direction == 'inbound' && $conversation_id) {
                TwilioMessagesLog::create(['conversation_id' => $conversation_id, 'date' => date('Y-m-d'), 'direction' => "call", 'body' => 'Missed Voice Call', 'dateSent' => time()]);
            }
//            $response->say("Our representative will call you soon.Thank you");
            $dial = $response->dial('', ['callerId' => $from]);
            $dial->number($forward_number);

        } else {
            if ($phone == $caller_id) {
                if ($number_exists) {
                    $dial = $response->dial('');
                } else {
                    $dial = $response->dial('', ['record' => 'record-from-answer']);
                }

                $dial->client($identity);
            } else if (!empty($phone) && strlen($phone) > 0) {
                $number = htmlspecialchars($phone);

                if ($number_exists) {
                    $dial = $response->dial('', ['callerId' => $caller_id]);
                } else {
                    $dial = $response->dial('', ['callerId' => $caller_id, 'record' => 'record-from-answer']);
                }



                if (preg_match("/^[\d\+\-\(\) ]+$/", $number)) {
                    $dial->number($number);
                } else {
                    $dial->client($number);
                }

            } else {
                $response->say("Thanks for callinggggg!");
            }
        }
        return (string)$response;
    }
}
