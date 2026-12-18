<?php

namespace App\Http\Controllers\UsCustomers;

use App\Models\Customer;
use App\Http\Controllers\Controller;
use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use App\Services\UpsManualTrackingService;
use App\UsOrderPackingListOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Response;
use \SoapClient;
use \SoapHeader;
use TheSeer\Tokenizer\Exception;
use App\Services\UpsTrackingService;
use App\Services\FedExTrackingService;
use App\Services\DaylightTransportTrackingService;
use App\Services\ODFLShipmentTracking;
use Carbon\Carbon;

class UsShipmentTrackingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    protected $fedexService;
    protected $daylightTransportService;
    protected $ODFLShipmentTracking;

    public function __construct(FedExTrackingService $fedexService, DaylightTransportTrackingService $daylightTransportService,ODFLShipmentTracking $ODFLShipmentTracking)
    {
        $this->fedexService = $fedexService;
        $this->daylightTransportService = $daylightTransportService;
        $this->ODFLShipmentTracking=$ODFLShipmentTracking;
    }
    public function index(Request $request)
    {
        $reload = $request->get('reload');

        if ((string) $reload === '1') {
            $startDate = Carbon::now()->subDays(30)->startOfDay();
            $endDate = Carbon::now()->endOfDay();

            UsShipmentTracking::where('status', -1)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->update([
                    'status' => 0,
                    'procees_check' => 0
                ]);
        }

        $shipmentTabs = [
            'all' => [],
            'transit' => [],
            'partial_delivered' => [],
            'dispute' => [],
            'delivered' => [],
            'invalid' => [],
        ];

        $dateFilters = dateFilters();
        $dateFilter = $request->get('date_filter', 'last_3_month');
        if ($dateFilter === 'custom' && $request->filled('date_from') && $request->filled('date_to')) {
            $dateFrom = Carbon::parse($request->get('date_from'))->startOfDay()->toDateTimeString();
            $dateTo = Carbon::parse($request->get('date_to'))->endOfDay()->toDateTimeString();
        } elseif (isset($dateFilters[$dateFilter])) {
            [$dateFrom, $dateTo] = $dateFilters[$dateFilter];
        } else {
            $dateFilter = 'last_3_month';
            [$dateFrom, $dateTo] = $dateFilters['last_3_month'];
        }

        $customerId = $request->get('customer_id');
        $shipVia = $request->get('ship_via');
        $search = trim((string) $request->get('search', ''));

        $shipmentsQuery = UsShipmentTracking::query()
            ->join('customers', 'us_shipment_tracking.customer_id', '=', 'customers.id')
            ->whereBetween('us_shipment_tracking.created_at', [$dateFrom, $dateTo])
            // ->whereIn('customers.company_id', getCompanyIdForAccountantRole())
            ->orderBy('us_shipment_tracking.id', 'desc')
            ->select([
                'us_shipment_tracking.id',
                'us_shipment_tracking.type',
                'us_shipment_tracking.ship_via',
                'us_shipment_tracking.status',
                'us_shipment_tracking.tracking_number',
                'us_shipment_tracking.refrence',
                'us_shipment_tracking.no_of_packages',
                'us_shipment_tracking.pending_pieces',
                'us_shipment_tracking.ship_date',
                'us_shipment_tracking.delivery_date',
                'us_shipment_tracking.json',
                'us_shipment_tracking.packing_id',
                'us_shipment_tracking.customer_id',
                'customers.company_name',
            ]);

        if (!empty($customerId)) {
            $shipmentsQuery->where('us_shipment_tracking.customer_id', $customerId);
        }

        if (!empty($shipVia)) {
            $shipmentsQuery->where(function ($q) use ($shipVia) {
                $q->where('us_shipment_tracking.type', $shipVia)
                    ->orWhere('us_shipment_tracking.ship_via', 'like', '%' . $shipVia . '%');
            });
        }

        if ($search !== '') {
            $shipmentsQuery->where(function ($q) use ($search) {
                $q->where('us_shipment_tracking.tracking_number', 'like', '%' . $search . '%')
                    ->orWhere('us_shipment_tracking.refrence', 'like', '%' . $search . '%')
                    ->orWhere('customers.company_name', 'like', '%' . $search . '%');

                if (UsShipmentTracking::pivotReady()) {
                    $q->orWhereExists(function ($sub) use ($search) {
                        $sub->select(DB::raw(1))
                            ->from('us_shipment_tracking_packing_lists as stp')
                            ->join('us_order_packing_lists as opl', 'opl.id', '=', 'stp.packing_list_id')
                            ->whereColumn('stp.us_shipment_tracking_id', 'us_shipment_tracking.id')
                            ->where('opl.packing_ref', 'like', '%' . $search . '%');
                    });
                } else {
                    $q->orWhereExists(function ($sub) use ($search) {
                        $sub->select(DB::raw(1))
                            ->from('us_order_packing_lists as opl')
                            ->whereColumn('opl.id', 'us_shipment_tracking.packing_id')
                            ->where('opl.packing_ref', 'like', '%' . $search . '%');
                    });
                }
            });
        }

        if (UsShipmentTracking::pivotReady()) {
            $shipmentsQuery->with('packingLists');
        }

        $shipments = $shipmentsQuery->get();

        // One row per tracking_number (post-pivot there should already be one)
        $uniqueShipments = [];
        foreach ($shipments as $shipment) {
            $tn = $shipment->tracking_number;
            if (!isset($uniqueShipments[$tn]) || (int) $shipment->id > (int) $uniqueShipments[$tn]->id) {
                $uniqueShipments[$tn] = $shipment;
            }
        }

        $allLinkedPackingIds = [];
        foreach ($uniqueShipments as $shipment) {
            foreach ($shipment->linkedPackingListIds() as $pid) {
                $allLinkedPackingIds[$pid] = $pid;
            }
        }
        $packingRefMap = empty($allLinkedPackingIds)
            ? []
            : UsOrderPackingList::whereIn('id', array_values($allLinkedPackingIds))
                ->get()
                ->mapWithKeys(fn ($pl) => [$pl->id => $pl->packing_ref])
                ->all();

        foreach ($uniqueShipments as $tn => $shipment) {
            $linkedIds = $shipment->linkedPackingListIds();
            $shipment->packing_refs = collect($linkedIds)
                ->map(fn ($pid) => $packingRefMap[$pid] ?? null)
                ->filter()
                ->values()
                ->all();
            $shipment->packing_refs_label = implode(', ', $shipment->packing_refs);

            $jsonData = json_decode($shipment->json);
            $shipment->service_type = $this->resolveBrowseServiceType($shipment, $jsonData);

            $status = $shipment->status;
            switch ($status){
                case -1:
                    $shipment->status_html = '<h6 style="width: 137px" class="text-capitalize text-danger font-weight-bold"> Either tracking number is wrong or api response is changed</h6>';
                    $shipmentTabs["all"][] = $shipment;
                    $shipmentTabs["invalid"][] = $shipment;
                    break;
                case 0:
                    $shipment_status = "";
                    if($jsonData){
                        if (strlen($shipment->tracking_number) == 10) {
                            // DHL tracking
                            $shipment_status = @$jsonData->status->description ?? "";
                        } elseif (strlen($shipment->tracking_number) == 12) {
                            // FedEx tracking
                            if (is_array($jsonData)) {
                                $shipment_status = @$jsonData['status_description'] ?? "";
                            } else {
                                $shipment_status = @$jsonData->status_description ?? "";
                            }
                        } elseif (strlen($shipment->tracking_number) == 11 || (strlen($shipment->type) > 0 && stripos($shipment->type, 'daylight') !== false)) {
                            // Daylight Transport tracking
                            if (is_array($jsonData)) {
                                $shipment_status = @$jsonData['status_description'] ?? "";
                            } else {
                                $shipment_status = @$jsonData->status_description ?? "";
                            }
                        } else {
                            // UPS tracking (default)
                            $shipment_status = @$jsonData->Shipment->Package[0]->Activity[0]->description ?? "";
                        }
                    }
                    $shipment->status_html = '<h4 class="text-capitalize text-warning font-weight-bold">Transit</h4><p>'.$shipment_status.'</p>';
                    $shipmentTabs["all"][] = $shipment;
                    $shipmentTabs["transit"][] = $shipment;
                    break;
                case 1:
                    $shipment->status_html = '<h4 class="text-capitalize text-info font-weight-bold">Partial Delivered</h4>';
                    $shipmentTabs["all"][] = $shipment;
                    $shipmentTabs["partial_delivered"][] = $shipment;
                    break;
                case 2:
                    $shipment->status_html = '<h4 class="text-capitalize text-danger font-weight-bold">Dispute</h4>';
                    $shipmentTabs["all"][] = $shipment;
                    $shipmentTabs["dispute"][] = $shipment;
                    break;
                case 3:




                    $shipment->status_html = '<h4 class="text-capitalize text-success font-weight-bold">Delivered</h4>';
                    $shipmentTabs["all"][] = $shipment;
                    $shipmentTabs["delivered"][] = $shipment;
                    break;
                default:
                    break;

            }
        }










        $customers = Customer::query()
            ->where('type', 'usa')
            ->whereIn('company_id', getCompanyIdForAccountantRole())
            ->orderBy('company_name')
            ->get(['id', 'company_name']);

        $shipViaOptions = ['ups', 'fedex', 'dhl', 'daylight', 'odfl'];

        return view('vendor.voyager.us-shipment-tracking.browse', compact(
            'shipmentTabs',
            'customers',
            'shipViaOptions',
            'dateFilter',
            'customerId',
            'shipVia',
            'search',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        if (@$request->id) {
            $id = $request->id;
            $custid = $request->custid;
            $packing_ref = $request->packing_ref;
            $customer = Customer::where('type', 'usa')->get();
//dd('as');
            return view('vendor.voyager.us-shipment-tracking.createauto', compact('id', 'custid', 'packing_ref', 'customer'));

        }
        // Allow selecting multiple packing lists for the same tracking number
        $customer = Customer::with('packing_list')->where('type', 'usa')->get();

        return view('vendor.voyager.us-shipment-tracking.create', compact('customer'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $packingIds = $request->input('packing_id');
        if (!is_array($packingIds)) {
            $packingIds = ($packingIds !== null && $packingIds !== '') ? [$packingIds] : [];
        }
        $packingIds = array_values(array_unique(array_filter(array_map('intval', $packingIds))));

        if (empty($packingIds)) {
            return redirect('admin/us-shipment-tracking/create')->with([
                'message' => 'Please select at least one packing list',
                'alert-type' => 'error',
            ]);
        }

        $trackingNumbers = @$request->check == 'multiple'
            ? (array) ($request->tracking_number ?? [])
            : [(string) $request->tracking_number];

        $linked = 0;
        $alreadyLinked = 0;

        foreach ($trackingNumbers as $tracking) {
            $trackingNumber = str_replace(' ', '', (string) $tracking);
            if ($trackingNumber === '') {
                continue;
            }

            $result = $this->linkTrackingToPackingLists($trackingNumber, $packingIds, [
                'customer_id' => $request->cname,
                'refrence' => $request->refrence,
                'type' => $request->type,
                'inv_no' => $request->inv_no,
                'exp_date_check' => $request->exp_date_check,
                'exp_date' => $request->exp_date,
            ]);
            $linked += $result['linked'];
            $alreadyLinked += $result['skipped'];
        }

        if ($linked === 0 && $alreadyLinked > 0) {
            return redirect('admin/us-shipment-tracking')->with([
                'message' => 'Tracking number already linked to the selected packing list(s)',
                'alert-type' => 'error',
            ]);
        }

        if ($linked === 0) {
            return redirect('admin/us-shipment-tracking/create')->with([
                'message' => 'Please enter a valid tracking number',
                'alert-type' => 'error',
            ]);
        }

        $msg = $linked === 1
            ? 'Shipment Detail Added Successfully'
            : "Tracking linked to {$linked} packing list(s) successfully";

        return redirect('admin/us-shipment-tracking')->with([
            'message' => $msg,
            'alert-type' => 'success',
        ]);
    }

    /**
     * One tracking row + pivot links to packing lists.
     *
     * @param  array<int,int>  $packingIds
     * @param  array<string,mixed>  $meta
     * @return array{linked:int,skipped:int}
     */
    private function linkTrackingToPackingLists(string $trackingNumber, array $packingIds, array $meta = []): array
    {
        $packingIds = array_values(array_unique(array_filter(array_map('intval', $packingIds))));
        if (empty($packingIds)) {
            return ['linked' => 0, 'skipped' => 0];
        }

        $shipment = UsShipmentTracking::where('tracking_number', $trackingNumber)->first();

        if (!$shipment) {
            $shipment = new UsShipmentTracking();
            $shipment->customer_id = $meta['customer_id'] ?? null;
            $shipment->tracking_number = $trackingNumber;
            $shipment->refrence = $meta['refrence'] ?? null;
            $shipment->type = $meta['type'] ?? null;
            $shipment->inv_no = $meta['inv_no'] ?? null;
            $shipment->exp_date_check = $meta['exp_date_check'] ?? null;
            $shipment->exp_date = $meta['exp_date'] ?? null;
            $shipment->packing_id = $packingIds[0]; // legacy column
            $shipment->save();
        } else {
            foreach (['customer_id', 'refrence', 'type', 'inv_no', 'exp_date_check', 'exp_date'] as $field) {
                if (array_key_exists($field, $meta) && $meta[$field] !== null && $meta[$field] !== '') {
                    $shipment->{$field} = $meta[$field];
                }
            }
            if ($shipment->isDirty()) {
                $shipment->save();
            }
        }

        $result = $shipment->attachPackingLists($packingIds);

        // ColorWing portal: packing list shipped (tracking linked) => Ship status
        try {
            app(\App\Services\ColorwingPackingListShipNotifyService::class)
                ->notifyShippedForIds($packingIds);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error(
                'ColorWing ship notify after tracking link failed: ' . $e->getMessage()
            );
        }

        return $result;
    }


    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */


    public function show($tracking_number)
    {
        $rawTracking = $tracking_number;
        $tracking_number = function_exists('normalizeTrackingNumber')
            ? normalizeTrackingNumber($tracking_number)
            : $tracking_number;
        $carrier = trackCarrier($tracking_number);
        $shipment = UsShipmentTracking::query()
            ->where(function ($q) use ($tracking_number, $rawTracking) {
                $q->where('tracking_number', $tracking_number)
                    ->orWhere('tracking_number', $rawTracking);
            })
            ->first();
        if (!$shipment) {
            return redirect('admin/us-shipment-tracking')->with([
                'message' => 'Tracking number not found in system.',
                'alert-type' => 'error',
            ]);
        }
        $result = json_decode($shipment->json);
        $us = $shipment;
           if($carrier=="fadex"){
               if($shipment->status == 3 || $shipment->status == 2){

               }else{
                   try {
                       $result = $this->fedexService->track($tracking_number);
                       $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                   } catch (\Exception $e) {
                       return redirect('admin/us-shipment-tracking')->with(['message' => 'FedEx tracking error: ' . $e->getMessage(), 'alert-type' => 'error']);
                   }
               }
               $us->customer_name = $us->customer->company_name;
               $us->inv_ref = @$us->invoice->inv_ref;
               // Saved tracking JSON decodes to stdClass, while the FedEx
               // service returns an array. Keep the view contract consistent.
               $result = json_decode(json_encode($result), true) ?: [];
               return view('vendor.voyager.us-shipment-tracking.read-fedex', compact('result', 'tracking_number', 'us'));

           }elseif($carrier=="ups"){
               $resp = null;
               $liveError = null;

               // Delivered / dispute: prefer stored history (UPS purges old trackings → 151044)
               if ((int) $shipment->status === 3 || (int) $shipment->status === 2) {
                   $resp = $result;
               } else {
                   $liveResult = $this->trackViaNewUpsApi($tracking_number, new UpsTrackingService());
                   if ($liveResult instanceof \Illuminate\Http\JsonResponse) {
                       $liveError = $liveResult->getData(true)['error'] ?? 'UPS tracking request failed.';
                   } elseif (is_array($liveResult) && ($liveResult[0] ?? null) === 'error') {
                       $liveError = 'Something went wrong';
                   } else {
                       $resp = is_array($liveResult) && array_key_exists(0, $liveResult)
                           ? $liveResult[0]
                           : $liveResult;
                       $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first() ?: $shipment;
                   }
               }

               // Live failed or empty → fall back to saved JSON (e.g. delivered months ago)
               if ($resp === null && !empty($shipment->json)) {
                   $resp = json_decode($shipment->json);
               }

               // UPS data may come from JSON storage (stdClass) or the live
               // service (array). Both views expect one object shape.
               $resp = $this->normalizeUpsTrackingResponse($resp);

               if (!is_object($resp) || !isset($resp->Shipment) || !is_object($resp->Shipment)) {
                   return redirect('admin/us-shipment-tracking')->with([
                       'message' => $liveError
                           ?: 'UPS tracking details are unavailable or have an invalid response format.',
                       'alert-type' => 'error',
                   ]);
               }

               $resp->Shipment->Package = $resp->Shipment->Package ?? [];
               if (is_object($resp->Shipment->Package)) {
                   $resp->Shipment->Package = [$resp->Shipment->Package];
               }
               if (!is_array($resp->Shipment->Package)) {
                   $resp->Shipment->Package = [];
               }
               $resp->Shipment->deliver_count = $resp->Shipment->deliver_count
                   ?? collect($resp->Shipment->Package)->where('type_status', 1)->count();
               $resp->Shipment->totalpackage = $resp->Shipment->totalpackage
                   ?? count($resp->Shipment->Package);
               $resp->Shipment->pending = $resp->Shipment->pending
                   ?? max(0, (int) $resp->Shipment->totalpackage - (int) $resp->Shipment->deliver_count);

               $us->customer_name = optional($us->customer)->company_name ?? 'N/A';
               $us->inv_ref = @$us->invoice->inv_ref;
               if (auth()->user()->id == 43) {
                return view('vendor.voyager.us-shipment-tracking.read3', compact('resp', 'tracking_number', 'us'));
            } else {
                return view('vendor.voyager.us-shipment-tracking.read2', compact('resp', 'tracking_number', 'us'));
            }

           }elseif ($carrier=="daylight"){
               if($shipment->status == 3 || $shipment->status == 2){

               }else {
                   $result = $this->daylightTransportService->track($tracking_number);
                   $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                   if (@$result[0] == "error") {
                       return redirect('admin/us-shipment-tracking')->with(['message' => 'Something went wrong', 'alert-type' => 'error']);
                   }
                   $resp = $result;
                   $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();

               }
               $us->customer_name = @$us->customer->company_name;
               $us->inv_ref = @$us->invoice->inv_ref;
               return view('vendor.voyager.us-shipment-tracking.read-daylight', compact('result', 'tracking_number', 'us'));
           }elseif ($carrier=="odfl"){
               if($shipment->status == 3 || $shipment->status == 2){
                   $result = json_decode($shipment->json, true);
               }else {
                   try {
                       $result = $this->ODFLShipmentTracking->trackODFLShipment($tracking_number);
                       $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                   } catch (\Exception $e) {
                       return redirect('admin/us-shipment-tracking')->with(['message' => 'ODFL tracking error: ' . $e->getMessage(), 'alert-type' => 'error']);
                   }
               }
               $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
               $us->customer_name = @$us->customer->company_name;
               $us->inv_ref = @$us->invoice->inv_ref;
               return view('vendor.voyager.us-shipment-tracking.read-odfl', compact('result', 'tracking_number', 'us'));
           }else{
               dd("not provided");
           }


    }

    /**
     * Normalize UPS responses from live API and legacy JSON column formats.
     */
    private function normalizeUpsTrackingResponse($response)
    {
        // Some legacy rows contain JSON encoded more than once.
        for ($attempt = 0; $attempt < 2 && is_string($response); $attempt++) {
            $decoded = json_decode($response);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return null;
            }
            $response = $decoded;
        }

        // Older API responses were saved as the first item of an array.
        if (is_array($response)) {
            $response = $response[0] ?? null;
        }

        $response = json_decode(json_encode($response));

        // Support wrappers used by different generations of the UPS API.
        foreach (['TrackResponse', 'trackResponse'] as $wrapper) {
            if (is_object($response) && isset($response->{$wrapper})) {
                $response = $response->{$wrapper};
                break;
            }
        }

        return is_object($response) ? $response : null;
    }


    public function ups_tracking($tracking_number)
    {
//        $tracking_number="1Z428AE88829798627";
        //Configuration

        $access = "4DC2BD21899B2415";
        $userid = "pakistan@print24";
        $passwd = "Importcontrol247!";
        $wsdl = "wsdl/Track.wsdl";
        $operation = "ProcessTrack";
        $endpointurl = 'https://onlinetools.ups.com/webservices/Track';
        $outputFileName = "XOLTResult.xml";
        $result = "Result.txt";


        //create soap request

//    print_r($request);
//            return $request;


        try {
//            dd('asd');

            $mode = array
            (
                'soap_version' => 'SOAP_1_1',  // use soap 1.1 client
                'trace' => 1
            );

            // initialize soap client
            $client = new SoapClient($wsdl, $mode);
            //set endpoint url
            $client->__setLocation($endpointurl);


            //create soap header
            $usernameToken['Username'] = $userid;
            $usernameToken['Password'] = $passwd;
            $serviceAccessLicense['AccessLicenseNumber'] = $access;
            $upss['UsernameToken'] = $usernameToken;
            $upss['ServiceAccessToken'] = $serviceAccessLicense;


            $header = new SoapHeader('http://www.ups.com/XMLSchema/XOLTWS/UPSS/v1.0', 'UPSSecurity', $upss);
            $client->__setSoapHeaders($header);
            // ddWithUserId(43,$client,$tracking_number);


            //get response
            // try {
                $resp = $client->__soapCall($operation, array($this->processTrack($tracking_number)));

                               ddWithUserId(43,$resp,$tracking_number);


                if (is_array($resp->Shipment->Package)) {
//dd($resp->Shipment->ShipmentAddress);
                } else {
//                @dd($resp->Shipment->ShipmentAddress[0]->Address->AddressLine);
                    $arr = [];

                    $arr[] = $resp->Shipment->Package;
                    $resp->Shipment->Package = $arr;


                }

                if (is_array($resp->Shipment->ShipmentAddress)) {
                    $resp->delivery_address = @$resp->Shipment->ShipmentAddress[1]->Address->PostalCode . " " . @$resp->Shipment->ShipmentAddress[1]->Address->StateProvinceCode . " " . @$resp->Shipment->ShipmentAddress[1]->Address->City . " ," . @$resp->Shipment->ShipmentAddress[1]->Address->CountryCode;

                } else {
                    $resp->delivery_address = @$resp->Shipment->ShipmentAddress->Address->PostalCode . " " . @$resp->Shipment->ShipmentAddress->Address->StateProvinceCode . " " . @$resp->Shipment->ShipmentAddress->Address->City . " ," . @$resp->Shipment->ShipmentAddress->Address->CountryCode;

                }
                $deliver_count = 0;
//dd($resp->Shipment->ShipmentAddress);
                $resp->total_weight = @$resp->Shipment->ShipmentWeight->Weight . " " . @$resp->Shipment->ShipmentWeight->UnitOfMeasurement->Code;
                $resp->description = @$resp->Shipment->Service->Description;
//            $resp->pick_up_date=date('m-d-Y',strtotime($resp->Shipment->PickupDate));
//            $resp->pick_up_date=date('Y-m-d',strtotime($resp->Shipment->PickupDate));

                foreach ($resp->Shipment->Package as $key => $dt) {


                    if (is_array($dt->Activity)) {
//dd($resp->Shipment->ShipmentAddress);
                    } else {
//                @dd($resp->Shipment->ShipmentAddress[0]->Address->AddressLine);
                        $arr = [];

                        $arr[] = $dt->Activity;
                        $dt->Activity = $arr;


                    }

//dd($dt->Activity);
                    if (@$dt->Activity[0]->Status->Description == 'Delivered') {

                        $deliver_count = $deliver_count + 1;

                        $dt->type_status = 1;

                    } else {
                        $dt->type_status = 0;
                    }

                    $date = date('m-d-Y', strtotime($dt->Activity[0]->Date));
                    $time = date('H:i:s', strtotime($dt->Activity[0]->Time));
                    $date5 = date('Y-m-d', strtotime($dt->Activity[0]->Date));
                    $time5 = date('H:i:s', strtotime($dt->Activity[0]->Time));
                    $dt->timestamp = $date . " " . $time;
                    $dt->description = @$dt->Activity[0]->Status->Description;
                    $dt->total_weight = @$dt->PackageWeight->Weight . " " . $dt->PackageWeight->UnitOfMeasurement->Code;
                    $resp->pick_up_date = 0;
                    foreach ($dt->Activity as $key11 => $detail) {

                        if ($detail->Status->Description == 'Origin Scan') {
                            $resp->pick_up_date = date('m-d-Y', strtotime($detail->Date));
                            $resp->pick_up_date_ship = $detail->Date;

                        }


                        $date1 = date('m-d-Y', strtotime($detail->Date));
                        $time1 = date('H:i:s', strtotime($detail->Time));
                        $detail->timestamp = $date1 . " " . $time1;
                        $detail->full_address = @$detail->ActivityLocation->Address->City . " ," . @$detail->ActivityLocation->Address->CountryCode;
                        $detail->description = @$detail->Status->Description;
                    }
                    if ($resp->pick_up_date == 0) {
                        $last = $dt->Activity[count($dt->Activity) - 1];
                        $resp->pick_up_date = date('m-d-Y', strtotime($last->Date));
                        $resp->pick_up_date_ship = $last->Date;
                    }

                }
//            dd($resp->delivery_address);

                $total = count($resp->Shipment->Package);
                $pending = $total - $deliver_count;
                $resp->Shipment->totalpackage = $total;
                $resp->Shipment->pending = $pending;
                $resp->Shipment->deliver_count = $deliver_count;


                //get status
//    echo "Response Status: " . $resp->Response->ResponseStatus->Description ."\n";
//    echo "Response Status: " .$client->__getLastResponse() ."\n";

                $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                $us->customer_name = $us->customer->company_name;
                $us->inv_ref = @$us->invoice->inv_ref;


//dd($check);

                $shipment = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                if ($total == $deliver_count) {

                    $shipment->status = 3;
                    $shipment->delivery_date = $date5 . " " . $time5;;
                    $resp->delivery_date = $date5;
                } elseif ($deliver_count > 0) {
                    $shipment->status = 1;

                    if ($shipment->exp_date_check) {
                        $resp->exp_delivery_date = date('m-d-Y', strtotime($us->exp_date));
                    } else {
                        if (@$resp->Shipment->DeliveryDetail) {
                            $resp->exp_delivery_date = date('m-d-Y', strtotime($resp->Shipment->DeliveryDetail->Date));
                        }

                    }
                } else {
                    if ($shipment->exp_date_check) {
                        $resp->exp_delivery_date = date('m-d-Y', strtotime($us->exp_date));
                    } else {
                        if (@$resp->Shipment->DeliveryDetail) {
                            $resp->exp_delivery_date = date('m-d-Y', strtotime($resp->Shipment->DeliveryDetail->Date));
                        }

                    }

                }

                $shipment->ship_date = date('Y-m-d', strtotime($resp->pick_up_date_ship));

//            $shipment->ship_date=$resp->pick_up_date_ship;
//
//
//            dd($shipment,date('Y-m-d',strtotime($us->pickup_date)), $resp->pick_up_date_ship);
//            @dd($shipment->pending_pieces);
                $shipment->pending_pieces = $resp->Shipment->pending;

//            $date = date($resp->Shipment->Package[0]->timestamp);
//
//          //  dd($date);
//
//            $new_date = date("d-m-Y", strtotime($resp->Shipment->Package[0]->timestamp));
//          //  $newDate = date("d-m-Y", strtotime($originalDate));
//            dd($new_date);
//         //   dd($resp->Shipment->Package[0]->timestamp);
                $shipment->no_of_packages = $total;


                $sort_package = $this->package_sort($resp->Shipment->Package);


                $resp->Shipment->Package = $sort_package;


                $result = [];
                $result[] = $resp;
                $result[] = $us;

//      dd($result);
                $shipment->json = json_encode($resp);

                $shipment->save();
//                dd($shipment);

//        if($tracking_number=="1Z78Y2X6042189770") {
//            dd($shipment);
//        }
//             } catch (\SoapFault $fault) {
// //                dd($fault);
//                 $data = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
//                 $data->status = -1;
//                 $data->save();

//                 $data = [];
//                 $data[] = "error";
//                 $data[] = $fault;
//                 return $data;


//             }
            return $result;

        } catch (Exception $ex) {

            $data = [];
            $data[] = "error";
            $data[] = $ex;
            return $data;
        }


    }

    public function package_sort($packages)
    {

        for ($i = 0; $i < count($packages); $i++) {
            foreach ($packages as $key => $package) {
                if ((count($packages) - 1) == $key) {
                    break;
                }


                try {
                    if (@$packages[$key]->type_status > @$packages[$key + 1]->type_status) {


                        $temp = $packages[$key + 1];
                        $packages[$key + 1] = $packages[$key];
                        $packages[$key] = $temp;
                    }

                } catch (\Exception $e) {
                    dd($packages, $key, $e, count($packages));
                }


            }
        }


        return $packages;

    }


    function array_sort_by_column(&$result, $col, $dir)
    {
        $sort_col = array();
        foreach ($result as $key => $row) {
            $sort_col[$key] = $row[$col];
        }

        array_multisort($sort_col, $dir, $result);
    }
    public function trackViaNewUpsApi($tracking_number,UpsTrackingService $ups)
    {

        try {
            $data = $ups->track($tracking_number);
            return $data;
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function dhl_tracking($tracking_number)
    {
        header('Accept: application/json'); // Specify the type of data
        header('DHL-API-Key: '); // Specify the type of data
        $ch = curl_init('https://api-eu.dhl.com/track/shipments?trackingNumber=' . $tracking_number . '&service=express'); // Initialise cURL
        // $post = json_encode($post); // Encode the data array into a JSON string

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json', 'DHL-API-Key: wbrjBeOOicyIgVYE02pNv5Y14WpGaNw7')); // Inject the token into the header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");

        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
        $result = curl_exec($ch); // Execute the cURL statement
        curl_close($ch); // Close the cURL connection

//        $result1= Response::json($result);
//        $result2=($result1->getOriginalContent());

        $check = json_decode($result, true);
//        dd($check);
        $resp = array();

        if (@$check['shipments']) {
//dd($check);


            $shipment = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
//        @dd($check['Shipments']);
            if (@$check['shipments'][0]['status']['status'] == 'delivered') {

                $shipment->status = 3;
                $shipment->delivery_date = $check['shipments'][0]['status']['timestamp'];
                $shipment->pending_pieces = 0;
                $resp['Shipment']['deliver_count'] = 1;

                $resp['Shipment']['pending'] = 0;
            } else {
                $resp['Shipment']['pending'] = $check['shipments'][0]['details']['totalNumberOfPieces'];

                $shipment->pending_pieces = $check['shipments'][0]['details']['totalNumberOfPieces'];
            }
            $resp['Shipment']['totalpackage'] = $check['shipments'][0]['details']['totalNumberOfPieces'];
            foreach ($check['shipments'][0]['events'] as $detail) {
//            dd($detail);
                if ($detail['description'] == 'Shipment Accepted') {
                    $resp['pick_up_date'] = date('m-d-Y', strtotime($detail['timestamp']));
                    $resp['pick_up_date_ship'] = $detail['timestamp'];
                }
            }
//         dd($shipment);
            $shipment->no_of_packages = $check['shipments'][0]['details']['totalNumberOfPieces'];
            $shipment->ship_date = date('Y-m-d', strtotime(@$shipment->created_at));

            $data = $check['shipments'][0];
//        return json_decode($result1);

            $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
            $us->customer_name = $us->customer->company_name;
            $us->inv_ref = @$us->invoice->inv_ref;
            $resp['delivery_address'] = $data['destination']['address']['addressLocality'];
            $resp['description'] = "DHL Service";
            $resp['Shipment']['Package'][0]['Activity'][0]['Date'] = date('m-d-Y', strtotime($check['shipments'][0]['events'][0]['timestamp']));
//        dd(date('m-d-Y', strtotime($check['shipments'][0]['events'][0]['timestamp'])));
            $result = [];
            $result[] = $resp;
            $result[] = $us;
            $result[] = $data;

            $shipment->json = json_encode($data);

            $shipment->save();
//dd($data,$user);

            return $result;
        } else {
            $data = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
            $data->status = -1;
            $data->save();
        }
    }


    public function tracking($tracking_id)
    {
        $data = explode('-', $tracking_id);
        $id = $data[1] - 1087544;

        $tracking_number = UsShipmentTracking::find($id)->tracking_number;

        $result = [];
        $count = strlen($tracking_number);
        $data = UsShipmentTracking::where('tracking_number', $tracking_number)->first();

        if ($count == 10) {
            // DHL tracking
            $result = $this->dhl_tracking($tracking_number);
        } elseif ($count == 12) {
            // FedEx tracking
            if ($data->status == 3) {
                // Already delivered - use cached data
                $result = json_decode($data->json, true);
            } else {
                // Fetch fresh data
                try {
                    $result = $this->fedexService->track($tracking_number);
                } catch (\Exception $e) {
                    $result = json_decode($data->json, true);
                }
            }
        } elseif ($count == 18) {
            // UPS tracking
            if ($data->status == 0 || $data->status == 1) {
                $result = $this->ups_tracking($tracking_number);
            } elseif ($data->status == 3 || $data->status == 2) {
                $result = [];
                $result[] = json_decode($data->json, 2);
                $result[] = $data;
            } else {
                $result = $this->ups_tracking($tracking_number);
            }
        } elseif ($count == 11 || (strlen($data->type) > 0 && stripos($data->type, 'daylight') !== false)) {
            // Daylight Transport tracking
            if ($data->status == 0 || $data->status == 1) {
                try {
                    $result = $this->daylightTransportService->track($tracking_number);
                    $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                    $result = [$result, $us];
                } catch (\Exception $e) {
                    $result = [];
                    $result[] = json_decode($data->json, true);
                    $result[] = $data;
                }
            } elseif ($data->status == 3 || $data->status == 2) {
                $result = [];
                $result[] = json_decode($data->json, true);
                $result[] = $data;
            } else {
                try {
                    $result = $this->daylightTransportService->track($tracking_number);
                    $us = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
                    $result = [$result, $us];
                } catch (\Exception $e) {
                    $result = [];
                    $result[] = json_decode($data->json, true);
                    $result[] = $data;
                }
            }
        } else {
            // Default to UPS for backward compatibility
            if ($data->status == 0 || $data->status == 1) {
                $result = $this->ups_tracking($tracking_number);
            } elseif ($data->status == 3 || $data->status == 2) {
                $result = [];
                $result[] = json_decode($data->json, 2);
                $result[] = $data;
            } else {
                $result = $this->ups_tracking($tracking_number);
            }
        }

        return $result;
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $data = UsShipmentTracking::find($id);
        if ($data && UsShipmentTracking::pivotReady()) {
            $data->load('packingLists');
        }
        $customer = Customer::with('packing_list')->where('type', 'usa')->get();

        return view('vendor.voyager.us-shipment-tracking.edit', compact('customer', 'data'));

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

        $shipment = UsShipmentTracking::findOrFail($id);
        $shipment->tracking_number = $request->tracking_number;
        $shipment->refrence = $request->refrence;
        $shipment->status = (int) $request->status;

        $shipment->exp_date_check = $request->exp_date_check;
        $shipment->exp_date = $request->exp_date;

        // Manual Delivered → set delivery_date so browse shows Delivered correctly
        if ((int) $shipment->status === 3) {
            $deliveryDate = $request->filled('delivery_date')
                ? $request->delivery_date
                : ($shipment->delivery_date
                    ? date('Y-m-d', strtotime($shipment->delivery_date))
                    : Carbon::now()->toDateString());
            $shipment->delivery_date = $deliveryDate . ' 00:00:00';
            if ($shipment->pending_pieces === null || (int) $shipment->pending_pieces > 0) {
                $shipment->pending_pieces = 0;
            }
        } elseif ($request->filled('delivery_date')) {
            $shipment->delivery_date = $request->delivery_date . ' 00:00:00';
        }

        $shipment->save();

        return redirect('admin/us-shipment-tracking')->with([
            'message' => (int) $shipment->status === 3
                ? 'Shipment marked as Delivered'
                : 'Shipment updated successfully',
            'alert-type' => 'success',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id)
    {
//        dd($request->order_taking_id);
        $data = UsShipmentTracking::find($request->order_taking_id)->delete();

        return redirect('admin/us-shipment-tracking')->with(['message' => 'Delete Successfully', 'alert-type' => 'info']);
    }

    public function processTrack($id)
    {
        //create soap request
        $req['RequestOption'] = '15';
        $tref['CustomerContext'] = 'Add description here';
        $req['TransactionReference'] = $tref;
        $request['Request'] = $req;
        $request['InquiryNumber'] = $id;
        $request['TrackingOption'] = '01';
//
//        echo "Request.......\n";
////	print_r($request);
//        echo "\n\n";
        return $request;
    }

    public function edit_tracking($id)
    {

        $packing = UsOrderPackingList::find($id);
//        dd("ok");

        return view('vendor.voyager.us-shipment-tracking.editauto', compact('packing'));
    }

    public function update_tracking(Request $request, $packing_id)
    {
        $us_order_packing_list = UsOrderPackingList::find($packing_id);
        $pickup = (int) $request->customer_pickup;
        $us_order_packing_list->extra= $request->extra;
        $us_order_packing_list->customer_pickup= $pickup;
        $us_order_packing_list->manual_delivery_status= @$request->manual_delivery_status;
        $us_order_packing_list->manual_delivery_date= @$request->manual_delivery_date;
        $us_order_packing_list->manual_ship_date= @$request->manual_ship_date;

        if (in_array($pickup, [1, 2], true)) {
            $deliveryDate = $request->filled('manual_delivery_date')
                ? $request->manual_delivery_date
                : Carbon::now()->toDateString();
            $us_order_packing_list->manual_delivery_date = $deliveryDate;
            $us_order_packing_list->manual_delivery_status = 3;
            $us_order_packing_list->is_delivered = 1;
        }

        $us_order_packing_list->save();

        if (in_array($pickup, [1, 2], true)) {
            $this->markPackingListOrdersDelivered($us_order_packing_list, $us_order_packing_list->manual_delivery_date);
            try {
                app(\App\Services\ColorwingPackingListShipNotifyService::class)
                    ->notifyShipped($us_order_packing_list);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error(
                    'ColorWing ship notify after pickup failed: ' . $e->getMessage(),
                    ['packing_list_id' => $us_order_packing_list->id]
                );
            }
        }

        if( $request->customer_pickup==0) {

            $packingId = (int) ($request->packing_id ?: $packing_id);
            $old_trackings = UsShipmentTracking::forPackingList($packingId)
                ->pluck('tracking_number', 'id');
            $new_trackings = $request->tracking_number ?? [];
            $new_trackings_to_add = $request->tracking_number ?? [];

            $changed_tracking_keys = [];
            foreach ($old_trackings as $key => $old) {
                if (in_array($old, $new_trackings)) {
                    $pos = array_search($old, $new_trackings_to_add);
                    unset($new_trackings_to_add[$pos]);
                } else {
                    array_push($changed_tracking_keys, $key);
                }
            }

            // Detach packing list from removed trackings (don't delete if other PLs still linked)
            foreach (UsShipmentTracking::whereIn('id', $changed_tracking_keys)->get() as $toDetach) {
                $toDetach->detachPackingList($packingId);
            }

            foreach ($new_trackings_to_add as $tracking) {
                $trackingNumber = str_replace(' ', '', (string) $tracking);
                if ($trackingNumber === '') {
                    continue;
                }
                $this->linkTrackingToPackingLists($trackingNumber, [$packingId], [
                    'customer_id' => @$request->cname,
                    'refrence' => @$request->refrence,
                    'type' => @$request->type,
                    'inv_no' => @$request->inv_no,
                    'exp_date_check' => @$request->exp_date_check,
                    'exp_date' => @$request->exp_date,
                ]);
            }
        }

        return redirect('/admin/us-order-packing-lists');
    }

    private function markPackingListOrdersDelivered(UsOrderPackingList $packingList, $deliveryDate)
    {
        $orderIds = [];
        $decoded = json_decode($packingList->order_id, true);
        if (is_array($decoded)) {
            $orderIds = array_map('intval', $decoded);
        } elseif (is_numeric($packingList->order_id)) {
            $orderIds[] = (int) $packingList->order_id;
        }

        $orderIds = array_merge(
            $orderIds,
            UsOrderPackingListOrder::where('packing_list_id', $packingList->id)->pluck('order_id')->all()
        );

        if (Schema::hasTable('us_customer_order_packing_lists')) {
            $orderIds = array_merge(
                $orderIds,
                DB::table('us_customer_order_packing_lists')
                    ->where('packing_list_id', $packingList->id)
                    ->pluck('us_customer_order_id')
                    ->all()
            );
        }

        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));
        if (empty($orderIds)) {
            return;
        }

        DB::table('us_customer_order')
            ->whereIn('id', $orderIds)
            ->whereNull('deleted_at')
            ->update([
                'is_delivered' => 1,
                'ship_status' => 2,
                'delivery_date' => $deliveryDate,
            ]);
    }

    /**
     * Display shipping tracking report view
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function shippingTrackingReport()
    {
        $shippingData = [];

        // Fetch packing lists with their related data
        $twoMonthsAgo = now()->subMonths(2);

        $packingLists = UsOrderPackingList::with([
            'customer_ship_to',
            'us_shipment',
            'packingDetail.skus.sku',
            'customer'
        ])
            ->whereNotNull('date')
            ->where('date', '>=', $twoMonthsAgo)
            ->orderBy('created_at', 'desc')
            ->get();


        foreach ($packingLists as $packingList) {
            // Get order IDs from the JSON field
            $orderIds = json_decode($packingList->order_id, true);

            // Load orders with all needed relationships
            $orders = collect([]);
            if ($orderIds && is_array($orderIds) && count($orderIds) > 0) {
                $orders = \App\Models\UsCustomerOrder::with([
                    'sale_represent',
                    'sku_name_all',
                    'customer',
                    'inv_detail.invoice_main.querymain.project'
                ])
                ->whereIn('id', $orderIds)
                ->get();
            }

            $shipments = $packingList->us_shipment;
            $shipTo = $packingList->customer_ship_to;

            // Calculate shipped quantity from packing list details (same for all shipments)
            $shippedQty = 0;
            foreach ($packingList->packingDetail as $detail) {
                $detailQty = is_string($detail->qty) ? json_decode($detail->qty, true) : $detail->qty;
                if (is_array($detailQty)) {
                    $shippedQty += array_sum($detailQty);
                } else {
                    $shippedQty += $detailQty ?? 0;
                }
            }

            // Get carton quantity (same for all shipments)
            $ctnQty = $packingList->packingDetail->sum('no_of_ctn') ?? 0;

            // Process each shipment for this packing list
            if ($shipments->isEmpty()) {
                // If no shipments, still create one row per packing list (not per SKU)
                if ($orders->isEmpty()) {
                    continue;
                }

                // Collect all data from all orders for this packing list
                $orderRefs = [];
                $salesPersons = [];
                $jobNames = [];
                $totalQty = 0;

                foreach ($orders as $order) {
                    $orderRefs[] = $order->order_ref;

                    if ($order->sale_represent && $order->sale_represent->name) {
                        $salesPersons[] = $order->sale_represent->name;
                    }

                    // Collect all SKU names
                    $skuNames = $order->sku_name_all;
                    foreach ($skuNames as $sku) {
                        if ($sku->name) {
                            $jobNames[] = $sku->name;
                        }
                    }

                    // Sum total quantity
                    $totalQty += $order->sku_name_all->sum('qty');
                }

                // Remove duplicates
                $orderRefs = array_unique($orderRefs);
                $salesPersons = array_unique($salesPersons);
                $jobNames = array_unique($jobNames);

                // Check if all items shipped
                $allItemsShip = ($shippedQty >= $totalQty * 0.9) ? 'Complete' : '';

                // Create one row for packing list (no shipments)
                $row = [
                    'order_ref' => implode(', ', $orderRefs),
                    'packing_ref' => $packingList->packing_ref,
                    'sales_person' => implode(', ', $salesPersons),
                    'picked_date' => $packingList->date ? date('d-M-y', strtotime($packingList->date)) : '-',
                    'ship_from' => 'China',
                    'ship_to' => $shipTo ? ($shipTo->company_name ?? $packingList->customer->company_name ?? '-') : '-',
                    'job_name' => implode(', ', $jobNames), // All SKU names combined
                    'tracking_number' => '',
                    'ctn_qty' => $ctnQty,
                    'service' => '',
                    'status' => '',
                    'status_color' => '#ffffff',
                    'delivered_date' => '',
                    'status_remarks' => '',
                    'total_quantity' => $totalQty,
                    'shipped_qty' => $shippedQty,
                    'all_items_ship' => $allItemsShip,
                ];
                $shippingData[] = $row;
                continue;
            }

            // Process each shipment separately
            foreach ($shipments as $shipmentIndex => $shipment) {
                $trackingNumber = $shipment->tracking_number ?? null;

                // Get status information for this shipment
                $status = 'On the Way';
                $statusColor = '#fff3cd'; // Yellow background
                $lastStatusDescription = '';

                switch ($shipment->status) {
                    case 3:
                        $status = 'Delivered';
                        $statusColor = '#d4edda'; // Green
                        break;
                    case 1:
                        $status = 'Partial Delivered';
                        $statusColor = '#cce5ff'; // Light blue
                        break;
                    case 2:
                        $status = 'Dispute';
                        $statusColor = '#f8d7da'; // Red
                        break;
                    case 0:
                    default:
                        $status = 'On the Way';
                        $statusColor = '#fff3cd'; // Yellow

                        // Get last status description from JSON
                        $jsonData = json_decode($shipment->json);
                        if ($jsonData) {
                            $trackingLength = strlen($trackingNumber ?? '');
                            if ($trackingLength == 10) {
                                // DHL tracking
                                $lastStatusDescription = @$jsonData->status->description ?? '';
                            } elseif ($trackingLength == 12) {
                                // FedEx tracking
                                // Check if it's array format (new format)
                                if (is_array($jsonData)) {
                                    $lastStatusDescription = @$jsonData['status_description'] ?? '';
                                } else {
                                    // Object format
                                    $lastStatusDescription = @$jsonData->status_description ?? '';
                                }
                            } elseif ($trackingLength == 11 || (strlen($shipment->type) > 0 && stripos($shipment->type, 'daylight') !== false)) {
                                // Daylight Transport tracking
                                if (is_array($jsonData)) {
                                    $lastStatusDescription = @$jsonData['status_description'] ?? '';
                                } else {
                                    $lastStatusDescription = @$jsonData->status_description ?? '';
                                }
                            } else {
                                // UPS tracking (18 characters)
                                $lastStatusDescription = @$jsonData->Shipment->Package[0]->Activity[0]->description ?? '';
                            }

                            // If not found in Package[0], try to get from first available package (UPS)
                            if (empty($lastStatusDescription) && isset($jsonData->Shipment->Package)) {
                                $packages = is_array($jsonData->Shipment->Package)
                                    ? $jsonData->Shipment->Package
                                    : [$jsonData->Shipment->Package];

                                foreach ($packages as $package) {
                                    if (isset($package->Activity)) {
                                        $activities = is_array($package->Activity)
                                            ? $package->Activity
                                            : [$package->Activity];

                                        if (count($activities) > 0) {
                                            $lastActivity = $activities[0];
                                            $lastStatusDescription = @$lastActivity->Status->Description ??
                                                                     @$lastActivity->description ?? '';
                                            if (!empty($lastStatusDescription)) {
                                                break;
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        // Append last status to "On the Way" if available (with line break)
                        if (!empty($lastStatusDescription)) {
                            $status = 'On the Way<br>' . $lastStatusDescription;
                        }
                        break;
                }

                // Get service type for this shipment
                $trackingLength = strlen($trackingNumber ?? '');
                if ($trackingLength == 12) {
                    // FedEx tracking
                    $service = 'FedEx Service';
                    if ($shipment->type) {
                        $service = strtoupper($shipment->type) . ' Service';
                    }
                } elseif ($trackingLength == 10) {
                    // DHL tracking
                    $service = 'DHL Express';
                    if ($shipment->type) {
                        $service = strtoupper($shipment->type) . ' Service';
                    }
                } elseif ($trackingLength == 11 || (strlen($shipment->type) > 0 && stripos($shipment->type, 'daylight') !== false)) {
                    // Daylight Transport tracking
                    $service = 'Daylight Transport';
                    if ($shipment->type) {
                        $service = strtoupper($shipment->type) . ' Service';
                    }
                } else {
                    // UPS tracking (default)
                    $service = 'UPS Worldwide Express Saver';
                    if ($shipment->type) {
                        $service = strtoupper($shipment->type) . ' Service';
                    }
                }

                // Process all orders in the packing list for this shipment
                if ($orders->isEmpty()) {
                    continue; // Skip if no orders
                }

                // Collect all data from all orders for this shipment
                $orderRefs = [];
                $salesPersons = [];
                $jobNames = [];
                $totalQty = 0;

                foreach ($orders as $order) {
                    $orderRefs[] = $order->order_ref;

                    if ($order->sale_represent && $order->sale_represent->name) {
                        $salesPersons[] = $order->sale_represent->name;
                    }

                    // Collect all SKU names
                    $skuNames = $order->sku_name_all;
                    foreach ($skuNames as $sku) {
                        if ($sku->name) {
                            $jobNames[] = $sku->name;
                        }
                    }

                    // Sum total quantity
                    $totalQty += $order->sku_name_all->sum('qty');
                }

                // Remove duplicates
                $orderRefs = array_unique($orderRefs);
                $salesPersons = array_unique($salesPersons);
                $jobNames = array_unique($jobNames);

                // Check if all items shipped
                $allItemsShip = ($shippedQty >= $totalQty * 0.9) ? 'Complete' : '';

                // Create one row per shipment (not per SKU)
                $row = [
                    'order_ref' => implode(', ', $orderRefs),
                    'packing_ref' => $packingList->packing_ref,
                    'sales_person' => ($shipmentIndex === 0) ? implode(', ', $salesPersons) : '', // Only show sales person on first shipment
                    'picked_date' => $packingList->date ? date('d-M-y', strtotime($packingList->date)) : '-',
                    'ship_from' => 'China',
                    'ship_to' => $shipTo ? ($shipTo->company_name ?? $packingList->customer->company_name ?? '-') : '-',
                    'job_name' => implode(', ', $jobNames), // All SKU names combined
                    'tracking_number' => $trackingNumber,
                    'ctn_qty' => ($shipmentIndex === 0) ? $ctnQty : '', // Only show carton qty on first shipment
                    'service' => $service,
                    'status' => $status,
                    'status_color' => $statusColor,
                    'delivered_date' => ($shipment && $shipment->delivery_date)
                        ? date('d-M-y', strtotime($shipment->delivery_date))
                        : '',
                    'status_remarks' => '',
                    'total_quantity' => ($shipmentIndex === 0) ? $totalQty : '', // Only show on first shipment
                    'shipped_qty' => ($shipmentIndex === 0) ? $shippedQty : '', // Only show on first shipment
                    'all_items_ship' => ($shipmentIndex === 0) ? $allItemsShip : '', // Only show on first shipment
                ];

                $shippingData[] = $row;
            }
        }

        return view('vendor.voyager.shipping-tracking.index', compact('shippingData'));
    }

    /**
     * Show complete UPS tracking movement history from stored JSON.
     */
    public function trackingDetails($tracking_number)
    {
        $shipment = UsShipmentTracking::where('tracking_number', $tracking_number)->firstOrFail();
        $json = json_decode($shipment->json);

        if (!$json) {
            return redirect('admin/us-shipment-tracking')
                ->with(['message' => 'No tracking data found for this shipment', 'alert-type' => 'error']);
        }

        $events = $this->extractTrackingEvents($json, $tracking_number);

        return view('vendor.voyager.us-shipment-tracking.tracking-details', compact(
            'shipment',
            'tracking_number',
            'events'
        ));
    }

    /**
     * Normalize activity history from UPS JSON into a flat event list.
     */
    protected function extractTrackingEvents($json, string $trackingNumber): array
    {
        $packages = data_get($json, 'Shipment.Package', []);

        if (empty($packages)) {
            return [];
        }

        if (!is_array($packages)) {
            $packages = [$packages];
        }

        $package = collect($packages)->first(function ($pkg) use ($trackingNumber) {
            return (string) data_get($pkg, 'TrackingNumber') === (string) $trackingNumber;
        }) ?? $packages[0];

        $activities = data_get($package, 'Activity', []);

        if (empty($activities)) {
            return [];
        }

        if (!is_array($activities)) {
            $activities = [$activities];
        }

        $events = [];

        foreach ($activities as $activity) {
            $events[] = [
                'address' => $this->formatTrackingAddress($activity),
                'description' => $this->formatTrackingDescription($activity),
                'time' => $this->formatTrackingTime($activity),
            ];
        }

        return $events;
    }

    protected function formatTrackingAddress($activity): string
    {
        if (!empty($activity->full_address)) {
            return trim($activity->full_address);
        }

        $address = data_get($activity, 'ActivityLocation.Address')
            ?? data_get($activity, 'activityLocation.address');

        if (!$address) {
            return '-';
        }

        $parts = array_filter([
            data_get($address, 'City') ?? data_get($address, 'city'),
            trim(implode(' ', array_filter([
                data_get($address, 'StateProvinceCode') ?? data_get($address, 'stateProvinceCode'),
                data_get($address, 'PostalCode') ?? data_get($address, 'postalCode'),
            ]))),
            data_get($address, 'CountryCode') ?? data_get($address, 'countryCode'),
        ]);

        return $parts ? implode(', ', $parts) : '-';
    }

    protected function formatTrackingDescription($activity): string
    {
        return data_get($activity, 'description')
            ?? data_get($activity, 'Status.Description')
            ?? data_get($activity, 'status.description')
            ?? data_get($activity, 'Status.Code')
            ?? '-';
    }

    protected function formatTrackingTime($activity): string
    {
        if (!empty($activity->timestamp)) {
            return $activity->timestamp;
        }

        $date = data_get($activity, 'Date') ?? data_get($activity, 'date');
        $time = data_get($activity, 'Time') ?? data_get($activity, 'time');

        if (!$date) {
            return '-';
        }

        if (strlen($date) === 8 && ctype_digit($date)) {
            $date = substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2);
        }

        $formattedTime = '00:00:00';
        if ($time) {
            if (strlen($time) === 6 && ctype_digit($time)) {
                $formattedTime = substr($time, 0, 2) . ':' . substr($time, 2, 2) . ':' . substr($time, 4, 2);
            } else {
                $formattedTime = date('H:i:s', strtotime($time));
            }
        }

        return date('m-d-Y', strtotime($date)) . ' ' . $formattedTime;
    }

    protected function resolveBrowseServiceType($shipment, $jsonData): string
    {
        $trackingLength = strlen($shipment->tracking_number ?? '');
        $type = strtolower(trim((string) ($shipment->type ?? '')));

        if ($jsonData) {
            $fromJson = '';
            if (is_object($jsonData)) {
                $fromJson = $jsonData->Shipment->Service->Description
                    ?? $jsonData->Shipment->service->description
                    ?? $jsonData->description
                    ?? $jsonData->service_type
                    ?? $jsonData->serviceDetail->description
                    ?? '';
            } elseif (is_array($jsonData)) {
                $fromJson = $jsonData['service_type']
                    ?? data_get($jsonData, 'Shipment.Service.Description')
                    ?? data_get($jsonData, 'serviceDetail.description')
                    ?? '';
            }
            if (!empty($fromJson)) {
                return $fromJson;
            }
        }

        if ($trackingLength == 12 || $type === 'fedex') {
            return 'FedEx Service';
        }
        if ($trackingLength == 10 || $type === 'dhl') {
            return 'DHL Express';
        }
        if ($trackingLength == 11 || str_contains($type, 'daylight')) {
            return 'Daylight Transport';
        }
        if ($type === 'ups' || $trackingLength == 18) {
            return 'UPS Worldwide Express Saver';
        }

        return $shipment->type ? strtoupper($shipment->type) . ' Service' : '';
    }

}
