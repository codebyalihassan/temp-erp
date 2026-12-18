<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsOrderPackingList;
use App\Models\UsOrderPackingListDetail;
use App\PackingListsCarton;
use App\Traits\ChatMessage;
use App\Traits\ShipmentTracking;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\AiGroup;
use Illuminate\Support\Facades\Validator;

class VerysisController extends Controller
{
    use ShipmentTracking;

    public function getNFCOrders(Request $request)
    {

        $orders = UsCustomerOrder::with(['customer:id,company_name','detail:id,us_customer_order_id,job_name','countryname:id,name'])->where('cut', 'like', '%Nfc Embedded%')
        ->orWhere('image', 180)
        ->select('id','ref_order_id','customer_id','job_date','country','customer_qty')
        ->orderBy('id', 'desc')->get()->map(function ($order) {
            return [
                'id' => $order->id,
                'ref_no' => $order->order_ref,
                'customer_name' => @$order->customer->company_name,
                'job_name' => $order->detail->job_name,
                'qty' => array_sum(json_decode($order->customer_qty, true) ?? []),
                'country' => strtolower(@$order->countryname->name),
            ];
        });
        return response()->json($orders);
    }

    //get order detail api for nfc in which u will get order id in parameter like  /api/nfc-order-detail/{id}
    public function getNFCOrderDetail(Request $request, $id)
    {
        $order = UsCustomerOrder::with([
            "sku_name_all_with_select",
            "customer:id,company_name",
            "detail:id,us_customer_order_id,job_name",
            "countryname:id,name"
            ])
            ->select('id','ref_order_id','customer_id','job_date','country','customer_qty')
            ->where('id', $id)->first();

        $order_info = [
            "id" => $order->id,
            "ref_no" => $order->order_ref,
            "customer_name" => @$order->customer->company_name,
            "job_name" => $order->detail->job_name,
            'country' => strtolower(@$order->countryname->name),
            'skus' => $order->sku_name_all_with_select,
        ];
        $customer_qty = json_decode($order->customer_qty, true);

        $inwardSkus = $this->buildInwardSkus($customer_qty,$order->sku_name_all_with_select,$order->country);

        return response()->json(compact('inwardSkus', 'order_info'));
    }

    /**
     * Build inward SKU groups: each array item holds up to 10,000 qty.
     * SKUs are processed in ascending id order and packed sequentially into bins.
     */
    private function buildInwardSkus($customer_qty, $skus, $country): array
    {
        $capacity = 10000;
        $bins = [];
        $currentBin = ['ids' => [], 'filled' => 0];

        $componentNames = $skus->pluck('ComponentName','id')->toArray();


        foreach ($skus->sortBy('id')->values() as $key => $sku) {
            $skuId = (string) $sku->id;
            $qty = $customer_qty[$key];
            $left = max(0, (int) $qty);

            while ($left > 0) {
                $space = $capacity - $currentBin['filled'];

                if ($space === 0) {
                    $bins[] = $currentBin;
                    $currentBin = ['ids' => [], 'filled' => 0];
                    $space = $capacity;
                }

                $take = min($left, $space);

                if (!in_array($skuId, $currentBin['ids'], true)) {
                    $currentBin['ids'][] = $skuId;
                }

                $currentBin['filled'] += $take;
                $left -= $take;

                if ($currentBin['filled'] >= $capacity) {
                    $bins[] = $currentBin;
                    $currentBin = ['ids' => [], 'filled' => 0];
                }
            }
        }

        if ($currentBin['filled'] > 0) {
            $bins[] = $currentBin;
        }

        return array_map(function ($bin) use ($country,$componentNames) {
            $ids = $bin['ids'];
            sort($ids, SORT_NUMERIC);

            if($country == 3){
                $ids = array_map(function ($id) use ($componentNames) {
                    $c_name = $componentNames[$id];
                    return $c_name." - ". $id;
                }, $ids);
            }
            return implode(',', $ids);
        }, $bins);
    }

    public function updateNFCOrderInwardLinks(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if(!$order){
            return response()->json(['status'=>'error','message'=>'Order not found']);
        }
        $order->inward_links = json_encode($request->inward_links);
        $order->save();
        return response()->json(['status'=>'success','message'=>'Inward links updated successfully']);
    }

}
