<?php

namespace App\Http\Controllers;

use App\Services\Odoo\OdooClient;
use Illuminate\Http\Request;
use App\Verify;
class OdooModuleController extends Controller
{
    public $odooClientService;
    public function __construct()
    {
        $this->odooClientService = new OdooClient();
    }
    public function index(Request $request){
        $result = $this->odooClientService->getAllModules();
        dd($result);

dd($request->all());

$search=$request->q;
$search=rawurlencode($search);
        $url='https://us-autocomplete-pro.api.smartystreets.com/lookup?auth-id=e04c3adc-3f50-e5f7-9791-12f3a17b93a7&auth-token=qIVvwqB9zeBtnvVGcHjc&search='.$search.'&license=us-autocomplete-pro-cloud';
        $url2='https://expressentry.melissadata.net/jsonp/ExpressFreeForm?callback=jQuery341033517142621756046_1687292956279&format=jsonp&id=T%3AKtgNN5RNxMXRP4zK-2BTLW**bIAE5sU3wzOful2_Yzc4hD**&FF='.$search.'&maxrecords=15&_=1687292956320';
////dd($search,$url);
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url2,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        return $response;

    }
    //
}
