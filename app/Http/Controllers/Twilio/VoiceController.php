<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveCallEvent;
use App\Traits\Notification;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use Twilio\TwiML\VoiceResponse;
use Illuminate\Http\Request;
use App\TwilioCallLog;
use App\TwilioContact;
use App\TwilioConversation;

class VoiceController extends Controller
{
    use Notification;

    protected $voiceSetting = ['voice' => 'Polly.Amy', 'language' => 'en-US'];

    public function voice(Request $request)
    {

        $response = new VoiceResponse();
        $response->say("Our service is currently unavailable. We will contact you as soon as it's back up. Thank you for your understanding.");
        return $response;
        \Log::info($request->all());
        $user_id = $request->user_id;
        event(new ReceiveCallEvent($request->all(), $request->user_id));
        $twimil_app = \App\TwilioTwimilApp::where('user_id', $user_id)->first();
        if ($twimil_app) {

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
            $this->callEntryInDatabase($request, $caller_id, $user_id, $status);

            header('Content-Type: text/xml');
            echo $this->get_voice_response($request->To, $caller_id, $user_id, $request->From, $status);
        }
    }

    protected function get_voice_response($phone, $caller_id, $user_id, $from, $status)
    {

        $response = new VoiceResponse();
        $identity = 'Jack' . $user_id;

        if (strpos($caller_id, '+') === false) {
            $caller_id = '+' . $caller_id;
        }

        if (!$status && $phone !== '+13239005070') {
            $forward_number = '+14244786786';
            $dial = $response->dial('', ['callerId' => $from]);
            $dial->number($forward_number);
        } else {
            if ($phone == $caller_id) {
                if ($phone === '+13239005070') {
                    $option = [1 => 'order', 2 => 'yes', 3 => 'no', 4 => 'hello'];
                    $welcomeNote = "Thank you for calling print24 7, your one-stop destination for all your printing and packaging needs. Our interactive voice response system will guide you through the options available.";
                    $optionNote = " To place a new order, please say $option[1] or press 1. To check the status of an existing order, say $option[2] or press 2. To inquire about our products and services, say $option[3] or press 3. For any other inquiries, please say $option[4] or press 4.";
                    if (array_key_exists('Digits', $_POST)) {
                        if (in_array($_POST['Digits'], array_keys($option))) {
                            $response = $this->ivrResponse($response, $from, $_POST['Digits']);
                        } else {
                            $wrongChoice = 'Sorry, Please select a valid option';
                            $response = $this->chooseOption($response, $user_id, $optionNote, $wrongChoice);
                        }
                    } elseif (array_key_exists('SpeechResult', $_POST)) {
                        Log::info($_POST['SpeechResult']);
                        $exist = $this->checkWordExistInOption($option, $_POST['SpeechResult']);
                        if ($exist) {
                            $digit = array_flip($option);
                            $response = $this->ivrResponse($response, $from, $digit[$exist]);
                        } else {
                            $wrongChoice = 'The word you said is ' . $_POST['SpeechResult'] . ' Please say the word from fiven options ';
                            $response = $this->chooseOption($response, $user_id, $optionNote, $wrongChoice);
                        }
                    } else {
                        $response = $this->chooseOption($response, $user_id, $welcomeNote . $optionNote);
                    }
                    return (string)$response;
                } else {
                    $dial = $response->dial('', ['record' => 'record-from-answer']);
                    $dial->client($identity);
                }
            } elseif (!empty($phone) && strlen($phone) > 0) {
                $number = htmlspecialchars($phone);
                $dial = $response->dial('', ['callerId' => $caller_id, 'record' => 'record-from-answer']);
                if (preg_match("/^[\d+()\-\s]+$/", $number)) {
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

    protected function callEntryInDatabase($request, $caller_id, $user_id, $status)
    {
        $customer_number = str_replace('+', '', $request->To);
        $old_call = TwilioCallLog::where('call_id', $request->CallSid)->first();
        if (!$old_call) {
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
            $conversation = TwilioConversation::where('contact_id', $contact->id)->where('portal_number', $caller_id)->where('customer_number', $customer_number)->first();
            if (!$conversation) {
                $count = 0;
                if ($call_log['direction'] == 'inbound') {
                    $count = 1;
                }
                $conversation = TwilioConversation::create(['contact_id' => $contact->id, 'portal_number' => $caller_id, 'customer_number' => $customer_number, 'last_time' => time(), 'count' => $count]);
            } else {
                $conversation->last_time = time();
                if ($call_log['direction'] == 'inbound') {
                    $conversation->count = $conversation->count + 1;
                } else {
                    $conversation->count = 0;
                }
                $conversation->save();
            }
            $call_log['contact_id'] = $contact->id;
            $call_log['conversation_id'] = $conversation->id;
            $call = TwilioCallLog::create($call_log);
        } else {
            $call = $old_call;
            $conversation = TwilioConversation::where('portal_number', $call->portal_number)->where('customer_number', $call->customer_number)->first();
        }

//        if (!$status) {
//            $forward_number = '+15104707021';
//            $call->update(['role' => 'complete', 'duration' => 0, 'status' => 'missed', 'description' => "Forward to $forward_number", 'is_forward' => 1]);
//            if ($call->direction == 'inbound' && $conversation) {
//                TwilioMessagesLog::create(['conversation_id' => $conversation->id, 'date' => date('Y-m-d'), 'direction' => "call", 'body' => 'Missed Voice Call', 'dateSent' => time()]);
//                $link = url('/admin/twilio-calls?number=' . $conversation->customer_number);
//                $image = asset('notification/call.png');
//            }
//        }
    }


    protected function ivrResponse($response, $from, $digit)
    {
        $forward_number = '+14244786786';
        switch ($digit) {
            case 1:
//                $forward_number = '+15104707021';
                $dial = $response->dial('', ['callerId' => $from, 'record' => 'record-from-answer']);
                $dial->number($forward_number);
//                $response->say('You selected one. Good for you!', $this->voiceSetting);
                break;
            case 2:
//                $forward_number = '+15104707021';
                $dial = $response->dial('', ['callerId' => $from, 'record' => 'record-from-answer']);
                $dial->number($forward_number);
//                $response->say('You selected two. We will help!', $this->voiceSetting);
                break;
            case 3:
//                $forward_number = '+15104707021';
                $dial = $response->dial('', ['callerId' => $from, 'record' => 'record-from-answer']);
                $dial->number($forward_number);
//                $response->say('You selected three. Good for you!', $this->voiceSetting);
                break;
            case 4:
//                $forward_number = '+15104707021';
                $dial = $response->dial('', ['callerId' => $from, 'record' => 'record-from-answer']);
                $dial->number($forward_number);
//                $response->say('You selected Four. We will help!', $this->voiceSetting);
                break;
            default:
                $response->say('Sorry, I don\'t understand that choice.', $this->voiceSetting);
        }
        return $response;
    }

    protected function checkWordExistInOption($options, $word)
    {
        $word = strtolower($word);
        foreach ($options as $val) {
            if (stripos($word, $val) !== false) {
                return $val;
            }
        }
        return false;
    }

    protected function chooseOption($response, $user_id, $voice, $wrongChoice = null)
    {
        if ($wrongChoice) {
            $response->say($wrongChoice);
        }
        $url = '/api/voice?user_id=' . $user_id;
        $gather = $response->gather(['input' => 'speech dtmf', 'timeout' => 3, 'numDigits' => 1, 'action' => $url, 'method' => 'POST']);
        $gather->say($voice, $this->voiceSetting);
        $response->redirect($url);
        return $response;
    }
}
