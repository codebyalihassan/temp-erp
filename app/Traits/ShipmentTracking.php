<?php


namespace App\Traits;


use App\Models\UsShipmentTracking;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use TheSeer\Tokenizer\Exception;
use \SoapClient;
use \SoapHeader;

trait ShipmentTracking
{
    public function dhl_tracking($tracking_number)
    {
        header('Accept: application/json');
        header('DHL-API-Key: ');
        $ch = curl_init('https://api-eu.dhl.com/track/shipments?trackingNumber=' . $tracking_number . '&service=express');

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json', 'DHL-API-Key: wbrjBeOOicyIgVYE02pNv5Y14WpGaNw7'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");

        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        $result = curl_exec($ch);
        curl_close($ch);

        $check = json_decode($result, true);
        $resp = array();

        if (@$check['shipments']) {
            $shipment = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
            if (@$check['shipments'][0]['status']['status'] == 'delivered') {

                $shipment->status = 3;
                $shipment->delivery_date = $check['shipments'][0]['status']['timestamp'];
                $shipment->pending_pieces = 0;
                $resp['Shipment']['deliver_count'] = 1;

                $resp['Shipment']['pending'] = 0;
            } else {
                $resp['Shipment']['pending'] = $check['shipments'][0]['details']['totalNumberOfPieces'];

                $shipment->pending_pieces = $check['shipments'][0]['details']['totalNumberOfPieces'];
            }
            $resp['Shipment']['totalpackage'] = $check['shipments'][0]['details']['totalNumberOfPieces'];
            foreach ($check['shipments'][0]['events'] as $detail) {
                if ($detail['description'] == 'Shipment Accepted') {
                    $resp['pick_up_date'] = date('m-d-Y', strtotime($detail['timestamp']));
                    $resp['pick_up_date_ship'] = $detail['timestamp'];
                }
            }
            $shipment->no_of_packages = $check['shipments'][0]['details']['totalNumberOfPieces'];
            $shipment->ship_date = date('Y-m-d', strtotime(@$shipment->created_at));

            $data = $check['shipments'][0];

            $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
            $us->customer_name = $us->customer->company_name;
            $us->inv_ref = @$us->invoice->inv_ref;
            $resp['delivery_address'] = $data['destination']['address']['addressLocality'];
            $resp['description'] = "DHL Service";
            $resp['Shipment']['Package'][0]['Activity'][0]['Date'] = date('m-d-Y', strtotime($check['shipments'][0]['events'][0]['timestamp']));
            $result = [];
            $result[] = $resp;
            $result[] = $us;
            $result[] = $data;

            $shipment->json = json_encode($data);
            $shipment->save();
            return $result;
        } else {
            $data = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
            $data->status = -1;
            $data->save();
        }
    }

    public function ups_tracking($tracking_number)
    {
        $access = "4DC2BD21899B2415";
        $userid = "pakistan@print24";
        $passwd = "Importcontrol247!";
        $wsdl = "wsdl/Track.wsdl";
        $operation = "ProcessTrack";
        $endpointurl = 'https://onlinetools.ups.com/webservices/Track';
        $outputFileName = "XOLTResult.xml";
        $result = "Result.txt";
        try {
            $mode = array
            (
                'soap_version' => 'SOAP_1_1',
                'trace' => 1
            );
            $client = new SoapClient($wsdl, $mode);
            $client->__setLocation($endpointurl);

            $usernameToken['Username'] = $userid;
            $usernameToken['Password'] = $passwd;
            $serviceAccessLicense['AccessLicenseNumber'] = $access;
            $upss['UsernameToken'] = $usernameToken;
            $upss['ServiceAccessToken'] = $serviceAccessLicense;


            $header = new SoapHeader('http://www.ups.com/XMLSchema/XOLTWS/UPSS/v1.0', 'UPSSecurity', $upss);
            $client->__setSoapHeaders($header);


            try {
                $resp = $client->__soapCall($operation, array($this->processTrack($tracking_number)));

                if (is_array($resp->Shipment->Package)) {
                } else {
                    $arr = [];
                    $arr[] = $resp->Shipment->Package;
                    $resp->Shipment->Package = $arr;
                }

                if (is_array($resp->Shipment->ShipmentAddress)) {
                    $resp->delivery_address = @$resp->Shipment->ShipmentAddress[1]->Address->PostalCode . " " . @$resp->Shipment->ShipmentAddress[1]->Address->StateProvinceCode . " " . @$resp->Shipment->ShipmentAddress[1]->Address->City . " ," . @$resp->Shipment->ShipmentAddress[1]->Address->CountryCode;

                } else {
                    $resp->delivery_address = @$resp->Shipment->ShipmentAddress->Address->PostalCode . " " . @$resp->Shipment->ShipmentAddress->Address->StateProvinceCode . " " . @$resp->Shipment->ShipmentAddress->Address->City . " ," . @$resp->Shipment->ShipmentAddress->Address->CountryCode;

                }
                $deliver_count = 0;
                $resp->total_weight = @$resp->Shipment->ShipmentWeight->Weight . " " . @$resp->Shipment->ShipmentWeight->UnitOfMeasurement->Code;
                $resp->description = @$resp->Shipment->Service->Description;

                foreach ($resp->Shipment->Package as $key => $dt) {
                    if (is_array($dt->Activity)) {
                    } else {
                        $arr = [];
                        $arr[] = $dt->Activity;
                        $dt->Activity = $arr;
                    }
                    if (@$dt->Activity[0]->Status->Description == 'Delivered') {
                        $deliver_count = $deliver_count + 1;
                        $dt->type_status = 1;
                    } else {
                        $dt->type_status = 0;
                    }
                    $date = date('m-d-Y', strtotime($dt->Activity[0]->Date));
                    $time = date('H:i:s', strtotime($dt->Activity[0]->Time));
                    $date5 = date('Y-m-d', strtotime($dt->Activity[0]->Date));
                    $time5 = date('H:i:s', strtotime($dt->Activity[0]->Time));
                    $dt->timestamp = $date . " " . $time;
                    $dt->description = @$dt->Activity[0]->Status->Description;
                    $dt->total_weight = @$dt->PackageWeight->Weight . " " . $dt->PackageWeight->UnitOfMeasurement->Code;
                    $resp->pick_up_date = 0;
                    foreach ($dt->Activity as $key11 => $detail) {
                        if ($detail->Status->Description == 'Origin Scan') {
                            $resp->pick_up_date = date('m-d-Y', strtotime($detail->Date));
                            $resp->pick_up_date_ship = $detail->Date;
                        }
                        $date1 = date('m-d-Y', strtotime($detail->Date));
                        $time1 = date('H:i:s', strtotime($detail->Time));
                        $detail->timestamp = $date1 . " " . $time1;
                        $detail->full_address = @$detail->ActivityLocation->Address->City . " ," . @$detail->ActivityLocation->Address->CountryCode;
                        $detail->description = @$detail->Status->Description;
                    }
                    if ($resp->pick_up_date == 0) {
                        $last = $dt->Activity[count($dt->Activity) - 1];
                        $resp->pick_up_date = date('m-d-Y', strtotime($last->Date));
                        $resp->pick_up_date_ship = $last->Date;
                    }

                }
                $total = count($resp->Shipment->Package);
                $pending = $total - $deliver_count;
                $resp->Shipment->totalpackage = $total;
                $resp->Shipment->pending = $pending;
                $resp->Shipment->deliver_count = $deliver_count;
                $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                $us->customer_name = $us->customer->company_name;
                $us->inv_ref = @$us->invoice->inv_ref;
                $shipment = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                if ($total == $deliver_count) {
                    $shipment->status = 3;
                    $shipment->delivery_date = $date5 . " " . $time5;;
                    $resp->delivery_date = $date5;
                } elseif ($deliver_count > 0) {
                    $shipment->status = 1;
                    if ($shipment->exp_date_check) {
                        $resp->exp_delivery_date = date('m-d-Y', strtotime($us->exp_date));
                    } else {
                        if (@$resp->Shipment->DeliveryDetail) {
                            $resp->exp_delivery_date = date('m-d-Y', strtotime($resp->Shipment->DeliveryDetail->Date));
                        }
                    }
                } else {
                    if ($shipment->exp_date_check) {
                        $resp->exp_delivery_date = date('m-d-Y', strtotime($us->exp_date));
                    } else {
                        if (@$resp->Shipment->DeliveryDetail) {
                            $resp->exp_delivery_date = date('m-d-Y', strtotime($resp->Shipment->DeliveryDetail->Date));
                        }
                    }
                }
                $shipment->ship_date = date('Y-m-d', strtotime($resp->pick_up_date_ship));
                $shipment->pending_pieces = $resp->Shipment->pending;
                $shipment->no_of_packages = $total;
                $sort_package = $this->package_sort($resp->Shipment->Package);
                $resp->Shipment->Package = $sort_package;
                $result = [];
                $result[] = $resp;
                $result[] = $us;
                $shipment->json = json_encode($resp);

                $shipment->save();
            } catch (\SoapFault $fault) {
                $data = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                $data->status = -1;
                $data->save();

                $data = [];
                $data[] = "error";
                $data[] = $fault;
                return $data;
            }
            return $result;

        } catch (Exception $ex) {

            $data = [];
            $data[] = "error";
            $data[] = $ex;
            return $data;
        }


    }

    public function ups_tracking_detail_only($tracking_number)
    {
        $access = "4DC2BD21899B2415";
        $userId = "pakistan@print24";
        $passwd = "Importcontrol247!";
        $wsdl = "wsdl/Track.wsdl";
        $mode = ['soap_version' => 'SOAP_1_1','trace' => 1];
        $endPointURL = 'https://onlinetools.ups.com/webservices/Track';
        try {
            $client = new SoapClient($wsdl, $mode);
            $client->__setLocation($endPointURL);
            $usernameToken['Username'] = $userId;
            $usernameToken['Password'] = $passwd;
            $serviceAccessLicense['AccessLicenseNumber'] = $access;
            $ups['UsernameToken'] = $usernameToken;
            $ups['ServiceAccessToken'] = $serviceAccessLicense;
            $header = new SoapHeader('http://www.ups.com/XMLSchema/XOLTWS/UPSS/v1.0', 'UPSSecurity', $ups);
            $client->__setSoapHeaders($header);
            try {
                return ['status'=>'success','data'=>$client->__soapCall("ProcessTrack", array($this->processTrack($tracking_number)))];
            } catch (\SoapFault $fault) {
                return ['status'=>'error','data'=>$fault];
            }
        } catch (Exception $e) {
            return ['status'=>'error','data'=>$e];
        }


    }


    public function processTrack($number)
    {
        return [
            'Request'=> [
                'RequestOption' => '15',
                'TransactionReference' => [
                    'CustomerContext'=> 'Add description here'
                ]
            ],
            'InquiryNumber' => $number,
            'TrackingOption' => '01',
        ];
    }

    public function package_sort($packages)
    {
        for ($i = 0; $i < count($packages); $i++) {
            foreach ($packages as $key => $package) {
                if ((count($packages) - 1) == $key) {
                    break;
                }
                try {
                    if (@$packages[$key]->type_status > @$packages[$key + 1]->type_status) {
                        $temp = $packages[$key + 1];
                        $packages[$key + 1] = $packages[$key];
                        $packages[$key] = $temp;
                    }
                } catch (\Exception $e) {
                    dd($packages, $key, $e, count($packages));
                }
            }
        }
        return $packages;
    }
    protected function sendForTracking($trackingNumber){
        if($trackingNumber){
            $client = new Client();
            $url = 'https://odoo.biztekapps.us/api/cartons/add-new';
            $data = [
                'tracking_number' => $trackingNumber,
            ];
            $response = $client->post($url, [
                'form_params' => $data,
            ]);
            $response = $response->getBody()->getContents();
            $response = json_decode($response,true);
            $trackingNumber = is_array($trackingNumber) ? $trackingNumber : [$trackingNumber];
            if($response['status']){
                DB::table('packing_lists_cartons')->whereIn('tracking_id',$trackingNumber)->update(['send'=>1]);
            }
        }

    }

}
