<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\Traits\TwilioMessages;
use App\TwilioContact;
use App\TwilioTwimilApp;
use App\TwilioWhatsappConversation;
use App\TwilioWhatsappMessagesLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use GuzzleHttp\Client as GuzzleClient;

class WhatsappController extends Controller
{

    use TwilioMessages;


    public function send_message(Request $request)
    {
        if(Auth::user()->hasRole('admin')){
            $user_id = $request->from;
        }else{
            $user_id = Auth::user()->id;
        }
        $direction = 'outbound-api';
        $type = 'text';
        $body = $request->body;

        $twimil_app = TwilioTwimilApp::where('user_id',$user_id)->first();
        $twilio_number = $twimil_app->number;
        $customer_number = $request->to;
        $file = @$request->file;

        if(!empty($request->type) && $request->type == 'voice'){
            $url = 'https://9f5e-103-207-87-203.ngrok-free.app/convert';
            $data = ['source_file' => $file];

            try {
                $client = new GuzzleClient();
                $response = $client->post($url, [
                    'headers' => [
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $data,
                ]);
                $responseData = json_decode($response->getBody(), true);
                if($responseData['status']){
                    $file = $responseData['url'];
                    $type = 'audio';
                }else{
                    $respnse_message = ['status'=>false,'message'=>'Error in converting file'];
                    return response($respnse_message);
                }
            } catch (\Exception $e) {
                $respnse_message = ['status'=>false,'message'=>$e->getMessage()];
                return response($respnse_message);
            }
        }

        if(!empty($request->file_ext)){
            $type = 'media';
            if($request->file_ext == 'ogg'){
                $type = 'audio';
            }
        }
        $message = $this->sendTwilioMessage('whatsapp',$customer_number,$twilio_number,$body,$file);

        $sid = $message->sid;

        $date = date('Y-m-d');
        $contact = TwilioContact::where('number',$customer_number)->where('user_id',$user_id)->first();
        if(!$contact){
            $contact = TwilioContact::create(['name'=>$customer_number,'number'=>$customer_number,'user_id'=>$user_id]);
        }
        $conversation = TwilioWhatsappConversation::where('contact_id',$contact->id)->where('portal_number',$twilio_number)->where('customer_number',$customer_number)->first();
        if(!$conversation){
            $conversation = TwilioWhatsappConversation::create(['contact_id'=>$contact->id,'portal_number'=>$twilio_number,'customer_number'=>$customer_number,'last_message'=>$body,'last_time'=>time(),'last_direction'=>$direction,'count'=>0]);
        }else{
            $conversation->last_message = $body;
            $conversation->last_time = time();
            $conversation->last_direction = $direction;
            $conversation->count = 0;
            $conversation->save();
        }
        $message_log = new TwilioWhatsappMessagesLog();
        $message_log->sid = $sid;
        $message_log->status = 'sent';
        $message_log->conversation_id = $conversation->id;
        $message_log->date = $date;
        $message_log->direction = $direction;
        $message_log->body = $body;
        $message_log->type = $type;
        $message_log->file = $file;
        $message_log->media_type = @$request->file_ext;
        $message_log->dateSent = time();
        $message_log->save();
        $message = ['sid' => $sid, 'from' => $twilio_number, 'to' => $customer_number, 'body' => $body,'type'=>$type,'file'=>@$request->file, 'direction' => $direction,'status'=>'sent'];
        return response($message);
    }
    public function submit(){
        dd('as');
    }


    public function webhook_sms($msgBody,$instance,$portalNumber,$customerNumber)
    {

        $from = str_replace('@c.us','',$customerNumber);
        $to = str_replace('@c.us','',$portalNumber);

        $twimil_app = TwilioTwimilApp::where('number',$to)->first();

        \Log::info($to);
        $user_id = $twimil_app->user_id;

        $eventAraay = array('Body'=>$msgBody,'From'=>$from,'To'=>$to,'is_whatsapp'=>1);

        event(new ReceiveSMSEvent($eventAraay,$user_id));
        $contact = TwilioContact::where('number',$from)->where('user_id',$user_id)->first();
        if(!$contact) {
            $contact = TwilioContact::create(['name'=>$from,'number'=>$from,'user_id'=>$user_id]);
        }
        $conversation = TwilioWhatsappConversation::where('contact_id',$contact->id)->where('portal_number',$to)->where('customer_number',$from)->first();
        if(!$conversation){
            $conversation = TwilioWhatsappConversation::create(['portal_number'=>$to,'customer_number'=>$from,'contact_id'=>$contact->id]);
        }
        $message_log = new TwilioWhatsappMessagesLog();
        $message_log->conversation_id = $conversation->id;
        $message_log->date = date('Y-m-d');
        $message_log->direction = 'inbound';
        $message_log->body = $msgBody;
        $message_log->dateSent = time();
        $message_log->save();
    }

}
