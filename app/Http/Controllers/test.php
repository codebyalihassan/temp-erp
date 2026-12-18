<?php

namespace App\Http\Controllers;

use App\Models\GeneralExpenseDetail;
use Illuminate\Http\Request;

class test extends Controller
{
public  function index(){
//dd('as');
    $data=GeneralExpenseDetail::all();
    foreach ($data as $dt){
        if($dt->date==null){
            $data2=GeneralExpenseDetail::find($dt->id);
            $data2->date=date('Y-m-d',strtotime($dt->created_at));
$data2->save();
        }

    }
}
public function checking_ipp(Request $request){
        $curl = curl_init();

curl_setopt_array($curl, array(
  CURLOPT_URL => 'https://esp.fbr.gov.pk:8244/FBR/v1/api/Live/PostData',
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'POST',
  CURLOPT_POSTFIELDS =>'{
"InvoiceNumber":"2",
"POSID": "954981",
"USIN":"USIN0",
"DateTime":"2020-01-01 12: 00: 00",
"BuyerNTN":"",
"BuyerCNIC":"12345-1234567-8",
"BuyerName":"Buyer Name",
"BuyerPhoneNumber":"0000-000090000",
"TotalBillAmount": 0.0,
"TotalQuantity": 0.0,
"TotalSaleValue": 0.0,
"TotalTaxCharged": 0.0,
"Discount": 0.0,
"FurtherTax": 0.0,
"PaymentMode": 1,

"RefUSIN": null,
"InvoiceType": 1,
"Items": [
        {
"ItemCode":"IT_1011",
"ItemName":"Test Item",
"Quantity": 1.0,
"PCTCode":"11001010",
"TaxRate": 0.0,
"SaleValue": 0.0,
"TotalAmount": 0.0,
"TaxCharged": 0.0,
"Discount": 0.0,
"FurtherTax": 0.0,
"InvoiceType": 1,
"RefUSIN": null
        },
        {
"ItemCode":"IT_1012",
"ItemName":"Test Item",
"Quantity": 1.0,
"PCTCode":"11001010",
"TaxRate": 0.0,
"SaleValue": 0.0,
"TotalAmount": 0.0,
"TaxCharged": 0.0,
"Discount": 0.0,
"FurtherTax": 0.0,
"InvoiceType": 1,
"RefUSIN": null
        }
    ]
}',
  CURLOPT_HTTPHEADER => array(
    'Authorization: Bearer ' . config('sensitive.fbr.bearer_token'),
    'Content-Type: application/json'
  ),
));

$response = curl_exec($curl);

curl_close($curl);
echo $response;exit();
    }

    //
}
