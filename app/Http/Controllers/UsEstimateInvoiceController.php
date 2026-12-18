<?php

namespace App\Http\Controllers;

use App\FinishingOption;
use App\InvoicePaymentHead;
use App\Models\FileType;
use App\Models\InvoiceWeeklyPo;
use App\Models\InvoiceWeeklyPoDetail;
use App\Models\JobOrder;
use App\Models\Representative;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerInvoiceDetail;
use App\Models\UsCustomerOrderDetails;
use App\OrderSkuName;
use App\PrintingLabourTime;
use App\Referral;
use App\Services\Zoho\ZohoAuthService;
use App\Services\Zoho\ZohoCustomerService;
use App\Services\Zoho\ZohoInvoiceService;
use App\Traits\ProductionFlowSynchronization;
use App\UsCustomerOrderFinish;
use App\XmlMachine;
use App\ZohoToken;
use Carbon\Carbon;
use App\DhlFuelSubcharge;
use App\InvoiceDiscount;
use App\InvoiceLayout;
use App\InvoicePlacedObject;
use App\InvoicePlan;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\Models\UsOrderMaterial;
use App\Models\UsQueryToQuotation;
use App\Models\UsQueryToQuotationDetails;
use App\ProjectCalculation;
use App\QueryShipmentCost;
use App\ReportMylor;
use App\Services\Zoho\ZohoEstimateService;
use App\Services\Zoho\ZohoProjectService;
use App\Services\OrderFormService;
use App\UpsShipmentService;
use App\UserUser;
use App\XmlLayout;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mail;
use Google_Client;
use Google_Service_Sheets;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Http;
use App\Traits\InvoiceUpdate;

class UsEstimateInvoiceController extends Controller
{
    use \App\Traits\DatabaseBackup, InvoiceUpdate, ProductionFlowSynchronization;

    public $zohoEstimateService;
    public $zohoProjectService;
    public $zohoCustomerService;
    public $orderFormService;
    public $userIds;
    public function __construct()
    {
        $this->zohoEstimateService = new ZohoEstimateService();
        $this->zohoProjectService = new ZohoProjectService();
        $this->zohoCustomerService = new ZohoCustomerService();
        $this->orderFormService = new OrderFormService();
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user->hasRole('sale-head')) {
                $this->userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->push($user->id)->toArray();
            } elseif ($user->hasRole('sales')) {
                $this->userIds = [$user->id];
            } else {
                $this->userIds = null;
            }
            return $next($request);
        });
    }


    public function index(Request $request)
    {

        if (in_array(auth()->user()->id, [54, 43]) && @$_REQUEST['dev'] == 1) {
            $us_orders = UsCustomerOrder::where('id', '>', 11050)
                ->get();

            $data = [];
            foreach ($us_orders as $key => $order) {
                if (@$order->usOrderImg->type) {
                    $type = $order->usOrderImg->type;
                    if (@$order->inv_detail->json != null) {

                        $json = json_decode($order->inv_detail->json);
                        $first = json_decode($json->first, true) ?? [];
                        $glass = json_decode($json->glass, true) ?? [];
                        $bossing = json_decode($json->bossing, true) ?? [];
                        $cut = json_decode($json->cut, true) ?? [];
                        $pasting = json_decode($json->pasting, true) ?? [];
                        $extra_finishes = json_decode($json->extra_finishes, true) ?? [];
                        $zipper = [$json->zipper ?? null];

                        $allFinishes = array_merge($first, $glass, $bossing, $cut, $pasting, $extra_finishes, $zipper);
                        $allFinishes = array_values(array_filter($allFinishes, function ($value) {
                            return $value !== null && trim($value) !== '';
                        }));
                        $finishing_ids = [];

                        $finishing_ids = [];

                        foreach ($allFinishes as $finish) {
                            $finish = trim(explode('|', $finish)[0]);

                            $id = FinishingOption::where('file_type', $type)
                                ->where(function ($q) use ($finish) {
                                    $q->where('name', $finish)
                                        ->orWhere('old_name', $finish)
                                        ->orWhere('old_dev_name', $finish)
                                        ->orWhere('old_dev_name2', $finish)
                                        ->orWhere('old_dev_name3', $finish)
                                        ->orWhere('finish_name_old', $finish);
                                })
                                ->value('id');

                            if ($id) {
                                $finishing_ids[$id] = $id; // unique
                            } else {
                                if ($finish == "") {
                                } else {
                                }
                            }
                        }

                        $finishing_ids = array_values($finishing_ids);
                        if ($type == 1) {

                            // Hang Hole
                            if ($json->hanghole == 1) {
                                $finishing_ids[] = 91;

                                $finishing_ids[] = ($json->hole == "euro") ? 86 : 86;
                            } else {
                                $finishing_ids[] = 92;
                            }

                            // Tear Notch
                            if ($json->tear_notch == 1) {
                                $finishing_ids[] = 85;
                            } else {
                                $finishing_ids[] = 90;
                            }
                        }
                        $finishing_ids = array_unique($finishing_ids);
                        foreach ($finishing_ids as $singleFinish) {

                            UsCustomerOrderFinish::firstOrCreate(
                                [
                                    'order_id' => $order->id,
                                    'finish_id' => $singleFinish,
                                ]
                            );
                        }
                    }
                }
            }
        }

        //       if(auth()->user()->id==54){
        //           $lastProject = ProjectCalculation::orderBy('finish_time', 'desc')->first();
        //
        //           if (!$lastProject) {
        //               \Log::info('No project records found.');
        //               return;
        //           }
        //
        //           $lastFinishTime = $lastProject->finish_time;
        //           $lastId = $lastProject->query_id;
        //
        //           $check = ProjectCalculation::whereNull('xml_text')
        //               ->where('active', 1)
        //               ->where(function ($query) use ($lastId, $lastProject) {
        //                   $query->where('query_id', '>=', $lastId)
        //                       ->orWhere('id', '>', $lastProject->id);
        //               })
        //               ->get();
        //
        //// dd hata dia production ke liye
        //
        //           if ($check->isNotEmpty()) {
        //
        //               $now = now();
        //
        //               $lastFinishDiff = Carbon::parse($lastFinishTime)->diffInMinutes($now);
        //               $firstCheckDiff = Carbon::parse($check->first()->created_at)->diffInMinutes($now);
        //
        //               if ($lastFinishDiff > 10 && $firstCheckDiff > 10) {
        //
        //                   zohoCliqSendTextMessage('mikezane.it@print247.us', 'Processing Error Alert: Detected processing errors in Processing');
        //                   zohoCliqSendTextMessage('elijames.it@print247.us', 'Processing Error Alert: Detected processing errors in Processing');
        //
        //               }
        //
        //           } else {
        //               \Log::info('No processing errors detected.');
        //           }
        //
        //       }
        $tabs = $this->estimateInvoiceTabs();

        return view('vendor.voyager.us-estimate-invoice.browse', compact('tabs'));
    }

    public function getTableData(Request $request)
    {
        $tabs = $this->estimateInvoiceTabs();
        $tab = (string) $request->input('tab', 'progress');

        if (!array_key_exists($tab, $tabs)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid estimate tab.',
            ], 422);
        }

        $searchWithRefNo = trim((string) $request->input('searchWithRefNo', ''));
        $baseQuery = $this->estimateInvoiceBaseQuery($request, $searchWithRefNo);

        $counts = [];
        foreach (array_keys($tabs) as $tabKey) {
            $counts[$tabKey] = $this->applyEstimateInvoiceTabFilter(clone $baseQuery, $tabKey)->count();
        }

        // A reference search intentionally searches every current status, matching
        // the existing account-list behavior. Visibility restrictions still apply.
        $dataTab = $searchWithRefNo !== '' ? 'all' : $tab;
        $invoices = $this->applyEstimateInvoiceTabFilter(clone $baseQuery, $dataTab)
            ->orderBy('id', 'desc')
            ->get();
        $quoteExpiryLimit = "-30 days";
        $QuoteExpiryLimitDate = date("Y-m-d H:i:s", strtotime($quoteExpiryLimit));

        $html = view('vendor.voyager.us-estimate-invoice.table', compact('invoices', 'QuoteExpiryLimitDate'))->render();

        return response()->json([
            'status' => 'success',
            'html' => $html,
            'counts' => $counts,
            'active_tab' => $dataTab,
        ]);
    }

    private function estimateInvoiceBaseQuery(Request $request, string $searchWithRefNo)
    {
        $query = UsEstimateInvoice::select([
            'id',
            'invoice_type',
            'tags',
            'customer_id',
            'po_num',
            'total',
            'sale_person',
            'date',
            'status',
            'exwork',
            'json',
            'ups_shipment_service_id',
        ])->with([
            'estimate_detail:id,invoice_id,order_no,heading,ship_to',
            'customer:id,company_name,currency_id,email,phone_no',
            'customer.currency:id,code',
            'querymain' => function ($query) {
                $query->select('id', 'ref_order_id', 'job_date', 'quote_date', 'status_order')
                    ->setEagerLoads([]);
            },
            'sinalitequerymain:id,date',
            'querytag:id,name',
            'shipmentService:id,service',
        ])->where('inv_type', 'estimate');

        if ($this->userIds) {
            $query->whereIn('sale_rep', $this->userIds);
        }

        if ($searchWithRefNo === '') {
            $customerId = (int) $request->input('customer', 0);
            $saleRepId = (int) $request->input('sale_rep', 0);

            if ($customerId > 0) {
                $query->where('customer_id', $customerId);
            }
            if ($saleRepId > 0) {
                $query->where('sale_rep', $saleRepId);
            }

            $productId = (int) $request->input('product_filter', 0);
            if ($productId > 0 && checkUserRoles('developer')) {
                $query->whereHas('querymain.order_Detail', function ($detail) use ($productId) {
                    $detail->where('image', $productId);
                });
            }

            $dateRange = $this->estimateInvoiceDateRange($request);
            $query->whereBetween('date', $dateRange);
        } else {
            // Group the OR clauses from searchWithRefNo() so they cannot bypass
            // the sales-representative visibility condition above.
            $query->where(function ($searchQuery) use ($searchWithRefNo) {
                searchWithRefNo($searchQuery, 'id', 'date', $searchWithRefNo);
            });
        }

        if ($request->boolean('hide_testing')) {
            $query->where('sale_rep', '!=', 10);
        }

        return $query;
    }

    private function estimateInvoiceDateRange(Request $request): array
    {
        $dateFilters = dateFilters();
        $dateFilter = (string) $request->input('date_filter', array_key_first($dateFilters));

        if ($dateFilter !== 'custom') {
            return $dateFilters[$dateFilter] ?? $dateFilters[array_key_first($dateFilters)];
        }

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        if ($fromDate && $toDate && strtotime($fromDate) !== false && strtotime($toDate) >= strtotime($fromDate)) {
            return [
                Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'),
                Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s'),
            ];
        }

        return $dateFilters[array_key_first($dateFilters)];
    }

    private function applyEstimateInvoiceTabFilter($query, string $tab)
    {
        if ($tab === 'cancel') {
            return $query->where('status', 1);
        }

        $query->whereNull('superseded_at');
        if ($tab === 'all') {
            return $query;
        }

        $query->where('po_num', '!=', 'manual');

        switch ($tab) {
            case 'pending_approval':
                return $query->where('status', 0)->where('exwork', 1);
            case 'progress':
                return $query->where('status', 0)->whereIn('exwork', [0, 2]);
            case 'approve':
                return $query->where('status', 2);
            default:
                return $query->whereRaw('1 = 0');
        }
    }

    private function estimateInvoiceTabs(): array
    {
        return [
            'pending_approval' => 'Pending Approval',
            'progress' => 'In Progress',
            'approve' => 'Approve',
            'cancel' => 'Cancel',
            'all' => 'All',
        ];
    }

    public function create()
    {
        $customers = Customer::query();
        if (checkUserRoles("sales")) {
            $childSaleRepIds = getChildSaleRepIds();
            $customers = $customers->whereIn("sale_representative", $childSaleRepIds);
        }
        $customers = $customers->where("erp_update", 1)->where("status_active", 1)->get();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $maxId = UsEstimateInvoice::max('id');
        return view('vendor.voyager.us-estimate-invoice.createManualInvoice', compact('customers', 'maxId', 'sale_represents'));
    }

    public function createQuerytoEstimate($id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        $usestimateinvoicepending = UsEstimateInvoice::where('po_num', $id)->where('status', 0)->first();
        $invoicepending = Invoice::where('po_num', $id)->where('status', 2)->first();
        if ($usestimateinvoicepending) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Estimate Invoice Already Exist Plz Cancel it', 'alert-type' => 'error']);
        }
        if ($invoicepending && !checkUserRoles("developer")) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Commercial Invoice Already Exist Plz Cancel it', 'alert-type' => 'error']);
        }


        if (!$order_taking) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Order not found', 'alert-type' => 'error']);
        }
        $details = $order_taking->order_Detail;
        $types = $details->pluck("type")->toArray();
        $services = $details->pluck("ups_service")->toArray();
        $response = handleShipmentService($types, $services);
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$response["status"]) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => $response["message"], 'alert-type' => 'error']);
        }
        if ($order_taking->quote_date && Carbon::parse($order_taking->quote_date)->diffInDays(now()) > 30) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Quote Expired', 'alert-type' => 'error']);
        }
        if (!hasRecordEditAccess($order_taking->sale_representative_id, optional($order_taking)->customer)) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }
        $profileMessage = customerInvoiceProfileMessage($order_taking->customer);
        if ($profileMessage) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => $profileMessage, 'alert-type' => 'error']);
        }
        $customers = Customer::all();
        $sale_represents = User::whereHas('role', fn($q) => $q->where('name', 'sales'))->get();
        $material = UsOrderMaterial::all();
        $orderDetail = $details->first();
        $orderimg = collect();
        if ($orderDetail && $orderDetail->image) {
            $orderimg1 = UsCustomerOrderImg::find($orderDetail->image);
            if ($orderimg1) {
                $orderimg = UsCustomerOrderImg::where('type', $orderimg1->type)->get();
            }
        }
        return view('vendor.voyager.us-estimate-invoice.create_query_to_invoice', compact(
            'order_taking',
            'orderimg',
            'customers',
            'sale_represents',
            'material',
            'id'
        ));
    }

    public function createEstimateInvoiceView(Request $request, $id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        if (!hasRecordEditAccess($order_taking->sale_representative_id, optional($order_taking)->customer)) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }
        $profileMessage = customerInvoiceProfileMessage($order_taking->customer);
        if ($profileMessage) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => $profileMessage, 'alert-type' => 'error']);
        }
        $details = $order_taking->order_Detail;
        $response = handleShipmentService($details->pluck("type")->toArray(), $details->pluck("ups_service")->toArray());
        if (!auth()->user()->hasRole('admin')) {
            if (!$response["status"]) {
                return redirect(url("admin/us-customer-order-latests"))->with(['message' => $response["message"], 'alert-type' => 'error']);
            }
        }
        if (isset($request->editid)) {
            foreach ($request->editid as $key => $editid) {
                $data = UsCustomerOrderLatestDetails::find($editid);
                $data->job_name = $request->job_name[$key];
                //                $data->save();
            }
        }
        $checkbox = $request->checkbox0;
        $checkboxtier = $request->checkboxtier;
        $maxId = UsEstimateInvoice::max('id');
        $quotation = UsCustomerOrderLastest::find($id);
        $quotation3 = UsCustomerOrderLatestDetails::whereIn('id', $checkbox)->get();
        $customers = Customer::all();
        $ship_tos = CustomerShipTo::where('customer_id', $quotation->customer_id)->orderBy('id', 'desc')->get();
        return view('vendor.voyager.us_customer_order_leatest.create_auto', compact('quotation', 'customers', 'maxId', 'ship_tos', 'id', 'quotation3', 'checkboxtier'));
    }

    public function mainAttributeInvoice($payload, $request)
    {
        $payload->sale_rep = $request['sale_representative_id'];
        $payload->customer_id = $request['customer_id'];
        $payload->banks = 3;
        $payload->ship_to = @$request['ship_to'];
        $payload->date = date('Y-m-d H:i:s');
        $payload->sale_person = $request['sale_person'];;
        $payload->ship_via = @$request['ship_via'];;
        $payload->sub_total = round($request['sub_total']);;
        $payload->tax_per = $request['tax_per'];;
        $payload->tax = $request['tax'];;
        $payload->discount_amount = $request['discount_amount'];;
        $payload->total = round($request['total']);;
    }

    public function mainAttributeInvoiceDetail($payload, $request, $key)
    {
        $payload->heading = @$request['heading'][$key];
        $payload->detail = @$request['detail'][$key];
        $payload->unit_quantity = $request['unit_quantity'][$key];
        $payload->unit_price = $request['unit_price'][$key];
        $payload->line_total = $request['line_total'][$key];
    }

    public function savedManualInvoice($request)
    {
        $isSample = !empty($request['sample']) ? 1 : 0;

        // For Estimate Created
        $us_estimate_invoice = new UsEstimateInvoice();
        $us_estimate_invoice->inv_type = "estimate";
        $us_estimate_invoice->po_num = "manual";
        $this->mainAttributeInvoice($us_estimate_invoice, $request);
        $us_estimate_invoice->sample = $isSample;
        $us_estimate_invoice->status = 2;
        $us_estimate_invoice->save();
        $invoice_detial_ids = [];
        foreach ($request['heading'] as $key => $heading) {
            $us_estimate_invoice_detail = new UsEstimateInvoiceDetails();
            $us_estimate_invoice_detail->invoice_id = $us_estimate_invoice->id;
            $this->mainAttributeInvoiceDetail($us_estimate_invoice_detail, $request, $key);
            $us_estimate_invoice_detail->save();
            array_push($invoice_detial_ids, $us_estimate_invoice_detail->id);
        }
        // For Commercial Created
        $commercial_invoice = new Invoice();
        $commercial_invoice->inv_type = "estimate";
        $commercial_invoice->id = $us_estimate_invoice->id;
        $commercial_invoice->po_num = "manual";
        $commercial_invoice->status = 2;
        $this->mainAttributeInvoice($commercial_invoice, $request);
        $commercial_invoice->sample = $isSample;
        $commercial_invoice->save();
        foreach ($invoice_detial_ids as $key => $invoice_detail_id) {
            $commercial_invoice_detail = new InvoiceDetail();
            // $commercial_invoice_detail->id = $invoice_detail_id;
            $commercial_invoice_detail->invoice_id = $commercial_invoice->id;
            $this->mainAttributeInvoiceDetail($commercial_invoice_detail, $request, $key);
            $commercial_invoice_detail->save();
        }


        if (isDomainLive() && ($commercial_invoice->sale_rep != 10 && $commercial_invoice->customer_id != 1283)) {

            $zohoInvoiceService = new ZohoInvoiceService();
            $zohoInvoiceService->sendInvoicesToZohoInvoice($commercial_invoice->id);
        }

        return (int) $commercial_invoice->id;
    }

    public function savedQueryInvoice($request, $shipment, $order_taking)
    {
        $us_estimate_invoice = new UsEstimateInvoice();
        $this->mainAttributeInvoice($us_estimate_invoice, $request);
        $us_estimate_invoice->po_num = $order_taking->id;
        $us_estimate_invoice->inv_type = "estimate";
        $us_estimate_invoice->banks = $request->bank;
        $us_estimate_invoice->ups_shipment_service_id = $shipment->ups_service;
        $us_estimate_invoice->tags = $order_taking->tags;
        $us_estimate_invoice->ref_invoice = $order_taking->ref_invoice;
        $us_estimate_invoice->json = json_encode($order_taking);
        $us_estimate_invoice->status = 0;
        $us_estimate_invoice->zoho_ref_id = $order_taking->zoho_ref_id;
        $us_estimate_invoice->sample = $order_taking->sample;
        $us_estimate_invoice->save();
        $order_taking->estimate_status = $us_estimate_invoice->id;
        $order_taking->status_order = 5;
        $order_taking->save();
        $type = 0;
        $exwork = 0;
        $isExWork = false;

        $referralAmount = 0;
        $totalAmount = 0;
        $totalPriceWithRef = 0;
        $totalPriceWithoutRef = 0;

        foreach ($request->heading as $key => $heading) {

            $tier = $request->selectedtier[$key];
            $x = $key;
            $air = "air" . $x;
            $occean = "occean" . $x;
            $us_estimate_invoice_detail = new UsEstimateInvoiceDetails();
            $us_estimate_invoice_detail->invoice_id = $us_estimate_invoice->id;
            $this->mainAttributeInvoiceDetail($us_estimate_invoice_detail, $request, $key);
            $us_estimate_invoice_detail->query_detail_id = $request->detailid[$key];
            $us_estimate_invoice_detail->selectedtier = $tier;
            $us_estimate_invoice_detail->air = $request->$air ?? 0;
            $us_estimate_invoice_detail->occean = $request->$occean ?? 0;
            if ($exwork == 0) {
                if ($request->$air > 1 || $request->$occean > 1) {
                    $exwork = 1;
                }
            }
            $columnsToSelect = queryDetailColumns();
            $data = UsCustomerOrderLatestDetails::with('usOrderdelImg', 'material', "sku_all")
                ->select($columnsToSelect)
                ->selectRaw("order_no as order_no_new")
                ->find($request->detailid[$key]);

            $percentage = $data->referral_percentage ?? 0;
            $columnName = "final_price$tier";
            $withoutRefColumn = "price$tier";
            $actualTotalAmount = $data->$columnName;
            $actualTotalAmountWithoutRef = $data->$withoutRefColumn;
            $commissionAmount = $actualTotalAmount * ($percentage / 100);
            $referralAmount += $commissionAmount;
            $totalAmount += $actualTotalAmount;
            $totalPriceWithRef += $actualTotalAmount;
            $totalPriceWithoutRef += $actualTotalAmountWithoutRef;
            if (!$isExWork && in_array($data->ups_service, [5, 10])) {
                $isExWork = true;
            }
            $type = $data->type;
            weight_calculate_single_detail($data);
            //            dd($data, 'data');
            if ($data->type == 4) {
                $us_estimate_invoice_detail->volumatic_weight = round(@$data->vol_weight, 2);
            } else {
                $us_estimate_invoice_detail->volumatic_weight = round(@$data->vol_weight_with_margin, 2);
            }
            $us_estimate_invoice_detail->simple_weight = round(@$data->weight, 2);
            $print_machine = json_decode($data->print_machine);
            $print_machine = $print_machine ? @$print_machine[$tier - 1] :  null;
            $us_estimate_invoice_detail->print_machine = $print_machine;
            $dataJson = $data->toArray();
            $dataJson["all_finishing"] = array_map(function ($finish) {
                unset($finish["finish_name"]["finishing_source_prices"]);
                return $finish;
            }, $dataJson["all_finishing"]);

            $us_estimate_invoice_detail->json = json_encode($dataJson);
            $querydetails = json_decode($us_estimate_invoice_detail->json);
            $us_estimate_invoice_detail->type = $querydetails->type;
            $countries = ["", "pakistan", "china", "usa"];
            $tier_production_countries = json_decode($querydetails->tier_production_countries,true);
            $productionCountryForSelectedTier = @$tier_production_countries[$us_estimate_invoice_detail->selectedtier];
            $countryForOthers = @$countries[$productionCountryForSelectedTier];
            if ($querydetails->type == 1) {
                $machineCountry = 0;
                if ($querydetails->type == 1) {
                    $tier = $us_estimate_invoice_detail->selectedtier - 1;
                    $plans = json_decode($querydetails->plans);
                    $_machine = @$plans[$tier];
                    $machineName = getActualMachineName($_machine);
                    $us_estimate_invoice_detail->plan_name = $_machine;
                    $machine = XmlMachine::where("name", $machineName)->first();
                    $machineCountry = $machine->country ?? 0;
                }
                $country = $countries[$machineCountry];
                $us_estimate_invoice_detail->expected_country = $country;
            }
            if ($querydetails->type == 10 || $querydetails->type == 2) {
                $us_estimate_invoice_detail->expected_country = $countryForOthers;
            }

            $us_estimate_invoice_detail->die_cad_no = $data->pdf_id;
            $us_estimate_invoice_detail->referral_percentage = @$data->referral_percentage;
            $us_estimate_invoice_detail->save();
        }
        $commission_amount = $totalPriceWithRef - $totalPriceWithoutRef;
        $us_estimate_invoice->commission_amount = max($commission_amount, 0);
        $us_estimate_invoice->exwork = $exwork;
        $us_estimate_invoice->save();
        $this->clonePlans($order_taking->id, $us_estimate_invoice->id);
        if ($type == 1) {
            $this->updatePlanIdInDetail($us_estimate_invoice->id);
        }
        if (isDomainLive()) {
            //            $this->zohoEstimateService->sendEstimateInvoicesToZohoEstimate($us_estimate_invoice->id);

            if ($isExWork) {
                $invoice = UsEstimateInvoice::with("customer", "sale_person_name", "estimate_detail")->find($us_estimate_invoice->id);
                $email = IT_MANAGER_EMAIL;
                zohoCliqSendTextMessage($email, messageFormatForExWorkPricing($invoice));
            }
        }


        \Log::info("Invoice created  " . $us_estimate_invoice->id);
    }

    public function store(Request $request)
    {
        $query_id = $request->id;
        $customerId = $request->customer_id;
        if (!$customerId && @$request->type != "manual" && $query_id) {
            $customerId = optional(UsCustomerOrderLastest::find($query_id))->customer_id;
        }
        $invoiceCustomer = $customerId
            ? Customer::withoutGlobalScope('is_dispute')->find($customerId)
            : null;
        $profileMessage = customerInvoiceProfileMessage($invoiceCustomer);
        if ($profileMessage) {
            $redirect = @$request->type == "manual"
                ? redirect()->back()
                : redirect(url("admin/us-customer-order-latests"));

            return $redirect->with(['message' => $profileMessage, 'alert-type' => 'error']);
        }
        DB::beginTransaction();
        try {
            if (@$request->type == "manual") {
                $this->savedManualInvoice($request->all());
            } else {
                $type = 0;
                $order_taking = UsCustomerOrderLastest::find($query_id);
                $shipment = DB::table("us_customer_order_latest_details")->whereNull('deleted_at')->where("us_customer_order_id", $query_id)->select("ups_service")->first();
                if (!hasRecordEditAccess($order_taking->sale_representative_id, optional($order_taking)->customer)) {
                    return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Access Denied', 'alert-type' => 'error']);
                }
                //                ddWithUserId(43,"done");
                $this->savedQueryInvoice($request, $shipment, $order_taking);
            }
            DB::commit();
            return redirect('admin/us-estimate-invoice')->with(['message' => 'Successfully Saved', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            dd($e, 'as');
            return view('errors.404');
        }
    }

    public function shipCalculateView($id)
    {
        if (auth()->user()->hasRole('admin')) {
            $estimate = UsEstimateInvoice::with(['estimate_detail.query_detail', 'customer'])->find($id);
            $ups_shipment_services = UpsShipmentService::where('status', 'active')->get();
            $turnaround_times_by_service = getTurnaroundTimesByService();
            if (isMobileDevice()) {
                return view('vendor.voyager.us-estimate-invoice.shipmentCalculateForMobileView', compact('estimate', 'ups_shipment_services', 'turnaround_times_by_service'));
            }
            return view('vendor.voyager.us-estimate-invoice.shipmentCalculateForDesktopView', compact('estimate', 'ups_shipment_services', 'turnaround_times_by_service'));
        }
    }



    public function show($id)
    {
        $user = Auth::user();
        $user_id = $user->id;
        $childIds = [];
        if (checkUserRoles('sale-head')) {
            $childIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }


        $invoice = UsEstimateInvoice::find($id);
        if (!checkUserRoles("admin", 'accountant')) {
            if ($invoice->sale_rep !== Auth::user()->id) {

                if (!in_array($invoice->sale_rep, $childIds)) {
                    return redirect(url("admin/us-estimate-invoice")->with(['message' => 'Access Denied', 'alert-type' => 'error']));
                }
            }
        }
        foreach ($invoice->estimate_detail as $detail) {
            $s_heading = ($this->makeBoldText($detail->heading));
            $s_detail = ($this->makeBoldText($detail->detail));
            $detail->s_heading = $s_heading;
            $detail->s_detail = $s_detail;
        }
        $customers = Customer::where('type', 'usa')->find($invoice->customer_id);

        $view = (@$_REQUEST['version'] == '2')
            ? 'vendor.voyager.us-estimate-invoice.invoicePdfPrint247V2'
            : 'vendor.voyager.us-estimate-invoice.invoicePdfPrint247';
        if (@$_REQUEST['view'] == '1') {
            return view($view, compact('invoice', 'customers', 'id'));
        }
        $pdf = PDF::loadView($view, compact('invoice', 'customers', 'id'));
        if ($invoice->customer->company_id == 2) {
            $pdf = PDF::loadView('vendor.voyager.us-estimate-invoice.invoicePdfColorwing', compact('invoice', 'customers', 'id'));
        }
        return $pdf->setOptions(commercialInvoicePdfOptions())->stream("Est-" . $invoice->inv_ref . '.pdf');
    }
    function download_pdf($id)
    {

        $invoice = UsEstimateInvoice::with('estimate_detail')->find($id);
        if (!checkUserRoles("admin")) {
            if ($invoice->sale_rep !== Auth::user()->id) {
                return redirect(url("admin/us-estimate-invoice"));
            }
        }
        foreach ($invoice->estimate_detail as $detail) {
            $s_heading = ($this->makeBoldText($detail->heading));
            $s_detail = ($this->makeBoldText($detail->detail));
            $detail->s_heading = $s_heading;
            $detail->s_detail = $s_detail;
        }
        $customers = Customer::where('type', 'usa')->find($invoice->customer_id);
        $view = (@$_REQUEST['version'] == '2')
            ? 'vendor.voyager.us-estimate-invoice.invoicePdfPrint247V2'
            : 'vendor.voyager.us-estimate-invoice.invoicePdfPrint247';
        $pdf = PDF::loadView($view, compact('invoice', 'customers', 'id'));
        if ($invoice->customer->company_id == 2) {
            $pdf = PDF::loadView('vendor.voyager.us-estimate-invoice.invoicePdfColorwing', compact('invoice', 'customers', 'id'));
        }
        //        $pdf = PDF::loadView('vendor.voyager.us-estimate-invoice.', compact('invoice', 'customers', 'id'));
        return $pdf->setOptions(commercialInvoicePdfOptions())->download($invoice->customer->company_name . ' Invoice.pdf');
    }


    public function viewOrder($id)
    {

        $invoice = UsEstimateInvoice::find($id);
        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        if ($invoice->invoice_type) {
            return view('vendor.voyager.commercial-orders.view-order', compact('customers', 'sale_represents', 'invoice'));
        } else {
            $material = UsOrderMaterial::all();
            $all_order_detail = array();
            $qty = array();
            foreach ($invoice->estimate_detail as $key => $single_inv) {
                $all_order_detail[$key] = $single_inv->MainRfqQueryDetail;
                $qty[$key] = $single_inv->unit_quantity;
            }
            $order_taking = $invoice->MainRfqQuery;
            $order_taking->order_Detail = collect($all_order_detail);
            foreach ($order_taking->order_Detail as $keynew => $dt) {
                $dt->usOrderdelImg = $dt->us_orderdel_img ?? $dt->usOrderdelImg;
                $dt->qtyselect = $qty[$keynew];
            }
            $ups_shipment_services = UpsShipmentService::all();
            return view('vendor.voyager.us_customer_order_leatest.query.read', compact('ups_shipment_services', 'customers', 'sale_represents', 'material', 'invoice', 'order_taking'));
        }
    }

    function makeBoldText($orimessage)
    {
        $styles = array('*' => 'b', '_' => 'i', '~' => 'strike');
        return preg_replace_callback(
            '/(?<!\w)([*~_])(.+?)\1(?!\w)/',
            function ($m) use ($styles) {
                return '<' . $styles[$m[1]] . '>' . $m[2] . '</' . $styles[$m[1]] . '>';
            },
            $orimessage
        );
    }

    function updateStatus(Request $request, $id)
    {
        $estimate = UsEstimateInvoice::with('estimate_detail.pdf_main', 'querymain', 'customer')->find($id);
        if (!$estimate) return ["status" => "error", "message" => "Estimate Invoice Not Found"];
        if ((int) $request->status === 2) {
            $profileMessage = customerInvoiceProfileMessage($estimate->customer);
            if ($profileMessage) {
                return ["status" => "error", "message" => $profileMessage];
            }
        }
        DB::beginTransaction();
        try {
            $user = Auth::user();
            if ($estimate->invoice_type != 1 && !$estimate->is_shipment_address_complete && $request->status == 2) {
                return ["status" => "error", "message" => 'Shipment Address Not Confirm'];
            }
            //            $statuses = collect($estimate->estimate_detail)->pluck('pdf_main.send_to_dieline')->filter();
            $dieStatuses = [];
            foreach ($estimate->estimate_detail as $detail) {
                $pdf = $detail->pdf_main;
                if ($pdf) {
                    $dieStatuses[] = $pdf->send_to_dieline;
                }
            }
            $dileStatusApprove = true;
            if ($dieStatuses) {
                $dieStatuses = array_values(array_unique($dieStatuses));
                if (count($dieStatuses) === 1) {
                    $dileStatusApprove = $dieStatuses[0] == 6;
                } else {
                    $dileStatusApprove = false;
                }
            }
            if (!$dileStatusApprove) {
                DB::rollBack();
                return ["status" => "error", "message" => 'Dile line is not completed'];
            }

            $estimate->status = $request->status;
            $estimate->save();
            $message = $request->status == 2 ? "Invoice Approved Successfully" : "Invoice Cancelled Successfully";
            if ($request->status == 2) {
                //                ddWithUserId(43,$estimate->estimate_detail);
                //                if ($statuses->unique()->count() !== 1 || $statuses->first() != 6) {
                //                    DB::rollBack();
                //                    return ["status" => "error", "message" => 'Dieline is not completed'];
                //                }
                if (Invoice::where('po_num', $estimate->po_num)->where('status', 2)->exists()) {
                    return ["status" => "error", "message" => "Invoice Already Against this Query"];
                }
                $invoice = (array)DB::table('us_estimate_invoice')->where('id', $id)->first();
                $invoice['estimate_id'] = $invoice['id'];
                unset($invoice["zoho_ref_type"], $invoice["zoho_ref_id"]);
                // if(!checkUserRoles("admin","sale-head")){
                // }
                // $invoice["sale_person"] = $user->name;
                // $invoice["sale_rep"] = $user->id;
                $invoiceFound = DB::table('invoices')->where('status', 2)->where('id', $id)->first();
                if ($invoiceFound) {
                    DB::rollBack();
                    return ["status" => "error", "message" => "Invoice Already Against this Query"];
                }
                DB::table('invoices')->insert($invoice);
                $details = DB::table('us_estimate_invoice_details')->where('invoice_id', $id)->get();
                foreach ($details as $detail) {
                    $row = (array)$detail;
                    unset($row["id"]);
                    DB::table('invoice_details')->insert($row);
                }
                $invoice = Invoice::find($id);
                $total_amount = $invoice->total;
                $commission_amount = $invoice->commission_amount;
                if ($total_amount > 0 && $commission_amount > 0) {
                    $commision_percentage = ($commission_amount * 100) / $total_amount;
                    DB::table('invoices')->where("id", $invoice->id)->update(["commision_percentage" => $commision_percentage]);
                }
            }
            if (isDomainLive() && $request->status == 2 && $estimate->customer_id != 1283 && $estimate->sale_rep != 10 && $estimate->sale_rep != 175) {

                $zohoInvoiceService = new ZohoInvoiceService();
                $zohoInvoiceService->sendInvoicesToZohoInvoice($id);
                //                $this->zohoEstimateService->changeEstimateInvoiceStatusInZoho($estimate->id);
                //                $this->zohoProjectService->updateProjectInZoho($estimate->querymain->prject_id);
            }
            DB::commit();
            return ["status" => "success", "message" => $message];
        } catch (\Exception $e) {
            DB::rollBack();
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public function confirmShipmentAddress(Request $request, $id)
    {
        $user = Auth::user();
        $estimateInvoice = UsEstimateInvoice::with("customer.customer_ship_to", "estimate_detail.shippingAddress")->find($id);
        if ($estimateInvoice) {
            if (hasRecordEditAccess($estimateInvoice->sale_rep, optional($estimateInvoice)->customer)) {
                $order_taking = $estimateInvoice->main_rfq_query;
                return view('vendor.voyager.us-estimate-invoice.confirmShipmentAddress', compact('estimateInvoice', 'order_taking'));
            } else {
                return redirect('admin/us-estimate-invoice')->with(['message' => 'Access Denied', 'alert-type' => 'error']);
            }
        } else {
            return redirect('admin/us-estimate-invoice')->with(['message' => 'Estimate Invoice Not Found', 'alert-type' => 'error']);
        }
    }

    public function updateShipmentAddress(Request $request, $id)
    {
        $user = Auth::user();
        $estimate = UsEstimateInvoice::with("estimate_detail")->find($id);
        if (!$estimate) {
            return redirect('admin/us-estimate-invoice')->with(['message' => 'Estimate Invoice Not Found', 'alert-type' => 'error']);
        }
        if (!hasRecordEditAccess($estimate->sale_rep, optional($estimate)->customer)) {
            return redirect('admin/us-estimate-invoice')->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }
        foreach ($estimate->estimate_detail as $detail) {
            if ($detail->ship_to === null) {
                $detail->ship_to = $request->shipping_id[$detail->id] ?? null;
                $detail->save();
            } else {
                return redirect('admin/us-estimate-invoice')->with(['message' => 'Already Shipment Confirmed', 'alert-type' => 'error']);
            }
        }
        return redirect('admin/us-estimate-invoice')->with(['message' => 'Shipment Address Confirmed', 'alert-type' => 'success']);
    }

    public function shipratecalculate(Request $request)
    {
        $air = $request->air;
        $occean = $request->occean;
        $weight = $request->weight;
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
                //             dd($rate,$weight, $r->pak_total);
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
    }

    public function updateShippingPrice(Request $request, $id)
    {
        $estimate = UsEstimateInvoice::find($id);
        $estimate->total = (int)$request->total;
        $estimate->shipping = (int)$request->shipping_total;
        $estimate->exwork = 2;
        $estimate->save();
        foreach ($request->editid as $key => $editid) {
            $detail = UsEstimateInvoiceDetails::find($editid);
            $detail->weight = $request->weight[$key] ?? 0;
            $detail->air = $request->air[$key] ?? 0;
            $detail->occean = $request->occean[$key] ?? 0;
            $detail->occean_shipment_price = $request->occeansingle[$key] ?? 0;
            $detail->air_shipment_price = $request->airsingle[$key] ?? 0;
            $detail->shipping = $request->shipping[$key] ?? 0;
            $detail->per_kg_cost_air = $request->per_kg_cost_air[$key] ?? 0;
            $detail->per_kg_cost_occean = $request->per_kg_cost_occean[$key] ?? 0;
            $detail->cal_per_kg_cost_occean = $request->cal_per_kg_cost_occean[$key] ?? 0;
            $detail->cal_per_kg_cost_air = $request->cal_per_kg_cost_air[$key] ?? 0;
            $detail->flat_ship = $request->flat_ship[$key] ?? 0;

            if (isset($request->air_time[$key])) {
                $detail->air_time = $request->air_time[$key];
            }
            if (isset($request->ocean_time[$key])) {
                $detail->ocean_time = $request->ocean_time[$key];
            }

            $detail->save();
        }

        // If return_to_order parameter is set, redirect to customer order latest page with pendingEstimateApproval tab
        if ($request->has('return_to_order') && $estimate->po_num && $estimate->po_num != 'manual') {
            return redirect(url("admin/us-customer-order-latests?tab=pendingEstimateApproval"))->with(['message' => 'Estimate Updated Successfully', 'alert-type' => 'success']);
        }

        return redirect('/admin/us-estimate-invoice');
    }

    /**
     * Admin-only: cancel shipping-calculate estimate and move related query
     * to Quote / Return to Rep / Request Price Revision.
     */
    public function cancelShippingCalculate(Request $request, $id)
    {
        if (!auth()->user() || !auth()->user()->hasRole('admin')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $action = (string) $request->input('action');
        $actionMap = [
            'quote' => 4,
            'return_to_rep' => 0,
            'price_revision' => 2,
        ];

        if (!isset($actionMap[$action])) {
            return response()->json(['status' => 'error', 'message' => 'Invalid cancel action'], 422);
        }

        $comments = trim((string) $request->input('comments', ''));
        if (in_array($action, ['return_to_rep', 'price_revision'], true) && $comments === '') {
            return response()->json(['status' => 'error', 'message' => 'Comments are required for this action'], 422);
        }

        $estimate = UsEstimateInvoice::with('querymain')->find($id);
        if (!$estimate) {
            return response()->json(['status' => 'error', 'message' => 'Estimate invoice not found'], 404);
        }

        if ((int) $estimate->status === 1) {
            return response()->json(['status' => 'error', 'message' => 'Estimate invoice is already cancelled'], 422);
        }

        if ((int) $estimate->status === 2) {
            return response()->json(['status' => 'error', 'message' => 'Approved estimate cannot be cancelled from this page'], 422);
        }

        $newStatus = $actionMap[$action];
        $statusLabels = [
            'quote' => 'Quote',
            'return_to_rep' => 'Return to Rep',
            'price_revision' => 'Price Revision',
        ];
        $statusLabel = $statusLabels[$action];

        DB::beginTransaction();
        try {
            $estimate->status = 1; // Cancelled
            $estimate->save();

            $query = $estimate->querymain;
            if ($query && $estimate->po_num !== 'manual') {
                $previousStatus = (int) $query->status_order;

                if (($previousStatus === 5 && $newStatus < 5) || $newStatus === 6) {
                    $invoice = Invoice::where('po_num', $query->id)
                        ->where('status', '!=', 1)
                        ->where('invoice_type', 0)
                        ->first();
                    if ($invoice) {
                        DB::rollBack();
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Invoice is Created. Please delete Invoice first then change status',
                        ], 422);
                    }
                }

                if ($previousStatus > 3) {
                    \App\QuoteReport::where('query_id', $query->id)->delete();
                }

                $query->status_order = $newStatus;
                $query->save();

                if ($comments !== '') {
                    $pendingApproval = new \App\PendingApproval();
                    $pendingApproval->module = 'query';
                    $pendingApproval->module_id = $query->id;
                    $pendingApproval->module_ref_no = $query->ref_order_id ?? $query->order_ref;
                    $pendingApproval->user_id = auth()->id();
                    $pendingApproval->status_name = $statusLabel;
                    $pendingApproval->status = 3;
                    $pendingApproval->comments = $comments;
                    $pendingApproval->save();
                }

                if (in_array($newStatus, [0, 2], true) && method_exists($this, 'notifySaleRepOnQueryReverse')) {
                    // no-op: notify lives on order controller
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }

        $queryId = $estimate->po_num && $estimate->po_num !== 'manual' ? $estimate->po_num : null;
        if ($action === 'quote' && $queryId) {
            $redirectUrl = url("admin/us-customer-order-latests/{$queryId}/quote");
        } elseif ($action === 'price_revision' && $queryId) {
            $redirectUrl = url("admin/us-customer-order-latests/calculate_price/web/{$queryId}/edit");
        } else {
            $redirectUrl = url('admin/us-customer-order-latests');
        }

        return response()->json([
            'status' => 'success',
            'message' => "Estimate cancelled. Query moved to {$statusLabel}.",
            'redirect_url' => $redirectUrl,
        ]);
    }
}
