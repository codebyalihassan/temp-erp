<?php


namespace App\Traits;


use App\User;
use App\WhatsapiDashboard;
use App\WhatsappApiMessage;
use App\WhatsappGroup;
use GuzzleHttp\Client;

trait Whatsapp
{
    protected  $api_token = 'e575949feaea3f032eef6d6fc719e709';
    protected  $api_instance = 'biotech';


    public function creteGroup(array $numbers ,$group_name){
        $post = array(
            'token' => $this->api_token,
            'instance' => $this->api_instance,
            'groupName' => $group_name,
            'numbers' => $numbers,
        );

        header('Content-Type: application/json'); // Specify the type of data
        $ch = curl_init('http://whatsapi.co.uk/api/createGroup'); // Initialise cURL
        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



//        print_r(($result));

        return json_decode($result);

    }

    public function getWhatsappMessageWithId($id)
    {



    }

    public function getWhatsappMessageWithPhone($post)
    {
//        $jsonData =   WhatsapiDashboard::where('QoutedMsgId',$id)->get();
//
//        return ($jsonData);
        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
        $ch = curl_init('http://whatsapi.co.uk/api/loadMessagesInChat'); // Initialise cURL
        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



//        print_r(($result));

        return json_decode($result);

    }
    public function getGroupMembers($grp_id){

        $whatsapp_token  = 'e575949feaea3f032eef6d6fc719e709';
        $url = 'http://whatsapi.co.uk/api/getGroupMembers/biotech/'.$grp_id.'/'.$whatsapp_token;

        $client = new Client();
        $res = $client->request('GET', $url);

        return json_decode($res->getBody(),true);
    }


    public function sendWhatsappMessage($post)
    {





        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
           $ch = curl_init('https://www.biotecherp.work/public/api/wpcus_sendmessage'); // Initialise cURL
        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



//        print_r(json_decode($result));
//        print_r(($result."fsdfgdfgdf"));

        return json_decode($result);
    }

    public function sendText($post)
    {

        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
           $ch = curl_init('http://whatsapi.co.uk/api/sendMessage'); // Initialise cURL
        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



//        print_r(($result));

        return json_decode($result);
    }
    public function sendImage($post)
    {





        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
           $ch = curl_init('http://whatsapi.co.uk/api/send_image'); // Initialise cURL
        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



//        print_r(($result));

        return json_decode($result);
    }

    public function sendTextGroup($post)
    {





        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
           $ch = curl_init('http://whatsapi.co.uk/api/sendMessageGroup'); // Initialise cURL
//        $ch = curl_init('as'); // Initialise cURL

        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



//        print_r(($result));

        return json_decode($result);
    }


    public function sendBiotechTextGroup($post)
    {





        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
        $ch = curl_init('http://whatsapi.co.uk/api/sendMessageGroup'); // Initialise cURL
//        $ch = curl_init('as'); // Initialise cURL

        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



//        print_r(($result));

        return json_decode($result);
    }

    public function sendMessageOptions1($number,$message,array $btn_names,$Dynamic_buttons = false)
    {

        if (is_object($number)) {
            if ($number->type == 'group') {
                $contact_no = $number->mobile_no . '@g.us';
            } else {
                $contact_no = $number->mobile_no . '@c.us';
            }
        }else{
            //dd(strlen((string)$number));
            if(strlen((string)$number) > 14 ){
                $contact_no = $number.'@g.us';
            }else{
                $contact_no = $number.'@c.us';
            }
        }

        $post = array(
            'buttons' => $this->set_btn_names($btn_names),
            'number' => $contact_no,"isDynamicReplyButtonsMsg"=>$Dynamic_buttons,
            "text"=>$message->pre,
            'token'=>$this->api_token,
            'instance'=>$this->api_instance
        );

        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
        $ch = curl_init('http://whatsapi.co.uk/api/sendMessageOptions'); // Initialise cURL
        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection



        return json_decode($result);
    }
    public function sendMessageOptions($post)
    {

        $token='68da9acf-2a2f-4186-aee8-24ae1df5ec69';
        header('Content-Type: application/json'); // Specify the type of data
        // $ch = curl_init('https://api.chat-api.com/instance153887/sendMessage?token=r1icrftf3yu48wzh'); // Initialise cURL
        $ch = curl_init('http://whatsapi.co.uk/api/sendMessageOptions'); // Initialise cURL
        $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'  )); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post); // Set the posted fields
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection

        return json_decode($result);
    }



    public function searchJson($att,$value,$obj)
    {
        foreach ($obj as $item)
        {
            print_r($obj);
//            if($item->$att == $value)
//            {
//                return $item;
//            }
        }

    }

    public function searchMessageById($id,$phone)
    {
       $obj= $this->getWhatsappMessageWithPhone($phone);

//            dd($obj->messages[99]->id,$id);

        foreach ($obj->messages as $item)
        {

            if($item->id == $id)
            {
                return $item;
            }
        }

    }


    public function approveDoSearch($id,$phone)
    {
//        dd($id,$phone);
       $post=array();
       $post['token']='e575949feaea3f032eef6d6fc719e709';
       $post['instance']='biotech';
       $post['number']=$phone;
       $obj= $this->getWhatsappMessageWithPhone($post);

//        print_r($obj);exit();
        foreach ($obj as $item)
        {
//            print_r($item);exit();
            if($item->quotedMsgId == $id && strtolower($item->body) == 'ok')
            {
                return $item;
            }
        }

    }

    public function save_msg($obj_id,$obj_type,$msg_type,$response,$approval_no){
        $whatmessage = new WhatsappApiMessage();
        $whatmessage->object_id = $obj_id;
        $whatmessage->object_type = $obj_type;
        $whatmessage->message_type = $msg_type;
        $whatmessage->message_id = @$response->id;
        $whatmessage->approval_number = @$approval_no;
        $whatmessage->save();
    }
    public function send_msg_to($role,$object,$message,$whatsapp_group){
        $whatsapp_group = WhatsappGroup::where('name', $whatsapp_group)->where('is_active', 1)->first();

        $persons = $whatsapp_group->groupDetails;

        try{
            foreach ($persons as $key1=> $person) {

                if ( $person->user_id != null && User::find($person->user_id)->hasRole($role)  ) {
                    $num= (string)($person->number->mobile_no);

                    if ($person->number->type == 'contact') {

                        $post = array(
                            'number' => $num,
                            "text" => $message->pre,
                            'token' => 'e575949feaea3f032eef6d6fc719e709',
                            'instance' => 'biotech'
                        );

                        $response = $this->sendText($post);
                        return $response;


                    }elseif ($person->number->type == 'group'){
                        $post = array(
                            'groupId' => $num,
                            "text" => $message->pre,
                            'token' => 'e575949feaea3f032eef6d6fc719e709',
                            'instance' => 'biotech'
                        );
                        $response = $this->sendTextGroup($post);
                        return $response;
                    }
                }

            }

        } catch (\Exception $e) {
            print_r($e);
        }

    }

    public function set_btn_names($btn_name){

        if (count($btn_name) == 1 ){
          return  $btn_arr = [

                [
                    "buttonId" => "cancel_yes",
                    "buttonText" => [
                        "displayText" => $btn_name[0]
                    ],
                    "type" => 1
                ]
            ];
        }elseif ( count($btn_name) == 2){
           return $btn_arr = [

                [
                    "buttonId" => "cancel_yes",
                    "buttonText" => [
                        "displayText" => $btn_name[0]
                    ],
                    "type" => 1
                ],
                [
                    "buttonId" => "cancel_no",
                    "buttonText" => [
                        "displayText" => $btn_name[1]
                    ],
                    "type" => 1
                ]
            ];
        }elseif( count($btn_name) == 3){
           return $btn_arr = [

                [
                    "buttonId" => "cancel_yes",
                    "buttonText" => [
                        "displayText" => $btn_name[0]
                    ],
                    "type" => 1
                ],
                [
                    "buttonId" => "cancel_no",
                    "buttonText" => [
                        "displayText" => $btn_name[1]
                    ],
                    "type" => 1
                ],
                [
                    "buttonId" => "cancel_no",
                    "buttonText" => [
                        "displayText" => $btn_name[2]
                    ],
                    "type" => 1
                ]
            ];
        }

    }

}
