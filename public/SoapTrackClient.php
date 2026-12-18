<?php

  //Configuration
  $access = "4DC2BD21899B2415";
  $userid = "haroon_print247";
  $passwd = "Biztek!print247";
  $wsdl = "wsdl/Track.wsdl";
  $operation = "ProcessTrack";
  $endpointurl = 'https://wwwcie.ups.com/webservices/Track';
  $outputFileName = "XOLTResult.xml";
  $result = "Result.txt";

  function processTrack()
  {
      //create soap request
    $req['RequestOption'] = '15';
    $tref['CustomerContext'] = 'Add description here';
    $req['TransactionReference'] = $tref;
    $request['Request'] = $req;
    $request['InquiryNumber'] = '1Z428AE88823062057';
 	$request['TrackingOption'] = '02';

 	echo "Request.......\n";
//	print_r($request);
    echo "\n\n";
    return $request;
  }

  try
  {

    $mode = array
    (
         'soap_version' => 'SOAP_1_1',  // use soap 1.1 client
         'trace' => 1
    );

    // initialize soap client
  	$client = new SoapClient($wsdl , $mode);

  	//set endpoint url
  	$client->__setLocation($endpointurl);


    //create soap header
    $usernameToken['Username'] = $userid;
    $usernameToken['Password'] = $passwd;
    $serviceAccessLicense['AccessLicenseNumber'] = $access;
    $upss['UsernameToken'] = $usernameToken;
    $upss['ServiceAccessToken'] = $serviceAccessLicense;

    $header = new SoapHeader('http://www.ups.com/XMLSchema/XOLTWS/UPSS/v1.0','UPSSecurity',$upss);
    $client->__setSoapHeaders($header);


    //get response
  	$resp = $client->__soapCall($operation ,array(processTrack()));

    //get status
//    echo "Response Status: " . $resp->Response->ResponseStatus->Description ."\n";
//    echo "Response Status: " .$client->__getLastResponse() ."\n";



    //save soap request and response to file
    $fw = fopen($outputFileName , 'w');
//    fwrite($fw , "Request: \n" . $client->__getLastRequest() . "\n");
    fwrite($fw , $client->__getLastResponse());
    fclose($fw);




  }
  catch(Exception $ex)
  {
  	print_r ($ex);
  }

?>
