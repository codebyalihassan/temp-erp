<?php

namespace App\Http\Controllers\API;

use App\ExhibitionDetail;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsCustomers\UsCustomerOrderLatest;
use App\Log;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\OrderPrint247;
use App\Models\QuoteVersion;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\State;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Exception;
use http\Env\Response;
use http\Message\Body;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;

class OrderController extends Controller
{
    use Whatsapp;

    public function order(Request $request)
    {
////return "oks";
//        $order=new OrderPrint247();
//        $order->type=$request->product;
//        $order->subtype=$request->product_style;
//        $order->email=$request->email;
//        $order->phone=$request->phone;
//        $order->barrier_material=$request->barrier_material;
//        $order->dimension=$request->dimension;
//        $order->print_material=$request->print_material;
//        $order->embellishment=$request->embellishment;
//        $order->artwork=$request->total_design;
//        $order->special=$request->special_requirement;
//        $order->total_qty=$request->total_qty;
//
////        print_r($data);
//        $order->json=json_encode(@$request->extra);
//        $order->save();
//$data=$order;


        $order = new OrderPrint247();
        $order->type = $request->product;
        $order->subtype = $request->product_style;

        try {
            // Validate email
            if (!filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Invalid email format');
            }
            $order->email = $request->email;

            // Validate phone number
            $phoneRegex = '/^\d{10,14}$/'; // Assuming a 10-digit phone number
            if (!preg_match($phoneRegex, $request->phone)) {
                throw new Exception('Invalid phone number format');
            }
            $order->phone = $request->phone;

            // Rest of the code for assigning values to other properties
            $order->barrier_material = $request->barrier_material;
            $order->dimension = $request->dimension;
            $order->print_material = $request->print_material;
            $order->embellishment = $request->embellishment;
            $order->artwork = $request->total_design;
            $order->special = $request->special_requirement;
            $order->total_qty = $request->total_qty;

            // Save the order
            $order->json = json_encode(@$request->extra);
            $order->save();
            $exhibition = new ExhibitionDetail();
            $exhibition->p_id = 37;

            $exhibition->phone_number = $request->phone;

            $exhibition->f_name = "Website";
            $exhibition->l_name = "Lead";
            $exhibition->name = "Website Lead";
            $exhibition->email = $request->email;
            $exhibition->save();


            $log = new Log();
            $log->user_id = 1;
            $log->value = "https://erp.print247.us/admin/order-print247/$order->id";
            $log->type = "Exhibition Visitor";
            $log->status = "Visitor Created";
            $log->ref_id = $exhibition->id;
            $log->save();
//            echo 'Order saved successfully';
            return $order;
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }


    }

    public function order2(Request $request)
    {
//return "oks";
//    dd($request->all());
        if ($request->email) {
            $order = new OrderPrint247();

            $order->email = $request->email;
            $order->phone = $request->phone;

            $order->save();

            $exhibition = new ExhibitionDetail();
            $exhibition->p_id = 37;
            $exhibition->phone_number = $request->phone;

            $exhibition->f_name = "Website";
            $exhibition->l_name = "Lead";
            $exhibition->name = "Website Lead";
            $exhibition->email = $request->email;
            $exhibition->save();
        } else {
            return 1;
        }


        $data = $order;


        return $order;
    }

    public function receiveQuoteFromPrint247(Request $request)
    {
        return '1';
    }

    public function usaStatesAmount(Request $request)
    {
        if(!empty($request->from) && !empty($request->to)){
            $from = date("Y-m-d",strtotime($request->from));
            $to = date("Y-m-d",strtotime($request->to));
            if($from > $to){
                $dateRange = [date("Y-m-d", strtotime("next year")),date("Y-m-d", strtotime("next year"))];
            }else{
                $dateRange = [$from,$to];
            }
        }else{
            $dateRange = [date("Y-01-01"),date("Y-m-d")];
        }
        $finalArr = [];
            $states = State::pluck("code", "name")->toArray();
            $statesFromCode = State::pluck("name", "code")->toArray();
            $allOrders = UsCustomerOrder::with("shipment_address","inv_detail")
                ->whereHas("shipment_address")
                ->whereHas("inv_detail")
                ->where("new_status", 3)
                ->whereBetween(DB::raw('DATE(created_at)'), $dateRange)
                ->get()->groupBy("shipment_address.state");

            $data_Arr = [];
//            dd($allOrders);

            foreach ($allOrders as $state => $orders) {
                $state = strlen($state) == 2 ? $state : (array_key_exists($state, $states) ? $states[$state] : null);
                if(!empty($state)){
                    $amount = $orders->sum("inv_detail.line_total");
                    $orders_count = $orders->count();
                    $customers_arr = $orders->pluck("customer_id")->unique()->toArray();
                    $invoices_arr = $orders->pluck("inv_detail.invoice_id")->unique()->toArray();
                    if(array_key_exists($state,$data_Arr)){
                        $amount += $data_Arr[$state]["amount"];
                        $orders_count += $data_Arr[$state]["orders"];
                        $customers_arr = array_unique(array_merge($customers_arr,$data_Arr[$state]["customers_arr"]));
                        $invoices_arr = array_unique(array_merge($invoices_arr,$data_Arr[$state]["invoices_arr"]));
                    }
                    $customers = count($customers_arr);
                    $invoices = count($invoices_arr);
                    $orders = $orders_count;
                    $data_Arr[$state] = compact("amount","orders","customers","invoices","customers_arr","invoices_arr");
                }
            }
            $sum = array_sum(array_column($data_Arr,"amount"));
            $average = $data_Arr ? $sum / count($data_Arr) : 0;

            $statesActiveDates = getStatesActiveDates();
            foreach (getLatLongOfUSAStates() as $state => $arr) {
                $state = strtoupper(trim($state));
                $amount = 0;
                if (array_key_exists($state, $data_Arr)) {
                    $amount = $data_Arr[$state]["amount"];
                }
                $weight = $average ? ($amount / $average) * 100 : 0;
                $arr["amount"] = $amount;
                $arr["weight"] = (int)$weight;
                $color = $weight > 90 ? "#69B34C" : ($weight > 80 ? "#ACB334" : ($weight > 65 ? "#FAB733" : ($weight > 50 ? "#FF8E15" : ($weight > 40 ? "#FF4E11" : "#FF0D0D"))));
                $arr["color"] = $color;
                $arr["name"] = array_key_exists($state, $statesFromCode) ? $statesFromCode[$state] : "";

                $arr["customers"] = array_key_exists($state, $data_Arr) ? $data_Arr[$state]["customers"] : 0;
                $arr["orders"] = array_key_exists($state, $data_Arr) ? $data_Arr[$state]["orders"] : 0;
                $arr["invoices"] = array_key_exists($state, $data_Arr) ? $data_Arr[$state]["invoices"] : 0;
                $arr["average_sale"] = $average;
                $arr["total_sale"] = $sum;
                $arr["percentage"] = $sum ? ($amount / $sum) * 100 : 0;
                $arr["is_active"] = array_key_exists($state, $statesActiveDates);
                $arr["active_date"] = array_key_exists($state, $statesActiveDates) ? $statesActiveDates[$state] : null;

                $finalArr[$state] = $arr;
            }


        return $finalArr;
    }

    public function getQueryData($id)
    {
        $data =  DB::table('us_customer_order_latests as o')
            ->leftJoin('customers as c', 'o.customer_id', '=', 'c.id')
            ->leftJoin('users as s', 'o.sale_representative_id', '=', 's.id')
            ->leftJoin('us_customer_order_latest_details as d', 'o.id', '=', 'd.us_customer_order_id')
            ->where('o.id', $id)
            ->select(
                'o.id',
                'o.ref_order_id',
                'o.customer_id',
                'o.sale_representative_id',
                'o.status_order',
                'o.job_date',
                'c.company_name as customer_name',
                's.name as sale_rep_name',
                's.email as email',
                DB::raw('GROUP_CONCAT(d.job_name SEPARATOR ", ") as job_names'),
            )
            ->groupBy(
                'o.id',
                'o.customer_id',
                'o.sale_representative_id',
                // All selected o.* columns must be grouped if strict mode is on
                'o.ref_order_id',
                'o.status_order',
                'o.job_date',
                'c.company_name',
                's.name',
                's.email'
            )
            ->first();
        if($data){
            $data->order_ref = sprintf('%04d', $data->ref_order_id) . date('-Y-m', strtotime($data->job_date));
            $arr = ["id"=>$id,"status"=>$data->status_order];
            // \Log::info("getQueryData");
            // \Log::info($arr);
            return $data;
        }
        return null;
    }
    public function queryFind($id)
    {
        $query = UsCustomerOrderLastest::with(['order_Detail'])->find($id);
        $finalarray = [];
        foreach ($query->order_Detail as $detail) {
            $material = $detail->material->product_name ?? null;
            $productName = $detail->usOrderdelImg->img_name ?? null;
            $productNameText = $productName ? "<b style='font-weight: 800'>Product:</b> $productName, <br>" : "";
            $materialText = $material ? "<b style='font-weight: 800'>Material:</b> $material, <br>" : "";

            $noOfSkuText = "<b style='font-weight: 800'>No of Sku:</b> " . $detail->no_of_qty . ", ";


            $dimensionsArray = json_decode($detail->dimension ?? '[]', true);
            $dimensionsText = $dimensionsArray ? "<b style='font-weight: 800'>Dimension:</b> " . implode(" x ", $dimensionsArray) . ", <br>" : " <br>";

            $first = json_decode($detail->first ?? '[]', true) ?: [];
            $pasting = json_decode($detail->pasting ?? '[]', true) ?: [];
            $glass = json_decode($detail->glass ?? '[]', true) ?: [];
            $bossing = json_decode($detail->bossing ?? '[]', true) ?: [];
            $barrier_material = json_decode($detail->barrier_material ?? '[]', true) ?: [];
            $extra_finishes = json_decode($detail->extra_finishes ?? '[]', true) ?: [];
            $cut = json_decode($detail->cut ?? '[]', true) ?: [];

            $zipper = $detail->zipper ? [$detail->zipper] : [];
            $tear_notch = $detail->tear_notch == 1 ? ["Tear Notch"] : [];
            $hang_hole = $detail->hanghole == 1 ? ["Hang Hole ($detail->hole)"] : [];


            $allFinishes = array_filter(array_merge(
                $first,
                $pasting,
                $bossing,
                $cut,
                $zipper,
                $barrier_material,
                $tear_notch,
                $glass,
                $extra_finishes,
                $hang_hole
            ));


            $finishesText = $allFinishes ? implode(" + ", $allFinishes) . ", " : "";

            $turnaroundText = $detail->time ? "Turnaround Time: $detail->time, " : "";
            $area= "<b style='font-weight: 800'>Area:</b> {$detail->area}, <br>";
            $shipment= "<b style='font-weight: 800'>Shipment:</b> {$detail->shipmentService->service}, <br>";

            $text = $productNameText . $materialText . $noOfSkuText.$area.$shipment . $dimensionsText .$finishesText;





            $quantity = [array_sum(json_decode($detail->sku_qty1)), array_sum(json_decode($detail->sku_qty2)), array_sum(json_decode($detail->sku_qty3))];
           $total_unit_cost = json_decode($detail->total_unit_price);
           $calculated_price = [$detail->actual_cost1, $detail->actual_cost2, $detail->actual_cost3];
           $suggested_price = [$detail->unit_cost1, $detail->unit_cost2, $detail->unit_cost3];
           $total_shipment_cost=json_decode($detail->total_shipment_cost);
           $total_product_cost = json_decode($detail->total_product_cost);
            $product_cost = [
                round(($total_product_cost[0] ?? 0) / ($quantity[0] ?? 1), 3),
                round(($total_product_cost[1] ?? 0) / ($quantity[1] ?? 1), 3),
                round(($total_product_cost[2] ?? 0) / ($quantity[2] ?? 1), 3)
            ];

            $shipment_cost = [
                round(($total_shipment_cost[0] ?? 0) / ($quantity[0] ?? 1), 3),
                round(($total_shipment_cost[1] ?? 0) / ($quantity[1] ?? 1), 3),
                round(($total_shipment_cost[2] ?? 0) / ($quantity[2] ?? 1), 3)
            ];

            $selected_tiers = $detail->selected_tier ? json_decode($detail->selected_tier) : [1,2,3];

            weight_calculate_single_detail($detail);
//             dd($detail);
            $finalarray[$detail->id] = [
                'description' => $text,
                'quantity' => getOnlySelectedTierData($quantity,$selected_tiers),
                'total_unit_cost' => getOnlySelectedTierData($total_unit_cost ?? $calculated_price,$selected_tiers),
                'calculated_price' => getOnlySelectedTierData($calculated_price,$selected_tiers),
                'suggested_price' => getOnlySelectedTierData($suggested_price,$selected_tiers),
                'shipment_weight' =>getOnlySelectedTierData($detail->wps,$selected_tiers),
                'shipment_cost' =>getOnlySelectedTierData($shipment_cost,$selected_tiers),
                'product_cost' => getOnlySelectedTierData($product_cost,$selected_tiers),
            ];
            // ddWithUserId(43,$finalarray[$detail->id]);
        }
        return json_encode([
            'status' => 'success',
            'data' => $finalarray,
            'query_ref' => $query->order_ref,
            'query_id' => $query->id,
        ]);
    }

    public function quoteVersion($id)
    {

        $data = QuoteVersion::find($id);
        if (!$data) {
            return [];
        }
        $detailId = $data->query_detail_id;
        $order_detail=UsCustomerOrderLatestDetails::find($detailId);
        $allRecords = QuoteVersion::where('query_detail_id', $detailId)
            ->get()
            ->toArray();
        $ids = array_column($allRecords, 'id');
//        dd($ids,$allRecords);
        $index = array_search($id, $ids);
        $data = $allRecords[$index];
        if($index == 0){
            $previous = $data;
        }else{
            $previous = $allRecords[$index-1];
        }
        if (!empty($data)) {
            $query_id = $data['us_customer_order_id'];

            $order = UsCustomerOrderLastest::find($query_id);
            $material = UsOrderMaterial::find($data['board_id']);

            $data['ref_no']         = $order->order_ref ?? '';
            $data['customer_name']  = $order->customer->company_name ?? '';
            $data['referral_charge']  = $order->referral_charge;
            $data['credit_charge']  = $order->credit_charge;
            $data['referral_id']  = $order->customer->referral_id ?? '';
            $data['material']       = $material->product_name ?? '';
            $data['rep_name']       = $order->sale_represent->name ?? '';

            $detailObj = (object) $data;
            $trait     = new \App\Traits\MyClass();

            $data['finishes_all']       = $trait->data_finishes($detailObj);
            $data['extra_finishes_all'] = $trait->data_extra_finishes($detailObj);
        }
        if (!empty($previous)) {
            $query_id = $previous['us_customer_order_id'];

            $order = UsCustomerOrderLastest::find($query_id);
            $material = UsOrderMaterial::find($previous['board_id']);

            $previous['ref_no']         = $order->order_ref ?? '';
            $previous['customer_name']  = $order->customer->company_name ?? '';
            $previous['referral_id']  = $order->customer->referral_id ?? '';
            $previous['material']       = $material->product_name ?? '';
            $previous['rep_name']       = $order->sale_represent->name ?? '';
            $previous['referral_charge']  = $order->referral_charge;
            // ddWithUserId(43,$order);
            $previous['credit_charge']  = $order->credit_charge;

            $detailObj = (object) $previous;
            $trait     = new \App\Traits\MyClass();

            $previous['finishes_all']       = $trait->data_finishes($detailObj);
            $previous['extra_finishes_all'] = $trait->data_extra_finishes($detailObj);
        }
        foreach ($data as $key => $value) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $data[$key] = $decoded;
            }
        }
        foreach ($previous as $key => $value) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $previous[$key] = $decoded;
            }
        }
//dd($data,$previous);




        return view('vendor.voyager.query-to-quotation.read-detail', compact('data','previous','order_detail'));


    }

    public function biAnnualInvoiceReport()
    {
        // Define bi-annual periods
        $periods = [
            'period_1' => ['2023-11-01', '2024-06-30'],
            'period_2' => ['2024-07-01', '2024-12-31'],
            'period_3' => ['2025-01-01', '2025-06-30'],
            'period_4' => ['2025-07-01', now()->format('Y-m-d')],
        ];

        $response = [];

        foreach ($periods as $key => $range) {

            // PAYMENT QUERY
            $paymentQuery = UsCustomerAccountPaymentStatusDetail::whereBetween('created_at', $range);

            // INVOICE QUERY
            $invoiceQuery = Invoice::whereBetween('created_at', $range);

            $response[$key] = [
                'start_date' => $range[0],
                'end_date' => $range[1],

                // Payments
                'payment_count'       => $paymentQuery->count(),
                'total_amount'        => $paymentQuery->sum('amount'),

                // Invoices
                'total_invoices'      => $invoiceQuery->count(),
                'sale_rep_count'      => $invoiceQuery->distinct('sale_rep')->count('sale_rep'),

                // Customers
                'customer_count'      => $invoiceQuery->distinct('customer_id')->count('customer_id'),
            ];

        }

        return response()->json([
            'status' => true,
            'message' => 'Bi-annual Payment report generated successfully.',
            'data' => $response,
        ]);
    }


}
