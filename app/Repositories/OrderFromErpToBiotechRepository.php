<?php

namespace App\Repositories;

use App\Combination;
use App\CommercialOrderToken;
use App\Machine;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\UsCustomerOrder;
use App\Models\UsOrderMaterial;
use App\QueryAttributeOption;
use http\Client\Request;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use function Sodium\crypto_box;

class OrderFromErpToBiotechRepository
{
    public $commerical_endpoint;
    private $commerical_client_id;
    private $commerical_client_secret;

    public function __construct()
    {
//        $this->commerical_endpoint = 'https://liveapi.sinalite.com';  //production
        $this->commerical_endpoint = 'https://api.sinaliteuppy.com';   //test
        $this->commerical_client_id = config('sensitive.biotech.client_id');
        $this->commerical_client_secret = config('sensitive.biotech.client_secret');
    }


    public function sendOrderToBiotech($combination, $request_all = [])
    {
//        dd($combination,$request_all);
        $query_attributes_main = [];

        foreach ($combination->order_detail as $single_order) {
            $remarks = @$request_all['remarks'];
            $order_options = ['glass', 'cut'];
            $query_attributes = [];
            $issues = [];
            foreach ($order_options as $option) {
                $firsts = $single_order[$option];

                $all = array();
                $items = explode(" + ", $firsts);
                foreach ($items as $item) {
                    $checkitem = explode(' | ', $item);
                    $item = $checkitem[0];
                    $all[] = $item;

//                    dd($checkitem);

                    $opt = QueryAttributeOption::where('title', $item)->first();

                    if ($opt) {
                        if (!$opt->biotech_id == null) {
                            $query_attributes[$item] = $opt->biotech_id;
                        } else {
                            array_push($issues, "$item is not sync with biotech.");
                        }
                    }
                    if ($opt) {
                        if (!$opt->biotech_id == null) {
                            $query_attributes[$item] = $opt->biotech_id;
                            $query_attributes_main[$item] = $opt->biotech_id;
                        } else {
                            array_push($issues, "$item is not sync with biotech.");
                        }
                    }
                }
            }
            $combination->attribute = $query_attributes_main;
//            dd($query_attributes_main,$single_order,$all);
            $single_order->biotech_attr_options = $query_attributes;
//          dd($single_order);
            $board_id = @$single_order->order_takingDetail[0]->board_id;
            $board = UsOrderMaterial::select('id', 'biotech_board_id', 'biotech_pattern_id', 'product_name', 'gram','biotech_gramage')->where('id', $board_id)->first();
            /*dd($board);*/
            $biotech_board = @$board->biotech_board_id;
            $biotech_pattern = @$board->biotech_pattern_id;
//            $print247_gram = @$board->gram;
            $print247_gram = @$board->biotech_gramage;
            $artwork_file = @$combination->qc_view->file;
            if ($biotech_board == null || empty($biotech_board)) {
                array_push($issues, 'Material board is not sync with biotech.');

            }
            if ($biotech_pattern == null || empty($biotech_pattern)) {
                array_push($issues, 'Material pattern is not sync with biotech.');
            }
            if ($print247_gram == null || empty($print247_gram)) {
                array_push($issues, 'Gramage is Null or empty.');

            }
            if ($artwork_file == null || empty($artwork_file)) {
                array_push($issues, 'Artwork is empty or null.');
            }
            $customer_id = $combination->customer_id;

            $customer = Customer::find($customer_id);

            $single_order->sub_customer_id = $customer->biotech_id;
            $single_order->biotech_board_id = $biotech_board;
            $single_order->pattern_board_id = $biotech_pattern;
            $single_order->gram = $print247_gram;
            $single_order->artwork = $artwork_file;
            $single_order->issues = $issues;

//dd($single_order);
        }
        foreach ($combination->combination_detail as $single_combination) {
            $machine = Machine::find($single_combination->machine_id);
            $single_combination->biotech_machine_id = $machine->biotech_id;
        }

//        dd($combination->toArray());

        $response = Http::post('https://erp.biotecherp.work/api/create/query/jobcard', [
            'order' => $combination->toArray()
        ]);
//        dd($response->json());

        if (isset($response->json()['jobcard_id'])) {
            $jobcard_id = $response->json()['jobcard_id'];
            $combination = Combination::find($combination->id);
            $combination->biotech_jobcard_id = $jobcard_id;
            $combination->save();
            return true;
        } else {
            return false;
        }


    }


    public
    function postCommercialOrder($order)

    {


//        $client_credentials = self::_commercialOrderToken();
        $token = CommercialOrderToken::query()->first('token');
        if (!isset($token->token)) {
            return ['data' => false, 'message' => 'No AUth Token Found'];
        }

//        $client_credentials = 'eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCIsImtpZCI6Ik5BSjZ6WUMwWmN2ZjBDOVFMR0htLSJ9.eyJpc3MiOiJodHRwczovL3NpbmFsaXRlLnVzLmF1dGgwLmNvbS8iLCJzdWIiOiJjM1lVMlAxRnoyOFZXMkU0Wm56ZFFRWng4clRZUFBXT0BjbGllbnRzIiwiYXVkIjoiaHR0cHM6Ly9hcGljb25uZWN0LnNpbmFsaXRlLmNvbSIsImlhdCI6MTcxMDk0NTM5MiwiZXhwIjoxNzExNTUwMTkyLCJndHkiOiJjbGllbnQtY3JlZGVudGlhbHMiLCJhenAiOiJjM1lVMlAxRnoyOFZXMkU0Wm56ZFFRWng4clRZUFBXTyJ9.ZxYCSNQapxpaG4Z032VpIYVIeKOBe9WNyRE0qt7gmEYEVwvFIMmNNE3iyN2zI9uCXeNCvkZmYImaFf6o-TdIozy5D6Y2tEbR0IOey9_ZuxUDAHSU--p6wJEi3ZpI6i8gPRsW_5m0EtlIKuR3JK2ViPs_1qwvSwzQctO6GUjHsZIFOnR0OsxXLQxFfFAlWiXw1nB-tWR208UuGCRY42sXk5jP53q2Q_Ae0Alna1ffk8qYKJPrxrDMKEADIELHQgJ1OUGEsvMD8rskJ9D0bw0-AIC-vfSHbxp90ezNemgczMSeqNZbatdvkioY9JGs6yOK7XjEgVi09nEn67f_ma_eXg';
        $client_credentials = $token->token;

        $post_fields = self::_orderPostField($order);
//dd($post_fields);
//        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => "Bearer $client_credentials",
            ])->post("$this->commerical_endpoint/order/new", $post_fields);


            dd($response);
            return ['data' => true, 'message' => $response->json()];
//        } catch (\Exception $e) {
//            dd($e->getMessage(),"catch");
//            return ['data' => false, 'message' => $e->getMessage()];
//
//        }


    }


    public
    function _orderPostField($order)
    {


        $estimate_detail = $order->inv_detail;
        $order_data = json_decode($estimate_detail->json);
        $product_data = json_decode($order_data->product_data);
        $skuQty = json_decode($order_data->sku_qty);

        $qtyOptions = $product_data->qty;
        $qtyOptions = get_object_vars($qtyOptions);

        $selectedQty = (int)$estimate_detail->unit_quantity;
        $selectedQtyKey = 0;
        foreach ($qtyOptions as $qtyOptionKey => $qtyVal) {
            if ((int)$qtyVal == $selectedQty) {
                $selectedQtyKey = $qtyOptionKey;
                break;
            }
        }
        $selectedTierIndex = 0;

        foreach ($skuQty as $skuQtyKey => $skuQtyVal) {
            if ($skuQtyVal == $selectedQtyKey) {
                $selectedTierIndex = $skuQtyKey;
                break;
            }
        }

        if ($selectedQtyKey == 0 || $selectedQtyKey == null) {
            return response()->json(['data' => false, 'message' => 'Quantiny is 0 or Null'], 400);
        }


        $finishes_options = $order->inv_detail->finishes;
        $finishes = [];
        foreach ($finishes_options as $key => $opt) {
            $finishes[$key] = $opt['id'];
        }
        $finishes['qty'] = $selectedQtyKey;


        $shipping_options = json_decode($order_data->shipment_options);
        $shipping_cost = json_decode($order_data->shipment_cost);

        $selected_tire_shipment_options = get_object_vars($shipping_options[$selectedTierIndex]);
        $selected_tire_shipment_cost = $shipping_cost[$selectedTierIndex];
        $method = trim(explode('-', $selected_tire_shipment_options[$selected_tire_shipment_cost])[0]);
//        dd($method,$selected_tire_shipment_options,$selected_tire_shipment_cost);

//        dd($finishes,$order->inv_detail->finishes,json_decode($order->inv_detail->json),json_decode(json_decode($order->inv_detail->json)->product_data));
//        dd($order->qc_view);

        $ship_to = null;
        $customer = null;

        if (isset($order_data->shipping_id)) {
            $ship_to = CustomerShipTo::with('customer')->find($order_data->shipping_id);
            $customer = $ship_to->customer;

        } else {
            return response()->json(['data' => false, 'message' => 'Customer Shipping info is missing']);
        }

        $product_id = $order_data->board_id;

        $shipFName = $ship_to->name == null ? $customer->name : $ship_to->name;
        $shipLName = "";
        $shipEmail = @$ship_to->email == null ? $customer->email : $ship_to->email;
        $shipAddr = @$ship_to->address;
        $shipAddr2 = "";
        $shipCity = @$ship_to->city;
        $shipState = @$ship_to->state;
        $shipZip = @$ship_to->zipcode;
        $shipCountry = @$ship_to->country == null ? 'US' : @$ship_to->country;
        $shipPhone = @$ship_to->phone_no;
        $shipMethod = $method;


        $source_files = [];
        $pdf = @$order->qc_view;

        if (@$pdf->file) {
            $source_files[] = ['type' => 'front', 'url' => $pdf->file];
        } else {
            return response()->json(['data' => false, 'message' => 'Artwork File is missing']);
        }
        $notes = 'Order Ref# ' . @$order->id . ' ' . @$pdf->style . ' ' . @$pdf->stock;

        $data = '{
                      "items": [
                        {
                          "productId": ' . $product_id . ',
                          "options": ' . json_encode($finishes) . ',
                          "files":' . json_encode($source_files) . '
                        }
                      ],
                      "shippingInfo": {
                        "ShipFName": "' . $shipFName . '",
                        "ShipLName": "' . $shipLName . '",
                        "ShipEmail": "' . $shipEmail . '",
                        "ShipAddr": "' . $shipAddr . '",
                        "ShipAddr2": "' . $shipAddr2 . '",
                        "ShipCity": "' . $shipCity . '",
                        "ShipState": "' . $shipState . '",
                        "ShipZip": "' . $shipZip . '",
                        "ShipCountry": "' . $shipCountry . '",
                        "ShipPhone": "' . $shipPhone . '",
                        "ShipMethod": "' . $shipMethod . '"
                      },
                      "billingInfo": {
                        "BillFName": "Print247.us",
                        "BillLName": "",
                        "BillEmail": "sean.archer@print247us.com",
                        "BillAddr": "12744 SAN FERNANDO RD BLDG 2 SYLMAR, CA 91342",
                        "BillAddr2": "",
                        "BillCity": "SYLMAR",
                        "BillState": "CA",
                        "BillZip": "91342",
                        "BillCountry": "US",
                        "BillPhone": "+1 (424) 478-6786"
                      },
                      "notes": "' . $notes . '"
                    }
                    ';
        $payload = json_decode($data, true);


        return $payload;
    }


    public
    function _commercialOrderToken()
    {


        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => "$this->commerical_endpoint/auth/token",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode([
                'client_id' => config('sensitive.biotech.client_id'),
                'client_secret' => config('sensitive.biotech.client_secret'),
                'audience' => 'https://apiconnect.sinalite.com',
                'grant_type' => 'client_credentials',
            ]),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        print_r(json_decode($response)->access_token);
        dd('sdf');
        if (isset(json_decode($response)->access_token)) {
            return json_decode($response)->access_token;
        } else {
            return false;
        }


    }


    public
    function workingSendToBiotech($order, $request_all = [])
    {


        $remarks = @$request_all['remarks'];
        $order_options = ['glass', 'cut'];
        $query_attributes = [];
        $issues = [];
        foreach ($order_options as $option) {
            $firsts = $order[$option];


            $items = explode(" + ", $firsts);
            foreach ($items as $item) {

                $opt = QueryAttributeOption::where('title', $item)->first();

                if ($opt) {
                    if (!$opt->biotech_id == null) {
                        $query_attributes[$item] = $opt->biotech_id;
                    } else {
                        array_push($issues, "$item is not sync with biotech.");

                    }

                }


            }


        }
//        dd($query_attributes, $order_options);

        $board_id = @$order->detail->board_id;
        $board = UsOrderMaterial::select('id', 'biotech_board_id', 'biotech_pattern_id', 'product_name', 'gram')->where('id', $board_id)->first();

        $biotech_board = @$board->biotech_board_id;
        $biotech_pattern = @$board->biotech_pattern_id;
//        $print247_gram = @$board->gram;
        $print247_gram = @$board->biotech_gramage;
        $artwork_file = @$order->qc_view->file;
        if ($biotech_board == null || empty($biotech_board)) {
            array_push($issues, 'Material board is not sync with biotech.');

        }
        if ($biotech_pattern == null || empty($biotech_pattern)) {
            array_push($issues, 'Material pattern is not sync with biotech.');
        }
        if ($print247_gram == null || empty($print247_gram)) {
            array_push($issues, 'Gramage is Null or empty.');

        }
        if ($artwork_file == null || empty($artwork_file)) {
            array_push($issues, 'Artwork is empty or null.');
        }

        $order->biotech_attr_options = $query_attributes;
        $order->biotech_board_id = $biotech_board;
        $order->biotech_pattern_id = $biotech_pattern;
        $order->print247_gramage = $print247_gram;
        $order->print247_artwork = $artwork_file;
        $order->issues = $issues;
        $order->remarks = $remarks;


        $response = Http::post('https://biotecherp.work/api/create/query/jobcard', [
            'order' => $order->toArray()
        ]);
//        dd($response->json());

        if (isset($response->json()['query_id'])) {
            $q_id = $response->json()['query_id'];
            $order = UsCustomerOrder::find($order->id);
            $order->biotech_query_id = $q_id;
            $order->save();
        }


        return $response->json();

    }

}
