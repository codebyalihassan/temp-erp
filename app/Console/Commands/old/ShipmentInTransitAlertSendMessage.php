<?php

namespace App\Console\Commands\old;

use App\Models\Customer;
use App\Models\Models\UsShipmentTrackingTransitCheck;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use TheSeer\Tokenizer\Exception;

class ShipmentInTransitAlertSendMessage extends Command
{
    use Whatsapp;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send:message';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $transit_records = UsShipmentTrackingTransitCheck::all();

        foreach ($transit_records as $rec) {

            $resp = self::ups_tracking($rec->tracking_no);
            $first_condition = $resp->Shipment->Package;
            $first_condition_type = gettype($first_condition);


            if (isset($resp->Shipment->Package)) {
                if ($first_condition_type == 'object') {
                    $string = $first_condition->Activity[0]->Status->Description;
                } else {
                    $string = $first_condition[0]->Activity[0]->Status->Description;
                }

                if (str_contains($string, 'business was closed') || strpos($string, 'delivery Attempt')) {

                    $customer_name = Customer::where('id', $rec->customer_id)->pluck('company_name')->first();

                    self::sendMessage($customer_name, $rec->tracking_no, $string);
                }
                $todelete= UsShipmentTrackingTransitCheck::where('id',$rec->id)->first();
                $todelete->delete();

            }

        }



    }

    public function ups_tracking($tracking_number)
    {
//        $tracking_number="1Z428AE88829798627";
        //Configuration
        $access = "4DC2BD21899B2415";
        $userid = "haroon_print247";
        $passwd = "Biztek!print247";
        $wsdl = public_path("wsdl/Track.wsdl");
        $operation = "ProcessTrack";
        $endpointurl = 'https://onlinetools.ups.com/webservices/Track';
        $outputFileName = "XOLTResult.xml";
        $result = "Result.txt";


        //create soap request

//    print_r($request);
//            return $request;


        try {
//            dd('asd');

            $mode = array
            (
                'soap_version' => 'SOAP_1_1',  // use soap 1.1 client
                'trace' => 1
            );

            // initialize soap client
            $client = new \SoapClient($wsdl, $mode);
            //set endpoint url
            $client->__setLocation($endpointurl);


            //create soap header
            $usernameToken['Username'] = $userid;
            $usernameToken['Password'] = $passwd;
            $serviceAccessLicense['AccessLicenseNumber'] = $access;
            $upss['UsernameToken'] = $usernameToken;
            $upss['ServiceAccessToken'] = $serviceAccessLicense;


            $header = new \SoapHeader('http://www.ups.com/XMLSchema/XOLTWS/UPSS/v1.0', 'UPSSecurity', $upss);
            $client->__setSoapHeaders($header);


            //get response
            try {
                $resp = $client->__soapCall($operation, array($this->processTrack($tracking_number)));
                return $resp;
            } catch (\SoapFault $fault) {

                return $fault;

            }
            return $result;

        } catch (Exception $ex) {

            return $ex;
        }


    }

    public function processTrack($id)
    {
        $req['RequestOption'] = '15';
        $tref['CustomerContext'] = 'Add description here';
        $req['TransactionReference'] = $tref;
        $request['Request'] = $req;
        $request['InquiryNumber'] = $id;
        $request['TrackingOption'] = '01';
        return $request;
    }

    public function sendMessage($customer_name, $order_taking, $status)
    {

        $chat_message = new ChatMessage();
        $chat_message->boldHeader('Delivery Attempt Alert');
        $chat_message->nline();
        $chat_message->dotline();
        $chat_message->bold('Customer Name: ');
        $chat_message->detail($customer_name);
        $chat_message->nline();

        $chat_message->bold('Tracking No: ');
        $chat_message->detail($order_taking);
        $chat_message->nline();

        $chat_message->bold('$status:');
        $chat_message->detail($status);
        $chat_message->nline();


        $chat_message->nline();

            $post = array(

                "text" => $chat_message->pre,
                'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8',
                'instance' => 'print247',
                "number" =>'18555005602'
            );
            $response = $this->sendText($post);
        }



}
