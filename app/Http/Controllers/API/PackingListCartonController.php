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

class PackingListCartonController extends Controller
{
    use ShipmentTracking;

    public function index(Request $request)
    {
        $packingList = DB::table('us_order_packing_lists')
            ->select(
                'id', 'ref_no', 'date',
                DB::raw('(SELECT COUNT(packing_lists_cartons.id) FROM packing_lists_cartons WHERE packing_lists_cartons.packing_list_id = us_order_packing_lists.id) as received_cartons'),
                DB::raw('(SELECT SUM(us_order_packing_list_details.no_of_ctn) FROM us_order_packing_list_details WHERE us_order_packing_list_details.us_packing_list_id = us_order_packing_lists.id) as total_cartons')
            )
            ->where('inv_status', 1)
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>', '2023-12-19')
            ->whereRaw('
                CAST((SELECT COUNT(packing_lists_cartons.id) FROM packing_lists_cartons WHERE packing_lists_cartons.packing_list_id = us_order_packing_lists.id) AS UNSIGNED) <
                CAST((SELECT SUM(us_order_packing_list_details.no_of_ctn) FROM us_order_packing_list_details WHERE us_order_packing_list_details.us_packing_list_id = us_order_packing_lists.id) AS UNSIGNED)
                AND
                CAST((SELECT SUM(us_order_packing_list_details.no_of_ctn) FROM us_order_packing_list_details WHERE us_order_packing_list_details.us_packing_list_id = us_order_packing_lists.id) AS UNSIGNED) > 0
            ')
            ->get();
        return response($packingList);

    }

    public function show($id)
    {
        $packingList = DB::table('us_order_packing_lists')
            ->select(
                'us_order_packing_lists.*',
                DB::raw('(SELECT SUM(us_order_packing_list_details.no_of_ctn) FROM us_order_packing_list_details WHERE us_order_packing_list_details.us_packing_list_id = us_order_packing_lists.id) as total_cartons')
            )
            ->where('inv_status', 1)
            ->whereNull('us_order_packing_lists.deleted_at')
            ->where('us_order_packing_lists.id', $id)
            ->first();
        $cartons = DB::table('packing_lists_cartons')
            ->select('packing_lists_cartons.*')
            ->where('packing_list_id', $id)
            ->get();
        return response(['packing_list' => $packingList, 'cartons' => $cartons]);
    }

    public function create(Request $request)
    {
        $packing_list = UsOrderPackingList::find($request->packing_list_id);
        if ($packing_list) {
            $detail = UsOrderPackingListDetail::where('id', $request->detail_id)->where('us_packing_list_id', $request->packing_list_id)->first();
            if ($detail) {
                $numOfCartons = $detail->no_of_ctn;
                if ($request->carton_no <= $numOfCartons) {
                    $commodities = json_decode($detail->commodity);
                    $qty = json_decode($detail->qty);
                    $items = [];
                    foreach ($commodities as $key => $commodity) {
                        $items[$key] = ['name' => $commodity, 'qty' => $qty[$key]];
                    }
                    $data = [
                        'items' => $items
                    ];
                    return response(['status' => 'success', 'message' => 'Carton details fetched successfully', 'data' => $data]);
                }
                return response(['status' => 'error', 'message' => 'Carton Number not found', 'data' => null]);
            }
            return response(['status' => 'error', 'message' => 'Combination List not found', 'data' => null]);
        }
        return response(['status' => 'error', 'message' => 'Packing List not found', 'data' => null]);
    }

    public function store(Request $request)
    {
        if ($request->filled('tracking_id') && function_exists('normalizeTrackingNumber')) {
            $request->merge(['tracking_id' => normalizeTrackingNumber($request->input('tracking_id'))]);
        }

        $validator = Validator::make($request->all(), [
            'packing_list_id' => 'required|integer',
            'detail_id' => 'required|integer',
            'carton' => 'required|integer',
            'tracking_id' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (function_exists('isUpsTrackingNumber') && isUpsTrackingNumber($value)) {
                        return;
                    }
                    if (!in_array(strlen((string) $value), [10, 18, 21], true)) {
                        $fail('Invalid tracking number. UPS 1Z numbers (e.g. 1Z03K39B0420801495) are accepted.');
                    }
                },
            ],
        ]);
        if ($validator->fails()) {
            return response(['status' => 'error', 'message' => $validator->errors()->first()]);
        }
        $data = $request->except('_token');
        $logs = ['tracking_id' => $data['tracking_id'], 'ip' => $request->ip(), 'time' => time()];
        $checkData = $request->except('_token', 'tracking_id');
        $record = PackingListsCarton::where('tracking_id', $data['tracking_id'])->first();
        if ($record) {
            return response(['status' => 'error', 'message' => 'Tracking No Already Exist']);
        }
        $record = PackingListsCarton::where($checkData)->first();
        if ($record) {
//            if($record->tracking_id !== $data['tracking_id']){
//                $logs = (object)array_merge(['status'=>'update'],$logs);
//                $oldLogs = json_decode($record->logs);
//                $oldLogs[] = $logs;
//                $record->logs = json_encode($oldLogs);
//                $record->tracking_id = $data['tracking_id'];
//                $record->save();
//                return response(['status'=>'success','message'=>'Transaction ID updated successfully']);
//            }else{
//                return response(['status'=>'info','message'=>'Transaction ID remain same']);
            return response(['status' => 'info', 'message' => 'Carton Already Exist`']);
//            }
        } else {
            $packing_list = UsOrderPackingList::withCount("cartons")->withSum("packingDetail", "no_of_ctn")->find($request->packing_list_id);
            if ($packing_list) {
                if ($packing_list->cartons_count < (int)$packing_list->packing_detail_sum_no_of_ctn) {
                    $detail = UsOrderPackingListDetail::where('id', $request->detail_id)->where('us_packing_list_id', $request->packing_list_id)->first();
                    if ($detail) {
                        $numOfCartons = $detail->no_of_ctn;
                        if ($request->carton_no <= $numOfCartons) {
                            $logs = json_encode([array_merge(['status' => 'create'], $logs)]);
                            $create = array_merge(['logs' => $logs], $data);
                            PackingListsCarton::create($create);
//                            $this->sendForTracking($data['tracking_id']);
                            return response(['status' => 'success', 'message' => 'Transaction ID created successfully']);
                        }
                        return response(['status' => 'error', 'message' => 'Carton Number not found']);
                    }
                    return response(['status' => 'error', 'message' => 'Combination List not found']);
                }
                return response(['status' => 'error', 'message' => 'Cartons Scanned Limit Completed']);
            }
            return response(['status' => 'error', 'message' => 'Packing List not found']);
        }
    }

    public function storeForGatePass(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'packing_list_id' => 'required|integer',
            'detail_id' => 'required|integer',
            'carton' => 'required|integer',
        ]);
        if ($validator->fails()) {
            return response(['status' => 'error', 'message' => $validator->errors()->first()]);
        }
        $packing_list = UsOrderPackingList::find($request->packing_list_id);
        if ($packing_list) {
            $detail = UsOrderPackingListDetail::where('id', $request->detail_id)->where('us_packing_list_id', $request->packing_list_id)->first();
            if ($detail) {
                $carton = "{$request->packing_list_id}-{$request->detail_id}-{$request->carton}";
                $previousCartons = [];
                if($packing_list->cartons_scanned){
                    $scannedCartons = json_decode($packing_list->cartons_scanned);
                    if($scannedCartons && is_array($scannedCartons)) {
                        $previousCartons = $scannedCartons;
                    }
                }

                if(in_array($carton,$previousCartons)){
                    return response(['status' => 'error', 'message' => 'Carton Already Scanned']);
                }
                $packing_list->cartons_scanned = json_encode(array_merge($previousCartons,[$carton]));
                $packing_list->save();
                return response(['status' => 'success', 'message' => 'Carton Scanned Successfully']);
            }
            return response(['status' => 'error', 'message' => 'Combination List not found']);
        }
        return response(['status' => 'error', 'message' => 'Packing List not found']);

    }

    public function update_status(Request $request)
    {
        $data = $request->all();
        if ($data && is_array($data) && array_key_exists('tracking_number', $data)) {
            $data['tracking_id'] = $data['tracking_number'];
            unset($data['tracking_number']);
            unset($data['updated_at']);
            if ($data["status"] === "Delivered") {
                $carton = DB::table("packing_lists_cartons")
                    ->join('us_order_packing_lists', 'packing_lists_cartons.packing_list_id', '=', 'us_order_packing_lists.id')
                    ->where('packing_lists_cartons.tracking_id', $data['tracking_id'])
                    ->first(['us_order_packing_lists.order_id']);
                if ($carton) {
                    $orderIDs = json_decode($carton->order_id);
                    if ($orderIDs) {
                        UsCustomerOrder::whereIn("id", $orderIDs)->get()->each(function($order){
                            $order->is_delivered = 1;
                            $order->save(); // Events fire → audit chal jayega
                        });
                    }
                }
            }
            PackingListsCarton::where('tracking_id', $data['tracking_id'])->update($data);
        }
    }

}
