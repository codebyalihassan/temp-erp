<?php

namespace App\Http\Controllers;

use App\CombinationDetail;
use App\CountrySource;
use App\DieBoard;
use App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController;
use App\InvoicePlan;
use App\CalculateMylor;
use App\Constants\CombineFinishingIds;
use App\Models\ActiveScope;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\Facility;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrderImg;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Models\UsOrderPackingList;
use App\Models\WhatsappGroup;
use App\MylorBagsCombination;
use App\MylorRange;
use App\OrderSkuName;
use App\PendingApproval;
use App\ProjectCalculation;
use App\Traits\odoo;
use App\Traits\order;
use App\Traits\ProductionFlowSynchronization;
use App\UsOrderPackingListOrder;
use Barryvdh\DomPDF\Facade as PDF;
use Barryvdh\DomPDF\Facade\Pdf as BarryvdhPDF;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\UsCustomerOrder;
use App\Models\WorkOrderChase;
use App\Mold;
use App\Pdf as AppPdf;
use App\Services\InventoryService;
use App\Traits\GenerateEncodedToken;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class CompleteOrderPortalController extends Controller
{
    use order, odoo, GenerateEncodedToken, ProductionFlowSynchronization;
    public $inventoryService;
    private $tabs = ["in_process", "partial_shipment", "complete_shipment", "send_to_odoo", "linked_pending", "hold"];

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function index(Request $request)
    {

        $countries = ["", "pakistan", "china", "usa"];
        $tabs = $this->tabs;
        return view('vendor.voyager.portal_customer_order.browse', compact('tabs', 'countries'));
    }

    public function show(Request $request, $id)
    {
        if ($request->pdf == 1) {

            $order = UsCustomerOrder::with("detail", "qc_view", "sale_represent", "customer", "inv_detail")->find($id);
            if ($order) {
                $orderNo = $order->order_ref;
                $pdf = $this->generateOrderPdf($order);
                return $pdf->stream("$orderNo.pdf");
            }
            return redirect()->back()->with(['message' => 'Order Not found', 'alert-type' => 'error']);
        } else {
            $orders = UsCustomerOrder::whereIn('id', [$id])->get();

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
                        $newproduct[$key1] = $single . " || " . $qtys[$key1];
                        $single = str_replace("-", " ", $single);

                        if (@$productall[$single]) {
                            $productall[$single] = $productall[$single] + ($qtys[$key1] * $dt->no_of_ctn);
                        } else {
                            $productall[$single] = $qtys[$key1] * $dt->no_of_ctn;
                        }

                        $sku_space_removed = str_replace(array(' ', '-'), '', $orignal_sku);
                        $skuAllSpaceRemoved = array_map(function ($value) {
                            return str_replace(array(' ', '-'), '', $value);
                        }, json_decode($order->sku_name));


                        if (@$summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$single]) {

                            if (in_array($sku_space_removed, $skuAllSpaceRemoved)) {

                                $summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$single] = @$summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$single] + ($qtys[$key1] * $dt->no_of_ctn);
                            }
                        } else {
                            if (in_array($sku_space_removed, $skuAllSpaceRemoved)) {
                                $summary[$order->order_ref][$order->order_takingDetail[0]->job_name][$single] = $qtys[$key1] * $dt->no_of_ctn;
                            }
                        }
                    }
                }
            }
        }
    }

    protected
    function generateOrderPdf($order)
    {
        $order_detail = json_decode($order->inv_detail->json);

        //Category
        switch ($order_detail->type) {
            case 1:
                $name = "Boxes";
                $img = "https://erp.print247.us/img/img/box1.jpg";
                break;
            case 2:
                $name = "Myler Bag";
                $img = "https://erp.print247.us/img/img/box2.jpg";
                break;
            default:
                $filetype = FileType::find($order_detail->type);
                $name = @$filetype->name;
                $img = asset('storage/' . @$filetype->image);
                break;
        }
        $category = ["name" => $name, "img" => $img];

        //type
        $typeImg = $order_detail->us_orderdel_img;
        $dimensionsValue = json_decode($order_detail->dimension);
        $dimensionsName = json_decode($typeImg->dimension_name);
        $type["dimensions"] = array_combine($dimensionsName, $dimensionsValue);
        $type["img"] = asset('storage/' . $typeImg->name);
        $type["name"] = $typeImg->img_name;

        //SKUs
        $sku_name = json_decode($order_detail->sku_name);
        $sku_qty = json_decode($order->sku_qty);
        $skus = [];
        foreach ($sku_name as $key => $s_name) {
            $skus[(($key + 1) . "--- ") . $s_name] = $sku_qty[$key];
        }

        //processing detail
        $processing = [];
        $order_detail_type = $order_detail->type;
        if (in_array($order_detail_type, [1, 4])) {
            $first = json_decode(@$order_detail->first);
            $glass = json_decode(@$order_detail->glass);
            $bossing = json_decode(@$order_detail->bossing);
            $cut = json_decode(@$order_detail->cut);
            $pasting = json_decode(@$order_detail->pasting);
            $extra_finishes = json_decode(@$order_detail->extra_finishes);

            $cut = is_array($cut) ? $cut : (!empty($cut) ? [$cut] : []);
            $bossing = is_array($bossing) ? $bossing : (!empty($bossing) ? [$bossing] : []);
            $extra_finishes = is_array($extra_finishes) ? $extra_finishes : (!empty($extra_finishes) ? [$extra_finishes] : []);
            $extra_finishes = array_merge($cut, $bossing, $extra_finishes);

            $processing["Material"] = $order->detail->material->product_name;
            $processing["Processing Colors"] = implode(", ", $first);
            $processing["Finishes"] = implode(", ", $glass);
            $processing["Extra Finishes"] = implode(", ", $extra_finishes);
            $processing["Standard Process"] = is_array($pasting) ? implode(", ", $pasting) : "";
        } elseif ($order_detail_type == 2) {
            $mylor_gloss = json_decode(@$order_detail->glass);
            $mylor_extra_finishes = json_decode(@$order_detail->extra_finishes);

            $processing["Material"] = $order->detail->material->product_name;
            $processing["array1"] = ["Zipper" => $order_detail->zipper, "Thickness" => $order_detail->thickness_micro];
            $processing["array2"] = ["Finishes" => implode(", ", $mylor_gloss), "Extra Finishes" => is_array($mylor_extra_finishes) ? implode(", ", $mylor_extra_finishes) : ""];
            $processing["array3"] = ["Tear Notch" => @$order_detail->tear_notch == 1 ? "Yes" : "No", "Hang Hole" => @$order_detail->hanghole == 1 ? "Yes ({$order_detail->hole})" : "No"];
        } elseif ($order_detail_type == 3) {

            $first = json_decode($order_detail->first);
            $glass = json_decode($order_detail->glass);
            $extra_finishes = json_decode($order_detail->extra_finishes);

            $processing["Material"] = $order->detail->material->product_name;
            $processing["array1"] = ["Direction" => $order_detail->direction, "Core Dia" => $order_detail->core_dia];
            $processing["array2"] = ["Finishes" => implode(", ", $glass), "Extra Finishes" => is_array($extra_finishes) ? implode(", ", $extra_finishes) : ""];
            $processing["Processing Color"] = implode(",", $first);
        } elseif (in_array($order_detail_type, [6, 7, 8, 9])) {

            $glass = json_decode(@$order_detail->glass);
            $bossing = json_decode(@$order_detail->bossing);
            $cut = json_decode(@$order_detail->cut);
            $extra_finishes = json_decode(@$order_detail->extra_finishes);

            $cut = is_array($cut) ? $cut : [$order_detail->cut];
            $bossing = is_array($bossing) ? $bossing : [$order_detail->bossing];
            $glass = is_array($glass) ? $glass : (!empty($glass) ? [$glass] : []);
            $extra_finishes = is_array($extra_finishes) ? $extra_finishes : (!empty($extra_finishes) ? [$extra_finishes] : []);
            $extra_finishes = array_merge($cut, $bossing, $extra_finishes, $glass);

            $key = $order_detail_type == 9 ? "Size" : "Finishes";
            $processing[$key] = implode(",", array_merge($cut, $bossing, $extra_finishes, $glass));
        }
        $artwork_link = "https://approve.print247.us/test-pdf/{$order->qc_view->serial}";

        $packing_lists = UsOrderPackingList::withCount("cartons")->with("cartons")->withSum('packingDetail', 'no_of_ctn')->where("order_id", "like", "%{$order->id}%")->get();

        return BarryvdhPDF::loadView('vendor.voyager.portal_complete_order.pdf', compact("order", "order_detail", "category", "type", "skus", "processing", "artwork_link", "packing_lists"));
    }


    public function viewImages($id)
    {
        $order = UsCustomerOrder::find($id);
        $isSingleDetail = $order->invoice->estimate_detail->count() == 1;
        if($isSingleDetail){
            $invoiceId = $order->inv_no;
            dd($invoiceId->details);
        }else{
            $queryDetail = $order->queryDetail->main;
        }
        dd($isSingleDetail);
        dd($order->queryDetail->main);
        if (!$order) {
            return redirect()->back()->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        $project = InvoicePlan::with("layouts")->find($order->plan_id);
        if (!$project) {
            return redirect()->back()->with(['message' => 'Plan Not Found', 'alert-type' => 'error']);
        }
        return view('vendor.voyager.query-plans.view-images', compact("project", "order"));
    }

    public function downloadCF2Image(Request $request)
    {
        $url = $request->url;
        $storagePosition = strpos($url, 'storage');
        if ($storagePosition !== false) {
            $filePath = substr($url, $storagePosition + 8);
            $lastDotPosition = strrpos($filePath, '.');
            if ($lastDotPosition !== false) {
                $filePath = substr($filePath, 0, $lastDotPosition);
                $filePath .= "_Die.cf2";
                $filePath = storage_path("app/public") . "/" . $filePath;
                if (file_exists($filePath)) {
                    return response()->download($filePath);
                }
            }
        }
        return redirect()->back()->with(['message' => 'File not found', 'alert-type' => 'error']);
    }

    public function markAsDelivered($id)
    {
        abort_unless(checkUserRoles('developer'), 403);

        $order = UsCustomerOrder::findOrFail($id);
        $order->is_delivered = 1;
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Order marked as delivered successfully.',
        ]);
    }

    public function changeFlag(Request $request, $id, $country)
    {
        $countryArr = compact('country');
        $validator = Validator::make($countryArr, [
            'country' => 'required|exists:country_sources,id',
        ]);
        if ($validator->fails()) {
            return ['message' => 'Country not found', 'status' => 'error'];
        }
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return ['message' => 'Order not found', 'status' => 'error'];
        }
        $countrySource = CountrySource::find($country);
        if ($request->is_request == 1) {
            $approval = new PendingApproval();
            $approval->module = "order";
            $approval->module_id = $id;
            $approval->module_ref_no = $order->order_ref;
            $approval->user_id = Auth::user()->id;
            $approval->status_name = "Flag Change";
            $approval->status = 0;
            $approval->comments = "Change Flag To {$countrySource->name}\n".$request->comments;
            $approval->request_url = "/admin/portal-complete-orders/$id/change-flag/$country";
            $approval->request_method = "POST";
            $approval->request_payload = json_encode(["is_change_flag" => 1]);
            $approval->approval_sequence = json_encode(["it_department"]);
            $approval->current_step = 0;
            $approval->customer_id = $order->customer_id;
            $approval->save();
            return ['message' => 'Request Generated Successfully', 'status' => 'success'];
        } elseif ($request->is_change_flag == 1) {
            $order->country = $country;
            $order->save();
            return ['message' => 'Status Changed Successfully', 'status' => 'success'];
        } else {
            return ['message' => 'Illegal activity Performed', 'status' => 'error'];
        }
    }

    public function requestAddressChange(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return ['message' => 'Order not found', 'status' => 'error'];
        }
        $pendingApproval = PendingApproval::where('module', 'order')->where('module_id', $id)->where('status', 0)->first();
        if ($pendingApproval) {
            return ['message' => 'Request already initiated', 'status' => 'error'];
        }
        $approvalRoles = $order->country == 3 ? 'approve-usa-address-change' : 'approve-china-address-change';
        $pendingApproval = new PendingApproval();
        $pendingApproval->module = 'order';
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::user()->id;
        $pendingApproval->status_name = 'Address Change';
        $pendingApproval->status = 0;
        $pendingApproval->comments = $request->reason;
        $pendingApproval->request_url = '/admin/change-address-post/order/' . $id;
        $pendingApproval->request_method = 'POST';
        $pendingApproval->request_payload = json_encode(["address_id" => $request->new_address_id]);
        $pendingApproval->customer_id = $order->customer_id;
        $pendingApproval->approval_roles = $approvalRoles;
        $pendingApproval->approval_sequence = json_encode([$approvalRoles]);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();
        return ['message' => 'Address change request sent successfully', 'status' => 'success'];
    }

    public function getTableData(Request $request)
    {
        // dd($request->all());
        $tab = $request->input('tab', 'completed');
        $subTab = $request->input('subTab');
        $isAllTab = (string) $subTab === 'all';
        $isLinkedPendingTab = (string) $subTab === '4';
        $isHoldTab = (string) $subTab === '5';

        $customer = (int)$request->input('customer', 0);
        $saleRep = (int)$request->input('sale_rep', 0);
        $countryId = is_numeric($request->input('country')) ? (int) $request->input('country') : 0;
        $product = $request->input('product', 'all');
        if (is_string($product) && substr(trim($product), 0, 1) === '[') {
            $decoded = json_decode($product, true);
            $product = is_array($decoded) ? ($decoded[0] ?? 'all') : $product;
        }
        $productId = ($product && $product !== 'all') ? (int) $product : 0;
        $typeFilter = 'all';
        if (checkUserRoles('developer')) {
            $typeFilter = trim((string) $request->input('type_filter', 'all'));
            if ($typeFilter === '' || $typeFilter === 'all' || !DB::table('file_types')->where('type', $typeFilter)->exists()) {
                $typeFilter = 'all';
            }
        }
        $facilityFilter = $request->input('facility', 'all');
        $finishIds = $this->parseFilterIdArray($request->input('finishes_filter', []));
        $materialIds = $this->parseFilterIdArray($request->input('materials_filter', []));
        $types = DB::table("file_types")->select("type", "color", "name")->get()->keyBy("type")->toArray();

        $countries = ["", "pakistan", "china", "usa"];
        $user = Auth::user();
        $new_status = $tab == "pending" ? 0 : 3;
        $dateFilters = dateFilters();
        $date = $request->date_filter ?? array_key_first($dateFilters);
        $searchWithRefNo = $request->searchWithRefNo;
        // $searchWithRefNo = "hello";

        if (!empty($searchWithRefNo) || $isLinkedPendingTab) {
            $customer = $saleRep = 0;
            $countryId = 0;
            $productId = 0;
            $typeFilter = 'all';
            $facilityFilter = 'all';
            $finishIds = [];
            $materialIds = [];
            $date = "all";
        }
        // dd($date,$customer,$saleRep,$searchWithRefNo,$tab);
        if ($date === 'custom') {
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            if ($fromDate && $toDate && strtotime($toDate) >= strtotime($fromDate)) {
                $dateRange = [Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'), Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s')];
            } else {
                $dateRange = $dateFilters[array_key_first($dateFilters)];
            }
        } else {
            $dateRange = $dateFilters[$date] ?? $dateFilters[array_key_first($dateFilters)];
        }
        $additionalRelationsForDev = [];
        if(checkUserRoles('developer')){
        $additionalRelationsForDev = [
            'sku_name_all:id,order_id,name',
        ];
        }
        // dd($date,$dateRange);
        $order_takings = UsCustomerOrder::with(array_merge([
            'sale_represent:id,name,color,whatsapp',
            'inv_detail:id,invoice_id,plan_name,json,type',
            'invoice:id,po_num,date,total,payment_status,odoo_id',
            'invoice.customer_payment_status_detail:id,invoice_id,amount,payment_head_id',
            'invoice.customer_payment_status_detail.paymentHead:id,is_verified',
            'invoice.querymain:id,job_date,ref_order_id,project_id,linked_supervisor_quote_id',
            'invoice.querymain.project:id,project_no,serial',
            'invoice.querymain.linkedSupervisorQuote:id,ref_order_id,job_date,linked_supervisor_quote_id',
            'shareApprove:id,serial,status,ap_status',
            'order_takingDetail:id,us_customer_order_id,job_name',
            'customer:id,company_name,terms,sale_representative,bd_id,bd_edit',
            'approveByUser:id,name',
            'siblings:id,inv_no,new_status',
            'facility:id,name',
        ], $additionalRelationsForDev))
            ->withCount([
                'siblings as approved_orders_count' => function ($q) {
                    $q->where('new_status', 3);
                },
                'siblings'
            ])

            // ->select('id','ref_order_id','job_date','sale_representative_id','customer_id','invoice_detail_id','type','new_status','pdf_id','nfc_file','country')
            ->where('type', 5)
            ->where('new_status', $new_status);

        
        if (!$isLinkedPendingTab) {
            $order_takings = $order_takings->whereBetween("job_date", $dateRange);
        }
        // ddWithUserId(43,(clone $order_takings)->where("ref_order_id","13602")->first());

        
        if ((!checkUserRoles("it_department") || (int) $request->input('hide_testing', 0) === 1) && $user->id != 10) {
            $order_takings = $order_takings->whereNotIn('sale_rep', [10]);
        }


        if (@$_REQUEST["order_refs"]) {
            $order_refs = explode(",", $_REQUEST["order_refs"]);
            $order_takings = $order_takings->whereIn('ref_order_id', $order_refs);
        }


        // Sales, and BD users who are not admin/accountant/order viewers,
        // see every order where they are the sale rep or the customer's sale rep / bd_id.
        $limitToOwnOrders = checkUserRoles('sales')
            || (checkUserRoles('bd') && !checkUserRoles('admin', 'supervisor', 'accountant', 'order_view'));
        if ($limitToOwnOrders && !checkUserRoles('sale-head')) {
            $saleRep = 0;
        }

        if (!$isLinkedPendingTab) {
            if ($customer > 0) {
                $order_takings = $order_takings->where('customer_id', $customer);
            }
            if ($saleRep > 0) {
                $order_takings = $order_takings->where('sale_rep', $saleRep);
            }
            if ($productId > 0) {
                $order_takings = $order_takings->where('image', $productId);
            }
            if ($typeFilter !== 'all') {
                $order_takings = $order_takings->whereHas('inv_detail', function ($detail) use ($typeFilter) {
                    $detail->where('type', $typeFilter);
                });
            }
            if ($facilityFilter === 'none') {
                $order_takings = $order_takings->where(function ($q) {
                    $q->whereNull('facility_id')->orWhere('facility_id', 0);
                });
            } elseif (is_numeric($facilityFilter) && (int) $facilityFilter > 0) {
                $order_takings = $order_takings->where('facility_id', (int) $facilityFilter);
            }
            if ($countryId > 0) {
                $order_takings = $order_takings->where('country', $countryId);
            }
            if (!empty($materialIds)) {
                $order_takings = $order_takings->where(function ($q) use ($materialIds) {
                    $q->whereHas('detail', function ($detail) use ($materialIds) {
                        $detail->whereIn('board_id', $materialIds);
                    })->orWhereHas('order_takingDetail', function ($detail) use ($materialIds) {
                        $detail->whereIn('board_id', $materialIds);
                    });
                });
            }
            if (!empty($finishIds)) {
                $order_takings = $order_takings->where(function ($q) use ($finishIds) {
                    $q->whereExists(function ($exists) use ($finishIds) {
                        $exists->select(DB::raw(1))
                            ->from('us_customer_order_finishs')
                            ->whereColumn('us_customer_order_finishs.order_id', 'us_customer_order.id')
                            ->whereIn('us_customer_order_finishs.finish_id', $finishIds);
                    })->orWhereHas('inv_detail.query_detail.all_finishing', function ($fq) use ($finishIds) {
                        $fq->whereIn('finishing_id', $finishIds);
                    })->orWhereHas('inv_detail', function ($jsonQ) use ($finishIds) {
                        $jsonQ->where(function ($likeQ) use ($finishIds) {
                            foreach ($finishIds as $finishId) {
                                $likeQ->orWhere('json', 'like', '%"finishing_id":' . (int) $finishId . '%')
                                    ->orWhere('json', 'like', '%"finishing_id": "' . (int) $finishId . '"%');
                            }
                        });
                    });
                });
            }
        }
        
        if ($limitToOwnOrders) {
            $userIds = [(int) Auth::id()];
            $saleRepCustomer_ids = getSaleOrBdCustomerIds($userIds);
            $order_takings = $order_takings->where(function ($query) use ($userIds, $saleRepCustomer_ids) {
                $query->whereIn('sale_rep', $userIds);
                if (!empty($saleRepCustomer_ids)) {
                    $query->orWhereIn('customer_id', $saleRepCustomer_ids);
                }
            });
        }
        if ($tab == "pending") {
            if (checkUserRoles('biotech_designer')) {
                $order_takings->where('shipment_status', 1)->where('country', 1);
            }
        } else {
            
        // ddWithUserId([43,75],(clone $order_takings)->count());
            // if (checkUserRoles('pre_press')) {
            //     $order_takings = $order_takings->orWhereHas('shareApprove', function ($q) {
            //         $q->where('ap_status', 2);
            //     })->where('country', 1);
            // }
            
        }


        $baseQuery = clone $order_takings;
        $linkedPendingQuoteIds = $this->linkedPendingQuoteIds($new_status);
        $allCount = (clone $baseQuery)->count();

        $counts = [
            $request->subTab == 0 ? 1 : 0,
            $request->subTab == 1 ? 1 : 0,
            $request->subTab == 2 ? 1 : 0,
            $request->subTab == 3 ? 1 : 0,
            $request->subTab == 4 ? 1 : 0,
            $request->subTab == 5 ? 1 : 0,
        ];

        if ($subTab !== null) {
            $notOnHold = function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNull('on_hold')->orWhere('on_hold', 0);
                });
            };
            $inProcess = function ($q) {
                $q->where('ship_status', 0)->whereRaw('IFNULL(production_not_ship, 0) = 0');
            };
            // Not yet sent to Odoo (ready / partial / complete / produced-no-ship)
            $completeShipment = function ($q) {
                $q->whereNull('odoo_id_new')
                    ->where(function ($inner) {
                        $inner->whereIn('ship_status', [1, 2, 3])
                            ->orWhere(function ($q2) {
                                $q2->whereRaw('IFNULL(production_not_ship, 0) = 1')
                                    ->where('ship_status', 0);
                            });
                    });
            };

            $counts = [
                (clone $baseQuery)->where($notOnHold)->where($inProcess)->count(),
                // Partial: still partial, already posted to Odoo (unsent partials live under Complete Shipment)
                (clone $baseQuery)->where($notOnHold)->where('ship_status', 1)->whereNotNull('odoo_id_new')->count(),
                (clone $baseQuery)->where($notOnHold)->where($completeShipment)->count(),
                (clone $baseQuery)->where($notOnHold)->whereIn('ship_status', [2, 3])->whereNotNull('odoo_id_new')->count(),
                $this->applyLinkedPendingConstraint(clone $baseQuery, $linkedPendingQuoteIds)->count(),
                (clone $baseQuery)->where('on_hold', 1)->count(),
            ];

            if (!$isAllTab) {
                if ($isHoldTab) {
                    $order_takings = $order_takings->where('on_hold', 1);
                } elseif ($isLinkedPendingTab) {
                    $order_takings->where($notOnHold);
                    $order_takings = $this->applyLinkedPendingConstraint($order_takings, $linkedPendingQuoteIds);
                } elseif ((string) $subTab === '2') {
                    $order_takings = $order_takings
                        ->where($notOnHold)
                        ->where($completeShipment);
                } elseif ((string) $subTab === '3') {
                    // Sent to Odoo (tab label: send_to_odoo)
                    $order_takings = $order_takings
                        ->where($notOnHold)
                        ->whereIn('ship_status', [2, 3])
                        ->whereNotNull('odoo_id_new');
                } elseif ((string) $subTab === '0') {
                    $order_takings = $order_takings
                        ->where($notOnHold)
                        ->where('ship_status', 0)
                        ->whereRaw('IFNULL(production_not_ship, 0) = 0');
                } elseif ((string) $subTab === '1') {
                    $order_takings = $order_takings
                        ->where($notOnHold)
                        ->where('ship_status', 1)
                        ->whereNotNull('odoo_id_new');
                } else {
                    $order_takings = $order_takings
                        ->where($notOnHold)
                        ->where('ship_status', $subTab);
                }
            }
            // All tab: keep full base query (no ship_status / hold / linked filter)
        }

        if (!empty($searchWithRefNo) && !$isLinkedPendingTab && !$isHoldTab) {
            $order_takings = searchWithRefNo($order_takings, 'ref_order_id', 'job_date', $searchWithRefNo);
        }

        $recordsTotal = (clone $order_takings)->count();
        $dataTableSearch = trim((string) $request->input('search.value', ''));
        if ($dataTableSearch !== '') {
            $this->applyPortalDataTableSearch($order_takings, $dataTableSearch);
        }
        $recordsFiltered = (clone $order_takings)->count();

        $this->applyPortalDataTableOrder($order_takings, $request);
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 50);
        $length = $length === -1 ? 500 : max(10, min($length, 500));
        $order_takings = $order_takings->skip($start)->take($length)->get();
        $currentTimestamp = time();
        $twentyFourHoursAgo = $currentTimestamp - 86400;

        $packingListOrders = UsOrderPackingListOrder::query()
            ->whereIn('order_id', $order_takings->pluck('id')->all())
            ->get(['order_id', 'packing_list_id'])
            ->groupBy('order_id');
        $packingListRelations = [
            \App\Models\UsShipmentTracking::pivotReady()
                ? 'us_shipment:id,ship_date'
                : 'firstShipment:id,packing_id,ship_date',
        ];
        if (checkUserRoles('developer')) {
            $packingListRelations[] = 'packingDetail:id,us_packing_list_id,no_of_ctn';
            $packingListRelations[] = 'packingDetail.skus:id,detail_id,sku_id,qty,no_of_ctn';
        }
        $packingLists = UsOrderPackingList::query()
            ->with($packingListRelations)
            ->whereIn('id', $packingListOrders->flatten()->pluck('packing_list_id')->unique()->all())
            ->get(['id', 'ref_no'])
            ->keyBy('id');
        $orderIdsWithPackingList = $packingListOrders->keys()->all();

        foreach ($order_takings as $order) {
            $orderPackingLists = $packingListOrders->get($order->id, collect())
                ->map(function ($mapping) use ($packingLists) {
                    return $packingLists->get($mapping->packing_list_id);
                })
                ->filter()
                ->values();
            $order->setRelation('packingLists', $orderPackingLists);
        }

        $pendingApprovals = PendingApproval::query()
            ->where('status', 0)
            ->where('module', 'order')
            ->whereIn('status_name', [
                'Flag Change',
                'Address Change',
                'Approve Shipment',
                'Hold Order',
                'Unhold Order',
                'Payment Deferred',
            ])
            ->get(['module_id', 'status_name'])
            ->groupBy('status_name');
        $pendingApprovalIds = function (string $statusName) use ($pendingApprovals): array {
            return $pendingApprovals->get($statusName, collect())->pluck('module_id')->all();
        };
        $pending_approval_ids_for_flag_change = $pendingApprovalIds('Flag Change');
        $pending_approval_ids_for_addressChange = $pendingApprovalIds('Address Change');
        $pending_approval_ids_for_approve_shipment = $pendingApprovalIds('Approve Shipment');
        $pending_approval_ids_for_hold = $pendingApprovalIds('Hold Order');
        $pending_approval_ids_for_unhold = $pendingApprovalIds('Unhold Order');
        $pending_approval_ids_for_prod_not_ship = PendingApproval::where("status", 0)->where("module", "order")->where("status_name", "Produced – No Shipment")->pluck("module_id")->toArray();
        $pending_approval_ids_for_without_payment = $pendingApprovalIds('Payment Deferred');


        $linkedQuoteRefs = \App\Models\UsCustomerOrderLastest::query()
            ->whereIn('id', $linkedPendingQuoteIds)
            ->get(['id', 'ref_order_id', 'job_date'])
            ->mapWithKeys(function ($quote) {
                return [$quote->id => $quote->order_ref];
            });

        $order_takings = $order_takings->map(function ($order) use ($twentyFourHoursAgo, $pending_approval_ids_for_addressChange, $orderIdsWithPackingList, $linkedQuoteRefs) {

            $order->has_packing_list = in_array($order->id, $orderIdsWithPackingList, true);

            $order->showReverseButton =
                $order->new_status == 3 && $order->ship_status == 0 && $order->enable_reverse == 1
                && empty($order->production_not_ship)
                && empty($order->on_hold)
                && !in_array($order->id, $pending_approval_ids_for_addressChange) &&
                (
                    is_null($order->we_chat_sent_time) ||
                    strtotime($order->we_chat_sent_time) > $twentyFourHoursAgo
                ) && hasRecordAccess($order->sale_rep, $order->customer);

            $linkedQuoteId = optional(optional($order->invoice)->querymain)->linked_supervisor_quote_id;
            $order->linked_quote_not_in_production = $linkedQuoteId && $linkedQuoteRefs->has($linkedQuoteId)
                ? ['quote_id' => $linkedQuoteId, 'quote_ref' => $linkedQuoteRefs->get($linkedQuoteId)]
                : null;

            return $order;
        });

        $nfcFinishIds = CombineFinishingIds::NFC;
        $rowViewData = compact('types', 'countries', 'tab', 'pending_approval_ids_for_flag_change', 'pending_approval_ids_for_addressChange', 'pending_approval_ids_for_approve_shipment', 'pending_approval_ids_for_hold', 'pending_approval_ids_for_unhold', 'pending_approval_ids_for_prod_not_ship', 'pending_approval_ids_for_without_payment', 'user', 'nfcFinishIds');
        $columnKeys = $this->portalDataTableColumnKeys($tab);
        $data = $order_takings->map(function ($order_taking) use ($rowViewData, $columnKeys, $countries) {
            return $this->renderPortalDataTableRow($order_taking, $rowViewData, $columnKeys, $countries);
        })->values();

        return response()->json([
            'status' => 'success',
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
            'counts' => $counts,
            'all_count' => $allCount,
        ]);
    }

    protected function linkedPendingQuoteIds($newStatus = 3): array
    {
        $orders = UsCustomerOrder::query()
            ->where('type', 5)
            ->where('new_status', $newStatus)
            ->when(
                checkUserRoles('sales') || (checkUserRoles('bd') && !checkUserRoles('admin', 'supervisor', 'accountant', 'order_view')),
                function ($query) {
                    $userIds = getChildSaleRepIds();
                    if (checkUserRoles('bd') && !checkUserRoles('sales', 'sale-head')) {
                        $userIds = [(int) Auth::id()];
                    }
                    $customerIds = getSaleOrBdCustomerIds([(int) Auth::id()]);
                    $query->where(function ($inner) use ($userIds, $customerIds) {
                        $inner->whereIn('sale_rep', $userIds);
                        if (!empty($customerIds)) {
                            $inner->orWhereIn('customer_id', $customerIds);
                        }
                    });
                }
            )
            ->whereHas('invoice.querymain', function ($query) {
                $query->whereNotNull('linked_supervisor_quote_id');
            })
            ->with('invoice.querymain:id,linked_supervisor_quote_id')
            ->get(['id', 'inv_no']);

        $linkedQuoteIds = $orders->pluck('invoice.querymain.linked_supervisor_quote_id')
            ->filter()
            ->unique()
            ->values();
        if ($linkedQuoteIds->isEmpty()) {
            return [];
        }

        $inProductionQuoteIds = UsCustomerOrder::query()
            ->where('type', 5)
            ->where('new_status', 3)
            ->whereHas('invoice', function ($query) use ($linkedQuoteIds) {
                $query->whereIn('po_num', $linkedQuoteIds);
            })
            ->with('invoice:id,po_num')
            ->get(['id', 'inv_no'])
            ->pluck('invoice.po_num')
            ->filter()
            ->unique();

        return $linkedQuoteIds->diff($inProductionQuoteIds)->values()->all();
    }

    protected function applyLinkedPendingConstraint($query, array $linkedQuoteIds)
    {
        if (empty($linkedQuoteIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('invoice.querymain', function ($relation) use ($linkedQuoteIds) {
            $relation->whereIn('linked_supervisor_quote_id', $linkedQuoteIds);
        });
    }

    protected function applyPortalDataTableSearch($query, string $search): void
    {
        $countryIds = collect(['pakistan' => 1, 'china' => 2, 'usa' => 3])
            ->filter(function ($id, $country) use ($search) {
                return stripos($country, $search) !== false;
            })
            ->values()
            ->all();

        $query->where(function ($searchQuery) use ($search, $countryIds) {
            searchWithRefNo($searchQuery, 'ref_order_id', 'job_date', $search);
            $searchQuery->orWhere('inv_no', 'like', '%' . $search . '%')
                ->orWhereHas('customer', function ($customer) use ($search) {
                    $customer->where('company_name', 'like', '%' . $search . '%');
                })
                ->orWhereHas('sale_represent', function ($sale) use ($search) {
                    $sale->where('name', 'like', '%' . $search . '%');
                })
                ->orWhereHas('order_takingDetail', function ($detail) use ($search) {
                    $detail->where('job_name', 'like', '%' . $search . '%');
                })
                ->orWhereHas('shareApprove', function ($approval) use ($search) {
                    $approval->where('serial', 'like', '%' . $search . '%');
                })
                ->orWhereHas('facility', function ($facility) use ($search) {
                    $facility->where('name', 'like', '%' . $search . '%');
                })
                ->orWhereHas('invoice', function ($invoice) use ($search) {
                    $invoice->where('id', 'like', '%' . $search . '%')
                        ->orWhere('po_num', 'like', '%' . $search . '%');
                })
                ->orWhereHas('invoice.querymain.project', function ($project) use ($search) {
                    $project->where('project_no', 'like', '%' . $search . '%');
                });

            if (!empty($countryIds)) {
                $searchQuery->orWhereIn('country', $countryIds);
            }
        });
    }

    protected function applyPortalDataTableOrder($query, Request $request): void
    {
        $columnIndex = (int) $request->input('order.0.column', -1);
        $columnKey = $columnIndex >= 0
            ? $request->input('columns.' . $columnIndex . '.data')
            : null;
        $direction = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $columns = [
            'order' => 'ref_order_id',
            'date' => 'job_date',
            'country' => 'country',
            'type' => 'image',
        ];

        if ($columnKey && isset($columns[$columnKey])) {
            $query->orderBy($columns[$columnKey], $direction);
        } else {
            $query->orderBy('job_date', 'desc');
        }
        $query->orderBy('id', 'desc');
    }

    protected function portalDataTableColumnKeys(string $tab): array
    {
        $columns = ['representative', 'order', 'project', 'query', 'invoice', 'artwork', 'name'];
        if (checkUserRoles('developer')) {
            $columns[] = 'dimensions';
            $columns[] = 'total_qty';
        }
        $columns = array_merge($columns, ['company', 'machine', 'date', 'status']);
        if ($tab === 'pending') {
            $columns[] = 'shipment_status';
        } else {
            $columns[] = 'country';
            if (checkUserRoles('facility-select-on-order', 'admin', 'developer')) {
                $columns[] = 'facility';
            }
        }

        return array_merge($columns, ['type', 'weight', 'approve_by', 'odoo_id', 'actions']);
    }

    protected function renderPortalDataTableRow($order, array $viewData, array $columnKeys, array $countries): array
    {
        $html = view('vendor.voyager.portal_customer_order.tr', array_merge($viewData, [
            'order_taking' => $order,
        ]))->render();
        $cells = $this->extractPortalTableCells($html);
        $cells = array_slice(array_pad($cells, count($columnKeys), ''), 0, count($columnKeys));
        $row = array_combine($columnKeys, $cells);

        $jobName = $order->order_takingDetail->pluck('job_name')->filter()->implode(', ');
        $row['DT_RowAttr'] = [
            'data-export-order-no' => (string) $order->order_ref,
            'data-export-date' => $order->job_date ? date('m-d-Y', strtotime($order->job_date)) : '',
            'data-export-job-name' => $jobName,
            'data-export-company' => (string) optional($order->customer)->company_name,
            'data-export-country' => ucfirst($countries[$order->country] ?? (string) $order->country),
            'data-export-status' => trim(strip_tags((string) getOrderStatus($order))),
        ];

        if (!empty($order->linked_quote_not_in_production)) {
            $row['DT_RowClass'] = 'linked-quote-pending-production';
            $row['DT_RowAttr']['style'] = 'background-color: #fff3cd;';
            $row['DT_RowAttr']['title'] = 'Linked quote '
                . $order->linked_quote_not_in_production['quote_ref']
                . ' is not yet in Production';
        }

        return $row;
    }

    protected function extractPortalTableCells(string $rowHtml): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument('1.0', 'UTF-8');
        $document->loadHTML(
            '<?xml encoding="UTF-8"><table><tbody>' . $rowHtml . '</tbody></table>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        $row = $document->getElementsByTagName('tr')->item(0);
        $cells = [];
        if ($row) {
            foreach ($row->childNodes as $node) {
                if ($node instanceof \DOMElement && strtolower($node->tagName) === 'td') {
                    $innerHtml = '';
                    foreach ($node->childNodes as $child) {
                        $innerHtml .= $document->saveHTML($child);
                    }
                    $cells[] = $innerHtml;
                }
            }
        }
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $cells;
    }

    public function getShipmentAddress($id)
    {
        $order = UsCustomerOrder::with('shipment_address')->find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found'
            ], 404);
        }

        if (!$order->shipment_address) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shipment address not found for this order'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $order->shipment_address
        ]);
    }

    public function getMultipleShipmentAddresses($id)
    {
        $order = UsCustomerOrder::with('shipment_address')->find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found',
            ], 404);
        }

        if ((int) $order->shipping_id > 0) {
            ensureOrderShipmentAddress((int) $order->id, (int) $order->shipping_id);
        }

        $pivotRows = DB::table('order_shipment_addresses')
            ->where('order_id', $order->id)
            ->orderBy('id')
            ->get(['shipment_id', 'percentage', 'qty', 'price']);

        $selectedIds = $pivotRows
            ->pluck('shipment_id')
            ->map(fn ($value) => (int) $value)
            ->values()
            ->all();

        if (empty($selectedIds) && (int) $order->shipping_id > 0) {
            $selectedIds = [(int) $order->shipping_id];
        }

        $orderQty = $this->resolvePortalOrderQty($order);
        $selectedShipments = [];
        foreach ($pivotRows as $pivotRow) {
            $shipmentId = (int) $pivotRow->shipment_id;
            $percentage = $pivotRow->percentage !== null ? (float) $pivotRow->percentage : null;
            $qty = $pivotRow->qty !== null ? (float) $pivotRow->qty : null;
            if ($percentage === null && count($selectedIds) === 1 && $shipmentId === (int) ($order->shipping_id ?: $selectedIds[0] ?? 0)) {
                $percentage = 100.0;
                $qty = $orderQty;
            }
            $selectedShipments[] = [
                'shipment_id' => $shipmentId,
                'percentage' => $percentage,
                'qty' => $qty,
                'price' => $pivotRow->price !== null ? (float) $pivotRow->price : null,
            ];
        }

        if (empty($selectedShipments) && !empty($selectedIds)) {
            foreach ($selectedIds as $index => $shipmentId) {
                $selectedShipments[] = [
                    'shipment_id' => (int) $shipmentId,
                    'percentage' => count($selectedIds) === 1 ? 100.0 : null,
                    'qty' => count($selectedIds) === 1 ? $orderQty : null,
                    'price' => null,
                ];
            }
        }

        $customerAddresses = CustomerShipTo::where('customer_id', $order->customer_id)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(function ($address) {
                return [
                    (string) $address->id => $address->complete_address,
                ];
            })
            ->all();

        $primaryId = (int) ($order->shipping_id ?: ($selectedIds[0] ?? 0));
        $primaryLabel = $customerAddresses[(string) $primaryId]
            ?? optional($order->shipment_address)->complete_address
            ?? 'No primary shipment address';

        return response()->json([
            'status' => 'success',
            'data' => [
                'order_id' => $order->id,
                'order_no' => $order->order_ref,
                'customer_id' => $order->customer_id,
                'order_qty' => $orderQty,
                'primary_shipment_id' => $primaryId,
                'primary_shipment_label' => $primaryLabel,
                'selected_shipment_ids' => $selectedIds,
                'selected_shipments' => $selectedShipments,
                'addresses' => $customerAddresses,
            ],
        ]);
    }

    public function saveMultipleShipmentAddresses(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found',
            ], 404);
        }

        $statusName = 'Multiple Shipment Addresses';
        $approvalSequence = ['developer', 'it_department'];
        $orderQty = $this->resolvePortalOrderQty($order);

        // Final / step approval from Pending Approvals UI.
        if ((int) $request->input('is_approve') === 1) {
            $pendingApproval = PendingApproval::where('module', 'order')
                ->where('module_id', $id)
                ->where('status', 0)
                ->where('status_name', $statusName)
                ->orderByDesc('id')
                ->first();

            if (!$pendingApproval) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pending approval request not found.',
                ], 404);
            }

            $sequence = json_decode($pendingApproval->approval_sequence, true) ?: $approvalSequence;
            $currentStep = (int) ($pendingApproval->current_step ?? 0);
            $currentRole = $sequence[$currentStep] ?? null;

            if (!$currentRole || !checkUserRoles('admin', $currentRole)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You are not authorized to approve this step.',
                ], 403);
            }

            $approvedIds = json_decode($pendingApproval->approved_by ?? '[]', true);
            if (!is_array($approvedIds)) {
                $approvedIds = [];
            }
            $approvedIds[] = Auth::id();
            $pendingApproval->approved_by = json_encode(array_values(array_unique(array_filter($approvedIds))));
            $pendingApproval->action_by = Auth::id();

            // Intermediate step (developer): advance to it_department without syncing.
            if ($currentStep < count($sequence) - 1) {
                $pendingApproval->current_step = $currentStep + 1;
                $pendingApproval->status = 0;
                $pendingApproval->save();

                return response()->json([
                    'status' => 'error',
                    'key' => 'new_layer',
                    'message' => 'Approved by developer. Sent to IT Department.',
                    'new_message' => 'Approved by developer. Sent to IT Department.',
                ]);
            }

            $payload = json_decode($pendingApproval->request_payload, true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $shipments = $this->normalizeShipmentSplitRows(
                $payload['shipments'] ?? [],
                (int) $order->shipping_id,
                $orderQty,
                false
            );

            if (empty($shipments)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Requested shipment splits are missing from the approval payload.',
                ], 422);
            }

            $priceMap = $request->input('shipment_prices', []);
            if (!is_array($priceMap)) {
                $priceMap = [];
            }

            $syncData = [];
            foreach ($shipments as $row) {
                $shipmentId = (int) $row['shipment_id'];
                $rawPrice = $priceMap[$shipmentId] ?? $priceMap[(string) $shipmentId] ?? null;
                if ($rawPrice === null || $rawPrice === '') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Please enter a price for every shipment address.',
                    ], 422);
                }
                if (!is_numeric($rawPrice) || (float) $rawPrice < 0) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Shipment prices must be valid non-negative numbers.',
                    ], 422);
                }

                $syncData[$shipmentId] = [
                    'percentage' => $row['percentage'],
                    'qty' => $row['qty'],
                    'price' => round((float) $rawPrice, 4),
                ];
            }

            try {
                DB::beginTransaction();

                $order->shipmentAddresses()->sync($syncData);

                $payload['shipment_prices'] = collect($syncData)
                    ->mapWithKeys(fn ($pivot, $shipmentId) => [(string) $shipmentId => $pivot['price']])
                    ->all();
                $pendingApproval->request_payload = json_encode($payload);
                $pendingApproval->save();

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                \Log::error('Multiple shipment final approve sync failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to save shipment addresses: ' . $e->getMessage(),
                ], 500);
            }

            $manualInvoice = ['invoice_id' => null, 'total' => 0.0];
            $invoiceError = null;
            try {
                $manualInvoice = $this->createManualShipmentChargesInvoice($order, $syncData);
            } catch (\Throwable $e) {
                $invoiceError = $e->getMessage();
                \Log::error('Multiple shipment manual invoice failed', [
                    'order_id' => $order->id,
                    'error' => $invoiceError,
                ]);
            }

            $savedShipments = [];
            foreach ($syncData as $shipmentId => $pivot) {
                $savedShipments[] = [
                    'shipment_id' => (int) $shipmentId,
                    'percentage' => $pivot['percentage'],
                    'qty' => $pivot['qty'],
                    'price' => $pivot['price'],
                ];
            }

            $message = $invoiceError
                ? 'Shipment addresses approved, but manual invoice failed: ' . $invoiceError
                : 'Shipment addresses approved and manual invoice created successfully.';

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => [
                    'order_id' => $order->id,
                    'shipments' => $savedShipments,
                    'manual_invoice_id' => $manualInvoice['invoice_id'] ?? null,
                    'manual_invoice_total' => $manualInvoice['total'] ?? null,
                    'invoice_error' => $invoiceError,
                ],
            ]);
        }

        $normalized = $this->normalizeShipmentSplitRows(
            $request->input('shipments', []),
            (int) $order->shipping_id,
            $orderQty,
            true
        );

        if (isset($normalized['error'])) {
            return response()->json([
                'status' => 'error',
                'message' => $normalized['error'],
            ], 422);
        }

        $shipments = $normalized;
        $orderedIds = array_values(array_map(fn ($row) => (int) $row['shipment_id'], $shipments));

        $validIds = CustomerShipTo::where('customer_id', $order->customer_id)
            ->whereIn('id', $orderedIds)
            ->pluck('id')
            ->map(fn ($value) => (int) $value)
            ->all();

        $invalid = array_diff($orderedIds, $validIds);
        if (!empty($invalid)) {
            return response()->json([
                'status' => 'error',
                'message' => 'One or more selected addresses do not belong to this customer.',
            ], 422);
        }

        $requestExists = PendingApproval::where('module', 'order')
            ->where('module_id', $id)
            ->where('status', 0)
            ->where('status_name', $statusName)
            ->first();

        if ($requestExists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Request already initiated',
            ], 400);
        }

        $addressCount = count($shipments);
        $pendingApproval = new PendingApproval();
        $pendingApproval->module = 'order';
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::id();
        $pendingApproval->status_name = $statusName;
        $pendingApproval->status = 0;
        $pendingApproval->comments = "Request to set {$addressCount} shipment address(es) for order {$order->order_ref}";
        $pendingApproval->request_url = "/admin/portal-complete-orders/{$id}/multiple-shipment-addresses";
        $pendingApproval->request_method = 'POST';
        $pendingApproval->request_payload = json_encode([
            'is_approve' => 1,
            'shipment_ids' => $orderedIds,
            'order_qty' => $orderQty,
            'shipments' => $shipments,
        ]);
        $pendingApproval->customer_id = $order->customer_id;
        $pendingApproval->approval_roles = implode(',', $approvalSequence);
        $pendingApproval->approval_sequence = json_encode($approvalSequence);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Multiple shipment address request sent for approval (Developer → IT Department).',
            'data' => [
                'order_id' => $order->id,
                'shipment_ids' => $orderedIds,
                'shipments' => $shipments,
                'pending_approval_id' => $pendingApproval->id,
            ],
        ]);
    }

    /**
     * Create a manual invoice for multi-shipment approval:
     * one line item per shipment address (shipment charges for order no: ...).
     *
     * @param  array<int, array{percentage:mixed,qty:mixed,price:float}>  $syncData
     * @return array{invoice_id:int|null,total:float}
     */
    private function createManualShipmentChargesInvoice(UsCustomerOrder $order, array $syncData): array
    {
        $shipmentIds = array_map('intval', array_keys($syncData));
        $shipTos = CustomerShipTo::whereIn('id', $shipmentIds)->get()->keyBy('id');

        $headings = [];
        $details = [];
        $quantities = [];
        $unitPrices = [];
        $lineTotals = [];
        $total = 0.0;
        $orderNo = (string) ($order->order_ref ?: $order->id);

        foreach ($syncData as $shipmentId => $pivot) {
            $price = round((float) ($pivot['price'] ?? 0), 4);
            $shipTo = $shipTos->get((int) $shipmentId);
            $addressLabel = $shipTo
                ? trim((string) ($shipTo->complete_address ?: ($shipTo->company_name ?: ('ShipTo #' . $shipmentId))))
                : ('ShipTo #' . $shipmentId);

            $headings[] = 'Shipment Charges';
            $details[] = 'Shipment charges for order no: ' . $orderNo . ' — ' . $addressLabel;
            $quantities[] = 1;
            $unitPrices[] = $price;
            $lineTotals[] = $price;
            $total += $price;
        }

        $totalRounded = round($total, 2);
        if ($headings === []) {
            return ['invoice_id' => null, 'total' => 0.0];
        }

        $payload = [
            'sale_representative_id' => $order->sale_rep,
            'customer_id' => $order->customer_id,
            'ship_to' => $order->shipping_id,
            'sale_person' => optional(Auth::user())->name ?: 'System',
            'ship_via' => null,
            'sub_total' => $totalRounded,
            'tax_per' => 0,
            'tax' => 0,
            'discount_amount' => 0,
            'total' => $totalRounded,
            'heading' => $headings,
            'detail' => $details,
            'unit_quantity' => $quantities,
            'unit_price' => $unitPrices,
            'line_total' => $lineTotals,
        ];

        /** @var UsEstimateInvoiceController $invoiceController */
        $invoiceController = app(UsEstimateInvoiceController::class);
        $invoiceId = $invoiceController->savedManualInvoice($payload);

        return [
            'invoice_id' => $invoiceId ? (int) $invoiceId : null,
            'total' => $totalRounded,
        ];
    }

    /**
     * Total order qty from portal order sku_qty JSON.
     */
    private function resolvePortalOrderQty(UsCustomerOrder $order): float
    {
        $skuQuantities = json_decode((string) $order->sku_qty, true);
        if (!is_array($skuQuantities)) {
            return 0.0;
        }

        return round(array_sum(array_map('floatval', $skuQuantities)), 4);
    }

    /**
     * Normalize shipment split rows, force primary first, recalc qty from %, require 100%.
     *
     * @param  mixed  $rows
     * @return array<int, array{shipment_id:int,percentage:float,qty:float}>|array{error:string}
     */
    private function normalizeShipmentSplitRows($rows, int $primaryId, float $orderQty, bool $strictValidate)
    {
        if (!is_array($rows)) {
            $rows = [];
        }

        $normalized = [];
        $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $shipmentId = (int) ($row['shipment_id'] ?? 0);
            if ($shipmentId < 1 || isset($seen[$shipmentId])) {
                continue;
            }
            $seen[$shipmentId] = true;
            $normalized[] = [
                'shipment_id' => $shipmentId,
                'percentage' => round((float) ($row['percentage'] ?? 0), 2),
                'qty' => isset($row['qty']) ? (float) $row['qty'] : null,
            ];
        }

        if ($primaryId > 0) {
            $withoutPrimary = array_values(array_filter($normalized, fn ($row) => (int) $row['shipment_id'] !== $primaryId));
            $primaryRow = null;
            foreach ($normalized as $row) {
                if ((int) $row['shipment_id'] === $primaryId) {
                    $primaryRow = $row;
                    break;
                }
            }
            if (!$primaryRow) {
                $primaryRow = [
                    'shipment_id' => $primaryId,
                    'percentage' => 0.0,
                    'qty' => null,
                ];
            }
            $normalized = array_merge([$primaryRow], $withoutPrimary);
        }

        if ($strictValidate) {
            if (empty($normalized)) {
                return ['error' => 'At least one shipment address is required.'];
            }
            if ($orderQty <= 0) {
                return ['error' => 'Order quantity is missing or zero; cannot split by percentage.'];
            }
            foreach ($normalized as $row) {
                if ($row['percentage'] <= 0) {
                    return ['error' => 'Each shipment address must have a percentage greater than 0.'];
                }
            }
            $percentageSum = round(array_sum(array_column($normalized, 'percentage')), 2);
            if (abs($percentageSum - 100.0) > 0.01) {
                return ['error' => 'Shipment percentages must add up to exactly 100%. Current total: ' . $percentageSum . '%.'];
            }
        }

        $count = count($normalized);
        $allocated = 0.0;
        foreach ($normalized as $index => &$row) {
            if ($index === $count - 1) {
                $row['qty'] = round(max(0, $orderQty - $allocated), 4);
            } else {
                $row['qty'] = round(($orderQty * ((float) $row['percentage']) / 100), 4);
                $allocated += $row['qty'];
            }
            $row['percentage'] = round((float) $row['percentage'], 2);
        }
        unset($row);

        return $normalized;
    }

    public function viewPdfOrderForm($id)
    {
        $orderForm = UsCustomerOrder::with('sku_name_all');
        if (@$_REQUEST['ref'] == 1) {
            $orderForm = $orderForm->where('ref_order_id', $id)->first();
        } else {
            $orderForm = $orderForm->find($id);
        }
        if (!$orderForm) {
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        if($orderForm->facility_id == null && !checkUserRoles('admin', 'order_view')){
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Facility Not Found', 'alert-type' => 'error']);
        }
        if (!$orderForm->sale_rep) {
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Sale Represent Not Found', 'alert-type' => 'error']);
        }
        $data = $orderForm;
        if (!request()->is('dynamic-order-form/*') && !canViewCustomerOrder($orderForm)) {
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }


        if (@$_REQUEST['version'] == 4) {
            // dd("test");
            $response = makeOrderFormData($orderForm->id);
            if (@$response['status'] == 'error') {
                dd($response);
                return redirect(url('admin/portal-customer-order'))->with(['message' => @$response['message'], 'alert-type' => 'error']);
            }
            $data = $response['data'];
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.portal_customer_order.pdfs.v4.index', compact('data'));
            $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
            $pdf->getDomPDF()->set_option('isRemoteEnabled', true);
            stampOrderFormPageNumbers($pdf);
            return $pdf->stream("OrderForm_{$orderForm->order_ref}.pdf");
        }
        $selectedFacility = $this->resolveSelectedFacilityLabel($orderForm);

        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        if ($orderForm->invoice_type == 1) {
            $estimate_detail_id = $orderForm->invoice_detail_id;
            $invoice_id = $orderForm->inv_detail->invoice_id;
            $invoice = Invoice::find($invoice_id);
            $order = $orderForm;
            $estimate_detail = $order->inv_detail;
            $order_data = json_decode($estimate_detail->json);
            $type = ["img" => $order_data->subcategory->img, "name" => $order_data->product->name];

            $artwork_link = "https://approve.print247.us/test-pdf/{$orderForm->qc_view->serial}";

            return view('vendor.voyager.commercial-orders.pdf', compact('artwork_link', 'type', 'order', 'customers', 'sale_represents', 'invoice', "users", 'selectedFacility'));


            $estimate_detail = $data->inv_detail;
            $order_data = json_decode($estimate_detail->json);
            $type = ["img" => $order_data->subcategory->img, "name" => $order_data->product->name];

            $artwork_link = "https://approve.print247.us/test-pdf/{$data->qc_view->serial}";

            return view('vendor.voyager.commercial-orders.pdf', compact('order', 'customers', 'sale_represents', 'invoice', "users"));
        }
        $detail = $orderForm->inv_detail->MainRfqQueryDetail;
        weight_calculate_single_detail($detail);
        if (@$detail->weight > 0) {
            $single_weight = round(@$detail->weight / 1.13, 2);
        } else {
            $single_weight = @$detail->weight;
        }


        $pdf = \App\Pdf::find($orderForm->pdf_id);
        $invoice = Invoice::with("estimate_detail.order")->find($pdf->invoice_id);
        $pdf_name = "OrderForm_" . sprintf('%04d', @$orderForm->ref_order_id) . '-' . date('y-m', strtotime(@$orderForm->job_date)) . '_' . time() . '.pdf';
        $token = $this->generateLongSafeToken($orderForm->pdf_id);
        $nfcFinishIds = CombineFinishingIds::NFC;
        // $fileVersion = @$_REQUEST['v'] ?? 1;
        $compact =  compact('single_weight', 'pdf', 'invoice', 'data', 'token', 'nfcFinishIds');
        $fileVersion = 1;
        if (@$_REQUEST['v']) {
            $fileVersion = $_REQUEST['v'];
        }
        if (@$_REQUEST['view'] == 1) {
            return view('vendor.voyager.portal_customer_order.pdfs.v' . $fileVersion . '.index', $compact);
        }
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.portal_customer_order.pdfs.v' . $fileVersion . '.index', $compact);
        $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
        $pdf->getDomPDF()->set_option('isRemoteEnabled', true);
        stampOrderFormPageNumbers($pdf);
        return $pdf->stream("$pdf_name");
    }

    public function viewPdfOrderForm2($id)
    {
        $orderForm = UsCustomerOrder::with('sku_name_all', 'customer.company', 'sale_represent');
        if (@$_REQUEST['ref'] == 1) {
            $orderForm = $orderForm->where('ref_order_id', $id)->first();
        } else {
            $orderForm = $orderForm->find($id);
        }
        if (!$orderForm) {
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        if ($orderForm->facility_id == null && !checkUserRoles('admin', 'order_view')) {
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Facility Not Found', 'alert-type' => 'error']);
        }
        if (!$orderForm->sale_rep) {
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Sale Represent Not Found', 'alert-type' => 'error']);
        }
        if (!canViewCustomerOrder($orderForm)) {
            return redirect(url('admin/portal-customer-order'))->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }

        $detail = $orderForm->inv_detail->MainRfqQueryDetail;
        weight_calculate_single_detail($detail);
        $single_weight = @$detail->weight > 0 ? round(@$detail->weight / 1.13, 2) : @$detail->weight;
        $pdf = \App\Pdf::find($orderForm->pdf_id);
        $invoice = Invoice::with('estimate_detail.order')->find($pdf->invoice_id);
        $data = $orderForm;
        $nfcFinishIds = CombineFinishingIds::NFC;

        return view('vendor.voyager.portal_customer_order.pdfs.order-form2', compact('single_weight', 'pdf', 'invoice', 'data', 'nfcFinishIds'));
    }

    private function getAllowedFacilitiesByCountry(int $country): array
    {
        $region = $country === 3 ? 'usa' : 'china';
        $facilities = Facility::query()
            ->where('region', $region)
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->pluck('name', 'id')
            ->toArray();

        if (!empty($facilities)) {
            return $facilities;
        }

        return [];
    }

    private function resolveSelectedFacilityLabel(UsCustomerOrder $order): ?string
    {
        $allowedFacilities = $this->getAllowedFacilitiesByCountry((int) $order->country);
        $facilityIdFromRequest = (int) request()->query('facility_id', 0);
        if ($facilityIdFromRequest > 0 && isset($allowedFacilities[$facilityIdFromRequest])) {
            return $allowedFacilities[$facilityIdFromRequest];
        }

        $legacyFacilityCode = strtolower(trim((string) request()->query('facility', '')));
        if ($legacyFacilityCode !== '') {
            $legacyFacility = Facility::query()
                ->where('code', $legacyFacilityCode)
                ->where('is_active', 1)
                ->first();
            if ($legacyFacility && isset($allowedFacilities[$legacyFacility->id])) {
                return $legacyFacility->name;
            }
        }

        if ((int) $order->facility_id > 0 && isset($allowedFacilities[$order->facility_id])) {
            return $allowedFacilities[$order->facility_id];
        }

        return null;
    }

    public function updateOrderFlag(Request $request, $id)
    {
        if (!checkUserRoles('developer')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only a developer can change the order flag.',
            ], 403);
        }

        $country = (int) $request->input('country');
        if (!in_array($country, [2, 3], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Choose China or USA.',
            ], 422);
        }

        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found',
            ], 404);
        }

        if ((int) $order->country === $country) {
            return response()->json([
                'status' => 'error',
                'message' => 'This flag is already selected.',
            ], 422);
        }

        $order->country = $country;
        $order->facility_id = null;
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Order flag updated.',
        ]);
    }

    public function saveFacility(Request $request, $id)
    {
        if (!checkUserRoles('facility-select-on-order', 'admin', 'developer')) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to select facility'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'facility_id' => 'required|integer|exists:facilities,id'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid facility selection'
            ], 422);
        }

        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found'
            ], 404);
        }

        if (empty($order->country)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order country is required before assigning a facility'
            ], 422);
        }

        $facility = Facility::where('id', (int) $request->facility_id)
            ->where('is_active', 1)
            ->first();
        if (!$facility) {
            return response()->json([
                'status' => 'error',
                'message' => 'Facility not found'
            ], 404);
        }

        $expectedRegion = (int) $order->country === 3 ? 'usa' : 'china';
        if ($facility->region !== $expectedRegion) {
            return response()->json([
                'status' => 'error',
                'message' => 'Selected facility does not match order country'
            ], 422);
        }

        $order->facility_id = $facility->id;
        $order->save();

        $updatedDieBoards = $this->syncCombinationDieBoardsFromOrder($order);

        return response()->json([
            'status' => 'success',
            'message' => 'Facility saved successfully',
            'facility_name' => $facility->name,
            'updated_die_boards' => $updatedDieBoards,
        ]);
    }

    /**
     * When an order in a combination gets facility/country, sync assigned die boards on that combination.
     */
    private function syncCombinationDieBoardsFromOrder(UsCustomerOrder $order): int
    {
        if (empty($order->combination_id)) {
            return 0;
        }

        $dieBoardIds = CombinationDetail::where('combination_id', $order->combination_id)
            ->whereNotNull('die_id')
            ->pluck('die_id')
            ->unique()
            ->filter()
            ->values();

        if ($dieBoardIds->isEmpty()) {
            return 0;
        }

        return DieBoard::whereIn('id', $dieBoardIds)->update([
            'facility_id' => $order->facility_id,
            'country_id' => $order->country,
        ]);
    }

    /**
     * Save inward links for an order
     */
    public function saveInwardLinks(Request $request, $id)
    {
        try {
            if (!checkUserRoles('it_department')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You are not authorized to save inward links'
                ], 403);
            }
            $validator = Validator::make($request->all(), [
                'inward_no' => 'required|array|min:1',
                'inward_links' => 'required|array|min:1',
                'inward_no.*' => 'required|integer|min:1',
                'inward_links.*' => 'required|url',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $order = UsCustomerOrder::find($id);
            if (!$order) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Order not found'
                ], 404);
            }
            if (count($request->inward_no) != count($request->inward_links)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Inward no and inward links must be of the same length'
                ], 422);
            }
            $data = [];
            foreach ($request->inward_no as $key => $inward_no) {
                $data[$inward_no] = $request->inward_links[$key];
            }
            $order->inward_links = json_encode($data);
            $order->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Inward links saved successfully'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error saving inward links: ' . $e->getMessage()
            ], 500);
        }
    }

    public function requestReverseOrder(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found'
            ], 404);
        }

        // Validate new_status = 3
        if ($order->new_status != 3) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reverse order is only available when order status is 3'
            ], 400);
        }

        if ((int) ($order->production_not_ship ?? 0) === 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'This order is tagged Produced – No Shipment and cannot be reversed to pending'
            ], 400);
        }

        // Validate we_chat_sent_time exists
        // if (!$order->we_chat_sent_time && $id != 10019 && $id != 10183) {
        //     return response()->json([
        //         'status' => 'error',
        //         'message' => 'Order must be sent to We Chat before reverse order request can be made'
        //     ], 400);
        // }

        // Validate 24 hours haven't passed
        $weChatSentTime = Carbon::parse($order->we_chat_sent_time);
        $twentyFourHoursLater = $weChatSentTime->copy()->addHours(24);

        if (now()->greaterThanOrEqualTo($twentyFourHoursLater)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reverse order request can only be made within 24 hours after sending to We Chat'
            ], 400);
        }
        if ($order->new_status == 50) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order is cancelled'
            ], 400);
        }
        if ($order->new_status == 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order is already in Pending Status'
            ], 400);
        }
        $payload = json_encode([
            'revision_reason' => $request->revision_reason,
            'revision_comments' => $request->revision_comments,
        ]);
        $requestExists = PendingApproval::where("module", "order")->where("module_id", $id)->where("status", 0)->first();
        if ($requestExists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Request already exists'
            ], 400);
        }
        $pendingApproval = new PendingApproval();
        $pendingApproval->module = "order";
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::user()->id;
        $pendingApproval->status_name = "Reverse Order";
        $pendingApproval->status = 0;
        $pendingApproval->comments = $request->revision_comments;
        $pendingApproval->request_url = "/admin/portal-complete-orders/$id/reverse-order-form";
        $pendingApproval->request_method = "POST";
        $pendingApproval->request_payload = $payload;
        $pendingApproval->customer_id = $order->customer_id;
        // $pendingApproval->approval_roles = "supervisor,sale-head";
        $pendingApproval->approval_sequence = json_encode(["reverse-order-logistic", "reverse-order-accountant"]);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();
        return response()->json([
            'status' => 'success',
            'message' => 'Reverse order request sent successfully',
            // 'data' => $pendingApproval
        ]);
    }
    public function reverseOrderForm(Request $request, $id)
    {
        if (!checkUserRoles('admin', 'logistic', 'accountant')) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to reverse order form'
            ], 403);
        }
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found'
            ], 404);
        }
        if ((int) ($order->production_not_ship ?? 0) === 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'This order is tagged Produced – No Shipment and cannot be reversed to pending'
            ], 400);
        }
        $invoiceId = $order->inv_detail->invoice_id;
        $invoice = Invoice::find($invoiceId);
        if (!$invoice) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invoice not found'
            ], 404);
        }

        $pendingRequest = PendingApproval::where("module", "order")->where("module_id", $id)->where("status", 0)->first();

        if (!$pendingRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'Request not found'
            ], 404);
        }

        // if (checkUserRoles('logistic')) {

            // $logisticCanProceed = true;
            // if ($request->revision_reason == "invoice_cancel") {
            //     if ($invoice->odoo_id != null) {
            //         $logisticCanProceed = false;
            //     }
            //     if ($logisticCanProceed) {
            //         $paymentReceived = UsCustomerAccountPaymentStatusDetail::where("invoice_id", $invoiceId)->sum('amount');
            //         if ($paymentReceived > 0) {
            //             $logisticCanProceed = false;
            //         }
            //     }
                // if (!$logisticCanProceed) {
                    // $pendingRequest->current_step++;
                    // $pendingRequest->save();
                    // return response()->json([
                    //     'status' => 'success',
                    //     'message' => 'Approved By Logistic & send to Accounts Dept.'
                    // ]);
            //     }
            // }

            //increatse step and retuse ok suucessfully approved
        // }
        // ddWithUserId(89,"come here");

        $approvedOrders = UsCustomerOrder::where("inv_no", $invoiceId)->where("new_status", 3)->where("id", "!=", $id)->count();
        if ($approvedOrders > 0 && $order->revision_reason == "invoice_cancel") {
            return response()->json([
                'status' => 'error',
                'message' => 'There are approved orders for this invoice'
            ], 400);
        }
        DB::beginTransaction();
        try {

            $order = UsCustomerOrder::find($id);
            if (!$order) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Order not found'
                ], 404);
            }
            if ($order->new_status == 50) {
                if(checkUserRoles('reverse-order-accountant')) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Order reversed successfully'
                    ]);
                }
                return response()->json([
                    'status' => 'error',
                    'message' => 'Order is cancelled'
                ], 400);
            }
            if ($order->new_status == 0) {
                if(checkUserRoles('reverse-order-accountant')) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Order reversed successfully'
                    ]);
                }
                return response()->json([
                    'status' => 'error',
                    'message' => 'Order is already in Pending Status'
                ], 400);
            }

            if (!in_array(($request->revision_reason), ["change_design_file", "invoice_cancel"])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid revision reason'
                ], 400);
            }

            $order->revision_reason = $request->revision_reason;
            $order->revision_comments = $request->revision_comments;
            $order->new_status = 0;
            $order->use_stock = 0;
            $order->mold_id = null;
            $order->enable_reverse = 0;
            $order->on_hold = 0;
            $order->hold_reason = null;

            changeApprovedStatusInQuoteVersion($order->inv_detail->query_detail_id, 0);

            if ($request->revision_reason == "change_design_file") {
                $pdf = AppPdf::find($order->pdf_id);
                if (!$pdf) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Pdf not found'
                    ], 404);
                }
                $pdf->status = 3;
                $pdf->ap_status = 0;
                $pdf->qc_approved_at = null;
                $pdf->qc_approved_by = null;
                $pdf->qr_verify = 0;
                $pdf->sale_rep_approvel = 0;
                $pdf->save();
            } else if ($request->revision_reason == "invoice_cancel") {
                $invoice_id = $order->inv_detail->invoice_id;
                $invoiceController = new InvoiceController();
                $response = $invoiceController->destroyInvoice($request, $invoice_id);
                if ($response['status'] == 'error') {
                    return response()->json([
                        'status' => 'error',
                        'message' => $response['message']
                    ], 400);
                }
                $order->new_status = 50;
            }
            $order->save();
            $this->inventoryService->moldStockReleaseReservation($order->id);
            DB::commit();
            return response()->json([
                'status' => 'success',
                'message' => 'Order reversed successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Error requesting reverse order: ' . $e->getMessage()
            ], 500);
        }
    }



    /**
     * Mark order as sent to We Chat
     *
     * @param Request $request
     * @param int $id Order ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendToWeChat(Request $request, $id)
    {
        try {

            $order = UsCustomerOrder::find($id);

            if (!$order) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Order not found'
                ], 404);
            }

            // Update the order
            $order->sent_to_we_chat = 1;
            $order->we_chat_sent_time = now();
            $order->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Order marked as sent to We Chat successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error updating order: ' . $e->getMessage()
            ], 500);
        }
    }

    public function attachNfcFile(Request $request, $id)
    {
        // dd($request->all());
        try {
            $order = UsCustomerOrder::find($id);

            if (!$order) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Order not found'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'file_url' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Update the order with NFC file URL
            $fileUrl = $request->input('file_url');
            $order->nfc_file = $fileUrl;
            $order->save();

            return response()->json([
                'status' => 'success',
                'message' => 'NFC file attached successfully',
                'code' => 200
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error attaching NFC file: ' . $e->getMessage()
            ], 500);
        }
    }

    public function sendToChinaProduction($id)
    {
        try {
            $order = UsCustomerOrder::find($id);
            if (!$order) {
                return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
            }
            if ($order->country != 2) {
                return response()->json(['status' => 'error', 'message' => 'This order is not a China order'], 422);
            }
            if ($order->production_flow_system_id != null) {
                return response()->json(['status' => 'error', 'message' => 'Order already sent to China Production Flow System'], 422);
            }

            $result = $this->sendOrderToProductionFlow($order->id);

            if ($result && $result['success']) {
                return response()->json([
                    'status' => 'success',
                    'message' => $result['message'],
                ]);
            }

            $errorMessage = $result['message'] ?? 'Failed to send order to China Production Flow System';
            return response()->json(['status' => 'error', 'message' => $errorMessage], 422);
        } catch (\Exception $e) {
            \Log::error('sendToChinaProduction error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function requestApproveShipment(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        if ($order->approve_by_manager == 1) {
            return response()->json(['status' => 'error', 'message' => 'Shipment already approved'], 400);
        }

        $remarks = $request->remarks;
        if (empty(trim((string) $remarks))) {
            return response()->json(['status' => 'error', 'message' => 'Remarks are required'], 422);
        }

        // Admin/supervisor approve directly, or pending approval execution via is_approve
        if (checkUserRoles('admin', 'supervisor') || (int) $request->is_approve === 1) {
            $order->approve_by_manager = 1;
            $order->approve_by = Auth::user()->id;
            $order->approval_comments = $remarks;
            $order->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Shipment approved successfully',
            ]);
        }

        $requestExists = PendingApproval::where('module', 'order')
            ->where('module_id', $id)
            ->where('status', 0)
            ->where('status_name', 'Approve Shipment')
            ->first();

        if ($requestExists) {
            return response()->json(['status' => 'error', 'message' => 'Request already initiated'], 400);
        }

        $pendingApproval = new PendingApproval();
        $pendingApproval->module = 'order';
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::user()->id;
        $pendingApproval->status_name = 'Approve Shipment';
        $pendingApproval->status = 0;
        $pendingApproval->comments = $remarks;
        $pendingApproval->request_url = "/admin/portal-complete-orders/{$id}/request-approve-shipment";
        $pendingApproval->request_method = 'POST';
        $pendingApproval->request_payload = json_encode([
            'is_approve' => 1,
            'remarks' => $remarks,
        ]);
        $pendingApproval->customer_id = $order->customer_id;
        $pendingApproval->approval_roles = 'supervisor';
        $pendingApproval->approval_sequence = json_encode(['supervisor']);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Approve shipment request sent successfully',
        ]);
    }

    public function requestHoldOrder(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        if ((int) $order->new_status !== 3) {
            return response()->json(['status' => 'error', 'message' => 'Hold is only for production orders'], 400);
        }

        if ((int) ($order->on_hold ?? 0) === 1) {
            return response()->json(['status' => 'error', 'message' => 'Order is already on hold'], 400);
        }

        if (UsOrderPackingListOrder::where('order_id', $order->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hold is only allowed when packing list is not created',
            ], 400);
        }

        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            return response()->json(['status' => 'error', 'message' => 'Hold reason is required'], 422);
        }

        // Only apply hold when logistics approves via Pending Approvals (is_approve=1).
        if ((int) $request->input('is_approve') === 1) {
            if (!checkUserRoles('admin', 'logistic')) {
                return response()->json(['status' => 'error', 'message' => 'Only logistics can approve hold'], 403);
            }

            $order->on_hold = 1;
            $order->hold_reason = $reason;
            $order->save();

            // Hide from work order tracker while on hold
            WorkOrderChase::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [
                    WorkOrderChase::STATUS_OPEN,
                    WorkOrderChase::STATUS_REASON_HOLD,
                    WorkOrderChase::STATUS_ESCALATED,
                ])
                ->get()
                ->each(function ($chase) {
                    $chase->status = WorkOrderChase::STATUS_CLOSED;
                    $chase->closed_at = Carbon::now();
                    $chase->close_reason = 'on_hold';
                    $chase->save();
                });

            return response()->json([
                'status' => 'success',
                'message' => 'Order put on hold successfully',
            ]);
        }

        if (!checkUserRoles('admin', 'sales', 'bd') || (!checkUserRoles('admin') && !hasRecordAccess($order->sale_rep, $order->customer))) {
            return response()->json(['status' => 'error', 'message' => 'Not authorized to request hold'], 403);
        }

        $requestExists = PendingApproval::where('module', 'order')
            ->where('module_id', $id)
            ->where('status', 0)
            ->where('status_name', 'Hold Order')
            ->first();

        if ($requestExists) {
            return response()->json(['status' => 'error', 'message' => 'Hold request already pending'], 400);
        }

        $pendingApproval = new PendingApproval();
        $pendingApproval->module = 'order';
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::user()->id;
        $pendingApproval->status_name = 'Hold Order';
        $pendingApproval->status = 0;
        $pendingApproval->comments = $reason;
        $pendingApproval->request_url = "/admin/portal-complete-orders/{$id}/request-hold-order";
        $pendingApproval->request_method = 'POST';
        $pendingApproval->request_payload = json_encode([
            'is_approve' => 1,
            'reason' => $reason,
        ]);
        $pendingApproval->customer_id = $order->customer_id;
        $pendingApproval->approval_roles = 'logistic';
        $pendingApproval->approval_sequence = json_encode(['logistic']);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Hold request sent to logistics for approval',
        ]);
    }

    public function requestUnholdOrder(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        if ((int) ($order->on_hold ?? 0) !== 1) {
            return response()->json(['status' => 'error', 'message' => 'Order is not on hold'], 400);
        }

        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            return response()->json(['status' => 'error', 'message' => 'Unhold reason is required'], 422);
        }

        // Only apply unhold when logistics approves via Pending Approvals (is_approve=1).
        if ((int) $request->input('is_approve') === 1) {
            if (!checkUserRoles('admin', 'logistic')) {
                return response()->json(['status' => 'error', 'message' => 'Only logistics can approve unhold'], 403);
            }

            $order->on_hold = 0;
            $order->hold_reason = null;
            $order->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Order unhold successfully',
            ]);
        }

        if (!checkUserRoles('admin', 'sales', 'bd') || (!checkUserRoles('admin') && !hasRecordAccess($order->sale_rep, $order->customer))) {
            return response()->json(['status' => 'error', 'message' => 'Not authorized to request unhold'], 403);
        }

        $requestExists = PendingApproval::where('module', 'order')
            ->where('module_id', $id)
            ->where('status', 0)
            ->where('status_name', 'Unhold Order')
            ->first();

        if ($requestExists) {
            return response()->json(['status' => 'error', 'message' => 'Unhold request already pending'], 400);
        }

        $pendingApproval = new PendingApproval();
        $pendingApproval->module = 'order';
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::user()->id;
        $pendingApproval->status_name = 'Unhold Order';
        $pendingApproval->status = 0;
        $pendingApproval->comments = $reason;
        $pendingApproval->request_url = "/admin/portal-complete-orders/{$id}/request-unhold-order";
        $pendingApproval->request_method = 'POST';
        $pendingApproval->request_payload = json_encode([
            'is_approve' => 1,
            'reason' => $reason,
        ]);
        $pendingApproval->customer_id = $order->customer_id;
        $pendingApproval->approval_roles = 'logistic';
        $pendingApproval->approval_sequence = json_encode(['logistic']);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Unhold request sent to logistics for approval',
        ]);
    }

    public function requestProductionNotShip(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        if ((int) $order->new_status !== 3) {
            return response()->json(['status' => 'error', 'message' => 'Only production orders can be tagged'], 400);
        }

        if ((int) ($order->production_not_ship ?? 0) === 1) {
            return response()->json(['status' => 'error', 'message' => 'Order is already tagged Produced – No Shipment'], 400);
        }

        if (UsOrderPackingListOrder::where('order_id', $order->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Not allowed when packing list is already created',
            ], 400);
        }

        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            return response()->json(['status' => 'error', 'message' => 'Reason is required'], 422);
        }

        // Only apply when logistics approves via Pending Approvals (is_approve=1).
        if ((int) $request->input('is_approve') === 1) {
            if (!checkUserRoles('admin', 'logistic')) {
                return response()->json(['status' => 'error', 'message' => 'Only logistics can approve'], 403);
            }

            stampOrderProductionNotShip($order);

            WorkOrderChase::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [
                    WorkOrderChase::STATUS_OPEN,
                    WorkOrderChase::STATUS_REASON_HOLD,
                    WorkOrderChase::STATUS_ESCALATED,
                ])
                ->get()
                ->each(function ($chase) use ($reason) {
                    $chase->status = WorkOrderChase::STATUS_CLOSED;
                    $chase->closed_at = Carbon::now();
                    $chase->close_reason = 'production_not_ship';
                    $chase->save();
                });

            return response()->json([
                'status' => 'success',
                'message' => 'Order tagged as Produced – No Shipment',
            ]);
        }

        if (!checkUserRoles('admin', 'sales', 'bd') || (!checkUserRoles('admin') && !hasRecordAccess($order->sale_rep, $order->customer))) {
            return response()->json(['status' => 'error', 'message' => 'Not authorized to request'], 403);
        }

        $requestExists = PendingApproval::where('module', 'order')
            ->where('module_id', $id)
            ->where('status', 0)
            ->where('status_name', 'Produced – No Shipment')
            ->first();

        if ($requestExists) {
            return response()->json(['status' => 'error', 'message' => 'Request already pending'], 400);
        }

        $pendingApproval = new PendingApproval();
        $pendingApproval->module = 'order';
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::user()->id;
        $pendingApproval->status_name = 'Produced – No Shipment';
        $pendingApproval->status = 0;
        $pendingApproval->comments = $reason;
        $pendingApproval->request_url = "/admin/portal-complete-orders/{$id}/request-production-not-ship";
        $pendingApproval->request_method = 'POST';
        $pendingApproval->request_payload = json_encode([
            'is_approve' => 1,
            'reason' => $reason,
        ]);
        $pendingApproval->customer_id = $order->customer_id;
        $pendingApproval->approval_roles = 'logistic';
        $pendingApproval->approval_sequence = json_encode(['logistic']);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Produced – No Shipment request sent to logistics for approval',
        ]);
    }

    private function parseFilterIdArray($value): array
    {
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || strtolower($value) === 'all') {
                return [];
            }
            if (isset($value[0]) && $value[0] === '[') {
                $decoded = json_decode($value, true);
                $value = is_array($decoded) ? $decoded : [];
            } else {
                $value = preg_split('/[,\s]+/', $value);
            }
        }
        if (!is_array($value)) {
            $value = ($value !== null && $value !== '') ? [$value] : [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $value), function ($id) {
            return $id > 0;
        })));
    }
}
