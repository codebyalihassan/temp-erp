<?php

namespace App\Traits;

trait TwilioMessages
{
    use Twilio;
    public function sendTwilioMessage($type,$to,$from,$body,$file = null){
        if($type == 'whatsapp'){
            $from = 'whatsapp:'.$from;
            $to = 'whatsapp:'.$to;
        }
        $client = $this->twilio_client();
        $arr = ["from" => $from, "body" => $body];
        if ($file) {
            $arr['mediaUrl'] = [$file];
        }
        return $client->messages->create($to, $arr);
    }

}
