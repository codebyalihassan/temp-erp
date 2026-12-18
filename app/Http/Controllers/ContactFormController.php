<?php

namespace App\Http\Controllers;

use App\NfcCard;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContactFormController extends Controller
{
    public function contact_form(Request $request,$id)
    {


// Firestore API URL
        $url = 'https://firestore.googleapis.com/v1/projects/nfc-cards-8e3ee/databases/(default)/documents/cards/' . $id . '?access_token=' . config('sensitive.google.firestore_access_token');


// cURL request to retrieve Firestore document
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

if ($response === false) {
    echo 'cURL error: ' . curl_error($ch);
} else {
    // Parse the JSON response
    $data = json_decode($response, true);

/*//    dd($data);*/

////    dd($data);
//    // Access the document fields
//    $requests = $data['fields'];
//
////    dd($requests);
///
    $nfc = NfcCard::where('uid', $id)->first();
    if($nfc){

    }else {


        if (@$data['fields']) {
            $requests = $data['fields'];

            $nfc = new NfcCard();
            $nfc->first_name = $requests['firstname']['stringValue'];
            $nfc->last_name = $requests['lastname']['stringValue'];
            $nfc->job_title = $requests['jobTitle']['stringValue'];
            $nfc->company_name = $requests['company']['stringValue'];
            $nfc->email = $requests['emailAddress']['stringValue'];
            $nfc->phone = $requests['phoneNumber']['stringValue'];
            $nfc->website = $requests['website']['stringValue'];
            $nfc->address = $requests['address']['stringValue'];
            $nfc->uid = $requests['uid']['stringValue'];
            $nfc->save();

        } else {
            dd('no data found');
        }
    }

$nfcs=$nfc;
       return view('contact_form',compact('nfcs','id'));

//    dd($nfc,$nfcs);


//    dd($nfc);
    // Generate vCard content
//        $vcard = "BEGIN:VCARD\r\n";
//        $vcard .= "VERSION:3.0\r\n";
//        $vcard .= "FN: $nfcs->first_name \r\n";
//        $vcard .= "TEL: $nfcs->phone \r\n";
//        $vcard .= "EMAIL:$nfcs->email \r\n";
//        // Add more fields as needed
//        $vcard .= "END:VCARD\r\n";

}


//   dd($nfc);


    }


    public function vfcard_download(Request $request,$id){



// Firestore API URL
        $url = 'https://firestore.googleapis.com/v1/projects/nfc-cards-8e3ee/databases/(default)/documents/cards/'.$id.'?access_token=' . config('sensitive.google.firestore_access_token');


// cURL request to retrieve Firestore document
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

// Handle the response
        if ($response === false) {
            echo 'cURL error: ' . curl_error($ch);
        } else {
            // Parse the JSON response
            $data = json_decode($response, true);

            /*//    dd($data);*/

////    dd($data);
//    // Access the document fields
//    $requests = $data['fields'];
//
////    dd($requests);
///
            $nfc = NfcCard::where('uid', $id)->first();
            if($nfc){

            }else {


                if (@$data['fields']) {
                    $requests = $data['fields'];

                    $nfc = new NfcCard();
                    $nfc->first_name = $requests['firstname']['stringValue'];
                    $nfc->last_name = $requests['lastname']['stringValue'];
                    $nfc->job_title = $requests['jobTitle']['stringValue'];
                    $nfc->company_name = $requests['company']['stringValue'];
                    $nfc->email = $requests['emailAddress']['stringValue'];
                    $nfc->phone = $requests['phoneNumber']['stringValue'];
                    $nfc->website = $requests['website']['stringValue'];
                    $nfc->address = $requests['address']['stringValue'];
                    $nfc->uid = $requests['uid']['stringValue'];
                    $nfc->save();

                } else {
                    dd('no data found');
                }
            }

            $nfcs=$nfc;

//    dd($nfc,$nfcs);



            // Generate vCard content
            $vcard = "BEGIN:VCARD\r\n";
            $vcard .= "VERSION:3.0\r\n";
            $vcard .= "FN: $nfc->first_name $nfc->last_name  \r\n";
            $vcard .= "TEL: $nfc->phone \r\n";
            $vcard .= "EMAIL:$nfc->email \r\n";
            // Add more fields as needed
            $vcard .= "END:VCARD\r\n";


            $vcard="BEGIN:VCARD
VERSION:3.0
REV:2023-09-01T12:36:11Z
N;CHARSET=utf-8:$nfc->first_name $nfc->last_name
FN;CHARSET=utf-8:$nfc->first_name $nfc->last_name
BDAY:
EMAIL;INTERNET:$nfc->email
TEL:$nfc->phone
ADR:
END:VCARD";



            $contents =$vcard;
            $filename = $id.'.vcf'; // Change the filename as needed

            Storage::disk('public')->put('vcf/'.$filename, $contents);
            $filePath = storage_path('app/public/vcf/' . $filename);

            if (file_exists($filePath)) {
                return response()->download($filePath, $filename);
            }

            // Set response headers to specify vCard download
            // Set response headers to specify vCard download
            header("Content-type: text/x-vcard");
            header("Content-Disposition: attachment; filename=contact.vcf");



            echo $vcard;

        }






    }

    //
}
