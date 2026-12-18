<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use Illuminate\Http\Request;
use http\Client;

class TestController extends Controller
{


    public function accessToken()
    {
        $query = array(
            "client_id" => "string",
            "redirect_uri" => "string",
            "response_type" => "string",
            "state" => "string",
            "scope" => "string"
        );

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://wwwcie.ups.com/security/v1/oauth/authorize?" . http_build_query($query),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "GET",
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        if ($error) {
            echo "cURL Error #:" . $error;
        } else {
            echo $response;
        }
    }

    public function upsToken()
    {
        return 'eyJraWQiOiI2NGM0YjYyMC0yZmFhLTQzNTYtYjA0MS1mM2EwZjM2Y2MxZmEiLCJ0eXAiOiJKV1QiLCJhbGciOiJSUzM4NCJ9.eyJzdWIiOiJkaXJlY3RvckBiaW90ZWNocHJpbnQuY29tIiwiY2xpZW50aWQiOiJGd1NGY3p5ZFNLUVJEUXFWeFpad094Z1Vla09BWklNY092TFdCRDBoZjBqMGtUdUkiLCJpc3MiOiJodHRwczovL2FwaXMudXBzLmNvbSIsInV1aWQiOiJENDc4REQyNy1DRjFCLTFDMkItOEJEQy1DNTg0NkZGRjhCMDkiLCJzaWQiOiI2NGM0YjYyMC0yZmFhLTQzNTYtYjA0MS1mM2EwZjM2Y2MxZmEiLCJhdWQiOiI4MDM1ZWRkNS1lY2JkLTQ2YTUtOWJjNi02ODhlNTc3Zjc2M2UiLCJhdCI6IjlZR0JFOGtNMkdVN0NRYnhOTGs4RVlHR0xoR3ciLCJuYmYiOjE3MTQ3NjExODAsInNjb3BlIjoiTG9jYXRvcldpZGdldCIsIkRpc3BsYXlOYW1lIjoiRVJQIFByaW50MjQ3IiwiZXhwIjoxNzE0Nzc1NTgwLCJpYXQiOjE3MTQ3NjExODAsIk5vdGVzIjoicHJpbnQyNDciLCJqdGkiOiJkODk4OGZmMS1iZWE5LTQ4NzgtYmI5MC0wYzgwNTU4MmFmMDEifQ.FOqe47B4vIHQZw3ZPEPHkIwqjzT1B41nvnq5Ma1HOii6UK3abSgwLr2MtnxQjiwlA2eqClBJPr5CSN1yfLHVtqucR9NO50gbBqhbxe6OpY46N8DQcdkEBGc0vwnMbIy9c9VxKd4pHFocDkR8DumKHcy6nv9a9Uogrv8HerOTbflm6xALX9h8dxD0bFQ39_MwgV2z4_oKWZvr6-AuDlaogIsd4814N-Q0_T9vhuYzky3qBSQ1tWTstNGaXDPVHHxBpzn8PjSKuj8ylTygtPPUTjKSuPNzt09EJg4wiTuThTUXjy8pZt2zrNqg9qNN4hy_vSi4Y6TZxgyXq1bumqEe6AFO9btQloqy6s0injLIuTgGJYIexy_DLjI5SGMTAm7A8tHcPTGLdtDEg_eJ5A93Me2LgzSJMbzO-IQDINvFM2B9_VJag9_T_wHTYILgdBvzYRVXBnXkeSNAiXkzcyGaB5hvhCfFbq_vvMRw8wK4nopWD1hGbN9CztF0JAEJiO92Y1FhadY1aU0mLQaY7w-O-3qE2K9iCDN-gXES_u3CWLdUxGgCGH9ZJ0Ybor2RjPkt6tpxbks2bPpGe_Qry0rYRyNqSvqEgHMPj6d-KaNTLUXSms_rY7WGQDO8Qjj6TqCwUmOwSfEEaScfvDExkg3lbA7dQo616I0rpm0mjkqNsyk';


        $client_id = config('sensitive.ups.locator_client_id');
        $client_secret = config('sensitive.ups.locator_client_secret');
        $shipping_number = '428AE8';
        $shipping_speed = '';
        $combie_user_passwd = $client_id . ':' . $client_secret;


        $curl = curl_init();

//        $payload = "grant_type=authorization_code&code=string&redirect_uri=string";
        $payload = "grant_type=client_credentials";

        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/x-www-form-urlencoded",
                "Authorization: Basic " . base64_encode("$combie_user_passwd")
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_URL => "https://wwwcie.ups.com/security/v1/oauth/token",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST",
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        if ($error) {
            echo "cURL Error #:" . $error;
        } else {
//            echo $response;
            return json_decode($response)->access_token;
        }


    }

    public function upsShipment()
    {

        $token = self::upsToken();

        $shipping_number = 's';

        $version = "v2403";
        $query = array(
            "additionaladdressvalidation" => "string"
        );

        $curl = curl_init();
        $payload = self::processShipment($shipping_number);

        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer $token",
                "Content-Type: application/json",
                "transId: string",
                "transactionSrc: testing"
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_URL => "https://wwwcie.ups.com/api/shipments/" . $version . "/ship",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST",
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        if ($error) {
            echo "cURL Error #:" . $error;
        } else {
            echo $response;
        }
        dd($response);

    }

    public function processShipment($shipping_number)
    {

        $payload = array(
            "ShipmentRequest" => array(
                "Request" => array(
                    "SubVersion" => "1801",
                    "RequestOption" => "nonvalidate",
                    "TransactionReference" => array(
                        "CustomerContext" => ""
                    )
                ),
                "Shipment" => array(
                    "Description" => "Ship WS test",
                    "Shipper" => array(
                        "Name" => "Print247.us",
                        "AttentionName" => "Haroon Elahi",
//                        "TaxIdentificationNumber" => "123456",
//                        "Phone" => array(
//                            "Number" => "1115554758",
//                            "Extension" => " "
//                        ),
//                        "ShipperNumber" => "4699909878",
                        "ShipperNumber" => "15104707021",
//                        "FaxNumber" => "8002222222",
                        "Address" => array(
                            "AddressLine" => array(
                                "12744 San Fernando Rd BLDG 2,Sylmar, CA 91342, United States"
                            ),
                            "City" => "Sylmar",
                            "StateProvinceCode" => "CA",
                            "PostalCode" => "91342",
                            "CountryCode" => "US"
                        )
                    ),
                    "ShipTo" => array(
                        "Name" => "Bak8d in NY",
                        "AttentionName" => "Jay Singh",
                        "Phone" => array(
                            "Number" => "2127296688"
                        ),
                        "Address" => array(
                            "AddressLine" => array(
                                "14 allen blvd farmingdale NY 11735 5651 united states"
                            ),
                            "City" => "Farmingdale",
                            "StateProvinceCode" => "NY",
                            "PostalCode" => "11735",
                            "CountryCode" => "US"
                        ),
                        "Residential" => " "
                    ),
                    "ShipFrom" => array(
                        "Name" => "Print247 LLC CN",
                        "AttentionName" => "ERIC LONG",
                        "Phone" => array(
                            "Number" => "18813241891"
                        ),
//                        "FaxNumber" => "1234567890",
                        "Address" => array(
                            "AddressLine" => array(
                                "No. 64 boashi east road, shiyan town baoan district 3rd floor,518108 shenzhen China Mainland "
                            ),
                            "City" => "Shenzhen",
                            "StateProvinceCode" => "GD",
                            "PostalCode" => "510000",
                            "CountryCode" => "CN"
                        )
                    ),
                    "PaymentInformation" => array(
                        "ShipmentCharge" => array(
                            "Type" => "01",
                            "BillShipper" => array(
                                "AccountNumber" => "$shipping_number"
                            )
                        )
                    ),
                    "Service" => array(
                        "Code" => "03",
                        "Description" => "Express"
                    ),
                    "Package" => array(
                        "Description" => " ",
                        "Packaging" => array(
                            "Code" => "02",
                            "Description" => "Nails"
                        ),
                        "Dimensions" => array(
                            "UnitOfMeasurement" => array(
                                "Code" => "IN",
                                "Description" => "Inches"
                            ),
                            "Length" => "1",
                            "Width" => "1",
                            "Height" => "1"
                        ),
                        "PackageWeight" => array(
                            "UnitOfMeasurement" => array(
                                "Code" => "LBS",
                                "Description" => "Pounds"
                            ),
                            "Weight" => "440"
                        )
                    )
                ),
                "LabelSpecification" => array(
                    "LabelImageFormat" => array(
                        "Code" => "GIF",
                        "Description" => "GIF"
                    ),
                    "HTTPUserAgent" => "Mozilla/4.5"
                )
            )
        );
        return $payload;


    }

    public function getRate()
    {
        /**
         * Requires libcurl
         */

        $version = "v2403";
        $requestoption = "YOUR_requestoption_PARAMETER";
        $query = array(
            "additionalinfo" => "string"
        );

        $curl = curl_init();

        $payload = array(
            "RateRequest" => array(
                "Request" => array(
                    "TransactionReference" => array(
                        "CustomerContext" => "CustomerContext"
                    )
                ),
                "Shipment" => array(
                    "Shipper" => array(
                        "Name" => "ShipperName",
                        "ShipperNumber" => "ShipperNumber",
                        "Address" => array(
                            "AddressLine" => array(
                                "ShipperAddressLine",
                                "ShipperAddressLine",
                                "ShipperAddressLine"
                            ),
                            "City" => "TIMONIUM",
                            "StateProvinceCode" => "MD",
                            "PostalCode" => "21093",
                            "CountryCode" => "US"
                        )
                    ),
                    "ShipTo" => array(
                        "Name" => "ShipToName",
                        "Address" => array(
                            "AddressLine" => array(
                                "ShipToAddressLine",
                                "ShipToAddressLine",
                                "ShipToAddressLine"
                            ),
                            "City" => "Alpharetta",
                            "StateProvinceCode" => "GA",
                            "PostalCode" => "30005",
                            "CountryCode" => "US"
                        )
                    ),
                    "ShipFrom" => array(
                        "Name" => "ShipFromName",
                        "Address" => array(
                            "AddressLine" => array(
                                "ShipFromAddressLine",
                                "ShipFromAddressLine",
                                "ShipFromAddressLine"
                            ),
                            "City" => "TIMONIUM",
                            "StateProvinceCode" => "MD",
                            "PostalCode" => "21093",
                            "CountryCode" => "US"
                        )
                    ),
                    "PaymentDetails" => array(
                        "ShipmentCharge" => array(
                            "Type" => "01",
                            "BillShipper" => array(
                                "AccountNumber" => "ShipperNumber"
                            )
                        )
                    ),
                    "Service" => array(
                        "Code" => "03",
                        "Description" => "Ground"
                    ),
                    "NumOfPieces" => "1",
                    "Package" => array(
                        "SimpleRate" => array(
                            "Description" => "SimpleRateDescription",
                            "Code" => "XS"
                        ),
                        "PackagingType" => array(
                            "Code" => "02",
                            "Description" => "Packaging"
                        ),
                        "Dimensions" => array(
                            "UnitOfMeasurement" => array(
                                "Code" => "IN",
                                "Description" => "Inches"
                            ),
                            "Length" => "5",
                            "Width" => "5",
                            "Height" => "5"
                        ),
                        "PackageWeight" => array(
                            "UnitOfMeasurement" => array(
                                "Code" => "LBS",
                                "Description" => "Pounds"
                            ),
                            "Weight" => "1"
                        )
                    )
                )
            )
        );
        $token = self::accessToken();
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer $token",
                "Content-Type: application/json",
                "transId: string",
                "transactionSrc: testing"
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_URL => "https://wwwcie.ups.com/api/rating/" . $version . "/" . $requestoption . "?" . http_build_query($query),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST",
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        if ($error) {
            echo "cURL Error #:" . $error;
        } else {
            echo $response;
        }
        dd($response);
    }


    public function index()
    {
//        $data='[{"category": "Business Cards", "data": ["Round Corners", "size", "Rounded Corners", "Turnaround", "qty", "Bindery", "Shape", "Spot UV", "Foil Color", "Coating", "Coating / Finish", "Stock", "Lamination"]}, {"category": "Postcards", "data": ["Bundling", "size", "Finishing", "Turnaround", "qty", "Scoring", "Foil Color", "Coating", "Stock", "Lamination"]}, {"category": "Flyers", "data": ["Bundling", "size", "Turnaround", "qty", "Coating", "Stock"]}, {"category": "Greeting Cards", "data": ["size", "Include Envelopes", "Turnaround", "qty", "Bindery", "Do you have a folding sample?", "Spot UV", "Foil Color", "Coating", "Stock", "Lamination"]}, {"category": "Brochures", "data": ["Bundling", "Fold Type", "size", "Turnaround", "qty", "Coating", "Do you have a folding sample?", "Stock"]}, {"category": "Door Hangers", "data": ["Bundling", "size", "Turnaround", "qty", "Bindery", "Coating", "Stock"]}, {"category": "Clings & others", "data": ["size", "Turnaround", "qty", "Coating", "Shape", "Stock"]}, {"category": "Table Covers", "data": ["size", "Turnaround", "qty", "Sides", "Stock"]}, {"category": "Posters", "data": ["size", "Turnaround", "qty", "Coating", "Stock"]}, {"category": "Invitations", "data": ["size", "Include Envelopes", "Turnaround", "qty", "Foil Color", "Coating", "Stock", "Lamination"]}, {"category": "Booklets", "data": ["size", "Binding", "Turnaround", "qty", "Cover", "Stock", "Dimensions"]}]';
// $data=json_decode($data);
//        foreach ($data as $dt){
////     dd($dt);
//     $sinalite=new CommercialOrderCategory();
//     $sinalite->name=$dt->category;
//     $sinalite->data=json_encode($dt->data);
//     $sinalite->save();
//
// }

        $product = '[

 {
     "id": 1,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 14pt (Profit Maximizer) ",
   "sku": " businesscard_14pt_profit_maximizer"
 },
 {
     "id": 2,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business Cards 14pt + AQ  ",
   "sku": " businesscard_14pt_aq"
 },
 {
     "id": 7,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business Cards 14pt + UV (High Gloss) ",
   "sku": " businesscard_14pt_uv_high_gloss"
 },
 {
     "id": 8,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 14pt + Matte Finish ",
   "sku": " businesscard_14pt_matte_satin_aq"
 },
 {
     "id": 9,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 18pt Matte / Silk Lamination ",
   "sku": " businesscard_16pt_matte_silk_lamination"
 },
 {
     "id": 10,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 18pt Gloss Lamination ",
   "sku": " businesscard_16pt_gloss_lamination"
 },
 {
     "id": 11,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 14pt Writable + AQ (C1S) ",
   "sku": " businesscard_14pt_writable _aq_c1s"
 },
 {
     "id": 12,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 14pt Writable + UV (C1S) ",
   "sku": " businesscard_14pt_writable_uv_c1s"
 },
 {
     "id": 13,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 13pt Enviro Uncoated ",
   "sku": " businesscard_13pt_enviro_uncoated"
 },
 {
     "id": 15,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 16pt + AQ ",
   "sku": " businesscard_16pt_aq"
 },
 {
     "id": 16,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 16pt + UV ",
   "sku": " businesscard_16pt_uv"
 },
 {
     "id": 17,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 16pt + Matte Finish ",
   "sku": " businesscard_16pt_matte_satin_aq"
 },
 {
     "id": 31,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business cards 13pt Linen Uncoated ",
   "sku": " businesscard_13pt_linen_uncoated"
 },
 {
     "id": 5557,
   "category": "Business Cards",
   "sina_cat": "Business Cards",
   "name": "Business Cards 18PT Writable (C1S) ",
   "sku": " businesscards18ptc1s"
 },
 {
     "id": 30,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Business cards 18pt Matte Lam + SPOT UV ",
   "sku": " businesscard_16pt_matte_lam_spot_uv"
 },
 {
     "id": 7324,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Metallic Foil Business Cards ",
   "sku": " foil-gold-silver"
 },
 {
     "id": 7326,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Durable Business Cards ",
   "sku": " durable-business-cards"
 },
 {
     "id": 7332,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Kraft Business Cards ",
   "sku": " kraft-business-cards"
 },
 {
     "id": 7334,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Pearl Business Cards ",
   "sku": " pearl-business-cards"
 },
 {
     "id": 7557,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Die Cut Business Cards  ",
   "sku": " die_cut_business_cards"
 },
 {
     "id": 7567,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Soft Touch Business Cards ",
   "sku": " soft_touch_business_cards"
 },
 {
     "id": 15022,
   "category": "Business Cards",
   "sina_cat": "Specialty Business Cards",
   "name": "Ultra Smooth Business Cards ",
   "sku": " ultra-smooth-business-cards"
 },
 {
     "id": 124,
   "category": "Business Cards",
   "sina_cat": "Folded Business Cards",
   "name": "Folded Business Card 14pt + UV (High Gloss) ",
   "sku": " foldedbusinesscards_14pt+uv(highgloss)"
 },
 {
     "id": 125,
   "category": "Business Cards",
   "sina_cat": "Folded Business Cards",
   "name": "Folded Business Cards 14PT + Matte Finish ",
   "sku": " foldedbusinesscards-14pt+matte/satin-aq"
 },
 {
     "id": 126,
   "category": "Business Cards",
   "sina_cat": "Folded Business Cards",
   "name": "Folded Business Cards 13PT Enviro Uncoated ",
   "sku": " foldedbusinesscards-13pt-enviro-uncoated"
 },
 {
     "id": 18,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 14PT + AQ ",
   "sku": " postcards14pt_aq"
 },
 {
     "id": 20,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 14PT + UV ",
   "sku": " postcards14pt_uv"
 },
 {
     "id": 23,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 14PT + Matte Finish ",
   "sku": " postcards_14pt_matteaq"
 },
 {
     "id": 24,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 18PT Matte / Silk Lamination ",
   "sku": " postcards_16pt_mattelam"
 },
 {
     "id": 25,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 18PT Gloss Lamination ",
   "sku": " postcards_16pt_glosslam"
 },
 {
     "id": 26,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 10PT + AQ ",
   "sku": " postcards_10pt_aq"
 },
 {
     "id": 27,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 14pt Writable + AQ (C1S) ",
   "sku": " postcards_14ptc1s_aq"
 },
 {
     "id": 28,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 14pt Writable + UV (C1S) ",
   "sku": " postcards_14ptc1s_uv"
 },
 {
     "id": 29,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 13pt Enviro Uncoated ",
   "sku": " postcards_13pt_enviro"
 },
 {
     "id": 32,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 16pt + AQ ",
   "sku": " postcards_16pt_aq"
 },
 {
     "id": 33,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 16pt + UV ",
   "sku": " postcards_16pt_uv"
 },
 {
     "id": 34,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 16pt + Matte Finish ",
   "sku": " postcards_16pt_matteaq"
 },
 {
     "id": 35,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 13pt Linen Uncoated ",
   "sku": " postcards_13pt_linen"
 },
 {
     "id": 163,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcard 18pt Matte Lam + SPOT UV ",
   "sku": " postcard_16PT_matte_lam_spot_uv"
 },
 {
     "id": 4904,
   "category": "Postcards",
   "sina_cat": "Postcards",
   "name": "Postcards 10PT + Matte Finish ",
   "sku": " postcards_10pt_matte_finish"
 },
 {
     "id": 7543,
   "category": "Postcards",
   "sina_cat": "Specialty Post Cards",
   "name": "Pearl Paper Postcards ",
   "sku": " pearl_paper_postcards"
 },
 {
     "id": 7544,
   "category": "Postcards",
   "sina_cat": "Specialty Post Cards",
   "name": "Kraft Paper Postcards ",
   "sku": " kraft_paper_postcards"
 },
 {
     "id": 7545,
   "category": "Postcards",
   "sina_cat": "Specialty Post Cards",
   "name": "Metallic Foil Postcards ",
   "sku": " metallic_foil_postcards"
 },
 {
     "id": 7546,
   "category": "Postcards",
   "sina_cat": "Specialty Post Cards",
   "name": "Durable Postcards ",
   "sku": " durable_postcards"
 },
 {
     "id": 37,
   "category": "Flyers",
   "sina_cat": "Flyers",
   "name": "Flyers 100lb Gloss Text ",
   "sku": " flyers_100lb_gloss"
 },
 {
     "id": 38,
   "category": "Flyers",
   "sina_cat": "Flyers",
   "name": "Flyers 100LB + UV (High Gloss) ",
   "sku": " flyers_100lb_uv"
 },
 {
     "id": 39,
   "category": "Flyers",
   "sina_cat": "Flyers",
   "name": "Flyers 100lb + Matte Finish ",
   "sku": " flyers_100lb_matteaq"
 },
 {
     "id": 40,
   "category": "Flyers",
   "sina_cat": "Flyers",
   "name": "Flyers 80LB Enviro Uncoated ",
   "sku": " flyers_80lb_enviro"
 },
 {
     "id": 41,
   "category": "Flyers",
   "sina_cat": "Flyers",
   "name": "Flyers 70LB Linen Uncoated ",
   "sku": " flyers_70lb_linen"
 },
 {
     "id": 48,
   "category": "Greeting Cards",
   "sina_cat": "Greeting Cards",
   "name": "Greeting Cards 14pt + AQ ",
   "sku": " greetingcards_14pt_aq"
 },
 {
     "id": 49,
   "category": "Greeting Cards",
   "sina_cat": "Greeting Cards",
   "name": "Greeting Cards 14pt + UV (High Gloss) ",
   "sku": " greetingcards_14pt_uv"
 },
 {
     "id": 50,
   "category": "Greeting Cards",
   "sina_cat": "Greeting Cards",
   "name": "Greeting Cards 14pt + Matte Finish ",
   "sku": " greetingcards_14pt_matteaq"
 },
 {
     "id": 51,
   "category": "Greeting Cards",
   "sina_cat": "Greeting Cards",
   "name": "Greeting Cards 14pt Writable + AQ (C1S) ",
   "sku": " greetingcards_14c1s_aq"
 },
 {
     "id": 52,
   "category": "Greeting Cards",
   "sina_cat": "Greeting Cards",
   "name": "Greeting Cards 14pt Writable + UV (C1S) ",
   "sku": " greetingcards_14ptc1s_uv"
 },
 {
     "id": 53,
   "category": "Greeting Cards",
   "sina_cat": "Greeting Cards",
   "name": "Greeting Cards 13pt Enviro Uncoated ",
   "sku": " greetingcards_13pt_enviro"
 },
 {
     "id": 7550,
   "category": "Greeting Cards",
   "sina_cat": "Specialty Greeting Cards",
   "name": "Metallic Foil Greeting Cards ",
   "sku": " metallic_foil_greeting_cards"
 },
 {
     "id": 7551,
   "category": "Greeting Cards",
   "sina_cat": "Specialty Greeting Cards",
   "name": "Spot UV Greeting Cards ",
   "sku": " spot_uv_greeting_cards"
 },
 {
     "id": 7552,
   "category": "Greeting Cards",
   "sina_cat": "Specialty Greeting Cards",
   "name": "Pearl Paper Greeting Cards ",
   "sku": " pearl_paper_greeting_cards"
 },
 {
     "id": 7553,
   "category": "Greeting Cards",
   "sina_cat": "Specialty Greeting Cards",
   "name": "Kraft Paper Greeting Cards ",
   "sku": " kraft_paper_greeting_cards"
 },
 {
     "id": 43,
   "category": "Brochures",
   "sina_cat": "Brochures",
   "name": "Brochures 100LB Gloss Text ",
   "sku": " brochures_100lb_gloss"
 },
 {
     "id": 44,
   "category": "Brochures",
   "sina_cat": "Brochures",
   "name": "Brochures 100lb + UV (High Gloss) ",
   "sku": " brochures_100lb_uv"
 },
 {
     "id": 45,
   "category": "Brochures",
   "sina_cat": "Brochures",
   "name": "Brochures 100lb + Matte Finish ",
   "sku": " brochures_100lb_matteaq"
 },
 {
     "id": 46,
   "category": "Brochures",
   "sina_cat": "Brochures",
   "name": "Brochures 80lb Enviro Uncoated ",
   "sku": " brochures_80lb_enviro"
 },
 {
     "id": 69,
   "category": "Door Hangers",
   "sina_cat": "Door Hangers",
   "name": "Door Hangers 14PT + AQ ",
   "sku": " doorhangers_14pt_aq"
 },
 {
     "id": 70,
   "category": "Door Hangers",
   "sina_cat": "Door Hangers",
   "name": "Door Hangers 14PT + UV (High Gloss) ",
   "sku": " doorhangers_14pt_uv"
 },
 {
     "id": 71,
   "category": "Door Hangers",
   "sina_cat": "Door Hangers",
   "name": "Door Hangers 14PT + Matte Finish ",
   "sku": " doorhangers_14pt_matteaq"
 },
 {
     "id": 72,
   "category": "Door Hangers",
   "sina_cat": "Door Hangers",
   "name": "Door Hangers 13PT Enviro Uncoated ",
   "sku": " doorhangers_13pt_enviro"
 },
 {
     "id": 77,
   "category": "Clings & others",
   "sina_cat": "Clings",
   "name": "Clings Transparent ",
   "sku": " clings_transparent"
 },
 {
     "id": 78,
   "category": "Clings & others",
   "sina_cat": "Clings",
   "name": "Clings Opaque ",
   "sku": " clings_opaque"
 },
 {
     "id": 206,
   "category": "Clings & others",
   "sina_cat": "Window Graphics",
   "name": "Window Perforated Vinyl ",
   "sku": " window_perforated_vinyl"
 },
 {
     "id": 4139,
   "category": "Clings & others",
   "sina_cat": "Adhesive Vinyl",
   "name": "Glossy Adhesive Vinyl ",
   "sku": " glossy_adhesive_vinyl"
 },
 {
     "id": 7555,
   "category": "Clings & others",
   "sina_cat": "Wall Decals",
   "name": "Removable Wall Decals 7 Mil ",
   "sku": " removable-wall_decals_7_mil"
 },
 {
     "id": 14676,
   "category": "Clings & others",
   "sina_cat": "Floor Graphics",
   "name": "Floor Graphics ",
   "sku": " floor-graphics"
 },
 {
     "id": 14987,
   "category": "Table Covers",
   "sina_cat": "Table Covers",
   "name": "Table Covers (6 ft Table) ",
   "sku": " table-covers-6-ft-table"
 },
 {
     "id": 14988,
   "category": "Table Covers",
   "sina_cat": "Table Covers",
   "name": "Table Covers (8 ft Table) ",
   "sku": " table-covers-8-ft-table"
 },
 {
     "id": 65,
   "category": "Posters",
   "sina_cat": "Posters",
   "name": "Posters 100LB Gloss Text ",
   "sku": " posters_100lb"
 },
 {
     "id": 66,
   "category": "Posters",
   "sina_cat": "Posters",
   "name": "Posters 100LB + Matte Finish ",
   "sku": " posters_100lb_matteaq"
 },
 {
     "id": 67,
   "category": "Posters",
   "sina_cat": "Posters",
   "name": "Posters 100LB + UV (High Gloss) ",
   "sku": " posters_100lb_uv"
 },
 {
     "id": 68,
   "category": "Posters",
   "sina_cat": "Posters",
   "name": "Posters 80LB Enviro Uncoated ",
   "sku": " posters_80lb_enviro"
 },
 {
     "id": 15005,
   "category": "Invitations",
   "sina_cat": "Invitations",
   "name": "Invitations 14pt + Matte Finish ",
   "sku": " invitations-14pt-matte-finish"
 },
 {
     "id": 15006,
   "category": "Invitations",
   "sina_cat": "Invitations",
   "name": "Invitations 14pt Writable + AQ (C1S) ",
   "sku": " invitations-14pt-writable-aq-C1S"
 },
 {
     "id": 15007,
   "category": "Invitations",
   "sina_cat": "Invitations",
   "name": "Invitations 14pt + AQ ",
   "sku": " invitations-14pt-aq"
 },
 {
     "id": 15008,
   "category": "Invitations",
   "sina_cat": "Invitations",
   "name": "Invitations 14pt + UV (High Gloss) ",
   "sku": " invitations-14pt-uv-high-gloss"
 },
 {
     "id": 15010,
   "category": "Invitations",
   "sina_cat": "Invitations",
   "name": "Pearl Paperl Invitations ",
   "sku": " pearl-paper-invitations"
 },
 {
     "id": 15011,
   "category": "Invitations",
   "sina_cat": "Invitations",
   "name": "Metallic Foil Invitations ",
   "sku": " metallic-foil-invitations"
 },
 {
     "id": 54,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 80lb Gloss Text (8.5 x 5.5) ",
   "sku": " booklets_80lb_85x55"
 },
 {
     "id": 55,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 80lb Gloss Text (8.5 x 11) ",
   "sku": " booklets_80lb_85x11"
 },
 {
     "id": 56,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 100lb Gloss Text (8.5 x 5.5) ",
   "sku": " booklets_100lb_85x55"
 },
 {
     "id": 57,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 100lb Gloss Text (8.5 x 11) ",
   "sku": " booklets_100lb_85x11"
 },
 {
     "id": 14678,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 60lb Offset Text (8.5 x 11) ",
   "sku": " booklets_offset_60lb_85x11"
 },
 {
     "id": 14679,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 60lb Offset Text (8.5 x 5.5) ",
   "sku": " booklets_offset_60lb_85x55"
 },
 {
     "id": 14979,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 80lb Silk Text (8.5 x 5.5) ",
   "sku": " booklets_80lb_silk_text_85x55"
 },
 {
     "id": 14980,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 80lb Silk Text (8.5 x 11) ",
   "sku": " booklets_80lb_silk_text_85x11"
 },
 {
     "id": 14982,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 100lb Silk Text (8.5 x 5.5) ",
   "sku": " booklets_100lb_silk_text_85x55"
 },
 {
     "id": 14983,
   "category": "Booklets",
   "sina_cat": "Booklets",
   "name": "Booklets 100lb Silk Text (8.5 x 11) ",
   "sku": " booklets_100lb_silk_text_85x11"
 }

]';
        $product = json_decode($product);
//   dd($product);
        foreach ($product as $dt) {
//     dd($dt);
            $sinalite = new CommercialOrderProduct();
            $sinalite->sinalite_id = $dt->id;
            $sinalite->category = $dt->category;
            $sinalite->sina_cat = $dt->sina_cat;
            $sinalite->name = $dt->name;
            $sinalite->sku = $dt->sku;
            $sinalite->save();

        }

    }


    //
}
