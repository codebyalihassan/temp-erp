<?php

namespace App\Http\Controllers;

use App\Account;
use App\Customer;
use App\Jobs\CreateCustomersInOdoo;
use App\Jobs\CreateProductsInOdoo;
use App\Jobs\CreateVendorInOdoo;
use App\Jobs\CreateOdooAccounts;
use App\LamiRawInventory;
use App\Scopes\ActiveCustomerScope;
use App\Scopes\ActiveVendorScope;
use App\Vendor;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class OdooController extends Controller
{
    private static $url = 'https://odoo.biztekapps.us/api';
    private static $token = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9';
//    private static $url = 'http://192.168.20.69:8000/api';

    public static function connection(){
        try {
            $odoo = Http::get(str_replace('/api','',self::$url));
            $body = $odoo->body();
            $response = json_decode($body, true);
            return $response['connection'];
        }catch (\Exception $e){
            return false;
        }

    }
    private static function store($url,$data){
    $client = new Client(['verify' => false ]);
    $options = [
        'headers' => [
            'Content-Type' => 'application/json',
            'Authorization' => self::$token,
        ],
        'json' => $data,
    ];
    $response = $client->post($url, $options);
//    dd($response,$response->getBody()->getContents());
    return $response->getBody()->getContents();
}

    private static function update($url,$data){
        $client = new Client();
        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => self::$token,
            ],
            'json' => $data,
        ];
        $response = $client->put($url, $options);
        return $response->getBody()->getContents();
    }

    public static function account_store_in_odoo($data, $multiple = ''){
        $url = self::$url.'/chart-of-account/create'.$multiple;
        $id = self::store($url,$data);
        return $id;
    }

    public static function update_account($id,$data){
        $url = self::$url.'/chart-of-account/'.$id.'/update';
        $id = self::update($url,$data);
        return $id;
    }

    public static function expense_create($data){
        $url = self::$url.'/expense-entry/create';
        $id = self::store($url,$data);
        return $id;
    }

    public static function create_res_partner($data){
        $url = self::$url.'/res-partner/create';
        return self::store($url,$data);
    }

    public static function update_res_partner($id,$data){
        $url = self::$url.'/res-partner/'.$id.'/update';
        $id = self::update($url,$data);
        return $id;
    }

    public static function create_invoice($data){
        $url = self::$url.'/account-move/create';
        $id = self::store($url,$data);
        return $id;
    }

    public static function create_products($data){
        $url = self::$url.'/products/create';
        $id = self::store($url,$data);
        return $id;
    }
    public static function storeInTable($table,$data): string
    {
        $url = self::$url . "/table/$table";
        $id = self::store($url, $data);
        return $id;
    }

}
