<?php

namespace App\Http\Controllers\Twilio;

use App\AdminSetting;
use App\Audit;
use App\Constants\FoldingFinishingIds;
use App\DesignerPdfLog;
use App\Events\QueryStatusUpdateEvent;
use App\Events\ReceiveSMSEvent;
use App\Events\RefreshMylarLabourTimeEvent;
use App\Exhibition;
use App\ExhibitionDetail;
use App\Exports\OrderSummaryExport;
use App\Exports\WidthsExport;
use App\FinishingAttribute;
use App\FinishingOption;
use App\HpIndigoPricing;
use App\Http\Controllers\ColorWingProductsSynchronizationController;
use App\Http\Controllers\CombinationController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MylarLabourTimeController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\Http\Controllers\UsCustomers\UsCustomerOrderLatest;
use App\Imports\DraftInvoicesImport;
use App\InvoiceDiscount;
use App\InvoiceLayout;
use App\InvoicePayment;
use App\InvoicePaymentHead;
use App\InvoicePlacedObject;
use App\InvoicePlan;
use App\LogsPdf;
use App\MaterialLayer;
use App\Models\City;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Facility;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\InvoiceWeeklyPo;
use App\Models\InvoiceWeeklyPoDetail;
use App\Models\QuoteVersion;
use App\Models\Representative;
use App\Models\UsCity;
use App\Models\UsCustomer;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\Models\UsOrderMaterial;
use App\Models\UsOrderPackingList;
use App\Models\UsOrderPackingListDetail;
use App\Models\UsShipmentTracking;
use App\Mold;
use App\MylorPlan;
use App\MylorPlanLayout;
use App\OrderSkuName;
use App\Pdf;
use App\PendingApproval;
use App\PendingRequest;
use App\PressSize;
use App\PrintService;
use App\Project;
use App\ProjectCalculation;
use App\QueryDetailFinishing;
use App\QuoteTag;
use App\Referral;
use App\ReferralCommissionLog;
use App\RegularOffsetPricing;
use App\Repositories\MobileDashboardRepository;
use App\Services\Odoo\AccountMoveService;
use App\Services\Odoo\OdooClient;
use App\Services\Odoo\PurchaseOrderService;
use App\Services\Odoo\ResPartnerService;
use App\Services\Zoho\ZohoAuthService;
use App\Services\Zoho\ZohoCustomerService;
use App\Services\Zoho\ZohoEstimateService;
use App\Services\Zoho\ZohoInvoiceService;
use App\Services\Zoho\ZohoProjectService;
use App\Traits\Customer_Lead;
use App\Traits\Notification;
use App\Traits\TwilioHelper;
use App\Traits\TwilioMessages;
use App\Traits\Whatsapp;
use App\TwilioCallLog;
use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioMessagesLog;
use App\TwilioTwimilApp;
use App\TwilioWhatsappConversation;
use App\TwilioWhatsappMessagesLog;
use App\UvDripOffPricing;
use App\UvPrintingPricing;
use App\XmlLayout;
use Carbon\Carbon;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Repositories\DeviceDetectorRepository;
use App\Services\Customer360Service;
use App\Services\FedExTrackingService;
use App\Services\InventoryService;
use App\Services\ODFLShipmentTracking;
use App\Services\UpsTrackingService;
use App\Services\Zoho\ZohoCliqUserService;
use App\Services\Zoho\ZohoPaymentsService;
use App\Services\Zoho\ZohoTaskService;
use App\SkuName;
use App\Traits\InvoiceUpdate;
use App\Traits\order;
use App\Traits\ProductionFlowSynchronization;
use App\Traits\SkuColorsFromPlanning;
use App\Traits\Xml;
use App\TurnaroundTime;
use App\UpsShipmentService;
use App\UsCustomerOrderImgFinishingOption;
use App\UsCustomerOrderLatestDetailFinishing;
use App\VendorInvoice;
use App\XmlMachine;
use App\XmlPlacedObject;
use App\ZohoToken;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
use Google\Client;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use mysqli;
use Pusher\Pusher;
use TCG\Voyager\Models\MenuItem;


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Stripe\Service\InvoiceService;
use App\Services\Odoo\AccountPaymentService;
use App\State;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use JsonException;

class TwilioController extends Controller
{
    use Whatsapp,
        TwilioMessages,
        TwilioHelper,
        Notification,
        Customer_Lead,
        Xml,
        InvoiceUpdate,
        SkuColorsFromPlanning,
        order,
        ProductionFlowSynchronization;

    public $purchaseOrderService,
        $odooClientService,
        $zohoLeadService,
        $zohoInvoiceService,
        $zohoProductService,
        $mobileDashboardRepository,
        $zohoEstimateService,
        $ZohoCustomerService,
        $colorWingSynchronization,
        $usCustomerOrderControllerl,
        $odflShipmentTracking;

    public function __construct()
    {
        $this->purchaseOrderService = new PurchaseOrderService();
        $this->odooClientService = new odooClient();
        $this->zohoInvoiceService = new ZohoInvoiceService();
        $this->zohoEstimateService = new ZohoEstimateService();
        $this->mobileDashboardRepository = new MobileDashboardRepository();
        $this->ZohoCustomerService = new ZohoCustomerService();
        $this->colorWingSynchronization = new ColorWingProductsSynchronizationController();
        $this->usCustomerOrderControllerl = app(UsCustomerOrderControllerl::class);
        $this->odflShipmentTracking = new ODFLShipmentTracking();
    }

    function index(Request $request)
    {
        if (Auth::user()->hasRole('admin')) {
            if (empty($request->user_id)) {
                $users = DB::table('twilio_twimil_apps')
                    ->select('user_id', 'users.name')
                    ->join('users', 'twilio_twimil_apps.user_id', '=', 'users.id')
                    ->get();
                return view('twilio.select_user', compact('users'));
            } else {
                $user_id = $request->user_id;
            }
        } else {
            $user_id = Auth::user()->id;
            $arr = DB::table('twilio_twimil_apps')->pluck('user_id')->toArray();
            if (!in_array($user_id, $arr)) {
                abort(403, 'Unauthorized action.');
            }
        }
        $twimil_app = DB::table('twilio_twimil_apps')->select('twilio_twimil_apps.user_id', 'twilio_twimil_apps.number', 'users.name')
            ->join('users', 'twilio_twimil_apps.user_id', '=', 'users.id')
            ->where('user_id', $user_id)->first();
        $portal_number = $twimil_app->number;

        $contactsAndLogs = $this->getTwilioContacts($user_id, $portal_number);
        $all_contacts = $contactsAndLogs['twilio'];
        $all_wp_contacts = $contactsAndLogs['whatsapp'];
        $calls = $this->getAllCalls($user_id);
        $templates = ['Hy', 'Hello', 'How are you', 'your order has been dispatched'];
        return view('twilio.browse', compact('twimil_app', 'all_contacts', 'calls', 'all_wp_contacts', 'templates'));
    }

    function zoho_redirect_uri(Request $request)
    {
        \Log::info("zoho redirect call");
        \Log::info($request->all());
        return 1;
    }

    function show(Request $request, $id)
    {
        if ($id == "number") {
            $contact = DB::table("twilio_contacts")->where("user_id", $request->user_id)->where("number", $request->number)->first("id");
            $conversation = DB::table("twilio_conversations")->where("contact_id", $contact->id)->first("id");
            $id = $conversation->id;
        }
        $count = (int)$request->count;
        $requiredCount = $count + 100;
        $logs = $this->getMessagesAgainstConversation($id, $requiredCount);
        return array_slice($logs, $count);
    }


    function createSalesUsers()
    {
        $contacts = [
            [
                "name" => "Kate Miller",
                "email" => "kate.miller@print247.us",
                "zoho_ref_id" => "6374650000016407037"
            ],
            [
                "name" => "Jennifer Smith",
                "email" => "jennifer.smith@print247.us",
                "zoho_ref_id" => "6374650000016407073"
            ],
            [
                "name" => "Jade Watson",
                "email" => "jade.watson@print247.us",
                "zoho_ref_id" => "6374650000016407019"
            ],
            [
                "name" => "Erick Dean",
                "email" => "erick.dean@print247.us",
                "zoho_ref_id" => "6374650000016407091"
            ],
            [
                "name" => "Frank Castle",
                "email" => "frank.castle@print247.us",
                "zoho_ref_id" => "6374650000014872019"
            ],
            [
                "name" => "David Parker",
                "email" => "david.parker@print247.us",
                "zoho_ref_id" => "6374650000016360001"
            ],
            [
                "name" => "Jack Adam",
                "email" => "jack.adam@print247.us",
                "zoho_ref_id" => "6374650000016407109"
            ],
            [
                "name" => "Ethan Wilson",
                "email" => "ethan.wilson@print247.us",
                "zoho_ref_id" => "6374650000016407055"
            ]
        ];


        foreach ($contacts as $contact) {

            $user = new User();
            $user->role_id = 8;
            $user->name = $contact["name"];
            $user->email = $contact["email"];
            $user->zoho_client_id = $contact["zoho_ref_id"];
            $user->password = "$2y$10$0Gb5gx.n3hd7Nu.h7ag23.cSYF0ZEv9Jo6I4y0IyFCQb2JkQVK1LS";
            $user->save();
            DB::table("user_roles")->insert(["user_id" => $user->id, "role_id" => 20]);

            $rep = new Representative();
            $rep->representative_name = $contact["name"];
            $rep->user_id = $user->id;
            $rep->email = $contact["email"];
            $rep->type = "us";
            $rep->save();
        }
    }

    function samplePdf(Request $request)
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.sample-pdf');


        return $pdf->stream('Sample.pdf');
    }


    function syncEstimateZohoIdsInQuote()
    {
        $estimates = UsEstimateInvoice::with("querymain")->where("zoho_ref_id", "!=", null)->orderBy("id", "DESC")->get()->groupBy("po_num")->chunk(500);
        foreach ($estimates as $estimateChunk) {
            foreach ($estimateChunk as $estimate) {
                //                dd($estimate);
                $firstInv = $estimate->first();
                if ($estimate->count() > 1) {
                    $active = $estimate->where("status", "!=", 1);
                    if ($active->count() > 0) {
                        $ref_id = $active->first()->zoho_ref_id;
                    } else {
                        $ref_id = $estimate->pluck("zoho_ref_id")->max();
                    }
                } else {
                    $ref_id = $firstInv->zoho_ref_id;
                }
                $query = $firstInv->querymain;
                if ($query) {
                    $query->zoho_ref_id = $ref_id;
                    $query->save();
                }
            }
            sleep(1);
        }
    }

    function getCustomersCSV()
    {
        $customerIds = Invoice::whereBetween("created_at", [
            Carbon::now()->subMonths(6)->startOfDay(),
            Carbon::now()
        ])
            ->where("status", 2)
            ->orderBy("id", "desc")
            ->pluck("customer_id")
            ->unique()
            ->values()
            ->toArray();
        $customers = Customer::whereIn("id", $customerIds)->select("id", "name", "company_name", "email", "phone_no", "address", "lookup")->get();

        $headers = ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="customers.csv"'];

        $callback = function () use ($customers) {
            $file = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($file, ['ID', 'Name', 'Company Name', 'Email', 'Phone No', 'Address']);

            // Add data rows
            foreach ($customers as $customer) {
                fputcsv($file, [
                    $customer->id,
                    $customer->name,
                    $customer->company_name,
                    $customer->email,
                    $customer->phone_no,
                    $customer->address . " || " . $customer->lookup,
                ]);
            }

            fclose($file);
        };

        // Step 4: Return stream response
        return Response::stream($callback, 200, $headers);
    }

    function getAllQuotes()
    {
        $zohoAuthService = new ZohoAuthService();
        $token = $zohoAuthService->getAccessToken()["token"];
        $url = "https://www.zohoapis.com/crm/v6/Quotes?fields=Quoted_Items"; // Add more fields if needed
        $headers = [
            "Authorization: Bearer $token"
        ];

        $allQuotes = [];
        $pageToken = null;
        for ($i = 1; $i <= 39; $i++) {
            $endpoint = $url;

            // If page_token is available, append it
            if ($pageToken) {
                $endpoint .= "&page_token=" . urlencode($pageToken);
            }

            // cURL Request
            $ch = curl_init($endpoint);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $response = curl_exec($ch);
            curl_close($ch);

            // Decode JSON
            $result = json_decode($response, true);
            //            dd($result);

            if (isset($result['data'])) {
                $allQuotes = array_merge($allQuotes, $result['data']);
            }

            // Update pageToken for next loop
            $pageToken = $result['info']['next_page_token'];
        }

        return $allQuotes;
    }

    function resetZohoQuoteAllIds()
    {
        DB::table("zoho_quote_ids")->truncate();
        $zohoQuotes = $this->getAllQuotes();
        DB::table("zoho_quote_ids")->insert($zohoQuotes);
        $idsFound = DB::table("us_customer_order_latests")->where("zoho_ref_id", "!=", null)->pluck("zoho_ref_id")->toArray();

        DB::table("zoho_quote_ids")->whereIn("id", $idsFound)->delete();
        dd("all");

        DB::table("us_customer_order_latests")->update(["zoho_sync" => 3, "zoho_ref_id" => null]);
        DB::table("us_customer_order_latest_details")->update(["zoho_ref_id" => null]);
        DB::table("us_estimate_invoice")->update(["zoho_ref_id" => null]);
    }

    function hidleBergPricesView()
    {
        $pressSizes = PressSize::select(
            DB::raw("CONCAT(name, ' ', max_size) as full_size"),
            'id'
        )->pluck('full_size', 'id')->toArray();
        $sheetGroupHeading = $data = [];
        $RegularOffsetPricings = RegularOffsetPricing::get();
        $pressName = "Regular Offset Pricing";
        $headings = [];
        foreach ($RegularOffsetPricings as $RegularOffsetPricing) {
            $machineNames = explode(" ", $pressSizes[$RegularOffsetPricing->press_size_id]);
            $machineName = @$machineNames[0] ?? "";
            $sheets = $RegularOffsetPricing->min_sheets . " - " . $RegularOffsetPricing->max_sheets;
            foreach ([1, 4, 5] as $color) {
                $heading = $machineName . " " . $color . " Color";
                //                    dd($machineName);
                $column = "color_" . $color;
                $price = (float)$RegularOffsetPricing->$column;
                $allPrice = [];
                if ($price) {
                    $allPrice[] = $price;
                }
                $price_per_color = (float)$RegularOffsetPricing->price_per_color;
                if ($allPrice && $price_per_color) {
                    $allPrice[] = "(Colors * $price_per_color)";
                }
                if ($allPrice) {
                    $data[$pressName][$sheets][$heading] = implode(" + ", $allPrice);
                    if (!in_array($heading, $headings)) {
                        $headings[] = $heading;
                    }
                }
            }
        }
        $sheetGroupHeading[$pressName] = $headings;
        $uvDripOffPricingGroupByPress = UvDripOffPricing::get()->groupBy("press_size_id");

        $addName = " DripOff";

        foreach ($uvDripOffPricingGroupByPress as $pressSizeId => $uvDripOffPricing) {
            $pressName = $pressSizes[$pressSizeId] . $addName;
            $uvDripOffPricing = $uvDripOffPricing->groupBy("printing_type");
            $headings = [];
            foreach ($uvDripOffPricing as $key => $uvDripOffPrices) {
                foreach ($uvDripOffPrices as $uvDripOffPrice) {

                    $heading = $uvDripOffPrice->min_sheets . " - " . $uvDripOffPrice->max_sheets;
                    if (!in_array($heading, $headings)) {
                        $headings[] = $heading;
                    }
                    $allPrice = [];
                    $price = (float)$uvDripOffPrice->price;
                    if ($price) {
                        $allPrice[] = $price;
                    }
                    $sheetPrice = (float)$uvDripOffPrice->per_sheet_price;
                    if ($sheetPrice) {
                        $allPrice[] = "(No. of Sheets * $sheetPrice)";
                    }
                    $dripOffChargesPerSqm = (float)$uvDripOffPrice->drip_off_charge_per_sqm;
                    if ($dripOffChargesPerSqm) {
                        $allPrice[] = "(No. of Sqm * $dripOffChargesPerSqm)";
                    }
                    $pantoneExtra = (float)$uvDripOffPrice->pantone_extra;
                    if ($pantoneExtra) {
                        $allPrice[] = "(No. of Pantone * $pantoneExtra)";
                    }
                    $startupCost = (float)$uvDripOffPrice->startup_cost;
                    if ($startupCost) {
                        $allPrice[] = "(Startup: $startupCost)";
                    }
                    $data[$pressName][$key][$heading] = implode(" + ", $allPrice);
                }
            }
            $sheetGroupHeading[$pressName] = $headings;
        }
        $addName = " Printing";

        $uvDripOffPricingGroupByPress = UvPrintingPricing::get()->groupBy("press_size_id");

        foreach ($uvDripOffPricingGroupByPress as $pressSizeId => $uvDripOffPricing) {
            $pressName = $pressSizes[$pressSizeId] . $addName;
            $uvDripOffPricing = $uvDripOffPricing->groupBy("printing_type");
            $headings = [];
            foreach ($uvDripOffPricing as $key => $uvDripOffPrices) {
                foreach ($uvDripOffPrices as $uvDripOffPrice) {

                    $heading = $uvDripOffPrice->min_sheets . " - " . $uvDripOffPrice->max_sheets;
                    if (!in_array($heading, $headings)) {
                        $headings[] = $heading;
                    }
                    $allPrice = [];
                    $price = (float)$uvDripOffPrice->price;
                    if ($price) {
                        $allPrice[] = $price;
                    }
                    $sheetPrice = (float)$uvDripOffPrice->per_sheet_price;
                    if ($sheetPrice) {
                        $allPrice[] = "(No. of Sheets * $sheetPrice)";
                    }
                    $dripOffChargesPerSqm = (float)$uvDripOffPrice->drip_off_charge_per_sqm;
                    if ($dripOffChargesPerSqm) {
                        $allPrice[] = "(No. of Sqm * $dripOffChargesPerSqm)";
                    }
                    $pantoneExtra = (float)$uvDripOffPrice->panton_per_extra;
                    if ($pantoneExtra) {
                        $allPrice[] = "(No. of Pantone * $pantoneExtra)";
                    }
                    $data[$pressName][$key][$heading] = implode(" + ", $allPrice);
                }
            }
            $sheetGroupHeading[$pressName] = $headings;
        }
        return view("vendor.voyager.hidle-berg-price-excel-view", compact('data', 'sheetGroupHeading'));
    }




    public function dielineProceedForTestingOnly($id)
    {
        $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf", "pendingRequest")->find($id);
        if (dieLineAccessForQuery()) {
            $dieLineStatus = $this->usCustomerOrderControllerl->checkDieLineStatus($order_taking);
            if ($dieLineStatus["alert-type"] == "error") {
                return $dieLineStatus;
            }
        }
        $firstType = $order_taking->order_Detail->first()->type;


        if (dieLineAccessForQuery() && $firstType == 1) {
            if ($order_taking->status_for_die == 2) {
                $order_taking->status_order = 2;
            } else {
                $processAuto = $order_taking->order_Detail->pluck("process_auto")->unique()->values()->toArray();
                if (count($processAuto) > 1) {
                    return redirect()->back()->with(["alert-type" => "error", "message" => "Some Projects are auto and some are manual\n Please proceed with same."]);
                }
                if ($processAuto[0] == 1) {
                    foreach ($order_taking->order_Detail as $__detail) {
                        if ($__detail->dimension != $__detail->dim_after_process) {
                            $pdf = $__detail->pdf;
                            $response = getDxfFile($__detail->pdf);
                            if ($response["status"] == "success") {
                                $firebaseDxfUrl = $response["url"];
                            } else {
                                return redirect()->back()->with(['alert-type' => 'error', 'message' => $response["message"]]);
                            }
                            $pdf->dxf_file1 = $firebaseDxfUrl;
                            $pdf->save();

                            $__detail->dfx_firebase_file = $firebaseDxfUrl;
                            $response = Http::withOptions(['stream' => true])->get($firebaseDxfUrl);
                            //                            dd($response);
                            if ($response->status() !== 200) {
                                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Failed to download file']);
                            }
                            $dynamicurl = check_ip();
                            $url = $dynamicurl . "/uploader/uploadbyfirebase.php";
                            $__detail->save();
                            //                            dd($order_taking_details);
                            $options = [
                                'project_id' => $__detail->order_no,
                                'url' => $firebaseDxfUrl
                            ];
                            $response = Http::timeout(10)->get($url, $options);
                            //                                            ddWithUserId(43,$response,$response->body(),$options);
                            if ($response->successful()) {
                                $__detail->dxf_file_path = $response->body();
                            }
                            $__detail->dim_after_process = $__detail->dimension;
                            $__detail->area_required = 1;
                            $__detail->save();
                        }
                        sleep(3);
                    }
                }
                $this->createXML($id);

                $moldcheck = 1;

                foreach ($order_taking->order_Detail as $detail) {
                    if ($detail->image == 166) {
                    } else {
                        $moldcheck = 0;
                        break;
                    }
                }
                if ($moldcheck == 1) {
                    $order_taking->status_for_die = 2;

                    $order_taking->status_order = 2;
                    $order_taking->save();
                } else {
                    $order_taking->processing = 1;
                    $order_taking->status_for_die = 2;
                    $order_taking->status_order = 1;
                }
            }
            $order_taking->save();
        } else {
            $admin_setting = AdminSetting::select('status')->where('name', 'query_mylor_new_view')->first();

            if (($firstType == 2 && $admin_setting->status == 0) || ($firstType == 2 && (checkUserRoles("it_department")))) {
                $detail = $order_taking->order_Detail;
                machine_used_this($detail);
                $order_taking->save();
                $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf")->find($id);
                mylorplancreate($order_taking);
            }
            $check_type = $this->usCustomerOrderControllerl->checkProductType($order_taking);


            if (!$check_type) {
                if (auth()->user()->id == 54) {

                    $moldcheck = 1;

                    foreach ($order_taking->order_Detail as $detail) {
                        if ($detail->image == 166) {
                        } else {
                            $moldcheck = 0;
                            break;
                        }
                    }
                    if ($moldcheck == 1) {
                        $order_taking->status_order = 2;
                        $order_taking->save();
                    } else {
                        $order_taking->status_order = 1;
                        $order_taking->save();
                    }
                } else {
                    $order_taking->status_order = 1;
                    $order_taking->save();
                }
            }
        }
    }

    public function downloadDBBackup(Request $request = null)
    {
        $request = $request ?? request();

        if (!checkUserRoles('developer')) {
            abort(403, 'Only developers can download database backups.');
        }

        if (!$request->isMethod('post')) {
            return response()->view('twilio.db-backup', [
                'error' => null,
                'emptyLongTables' => $request->boolean('empty_long_tables'),
            ]);
        }

        $emptyLongTables = $request->boolean('empty_long_tables');

        $connectionName = config('database.default');
        $creds = config("database.connections.{$connectionName}");
        if (($creds['driver'] ?? '') !== 'mysql') {
            return response()->view('twilio.db-backup', [
                'error' => 'Backup is only supported for the MySQL driver.',
                'emptyLongTables' => $emptyLongTables,
            ], 422);
        }

        $expectedPassword = (string) ($creds['password'] ?? '');
        $providedPassword = (string) $request->input('db_password', '');
        if (!hash_equals($expectedPassword, $providedPassword)) {
            return response()->view('twilio.db-backup', [
                'error' => 'Invalid database password.',
                'emptyLongTables' => $emptyLongTables,
            ], 422);
        }

        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $dbHost = $creds['host'] ?? '127.0.0.1';
        $dbPort = (string) ($creds['port'] ?? '3306');
        $dbUser = $creds['username'] ?? '';
        $dbPass = $creds['password'] ?? '';
        $dbName = $creds['database'] ?? '';
        $dbSocket = $creds['unix_socket'] ?? '';

        if ($dbName === '' || $dbUser === '') {
            return response()->view('twilio.db-backup', [
                'error' => 'Database name or username is not configured.',
                'emptyLongTables' => $emptyLongTables,
            ], 500);
        }

        // Tables to skip in the main data dump (optionally appended as structure-only when empty_long_tables=1)
        $excludeTables = [
            'audits',
            'audit_backups',
            'custom_quote_detail_finishings',
            'query_detail_finishings',
            'us_customer_order_latest_detail_finishings',
            'xml_placed_objects',
            'invoice_placed_objects',
        ];

        $token = bin2hex(random_bytes(8));
        $sqlFile = storage_path("app/backup_{$token}.sql");
        $downloadName = 'backup_' . date('Y-m-d_His') . ($emptyLongTables ? '_with_long_tables_structure' : '') . '.sql';

        $defaultsFile = tempnam(sys_get_temp_dir(), 'mysqldump_cn_');
        if ($defaultsFile === false) {
            return response()->view('twilio.db-backup', [
                'error' => 'Could not create a temporary credentials file.',
                'emptyLongTables' => $emptyLongTables,
            ], 500);
        }

        $defaultsLines = [
            '[client]',
            'user=' . $dbUser,
            'password=' . $dbPass,
        ];
        if ($dbSocket !== '' && $dbSocket !== null) {
            $defaultsLines[] = 'socket=' . $dbSocket;
        } else {
            $defaultsLines[] = 'host=' . $dbHost;
            $defaultsLines[] = 'port=' . $dbPort;
        }
        file_put_contents($defaultsFile, implode("\n", $defaultsLines) . "\n");

        $mysqldump = env('MYSQLDUMP_PATH', 'mysqldump');
        $cmd = [
            $mysqldump,
            '--defaults-extra-file=' . $defaultsFile,
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
        ];
        foreach ($excludeTables as $table) {
            $cmd[] = '--ignore-table=' . $dbName . '.' . $table;
        }
        $cmd[] = $dbName;

        $stderr = '';
        $exitCode = -1;

        try {
            $descriptorspec = [
                0 => ['pipe', 'r'],
                1 => ['file', $sqlFile, 'wb'],
                2 => ['pipe', 'w'],
            ];
            $process = proc_open($cmd, $descriptorspec, $pipes, null, null);
            if (!is_resource($process)) {
                return response()->view('twilio.db-backup', [
                    'error' => 'Could not start mysqldump. Check MYSQLDUMP_PATH in .env (e.g. C:\\xampp\\mysql\\bin\\mysqldump.exe).',
                    'emptyLongTables' => $emptyLongTables,
                ], 500);
            }
            fclose($pipes[0]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            if ($exitCode !== 0 || !file_exists($sqlFile) || filesize($sqlFile) === 0) {
                @unlink($sqlFile);
                \Log::error('mysqldump failed', ['exit' => $exitCode, 'stderr' => $stderr]);

                return response()->view('twilio.db-backup', [
                    'error' => 'Database backup failed. Check logs and mysqldump path; ensure the server can run mysqldump.',
                    'emptyLongTables' => $emptyLongTables,
                ], 500);
            }

            if ($emptyLongTables && count($excludeTables) > 0) {
                file_put_contents(
                    $sqlFile,
                    "\n\n-- ---------- Long tables: structure only (no data) ----------\n\n",
                    FILE_APPEND
                );

                $cmdStructure = [
                    $mysqldump,
                    '--defaults-extra-file=' . $defaultsFile,
                    '--no-data',
                    '--skip-lock-tables',
                    $dbName,
                ];
                foreach ($excludeTables as $table) {
                    $cmdStructure[] = $table;
                }

                $descriptorspecStructure = [
                    0 => ['pipe', 'r'],
                    1 => ['file', $sqlFile, 'ab'],
                    2 => ['pipe', 'w'],
                ];
                $processStructure = proc_open($cmdStructure, $descriptorspecStructure, $pipesStructure, null, null);
                if (!is_resource($processStructure)) {
                    @unlink($sqlFile);

                    return response()->view('twilio.db-backup', [
                        'error' => 'Could not start mysqldump for long-table structures.',
                        'emptyLongTables' => $emptyLongTables,
                    ], 500);
                }
                fclose($pipesStructure[0]);
                $stderrStructure = stream_get_contents($pipesStructure[2]);
                fclose($pipesStructure[2]);
                $exitCodeStructure = proc_close($processStructure);

                if ($exitCodeStructure !== 0) {
                    @unlink($sqlFile);
                    \Log::error('mysqldump structure-only (long tables) failed', [
                        'exit' => $exitCodeStructure,
                        'stderr' => $stderrStructure,
                    ]);

                    return response()->view('twilio.db-backup', [
                        'error' => 'Structure-only dump for long tables failed. Check logs; a table name may be wrong or missing.',
                        'emptyLongTables' => $emptyLongTables,
                    ], 500);
                }
            }
        } finally {
            @unlink($defaultsFile);
        }

        return response()->download($sqlFile, $downloadName, [
            'Content-Type' => 'application/sql',
        ])->deleteFileAfterSend(true);
    }

    public function exportDraftInvoices()
    {
        $import = new DraftInvoicesImport;

        // Import and process the file
        Excel::import($import, storage_path('app/public/DRAFT INVOICES.xlsx'));

        // Export the updated data with new columns
        $fileName = 'DRAFT INVOICES_UPDATED_' . date('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download($import, $fileName);
    }

    function invoiceDifferenceView()
    {
        $invoices = Invoice::whereNotNull("odoo_total")
            ->whereNotNull("total")
            ->whereRaw("ABS(total - odoo_total) > 0.01")
            ->with(['customer', 'sale_person_name'])
            ->orderBy('id', 'desc')
            ->get();

        return view('vendor.voyager.invoice-difference-view', compact('invoices'));
    }


    function adjustRefunds()
    {

        $total = InvoiceWeeklyPoDetail::sum("line_total");
        if (@$_REQUEST['total'] == 1) {
            dd($total);
        }
        $refunds = [
            25531 => 4500,
            26148 => 1163,
            22578 => 3529,
            21519 => 525,
            21987 => 1263,
            20751 => 1898,
            21367 => 9456,
            23213 => 6161,
            22735 => 1160,
            22948 => 3600,
            22617 => 4540,
            21963 => 1375,
            21984 => 5408,
        ];
        dd(implode(",", array_keys($refunds)));

        $detail = InvoiceWeeklyPoDetail::where("invoice_id", array_keys($refunds))->pluck("invoice_id")->unique()->values()->toArray();

        if (@$_REQUEST['issue'] == 1) {

            $issue = array_diff(array_keys($refunds), $detail);
            dd($detail, (array_keys($refunds)), $issue);
        }
        foreach ($refunds as $id => $price) {
            $details = InvoiceWeeklyPoDetail::where("invoice_id", $id)->get();
            if ($details->count() == 0 && !in_array($id, [22578, 21519])) {
                dd($id, $price);
            }
            foreach ($details as $detail) {
                if ($detail->line_total == 0) {
                    continue;
                } else {
                    if ($detail->line_total < $price) {
                        $price = $price - $detail->line_total;
                        $detail->unit_cost = 0;
                        $detail->line_total = 0;
                        $detail->save();
                    } else {
                        $total = $detail->line_total - $price;
                        $detail->unit_cost = $total / $detail->qty;
                        $detail->line_total = $total;
                        $detail->save();
                    }
                }
            }
        }
    }


    function updateMotivationalQuotes()
    {
        $motivationalQuotes = [

            'IT' => [
                'Your systems keep everything running smoothly. Every fix you apply and every improvement you make strengthens the foundation of the business.',
                'Technology demands patience and precision. Your calm thinking under pressure makes complex problems simple.',
                'Behind every stable platform is focused technical effort. Your work protects productivity across the company.',
                'Small technical improvements today prevent major issues tomorrow. Stay consistent and attentive.',
                'Every challenge is a chance to learn something new. Your growth strengthens the entire team.',
                'Good systems are built with discipline. Your attention to detail truly matters.',
                'Problem-solving is your strength. Each solution you deliver builds trust.',
                'Stability does not happen by accident. Your daily effort keeps systems reliable.',
                'Clean code and clear logic create long-term success. Keep refining your craft.',
                'Your technical decisions shape the future. Think clearly and execute confidently.',
                'Support and maintenance are silent heroes. Your work keeps everything moving.',
                'Complex tasks become easy with focus. Stay patient and persistent.',
                'Strong infrastructure creates smooth operations. Your role is essential.',
                'Every resolved issue improves performance. Your effort makes a difference.',
                'Learning never stops in technology. Today is another step forward.',
                'Your discipline ensures reliability. Keep systems secure and stable.',
                'Good technical work saves time for everyone. Stay thoughtful.',
                'Your contribution often goes unseen, but it is deeply valued.',
                'Clarity in systems brings clarity in work. Stay focused.',
                'Your expertise keeps operations uninterrupted. That matters.',
                'Progress comes from consistency. Keep building strong solutions.',
                'Your work today prevents chaos tomorrow. Stay sharp.',
                'Reliable systems begin with responsible people. Your work proves that daily.'
            ],

            'Sales' => [
                'Every conversation is an opportunity to create value. Focus on understanding before selling.',
                'Trust is your strongest asset. Build relationships, and results will follow.',
                'Consistency beats pressure. Show up prepared and confident.',
                'Each rejection brings experience. Stay motivated and keep moving forward.',
                'Good sales come from honesty and clarity. Stay genuine.',
                'Your communication shapes customer confidence. Speak with purpose.',
                'Patience is part of success. Keep your focus strong.',
                'Listening carefully creates better deals. Stay attentive.',
                'Every day is a fresh chance to perform better than yesterday.',
                'Effort today builds long-term success. Keep pushing.',
                'Sales is about service, not force. Help first.',
                'Your mindset defines your results. Stay positive.',
                'Small wins add up over time. Stay consistent.',
                'Preparation creates confidence. Be ready.',
                'Each follow-up strengthens opportunity. Stay disciplined.',
                'Your persistence builds momentum. Don’t stop.',
                'Clarity in communication builds trust. Stay clear.',
                'Every deal starts with belief. Believe in your value.',
                'Professionalism separates good sales from great sales.',
                'Focus on solutions, not pressure.',
                'Your energy influences outcomes. Stay motivated.',
                'Success comes from steady effort. Keep going.',
                'Strong relationships create lasting business. Build them daily.'
            ],

            'Design' => [
                'Your creativity transforms ideas into impact. Take pride in your work.',
                'Design is about clarity and balance. Every detail counts.',
                'Patience creates better results. Trust the process.',
                'Good design speaks silently but powerfully.',
                'Your work shapes how people feel about the brand.',
                'Creativity grows with focus. Stay inspired.',
                'Design solves problems with style. Stay thoughtful.',
                'Consistency builds strong visual identity.',
                'Every revision improves quality. Keep refining.',
                'Your eye for detail creates excellence.',
                'Design requires both imagination and discipline.',
                'Simple designs often make the strongest impact.',
                'Your work brings ideas to life. Own it.',
                'Clarity in design builds trust.',
                'Each project is a chance to improve your craft.',
                'Strong visuals leave lasting impressions.',
                'Design is communication without words.',
                'Your creativity adds real business value.',
                'Good design comes from patience and care.',
                'Your work defines brand personality.',
                'Innovation starts with curiosity. Stay curious.',
                'Design excellence comes from consistency.',
                'Your design choices influence how the world sees us.'
            ],

            'Accounts' => [
                'Accuracy builds trust. Your focus keeps finances strong.',
                'Every number tells a story. Keep it clean and clear.',
                'Discipline is the foundation of financial success.',
                'Your attention to detail protects the business.',
                'Consistency prevents financial issues. Stay focused.',
                'Strong accounts create business stability.',
                'Your work ensures transparency and confidence.',
                'Financial control supports growth. Stay disciplined.',
                'Calm thinking leads to accurate decisions.',
                'Your precision keeps operations smooth.',
                'Reliability starts with careful accounting.',
                'Every entry matters. Stay attentive.',
                'Good records build long-term trust.',
                'Your responsibility safeguards success.',
                'Order in numbers creates peace in operations.',
                'Accuracy today prevents issues tomorrow.',
                'Your consistency strengthens the company.',
                'Clear financial data enables smart decisions.',
                'Your work supports every department.',
                'Focus and discipline are your strengths.',
                'Strong accounting builds strong businesses.',
                'Your role is essential and valued.',
                'Your discipline keeps the company financially confident.'
            ],

            'Logistics' => [
                'Smooth movement depends on careful planning. Your role matters.',
                'Every delivery reflects commitment and discipline.',
                'Coordination creates efficiency. Stay organized.',
                'Your planning keeps promises on track.',
                'Reliable logistics build customer trust.',
                'Every shipment tells a story of teamwork.',
                'Efficiency comes from consistency.',
                'Your focus keeps operations moving.',
                'Strong logistics support strong businesses.',
                'Your coordination reduces delays.',
                'Planning ahead creates smoother execution.',
                'Timely delivery builds confidence.',
                'Your discipline ensures success.',
                'Movement requires precision and care.',
                'Every detail affects the outcome.',
                'Consistency creates reliability.',
                'Your effort keeps supply chains strong.',
                'Clear planning reduces stress.',
                'Your role connects the entire operation.',
                'Reliability starts with preparation.',
                'Your work ensures smooth flow.',
                'Logistics excellence comes from discipline.',
                'Your consistency keeps commitments on time.'
            ]
        ];
        $data = [];


        foreach ($motivationalQuotes as $department => $quotes) {
            foreach ($quotes as $key => $quote) {
                $data[] = [
                    'department' => $department,
                    'quote' => $quote,
                    'day' => $key + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('motivational_quotes')->insert($data);

        dd("done");
    }
    function updateMotivationalQuotes1()
    {
        //get data form file in public/quotes.php
        $data = require public_path('quotes.php');
        $dataNew = [];
        foreach ($data as $department => $shifts) {
            foreach ($shifts as $shift => $quotes) {
                foreach ($quotes as $key => $quote) {
                    $dataNew[] = [
                        "department" => $department,
                        "quote_type" => $shift,
                        "quote" => $quote,
                        "day" => $key + 1,
                        "created_at" => now(),
                        "updated_at" => now(),
                    ];
                }
            }
        }
        DB::table('motivational_quotes')->truncate();
        DB::table('motivational_quotes')->insert($dataNew);
        // $data = json_decode($data, true);
        dd("done");
    }


    function restoreDeletedDetails()
    {
        $latestDetaolIds = DB::table('us_customer_order_latest_details')->pluck("id")->toArray();

        $detailAudits = Audit::whereNotIn("auditable_id", $latestDetaolIds)->where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
            ->select("auditable_id", "auditable_type", "new_values", "created_at")->get()->groupBy("auditable_id");

        $data = [];

        foreach ($detailAudits as $id => $audits) {
            $newValues = $audits->pluck("new_values")->toArray();
            $newValues = array_map(function ($value) {
                return json_decode($value, true);
            }, $newValues);
            $detailData = [];
            foreach ($newValues as $newValue) {
                foreach ($newValue as $key => $value) {
                    $detailData[$key] = $value;
                }
            }
            $detailData["deleted_at"] = $audits->max("created_at");
            $data[$id] = $detailData;
        }
        $maxOrderNo = DB::table('us_customer_order_latest_details')->max("order_no");

        foreach ($data as $id => $detailData) {
            $detailFound = DB::table('us_customer_order_latest_details')->where("id", $id)->first();
            if ($detailFound) {
                dd("detail found", $detailFound);
            } else {
                $maxOrderNo++;
                $detailData["order_no"] = $maxOrderNo + 1;
                DB::table("us_customer_order_latest_details")->insert($detailData);
            }
        }
    }


    function queryDetailQtysMatch()
    {
        $details = DB::table('us_customer_order_latest_details')
            ->pluck('dimension', 'id')
            ->toArray();
        $cases = [];
        $ids   = [];
        foreach ($details as $id => $dimensionJson) {
            $dimensions = json_decode($dimensionJson, true);
            if ($dimensions != null) {
                $truncated = truncatedDimensions($dimensions);
                $cases[] = "WHEN {$id} THEN '" . implode(',', $truncated) . "'";
                $ids[]   = $id;
            }
        }
        $caseSql = implode(' ', $cases);
        $idsSql  = implode(',', $ids);
        DB::statement("UPDATE us_customer_order_latest_details SET dimensions_1dp = CASE id {$caseSql} END WHERE id IN ({$idsSql})");
    }





    function countTotalVersions()
    {
        $columns = getColumnsForQuoteVersions();
        $emptyRow = DB::table('us_customer_order_latest_details')->select($columns)->where("id", 1)->first();
        $columnsWithDefaultValues = [
            'area_auto' => 0,
            'area_required' => 0,
            'process_auto' => 0,
            'estimate_tier' => null,
            'label_type' => null,
            'board_id' => null,
            'no_of_qty' => null,
            'type' => null,
            'us_customer_order_id' => null,
            'design_id' => null,
            'reprint_order_id' => null,
            'sheet_ups' => 6,
        ];
        $emptyRow = collect($emptyRow)->mapWithKeys(function ($value, $key) use ($columnsWithDefaultValues) {
            if (in_array($key, array_keys($columnsWithDefaultValues))) {
                $value = $columnsWithDefaultValues[$key];
            } else {
                $value = ($value !== '' && !is_null($value)) ? '' : $value;
            }
            return [$key => $value];
        })->toArray();

        // Build queryVersionTimes in chunks to avoid loading all query audits
        $queryVersionTimesRaw = [];
        Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
            ->whereJsonContains("new_values->status_order", 4)
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at'])
            ->chunkById(5000, function ($audits) use (&$queryVersionTimesRaw) {
                foreach ($audits as $a) {
                    $queryVersionTimesRaw[$a->auditable_id][] = $a->created_at;
                }
            });


        $counts = DB::table('us_customer_order_latest_details')
            ->whereNotNull('us_customer_order_id')
            ->select('us_customer_order_id', DB::raw('COUNT(*) as total'))
            ->groupBy('us_customer_order_id')
            ->pluck('total', 'us_customer_order_id');

        $queryVersionTimes = [];
        $overallTotal = 0;
        foreach ($queryVersionTimesRaw as $queryId => $createdAts) {
            sort($createdAts);
            $version = [];
            $end = null;
            foreach ($createdAts as $key => $created_at) {
                $start = $key == 0 ? '2000-01-01 00:00:00' : $end;
                $end = date('Y-m-d H:i:s', strtotime($created_at . ' +20 seconds'));
                $version[] = ['start' => $start, 'end' => $end];
            }
            $queryVersionTimes[$queryId] = $version;
            if (!isset($counts[$queryId])) {
                continue;
            }
            $overallTotal += $counts[$queryId] * count($version);
        }
        return $overallTotal;
    }



    function makeQuoteVersions()
    {
        $columns = getColumnsForQuoteVersions();
        $emptyRow = DB::table('us_customer_order_latest_details')->select($columns)->where("id", 1)->first();
        $columnsWithDefaultValues = [
            'area_auto' => 0,
            'area_required' => 0,
            'process_auto' => 0,
            'estimate_tier' => null,
            'label_type' => null,
            'board_id' => null,
            'no_of_qty' => null,
            'type' => null,
            'us_customer_order_id' => null,
            'design_id' => null,
            'reprint_order_id' => null,
            'sheet_ups' => 6,
        ];
        $emptyRow = collect($emptyRow)->mapWithKeys(function ($value, $key) use ($columnsWithDefaultValues) {
            if (in_array($key, array_keys($columnsWithDefaultValues))) {
                $value = $columnsWithDefaultValues[$key];
            } else {
                $value = ($value !== '' && !is_null($value)) ? '' : $value;
            }
            return [$key => $value];
        })->toArray();

        $queryVersionTimesRaw = Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
            ->whereJsonContains("new_values->status_order", 4)
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at', 'new_values'])->get()->groupBy("auditable_id");



        $queryVersionTimes = [];
        foreach ($queryVersionTimesRaw as $queryId => $audits) {

            $version = [];
            $end = null;
            foreach ($audits as $key => $audit) {
                $start = $key == 0 ? '2000-01-01 00:00:00' : $end;
                $end = date('Y-m-d H:i:s', strtotime($audit->created_at . ' +20 seconds'));
                $version[] = ['start' => $start, 'end' => $end];
            }
            $queryVersionTimes[$queryId] = $version;
        }



        $detailIds = DB::table('us_customer_order_latest_details')
            ->whereIn('us_customer_order_id', $queryVersionTimesRaw->keys())
            ->pluck('id')
            ->toArray();

        $detailIdsGroupByQueryId = DB::table('us_customer_order_latest_details')
            ->whereIn('id', $detailIds)
            ->select('id', 'us_customer_order_id')
            ->get()
            ->groupBy('us_customer_order_id')->mapWithKeys(function ($item) {
                $ids = $item->pluck('id')->toArray();
                return [$item->first()->us_customer_order_id => $ids];
            });

        $detailAudits = Audit::where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
            ->whereIn('auditable_id', $detailIds)
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at', 'new_values'])->get();


        $allVersions = [];




        DB::table('quote_versions')->truncate();
        $insertBatch = [];
        // $batchIndex = 0;
        // $insertBatchSize = 500;

        foreach ($queryVersionTimes as $queryId => $versions) {

            foreach ($versions as $version) {

                $__d_ids = @$detailIdsGroupByQueryId[$queryId] ?? null;
                if (!$__d_ids) {
                    continue;
                }

                $audits = $detailAudits->whereIn('auditable_id', $detailIdsGroupByQueryId[$queryId])->whereBetween('created_at', [$version['start'], $version['end']]);
                if ($audits->isEmpty()) {
                    continue;
                }
                $auditsGroupById = $audits->groupBy('auditable_id');
                foreach ($auditsGroupById as $detailId => $audits) {
                    $dataForVersion = $emptyRow;
                    $dataForVersion["query_detail_id"] = $detailId;
                    $dataForVersion["created_at"] = $audits->max("created_at");
                    $dataForVersion["updated_at"] = $audits->max("updated_at");
                    foreach ($audits as $audit) {
                        $new_values = json_decode($audit->new_values, true);
                        foreach ($new_values as $key => $value) {
                            if (array_key_exists($key, $dataForVersion)) {
                                $dataForVersion[$key] = $value;
                            }
                        }
                    }
                    $allVersions[] = $dataForVersion;
                    // dd($dataForVersion);
                }
            }
        }
        $count = count($allVersions);
        \Log::info("makeQuoteVersions: $count");

        $chunks = array_chunk($allVersions, 500);
        foreach ($chunks as $chunk) {
            DB::table('quote_versions')->insert($chunk);
        }
    }

    function downloadLast500Backup()
    {

        $host = env("DB_HOST");
        $user = env("DB_USERNAME");
        $pass = env("DB_PASSWORD");
        $db   = env("DB_DATABASE");

        // These tables are backed up in full (no last-500 limit).
        $fullBackupTables = [
            'permission_role',
            'permissions',
            'data_types',
            'data_rows',
            'users',
            'roles',
            'user_roles',
        ];

        $backupFile = "db-backup/backup_last_500_" . date("Y-m-d_H-i-s") . ".sql";
        $backupFilePath = public_path($backupFile);
        //create folder if not exists
        if (!file_exists(public_path('db-backup'))) {
            mkdir(public_path('db-backup'), 0777, true);
        }
        //create file if not exists
        if (!file_exists($backupFilePath)) {
            touch($backupFilePath);
        }
        $mysqli = new mysqli($host, $user, $pass, $db);

        if ($mysqli->connect_error) {
            die("Database connection failed: " . $mysqli->connect_error);
        }

        $mysqli->set_charset("utf8mb4");

        $fp = fopen($backupFilePath, "w");

        fwrite($fp, "-- Custom Backup: Structure + Last 500 Records Per Table (full dump for auth/voyager core tables)\n");
        fwrite($fp, "-- Database: `$db`\n");
        fwrite($fp, "-- Date: " . date("Y-m-d H:i:s") . "\n\n");

        fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $tablesResult = $mysqli->query("SHOW TABLES");

        while ($tableRow = $tablesResult->fetch_array()) {

            $table = $tableRow[0];

            fwrite($fp, "\n\n-- -----------------------------\n");
            fwrite($fp, "-- Table structure for `$table`\n");
            fwrite($fp, "-- -----------------------------\n\n");

            fwrite($fp, "DROP TABLE IF EXISTS `$table`;\n");

            $createResult = $mysqli->query("SHOW CREATE TABLE `$table`");
            $createRow = $createResult->fetch_assoc();

            fwrite($fp, $createRow['Create Table'] . ";\n\n");

            // Find best ordering column
            $orderColumn = null;

            $pkResult = $mysqli->query("
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = '$db'
        AND TABLE_NAME = '$table'
        AND COLUMN_KEY = 'PRI'
        LIMIT 1
    ");

            if ($pkResult && $pkResult->num_rows > 0) {
                $orderColumn = $pkResult->fetch_assoc()['COLUMN_NAME'];
            } else {
                $createdAtResult = $mysqli->query("SHOW COLUMNS FROM `$table` LIKE 'created_at'");
                if ($createdAtResult && $createdAtResult->num_rows > 0) {
                    $orderColumn = "created_at";
                }
            }

            $isFullBackup = in_array($table, $fullBackupTables, true);

            fwrite($fp, $isFullBackup
                ? "-- All records for `$table`\n"
                : "-- Last 500 records for `$table`\n");

            if ($isFullBackup) {
                $dataQuery = "SELECT * FROM `$table`";
            } elseif ($orderColumn) {
                $dataQuery = "
            SELECT *
            FROM (
                SELECT *
                FROM `$table`
                ORDER BY `$orderColumn` DESC
                LIMIT 500
            ) AS last_rows
        ";
            } else {
                $dataQuery = "
            SELECT *
            FROM `$table`
            LIMIT 500
        ";
            }

            $dataResult = $mysqli->query($dataQuery);

            if ($dataResult && $dataResult->num_rows > 0) {

                while ($row = $dataResult->fetch_assoc()) {

                    $columns = array_map(function ($col) {
                        return "`" . str_replace("`", "``", $col) . "`";
                    }, array_keys($row));

                    $values = array_map(function ($value) use ($mysqli) {
                        if ($value === null) {
                            return "NULL";
                        }
                        return "'" . $mysqli->real_escape_string($value) . "'";
                    }, array_values($row));

                    $insert = "INSERT INTO `$table` (" .
                        implode(", ", $columns) .
                        ") VALUES (" .
                        implode(", ", $values) .
                        ");\n";

                    fwrite($fp, $insert);
                }
            }

            fwrite($fp, "\n");
        }

        fwrite($fp, "\nSET FOREIGN_KEY_CHECKS=1;\n");

        fclose($fp);
        $mysqli->close();

        // echo "Backup created successfully: " . $backupFile;
        return response()->download($backupFilePath);
    }



    function makeQuoteVersionsOld()
    {
        $columns = getColumnsForQuoteVersions();
        $emptyRow = DB::table('us_customer_order_latest_details')->select($columns)->where("id", 1)->first();
        $columnsWithDefaultValues = [
            'area_auto' => 0,
            'area_required' => 0,
            'process_auto' => 0,
            'estimate_tier' => null,
            'label_type' => null,
            'board_id' => null,
            'no_of_qty' => null,
            'type' => null,
            'us_customer_order_id' => null,
            'design_id' => null,
            'reprint_order_id' => null,
            'sheet_ups' => 6,
        ];
        $emptyRow = collect($emptyRow)->mapWithKeys(function ($value, $key) use ($columnsWithDefaultValues) {
            if (in_array($key, array_keys($columnsWithDefaultValues))) {
                $value = $columnsWithDefaultValues[$key];
            } else {
                $value = ($value !== '' && !is_null($value)) ? '' : $value;
            }
            return [$key => $value];
        })->toArray();

        $queryVersionTimesRaw = Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
            ->whereJsonContains("new_values->status_order", 4)
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at', 'new_values'])->get()->groupBy("auditable_id");



        $queryVersionTimes = [];
        foreach ($queryVersionTimesRaw as $queryId => $audits) {

            $version = [];
            $end = null;
            foreach ($audits as $key => $audit) {
                $start = $key == 0 ? '2000-01-01 00:00:00' : $end;
                $end = date('Y-m-d H:i:s', strtotime($audit->created_at . ' +20 seconds'));
                $version[] = ['start' => $start, 'end' => $end];
            }
            $queryVersionTimes[$queryId] = $version;
        }



        $detailIds = DB::table('us_customer_order_latest_details')
            ->whereIn('us_customer_order_id', $queryVersionTimesRaw->keys())
            ->pluck('id')
            ->toArray();

        $detailIdsGroupByQueryId = DB::table('us_customer_order_latest_details')
            ->whereIn('id', $detailIds)
            ->select('id', 'us_customer_order_id')
            ->get()
            ->groupBy('us_customer_order_id')->mapWithKeys(function ($item) {
                $ids = $item->pluck('id')->toArray();
                return [$item->first()->us_customer_order_id => $ids];
            });

        $detailAudits = Audit::where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
            ->whereIn('auditable_id', $detailIds)
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at', 'new_values'])->get();

        $allVersions = [];
        DB::table('quote_versions')->truncate();
        foreach ($queryVersionTimes as $queryId => $versions) {

            foreach ($versions as $version) {

                $__d_ids = @$detailIdsGroupByQueryId[$queryId] ?? null;
                if (!$__d_ids) {
                    continue;
                }

                $audits = $detailAudits->whereIn('auditable_id', $detailIdsGroupByQueryId[$queryId])->whereBetween('created_at', [$version['start'], $version['end']]);
                if ($audits->isEmpty()) {
                    continue;
                }
                $auditsGroupById = $audits->groupBy('auditable_id');
                foreach ($auditsGroupById as $detailId => $audits) {
                    $dataForVersion = $emptyRow;
                    $dataForVersion["query_detail_id"] = $detailId;
                    $dataForVersion["created_at"] = $audits->max("created_at");
                    $dataForVersion["updated_at"] = $audits->max("updated_at");
                    foreach ($audits as $audit) {
                        $new_values = json_decode($audit->new_values, true);
                        foreach ($new_values as $key => $value) {
                            if (array_key_exists($key, $dataForVersion)) {
                                $dataForVersion[$key] = $value;
                            }
                        }
                    }
                    $allVersions[] = $dataForVersion;
                    if (count($allVersions) == 399) {
                        DB::table('quote_versions')->insert($allVersions);
                        $allVersions = [];
                    }
                    // dd($dataForVersion);
                }
            }
        }
        if (count($allVersions) > 0) {
            DB::table('quote_versions')->insert($allVersions);
        }
    }

    /**
     * Read quote versions from the CSV data file.
     * Returns array of associative arrays (one per row), or empty array if file missing/empty.
     */
    public function readQuoteVersionsFromFile()
    {
        $filePath = storage_path('app/quote_versions.csv');
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return [];
        }
        $rows = [];
        $fp = fopen($filePath, 'r');
        $header = fgetcsv($fp);
        if ($header === false) {
            fclose($fp);
            return [];
        }
        while (($data = fgetcsv($fp)) !== false) {
            if (count($data) === count($header)) {
                $rows[] = array_combine($header, $data);
            }
        }
        fclose($fp);
        return $rows;
    }

    /**
     * Import quote_versions from CSV into DB without loading full file into memory.
     * Reads CSV in chunks and inserts in batches (e.g. 500 rows at a time).
     */
    public function importQuoteVersionsFromCsvToDb(int $chunkSize = 500, bool $truncateFirst = true)
    {
        $filePath = storage_path('app/quote_versions.csv');
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return ['success' => false, 'message' => 'CSV file not found or not readable.', 'inserted' => 0];
        }
        if ($truncateFirst) {
            DB::table('quote_versions')->truncate();
        }
        $fp = fopen($filePath, 'r');
        $header = fgetcsv($fp);
        if ($header === false) {
            fclose($fp);
            return ['success' => true, 'message' => 'Empty file.', 'inserted' => 0];
        }
        $inserted = 0;
        $chunk = [];
        while (($data = fgetcsv($fp)) !== false) {
            if (count($data) === count($header)) {
                if ($data[109] == "") {
                    dd($data, $header);
                }
                $chunk[] = array_combine($header, $data);
                if (count($chunk) >= $chunkSize) {
                    DB::table('quote_versions')->insert($chunk);
                    $inserted += count($chunk);
                    $chunk = [];
                }
            }
        }
        if (count($chunk) > 0) {
            DB::table('quote_versions')->insert($chunk);
            $inserted += count($chunk);
        }
        fclose($fp);
        return ['success' => true, 'message' => 'Import completed.', 'inserted' => $inserted];
    }



    public function exportExcelOLd($allProductData)
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0); // remove default sheet

        foreach ($allProductData as $productId => $finalDataForExcel) {
            $data = $finalDataForExcel->values()->toArray();

            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($productId);

            $dimKeys = array_keys($data[0]['avg_dimensions'] ?? []);

            // ── Headers ──────────────────────────────────────────────────────────
            $headers = [
                'Order Date',
                'Product',
                'Order Count',
                'Total Qty',
                'Avg Qty',
                'Avg Weight (KG)',
                'Total Weight (KG)',  // ← NEW
            ];
            $headers = [
                'Order Date',
                'Product',
                'Order Count',
                'Total Qty',
                'Avg Qty',
                'Avg Weight (KG)',
                'Total Weight (KG)',
                'China QTY',
                'USA QTY',   // ← NEW
            ];
            foreach ($dimKeys as $dk) $headers[] = "Avg {$dk} (in)";
            $headers[] = 'Avg Area (cm²)';
            $headers[] = 'Max Material Used';

            $col = 1;
            foreach ($headers as $header) {
                $cell = $sheet->getCellByColumnAndRow($col, 1);
                $cell->setValue($header);
                $cell->getStyle()->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 10],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $col++;
            }
            $sheet->getRowDimension(1)->setRowHeight(30);

            // ── Data rows ────────────────────────────────────────────────────────
            foreach ($data as $rowIdx => $item) {
                $excelRow = $rowIdx + 2;
                $altFill  = $excelRow % 2 === 0 ? 'DEEAF1' : 'FFFFFF';

                $rowValues = [
                    $item['order_date'],
                    $item['product'],
                    $item['order_count'],
                    $item['total_qty'],
                    $item['average_qty'],
                    $item['average_weight_kg'],
                    $item['total_weight_this_month'],  // ← NEW
                    $item['china_qty'],   // ← NEW
                    $item['usa_qty'],
                ];
                foreach ($dimKeys as $dk) $rowValues[] = $item['avg_dimensions'][$dk] ?? 0;
                $rowValues[] = $item['average_area'];
                $rowValues[] = $item['max_material_used'];

                foreach ($rowValues as $colIdx => $val) {
                    $cell = $sheet->getCellByColumnAndRow($colIdx + 1, $excelRow);
                    $cell->setValue($val);
                    $isNumeric = is_numeric($val);
                    $cell->getStyle()->applyFromArray([
                        'font'      => ['name' => 'Arial', 'size' => 10],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $altFill]],
                        'alignment' => ['horizontal' => $isNumeric ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT],
                        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    ]);
                    if ($isNumeric) {
                        $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0.00');
                    }
                }
            }

            // ── Summary row ──────────────────────────────────────────────────────
            $lastDataRow  = count($data) + 1;
            $summaryRow   = $lastDataRow + 2;
            $summaryStyle = [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E75B6']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ];

            $sheet->getCellByColumnAndRow(1, $summaryRow)->setValue('SUMMARY');
            $sheet->getCellByColumnAndRow(1, $summaryRow)->getStyle()->applyFromArray($summaryStyle);

            $summaryCols = [3, 4, 5, 6, 7, 8, 9]; // added 8 (china_qty), 9 (usa_qty) → both use SUM
            $dimStartCol = 10; // ← was 8, now 10

            foreach ($dimKeys as $i => $_) $summaryCols[] = $dimStartCol + $i;
            $summaryCols[] = $dimStartCol + count($dimKeys); // area col

            foreach ($summaryCols as $colNum) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNum);
                // SUM for order_count(3), total_qty(4), total_weight(7); AVERAGE for the rest
                $formula = in_array($colNum, [3, 4, 7, 8, 9])
                    ? "=SUM({$colLetter}2:{$colLetter}{$lastDataRow})"
                    : "=AVERAGE({$colLetter}2:{$colLetter}{$lastDataRow})";

                $cell = $sheet->getCellByColumnAndRow($colNum, $summaryRow);
                $cell->setValue($formula);
                $cell->getStyle()->applyFromArray($summaryStyle);
                $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0.00');
            }

            // ── Column widths ────────────────────────────────────────────────────
            $widths = [14, 28, 14, 14, 12, 18, 18]; // ← added 18 for Total Weight
            $widths = [14, 28, 14, 14, 12, 18, 18, 14, 14]; // ← two 14s added for China/USA QTY

            foreach ($dimKeys as $_) $widths[] = 14;
            $widths[] = 16; // area
            $widths[] = 42; // max material

            foreach ($widths as $i => $w) {
                $sheet->getColumnDimensionByColumn($i + 1)->setWidth($w);
            }

            $sheet->freezePane('A2');
        }

        // ── Stream response ──────────────────────────────────────────────────────
        $writer   = new Xlsx($spreadsheet);
        $filename = 'monthly_order_analysis_' . now()->format('Y_m_d') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }




    function makeShapesDataOld($request)
    {
        $rawIds = $request->product_id;
        if (!$rawIds) {
            return response()->json(["success" => false, "message" => "Please pass product id."], 400);
        }

        $productIds = is_array($rawIds)
            ? $rawIds
            : array_map('trim', explode(',', $rawIds));

        $allProductData = [];   // keyed by product_id

        $overAllrders = UsCustomerOrder::with([
            "usOrderImg:id,img_name,dimension_name",
            "detail:id,us_customer_order_id,board_id",
            "detail.material:id,product_name"
        ])->whereIn("image", $productIds)          // ← use dynamic $productId
            ->where("new_status", 3)
            ->where("id", ">", 1200)
            ->get()->groupBy("image");

        foreach ($overAllrders as $productId => $orders) {
            $product = $orders->first()->usOrderImg;

            $data = [];

            foreach ($orders as $order) {

                $qty          = array_sum(json_decode($order->sku_qty));
                $material     = @$order->detail->material->product_name;
                if (!$material) {
                    dd($order);
                }
                $dimension_name = json_decode($product->dimension_name, true);
                $dimensions   = json_decode($order->dimension);
                $area         = calculateAreaForMylor($dimensions, $productId);
                $weight         = calculateWeightForMylor($order->thickness_micro, $area, $order);
                $weightInKG   = ($qty * $weight) / 1000;
                $order_date   = date("Y-m", strtotime($order->job_date));

                $data[] = [
                    "order_no"       => $order->ref_order_id,
                    "product"        => $product->img_name,
                    "material"       => $material,
                    "order_date"     => $order_date,
                    "dimension_name" => $dimension_name,
                    "dimensions"     => $dimensions,
                    "qty"            => $qty,
                    "weight_in_kg"   => $weightInKG,
                    "area"           => $area,
                    "country" => $order->country == 3 ? "USA" : "CHINA"
                ];
            }

            $allProductData[$product->img_name] = collect($data)
                ->groupBy('order_date')
                ->map(function ($items) {
                    $totalQty    = $items->sum('qty');
                    $totalWeight = $items->sum('weight_in_kg');
                    $totalArea   = $items->sum('area');
                    $orderCount  = $items->count();

                    $dimensionNames = $items->first()['dimension_name'];
                    $avgDimensions  = [];
                    foreach ($dimensionNames as $index => $dimName) {
                        $weightedSum = $items->sum(function ($item) use ($index) {
                            return floatval($item['dimensions'][$index] ?? 0) * $item['qty'];
                        });
                        $avgDimensions[$dimName] = $totalQty > 0 ? round($weightedSum / $totalQty, 4) : 0;
                    }

                    $weightedAreaSum      = $items->sum(fn($item) => floatval($item['area']) * $item['qty']);
                    $averageAreaByWeight  = $totalQty > 0 ? round($weightedAreaSum / $totalQty, 4) : 0;

                    $maxMaterial = $items->groupBy('material')
                        ->map(fn($group) => $group->sum('weight_in_kg'))
                        ->sortDesc()->keys()->first();

                    $chinaQty = $items->where('country', 'CHINA')->sum('qty');
                    $usaQty   = $items->where('country', 'USA')->sum('qty');

                    return [
                        'order_date'              => $items->first()['order_date'],
                        'product'                 => $items->first()['product'],
                        'order_count'             => $orderCount,
                        'total_qty'               => $totalQty,
                        'average_qty'             => round($totalQty / $orderCount, 2),
                        'average_weight_kg'       => round($totalWeight / $orderCount, 4),
                        'total_weight_this_month' => round($totalWeight, 4),
                        'avg_dimensions'          => $avgDimensions,
                        'average_area'            => $averageAreaByWeight,
                        'max_material_used'       => $maxMaterial,
                        'china_qty'               => $chinaQty,   // ← NEW
                        'usa_qty'                 => $usaQty,     // ← NEW
                    ];
                });
        }

        return $this->exportExcel($allProductData);
    }

    public function exportExcel($allProductData)
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach ($allProductData as $productId => $finalDataForExcel) {
            $data = $finalDataForExcel->values()->toArray();

            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($productId);

            // ── Headers ──────────────────────────────────────────────────────────
            $headers = [
                'Order Date',
                'Product',
                'Order Count',
                'Total QTY',
                'China QTY',
                'USA QTY',
            ];

            $col = 1;
            foreach ($headers as $header) {
                $cell = $sheet->getCellByColumnAndRow($col, 1);
                $cell->setValue($header);
                $cell->getStyle()->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 10],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $col++;
            }
            $sheet->getRowDimension(1)->setRowHeight(30);

            // ── Data rows ────────────────────────────────────────────────────────
            foreach ($data as $rowIdx => $item) {
                $excelRow = $rowIdx + 2;
                $altFill  = $excelRow % 2 === 0 ? 'DEEAF1' : 'FFFFFF';

                $rowValues = [
                    $item['order_date'],
                    $item['product'],
                    $item['order_count'],
                    $item['total_qty'],
                    $item['china_qty'],
                    $item['usa_qty'],
                ];

                foreach ($rowValues as $colIdx => $val) {
                    $cell = $sheet->getCellByColumnAndRow($colIdx + 1, $excelRow);
                    $cell->setValue($val);
                    $isNumeric = is_numeric($val);
                    $cell->getStyle()->applyFromArray([
                        'font'      => ['name' => 'Arial', 'size' => 10],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $altFill]],
                        'alignment' => ['horizontal' => $isNumeric ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT],
                        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    ]);
                    if ($isNumeric) {
                        $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0');
                    }
                }
            }

            // ── Summary row ──────────────────────────────────────────────────────
            $lastDataRow = count($data) + 1;
            $summaryRow  = $lastDataRow + 2;
            $summaryStyle = [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E75B6']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ];

            $sheet->getCellByColumnAndRow(1, $summaryRow)->setValue('SUMMARY');
            $sheet->getCellByColumnAndRow(1, $summaryRow)->getStyle()->applyFromArray($summaryStyle);

            // SUM columns: Order Count(3), Total QTY(4), China QTY(5), USA QTY(6)
            foreach ([3, 4, 5, 6] as $colNum) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNum);
                $cell = $sheet->getCellByColumnAndRow($colNum, $summaryRow);
                $cell->setValue("=SUM({$colLetter}2:{$colLetter}{$lastDataRow})");
                $cell->getStyle()->applyFromArray($summaryStyle);
                $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0');
            }

            // ── Column widths ────────────────────────────────────────────────────
            $widths = [14, 28, 14, 14, 14, 14];
            foreach ($widths as $i => $w) {
                $sheet->getColumnDimensionByColumn($i + 1)->setWidth($w);
            }

            $sheet->freezePane('A2');
        }

        // ── Stream response ──────────────────────────────────────────────────────
        $writer   = new Xlsx($spreadsheet);
        $filename = 'monthly_order_analysis_' . now()->format('Y_m_d') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    function makeShapesData($request)
    {
        $rawIds = $request->product_id;
        if (!$rawIds) {
            return response()->json(["success" => false, "message" => "Please pass product id."], 400);
        }

        $productIds = is_array($rawIds)
            ? $rawIds
            : array_map('trim', explode(',', $rawIds));

        $allProductData = [];

        $overAllrders = UsCustomerOrder::with([
            "usOrderImg:id,img_name,dimension_name",
            "detail:id,us_customer_order_id,board_id",
            "detail.material:id,product_name"
        ])->whereIn("image", $productIds)
            ->where("new_status", 3)
            ->where("id", ">", 1200)
            ->get()->groupBy("image");

        foreach ($overAllrders as $productId => $orders) {
            $product = $orders->first()->usOrderImg;

            $data = [];

            foreach ($orders as $order) {
                $qty            = array_sum(json_decode($order->sku_qty));
                $material       = @$order->detail->material->product_name;
                if (!$material) {
                    dd($order);
                }
                $order_date = date("Y-m", strtotime($order->job_date));

                $data[] = [
                    "order_no"   => $order->ref_order_id,
                    "product"    => $product->img_name,
                    "material"   => $material,
                    "order_date" => $order_date,
                    "qty"        => $qty,
                    "country"    => $order->country == 3 ? "USA" : "CHINA",
                ];
            }

            $allProductData[$product->img_name] = collect($data)
                ->groupBy('order_date')
                ->map(function ($items) {
                    $totalQty   = $items->sum('qty');
                    $orderCount = $items->count();
                    $chinaQty   = $items->where('country', 'CHINA')->sum('qty');
                    $usaQty     = $items->where('country', 'USA')->sum('qty');

                    return [
                        'order_date'  => $items->first()['order_date'],
                        'product'     => $items->first()['product'],
                        'order_count' => $orderCount,
                        'total_qty'   => $totalQty,
                        'china_qty'   => $chinaQty,
                        'usa_qty'     => $usaQty,
                    ];
                });
        }

        return $this->exportExcel($allProductData);
    }

    function makeWidthData($request)
    {
        $products = DB::table("us_customer_order_img")
            ->where("status", 1)
            ->whereNotIn("id", [66])
            ->whereRaw('LOWER(dimension_name) LIKE ?', ['%g%'])
            ->select('id', 'img_name', 'dimension_name')
            ->get();

        $productIds = $products->pluck("id");

        $orders = UsCustomerOrder::with([
            "usOrderImg:id,img_name,dimension_name",
            "detail:id,us_customer_order_id,board_id",
            "detail.material:id,product_name"
        ])->whereIn("image", $productIds)
            ->where("new_status", 3)
            ->where("id", ">", 1200)
            ->get()->groupBy("image");

        $allProductData = [];

        foreach ($orders as $productId => $productOrders) {
            $product        = $productOrders->first()->usOrderImg;
            $dimension_name = json_decode($product->dimension_name, true);

            $wIndex = array_keys(array_filter($dimension_name, function ($value) {
                return str_contains(strtolower($value), 'w');
            }))[0];

            $rows = [];

            foreach ($productOrders as $order) {
                $dimensions = json_decode($order->dimension);
                $width      = (float) $dimensions[$wIndex];   // ← float
                $qty        = array_sum(json_decode($order->sku_qty));
                $order_date = date("Y-m-d", strtotime($order->job_date));

                $rows[] = [
                    "order_date" => $order_date,
                    "product"    => $product->img_name,
                    "width"      => $width,
                    "qty"        => $qty,
                ];
            }

            // sort by date ascending
            usort($rows, fn($a, $b) => strcmp($a['order_date'], $b['order_date']));

            $allProductData[$product->img_name] = $rows;
        }

        return $this->exportWidthExcel($allProductData);
    }


    public function exportWidthExcel($allProductData)
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach ($allProductData as $productName => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle(substr($productName, 0, 31));

            // ── Headers ──────────────────────────────────────────────────────────
            $headers = ['Order Date', 'Product', 'Width', 'QTY'];

            $col = 1;
            foreach ($headers as $header) {
                $cell = $sheet->getCellByColumnAndRow($col, 1);
                $cell->setValue($header);
                $cell->getStyle()->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 10],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $col++;
            }
            $sheet->getRowDimension(1)->setRowHeight(30);

            // ── Data rows ────────────────────────────────────────────────────────
            $excelRow = 2;

            foreach ($rows as $row) {
                $altFill = $excelRow % 2 === 0 ? 'DEEAF1' : 'FFFFFF';

                $rowValues = [
                    $row['order_date'],
                    $row['product'],
                    $row['width'],   // float
                    $row['qty'],
                ];

                foreach ($rowValues as $colIdx => $val) {
                    $cell = $sheet->getCellByColumnAndRow($colIdx + 1, $excelRow);
                    $cell->setValue($val);
                    $isNumeric = is_numeric($val);

                    $cell->getStyle()->applyFromArray([
                        'font'      => ['name' => 'Arial', 'size' => 10],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $altFill]],
                        'alignment' => [
                            'horizontal' => $isNumeric ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT,
                            'vertical'   => Alignment::VERTICAL_CENTER,
                        ],
                        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    ]);

                    // Width column (col 3) → 2 decimal places, QTY (col 4) → integer
                    if ($colIdx === 2) {
                        $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0.00');
                    } elseif ($colIdx === 3) {
                        $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0');
                    }
                }

                $sheet->getRowDimension($excelRow)->setRowHeight(20);
                $excelRow++;
            }

            // ── Grand total row ───────────────────────────────────────────────────
            $grandTotalStyle = [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 11],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM]],
            ];

            $lastDataRow = $excelRow - 1;

            $sheet->getCellByColumnAndRow(1, $excelRow)->setValue('GRAND TOTAL');
            $sheet->getCellByColumnAndRow(1, $excelRow)->getStyle()->applyFromArray($grandTotalStyle);

            // Product col — blank
            $sheet->getCellByColumnAndRow(2, $excelRow)->setValue('');
            $sheet->getCellByColumnAndRow(2, $excelRow)->getStyle()->applyFromArray($grandTotalStyle);

            // Avg Width
            $avgWidthCell = $sheet->getCellByColumnAndRow(3, $excelRow);
            $avgWidthCell->setValue("=AVERAGE(C2:C{$lastDataRow})");
            $avgWidthCell->getStyle()->applyFromArray($grandTotalStyle);
            $avgWidthCell->getStyle()->getNumberFormat()->setFormatCode('#,##0.00');

            // Total QTY
            $totalQtyCell = $sheet->getCellByColumnAndRow(4, $excelRow);
            $totalQtyCell->setValue("=SUM(D2:D{$lastDataRow})");
            $totalQtyCell->getStyle()->applyFromArray($grandTotalStyle);
            $totalQtyCell->getStyle()->getNumberFormat()->setFormatCode('#,##0');

            $sheet->getRowDimension($excelRow)->setRowHeight(25);

            // ── Column widths ─────────────────────────────────────────────────────
            $widths = [14, 28, 14, 14];
            foreach ($widths as $i => $w) {
                $sheet->getColumnDimensionByColumn($i + 1)->setWidth($w);
            }

            $sheet->freezePane('A2');
        }

        // ── Stream response ───────────────────────────────────────────────────────
        $writer   = new Xlsx($spreadsheet);
        $filename = 'width_order_analysis_' . now()->format('Y_m_d') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
    public function exportWidthExcelOld($allProductData)
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach ($allProductData as $productName => $monthlyData) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle(substr($productName, 0, 31));

            // ── Headers ──────────────────────────────────────────────────────────
            $headers = ['Order Date', 'Product', 'Width', 'All QTYs', 'Total QTY'];

            $col = 1;
            foreach ($headers as $header) {
                $cell = $sheet->getCellByColumnAndRow($col, 1);
                $cell->setValue($header);
                $cell->getStyle()->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 10],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $col++;
            }
            $sheet->getRowDimension(1)->setRowHeight(30);

            // ── Data rows ────────────────────────────────────────────────────────
            $excelRow = 2;

            foreach ($monthlyData as $orderDate => $monthData) {
                $widthBreakdown = $monthData['width_breakdown'];
                $monthStartRow  = $excelRow; // remember where this month started

                foreach ($widthBreakdown as $widthRow) {
                    $altFill = $excelRow % 2 === 0 ? 'DEEAF1' : 'FFFFFF';

                    $rowValues = [
                        $orderDate,
                        $monthData['product'],
                        $widthRow['width'],
                        $widthRow['all_qtys'],
                        $widthRow['total_qty'],
                    ];

                    foreach ($rowValues as $colIdx => $val) {
                        $cell = $sheet->getCellByColumnAndRow($colIdx + 1, $excelRow);
                        $cell->setValue($val);
                        $isNumeric = is_numeric($val);

                        $cell->getStyle()->applyFromArray([
                            'font'      => ['name' => 'Arial', 'size' => 10],
                            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $altFill]],
                            'alignment' => [
                                'horizontal' => $isNumeric ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT,
                                'vertical'   => Alignment::VERTICAL_CENTER,
                                'wrapText'   => true, // for all_qtys multiline
                            ],
                            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                        ]);

                        if ($isNumeric) {
                            $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0');
                        }
                    }

                    // auto row height for wrapped all_qtys cell
                    $lineCount = substr_count($widthRow['all_qtys'], "\n") + 1;
                    $sheet->getRowDimension($excelRow)->setRowHeight(max(20, $lineCount * 15));

                    $excelRow++;
                }

                // ── Month subtotal row ────────────────────────────────────────────
                $subtotalStyle = [
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 10],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E75B6']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ];

                // Col 1: month label
                $cell = $sheet->getCellByColumnAndRow(1, $excelRow);
                $cell->setValue($orderDate . ' TOTAL');
                $cell->getStyle()->applyFromArray($subtotalStyle);

                // Col 2: product (blank)
                $sheet->getCellByColumnAndRow(2, $excelRow)->setValue('');
                $sheet->getCellByColumnAndRow(2, $excelRow)->getStyle()->applyFromArray($subtotalStyle);

                // Col 3: width count label
                $widthCount = count($widthBreakdown);
                $cell = $sheet->getCellByColumnAndRow(3, $excelRow);
                $cell->setValue($widthCount . ' width(s)');
                $cell->getStyle()->applyFromArray($subtotalStyle);

                // Col 4: blank
                $sheet->getCellByColumnAndRow(4, $excelRow)->setValue('');
                $sheet->getCellByColumnAndRow(4, $excelRow)->getStyle()->applyFromArray($subtotalStyle);

                // Col 5: month total qty (SUM formula)
                $qtyColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(5);
                $cell = $sheet->getCellByColumnAndRow(5, $excelRow);
                $cell->setValue("=SUM({$qtyColLetter}{$monthStartRow}:{$qtyColLetter}" . ($excelRow - 1) . ")");
                $cell->getStyle()->applyFromArray($subtotalStyle);
                $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0');

                $sheet->getRowDimension($excelRow)->setRowHeight(22);
                $excelRow += 2; // blank gap between months
            }

            // ── Grand total row ───────────────────────────────────────────────────
            $grandTotalStyle = [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 11],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM]],
            ];

            $sheet->getCellByColumnAndRow(1, $excelRow)->setValue('GRAND TOTAL');
            $sheet->getCellByColumnAndRow(1, $excelRow)->getStyle()->applyFromArray($grandTotalStyle);

            foreach ([2, 3, 4] as $c) {
                $sheet->getCellByColumnAndRow($c, $excelRow)->setValue('');
                $sheet->getCellByColumnAndRow($c, $excelRow)->getStyle()->applyFromArray($grandTotalStyle);
            }

            $grandQtyCell = $sheet->getCellByColumnAndRow(5, $excelRow);
            $grandQtyCell->setValue("=SUM(E2:E" . ($excelRow - 1) . ")");
            $grandQtyCell->getStyle()->applyFromArray($grandTotalStyle);
            $grandQtyCell->getStyle()->getNumberFormat()->setFormatCode('#,##0');

            $sheet->getRowDimension($excelRow)->setRowHeight(25);

            // ── Column widths ─────────────────────────────────────────────────────
            $widths = [14, 28, 12, 30, 14];
            foreach ($widths as $i => $w) {
                $sheet->getColumnDimensionByColumn($i + 1)->setWidth($w);
            }

            $sheet->freezePane('A2');
        }

        // ── Stream response ───────────────────────────────────────────────────────
        $writer   = new Xlsx($spreadsheet);
        $filename = 'width_order_analysis_' . now()->format('Y_m_d') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
    public function downloadWidthsExcel()
    {
        $products = DB::table("us_customer_order_img")
            ->where("status", 1)
            ->where("id", 26)
            ->whereNotIn("id", [66])
            ->whereRaw('LOWER(dimension_name) LIKE ?', ['%g%'])
            ->select('id', 'img_name', 'dimension_name')
            ->get();

        $orders = UsCustomerOrder::where("new_status", 3)
            ->whereIn("image", $products->pluck("id"))
            ->select("id", "image", "dimension", "sku_qty")
            ->get();

        foreach ($orders as $order) {
            $product        = $products->where("id", $order->image)->first();
            $dimension_name = json_decode($product->dimension_name, true);
            $wIndex         = array_keys(array_filter($dimension_name, function ($value) {
                return str_contains(strtolower($value), 'w');
            }))[0];

            $dimensions = json_decode($order->dimension);
            $width      = (string) (float) $dimensions[$wIndex];  // ← safe string key
            $qty        = array_sum(json_decode($order->sku_qty));

            if (property_exists($product, "widths_count")) {
                $widthsCount = $product->widths_count;
                if (array_key_exists($width, $widthsCount)) {
                    $widthsCount[$width]['count']++;
                    $widthsCount[$width]['qty'] += $qty;
                } else {
                    $widthsCount[$width] = ['count' => 1, 'qty' => $qty];
                }
            } else {
                $widthsCount = [$width => ['count' => 1, 'qty' => $qty]];
            }

            $product->widths_count = $widthsCount;
        }

        // ─── CSV Export ───────────────────────────────────────────────────────────
        $filename = 'widths_count_' . now()->format('Y_m_d_His') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($products) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Product ID', 'Image Name', 'Width', 'Count', 'Total QTY']);

            foreach ($products as $product) {
                if (!property_exists($product, 'widths_count')) continue;

                // sort by count desc
                uasort($product->widths_count, fn($a, $b) => $b['count'] <=> $a['count']);

                foreach ($product->widths_count as $width => $data) {
                    fputcsv($handle, [
                        $product->id,
                        $product->img_name,
                        $width,
                        $data['count'],
                        $data['qty'],  // ← qty only when width < 3
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }


    public function downloadWidthsExcelOld2()
    {
        $products = DB::table("us_customer_order_img")
            ->where("status", 1)
            ->whereNotIn("id", [66])
            ->where("id", 26)
            ->whereRaw('LOWER(dimension_name) LIKE ?', ['%g%'])
            ->select('id', 'img_name', 'dimension_name')
            ->get();

        $orders = UsCustomerOrder::where("new_status", 3)
            ->whereIn("image", $products->pluck("id"))
            ->select("id", "image", "dimension", "sku_qty")  // ← add sku_qty
            ->get();

        foreach ($orders as $order) {
            $product        = $products->where("id", $order->image)->first();
            $dimension_name = json_decode($product->dimension_name, true);
            $wIndex         = array_keys(array_filter($dimension_name, function ($value) {
                return str_contains(strtolower($value), 'w');
            }))[0];

            $dimensions = json_decode($order->dimension);
            $width      = (float) $dimensions[$wIndex];

            $width = (string) (float) $dimensions[$wIndex];

            $qty        = array_sum(json_decode($order->sku_qty));

            if (property_exists($product, "widths_count")) {
                $widthsCount = $product->widths_count;
                if (array_key_exists($width, $widthsCount)) {
                    $widthsCount[$width]['count']++;


                    $widthsCount[$width]['qty'] += $qty;  // ← sum qty
                } else {
                    $widthsCount[$width] = ['count' => 1, 'qty' => $qty];
                }
            } else {
                $widthsCount = [$width => ['count' => 1, 'qty' => $qty]];
            }

            $product->widths_count = $widthsCount;
        }

        // ─── CSV Export ───────────────────────────────────────────────────────────
        $filename = 'widths_count_' . now()->format('Y_m_d_His') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($products) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Product ID', 'Image Name', 'Width', 'Count', 'Total QTY']);

            foreach ($products as $product) {
                if (!property_exists($product, 'widths_count')) continue;

                // sort by count desc
                uasort($product->widths_count, fn($a, $b) => $b['count'] <=> $a['count']);

                foreach ($product->widths_count as $width => $data) {
                    fputcsv($handle, [
                        $product->id,
                        $product->img_name,
                        $width,
                        $data['count'],
                        $data['count'] < 3 ? $data['qty'] : '',  // ← qty only when count < 3
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function downloadWidthsExcelold()
    {
        $products = DB::table("us_customer_order_img")
            ->where("status", 1)
            ->whereNotIn("id", [66])
            ->whereRaw('LOWER(dimension_name) LIKE ?', ['%g%'])
            ->select('id', 'img_name', 'dimension_name')
            ->get();

        $orders = UsCustomerOrder::where("new_status", 3)
            ->whereIn("image", $products->pluck("id"))
            ->select("id", "image", "dimension")
            ->get();

        foreach ($orders as $order) {
            $product = $products->where("id", $order->image)->first();
            $dimension_name = json_decode($product->dimension_name, true);

            $wIndexes = array_keys(array_filter($dimension_name, function ($value) {
                return str_contains(strtolower($value), 'w');
            }))[0];

            $dimensions = json_decode($order->dimension);
            $width = $dimensions[$wIndexes];

            if (property_exists($product, "widths_count")) {
                $widthsCount = $product->widths_count;
                if (array_key_exists($width, $widthsCount)) {
                    $widthsCount[$width]++;
                } else {
                    $widthsCount[$width] = 1;
                }
            } else {
                $widthsCount = [$width => 1];
            }

            $product->widths_count = $widthsCount;
        }

        // ─── Excel Export ─────────────────────────────────────────────────────────
        $filename = 'widths_count_' . now()->format('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($products) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Product ID', 'Image Name', 'Width', 'Count']);

            foreach ($products as $product) {
                if (!property_exists($product, 'widths_count')) continue;

                arsort($product->widths_count); // sort by count desc

                foreach ($product->widths_count as $width => $count) {
                    fputcsv($handle, [
                        $product->id,
                        $product->img_name,
                        $width,
                        $count,
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }



    public function makeDataforComparisonSheet($table)
    {
        $tablename = 'dlux_data_' . $table;
        $ignoreFinishes = notPriceDependentFinishesForMylar();
        $finishNames = FinishingOption::where("file_type", 1)->whereNotIn("id", $ignoreFinishes)->pluck("name", "id");

        $orders = DB::table($tablename . " as dfo")
            ->join("us_customer_order as uco", "dfo.po", "=", "uco.ref_order_id")
            ->join("invoice_details as id", "uco.invoice_detail_id", "=", "id.id")
            ->select(
                'uco.customer_id',
                'id.json',
                'id.unit_quantity',
                'dfo.usd_unit_price as actual',
                'dfo.ai_unit_price as ai',
                'dfo.erp_unit_price as erp',
                'dfo.po',
                'dfo.qty',
            )
            ->where('dfo.verified', 1)
            ->get();
        $rows = [];

        foreach ($orders as $order) {
            $json = json_decode($order->json);
            if (empty($json)) {
                continue;
            }

            $all_finishing = $json->all_finishing ?? [];
            $finishes = implode(", ", array_values(array_filter(array_map(function ($finis) use ($finishNames) {
                return $finishNames[$finis->finishing_id] ?? null;
            }, $all_finishing))));

            $material = @$json->material->product_name;
            if (empty($material)) {
                continue;
            }

            $area = $json->area ?? null;
            $micron = $json->thickness_micro ?? null;
            $product = @$json->us_orderdel_img;
            if (empty($product) || in_array($product->id, [51, 55])) {
                continue;
            }

            $dimension = json_decode($json->dimension ?? '[]', true) ?? [];
            $quantity = (int) $order->unit_quantity;

            $weight = round(calculateWeightForMylor($area, $micron, $order, true), 2);
            $weightInKg = ceil(($weight * $quantity) / 1000) ?? 0;

            $rows[] = [
                'order_no' => $order->po,
                'product' => $product->img_name ?? '',
                'material' => $material,
                'dimensions' => implode(' x ', $dimension),
                'weight_kg' => $weightInKg,
                'area' => $area,
                'micron' => $micron,
                'qty' => $order->qty,
                'actual' => $order->actual,
                'ai' => $order->ai,
                'erp' => $order->erp,
                'finishes' => $finishes,
            ];
            // dd($rows);
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ai_erp_comparison_sheet.csv"');
        $output = fopen('php://output', 'w');

        // Add UTF-8 BOM so Excel opens special characters/accents correctly
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Automatically use keys from the first row as CSV headers
        $headers = array_keys(reset($rows));
        fputcsv($output, $headers);

        // Write row data
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }
    public function getDataFromXlsx()
    {
        $ignoreFinishes = notPriceDependentFinishesForMylar();
        $finishNames = FinishingOption::where("file_type", 1)->whereNotIn("id", $ignoreFinishes)->pluck("name", "id");

        $orders = DB::table("dlux_final_orders as dfo")
            ->join("us_customer_order as uco", "dfo.po", "=", "uco.ref_order_id")
            ->join("invoice_details as id", "uco.invoice_detail_id", "=", "id.id")
            ->select(
                'uco.customer_id',
                'id.json',
                'id.unit_quantity',
                'dfo.unit_price',
                'dfo.po',
                'dfo.additional',
                'dfo.production_qty',
                'dfo.unit_price_before',
                'dfo.total_before',
                'dfo.total',
                'dfo.comments',

            )

            ->where('dfo.additional', '>', 0)
            ->where('dfo.comments', 'like', '%mold fee%')
            ->get();
        $rows = [];

        foreach ($orders as $order) {
            $json = json_decode($order->json);
            if (empty($json)) {
                continue;
            }

            $all_finishing = $json->all_finishing ?? [];
            $finishes = implode(", ", array_values(array_filter(array_map(function ($finis) use ($finishNames) {
                return $finishNames[$finis->finishing_id] ?? null;
            }, $all_finishing))));

            $material = @$json->material->product_name;
            if (empty($material)) {
                continue;
            }

            $area = $json->area ?? null;
            $micron = $json->thickness_micro ?? null;
            $product = @$json->us_orderdel_img;
            if (empty($product)) {
                continue;
            }

            $dimension = json_decode($json->dimension ?? '[]', true) ?? [];
            $quantity = (int) $order->unit_quantity;

            $weight = round(calculateWeightForMylor($area, $micron, $order, true), 2);
            $weightInKg = ceil(($weight * $quantity) / 1000) ?? 0;

            $rows[] = [
                'order_no' => $order->po,
                'product' => $product->img_name ?? '',
                'material' => $material,
                'dimensions' => implode(' , ', $dimension),
                'weight_kg' => $weightInKg,
                'area' => $area,
                'micron' => $micron,
                'quantity' => $quantity,
                'production_qty' => $order->production_qty,
                'unit_price_before' => $order->unit_price_before,
                'total_before' => $order->total_before,
                'additional' => $order->additional,
                'total' => $order->total,
                'unit_price' => $order->unit_price,
                'finishes' => $finishes,
                'comment' => $order->comments,
            ];
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="addional_cost_data.csv"');
        $output = fopen('php://output', 'w');

        // Add UTF-8 BOM so Excel opens special characters/accents correctly
        fprintf($output, "\EF\xBB\xBF");

        // Automatically use keys from the first row as CSV headers
        $headers = array_keys(reset($rows));
        fputcsv($output, $headers);

        // Write row data
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        exit;



        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="pricing_data_orders_' . now()->format('Y-m-d_H-i-s') . '.csv"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'customer_id',
                'order_no',
                'product',
                'material',
                'width',
                'height',
                'gusset',
                'weight_kg',
                'area',
                'micron',
                'Quantity',
                'skus',
                'printing_machine',
                'unit_price',
                'finishes',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['customer_id'],
                    $row['order_no'],
                    $row['product'],
                    $row['material'],
                    $row['width'],
                    $row['height'],
                    $row['gusset'],
                    $row['weight_kg'],
                    $row['area'],
                    $row['micron'],
                    $row['quantity'],
                    $row['skus'],
                    $row['printing_machine'],
                    $row['unit_price'],
                    $row['finishes'],
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);

        $newCsvData = [];
        foreach ($records as $record) {
        }

        // $a = [6090, 6122, 6124, 6227, 6422, 6432, 6491, 6492, 6493, 6578, 6591, 6610, 6665, 6667, 6742, 6791, 7024, 7084, 7095, 7184, 7202, 7327, 7482, 7537, 7602, 7750, 8216, 8387, 8410, 8439, 8440, 8529, 8540, 8688, 7950, 8623, 8754, 8816, 8823, 8824, 8825, 8850, 8890, 9074, 9169, 9171, 8967, 8975, 9163, 9164, 9216, 9347, 9410, 9549, 9563, 9649, 9656, 9932, 10097, 10141, 10148, 10242, 10396, 10423, 10432, 10601, 10672, 10924, 10941, 10833, 11029, 11079, 11125, 11242, 11375, 11394, 11422, 11445, 11493];
        // $order = UsCustomerOrder::with('sku_name_all_with_select')
        //     // ->whereHas('detail', function ($q) {
        //     //     $q->where('detail_type', 2);
        //     // })
        //     // ->where('new_status', 3)
        //     // ->where('country', 2)
        //     ->whereBetween('job_date', ['2024x-12-01', '2026-05-30'])
        //     ->get();
        // $dbQty = [];
        // foreach ($order as $o) {
        //     $dbQty[$o->ref_order_id] = $o->sku_name_all_with_select->sum('qty');
        // }

        // $dbQty = '{"6090":180600,"6122":450500,"6124":11730,"6227":450600,"6422":29376,"6432":90600,"6491":1020,"6492":2040,"6493":1020,"6578":8160,"6591":15100,"6610":4080,"6665":45600,"6667":29376,"6742":2550,"6791":180600,"7024":3060,"7084":816,"7095":10200,"7184":75500,"7202":29376,"7327":600600,"7482":120600,"7537":20400,"7602":10200,"7750":10200,"7950":180600,"8216":45300,"8387":36600,"8410":2040,"8439":240600,"8440":240600,"8529":5100,"8540":73200,"8623":2040,"8688":10200,"8754":67320,"8816":48400,"8823":510,"8824":510,"8825":510,"8850":1020,"8890":510,"8967":60600,"8975":17100,"9074":30600,"9163":2040,"9164":2040,"9169":72600,"9171":360600,"9216":540900,"9347":61200,"9410":22032,"9549":24480,"9563":100100,"9649":21376,"9656":540600,"9932":60600,"10097":2550,"10141":64800,"10148":180600,"10242":301200,"10396":72100,"10423":40500,"10432":2040,"10601":18360,"10672":2142,"10833":362000,"10924":145200,"10941":240400,"11029":1020,"11079":201000,"11125":53,"11242":150600,"11375":144200,"11394":10608,"11422":44100,"11445":360600,"11493":510}';
        // $dbQty = json_decode($dbQty, true);

        // $orderNos = UsCustomerOrder::whereHas('detail',function($q){
        //     $q->where('detail_type',2);
        // })->where('new_status',3)->whereBetween('job_date',['2025-01-01','2026-05-30'])->where('country',2)->pluck('ref_order_id');

        // $findOrders = DB::table('dlux_final_orders')->pluck('po');

        // $result = $orderNos->diff($findOrders)->values();
        // dd($result);
        $excelQty = '{"4931":0,"4918":0,"4894":0,"4937":0,"4954":0,"4957":0,"4966":0,"4688":0,"4979":0,"4967":0,"4984":0,"4912":0,"5010":0,"4970":0,"4987":0,"4999":0,"4996":0,"4971":0,"5013":0,"5035":0,"4994":0,"5029":0,"5026":0,"5083":0,"5008":0,"5015":0,"5043":0,"5096":0,"5011":0,"5065":0,"4998":0,"5042":0,"5044":0,"5019":0,"4977":0,"5018":0,"5088":0,"5085":0,"5086":0,"5168":0,"5100":0,"5128":0,"5181":0,"5138":0,"5196":0,"5152":0,"5151":0,"5113":0,"5098":0,"5107":0,"5089":0,"5093":0,"5046":0,"5099":0,"5136":0,"5162":0,"5059":0,"5087":0,"5009":0,"5103":0,"5047":0,"5048":0,"5184":0,"5187":0,"5101":0,"5189":0,"5185":0,"5148":0,"5102":0,"5226":0,"5257":0,"5218":0,"5191":0,"5207":0,"5223":0,"5212":0,"5251":0,"5252":0,"5253":0,"5323":0,"5247":0,"5300":0,"5280":0,"5192":0,"5217":0,"5279":0,"5322":0,"5227":0,"5228":0,"5304":0,"5245":0,"5328":0,"5262":0,"5333":0,"5234":0,"5248":0,"5288":0,"5272":0,"5347":0,"5340":0,"5285":0,"5293":0,"5256":0,"5255":0,"5335":0,"5221":0,"5306":0,"5277":0,"5022":0,"5278":0,"5238":0,"5361":0,"5394":0,"5302":0,"5341":0,"5404":0,"5388":0,"5301":0,"5350":0,"5374":0,"5384":0,"5436":0,"5372":0,"5354":0,"5383":0,"5381":0,"5289":0,"5276":0,"5104":0,"5105":0,"5106":0,"5324":0,"5258":0,"5261":0,"5353":0,"5448":0,"5379":0,"5462":0,"5432":0,"5430":0,"5423":0,"5439":0,"5447":0,"5419":0,"5503":0,"5476":0,"5522":0,"5461":0,"5502":0,"5431":0,"5488":0,"5487":0,"5499":0,"5496":0,"5409":0,"5533":0,"5378":0,"5486":0,"5489":0,"5509":0,"5537":0,"5554":0,"5548":0,"5579":0,"5589":0,"5504":0,"5557":0,"5571":0,"5618":0,"5572":0,"5595":0,"5567":0,"5565":0,"5599":0,"5442":0,"5659":0,"5576":0,"5528":0,"5615":0,"5602":0,"5621":0,"5561":0,"5592":0,"5607":0,"5633":0,"5680":0,"5624":0,"5570":0,"5651":0,"5591":0,"5648":0,"5677":0,"5601":0,"5700":0,"5698":0,"5556":0,"5679":0,"5722":0,"5728":0,"5694":0,"5695":0,"5693":0,"5783":0,"5781":0,"5719":0,"5787":0,"5738":0,"5752":0,"5339":0,"5715":0,"5705":0,"5727":0,"5771":0,"5795":0,"5691":0,"5759":0,"5396":0,"5785":0,"5793":0,"5818":0,"5555":0,"5729":0,"5593":0,"5791":0,"5730":0,"5796":0,"5780":0,"5650":0,"5751":0,"5824":0,"5828":0,"5774":0,"5398":0,"5760":0,"5573":0,"5397":0,"5807":0,"5808":0,"5844":0,"5720":0,"5411":0,"5768":0,"5399":0,"5494":0,"5767":0,"5400":0,"5839":0,"5845":0,"5847":0,"5848":0,"5777":0,"5892":0,"5867":0,"5941":0,"5825":0,"5849":0,"5855":0,"5893":0,"5937":0,"5929":0,"5946":0,"5934":0,"5936":0,"5935":0,"5947":0,"5952":0,"5951":0,"5919":0,"5862":0,"5846":0,"5942":0,"5666":0,"5963":0,"5953":0,"6012":0,"6006":0,"5986":0,"6001":0,"6024":0,"6016":0,"6042":0,"5836":0,"6021":0,"6056":0,"5992":0,"5948":0,"6032":0,"6002":0,"6060":0,"6037":0,"6053":0,"5993":0,"6046":0,"6054":0,"5970":0,"5987":0,"5976":0,"6063":0,"6081":0,"6082":0,"6069":0,"6086":0,"6070":0,"6062":0,"6108":0,"6119":0,"6066":0,"6130":0,"6132":0,"6097":0,"6159":0,"6161":0,"6125":0,"6178":0,"6177":0,"6215":0,"6216":0,"6123":0,"6218":0,"6267":0,"6262":0,"6217":0,"6260":0,"6214":0,"6271":0,"6247":0,"6219":0,"6192":0,"5840":0,"6013":0,"6038":0,"6133":0,"6090":0,"6281":0,"6296":0,"6294":0,"6249":0,"6327":0,"6331":0,"6227":0,"6124":0,"6303":0,"6194":0,"6353":0,"6344":0,"6343":0,"6316":0,"6349":0,"6370":0,"6317":0,"6346":0,"6381":0,"6122":0,"6369":0,"6301":0,"6299":0,"6391":0,"6397":0,"6394":0,"6412":0,"6420":0,"6376":0,"6389":0,"6404":0,"6421":0,"6422":0,"6434":0,"6482":0,"6457":0,"6451":0,"6432":0,"6500":0,"6443":0,"6251":0,"6493":0,"6492":0,"6479":0,"6499":0,"6491":0,"6465":0,"6498":0,"6503":0,"6522":0,"6504":0,"6515":0,"6530":0,"6521":0,"6429":0,"6513":0,"6571":0,"6572":0,"6567":0,"6576":0,"6566":0,"6575":0,"6590":0,"6573":0,"6514":0,"6596":0,"6605":0,"6607":0,"6568":0,"6610":0,"6636":0,"6601":0,"6635":0,"6608":0,"6638":0,"6617":0,"6641":0,"6578":0,"6646":0,"6665":0,"6695":0,"6591":0,"6676":0,"6633":0,"6691":0,"6667":0,"6628":0,"6736":0,"6618":0,"6709":0,"6701":0,"6707":0,"6622":0,"6727":0,"6721":0,"6756":0,"6759":0,"6782":0,"6758":0,"6742":0,"6783":0,"6779":0,"6824":0,"6768":0,"6778":0,"6790":0,"6815":0,"6835":0,"6791":0,"6733":0,"6871":0,"6775":0,"6829":0,"6753":0,"6741":0,"6828":0,"6507":0,"6834":0,"6833":0,"6837":0,"6850":0,"6830":0,"6858":0,"6516":0,"6907":0,"6918":0,"6877":0,"6906":0,"6889":0,"6925":0,"6978":0,"6924":0,"6959":0,"6985":0,"6923":0,"6967":0,"6933":0,"6999":0,"7019":0,"6958":0,"6995":0,"7026":0,"6997":0,"7023":0,"7031":0,"6994":0,"6996":0,"7024":0,"7057":0,"6965":0,"7041":0,"7039":0,"7063":0,"6998":0,"7051":0,"7060":0,"7034":0,"6993":0,"7048":0,"7059":0,"7009":0,"7058":0,"7084":0,"7071":0,"7109":0,"7095":0,"7195":0,"7083":0,"7189":0,"7065":0,"7152":0,"7103":0,"7107":0,"7100":0,"7114":0,"7108":0,"7198":0,"7101":0,"7132":0,"7117":0,"7212":0,"7134":0,"7181":0,"7216":0,"7202":0,"7133":0,"7210":0,"7211":0,"7270":0,"7180":0,"7184":0,"7136":0,"7267":0,"7317":0,"7266":0,"7278":0,"7263":0,"7287":0,"7314":0,"7298":0,"7320":0,"7330":0,"7294":0,"7265":0,"7351":0,"7327":0,"7264":0,"7285":0,"7374":0,"7218":0,"7368":0,"7366":0,"7390":0,"7340":0,"7375":0,"#7375":0,"7069":0,"7182":0,"7369":0,"7381":0,"7388":0,"7411":0,"7370":0,"7410":0,"7392":0,"7361":0,"7412":0,"7360":0,"7429":0,"7391":0,"7543":0,"7389":0,"7382":0,"7399":0,"7428":0,"7400":0,"7470":0,"7495":0,"7434":0,"7494":0,"7454":0,"7448":0,"7472":0,"7518":0,"7475":0,"7463":0,"7525":0,"7537":0,"7539":0,"7497":0,"7362":0,"7530":0,"7532":0,"7498":0,"7587":0,"7482":0,"7585":0,"7572":0,"7531":0,"7584":0,"7636":0,"7593":0,"7583":0,"7602":0,"7609":0,"7621":0,"7590":0,"7641":0,"7597":0,"7546":0,"7635":0,"7595":0,"7594":0,"7462":0,"7599":0,"7528":0,"7527":0,"7677":0,"7526":0,"7693":0,"7639":0,"7643":0,"7692":0,"7679":0,"7723":0,"7519":0,"7415":0,"7755":0,"7656":0,"7469":0,"7763":0,"7762":0,"7750":0,"7751":0,"7690":0,"7705":0,"7725":0,"7727":0,"7743":0,"7745":0,"7746":0,"7748":0,"7780":0,"7781":0,"7788":0,"7790":0,"7796":0,"7809":0,"7810":0,"7811":0,"7812":0,"7813":0,"7818":0,"7819":0,"7820":0,"7823":0,"7824":0,"7825":0,"7826":0,"7827":0,"7851":0,"7852":0,"7854":0,"7856":0,"7871":0,"7872":0,"7878":0,"7894":0,"7896":0,"7900":0,"7911":0,"7932":0,"7951":0,"7956":0,"7961":0,"7962":0,"7964":0,"7965":0,"7967":0,"7973":0,"7982":0,"7986":0,"7988":0,"7990":0,"7992":0,"7995":0,"7996":0,"7998":0,"8001":0,"8002":0,"8017":0,"8021":0,"8022":0,"8023":0,"8037":0,"8043":0,"8073":0,"8074":0,"8076":0,"8077":0,"8079":0,"8087":0,"8090":0,"8091":0,"8097":0,"8100":0,"8106":0,"8124":0,"8144":0,"8151":0,"8152":0,"8181":0,"7876":0,"8068\uff087788-1\uff09":0,"8098":0,"8099":0,"7874":0,"8102":0,"8212":0,"7974":0,"8239":0,"8248":0,"8213":0,"8211":0,"7975":0,"8157":0,"8242":0,"8268":0,"8246":0,"8263":0,"8192":0,"8180":0,"8215":0,"8129":0,"8127":0,"8208":0,"8204":0,"8205":0,"8264":0,"8261":0,"8237":0,"8300":0,"8203":0,"8374":0,"8529":0,"8304":0,"8363":0,"8289":0,"8216":0,"8301":0,"8381":0,"8308":0,"8428":0,"8375":0,"8419":0,"8365":0,"8364":0,"8422":0,"8448":0,"8447":0,"8366":0,"8420":0,"8421":0,"8449":0,"8455":0,"8387":0,"8511":0,"8442":0,"8433":0,"8519":0,"8579":0,"8410":0,"8554":0,"8439":0,"8530":0,"8523":0,"8362":0,"8458":0,"8309":0,"8510":0,"8509":0,"8452":0,"8524":0,"8595":0,"8616":0,"8552":0,"8440":0,"8681":0,"8679":0,"8446":0,"8701":0,"8540":0,"8665":0,"8675":0,"8715":0,"8498":0,"8582":0,"8543":0,"8682":0,"8483":0,"8680":0,"8640":0,"8581":0,"8558":0,"8645":0,"8685":0,"8714":0,"8688":0,"8699":0,"8684":0,"8266":0,"7950":0,"8755":0,"8655":0,"8612":0,"8561":0,"8723":0,"8756":0,"8689":0,"8623":0,"8768":0,"8537":0,"8765":0,"8834":0,"8766":0,"8754":0,"8758":0,"8824":0,"8825":0,"8737":0,"8823":0,"8813":0,"8832":0,"8774":0,"8810":0,"8852":0,"8899":0,"8861":0,"8875":0,"8897":0,"8904":0,"8814":0,"8860":0,"8913":0,"8863":0,"8864":0,"8812":0,"8896":0,"8805":0,"8835":0,"8794":0,"8911":0,"8912":0,"8769":0,"8935":0,"8921":0,"8850":0,"8926":0,"8964":0,"8933":0,"8960":0,"8963":0,"8915":0,"8867":0,"8826":0,"8920":0,"8816":0,"9000":0,"9018":0,"9023":0,"8974":0,"8922":0,"9057":0,"8949":0,"9056":0,"9001":0,"8821":0,"9066":0,"9064":0,"8944":0,"9054":0,"9019":0,"9065":0,"9085":0,"9074":0,"9076":0,"9140":0,"9201":0,"8982":0,"8983":0,"9168":0,"8890":0,"9108":0,"9165":0,"9152":0,"9120":0,"9182":0,"9169":0,"9171":0,"8866":0,"9166":0,"9245":0,"9267":0,"9268":0,"9173":0,"9266":0,"9233":0,"9161":0,"8967":0,"9276":0,"9309":0,"9157":0,"9304":0,"9163":0,"9296":0,"9216":0,"9255":0,"9164":0,"9336":0,"9324":0,"9319":0,"9351":0,"9247":0,"9316":0,"9378":0,"9291":0,"9248":0,"9317":0,"9334":0,"9354":0,"9360":0,"9364":0,"9337":0,"9375":0,"8975":0,"9368":0,"9347":0,"9398":0,"9379":0,"9410":0,"9420":0,"9386":0,"9422":0,"9423":0,"9439":0,"9430":0,"9446":0,"9447":0,"9448":0,"9463":0,"9476":0,"9418":0,"9452":0,"9352":0,"9400":0,"9469":0,"9482":0,"9477":0,"9524":0,"9467":0,"9522":0,"9517":0,"9511":0,"9516":0,"9521":0,"9512":0,"9451":0,"9486":0,"9468":0,"9533":0,"9534":0,"9541":0,"9510":0,"9549":0,"9565":0,"9600":0,"9578":0,"9523":0,"9568":0,"9615":0,"9617":0,"9629":0,"9563":0,"9614":0,"9616":0,"9646":0,"9271":0,"9622":0,"9649":0,"9608":0,"9644":0,"9703":0,"9698":0,"9658":0,"9682":0,"9613":0,"9707":0,"9708":0,"9695":0,"9634":0,"9694":0,"9728":0,"9734":0,"9656":0,"9739":0,"9775":0,"9722":0,"9768":0,"9769":0,"9778":0,"9737":0,"9762":0,"9779":0,"9807":0,"9808":0,"9809":0,"9827":0,"9839":0,"9763":0,"9781":0,"9785":0,"9853":0,"9738":0,"9977":0,"9912":0,"9736":0,"9858":0,"9845":0,"9863":0,"9976":0,"9850":0,"9189":0,"9868":0,"9869":0,"9897":0,"10030":0,"9928":0,"10003":0,"9872":0,"9816":0,"9817":0,"9818":0,"9950":0,"9975":0,"9870":0,"9898":0,"9899":0,"9974":0,"10029":0,"9756":0,"9889":0,"9871":0,"9927":0,"10057":0,"10058":0,"10061":0,"10079":0,"10088":0,"9918":0,"10081":0,"10045":0,"10080":0,"10090":0,"9926":0,"9934":0,"10078":0,"10066":0,"10133":0,"9925":0,"9932":0,"9864":0,"10004":0,"10149":0,"10253":0,"9724":0,"10084":0,"10008":0,"9697":0,"9696":0,"10240":0,"10097":0,"10141":0,"10075":0,"10187":0,"10324":0,"10189":0,"10229":0,"10131":0,"10147":0,"10354":0,"10148":0,"10205":0,"10281":0,"10091":0,"10247":0,"10236":0,"10249":0,"10355":0,"10419":0,"10341":0,"10343":0,"10308":0,"10398":0,"10374":0,"10347":0,"9880":0,"10394":0,"9879":0,"9881":0,"10336":0,"10309":0,"10416":0,"10479":0,"10404":0,"10254":0,"10256":0,"10351":0,"10371":0,"10269":0,"10134":0,"10420":0,"10342":0,"10395":0,"9670":0,"10476":0,"10433":0,"10431":0,"10385":0,"10457":0,"10242":0,"10470":0,"10432":0,"10765":0,"10494":0,"10644":0,"HT4294044":0,"10694":0,"10772":0,"10756":0,"10693":0,"10411":0,"10568":0,"10569":0,"10660":0,"10659":0,"10766":0,"10740":0,"10679":0,"10696":0,"10671":0,"10658":0,"10789":0,"10689":0,"10638":0,"10657":0,"10551":0,"10548":0,"10537":0,"10538":0,"10550":0,"10672":0,"10549":0,"10807":0,"10554":0,"10552":0,"10553":0,"10556":0,"10663":0,"10616":0,"10802":0,"10787":0,"10601":0,"10754":0,"10507":0,"10513":0,"10801":0,"10852":0,"10844":0,"10858":0,"10664":0,"10749":0,"10396":0,"10870":0,"10859":0,"10676":0,"10825":0,"10888":0,"10795":0,"10555":0,"10814":0,"10900":0,"10889":0,"10851":0,"10902":0,"10542":0,"10842":0,"10826":0,"10836":0,"10834":0,"10897":0,"10917":0,"10838":0,"10878":0,"10914":0,"10918":0,"10901":0,"10894":0,"10913":0,"10963":0,"10982":0,"10936":0,"10937":0,"10972":0,"10832":0,"10831":0,"10951":0,"10991":0,"11009":0,"10961":0,"10423":0,"11041":0,"10932":0,"11020":0,"11012":0,"11028":0,"10933":0,"10942":0,"10835":0,"10990":0,"10934":0,"10929":0,"10841":0,"10850":0,"10924":0,"10919":0,"11048":0,"11049":0,"10965":0,"10971":0,"10948":0,"11037":0,"10941":0,"10930":0,"10865":0,"11034":0,"11082":0,"11083":0,"11084":0,"10869":0,"10940":0,"11132":0,"11024":0,"11123":0,"11057":0,"11155":0,"11090":0,"11133":0,"11157":0,"11148":0,"11073":0,"11051":0,"11163":0,"11038":0,"11029":0,"11102":0,"11164":0,"11205":0,"11101":0,"11172":0,"11079":0,"11165":0,"11178":0,"11185":0,"11125":0,"11159":0,"11179":0,"10922":0,"10833":147550,"11232":0,"10904":450,"11191":0,"11203":0,"11212":0,"11226":0,"11214":0,"11267":0,"11285":0,"11188":0,"11060":0,"11062":0,"11168":0,"11258":0,"11272":0,"11312":0,"11217":0,"11334":0,"11242":0,"11325":0,"11395":0,"11351":0,"11350":0,"11353":0,"11358":0,"11393":0,"11404":0,"11290":0,"11405":0,"11394":0,"11298":0,"11287":0,"11299":0,"11286":0,"11460":0,"11436":0,"11438":0,"11296":0,"11339":0,"11547":0,"11495":0,"11437":0,"11514":0,"11445":0,"11519":0,"11273":1800,"11563":0,"11432":0,"11422":0,"11427":0,"11375":0,"11607":0,"11590":0,"11585":0,"11597":0,"11598":0,"11599":0,"11655":0,"11584":0,"11596":0,"11631":0,"11553":0,"11493":0,"11657":0,"11600":0,"11601":0,"11620":0,"10923":0,"11433":0,"11434":0,"11622":91200,"11595":2040,"11681":5100,"11680":5100,"11670":4080,"11683":5100,"11687":60300,"11688":15300,"11499":187600,"11650":30565,"11682":10100,"11690":270600,"11749":7600,"11705":1530,"11741":1020,"11727":17140,"11771":5100,"11608":11100,"11761":10200,"11786":12240,"11818":14100,"11677":3060,"11819":8100,"11726":2860,"11654":5100,"11711":89300,"11728":14990,"11779":12240,"11776":60600,"11840":6120,"11837":4080,"11772":48400,"11833":820,"11834":510,"11224":1020,"11875":4080,"11881":6120,"11908":5100,"11898":10100,"11897":20100,"11635":1020,"11962":5100,"11979":101100,"11883":1020,"11966":5100,"11920":1020,"11965":7600,"11899":3060,"11823":15300,"11706":48740,"11986":1020,"12007":1020,"12005":2040,"11971":5100,"11901":1020,"12038":20400,"12066":6100,"11861":2040,"11995":8100,"12048":2040,"12056":13100,"12074":1020,"11983":10100,"11942":29800,"11993":18100,"11994":16100,"11893":1480,"11892":2190,"12006":1020,"12004":41000,"11725":68100,"12099":255,"12000":60400,"12041":51000,"12102":1020,"12100":1020,"12013":3060,"12088":1910,"12109":1122,"12036":181200,"11945":2060,"12115":2040}';
        $excelQty = json_decode($excelQty, true);
        $records = DB::table('dlux_final_orders')->whereNull('production_qty', null)->get();
        foreach ($records as $record) {
            $po = $record->po;
            $productionQty = $excelQty[$po] ?? 0;
            if ($productionQty > 0) {
                $lastDigit = $productionQty % 10;

                if ($lastDigit === 1 || $lastDigit === 2) {
                    $productionQty = $productionQty - $lastDigit;
                }

                DB::table('dlux_final_orders')->where('po', $po)->update(['production_qty' => $productionQty]);
            }
        }
        dd("ok");
        $filename = @$_REQUEST['filename'];
        $months = [
            "2025_01",
            "2025_02",
            "2025_03",
            "2025_04",
            "2025_05",
            "2025_06",
            "2025_07",
            "2025_08",
            "2025_09",
            "2025_10",
            "2025_11",
            "2025_12",
            "2026_01",
            "2026_02",
            "2026_03",
            "2026_04",
            "2026_05",
        ];



        $ignorePo = ['HT3948743', 'HT4598924', '85291'];
        // $ignorePoFromFinalTableAlso = DB::table('dlux_final_orders')->pluck('po')->toArray();
        // $ignorePo = array_merge($ignorePo, $ignorePoFromFinalTableAlso);
        $orderNo = @$_REQUEST['orderNo'] ?? '';

        $excelQty = [];
        $months_data = [];
        $proceedOrders = [];
        $singleOrderReport = [];
        $singleOrderQty = $singleOrderTotalPrice = 0;
        foreach ($months as $month) {
            $tableName = 'dlux_data_' . $month;
            $data = DB::table($tableName)->whereNotIn('po', $ignorePo)->get()->groupBy('po');

            foreach ($data as $po => $orders) {
                $excelQty[$po] = $orders->sum('qty');

                // dd($orders->sum('qty'),$po);
                // if ($orders->count() == 1) {
                //     $proceedOrders[] = ["po" => $po, "unit_price" => $orders->first()->unit_price];
                // } else {
                //     $groupByPriceAlso = $orders->groupBy('unit_price');
                //     if ($groupByPriceAlso->count() == 1) {
                //         $proceedOrders[] = ["po" => $po, "unit_price" => $orders->first()->unit_price];
                //     } else {
                //         if (@$_REQUEST['dd'] == 1) {
                //             dd("its not one price", $groupByPriceAlso);
                //         }
                //         // dd("its not one price", $groupByPriceAlso);

                //     }
                // }
                // dd("its not one price",$groupByPriceAlso);
            }
            // DB::table($tableName)->whereIn('po', $ignorePoFromFinalTableAlso)->delete();
            // dd($data);
            // foreach ($months as $_sub_month) {
            //     if($_sub_month != $month) {
            //         $sub_table_name = 'dlux_data_'.$_sub_month;
            //         $sub_data = DB::table($sub_table_name)->whereIn('po', $data1)->pluck('po')->unique()->toArray();
            //         if(count($sub_data) > 0) {
            //             $months_data[$month][] = ["orders_found" => implode(",",$sub_data), "month" => $_sub_month];
            //             // dd($_sub_month, $sub_data,$month);
            //         }
            //     }
            // }
            //     $months_data[$month] = $data;
            // dump($month, $data);
            //     // $filePath = public_path($filename);
            //     // $loaded = $this->loadSpreadsheetRowsFromFile($filePath, $sheetIndex);
            //     // $cleanData = $loaded['rows'];
            //     // $sheetTitle = $loaded['sheet_title'];
            //     // $readerType = $loaded['reader_type'];

            if (!empty($orderNo)) {

                $data = DB::table($tableName)->where('po', $orderNo)->get();
                $groupByUnitPrice = $data->groupBy('unit_price')->sortByDesc('unit_price');
                $thisOrderDataThisMonth = [];
                foreach ($groupByUnitPrice as $unitPrice => $orders) {
                    $isAdditional = $orders->first()->qty == 1;
                    if ($isAdditional && $orders->count() > 1) {
                        dd($orders);
                    }
                    $description = $isAdditional ? "Other Fee" : "Item";
                    $qty = $orders->sum('qty');
                    if (!$isAdditional) {
                        $singleOrderQty += $qty;
                    }
                    $totalPrice = $qty * $unitPrice;
                    $singleOrderTotalPrice += $totalPrice;
                    $thisOrderDataThisMonth[] = compact('description', 'unitPrice', 'qty', 'totalPrice');
                }
                if ($thisOrderDataThisMonth) {
                    $singleOrderReport[$month] = $thisOrderDataThisMonth;
                }
            }
        }
        if (!empty($orderNo)) {
            $singleOrderReport["total_qty"] = $singleOrderQty;
            $singleOrderReport["total_price"] = $singleOrderTotalPrice;
            dd($singleOrderReport);
        }
        dd(json_encode($excelQty));


        $notFoundPo = [];
        $notEqualPo = [];
        $notEqualDiff = [];
        foreach ($dbQty as $po => $qty) {
            if (!isset($excelQty[$po])) {
                $notFoundPo[] = $po;
            } else {
                if ($excelQty[$po] != $qty) {
                    $notEqualPo[] = $po;
                    $notEqualDiff[$po] = $excelQty[$po] - $qty;
                }
            }
        }
        // dd(json_encode($excelQty));
        // 1. Fetch orders (consider adding eager loading if packingLists is a relationship)
        $orders = UsCustomerOrder::with('customer:id,company_name')
            ->whereIn('ref_order_id', array_keys($notEqualDiff))
            ->get();

        // $finalData = [];

        // foreach ($orders as $order) {
        //     $search = "%" . $order->id . "%";
        //     $packingLists = UsOrderPackingList::where('order_id', 'like', $search)
        //         ->with('packingDetail.skus.sku.order_form')
        //         ->get();

        //     $formattedPackingBlocks = [];
        //     $rowOverallTotalQty = 0; // Track cumulative total across ALL packing lists for this order row

        //     foreach ($packingLists as $packingList) {
        //         $packingRef = $packingList->ref_no;
        //         $thisPackingListOrders = [];

        //         foreach ($packingList->packingDetail as $packingDetail) {
        //             foreach ($packingDetail->skus as $sku) {
        //                 $qty = $sku->qty * $sku->no_of_ctn;
        //                 $refOrderId = $sku->sku->order_form->ref_order_id ?? 'N/A';

        //                 $thisPackingListOrders[$refOrderId] = ($thisPackingListOrders[$refOrderId] ?? 0) + $qty;
        //                 $rowOverallTotalQty += $qty; // Add to row grand total
        //             }
        //         }

        //         // Build a structured Markdown table for each Packing List
        //         $tableLines = [];
        //         $tableLines[] = "PL Ref: {$packingRef}";
        //         $tableLines[] = "+----------------------+----------+";
        //         $tableLines[] = sprintf("| %-20s | %-8s |", "REF ORDER ID", "QTY");
        //         $tableLines[] = "+----------------------+----------+";

        //         $plSubtotal = 0;
        //         foreach ($thisPackingListOrders as $refId => $qty) {
        //             $tableLines[] = sprintf("| %-20s | %-8d |", substr($refId, 0, 20), $qty);
        //             $plSubtotal += $qty;
        //         }

        //         $tableLines[] = "+----------------------+----------+";
        //         $tableLines[] = sprintf("| %-20s | %-8d |", "PL SUBTOTAL", $plSubtotal);
        //         $tableLines[] = "+----------------------+----------+";

        //         $formattedPackingBlocks[] = implode("\n", $tableLines);
        //     }

        //     // Combine all packing list tables, then attach the ROW OVERALL TOTAL at the bottom
        //     $packingListsString = implode("\n\n", $formattedPackingBlocks);

        //     if (!empty($packingListsString)) {
        //         $packingListsString .= "\n\n====================================";
        //         $packingListsString .= "\n>>> OVERALL ROW TOTAL QTY: " . $rowOverallTotalQty;
        //         $packingListsString .= "\n====================================";
        //     } else {
        //         $packingListsString = "No Packing Lists Found";
        //     }

        //     // Safe dimension parsing
        //     $dimensionArray = json_decode($order->dimension, true);
        //     $size = is_array($dimensionArray) ? implode(" x ", $dimensionArray) : $order->dimension;

        //     $finalData[] = [
        //         'po'                => $order->ref_order_id,
        //         'production_qty'    => $dbQty[$order->ref_order_id] ?? 0,
        //         'china_printed_qty' => $excelQty[$order->ref_order_id] ?? 0,
        //         'diff'              => $notEqualDiff[$order->ref_order_id] ?? 0,
        //         'size'              => $size,
        //         'customer'          => $order->customer->company_name ?? 'N/A',
        //         'packing_lists'     => $packingListsString,
        //     ];
        // }
        // // dd($finalData);

        // // 2. Stream CSV Download
        // $headers = [
        //     'Content-Type'        => 'text/csv; charset=UTF-8',
        //     'Content-Disposition' => 'attachment; filename="final_data.csv"',
        // ];

        // return response()->stream(function () use ($finalData) {
        //     $file = fopen('php://output', 'w');

        //     // Add UTF-8 BOM so Excel correctly parses linebreaks and special characters
        //     fputs($file, "\xEF\xBB\xBF");

        //     // CSV Headers
        //     fputcsv($file, ['PO', 'Production Qty', 'China Printed Qty', 'Diff', 'Size', 'Customer', 'Packing Lists Summary']);

        //     foreach ($finalData as $row) {
        //         fputcsv($file, $row);
        //     }

        //     fclose($file);
        // }, 200, $headers);


        // dd($excelQty);
        if (count($proceedOrders) > 0 && !empty(@$_REQUEST['proceed_orders'])) {
            // DB::table('dlux_final_orders')->insert($proceedOrders);
            dd("ok", $proceedOrders, $months_data);
        }


        // $groupByuColumn = @$_REQUEST['groupByuColumn'] ?? 'col_1';



        // $table_name = 'dlux_data_'.pathinfo($filename, PATHINFO_FILENAME);
        // $data = DB::table($table_name)->get()->groupBy($groupByuColumn);
        // dd($data);




        $remove_rows = (int) (@$_REQUEST['remove_rows'] ?? 0);
        $sheetIndex = isset($_REQUEST['sheet']) ? (int) $_REQUEST['sheet'] : null;

        if (empty($filename)) {
            return response()->json([
                'success' => false,
                'message' => 'filename is required.',
            ], 422);
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedExtensions = [
            'xlsx',
            'xlsm',
            'xltx',
            'xltm',
            'xls',
            'xlt',
            'csv',
            'txt',
            'tsv',
            'ods',
            'ots',
            'xml',
            'slk',
            'gnumeric',
            'htm',
            'html',
        ];

        if (!in_array($extension, $allowedExtensions, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Unsupported file type. Allowed: ' . implode(', ', $allowedExtensions),
            ], 422);
        }

        $fileName = 'dlux/' . $filename;
        $filePath = public_path($fileName);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => "Could not find the Excel file at: {$filePath}"
            ], 404);
        }

        // try {
        $loaded = $this->loadSpreadsheetRowsFromFile($filePath, $sheetIndex);
        $cleanData = $loaded['rows'];
        $sheetTitle = $loaded['sheet_title'];
        $readerType = $loaded['reader_type'];

        if ($remove_rows > 0) {
            $cleanData = array_slice($cleanData, $remove_rows);
        }

        if (empty($cleanData)) {
            return response()->json([
                'success' => false,
                'message' => 'No data found in the file after filtering.',
            ], 422);
        }

        if (@$_REQUEST['dd'] == 1) {
            dd([
                'reader_type' => $readerType,
                'extension' => $extension,
                'sheet' => $sheetTitle,
                'rows' => count($cleanData),
                'preview' => array_slice($cleanData, 0, 20),
                'data' => $cleanData,
            ]);
        }

        // First row = column headers; remaining rows = data
        $headerRow = array_values(array_shift($cleanData));
        $tableName = 'dlux_data_' . preg_replace('/[^a-zA-Z0-9_]/', '_', pathinfo($filename, PATHINFO_FILENAME));
        $tableName = strtolower(substr($tableName, 0, 64));
        $columns = [];
        foreach ($headerRow as $index => $header) {
            $col = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower(trim((string) $header)));
            $col = preg_replace('/_+/', '_', trim($col, '_'));
            if ($col === '' || is_numeric($col)) {
                $col = 'col_' . ($index + 1);
            }
            if (in_array($col, $columns, true) || $col === 'id') {
                $col .= '_' . ($index + 1);
            }
            $columns[] = $col;
        }

        // Fresh import each run so old/mismatched data is not mixed
        DB::statement("DROP TABLE IF EXISTS `{$tableName}`");

        $columnDefs = array_map(fn($col) => "`{$col}` TEXT NULL", $columns);
        $createSql = "CREATE TABLE `{$tableName}` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                " . implode(",\n                ", $columnDefs) . "
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        DB::statement($createSql);

        $inserted = 0;
        $chunkSize = 500;
        $rowsToInsert = [];
        $colCount = count($columns);

        foreach ($cleanData as $row) {
            $row = array_values($row);
            $record = [];
            for ($i = 0; $i < $colCount; $i++) {
                $value = $row[$i] ?? null;
                if (is_string($value)) {
                    $value = mb_substr($value, 0, 65535);
                }
                $record[$columns[$i]] = $value;
            }
            $rowsToInsert[] = $record;

            if (count($rowsToInsert) >= $chunkSize) {
                DB::table($tableName)->insert($rowsToInsert);
                $inserted += count($rowsToInsert);
                $rowsToInsert = [];
            }
        }

        if (!empty($rowsToInsert)) {
            DB::table($tableName)->insert($rowsToInsert);
            $inserted += count($rowsToInsert);
        }

        return response()->json([
            'success' => true,
            'file_name' => basename($filePath),
            'file_extension' => $extension,
            'reader_type' => $readerType,
            'sheet_name' => $sheetTitle,
            'table_name' => $tableName,
            'columns' => $columns,
            'total_rows' => $inserted,
        ], 200);
        // } catch (\Exception $e) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Failed to parse the local Excel/CSV file.',
        //         'error' => $e->getMessage()
        //     ], 500);
        // }
    }

    public function importExcelAsNewTable()
    {
        $filename = @$_REQUEST['filename'];

        $remove_rows = (int) (@$_REQUEST['remove_rows'] ?? 0);
        $sheetIndex = isset($_REQUEST['sheet']) ? (int) $_REQUEST['sheet'] : null;

        if (empty($filename)) {
            return response()->json([
                'success' => false,
                'message' => 'filename is required.',
            ], 422);
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedExtensions = [
            'xlsx',
            'xlsm',
            'xltx',
            'xltm',
            'xls',
            'xlt',
            'csv',
            'txt',
            'tsv',
            'ods',
            'ots',
            'xml',
            'slk',
            'gnumeric',
            'htm',
            'html',
        ];

        if (!in_array($extension, $allowedExtensions, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Unsupported file type. Allowed: ' . implode(', ', $allowedExtensions),
            ], 422);
        }

        $fileName = 'dlux/' . $filename;
        $filePath = public_path($fileName);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => "Could not find the Excel file at: {$filePath}"
            ], 404);
        }

        try {
            $loaded = $this->loadSpreadsheetRowsFromFile($filePath, $sheetIndex);
            $cleanData = $loaded['rows'];
            $sheetTitle = $loaded['sheet_title'];
            $readerType = $loaded['reader_type'];

            if ($remove_rows > 0) {
                $cleanData = array_slice($cleanData, $remove_rows);
            }

            if (empty($cleanData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No data found in the file after filtering.',
                ], 422);
            }

            if (@$_REQUEST['dd'] == 1) {
                dd([
                    'reader_type' => $readerType,
                    'extension' => $extension,
                    'sheet' => $sheetTitle,
                    'rows' => count($cleanData),
                    'preview' => array_slice($cleanData, 0, 20),
                    'data' => $cleanData,
                ]);
            }

            // First row = column headers; remaining rows = data
            $headerRow = array_values(array_shift($cleanData));
            $tableName = 'dlux_data_' . preg_replace('/[^a-zA-Z0-9_]/', '_', pathinfo($filename, PATHINFO_FILENAME));
            $tableName = strtolower(substr($tableName, 0, 64));
            $columns = [];
            foreach ($headerRow as $index => $header) {
                $col = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower(trim((string) $header)));
                $col = preg_replace('/_+/', '_', trim($col, '_'));
                if ($col === '' || is_numeric($col)) {
                    $col = 'col_' . ($index + 1);
                }
                if (in_array($col, $columns, true) || $col === 'id') {
                    $col .= '_' . ($index + 1);
                }
                $columns[] = $col;
            }

            // Fresh import each run so old/mismatched data is not mixed
            DB::statement("DROP TABLE IF EXISTS `{$tableName}`");

            $columnDefs = array_map(fn($col) => "`{$col}` TEXT NULL", $columns);
            $createSql = "CREATE TABLE `{$tableName}` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                " . implode(",\n                ", $columnDefs) . "
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            DB::statement($createSql);

            $inserted = 0;
            $chunkSize = 500;
            $rowsToInsert = [];
            $colCount = count($columns);

            foreach ($cleanData as $row) {
                $row = array_values($row);
                $record = [];
                for ($i = 0; $i < $colCount; $i++) {
                    $value = $row[$i] ?? null;
                    if (is_string($value)) {
                        $value = mb_substr($value, 0, 65535);
                    }
                    $record[$columns[$i]] = $value;
                }
                $rowsToInsert[] = $record;

                if (count($rowsToInsert) >= $chunkSize) {
                    DB::table($tableName)->insert($rowsToInsert);
                    $inserted += count($rowsToInsert);
                    $rowsToInsert = [];
                }
            }

            if (!empty($rowsToInsert)) {
                DB::table($tableName)->insert($rowsToInsert);
                $inserted += count($rowsToInsert);
            }

            return response()->json([
                'success' => true,
                'file_name' => basename($filePath),
                'file_extension' => $extension,
                'reader_type' => $readerType,
                'sheet_name' => $sheetTitle,
                'table_name' => $tableName,
                'columns' => $columns,
                'total_rows' => $inserted,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to parse the local Excel/CSV file.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Load rows from xls/xlsx/csv/ods/xml and other spreadsheet formats.
     * Uses displayed/formatted cell values so data matches what Excel shows.
     */
    private function loadSpreadsheetRowsFromFile(string $filePath, ?int $sheetIndex = null): array
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $extensionMap = [
            'xlsx' => 'Xlsx',
            'xlsm' => 'Xlsx',
            'xltx' => 'Xlsx',
            'xltm' => 'Xlsx',
            'xls' => 'Xls',
            'xlt' => 'Xls',
            'ods' => 'Ods',
            'ots' => 'Ods',
            'slk' => 'Slk',
            'xml' => 'Xml',
            'gnumeric' => 'Gnumeric',
            'htm' => 'Html',
            'html' => 'Html',
            'csv' => 'Csv',
            'txt' => 'Csv',
            'tsv' => 'Csv',
        ];

        $readersToTry = [];

        try {
            $readersToTry[] = \PhpOffice\PhpSpreadsheet\IOFactory::identify($filePath);
        } catch (\Throwable $e) {
            // ignore identify failure; try extension / fallbacks
        }

        if (isset($extensionMap[$extension])) {
            $readersToTry[] = $extensionMap[$extension];
        }

        // Broad fallbacks in case extension is wrong (e.g. .xls that is actually csv)
        $readersToTry = array_values(array_unique(array_merge($readersToTry, [
            'Xlsx',
            'Xls',
            'Csv',
            'Ods',
            'Xml',
            'Html',
            'Slk',
        ])));

        $lastError = null;
        $spreadsheet = null;
        $readerType = null;

        foreach ($readersToTry as $type) {
            try {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($type);

                if (method_exists($reader, 'canRead') && !$reader->canRead($filePath)) {
                    continue;
                }

                if (method_exists($reader, 'setReadDataOnly')) {
                    $reader->setReadDataOnly(false);
                }
                if (method_exists($reader, 'setReadEmptyCells')) {
                    $reader->setReadEmptyCells(true);
                }

                if (strcasecmp($type, 'Csv') === 0) {
                    $this->configureCsvReader($reader, $filePath, $extension);
                }

                $spreadsheet = $reader->load($filePath);
                $readerType = $type;
                break;
            } catch (\Throwable $e) {
                $lastError = $e;
            }
        }

        // Native CSV fallback if PhpSpreadsheet CSV/Excel readers all fail
        if (!$spreadsheet && in_array($extension, ['csv', 'txt', 'tsv'], true)) {
            return [
                'sheet_title' => 'CSV',
                'reader_type' => 'NativeCsv',
                'rows' => $this->loadRowsFromNativeCsv($filePath, $extension),
            ];
        }

        if (!$spreadsheet) {
            throw new \RuntimeException(
                'Unable to read spreadsheet file as xls/xlsx/csv/ods/xml. '
                    . ($lastError ? $lastError->getMessage() : 'Unknown reader error.')
            );
        }

        if ($sheetIndex !== null && $sheetIndex >= 0 && $sheetIndex < $spreadsheet->getSheetCount()) {
            $sheet = $spreadsheet->getSheet($sheetIndex);
        } else {
            $sheet = $spreadsheet->getActiveSheet();
        }

        $sheetTitle = $sheet->getTitle();
        $highestRow = (int) $sheet->getHighestDataRow();
        $highestColumn = $sheet->getHighestDataColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        $cleanData = [];
        for ($rowNum = 1; $rowNum <= $highestRow; $rowNum++) {
            $rowData = [];
            $hasValue = false;

            for ($colNum = 1; $colNum <= $highestColumnIndex; $colNum++) {
                $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNum) . $rowNum;
                $cell = $sheet->getCell($cellCoordinate);
                $value = $cell->getFormattedValue();

                if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
                    $value = $value->getPlainText();
                }

                if (is_string($value)) {
                    $value = trim($value);
                }

                if ($value === '' || $value === null) {
                    $rowData[] = null;
                } else {
                    $rowData[] = is_scalar($value) ? (string) $value : $value;
                    $hasValue = true;
                }
            }

            if ($hasValue) {
                $cleanData[] = $rowData;
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet);

        return [
            'sheet_title' => $sheetTitle,
            'reader_type' => $readerType,
            'rows' => $cleanData,
        ];
    }

    private function configureCsvReader($reader, string $filePath, string $extension = 'csv'): void
    {
        if (method_exists($reader, 'setInputEncoding')) {
            $reader->setInputEncoding('UTF-8');
        }

        $delimiter = "\t";
        if ($extension !== 'tsv') {
            $delimiter = $this->detectCsvDelimiter($filePath);
        }

        if (method_exists($reader, 'setDelimiter')) {
            $reader->setDelimiter($delimiter);
        }
        if (method_exists($reader, 'setEnclosure')) {
            $reader->setEnclosure('"');
        }
    }

    private function detectCsvDelimiter(string $filePath): string
    {
        $sample = @file_get_contents($filePath, false, null, 0, 8192);
        if ($sample === false || $sample === '') {
            return ',';
        }

        // Strip UTF-8 BOM
        if (strncmp($sample, "\xEF\xBB\xBF", 3) === 0) {
            $sample = substr($sample, 3);
        }

        $delimiters = [',' => 0, ';' => 0, "\t" => 0, '|' => 0];
        $lines = preg_split("/\r\n|\n|\r/", $sample, 6);
        $probe = implode("\n", array_slice(array_filter($lines, fn($l) => trim($l) !== ''), 0, 5));

        foreach ($delimiters as $delimiter => $count) {
            $delimiters[$delimiter] = substr_count($probe, $delimiter);
        }

        arsort($delimiters);
        $best = array_key_first($delimiters);

        return ($delimiters[$best] ?? 0) > 0 ? $best : ',';
    }

    private function loadRowsFromNativeCsv(string $filePath, string $extension = 'csv'): array
    {
        $delimiter = $extension === 'tsv' ? "\t" : $this->detectCsvDelimiter($filePath);
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open CSV file.');
        }

        // Skip UTF-8 BOM
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $row = [];
            $hasValue = false;
            foreach ($data as $value) {
                $value = is_string($value) ? trim($value) : $value;
                if ($value === '' || $value === null) {
                    $row[] = null;
                } else {
                    $row[] = (string) $value;
                    $hasValue = true;
                }
            }
            if ($hasValue) {
                $rows[] = $row;
            }
        }

        fclose($handle);

        return $rows;
    }

    public function exportCsvCarrogation()
    {
        $detail = UsCustomerOrderLatestDetails::with([
            "usOrderdelImg:id,img_name",
            "material:id,product_name",
            "finishings_only:id,name",
            "main:id,ref_order_id,job_date,customer_id",
            "main.customer:id,company_name"
        ])
            ->whereHas("main", function ($q) {
                $q->whereIn("status_order", [4, 5])->where("customer_id", "!=", 1283);
            })
            ->whereIn("board_id", [61, 172, 232, 273, 274, 275])
            ->orderBy("id", "desc")
            ->get();

        $headers = [
            'Content-Type'              => 'text/csv',
            'Content-Disposition'       => 'attachment; filename="orders_' . now()->format('Y-m-d_H-i-s') . '.csv"',
            'Pragma'                    => 'no-cache',
            'Cache-Control'             => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'                   => '0',
        ];

        $callback = function () use ($detail) {
            $handle = fopen('php://output', 'w');

            // CSV Header Row
            fputcsv($handle, [
                'Order Ref',
                'Customer',
                'Product',
                'Dimensions',
                'No of SKU',
                'Material',
                'Finishings',
                'Qty 1',
                'Qty 2',
                'Qty 3',
            ]);

            // CSV Data Rows
            foreach ($detail as $d) {
                fputcsv($handle, [
                    @$d->main->order_ref ?? "",
                    @$d->main->customer->company_name ?? "",
                    @$d->usOrderdelImg->img_name ?? "",
                    @implode(" x ", json_decode($d->dimension)) ?? "",
                    $d->no_of_qty ?? "",
                    $d->material->product_name ?? "",
                    $d->finishings_only->pluck("name")->implode(", "),
                    array_sum(json_decode($d->sku_qty1) ?: []),
                    array_sum(json_decode($d->sku_qty2) ?: []),
                    array_sum(json_decode($d->sku_qty3) ?: []),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }


    function ui_config_sample()
    {
        $shipment_services = UpsShipmentService::where("status", "active")->select("service as name", "time as default_time")->get()->toArray();
        $time = array_column($shipment_services, "default_time");
        $additional_time = TurnaroundTime::pluck("text")->toArray();
        $turnaround_options = array_values(array_unique(array_merge($time, $additional_time)));
        //sort by asc
        sort($turnaround_options);
        $categories = FileType::with([
            "product:id,img_name,type,status,dimension_name",
            "materials:id,product_name,type,active",
            "options:id,name,file_type,status_active,finishing_attribute,display_name",
            "options.attribute:id,name,class_name",
        ])->where("id", "<=", 4)->select("id", "name")->get()
            ->map(function ($fileType) {
                $category = $fileType->name;
                $finishes = $fileType->options->where("status_active", 1)
                    ->groupBy(fn($f) => in_array(
                        $f->attribute->class_name,
                        ['extra_finishes', 'glass']
                    ) ? 'extra_finishes' : 'finishes')
                    ->map(
                        fn($group) => $group
                            ->map(fn($f) => $f->display_name1 ?? $f->name)
                    )->toArray();

                $products = $fileType->product->where("status", 1)->map(function ($product) {
                    return ["product_name" => $product->img_name, "dimensions" => json_decode($product->dimension_name)];
                });
                $materials = $fileType->materials->where("active", 1)->map(function ($material) {
                    return $material->product_name;
                });
                $__cat_data = array_merge(compact("category", "products", "materials"), $finishes);
                if ($fileType->id == 1) {
                    $__cat_data["micrones"] = thicknessMicrons();
                }
                return $__cat_data;
            });
        return json_encode(compact("shipment_services", "turnaround_options", "categories"));
    }
    function approvedInvoicesJson()
    {
        $approvedInvoiceDetails = InvoiceDetail::with(["approvedQuoteVersion:id,query_detail_id"])->whereHas("invoice_main", function ($q) {
            $q->where("status", 2)->whereBetween("created_at", [
                "2025-01-01 00:00:00",
                "2026-12-31 23:59:59"
            ]);
        })
            ->whereHas("approvedQuoteVersion")
            ->whereNotNull("order_no")
            ->whereNotNull("selectedtier")
            ->select('id', 'unit_quantity', 'order_no', 'invoice_id', 'query_detail_id', 'selectedtier')
            ->orderBy("id", "desc")->get();
        $approvedIds = [];
        foreach ($approvedInvoiceDetails as $detail) {
            $version = $detail->approvedQuoteVersion;
            $selectedTier = $detail->selectedtier;
            $approvedIds[] = "ID" . $version->id . "R" . $selectedTier;
        }
        return json_encode($approvedIds);
    }

    public function makePricingDataForOrders()
    {
        $ignoreFinishes = notPriceDependentFinishesForMylar();
        $finishNames = FinishingOption::where("file_type", 1)->whereNotIn("id", $ignoreFinishes)->pluck("name", "id")->toArray();
        $orders = DB::table("dlux_final_orders as dfo")
            ->join("us_customer_order as uco", "dfo.po", "=", "uco.ref_order_id")
            ->join("invoice_details as id", "uco.invoice_detail_id", "=", "id.id")
            ->select(
                'uco.customer_id',
                'id.json',
                'dfo.production_qty',
                'dfo.usd_unit_price as unit_price',
                'dfo.po',
                'dfo.year',
                'dfo.month',
            )
            ->where('dfo.additional', 0)
            ->whereIn('dfo.year', [2025, 2026])
            ->where('dfo.usd_unit_price', '!=', 0)
            ->orderBy('dfo.po', 'asc')
            ->get();

        $rows = [];
        foreach ($orders as $order) {
            if ($order->year == 2026 && $order->month == 6) {
                // continue;
            }
            $json = json_decode($order->json);
            if (empty($json)) {
                continue;
            }

            $all_finishing = $json->all_finishing ?? [];
            $finishes = implode(", ", array_values(array_filter(array_map(function ($finis) use ($finishNames) {
                return $finishNames[$finis->finishing_id] ?? null;
            }, $all_finishing))));

            if (empty($finishes)) {
                $first = $json->first && $json->first != 'null' ? json_decode($json->first) : [];
                $glass = $json->glass && $json->glass != 'null' ? json_decode($json->glass) : [];
                $bossing = $json->bossing && $json->bossing != 'null' ? json_decode($json->bossing) : [];
                $cut = $json->cut && $json->cut != 'null' ? json_decode($json->cut) : [];
                $pasting = $json->pasting && $json->pasting != 'null' ? json_decode($json->pasting) : [];
                $zipper = $json->zipper && $json->zipper != 'null' ? [$json->zipper] : [];
                $extra_finishes = $json->extra_finishes && $json->extra_finishes != 'null' ? json_decode($json->extra_finishes) : [];
                $finishes = implode(", ", array_filter(array_merge($first, $glass, $bossing, $cut, $pasting, $zipper, $extra_finishes), function ($finish) use ($finishNames) {
                    return $finish != null && $finish != '' && $finish != 'null' && !in_array($finish, array_values($finishNames));
                }));
                if (empty($finishes)) {
                    continue;
                }
            }

            $material = @$json->material->product_name;
            if (empty($material)) {
                continue;
            }

            $area = $json->area ?? null;
            $micron = $json->thickness_micro ?? null;
            $product = @$json->us_orderdel_img;
            if (empty($product) || in_array($product->id, rollProductIds()) || $product->type != 1) {
                continue;
            }

            $dimension = json_decode($json->dimension ?? '[]', true) ?? [];
            $dimensionName = json_decode($product->dimension_name ?? '[]', true) ?? [];

            $findIndex = function (array $names, array $keywords) {
                foreach ($names as $index => $name) {
                    if (in_array(strtolower(trim($name)), $keywords, true)) {
                        return $index;
                    }
                }
                return false;
            };

            $wIndex = $findIndex($dimensionName, ['w', 'width']);
            $hIndex = $findIndex($dimensionName, ['h', 'height']);
            $gIndex = $findIndex($dimensionName, ['g', 'gusset', 'guzzet']);

            $width  = ($wIndex !== false && isset($dimension[$wIndex])) ? $dimension[$wIndex] : null;
            $height = ($hIndex !== false && isset($dimension[$hIndex])) ? $dimension[$hIndex] : null;
            $gusset = ($gIndex !== false && isset($dimension[$gIndex])) ? $dimension[$gIndex] : null;

            $quantity = (int) $order->production_qty;
            $noOfSku = $json->no_of_qty ?? null;


            $rows[] = [
                'customer_id' => $order->customer_id,
                'order_no' => $order->po,
                'product' => $product->img_name ?? '',
                'material' => $material,
                'width' => $width,
                'height' => $height,
                'gusset' => $gusset,
                'area' => $area,
                'micron' => $micron,
                'quantity' => $quantity,
                'skus' => $noOfSku,
                'unit_price' => $order->unit_price,
                'finishes' => $finishes,
            ];
        }

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="pricing_data_orders_' . now()->format('Y-m-d_H-i-s') . '.csv"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'order_no',
                'product',
                'material',
                'width',
                'height',
                'gusset',
                'area',
                'micron',
                'Quantity',
                'skus',
                'unit_price',
                'finishes',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['order_no'],
                    $row['product'],
                    $row['material'],
                    $row['width'],
                    $row['height'],
                    $row['gusset'],
                    $row['area'],
                    $row['micron'],
                    $row['quantity'],
                    $row['skus'],
                    $row['unit_price'],
                    $row['finishes'],
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }



    function getSingleOrderPayload($order, $finishNames)
    {

        $json = json_decode(@$order->inv_detail->json);
        if (empty($json)) {
            return 1;
        }

        $all_finishing = $json->all_finishing ?? [];
        $finishes = implode(", ", array_values(array_filter(array_map(function ($finis) use ($finishNames) {
            return $finishNames[$finis->finishing_id] ?? null;
        }, $all_finishing))));

        $material = @$json->material->product_name;
        if (empty($material)) {
            return 2;
        }

        $micron = $json->thickness_micro ?? null;
        $product = @$json->us_orderdel_img;
        if (empty($product)) {
            return 3;
        }

        $dimension = json_decode($json->dimension ?? '[]', true) ?? [];
        $dimensionName = json_decode($product->dimension_name ?? '[]', true) ?? [];

        $findIndex = function (array $names, array $keywords) {
            foreach ($names as $index => $name) {
                if (in_array(strtolower(trim($name)), $keywords, true)) {
                    return $index;
                }
            }
            return false;
        };

        $wIndex = $findIndex($dimensionName, ['w', 'width']);
        $hIndex = $findIndex($dimensionName, ['h', 'height']);
        $gIndex = $findIndex($dimensionName, ['g', 'gusset', 'guzzet']);

        $width  = ($wIndex !== false && isset($dimension[$wIndex])) ? $dimension[$wIndex] : null;
        $height = ($hIndex !== false && isset($dimension[$hIndex])) ? $dimension[$hIndex] : null;
        $gusset = ($gIndex !== false && isset($dimension[$gIndex])) ? $dimension[$gIndex] : null;

        $quantity = (int) $order->qty;
        $noOfSku = $json->no_of_qty ?? null;

        return [
            'finishes' => $finishes,
            'gusset' => $gusset,
            'height' => $height,
            'material' => $material,
            'micron' => $micron,
            'product' => $product->img_name ?? '',
            'skus' => $noOfSku,
            'width' => $width,
            'quantity' => $quantity,
        ];
    }
    function calculateUsdPriceFromRmb($table)
    {
        // $conversionRate = 6.6;
        // $data = DB::table('dlux_data_2026_06')->where('verified',1)->get();
        // $updated = 0;
        // $skipped = 0;

        // foreach ($data as $order) {

        //     $totalRmb = (float) ($order->total ?? 0);
        //     $orderQty = (float) ($order->qty ?? 0);

        //     if ($totalRmb <= 0 || $orderQty <= 0) {
        //         $skipped++;
        //         continue;
        //     }

        //     $usdTotal = round($totalRmb / $conversionRate, 4);
        //     $usdUnitPrice = round($usdTotal / $orderQty, 6);

        //     DB::table('dlux_data_2026_06')
        //         ->where('id', $order->id)
        //         ->update([
        //             'usd_total_price' => $usdTotal,
        //             'usd_unit_price' => $usdUnitPrice,
        //         ]);

        //     $updated++;
        // }
        // $dataToUpdate = [];
        $data = DB::table('dlux_data_2026_06')->join('us_customer_order', 'us_customer_order.ref_order_id', '=', 'dlux_data_2026_06.po')->select('dlux_data_2026_06.*', 'us_customer_order.customer_qty')->where('verified', 1)->get();
        foreach ($data as $order) {
            $totalUsd = $order->erp_total_price;
            $qty = array_sum(json_decode($order->customer_qty, true));
            $newPriceFound = $this->getRoundUnitPrice($totalUsd, $qty);
            if ($newPriceFound) {
                // dd($order->po,$newPriceFound);
                DB::table('dlux_data_2026_06')
                    ->where('id', $order->id)
                    ->update([
                        'erp_unit_price' => $newPriceFound,
                    ]);
            }

            // dd($unit_price);

        }
    }

    function getRoundUnitPrice($totalPrice, $qty)
    {
        $newPriceFound = false;
        $unit_price = $totalPrice / $qty;

        foreach (range(1, 5) as $points) {
            $modifiedUnitPrice = bcdiv($unit_price, 1, $points);

            $outputTotal = $modifiedUnitPrice * $qty;
            $remaing = $totalPrice - $outputTotal;
            if ($remaing > -1 && $remaing < 1) {
                $newPriceFound = $modifiedUnitPrice;
                break;
            }

            $roundedUnitPrice = round($modifiedUnitPrice, $points);
            $outputTotal = $roundedUnitPrice * $qty;
            $remaing = $totalPrice - $outputTotal;
            if ($remaing > -1 && $remaing < 1) {
                $newPriceFound = $roundedUnitPrice;
                break;
            }
        }

        return $newPriceFound;
    }

    public function calculateAiPrice($table)
    {
        $tablename = 'dlux_data_' . $table;


        $ignoreFinishes = notPriceDependentFinishesForMylar();
        $finishNames = FinishingOption::where("file_type", 1)->whereNotIn("id", $ignoreFinishes)->pluck("name", "id")->toArray();


        $orderPosDone = DB::table($tablename)->whereNotNull('ai_unit_price')->pluck('po');
        $orderPos = DB::table($tablename)->where('verified', 1)->whereNotIn('po', $orderPosDone)->orderBy('id', 'asc')->pluck('po');


        $orders = UsCustomerOrder::with('inv_detail')
            ->join($tablename, $tablename . '.po', '=', 'us_customer_order.ref_order_id')
            ->whereIn('ref_order_id', $orderPos)->get();
        foreach ($orders as $order) {

            $payload = $this->getSingleOrderPayload($order, $finishNames);
            $predictUrl = config('ai_pricing.predict_pouch_price_url');

            if (empty($predictUrl)) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI_PREDICT_POUCH_PRICE_URL is not configured.',
                    'payload' => $payload,
                ], 503);
            }

            $secretKey = config('ai_pricing.secret_key', env('AI_PRICING_SECRET_KEY'));

            $response = Http::timeout(config('ai_pricing.timeout'))
                ->acceptJson()
                ->withHeaders([
                    'X-ERP-Secret-Key' => $secretKey,
                ])
                ->post($predictUrl, $payload);


            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI pouch price service returned HTTP ' . $response->status(),
                    'payload' => $payload,
                ], 502);
            }

            $data = $response->json();
            if (!is_array($data) || !isset($data['tiers']) || !is_array($data['tiers']) || empty($data['tiers'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from AI pouch price service (missing tiers).',
                    'payload' => $payload,
                    'raw' => $data,
                ], 502);
            }
            $data = $data['tiers'][0];
            $update = [
                "ai_unit_price" => (string)$data['predicted_unit_price'],
                "ai_total_price" => (string)$data['predicted_total_price']
            ];
            $poRecords = DB::table($tablename)
                ->where("qty", '!=', 1)
                ->where('po', '=', $order->ref_order_id)
                ->get();
            if ($poRecords->count() > 1) {
                dd("error\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\nerror\n", $poRecords, $payload, $update, $order->ref_order_id);
            }
            DB::table($tablename)
                ->where("id", $poRecords->first()->id)
                ->update($update);

            usleep(100000);
        }
        dd("done", "ai prices updated");
    }

    function insertNewTableToFinalOrders()
    {

        // $data = DB::table('dlux_data_2026_06')
        // ->join('us_customer_order', 'us_customer_order.ref_order_id', '=', 'dlux_data_2026_06.po')
        // ->select('dlux_data_2026_06.*', 'us_customer_order.sku_qty')
        // ->get();
        // $insertedData = [];
        // foreach($data as $key => $record){
        //     $orderQty = array_sum(json_decode($record->sku_qty, true));
        //     $insertedData[] = [
        //         'po' => $record->po,
        //         'order_qty' => $orderQty,
        //         'production_qty' => $record->production_qty,
        //         'additional' => 0,
        //         'unit_price' => $record->unit_price,
        //         'total' => $record->total,
        //         'usd_unit_price' => $record->usd_unit_price,
        //         'usd_total' => $record->usd_total_price,
        //     ];
        // }
        // DB::table('dlux_final_orders')->insert($insertedData);

    }

    function updateERPPricesForDlux($table)
    {

        $table = 'dlux_data_' . $table;



        $controllerl = app(UsCustomerOrderControllerl::class);

        $poNos = DB::table($table)->where('verified', 1)->whereNull('erp_total_price')->pluck('po');
        // dd($poNos);
        $order_nos = UsCustomerOrder::whereIn('ref_order_id', $poNos)->pluck('order_no');
        $query_ids = UsCustomerOrderLatestDetails::whereIn('order_no', $order_nos)->pluck('us_customer_order_id')->unique()->toArray();

        $pricingchina = [];

        foreach ($query_ids as $queryId) {
            $newdevusaprice = $controllerl->newdevelopment($queryId, 1);
            if (!@$newdevusaprice->pricing_data) {
                dd("pricing_data not found", $newdevusaprice, $queryId);
            }
            foreach ($newdevusaprice->pricing_data as $key => $singledetailpriceusa) {
                for ($i = 0; $i < 3; $i++) {
                    $productCost = @$singledetailpriceusa["MylorMachine"]["product_cost"][$i];
                    if (!$productCost) {
                        dd("MylorMachine not found", $newdevusaprice);
                    }
                    $totalCost = $productCost;

                    $detail = $newdevusaprice->order_Detail->where('id', $key)->first();
                    $qtyColumn = 'sku_qty' . ($i + 1);
                    $qty = array_sum(json_decode($detail->$qtyColumn, true));
                    $pricingchina[$key]['price'][$i] = round($totalCost, 3);
                    $pricingchina[$key]['qty'][$i] = $qty;
                    $pricingchina[$key]['unit_price'][$i] = $totalCost / $qty;
                }
            }
            // dd($pricingchina);
            foreach ($pricingchina as $key => $prices) {
                $po = DB::table($table)
                    ->join('us_customer_order', 'us_customer_order.ref_order_id', '=', "$table.po")
                    ->join('us_customer_order_latest_details', 'us_customer_order_latest_details.order_no', '=', 'us_customer_order.order_no')
                    ->where('us_customer_order_latest_details.id', $key)
                    ->select(
                        "$table.id",
                        "$table.po",
                        'us_customer_order.customer_qty',
                        'us_customer_order.sku_qty',
                    )
                    ->first();
                if (!$po) {
                    continue;
                }
                $poOrderQty = array_sum(json_decode($po->customer_qty, true));
                // dd($prices);
                foreach ($prices['qty'] as $i => $singleQty) {
                    if ($singleQty == $poOrderQty) {
                        $erp_total_price = $prices['price'][$i];
                        $erp_unit_price = $prices['unit_price'][$i];
                        DB::table($table)
                            ->where('id', $po->id)
                            ->update([
                                'erp_total_price' => $erp_total_price,
                                'erp_unit_price' => $erp_unit_price,
                            ]);
                        break;
                    }
                }
            }
        }
        // $this->calculateUsdPriceFromRmb();
    }

    function vendorInvoicesICBC()
    {
        $vendorInvoices = DB::connection('mysql_icbc')->table('vendor_invoices')
            ->where('vendor_id', 179)
            ->whereYear('date', 2024)->get();
        $orders = UsCustomerOrder::select('id', 'ref_order_id', 'sku_qty')->whereIn('id', $vendorInvoices->pluck('order_id'))->get();
        $vendorInvoiceDetails = DB::connection('mysql_icbc')->table('vendor_invoice_details')
            ->whereIn('invoice_id', $vendorInvoices->pluck('id'))
            ->get();
        $ordersData = [];
        foreach ($vendorInvoices as $vendorInvoice) {
            $order = $orders->where('id', $vendorInvoice->order_id)->first();
            $invoiceDetails = $vendorInvoiceDetails->where('invoice_id', $vendorInvoice->id);


            $singleQtyFound = $invoiceDetails->where('unit_quantity', 1)->first();
            if ($singleQtyFound) {
                continue;
                // dd("single qty found", $order, $vendorInvoice, $invoiceDetails);
            }

            $productionQty = $invoiceDetails->sum('unit_quantity');

            $orderQty = array_sum(json_decode($order->sku_qty, true));
            $totalPrice = 0;
            foreach ($invoiceDetails as $invoiceDetail) {
                $totalPrice += $invoiceDetail->unit_price * $invoiceDetail->unit_quantity;
            }

            $totalPriceUsd = $this->getTotalPriceFromRmbToUsd($totalPrice);
            $unitPriceUsd = $this->getRoundUnitPrice($totalPriceUsd, $orderQty);
            $year = date('Y', strtotime($vendorInvoice->date));
            $month = date('n', strtotime($vendorInvoice->date));

            $ordersData[] = [
                'po' => $order->ref_order_id,
                'order_qty' => $orderQty,
                'production_qty' => $productionQty,
                'usd_unit_price' => $unitPriceUsd,
                'year' => (string)$year,
                'month' => (string)$month,
            ];
        }
        DB::table('dlux_final_orders')->insert($ordersData);
        dd("all ok");
        dd($vendorInvoices);
    }

    function getTotalPriceFromRmbToUsd($totalPrice)
    {
        return $totalPrice / 6.6;
    }

    function makeTableForComparison($table)
    {
        $tablename = 'dlux_data_' . $table;
        DB::table('dlux_final_orders')->whereIn('po', DB::table($tablename)->pluck('po'))->delete();
        $avoidAdditionalCostPos = DB::table($tablename)->where('qty', 1)->pluck('po');
        $data = DB::table($tablename)->whereNotIn('po', $avoidAdditionalCostPos)->whereNull('usd_unit_price')->where('qty', '!=', 1)->get();
        foreach ($data as $item) {
            $totalPrice = $item->total;
            $orderQty = $item->qty;

            $totalPriceUsd = $this->getTotalPriceFromRmbToUsd($totalPrice);
            $unitPriceUsd = $this->getRoundUnitPrice($totalPriceUsd, $orderQty);
            DB::table($tablename)->where('id', $item->id)->update(['usd_unit_price' => $unitPriceUsd, 'usd_total_price' => $totalPriceUsd, 'verified' => 1]);
        }
        $newData = [];
        $alreadyProceedPos = DB::table('dlux_final_orders')->pluck('po');

        $data = DB::table($tablename)->whereNotIn('po', $alreadyProceedPos)->whereNotNull('usd_unit_price')->get();
        $orders = UsCustomerOrder::where('new_status', 3)->whereIn('ref_order_id', $data->pluck('po'))->get();
        foreach ($data as $item) {
            $order = $orders->where('ref_order_id', $item->po)->first();
            if (!$order) {
                dd($item);
            }
            $po = $item->po;
            $order_qty = array_sum(json_decode($order->sku_qty, true));
            $production_qty = $item->qty;
            $unit_price_before = $item->unit_price;
            $total_before = $item->total;
            $additional = 0;
            $total = $item->total;
            $unit_price = $item->unit_price;
            $usd_unit_price = $item->usd_unit_price;
            $usd_total = $item->usd_total_price;
            $year = 2026;
            $month = 7;
            $newData[] = compact('po', 'order_qty', 'production_qty', 'unit_price_before', 'total_before', 'additional', 'total', 'unit_price', 'usd_unit_price', 'usd_total', 'year', 'month');
        }
        // $a = array_column($newData, 'po');
        // dd($a);
        DB::table('dlux_final_orders')->insert($newData);
        DB::table($tablename)->where('verified', 1)
            ->join('us_customer_order', 'us_customer_order.ref_order_id', '=', $tablename . '.po')
            ->whereIn('us_customer_order.image', rollProductIds())->update(['verified' => 0]);
    }



    public function getDepartmentUsers()
    {
        abort_unless(checkUserRoles('developer'), 403);

        $departmentHeads = [
            "sales" => ["email" => "sean.archer@print247.us", "hasRole" => "sales", "hasNotRoles" => ["e_com_user"]],
            "ecommerce" => ["email" => "chris.walker@print247.us", "hasRole" => "sales", "hasRoles" => ["e_com_user"]],
            "design" => ["email" => "aceeli.design@print247.us", "hasRole" => "Designer"],
            "accounts" => ["email" => "accounts@print247.us", "hasRole" => "accountant"],
            "it" => ["email" => "it@print247.us", "hasRoles" => ["it_department"]],
            "logistics" => ["email" => "logistics@print247.us", "hasRole" => "logistic"],
        ];

        $ceoIds = [18, 19];
        $ceos = User::query()
            ->select("id", "name", "email")
            ->whereIn("id", $ceoIds)
            ->where(function ($q) {
                $q->whereNull("is_active")->orWhere("is_active", "!=", 0);
            })
            ->orderByRaw('FIELD(id, ' . implode(',', $ceoIds) . ')')
            ->get();

        $assignedUserIds = $ceos->pluck("id");
        $allDepartments = [
            "ceo" => $ceos,
        ];

        foreach ($departmentHeads as $department => $head) {
            $hasRole = $head["hasRole"] ?? null;
            $hasRoles = $head["hasRoles"] ?? [];
            $hasNotRoles = $head["hasNotRoles"] ?? [];

            $depHead = User::where("email", $head["email"])
                ->select("id", "name", "email")
                ->where(function ($q) {
                    $q->whereNull("is_active")->orWhere("is_active", "!=", 0);
                })
                ->when($assignedUserIds->isNotEmpty(), function ($q) use ($assignedUserIds) {
                    $q->whereNotIn("id", $assignedUserIds->all());
                })
                ->first();

            $departmentUsers = User::query()
                ->select("id", "name", "email")
                ->where(function ($q) {
                    $q->whereNull("is_active")->orWhere("is_active", "!=", 0);
                })
                ->when($assignedUserIds->isNotEmpty(), function ($q) use ($assignedUserIds) {
                    $q->whereNotIn("id", $assignedUserIds->all());
                })
                ->when($depHead, function ($q) use ($depHead) {
                    $q->where("id", "!=", $depHead->id);
                });

            if ($hasRole) {
                $departmentUsers->whereHas("role", function ($q) use ($hasRole) {
                    $q->where("name", $hasRole);
                });
            }

            if ($hasRoles) {
                $departmentUsers->where(function ($q) use ($hasRoles) {
                    $q->whereHas("role", function ($r) use ($hasRoles) {
                        $r->whereIn("name", $hasRoles);
                    })->orWhereHas("roles", function ($r) use ($hasRoles) {
                        $r->whereIn("name", $hasRoles);
                    });
                });
            }

            if ($hasNotRoles) {
                $departmentUsers->whereDoesntHave("role", function ($q) use ($hasNotRoles) {
                    $q->whereIn("name", $hasNotRoles);
                })->whereDoesntHave("roles", function ($q) use ($hasNotRoles) {
                    $q->whereIn("name", $hasNotRoles);
                });
            }

            $users = $departmentUsers->orderBy("id")->get();

            // Department head always first
            if ($depHead) {
                $users = collect([$depHead])->merge($users)->values();
            }

            $allDepartments[$department] = $users;
            $assignedUserIds = $assignedUserIds->merge($users->pluck("id"));
        }

        $allDepartments["other"] = User::query()
            ->select("id", "name", "email")
            ->where(function ($q) {
                $q->whereNull("is_active")->orWhere("is_active", "!=", 0);
            })
            ->when($assignedUserIds->isNotEmpty(), function ($q) use ($assignedUserIds) {
                $q->whereNotIn("id", $assignedUserIds->unique()->filter()->values()->all());
            })
            ->orderBy("name")
            ->get();

        return view("vendor.voyager.department-users.print", compact("allDepartments"));
    }

    public function inactiveDepartmentUser(Request $request)
    {
        abort_unless(checkUserRoles('developer'), 403);

        $userId = (int) $request->input("user_id");
        if ($userId < 1) {
            return response()->json(["success" => false, "message" => "Invalid user."], 422);
        }

        $updated = DB::table("users")
            ->where("id", $userId)
            ->update(["is_active" => 0]);

        if (!$updated) {
            return response()->json(["success" => false, "message" => "User not found or already inactive."], 404);
        }

        return response()->json(["success" => true]);
    }
    function exportColorwingOrdersReport(Request $request)
    {
        $facilityId = (int) ($request->facility_id ?? 4);
        $facility = Facility::find($facilityId);
        if (!$facility) {
            return response()->json(["success" => false, "message" => "Facility not found."], 404);
        }
        $facilityName = $facility->name;
        $year = (int) ($request->year ?? 2026);
        $endDate = sprintf('%04d-10-31', $year);

        $orders = UsCustomerOrder::with(['inv_detail', 'invoice', 'customer.company'])
            ->where('new_status', 3)
            ->whereYear('job_date', $year)
            ->whereDate('job_date', '<=', $endDate)
            ->whereHas('invoice', function ($query) {
                $query->where('sale_rep', '!=', 10);
            })
            ->where('facility_id', $facility->id)
            ->orderBy('job_date')
            ->get();

        $ordersByMonth = $orders->groupBy(function ($order) {
            try {
                return (int) \Carbon\Carbon::parse($order->job_date)->month;
            } catch (\Throwable $e) {
                return 0;
            }
        });

        // Report only through October of the selected year.
        $monthNames = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
        ];

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Print247 ERP')
            ->setTitle($facilityName . " Orders {$year}")
            ->setSubject($facilityName . " facility orders by month");

        $spreadsheet->removeSheetByIndex(0);

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'name' => 'Calibri',
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F3D68'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0A2A48']],
            ],
        ];

        $titleStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '0F3D68'],
                'name' => 'Calibri',
                'size' => 16,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $subtitleStyle = [
            'font' => [
                'color' => ['rgb' => '5B6B7C'],
                'name' => 'Calibri',
                'size' => 10,
            ],
        ];

        $summaryStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'name' => 'Calibri',
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F6AA5'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '15527F']],
            ],
        ];

        $emptyStyle = [
            'font' => [
                'italic' => true,
                'color' => ['rgb' => '8A97A6'],
                'name' => 'Calibri',
                'size' => 11,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $headers = ['#', 'Order No', 'Invoice No', 'Order Date', 'Company', 'Price'];

        foreach ($monthNames as $monthNum => $monthName) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($monthName);

            $monthOrders = ($ordersByMonth->get($monthNum) ?? collect())->values();

            // Title block
            $sheet->mergeCells('A1:F1');
            $sheet->setCellValue('A1', $facilityName . " Orders · {$monthName} {$year}");
            $sheet->getStyle('A1')->applyFromArray($titleStyle);
            $sheet->getRowDimension(1)->setRowHeight(28);

            // Column headers
            foreach ($headers as $colIdx => $header) {
                $cell = $sheet->getCellByColumnAndRow($colIdx + 1, 3);
                $cell->setValue($header);
                $cell->getStyle()->applyFromArray($headerStyle);
            }
            $sheet->getRowDimension(3)->setRowHeight(24);

            $row = 4;
            $monthTotal = 0.0;

            if ($monthOrders->isEmpty()) {
                $sheet->mergeCells('A4:F4');
                $sheet->setCellValue('A4', 'No orders found for this month');
                $sheet->getStyle('A4')->applyFromArray($emptyStyle);
                $sheet->getRowDimension(4)->setRowHeight(26);
                $row = 5;
            } else {
                foreach ($monthOrders as $index => $order) {
                    $invDetail = $order->inv_detail;
                    $price = $invDetail
                        ? ((float) ($invDetail->line_total ?? 0) + (float) ($invDetail->shipping ?? 0))
                        : 0.0;
                    $monthTotal += $price;

                    $orderDate = $order->job_date;
                    try {
                        $orderDate = \Carbon\Carbon::parse($order->job_date)->format('Y-m-d');
                    } catch (\Throwable $e) {
                        // keep raw
                    }

                    $companyName = optional(optional($order->customer)->company)->name ?? '';

                    $altFill = ($index % 2 === 0) ? 'F4F8FC' : 'FFFFFF';
                    $rowValues = [
                        $index + 1,
                        $order->order_ref ?? '',
                        optional($order->invoice)->inv_ref ?? '',
                        $orderDate,
                        $companyName,
                        $price,
                    ];

                    foreach ($rowValues as $colIdx => $value) {
                        $cell = $sheet->getCellByColumnAndRow($colIdx + 1, $row);
                        $cell->setValue($value);
                        $cell->getStyle()->applyFromArray([
                            'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '1C2B36']],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => $altFill],
                            ],
                            'alignment' => [
                                'horizontal' => in_array($colIdx, [0, 3, 5], true)
                                    ? Alignment::HORIZONTAL_CENTER
                                    : Alignment::HORIZONTAL_LEFT,
                                'vertical' => Alignment::VERTICAL_CENTER,
                            ],
                            'borders' => [
                                'allBorders' => [
                                    'borderStyle' => Border::BORDER_THIN,
                                    'color' => ['rgb' => 'D5DEE8'],
                                ],
                            ],
                        ]);
                    }

                    $sheet->getCellByColumnAndRow(6, $row)
                        ->getStyle()
                        ->getNumberFormat()
                        ->setFormatCode('$#,##0.00');

                    $sheet->getRowDimension($row)->setRowHeight(20);
                    $row++;
                }
            }

            // Summary row
            $summaryRow = $row + 1;
            $sheet->mergeCells("A{$summaryRow}:E{$summaryRow}");
            $sheet->setCellValue("A{$summaryRow}", 'Monthly Total · ' . $monthOrders->count() . ' order(s)');
            $sheet->setCellValue("F{$summaryRow}", $monthTotal);
            $sheet->getStyle("A{$summaryRow}:F{$summaryRow}")->applyFromArray($summaryStyle);
            $sheet->getStyle("F{$summaryRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getRowDimension($summaryRow)->setRowHeight(24);

            $sheet->getColumnDimension('A')->setWidth(8);
            $sheet->getColumnDimension('B')->setWidth(22);
            $sheet->getColumnDimension('C')->setWidth(22);
            $sheet->getColumnDimension('D')->setWidth(16);
            $sheet->getColumnDimension('E')->setWidth(24);
            $sheet->getColumnDimension('F')->setWidth(16);
            $sheet->freezePane('A4');
            $sheet->setAutoFilter($monthOrders->isEmpty() ? 'A3:F3' : 'A3:F' . ($row - 1));
        }

        // Summary overview sheet first
        $overview = $spreadsheet->createSheet(0);
        $overview->setTitle('Overview');
        $overview->mergeCells('A1:D1');
        $overview->setCellValue('A1', $facilityName . " Orders Overview · {$year} (Jan–Oct)");
        $overview->getStyle('A1')->applyFromArray($titleStyle);
        $overview->getRowDimension(1)->setRowHeight(28);

        $overview->mergeCells('A2:D2');
        $overview->setCellValue('A2', 'One sheet per month through October · Auto-generated from Print247 ERP');
        $overview->getStyle('A2')->applyFromArray($subtitleStyle);

        $overviewHeaders = ['Month', 'Orders', 'Total Price', 'Sheet'];
        foreach ($overviewHeaders as $colIdx => $header) {
            $cell = $overview->getCellByColumnAndRow($colIdx + 1, 4);
            $cell->setValue($header);
            $cell->getStyle()->applyFromArray($headerStyle);
        }
        $overview->getRowDimension(4)->setRowHeight(24);

        $yearOrderCount = 0;
        $yearPriceTotal = 0.0;
        $overviewRow = 5;

        foreach ($monthNames as $monthNum => $monthName) {
            $monthOrders = ($ordersByMonth->get($monthNum) ?? collect())->values();
            $monthTotal = 0.0;
            foreach ($monthOrders as $order) {
                $invDetail = $order->inv_detail;
                $monthTotal += $invDetail
                    ? ((float) ($invDetail->line_total ?? 0) + (float) ($invDetail->shipping ?? 0))
                    : 0.0;
            }

            $yearOrderCount += $monthOrders->count();
            $yearPriceTotal += $monthTotal;
            $altFill = ($monthNum % 2 === 0) ? 'F4F8FC' : 'FFFFFF';

            $values = [$monthName, $monthOrders->count(), $monthTotal, $monthName];
            foreach ($values as $colIdx => $value) {
                $cell = $overview->getCellByColumnAndRow($colIdx + 1, $overviewRow);
                $cell->setValue($value);
                $cell->getStyle()->applyFromArray([
                    'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '1C2B36']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $altFill],
                    ],
                    'alignment' => [
                        'horizontal' => $colIdx === 0 || $colIdx === 3
                            ? Alignment::HORIZONTAL_LEFT
                            : Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D5DEE8'],
                        ],
                    ],
                ]);
            }
            $overview->getCellByColumnAndRow(3, $overviewRow)
                ->getStyle()
                ->getNumberFormat()
                ->setFormatCode('$#,##0.00');
            $overview->getRowDimension($overviewRow)->setRowHeight(20);
            $overviewRow++;
        }

        $overview->mergeCells("A{$overviewRow}:B{$overviewRow}");
        $overview->setCellValue("A{$overviewRow}", "Year Total · {$yearOrderCount} order(s)");
        $overview->setCellValue("C{$overviewRow}", $yearPriceTotal);
        $overview->setCellValue("D{$overviewRow}", '');
        $overview->getStyle("A{$overviewRow}:D{$overviewRow}")->applyFromArray($summaryStyle);
        $overview->getStyle("C{$overviewRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
        $overview->getRowDimension($overviewRow)->setRowHeight(24);

        $overview->getColumnDimension('A')->setWidth(16);
        $overview->getColumnDimension('B')->setWidth(12);
        $overview->getColumnDimension('C')->setWidth(16);
        $overview->getColumnDimension('D')->setWidth(16);
        $overview->freezePane('A5');

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $filename = $facilityName . "-orders-{$year}.xlsx";

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
    private function chinaOrderCostRows(): array
    {
        $orders = UsCustomerOrderLatestDetails::with([
            'invoice_detail:id,order_no,selectedtier',
            'usOrderdelImg:id,img_name',
            'main',
            'usCustomerOrder:id,ref_order_id,job_date,order_no',
        ])->whereHas('usCustomerOrder', function ($query) {
            $query->where('new_status', 3)->where('country', 2);
        })->has('usCustomerOrder')
            ->whereBetween('area', [90, 100])
            ->where('type', 2)
            ->orderByDesc('id')
            ->get();

        $orderNos = $orders->pluck('order_no');
        $poNos = UsCustomerOrder::whereIn('order_no', $orderNos)->pluck('ref_order_id');
        $chinaOrderPricings = DB::table('dulux_combines')->whereIn('po', $poNos)->get()->groupBy('po');

        $data = [];
        foreach ($orders as $order) {
            $pos = $chinaOrderPricings[$order->usCustomerOrder->ref_order_id] ?? null;
            if (!$pos || !$order->invoice_detail) {
                continue;
            }

            $selectedTier = (int) $order->invoice_detail->selectedtier;
            if ($selectedTier < 1) {
                continue;
            }

            $qty = json_decode($order['sku_qty' . $selectedTier], true);
            $dimensions = json_decode($order->dimension, true);
            $order_taking = $order->main;
            $this->weight_calculate($order_taking);
            $this->shipment_cost2($order_taking);
            $thisOrder = $order_taking->order_Detail->where('id', $order->id)->first();
            $shipmentCostUnit = (float) $thisOrder->ship_cost[$selectedTier - 1];

            $productCostUnit = (float) $pos->first()->usd_unit_cost;
            $salePrice = (float) $order['final_unit_price' . $selectedTier];

            $data[] = [
                'order_no' => $order->usCustomerOrder->order_ref,
                'product' => optional($order->usOrderdelImg)->img_name,
                'dimensions' => is_array($dimensions) ? implode(' x ', $dimensions) : '',
                'area' => $order->area,
                'qty' => is_array($qty) ? array_sum($qty) : 0,
                'product_cost' => $productCostUnit,
                'shipment_cost' => $shipmentCostUnit,
                'total_cost' => $shipmentCostUnit + $productCostUnit,
                'sale_price' => $salePrice,
            ];
        }

        return $data;
    }

    private function downloadChinaOrderCostExcel()
    {
        $groups = collect($this->chinaOrderCostRows())
            ->groupBy(function ($row) {
                $name = trim((string) ($row['product'] ?? ''));

                return $name !== '' ? $name : 'Unknown';
            })
            ->sortKeys();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);
        $usedTitles = [];

        if ($groups->isEmpty()) {
            $sheet = $spreadsheet->createSheet();
            $this->fillChinaOrderCostSheet($sheet, 'No orders', []);
        } else {
            foreach ($groups as $product => $rows) {
                $sheet = $spreadsheet->createSheet();
                $sheet->setTitle($this->excelSheetTitle($product, $usedTitles));
                $this->fillChinaOrderCostSheet($sheet, $product, $rows->values()->all());
            }
        }
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $filename = 'china_order_cost_' . now()->format('Y_m_d') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function excelSheetTitle(string $product, array &$usedTitles): string
    {
        $title = preg_replace('/[\\\\\\/\\?\\*\\:\\[\\]]/', ' ', $product);
        $title = trim(preg_replace('/\\s+/', ' ', (string) $title));
        $title = $title !== '' ? mb_substr($title, 0, 31) : 'Unknown';
        $base = $title;
        $n = 2;
        while (isset($usedTitles[mb_strtolower($title)])) {
            $suffix = ' ' . $n;
            $title = mb_substr($base, 0, 31 - mb_strlen($suffix)) . $suffix;
            $n++;
        }
        $usedTitles[mb_strtolower($title)] = true;

        return $title;
    }

    private function fillChinaOrderCostSheet($sheet, string $product, array $data): void
    {
        $headers = ['Order', 'Product', 'Dimensions', 'Area', 'Qty', 'Product Cost', 'Shipment Cost', 'Total Cost', 'Sale Price', 'Margin'];
        $lastCol = 'J';

        $sheet->mergeCells('A1:' . $lastCol . '1');
        $sheet->setCellValue('A1', $product . '  ·  ' . count($data) . ' orders  ·  ' . now()->format('d M Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri', 'size' => 16],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F3D4C']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(36);

        foreach ($headers as $index => $header) {
            $cell = $sheet->getCellByColumnAndRow($index + 1, 2);
            $cell->setValue($header);
            $cell->getStyle()->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri', 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F6F8B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D6E4EA']]],
            ]);
        }
        $sheet->getRowDimension(2)->setRowHeight(24);
        $sheet->setAutoFilter('A2:' . $lastCol . '2');
        $sheet->freezePane('A3');

        $moneyFormat = '"$"#,##0.0000';
        foreach ($data as $rowIdx => $item) {
            $excelRow = $rowIdx + 3;
            $margin = (float) $item['sale_price'] - (float) $item['total_cost'];
            $values = [
                $item['order_no'],
                $item['product'],
                $item['dimensions'],
                $item['area'],
                $item['qty'],
                $item['product_cost'],
                $item['shipment_cost'],
                $item['total_cost'],
                $item['sale_price'],
                $margin,
            ];
            $fill = $excelRow % 2 === 0 ? 'F4F8FA' : 'FFFFFF';
            foreach ($values as $colIdx => $value) {
                $cell = $sheet->getCellByColumnAndRow($colIdx + 1, $excelRow);
                $cell->setValue($value);
                $cell->getStyle()->applyFromArray([
                    'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '1F2933']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
                    'alignment' => [
                        'horizontal' => $colIdx < 3 ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_RIGHT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E6EEF2']]],
                ]);
                if ($colIdx === 3) {
                    $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0.00');
                } elseif ($colIdx === 4) {
                    $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0');
                } elseif ($colIdx >= 5) {
                    $cell->getStyle()->getNumberFormat()->setFormatCode($moneyFormat);
                }
            }
            $marginCell = $sheet->getCellByColumnAndRow(10, $excelRow);
            $marginCell->getStyle()->getFont()->getColor()->setRGB($margin >= 0 ? '0E7C4A' : 'B42318');
            $marginCell->getStyle()->getFont()->setBold(true);
            $sheet->getRowDimension($excelRow)->setRowHeight(20);
        }

        $lastDataRow = max(3, count($data) + 2);
        $summaryRow = $lastDataRow + 1;
        $sheet->setCellValue('A' . $summaryRow, 'Average');
        $sheet->mergeCells('A' . $summaryRow . ':C' . $summaryRow);
        foreach (['D', 'E', 'F', 'G', 'H', 'I', 'J'] as $col) {
            $sheet->setCellValue($col . $summaryRow, '=IF(COUNTA(A3:A' . $lastDataRow . ')=0,0,AVERAGE(' . $col . '3:' . $col . $lastDataRow . '))');
        }
        $sheet->getStyle('A' . $summaryRow . ':' . $lastCol . $summaryRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F3D4C']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('A' . $summaryRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('D' . $summaryRow)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('E' . $summaryRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('F' . $summaryRow . ':J' . $summaryRow)->getNumberFormat()->setFormatCode($moneyFormat);
        $sheet->getRowDimension($summaryRow)->setRowHeight(24);

        foreach ([18, 28, 22, 12, 12, 16, 16, 16, 16, 14] as $index => $width) {
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getHeaderFooter()->setOddFooter('Print247  ·  ' . $product . '  ·  Page &P');
    }

    function sms_view1(Request $request)
    {





        $queryDetails = UsCustomerOrderLatestDetails::whereNotNull('secondary_facilities')->pluck('id');
        $invoiceDetails = InvoiceDetail::whereHas('order')
            ->whereIn('query_detail_id', $queryDetails)->get();
        $data = [];
        foreach ($invoiceDetails as $detail) {

            $order_id = $detail->order->ref_order_id;

            $jsonDetail = json_decode($detail->json);




            $raw = $jsonDetail->secondary_facilities ?? null;
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                $list = is_array($decoded) ? $decoded : [];
            } elseif (is_array($raw)) {
                $list = $raw;
            } elseif (is_object($raw)) {
                $list = array_values((array) $raw);
            } else {
                $list = [];
            }

            $tier = (int) ($detail->selectedtier ?? 0);
            if ($tier < 1 || $tier > 3) {
                return '';
            }
            $colorwing = (($list[$tier - 1] ?? '') === 'colorwing') ? 'colorwing' : '';
            if ($colorwing == 'colorwing') {
                $data[] = $order_id;
            }
        }
        DB::table('us_customer_order')->whereIn('ref_order_id', $data)->update(['secondary_facility' => 'colorwing']);
        dd("ok");
        $detail = InvoiceDetail::find($request->id);
        $jsonDetail = json_decode($detail->json);


        $records = PendingApproval::where('approval_sequence', 'like', '%invoice_cancel_accounts%')->where('status', 0)->get();
        $POsFoundInChinaAi = DB::table('dulux_combines')->pluck('po');
        $productsFoundInChinaAi = UsCustomerOrder::whereIn('ref_order_id', $POsFoundInChinaAi)->pluck('image')->unique()->values()->implode(',');
        dd($productsFoundInChinaAi);
        $orders = UsCustomerOrderLatestDetails::whereHas('usCustomerOrder', function ($query) {
            $query->where('customer_id', '!=', 1283);
        })
            ->whereHas('all_finishing', function ($query) {
                $query->whereIn('finishing_id', [330, 331]);
            })
            ->orderByDesc('id')->get()->map(function ($order) {
                return $order->usCustomerOrder->ref_order_id;
            });
        dd($orders);
        foreach ($orders as $time => $orders) {
            $main = $orders->first()->main;
            if (!$main) {
                continue;
            }
        }
        $customer = UsCustomer::find($request->id);

        $a = customerInvoiceProfileMessage($customer);

        dd("done", $a);
        //array diff
        $diffTables = array_diff($tableNames, $localTables);
        dd($diffTables);


        $ip_domain = getFastIp(true);
        $targetUrl = $ip_domain . "/dbbackup/upload.php";
        dd($targetUrl);
        $query_detail_ids = QueryDetailFinishing::whereIn('finishing_id', [330, 331, 332, 333])->pluck('query_detail_id');

        $queries = UsCustomerOrderLastest::where('status_order', 5)->whereHas('order_Detail', function ($query_detail) use ($query_detail_ids) {
            $query_detail->whereIn('id', $query_detail_ids);
        })->orderByDesc('id')->pluck('id');
        $invoice_ids = Invoice::whereIn('po_num', $queries)->pluck('id');
        $orders = UsCustomerOrder::whereIn('inv_no', $invoice_ids)->where('new_status', 3)->pluck('ref_order_id');
        dd($orders);
        if (!\Illuminate\Support\Facades\Schema::hasColumn('us_customer_order', 'secondary_facility')) {
            \Illuminate\Support\Facades\Schema::table('us_customer_order', function ($table) {
                $table->text('secondary_facility')->nullable();
            });
        }
        if ($request->has('id')) {
            $modal = UsCustomerOrderLastest::find($request->id);
            Customer360Service::pingNewQuote($modal);
        }
        dd("done");

        $zohoInvoices = new ZohoInvoiceService();
        $zohoInvoices->index();
        dd($zohoInvoices);
        $shipments = [2, 9, 5, 10];
        $links = [];
        foreach ($shipments as $shipment) {
            $order = UsCustomerOrderLatestDetails::whereHas('main', function ($query) {
                $query->where('status_order', 5);
            })->where('ups_service', $shipment)->orderByDesc('id')->limit(1000)->get()->groupBy('time');
            foreach ($order as $time => $orders) {
                $main = $orders->first()->main;
                if (!$main) {
                    continue;
                }
                $activeInvoice = $orders->first()->main->activeInvoice;
                if ($activeInvoice) {
                    $links[] = url('admin/query-account/' . $activeInvoice->id);
                }
            }
        }
        //retunr as html
        $html = '<h2>Active Invoices</h2><ol>';
        $order = UsCustomerOrderLatestDetails::whereHas('main', function ($query) {
            $query->where('status_order', 5);
        })->whereIn('ups_service', [2, 9])->orderByDesc('id')->limit(1000)->get()->groupBy('time');
        foreach ($order as $time => $orders) {
            $main = $orders->first()->main;
            if (!$main) {
                continue;
            }
            $activeInvoice = $orders->first()->main->activeInvoice;
            if ($activeInvoice) {
                $links[] = url('admin/query-account/' . $activeInvoice->id);
            }
        }
        //retunr as html
        $html = '<h2>Active Invoices</h2><ol>';
        foreach ($links as $link) {
            $html .= '<li> <a target="_blank" href="' . $link . '">' . $link . '</a></li><br>';
        }
        $html .= '</ol>';
        return response()->make($html, 200, [
            'Content-Type' => 'text/html',
        ]);
        dd($order);


        $types = [1, 2, 3, 4, 6, 10];
        $types = [51];
        $shipments = [2, 9, 5, 10];
        $quotes = $estimates = $invoices = [];

        foreach ($types as $type) {
            foreach ($shipments as $shipment) {
                $order = UsCustomerOrderLastest::has('order_Detail', '=', 1)->whereHas('order_Detail', function ($query) use ($type, $shipment) {
                    $query->where('image', $type)->where('ups_service', $shipment);
                })->has('activeInvoice')->orderByDesc('id')->first();
                if ($order) {
                    $quotes[] = url('admin/us-customer-order-latests/' . $order->id . '/quote');
                    $estimates[] = url('admin/us-estimate-invoice/' . $order->estimate_status);
                    $invoices[] = url('admin/query-account/' . $order->estimate_status);
                }
            }
        }

        $html = '<h2>Quotes</h2><ol>';
        foreach ($quotes as $quote) {
            $html .= '<li> <a target="_blank" href="' . $quote . '">' . $quote . '</a></li><br>';
        }
        $html .= '</ol>';
        $html .= '<h2>Estimates</h2><ol>';
        foreach ($estimates as $estimate) {
            $html .= '<li> <a target="_blank" href="' . $estimate . '">' . $estimate . '</a></li><br>';
        }
        $html .= '</ol>';
        $html .= '<h2>Invoices</h2><ol>';
        foreach ($invoices as $invoice) {
            $html .= '<li> <a target="_blank" href="' . $invoice . '">' . $invoice . '</a></li><br>';
        }
        $html .= '</ol>';
        //return as html
        return response()->make($html, 200, [
            'Content-Type' => 'text/html',
        ]);
        return response($html);

        // dd($html);

        return $this->downloadChinaOrderCostExcel();
        // $makeBDUsers = User::find(180);

        // $user = USer::find(181);
        // if ($user) {
        //     dd("user already exists");
        // }
        // $usersColumns = Schema::getColumnListing('users');
        // $insertUsers = [];

        // for ($i = 2; $i <= 9; $i++) {
        //     $user = [];
        //     foreach ($usersColumns as $column) {
        //         $user[$column] = $makeBDUsers->$column;
        //     }
        //     unset($user['id']);
        //     unset($user['settings']);
        //     $user['name'] = "BD-" . $i;
        //     $user['email'] = "bd-" . $i . "@print247.us";
        //     $insertUsers[] = $user;
        // }
        // DB::table('users')->insert($insertUsers);
        // $userIds = User::whereIn('email', array_column($insertUsers, 'email'))->pluck('id')->toArray();
        // $insertUserRoles = [];
        // foreach ($userIds as $userId) {
        //     $insertUserRoles[] = ['user_id' => $userId, 'role_id' => 20];
        //     $insertUserRoles[] = ['user_id' => $userId, 'role_id' => 97];
        // }
        // DB::table('user_roles')->insert($insertUserRoles);

        dd("done");

        // $dimensionNames = dimensionNamesForProductType(1);
        // dd("all done",$dimensionNames);
        // $products = PendingRequest::where("request_type", "product")->whereNotNull("image")->get();
        // foreach ($products as $product) {
        //     $path = storage_path('app/public/' . $product->image);
        //     if (is_file($path)) {
        //         unlink($path);
        //     }
        // }
        // dd("all done");
        // foreach ($products as $product) {
        //     $filePath = storage_path('app/public/' . $product->name);
        //     if (!is_file($filePath)) {
        //         continue;
        //     }
        //     $fileTypeName = str_replace(' ', '_', $product->filetype->name);
        //     $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
        //     $imageContent = file_get_contents($filePath);
        //     $time = time();
        //     $rand = rand(100000, 999999);
        //     $productName = str_replace(' ', '_', $product->img_name);
        //     $newFileName = $time . '_' . $rand . '_' . $productName . '.' . $fileExtension;
        //     $productDir = 'product-images/' . $fileTypeName;
        //     $productPath = $productDir . '/' . $newFileName;
        //     $newDir = storage_path('app/public/' . $productDir);
        //     if (!is_dir($newDir)) {
        //         mkdir($newDir, 0775, true);
        //     }
        //     $newFilePath = $newDir . '/' . $newFileName;
        //     file_put_contents($newFilePath, $imageContent);
        //     DB::table('us_customer_order_img')->where('id', $product->id)->update(['img_name_new' => $productPath]);
        // }
        // dd("all donre");

        // $customer = Customer::where('odoo_id', 12555)->first();
        // $data = [
        //     'company_id' => $customer->company->odoo_company_id,
        // ];
        // $odooResPartner = new ResPartnerService();
        // $response = $odooResPartner->update($customer->odoo_id, $data);
        // dd($response);

        //     $date = Carbon::now()->subDays(4);
        //     // quote where quote_date is lessthat 4 days and status_order is 4 and order by desc by quote_date
        //     $queries = UsCustomerOrderLastest::whereDoesntHave('activeInvoice')
        //         ->where("status_order",4)
        //         ->where("quote_date","<=",$date)
        //         ->orderBy('quote_date', 'desc')
        //         ->limit(1)
        //         ->get();
        //         dd($queries->first());
        //     foreach($queries as $query){
        //         dd($query);
        //     }
        //     dd("all ok");
        // $designers = User::whereHas('role', function ($query) {
        //     $query->where('name', 'Designer');
        // })->select('id', 'name')->get();



        // $imageIds = UsCustomerOrderImg::whereIn('type', [1, 2, 3, 4])->pluck('id');

        // $orders = UsCustomerOrder::with('inv_detail')
        //     ->whereHas('inv_detail', function ($query) {
        //         $query->whereNotNull('json');
        //     })
        //     ->where('new_status', '!=', 50)
        //     ->whereIn('image', $imageIds)
        //     ->whereNull('weight')
        //     ->limit(500)
        //     ->orderBy('id', 'desc')
        //     ->get();
        // $updatedData = [];
        // if ($orders->count() == 0) {
        //     dd("no orders found");
        // }
        // foreach ($orders as $order) {
        //     $detail = json_decode($order->inv_detail->json);
        //     weight_calculate_single_detail($detail);
        //     if (@$detail->weight > 0) {
        //         $single_weight = round(@$detail->weight / 1.13, 2);
        //     } else {
        //         $single_weight = @$detail->weight;
        //     }
        //     $weightKg = round((array_sum(json_decode($order->sku_qty)) * @$single_weight ?? 1) / 1000, 0);
        //     DB::table('us_customer_order')->where('id', $order->id)->update(['weight' => $weightKg]);
        // }
        // if (!empty($updatedData)) {
        //     $case = '';
        //     $ids = [];

        //     foreach ($updatedData as $id => $weightKg) {
        //         $id = (int) $id;
        //         $weightKg = (float) $weightKg;

        //         $case .= " WHEN {$id} THEN {$weightKg}";
        //         $ids[] = $id;
        //     }

        //     $ids = implode(',', $ids);

        //     DB::statement("
        //         UPDATE us_customer_order
        //         SET weight = CASE id
        //             {$case}
        //         END
        //         WHERE id IN ({$ids})
        //     ");
        // }

        // dd("ok");

        // $products = UsCustomerOrderImg::with("filetype:id,name")->get();
        // foreach ($products as $product) {
        //     $filePath = storage_path('app/public/' . $product->name);
        //     if (!is_file($filePath)) {
        //         continue;
        //     }
        //     $fileTypeName = str_replace(' ', '_', $product->filetype->name);
        //     $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
        //     $imageContent = file_get_contents($filePath);
        //     $time = time();
        //     $rand = rand(100000, 999999);
        //     $productName = str_replace(' ', '_', $product->img_name);
        //     $newFileName = $time . '_' . $rand . '_' . $productName . '.' . $fileExtension;
        //     $productDir = 'product-images/' . $fileTypeName;
        //     $productPath = $productDir . '/' . $newFileName;
        //     $newDir = storage_path('app/public/' . $productDir);
        //     if (!is_dir($newDir)) {
        //         mkdir($newDir, 0775, true);
        //     }
        //     $newFilePath = $newDir . '/' . $newFileName;
        //     file_put_contents($newFilePath, $imageContent);
        //     DB::table('us_customer_order_img')->where('id', $product->id)->update(['img_name_new' => $productPath]);
        // }
        // dd($products);























        // $moldOrders = UsCustomerOrder::with('sku_name_all_with_select')->where('new_status', 3)->where('image', 166)->whereNotNull('mold_id')->get();
        // foreach ($moldOrders as $moldOrder) {
        //     $skuIds = $moldOrder->sku_name_all_with_select->pluck('id');
        //     $packingLists = UsOrderPackingList::with('packingDetail.skus')->where('order_id', 'like', '%' . $moldOrder->id . '%')->where('inv_status', 3)->get();
        //     if ($packingLists->count() > 0) {
        //         $totalQty = 0;
        //         foreach ($packingLists as $packingList) {
        //             //get total qty of this packing list for this order

        //             foreach ($packingList->packingDetail as $packingDetail) {
        //                 foreach ($packingDetail->skus as $sku) {
        //                     if (in_array($sku->sku_id, $skuIds->toArray())) {
        //                         $totalQty += ($sku->qty * $sku->no_of_ctn);
        //                     }
        //                 }
        //             }
        //         }
        //         dd($totalQty, $packingLists);
        //         dd($totalQty, $moldOrder);
        //     }
        //     // dd($packingLists);
        // }
        // dd("done");

        // $inventoryService = app(InventoryService::class);
        // $inventoryService->consumeStockForMoldOrder(13645);
        // $inventoryService->consumeStockForMoldOrder(13631);
        // dd("done");


        // dd("nothing find");
        // $zohoClicApi = new ZohoAuthService();
        // $accessToken = $zohoClicApi->getAccessToken()['token'];
        // dd($accessToken);
        if ($request->icbc_data == 1) {
            return $this->vendorInvoicesICBC();
        }
        if ($request->makePricingData == 1) {
            return $this->makePricingDataForOrders();
        }

        if ($request->update_ai_prices == 1) {
            return $this->calculateAiPrice('2026_07');
        }

        if ($request->update_erp_prices == 1) {
            $this->updateERPPricesForDlux('2026_07');
        }

        if ($request->make_table_for_comparison == 1) {
            $this->makeTableForComparison('2026_08');
        }

        // $this->makeDataforComparisonSheet('2026_07');
        // dd("done");


        // dd("done");

        //     $types = explode(',', $request->__types);

        // $orders = DB::table('us_customer_order as o')
        // ->join('us_customer_order_details as d', 'o.id', '=', 'd.us_customer_order_id')
        // ->selectRaw("DATE_FORMAT(o.job_date, '%Y-%m') as month, COUNT(DISTINCT o.id) as order_count")
        // ->whereIn('d.detail_type', $types)
        // ->whereBetween('o.job_date', ['2025-07-01', '2026-06-30'])
        // ->groupBy('month')
        // ->orderBy('month')
        // ->get()->pluck('order_count', 'month');

        // dd($orders);
        // $this->calculateUsdPriceFromRmb();

        // $this->makeDatafor202606();
        // $this->calculateAiPriceFor202606();
        // dd("ok");



        // $table = DB::table('dlux_data_2026_06')->get()->groupBy('po');
        // $final = [];
        // $dataWeNeed = [];
        // foreach ($table as $po => $data) {
        //     $singlePo = [];
        //     $total = 0;
        //     foreach ($data as $item) {
        //         if ($item->qty > 1 || $item->unit_price > 1) {
        //             $prev_qty = $singlePo[$item->unit_price] ?? 0;
        //             $singlePo[$item->unit_price] = $prev_qty + $item->qty;
        //             $total += $item->total;
        //         }
        //     }
        //     if(count($singlePo) == 1){
        //         $dataWeNeed[$po] = array_key_first($singlePo);
        //     }
        //     $singlePo['total'] = $total;
        //     $final[$po] = $singlePo;
        // }
        // $pos = array_keys($dataWeNeed);
        // //convert array of ints to string
        // $pos = array_map('strval', $pos);
        // DB::table('dlux_data_2026_06')->whereIn('po', $pos)->where('qty','!=', 1)->update(['verified' => 1]);
        // dd($final,$dataWeNeed);










        if ($request->import_file == 1) {
            return $this->importExcelAsNewTable();
        }

        // $table = DB::table('dlux_data_2026_06')->get()->groupBy('po');
        // $final = [];
        // foreach ($table as $po => $data) {
        //     $singlePo = [];
        //     $total = 0;
        //     foreach ($data as $item) {
        //         if ($item->col_9 > 1 || $item->col_10 > 1) {
        //             $prev_qty = $singlePo[$item->col_10] ?? 0;
        //             $singlePo[$item->col_10] = $prev_qty + $item->col_9;
        //             $total += $item->col_11;;
        //         }
        //     }
        //     $singlePo['total'] = $total;
        //     $final[$po] = $singlePo;
        // }
        // dd($final);


        // }

        // dd([
        //     'done' => true,
        //     'total_column' => 'usd_total',
        //     'conversion_rate' => $conversionRate,
        //     'updated' => $updated,
        //     'skipped' => $skipped,
        // ]);

        if ($request->makePricingData == 1) {
            return $this->makePricingDataForOrders();
        }

        // return $this->getDataFromXlsx();
        // dd("done");
        if ($request->dd == 1) {
            return $this->ui_config_sample();
        }
        // if($request->dd == 2){
        //     return $this->approvedInvoicesJson();
        // }

        // $quoteVersionCsvHeaders = [
        //     'id',
        //     'customer_id',
        //     'order_no',
        //     'round',
        //     'tier',
        //     'category',
        //     'product_id',
        //     'product_name',
        //     'material_id',
        //     'material_name',
        //     'shipment_service',
        //     'turnaround_days',
        //     'dimension_name',
        //     'dimension',
        //     'area',
        //     'micron',
        //     'pantone_colors',
        //     'machine',
        //     'num_skus',
        //     'finishes',
        //     'extra_finishes',
        //     'quantity',
        //     'calculated_unit_cost',
        //     'ai_suggested_price',
        //     're_order',
        //     're_order_id',
        //     'unit_price',
        // ];

        // $quoteVersionData = $this->buildQuoteVersionsExportRows();
        // $this->writeExportCsv(public_path('quote_export.csv'), $quoteVersionCsvHeaders, $quoteVersionData);
        // dd("got it");


        $file_type_id = $request->file_type_id;
        $file_type = FileType::find($file_type_id);
        $allDimensions = dimensionNamesForProductType($file_type->id);

        $categoryDependentColumns = $allDimensions;
        if ($file_type->id == 1) {
            $categoryDependentColumns[] = 'micron';
        }

        $csvHeaders = [
            'customer_id',
            // 'order_no',
            // 'category',
            'product_name',
            'material_name',
            'shipment_service',
            'turnaround_days',
            'area',
            'pantone_colors',
            'skus',
            ...$categoryDependentColumns,
            'quantity',
            'is_invoiced',
            // 'calculated_unit_cost',
            'unit_price',
            'finishes',
        ];

        $queries = UsCustomerOrderLastest::query()

            ->select('id', 'customer_id', 'ref_order_id', 'created_at', 'status_order')
            ->with([
                'order_Detail:id,us_customer_order_id,dimension,area,thickness_micro,color,image,type,no_of_qty,board_id,ups_service,time,order_no,sku_qty1,sku_qty2,sku_qty3,unit_cost1,unit_cost2,unit_cost3,selected_tier,actual_cost1,actual_cost2,actual_cost3',
                'order_Detail.material:id,product_name',
                'order_Detail.usOrderdelImg:id,img_name,dimension_name',
                'order_Detail.all_finishing:query_detail_id,finishing_id,value',
                'order_Detail.all_finishing.finish_name:id,name,finishing_attribute',
                'order_Detail.all_finishing.finish_name.attribute:id,class_name',
                'order_Detail.category_type:name,type',
                'order_Detail.shipmentService:id,service',
                'order_Detail.versions:id,query_detail_id',
                'activeInvoice:id,po_num,status,date',
            ])
            ->whereHas('order_Detail', function ($q) use ($file_type) {
                $q->where('type', $file_type->type);
            })
            ->whereIn('status_order', [4, 5])
            ->where('customer_id', '!=', 1283)
            ->where('sale_representative_id', '!=', 10)
            ->whereBetween('created_at', [
                '2025-01-01 00:00:00',
                '2026-12-31 23:59:59'
            ])
            ->latest('id')
            ->limit(50)
            ->get();

        $data = [];
        foreach ($queries as $query) {
            $approvedInvoice = $query->activeInvoice;
            $customer_id = $query->customer_id;
            // $order_no = 'ORD-' . $query->ref_order_id;

            foreach ($query->order_Detail as $detail) {
                $invoice_detail = optional(optional(optional($approvedInvoice)->estimate_detail)
                    ->where('query_detail_id', $detail->id))
                    ->first();
                $finishes = $detail->all_finishing
                    ->map(fn($f) => $f->finish_name->name . ($f->value ? " {$f->value}" : ''))
                    ->implode(', ');


                $order_no = $detail->order_no;

                $selected_tiers = array_values(json_decode($detail->selected_tier) ?? [1, 2, 3]);
                // $round = max(1, $detail->versions->count());

                $dimensionName = json_decode($detail->usOrderdelImg->dimension_name);
                $dimensionValues = json_decode($detail->dimension);
                $dimensions = [];
                foreach ($dimensionName as $index => $dim_name) {
                    $dim_value = $dimensionValues[$index];
                    $dimensions[getDimensionFullName($dim_name)] = $dim_value;
                }
                foreach ($allDimensions as $dimension) {
                    if (!isset($dimensions[$dimension])) {
                        $dimensions[$dimension] = '';
                    }
                }

                foreach ($selected_tiers as $tier) {
                    $invoiceQty = optional($invoice_detail)->unit_quantity;
                    $qtyClmn = 'sku_qty' . $tier;
                    $unitCostClmn = 'unit_cost' . $tier;
                    $calculatedCostClmn = 'actual_cost' . $tier;
                    $qty = array_sum(json_decode($detail->$qtyClmn, true) ?: []);
                    $unitPrice = $detail->$unitCostClmn;
                    $calculatedUnitCost = $detail->$calculatedCostClmn;

                    if ($unitPrice == null || $unitPrice == 0 || $qty == null || $qty == 0) {
                        continue;
                    }

                    $singleData = array_merge([
                        'customer_id' => $customer_id,
                        // 'order_no' => $order_no.'_'.$tier,
                        // 'category' => $detail->category_type->name ?? '',
                        'product_name' => $detail->usOrderdelImg->img_name ?? '',
                        'material_name' => $detail->material->product_name ?? '',
                        'shipment_service' => $detail->shipmentService->service ?? '',
                        'turnaround_days' => $detail->time ?? '',
                        'area' => $detail->area,
                        'pantone_colors' => $detail->color,
                        'skus' => $detail->no_of_qty,
                        'finishes' => $finishes ?? '',
                        'quantity' => $qty,
                        // 'calculated_unit_cost' => $calculatedUnitCost,
                        'is_invoiced' => $invoiceQty == $qty ? 1 : 0,
                        'unit_price' => $unitPrice,
                    ], $dimensions);
                    if ($file_type->id == 1) {
                        $singleData['micron'] = $detail->thickness_micro;
                    }
                    $data[] = $singleData;
                }
            }
        }

        $file_type_name = strtolower(str_replace(' ', '_', $file_type->alt_name));

        return response()->streamDownload(function () use ($csvHeaders, $data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $csvHeaders);

            foreach ($data as $row) {
                $csvRow = [];
                foreach ($csvHeaders as $header) {
                    $value = $row[$header] ?? '';
                    $csvRow[] = is_array($value) ? json_encode($value) : ($value ?? '');
                }
                fputcsv($handle, $csvRow);
            }

            fclose($handle);
        }, 'quotes_export_' . $file_type_name . '_' . now()->format('Y_m_d_His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);

        // dd($data->last());

        // return Excel::download(new WidthsExport($data2), 'Guzzet Widths Count.xlsx');




        // ─── Excel Export ─────────────────────────────────────────────────────────
        $filename = 'widths_count_' . now()->format('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($products) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Product ID', 'Image Name', 'Width', 'Count']);

            foreach ($products as $product) {
                if (!property_exists($product, 'widths_count')) continue;

                arsort($product->widths_count); // sort by count desc

                foreach ($product->widths_count as $width => $count) {
                    fputcsv($handle, [
                        $product->id,
                        $product->img_name,
                        $width,
                        $count,
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);





        // Sort by count descending
        arsort($allWidthsCount);

        // Build CSV in memory and stream as Excel-compatible download
        $filename = 'widths_count_' . now()->format('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($allWidthsCount) {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, ['Width', 'Count']);

            // Data rows
            foreach ($allWidthsCount as $width => $count) {
                fputcsv($handle, [$width, $count]);
            }

            // Total row
            fputcsv($handle, ['TOTAL', array_sum($allWidthsCount)]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);



        dd(json_encode($allWidthsCount, true));
        dd($orders);
        dd($products);
        $a = zohoCliqSendTextMessageInChannel("O5692s462000004957001", "Hi");
        dd($invoices);
        $user = User::whereHas("roles", function ($q) {
            $q->where("name", "it_department");
        })->pluck("name");
        dd($user);
        foreach ($user as $user) {
            $user->sendSms("Hello", "Hello");
        }

        dd("done");
        $orders = UsCustomerOrder::where("new_status", 3)->whereYear('job_date', 2026)->orderBy("id", "desc")->get();
        foreach ($orders as $order) {
            $pendingOrder = UsCustomerOrder::where("inv_no", $order->inv_no)->where("new_status", 0)->first();
            if ($pendingOrder) {
                dd($order->ref_order_id);
            }
        }
        dd("done");
        $orderNos = $request->orderNo;
        $order = UsCustomerOrder::where("ref_order_id", $orderNos)->first();
        $orders = UsCustomerOrder::where("inv_no", $order->inv_no)->get();
        $allSets = [];
        foreach ($orders as $order) {
            $packingLists = UsOrderPackingList::where("order_id", "like", "%" . $order->id . "%")->get();
            $packingListLinks = [];
            foreach ($packingLists as $packingList) {
                $packingListLinks[] = "<a target='_blank' href='" . url("admin/us-order-packing-lists/{$packingList->id}/download_pdf") . "'>{$packingList->ref_no}</a>";
            }
            $packingListLinks = implode("<br>", $packingListLinks);
            $shipmentLinks = [];
            $shipments = UsShipmentTracking::forPackingLists($packingLists->pluck("id")->all())->get();
            foreach ($shipments as $shipment) {
                $shipmentLinks[] = "<a target='_blank' href='" . url("admin/us-shipment-tracking/{$shipment->tracking_number}") . "'>{$shipment->tracking_number}</a>";
            }
            $shipmentLinks = implode("<br>", $shipmentLinks);
            $allSets[] = implode("<br>", [
                "Order No: <a target='_blank' href='" . url("admin/portal-complete-orders/pdf/{$order->id}") . "'>{$order->ref_order_id}</a>",
                "Packing List: $packingListLinks",
                "Shipment: $shipmentLinks",

            ]);

            // $allSets[] = $set;
            // $links[$order->ref_order_id] = "<a target='_blank' href='".url("admin/orders/{$order->id}/view")."'>{$order->id}</a>";
        }

        // dd($allSets);
        $allSets = implode("<br><br><br><br>", $allSets);
        // return as html
        return response($allSets, 200)->header('Content-Type', 'text/html; charset=UTF-8');
        $order->order_Detail->each(function ($detail) {

            $detail->query_detail->each(function ($queryDetail) {
                $queryDetail->sku_all->each(function ($sku) {
                    $sku->ComponentName;
                });
            });
        });
        if ($request->db == 1) {
            return $this->downloadDBBackup($request);
        }
        $allOrderIds = [];
        $q = UsCustomerOrderLastest::whereHas("order_Detail", function ($q) {
            $q->where("type", 1)->where("image", 6);
        })->has("order_Detail", "=", 1)->where("status_order", 5)->orderBy("id", "desc")->pluck("id");
        dd($q);
        UsOrderPackingList::whereMonth("created_at", 3)
            ->whereYear("created_at", 2026)
            ->pluck("order_id")->map(function ($item) use (&$allOrderIds) {
                $allOrderIds = array_merge($allOrderIds, json_decode($item));
            })->flatten()->toArray();
        $invoiceDetailIds = UsCustomerOrder::where("new_status", 3)->whereIn("id", $allOrderIds)->pluck("invoice_detail_id")->unique()->toArray();
        $total = InvoiceDetail::whereIn("id", $invoiceDetailIds)->sum("line_total");

        dd($total, count($invoiceDetailIds));
        $orders = UsCustomerOrder::where("new_status", 3)
            ->whereMonth("job_date", 3)
            ->whereYear("job_date", 2026)
            ->get();
        foreach ($orders as $order) {
            $packingList->us_customer_order_id = $order->id;
            $packingList->save();
        }
        dd("done");
        $orderSkuIds = InvoicePlacedObject::pluck('order_sku_id')->unique()->filter()->values()->toArray();
        if ($request->ccc == 1) {
            $skus = OrderSkuName::whereNotNull("ComponentName")->whereNotIn('id', $orderSkuIds)->count();
            dd($skus);
        }
        $skus = OrderSkuName::whereNotNull("ComponentName")->whereNotIn('id', $orderSkuIds)->limit(1000)->get();
        $updates = [];

        foreach ($skus as $sku) {
            $componentName = $sku->ComponentName;
            InvoicePlacedObject::where("ComponentName", "like", "$componentName%")->pluck('id')->mapWithKeys(function ($item) use (&$updates, $sku) {
                $updates[$item] = $sku->id;
                return $updates;
            });
        }
        dd($updates);





        collect($updates)->chunk(1000)->each(function ($chunk) {

            $caseSql = "";
            $ids = [];

            foreach ($chunk as $id => $sku) {
                $caseSql .= "WHEN {$id} THEN '" . addslashes($sku) . "' ";
                $ids[] = $id;
            }

            $idsList = implode(',', $ids);

            $sql = "
                UPDATE invoice_placed_objects
                SET order_sku_id = CASE id
                    {$caseSql}
                END
                WHERE id IN ({$idsList})
            ";

            DB::statement($sql);
        });
        dd("done", count($updates));


        dd($data);
        foreach ($skus as $sku) {
            $componentName = $sku->ComponentName;
            $placedObjests = InvoicePlacedObject::where("order_no", $sku->order_id)
                ->where("ComponentName", "like", "$componentName%")->where("tier", $sku->tier)->get();
            dd($placedObjests);
        }
        dd($skus);
        $invoice = Invoice::whereHas("estimate_detail", function ($q) {
            $q->where("plan_name", "like", "%individual");
        })
            ->has("estimate_detail", ">", 1)->orderBy("id", "desc")->first();
        dd($invoice);
        // $colors = $this->detectColors(64402);
        // dd($colors);
        // $plan = ProjectCalculation::find(64402);
        // $xmlString = $plan->xml_text;

        // $xml = simplexml_load_string($xmlString);
        // dd($xml);

        // $imagePath = public_path('layout.png');

        // // get image size
        // [$imgWidth, $imgHeight] = getimagesize($imagePath);

        // // sheet size from XML
        // $sheetWidth = 1016;
        // $sheetHeight = 712;

        // $scaleX = $imgWidth / $sheetWidth;
        // $scaleY = $imgHeight / $sheetHeight;

        // $skuBoxes = [];

        // foreach ($xml->Layouts->Layout as $Layout) {
        //     foreach ($Layout->PlacedObject as $obj) {

        //         $sku = (string)$obj['ComponentName'];
        //         $width = (float)$obj['Width'];
        //         $height = (float)$obj['Height'];

        //         $ctm = explode(' ', (string)$obj->Placement['CTM']);

        //         $a = (float)$ctm[0];
        //         $d = (float)$ctm[3];
        //         $x = (float)$ctm[4];
        //         $y = (float)$ctm[5];

        //         // handle flipped objects
        //         if ($a == -1) {
        //             $x = $x - $width;
        //         }

        //         if ($d == -1) {
        //             $y = $y - $height;
        //         }

        //         // convert to pixels
        //         $px = $x * $scaleX;
        //         $py = $y * $scaleY;
        //         $pw = $width * $scaleX;
        //         $ph = $height * $scaleY;

        //         // FIX: image Y-axis is inverted
        //         $py = $imgHeight - ($py + $ph);

        //         $skuBoxes[$sku] = [
        //             (int)$px,
        //             (int)$py,
        //             (int)$pw,
        //             (int)$ph
        //         ];
        //     }
        // }
        // $skuNo = $request->sku ?? null;

        // $query = UsCustomerOrderLastest::whereHas("order_Detail", function ($q) use ($skuNo) {
        //     if ($skuNo) {
        //         $q->where("no_of_qty", $skuNo)->where('type', 1);
        //     } else {
        //         $q->where("no_of_qty", '>', 15)->where('type', 1);
        //     }
        // })->whereIn("status_order", [4, 5])->orderBy("id", "desc")->pluck('id');
        // $planIds = ProjectCalculation::whereIn("query_id", $query)->orderBy("query_id", "desc")->pluck('id', 'query_id')->map(function ($item) {
        //     return '<a target="_blank" href="' . url("admin/query-plans/$item/view-images") . '">------------------' . $item . '</a>';
        // })->implode('<br>');
        // return $planIds;
        // dd($planIds);
        // if ($request->ccc == 1) {
        //     $audit = Audit::where("auditable_type", "App\Models\UsCustomerOrder")
        //         ->whereJsonContains("new_values->new_status", 3)
        //         ->where("created_at", ">=", "2026-04-03 02:54:00")
        //         ->first();
        //     dd(@$audit->auditable_id);
        // }
        $queryIds = UsCustomerOrderLastest::where("created_at", ">=", "2025-06-03 03:44:44")->pluck('id');
        // dd($queryIds);
        $_detailIds = UsCustomerOrderLatestDetails::whereIn('us_customer_order_id', $queryIds)->where('type', 1)->pluck('id');

        $queryDetailSku = SkuName::whereNotNull("ComponentName")
            ->whereIn("query_detail_id", $_detailIds)
            ->get()->groupBy('query_detail_id');


        $queryDetailIds = InvoiceDetail::whereIn('query_detail_id', $queryDetailSku->keys())->pluck('query_detail_id', 'id');

        $invoiceDetailIds = UsCustomerOrder::where("new_status", "!=", 50)
            ->whereNotNull('invoice_detail_id')
            ->whereIn('invoice_detail_id', $queryDetailIds->keys())
            ->pluck('invoice_detail_id', 'id');
        $orderSkuNamesGroup = OrderSkuName::whereIn('order_id', $invoiceDetailIds->keys())->get()->groupBy('order_id');



        $selectedTiers = InvoiceDetail::whereIn('query_detail_id', $queryDetailSku->keys())->pluck('selectedtier', 'id');

        $updates = [];



        foreach ($orderSkuNamesGroup as $orderId => $orderSkuNames) {
            $invoiceDetailId = $invoiceDetailIds[$orderId];
            $selectedTier = $selectedTiers[$invoiceDetailId];
            $tierColumn = "tier" . $selectedTier;
            $detailsSkus = $queryDetailSku[$queryDetailIds[$invoiceDetailId]];
            if ($orderSkuNames->count() != $detailsSkus->count()) {
                dd("not equal", $orderSkuNames, $detailsSkus);
            }
            $_ignoreDetailIds = [];
            foreach ($orderSkuNames as $keySku => $orderSku) {
                $originalQty = $orderSku->qty;
                $qty = $orderSku->qty;
                if ($qty >= 5100) {
                    $qty = $qty - 100;
                } elseif ($qty < 52) {
                    $qty = $qty - 1;
                } else {
                    $qty = $qty / 1.02;
                }
                $qty = ceil($qty);


                $detailSku = $detailsSkus->whereNotIn("id", $_ignoreDetailIds)->whereIn($tierColumn, [$qty, $originalQty])->first();
                if (!$detailSku) {
                    dd("issue: detail sku not found", $orderSku, $qty, $tierColumn, $detailsSkus, $_ignoreDetailIds);
                }
                $_ignoreDetailIds[] = $detailSku->id;
                $updates[$orderSku->id] = $detailSku->ComponentName;
            }
        }

        collect($updates)->chunk(1000)->each(function ($chunk) {

            $caseSql = "";
            $ids = [];

            foreach ($chunk as $id => $sku) {
                $caseSql .= "WHEN {$id} THEN '" . addslashes($sku) . "' ";
                $ids[] = $id;
            }

            $idsList = implode(',', $ids);

            $sql = "
                UPDATE order_sku_names
                SET ComponentName = CASE id
                    {$caseSql}
                END
                WHERE id IN ({$idsList})
            ";

            DB::statement($sql);
        });
        dd("done");






        $ids = array_keys($updates);
        // dd($ids);

        $caseStatements = '';
        foreach ($updates as $id => $value) {
            $value = addslashes($value); // prevent SQL break
            $caseStatements .= "WHEN {$id} THEN '{$value}' ";
        }

        $idsString = implode(',', $ids);
        // dd($caseStatements, $idsString);

        DB::statement("
        UPDATE us_customer_order_latest_details
        SET sku_name = CASE id
            {$caseStatements}
        END
        WHERE id IN ({$idsString})
    ");


        dd("all ok");

        //update all in one go
        UsCustomerOrderLatestDetails::whereIn('id', $updates->keys())->update(['sku_name' => json_encode($updates)]);
        dd($updates);

        $invoice = Invoice::find(30002);
        foreach ($invoice->estimate_detail as $detail) {

            $sampleData = $detail->query_detail->sku_all->pluck('ComponentName', 'id')->toArray();



            $planName = $detail->plan_name;
            $plan = InvoicePlan::where('plan_method', $planName)->where("invoice_id", $invoice->id)->where("tier", $detail->selectedtier)->first();
            $layouts = $plan->layouts;
            $placedObjects = InvoicePlacedObject::whereIn('xml_layout_id', $layouts->pluck('id')->toArray())->where("invoice_id", $invoice->id)->get();
            $d2 = $placedObjects->pluck('ComponentName', 'sku_id')->toArray();
            dd($sampleData, $d2);
            $orderSkus = OrderSkuName::where('order_id', 11313)->get();
            dd($placedObjects, $orderSkus);
            dd($plan, $detail->selectedtier);
            dd($detail);
            $xmlLayouts = XmlLayout::where('query_id', $detail->query_id)->pluck('id')->toArray();
            $xmlPlacedObjects = XmlPlacedObject::whereIn('xml_layout_id', $xmlLayouts)->pluck('id')->toArray();
            dd($xmlPlacedObjects);
        }










        $fadexService = app(UpsTrackingService::class);
        $result = $fadexService->track("1Z621V950417231262");
        dd($result, "kokokoko");



        $shipment = UsShipmentTracking::whereNull('delivery_date')
            ->where('status', 3)
            ->whereRaw('created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)')
            ->get();
        $requetIds = $request->ids ?? "";
        $errorIds = explode(",", $requetIds);
        foreach ($shipment as $shipment) {
            if ($shipment->type == "fadex") {
                $response = json_decode($shipment->json);
                $shipmentEvents = @$response->shipment_events;
                if (!$shipmentEvents) {
                    if (in_array($shipment->tracking_number, $errorIds)) {
                        continue;
                    }
                    dd($shipment);
                }
                $filterDeliveredEvents = array_filter($shipmentEvents, function ($event) {
                    return $event->derived_status == "Delivered";
                });
                if (count($filterDeliveredEvents) > 0) {
                    DB::table('us_shipment_tracking')->where('id', $shipment->id)->update([
                        'delivery_date' => date('Y-m-d H:i:s', strtotime($filterDeliveredEvents[0]->date)),
                    ]);
                    continue;
                }
            } else if ($shipment->type == "ups") {
                $response = json_decode($shipment->json);

                if (!$response) {

                    $result = $fadexService->track($shipment->tracking_number);
                    dd($result);
                } else {
                    dd("response found", $response, $shipment);
                }
            }
            dd($shipment);
        }
        dd("ok");
        if ($shipment && $shipment->delivery_date) {
            DB::table('us_customer_order')->where('id', $order->id)->update([
                'delivery_date' => $shipment->delivery_date,
            ]);
        } else {
            dd($order, $packingLists, $shipment);
        }

        $orders = UsCustomerOrder::where('is_delivered', 1)->whereNull('delivery_date')->orderBy('id', 'desc')->get();
        foreach ($orders as $order) {
            $packingLists = UsOrderPackingList::where('order_id', 'like', '%' . $order->id . '%')->pluck('id')->toArray();
            $shipment = UsShipmentTracking::forPackingLists($packingLists)->first();
            if ($shipment && $shipment->delivery_date) {
                DB::table('us_customer_order')->where('id', $order->id)->update([
                    'delivery_date' => $shipment->delivery_date,
                ]);
            } else {
                dd($order, $packingLists, $shipment);
            }
        }
        dd("done");
        $approvedIds = UsCustomerOrderLatestDetails::whereHas('main', function ($q) {
            $q->whereIn('status_order', [2, 3, 4, 5]);
        })
            ->whereHas("all_finishing", function ($q) {
                $q->where("finishing_id", 48);
            })
            // ->whereHas("all_finishing", function ($q) {
            //     $q->whereIn("finishing_id", [16, 239, 295]);
            // })
            ->whereHas("material", function ($q) {
                $q->where("carrugated", 1);
            })
            ->first('us_customer_order_id');
        dd($approvedIds);

        $detailId = 19782;
        $controllerL = app(UsCustomerOrderControllerl::class);
        // $reqObject = (object)["dieline_proceed" => 1];
        // $result = $controllerL->dielineProceedFunctionality($reqObject, $order_taking->id);

        $usaPricing = $controllerL->newdevelopment(12663, 1);
        $bestPlan = $usaPricing->best_plans[$detailId][0][0];
        $pricing_data = $usaPricing->pricing_data[$detailId][$bestPlan];
        $query_detail = UsCustomerOrderLatestDetails::find($detailId);
        $qty = array_sum(json_decode($query_detail->sku_qty1));

        $shipment_cost = $pricing_data['shipment_cost'][0];
        $product_cost = $pricing_data['product_cost'][0];
        $totalPrice = $shipment_cost + $product_cost;



        $percentage = getPercentageOfPrice($totalPrice);
        $totalPrice = getPercentagePrice($totalPrice, $percentage);

        $cal_cunit_cost = $totalPrice / $qty;

        // $query = UsCustomerOrderLastest::whereHas("order_Detail", function ($q) {
        //     $q->where('image', 6);
        // })
        // ->whereHas("order_Detail", function ($q) {
        //     $q->where('image', 47);
        // })
        // ->whereHas("order_Detail", function ($q) {
        //     $q->where('image', 166);
        // })
        // ->orderBy('id', 'desc')

        // ->pluck('id');

        //get a query which have maximum version 

        if ($request->versions == 1) {
            \App\Jobs\MakeQuoteVersionsJob::dispatch();
            dd("done");
        }
        $query = DB::table('quote_versions')->select('query_detail_id', DB::raw('COUNT(*) as total'))->groupBy('query_detail_id')->orderBy('total', 'desc')->limit(100)->get()->sortByDesc('query_detail_id');
        dd($query);
        dd('$changings');
        foreach ($a as $item) {
            foreach ($item as $key => $value) {
                if ($value != "") {
                    $changings[$key] = $value;
                }
            }
        }
        dd($changings);

        \App\Jobs\MakeQuoteVersionsJob::dispatch();
        $importResult = "ok";
        dd($importResult); // e.g. ['success' => true, 'message' => 'Import completed.', 'inserted' => 123456]
        $data = $this->readQuoteVersionsFromFile();
        dd(count($data));
        dd("done");
        foreach ($columns as $column) {
            $a = UsCustomerOrderLatestDetails::where($column, null)->count();
            dd($column, $a);
        }
        dd($columns);
        $detailIds = UsCustomerOrderLatestDetails::withTrashed()->count();
        dd($a, $detailIds);

        $tokenlogss = getFCMTokensFromUserIds([54]);
        $a = sendFCMNotification("updateQueryStatus", "Test Body", $tokens);
        dd($a);

        dd($tokens);
        $url = URL::temporarySignedRoute(
            'pdf.approve.view',
            now()->addMinutes(2), // expires
            ['serial' => "CFFJC697BF6B6766379R3053G459620260130"]
        );

        dd($url);




        return view("vendor.voyager.simple");



        $invoice_ids = Invoice::where("customer_id", 1283)->whereYear("created_at", 2025)->pluck("id")->toArray();
        InvoiceWeeklyPoDetail::whereIn("invoice_id", $invoice_ids)->delete();
        dd("done");


        $details =  InvoiceDetail::whereHas("invoice_main", function ($q) {
            $q->where("odoo_id", "!=", null)->where("status", 2)->whereYear("created_at", 2025);
        })->whereNotIn("invoice_id", $invoice_ids)->sum("line_total");
        dump("detailsTotal: $details");

        $poTotal = InvoiceWeeklyPoDetail::sum("line_total");
        dump("poTotal: $poTotal");
        $detailsTotal = ($details - $discounts) * 0.75;
        dd("detailsTotalAfterCalculation: $detailsTotal");


        // Schema::create('invoice_weekly_pos', function (Blueprint $table) {
        //     $table->id();
        //     $table->integer('year');
        //     $table->integer('week_number');
        //     $table->date('week_start_date'); // 2025-01-01
        //     $table->date('week_end_date'); // 2025-01-07
        //     $table->date('date'); // 2025-01-07
        //     $table->timestamps();
        // });

        // Schema::create('invoice_weekly_po_details', function (Blueprint $table) {
        //     $table->id();
        //     $table->integer('invoice_weekly_po_id');
        //     $table->date('date');
        //     $table->integer('invoice_id')->nullable();
        //     $table->integer('detail_id')->nullable();
        //     $table->integer('type')->nullable();
        //     $table->string('detail')->nullable();
        //     $table->integer('unit_cost')->nullable();
        //     $table->integer('qty')->nullable();
        //     $table->integer('line_total')->nullable();
        //     $table->timestamps();
        // });

        dd("done");















        dd($request->ip());
        $this->updatePasswordPdf();
        dd("done");
        $dates = [
            "January to June" => ["2025-01-01 00:00:00", "2025-06-30 23:59:59"],
            "July to December" => ["2025-07-01 00:00:00", "2025-12-31 23:59:59"],
        ];
        $result = [];
        foreach ($dates as $label => $dateRange) {
            $invoices = Invoice::whereHas("querymain", function ($q) {
                $q->where("tags", 1);
            })->with("estimate_detail")->whereBetween("date", $dateRange)->where("status", 2)->orderBy('id', 'desc')->get();
            $total = 0;
            foreach ($invoices as $invoice) {
                foreach ($invoice->estimate_detail as $detail) {
                    $selectedTier = $detail->selectedtier;
                    $json = json_decode($detail->json, true);
                    if (!$json) {
                        dd($detail);
                    }
                    $qty = array_sum(json_decode($json['sku_qty' . $selectedTier]));
                    $cost = $json['actual_cost' . $selectedTier];
                    $total += $cost * $qty;
                }
            }
            $result[$label] = $total;
        }

        dd("done", $a);
        if ($request->db == 1) {
            return $this->downloadDBBackup($request);
        }
        $invoices = UsEstimateInvoice::where('status', '!=', 1)->whereNotIn('po_num', ['merge', 'manual'])->orderBy('id', 'desc')->get()->groupBy('po_num');
        foreach ($invoices as $po_num => $invoices) {
            if ($invoices->count() > 1) {
                dump($invoices->pluck('sale_person', 'id')->toArray());
            }
        }
        dd("all ok");
        dd($invoices);
        dd("done");
        $query = UsCustomerOrderLastest::find(12658);
        dd($query->order_Detail->first());

        $order = UsCustomerOrder::find(9006);
        dd($order->plan);
        //        $Materials = UsOrderMaterial::where("type",1)->get();
        //        dd($Materials);
        //        if ($request->reset == 1) {
        //            $this->resetZohoQuoteAllIds();
        //        }
        //        if ($request->dd == 1) {
        //            $results = DB::table("us_customer_order_latests")->select('zoho_ref_id', DB::raw('COUNT(*) as total'))
        //                ->where('zoho_ref_id', "!=", null)
        //                ->groupBy('zoho_ref_id')
        //                ->having('total', '>', 1)
        //                ->first();
        //            dd($results);
        //        }
        //        if ($request->sync == 1) {
        //            $this->zohoEstimateService->syncQuoteInZoho();
        //        }
        //        $zipperMap = [
        //            'Standard Zipper'           => 'Ordinary zipper 13mm-PPE | 224',
        //            'CR Zipper'                 => 'Child lock-27mm. No cutting line | 226',
        //            'CR Zipper (Grip & Pull)'   => 'Child lock-30MM. Three-sided clamp type | 234',
        //            'Powder Proof Zipper'       => 'Powder zipper - antistatic | 228',
        //            'Easy Tear Open Zipper'     => 'PE tear zipper-22MM | 225',
        //            'Slider Zipper'             => 'Slider zipper 30mm-no break | 230',
        //        ];
        //        foreach ($zipperMap as $name => $detail){
        //            $detail = explode("|", $detail);
        //            $_name = $detail[0];
        //            $id = $detail[1];
        //            $finish = FinishingOption::where("file_type",1)->where("name",$name)->first();
        //            if ($finish) {
        //                $finish->china_name = $_name;
        //                $finish->china_id = $id;
        //                $finish->save();
        //
        //            }
        //        }
        //        dd("okk");
        //        $product  = UsCustomerOrderImg::with("options")->find(26);
        //        $finishing = $product->options->groupBy("finishing_attribute");
        //        $data = [];
        //        $attributes = FinishingAttribute::pluck("name","id")->toArray();
        ////        dd($attributes);
        //        foreach ($finishing as $attr_id => $finishes) {
        //            $attr = $attributes[$attr_id];
        //            $data[$attr] = $finishes->pluck("name","id")->toArray();
        //
        //        }
        //        dump(json_encode($data));
        //        $product  = UsCustomerOrderImg::with("options")->find(36);
        //        $finishing = $product->options->groupBy("finishing_attribute");
        //        $data = [];
        //        $attributes = FinishingAttribute::pluck("name","id")->toArray();
        ////        dd($attributes);
        //        foreach ($finishing as $attr_id => $finishes) {
        //            $attr = $attributes[$attr_id];
        //            $data[$attr] = $finishes->pluck("name","id")->toArray();
        //
        //        }
        //  $invoices = Invoice::where("po_num", "merge")->where("status", 1)->get();
        //        foreach ($invoices as $parentInvoice) {
        //            $parentInvoice->delete_status = 3;
        //            $parentInvoice->save();
        //        }
        //        dd("kokokokokoko");

        dd("fetched", "huhuh");
        //        $materialsNames = [
        //            'PET'   => 'PET-12',
        //            'VMPET' => 'VMPET',
        //            'PE'    => '普通PE',
        //            'AL'    => 'AL',
        //            'Paper' => 'paper',
        //        ];
        //        $materials = MaterialLayer::all();
        //        foreach ($materials as $material) {
        //            foreach([1,2,3] as $i){
        //                $layerColumn = "layer_$i";
        //                $layer = $material->$layerColumn;
        //                if($layer){
        //                    $materialColumn = "material_$i";
        //                    $thicknessColumn = "thickness_$i";
        //                    $material->$materialColumn = $materialsNames[$layer];
        //                    $material->$thicknessColumn = $layer == "PE" ? 98 : 12;
        //
        //                }
        //            }
        //            $material->save();
        //
        //        }
        //        dd("done");

        //        if ($request->sync == 1) {
        //            DB::table("us_customer_order_latests")->where("zoho_sync", 0)->update(["zoho_sync" => 1]);
        //        }
        $results1 = DB::table("us_estimate_invoice")->select('zoho_ref_id', DB::raw('COUNT(*) as total'))
            ->groupBy('zoho_ref_id')
            ->having('total', '>', 1)
            ->get();
        $results = DB::table("us_customer_order_latests")->select('zoho_ref_id', DB::raw('COUNT(*) as total'))
            ->groupBy('zoho_ref_id')
            ->having('total', '>', 1)
            ->get();
        //        if ($request->dd == 1) {
        dd($results);
        //        }

        foreach ($results as $result) {
            if ($result->zoho_ref_id) {
                $record = DB::table("us_customer_order_latests")->where('zoho_ref_id', $result->zoho_ref_id)->first();
                $others = DB::table("us_customer_order_latests")->where('zoho_ref_id', $result->zoho_ref_id)->where("id", "!=", $record->id)->get();
                foreach ($others as $other) {
                    DB::table("us_customer_order_latest_details")->where('us_customer_order_id', $other->id)->update(["zoho_ref_id" => null]);
                    DB::table("us_customer_order_latests")->where("id", $other->id)->update(["zoho_ref_id" => null, "zoho_sync" => 3]);
                }
            }
        }

        foreach ($results1 as $result) {
            if ($result->zoho_ref_id) {
                $record = DB::table("us_estimate_invoice")->where('zoho_ref_id', $result->zoho_ref_id)->first();
                $others = DB::table("us_estimate_invoice")->where('zoho_ref_id', $result->zoho_ref_id)->where("id", "!=", $record->id)->get();
                foreach ($others as $other) {
                    DB::table("us_estimate_invoice")->where("id", $other->id)->update(["zoho_ref_id" => null]);
                }
            }
        }
        dd("all ok");
        $a = $this->zohoEstimateService->show("6374650000001815201");
        dd($a);
        $queries = UsCustomerOrderLastest::whereHas("order_Detail", function ($q) {
            $q->where("type", 1);
        })->where("status_order", ">", 2)->orderBy("id", "DESC")->limit(100)->get();
        $prices = [];

        foreach ($queries as $query) {
            dd($query);
            //            $prices[]
        }
        dd($prices);
        //        $queries = UsCustomerOrderLastest::with("estimate_invoices")->get();
        //        foreach ($queries as $query) {
        //            foreach ($query->estimate_invoices as $invoice) {
        //                if($invoice->status == 1){
        //                    $invoice->extra = 1;
        //                    $invoice->save();
        //                }
        ////                dd($invoice->status);
        //            }
        ////            dd($query);
        //        }
        //        $data = json_decode($data,true);
        //        foreach($data as $row){
        //            $record = new HpIndigoPricing();
        //            $record->min = $row["min"];
        //            $record->max = $row["max"];
        //            $record->material = $row["material"];
        //            $record->color = $row["color"];
        //            $record->price = $row["price"];
        //            $record->starting_price = 0;
        //            $record->type = "printing";
        //            $record->machine_id = 23;
        //            $record->save();
        //            dd($record);
        ////            dd($row);
        //        }

        //        $estimate = UsEstimateInvoice::where("zoho_ref_id","!=",null)->orderBy("id", "DESC")->first();
        ////        dd($estimate);
        //        $data = $this->zohoEstimateService->show($estimate->zoho_ref_id);
        //        dd($data);
        //        $data = $this->zohoEstimateService->show("6374650000008786184");
        //        dd($data);

        //        $queriesChunk = UsCustomerOrderLastest::with("order_Detail")->where("zoho_ref_id", "!=", null)->limit(3)->get()->chunk(2);
        //        foreach ($queriesChunk as $queries) {
        //            $ids = implode(',', $queries->pluck('zoho_ref_id')->toArray());
        //            $ids = "?ids=" . $ids;
        //            $param = $ids."&include_child=true&fields=Quoted_Items,REF_ID";
        //            $data = $this->zohoEstimateService->index($param);
        //            $data = @$data['data'];
        //            if($data){
        //                dump(count($data));
        //
        //                foreach ($data as $key => $row) {
        //                    dd($row);
        //
        //                }
        //            }
        //            dd($data, "ok111");
        //
        //        }
        //        $ids = "6374650000001815201,6374650000001815222";
        //        $ids = "?ids=".$ids;
        //
        //        $data= $this->zohoEstimateService->index($ids);
        //        dd($data,"ok");

        //        $estimate = UsEstimateInvoice::with("estimate_detail")->where("zoho_ref_id","6374650000001815378")->first();
        ////dumr
        //        $a = $this->zohoEstimateService->createAndUpdateEstimateInvoice($estimate->po_num);
        $data =
            //        $ids = ["426","386","427","425","422","428","437","430","437","436","441","447","448","434","424","450","336","471","400","362","442","485","394","473","477","479","492","488","468","493","462","488","459","507","494","494","514","394","394","496","516","520","522","458","475","448","517","529","526","439","458","535","539","535","502","519","530","544","525","540","544","525","543","538","551","549","528","557","497","567","575","572","564","465","579","562","579","581","570","342","578","521","570","528","590","594","588","573","597","599","361","586","605","424","563","433","585","613","596","618"];


            dd("done");
        foreach ($queries as $query) {
        }
        //        dd($estimate,$a,$a["data"]);
        $invoices = UsEstimateInvoice::with("querymain", "estimate_detail.query_detail")->where("zoho_ref_id", "!=", null)
            ->whereHas("querymain", function ($query) {
                $query->where("zoho_ref_id", null);
            })
            //            ->count();
            //        dd($invoices);
            ->limit(100)->get();
        foreach ($invoices as $invoice) {
            $query = $invoice->querymain;
            $query->zoho_ref_id = $invoice->zoho_ref_id;
            $query->save();
            //            foreach ($invoice->estimate_detail as $key => $estimate_detail) {
            //                $queryDetail = $estimate_detail->query_detail;
            //                if($queryDetail){
            //                    $queryDetail->zoho_ref_id = $invoice->zoho_ref_id;
            //                    $queryDetail->save();
            //                }else{
            //                    dd($query);
            //                }
            //            }
        }

        dd("done", $invoices->pluck("po_num")->toJson());

        $query = UsCustomerOrderLastest::where("status_order", 5)->orderBy("id", "DESC")->first();
        $this->zohoEstimateService->createAndUpdateEstimateInvoice($query->id);
        dd("all done");
        //        $pdf = Pdf::orderBy("id", "DESC")->first();
        //        getDxfFile($pdf);
        //        dd("oj");
        ////        $query = UsCustomerOrderLastest::find(9011);
        //        $query = UsCustomerOrderLastest::with("order_Detail")->find(8962);
        ////        $query = UsCustomerOrderLastest::with("order_Detail")->find(8516);
        //        $layouts = XmlLayout::where("query_id",$query->id)->where("image","like","%_individual%");
        //        $area = [];
        //
        //        foreach($query->order_Detail as $detail){
        //            $orderNo = $detail->order_no;
        //            $layout = (clone $layouts)->whereHas("placedObjects",function($q) use ($orderNo){
        //                $q->where("order_no",$orderNo);
        //            })->first();
        ////            $layout
        //            $area[] = $layout->calculate_area_per_station;
        //        }
        //        dd($area);
        //        foreach($query->plans as $plan){
        //            $layout = $plan->layouts->first();
        ////            $placedObjects =
        //            dd($plan,$layout,$layout->calculate_area_per_station);
        //
        //            foreach($query->order_Detail as $detail) {
        //                $placedObjects = $detail->xmlPlacedObjects;
        //                dd($detail,$plan->id,$placedObjects);
        //            }
        //        }
        //        $data = [
        //            "STRAIGHT TUCK BOX" => ["id" => "becf-20401", "material" => "1"],
        //            "REVERSE TUCK BOX" => ["id" => "becf-20101", "material" => "1"],
        //            "Display Box Snap Lock" => ["id" => "becf-12e0d", "material" => "0.5"],
        //            "Tuck Box with Auto Lock" => ["id" => "becf-11001", "material" => "0.5"],
        //            "Display Box Auto Lock" => ["id" => "becf-12d16", "material" => "0.5"],
        //            "TUCK-IN (SEAL END BOX)" => ["id" => "becf-11d01", "material" => "0.5"],
        //            "seal end box" => ["id" => "becf-11d01", "material" => "0.5"],
        //            "Dispenser Box" => ["id" => "becf-11e03", "material" => "0.5"],
        //            "Bakery Box" => ["id" => "becf-12001", "material" => "0.5"],
        //            "HANG TAB TUCK IN BOX" => ["id" => "becf-11010", "material" => "0.5"],
        //            "Hangtab Card" => ["id" => "becf-12701", "material" => "0.5"],
        //            "HANG TAB (WITH BLISTER)" => ["id" => "becf-12706", "material" => "0.5"],
        //            "Mailer Box" => ["id" => "becf-21701", "material" => "1"],
        //            "Pillow Box" => ["id" => "becf-12105", "material" => "0.5"],
        //            "Pizza Box" => ["id" => "becf-21711", "material" => "1"],
        //        ];
        //

        //        $data_lower = array_change_key_case($data, CASE_LOWER);
        //
        //        $imgNames = array_keys($data_lower);
        //
        //        $images = UsCustomerOrderImg::whereIn(\DB::raw('LOWER(img_name)'), $imgNames)
        //            ->where('status', 1)
        //            ->where('type', 2)
        //            ->get();
        ////        dd($images);
        //
        //        foreach($images as $image) {
        //            $row = $data_lower[strtolower($image->img_name)];
        //            $image->dieline_id = $row["id"];
        //            $image->material = $row["material"];
        //            $image->save();
        //            unset($data_lower[strtolower($image->img_name)]);
        ////            dd(@$id,$data_lower);
        //        }
        //        dd($data_lower);
        //        dd($data);
        //        $response = Http::asForm()->post("https://accounts.zoho.com/oauth/v2/token", [
        //            'grant_type' => 'authorization_code',
        //            'client_id' => '1000.3KDNXKIJZBOS425WLUD58KKMQJT29T',
        //            'client_secret' => 'f7b8ba564e8426a57809d4652332ea57f5efb41d25',
        //            'redirect_uri' => 'https://erp.print247.us/api/zoho-token',
        //            'code' => '1000.10d69224229c73e913041e59ab3df131.db2b94a3f8aca63a62a54281a746eaa1',
        //        ]);
        //
        //        $data = $response->json();
        //        dd($data);

        //            $this->zohoEstimateService->createEstimateInvoiceFromQuote(8516);
        //        dd("ok");
        //
        //        if($request->sync_hp_indigo_prices == 1){
        //            printingMachinePricesForBoxes();
        //        }
        //        return view("vendor.voyager.simple");


        dd('I Love You 💋💋💋💋💋');
    }

    function sms_view2(Request $request)
    {

        \Log::info($request->all());
        //
        //        $a = $this->zohoInvoiceService->index();
        //        dd($a);


    }


    function isSubArray($needle, $haystack)
    {
        foreach ($haystack as $subarray) {
            if (count(array_diff($needle, $subarray)) === 0) {
                return true;
            }
        }

        return false;
    }

    function get_twilio_client(Request $request, $number)
    {
        $all_messages = [];
        $user_id = Auth::user()->id;
        if (Auth::user()->hasRole('admin')) {
            $user_id = $request->caller_id;
        }
        $twimil = DB::table('twilio_twimil_apps')->select('number')->where('user_id', $user_id)->first();
        $caller_id = $twimil->number;
        $portal_number = str_replace('+', '', $caller_id);
        $contact = DB::table('twilio_contacts')->select('id', 'is_whatsapp')->where('number', $number)->where('user_id', $user_id)->first();
        if ($request->screen == 'chat') {
            $conversation_table = DB::table('twilio_conversations');
            $get_query = clone $conversation_table;
            $conversation = $get_query->select('id')->where('portal_number', $portal_number)->where('customer_number', $number)->where('contact_id', $contact->id)->first();
            if ($conversation) {
                $conversation_table->where('portal_number', $portal_number)->where('customer_number', $number)->where('contact_id', $contact->id)->update(['count' => 0]);
                $all_messages = $this->getMessagesAgainstConversation($conversation->id);
                //                dd($all_messages);
                usort($all_messages, function ($a, $b) {
                    return $a->dateSent - $b->dateSent;
                });
            }
            $call_logs = [];
            if ($conversation) {
                $call_logs = $this->getCallsAgainstConversation($conversation->id);
                usort($call_logs, function ($a, $b) {
                    return $a->time - $b->time;
                });
            }
            $response = ['messages' => $all_messages, 'calls' => $call_logs];
        } else {
            $show_template = 1;
            $is_whatsapp = $contact->is_whatsapp;
            if ($is_whatsapp == 0) {
                $client = new GuzzleClient();
                $response = $client->get("http://whatsapi.co.uk/api/checkNumberStatus/print247/$number/ddd7547c6c757ad9882375e0fdc7e2b8");
                $status = $response->getStatusCode();
                if ($status == 200) {
                    $body = json_decode($response->getBody(), true);
                    if ($body['result']['numberExists']) {
                        DB::table('twilio_contacts')->where('number', $number)->where('user_id', $user_id)->update(['is_whatsapp' => 1]);
                        $is_whatsapp = 1;
                    }
                }
            }
            if ($is_whatsapp == 1) {
                $conversation_table = DB::table('twilio_whatsapp_conversations');
                $get_query = clone $conversation_table;
                $conversation = $get_query->select('id')->where('portal_number', $portal_number)->where('customer_number', $number)->where('contact_id', $contact->id)->first();
                if ($conversation) {
                    $conversation_table->where('portal_number', $portal_number)->where('customer_number', $number)->where('contact_id', $contact->id)->update(['count' => 0]);
                    $all_messages = $this->getWhatsappAgainstConversation($conversation->id);
                    if (!empty($all_messages['Today'])) {
                        $a = array_column($all_messages['Today'], 'direction');
                        if (in_array('inbound', $a)) {
                            $show_template = 0;
                        }
                    } else {
                        if (!empty($all_messages['Yesterday'])) {
                            $t1 = time();
                            $reverse = array_reverse($all_messages['Yesterday']);
                            foreach ($reverse as $value) {
                                if ($value->direction == 'inbound') {
                                    $t2 = $value->dateSent;
                                    $time_difference = abs($t1 - $t2);
                                    if ($time_difference < 86400) {
                                        $show_template = 0;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $response = ['whatsapp' => $all_messages, 'show_template' => $show_template, 'is_whatsapp' => $is_whatsapp];
        }
        return response()->json($response);
    }

    function add_twilio_contact(Request $request)
    {
        $user_id = Auth::user()->id;
        if (Auth::user()->hasRole('admin')) {
            $user_id = $request->user_id;
        }
        $contact['user_id'] = $user_id;
        $contact['number'] = $request->number;
        $contact['name'] = $request->name;
        return response()->json($this->saveAndUpdateContact($contact));
    }

    function send_message(Request $request)
    {
        $to = $request->to;
        $body = $request->body;
        $media_type = null;
        $file = @$request->file;
        $type = null;
        if ($file) {
            $type = 'media';
            $media_type = 'image/jpg';
        }
        if (!empty($to)) {
            $user_id = Auth::user()->id;
            if (Auth::user()->hasRole('admin')) {
                $user_id = $request->from;
            }
            $twimil = TwilioTwimilApp::where('user_id', $user_id)->first();
            $caller_id = $twimil->number;
            $twilio_number = str_replace('+', '', $caller_id);

            $message = $this->sendTwilioMessage('sms', $to, $twilio_number, $body, $file);

            if ($message) {
                $dateSent = $message->dateCreated->getTimestamp();
                $date = $message->dateCreated->format('Y-m-d');
                $this->saveMessage($user_id, $twilio_number, $to, $message->sid, $body, 'outbound-api', $date, $dateSent, $type, $file, $media_type);
                return true;
            }
        }
        return false;
    }

    function webhook_sms(Request $request)
    {
        $type = $media = $media_type = null;
        $body = $request->Body;
        if (!empty($request->NumMedia) && $request->NumMedia > 0) {
            $type = 'media';
            $media = $request->MediaUrl0;
            $media_type = $request->MediaContentType0;
        }
        $from = str_replace('+', '', $request->From);
        $to = str_replace('+', '', $request->To);
        $twimil_app = TwilioTwimilApp::where('number', $to)->first();
        $user_id = $twimil_app->user_id;
        $last_id = TwilioContact::max('id');
        $request->merge(['contact_id' => $last_id + 1]);
        event(new ReceiveSMSEvent($request->all(), $user_id));
        $dateSent = time();
        $date = date('Y-m-d');
        $message = $this->saveMessage($user_id, $to, $from, $request->MessageSid, $body, 'inbound', $date, $dateSent, $type, $media, $media_type);
        $title = 'New Message from ' . $message['customer_name'];
        $link = url('/admin/twilio-calls?number=' . $from);

        $image = asset('notification/sms.png');
        $this->sendNotification($title, $body, $image, "single", $link, $user_id);
    }

    function whatsapp_webhook_sms(Request $request)
    {
        $customer_number = str_replace('whatsapp:+', '', $request->From);
        $portal_number = str_replace('whatsapp:+', '', $request->To);
        $body = $request->Body;
        $type = 'text';
        if ($request->NumMedia > 0) {
            $type = 'media';
            if (strpos($request->MediaContentType0, "audio") !== false) {
                $type = 'audio';
            }
        }
        $event = ['To' => $portal_number, 'From' => $customer_number, 'Body' => $body, 'is_whatsapp' => 1, 'type' => $type, 'file' => @$request->MediaUrl0];

        $twimil_app = TwilioTwimilApp::where('number', $portal_number)->first();
        if (!$twimil_app) {
            return false;
        }
        $user_id = $twimil_app->user_id;
        event(new ReceiveSMSEvent($event, $user_id));
        $sid = $request->SmsSid;
        $status = $request->SmsStatus;
        $direction = 'inbound';
        if ($status == 'received') {
            $file = @$request->MediaUrl0;
            $media_type = @$request->MediaContentType0;
            if ($media_type) {
                $parts = explode('/', $media_type);
                if (count($parts) === 2) {
                    $media_type = $parts[1];
                }
            }
            $message_log = $this->getMessage_log($customer_number, $user_id, $portal_number, $body, $direction, $sid, $status);
            $message_log->file = $file;
            $message_log->type = $type;
            $message_log->media_type = $media_type;
            $message_log->dateSent = time();
            $message_log->save();
        }
        return true;
    }

    function whatsapp_webhook_sms_status(Request $request)
    {
        $from = str_replace('whatsapp:+', '', $request->From);
        $to = str_replace('whatsapp:+', '', $request->To);
        $sid = $request->SmsSid;
        $status = $request->SmsStatus;
        if ($status == 'received' || $status == 'sent') {
            if ($status == 'sent') {
                $direction = 'outbound-api';
                $customer_number = $to;
                $portal_number = $from;
            } else {
                $direction = 'inbound';
                $customer_number = $from;
                $portal_number = $to;
            }
            $log = TwilioMessagesLog::where('sid', $sid)->first();
            if (!$log) {
                $type = 'text';
                $body = $request->Body;
                $twimil_app = TwilioTwimilApp::where('number', $to)->first();
                if (!$twimil_app) {
                    return false;
                }
                $user_id = $twimil_app->user_id;
                $message_log = $this->getMessage_log($customer_number, $user_id, $portal_number, $body, $direction, $sid, $status);
                $message_log->type = $type;
                $message_log->dateSent = time();
                $message_log->save();
            }
        } else {
            DB::table('twilio_whatsapp_messages_logs')->where('sid', $sid)->update(['status' => $status]);
        }
        return true;
    }


    function update_count($number)
    {
        $conversation = TwilioConversation::where('customer_number', $number)->first();
        $conversation->count = 0;
        $conversation->save();
        return true;
    }

    function updateCallStatus(Request $request)
    {
        $from = str_replace('+', '', $request->from);
        $user_id = $request->user_id;
        $call_log = TwilioCallLog::where('customer_number', $from)
            ->where('user_id', $user_id)
            ->where('date', date('Y-m-d'))
            ->where('status', 'missed')
            ->where('role', 'complete')
            ->orderBy('id', 'desc')
            ->first();
        if ($call_log) {
            $call_log->status = $request->status;
            if (in_array($request->status, ['accepted', 'hangup'])) {
                $call_log->role = 'parent';
            } elseif ($request->status = 'rejected') {
                $call_log->duration = 0;
                $call_log->role = 'complete';
            }
            $call_log->save();
        }
        return true;
    }

    function recording_logs(Request $request, $id)
    {
        $sale_reps = DB::table('twilio_twimil_apps')->select('users.id', 'users.name')
            ->join('users', 'users.id', '=', 'twilio_twimil_apps.user_id')
            ->get();
        if (!empty($request->call_id)) {
            $call = DB::table('twilio_call_logs')->select('id', 'user_id')->where('id', $request->call_id)->first();
            if ($call) {
                $call_logs_table = $this->getCallLogsTableQuery($call->user_id);
                $a = (clone $call_logs_table)->where('twilio_call_logs.id', '<=', $request->call_id)->orderBy('id', 'desc')->limit(11)->get()->toArray();
                $b = (clone $call_logs_table)->where('twilio_call_logs.id', '>', $request->call_id)->orderBy('id')->limit(10)->get()->toArray();
                $call_logs = array_merge(array_reverse($a), $b);
                $user = @$call_logs[0]->user;
                return view('twilio.recording-log', compact('sale_reps', 'call_logs', 'user'));
            } else {
                return 'Recordings will show soon';
            }
        } else {
            if ($id == 'all') {
                $dateFilter = date('Y-m-d', strtotime('first day of last month'));
                $call_logs_table = $this->getCallLogsTableQuery(null, $dateFilter);
                $a = (clone $call_logs_table)->orderBy('id', 'desc')->limit(50)->get()->toArray();
                $call_logs = array_reverse($a);
                $user = 'All';
            } else {
                $app = DB::table('twilio_twimil_apps')->select('id')->where('user_id', $id)->first();
                if (!$app) {
                    return 'Invalid ID';
                }
                $call_logs_table = $this->getCallLogsTableQuery($id);
                $a = (clone $call_logs_table)->orderBy('id', 'desc')->limit(100)->get()->toArray();
                $call_logs = array_reverse($a);
                $user = @$call_logs[0]->user;
            }
            return view('twilio.recording-log', compact('sale_reps', 'call_logs', 'user'));
        }
    }

    protected
    function getCallLogsTableQuery($user_id = null, $dateFilter = null)
    {
        $call_logs_table = DB::table('twilio_call_logs')
            ->join('twilio_contacts', function ($q) {
                $q->on('twilio_call_logs.customer_number', '=', 'twilio_contacts.number');
                $q->on('twilio_call_logs.user_id', '=', 'twilio_contacts.user_id');
            })
            ->join('users', 'users.id', '=', 'twilio_call_logs.user_id')
            ->select('twilio_call_logs.id', 'time', 'duration', 'recording', 'twilio_contacts.name as customer', 'users.name as user')
            ->whereNotNull('recording');
        if ($dateFilter) {
            $call_logs_table = $call_logs_table->where('date', '>', $dateFilter);
        }
        if ($user_id) {
            $call_logs_table = $call_logs_table->where('twilio_call_logs.user_id', $user_id);
        }
        return $call_logs_table;
    }

    /**
     * @param $customer_number
     * @param $user_id
     * @param $portal_number
     * @param $body
     * @param string $direction
     * @param $sid
     * @param $status
     * @return TwilioWhatsappMessagesLog
     */
    public
    function getMessage_log($customer_number, $user_id, $portal_number, $body, string $direction, $sid, $status)
    {
        $contact = TwilioContact::where('number', $customer_number)->where('user_id', $user_id)->first();
        if (!$contact) {
            $contact = TwilioContact::create(['name' => $customer_number, 'number' => $customer_number, 'user_id' => $user_id]);
        }
        $conversation = TwilioWhatsappConversation::where('contact_id', $contact->id)->where('portal_number', $portal_number)->where('customer_number', $customer_number)->first();
        if (!$conversation) {
            $conversation = TwilioWhatsappConversation::create(['contact_id' => $contact->id, 'portal_number' => $portal_number, 'customer_number' => $customer_number, 'last_message' => $body, 'last_time' => time(), 'last_direction' => $direction, 'count' => 1]);
        } else {
            $conversation->last_message = $body;
            $conversation->last_time = time();
            $conversation->last_direction = $direction;
            $conversation->count = (int)$conversation->count + 1;
            $conversation->save();
        }
        $message_log = new TwilioWhatsappMessagesLog();
        $message_log->sid = $sid;
        $message_log->status = $status;
        $message_log->conversation_id = $conversation->id;
        $message_log->date = date('Y-m-d');
        $message_log->direction = $direction;
        $message_log->body = $body;
        return $message_log;
    }

    protected
    function compressCallLogs($id, $logs)
    {
        $arr = [];
        foreach ($logs as $val) {
            $arr = array_merge($arr, $val);
        }
        //        $filteredArray = array_filter($arr, function ($element) use ($id) {
        //            return $element->id === $id;
        //        });
        $filteredArray = $this->getRecordsAroundId($arr, $id);
        $logs = [];
        foreach ($filteredArray as $item) {
            $format = $this->formatDate($item->time);
            $logs[$format][] = $item;
        }
        return $logs;
    }

    protected
    function getRecordsAroundId($array, $targetId, $recordsBefore = 10, $recordsAfter = 10)
    {
        $result = [];
        $found = false;
        $count = 0;

        foreach ($array as $item) {
            if ($item->id == $targetId) {
                $found = true;
                $count = 0;

                $result[] = $item;
            } elseif ($found && $count < $recordsAfter) {
                $result[] = $item;
                $count++;
            } elseif (!$found && $count < $recordsBefore) {
                array_unshift($result, $item);
                $count++;
            }
        }

        return $result;
    }

    private function buildQuoteVersionsExportRows(): array
    {

        $attributes = FinishingAttribute::pluck('class_name', 'id')->filter();
        $finishesAttributeIds = $attributes->filter(function ($attribute) {
            return !in_array($attribute, ['extra_finishes', 'glass']);
        })->keys()->toArray();
        $extraFinishAttributeIds = $attributes->filter(function ($attribute) {
            return in_array($attribute, ['extra_finishes', 'glass']);
        })->keys()->toArray();
        $overAllFinishes = FinishingOption::select('id', 'name', 'finishing_attribute')
            ->where('pricing', 0)
            ->whereIn('finishing_attribute', $finishesAttributeIds)
            ->pluck('name', 'id');
        $overAllExtraFinishes = FinishingOption::select('id', 'name', 'finishing_attribute')
            ->where('pricing', 0)
            ->whereIn('finishing_attribute', $extraFinishAttributeIds)
            ->pluck('name', 'id');

        $quoteVersions = QuoteVersion::with([
            'queryDetail:id,order_no',
            'query_main:id,created_at',
            'product:id,img_name,dimension_name',
            'material:id,product_name',
            'category:id,name,type',
            'shipmentService:id,service',
        ])
            ->selectRaw('id,us_customer_order_id,query_detail_id,customer_id,dimension,area,thickness_micro,color,image,type,no_of_qty,board_id,ups_service,time,sku_qty1,sku_qty2,sku_qty3,unit_cost1,unit_cost2,unit_cost3,selected_tier,actual_cost1,actual_cost2,actual_cost3,ai_suggestions,previous_finishes,plans')
            ->whereIn('type', [1, 2, 3, 4])
            ->where('customer_id', '!=', 1283)
            ->where('sale_rep_id', '!=', 10)
            ->whereHas('query_main', function ($q) {
                $q->whereBetween('created_at', [
                    '2025-01-01 00:00:00',
                    '2027-12-31 23:59:59',
                ]);
            })
            ->orderBy('id')
            // ->limit(10)
            ->get();

        $roundByVersionId = [];
        $quoteVersions->groupBy('query_detail_id')->each(function ($versions) use (&$roundByVersionId) {
            $versions->sortBy('id')->values()->each(function ($version, $index) use (&$roundByVersionId) {
                $roundByVersionId[$version->id] = $index + 1;
            });
        });
        // dd($quoteVersions);

        $data = [];
        foreach ($quoteVersions as $quoteVersion) {
            $finishIds = json_decode($quoteVersion->previous_finishes, true) ?: [];
            $finishes = $overAllFinishes->filter(function ($name, $id) use ($finishIds) {
                return in_array($id, $finishIds);
            })->implode(', ');
            $extraFinishes = $overAllExtraFinishes->filter(function ($name, $id) use ($finishIds) {
                return in_array($id, $finishIds);
            })->implode(', ');

            $selectedTiers = array_values(json_decode($quoteVersion->selected_tier) ?? [1, 2, 3]);
            $dimensionName = json_decode(optional($quoteVersion->product)->dimension_name);
            $dimensionValues = json_decode($quoteVersion->dimension);
            $aiSuggestedPrice = json_decode($quoteVersion->ai_suggestions) ?? [];
            $plans = json_decode($quoteVersion->plans, true) ?: [];

            $approvedInvoice = optional(optional($quoteVersion->queryDetail)->main)->activeInvoice;
            $isInvoiced = $approvedInvoice ? 1 : 0;
            $invoiceNo = $approvedInvoice ? $approvedInvoice->inv_ref : '';

            foreach ($selectedTiers as $tier) {
                $qtyClmn = 'sku_qty' . $tier;
                $unitCostClmn = 'unit_cost' . $tier;
                $calculatedCostClmn = 'actual_cost' . $tier;
                $qty = array_sum(json_decode($quoteVersion->$qtyClmn, true) ?: []);
                $unitPrice = $quoteVersion->$unitCostClmn;
                $calculatedUnitCost = $quoteVersion->$calculatedCostClmn;

                if ($unitPrice == null || $unitPrice == 0 || $qty == null || $qty == 0) {
                    continue;
                }

                $singleRow = [
                    'id' => 'ID' . $quoteVersion->id . 'R' . $tier,
                    'customer_id' => $quoteVersion->customer_id,
                    'order_no' => optional($quoteVersion->queryDetail)->order_no ?? '',
                    'tier' => (int) $tier,
                    'category' => optional($quoteVersion->category)->name ?? '',
                    'product_id' => $quoteVersion->us_customer_order_id ?? '',
                    'product_name' => optional($quoteVersion->product)->img_name ?? '',
                    'material_id' => $quoteVersion->board_id ?? '',
                    'material_name' => optional($quoteVersion->material)->product_name ?? '',
                    'shipment_service' => optional($quoteVersion->shipmentService)->service ?? $quoteVersion->ups_service ?? '',
                    'turnaround_days' => $quoteVersion->time ?? '',
                    'dimension_name' => json_encode($dimensionName),
                    'dimension' => json_encode($dimensionValues),
                    'area' => $quoteVersion->area,
                    'micron' => '',
                    'pantone_colors' => '',
                    'machine' => '',
                    'num_skus' => $quoteVersion->no_of_qty,
                    'finishes' => $finishes,
                    'extra_finishes' => $extraFinishes,
                    'quantity' => $qty,
                    'calculated_unit_cost' => $calculatedUnitCost,
                    'ai_suggested_price' => $aiSuggestedPrice[$tier - 1] ?? '',
                    're_order' => 'false',
                    're_order_id' => '',
                    'is_invoiced' => $isInvoiced,
                    'invoice_no' => $invoiceNo,
                    'unit_price' => $unitPrice,
                ];

                if ($quoteVersion->type == 1) {
                    $singleRow['pantone_colors'] = $quoteVersion->color;
                    $singleRow['machine'] = $plans[$tier - 1] ?? '';
                } elseif ($quoteVersion->type == 2) {
                    $singleRow['micron'] = $quoteVersion->thickness_micro;
                }

                $data[] = $singleRow;
            }
        }

        return $data;
    }

    private function writeExportCsv(string $path, array $headers, array $rows): void
    {
        $handle = fopen($path, 'w');

        if ($handle === false) {
            return;
        }

        fputcsv($handle, $headers);

        foreach ($rows as $row) {
            $csvRow = [];
            foreach ($headers as $header) {
                $value = $row[$header] ?? '';
                if (is_array($value)) {
                    $value = json_encode($value);
                } elseif ($value === null) {
                    $value = '';
                }
                $csvRow[] = $value;
            }
            fputcsv($handle, $csvRow);
        }

        fclose($handle);
    }
}
