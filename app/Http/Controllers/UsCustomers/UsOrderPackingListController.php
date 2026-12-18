<?php

namespace App\Http\Controllers\UsCustomers;

use App\BoxSize;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsShipmentTracking;
use App\PendingVerificationNfc;
use App\SkuPackingListDetail;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Http\Controllers\Controller;
use App\Models\PackingList;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerQuotation;
use App\Models\UsOrderPackingList;
use App\Models\UsOrderPackingListDetail;
use App\Models\UsPackingListDetail;
use App\Models\UsPackingList;
use App\OrderSkuName;
use App\UserUser;
use Carbon\Carbon;

//use Barryvdh\DomPDF\Facade as PDF;
use App\Models\WhatsappGroup;
use App\PackingListsCarton;
use App\Services\InventoryService;
use App\Traits\CustomerLedger;
use App\Traits\TwilioHelper;
use App\VendorPurchaseOrder;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use App\Traits\Whatsapp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UsOrderPackingListController extends Controller
{
    use Whatsapp;

    protected $custom_tabs;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (checkUserRoles('colorwing')) {
                $this->custom_tabs = [3 => 'usa', 'pending_tracking' => 'pending tracking'];
            } else {
                $this->custom_tabs = [1 => 'pak', 2 => 'china', 3 => 'usa', 'pending_tracking' => 'pending tracking'];
            }
            return $next($request);
        });
    }
    public function index(Request $request)
    {
        // Backfill runs after the HTML is sent so opening the board does not wait on it.
        app()->terminating(function () {
            $this->attach_shipping_id();
        });
        $tabs = $this->custom_tabs;
        $columns = ["date", "ref_no", "orders", "company", "ship_to", "status", "trackings", "cartons"];
        $companyKey = app()->bound('company_id') ? app('company_id') : '0';
        $cacheKey = 'packing-list-customers:' . $request->getHost() . ':' . $companyKey . ':' . Cache::get('filters-data:version', 1);
        $customers = Cache::remember($cacheKey, 3600, function () {
            return Customer::select(DB::raw("CONCAT(company_name, ' - ', name) as full_name"), 'id')
                ->pluck('full_name', 'id')->toArray();
        });
        return view('vendor.voyager.us-order-packing-lists.browse-new', compact('columns', 'tabs', 'customers'));
    }
    public function attach_shipping_id()
    {
        $since = Carbon::now()->subDays(10);
        $missingShipTo = UsOrderPackingList::whereNull('ship_to')
            ->where('created_at', '>=', $since)
            ->get(['id', 'order_id', 'ship_to', 'change_shipment']);
        $missingCountry = UsOrderPackingList::whereNull('country_type')
            ->where('created_at', '>=', $since)
            ->get(['id', 'order_id', 'country_type']);

        $decoded = [];
        $orderIds = [];
        foreach ($missingShipTo->concat($missingCountry) as $dt) {
            $order = json_decode($dt->order_id, true);
            $decoded[$dt->id] = is_array($order) ? array_values($order) : [];
            foreach ($decoded[$dt->id] as $orderId) {
                if ($orderId !== null && $orderId !== '') {
                    $orderIds[] = (int) $orderId;
                }
            }
        }

        $orderIds = array_values(array_unique($orderIds));
        $orders = $orderIds === []
            ? collect()
            : UsCustomerOrder::whereIn('id', $orderIds)
                ->get(['id', 'shipping_id', 'change_shipment', 'type', 'country'])
                ->keyBy('id');

        foreach ($missingShipTo as $dt) {
            $check = collect($decoded[$dt->id] ?? [])
                ->map(fn ($id) => $orders->get((int) $id))
                ->filter()
                ->values();
            $shippingId = $check->isNotEmpty() ? $check[0]->shipping_id : 0;
            $sameShipping = $shippingId && $check->where('shipping_id', $shippingId)->count() === $check->count();
            $allChanged = $check->isNotEmpty()
                && $check->where('change_shipment', 1)->count() === $check->count();

            if ($allChanged && $sameShipping) {
                if ((int) $dt->change_shipment !== 1 || (string) $dt->ship_to !== (string) $shippingId) {
                    $dt->change_shipment = 1;
                    $dt->ship_to = $shippingId;
                    $dt->saveQuietly();
                }
            } elseif ((int) $dt->change_shipment !== 0) {
                $dt->change_shipment = 0;
                $dt->ship_to = null;
                $dt->saveQuietly();
            }
        }

        foreach ($missingCountry as $dt) {
            $ids = $decoded[$dt->id] ?? [];
            $us = $ids === [] ? null : $orders->get((int) $ids[0]);
            $countryType = null;
            if ($us && (int) $us->type === 2) {
                $countryType = 1;
            } elseif ($us && (int) $us->type === 1) {
                $countryType = 2;
            } elseif ($us && (int) $us->type === 5) {
                if ((int) $us->country === 1) {
                    $countryType = 1;
                } elseif ((int) $us->country === 2) {
                    $countryType = 2;
                } elseif ((int) $us->country === 3) {
                    $countryType = 3;
                }
            }
            if ($countryType !== null) {
                $dt->country_type = $countryType;
                $dt->saveQuietly();
            }
        }
    }
    public function create()
    {
        $box_size = BoxSize::get();
        $customerIds = UsCustomerOrder::where("job_date",">",Carbon::now()->subMonths(10)->startOfDay())->where("new_status",3)->pluck("customer_id")->unique()->toArray();
        $customers = Customer::whereIn("id",$customerIds)->withoutGlobalScope('is_dispute')->pluck("company_name", "id")->toArray();
        $list_id = UsOrderPackingList::withTrashed()->max('ref_no');
        return view('vendor.voyager.us-order-packing-lists.create', compact('customers', 'list_id', 'box_size'));
    }
    public function store(Request $request)
    {
        $cartonCount = count($request->input('wt_per_ctn', []));
        $rules = [
            'customer_id' => 'required',
            'order_id' => 'required|array|min:1',
            'order_id.*' => 'required|integer',
            'date' => 'required|date',
            'wt_per_ctn' => 'required|array|min:1',
            'wt_per_ctn.*' => 'nullable|numeric|min:0',
            'no_of_ctn' => 'required|array|size:' . $cartonCount,
            'no_of_ctn.*' => 'required|integer|min:1',
            'dimsL' => 'required|array|size:' . $cartonCount,
            'dimsL.*' => 'required|numeric|min:0',
            'dimsW' => 'required|array|size:' . $cartonCount,
            'dimsW.*' => 'required|numeric|min:0',
            'dimsH' => 'required|array|size:' . $cartonCount,
            'dimsH.*' => 'required|numeric|min:0',
            'box_type_id' => 'required|array|size:' . $cartonCount,
            'box_type_id.*' => 'required',
            'is_manual_carton' => 'nullable|array|size:' . $cartonCount,
            'is_manual_carton.*' => 'nullable|boolean',
        ];

        // Commodity and quantity fields are numbered per carton.
        for ($key = 0; $key < $cartonCount; $key++) {
            $number = $key + 1;
            $isManual = (bool) $request->input("is_manual_carton.$key", false);
            $commodityCount = count($request->input("commodity{$number}", []));

            $rules["commodity{$number}"] = 'required|array|min:1';
            $rules["commodity{$number}.*"] = $isManual
                ? 'required|string|max:500'
                : 'required|string';
            $rules["qty{$number}"] = 'required|array|size:' . $commodityCount;
            $rules["qty{$number}.*"] = 'required|numeric|min:0';
            $rules["id_commodity{$number}"] = 'required|array|size:' . $commodityCount;
            $rules["id_commodity{$number}.*"] = $isManual
                ? 'nullable'
                : 'required|integer';
        }

        $validated = $request->validate($rules);

        $nfcOrderIds = UsCustomerOrder::whereIn("id", $validated['order_id'])->where(function ($q) {
            $q->where("cut", "like", "%Nfc Embedded%")->orWhere("image", 180);
        })->pluck("ref_order_id", "id")->toArray();

        $packing_list = DB::transaction(function () use ($request, $validated, $nfcOrderIds, $cartonCount) {
            $packingList = new UsOrderPackingList();
            $packingList->customer_id = $validated['customer_id'];
            $packingList->order_id = json_encode($validated['order_id']);
            $packingList->ref_no = ((int) UsOrderPackingList::withTrashed()->max('ref_no')) + 1;
            $packingList->date = date('Y-m-d', strtotime($validated['date']));
            $packingList->ship_via = $request->ship_via;
            $packingList->waybill_no = $request->waybill_no;
            $packingList->special_requirement = $request->special_requirement;
            $packingList->save();
            $this->syncPackingListOrders($packingList, $validated['order_id']);

            for ($key = 0; $key < $cartonCount; $key++) {
                $number = $key + 1;
                $isManual = (bool) $request->input("is_manual_carton.$key", false);
                $commodities = array_values($validated["commodity{$number}"]);
                $quantities = array_values($validated["qty{$number}"]);
                $commodityIds = array_values($validated["id_commodity{$number}"]);

                $packingListDetail = new UsOrderPackingListDetail();
                $packingListDetail->us_packing_list_id = $packingList->id;
                $packingListDetail->commodity = json_encode($commodities);
                $packingListDetail->qty = json_encode($quantities);
                $packingListDetail->wt_per_ctn = $validated['wt_per_ctn'][$key] ?? null;
                $packingListDetail->dimsL = $validated['dimsL'][$key];
                $packingListDetail->dimsW = $validated['dimsW'][$key];
                $packingListDetail->dimsH = $validated['dimsH'][$key];
                $packingListDetail->box_type_id = $validated['box_type_id'][$key];
                $packingListDetail->no_of_ctn = $validated['no_of_ctn'][$key];
                $packingListDetail->save();

                // Manual descriptions have no SKU relation; their text and
                // quantity are already stored on the packing-list detail.
                if ($isManual) {
                    continue;
                }

                foreach ($commodityIds as $commodityKey => $commodityId) {
                    $skuPackingListDetail = new SkuPackingListDetail();
                    $skuPackingListDetail->detail_id = $packingListDetail->id;
                    $skuPackingListDetail->sku_id = $commodityId;
                    $skuPackingListDetail->no_of_ctn = $packingListDetail->no_of_ctn;
                    $skuPackingListDetail->qty = $quantities[$commodityKey];
                    $skuPackingListDetail->save();
                }
            }

            foreach ($nfcOrderIds as $nfcOrderId => $ref) {
                $record = new PendingVerificationNfc();
                $record->order_id = $nfcOrderId;
                $record->save();
            }

            foreach ($validated['order_id'] as $orderId) {
                $order = UsCustomerOrder::find($orderId);
                $order->final_status = 1;
                $order->save();
            }

            // Cartons exist now, so the saved hook can set ship status
            // from the packed quantity. The order link was already written.
            $packingList->save();

            return $packingList;
        });

        if ($nfcOrderIds) {
            $refs = implode(" -- ", $nfcOrderIds);

            $message = "NFC Order # $refs\nPacking List Created, Please Verify";
            $channelId = "P5692462000001915029";
            zohoCliqSendTextMessageInChannel($channelId, $message);
        }

        // $orders = UsCustomerOrder::whereIn('id', json_decode($packing_list->order_id))->get();
        // $inventoryService = app(InventoryService::class);
        // $userId = auth()->id();
        // foreach ($orders as $order) {
        //     $inventoryService->consumeStockForMoldOrder($order, $userId);
        // }

        return redirect('admin/us-order-packing-lists/' . $packing_list->id)->with(['message' => 'Added Successfully', 'alert-type' => 'success']);
    }

    public function show($id)
    {
        // if (@$_REQUEST['new'] == 1) {
        return $this->showNew($id);
        // }
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);


        $total_ctn = 0;
        $total_weight = 0;
        $productall = [];
        $summary = [];
        $orders = UsCustomerOrder::whereIn('id', json_decode($packing_list->order_id))->get();

        foreach ($orders as $order_key => $order) {
            foreach ($packing_list->packingDetail as $pkey => $dt) {
                $commoditys = json_decode($dt->commodity);

                $qtys = json_decode($dt->qty);
                $dt->qtytotal = array_sum($qtys);
                if ($order_key == 0) {
                    $total_ctn = $total_ctn + $dt->no_of_ctn;
                }

                foreach ($commoditys as $key1 => $single) {

                    $orignal_sku = $single;
                    $extname = str_replace('-', ' ', $single);
                    $allidorderform = json_decode($packing_list->order_id);
                    $check = OrderSkuName::wherein('order_id', $allidorderform)->where('name', $extname)->first();
                    if ($check && @$_REQUEST['dev'] == 1) {
                        $newname = "P247-" . $check->order_form->ref_order_id . "-" . $check->id;
                    } else {
                        $newname = $single;
                    }
                    //                        dd($newname);
                    $newproduct[$key1] = $newname . " || " . $qtys[$key1];


                    if (@$productall[$newname]) {
                        $productall[$newname] = $productall[$newname] + ($qtys[$key1] * $dt->no_of_ctn);
                    } else {
                        $productall[$newname] = $qtys[$key1] * $dt->no_of_ctn;
                    }
                    //dd($commoditys,$single,array_search($orignal_sku, $commoditys),json_decode($order->sku_name));

                    $sku_space_removed = str_replace(array(' ', '-'), '', $orignal_sku);
                    $skuAllSpaceRemoved = array_map(function ($value) {
                        return str_replace(array(' ', '-'), '', $value);
                    }, json_decode($order->sku_name));


                    if (@$summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname]) {

                        if (in_array($sku_space_removed, $skuAllSpaceRemoved)) {

                            $summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname] = @$summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname] + ($qtys[$key1] * $dt->no_of_ctn);
                        }
                    } else {
                        //dump($sku_space_removed,$skuAllSpaceRemoved,$orignal_sku,json_decode($order->sku_name));
                        if (in_array($sku_space_removed, $skuAllSpaceRemoved)) {
                            $summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname] = $qtys[$key1] * $dt->no_of_ctn;
                        }
                    }
                }
                $dt->newproduct = $newproduct;
            }
        }

        $summary2 = [];
        $packinglistdetails = UsOrderPackingListDetail::where('us_packing_list_id', $id)->get();
        foreach ($packinglistdetails as $singledetail) {
            foreach ($singledetail->skus as $dt) {
                //                dd($dt);
                $order = UsCustomerOrder::find($dt->sku->order_id);
                $summary2[$order->ref_order_id][$dt->sku->id]['name'] = $dt->sku->id_ref;
                $summary2[$order->ref_order_id][$dt->sku->id]['job_name'] = $order->order_takingDetail[0]->job_name;
                $summary2[$order->ref_order_id][$dt->sku->id]['sku_name'] = $dt->sku->name;
                //                    dd($order->order_takingDetail[0]);
                $qty = $dt->qty * $dt->no_of_ctn;
                $mainqty = @$summary2[$order->ref_order_id][$dt->sku->id]['qty'] ?? 0;
                //                dump($dt->sku->id,$mainqty,$qty,$dt->qty,$dt);
                $summary2[$order->ref_order_id][$dt->sku->id]['qty'] = $mainqty + $qty;
            }
        }
        // if(@$packing_list->customer->company_id == 2 || is_dev("3434","developer")){
        //     return view('vendor.voyager.us-order-packing-lists.read-colorwing', compact('packing_list', 'total_ctn', 'total_weight', 'productall', 'summary', 'summary2'));
        // }else{
        return view('vendor.voyager.us-order-packing-lists.read2', compact('packing_list', 'total_ctn', 'total_weight', 'productall', 'summary', 'summary2'));
        // }

        //dd($pdf);
        //dd('as');
        $list_id = UsOrderPackingList::withTrashed()->max('ref_no');
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        $total_ctn = 0;
        $total_weight = 0;
        foreach ($packing_list->packingDetail as $dt) {
            $commoditys = json_decode($dt->commodity);
            $qtys = json_decode($dt->qty);
            $dt->qtytotal = array_sum($qtys);
            $total_ctn = $total_ctn + $dt->no_of_ctn;
            $dt->commodity = $commoditys;
            $total_weight = $total_weight + ($dt->wt_per_ctn * $dt->no_of_ctn);

            $dt->qty = $qtys;
        }

        //        $this->chargable_weight($packing_list);
        //dd('as');

        return view('vendor.voyager.us-order-packing-lists.read', compact('list_id', 'packing_list', 'total_ctn', 'total_weight'));
    }

    public function showNew($id)
    {
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        $data = $this->packingListViewData($id);
        if (@$packing_list->customer->company_id == 2 || is_dev("3434", "developer")) {
            return view('vendor.voyager.us-order-packing-lists.read.colorwing', $data);
        } else {
            return view('vendor.voyager.us-order-packing-lists.read.print247', $data);
        }
    }

    public function packingListViewData($id)
    {
        $packing_list = UsOrderPackingList::with('packingDetail.skus.sku')->findOrFail($id);
        $packingListIds = [$id];
        $orderIds = [];
        if ($packing_list->children()->exists()) {
            $packingListIds = $packing_list->children->pluck('id')->toArray();
        }
        $allPackingLists = UsOrderPackingList::whereIn('id', $packingListIds)->get();
        $packingIdsForTracking = $allPackingLists->where('extra', "!=", 1)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $trackingsQuery = UsShipmentTracking::query()->where(function ($q) use ($packingIdsForTracking) {
            $q->whereIn('packing_id', $packingIdsForTracking);
            if (UsShipmentTracking::pivotReady() && !empty($packingIdsForTracking)) {
                $q->orWhereIn('id', function ($sub) use ($packingIdsForTracking) {
                    $sub->select('us_shipment_tracking_id')
                        ->from('us_shipment_tracking_packing_lists')
                        ->whereIn('packing_list_id', $packingIdsForTracking);
                });
            }
        });
        $trackings = $trackingsQuery->pluck('tracking_number')->unique()->filter()->values()->toArray();
        $orderIds = UsOrderPackingList::whereIn('id', $packingListIds)->pluck('order_id')->filter()
            ->flatMap(function ($orderId) {
                return json_decode($orderId, true) ?? [];
            })->toArray();
        $summary = $commudities = [];
        $orders = UsCustomerOrder::whereIn('id', $orderIds)->get();
        $packingListDetails = UsOrderPackingListDetail::with('skus.sku')
            ->whereIn('us_packing_list_id', $packingListIds)
            ->get();
        $totalNoOfCtn = $totalQty = $totalWeight = 0;
        foreach ($packingListDetails as $key => $detail) {
            $skus = [];
            foreach ($detail->skus as $detailSku) {
                // Ignore an orphaned SKU relation instead of breaking the
                // complete packing-list view.
                if (!$detailSku->sku) {
                    continue;
                }

                $orderId = $detailSku->sku->order_id;
                $order = $orders->firstWhere('id', $orderId);

                if ($order) {
                    $summary[$order->ref_order_id]["name"] = optional(
                        $order->order_takingDetail->first()
                    )->job_name;
                }
                $name = $detailSku->sku->name;
                if ($order) {
                    $qty = $detailSku->qty * $detailSku->no_of_ctn;
                    $previousQty = $summary[$order->ref_order_id]["skus"][$detailSku->sku_id]['qty'] ?? 0;
                    $qty = $previousQty + $qty;
                    $summary[$order->ref_order_id]["skus"][$detailSku->sku_id] = compact('name', 'qty');
                }


                $skuNameForCommodity = $detailSku->sku->id . " - " . $detailSku->sku->name;
                if (@$_REQUEST['dev'] == 1) {
                    $skuNameForCommodity = $detailSku->sku->id_ref;
                }
                $skus[] = [
                    "name" => $skuNameForCommodity,
                    "qty" => $detailSku->qty,
                    "id" => $detailSku->sku_id,
                ];
            }

            $storedCommodities = json_decode($detail->commodity, true) ?: [];
            $allQtys = json_decode($detail->qty, true) ?: [];

            // Manual cartons store free-text commodities directly on the
            // packing-list detail and intentionally have no SKU relations.
            if (empty($skus)) {
                foreach ($storedCommodities as $commodityKey => $commodityName) {
                    $skus[] = [
                        'name' => $commodityName,
                        'qty' => $allQtys[$commodityKey] ?? 0,
                        'id' => null,
                    ];
                }
            }

            $noOfCtn = $detail->no_of_ctn;
            $singleCtnQty = array_sum($allQtys);
            $detailQty = $singleCtnQty * $noOfCtn;
            $totalQty += $detailQty;
            $totalWeight += $detail->wt_per_ctn * $noOfCtn;
            $totalNoOfCtn += $noOfCtn;

            $singleDetailData = [
                "skus" => $skus,
                "no_of_ctn" => $detail->no_of_ctn,
                "singleCtnQty" => $singleCtnQty,
                "wt_per_ctn" => $detail->wt_per_ctn,
                "dimensions" => $detail->dimsL . " * " . $detail->dimsW . " * " . $detail->dimsH,
            ];
            $commudities[$key] = $singleDetailData;
        }
        return compact('packing_list', 'summary', 'trackings', 'commudities', 'totalQty', 'totalWeight', 'totalNoOfCtn', 'orders');
    }

    public function download_pdf($id)
    {
        // if(@$_REQUEST['new'] == 1){
        return $this->download_pdf_new($id);
        // }
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);


        $total_ctn = 0;
        $total_weight = 0;
        $productall = [];
        $summary = [];
        $orders = UsCustomerOrder::whereIn('id', json_decode($packing_list->order_id))->get();

        foreach ($orders as $order_key => $order) {
            foreach ($packing_list->packingDetail as $pkey => $dt) {
                $commoditys = json_decode($dt->commodity);

                $qtys = json_decode($dt->qty);
                $dt->qtytotal = array_sum($qtys);
                if ($order_key == 0) {
                    $total_ctn = $total_ctn + $dt->no_of_ctn;
                }

                foreach ($commoditys as $key1 => $single) {

                    $orignal_sku = $single;
                    $extname = str_replace('-', ' ', $single);
                    $allidorderform = json_decode($packing_list->order_id);
                    $check = OrderSkuName::wherein('order_id', $allidorderform)->where('name', $extname)->first();
                    if ($check && @$_REQUEST['dev'] == 1) {
                        $newname = "P247-" . $check->order_form->ref_order_id . "-" . $check->id;
                    } else {
                        $newname = $single;
                    }
                    //                        dd($newname);
                    $newproduct[$key1] = $newname . " || " . $qtys[$key1];


                    if (@$productall[$newname]) {
                        $productall[$newname] = $productall[$newname] + ($qtys[$key1] * $dt->no_of_ctn);
                    } else {
                        $productall[$newname] = $qtys[$key1] * $dt->no_of_ctn;
                    }
                    //dd($commoditys,$single,array_search($orignal_sku, $commoditys),json_decode($order->sku_name));

                    $sku_space_removed = str_replace(array(' ', '-'), '', $orignal_sku);
                    $skuAllSpaceRemoved = array_map(function ($value) {
                        return str_replace(array(' ', '-'), '', $value);
                    }, json_decode($order->sku_name));


                    if (@$summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname]) {

                        if (in_array($sku_space_removed, $skuAllSpaceRemoved)) {

                            $summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname] = @$summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname] + ($qtys[$key1] * $dt->no_of_ctn);
                        }
                    } else {
                        //dump($sku_space_removed,$skuAllSpaceRemoved,$orignal_sku,json_decode($order->sku_name));
                        if (in_array($sku_space_removed, $skuAllSpaceRemoved)) {
                            $summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$newname] = $qtys[$key1] * $dt->no_of_ctn;
                        }
                    }
                }
                $dt->newproduct = $newproduct;
            }
        }

        $summary2 = [];
        $packinglistdetails = UsOrderPackingListDetail::where('us_packing_list_id', $id)->get();
        foreach ($packinglistdetails as $singledetail) {
            foreach ($singledetail->skus as $dt) {
                //                dd($dt);
                $order = UsCustomerOrder::find($dt->sku->order_id);
                $summary2[$order->ref_order_id][$dt->sku->id]['name'] = $dt->sku->id_ref;
                $summary2[$order->ref_order_id][$dt->sku->id]['job_name'] = $order->order_takingDetail[0]->job_name;
                $summary2[$order->ref_order_id][$dt->sku->id]['sku_name'] = $dt->sku->name;
                //                    dd($order->order_takingDetail[0]);
                $qty = $dt->qty * $dt->no_of_ctn;
                $mainqty = @$summary2[$order->ref_order_id][$dt->sku->id]['qty'] ?? 0;
                //                dump($dt->sku->id,$mainqty,$qty,$dt->qty,$dt);
                $summary2[$order->ref_order_id][$dt->sku->id]['qty'] = $mainqty + $qty;
            }
        }
        if (@$packing_list->customer->company_id == 2) {
            $pdf = PDF::loadView('vendor.voyager.us-order-packing-lists.pdf-colorwing', compact('packing_list', 'total_ctn', 'total_weight', 'productall', 'summary', 'summary2'))->setPaper('a4');
        } else {
            $pdf = PDF::loadView('vendor.voyager.us-order-packing-lists.pdf2', compact('packing_list', 'total_ctn', 'total_weight', 'productall', 'summary', 'summary2'))->setPaper('a4');
        }


        // $pdf = PDF::loadView('vendor.voyager.us-order-packing-lists.pdf2', compact('packing_list', 'total_ctn', 'total_weight', 'productall', 'summary', 'summary2'))->setPaper('a4');
        //dd($pdf);
        return $pdf->stream($packing_list->packing_ref . ".pdf");
        //        return $pdf->download($packing_list->customer->company_name.' PACKING LIST.pdf');

    }
    public function download_pdf_new($id)
    {
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        $data = $this->packingListViewData($id);
        if (@$packing_list->customer->company_id == 2) {
            if (@$_REQUEST['view'] == 1) {
                return view('vendor.voyager.us-order-packing-lists.pdf.colorwing', $data);
            }
            $pdf = PDF::loadView('vendor.voyager.us-order-packing-lists.pdf.colorwing', $data)->setPaper('a4');
        } else {
            if (@$_REQUEST['view'] == 1) {
                return view('vendor.voyager.us-order-packing-lists.pdf.print247', $data);
            }
            $pdf = PDF::loadView('vendor.voyager.us-order-packing-lists.pdf.print247', $data)->setPaper('a4');
        }
        return $pdf->stream($packing_list->packing_ref . ".pdf");
    }

    //    public function chargable_weight($packing_list){
    //        $total_weight=0;
    //        foreach ($packing_list->packingDetail as $list){
    //            $weight=$list->no_of_ctn*$list->wt_per_ctn;
    //            $volume1=($list->dimsL)*($list->dimsW)*($list->dimsH);
    //            $volume2=$volume1* $list->no_of_ctn ;
    //            $volume=$volume2 / 5000 ;
    //
    //            if ($volume > $weight){
    //                $total_weight=$total_weight + $volume;
    //            }elseif ($weight > $volume){
    //                $total_weight=$total_weight + $weight;
    //            }elseif($weight > $volume){
    //                $total_weight=$total_weight + $volume;
    //            }
    //        }
    //        $packing_list->chargable_weight=$total_weight;
    //    }

    public function print_shipping_marks($id)
    {

        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        $total_ctn = 0;
        foreach ($packing_list->packingDetail as $dt) {
            $commoditys = json_decode($dt->commodity);
            $qtys = json_decode($dt->qty);
            $dt->qtytotal = array_sum($qtys);
            $total_ctn = $total_ctn + $dt->no_of_ctn;
            foreach ($commoditys as $key1 => $single) {
                if ($key1 == 0) {
                    $newproduct = $single;
                } else {
                    $newproduct = $newproduct . " | " . $single;
                }
            }
            $dt->newproduct = $newproduct;
            $dt->count = $key1 + 1;
        }

        return view('vendor.voyager.us-order-packing-lists.print_shipping_marks', compact('packing_list', 'total_ctn'));
    }

    public function gatepass($id)
    {

        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        $total_ctn = 0;
        foreach ($packing_list->packingDetail as $dt) {
            $commoditys = json_decode($dt->commodity);
            $qtys = json_decode($dt->qty);
            $dt->qtytotal = array_sum($qtys);
            $total_ctn = $total_ctn + $dt->no_of_ctn;
            foreach ($commoditys as $key1 => $single) {
                if ($key1 == 0) {
                    $newproduct = $single;
                } else {
                    $newproduct = $newproduct . " | " . $single;
                }
            }
            $dt->newproduct = $newproduct;
            $dt->count = $key1 + 1;
        }

        return view('vendor.voyager.us-order-packing-lists.gatepass', compact('packing_list', 'total_ctn'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function print_view($id)
    {
        $list_id = UsOrderPackingList::withTrashed()->max('ref_no');
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        $total_ctn = 0;
        $total_weight = 0;
        foreach ($packing_list->packingDetail as $dt) {
            $commoditys = json_decode($dt->commodity);
            $qtys = json_decode($dt->qty);
            $dt->qtytotal = array_sum($qtys);
            $total_ctn = $total_ctn + $dt->no_of_ctn;
            $total_weight = $total_weight + ($dt->wt_per_ctn * $dt->no_of_ctn);
            $dt->commodity = $commoditys;
            $dt->qty = $qtys;
        }
        //        $this->chargable_weight($packing_list);
        //dd('as');
        return view('vendor.voyager.us-order-packing-lists.pdf', compact('list_id', 'packing_list', 'total_ctn', 'total_weight'));;
    }

    /**
     * Packing list v2 (HTML view) - /admin/us-order-packing-lists/{id}/v2
     */
    public function packingListV2($id)
    {
        return view('vendor.voyager.us-order-packing-lists.v2', $this->packingListV2Data($id));
    }

    /**
     * Packing list v2 (PDF) - /admin/us-order-packing-lists/{id}/v2/pdf
     */
    public function packingListV2Pdf($id)
    {
        $data = $this->packingListV2Data($id);
        $data['forPdf'] = true;
        if (@$_REQUEST['view'] == 1) {
            return view('vendor.voyager.us-order-packing-lists.v2', $data);
        }
        $pdf = PDF::loadView('vendor.voyager.us-order-packing-lists.v2', $data)->setPaper('a4');
        $pdf->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);
        return $pdf->stream($data['packing_list']->packing_ref . "-v2.pdf");
    }

    /**
     * Data for the packing list v2 layout (one row per carton group so mixed
     * cartons keep multiple SKUs under the same box count, plus an order summary).
     */
    public function packingListV2Data($id)
    {
        $base = $this->packingListViewData($id);
        $packing_list = $base['packing_list'];
        $orders = $base['orders'];

        $packingListIds = [$id];
        if ($packing_list->children()->exists()) {
            $packingListIds = $packing_list->children->pluck('id')->toArray();
        }
        $details = UsOrderPackingListDetail::with('skus.sku')
            ->whereIn('us_packing_list_id', $packingListIds)
            ->get();

        $cartonRows = []; // one entry per packing-list detail (carton group)
        $summary = [];    // order ref => ['skus' => [sku id => [...]]]

        foreach ($details as $detail) {
            $noOfCtn = (int) $detail->no_of_ctn;

            $lines = [];
            foreach ($detail->skus as $detailSku) {
                if (!$detailSku->sku) {
                    continue;
                }
                $sku = $detailSku->sku;
                $order = $orders->firstWhere('id', $sku->order_id);
                $orderRef = $order ? $order->ref_order_id : '';
                $qty = (float) $detailSku->qty;
                $lines[] = [
                    'sku_no' => $sku->id . ($orderRef !== '' ? '-' . $orderRef : '') . '-' . $packing_list->customer_id,
                    'sku_id' => $sku->id,
                    'name' => $sku->name,
                    'qty' => $qty,
                    'total_qty' => $qty * $noOfCtn,
                    'order_ref' => $orderRef,
                    'order_job' => $order ? optional($order->order_takingDetail->first())->job_name : null,
                ];
            }

            // Manual cartons keep free-text commodities on the detail row.
            if (empty($lines)) {
                $commodities = json_decode($detail->commodity, true) ?: [];
                $qtys = json_decode($detail->qty, true) ?: [];
                foreach ($commodities as $key => $commodity) {
                    $qty = (float) ($qtys[$key] ?? 0);
                    $lines[] = [
                        'sku_no' => '-',
                        'sku_id' => null,
                        'name' => $commodity,
                        'qty' => $qty,
                        'total_qty' => $qty * $noOfCtn,
                        'order_ref' => '',
                        'order_job' => null,
                    ];
                }
            }

            if (empty($lines)) {
                continue;
            }

            $cartonRows[] = [
                'no_of_ctn' => $noOfCtn,
                'skus' => $lines,
            ];

            foreach ($lines as $line) {
                if ($line['sku_id'] !== null && $line['order_ref'] !== '') {
                    $summary[$line['order_ref']]['job'] = $line['order_job'];
                    $current = $summary[$line['order_ref']]['skus'][$line['sku_id']]['qty'] ?? 0;
                    $summary[$line['order_ref']]['skus'][$line['sku_id']] = [
                        'sku_id' => $line['sku_id'],
                        'name' => $line['name'],
                        'qty' => $current + $line['total_qty'],
                    ];
                }
            }
        }

        return [
            'packing_list' => $packing_list,
            'orders' => $orders,
            'trackings' => $base['trackings'],
            'cartonRows' => $cartonRows,
            'summary' => $summary,
        ];
    }

    public function edit($id)
    {

        $box_size = BoxSize::all();
        //
        //
        $list_id = UsOrderPackingList::withTrashed()->max('ref_no');
        $packing_list = UsOrderPackingList::with('packingDetail.skus.sku')->find($id);
        if (Auth::user()->hasRole('director')) {
            $us = UsCustomerOrder::where('type', 1)->where('customer_id', $packing_list->customer_id)->with('order_takingDetail')->orderBy('id', 'desc')->get();
        } else {
            $us = UsCustomerOrder::where('customer_id', $packing_list->customer_id)->with('order_takingDetail')->orderBy('id', 'desc')->get();
        }
        //        $customers = Customer::where('type', 'usa')->get();
        $ship_tos = CustomerShipTo::orderBy('id', 'desc')->get();
        ////        dd($packing_list->order_id);
        $order_id = json_decode($packing_list->order_id);
        //        $us_skun = UsCustomerOrder::wherein('id', $order_id)->get();
        //        $option = array();
        //        $y = 0;
        //        foreach ($us_skun as $dt) {
        //            $us_sku = json_decode($dt->sku_name);
        ////            dd($us_sku);
        ////            $us_qty = json_decode($dt->sku_qty);
        ////            dd($us_sku, $us_qty);
        //            foreach ($us_sku as $x => $single) {
        //                $option[$y]['commodity'] = $single;
        ////                $option[$y]['qty']=$us_qty[$x];
        //                $y++;
        //            }
        //        }
        ////        dd($option);
        ////        dd('as');
        ////        dd($option);
        //        return view('vendor.voyager.us-order-packing-lists.edit', compact('box_size', 'list_id', 'packing_list', 'customers', 'ship_tos', 'us', 'us_sku', 'option'));


        $customers = Customer::pluck("company_name", "id")->toArray();
        $options = OrderSkuName::whereIn("order_id", $order_id)->get();
        $skuNames = OrderSkuName::whereIn("order_id", $order_id)->pluck("name", "id")->toArray();
        return view('vendor.voyager.us-order-packing-lists.edit', compact('box_size', 'list_id', 'packing_list', 'customers', 'ship_tos', 'us', 'options', 'skuNames'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $packingList = UsOrderPackingList::findOrFail($id);
        $cartonCount = count($request->input('wt_per_ctn', []));
        $rules = [
            'customer_id' => 'required',
            'date' => 'required|date',
            'wt_per_ctn' => 'required|array|min:1',
            'wt_per_ctn.*' => 'nullable|numeric|min:0',
            'no_of_ctn' => 'required|array|size:' . $cartonCount,
            'no_of_ctn.*' => 'required|integer|min:1',
            'dimsL' => 'required|array|size:' . $cartonCount,
            'dimsL.*' => 'required|numeric|min:0',
            'dimsW' => 'required|array|size:' . $cartonCount,
            'dimsW.*' => 'required|numeric|min:0',
            'dimsH' => 'required|array|size:' . $cartonCount,
            'dimsH.*' => 'required|numeric|min:0',
            'box_type_id' => 'required|array|size:' . $cartonCount,
            'box_type_id.*' => 'required',
            'detailid' => 'required|array|size:' . $cartonCount,
            'detailid.*' => 'nullable|integer',
            'is_manual_carton' => 'nullable|array|size:' . $cartonCount,
            'is_manual_carton.*' => 'nullable|boolean',
        ];

        for ($key = 0; $key < $cartonCount; $key++) {
            $number = $key + 1;
            $isManual = (bool) $request->input("is_manual_carton.$key", false);
            $commodityCount = count($request->input("commodity{$number}", []));

            $rules["commodity{$number}"] = 'required|array|min:1';
            $rules["commodity{$number}.*"] = $isManual
                ? 'required|string|max:500'
                : 'required|string';
            $rules["qty{$number}"] = 'required|array|size:' . $commodityCount;
            $rules["qty{$number}.*"] = 'required|numeric|min:0';
            $rules["id_commodity{$number}"] = 'required|array|size:' . $commodityCount;
            $rules["id_commodity{$number}.*"] = $isManual
                ? 'nullable'
                : 'required|integer|distinct';
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($request, $validated, $packingList, $cartonCount) {
            $packingList->customer_id = $validated['customer_id'];
            $packingList->ship_to = $request->ship_to;
            $packingList->date = date('Y-m-d', strtotime($validated['date']));
            $packingList->ship_via = $request->ship_via;
            $packingList->waybill_no = $request->waybill_no;
            $packingList->special_requirement = $request->special_requirement;
            $packingList->save();
            $this->syncPackingListOrders(
                $packingList,
                $request->input('order_id', json_decode($packingList->order_id, true) ?: [])
            );

            $retainedDetailIds = [];

            for ($key = 0; $key < $cartonCount; $key++) {
                $number = $key + 1;
                $isManual = (bool) $request->input("is_manual_carton.$key", false);
                $commodities = array_values($validated["commodity{$number}"]);
                $quantities = array_values($validated["qty{$number}"]);
                $commodityIds = array_values($validated["id_commodity{$number}"]);
                $detailId = $validated['detailid'][$key] ?? null;

                if ($detailId) {
                    $packingListDetail = UsOrderPackingListDetail::where(
                        'us_packing_list_id',
                        $packingList->id
                    )->findOrFail($detailId);
                } else {
                    $packingListDetail = new UsOrderPackingListDetail();
                    $packingListDetail->us_packing_list_id = $packingList->id;
                }

                $packingListDetail->commodity = json_encode($commodities);
                $packingListDetail->qty = json_encode($quantities);
                $packingListDetail->wt_per_ctn = $validated['wt_per_ctn'][$key] ?? null;
                $packingListDetail->dimsL = $validated['dimsL'][$key];
                $packingListDetail->dimsW = $validated['dimsW'][$key];
                $packingListDetail->dimsH = $validated['dimsH'][$key];
                $packingListDetail->box_type_id = $validated['box_type_id'][$key];
                $packingListDetail->no_of_ctn = $validated['no_of_ctn'][$key];
                $packingListDetail->save();

                $retainedDetailIds[] = $packingListDetail->id;

                if ($isManual) {
                    SkuPackingListDetail::where('detail_id', $packingListDetail->id)->delete();
                    continue;
                }

                $retainedSkuDetailIds = [];
                foreach ($commodityIds as $commodityKey => $commodityId) {
                    $skuPackingListDetail = SkuPackingListDetail::firstOrNew([
                        'detail_id' => $packingListDetail->id,
                        'sku_id' => $commodityId,
                    ]);
                    $skuPackingListDetail->no_of_ctn = $packingListDetail->no_of_ctn;
                    $skuPackingListDetail->qty = $quantities[$commodityKey];
                    $skuPackingListDetail->save();
                    $retainedSkuDetailIds[] = $skuPackingListDetail->id;
                }

                SkuPackingListDetail::where('detail_id', $packingListDetail->id)
                    ->whereNotIn('id', $retainedSkuDetailIds)
                    ->delete();
            }

            UsOrderPackingListDetail::where('us_packing_list_id', $packingList->id)
                ->whereNotIn('id', $retainedDetailIds)
                ->delete();

            $packingList->save();
        });

        return redirect('admin/us-order-packing-lists')->with(['message' => 'Updated Successfully', 'alert-type' => 'info']);
    }

    private function syncPackingListOrders(UsOrderPackingList $packingList, array $orderIds): void
    {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));
        if (\Illuminate\Support\Facades\Schema::hasTable('us_customer_order_packing_lists')) {
            $packingList->usCustomerOrders()->sync($orderIds);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id)
    {
        $id = $request->order_taking_id;
        $packing = UsOrderPackingList::find($id);
        if ($packing) {
            $order_ids = json_decode($packing->order_id);
            foreach($order_ids as $order_id){
                $order = UsCustomerOrder::find($order_id);
                $packingLsists = UsOrderPackingList::where("order_id","like", "%".$order_id."%")->where("id","!=",$id)->count();
                if($packingLsists == 0){
                    $order->final_status = 0;
                    $order->save();
                }
            }
            $packing->delete();
        }

        return redirect('admin/us-order-packing-lists')->with(['message' => 'Deleted Successfully', 'alert-type' => 'error']);
    }

    public function approve(Request $request, $id)
    {
        $data = UsOrderPackingList::find($request->deleteid);
        if ($request->comment) {
            //            $data->comment=$request->comment;
        }
        $data->status = $request->status;

        $data->save();
        return redirect('admin/us-order-packing-lists')->with(['message' => 'Added Successfully', 'alert-type' => 'success']);
    }

    public function share_on_whatsapp(Request $request)
    {
        $id = $request->order_id;
        $numbers = $request->contact_id;
        $packing_list = UsOrderPackingList::with('packingDetail')->find($id);
        $total_ctn = 0;
        $total_weight = 0;
        foreach ($packing_list->packingDetail as $dt) {
            $commoditys = json_decode($dt->commodity);
            $qtys = json_decode($dt->qty);
            $dt->qtytotal = array_sum($qtys);
            $total_ctn = $total_ctn + $dt->no_of_ctn;
            foreach ($commoditys as $key1 => $single) {
                $newproduct[$key1] = $single . " || " . $qtys[$key1];
            }
            $dt->newproduct = $newproduct;
        }
        $file = $packing_list->customer->company_name . ' PACKING LIST.pdf';
        //        return view('vendor.voyager.us-packing-lists.pdf',compact('packing_list'));
        $pdf = PDF::loadView('vendor.voyager.us-order-packing-lists.pdf2', compact('packing_list', 'total_ctn', 'total_weight'))->setPaper('a4', 'landscape');
        //        dd($pdf);

        Storage::disk('order_pdf')->put($file, $pdf->output());

        $file1 = url('order_pdf/' . $packing_list->customer->company_name . ' PACKING LIST.pdf');
        //        $file1="https://www.biotecherp.work/public/bg.jpg";
        //        dd($file1);
        foreach ($numbers as $number) {
            $post = array(
                'number' => $number,
                "imagePath" => $file1,
                "fileName" => $packing_list->customer->company_name . ' PACKING LIST',
                "caption" => 'text',
                'token' => 'e575949feaea3f032eef6d6fc719e709',
                'instance' => 'biotech'
            );
            $response = $this->sendImage($post);
        }

        //        print_r($response);exit();

        return redirect()->back()->with(['message' => 'Document share on WhatsApp', 'alert-type' => 'success']);
    }

    //    public function carton_transaction($packing_list_id, $detail_id, $carton_no)
    //    {
    //        UsOrderPackingList::findOrFail($packing_list_id);
    //        $detail = UsOrderPackingListDetail::where('id',$detail_id)->where('us_packing_list_id',$packing_list_id)->first();
    //        if(!$detail){
    //            abort(404);
    //        }
    //        $maxCartons = $detail->no_of_ctn;
    //        if((int)$carton_no > (int)$maxCartons){
    //            abort(404);
    //        }
    //        $carton = PackingListsCarton::where('packing_list_id',$packing_list_id)->where('detail_id',$detail_id)->where('carton',$carton_no)->first();
    //        return view('vendor.voyager.us-order-packing-lists.create-carton',compact('packing_list_id','detail_id','carton_no','carton'));
    //    }
    //
    //    public function update_carton_transaction(Request $request)
    //    {
    //        $validator = Validator::make($request->all(), [
    //            'packing_list_id' => 'required|integer',
    //            'detail_id' => 'required|integer',
    //            'carton' => 'required|integer',
    //            'tracking_id' => 'required|string',
    //        ]);
    //        if($validator->fails()){
    //            return redirect()->back()->with(['message' => $validator->errors()->first(), 'alert-type' => 'error']);
    //        }
    //        $data = $request->except('_token');
    //        $logs = ['tracking_id'=>$data['tracking_id'],'ip'=>$request->ip(),'time'=>time()];
    //        $checkData = $request->except('_token','tracking_id');
    //        $record = PackingListsCarton::where($checkData)->first();
    //        if($record){
    //            return redirect()->back()->with(['message' => 'Tracking ID already saved', 'alert-type' => 'info']);
    ////            if($record->tracking_id !== $data['tracking_id']){
    ////                $logs = (object)array_merge(['status'=>'update'],$logs);
    ////                $oldLogs = json_decode($record->logs);
    ////                $oldLogs[] = $logs;
    ////                $record->logs = json_encode($oldLogs);
    ////                $record->tracking_id = $data['tracking_id'];
    ////                $record->save();
    ////                return redirect('admin/us-order-packing-lists/' .$request->packing_list_id.'/print')->with(['message' => 'Tracking ID updated successfully', 'alert-type' => 'success']);
    ////            }else{
    ////                return redirect()->back()->with(['message' => 'Tracking ID already saved', 'alert-type' => 'info']);
    ////            }
    //
    //        }else{
    //            $logs = json_encode([array_merge(['status'=>'create'],$logs)]);
    //            $create = array_merge(['logs'=>$logs],$data);
    //            PackingListsCarton::create($create);
    //            return redirect('admin/us-order-packing-lists/' .$request->packing_list_id.'/print')->with(['message' => 'Tracking ID saved successfully', 'alert-type' => 'success']);
    //        }
    //    }
    public function delete(Request $request)
    {
        $id = $request->packing_id;
        $packing = UsOrderPackingList::find($id);
        if ($packing) {
            $order_ids = json_decode($packing->order_id);
            foreach($order_ids as $order_id){
                $otherPackingLists = UsOrderPackingList::where("order_id","like", "%".$order_id."%")->where("id", "!=", $id)->count();
                if($otherPackingLists == 0){
                    $order = UsCustomerOrder::find($order_id);
                    $order->ship_status = 0;
                    $order->final_status = 0;
                    $order->save();
                }
            }
            $packing->delete();
        }
        return redirect('admin/us-order-packing-lists/')->with(['message' => 'Packing List Delete Successfully', 'alert-type' => 'success']);
    }

    public function gate_out_clear($id)
    {
        $packing_list = UsOrderPackingList::where('id', $id)->first();
        $order_ids = json_decode($packing_list->order_id);
        UsCustomerOrder::whereIn("id", $order_ids)->update(["gateout_clear" => 1]);
        UsOrderPackingList::where('id', $id)->update(["inv_status" => 4]);
        return redirect('admin/us-order-packing-lists/')->with(['message' => 'Gate Out Cleared', 'alert-type' => 'success']);
    }

    public function customerOrders($id)
    {


        $packingListsOrderIds = [];
        // $packingListsOrderIds = UsOrderPackingList::where('customer_id', $id)->where("inv_status","!=",2)->pluck("order_id")->map(function ($id) {
        //     return json_decode($id);
        // })->flatten()->unique()->toArray();






        $orders = DB::table('us_customer_order as o')
            ->select(
                'o.id',
                'o.ref_order_id',
                'o.job_date',

                // SKU
                'osn.id as sku_id',
                'osn.qty',
                DB::raw("REGEXP_REPLACE(osn.name, '[^A-Za-z0-9 ]', '') as sku_name"),

                // Detail (hasOne)
                'od.job_name'
            )
            ->join('order_sku_names as osn', 'osn.order_id', '=', 'o.id')
            ->leftJoin('us_customer_order_details as od', 'od.us_customer_order_id', '=', 'o.id')
            ->where('o.customer_id', $id)
            ->whereNotIn("o.id", $packingListsOrderIds)
            ->where("new_status", 3)
        // ->whereIn("o.ship_status", [0, 1])
        // ->whereNull('odoo_id_new')
        ->get()
            ->groupBy('id')
            ->map(function ($items) {
                $first = $items->first();

                return [
                    'id' => $first->id,
                    'ref_order_id' => $first->ref_order_id,
                    'job_date' => $first->job_date,
                    'job_name' => $first->job_name,
                    'order_ref' => sprintf('%04d', $first->ref_order_id) . date('-Y-m', strtotime($first->job_date)),
                    'sku_name_all' => $items->map(function ($row) {
                        return [
                            'id' => $row->sku_id,
                            'qty' => $row->qty,
                            'name' => $row->sku_name,
                        ];
                    })->values(),
                ];
            })
            ->values();

        return $orders;







        $orders = UsCustomerOrder::select("id", "ref_order_id", "job_date")->with("sku_name_all")->where("customer_id", $id);


        if (Auth::user()->hasRole('director')) {
            $orders = $orders->where('type', '1');
        }
        $orders = $orders->get();
        $modifiedOrders = $orders->map(function ($order) {
            // Loop through each sku_name in sku_name_all and remove special characters
            $order->sku_name_all = $order->sku_name_all->map(function ($sku) {
                // Remove special characters from sku name
                $sku->name = preg_replace('/[^A-Za-z0-9\s]/', '', $sku->name);
                return $sku; // Return the modified sku
            });

            // dd($order);

            return $order; // Return the modified order
        });
        return $modifiedOrders;
        $packing_list = UsOrderPackingList::where('id', $id)->first();
        $order_ids = json_decode($packing_list->order_id);
        UsCustomerOrder::whereIn("id", $order_ids)->update(["gateout_clear" => 1]);
        UsOrderPackingList::where('id', $id)->update(["inv_status" => 4]);
        return redirect('admin/us-order-packing-lists/')->with(['message' => 'Gate Out Cleared', 'alert-type' => 'success']);
    }

    public function getTableData(Request $request)
    {
        $custom_tabs = $this->custom_tabs;
        $tab = $request->tab;
        $user = Auth::user();
        $userIds = [];
        $dateFilters = dateFilters();
        $customer_filter = $request->customer_filter ?? '';
        $sale_rep_filter = $request->sale_rep_filter ?? '';
        $date = $request->date_filter ?? array_key_first($dateFilters);

        if ($user->hasRole('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;

        $with = [
            'customer:id,company_name',
            'customer_ship_to:id,company_name',
            'us_shipment' => function ($q) {
                $q->select('us_shipment_tracking.id', 'us_shipment_tracking.packing_id', 'us_shipment_tracking.status');
            },
        ];

        $packing_lists = UsOrderPackingList::query();

        // ---------- ROLE FILTER ----------
        if (checkUserRoles('sales')) {
            $packing_lists->whereHas('customer', function ($q) use ($userIds) {
                $q->where(function ($inner) use ($userIds) {
                    $inner->whereIn('sale_representative', $userIds)
                        ->orWhereIn('bd_id', $userIds);
                });
            });
        }

        if (checkUserRoles("logistic", "accountant")) {
            if (!checkUserRoles("colorwing")) {
                // $packing_lists->where('colorwing_approval', 1);
            }
            if ($tab == 3) {
                // $packing_lists->where('inv_status', 3);
            }
        }

        if (checkUserRoles("colorwing") && $tab != 3) {
            // ddWithUserId(158, $tab,"colorwing", (clone $packing_lists)->count());

            $packing_lists->where('id', 0);
        }

        // ddWithUserId(158, "colorwing", (clone $packing_lists)->count());

        if ($customer_filter && $customer_filter != 'all' && $customer_filter != '') {
            $packing_lists->where('customer_id', $customer_filter);
        }
        if ($sale_rep_filter && $sale_rep_filter != 'all' && $sale_rep_filter != '') {
            $packing_lists->whereHas('customer', function ($q) use ($sale_rep_filter) {
                $q->where('sale_representative', $sale_rep_filter);
            });
        }

        // ---------- DATE FILTER ----------
        if($request->date_filter == 'custom'){
            $packing_lists->whereBetween('date', [$request->start_date, $request->end_date]);
        }else{
            if (array_key_exists($date, $dateFilters)) {
                $packing_lists->whereBetween('date', $dateFilters[$date]);
            }
        }
        $country_type = $request->tab ?? 1;
        $isPendingTracking = (string) $country_type === 'pending_tracking';
        $countCacheKey = 'packing-list-tab-counts:' . md5($packing_lists->toSql() . '|' . json_encode($packing_lists->getBindings()));
        $overAllCounts = Cache::remember($countCacheKey, 60, function () use ($packing_lists) {
            $groupedCounts = [];
            $groupedRows = (clone $packing_lists)
                ->select('country_type')
                ->selectRaw('COUNT(*) as aggregate')
                ->groupBy('country_type')
                ->get();
            foreach ($groupedRows as $row) {
                $groupedCounts[(string) $row->country_type] = (int) $row->aggregate;
            }
            $counts = [];
            foreach ($this->custom_tabs as $key => $__tab) {
                if ((string) $key === 'pending_tracking') {
                    $counts[$key] = $this->scopePendingTracking(clone $packing_lists)->count();
                } else {
                    $counts[$key] = $groupedCounts[(string) $key] ?? 0;
                }
            }
            return $counts;
        });
        if ($isPendingTracking) {
            $this->scopePendingTracking($packing_lists);
        } else {
            $packing_lists->where('country_type', $country_type);
        }
        $totalRecords = $isPendingTracking
            ? ($overAllCounts['pending_tracking'] ?? 0)
            : ($overAllCounts[(string) $country_type] ?? $overAllCounts[$country_type] ?? 0);

        // Search functionality
        if ($request->filled('search.value')) {
            $searchValue = $request->input('search.value');

            // First, find all matching packing list IDs (including parent/child relationships)
            $matchingPackingListIds = collect();

            // Get all packing lists that match the search criteria
            $matchingPackingLists = UsOrderPackingList::where(function ($q) use ($searchValue) {
                // Search in ref_no (for packing_ref like PL-0001-2024-01)
                $q->where('ref_no', 'like', '%' . $searchValue . '%')
                    // Search in packing_ref format: PL-0001-2024-01
                    ->orWhereRaw("CONCAT('PL-', LPAD(ref_no, 4, '0'), '-', DATE_FORMAT(date, '%Y-%m')) LIKE ?", ['%' . $searchValue . '%'])
                    // Search in date (format: m-d-Y)
                    ->orWhereRaw("DATE_FORMAT(date, '%m-%d-%Y') LIKE ?", ['%' . $searchValue . '%'])
                    ->orWhereRaw("DATE_FORMAT(date, '%Y-%m-%d') LIKE ?", ['%' . $searchValue . '%'])
                    // Search in customer company name
                    ->orWhereHas('customer', function ($query) use ($searchValue) {
                        $query->where('company_name', 'like', '%' . $searchValue . '%');
                    })
                    // Search in ship_to company name
                    ->orWhereHas('customer_ship_to', function ($query) use ($searchValue) {
                        $query->where('company_name', 'like', '%' . $searchValue . '%');
                    })
                    // Search in tracking numbers (legacy packing_id + pivot)
                    ->orWhereHas('us_shipment', function ($query) use ($searchValue) {
                        $query->where('tracking_number', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhere(function ($pivotSearch) use ($searchValue) {
                        if (\App\Models\UsShipmentTracking::pivotReady()) {
                            $pivotSearch->whereHas('shipmentTrackings', function ($query) use ($searchValue) {
                                $query->where('tracking_number', 'like', '%' . $searchValue . '%');
                            });
                        } else {
                            $pivotSearch->whereRaw('0 = 1');
                        }
                    })
                    // Search in status labels
                    ->orWhere(function ($statusQuery) use ($searchValue) {
                        $searchLower = strtolower($searchValue);
                        // Search status labels
                        $statusQuery->where(function ($sq) use ($searchLower) {
                            // Search for PENDING (status 0)
                            if (strpos($searchLower, 'pending') !== false) {
                                $sq->whereIn('inv_status', [0, 1]);
                            }
                            // Search for REJECTED (status 2)
                            if (strpos($searchLower, 'rejected') !== false) {
                                $sq->orWhere('inv_status', 2);
                            }
                            // Search for Approve (status 3)
                            if (strpos($searchLower, 'approve') !== false) {
                                $sq->orWhere('inv_status', 3);
                            }
                            // Search for Gate Out Clear (status 4)
                            if (strpos($searchLower, 'gate') !== false || strpos($searchLower, 'clear') !== false) {
                                $sq->orWhere('inv_status', 4);
                            }
                            // Search for Pending Manager (status 1)
                            if (strpos($searchLower, 'manager') !== false) {
                                $sq->orWhere('inv_status', 1);
                            }
                        })
                            // Search for "Pending Address or Shipment address wrong" status
                            ->orWhere(function ($addressQuery) use ($searchLower) {
                                if (strpos($searchLower, 'address') !== false || strpos($searchLower, 'shipment') !== false || strpos($searchLower, 'wrong') !== false) {
                                    $addressQuery->whereIn('inv_status', [1, 3, 4])
                                        ->where('change_shipment', 0);
                                }
                            });
                    })
                    // Search in order references (via order_id JSON)
                    ->orWhere(function ($subQuery) use ($searchValue) {
                        // Get order IDs that match the search in ref_order_id
                        $matchingOrderIds = DB::table('us_customer_order')
                            ->where(function ($orderQuery) use ($searchValue) {
                                $orderQuery->where('ref_order_id', 'like', '%' . $searchValue . '%')
                                    ->orWhereRaw("CONCAT(LPAD(ref_order_id, 4, '0'), '-', DATE_FORMAT(job_date, '%Y-%m')) LIKE ?", ['%' . $searchValue . '%']);
                            })
                            ->pluck('id')
                            ->toArray();
                        if (!empty($matchingOrderIds)) {
                            // Search in JSON order_id field for any matching order ID
                            $subQuery->where(function ($jsonQuery) use ($matchingOrderIds) {
                                foreach ($matchingOrderIds as $orderId) {
                                    $jsonQuery->orWhere('order_id', "like", "%$orderId%");
                                }
                            });
                        }
                    });
            })->with('children', 'parent')->get();

            // Collect all matching IDs and their related parent/child IDs
            foreach ($matchingPackingLists as $packingList) {
                $matchingPackingListIds->push($packingList->id);

                // If this is a parent, include all children
                if ($packingList->children->isNotEmpty()) {
                    $matchingPackingListIds = $matchingPackingListIds->merge($packingList->children->pluck('id'));
                }

                // If this is a child, include parent and all siblings
                if ($packingList->parent_id) {
                    $matchingPackingListIds->push($packingList->parent_id);
                    // Get all siblings (other children of the same parent)
                    $siblings = UsOrderPackingList::where('parent_id', $packingList->parent_id)
                        ->where('id', '!=', $packingList->id)
                        ->pluck('id');
                    $matchingPackingListIds = $matchingPackingListIds->merge($siblings);
                }
            }

            // Remove duplicates and filter the main query
            $matchingPackingListIds = $matchingPackingListIds->unique()->values();

            if ($matchingPackingListIds->isNotEmpty()) {
                $packing_lists->whereIn('id', $matchingPackingListIds->toArray());
            } else {
                // If no matches found, return empty result
                $packing_lists->whereRaw('1 = 0');
            }
            $filteredRecords = (clone $packing_lists)->count();
        } else {
            $filteredRecords = $totalRecords;
        }

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        $packing_lists = $packing_lists
            ->with($with)
            ->with('children')
            ->orderBy('date', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        $pageIds = $packing_lists->pluck('id')->map(fn ($id) => (int) $id)->all();
        $cartonSums = [];
        $cartonCounts = [];
        if ($pageIds !== []) {
            foreach (DB::table('us_order_packing_list_details')
                ->whereIn('us_packing_list_id', $pageIds)
                ->groupBy('us_packing_list_id')
                ->select('us_packing_list_id', DB::raw('SUM(no_of_ctn) as carton_sum'))
                ->get() as $row) {
                $cartonSums[(int) $row->us_packing_list_id] = $row->carton_sum;
            }
            foreach (DB::table('packing_lists_cartons')
                ->whereIn('packing_list_id', $pageIds)
                ->groupBy('packing_list_id')
                ->select('packing_list_id', DB::raw('COUNT(*) as carton_count'))
                ->get() as $row) {
                $cartonCounts[(int) $row->packing_list_id] = (int) $row->carton_count;
            }
        }
        $statuses = [
            0 => ['PENDING', 'red'],
            1 => ['Pending Manager', 'red'],
            2 => ['REJECTED', 'red'],
            3 => ['Approve', 'green'],
            4 => ['Gate Out Clear', 'green'],
        ];
        $data = [];

        $ordersIds = $packing_lists
            ->pluck('order_id')
            ->flatMap(
                fn($order) =>
                is_array($order) ? $order : (json_decode($order, true) ?? [])
            )
            ->unique()
            ->values()
            ->toArray();


        $orderRefs = UsCustomerOrder::whereIn('id', $ordersIds)->select('id', 'ref_order_id', 'job_date')
            ->get();
        $orderRefs = $orderRefs->mapWithKeys(function ($order) {
            return [
                $order->id => sprintf('%04d', $order->ref_order_id) . date('-Y-m', strtotime($order->job_date))
            ];
        })->toArray();

        $trackingMap = $this->trackingNumbersByPackingList($packing_lists);

        foreach ($packing_lists as $item) {
            $orderIds = json_decode($item->order_id);
            $__orderRefs = [];
            if (is_array($orderIds)) {
                foreach ($orderIds as $orderId) {
                    $__orderRefs[] = $orderRefs[$orderId];
                }
            }

            // Children are already loaded with the page query.
            $childrenCount = $item->children->count();
            $isParent = $childrenCount > 0;
            $hasParent = $item->parent_id !== null;
            $parentId = $item->parent_id;

            // Determine row class
            $rowClass = '';
            if ($isParent) {
                $rowClass = 'parent-packing-row';
            } elseif ($hasParent) {
                $rowClass = 'child-packing-row';
            }

            $item->cartons_count = $cartonCounts[(int) $item->id] ?? 0;
            $trackingNumbers = $trackingMap[(int) $item->id] ?? [];
            if ($item->relationLoaded('children')) {
                foreach ($item->children as $child) {
                    foreach ($trackingMap[(int) $child->id] ?? [] as $number) {
                        $trackingNumbers[$number] = $number;
                    }
                }
            }

            $singleRow = [
                'date' => date('m-d-Y', strtotime($item->date)),
                'ref_no' => $item->packing_ref,
                // 'project' => '',
                'orders' => implode("<br>", $__orderRefs),
                'company' => @$item->customer->company_name,
                'ship_to' => @$item->customer_ship_to->company_name,
                'status' => $this->getStatusHTML($item, $statuses),
                'trackings' => $this->getTrackingsHTML($item, $trackingNumbers),
                'cartons' => $cartonSums[(int) $item->id] ?? 0,
                'actions' => view('vendor.voyager.us-order-packing-lists.actions', compact('item', 'user'))->render(),
                'DT_RowClass' => $rowClass,
                'DT_RowAttr' => [
                    'data-parent-id' => $parentId ?: '',
                    'data-has-children' => $isParent ? 'true' : 'false',
                    'data-children-count' => $childrenCount,
                    'data-packing-id' => $item->id,
                ],
            ];
            $data[] = $singleRow;
        }

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
            'overAllCounts' => $overAllCounts
        ]);
    }

    /**
     * Packing lists that still need a tracking number (not pickup / truck).
     * Checks legacy packing_id relation and pivot links.
     */
    protected function scopePendingTracking($query)
    {
        $query->where(function ($q) {
            $q->whereNull('customer_pickup')->orWhere('customer_pickup', 0);
        })->whereNotExists(function ($sub) {
            $sub->select(DB::raw(1))
                ->from('us_shipment_tracking as st')
                ->whereColumn('st.packing_id', 'us_order_packing_lists.id')
                ->whereNotNull('st.tracking_number')
                ->where('st.tracking_number', '!=', '')
                ->where('st.tracking_number', '!=', '0');
        });

        if (UsShipmentTracking::pivotReady()) {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('us_shipment_tracking_packing_lists as ustpl')
                    ->join('us_shipment_tracking as st', 'st.id', '=', 'ustpl.us_shipment_tracking_id')
                    ->whereColumn('ustpl.packing_list_id', 'us_order_packing_lists.id')
                    ->whereNotNull('st.tracking_number')
                    ->where('st.tracking_number', '!=', '')
                    ->where('st.tracking_number', '!=', '0');
            });
        }

        return $query;
    }

    /**
     * Tracking numbers per packing list, from legacy packing_id and the pivot.
     * The print view already uses both; browse was only reading the pivot relation.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\UsOrderPackingList>  $packingLists
     * @return array<int, array<string, string>>
     */
    private function trackingNumbersByPackingList($packingLists): array
    {
        $ids = $packingLists->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();

        foreach ($packingLists as $packingList) {
            if ($packingList->relationLoaded('children')) {
                foreach ($packingList->children as $child) {
                    $ids[] = (int) $child->id;
                }
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));
        $map = [];
        foreach ($ids as $id) {
            $map[$id] = [];
        }
        if ($ids === []) {
            return $map;
        }

        $trackings = UsShipmentTracking::forPackingLists($ids)->get(['id', 'packing_id', 'tracking_number']);
        $add = function ($packingId, $number) use (&$map) {
            $packingId = (int) $packingId;
            if (!array_key_exists($packingId, $map)) {
                return;
            }
            $number = trim(str_replace(' ', '', (string) $number));
            if ($number === '' || $number === '0') {
                return;
            }
            $map[$packingId][$number] = $number;
        };

        foreach ($trackings as $tracking) {
            if (!empty($tracking->packing_id)) {
                $add($tracking->packing_id, $tracking->tracking_number);
            }
        }

        if (UsShipmentTracking::pivotReady() && $trackings->isNotEmpty()) {
            $rows = DB::table('us_shipment_tracking_packing_lists')
                ->whereIn('packing_list_id', $ids)
                ->whereIn('us_shipment_tracking_id', $trackings->pluck('id')->all())
                ->get(['packing_list_id', 'us_shipment_tracking_id']);
            $byId = $trackings->keyBy('id');
            foreach ($rows as $row) {
                $tracking = $byId->get($row->us_shipment_tracking_id);
                if ($tracking) {
                    $add($row->packing_list_id, $tracking->tracking_number);
                }
            }
        }

        return $map;
    }

    public function getStatusHTML($item, $statuses)
    {
        $inv_status = $item->inv_status;
        $change_shipment = $item->change_shipment;
        $comment = $item->comment;
        [$label, $color] = $statuses[$inv_status] ?? ['', 'gray'];
        $html = "";

        if ($inv_status == 2) {
            $html .= "<a href='#' data-toggle='popover' title='Rejected Reason' data-content='{$comment}'><span style='color: {$color}'>{$label}</span></a>";
        } else {
            $html .= "<span style='color: {$color}'>{$label}</span>";
        }
        if (in_array($inv_status, [1, 3, 4]) && $change_shipment == 0) {
            $html .= " / <span style='color: red'>Pending Address or Shipment address wrong</span>";
        }
        return $html;
    }


    public function getTrackingsHTML($item, array $trackingNumbers = [])
    {
        $html = "";
        if ($item->customer_pickup == 1) {
            $html = "Customer Pickup";
        } elseif ($item->customer_pickup == 2) {
            $html = "Delivered By Truck";
        } else {
            $numbers = collect($trackingNumbers)
                ->filter(fn ($tn) => $tn !== null && $tn !== '' && $tn !== '0')
                ->unique()
                ->values();

            if ($numbers->isNotEmpty()) {
                $html .= "<ol>";
                foreach ($numbers as $tn) {
                    $html .= "<li><a href='" . asset('admin/us-shipment-tracking/' . $tn) . "'>" . e($tn) . "</a></li>";
                }
                $html .= "</ol>";
            }
        }
        return $html;
    }

    public function getPackingListsForMerge(Request $request, $customer_id = null)
    {
        $customerId = $customer_id ?: $request->customer_id;
        // $countryId = $request->country_id;

        if (!$customerId) {
            return response()->json(['packing_lists' => []]);
        }

        $packingLists = UsOrderPackingList::where('customer_id', $customerId)
            ->whereNull('parent_id')
            ->whereDoesntHave('children')
            ->where('inv_status', 3)
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'ref_no' => $item->packing_ref,
                    'date' => date('m-d-Y', strtotime($item->date)),
                    'country_type' => $item->country_type,
                    'ship_to' => $item->ship_to,
                ];
            });

        return response()->json(['packing_lists' => $packingLists]);
    }

    /**
     * Merge multiple packing lists into one
     */
    public function mergePackingLists(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'packing_list_ids' => 'required|array|min:2',
            'packing_list_ids.*' => 'required|exists:us_order_packing_lists,id',
            'customer_id' => 'required|exists:customers,id',
            // 'country_id' => 'required|integer|in:1,2,3',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 400);
        }

        $packingListIds = $request->packing_list_ids;
        $customerId = $request->customer_id;

        // Get all packing lists to merge
        $packingLists = UsOrderPackingList::whereIn('id', $packingListIds)->get();

        // Check if any are already merged
        foreach ($packingLists as $pl) {
            if ($pl->parent_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'One or more packing lists are already merged'
                ], 400);
            }
        }

        // Check if all belong to the same customer
        $customerIds = $packingLists->pluck('customer_id')->unique();
        if ($customerIds->count() > 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'All packing lists must belong to the same customer'
            ], 400);
        }

        // Validate that all packing lists belong to the selected customer
        if ($customerIds->first() != $customerId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Selected packing lists do not match the selected customer'
            ], 400);
        }

        $country_types = $packingLists->pluck('country_type')->unique()->values();
        if ($country_types->count() > 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'All packing lists must belong to the same country'
            ], 400);
        }

        $ship_tos = $packingLists->pluck('ship_to')->unique()->values();
        if ($ship_tos->count() > 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'All packing lists must belong to the same ship to'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $ref_no = UsOrderPackingList::withTrashed()->max('ref_no');
            $max_ref_no = ($ref_no + 1);

            $packing_list = new UsOrderPackingList();
            $packing_list->customer_id = $customerId;
            $packing_list->country_type = $country_types->first();
            $packing_list->ship_to = $ship_tos->first();
            $packing_list->ref_no = $max_ref_no;
            $packing_list->date = date('Y-m-d');
            $packing_list->save();

            foreach ($packingLists as $pl) {
                $pl->parent_id = $packing_list->id;
                $pl->save();
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Packing lists merged successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to merge packing lists: ' . $e->getMessage()
            ], 500);
        }
    }
}
