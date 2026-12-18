<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Support\Str;
use App\AdminSetting;
use App\DhlFuelSubcharge;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\QueryShipmentCost;
use App\Traits\order;
use App\UpsShipmentService;
use Illuminate\Support\Facades\Http;
use App\QueryDetailFinishing;
use App\SkuName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Validator;
use App\Services\MylorBagPricing;
class CustomQuoteController extends Controller
{
    use order;
  protected  $MylorBagPricing;
  public function __construct(MylorBagPricing $MylorBagPricing)
  {
      $this->MylorBagPricing=$MylorBagPricing;
  }

    public function store(Request $request, $id = 10077, $serial = null)
    {
        $validator = Validator::make($request->all(), [
            'imageid' => ['required', 'integer'],
            'customer_id' => ['required', 'integer'],
//            'sale_representative_id' => ['required', 'integer'],
            'dimensionall' => ['required', 'array'],
            'no_of_sku' => ['required', 'integer', 'min:1'],
            'qty' => ['required', 'numeric', 'min:1'],
            'board_id' => ['required', 'integer'],
            'all_finishing' => ['required', 'array'],
            'all_finishing.*' => ['required', 'string'],
            'micro' => ['required', 'numeric'],
            'mil' => ['required', 'numeric'],
            'ship' => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        $requestType = 2;
        if ($requestType == 2) {
            if (!in_array(@$request->micro, thicknessMicrons())) {
                return response()->json([
                    'message' => 'Invalid micron value',
                    'alert-type' => 'error'
                ], 400);
            }
        }
//        try {
            $request = json_decode(json_encode($request->all()));

            $no_of_sku = $request->no_of_sku;
            $totalQty = $request->qty;

            $skuname = [];
            for ($i = 1; $i <= $no_of_sku; $i++) {
                $skuname[] = 'sku_' . $i;
            }
            $perSkuQty = intval($totalQty / $no_of_sku);
            $remainder = $totalQty % $no_of_sku;

            $skuqty = array_fill(0, $no_of_sku, $perSkuQty);
            for ($i = 0; $i < $remainder; $i++) {
                $skuqty[$i]++;
            }
            $order_taking = UsCustomerOrderLastest::find($id) ?? new UsCustomerOrderLastest();
            $cadIdsForQuery = [];
            $allIds = [16129];
            if (!empty($request->delete)) {
                $order_detail_deleted_ids = explode(',', $request->delete);
                foreach ($order_detail_deleted_ids as $del) {
                    $searchKey = array_search($del, $allIds);
                    unset($allIds[$searchKey]);
                }
                $allIds = array_values($allIds);
                if (@$order_detail_deleted_ids) {
                    $isDimensionChange = $isReverseQuery = true;
                }
                if (@$order_detail_deleted_ids) {
                    $order_taking->zoho_sync = 3;
                }
                UsCustomerOrderLatestDetails::whereIn('id', @$order_detail_deleted_ids)->delete();
            }

            $order_taking->customer_id = $request->customer_id;
            $order_taking->save();
            $requestType = 2;
            $order_taking_details = UsCustomerOrderLatestDetails::find(16129);

            $oldNoOfColors = $order_taking_details->no_of_color;
            if (dieLineAccessForQuery() && $requestType <= 4 && $order_taking->id > 4000) {
                $createNewCad = true;
                if ($createNewCad) {

                    $productsWithoutDielineId = UsCustomerOrderImg::where('status', 1)->where('type', 2)->where("dieline_id", null)->pluck("id")->toArray();
                    if (in_array(@$request->imageid, $productsWithoutDielineId)) {
                        return redirect()->back()->with(['message' => "Please Select for this Product", 'alert-type' => 'error']);
                    }
                    $dimensions = json_encode($request->dimensionall);
                    $parentId = getCadParentId($order_taking->id);

                    $pdf = new \App\Pdf();
                    $pdf->product_type = $requestType == 1 ? 2 : ($requestType == 2 ? 1 : $requestType);
                    $pdf->product = @$request->imageid;
                    $pdf->customer_id = $order_taking->customer_id;
                    $pdf->user_id = $order_taking->sale_representative_id;
                    $pdf->dimension = $dimensions;
                    $pdf->dieline_type = 1;
                    $pdf->p_id = $parentId;
                    $pdf->send_to_dieline = 3;
                    $pdf->name = $order_taking_details->job_name;
                    $pdf->serial = generateUniqueSerialForPdf();
                    $pdf->is_auto = 1;
                    $pdf->area_auto = 1;
                    $pdf->save();
                    if ($requestType == 1) {
                        $order_taking_details->process_auto = 1;
                        $order_taking_details->area_required = 1;
                    }
                    $order_taking_details->pdf_id = $pdf->id;
                    $order_taking_details->dimension = $dimensions;
                }
                $cadIdsForQuery[] = $pdf->id;
            } else {
                $order_taking_details->dimension = json_encode(@$request->dimensionall);
                $oldDimensions = @$request->dimensionall;
            }

            if ($order_taking_details->board_id != @$request->board_id) {
                $materialChanged = true;
            }
            $order_taking_details->board_id = @$request->board_id;
            $order_taking_details->image = @$request->imageid;
            $order_taking_details->color = @$request->color;
            $order_taking_details->sku_name = $skuname;
            $order_taking_details->sku_qty1 = $skuqty;
            $order_taking_details->sku_qty2 = $skuqty;
            $order_taking_details->sku_qty3 = $skuqty;
            $order_taking_details->no_of_qty = $request->no_of_sku;
            $order_taking_details->ups_service = $request->ship;
            $order_taking_details->thickness_micro = @$request->micro;
            $order_taking_details->thickness_mil = @$request->mil;

        $allFinishing = @$request->all_finishing ?? [];
        $responseFinish = saveFinishingValueForMylorBag($order_taking_details, $allFinishing, $requestType);
        $responseFinisharray = json_decode($responseFinish->getContent(), true);
        if ($responseFinisharray['alert-type'] == "error") {
            return response()->json([
                'status' => false,
                'message' => $responseFinisharray['message'],
            ], 500); // 404 Not Found
        }
        $order_taking_details->save();

        $count = 1;
        $skuIds = [];
        foreach ($skuname as $key11 => $single_name) {
            $skuName = SkuName::where("name", $single_name)->where("query_detail_id", $order_taking_details->id)->first() ?? new SkuName();
            $skuName->query_detail_id = $order_taking_details->id;
            $skuName->name = $single_name;
            $skuName->tier1 = $skuqty[$key11];
            $skuName->tier2 = $skuqty[$key11];
            $skuName->tier3 = $skuqty[$key11];
            $skuName->ComponentName = $order_taking_details->order_no . "_" . $count;
            $skuName->save();
            $count++;
            $skuIds[] = $skuName->id;
        }
        SkuName::whereNotIn('id', $skuIds)->where("query_detail_id", $order_taking_details->id)->delete();

        $order_taking->save();
        $order_taking->cads()->sync($cadIdsForQuery);


        $response = $this->newdevelopment($order_taking->id, 1);
        $responsePricingArray= json_decode($response->getContent(), true);
        if (@$responsePricingArray['status'] == true) {
            return response()->json([
                'total_product_cost' => number_format($responsePricingArray["data"]["product_cost"][0] ?? $responsePricingArray["data"]["unit_price"][0], 3, '.', ''),
                'unit_cost' => number_format($responsePricingArray["data"]["unit_price"][0], 3, '.', ''),
            ]);

        }else{
            return response()->json([
                'status' => false,
                'message' => 'Error Getting in Pricing',
            ],404); // 404 Not Found

        }
    }

    public function newdevelopment($id, $custommylorbag = null)
    {
      return  $this->MylorBagPricing->priceCalculateMylor($id,$custommylorbag);
    }

    public function shipratecalculate($air, $occean, $weight)
    {

        $totalAir = $totalOccean = 0;
        if ($air) {
            $w = ($weight / 100) * $air;
            if ($r = QueryShipmentCost::where('query_shipment_id', 9)->where('from', '<=', $w)->where('to', '>=', $w)->first()) {
                $rate = $r->pak_total;
                $w = $r->unit == "lb" ? $w * 2.20462 : $w;
                if (@$w > 70) {
                    $rate *= $w;
                    $rate = $rate * 2;
                }
                //                $rate = ($w >= 70) ? $rate * 2 * $w : $rate * $w;
                $fuelRate = optional(DhlFuelSubcharge::where('from', '<=', now())->where('to', '>=', now())->first() ?? DhlFuelSubcharge::latest()->first())->rate ?? 0;
                $totalAir = $rate + (($rate / 100) * $fuelRate);
            }
        }
        if ($occean) {
            $w = ($weight / 100) * $occean;
            if ($r = QueryShipmentCost::where('query_shipment_id', 2)->where('from', '<=', $w)->where('to', '>=', $w)->first()) {
                $totalOccean = $r->pak_total * $w;
            }
        }
        $array = [];
        $sum = $totalOccean + $totalAir;

        $array['occean'] = round($totalOccean, 2);
        $array['air'] = round($totalAir, 2);
        $array['total'] = round($sum, 2);


        return json_encode($array);
        //        return response()->json([
        //            'occean' => round($totalOccean, 2),
        //            'air' => round($totalAir, 2),
        //            'total' => round($totalAir + $totalOccean, 2),
        //        ]);
    }

    function getAllPremiumPercentage()
    {
        $data = [];
        $percentage = 90;
        $minimumPercentage = 40;

        // Get percentageadd from URL query parameter if it exists
        $percentageAdd = isset($_GET['percentageadd']) ? (int)$_GET['percentageadd'] : 0;
        $percentage += $percentageAdd;

        $value = 0;

        // First range: step of 75 until 3000
        while ($value < 3000) {
            $from = $value;
            $value += 75;
            $to = $value;
            $data[] = [
                'from' => $from,
                'to' => $to,
                'percentage' => max($percentage--, $minimumPercentage)
            ];
        }

        // Second range: step of 233 until 9990
        while ($value < 9990) {
            $from = $value;
            $value += 233;
            $to = $value;
            $data[] = [
                'from' => $from,
                'to' => $to,
                'percentage' => max($percentage--, $minimumPercentage)
            ];
        }

        // Final large range
        $data[] = [
            'from' => 9990,
            'to' => 10000000,
            'percentage' => max($percentage, $minimumPercentage)
        ];

        return $data;
    }

    function getPercentageOfPrice($amount)
    {
        $all = getAllPremiumPercentage();

        foreach ($all as $item) {
            if ($amount >= $item['from'] && $amount <= $item['to']) {
                return $item['percentage'];
            }
        }

        return null; // if no matching range found
    }

    public function proxy(Request $request)
    {
        $url = $request->query('url');

        if (!Str::startsWith($url, 'http://')) {
            abort(400, 'Invalid URL');
        }


        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0'
            ])->get($url);

            return response($response->body(), 200)
                ->header('Content-Type', 'image/png')
                ->header('Content-Length', strlen($response->body()))
                ->header('Cache-Control', 'public, max-age=86400');
        } catch (\Exception $e) {
            return response('Image not found', 404);
        }
    }

    public function createCustomQuery(Request $request)
    {

        try {
            $ordertaking = new UsCustomerOrderLastest();
            $orderId = UsCustomerOrderLastest::max('ref_order_id');
            $ordertaking->ref_order_id = $orderId + 1;

//            $ordertaking = UsCustomerOrderLastest::find(10408);
            $ordertaking->job_date = date('Y-m-d');
            $ordertaking->customer_id = $request->customer_id;
            $ordertaking->sale_representative_id = $request->sale_representative_id ?? auth()->id();
            $ordertaking->query_project_name = $request->query_project_name;
            $ordertaking->status_for_die = 2;
            $ordertaking->status_order = 4;
            $ordertaking->save();
            $cadIdsForQuery = [];
            $detailIds = [];
            foreach ($request->detail as $singledata) {
                $ordertakingdetail = new UsCustomerOrderLatestDetails();
//                $ordertakingdetail = UsCustomerOrderLatestDetails::find(16609);
                $ordertakingdetail->us_customer_order_id = $ordertaking->id;
                $ordertakingdetail->job_name = $singledata['job_name'];
                $ordertakingdetail->board_id = $singledata['board_id'];
                $ordertakingdetail->special_requirement = $singledata['special_requirement'];
                $ordertakingdetail->dimension = $singledata['dimension'];
                $ordertakingdetail->image = $singledata['image'];
                $ordertakingdetail->color = @$singledata['color'];
                $ordertakingdetail->unit = "mm";
                $ordertakingdetail->sku_name = $singledata['sku_name'];
                $ordertakingdetail->sku_qty1 = $singledata['sku_qty1'];
                $ordertakingdetail->sku_qty2 = $singledata['sku_qty2'];
                $ordertakingdetail->sku_qty3 = $singledata['sku_qty3'];
                $ordertakingdetail->no_of_qty = $singledata['no_of_qty'];
                $ordertakingdetail->type = 2;
                $ordertakingdetail->thickness_micro = $singledata['thickness_micro'];
                $ordertakingdetail->thickness_mil = $singledata['thickness_mil'];
                $ordertakingdetail->ups_service = $singledata['ups_service'];

                $ordertakingdetail->save();

                $dimensions = is_array($singledata['dimension'])
                    ? json_encode($singledata['dimension'])
                    : $singledata['dimension'];

                $productsWithoutDielineId = UsCustomerOrderImg::where('status', 1)
                    ->where('type', 2)
                    ->where('dieline_id', null)
                    ->pluck('id')
                    ->toArray();
                if (in_array(@$singledata['image'], $productsWithoutDielineId)) {
                    return response()->json([
                        'message' => 'Please Select dieline for this Product',
                        'alert-type' => 'error',
                    ], 400);
                }

                $parentId = getCadParentId($ordertaking->id);
                $pdf = new \App\Pdf();
                $pdf->product_type = 1;
                $pdf->product = $singledata['image'];
                $pdf->customer_id = $ordertaking->customer_id;
                $pdf->user_id = $ordertaking->sale_representative_id;
                $pdf->dimension = $dimensions;
                $pdf->dieline_type = 1;
                $pdf->p_id = $parentId;
                $pdf->send_to_dieline = 3;
                $pdf->name = $singledata['job_name'];
                $pdf->serial = generateUniqueSerialForPdf();
                $pdf->is_auto = 1;
                $pdf->area_auto = 1;
                $pdf->save();

                $ordertakingdetail->pdf_id = $pdf->id;
                $ordertakingdetail->dimension = $dimensions;
                $cadIdsForQuery[] = $pdf->id;

                $ordertakingdetail->area = $ordertakingdetail->area_calculate_check;
                $ordertakingdetail->save();


                $finishingValue = [];
                $allFinishing = @$singledata['all_finishing'] ?? [];

                foreach ($allFinishing as $singlefinish) {
                    $explode = explode(' | ', $singlefinish);
                    if (count($explode) == 2) {
                        // Valid format
                    } else {
                        $explode = explode(' |', $explode[0]);
                    }
                    $finishingValue[$explode[0]] = @$explode[1];
                }

                $type = 1;
                $finishingIds = FinishingOption::whereIn('name', array_keys($finishingValue))->where('file_type', $type)->pluck("id", "name")->toArray();
                $finishingGroupByAttributes = FinishingOption::whereIn('name', array_keys($finishingValue))->where('file_type', $type)->get()->groupBy("finishing_attribute")->toArray();
                $finishingGroupByAttributes = array_map(function ($item) {
                    return array_column($item, "name");
                }, $finishingGroupByAttributes);
                $attr_save_column_names = FinishingAttribute::whereIn("id", array_keys($finishingGroupByAttributes))->pluck("save_column_name", "id")->toArray();
                $new_finishes = [];

                foreach ($finishingGroupByAttributes as $attr_id => $finishes) {
                    if (@$new_finishes[$attr_save_column_names[$attr_id]]) {
                        $new_finishes[$attr_save_column_names[$attr_id]] = array_merge($new_finishes[$attr_save_column_names[$attr_id]], $finishes);
                    } else {
                        $new_finishes[$attr_save_column_names[$attr_id]] = $finishes;
                    }
                }

                if (@$new_finishes['hanghole']) {
                    if (containsYes($new_finishes['hanghole'])) {
                        $ordertakingdetail->hanghole = 1;
                        removeYes($new_finishes['hanghole']);
                        $ordertakingdetail->hole = $new_finishes['hanghole'][0];
                    } else {
                        $ordertakingdetail->hanghole = 0;
                    }
                } else {
                    $ordertakingdetail->hanghole = 0;
                }

                if (@$new_finishes['tear_notch']) {
                    if (containsYes(@$new_finishes['tear_notch'])) {
                        $ordertakingdetail->tear_notch = 1;
                    }
                } else {
                    $ordertakingdetail->tear_notch = 0;
                }

                $ordertakingdetail->first = json_encode(@$new_finishes['first']);
                $ordertakingdetail->pasting = json_encode(@$new_finishes['pasting']);
                $ordertakingdetail->glass = json_encode(@$new_finishes['glass']);
                $ordertakingdetail->extra_finishes = json_encode(@$new_finishes['extra_finishes']);
                $ordertakingdetail->zipper = @$new_finishes['zipper'][0];

                $ordertakingdetail->save();
                UpdateColors($ordertakingdetail, $finishingIds);

                $finishingIds = array_merge($finishingIds, onlyPricingFinishIds());
                QueryDetailFinishing::where("query_detail_id", $ordertakingdetail->id)->whereNotIn("finishing_id", $finishingIds)->delete();

                foreach ($finishingValue as $finishingName => $value) {
                    $finishing_id = @$finishingIds[$finishingName];
                    if ($finishing_id) {
                        if ($finishing_id != 97 && $finishing_id != 98 && $finishing_id != 101 && $finishing_id != 100) {
                            $finishing = QueryDetailFinishing::where("query_detail_id", $ordertakingdetail->id)->where("finishing_id", $finishing_id)->first() ?? new QueryDetailFinishing();
                            $finishing->finishing_id = $finishingIds[$finishingName];
                            $finishing->value = $value;
                            $finishing->query_detail_id = $ordertakingdetail->id;

                            $finishing->status = 1;

                            $finishing->save();
                        }
                    } else {
                        return response()->json([
                            'message' => "Finishing Name `$finishingName` with File Type `$type` not found",
                            'alert-type' => 'error'
                        ], 400);
                    }
                }

                $count = 1;
                $skuIds = [];
                $skuname = json_decode($singledata['sku_name']);
                $skuqty1 = json_decode($singledata['sku_qty1']);
                $skuqty2 = json_decode($singledata['sku_qty2']);
                $skuqty3 = json_decode($singledata['sku_qty3']);
                foreach ($skuname as $key11 => $single_name) {
                    $skuName = SkuName::where("name", $single_name)->where("query_detail_id", $ordertakingdetail->id)->first() ?? new SkuName();
                    $skuName->query_detail_id = $ordertakingdetail->id;
                    $skuName->name = $single_name;
                    $skuName->tier1 = $skuqty1[$key11];
                    $skuName->tier2 = $skuqty2[$key11];
                    $skuName->tier3 = $skuqty3[$key11];
                    $skuName->ComponentName = $ordertakingdetail->order_no . "_" . $count;
                    $skuName->save();
                    $count++;
                    $skuIds[] = $skuName->id;
                }
                SkuName::whereNotIn('id', $skuIds)->where("query_detail_id", $ordertakingdetail->id)->delete();
                $detailIds[] = $ordertakingdetail->id;
            }

            $ordertaking->cads()->sync($cadIdsForQuery);
            $ordertaking->save();

            $saleRepRoute = Route::getRoutes()->getByName('get_price_for_sale_rep_print247');
            $originalRouteResolver = $request->getRouteResolver();
            if ($saleRepRoute) {
                $request->setRouteResolver(static fn () => $saleRepRoute);
            }

            $response = $this->newdevelopment($ordertaking->id);

            $request->setRouteResolver($originalRouteResolver);
            $responsePricingArray = json_decode($response->getContent(), true);

            if (@$responsePricingArray['status'] !== true || empty($responsePricingArray['data'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'Error Getting in Pricing',
                ], 404);
            }

            $pricingData = $responsePricingArray['data'];
            $unitCostWithoutRef = $pricingData['product_cost'] ?? $pricingData['unit_price'] ?? [];
            $unitPrice = $pricingData['unit_price'] ?? [];
            $totalPrice = $pricingData['price'] ?? [];
            $skuQty1 = json_decode($ordertakingdetail->sku_qty1, true) ?: [];
            $skuQty2 = json_decode($ordertakingdetail->sku_qty2, true) ?: [];
            $skuQty3 = json_decode($ordertakingdetail->sku_qty3, true) ?: [];
            $qtyTiers = [array_sum($skuQty1), array_sum($skuQty2), array_sum($skuQty3)];

            for ($tier = 0; $tier < 3; $tier++) {
                $tierUnitCost = round((float) ($unitCostWithoutRef[$tier] ?? 0), 3);
                $tierUnitPrice = round((float) ($unitPrice[$tier] ?? 0), 3);
                $tierTotalPrice = (int) round((float) ($totalPrice[$tier] ?? 0));
                $tierTotalWithoutRef = isset($pricingData['product_cost'][$tier])
                    ? (int) round((float) $pricingData['product_cost'][$tier] * ($qtyTiers[$tier] ?: 0))
                    : $tierTotalPrice;
                $tierNum = $tier + 1;

                $ordertakingdetail->{'unit_cost' . $tierNum} = $tierUnitCost;
                $ordertakingdetail->{'actual_cost' . $tierNum} = $tierUnitCost;
                $ordertakingdetail->{'price' . $tierNum} = $tierTotalWithoutRef;
                $ordertakingdetail->{'final_unit_price' . $tierNum} = $tierUnitPrice;
                $ordertakingdetail->{'final_price' . $tierNum} = $tierTotalPrice;
            }

            $ordertakingdetail->syncOriginalAttribute('no_of_color');
            $ordertakingdetail->save();

            $ordertaking->version = ($ordertaking->version ?? 0) + 1;
            $ordertaking->quote_date = now();
            $ordertaking->quote_by = auth()->id() ?? $ordertaking->sale_representative_id;
            $ordertaking->save();

            foreach ($detailIds as $detailId) {
                createNewVersionForQuote($detailId);
            }

            return response()->json([
                'status' => true,
                'message' => 'save ref as ' . $ordertaking->order_ref,
            ], 200); // 404 Not Found

        } catch (\Exception $e) {
            dd($e);
            return response()->json([
                'status' => false,
                'message' => 'Something Went Wrong',
            ], 404); // 404 Not Found
        }
    }
    public function customer($salerepid)
    {
        if ($salerepid == "all") {
            $customers = Customer::select('id', 'company_name')->get();
        } else {
            $customers = Customer::select('id', 'company_name')->where('sale_representative', $salerepid)->get();
        }
        return json_encode($customers);
    }



    public function storeforCustomMylorBag(Request $request, $id = 10431, $serial = null)
    {

        $validator = Validator::make($request->all(), [
            'imageid' => ['required', 'integer'],
            'dimensionall' => ['required', 'array'],
            'no_of_sku' => ['required', 'integer', 'min:1'],
            'qty' => ['required', 'numeric', 'min:1'],
            'board_id' => ['required', 'integer'],
            'all_finishing' => ['required', 'array'],
            'all_finishing.*' => ['required', 'string'],
            'micro' => ['required', 'numeric'],
            'mil' => ['required', 'numeric'],
            'ship' => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        $requestType = 2;
        if ($requestType == 2) {
            if (!in_array(@$request->micro, thicknessMicrons())) {
                return response()->json([
                    'message' => 'Invalid micron value',
                    'alert-type' => 'error'
                ], 400);
            }
        }
            $request = json_decode(json_encode($request->all()));

            $no_of_sku = $request->no_of_sku;
            $totalQty = $request->qty;

            $skuname = [];
            for ($i = 1; $i <= $no_of_sku; $i++) {
                $skuname[] = 'sku_' . $i;
            }
            $perSkuQty = intval($totalQty / $no_of_sku);
            $remainder = $totalQty % $no_of_sku;

            $skuqty = array_fill(0, $no_of_sku, $perSkuQty);
            for ($i = 0; $i < $remainder; $i++) {
                $skuqty[$i]++;
            }
            $order_taking = UsCustomerOrderLastest::find($id) ?? new UsCustomerOrderLastest();

            $requestType = 2;
            $order_taking_details = UsCustomerOrderLatestDetails::find(16642);
            if ($requestType == 2) {
                $dimensions = json_encode($request->dimensionall);
                $pdf = \App\Pdf::find($order_taking_details->pdf_id);
                $pdf->product_type = $requestType == 1 ? 2 : ($requestType == 2 ? 1 : $requestType);
                $pdf->product = @$request->imageid;
                $pdf->dimension = $dimensions;
                $pdf->save();
                $order_taking_details->dimension = $dimensions;
                $cadIdsForQuery[] = $pdf->id;
            }

            $order_taking_details->board_id = @$request->board_id;
            $order_taking_details->image = @$request->imageid;
            $order_taking_details->color = @$request->color;
            $order_taking_details->sku_name = $skuname;
            $order_taking_details->sku_qty1 = json_encode($skuqty);
            $order_taking_details->sku_qty2 = json_encode( $skuqty);
            $order_taking_details->sku_qty3 =  json_encode($skuqty);
            $order_taking_details->no_of_qty = $request->no_of_sku;
            $order_taking_details->ups_service = $request->ship;
            $order_taking_details->thickness_micro = @$request->micro;
            $order_taking_details->thickness_mil = @$request->mil;
            $order_taking_details->save();

            $allFinishing = @$request->all_finishing ?? [];
            $responseFinish = saveFinishingValueForMylorBag($order_taking_details, $allFinishing, $requestType);
            $responseFinisharray = json_decode($responseFinish->getContent(), true);
            if ($responseFinisharray['alert-type'] == "error") {
                return response()->json([
                    'status' => false,
                    'message' => $responseFinisharray['message'],
                ], 500); // 404 Not Found
            }
            $order_taking_details->save();

            $count = 1;
            $skuIds = [];
            foreach ($skuname as $key11 => $single_name) {
                $skuName = SkuName::where("name", $single_name)->where("query_detail_id", $order_taking_details->id)->first() ?? new SkuName();
                $skuName->query_detail_id = $order_taking_details->id;
                $skuName->name = $single_name;
                $skuName->tier1 = $skuqty[$key11];
                $skuName->tier2 = $skuqty[$key11];
                $skuName->tier3 = $skuqty[$key11];
                $skuName->ComponentName = $order_taking_details->order_no . "_" . $count;
                $skuName->save();
                $count++;
                $skuIds[] = $skuName->id;
            }
            SkuName::whereNotIn('id', $skuIds)->where("query_detail_id", $order_taking_details->id)->delete();

            $order_taking->save();
            $order_taking->cads()->sync($cadIdsForQuery);


            $response = $this->newdevelopment($order_taking->id, 1);
        $responsePricingArray= json_decode($response->getContent(), true);
            if (@$responsePricingArray['status'] == true) {
                return response()->json([
                    'total_product_cost' => number_format($responsePricingArray["data"]["product_cost"][0] ?? $responsePricingArray["data"]["unit_price"][0], 3, '.', ''),
                    'unit_cost' => number_format($responsePricingArray["data"]["unit_price"][0], 3, '.', ''),
                ]);


            }else{
                return response()->json([
                    'status' => false,
                    'message' => 'Error Getting in Pricing',
                ],404); // 404 Not Found

            }

    }

    public function getCustomQuote(Request $request)
    {
        if($request->type == 'html') {
            return view('quote-pdf', compact('request'));
        }
        $pdf = Pdf::loadView('quote-pdf', compact('request'));
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream('print247-quote.pdf');

    }
}
