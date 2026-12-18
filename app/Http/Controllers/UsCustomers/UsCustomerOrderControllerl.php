<?php

namespace App\Http\Controllers\UsCustomers;

use App\CadParent;
use App\DashboardToken;
use App\InvoicePlan;
use App\Log;
use App\Models\FileType;
use App\Models\UsCustomerOrder;

use App\MylorPlan;
use App\Notification;
use App\PendingApproval;
use App\QueryChat;
use App\QueryTag;
use App\Services\FoldingCartonProcessing;
use App\Services\MylorBagForUsaPricing;
use App\Services\MylorBagPricing;
use App\Services\ProjectAttachmentService;
use App\Traits\InvoiceUpdate;
use App\Traits\Xml2;
use App\Traits\XmlOutputs2;
use App\UserUser;
use Illuminate\Support\Facades\Response;

use App\AdminSetting;
use App\Audit;
use App\CommercialOrder;
use App\Constants\FoldingFinishingIds;
use App\Events\QueryStatusUpdateEvent;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\XMLMachineController;
use App\Models\ActiveScope;
use App\Models\BasePrice;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\LamitechBoard;
use App\Models\LamitechPattern;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\ZohoLeadSource;
use App\Models\UsOrderMaterial;
use App\Models\UsQueryToQuotation;
use App\Models\UsQueryToQuotationDetails;
use App\MylorPlanLayout;
use App\Pdf as AppPdf;
use App\PrintingDie;
use App\Project;
use App\ProjectCalculation;
use App\QueryAttribute;
use App\QueryDetailFinishing;
use App\Traits\XmlOutputs;
use App\UsCustomerOrderImgFinishingOption;
use App\UsCustomerOrderLatestDetailsFinishing;
use App\QuoteReport;
use App\QuoteTag;
use App\SkuName;
use App\Traits\CalculateTimeDuration;
use App\Traits\order;
use App\Traits\Whatsapp;
use App\Traits\Xml;
use App\TurnaroundTime;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use App\XmlLayout;
use App\XmlMachine;
use App\XmlPlacedObject;
use App\XmlPlan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Swift_Mailer;
use Swift_Message;
use Swift_SmtpTransport;
use Illuminate\Support\Facades\Log as Logs2;

class UsCustomerOrderControllerl extends Controller
{
    use order;
    use Whatsapp;
    use CalculateTimeDuration;
    use Xml;
    use XmlOutputs;
    use InvoiceUpdate;
    protected $custom_tab_filters = [];
    protected $mylorBagForUsaPrice;
    protected $mylorBagPricing;
    protected $folding_carton_processing;

    //__contruct fn here
    public function __construct(MylorBagForUsaPricing $mylorBagForUsaPrice, MylorBagPricing $mylorBagPricing, FoldingCartonProcessing $folding_carton_processing)
    {
        $this->custom_tab_filters = [
            "created" => [0, -3], // Include both 0 and -3 status for created tab
            "processing" => 1,
            "pending_manager" => 2,
            "pending_ceo" => 3,
            "quote_created" => 4,
            "estimate" => 5,
            "cancel" => 6
        ];
        $this->mylorBagForUsaPrice = $mylorBagForUsaPrice;
        $this->mylorBagPricing = $mylorBagPricing;
        $this->folding_carton_processing = $folding_carton_processing;
    }
    private function getCustomTabs()
    {
        if (checkUserRoles("dieline")) {
            $custom_tabs = ["processing"];
        } else {
            $custom_tabs = ["pending_ceo", "pending_manager", "processing", "created", "estimate", "quote_created", "all", "cancel"];
        }
        return $custom_tabs;
    }
    //__contruct fn here
    private function getColumns()
    {
        $columns = ["representative", "project_no", "query_no", "job_name", "company_name", "order_date", "status", "type"];
        if (Auth::user()->show_query_dimensions) {
            $columns[] = "dimensions";
        }
        $columns[] = "tag";
        // Add david_special_entry column only for David
        if (Auth::user()->email === "david.parker@print247.us") {
            $columns[] = "david_special_entry";
        }
        $columns[] = "change_status";
        $columns[] = "actions";
        return $columns;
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

    private function applyTabDataFilters($queries, $commercialOrders, Request $request, $user, array $filters): array
    {
        $dateRange = $filters['date_range'] ?? null;
        $tabData = $filters['tab_data'] ?? null;
        $orderIds = $filters['order_ids'] ?? [];
        $customerFilter = $filters['customer_filter'] ?? null;
        $representativeFilter = $filters['representative_filter'] ?? null;
        $departmentFilter = $filters['department_filter'] ?? 'all';
        $productFilter = $filters['product_filter'] ?? null;
        $typeFilter = $filters['type_filter'] ?? 'all';
        $materialIds = $filters['material_ids'] ?? [];
        $finishIds = $filters['finish_ids'] ?? [];
        $quoteStatusFilter = $filters['quote_status_filter'] ?? 'all';
        $additionalTagFilter = $filters['additional_tag_filter'] ?? '';
        $leadSourceFilter = $filters['lead_source_filter'] ?? '';
        $referenceSearch = $filters['search_with_ref_no'] ?? null;

        if ($dateRange !== null) {
            $dateColumn = !empty($filters['date_check_created_at']) ? 'created_at' : 'updated_at';
            $queries->whereBetween($dateColumn, $dateRange);
            $commercialOrders->whereBetween($dateColumn, $dateRange);
        }

        if (checkUserRoles('gravure-checking')) {
            $queries->where('tag_names', 'like', '%Send for Gravure Checking%');
        }

        if ($tabData === 'pendingEstimateApproval') {
            $queries->whereIn('id', $orderIds);
            $commercialOrders->whereIn('id', $orderIds);
        }

        // David's special-tag tab intentionally bypasses the normal sales visibility filter.
        if ($tabData !== 'davidTags' || $user->email !== 'david.parker@print247.us') {
            if ($user->hasRole('sale-head')) {
                $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
                $userIds[] = $user->id;
                $saleRepCustomerIds = getSaleOrBdCustomerIds($userIds);

                $queries->where(function ($query) use ($user, $saleRepCustomerIds) {
                    $query->where('sale_representative_id', $user->id)
                        ->orWhereIn('customer_id', $saleRepCustomerIds);
                });
                $commercialOrders->where(function ($query) use ($user, $saleRepCustomerIds) {
                    $query->where('sale_represent_id', $user->id)
                        ->orWhereIn('customer_id', $saleRepCustomerIds);
                });
            } elseif ($user->hasRole('sales')) {
                $saleRepCustomerIds = getSaleOrBdCustomerIds([$user->id]);

                if (!($user->id == 12 && $tabData == 'pendingSup')) {
                    $queries->where(function ($query) use ($user, $saleRepCustomerIds) {
                        $query->where('sale_representative_id', $user->id)
                            ->orWhereIn('customer_id', $saleRepCustomerIds);
                    });
                }
                $commercialOrders->where(function ($query) use ($user, $saleRepCustomerIds) {
                    $query->where('sale_represent_id', $user->id)
                        ->orWhereIn('customer_id', $saleRepCustomerIds);
                });
            }
        }

        if ($customerFilter && $customerFilter != 'all') {
            $queries->where('customer_id', $customerFilter);
            $commercialOrders->where('customer_id', $customerFilter);
        }

        if ($productFilter && $productFilter != 'all') {
            $queries->whereHas('order_Detail', function ($query) use ($productFilter) {
                $query->where('image', $productFilter);
            });
        }

        if ($typeFilter && $typeFilter !== 'all') {
            $queries->whereHas('order_Detail', function ($query) use ($typeFilter) {
                $query->where('type', $typeFilter);
            });
            $commercialOrders->whereRaw('1 = 0');
        }

        if (!empty($materialIds)) {
            $queries->whereHas('order_Detail', function ($query) use ($materialIds) {
                $query->whereIn('board_id', $materialIds);
            });
            $commercialOrders->whereRaw('1 = 0');
        }

        if (!empty($finishIds)) {
            $queries->whereHas('order_Detail.all_finishing', function ($query) use ($finishIds) {
                $query->whereIn('finishing_id', $finishIds);
            });
            $commercialOrders->whereRaw('1 = 0');
        }

        if ($quoteStatusFilter === 'quoted') {
            $queries->whereNotNull('quote_date')->whereIn('status_order', [4, 5]);
            $commercialOrders->whereRaw('1 = 0');
        }

        if ($representativeFilter && $representativeFilter != 'all') {
            $queries->where('sale_representative_id', $representativeFilter);
            $commercialOrders->where('sale_represent_id', $representativeFilter);
        }

        if (in_array($departmentFilter, ['sales', 'ecom'], true)) {
            if ($departmentFilter === 'sales') {
                $departmentSaleRepIds = User::whereHas('roles', function ($q) {
                    $q->where('name', 'active_agents')->where('name', '!=', 'e_com_user');
                })->pluck('id')->toArray();
            } else {
                $departmentSaleRepIds = User::whereHas('roles', function ($q) {
                    $q->where('name', 'e_com_user');
                })->pluck('id')->toArray();
            }
            $queries->whereIn('sale_representative_id', $departmentSaleRepIds ?: [0]);
            $commercialOrders->whereIn('sale_represent_id', $departmentSaleRepIds ?: [0]);
        }

        if ($additionalTagFilter !== '') {
            $queries->whereJsonContains('additional_tags', $additionalTagFilter);
            // Commercial orders do not have the additional_tags field.
            $commercialOrders->whereRaw('1 = 0');
        }

        if ($leadSourceFilter !== '' && checkUserRoles('it_department')) {
            $queries->where('lead_source', $leadSourceFilter);
            $commercialOrders->whereRaw('1 = 0');
        }

        if ((!(checkUserRoles('it_department') || auth()->user()->id == 6) || (int) $request->input('hide_testing', 0) === 1) && $user->id != 10) {
            $queries->where('sale_representative_id', '!=', 10);
            $commercialOrders->where('sale_represent_id', '!=', 10);
        }

        if (!empty($referenceSearch)) {
            [$queries, $commercialOrders] = $this->applyReferenceNumberFilter(
                $queries,
                $commercialOrders,
                $referenceSearch
            );
        }

        if (checkUserRoles('weight_calculate')) {
            $queries->where('weight_calculate', 0);
        }

        if (!(checkUserRoles('developer') || $user->id == 18)) {
            $queries->where(function ($query) {
                $query->where('additional_tags', 'not like', '%Developer Testing%')
                    ->orWhereNull('additional_tags');
            });
        }

        return [$queries, $commercialOrders];
    }

    private function applyReferenceNumberFilter($queries, $commercialOrders, $referenceSearch): array
    {
        $queries->where(function ($query) use ($referenceSearch) {
            searchWithRefNo($query, 'ref_order_id', 'job_date', $referenceSearch);
        });

        $commercialOrders->whereRaw("
            CONCAT(
                'C',
                LPAD(id, 4, '0'),
                DATE_FORMAT(date, '-%Y-%m')
            ) LIKE ?
        ", ['%' . $referenceSearch . '%']);

        return [$queries, $commercialOrders];
    }

    private function normaliseTabDataFilters(Request $request): array
    {
        $tabData = $request->input('tab_data', 'all');
        $dateFilter = $request->input('date_filter');
        $productFilter = $request->input('product_filter');
        if (is_string($productFilter) && substr(trim($productFilter), 0, 1) === '[') {
            $decoded = json_decode($productFilter, true);
            $productFilter = is_array($decoded) ? ($decoded[0] ?? 'all') : $productFilter;
        }

        $additionalTagFilter = trim((string) $request->input('additional_tag_filter', ''));
        if ($additionalTagFilter === 'all' || !in_array($additionalTagFilter, additionalTagsQuery(), true)) {
            $additionalTagFilter = '';
        }

        $leadSourceFilter = trim((string) $request->input('lead_source_filter', ''));
        if ($leadSourceFilter === 'all' || $leadSourceFilter === '' || !checkUserRoles('it_department')) {
            $leadSourceFilter = '';
        }

        $departmentFilter = $request->input('department_filter', 'all');
        if (!in_array($departmentFilter, ['all', 'sales', 'ecom'], true)) {
            $departmentFilter = 'all';
        }

        $typeFilter = 'all';
        if (checkUserRoles('developer')) {
            $typeFilter = trim((string) $request->input('type_filter', 'all'));
            if ($typeFilter === '' || $typeFilter === 'all' || !DB::table('file_types')->where('type', $typeFilter)->exists()) {
                $typeFilter = 'all';
            }
        }

        $filters = [
            'date_filter' => $dateFilter,
            'tab_data' => $tabData,
            'customer_filter' => $request->input('customer_filter'),
            'representative_filter' => $request->input('representative_filter'),
            'department_filter' => $departmentFilter,
            'product_filter' => $productFilter,
            'type_filter' => $typeFilter,
            'material_ids' => $this->parseFilterIdArray($request->input('materials_filter', [])),
            'finish_ids' => $this->parseFilterIdArray($request->input('finishes_filter', [])),
            'quote_status_filter' => $request->input('quote_status_filter', 'all') === 'quoted' ? 'quoted' : 'all',
            'additional_tag_filter' => $additionalTagFilter,
            'lead_source_filter' => $leadSourceFilter,
            'search_with_ref_no' => $request->input('searchWithRefNo'),
            'date_check_created_at' => checkUserRoles('developer') && (int) $request->input('date_check_created_at', 0) === 1,
        ];

        $isReferenceSearch = !empty($filters['search_with_ref_no']);
        if ($isReferenceSearch || $tabData === 'pendingEstimateApproval') {
            $filters['date_filter'] = 'all';
            $filters['customer_filter'] = 'all';
            $filters['representative_filter'] = 'all';
            $filters['department_filter'] = 'all';
            $filters['product_filter'] = 'all';
            $filters['type_filter'] = 'all';
            $filters['material_ids'] = [];
            $filters['finish_ids'] = [];
            $filters['quote_status_filter'] = 'all';
            $filters['additional_tag_filter'] = '';
            $filters['lead_source_filter'] = '';
        }

        // A reference search spans every tab. Pending Shipment must retain its tab key.
        if ($isReferenceSearch) {
            $filters['tab_data'] = 'all';
        }

        return $filters;
    }

    private function tabStatusesFor($user): array
    {
        $statuses = [
            'pendingSup' => [3],
            'pendingManager' => [2],
            'pendingDie' => [1],
            'created' => [0, -3],
            'estimateCreated' => [5],
            'quoteCreated' => [4],
            'cancel' => [6],
            'all' => range(-3, 6),
            'pendingEstimateApproval' => range(-3, 6),
        ];

        if ((int) $user->id === 19) {
            $statuses['pendingSup'] = [2, 3];
        }

        return $statuses;
    }

    private function groupedStatusCounts($query, string $statusColumn): array
    {
        return (clone $query)
            ->select($statusColumn, DB::raw('count(*) as order_count'))
            ->groupBy($statusColumn)
            ->orderByRaw("FIELD($statusColumn, 2, 3, 1, 0, 5, 4, 6)")
            ->pluck('order_count', $statusColumn)
            ->toArray();
    }

    private function tabLabelsFor($user, bool $isAdmin): array
    {
        $labels = [
            'pendingSup' => 'Pending CEO',
            'pendingManager' => 'Pending Manager',
            'pendingDie' => 'Processing',
            'created' => 'Created',
            'estimateCreated' => 'Estimate',
            'quoteCreated' => 'Quote Created',
            'all' => 'All',
            'cancel' => 'Cancel',
        ];

        if ($isAdmin) {
            $labels['pendingEstimateApproval'] = 'Pending Shipment';
        }
        if ($user->email === 'david.parker@print247.us') {
            $labels['davidTags'] = 'Special Tags';
        }

        return $labels;
    }


    public function arrayToCsv($array, $filename = 'output.csv', $delimiter = ',')
    {
        $file = fopen('php://memory', 'w');

        // Write array data to the CSV
        if (!empty($array)) {
            fputcsv($file, array_keys($array[0]), $delimiter);
        }
        foreach ($array as $line) {
            fputcsv($file, $line, $delimiter);
        }

        // Move the file pointer to the beginning
        fseek($file, 0);

        // Set headers for downloading the file
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        // Return the response as a download
        return Response::stream(function () use ($file) {
            fpassthru($file);
        }, 200, $headers);
    }

    public function index(Request $request)
    {


        $user = Auth::user();
        $customers = Customer::where('status_active', 1)
            ->select('zoho_ref_id', 'company_name', 'name');
        if (checkUserRoles("sales")) {
            $customers = $customers->where('sale_representative', $user->id);
        }
        $customers = $customers->get();






        $querytag = QueryTag::all();
        $user = Auth::user();
        //        $customerOrdersQuery = UsCustomerOrderLastest::query();
        //
        //        $customer_query_sum = $customerOrdersQuery->where('sale_representative_id', '!=', 16)->whereIn('status_order', [4, 5])->count();
        //        $total_hours = $this->calculateTime(['2023-06-01 08:00:00', date('Y-m-d h:i:s')]);
        //        $days = self::calculateDays($total_hours);
        $avg = "..";
        $isMobile = isMobileDevice();
        if (checkUserRoles("dieline")) {
            $tabData = ["pendingDie" => "Processing"];
        } else {
            $tabData = ["pendingSup" => "CEO Approval", "pendingManager" => "Manager Approval", "pendingDie" => "Processing", "created" => "Created", "estimateCreated" => "Estimate", "quoteCreated" => "Quote Created", "all" => "All", "cancel" => "Cancel"];
        }
        if (checkUserRoles("admin")) {
            $tabData["pendingEstimateApproval"] = "Pending Shipment";
        }
        // Same roles as invoice-adjustments browse (show even when waiting on IT/Accounts, not only step 1)
        if (checkUserRoles('admin', 'sales', 'supervisor', 'ecom-sales-supervisor', 'it_department', 'accounts-manager')) {
            $tabData["invoiceDiscounts"] = "Invoice Adjustments";
        }
        if ($user->email === "david.parker@print247.us") {
            $tabData["davidTags"] = "Special Tags";
        }
        if (auth()->user()->id == 54 && @$request['dev'] == 1) {
            return view('vendor.voyager.v2.query_management.browse', compact('avg', 'user', 'querytag', "tabData", 'isMobile', 'customers'));
        }
        return view('vendor.voyager.us_customer_order_leatest.browse', compact('avg', 'user', 'querytag', "tabData", 'isMobile', 'customers'));
    }

    /**
     * Separate mobile-app browse page (standalone views + routes).
     */
    public function mobileIndex(Request $request)
    {
        $user = Auth::user();
        $customers = Customer::where('status_active', 1)
            ->select('zoho_ref_id', 'company_name', 'name');
        if (checkUserRoles("sales")) {
            $customers = $customers->where('sale_representative', $user->id);
        }
        $customers = $customers->get();
        $querytag = QueryTag::all();
        $avg = "..";
        $isMobile = true;

        if (checkUserRoles("dieline")) {
            $tabData = ["pendingDie" => "Processing"];
        } else {
            $tabData = [
                "pendingSup" => "CEO",
                "pendingManager" => "Manager",
                "all" => "All",
            ];
        }

        return view('vendor.voyager.us_customer_order_latests_mobile.browse', compact('avg', 'user', 'querytag', "tabData", 'isMobile', 'customers'));
    }

    public function mobileGetTabData(Request $request)
    {
        $request->merge(['mobile_app' => 1]);
        return $this->getTabData($request);
    }

    /**
     * Separate mobile-app price calculator screen.
     */
    public function mobileCalculatePrice($id)
    {
        if (!checkUserRoles('admin')) {
            return redirect()->back()->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }

        request()->merge(['mobile_app' => 1]);
        return $this->calculate_price('mobile_app', $id);
    }

    public function getTabData(Request $request)
    {
        $user = Auth::user();
        $filters = $this->normaliseTabDataFilters($request);
        $date = $filters['date_filter'];
        $tab_data = $filters['tab_data'];
        $dateFilters = dateFilters();
        $dateRange = null;
        if ($date === 'custom') {
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            if ($fromDate && $toDate && strtotime($toDate) >= strtotime($fromDate)) {
                $dateRange = [Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'), Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s')];
            }
        } elseif (array_key_exists($date, $dateFilters)) {
            $dateRange = $dateFilters[$date];
        }
        $tabStatuses = $this->tabStatusesFor($user);
        $statuses = $tabStatuses[$tab_data] ?? [];

        $orderIds = $additinalCounts = [];
        $pendingEstimateInvoiceMap = [];
        if (checkUserRoles('admin', 'sales', 'supervisor', 'ecom-sales-supervisor', 'it_department', 'accounts-manager')) {
            // All pending adjustments (any approval step) — so tab stays visible e.g. Waiting On IT Manager
            $additinalCounts["invoiceDiscounts"] = \App\InvoiceAdjustment::query()
                ->visibleToCurrentUser()
                ->where('status', \App\InvoiceAdjustment::STATUS_PENDING)
                ->count();
        }

        if (checkUserRoles("admin")) {
            $pendingEstimates = UsEstimateInvoice::where('inv_type', 'estimate')
                ->where('status', 0)
                ->where('exwork', 1)
                ->where('po_num', '!=', 'manual');

            if ($filters['additional_tag_filter'] !== '') {
                $pendingEstimates->whereIn('po_num', function ($query) use ($filters) {
                    $query->select('id')
                        ->from('us_customer_order_latests')
                        ->whereJsonContains('additional_tags', $filters['additional_tag_filter']);
                });
            }
            $additinalCounts["pendingEstimateApproval"] = (clone $pendingEstimates)->count();

            if ($tab_data === 'pendingEstimateApproval') {
                $pendingEstimateInvoiceMap = $pendingEstimates->pluck('id', 'po_num')->toArray();
                $orderIds = array_keys($pendingEstimateInvoiceMap);
            }
        }

        $queries = UsCustomerOrderLastest::with([
            'order_Detail:id,us_customer_order_id,job_name,type,pdf_id,dimension,production_country,tier_production_countries,plans,image,area,selected_tier', // include foreign keys for nested relationships
            'order_Detail.pdf:id,send_to_dieline,serial',
            'order_Detail.usOrderdelImg:id,dimension_name,img_name,type',
            'querytag:id,name',
            'leadSource:id,display_value,actual_value,colour_code',
            'sale_represent:id,name,color,whatsapp',
            'project:id,project_no,serial',
            'customer:id,company_name,zoho_lead_source,zoho_tags,address,country_id,company_id,email,phone_no',
            'linkedSupervisorQuote:id,ref_order_id,job_date,status_order',
            'activeInvoices:id,po_num,payment_status',
            'revision_comments.user:id,name',
            'revision_comments.actionBy:id,name',
        ])->withCount([
            'activeEstimates',
            'plans',
            'activeEstimates as pending_estimates_count' => function ($q) {
                $q->where('status', 0);
            },
            'activeInvoices as approved_invoices_count' => function ($q) {
                $q->where('status', 2);
            },
        ])->where('status_active', 1);
        $commercialOrders = CommercialOrder::with("order_Detail", "sale_represent:id,name,color", "project:id,project_no", "activeInvoices:id,po_num,payment_status")
            ->select('*', DB::raw('true as is_commercial,status as status_order,date as job_date,sale_represent_id as sale_representative_id'))
            ->withCount("activeEstimates");


        $filters['date_range'] = $dateRange;
        $filters['order_ids'] = $orderIds;
        [$queries, $commercialOrders] = $this->applyTabDataFilters(
            $queries,
            $commercialOrders,
            $request,
            $user,
            $filters
        );
        $queriesGroupedByStatusCount = $this->groupedStatusCounts($queries, 'status_order');
        $commercialOrdersGroupedByStatusCount = $this->groupedStatusCounts($commercialOrders, 'status');
        $ordersGroupedByStatusCount = [];
        foreach (range(0, 6) as $i) {
            $query_Count = array_key_exists($i, $queriesGroupedByStatusCount) ? $queriesGroupedByStatusCount[$i] : 0;
            $commercialOrder_Count = array_key_exists($i, $commercialOrdersGroupedByStatusCount) ? $commercialOrdersGroupedByStatusCount[$i] : 0;
            $ordersGroupedByStatusCount[$i] = $query_Count + $commercialOrder_Count;
        }


        $countData = [];
        $pendingCount = $ordersGroupedByStatusCount[2] + $ordersGroupedByStatusCount[3];
        $queryStatuses = ["created", "pendingDie", "pendingManager", "pendingSup", "quoteCreated", "estimateCreated", "cancel"];
        $statusColors = ["#dc3545", "#007bff", "#ffc107", "#ffc107", "#17a2b8", "#28a745", "#dc3545"];
        $statusNames = ["Created", "Processing", "Pending Manager", "Pending Ceo", "Quote Created", "Estimate", "Cancel"];
        foreach ($queryStatuses as $status => $key) {
            $countData[$key] = $status === 3 && (int) $user->id === 19
                ? $pendingCount
                : $ordersGroupedByStatusCount[$status];
        }
        $countData["all"] = array_sum($ordersGroupedByStatusCount);
        $countData = array_merge($countData, $additinalCounts);


        // Handle davidTags tab filtering - show ALL quotes with these tags (no role filtering)
        if ($tab_data === 'davidTags' && $user->email === "david.parker@print247.us") {
            $tagNames = ['Price Too High', 'Better Offer from Competitor', 'Unfavorable Payment Terms', 'Turnaround issue', 'Customer Not Response'];
            $tagIds = QueryTag::where(function ($q) use ($tagNames) {
                foreach ($tagNames as $tagName) {
                    $q->orWhereRaw('LOWER(name) = ?', [strtolower($tagName)]);
                }
            })->pluck('id')->toArray();
            if (!empty($tagIds)) {
                // Count ALL quotes with these tags (not filtered by role)
                $baseQueryForCount = UsCustomerOrderLastest::where('status_active', 1);
                if (array_key_exists($date, $dateFilters)) {
                    $dateColumn = !empty($filters['date_check_created_at']) ? 'created_at' : 'updated_at';
                    $baseQueryForCount->whereBetween($dateColumn, $dateFilters[$date]);
                }
                $countData["davidTags"] = (clone $baseQueryForCount)->whereIn('tag', $tagIds)->count();

                $orderDateColumn = !empty($filters['date_check_created_at']) ? 'created_at' : 'updated_at';
                // Get all quotes with these tags
                $queries = $queries->whereIn('tag', $tagIds)->orderBy($orderDateColumn, "desc")->get();
                // Don't merge commercial orders for tag-based filtering (they don't have tags)
            } else {
                $orderDateColumn = !empty($filters['date_check_created_at']) ? 'created_at' : 'updated_at';
                $queries = $queries->where('id', 0)->orderBy($orderDateColumn, "desc")->get();
                $countData["davidTags"] = 0;
            }
        } else {
            $orderDateColumn = !empty($filters['date_check_created_at']) ? 'created_at' : 'updated_at';
            $queries = $queries->whereIn('status_order', $statuses)->orderBy($orderDateColumn, "desc")->get();
            $commercialOrders = $commercialOrders->whereIn('status', $statuses)->orderBy($orderDateColumn, "desc")->get();
            $queries = $queries->merge($commercialOrders);
        }

        // ddWithUserId(43,$queries->pluck('customer_id')->unique()->values()->toJson());
        //        ddWithUserId(54,$tab_data,2222);
        $customersProjects = [];
        if (is_dev()) {
            $customer_ids = $queries->groupBy("customer_id")->keys()->toArray();
            $customersProjects = $this->getCustomersProjects($customer_ids);
        }
        $pending_approval_ids = PendingApproval::where("status", 0)->where("module", "query")->pluck("id", "module_id")->toArray();
        $queries_for_pending_approval_with_status = PendingApproval::whereIn("id", $pending_approval_ids)->pluck("status_name", "module_id")->toArray();
        $queries_for_pending_approval = array_keys($queries_for_pending_approval_with_status);
        $fileTypeNames = DB::table("file_types")->select("id", "name", "color")->get()->keyBy("id")->toArray();
        $isMobileApp = $request->boolean('mobile_app');
        $isMobile = $isMobileApp || isMobileDevice();

        $mobile = $isMobile ? ".mobile" : "";
        $isAdmin = checkUserRoles("admin");
        $isSale = checkUserRoles("sales");
        $permissionTableName = "_us_customer_order_latests";
        $buttons = [
            "viewUserLogs" => $isAdmin,
            "viewCads" => $user->hasPermission("viewcad$permissionTableName"),
            "viewQuote" => $user->hasPermission("viewquote$permissionTableName"),
            "edit" => $user->hasPermission("edit$permissionTableName"),
            "addDie" => $user->hasPermission("adddieline$permissionTableName"),
            "calculatePrice" => $user->hasPermission("calculateprice$permissionTableName") && $isAdmin,
            "createEstimate" => $user->hasPermission("createestimate$permissionTableName"),
            "reProcess" => $isAdmin,
            "viewDie" => $isAdmin,
            "viewPlans" => $user->hasPermission("viewplans$permissionTableName"),
            "approvePlanImages" => $user->hasPermission("approveplanimages$permissionTableName"),
            "calculateWeight" => $user->hasPermission("calculateweight$permissionTableName"),
            "addTag" => $user->hasPermission("addtag$permissionTableName"),
            "canReverseCad" => $user->hasPermission("cadreverse$permissionTableName"),
            "returnToRep" => $user->hasPermission("returntorep$permissionTableName"),
            "returnToDieline" => $user->hasPermission("returntodieline$permissionTableName") && $isAdmin,
            "requestPriceRevision" => $user->hasPermission("requestpricerevision$permissionTableName"),
            "cadReverse" => $user->hasPermission("cadreverse$permissionTableName"),
            "approveReprint" => $user->hasPermission("approvereprint$permissionTableName"),
            "requestForCancel" => $user->hasPermission("requestforcancel$permissionTableName"),
            "changeStatus" => checkUserRoles("admin", "sales", "supervisor")
        ];
        $quoteTags = QuoteTag::all()->keyBy("name");

        // Price-direction lookup runs a query per line. The list button that used it is disabled.
        $queryPriceDirections = [];

        $dateCheckCreatedAt = !empty($filters['date_check_created_at']);
        $otherVars = compact('queries', 'tab_data', 'customersProjects', 'user', 'queries_for_pending_approval', 'queries_for_pending_approval_with_status', 'pending_approval_ids', 'fileTypeNames', 'isAdmin', 'isSale', 'isMobile', 'isMobileApp', 'statusColors', 'statusNames', 'quoteTags', 'queryPriceDirections', 'dateCheckCreatedAt');
        // Add estimate invoice mapping if this is pendingEstimateApproval tab
        if ($tab_data === 'pendingEstimateApproval') {
            $otherVars['pendingEstimateInvoiceMap'] = $pendingEstimateInvoiceMap;
        }
        $compact = array_merge($buttons, $otherVars);
        $tabData = $this->tabLabelsFor($user, $isAdmin);
        $this_status = $tabData[$tab_data] ?? '';

        // Native Expo RFQ API — structured JSON instead of Blade HTML
        if ($request->boolean('api_json')) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'items' => $this->formatMobileRfqBrowseItems($compact),
                    'count' => $countData,
                    'tab_status' => $this_status,
                    'tab_data' => $tab_data,
                ],
            ]);
        }

        $view = $isMobileApp
            ? 'vendor.voyager.us_customer_order_latests_mobile.browse-tab-content'
            : "vendor.voyager.us_customer_order_leatest$mobile.browse-tab-content";
        $html_view = view($view, $compact)->render();

        return ['html' => $html_view, 'count' => $countData, 'status' => $this_status];
    }

    /**
     * Serialize browse queries for native mobile RFQ API.
     */
    protected function formatMobileRfqBrowseItems(array $compact): array
    {
        $queries = $compact['queries'] ?? collect();
        $fileTypeNames = $compact['fileTypeNames'] ?? [];
        $calculatePrice = !empty($compact['calculatePrice']);
        $viewQuote = !empty($compact['viewQuote']);
        $changeStatus = !empty($compact['changeStatus']);
        $isSale = !empty($compact['isSale']);
        $isAdmin = !empty($compact['isAdmin']);

        $statusLabels = [
            -3 => 'Created',
            0 => 'Created',
            1 => 'Dieline',
            2 => 'Manager',
            3 => 'CEO',
            4 => 'Quote',
            5 => 'Estimate',
            6 => 'Cancel',
        ];

        $items = [];
        foreach ($queries as $query) {
            $isCommercial = !empty($query->is_commercial);
            $queryStatusOrder = (int) $query->status_order;
            $column = $isCommercial ? 'project_name' : 'job_name';
            $jobTitle = implode(', ', $query->order_Detail->pluck($column)->filter()->toArray());

            $queryType = optional($query->order_Detail->first())->type;
            $queryType = $queryType == 1 ? 2 : ($queryType == 2 ? 1 : $queryType);
            $fileType = $fileTypeNames[$queryType] ?? null;
            if (is_object($fileType)) {
                $fileType = (array) $fileType;
            }

            $salesName = 'Unassigned';
            $salesInitials = '—';
            $salesColor = '#94a3b8';
            try {
                if ($query->sale_represent) {
                    $profile = $query->sale_represent->profile_color_and_icon;
                    $salesName = $profile['complete_name'] ?? ($query->sale_represent->name ?? 'Unassigned');
                    $salesInitials = $profile['name'] ?? '—';
                    $salesColor = $profile['color'] ?? '#94a3b8';
                }
            } catch (\Throwable $e) {
                $salesName = optional($query->sale_represent)->name ?: 'Unassigned';
            }

            $items[] = [
                'id' => (int) $query->id,
                'order_ref' => $query->order_ref ?? null,
                'status_order' => $queryStatusOrder,
                'status_label' => $statusLabels[$queryStatusOrder] ?? 'Status',
                'sales' => [
                    'name' => $salesName,
                    'initials' => $salesInitials,
                    'color' => $salesColor,
                ],
                'customer_name' => optional($query->customer)->company_name ?: '—',
                'job_title' => $jobTitle ?: '—',
                'category' => $fileType ? [
                    'name' => $fileType['name'] ?? null,
                    'color' => $fileType['color'] ?? '#0f766e',
                ] : null,
                'is_commercial' => (bool) $isCommercial,
                'can_calculate_price' => !$isCommercial
                    && in_array($queryStatusOrder, [2, 3], true)
                    && ($calculatePrice || $isAdmin || checkUserRoles('supervisor')),
                'can_view_quote' => $viewQuote && $queryStatusOrder > 3,
                'can_change_status' => $changeStatus,
                'status_options' => $this->mobileRfqStatusOptions($queryStatusOrder, $isSale, $isAdmin, $isCommercial),
            ];
        }

        return $items;
    }

    protected function mobileRfqStatusOptions(int $statusOrder, bool $isSale, bool $isAdmin, bool $isCommercial): array
    {
        $options = [];
        if (!checkUserRoles('admin', 'supervisor', 'sales')) {
            return $options;
        }

        if ($statusOrder != 6) {
            if (checkUserRoles('admin', 'supervisor')) {
                if ($statusOrder > 0) {
                    $options[] = ['value' => 0, 'label' => 'Return to Rep', 'request' => $isSale];
                    $options[] = ['value' => 70, 'label' => 'Return to Rep & Cad Reverse', 'request' => $isSale];
                }
                if ($statusOrder > 1) {
                    $options[] = ['value' => 1, 'label' => 'Return to Dieline', 'request' => false];
                }
            }
            if (checkUserRoles('admin', 'supervisor') || $statusOrder == 0) {
                $options[] = ['value' => 6, 'label' => 'Cancel', 'request' => $isSale];
            }
            if ($statusOrder == 2 && (auth()->id() == 17 || auth()->id() == 54 || checkUserRoles('it_department'))) {
                $options[] = ['value' => 3, 'label' => 'Send to Pending Supervisor', 'request' => false];
            }
            if ($statusOrder > 2) {
                $options[] = ['value' => 2, 'label' => 'Request Price Revision', 'request' => false, 'ask_comments' => true];
            }
        } elseif ($isAdmin) {
            $options[] = ['value' => 0, 'label' => 'Return to Rep', 'request' => false];
            $options[] = ['value' => 1, 'label' => 'Return to Dieline', 'request' => false];
        }

        return $options;
    }

    public function getCustomersProjects($customer_ids)
    {
        $rawData = DB::table('customers')
            ->join('projects', 'customers.zoho_ref_id', '=', 'projects.customer_id')
            ->whereIn('customers.id', $customer_ids)
            ->select(
                'customers.id as customer_id',
                'projects.id as project_id',
                'projects.project_no',
                'projects.project_name'
            )
            ->get();

        return $rawData->groupBy('customer_id')->map(function ($projects) {
            return $projects->mapWithKeys(function ($project) {
                $key = $project->project_id;
                $value = "{$project->project_no} - {$project->project_name}";
                return [$key => $value];
            });
        })->toArray();
    }

    public function calculateDays($hours)
    {
        $hoursPerDay = 9;
        $minutesPerHour = 60;
        $timeParts = explode(':', $hours);

        $totalHours = (int)$timeParts[0];
        $totalMinutes = (int)$timeParts[1];
        $totalSeconds = (int)$timeParts[2];
        $totalMinutes += floor($totalSeconds / 60);
        $totalSeconds %= 60;
        $numberOfDays = floor($totalHours / $hoursPerDay);
        $remainingHours = $totalHours % $hoursPerDay;
        return (int)$numberOfDays;
    }

    public function shipment_cost(Request $request)
    {
        $wps1 = $request->wps1;
        $wps2 = $request->wps2;
        $wps3 = $request->wps3;

        $arr['shipment_cost1'] = BasePrice::where('type', 'shipment_cost')->where('from', '<=', $wps1)->where('to', '>=', $wps1)->first();
        $arr['shipment_cost2'] = BasePrice::where('type', 'shipment_cost')->where('from', '<=', $wps2)->where('to', '>=', $wps2)->first();
        $arr['shipment_cost3'] = BasePrice::where('type', 'shipment_cost')->where('from', '<=', $wps3)->where('to', '>=', $wps3)->first();

        $arr['product_base1'] = BasePrice::where('type', 'product_base')->where('from', '<=', $wps1)->where('to', '>=', $wps1)->first();
        $arr['product_base2'] = BasePrice::where('type', 'product_base')->where('from', '<=', $wps2)->where('to', '>=', $wps2)->first();
        $arr['product_base3'] = BasePrice::where('type', 'product_base')->where('from', '<=', $wps3)->where('to', '>=', $wps3)->first();
        return $arr;
    }

    public function create()
    {
        if (checkUserRoles("admin")) {
            $allnew = UsCustomerOrderImg::where('status', 1)->get();

            $customers = Customer::where('status_active', 1)->orderBy('company_name')->get();
            $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
            $sale_represents = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->get();
            return view('vendor.voyager.us_customer_order_leatest.query.create', compact(
                'allnew',
                'customers',
                'ups_shipment_services',
                'sale_represents'
            ));
        } else {
            return redirect(url("admin/projects"))->with(["alert-type" => "warning", "message" => "Select Project First"]);
        }
    }

    public function store(Request $request)
    {
        return $this->storeAndUpdate($request);
    }

    public function show($id)
    {
        if (@$_REQUEST['pdf'] == 3) {
            $detail = UsCustomerOrderLatestDetails::find($_REQUEST['detailid']);

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.us_customer_order_leatest.pdf_prod_test', compact('detail'));

            return $pdf->stream('test.pdf');
        }

        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'pendingRequest')->with('usOrderImg')->find($id);
        if (!$order_taking) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        if (!hasRecordEditAccess($order_taking->sale_representative_id, $order_taking->customer)) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }
        // dd($order_taking->order_Detail->first()->xml_front_color);


        $customers = Customer::where('status_active', 1)->get();;
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
        return view('vendor.voyager.us_customer_order_leatest.query.read', compact('ups_shipment_services', 'order_taking', 'customers', 'sale_represents', 'material'));
    }

    public function edit($id)
    {
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $allnew = UsCustomerOrderImg::where('status', 1)->get();
        $order_taking = UsCustomerOrderLastest::with(
            'order_Detail',
            'order_Detail.linkedChildDetails',
            'order_Detail.linkedParentDetail.main.order_Detail',
            "customer",
            'linkedSupervisorQuote'
        )->find($id);
        if (!$order_taking) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        if (!hasRecordEditAccess($order_taking->sale_representative_id, $order_taking->customer)) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }
        if ($order_taking->order_Detail->first()->type > 4 && @$_REQUEST["id"] != "banner") {
            return redirect(url("admin/us-customer-order-latests/$id/edit?id=banner"));
        }
        //        $cads = $order_taking->customer->CADs;
        $cads = \App\Pdf::with(["manual_design:id,cad_id,name"])
            ->selectRaw("
        id,product,product_type,cad_no,cad_id,name,
        CASE
            WHEN JSON_VALID(dimension) THEN
                CONCAT_WS(',',
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[0]')),
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[1]')),
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[2]')),
                    JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[3]'))
                )
            ELSE '0,0,0'
        END as dimension
    ")
            ->where("customer_id", $order_taking->customer_id)
            ->where("dieline_type", 1)
            ->whereNotNull("product_type")
            ->whereNotNull("product")
            ->get();
        $manual_design = DB::table("pdfs")->select("id", "cad_id", "name", "product")
            ->where("customer_id", $order_taking->customer_id)
            ->where("design_type", 'Design_Manual')
            ->whereNotNull("product_type")
            ->whereNotNull("product")
            ->whereNotNull("file")
            ->get();
        //        foreach ($cads as $cad) {
        //            $cad->dimension = $cad->dimension ? implode(",", json_decode($cad->dimension)) : "0,0,0";
        //        }

        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
        $customers = Customer::where('status_active', 1)->orderBy('company_name')->get();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $cadsInOtherQueries = [];
        foreach ($order_taking->order_Detail as $detail) {
            $cadsInOtherQueries[$detail->id] = UsCustomerOrderLatestDetails::where("pdf_id", $detail->pdf_id)->where("id", "!=", $detail->id)->count();
            $detail->previous_orders = getPreviousOrders($order_taking->customer_id, $detail->image);
        }

        $quotesCreated = UsCustomerOrderLastest::where(function ($q) use ($id) {
            $q->whereIn("status_order", [4, 5])->orWhere(function ($q1) use ($id) {
                $q1->where("quote_ref_id", "!=", null)->where("quote_ref_id", $id);
            });
        })->orderBy("id", "desc")->get();
        $supervisorLinkableQuotes = $this->getSupervisorLinkableQuotes($order_taking->customer_id, $id);
        $linkableQuoteGroups = $this->linkableQuoteGroupsForCustomer($order_taking->customer_id, $id);
        $createOrEditPage = true;

        return view('vendor.voyager.us_customer_order_leatest.edit', compact('orders', 'allnew', 'order_taking', 'customers', 'sale_represents', 'ups_shipment_services', 'cads', 'cadsInOtherQueries', 'quotesCreated', 'supervisorLinkableQuotes', 'linkableQuoteGroups', 'manual_design', 'createOrEditPage'));
    }

    public function update(Request $request, $id)
    {
        //     dd($request->all());

        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        if (!$order_taking) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        
        if(!checkUserRoles("admin") && $order_taking->status_order != 0){
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Access Error \n Query Proceed Or Cancelled', 'alert-type' => 'error']);
        }
        if (!hasRecordEditAccess($order_taking->sale_representative_id, $order_taking->customer)) {
            return redirect(url("admin/us-customer-order-latests"))->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }
        if (
            (int) $order_taking->status_order === 4
            && !checkUserRoles('developer')
            && !$request->input('quote_change_request_apply')
        ) {
            return redirect(url('admin/quote-change-requests/create/' . $id))->with([
                'message' => 'After a quote or invoice is created, submit a Quote Change Request. Changes are not applied until a manager approves.',
                'alert-type' => 'error',
            ]);
        }
        return $this->storeAndUpdate($request, $id);
    }

    public function storeAndUpdate($request, $id = 10054, $serial = null)
    {
        if ($id && ($request->isMethod('put') || $request->input('quote_change_request_apply'))) {
            $existingQuote = UsCustomerOrderLastest::find($id);
            if (
                $existingQuote
                && (int) $existingQuote->status_order === 4
                && !checkUserRoles('developer')
                && !$request->input('quote_change_request_apply')
            ) {
                $message = 'After a quote or invoice is created, submit a Quote Change Request. Changes are not applied until a manager approves.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }
                return redirect(url('admin/quote-change-requests/create/' . $id))->with([
                    'message' => $message,
                    'alert-type' => 'error',
                ]);
            }
        }
        DB::beginTransaction();
        if (checkUserRoles("developer", "debugging")) {
            return $this->storeAndUpdateFunctionality($request, $id, $serial);
        } else {
            try {
                return $this->storeAndUpdateFunctionality($request, $id, $serial);
            } catch (\Exception $e) {
                DB::rollback();
                return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
            }
        }
    }

    public function storeAndUpdateFunctionality($request, $id = 10054, $serial = null)
    {
        $checkQuoteProcessingRequire = $this->folding_carton_processing->checkQuoteProcessingRequire($id, $request);



        $isAjax = $request->ajax() || $request->wantsJson();

        $validator = Validator::make($request->all(), [
            //                "customer_id" => "required",
            "sale_representative_id" => "required"
        ]);
        if ($validator->fails()) {
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }
            return redirect()->back()->with(['message' => $validator->errors()->first(), 'alert-type' => 'error']);
        }
        $read_check = 1;

        // Validate reprint fields if tags == 1
        if ($request->tags == 1) {
            // Validate reprint_reason
            if (empty($request->reprint_reason) || trim($request->reprint_reason) == '') {
                $message = 'Reason of Reprint is required';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }
                return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
            }

            // Validate reprint_faults
            if (empty($request->reprint_faults) || !is_array($request->reprint_faults) || count($request->reprint_faults) == 0) {
                $message = 'Please select at least one fault option';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }
                return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
            }

            // Validate reprint_order_id for each project (will be validated in the loop)
            // We'll validate it when we loop through projects to ensure each project has a reprint_order_id
        }
        if (in_array(161, $request->imageid)) {
            // return redirect()->back()->with(['message' => 'Decal is in under production right now..', 'alert-type' => 'error']);
        }
        $cad_ids = $request->cad_no_id;
        if (is_array($cad_ids)) {
            $cad = \App\Pdf::whereIn("id", $cad_ids)->where("approve_duplicate", 1)->first();
            if ($cad) {
                $cadName = $cad->cad_no . " - " . $cad->name;
                $message = "Cad `$cadName` is Under Review Please Approve First";
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }
                return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
            }
        }
        $response = handleShipmentService($request->type, $request->ups_service);
        if (!$response["status"]) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $response["message"]], 400);
            }
            return redirect()->back()->with(['message' => $response["message"], 'alert-type' => 'error']);
        }

        //checkPantonColor
        $allFinishing = $request->all_finishing;
        $colors = $request->color;
        if (!empty($allFinishing)) {
            foreach ($allFinishing as $key => $finish) {
                if (in_array("Panton color", $finish)) {

                    if (array_key_exists($key, $colors) && array_key_exists(0, $colors[$key])) {
                        $color = $colors[$key][0];
                        if ($color < 1) {
                            $message = 'Panton Color is not less than 1';
                            if ($isAjax) {
                                return response()->json(['success' => false, 'message' => $message], 400);
                            }
                            return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                        }
                    } else {
                        $message = 'Panton Color is required';
                        if ($isAjax) {
                            return response()->json(['success' => false, 'message' => $message], 400);
                        }
                        return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                    }
                }
            }
        }
        $isQuantityChange = $isDimensionChange = $colorsChanged = $materialChanged = $newProjectAdded = $isfinishchange = false;
        $order_taking = UsCustomerOrderLastest::find($id) ?? new UsCustomerOrderLastest();


        if ($order_taking->status_order == 1 && $order_taking->processing == 1) {
            $message = 'Query is in processing';
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }
            return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
        }
        $project = null;
        if ($serial) {
            $project = Project::where("serial", $serial)->first();
            if (!$project) {
                $message = 'Project Not Found';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $message], 404);
                }
                return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
            } else {
                if (!checkUserRoles("admin") && !hasRecordAccess($project->user_id, @$project->customer->id)) {
                    $message = 'Project is not related to Auth User';
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $message], 403);
                    }
                    return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                }
            }
            $order_taking->project_id = $project->id;
            $customer_id = $project->customer->id;
        } else {
            $customer_id = @$order_taking->project->customer->id;
        }
        if (!empty($request->comments_for_manager)) {
            $oldComments = json_decode($order_taking->comments_for_manager, true) ?? [];
            $newComments = array_merge($oldComments, [now()->format('Y-m-d H:i:s') => $request->comments_for_manager]);
            $newComments = array_unique($newComments);
            $order_taking->comments_for_manager = json_encode($newComments);
        }

        $order_taking->job_date = $request->job_date;
        $order_taking->query_project_name = $request->query_project_name;
        $order_taking->tags = $request->tags;
        $order_taking->ref_invoice = $request->ref_invoice;
        $order_taking->quote_ref_id = $request->quote_ref_id;
        $order_taking->additional_tags = $request->additional_tags ? json_encode($request->additional_tags) : null;
        $order_taking->sample = in_array("Sample", $request->additional_tags ?? []) ? 1 : 0;

        // Save reprint fields if tags == 1
        if ($request->tags == 1) {
            $order_taking->reprint_reason = $request->reprint_reason;
            $order_taking->reprint_faults = json_encode($request->reprint_faults);
        } else {
            // Clear reprint fields if tags != 1
            $order_taking->reprint_reason = null;
            $order_taking->reprint_faults = null;
        }
        if (!empty($request->status_active)) {
            $order_taking->status_active = $request->status_active;
        }
        if (!$id) {
            $order_taking->customer_id = $customer_id;
            $orderId = UsCustomerOrderLastest::max('ref_order_id');
            $order_taking->ref_order_id = $orderId + 1;
            $order_taking->status_order = 0;
            $customerLeadSourceName = Customer::where('id', $customer_id)->value('zoho_lead_source');
            $order_taking->lead_source = ZohoLeadSource::idFromName($customerLeadSourceName);
            if (checkUserRoles("admin")) {
                $order_taking->sale_representative_id = $request->sale_representative_id;
            } else {
                if ($project) {
                    $order_taking->sale_representative_id = $project->user_id;
                } else {
                    $message = 'Project is rquired';
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $message], 400);
                    }
                    return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                }
            }
        } else {
            if (checkUserRoles("admin")) {
                $order_taking->sale_representative_id = $request->sale_representative_id;
            }
        }


        $cadIdsForQuery = [];
        $allIds = @$request['order_detail_ids'] ?? [];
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
            UsCustomerOrderLatestDetails::whereIn('linked_query_detail_id', (array) $order_detail_deleted_ids)
                ->update([
                    'linked_query_detail_id' => null,
                    'linked_query_detail_count' => null,
                ]);
            UsCustomerOrderLatestDetails::whereIn('id', @$order_detail_deleted_ids)->delete();
        }

        $order_taking->save();


        $detailIds = [];
        $claimedLinkedQueryDetails = [];
        $requestType = $request->type[0];
        $areaChanged = false;
        $areaAuto = false;
        if (!empty($request->cad_no_id)) {

            $__pdfs = DB::table("pdfs")->whereIn("id", $request->cad_no_id)->pluck("is_auto")->unique()->values()->toArray();
            if (count($__pdfs) > 1 && $requestType == 1) {
                $message = 'Mixing of Auto and Manual CADs is not allowed';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }
                return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
            }
            $areaAuto = $__pdfs[0] == 1;
        }

        foreach ($request->job_name as $key => $job_name) {

            // Validate reprint_order_id for each project if tags == 1
            if ($request->tags == 1) {
                if (empty($request->reprint_order_id[$key]) || !is_numeric($request->reprint_order_id[$key])) {
                    $projectNo = $key + 1;
                    $message = "Reprint Order is required for Project $projectNo";
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $message], 400);
                    }
                    return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                }
            }

            $skuNames = $request->sku_name[$key];
            if (count($skuNames) !== count(array_unique($skuNames))) {
                $message = 'Sku Name should be unique';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }
                return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
            }
            //                    ddWithUserId(43,$skuNames);

            $projectNo = $key + 1;
            $requestType = $request->type[$key];



            $order_taking_details = UsCustomerOrderLatestDetails::find(@$allIds[$key]);

            if (!$order_taking_details) {
                $newProjectAdded = (bool)$id;
                $order_taking_details = new  UsCustomerOrderLatestDetails;
                $order_taking->zoho_sync = 2;
                if ($requestType == 2) {
                    $order_taking_details->production_country = 2;
                }
            }


            $oldNoOfColors = $order_taking_details->no_of_color;
            if (dieLineAccessForQuery() && $requestType <= 4 && $order_taking->id > 4000) {
                $createNewCad = false;

                if (!empty($request->cad_no_id)) {
                    $cad_no_id = @$request->cad_no_id[$key];
                    // ddWithUserId(43,!$areaAuto && !$id);
                    $pdf = DB::table("pdfs")->select("id", "dxf_file1", "dxf_file2", "dxf_file3", "dimension", "area", "img", "die_length", "die_width", "die_height", "designer_name")->where("id", $cad_no_id)->first();
                    if ((!$areaAuto || $requestType != 1) || !$id || $cad_no_id != $order_taking_details->pdf_id) {

                        $order_taking_details->process_auto = 0;
                        // $order_taking_details->area_required = 1;
                        if ($pdf) {
                            //                                if($pdf->dimension != json_encode($request->dimensionall[$key]) && $requestType == 1){
                            //                                    $dimensions = json_encode($request->dimensionall[$key]);
                            //                                    $parentId = getCadParentId($order_taking->id);
                            //
                            //                                    $pdf = new \App\Pdf();
                            //                                    $pdf->product_type = $requestType == 1 ? 2 : ($requestType == 2 ? 1 : $requestType);
                            //                                    $pdf->product = @$request->imageid[$key];
                            //                                    $pdf->customer_id = $order_taking->customer_id;
                            //                                    $pdf->user_id = $order_taking->sale_representative_id;
                            //                                    $pdf->dimension = $dimensions;
                            //                                    $pdf->dieline_type = 1;
                            //                                    $pdf->p_id = $parentId;
                            //                                    $pdf->send_to_dieline = 3;
                            //                                    $pdf->name = $job_name;
                            //                                    $pdf->serial = generateUniqueSerialForPdf();
                            //                                    $pdf->is_auto = 1;
                            //                                    $pdf->area_auto = 1;
                            //                                    $pdf->save();
                            //                                    if($requestType == 1){
                            //                                        $order_taking_details->process_auto = 1;
                            //                                        $order_taking_details->area_required = 1;
                            //                                    }
                            //                                    $order_taking_details->pdf_id = $pdf->id;
                            //                                    $order_taking_details->dimension = $dimensions;
                            //                                    $pdf = DB::table("pdfs")->select("id", "dxf_file1", "dxf_file2", "dxf_file3", "dimension", "area", "img", "die_length", "die_width", "die_height", "designer_name")->where("id", $pdf->id)->first();
                            //                                }
                            //                                dd($pdf->dimension,json_encode($request->dimensionall[$key]));
                            $fireBaseUrlOfDXF = [$pdf->dxf_file1, $pdf->dxf_file2, $pdf->dxf_file3];
                            $fireBaseFileChanged = false;
                            foreach ($fireBaseUrlOfDXF as $keyForDxfFile => $dxf) {
                                $keyForDxfFile = $keyForDxfFile + 1;
                                $columnNameDXF = $keyForDxfFile == 1 ? "dfx_firebase_file" : "dfx_firebase_file_" . $keyForDxfFile;
                                if ($dxf !== $order_taking_details->$columnNameDXF) {
                                    $fireBaseFileChanged = true;
                                }
                                $order_taking_details->$columnNameDXF = $dxf;
                            }

                            //                                $order_taking_details->dfx_firebase_file = $pdf->dxf_file1;
                            //                                $order_taking_details->dfx_firebase_file_2 = $pdf->dxf_file2;
                            if (@$request->dimensionall[$key]) {
                                $newDimension = json_encode($request->dimensionall[$key]);
                                if ($newDimension != $pdf->dimension) {
                                    $pdfInOtherQueries = UsCustomerOrderLatestDetails::whereHas("main", function ($query) {
                                        $query->where("status_order", "!=", 6);
                                    })->where("pdf_id", $pdf->id)->where("id", "!=", $order_taking_details->id)->first();
                                    if ($pdfInOtherQueries) {
                                        // Types 1 & 4 share CAD strictly — block dimension change on a CAD used elsewhere.
                                        // Other types: create a new CAD with the updated dimensions instead.
                                        if (in_array((int) $requestType, [1, 4], true)) {
                                            DB::rollBack();
                                            $orderRef = $pdfInOtherQueries->main->order_ref;
                                            $message = "CAD is already used in query $orderRef";
                                            if ($isAjax) {
                                                return response()->json(['success' => false, 'message' => $message], 400);
                                            }
                                            return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                                        }

                                        $dimensions = $newDimension;
                                        $parentId = getCadParentId($order_taking->id);

                                        $pdf = new \App\Pdf();
                                        $pdf->product_type = $requestType == 1 ? 2 : ($requestType == 2 ? 1 : $requestType);
                                        $pdf->product = @$request->imageid[$key];
                                        $pdf->customer_id = $order_taking->customer_id;
                                        $pdf->user_id = $order_taking->sale_representative_id;
                                        $pdf->dimension = $dimensions;
                                        $pdf->dieline_type = 1;
                                        $pdf->p_id = $parentId;
                                        $pdf->send_to_dieline = 3;
                                        $pdf->name = $job_name;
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
                                        $cad_no_id = $pdf->id;
                                        $pdf = DB::table("pdfs")->select("id", "dxf_file1", "dxf_file2", "dxf_file3", "dimension", "area", "img", "die_length", "die_width", "die_height", "designer_name")->where("id", $pdf->id)->first();
                                    } else {
                                        $pdf = AppPdf::find($pdf->id);
                                        $pdf->dimension = $newDimension;
                                        $pdf->save();
                                    }
                                }
                            }

                            if ($order_taking_details->area != $pdf->area) {
                                $areaChanged = true;
                            }
                            $order_taking_details->area = $pdf->area;
                            $order_taking_details->file = $pdf->img;
                            $order_taking_details->pdf_id = $cad_no_id;
                            //                            dd($pdf);
                            $order_taking->last_designer_id = $pdf->designer_name ?? 0;
                            $order_taking_details->lenght = $pdf->die_length;
                            $order_taking_details->width = $pdf->die_width;
                            $order_taking_details->height = $pdf->die_height;
                            $order_taking_details->dimension = $pdf->dimension;
                            $order_taking_details->save();

                            foreach ($fireBaseUrlOfDXF as $keyForDxfFile => $dxf) {
                                if ($keyForDxfFile == 0) {
                                    $isURL = filter_var($dxf, FILTER_VALIDATE_URL) !== false;
                                    if ($dxf && $isURL && ($fireBaseFileChanged || checkUserRoles("developer")) && $requestType == 1) {
                                        $encodedURL = urlencode($dxf);
                                        $response = Http::get("https://dxf-api2.vercel.app/api/dxf-dimensions?dxfFileUrl=$encodedURL");
                                        $response = $response->json();
                                        if (array_key_exists("width", $response) && array_key_exists("length", $response)) {
                                            $length = $response["length"];
                                            $width = $response["width"];
                                            $order_taking_details->die_length = $length;
                                            $order_taking_details->die_width = $width;
                                            //                                                $xmlMachines = XmlMachine::where("file_type", 2)->where("status", 1)->get();
                                            $xmlMachines = DB::table("xml_machines")->select("length", "width")->where("file_type", 2)->where("status", 1)->get();
                                            $check = false;
                                            foreach ($xmlMachines as $xmlMachine) {
                                                if ($length <= $xmlMachine->length && $width <= $xmlMachine->width) {
                                                    $check = true;
                                                    break;
                                                } elseif ($width <= $xmlMachine->length && $length <= $xmlMachine->width) {
                                                    $check = true;
                                                    break;
                                                }
                                            }
                                            if (!$check) {
                                                return redirect('admin/us-customer-order-latests')->with(['message' => "Project $projectNo, DXF size is greater than Machine Size", 'alert-type' => 'error']);
                                            }
                                        } else {
                                            return redirect('admin/us-customer-order-latests')->with(['message' => "Project $projectNo, Area Not Found", 'alert-type' => 'error']);
                                        }
                                    }
                                }
                            }


                            $orderNo = $order_taking_details->order_no;

                            foreach ($fireBaseUrlOfDXF as $keyForDxfFile => $dxf) {
                                $keyForDxfFile = $keyForDxfFile + 1;
                                $project_id = $keyForDxfFile == 1 ? $orderNo : $orderNo . "_" . $keyForDxfFile;


                                //                               dd($filePath);


                                $columnNameDXF = $keyForDxfFile == 1 ? "dxf_file_path" : "dxf_file_path_" . $keyForDxfFile;

                                if ($dxf && $requestType == 1) {
                                    try {
                                        $response = Http::withOptions(['stream' => true])->get($dxf);

                                        if ($response->status() !== 200) {
                                            return response()->json(['error' => 'Failed to download file'], 500);
                                        }

                                        $filePath = 'public/tem-dxf/downloaded_file.dxf';
                                        Storage::put($filePath, $response->body());
                                        $filePath = "https://erp.print247.us/storage/tem-dxf/downloaded_file.dxf";
                                        $dynamicurl = check_ip();
                                        $url = $dynamicurl . "/uploader/uploadbyfirebase.php";
                                        $options = [
                                            'project_id' => $project_id,
                                            'url' => $filePath
                                        ];
                                        //                                            dd($options,$filePath);
                                        $response = Http::timeout(10)->get($url, $options);
                                        //                                            dd($response->body(),$url,$filePath);
                                        if ($response->successful()) {
                                            $order_taking_details->$columnNameDXF = $response->body();
                                        }
                                    } catch (\Exception $e) {
                                        dd($e);
                                        $message = $e->getMessage();
                                        if ($isAjax) {
                                            return response()->json(['success' => false, 'message' => $message], 500);
                                        }
                                        return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                                    }
                                } else {
                                    $order_taking_details->$columnNameDXF = null;
                                }
                            }
                            $oldDimensions = json_decode($pdf->dimension, true);
                        } else {
                            if (in_array($requestType, [2, 3])) {
                                $createNewCad = true;
                            } else {
                                $message = 'Invalid CAD No';
                                if ($isAjax) {
                                    return response()->json(['success' => false, 'message' => $message], 400);
                                }
                                return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                            }
                        }
                    } else {
                        if (@$pdf->dimension != json_encode($request->dimensionall[$key]) && $requestType == 1) {
                            $dimensions = json_encode($request->dimensionall[$key]);
                            $parentId = getCadParentId($order_taking->id);

                            $pdf = new \App\Pdf();
                            $pdf->product_type = $requestType == 1 ? 2 : ($requestType == 2 ? 1 : $requestType);
                            $pdf->product = @$request->imageid[$key];
                            $pdf->customer_id = $order_taking->customer_id;
                            $pdf->user_id = $order_taking->sale_representative_id;
                            $pdf->dimension = $dimensions;
                            $pdf->dieline_type = 1;
                            $pdf->p_id = $parentId;
                            $pdf->send_to_dieline = 3;
                            $pdf->name = $job_name;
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
                            $pdf = DB::table("pdfs")->select("id", "dxf_file1", "dxf_file2", "dxf_file3", "dimension", "area", "img", "die_length", "die_width", "die_height", "designer_name")->where("id", $pdf->id)->first();
                        }
                    }
                } else {
                    $createNewCad = true;


                    //                        $calculatedArea = null;
                    //
                    //
                    //                        $order_taking_details->area = $calculatedArea;


                }
                if ($createNewCad) {

                    $productsWithoutDielineId = UsCustomerOrderImg::where('status', 1)->where('type', 2)->where("dieline_id", null)->pluck("id")->toArray();
                    if (in_array(@$request->imageid[$key], $productsWithoutDielineId)) {
                        $message = "Please Select for this Product";
                        if ($isAjax) {
                            return response()->json(['success' => false, 'message' => $message], 400);
                        }
                        return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                    }
                    $dimensions = json_encode($request->dimensionall[$key]);
                    $parentId = getCadParentId($order_taking->id);

                    $pdf = new \App\Pdf();
                    $pdf->product_type = $requestType == 1 ? 2 : ($requestType == 2 ? 1 : $requestType);
                    $pdf->product = @$request->imageid[$key];
                    $pdf->customer_id = $order_taking->customer_id;
                    $pdf->user_id = $order_taking->sale_representative_id;
                    $pdf->dimension = $dimensions;
                    $pdf->dieline_type = 1;
                    $pdf->p_id = $parentId;
                    $pdf->send_to_dieline = 3;
                    $pdf->name = $job_name;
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

                    //                        if ($requestType == 1 && auth()->user()->id == 43) {
                    //                            $order_taking_details->area = 0;
                    //                            $urlfirebaseimage = getDxfFile($pdf);
                    //
                    //
                    //                            $pdf->dxf_file1 = $urlfirebaseimage;
                    //                            $pdf->save();
                    //
                    //                            $order_taking_details->dfx_firebase_file = $urlfirebaseimage;
                    //                            $response = Http::withOptions(['stream' => true])->get($urlfirebaseimage);
                    ////                            dd($response);
                    //                            if ($response->status() !== 200) {
                    //                                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Failed to download file']);
                    //                            }
                    //                            $dynamicurl = check_ip();
                    //                            $url = $dynamicurl . "/uploader/uploadbyfirebase.php";
                    //                            $order_taking_details->save();
                    ////                            dd($order_taking_details);
                    //                            $options = [
                    //                                'project_id' => $order_taking_details->order_no,
                    //                                'url' => $urlfirebaseimage
                    //                            ];
                    //                            $response = Http::timeout(10)->get($url, $options);
                    //                            if ($response->successful()) {
                    //                                $order_taking_details->dxf_file_path = $response->body();
                    //                            }
                    //                        }
                    //                        $order_taking_details->auto=1;


                }
                $cadIdsForQuery[] = $pdf->id;
            } else {
                $order_taking_details->dimension = json_encode(@$request->dimensionall[$key]);

                $oldDimensions = @$request->dimensionall[$key];
            }

            if ($order_taking_details->board_id != @$request->board_id[$key]) {
                $materialChanged = true;
            }
            if (trim($order_taking_details->special_requirement) != trim($request->special_requirement[$key])) {
                $read_check = 0;
            }

            $order_taking_details->query_project_name = $request->query_project_name;
            $order_taking_details->previous_order_ref = @$request->previous_order[$key];
            $order_taking_details->special_requirement = $request->special_requirement[$key];
            $order_taking_details->job_name = $job_name;
            $order_taking_details->us_customer_order_id = $order_taking->id;
            $order_taking_details->board_id = @$request->board_id[$key];
            $order_taking_details->shipping_charges = 0;
            if (@$request->printing_option_check[$key]) {
                $order_taking_details->printing_option_check = json_encode($request->printing_option_check[$key]);
            }

            if (!$isDimensionChange && checkIfOldNewValuesSame(json_decode($order_taking_details->dimension, true), @$oldDimensions ?? [])) {
                $isDimensionChange = true;
                $order_taking_details->old_detail_id = null;
            }

            if (!$isQuantityChange) {
                if ($order_taking_details->no_of_qty != $request->no_of_sku[$key]) {
                    $isQuantityChange = true;
                } else {
                    for ($i = 1; $i <= 3; $i++) {
                        if (!$isQuantityChange) {
                            $column = "sku_qty$i";
                            $oldQty = array_map('intVal', json_decode($order_taking_details->$column));
                            $newQty = array_map('intVal', @$request->$column[$key]);
                            if (array_sum($oldQty) != array_sum($newQty)) {
                                $isQuantityChange = true;
                            } else {
                                foreach ($oldQty as $__Qty_Key => $__Qty) {
                                    if ($isQuantityChange) {
                                        break;
                                    }
                                    $isQuantityChange = $__Qty != $newQty[$__Qty_Key];
                                }
                            }
                        }
                    }
                }
            }
            $is_machine_change = false;

            $newmachineused = assignMachineSingleDetail($order_taking_details);
            $oldmachineused = json_decode($order_taking_details->machineused, true); // array banana zaroori

            // Null handling (in case DB me empty ya null ho)
            $oldmachineused = $oldmachineused ?? [];

            sort($newmachineused);
            sort($oldmachineused);

            if ($newmachineused != $oldmachineused) {
                $is_machine_change = true;
            }


            //                if ($id == 9057 && auth()->user()->id == 43) {
            //                    $order_taking_details->area = 0;
            //                    $pdf = \App\Pdf::find($order_taking_details->pdf_id);
            //                    $urlfirebaseimage = getDxfFile($pdf);
            //
            //
            //                    $pdf->dxf_file1 = $urlfirebaseimage;
            //                    $pdf->save();
            //
            //                    $order_taking_details->dfx_firebase_file = $urlfirebaseimage;
            //                    $response = Http::withOptions(['stream' => true])->get($urlfirebaseimage);
            ////                            dd($response);
            //                    if ($response->status() !== 200) {
            //                        return response()->json(['error' => 'Failed to download file'], 500);
            //                    }
            //                    $dynamicurl = check_ip();
            //                    $url = $dynamicurl . "/uploader/uploadbyfirebase.php";
            //                    $order_taking_details->save();
            ////                            dd($order_taking_details);
            //                    $options = [
            //                        'project_id' => $order_taking_details->order_no,
            //                        'url' => $urlfirebaseimage
            //                    ];
            //                    $response = Http::timeout(10)->get($url, $options);
            //                    if ($response->successful()) {
            //                        $order_taking_details->dxf_file_path = $response->body();
            //                    }
            //                }
            $order_taking_details->design_id = @$request->design_id[$key];
            $order_taking_details->image = @$request->imageid[$key];
            // ddWithUserId(43,$request->all());
            //dddddddddddddddddddddddddd
            $order_taking_details->type = $requestType;
            $order_taking_details->color = @$request->color[$key][0];

            $order_taking_details->unit = "mm";


            $order_taking_details->sku_name = json_encode($request->sku_name[$key]);
            $order_taking_details->sku_qty1 = json_encode($request->sku_qty1[$key]);
            $order_taking_details->sku_qty2 = json_encode($request->sku_qty2[$key]);
            $order_taking_details->sku_qty3 = json_encode($request->sku_qty3[$key]);
            $order_taking_details->no_of_qty = $request->no_of_sku[$key];


            $order_taking_details->shipping = 0;
            $order_taking_details->time = @$request->time[$key];
            $order_taking_details->ups_service = @$request->ups_service[$key];
            if (@$request->sample_create[$key]) {
                $order_taking_details->sample_create = @$request->sample_create[$key];
            }
            if (@$request->rec_die[$key]) {
                $order_taking_details->rec_die = @$request->rec_die[$key];
            }
            //                $order_taking_details->rec_die = @$request->rec_die[$key];

            if ($requestType == 2) {
                if (!in_array(@$request->micro[$key][0], thicknessMicrons())) {
                    $message = 'Microns are ';
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $message], 400);
                    }
                    return redirect()->back()->with(['message' => $message, 'alert-type' => 'success']);
                }
            }

            $order_taking_details->barrier_material = @$request->barrier_material[$key] ? json_encode(@$request->barrier_material[$key]) : null;
            $order_taking_details->sample_img = @$request->sample_img[$key] ? json_encode(@$request->sample_img[$key]) : null;
            $order_taking_details->thickness_micro = @$request->micro[$key][0];
            $order_taking_details->thickness_mil = @$request->mil[$key][0];
            $order_taking_details->direction = @$request->direction[$key][0];
            $order_taking_details->core_dia = @$request->core_dia[$key][0];
            $order_taking_details->maximum_roll_dia = @$request->maximum_roll_dia[$key][0];
            $order_taking_details->no_of_label_per_roll = @$request->no_of_label_per_roll[$key][0];
            $order_taking_details->label_type = @$request->label_type[$key][0];
            $order_taking_details->blister_count = @$request->blister_count[$key] && @$request->blister_count[$key] != 0 ? @$request->blister_count[$key] : null;
            $order_taking_details->mold_count = @$request->mold_count[$key] && @$request->mold_count[$key] != 0 ? @$request->mold_count[$key] : null;
            $order_taking_details->no_of_ups_peptide_strip = @$request->no_of_ups_peptide_strip[$key][0];

            if ($order_taking_details->blister_count < 1 && $order_taking_details->image == 47) {
                ddWithUserId(43, $order_taking_details, @$request->blister_count[$key], $request->blister_count);
                $message = 'Blister count is required and must be greater than 0';
                if ($isAjax) {
                    return response()->json([
                        'success' => false,
                        'message' => $message
                    ]);
                }

                return redirect('admin/us-customer-order-latests')->with(['message' => $message, 'alert-type' => 'error']);
            }


            if ($order_taking_details->mold_count < 1 && $order_taking_details->image == 166) {
                $message = 'Mold count is required and must be greater than 0';
                if ($isAjax) {
                    return response()->json([
                        'success' => false,
                        'message' => $message
                    ]);
                }

                return redirect('admin/us-customer-order-latests')->with(['message' => $message, 'alert-type' => 'error']);
            }

            // ddWithUserId(43,$request->all());

            $finishingValue = [];
            $allFinishing = @$request->all_finishing[$key] ?? [];
            $allFinishing = array_filter($allFinishing);
            $type = $requestType == 2 ? 1 : ($requestType == 1 ? 2 : $requestType);

            // ddWithUserId(43,$allFinishing);

            foreach ($allFinishing as $singlefinish) {
                $explode = explode(' | ', $singlefinish);
                if (count($explode) == 2) {
                } else {
                    $explode = explode(' |', $explode[0]);
                }
                $finishingValue[$explode[0]] = @$explode[1];
            }
            $finishingValue = $this->filterFinishingIds($finishingValue, $type);


            $finishingIds = FinishingOption::whereIn('name', array_keys($finishingValue))->where("status_active", 1)->where('file_type', $type)->pluck("id", "name")->toArray();
            $new_finishes = $this->groupFinishesBySaveColumn(array_keys($finishingValue), $type);

            // ddWithUserId(43, $new_finishes);
            if (@$new_finishes['hanghole']) {
                if (containsYes($new_finishes['hanghole'])) {
                    $order_taking_details->hanghole = 1;
                    removeYes($new_finishes['hanghole']);
                    $order_taking_details->hole = @$new_finishes['hanghole'][0];
                } else {
                    $order_taking_details->hanghole = 0;
                }
            } else {
                $order_taking_details->hanghole = 0;
            }

            if (@$new_finishes['tear_notch']) {
                if (containsYes(@$new_finishes['tear_notch'])) {
                    $order_taking_details->tear_notch = 1;
                } else {
                    $order_taking_details->tear_notch = 0;
                }
            } else {
                $order_taking_details->tear_notch = 0;
            }
            $order_taking_details->first = json_encode(@$new_finishes['first']);
            $order_taking_details->pasting = json_encode(@$new_finishes['pasting']);
            $order_taking_details->glass = json_encode(@$new_finishes['glass']);
            $order_taking_details->extra_finishes = json_encode(@$new_finishes['extra_finishes']);
            $order_taking_details->zipper = @$new_finishes['zipper'][0];

            // Save reprint_order_id if tags == 1
            if ($request->tags == 1 && !empty($request->reprint_order_id[$key])) {
                $order_taking_details->reprint_order_id = (int)$request->reprint_order_id[$key];
            } else {
                $order_taking_details->reprint_order_id = null;
            }

            $linkedItems = UsCustomerOrderLatestDetails::normalizeLinkedSelections($request->linked_children[$key] ?? []);
            $linkedQuoteError = $this->linkedQueryDetailsError(
                $order_taking,
                $order_taking_details,
                $linkedItems,
                $claimedLinkedQueryDetails,
                $key + 1
            );
            if ($linkedQuoteError) {
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $linkedQuoteError], 400);
                }
                return redirect()->back()->with(['message' => $linkedQuoteError, 'alert-type' => 'error']);
            }
            foreach ($linkedItems as $linkedItem) {
                $claimedLinkedQueryDetails[] = (int) $linkedItem['id'];
            }
            $dimensions_1dp = truncatedDimensions(json_decode($order_taking_details->dimension));
            $order_taking_details->dimensions_1dp = $dimensions_1dp ? implode(",", $dimensions_1dp) : null;
            $order_taking_details->save();
            $this->syncLinkedQueryChildren($order_taking_details, $linkedItems);

            $attachmentService = app(ProjectAttachmentService::class);
            $draftToken = $request->project_attachment_draft_token[$key] ?? null;
            $attachmentPayload = $request->project_attachments[$key] ?? null;
            $attachmentService->persistForDetail(
                (int) $order_taking_details->id,
                $attachmentPayload,
                $draftToken
            );

            $same_qty_found = queryDetailQtysMatch($order_taking_details->id);
            $order_taking_details->same_qty_found = $same_qty_found;
            $order_taking_details->save();



            //                if($order_taking_details->first!=json_decode(@$new_finishes['first'])){
            //                    $isfinishchange=true;
            //                }
            //                if($order_taking_details->pasting!=json_decode(@$new_finishes['pasting'])){
            //                    $isfinishchange=true;
            //                }
            //                if($order_taking_details->glass!=json_decode(@$new_finishes['glass'])){
            //                    $isfinishchange=true;
            //                }
            //                if($order_taking_details->extra_finishes!=json_encode(@$new_finishes['extra_finishes'])){
            //                    $isfinishchange=true;
            //                }
            //                if($order_taking_details->zipper!=@$new_finishes['zipper'][0]){
            //                    $isfinishchange=true;
            //                }
            $lamination_finishes = [25, 27, 99];

            $finishingIds = array_merge($finishingIds, onlyPricingFinishIds());

            $existingFinishes = QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)
                ->pluck('finishing_id')->toArray();
            $added = array_intersect($lamination_finishes, array_diff($finishingIds, $existingFinishes));
            $removed = array_intersect($lamination_finishes, array_diff($existingFinishes, $finishingIds));
            if (count($added) > 0 || count($removed) > 0) {
                $isfinishchange = true;
            }

            QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->whereNotIn("finishing_id", $finishingIds)->delete();

            foreach ($finishingValue as $finishingName => $value) {
                $finishing_id = @$finishingIds[$finishingName];
                if ($finishing_id) {
                    if (!in_array($finishing_id, onlyPricingFinishIds())) {
                        $finishing = QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->where("finishing_id", $finishing_id)->first() ?? new QueryDetailFinishing();
                        if ($finishing_id == 90) {
                        }
                        $finishing->finishing_id = $finishingIds[$finishingName];
                        $finishing->value = $value;
                        $finishing->query_detail_id = $order_taking_details->id;
                        if ($id == null) {
                            $finishing->status = 1;
                        } else {
                            if (@$request->select[$order_taking_details->id][$finishingIds[$finishingName]]) {
                                $finishing->status = $request->select[$order_taking_details->id][$finishingIds[$finishingName]];
                                if ($finishing->status == 1) {
                                    $finishing->forcefully = 1;
                                }
                            }
                            if (@$request->select[$order_taking_details->id][$finishingIds[$finishingName]] == 2) {
                                $finishing->status = 0;
                                $finishing->forcefully = 0;
                            }
                        }
                        $finishing->save();
                    }
                } else {
                    $message = "Finishing Name `$finishingName` with File Type `$type` not found";
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $message], 400);
                    }
                    return redirect()->back()->with(['message' => $message, 'alert-type' => 'error']);
                }
            }
            $count = 1;
            $skuIds = [];
            foreach ($request->sku_name[$key] as $key11 => $single_name) {
                $skuName = SkuName::where("name", $single_name)->where("query_detail_id", $order_taking_details->id)->first() ?? new SkuName();
                $skuName->query_detail_id = $order_taking_details->id;
                $skuName->name = $single_name;
                $skuName->tier1 = $request->sku_qty1[$key][$key11];
                $skuName->tier2 = $request->sku_qty2[$key][$key11];
                $skuName->tier3 = $request->sku_qty3[$key][$key11];
                $skuName->ComponentName = $order_taking_details->order_no . "_" . $count;
                $skuName->save();
                $count++;
                $skuIds[] = $skuName->id;
            }
            SkuName::whereNotIn('id', $skuIds)->where("query_detail_id", $order_taking_details->id)->delete();


            $detailIds[] = $order_taking_details->id;
            $order_taking_details->refresh(); // DB se fresh values load ho jayengi
            UpdateColors($order_taking_details, $order_taking_details->all_finishing->pluck('finishing_id')->toArray());

            $newNoOfColors = $order_taking_details->no_of_color;
            //            if(auth()->user()->id==54){
            //
            //                dd($oldNoOfColors,$newNoOfColors);
            //            }
            if ($newNoOfColors != $oldNoOfColors) {
                $colorsChanged = true;
            }
        }

        if ($id) {
            if ($requestType == 1) {
                //                    $finishchange=finishChanged($order_taking->order_Detail);


                if ($order_taking->status_for_die == 2) {

                    if ($colorsChanged || $areaChanged || $newProjectAdded || $is_machine_change || $checkQuoteProcessingRequire) {
                        $order_taking->status_for_die = 1;
                    }
                } else {
                    $order_taking->status_for_die = 1;
                }
            } else {
                if ($requestType > 4) {
                    if ($order_taking->status_for_die = 2) {
                        if ($isDimensionChange || $newProjectAdded) {
                            $order_taking->status_for_die = 1;
                        }
                    }
                    //other type
                } else {
                    $order_taking->status_for_die = 2;
                }
            }
        } else {
            if ($requestType > 4) {
                $order_taking->status_for_die = 1;
            }
            $order_taking->status_order = 0;
        }
        $order_taking->read_check = $read_check;
        $additional_tags = $order_taking->additional_tags ? (json_decode($order_taking->additional_tags) ?? []) : [];
        $ribbinTags = getTagsFromQuery($order_taking);
        $allTags = array_merge($ribbinTags, $additional_tags);
        $order_taking->additional_tags = $allTags ? json_encode(array_unique(array_values($allTags))) : null;
        $order_taking->save();
        $order_taking->cads()->sync($cadIdsForQuery);

        $reprintHoldMessage = null;
        if (checkUserRoles('developer')) {
            if ((int) $order_taking->tags === 1) {
                $reprintSync = $this->syncReprintApprovals($order_taking);
                $reprintHoldMessage = $reprintSync['all_approved'] ? null : $reprintSync['message'];
            } else {
                $this->cancelPendingReprintApprovals($order_taking->id);
                $this->setReprintHold($order_taking, false);
            }
        }

        $linkedQtyWarning = $this->linkedQtyMismatchWarningMessage($order_taking);

        if ($request->save_type == "save_and_proceed") {
            $request->dieline_proceed = 1;
            $result = $this->dielineProceedFunctionality($request, $order_taking->id);
            if ($result["alert-type"] == "error") {
                DB::rollBack();
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $result['message'] ?? 'Error occurred'], 400);
                }
                return redirect('admin/us-customer-order-latests')->with($result);
            }
            DB::commit();
            $proceedMessage = 'Proceed to Dieline Successfully';
            $proceedAlert = 'success';
            if ($reprintHoldMessage) {
                $proceedMessage .= ' — Reprint approval pending: ' . $reprintHoldMessage;
                $proceedAlert = 'warning';
            }
            if ($linkedQtyWarning) {
                $proceedMessage .= ' — ' . $linkedQtyWarning;
                $proceedAlert = 'warning';
            }
            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'message' => $proceedMessage,
                    'alert_type' => $proceedAlert,
                    'linked_qty_warning' => $linkedQtyWarning,
                    'reprint_hold' => (int) ($order_taking->reprint_hold ?? 0),
                ]);
            }
            return redirect('admin/us-customer-order-latests')->with([
                'message' => $proceedMessage,
                'alert-type' => $proceedAlert,
            ]);
        }

        DB::commit();

        $successMessage = 'Order Generated Successfully';
        $alertType = 'success';
        if ($reprintHoldMessage) {
            $successMessage .= ' — Reprint approval pending: ' . $reprintHoldMessage;
            $alertType = 'warning';
        }
        if ($linkedQtyWarning) {
            $successMessage .= ' — ' . $linkedQtyWarning;
            $alertType = 'warning';
        }

        // For AJAX requests
        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'alert_type' => $alertType,
                'linked_qty_warning' => $linkedQtyWarning,
            ]);
        }

        return redirect('admin/us-customer-order-latests')->with([
            'message' => $successMessage,
            'alert-type' => $alertType,
        ]);
    }

    public
    function destroy(Request $request)
    {
        $id = $request->order_taking_id;
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        $order_taking_detail = UsCustomerOrderLatestDetails::with('job_process')->where('us_customer_order_id', $order_taking->id)->get();
        if ($order_taking->order_quotation == null) {

            if ($order_taking_detail) {
                foreach ($order_taking_detail as $detail) {
                    foreach ($detail->job_process as $process) {
                        ($process->delete());
                    }
                    $detail->delete();
                }
            }
        } else {
            if ($order_taking_detail) {
                foreach ($order_taking_detail as $detail) {
                    foreach ($detail->job_process as $process) {
                        ($process->delete());
                    }
                    $detail->delete();
                }
            }
        }
        $order_taking->delete();
        return redirect('admin/us-customer-order-latests')->with(['message' => 'Deleted Successfully', 'alert-type' => 'error']);
    }

    public function filterFinishingIds($finishingValue, $type)
    {
        $finishes = FinishingOption::whereIn('name', array_keys($finishingValue))->where("status_active", 1)->where('file_type', $type)->pluck('name', 'id')->toArray();
        $childFinishes = FinishingOption::whereIn('name', array_keys($finishingValue))->whereNotNull('p_finish_id')->get();
        foreach ($childFinishes as $childFinish) {
            if (!in_array($childFinish->p_finish_id, array_keys($finishes))) {
                if (array_key_exists($childFinish->name, $finishingValue)) {
                    unset($finishingValue[$childFinish->name]);
                }
            }
        }
        return $finishingValue;
    }

    /**
     * Group finishing option names by save column.
     * Prefers finishing_options.save_in_column; if null/empty, uses finishing_attributes.save_column_name.
     *
     * @param  array<int, string>  $finishNames
     * @param  int|string  $type
     * @return array<string, list<string>>
     */
    public function groupFinishesBySaveColumn(array $finishNames, $type): array
    {
        $finishNames = array_values(array_filter(array_map('strval', $finishNames), function ($name) {
            return trim($name) !== '';
        }));

        if ($finishNames === []) {
            return [];
        }

        $options = FinishingOption::query()
            ->whereIn('name', $finishNames)
            ->where('status_active', 1)
            ->where('file_type', $type)
            ->get(['id', 'name', 'finishing_attribute', 'save_in_column']);

        $attrIds = $options->pluck('finishing_attribute')->filter()->unique()->values()->all();
        $attrSaveColumns = $attrIds === []
            ? []
            : FinishingAttribute::whereIn('id', $attrIds)->pluck('save_column_name', 'id')->toArray();

        $newFinishes = [];
        foreach ($options as $option) {
            $column = trim((string) ($option->save_in_column ?? ''));
            if ($column === '') {
                $column = trim((string) ($attrSaveColumns[$option->finishing_attribute] ?? ''));
            }
            if ($column === '') {
                continue;
            }

            if (!isset($newFinishes[$column])) {
                $newFinishes[$column] = [];
            }
            $newFinishes[$column][] = $option->name;
        }

        if (isset($newFinishes['zipper']) && count($newFinishes['zipper']) > 1) {
            $newFinishes['zipper'] = [implode(', ', $newFinishes['zipper'])];
        }

        return $newFinishes;
    }

    public
    function dieline($id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'usOrderImg')->find($id);
        if (!checkUserRoles("admin")) {
            if (!checkUserRoles("dieline") || $order_taking->status_order != 1) {
                return redirect(url("admin/us-customer-order-latests"));
            }
            if ($order_taking->order_Detail->first()->type < 5 && dieLineAccessForQuery($order_taking->sale_representative_id)) {
                return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Please Change from Dieline module"]);
            }
        }
        $admin_setting = AdminSetting::where('name', 'query_folding_carton_new_view')->first();

        $customers = Customer::where('status_active', 1)->get();;
        $boards = LamitechBoard::all();
        $patterns = LamitechPattern::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();

        $base_us_customer_order_img = UsCustomerOrderImg::query();
        $us_customer_order_img = clone $base_us_customer_order_img;

        $orderimg1 = $us_customer_order_img->where('id', $order_taking->order_Detail[0]->image)->first();

        $us_customer_order_img_type = clone $base_us_customer_order_img;
        $orderimg = $us_customer_order_img_type->where('type', $orderimg1->type)->get();
        $us_customer_order_img_type2 = clone $base_us_customer_order_img;
        $orders = $us_customer_order_img_type2->where('type', 2)->get();
        $us_customer_order_img_type1 = clone $base_us_customer_order_img;
        $mylor = $us_customer_order_img_type1->where('type', 1)->get();

        $base_us_order_material = UsOrderMaterial::query();
        $material_clone = clone $base_us_order_material;
        $material = $material_clone->get();
        $material_clone_type1 = clone $base_us_order_material;
        $material1 = $material_clone_type1->where('type', 1)->orderBy('product_name')->get();
        $material_clone_type2 = clone $base_us_order_material;
        $material2 = $material_clone_type2->where('type', 2)->orderBy('product_name')->get();
        $material_clone_type3 = clone $base_us_order_material;
        $material3 = $material_clone_type3->where('type', 3)->orderBy('product_name')->get();
        $material_clone_type4 = clone $base_us_order_material;
        $material4 = $material_clone_type4->where('type', 4)->orderBy('product_name')->get();
        $material_clone_type10 = clone $base_us_order_material;
        $material8 = $material_clone_type10->where('type', 8)->orderBy('product_name')->get();
        $material_clone_type10 = clone $base_us_order_material;
        $material10 = $material_clone_type10->where('type', 10)->orderBy('product_name')->get();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();

        return view('vendor.voyager.us_customer_order_leatest.dieline2', compact('admin_setting', 'ups_shipment_services', 'material10', 'material8', 'order_taking', 'orders', 'mylor', 'customers', 'boards', 'patterns', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4'));
    }

    public
    function dieline_update(Request $request, $id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'usOrderImg')->find($id);
        if (!checkUserRoles("admin")) {
            if (!checkUserRoles("dieline") || $order_taking->status_order != 1) {
                return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "You are not authorized to update the dieline"]);
            }
            if ($order_taking->order_Detail->first()->type < 5 && dieLineAccessForQuery($order_taking->sale_representative_id)) {
                return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Please Change from Dieline module"]);
            }
        }

        DB::beginTransaction();
        try {
            $type = 0;
            foreach ($request->editid as $key => $detailid) {

                $order_taking_details = UsCustomerOrderLatestDetails::find($detailid);
                $type = $order_taking_details->type;

                //                $order_taking_details->file = @$request->img[$key];
                if (@$request->weight_calculate_other[$detailid]) {
                    $order_taking_details->weight_calculate_other = @$request->weight_calculate_other[$detailid];
                    //                    $order_taking_details->single_unit_weight = json_encode([@$request->weight_calculate_other[$detailid]]);
                }
                if (@$request->area[$detailid]) {
                    $order_taking_details->area = @$request->area[$detailid];
                }
                if (@$request->img[$key]) {
                    $order_taking_details->file = @$request->img[$key];
                }

                $order_taking->processing = 0;
                $order_taking_details->save();
            }
            $order_taking->status_order = 2;

            $order_taking->save();

            DB::commit();
            return redirect('admin/us-customer-order-latests')->with(['message' => 'Dieline Update Successfully', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect('admin/us-customer-order-latests')->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    public
    function create_quote($id)
    {
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();
        $customers = Customer::where('status_active', 1)->get();;
        $boards = LamitechBoard::all();
        $patterns = LamitechPattern::all();
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->with('usOrderImg')->find($id);
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orderimg1 = UsCustomerOrderImg::where('id', $order_taking->order_Detail[0]->image)->first();
        /*dd($orderimg1);*/
        //        $orderimg = UsCustomerOrderImg::where('type', $orderimg1->type)->get();


        //        dd($order_taking);
        return view('vendor.voyager.us_customer_order_leatest.create_quote', compact('order_taking', 'orders', 'mylor', 'customers', 'boards', 'patterns', 'sale_represents', 'material'));
    }

    private function applySecondaryFacilitiesFromRequest($detail, Request $request): void
    {
        if (!checkUserRoles('admin')) {
            return;
        }
        $posted = $request->input('secondary_facility.' . $detail->id);
        if (!is_array($posted)) {
            return;
        }
        $clean = [];
        for ($i = 0; $i < 3; $i++) {
            $clean[] = (($posted[$i] ?? '') === 'colorwing') ? 'colorwing' : '';
        }
        $detail->secondary_facilities = json_encode($clean);
    }

    public
    function calculate_price($device, $id)
    {
        $response = $this->newdevelopment($id);
        if ($response) {
            return $response;
        } else {
            $user = Auth::user();
            $countries = \App\CountrySource::get();
            $useMobileAppView = ($device === 'mobile_app') || request()->routeIs('us-customer-order-latests-mobile.calculate-price');
            // Legacy mobile calculator for specific users only (not the mobile-app RFQ flow).
            if (!$useMobileAppView && (($device == "mobile" || isMobileDevice()))) {


                $typesNames = FileType::pluck("name", "id")->toArray();
                $type1 = $typesNames[1];
                $typesNames[1] = $typesNames[2];
                $typesNames[2] = $type1;
                $order_taking = UsCustomerOrderLastest::with('sale_represent:id,name', 'order_Detail.usOrderdelImg', 'customer:id,name,company_name,country_id,zoho_ref_id');
                if (@$_REQUEST['ref'] == 1) {
                    $order_taking = $order_taking->where('ref_order_id', $id)->first();
                } else {
                    $order_taking = $order_taking->find($id);
                }
                if (dieLineAccessForQuery($order_taking->sale_representative_id)) {
                    $dieLineStatus = $this->checkDieLineStatus($order_taking);
                    if ($dieLineStatus["alert-type"] == "error") {
                        return redirect()->back()->with($dieLineStatus);
                    }
                }
                $firstDetail = $order_taking->order_Detail->first();
                $admin_setting = AdminSetting::where('name', 'query_folding_carton_new_view')->first();

                $attributeNames = FinishingAttribute::pluck("name", "id")->toArray();
                $isBoxes = false;
                $isQuoteReversed = $order_taking->is_query_reversed;
                if ($admin_setting->status == 0 && $order_taking->order_Detail[0]->type == 1) {
                    $isBoxes = true;
                    $response = $this->calculate_rate($order_taking);
                    if (is_array($response) && array_key_exists("status", $response) && !$response["status"]) {
                        return redirect()->back()->with(['message' => $response["message"], 'alert-type' => 'error']);
                    }
                    $this->shipment_cost2($order_taking);
                } else {
                    $this->weight_calculate($order_taking);
                    $this->shipment_cost2($order_taking);
                    foreach ($order_taking->order_Detail as $detail) {
                        $detail->other_suggestions = [1 => [], 2 => [], 3 => []];
                    }
                }
                $device = 'mobile';
                $order_taking->loadMissing([
                    'order_Detail.linkedChildDetails',
                    'order_Detail.linkedParentDetail.main.order_Detail',
                ]);
                $this->hydrateLinkedChildrenCalculatedPrices($order_taking);
                return view('vendor.voyager.us_customer_order_leatest.calculate-price-mobile', compact('device', 'order_taking', 'attributeNames', 'isBoxes', 'isQuoteReversed', 'typesNames'));
            }
            if (auth()->user()->hasRole('admin')) {



                $orderDetailWith = [
                    'order_Detail.material',
                    'order_Detail.all_finishing',
                    'order_Detail.usOrderdelImg',
                ];
                $order_taking = UsCustomerOrderLastest::with($orderDetailWith);

                if (@$_REQUEST['ref'] == 1) {
                    $order_taking = UsCustomerOrderLastest::with(array_merge($orderDetailWith, ['usOrderImg']))
                        ->where('ref_order_id', $id)
                        ->first();
                } else {
                    $order_taking = $order_taking->find($id);
                }
                $order_taking->revision_comments = loadQueryRevisionComments($id);

                sibling_prices($order_taking);

                $admin_setting = AdminSetting::select('status')->where('name', 'query_folding_carton_new_view')->first();
                $customers = DB::table('customers')->select('id', 'name', 'company_name')->where('id', $order_taking->customer_id)->get();
                $sale_represents = User::select('id', 'name')->where('id', $order_taking->sale_representative_id)->get();
                $ups_shipment_services = UpsShipmentService::with('times')->where("status", "active")->get();
                $turnaround_times_by_service = $this->getTurnaroundTimesByService();
                $samePrices = [];
                if ($order_taking->quote_by == null && checkUserRoles("developer") && false) {
                    foreach ($order_taking->order_Detail as $detail) {
                        if ($detail->type != 2) {
                            continue;
                        }
                        $prices = UsCustomerOrderLatestDetails::where('id', '!=', $detail->id)
                            ->where('image', $detail->image)
                            ->where('dimension', $detail->dimension)
                            ->where('board_id', $detail->board_id)
                            ->where('ups_service', $detail->ups_service)
                            // ->whereNotNull('sku_qty1')
                            // ->whereNotNull('sku_qty2')
                            // ->whereNotNull('sku_qty3')
                            // ->whereNotNull('unit_cost1')
                            // ->whereNotNull('unit_cost2')
                            // ->whereNotNull('unit_cost3')
                            // ->where('unit_cost1','!=',0)
                            // ->where('unit_cost2','!=',0)
                            // ->where('unit_cost3','!=',0)
                            ->orderByDesc('id')->get();
                        foreach ($prices as $price) {
                            for ($i = 1; $i <= 3; $i++) {
                                $qtyClm = "sku_qty" . $i;
                                $unitPriceClm = "unit_cost" . $i;
                                $qtyDecoded = json_decode($price->$qtyClm);
                                if (!is_array($qtyDecoded)) {
                                    continue;
                                }
                                $qty = array_sum($qtyDecoded);
                                $price_old = @$samePrices[$detail->id][$qty] ?? 10000000000000;
                                $price_new = $price->$unitPriceClm;
                                $samePrices[$detail->id][$qty] = min($price_old, $price_new);
                            }
                        }
                    }
                }
                if ($admin_setting->status == 0 && $order_taking->order_Detail[0]->type == 1 && $order_taking->id > 3100) {
                    $response = $this->calculate_rate($order_taking);
                    if (is_array($response) && !$response['status']) {
                        return redirect()->back()->with([
                            'message' => $response['message'],
                            'alert-type' => 'error',
                        ]);
                    }
                    $this->shipment_cost2($order_taking);
                    //    ddWithUserId(43, $order_taking);
                    $device = $useMobileAppView ? 'mobile' : ($device ?? null);
                    $queryPriceView = $useMobileAppView
                        ? 'vendor.voyager.us_customer_order_latests_mobile.calculate-price-query'
                        : 'vendor.voyager.us_customer_order_leatest.query.price_calculator';
                    // Ensure material-wise grouping is available in view (for Project Materials modal)
                    $showLinkedQuotes = true;
                    $linkableQuoteGroups = $this->linkableQuoteGroupsForCustomer($order_taking->customer_id, $order_taking->id);
                    $order_taking->loadMissing([
                        'order_Detail.linkedChildDetails',
                        'order_Detail.linkedParentDetail.main.order_Detail',
                    ]);
                    $this->hydrateLinkedChildrenCalculatedPrices($order_taking);
                    return view($queryPriceView, compact('ups_shipment_services', 'turnaround_times_by_service', 'device', 'order_taking', 'customers', 'sale_represents', 'samePrices', 'showLinkedQuotes', 'linkableQuoteGroups'));
                } else {
                    $this->weight_calculate($order_taking);
                    $this->shipment_cost2($order_taking);

                    if (auth()->user()->id == 43) {
                        // $this->updatePricesForOther($order_taking);
                    }
                    $rate_suggest = [];
                    if (@$_REQUEST['suggest'] == 1) {
                        $inv = UsEstimateInvoice::select('id', 'json')->where('status', 2)->where('invoice_type', 0)
                            ->where('po_num', '!=', 'manual')->whereHas('estimate_detail', function ($q) {
                                $q->whereNotNull('json');
                            })->orderBy('id', 'desc')->get();
                        $rate_suggest = $this->check_rate($inv);
                    }
                    $pricingusa = [];
                    $pricingchina = [];
                    $pricingusa_reason = null;
                    $pricingusa_reasons = [];
                    $pricingusa_reasons_by_detail = [];

                    if ($order_taking->order_Detail[0]->type == 2) {
                        $newdevusaprice = $this->newdevelopment($id, 1);

                        $notmatchByDetail = [];
                        if (@$newdevusaprice != "ups issue" && $newdevusaprice) {
                            $layoutUps = MylorPlanLayout::where("query_id", $order_taking->id)->pluck('no_of_ups', 'plan_id')->toArray();
                            $planIds = [];
                            foreach (($newdevusaprice->pricing_data ?? []) as $singledetailpriceusa) {
                                for ($i = 0; $i < 3; $i++) {
                                    if (!empty($singledetailpriceusa['Cw - Digital']['plan_id'][$i])) {
                                        $planIds[] = $singledetailpriceusa['Cw - Digital']['plan_id'][$i];
                                    }
                                    if (!empty($singledetailpriceusa['MylorMachine']['plan_id'][$i])) {
                                        $planIds[] = $singledetailpriceusa['MylorMachine']['plan_id'][$i];
                                    }
                                }
                            }
                            $plansById = $planIds
                                ? MylorPlan::whereIn('id', array_unique($planIds))->get(['id', 'size_used', 'compitable'])->keyBy('id')
                                : collect();

                            foreach ($newdevusaprice->pricing_data as $key => $singledetailpriceusa) {
                                $detailNotmatch = 0;
                                $detailNotmatchChina = 0;
                                for ($i = 0; $i < 3; $i++) {
                                    $bestplan = "Cw - Digital";
                                    if (@$singledetailpriceusa[$bestplan]) {
                                        $_plan_id = $singledetailpriceusa[$bestplan]['plan_id'][$i];
                                        $pricingusa[$key]['price'][$i] = $singledetailpriceusa[$bestplan]['product_cost'][$i] + $singledetailpriceusa[$bestplan]['shipment_cost'][$i];
                                        $total_cost = $pricingusa[$key]['price'][$i];
                                        $percentage = getPercentageOfPrice($total_cost, 0);
                                        $pricingusa[$key]['percentage'][$i] = $percentage;
                                        $pricingusa[$key]['price_with_premium'][$i] = $total_cost + (($total_cost / 100) * $percentage);
                                        $pricingusa[$key]['product_cost'][$i] = $singledetailpriceusa[$bestplan]['product_cost'][$i];
                                        $pricingusa[$key]['shipment_cost'][$i] = $singledetailpriceusa[$bestplan]['shipment_cost'][$i];
                                        $pricingusa[$key]['running_meter'][$i] = $singledetailpriceusa[$bestplan]['running_meter'][$i];
                                        $pricingusa[$key]['plan_id'][$i] = $_plan_id;
                                        $pricingusa[$key]['no_of_ups'][$i] = @$layoutUps[$_plan_id] ?? 0;
                                        $mylorplan = $plansById->get($_plan_id);
                                        $pricingusa[$key]['size_used'][$i] = @$mylorplan->size_used;
                                        $pricingusa[$key]['compitable'][$i] = @$mylorplan->compitable;
                                        $pricingusa[$key]['summary'][$i] = $singledetailpriceusa[$bestplan]['summary'][$i] ?? [];
                                    } else {
                                        $detailNotmatch = 1;
                                    }

                                    $chinaPlan = "MylorMachine";
                                    if (@$singledetailpriceusa[$chinaPlan]) {
                                        $_china_plan_id = $singledetailpriceusa[$chinaPlan]['plan_id'][$i];
                                        $pricingchina[$key]['price'][$i] = $singledetailpriceusa[$chinaPlan]['product_cost'][$i] + $singledetailpriceusa[$chinaPlan]['shipment_cost'][$i];
                                        $china_total_cost = $pricingchina[$key]['price'][$i];
                                        $china_percentage = getPercentageOfPrice($china_total_cost, 0);
                                        $pricingchina[$key]['percentage'][$i] = $china_percentage;
                                        $pricingchina[$key]['price_with_premium'][$i] = $china_total_cost + (($china_total_cost / 100) * $china_percentage);
                                        $pricingchina[$key]['product_cost'][$i] = $singledetailpriceusa[$chinaPlan]['product_cost'][$i];
                                        $pricingchina[$key]['shipment_cost'][$i] = $singledetailpriceusa[$chinaPlan]['shipment_cost'][$i];
                                        $pricingchina[$key]['running_meter'][$i] = $singledetailpriceusa[$chinaPlan]['running_meter'][$i];
                                        $pricingchina[$key]['plan_id'][$i] = $_china_plan_id;
                                        $pricingchina[$key]['no_of_ups'][$i] = @$layoutUps[$_china_plan_id] ?? 0;
                                        $chinaMylorPlan = $plansById->get($_china_plan_id);
                                        $pricingchina[$key]['size_used'][$i] = @$chinaMylorPlan->size_used;
                                        $pricingchina[$key]['compitable'][$i] = @$chinaMylorPlan->compitable;
                                        $pricingchina[$key]['summary'][$i] = $singledetailpriceusa[$chinaPlan]['summary'][$i] ?? [];
                                    } else {
                                        $detailNotmatchChina = 1;
                                    }
                                }
                                if ($detailNotmatch == 1) {
                                    unset($pricingusa[$key]);
                                }
                                if ($detailNotmatchChina == 1) {
                                    unset($pricingchina[$key]);
                                }
                                $notmatchByDetail[$key] = (bool) $detailNotmatch;
                            }
                        }
                        $pricingusa_reasons_by_detail = collectMylorBagUsaPricingBlockersByDetail($order_taking, $newdevusaprice, $notmatchByDetail);
                        $pricingusa_reasons = collectMylorBagUsaPricingBlockers($order_taking, $newdevusaprice, $notmatchByDetail);
                        $pricingusa_reason = $pricingusa_reasons ? implode(' ', $pricingusa_reasons) : null;
                    }

                    $device = $useMobileAppView ? 'mobile' : ($device ?? null);
                    $priceView = $useMobileAppView
                        ? 'vendor.voyager.us_customer_order_latests_mobile.calculate-price'
                        : 'vendor.voyager.us_customer_order_leatest.price_calculator';
                    $showLinkedQuotes = true;
                    $linkableQuoteGroups = $this->linkableQuoteGroupsForCustomer($order_taking->customer_id, $order_taking->id);
                    $order_taking->loadMissing([
                        'order_Detail.linkedChildDetails',
                        'order_Detail.linkedParentDetail.main.order_Detail',
                    ]);
                    $this->hydrateLinkedChildrenCalculatedPrices($order_taking);
                    return view($priceView, compact('ups_shipment_services', 'turnaround_times_by_service', 'device', 'order_taking', 'customers', 'sale_represents', 'rate_suggest', 'countries', 'samePrices', 'pricingusa', 'pricingchina', 'pricingusa_reason', 'pricingusa_reasons', 'pricingusa_reasons_by_detail', 'showLinkedQuotes', 'linkableQuoteGroups'));
                }
            } else {
                return redirect('/admin/us-customer-order-latests');
            }
        }
    }

    public function updatePricesForOther($order_taking)
    {
        foreach ($order_taking->order_Detail as $detail) {
            if ($detail->type == 10) {

                $produtCost = json_decode($detail->product_cost);
                $premiumPercentageAll = json_decode($detail->premium_percentage);
                $premiumAmountAll = json_decode($detail->premium_amount);
                if ($order_taking->status_order < 4) {
                    $calculatedUnitCostAll = [];
                    foreach ($produtCost as $key => $cost) {
                        $tier = $key + 1;
                        $qtyColumn = "sku_qty" . $tier;
                        $qty = array_sum(json_decode($detail->$qtyColumn));
                        $totalCost = $cost * $qty;
                        $premiumPercentage = getPercentageOfPrice($totalCost, 0);
                        $premiumAmount = ($totalCost / 100) * $premiumPercentage;
                        $calculatedUnitCost = round((($totalCost + $premiumAmount) / $qty), 3);
                        $premiumPercentageAll[$key] = $premiumPercentage;
                        $premiumAmountAll[$key] = $premiumAmount;
                        $calculatedUnitCostAll[$key] = $calculatedUnitCost;
                        $uniCostColumn = "unit_cost" . $tier;
                        $detail->$uniCostColumn = $calculatedUnitCost;
                    }
                    $detail->unit_price = $calculatedUnitCostAll;
                }

                $detail->premium_percentage = $premiumPercentageAll;
                $detail->premium_amount = $premiumAmountAll;
                $detail->product_cost = $produtCost;
            }
        }
    }

    public
    function getQueryHistoryFound($order_taking)
    {
        if (is_int($order_taking)) {
            $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($order_taking);
        }
        foreach ($order_taking->order_Detail as $detail) {
            $samePoducts = UsCustomerOrderLatestDetails::where('id', '!=', $detail->id)
                // ->where('image', $detail->image)
                ->where('dimension', $detail->dimension)
                ->whereHas("main", function ($q) use ($order_taking) {
                    $q->where('customer_id', $order_taking->customer_id)
                        ->whereIn('status_order', [4, 5])
                    ;
                })
                ->get();
            $qtyMatches = [];
            $sameProductFound = false;
            for ($i = 1; $i <= 3; $i++) {
                $qtyUp = $qtyDown = $qtyEqual = $anyApproved = false;
                if ($samePoducts->count() > 0) {
                    $sameProductFound = true;
                    $qtyClm = "sku_qty" . $i;
                    $requiredQty = array_sum(json_decode($detail->$qtyClm));
                    foreach ($samePoducts as $sameProduct) {
                        if (!$anyApproved) {
                            $anyApproved = $sameProduct->main->activeInvoice && $sameProduct->main->activeInvoice->payment_status > 0;
                        }
                        if ($qtyEqual && $qtyUp && $qtyDown) {
                            break;
                        }
                        $selectedTier = json_decode($detail->selected_tier) ?? [1, 2, 3];
                        foreach ($selectedTier as $tier) {
                            if ($qtyEqual && $qtyUp && $qtyDown) {
                                break;
                            }
                            $qtyClmn = "sku_qty" . $tier;
                            $qty = array_sum(json_decode($sameProduct->$qtyClmn));
                            if ($qty == $requiredQty) {
                                $qtyEqual = true;
                            }
                            if ($qty > $requiredQty) {
                                $qtyUp = true;
                            }
                            if ($qty < $requiredQty) {
                                $qtyDown = true;
                            }
                        }
                    }
                }

                $qtyMatches[$i] = [
                    'qtyEqual' => $qtyEqual,
                    'qtyUp' => $qtyUp,
                    'qtyDown' => $qtyDown,
                    'sameQtyApproved' => $anyApproved,
                ];
            }
            $detail->same_product_found = $sameProductFound;
            $detail->qty_matches = $qtyMatches;
        }
        return $order_taking;
    }


    public function getQueryHistoryFoundApi($id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);

        if (!$order_taking) {
            return response()->json([
                'success' => false,
                'message' => 'Query not found.',
            ], 404);
        }

        $order_taking = $this->getQueryHistoryFound($order_taking);
        $details = [];

        foreach ($order_taking->order_Detail as $detail) {
            $details[$detail->id] = [
                'same_product_found' => (bool) ($detail->same_product_found ?? false),
                'qty_matches' => $detail->qty_matches ?? [],
            ];
        }

        return response()->json([
            'success' => true,
            'details' => $details,
        ]);
    }

    public function updateProjectAttachments(Request $request, $detailId, ProjectAttachmentService $attachmentService)
    {
        if (!checkUserRoles('admin', 'sales')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = UsCustomerOrderLatestDetails::find($detailId);
        if (!$detail) {
            return response()->json([
                'status' => 'error',
                'message' => 'Project detail not found.',
            ], 404);
        }

        $result = $attachmentService->saveForDetail((int) $detailId, $request->input('attachments', []));

        return response()->json($result);
    }

    public function updateDraftProjectAttachments(Request $request, $draftToken, ProjectAttachmentService $attachmentService)
    {
        if (!checkUserRoles('admin', 'sales')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!preg_match('/^draft_[a-zA-Z0-9\-]+$/', $draftToken)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid draft token.',
            ], 422);
        }

        $result = $attachmentService->saveForDraft($draftToken, $request->input('attachments', []));

        return response()->json($result);
    }

    public function predictTiersApi(Request $request, $detailId)
    {
        if (!checkUserRoles('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = UsCustomerOrderLatestDetails::with([
            'main',
            'material',
            'usOrderdelImg',
            'shipmentService',
            'category_type',
            'all_finishing.finish_name.attribute',
        ])->find($detailId);

        if (!$detail || !$detail->main) {
            return response()->json([
                'success' => false,
                'message' => 'Project detail not found.',
            ], 404);
        }

        $payload = $this->buildPredictTiersPayload($detail, $request);
        $payload["data"] = $payload;
        // if($detail->category_type->pricing_model){
        //     $payload["model"] = $detail->category_type->pricing_model;
        // }
        $payload["data"] = $payload;
        $predictUrl = config('ai_pricing.predict_tiers_url');

        if (empty($predictUrl)) {
            return response()->json([
                'success' => false,
                'message' => 'AI_PREDICT_TIERS_URL is not configured.',
                'payload' => $payload,
            ], 503);
        }
        try {
            $secretKey = config('ai_pricing.secret_key');

            $response = Http::timeout(config('ai_pricing.timeout'))
                ->acceptJson()
                ->withHeaders([
                    'X-ERP-Secret-Key' => $secretKey,
                ])
                ->post($predictUrl, $payload);


            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI service returned HTTP ' . $response->status(),
                    'payload' => $payload,
                ], 502);
            }

            $data = $response->json();
            if (!is_array($data) || !isset($data['tiers']) || !is_array($data['tiers'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from AI service.',
                    'payload' => $payload,
                ], 502);
            }

            unset($data['model_bundle']);

            return response()->json([
                'success' => true,
                'payload' => $payload,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Logs2::error('predictTiersApi failed', [
                'detail_id' => $detailId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI prediction request failed: ' . $e->getMessage(),
                'payload' => $payload,
            ], 502);
        }
    }

    /**
     * Updated AI model (v2) — Bearer auth + { data, model } body.
     * Developer-only; does not replace predictTiersApi.
     */
    public function predictTiersV2Api(Request $request, $detailId)
    {
        if (!checkUserRoles('developer')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = UsCustomerOrderLatestDetails::with([
            'main',
            'material',
            'usOrderdelImg',
            'shipmentService',
            'category_type',
            'all_finishing.finish_name.attribute',
        ])->find($detailId);

        if (!$detail || !$detail->main) {
            return response()->json([
                'success' => false,
                'message' => 'Project detail not found.',
            ], 404);
        }

        $dataPayload = $this->buildPredictTiersPayload($detail, $request);
        $model = optional($detail->category_type)->pricing_model ?: 'folding_1.1';
        $payload = [
            'data' => $dataPayload,
            'model' => $model,
        ];

        $predictUrl = config('ai_pricing.v2_predict_tiers_url');
        $bearerToken = trim((string) config('ai_pricing.v2_bearer_token'));

        if (empty($predictUrl) || $predictUrl === '/predict-tiers') {
            return response()->json([
                'success' => false,
                'message' => 'AI_PRICING_V2_HOST / AI_PRICIING_HOST is not configured.',
                'payload' => $payload,
            ], 503);
        }

        if ($bearerToken === '') {
            return response()->json([
                'success' => false,
                'message' => 'AI_PRICING_V2_BEARER_TOKEN is not configured.',
                'payload' => $payload,
            ], 503);
        }

        if (stripos($bearerToken, 'Bearer ') === 0) {
            $bearerToken = trim(substr($bearerToken, 7));
        }

        $timeout = (int) config('ai_pricing.timeout', 30);

        try {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $predictUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => $timeout > 0 ? $timeout : 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $bearerToken,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
            ]);

            $rawBody = curl_exec($curl);
            $curlErrno = curl_errno($curl);
            $curlError = curl_error($curl);
            $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($curlErrno) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI v2 curl error: ' . $curlError,
                    'payload' => $payload,
                ], 502);
            }

            $data = json_decode($rawBody, true);

            if ($httpStatus < 200 || $httpStatus >= 300) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI v2 service returned HTTP ' . $httpStatus,
                    'payload' => $payload,
                    'raw' => $data ?: $rawBody,
                ], 502);
            }

            if (!is_array($data) || !isset($data['tiers']) || !is_array($data['tiers'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from AI v2 service.',
                    'payload' => $payload,
                    'raw' => $data ?: $rawBody,
                ], 502);
            }

            unset($data['model_bundle']);

            return response()->json([
                'success' => true,
                'payload' => $payload,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Logs2::error('predictTiersV2Api failed', [
                'detail_id' => $detailId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI v2 prediction request failed: ' . $e->getMessage(),
                'payload' => $payload,
            ], 502);
        }
        
    }

    /**
     * Developer-only Estimation AI recommend proxy (multi-qty tiers).
     * POST AI_PRICING_V2_HOST/estimation-ai/recommend
     */
    public function estimationAiRecommendApi(Request $request, $detailId)
    {
        return $this->proxyEstimationAiRequest(
            $request,
            $detailId,
            'recommend',
            config('ai_pricing.estimation_recommend_url'),
            fn ($detail, $req) => $this->buildEstimationAiRecommendPayload($detail, $req)
        );
    }

    private function proxyEstimationAiRequest(
        Request $request,
        $detailId,
        string $action,
        ?string $url,
        callable $payloadBuilder
    ) {
        if (!checkUserRoles('developer')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = UsCustomerOrderLatestDetails::with([
            'main',
            'material',
            'usOrderdelImg',
            'category_type',
            'all_finishing.finish_name.attribute',
        ])->find($detailId);

        if (!$detail || !$detail->main) {
            return response()->json([
                'success' => false,
                'message' => 'Project detail not found.',
            ], 404);
        }

        $payload = $payloadBuilder($detail, $request);
        $bearerToken = trim((string) config('ai_pricing.v2_bearer_token'));
        $fallbackPath = '/estimation-ai/' . $action;

        if (empty($url) || $url === $fallbackPath) {
            return response()->json([
                'success' => false,
                'message' => 'AI_PRICING_V2_HOST is not configured for Estimation AI.',
                'payload' => $payload,
            ], 503);
        }

        if ($bearerToken === '') {
            return response()->json([
                'success' => false,
                'message' => 'AI_PRICING_V2_BEARER_TOKEN is not configured.',
                'payload' => $payload,
            ], 503);
        }

        if (stripos($bearerToken, 'Bearer ') === 0) {
            $bearerToken = trim(substr($bearerToken, 7));
        }

        try {
            $response = Http::timeout(config('ai_pricing.timeout'))
                ->acceptJson()
                ->withHeaders([
                    'X-Estimation-Key' => $bearerToken,
                ])
                ->withToken($bearerToken)
                ->post($url, $payload);

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Estimation AI ' . $action . ' returned HTTP ' . $response->status(),
                    'payload' => $payload,
                    'raw' => $response->json() ?: $response->body(),
                ], 502);
            }

            $data = $response->json();
            if (!is_array($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from Estimation AI ' . $action . ' service.',
                    'payload' => $payload,
                    'raw' => $response->body(),
                ], 502);
            }

            return response()->json([
                'success' => true,
                'payload' => $payload,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Logs2::error('estimationAi' . ucfirst($action) . 'Api failed', [
                'detail_id' => $detailId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Estimation AI ' . $action . ' request failed: ' . $e->getMessage(),
                'payload' => $payload,
            ], 502);
        }
    }

    public function predictPouchPriceApi(Request $request, $detailId)
    {
        if (!checkUserRoles('admin', 'it_department')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = UsCustomerOrderLatestDetails::with([
            'main',
            'material',
            'usOrderdelImg',
            'shipmentService',
            'category_type',
            'all_finishing.finish_name.attribute',
        ])->find($detailId);

        if (!$detail || !$detail->main) {
            return response()->json([
                'success' => false,
                'message' => 'Project detail not found.',
            ], 404);
        }

        $payload = $this->buildPouchPredictTiersPayload($detail, $request);
        $predictUrl = config('ai_pricing.predict_pouch_price_url');

        if (empty($predictUrl)) {
            return response()->json([
                'success' => false,
                'message' => 'AI_PREDICT_POUCH_PRICE_URL is not configured.',
                'payload' => $payload,
            ], 503);
        }

        try {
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

            $normalizedTiers = [];
            foreach (array_values($data['tiers']) as $tier) {
                if (!is_array($tier)) {
                    continue;
                }

                $normalizedTiers[] = [
                    'quantity' => isset($tier['quantity']) ? (int) $tier['quantity'] : null,
                    'printing_machine' => isset($tier['printing_machine'])
                        ? strtolower((string) $tier['printing_machine'])
                        : null,
                    'weight_kg' => isset($tier['weight_kg']) ? (float) $tier['weight_kg'] : null,
                    'predicted_unit_price' => isset($tier['predicted_unit_price'])
                        ? round((float) $tier['predicted_unit_price'], 4)
                        : null,
                    'predicted_total_price' => isset($tier['predicted_total_price'])
                        ? round((float) $tier['predicted_total_price'], 2)
                        : null,
                ];
            }

            if (empty($normalizedTiers)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from AI pouch price service (empty tiers).',
                    'payload' => $payload,
                    'raw' => $data,
                ], 502);
            }

            return response()->json([
                'success' => true,
                'payload' => $payload,
                'data' => [
                    'tiers' => $normalizedTiers,
                    'currency' => $data['currency'] ?? 'USD',
                    'confidence' => $data['confidence'] ?? null,
                    'model' => $data['model'] ?? null,
                    'model_version' => $data['model_version'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            Logs2::error('predictPouchPriceApi failed', [
                'detail_id' => $detailId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI pouch price request failed: ' . $e->getMessage(),
                'payload' => $payload,
            ], 502);
        }
    }

    /**
     * China AI pouch cost v2 — same auth/endpoint as predictTiersV2Api,
     * but uses the existing China pouch payload + model pouch_cost_1.
     * Developer-only; does not replace predictPouchPriceApi.
     */
    public function predictPouchPriceV2Api(Request $request, $detailId)
    {
        if (!checkUserRoles('it_department')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $detail = UsCustomerOrderLatestDetails::with([
            'main',
            'material',
            'usOrderdelImg',
            'shipmentService',
            'category_type',
            'all_finishing.finish_name.attribute',
        ])->find($detailId);

        if (!$detail || !$detail->main) {
            return response()->json([
                'success' => false,
                'message' => 'Project detail not found.',
            ], 404);
        }

        $result = $this->predictPouchPriceV2ForDetail($detail, $request);
        $status = (int) ($result['status'] ?? ($result['success'] ? 200 : 502));

        return response()->json($result, $status);
    }

    /**
     * China AI v2 pouch prediction used by calculate-price "China AI v2" and reports.
     * Same payload/model as predict-pouch-price-v2 (no role gate).
     *
     * @return array{success: bool, status: int, message?: string, payload?: array, data?: array, raw?: mixed}
     */
    public function predictPouchPriceV2ForDetail(UsCustomerOrderLatestDetails $detail, ?Request $request = null): array
    {
        $detail->loadMissing([
            'main',
            'material',
            'usOrderdelImg',
            'shipmentService',
            'category_type',
            'all_finishing.finish_name.attribute',
        ]);

        if (!$detail->main) {
            return [
                'success' => false,
                'status' => 404,
                'message' => 'Project detail not found.',
            ];
        }

        $dataPayload = $this->buildPouchPredictTiersPayload($detail, $request);
        $payload = [
            'data' => $dataPayload,
            'model' => 'pouch_cost_3',
        ];

        $predictUrl = config('ai_pricing.v2_predict_tiers_url');
        $bearerToken = trim((string) config('ai_pricing.v2_bearer_token'));

        if (empty($predictUrl) || $predictUrl === '/predict-tiers') {
            return [
                'success' => false,
                'status' => 503,
                'message' => 'AI_PRICING_V2_HOST / AI_PRICIING_HOST is not configured.',
                'payload' => $payload,
            ];
        }

        if ($bearerToken === '') {
            return [
                'success' => false,
                'status' => 503,
                'message' => 'AI_PRICING_V2_BEARER_TOKEN is not configured.',
                'payload' => $payload,
            ];
        }

        if (stripos($bearerToken, 'Bearer ') === 0) {
            $bearerToken = trim(substr($bearerToken, 7));
        }

        $timeout = (int) config('ai_pricing.timeout', 30);

        try {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $predictUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => $timeout > 0 ? $timeout : 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $bearerToken,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
            ]);

            $rawBody = curl_exec($curl);
            $curlErrno = curl_errno($curl);
            $curlError = curl_error($curl);
            $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($curlErrno) {
                return [
                    'success' => false,
                    'status' => 502,
                    'message' => 'China AI v2 curl error: ' . $curlError,
                    'payload' => $payload,
                ];
            }

            $data = json_decode($rawBody, true);

            if ($httpStatus < 200 || $httpStatus >= 300) {
                return [
                    'success' => false,
                    'status' => 502,
                    'message' => 'China AI v2 service returned HTTP ' . $httpStatus,
                    'payload' => $payload,
                    'raw' => $data ?: $rawBody,
                ];
            }

            if (!is_array($data) || !isset($data['tiers']) || !is_array($data['tiers']) || empty($data['tiers'])) {
                return [
                    'success' => false,
                    'status' => 502,
                    'message' => 'Invalid response from China AI v2 service (missing tiers).',
                    'payload' => $payload,
                    'raw' => $data ?: $rawBody,
                ];
            }

            $normalizedTiers = [];
            foreach (array_values($data['tiers']) as $tier) {
                if (!is_array($tier)) {
                    continue;
                }

                $normalizedTiers[] = [
                    'quantity' => isset($tier['quantity']) ? (int) $tier['quantity'] : null,
                    'printing_machine' => isset($tier['printing_machine'])
                        ? strtolower((string) $tier['printing_machine'])
                        : null,
                    'weight_kg' => isset($tier['weight_kg']) ? (float) $tier['weight_kg'] : null,
                    'predicted_unit_price' => isset($tier['predicted_unit_price'])
                        ? round((float) $tier['predicted_unit_price'], 4)
                        : null,
                    'predicted_total_price' => isset($tier['predicted_total_price'])
                        ? round((float) $tier['predicted_total_price'], 2)
                        : null,
                ];
            }

            if (empty($normalizedTiers)) {
                return [
                    'success' => false,
                    'status' => 502,
                    'message' => 'Invalid response from China AI v2 service (empty tiers).',
                    'payload' => $payload,
                    'raw' => $data ?: $rawBody,
                ];
            }

            unset($data['model_bundle']);

            return [
                'success' => true,
                'status' => 200,
                'payload' => $payload,
                'data' => [
                    'tiers' => $normalizedTiers,
                    'currency' => $data['currency'] ?? 'USD',
                    'confidence' => $data['confidence'] ?? null,
                    'model' => $data['model'] ?? 'pouch_cost_1',
                    'model_version' => $data['model_version'] ?? null,
                ],
            ];
        } catch (\Throwable $e) {
            Logs2::error('predictPouchPriceV2ForDetail failed', [
                'detail_id' => $detail->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'status' => 502,
                'message' => 'China AI v2 prediction request failed: ' . $e->getMessage(),
                'payload' => $payload,
            ];
        }
    }

    private function buildEstimationAiRecommendPayload(UsCustomerOrderLatestDetails $detail, ?Request $request = null): array
    {
        $base = $this->buildEstimationAiBaseData($detail, $request);
        $base['quote_ref'] = $this->estimationAiQuoteRef($detail, $request);

        // Batch-style payload (same as /predict-price): data is always an array.
        return [
            'model' => (string) config('ai_pricing.estimation_model', 'estimation_5'),
            'data' => [$base],
        ];
    }

    private function estimationAiQuoteRef(UsCustomerOrderLatestDetails $detail, ?Request $request = null): string
    {
        if ($request && $request->filled('quote_ref')) {
            return (string) $request->input('quote_ref');
        }

        $order = $detail->main;
        $ref = $order->ref_order_id ?? null;
        $orderNo = $detail->order_no ?? null;
        if ($ref !== null && $ref !== '' && $orderNo !== null && $orderNo !== '') {
            return (string) $ref . '-' . (string) $orderNo;
        }

        return 'detail-' . (string) $detail->id;
    }

    /**
     * Shared Estimation AI data block:
     * quantities = [half, primary, double] (tier 1/2/3)
     * unit_costs = per-tier costs when available, else single unit_cost
     */
    private function buildEstimationAiBaseData(UsCustomerOrderLatestDetails $detail, ?Request $request = null): array
    {
        $order = $detail->main;
        $inchToMm = 25.4;

        $quantities = [0, 0, 0];
        $unitCosts = [null, null, null];

        if ($request) {
            $frontendQuantities = $request->input('quantities');
            $frontendUnitCosts = $request->input('unit_costs');
            $frontendUnitCost = $request->input('unit_cost');

            if (is_array($frontendQuantities)) {
                for ($i = 0; $i < 3; $i++) {
                    if (!array_key_exists($i, $frontendQuantities) || $frontendQuantities[$i] === '' || $frontendQuantities[$i] === null) {
                        continue;
                    }
                    $quantities[$i] = (float) $frontendQuantities[$i];
                }
            }

            if (is_array($frontendUnitCosts)) {
                for ($i = 0; $i < 3; $i++) {
                    if (!array_key_exists($i, $frontendUnitCosts) || $frontendUnitCosts[$i] === '' || $frontendUnitCosts[$i] === null) {
                        continue;
                    }
                    $unitCosts[$i] = round((float) $frontendUnitCosts[$i], 4);
                }
            } elseif ($frontendUnitCost !== null && $frontendUnitCost !== '') {
                $single = round((float) $frontendUnitCost, 4);
                $unitCosts = [$single, $single, $single];
            }
        }

        for ($tier = 1; $tier <= 3; $tier++) {
            $idx = $tier - 1;
            if ($quantities[$idx] <= 0) {
                $qtyColumn = 'sku_qty' . $tier;
                $quantities[$idx] = (float) array_sum(json_decode((string) ($detail->{$qtyColumn} ?? '[]'), true) ?: []);
            }
            if ($unitCosts[$idx] === null) {
                $costColumn = 'actual_cost' . $tier;
                $rawCost = $detail->{$costColumn} ?? null;
                $unitCosts[$idx] = ($rawCost !== null && $rawCost !== '')
                    ? round((float) $rawCost, 4)
                    : 0.0;
            }
        }

        $names = json_decode((string) (optional($detail->usOrderdelImg)->dimension_name ?? '[]'), true) ?: [];
        $values = json_decode((string) ($detail->dimension ?? '[]'), true) ?: [];
        $dims = ['length_mm' => 0.0, 'width_mm' => 0.0, 'height_mm' => 0.0];

        if (is_array($names) && is_array($values)) {
            foreach ($names as $i => $name) {
                if (!isset($values[$i]) || !is_numeric($values[$i])) {
                    continue;
                }
                $key = strtolower(trim((string) $name));
                $mm = round(((float) $values[$i]) * $inchToMm, 4);
                if (in_array($key, ['l', 'length', 'len'], true)) {
                    $dims['length_mm'] = $mm;
                } elseif (in_array($key, ['w', 'width'], true)) {
                    $dims['width_mm'] = $mm;
                } elseif (in_array($key, ['h', 'height'], true)) {
                    $dims['height_mm'] = $mm;
                }
            }
        }

        if ($dims['length_mm'] == 0.0 && isset($values[0]) && is_numeric($values[0])) {
            $dims['length_mm'] = round(((float) $values[0]) * $inchToMm, 4);
        }
        if ($dims['width_mm'] == 0.0 && isset($values[1]) && is_numeric($values[1])) {
            $dims['width_mm'] = round(((float) $values[1]) * $inchToMm, 4);
        }
        if ($dims['height_mm'] == 0.0 && isset($values[2]) && is_numeric($values[2])) {
            $dims['height_mm'] = round(((float) $values[2]) * $inchToMm, 4);
        }

        if ($dims['length_mm'] == 0.0 && is_numeric($detail->lenght ?? null)) {
            $dims['length_mm'] = round(((float) $detail->lenght) * $inchToMm, 4);
        }
        if ($dims['width_mm'] == 0.0 && is_numeric($detail->width ?? null)) {
            $dims['width_mm'] = round(((float) $detail->width) * $inchToMm, 4);
        }
        if ($dims['height_mm'] == 0.0 && is_numeric($detail->height ?? null)) {
            $dims['height_mm'] = round(((float) $detail->height) * $inchToMm, 4);
        }

        $finishingParts = $detail->all_finishing
            ->map(function ($f) {
                $name = optional($f->finish_name)->name;
                if (!$name) {
                    return null;
                }

                return $f->value ? ($name . ' ' . $f->value) : $name;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $gsm = $request && $request->filled('gsm')
            ? (float) $request->input('gsm')
            : null;

        $uniqueCosts = array_values(array_unique(array_map(
            fn ($c) => round((float) $c, 4),
            $unitCosts
        )));

        // tags == 1 → reprint quote (customer charge expected 0 from Estimation AI)
        $isReprint = ($order && (int) ($order->tags ?? 0) === 1) ? 1 : 0;

        $data = [
            'specs' => [
                'product_category' => (string) (optional($detail->category_type)->name ?? ''),
                'product_type' => (string) (optional($detail->usOrderdelImg)->img_name ?? ''),
                'length_mm' => $dims['length_mm'],
                'width_mm' => $dims['width_mm'],
                'height_mm' => $dims['height_mm'],
                'material' => (string) (optional($detail->material)->product_name ?? ''),
                'gsm' => $gsm,
                'colors' => (string) ($detail->color ?? ''),
                'finishing' => implode(', ', $finishingParts),
            ],
            'quantities' => $quantities,
            'sales_rep_id' => (string) ($order->sale_representative_id ?? ''),
            'is_reprint' => $isReprint,
        ];

        if (count($uniqueCosts) === 1) {
            $data['unit_cost'] = $uniqueCosts[0];
        } else {
            $data['unit_costs'] = $unitCosts;
        }

        return $data;
    }

    private function buildPredictTiersPayload(UsCustomerOrderLatestDetails $detail, ?Request $request = null): array
    {
        $order = $detail->main;

        $finishSortKey = static fn ($f) => (int) (optional($f->finish_name)->order_no ?? 0);

        $finishesGrouped = $detail->all_finishing
            ->sortBy($finishSortKey)
            ->groupBy(fn($f) => in_array(
                optional(optional($f->finish_name)->attribute)->class_name,
                ['extra_finishes', 'glass']
            ) ? 'extra_finishes' : 'finishes')
            ->map(
                fn($group) => $group
                    ->sortBy($finishSortKey)
                    ->map(fn($f) => $f->finish_name->name . ($f->value ? " {$f->value}" : ''))
                    ->implode(', ')
            )
            ->toArray();

        $selectedTiers = [1, 2, 3];
        $quantities = [];
        $calculatedUnitCosts = [];

        if ($request) {
            $frontendQuantities = $request->input('quantities');
            $frontendCalculatedCosts = $request->input('calculated_unit_costs');

            if (is_array($frontendQuantities) && count($frontendQuantities) === 3) {
                $quantities = array_map(fn($qty) => (int) $qty, $frontendQuantities);
            }

            if (is_array($frontendCalculatedCosts) && count($frontendCalculatedCosts) === 3) {
                $calculatedUnitCosts = array_map(function ($cost) {
                    if ($cost === null || $cost === '') {
                        return null;
                    }

                    return round((float) $cost, 3);
                }, $frontendCalculatedCosts);
            }
        }

        if (empty($quantities)) {
            foreach ($selectedTiers as $tier) {
                $qtyColumn = 'sku_qty' . $tier;
                $costColumn = 'actual_cost' . $tier;
                $qty = array_sum(json_decode($detail->$qtyColumn, true) ?: []);
                $quantities[] = (int) $qty;
                $calculatedUnitCosts[] = $detail->$costColumn !== null
                    ? round((float) $detail->$costColumn, 3)
                    : null;
            }
        }

        $dimensionName = json_decode($detail->usOrderdelImg->dimension_name ?? '[]', true) ?: [];
        $dimensionValues = json_decode($detail->dimension ?? '[]', true) ?: [];

        $payload = [
            'category' => $detail->category_type->name ?? '',
            'product_name' => $detail->usOrderdelImg->img_name ?? '',
            'material_name' => $detail->material->product_name ?? '',
            'shipment_service' => $detail->shipmentService->service ?? '',
            'turnaround_days' => $detail->time ?? '',
            'dimension_name' => $dimensionName,
            'dimension' => $dimensionValues,
            'area' => $detail->area !== null ? (string) round((float) $detail->area, 2) : null,
            'micron' => $detail->thickness_micro,
            'pantone_colors' => $detail->color,
            'num_skus' => (int) ($detail->no_of_qty ?? 0),
            'finishes' => $finishesGrouped['finishes'] ?? '',
            'extra_finishes' => $finishesGrouped['extra_finishes'] ?? '',
            're_order' => (bool) ($order->tags == 1 || $detail->old_detail_id),
            're_order_id' => $detail->old_detail_id,
            'quantities' => $quantities,
            'calculated_unit_costs' => $calculatedUnitCosts,
        ];

        return $payload;
    }

    private function buildPouchPredictTiersPayload(UsCustomerOrderLatestDetails $detail, ?Request $request = null): array
    {
        $ignoreFinishes = notPriceDependentFinishesForMylar();

        $finishes = $detail->all_finishing
            ->filter(fn($f) => !in_array((int) ($f->finishing_id ?? 0), $ignoreFinishes, true))
            ->sortBy(static fn ($f) => (int) (optional($f->finish_name)->order_no ?? 0))
            ->map(function ($f) {
                $name = optional($f->finish_name)->name;
                if (!$name) {
                    return null;
                }
                return $f->value ? ($name . ' ' . $f->value) : $name;
            })
            ->filter()
            ->values()
            ->implode(', ');

        $selectedTiers = [1, 2, 3];
        $rawQuantities = [];
        $printMachines = [];

        if ($request) {
            $frontendQuantities = $request->input('quantities');
            $frontendPrintMachines = $request->input('printing_machines');

            if (is_array($frontendQuantities) && count($frontendQuantities) === 3) {
                $rawQuantities = array_map(fn($qty) => (int) $qty, $frontendQuantities);
            }

            if (is_array($frontendPrintMachines) && count($frontendPrintMachines) === 3) {
                $printMachines = array_map(
                    fn($machine) => strtolower(trim((string) $machine)) ?: 'digital',
                    $frontendPrintMachines
                );
            }
        }

        if (empty($printMachines)) {
            $decodedMachines = $detail->print_machine
                ? (json_decode($detail->print_machine, true) ?: [])
                : [];
            $printMachines = [
                strtolower((string) ($decodedMachines[0] ?? 'digital')) ?: 'digital',
                strtolower((string) ($decodedMachines[1] ?? 'digital')) ?: 'digital',
                strtolower((string) ($decodedMachines[2] ?? 'digital')) ?: 'digital',
            ];
        }

        if (empty($rawQuantities)) {
            foreach ($selectedTiers as $tier) {
                $qtyColumn = 'sku_qty' . $tier;
                $rawQuantities[] = (int) array_sum(json_decode($detail->$qtyColumn, true) ?: []);
            }
        }

        $dimensionName = json_decode($detail->usOrderdelImg->dimension_name ?? '[]', true) ?: [];
        $dimensionValues = json_decode($detail->dimension ?? '[]', true) ?: [];

        $findIndex = function (array $names, array $keywords) {
            foreach ($names as $index => $name) {
                if (in_array(strtolower(trim((string) $name)), $keywords, true)) {
                    return $index;
                }
            }
            return false;
        };

        $wIndex = $findIndex($dimensionName, ['w', 'width']);
        $hIndex = $findIndex($dimensionName, ['h', 'height']);
        $gIndex = $findIndex($dimensionName, ['g', 'gusset', 'guzzet']);

        $width  = ($wIndex !== false && isset($dimensionValues[$wIndex])) ? $dimensionValues[$wIndex] : null;
        $height = ($hIndex !== false && isset($dimensionValues[$hIndex])) ? $dimensionValues[$hIndex] : null;
        $gusset = ($gIndex !== false && isset($dimensionValues[$gIndex])) ? $dimensionValues[$gIndex] : null;

        $area = $detail->area !== null ? round((float) $detail->area, 2) : null;
        $micron = $detail->thickness_micro;

        $unitWeight = (is_numeric($area) && is_numeric($micron))
            ? round(calculateWeightForMylor($area, $micron, $detail, true), 2)
            : 0;

        $quantities = [];

        foreach ($rawQuantities as $index => $qty) {
            $qty = (int) $qty;
            $machine = $printMachines[$index] ?? 'digital';
            $weightKg = $unitWeight > 0
                ? (int) ceil(($unitWeight * $qty) / 1000)
                : 0;
            $quantities[] = [
                'quantity' => $qty,
                'printing_machine' => $machine,
                'weight_kg' => $weightKg,

            ];
        }

        return [
            'product' => $detail->usOrderdelImg->img_name ?? '',
            'material' => $detail->material->product_name ?? '',
            'width' => $width,
            'height' => $height,
            'gusset' => $gusset,
            'area' => $area,
            'micron' => $micron,
            'skus' => (int) ($detail->no_of_qty ?? 0),
            'finishes' => $finishes,
            'quantities' => $quantities,
        ];
    }

    public function getPricingInfo(Request $request, $id)
    {
        $query = UsCustomerOrderLastest::find($id);
        $prjects = [];

        foreach ($query->order_Detail as $detail) {
            $finishes = explode(' + ', $detail->finishes_data);
            $extra_finishes = explode(' + ', $detail->extra_finishes_data);
            $finishes = implode(', ', array_map('trim', array_merge($finishes, $extra_finishes)));
            $selectedTiers = json_decode($detail->selected_tier) ?? [1, 2, 3];
            $tiersData = [];
            foreach ($selectedTiers as $tier) {
                // $calCostClmn = "actual_cost" . $tier;
                $qtyClmn = "sku_qty" . $tier;
                $qty = array_sum(json_decode($detail->$qtyClmn));
                // $cc = $detail->$calCostClmn;
                // $weight = json_decode($detail->single_unit_weight)[0];
                // $totalPrice = round($cc * $qty);
                // $finalCost = $weight == 0 ? 0 : round(($cc / $weight) * 1000);
                $tiersData[$tier] = [
                    // 'calculated_cost' => $cc,
                    'quantity' => $qty,
                    // 'total_price' => $totalPrice,
                    // 'final_cost_per_kg' => $finalCost,
                ];
            }
            $prjects[] = [
                'id' => $detail->id,
                'product' => $detail->usOrderdelImg->img_name,
                'dimension' => implode(' x ', json_decode($detail->dimension)),
                'no_of_sku' => $detail->no_of_qty,
                'material' => $detail->material->product_name,
                "finishes" => $finishes,
                "tiers" => $tiersData,
            ];
        }
        $data = [
            "query_number" => $query->order_ref,
            "company_name" => $query->customer->company_name,
            "projects" => $prjects,
        ];
        $response = [
            "status" => true,
            "message" => "Pricing info fetched successfully",
            "data" => $data,
        ];
        return response()->json($response);
    }

    public
    function show_price($id)
    {
        //dd('as');
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();

        $customers = Customer::where('status_active', 1)->get();;
        $boards = LamitechBoard::all();
        $patterns = LamitechPattern::all();
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->with('usOrderImg')->find($id);
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orderimg1 = UsCustomerOrderImg::where('id', $order_taking->order_Detail[0]->image)->first();
        /*dd($orderimg1);*/
        $orderimg = UsCustomerOrderImg::where('type', $orderimg1->type)->get();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();

        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $this->weight_calculate($order_taking);
        //        $this->shipment_cost2($order_taking);
        $inv = UsEstimateInvoice::where('customer_id', $order_taking->customer_id)->where('status', 1)->get();
        $inv = UsEstimateInvoice::where('status', 1)->get();
        $rate_suggest = [];
        //dd($order_taking);
        return view('vendor.voyager.us_customer_order_leatest.show_price', compact('ups_shipment_services', 'order_taking', 'orders', 'mylor', 'customers', 'boards', 'patterns', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'rate_suggest'));
    }

    function show_price_us_plan($id)
    {
        $admin_setting = AdminSetting::where('name', 'query_folding_carton_new_view')->first();
        $customers = Customer::where('status_active', 1)->get();
        $order_taking = UsCustomerOrderLastest::with('order_Detail', "plans", "usOrderImg", "customer.payments")->find($id);
        if (auth()->user()->hasRole('admin') && (($order_taking->status_order == 4 || $order_taking->status_order == 5)) || (auth()->user()->hasRole('us_query') && ($order_taking->status_order == 4 || $order_taking->status_order == 5) && $order_taking->order_Detail[0]->type == 1)) {

            $sale_represents = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->get();
            $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
            $turnaround_times_by_service = $this->getTurnaroundTimesByService();
            $response = $this->calculate_rate($order_taking);
            if (is_array($response) && array_key_exists("status", $response) && !$response["status"]) {
                return redirect()->back()->with(['message' => $response["message"], 'alert-type' => 'error']);
            }
            if (@$_REQUEST['asad'] == 1) {
                dd($order_taking);
            }
            $this->shipment_cost2($order_taking);
            // Ensure material-wise grouping is available in view (for Project Materials modal)
            $showLinkedQuotes = true;
            $linkableQuoteGroups = $this->linkableQuoteGroupsForCustomer($order_taking->customer_id, $order_taking->id);
            $order_taking->loadMissing([
                'order_Detail.linkedChildDetails',
                'order_Detail.linkedParentDetail.main.order_Detail',
            ]);
            $this->hydrateLinkedChildrenCalculatedPrices($order_taking);
            return view('vendor.voyager.us_customer_order_leatest.query.price_calculator', compact('ups_shipment_services', 'turnaround_times_by_service', 'order_taking', 'customers', 'sale_represents', 'showLinkedQuotes', 'linkableQuoteGroups'));
        } else {
            dd('Not Access Direct url used');
        }

        //            return view('vendor.voyager.us_customer_order_leatest.query.price_calculator', compact('ups_shipment_services', 'order_taking', 'customers', 'sale_represents'));

    }


    public
    function calculate_price_update(Request $request, $id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        if (!checkUserRoles("admin")) {
            if ($order_taking->sale_representative_id !== Auth::user()->id) {
                return redirect(url("admin/us-customer-order-latests"));
            }
        }
        //
        //        $status = $request->pending_supervisor == 1 ? 3 : 4;

        $result = $this->combineForCalculatePriceUpdate($request, $id, 4);

        if (checkUserRoles("developer") && $order_taking->invoice_update_status == 1) {

            $check = $this->updateInvoice($id);
            //            dd('check',$check);
        }
        //        if(auth()->user()->id==54){
        //            dd('as',$order_taking);
        //        }


        // Check if request is AJAX
        if ($request->ajax()) {
            $result['status'] = $result['alert-type'];
            if ($request->boolean('mobile_app')) {
                $result['redirect'] = url('us-customer-order-latests-mobile');
            }
            return response()->json($result);
        }

        if ($request->boolean('mobile_app')) {
            return redirect('us-customer-order-latests-mobile')->with($result);
        }

        return redirect('admin/us-customer-order-latests')->with($result);
    }


    public
    function checkProductType($order_taking)
    {
        $count = $this->dimension_box($order_taking);
        $check = $order_taking->order_detail->count();
        if ($check == $count || dieLineAccessForQuery()) {
            $firstType = $order_taking->order_Detail->first()->type;
            if ($firstType == 1 || $firstType > 4) {
                $order_taking->status_order = $order_taking->status_for_die;
            } else {
                $order_taking->status_order = 2;
            }
            $order_taking->status_for_die = 2;
            $order_taking->save();
            $flag = true;
        } else {
            $flag = false;
        }
        return $flag;
    }

    public
    function dimension_box($order_talking)
    {
        $count = 0;
        $box = AdminSetting::where('name', 'box_auto_area')->first();
        $mylor = AdminSetting::where('name', 'mylor_auto_area')->first();

        foreach (@$order_talking->order_detail as $det_key => $detail) {
            if ($detail->type == 1 && $box->status == 0) {
                $detail->area = $detail->area_calculate_check['sa'];
                $detail->save();
                $count = $count + 1;
            }
            if ($detail->type == 2 && $mylor->status == 0) {
                if ((int)$detail->area_calculate_check != (int)$detail->area) {
                    $detail->area = $detail->area_calculate_check;
                }
                $detail->save();
                $count = $count + 1;
            }

            if (isset($detail->dimension)) {
                $dimension_array = json_decode($detail->dimension);
                if (is_array($dimension_array)) {

                    if (count($dimension_array) > 1) {


                        if ($detail->type == 3 && $mylor->status == 0) {
                            $total_area = 1;
                            foreach ($dimension_array as $value) {
                                if ($value != 0) {
                                    $total_area *= $value;
                                }
                            }
                            $area_cm2 = $total_area * 6.4516;
                            $area_cm2 = round($area_cm2, 3);
                            if ((int)$area_cm2 != (int)$detail->area) {
                                $detail->area = $area_cm2;
                            }
                            $detail->save();
                            $count = $count + 1;
                        }
                    } else {

                        if ($detail->type == 3 && $mylor->status == 0) {
                            $r = $dimension_array[0] / 2;
                            $r_squre = $r * $r;
                            $area = 3.141598 * $r_squre;
                            $area_cm2 = $area * 6.4516;
                            $area_cm2 = round($area_cm2, 3);
                            if ((int)$area_cm2 != (int)$detail->area) {
                                $detail->area = $area_cm2;
                            }
                            $detail->save();
                            $count = $count + 1;
                        }
                    }
                }
            }
        }

        return $count;
    }


    public
    function updateStatus(Request $request, $id)
    {
        $isCommercial = isset($request->commercial_order) && $request->commercial_order != 'false';
        $newStatus = $request->status;



        if ($isCommercial) {
            $order_taking = CommercialOrder::find($id);
            $previousStatus = $order_taking->status;
            $order_taking->status = $newStatus;
        } else {
            $order_taking = UsCustomerOrderLastest::with("order_Detail")->find($id);
            $previousStatus = $order_taking->status_order;

            $user = Auth::user();

            // Handle status 7 (Revive Customer) - only for David, don't change status_order
            if ($newStatus == 7) {
                if ($user->email !== "david.parker@print247.us") {
                    return ['message' => 'Unauthorized: Only David can use Revive Customer', 'status' => 'error'];
                }
                // Set david_special_entry when Revive Customer is selected (don't change status_order)
                $order_taking->david_special_entry = 'Revive Customer';
                $order_taking->save();
                return ['message' => 'Revive Customer entry saved successfully', 'status' => 'success'];
            }

            // Handle status 0 when coming from status 6 (cancelled) - only for David
            if ($previousStatus == 6 && $newStatus == 0) {
                if ($user->email === "david.parker@print247.us") {
                    // Set david_special_entry when Return to Rep from cancelled
                    $order_taking->david_special_entry = 'Return to Rep';
                }
            }

            if ($order_taking->order_Detail->first()->type == 1) {
                if ($newStatus == 0 || $newStatus == 1) {
                    if ($previousStatus > 1) {
                        //                        return ['message' => "Cant Reverse Folding Carton Today", 'status' => 'error'];
                    }
                }
            }
            if ($previousStatus == 7) {
                foreach ($order_taking->order_Detail as $detail) {
                    if ($detail->pdf_id) {
                        if ($detail->pdf->send_to_dieline != 7) {
                            return ['message' => "Cad # {$detail->pdf->cad_no} Deleted", 'status' => 'error'];
                        }
                    }
                }
            }
            if ($previousStatus == 1 && $newStatus == 0) {
                $order_taking->status_for_die = 1;
            }
            $order_taking->status_order = $newStatus;
        }
        if (($previousStatus == 5 && $newStatus < 5) || $newStatus == 6) {
            $invoice_type = $isCommercial ? 1 : 0;
            $invoice = Invoice::where('po_num', $id)->where('status', '!=', 1)->where('invoice_type', $invoice_type)->first();
            if ($invoice) {
                return ['message' => 'Invoice is Created  Please delete Invoice First then change status', 'status' => 'error'];
            }
        }
        $__statuses_Arr = [0 => "Return to Rep", 6 => "Cancel", "70" => "Return to Rep & Cad Reverse", "2" => "Price Revision"];
        $statusName = @$__statuses_Arr[$newStatus] ?? "";
        // ddWithUserId(43, $request->all());
        if ($request->isRequestFor == 1) {
            //            dd($request->isRequestFor);
            $column = $isCommercial ? "project_name" : "job_name";
            $jobNames = $order_taking->order_Detail->pluck($column)->toArray();
            $request_url = "/admin/us-customer-order-latests/$id/update-status";
            $request_payload = $request->all();
            unset($request_payload["isRequestFor"]);
            $request_method = "POST";
            $module_ref_no = $order_taking->order_ref . " - " . implode(", ", $jobNames);
            $approval = new PendingApproval();
            $approval->module = "query";
            $approval->module_id = $id;
            $approval->module_ref_no = $module_ref_no;
            $approval->user_id = Auth::user()->id;
            $approval->status_name = $statusName;
            $approval->status = 0;
            $approval->comments = $request->comments;
            $approval->request_url = $request_url;
            $approval->request_method = $request_method;
            $approval->request_payload = json_encode($request_payload);
            $approval->customer_id = $order_taking->customer_id;
            $approval->approval_roles = "supervisor,sale-head";
            $approval->approval_sequence = json_encode(["approve-sale-request"]);
            $approval->current_step = 0;
            $approval->save();
            return ['message' => 'Request Generated  Successfully', 'status' => 'success'];
        } else {
            if (!empty($request->comments)) {
                // if ($newStatus == 2) {
                $pendingApproval = new PendingApproval();
                $pendingApproval->module = "query";
                $pendingApproval->module_id = $id;
                $pendingApproval->module_ref_no = $order_taking->ref_order_id;
                $pendingApproval->user_id = Auth::user()->id;
                $pendingApproval->status_name = $statusName;
                $pendingApproval->status = 3; // Approved
                $pendingApproval->comments = $request->comments;
                $pendingApproval->save();
                // }
            }
            if ($newStatus == 70) {
                $order_taking = UsCustomerOrderLastest::with("order_Detail", "cads")->find($id);
                $pdfIds = $order_taking->order_Detail->pluck("pdf_id")->toArray();
                $existInOtherDetails = UsCustomerOrderLatestDetails::whereHas("main", function ($q) {
                    $q->where("status_order", "!=", 6);
                })->whereIn("pdf_id", $pdfIds)->where("us_customer_order_id", "!=", $id)->get();
                if ($existInOtherDetails->count() > 0) {
                    return ['message' => "Cad is Created in other query, Please create a new Cad for this query", 'status' => 'error'];
                }
                $pdfIds = $order_taking->cads->pluck("id")->toArray();
                $allCadsToReverse = \App\Pdf::with("queries")->whereIn("id", $pdfIds)->get();
                $otherQueryStatuses = [];
                foreach ($allCadsToReverse as $cad) {
                    $statuses = $cad->queries->pluck("status_order", "id")->toArray();
                    unset($statuses[$id]);
                    $otherQueryStatuses = array_merge($otherQueryStatuses, array_values($statuses));
                }
                if (in_array(4, $otherQueryStatuses) || in_array(5, $otherQueryStatuses)) {
                    return ['message' => "Can't Reverse Cad for Other Queries", 'status' => 'error'];
                }

                $order_taking->status_order = 0;
                // $order_taking->save();
                foreach ($order_taking->order_Detail as $singledetail) {
                    if ($singledetail->pdf) { // Ensure pdf relation exists
                        $singledetail->pdf->send_to_dieline = 2;
                        $singledetail->pdf->save(); // Save changes
                    }
                }
                // return ['message' => 'Status Saved Successfully', 'status' => 'success'];
            }
            $order_taking->save();
        }

        //        $message = "RFQ: ";


        if ($previousStatus > 3) {
            QuoteReport::where("query_id", $id)->delete();
        }

        // Notify sale rep when query is reversed / price revision applied
        if (!$isCommercial && in_array((int) $newStatus, [0, 2, 70], true)) {
            $this->notifySaleRepOnQueryReverse(
                $order_taking,
                $statusName ?: 'Status Updated',
                $request->comments ?? null
            );
        }

        return ['message' => 'Status Saved Successfully', 'status' => 'success'];
    }

    /**
     * Cliq notify query sale representative on Return to Rep / Cad Reverse / Price Revision.
     */
    protected function notifySaleRepOnQueryReverse($orderTaking, string $statusLabel, $comments = null): void
    {
        if (!$orderTaking) {
            return;
        }

        $saleRep = $orderTaking->sale_represent
            ?? User::withoutGlobalScopes()->find($orderTaking->sale_representative_id);

        if (!$saleRep || empty($saleRep->email)) {
            return;
        }

        $queryNo = $orderTaking->order_ref
            ?? (isset($orderTaking->ref_order_id) ? (string) $orderTaking->ref_order_id : ('#' . $orderTaking->id));

        $message = "Query No: {$queryNo}\nStatus: {$statusLabel}";
        $comments = trim((string) $comments);
        if ($comments !== '') {
            $message .= "\nComments: {$comments}";
        }

        zohoCliqSendTextMessage($saleRep->email, $message);
    }

    public
    function get_reports()
    {

        //            dd(auth()->user()->hasRole('admin') , auth()->user()->hasRole('sales'));

        if (checkUserRoles('admin', 'sales', 'supervisor', 'assistant-sales-manager')) {
            $code = DashboardToken::create([
                'user_id' => auth()->id(),
                'token' => random_int(1000000000, 9999999999),
            ])->token;
            return view('vendor.voyager.us_customer_order_leatest.reports', compact('code'));
        } elseif (checkUserRoles('shipment_tag_china')) {
            return redirect('/admin/shipment-tags');
        } elseif (checkUserRoles('dieline')) {
            return redirect('/admin/pending-dielines');
        } elseif (checkUserRoles('Designer')) {
            return redirect('/admin/pdfs');
        } elseif (checkUserRoles('networking')) {
            return redirect('/admin/imp-urls');
        }
        return redirect('/admin/us-customer-order-latests');
    }

    //    public function dublicate($id)
    //    {
    //        $orderId = UsCustomerOrderLastest::max('ref_order_id');
    //
    //        $order = UsCustomerOrderLastest::find($id);
    //        $order_taking = new UsCustomerOrderLastest();
    //        $orderform_id = $orderId + 1;
    //        $order_taking->ref_order_id = $orderform_id;
    //        $order_taking->job_date = date('Y-m-d');
    ////                $order_taking->expected_delivery_date = $request->expected_delivery_date;
    //        $order_taking->customer_id = $order->customer_id;
    //        $order_taking->sale_representative_id = $order->sale_representative_id;
    //        $order_taking->special_requirement = $order->special_requirement;
    //        $order_taking->shipment_id = $order->shipment_id;
    ////        $order_taking->type = $request->type;
    //        $order_taking->save();
    //
    //        foreach ($order->order_Detail as $key => $dt) {
    //
    //
    //            $order_taking_details = new UsCustomerOrderLatestDetails();
    //            $order_taking_details->job_name = $dt->job_name;
    //            $order_taking_details->us_customer_order_id = $order_taking->id;
    //            /*                    $order_taking_details->job_type = @$request->job_type[$key][0];*/
    //            $order_taking_details->board_id = $dt->board_id;
    //            $order_taking_details->shipping_charges = $dt->shipping_charges;
    //            if (@$dt->printing_option_check) {
    //                $order_taking_details->printing_option_check = $dt->printing_option_check;
    //            }
    ////                    $order_taking_details->benchMark_sample = $request->benchMark_sample[$key];
    //            $order_taking_details->dimension = $dt->dimension;
    //            $order_taking_details->image = $dt->image;
    //            $order_taking_details->glass = $dt->glass;
    //            $order_taking_details->cut = $dt->cut;
    //            $order_taking_details->bossing = $dt->bossing;
    //            $order_taking_details->pasting = $dt->pasting;
    //            $order_taking_details->first = $dt->first;
    //            $order_taking_details->type = $dt->type;
    //            $order_taking_details->color = $dt->color;
    //            $order_taking_details->tear_notch = $dt->tear_notch;
    //            $order_taking_details->hanghole = $dt->hanghole;
    //            $order_taking_details->zipper = $dt->zipper;
    //            $order_taking_details->hole = $dt->hole;
    //            $order_taking_details->unit = "mm";
    //            $order_taking_details->sku_name = $dt->sku_name;
    //            $order_taking_details->sku_qty1 = $dt->sku_qty1;
    //            $order_taking_details->sku_qty2 = $dt->sku_qty2;
    //            $order_taking_details->sku_qty3 = $dt->sku_qty3;
    //            $order_taking_details->no_of_qty = $dt->no_of_qty;
    //            $order_taking_details->shipping = $dt->shipping;
    //            $order_taking_details->time = $dt->time;
    //            $order_taking_details->extra_finishes = $dt->extra_finishes;
    //            $order_taking_details->barrier_material = $dt->barrier_material;
    //            $order_taking_details->sample_img = $dt->sample_img;
    //            $order_taking_details->thickness_micro = $dt->thickness_micro;
    //            $order_taking_details->thickness_mil = $dt->thickness_mil;
    //            $order_taking_details->direction = $dt->direction;
    //            $order_taking_details->core_dia = $dt->core_dia;
    //            $order_taking_details->save();
    //        }
    //
    //        return redirect('admin/us-customer-order-latests')->with(['message' => 'Order Dublicated Successfully', 'alert-type' => 'success']);
    //    }

    public
    function gettype($id)
    {
        $mainurl = isset($_REQUEST['mainurl']) ? $_REQUEST['mainurl'] : 0;

        //        dd($id,$query_detail_id);
        $query_detail_id = null;
        $selectedFinishes = QueryDetailFinishing::where("query_detail_id", $query_detail_id)->pluck("value", "finishing_id")->toArray();
        $subcategory = UsCustomerOrderImg::find($id);
        if ($subcategory->options->count() > 0) {
            $all_finishes = $subcategory->options->pluck('id')->toArray();
        } else {
            $all_finishes = FinishingOption::where('file_type', $subcategory->type)->pluck('id')->toArray();
        }
        $finishes = FinishingOption::where("pricing", 0)->where('p_finish_id', null)->wherein('id', $all_finishes)->orderBy('order_no', 'asc')->get()->groupBy('finishing_attribute');
        $all = [];

        if (@$subcategory->type == 2) {
            $checkallign = FinishingAttribute::query()->orderBy('folding_piriority', 'asc')->pluck('id', 'folding_piriority')->toArray();
        } else {
            $checkallign = FinishingAttribute::query()->orderBy('default_piriority', 'asc')->pluck('id', 'default_piriority')->toArray();
        }
        if (@$_REQUEST['dev'] == 1) {
            dd($checkallign);
        }
        $reindexedCollection = collect($checkallign)->mapWithKeys(function ($index) use ($finishes) {
            // Assign a value to each index, defaulting to null if the index does not exist in the original collection
            return [$index => $finishes->get($index, null)];
        });
        if (@$_REQUEST['dev'] == 1) {
            //            dd($finishes);

        }
        $type = $subcategory->type;
        $material = UsOrderMaterial::where('active', 1)->where('type', $subcategory->type)->orderBy('product_name')->get();
        $optionsSelectType = $subcategory->options_select_type;
        $finishes = $reindexedCollection;
        foreach ($finishes as $attribute) {
            if ($attribute != null) {
                foreach ($attribute as $finishoption) {
                    $option = FinishingOption::where('p_finish_id', $finishoption->id)->get();
                    $finishoption->subdetail = $option;
                }
                $all[$attribute[0]->attribute->name] = $attribute;
            }
        }

        $finishes = $all;
        if (@$_REQUEST['ali'] == 1) {
            dd($all, $reindexedCollection, $checkallign);
        }

        $attachmentService = app(ProjectAttachmentService::class);
        $draftToken = request('draft_token');
        $order_detail = null;
        $existingAttachments = $draftToken
            ? $attachmentService->getByDraftToken($draftToken)
            : [];
        $createOrEditPage = true;
        $isProcessingPartial = true;

        return view('vendor.voyager.us_customer_order_leatest.query.finishing_set', compact(
            'finishes',
            'type',
            'material',
            'optionsSelectType',
            'selectedFinishes',
            'mainurl',
            'subcategory',
            'order_detail',
            'draftToken',
            'existingAttachments',
            'createOrEditPage',
            'isProcessingPartial'
        ))->render();
    }

    public
    function get_ajax_finish(Request $request, $id)
    {
        $checkdetailid = $request->detailid;
        $finishes = $request->finishes;
        $finishes = explode(',', $finishes);
        foreach ($finishes as $key11 => $dt) {
            $finish = explode(' |', $dt);
            $finishes[$key11] = $finish[0];
        }

        $order_taking_details = UsCustomerOrderLatestDetails::find($checkdetailid);
        $option = FinishingOption::wherein('name', $finishes)->where('file_type', 2)->get()->groupBy('finishing_attribute');
        foreach ($option as $key => $dt) {
            $name = $dt->pluck('name');
            if ($key == 3) {
                $order_taking_details->glass = json_encode($name);
            }
            if ($key == 4 || $key == 11) {
                $name = FinishingOption::wherein('name', $finishes)->where('file_type', 2)->get()->pluck('name');
                $order_taking_details->extra_finishes = json_encode($name);
            }
            if ($key == 5) {
                $order_taking_details->pasting = json_encode($name);
            }
            if ($key == 2) {
                $order_taking_details->first = json_encode($name);
            }
        }
        if (@!$option[3]) {
            $order_taking_details->glass = null;
        }
        if (@!$option[5]) {
            $order_taking_details->pasting = null;
        }
        if (@!$option[4] && @!$option[11]) {
            $order_taking_details->extra_finishes = null;
        }
        if (@!$option[2]) {
            $order_taking_details->first = null;
        }
        $order_taking_details->save();
        return 1;
    }

    public
    function uploadDieline(Request $request)
    {
        dd($request->all());
    }


    public
    function planCalculation($id)
    {
        DB::beginTransaction();
        try {

            //            $xmlproject = XmlPlacedObject::where('ProductID', $id)->delete();
            //            $xmlproject = XmlLayout::where('query_id', $id)->delete();
            //            $query = UsCustomerOrderLastest::find($id);

            //            $this->planCalculationSinglePlan($query);
            DB::commit();
            return redirect('admin/us-customer-order-latests')->with(['message' => 'Plan Calculated Successfully', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    public
    function queryData($query_id, $plan_name)
    {
        //        dd($query_id,$plan_name);
        //        dd($a);
        try {
            $order_taking = UsCustomerOrderLastest::with('order_Detail')->with('usOrderImg')->find($query_id);
            $project_calculation = ProjectCalculation::where('query_id', $query_id)->where('plan_method', $plan_name)->first();
            $this->calculate_rate($order_taking, $plan_name);
            $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
            $turnaround_times_by_service = $this->getTurnaroundTimesByService();
            $enable = 0;
            $showLinkedQuotes = true;
            $linkableQuoteGroups = $this->linkableQuoteGroupsForCustomer($order_taking->customer_id, $order_taking->id);
            $order_taking->loadMissing([
                'order_Detail.linkedChildDetails',
                'order_Detail.linkedParentDetail.main.order_Detail',
            ]);
            $this->hydrateLinkedChildrenCalculatedPrices($order_taking);
            return ["status" => "success", "html" => view('vendor.voyager.us_customer_order_leatest.query.query-data', compact('ups_shipment_services', 'turnaround_times_by_service', 'order_taking', 'enable', 'showLinkedQuotes', 'linkableQuoteGroups'))->render()];
        } catch (\Exception $e) {
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public
    function show_plan($id)
    {
        if (@$_REQUEST['queryid']) {
            $plans2 = InvoicePlan::where("active", 1)->with('xml_machine', 'layouts', 'plan')->where("id", $id)->first();
            $plans = ProjectCalculation::where("active", 1)->where('query_id', $plans2->query_id)->where('xml_name', $plans2->xml_name)->get();

            $response = $this->calculatePriceByLayout($plans);
            if (is_array($response) && array_key_exists("status", $response) && !$response["status"]) {
                return redirect()->back()->with(['message' => $response["message"], 'alert-type' => 'error']);
            }
            $plan = $plans->first();
            /*            dd($plan);*/

            $default = @$_REQUEST['type'] ?? 2;
            if ((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29) {
                return view('vendor.voyager.us_customer_order_leatest.query.machine29-plan', compact('plan'));
            }
            if ($default == 1) {
                return view('vendor.voyager.us_customer_order_leatest.query.plan', compact('plan'));
            }
            return view('vendor.voyager.us_customer_order_leatest.query.plan1', compact('plan'));
        }


        if (checkUserRoles("admin", "show-imp-planning")) {
            $plans = ProjectCalculation::where("active", 1)->with('xml_machine', 'layouts', 'plan', "quote")->where("id", $id)->get();
            $response = $this->calculatePriceByLayout($plans);
            if (is_array($response) && array_key_exists("status", $response) && !$response["status"]) {
                return redirect()->back()->with(['message' => $response["message"], 'alert-type' => 'error']);
            }
            $plan = $plans->first();
            /*            dd($plan);*/

            $default = @$_REQUEST['type'] ?? 2;
            if ((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29) {
                return view('vendor.voyager.us_customer_order_leatest.query.machine29-plan', compact('plan'));
            }
            if ($default == 1) {
                return view('vendor.voyager.us_customer_order_leatest.query.plan', compact('plan'));
            }
            return view('vendor.voyager.us_customer_order_leatest.query.plan1', compact('plan'));
        }
        return redirect()->back()->with(['message' => "You are not allow to see plan", 'alert-type' => 'error']);
    }

    public
    function showMylarPlan($id)
    {
        $plan = MylorPlan::with('layouts')->find($id);
        $pricingData =  $this->mylorBagForUsaPrice->CalculateMylorPlanPrice($plan, []);
        return view('vendor.voyager.us_customer_order_leatest.query.mylar-plan', compact('plan', "pricingData"));
    }

    public
    function getdata($name)
    {
        Logs2::info('hit ok' . $name);


        $project = ProjectCalculation::with("quote")->where('xml_file_name', $name)->first();

        if (@$project) {
            if ($project->quote && $project->quote->status_order < 2 && $project->status != 5) {
                $queryid = $project->query_id;
                $process = 1;
                Logs2::info('hit output check' . $name);

                \Log::info($queryid . ' outpucheck start');
                $this->outpucheck($project, $process);

                \Log::info($queryid . ' outpucheck end');
                $countLimit = 3;
                $project = ProjectCalculation::where('xml_file_name', $name)->first();
                $project->out_xml_fail_count += 1;
                $project->post = 1;
                $project->save();
                if ($project->out_xml_fail_count > $countLimit) {
                    return 404;
                } else {
                    return 1;
                }
            }
        }
    }


    public
    function getXmlCount(Request $request, $type, $name)
    {

        $countLimit = 3;

        $name = str_replace(".XML", "", $name);
        \Log::info($type);
        \Log::info($name);
        $project = ProjectCalculation::where('xml_file_name', $name)->first();
        if (!$project) {
            \Log::info("Project not find");
            return 2;
        }
        if ($type == "in") {
            $project->in_xml_fail_count += 1;
            if ($project->in_xml_fail_count == 3) {
                $process = 0;
                $this->outpucheck($project, $process);
            }
            $project->save();
            if ($project->in_xml_fail_count > $countLimit) {
                return 0;
            } else {
                return 1;
            }
        } elseif ($type == "usingapi") {
            $project->in_xml_fail_count = 3;
            $process = 0;
            $this->outpucheck($project, $process);
            $project->save();
            if ($project->in_xml_fail_count > $countLimit) {
                return 0;
            } else {
                return 1;
            }
        } else {
            $project->out_xml_fail_count += 1;
            $project->save();
            if ($project->out_xml_fail_count > $countLimit) {
                return 0;
            } else {
                return 1;
            }
        }
    }

    protected
    function createLayout($project_calculation)
    {

        $sku = json_decode(json_encode(simplexml_load_string($project_calculation->xml_text)), true);
        $layouts_img = json_decode($project_calculation->layouts_png);
        $layouts_dxf = json_decode($project_calculation->layouts_dxf);
        $layouts_Arr = $sku["Layouts"]["Layout"];
        if (array_key_exists("@attributes", $layouts_Arr)) {
            $layouts_Arr = [$layouts_Arr];
        }

        $sameLayoutCount = 1;
        foreach ($layouts_Arr as $key => $layout) {
            $filePath = uploadLayoutFile($layouts_img[$key]);
            if ($layouts_dxf) {
                $filePathlayout = uploadLayoutFile($layouts_dxf[$key]);
            }

            //            $filePath = null;
            $placedObjects_Arr = $layout["PlacedObject"];
            if (array_key_exists("@attributes", $placedObjects_Arr)) {
                $placedObjects_Arr = [$placedObjects_Arr];
            }
            $placedObjects = [];
            foreach ($placedObjects_Arr as $object) {
                $attributes = $object["@attributes"];
                $columns = ["ProductID", "ComponentName", "Ups", "AreaUsage", "RequiredCopies", "ProducedCopies"];
                $object = selectedColumnsFromSingleArr($attributes, $columns);
                $productID = explode("_", $object["ProductID"]);
                $object["ProductID"] = $productID[0];
                $object["tier"] = str_replace('T', '', $productID[1]);
                $componentName = explode("_", $object["ComponentName"]);
                $object["order_no"] = $componentName[0];
                $object["sku_id"] = $componentName[1];
                $placedObjects[] = $object;
            }


            $columns = ["CutSheetSize", "Copies", "CuttingLength", "CreasingLength", "WastageCopies", "SheetUsage", 'PerforationLength', 'TotalStationsCount', "query_id", "tier", "Workstyle"];
            $attributes = $layout["@attributes"];
            $attributes["query_id"] = $project_calculation->query_id;
            $attributes["tier"] = $project_calculation->tier;
            $layout = selectedColumnsFromSingleArr($attributes, $columns);
            $layout['plan_id'] = $project_calculation->plan_id;
            $layout['project_id'] = $project_calculation->id;
            $layout["image"] = $filePath;
            $layout["layout"] = @$filePathlayout;
            if ($key !== 0) {
                $sameLayout = XmlLayout::where("CuttingLength", $layout["CuttingLength"])
                    ->where("CreasingLength", $layout["CreasingLength"])
                    ->where("PerforationLength", $layout["PerforationLength"])
                    ->where("TotalStationsCount", $layout["TotalStationsCount"])
                    ->where("query_id", $layout["query_id"])
                    ->where("plan_id", $layout["plan_id"])
                    ->where("project_id", $layout["project_id"])
                    ->first();
                if ($sameLayout) {
                    $layout["same_die"] = @$sameLayout["same_die"];
                } else {
                    $layout["same_die"] = $layout["project_id"] . "_" . $sameLayoutCount;
                    $sameLayoutCount++;
                }
            } else {
                $layout["same_die"] = $layout["project_id"] . "_" . $sameLayoutCount;
                $sameLayoutCount++;
            }


            $printingDie = PrintingDie::where("CuttingLength", $layout["CuttingLength"])
                ->where("CreasingLength", $layout["CreasingLength"])
                ->where("PerforationLength", $layout["PerforationLength"])
                ->where("TotalStationsCount", $layout["TotalStationsCount"])
                ->first();
            $status = $printingDie ? $printingDie->status : 0;
            $serialNo = $printingDie ? $printingDie->serialNo : generateUniqueSerialForPdf();
            $newPrintingDie = new PrintingDie();
            $newPrintingDie->CuttingLength = $layout["CuttingLength"];
            $newPrintingDie->CreasingLength = $layout["CreasingLength"];
            $newPrintingDie->PerforationLength = $layout["PerforationLength"];
            $newPrintingDie->TotalStationsCount = $layout["TotalStationsCount"];
            $newPrintingDie->serialNo = $serialNo;
            $newPrintingDie->status = $status;
            $newPrintingDie->save();
            $layout1 = $layout;

            $layout = new XmlLayout();
            $layout->fill($layout1);
            $layout->save();


            //            dump(lay)
            $placedObjects = array_map(function ($item) use ($layout) {
                $item["xml_layout_id"] = $layout->id;
                return $item;
            }, $placedObjects);
            XmlPlacedObject::insert($placedObjects);
        }
        //        dd($project_calculation);
    }

    public function duplicateQuery(Request $request, $id, $serial)
    {

        //        return redirect()->back()->with(["alert-type" => "error", "message" => "Access Error"]);
        $user = Auth::user();
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        $project = Project::where("serial", $serial)->first();
        if (!$project) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Project Not Found"]);
        }
        if (!hasRecordEditAccess($project->user_id, $order_taking->customer)) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Access Error"]);
        }
        DB::beginTransaction();
        try {

            $query = UsCustomerOrderLastest::with("order_Detail.pdf")->find($id);
            if ($query) {
                $special_requirement = $query->order_Detail->pluck('special_requirement')->filter(function ($value) {
                    return !is_null($value)
                        && trim($value) !== '';
                })->isNotEmpty();

                $saleRepresentativeId = $query->sale_representative_id;
                if (checkUserRoles("sales") && !checkUserRoles("sale-head")) {
                    $saleRepresentativeId = $user->id;
                }

                $orderId = UsCustomerOrderLastest::max('ref_order_id');
                $duplicateQuery = new UsCustomerOrderLastest();
                $duplicateQuery->ref_order_id = $orderId + 1;
                $duplicateQuery->job_date = date("Y-m-d");
                $duplicateQuery->customer_id = $query->customer_id;

                $duplicateQuery->sale_representative_id = $saleRepresentativeId;
                $duplicateQuery->query_project_name = $query->query_project_name;
                $duplicateQuery->p_id = $query->id;
                $duplicateQuery->project_id = $project->id;
                $duplicateQuery->read_check = $special_requirement ? 0 : 1;
                $duplicateQuery->sample = $duplicateQuery->sample ?? 0;
                $duplicateQuery->save();

                $queryId = $duplicateQuery->id;

                foreach ($query->order_Detail as $detail) {
                    $duplicateDetailData = [
                        "query_project_name" => $detail->query_project_name,
                        "special_requirement" => $detail->special_requirement,
                        "job_name" => $detail->job_name,
                        "us_customer_order_id" => $duplicateQuery->id,
                        "board_id" => $detail->board_id,
                        "shipping_charges" => $detail->shipping_charges,
                        "printing_option_check" => $detail->printing_option_check,
                        "dimension" => $detail->dimension,
                        "image" => $detail->image,
                        "type" => $detail->type,
                        "color" => $detail->color,
                        "unit" => $detail->unit,
                        "sku_name" => $detail->sku_name,
                        "sku_qty1" => $detail->sku_qty1,
                        "sku_qty2" => $detail->sku_qty2,
                        "sku_qty3" => $detail->sku_qty3,
                        "no_of_qty" => $detail->no_of_qty,
                        "shipping" => $detail->shipping,
                        "time" => $detail->time,
                        "ups_service" => $detail->ups_service,
                        "barrier_material" => $detail->barrier_material,
                        "sample_img" => $detail->sample_img,
                        "thickness_micro" => $detail->thickness_micro,
                        "thickness_mil" => $detail->thickness_mil,
                        "direction" => $detail->direction,
                        "core_dia" => $detail->core_dia,
                        "no_of_label_per_roll" => $detail->no_of_label_per_roll,
                        "maximum_roll_dia" => $detail->maximum_roll_dia,
                        "label_type" => $detail->label_type,
                        "hanghole" => $detail->hanghole,
                        "hole" => $detail->hole,
                        "tear_notch" => $detail->tear_notch,
                        "first" => $detail->first,
                        "pasting" => $detail->pasting,
                        "glass" => $detail->glass,
                        "extra_finishes" => $detail->extra_finishes,
                        "zipper" => $detail->zipper,
                        "dxf_file_path" => $detail->dxf_file_path,
                        "dfx_firebase_file" => $detail->dfx_firebase_file,
                        "die_length" => $detail->die_length,
                        "die_width" => $detail->die_width,
                        "dxf_file_path_2" => $detail->dxf_file_path_2,
                        "dfx_firebase_file_2" => $detail->dfx_firebase_file_2,
                        "area" => $detail->area,
                        "file" => $detail->file,
                        "old_suggested_price" => json_encode([$detail->unit_cost1, $detail->unit_cost2, $detail->unit_cost3]),
                        "pdf_id" => $detail->pdf_id,
                        "old_detail_id" => $detail->id,
                        "previous_finishes" => $detail->previous_finishes,
                        "blister_count" => $detail->blister_count,
                        "mold_count" => $detail->mold_count,

                    ];
                    $duplicateDetail = UsCustomerOrderLatestDetails::create($duplicateDetailData);
                    $duplicateDetailId = @$duplicateDetail->id;
                    $duplicateDetailOrderNo = @$duplicateDetail->order_no ?? 1212;

                    $finishing = DB::table("query_detail_finishings")->where("query_detail_id", $detail->id)->get()->toArray();

                    $finishing = array_map(function ($singleFinish) use ($duplicateDetailId) {
                        $singleFinish = get_object_vars($singleFinish);
                        unset($singleFinish["id"]);
                        $singleFinish["query_detail_id"] = $duplicateDetailId;
                        return $singleFinish;
                    }, $finishing);
                    QueryDetailFinishing::insert($finishing);


                    $skuNames = DB::table("sku_names")->where("query_detail_id", $detail->id)->get()->toArray();

                    $skuNamesArr = [];
                    foreach ($skuNames as $key => $singleSku) {
                        $count = $key + 1;
                        $singleSku = get_object_vars($singleSku);
                        unset($singleSku["id"]);
                        $singleSku["query_detail_id"] = $duplicateDetailId;
                        $ComponentName = $duplicateDetailOrderNo . "_" . $count;
                        $singleSku["ComponentName"] = $ComponentName;
                        $skuNamesArr[] = $singleSku;
                    }
                    SkuName::insert($skuNamesArr);
                    if (!$duplicateDetail->pdf_id) {
                        if ($duplicateDetail->type < 5 && dieLineAccessForQuery()) {
                            $parentId = getCadParentId($queryId);
                            $this->createCadNoForQueryDetail($duplicateDetail, $parentId);
                        }
                    }

                    $duplicateDetail = UsCustomerOrderLatestDetails::find($duplicateDetail->id);
                    $pdf = \App\Pdf::where("id", $duplicateDetail->pdf_id)->first();
                    if ($pdf) {
                        $duplicateDetail->dfx_firebase_file = $pdf->dxf_file1;
                        $duplicateDetail->dfx_firebase_file_2 = $pdf->dxf_file2;
                        $duplicateDetail->area = $pdf->area;
                        $duplicateDetail->file = $pdf->img;
                        $duplicateDetail->lenght = $pdf->die_length;
                        $duplicateDetail->width = $pdf->die_width;
                        $duplicateDetail->height = $pdf->die_height;
                        $duplicateDetail->save();
                    }
                }

                $pdf_ids = UsCustomerOrderLatestDetails::where("us_customer_order_id", $queryId)->pluck("pdf_id")->toArray();
                $pdf = \App\Pdf::whereIn("id", $pdf_ids)->first();
                if ($pdf) {
                    $duplicateQuery->last_designer_id = $pdf->designer_name ?? 0;


                    $duplicateQuery->save();
                }
            }

            DB::commit();
            return redirect('admin/us-customer-order-latests/' . $duplicateQuery->id . '/edit')->with(['message' => 'Duplicate Query Created Successfully', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    public function viewImages($id)
    {
        $query = UsCustomerOrderLastest::with("plans.layouts")->find($id);
        $images = [];
        foreach ($query->plans as $plan) {
            $images = array_merge($images, $plan->layouts->pluck("image")->toArray());
        }
        return $images;
    }

    public function calculatePriceManager($device, $id)
    {
        $admin_setting = AdminSetting::where('name', 'query_folding_carton_new_view')->first();
        $customers = Customer::where('status_active', 1)->get();
        $order_taking = UsCustomerOrderLastest::with('order_Detail', "plans", "usOrderImg", "customer.payments")->find($id);
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
        $turnaround_times_by_service = $this->getTurnaroundTimesByService();
        $manager = !checkUserRoles("admin") && checkUserRoles("supervisor");
        if ($admin_setting->status == 0 && $order_taking->order_Detail[0]->type == 1) {
            $response = $this->calculate_rate($order_taking);
            if (is_array($response) && array_key_exists("status", $response) && !$response["status"]) {
                return redirect()->back()->with(['message' => $response["message"], 'alert-type' => 'error']);
            }
            $this->shipment_cost2($order_taking);
            $showLinkedQuotes = true;
            $linkableQuoteGroups = $this->linkableQuoteGroupsForCustomer($order_taking->customer_id, $order_taking->id);
            $order_taking->loadMissing([
                'order_Detail.linkedChildDetails',
                'order_Detail.linkedParentDetail.main.order_Detail',
            ]);
            $this->hydrateLinkedChildrenCalculatedPrices($order_taking);
            return view('vendor.voyager.us_customer_order_leatest.query.manage.price_calculator', compact('ups_shipment_services', 'turnaround_times_by_service', 'device', 'order_taking', 'customers', 'sale_represents', 'manager', 'showLinkedQuotes', 'linkableQuoteGroups'));
        } else {
            $this->weight_calculate($order_taking);
            $this->shipment_cost2($order_taking);
            $showLinkedQuotes = true;
            $linkableQuoteGroups = $this->linkableQuoteGroupsForCustomer($order_taking->customer_id, $order_taking->id);
            $order_taking->loadMissing([
                'order_Detail.linkedChildDetails',
                'order_Detail.linkedParentDetail.main.order_Detail',
            ]);
            $this->hydrateLinkedChildrenCalculatedPrices($order_taking);
            return view('vendor.voyager.us_customer_order_leatest.manage.price_calculator', compact('ups_shipment_services', 'turnaround_times_by_service', 'device', 'order_taking', 'customers', 'sale_represents', 'manager', 'showLinkedQuotes', 'linkableQuoteGroups'));
        }
    }

    public function checkQueryStatus($id)
    {
        $query = UsCustomerOrderLastest::find($id);
        return $query->status_order;
    }

    public function linkSupervisorQuote(Request $request, $id)
    {
        if (!checkUserRoles('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only admin can link Pending Supervisor quotes.',
            ], 403);
        }

        $order_taking = UsCustomerOrderLastest::with('linkedSupervisorQuote')->find($id);
        if (!$order_taking) {
            return response()->json([
                'status' => 'error',
                'message' => 'Quote not found.',
            ], 404);
        }

        if (!in_array((int) $order_taking->status_order, [2, 3], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Quotes must be in status 2 or 3 to link.',
            ], 422);
        }

        try {
            $linkedQuoteId = $request->input('linked_supervisor_quote_id') ?: null;
            $this->syncSupervisorQuoteLink($order_taking, $linkedQuoteId);
            $order_taking->save();
            $order_taking->load('linkedSupervisorQuote');

            $linkedRef = @$order_taking->linkedSupervisorQuote->order_ref;
            $message = $linkedRef
                ? "Linked with quote {$linkedRef}"
                : 'Supervisor quote link removed';

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'linked_quote_id' => $order_taking->linked_supervisor_quote_id,
                'linked_quote_ref' => $linkedRef,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Cross-quote linked children are not on the parent calculator page.
     * Run their quote pricing so kit set price can use child calculated units.
     */
    protected function hydrateLinkedChildrenCalculatedPrices($order_taking): void
    {
        if (!$order_taking || !$order_taking->order_Detail) {
            return;
        }

        $order_taking->loadMissing(['order_Detail.linkedChildDetails']);

        $externalQuoteIds = [];
        foreach ($order_taking->order_Detail as $detail) {
            foreach ($detail->linkedChildDetails as $child) {
                if ((int) $child->us_customer_order_id !== (int) $order_taking->id) {
                    $externalQuoteIds[(int) $child->us_customer_order_id] = true;
                }
            }
        }

        $pricedByDetailId = [];
        foreach ($order_taking->order_Detail as $detail) {
            $pricedByDetailId[(int) $detail->id] = $detail;
        }

        foreach (array_keys($externalQuoteIds) as $quoteId) {
            $childQuote = UsCustomerOrderLastest::with('order_Detail')->find($quoteId);
            if (!$childQuote || $childQuote->order_Detail->isEmpty()) {
                continue;
            }
            try {
                $firstType = (int) $childQuote->order_Detail->first()->type;
                $adminSetting = AdminSetting::select('status')->where('name', 'query_folding_carton_new_view')->first();
                if ($adminSetting && (int) $adminSetting->status === 0 && $firstType === 1) {
                    $this->calculate_rate($childQuote);
                } else {
                    $this->weight_calculate($childQuote);
                }
                $this->shipment_cost2($childQuote);
            } catch (\Throwable $e) {
                \Log::warning('Linked child price hydrate failed for quote ' . $quoteId . ': ' . $e->getMessage());
            }
            foreach ($childQuote->order_Detail as $pricedDetail) {
                $pricedByDetailId[(int) $pricedDetail->id] = $pricedDetail;
            }
        }

        foreach ($order_taking->order_Detail as $detail) {
            foreach ($detail->linkedChildDetails as $child) {
                $priced = $pricedByDetailId[(int) $child->id] ?? null;
                if (!$priced) {
                    continue;
                }
                if (isset($priced->unit_price) && is_array($priced->unit_price)) {
                    $child->unit_price = $priced->unit_price;
                }
                foreach ([1, 2, 3] as $tier) {
                    $ac = 'actual_cost' . $tier;
                    $uc = 'unit_cost' . $tier;
                    if ($priced->{$ac} !== null && $priced->{$ac} !== '') {
                        $child->{$ac} = $priced->{$ac};
                    }
                    if (($child->{$uc} === null || $child->{$uc} === '')
                        && $priced->{$uc} !== null && $priced->{$uc} !== ''
                    ) {
                        $child->{$uc} = $priced->{$uc};
                    }
                }
                // Keep priced child in the map under the relation instance too.
                $pricedByDetailId[(int) $child->id] = $child;
            }
        }

        // Blade/kitSetPrices can merge this so cross-quote children keep live unit_price.
        $order_taking->kit_priced_by_id = $pricedByDetailId;
    }

    public function linkableQuoteGroupsForCustomer($customerId, $currentQuoteId = null): array
    {
        if (!$customerId) {
            return [];
        }

        $currentParentIds = $currentQuoteId
            ? UsCustomerOrderLatestDetails::where('us_customer_order_id', $currentQuoteId)->pluck('id')->all()
            : [];

        $details = UsCustomerOrderLatestDetails::query()
            ->select('id', 'us_customer_order_id', 'job_name', 'image', 'sku_qty1', 'sku_qty2', 'sku_qty3', 'linked_query_detail_id')
            ->whereDoesntHave('linkedChildDetails')
            ->where(function ($query) use ($customerId, $currentQuoteId, $currentParentIds) {
                $query->whereHas('main', function ($mainQuery) use ($customerId) {
                    $mainQuery->where('customer_id', $customerId)
                        ->whereIn('status_order', [0])
                        ->where('updated_at', '>=', date('Y-m-d', strtotime('-30 days')));
                });

                // Sibling projects in the query being edited are also valid children.
                if ($currentQuoteId) {
                    $query->orWhere('us_customer_order_id', $currentQuoteId);
                }

                // Keep currently selected children visible even if their source quote
                // later falls outside the normal status/date eligibility window.
                if ($currentParentIds) {
                    $query->orWhere(function ($currentChildren) use ($currentParentIds, $customerId) {
                        $currentChildren->whereIn('linked_query_detail_id', $currentParentIds)
                            ->whereHas('main', function ($mainQuery) use ($customerId) {
                                $mainQuery->where('customer_id', $customerId);
                            });
                    });
                }
            })
            ->with([
                'main:id,ref_order_id,job_date,customer_id',
                'usOrderdelImg:id,name,img_name',
            ])
            ->orderByDesc('us_customer_order_id')
            ->orderBy('id')
            ->get();

        $projectPositions = [];
        $quoteIds = $details->pluck('us_customer_order_id')->unique()->filter()->values();
        if ($quoteIds->isNotEmpty()) {
            UsCustomerOrderLatestDetails::query()
                ->select('id', 'us_customer_order_id')
                ->whereIn('us_customer_order_id', $quoteIds)
                ->orderBy('id')
                ->get()
                ->groupBy('us_customer_order_id')
                ->each(function ($rows) use (&$projectPositions) {
                    foreach ($rows->values() as $index => $detail) {
                        $projectPositions[(int) $detail->id] = $index + 1;
                    }
                });
        }

        return $details->groupBy('us_customer_order_id')->map(function ($rows) use ($projectPositions) {
            $quote = $rows->first()->main;
            $quoteRef = $quote ? $quote->order_ref : ('Quote ' . $rows->first()->us_customer_order_id);

            return [
                'quote_id' => (int) $rows->first()->us_customer_order_id,
                'quote_ref' => $quoteRef,
                'details' => $rows->values()->map(function ($detail, $key) use ($projectPositions) {
                    $index = $projectPositions[(int) $detail->id] ?? ($key + 1);
                    // Owner is on the row itself — avoid full-table linkedQueryDetailOwnerMap scan.
                    $ownerId = (int) ($detail->linked_query_detail_id ?? 0);
                    $product = trim((string) optional($detail->usOrderdelImg)->img_name);
                    $job = trim((string) $detail->job_name);
                    $label = $job !== '' ? $job : ($product !== '' ? $product : 'Project line #' . $detail->id);
                    if ($product !== '' && $job !== '' && stripos($job, $product) === false) {
                        $label .= ' · ' . $product;
                    }
                    $label = 'P' . $index . ' - ' . $label;

                    return [
                        'id' => (int) $detail->id,
                        'label' => $label,
                        'taken' => $ownerId > 0,
                        'owner_id' => $ownerId,
                        'qty1' => $detail->kitTierQty(1),
                        'qty2' => $detail->kitTierQty(2),
                        'qty3' => $detail->kitTierQty(3),
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    }

    protected function linkedQueryDetailsError($quote, $currentDetail, array $linkedItems, array $claimedIds, int $projectNo): ?string
    {
        if (!$linkedItems) {
            return null;
        }

        if ($currentDetail->linked_query_detail_id) {
            return "Project $projectNo is already a child and cannot be used as a parent.";
        }
        if ($currentDetail->id && in_array((int) $currentDetail->id, $claimedIds, true)) {
            return "Project $projectNo is selected as a child and cannot also be used as a parent.";
        }

        $ids = array_map(function ($item) {
            return (int) $item['id'];
        }, $linkedItems);
        $linkedDetails = UsCustomerOrderLatestDetails::with('main:id,customer_id')
            ->withCount('linkedChildDetails')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        foreach ($linkedItems as $item) {
            $linkedDetailId = (int) $item['id'];
            $count = (int) $item['count'];
            if ($count < 1) {
                return "Enter a count of at least 1 for each linked line on Project $projectNo.";
            }
            if (in_array($linkedDetailId, $claimedIds, true)) {
                return "Each query line can be linked to only one project. Check Project $projectNo.";
            }

            $linkedDetail = $linkedDetails->get($linkedDetailId);
            if (!$linkedDetail || !$linkedDetail->main) {
                return "A selected linked quote line on Project $projectNo was not found.";
            }
            if ((int) $linkedDetail->main->customer_id !== (int) $quote->customer_id) {
                return "Linked quote lines on Project $projectNo must belong to the same customer.";
            }
            if ($currentDetail->id && (int) $currentDetail->id === $linkedDetailId) {
                return "Project $projectNo cannot be linked to itself.";
            }

            if ((int) $linkedDetail->linked_child_details_count > 0) {
                return "A parent query detail cannot be selected as a child on Project $projectNo.";
            }

            $ownerId = (int) $linkedDetail->linked_query_detail_id;
            if ($ownerId && (!$currentDetail->id || $ownerId !== (int) $currentDetail->id)) {
                return "A query line on Project $projectNo is already linked to another project.";
            }
        }

        return null;
    }

    protected function syncLinkedQueryChildren(UsCustomerOrderLatestDetails $parent, array $linkedItems): void
    {
        $lockedParent = UsCustomerOrderLatestDetails::query()
            ->lockForUpdate()
            ->findOrFail($parent->id);

        if ($lockedParent->linked_query_detail_id) {
            if ($linkedItems) {
                throw new \RuntimeException('A child query detail cannot also be a parent.');
            }
            return;
        }

        $selectedIds = array_map(function ($item) {
            return (int) $item['id'];
        }, $linkedItems);

        $children = UsCustomerOrderLatestDetails::query()
            ->where(function ($query) use ($parent, $selectedIds) {
                $query->where('linked_query_detail_id', $parent->id);
                if ($selectedIds) {
                    $query->orWhereIn('id', $selectedIds);
                }
            })
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($linkedItems as $item) {
            $child = $children->get((int) $item['id']);
            if (!$child) {
                throw new \RuntimeException('A selected linked query detail no longer exists.');
            }
            if (
                $child->linked_query_detail_id
                && (int) $child->linked_query_detail_id !== (int) $parent->id
            ) {
                throw new \RuntimeException('A selected query detail already has another parent.');
            }
            if (UsCustomerOrderLatestDetails::where('linked_query_detail_id', $child->id)->exists()) {
                throw new \RuntimeException('A parent query detail cannot also be selected as a child.');
            }
        }

        UsCustomerOrderLatestDetails::query()
            ->where('linked_query_detail_id', $parent->id)
            ->when($selectedIds, function ($query) use ($selectedIds) {
                $query->whereNotIn('id', $selectedIds);
            })
            ->update([
                'linked_query_detail_id' => null,
                'linked_query_detail_count' => null,
            ]);

        foreach ($linkedItems as $item) {
            UsCustomerOrderLatestDetails::where('id', (int) $item['id'])->update([
                'linked_query_detail_id' => (int) $parent->id,
                'linked_query_detail_count' => (int) $item['count'],
                // Child quote project price stays 0; billed via parent Set Price.
                'unit_cost1' => 0,
                'unit_cost2' => 0,
                'unit_cost3' => 0,
                'price1' => 0,
                'price2' => 0,
                'price3' => 0,
            ]);
        }
    }

    protected function forceLinkedChildSuggestedPriceZero(UsCustomerOrderLatestDetails $detail): void
    {
        if (!$detail->linked_query_detail_id) {
            return;
        }

        $detail->unit_cost1 = 0;
        $detail->unit_cost2 = 0;
        $detail->unit_cost3 = 0;
        $detail->price1 = 0;
        $detail->price2 = 0;
        $detail->price3 = 0;
        $detail->final_unit_price1 = 0;
        $detail->final_unit_price2 = 0;
        $detail->final_unit_price3 = 0;
        $detail->final_price1 = 0;
        $detail->final_price2 = 0;
        $detail->final_price3 = 0;
    }

    protected function linkedQtyMismatchWarningMessage(UsCustomerOrderLastest $order_taking): ?string
    {
        $order_taking->load([
            'order_Detail.linkedChildDetails',
            'order_Detail.linkedParentDetail',
        ]);

        $detailsById = $order_taking->order_Detail->keyBy(function ($detail) {
            return (int) $detail->id;
        });

        foreach ($order_taking->order_Detail as $detail) {
            foreach ($detail->linkedChildDetails as $child) {
                $detailsById[(int) $child->id] = $child;
            }
            if ($detail->linkedParentDetail) {
                $detailsById[(int) $detail->linkedParentDetail->id] = $detail->linkedParentDetail;
            }
        }

        $messages = [];
        foreach ($order_taking->order_Detail as $detail) {
            foreach ($detail->getLinkedQtyMismatchAlerts($detailsById) as $alert) {
                $messages[$alert['message']] = $alert['message'];
            }
        }

        if (!$messages) {
            return null;
        }

        return 'Linked quantity alert: ' . implode(' | ', array_values($messages));
    }

    public function getSupervisorLinkableQuotes($customerId, $excludeQuoteId = null)
    {
        if (!$customerId) {
            return collect();
        }

        return UsCustomerOrderLastest::query()
            ->where('customer_id', $customerId)
            ->whereIn('status_order', [2, 3])
            ->when($excludeQuoteId, function ($query) use ($excludeQuoteId) {
                $query->where('id', '!=', $excludeQuoteId);
            })
            ->orderByDesc('id')
            ->get(['id', 'ref_order_id', 'job_date', 'linked_supervisor_quote_id']);
    }

    protected function syncSupervisorQuoteLink(UsCustomerOrderLastest $quote, $linkedQuoteId): void
    {
        $linkedQuoteId = $linkedQuoteId ? (int) $linkedQuoteId : null;
        $oldLinkedId = $quote->linked_supervisor_quote_id ? (int) $quote->linked_supervisor_quote_id : null;

        if ($oldLinkedId && $oldLinkedId !== $linkedQuoteId) {
            UsCustomerOrderLastest::query()
                ->where('id', $oldLinkedId)
                ->where('linked_supervisor_quote_id', $quote->id)
                ->update(['linked_supervisor_quote_id' => null]);
        }

        if (!$linkedQuoteId) {
            $quote->linked_supervisor_quote_id = null;
            return;
        }

        if ($linkedQuoteId === (int) $quote->id) {
            throw new \InvalidArgumentException('A quote cannot be linked to itself.');
        }

        if (!in_array((int) $quote->status_order, [2, 3], true)) {
            throw new \InvalidArgumentException('Quotes must be in status 2 or 3 to link.');
        }

        $linkedQuote = UsCustomerOrderLastest::find($linkedQuoteId);
        if (!$linkedQuote) {
            throw new \InvalidArgumentException('Linked quote not found.');
        }

        if ((int) $linkedQuote->customer_id !== (int) $quote->customer_id) {
            throw new \InvalidArgumentException('Linked quotes must belong to the same customer.');
        }

        if (!in_array((int) $linkedQuote->status_order, [2, 3], true)) {
            throw new \InvalidArgumentException('Quotes must be in status 2 or 3 to link.');
        }

        if ($linkedQuote->linked_supervisor_quote_id && (int) $linkedQuote->linked_supervisor_quote_id !== (int) $quote->id) {
            UsCustomerOrderLastest::query()
                ->where('id', $linkedQuote->linked_supervisor_quote_id)
                ->update(['linked_supervisor_quote_id' => null]);
        }

        $quote->linked_supervisor_quote_id = $linkedQuoteId;
        $linkedQuote->linked_supervisor_quote_id = $quote->id;
        $linkedQuote->save();
    }

    public function calculate_price_update_manage(Request $request, $id)
    {

        return redirect('admin/us-customer-order-latests')->with($this->combineForCalculatePriceUpdate($request, $id, 3));
    }

    public function dielineProceed(Request $request, $id)
    {
        $result = $this->dielineProceedFunctionality($request, $id);
        if ($result["alert-type"] == "error") {
            return redirect('admin/us-customer-order-latests')->with($result);
        }
        return redirect('admin/us-customer-order-latests')->with(['message' => $result["message"], 'alert-type' => 'success']);
    }

    /**
     * Proceed to dieline failed: keep query on Created tab (do not move to Processing).
     */
    private function dielineProceedStayOnCreated(UsCustomerOrderLastest $order_taking, string $message): array
    {
        if (in_array((int) $order_taking->status_order, [0, -3], true)) {
            $order_taking->status_order = 0;
            $order_taking->processing = 0;
            $order_taking->save();
        }

        return ['alert-type' => 'error', 'message' => $message];
    }

    public function dielineProceedFunctionality($request, $id)
    {
        $user = Auth::user();
        $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf", "pendingRequest")->find($id);
        if (dieLineAccessForQuery()) {
            $dieLineStatus = $this->checkDieLineStatus($order_taking);
            if ($dieLineStatus["alert-type"] == "error") {
                return $dieLineStatus;
            }
        }
        if ($order_taking->p_id != null) {
            $firstDetail = $order_taking->order_Detail->first();
            if ($firstDetail->pasting == 'null' && $firstDetail->type == 1) {
                $firstDetailId = $firstDetail->id;
                $audit = Audit::where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
                    ->where("auditable_id", $firstDetailId)
                    ->where("event", 'updated')->orderBy("id", "desc")->first();
                if (!$audit) {
                    return ['alert-type' => 'warning', 'message' => 'Plz Update Query At leatr one time'];
                }
            }
        }

        $pendingRequest = $order_taking->pendingRequest;
        if ($pendingRequest) {
            PendingApproval::where('module_id', $order_taking->id)
                ->where("module", "query")
                ->where("status", 0)
                ->where(function ($q) {
                    $q->where('is_reprint_approval', 0)->orWhereNull('is_reprint_approval');
                })
                ->update(["status" => 1, 'action_by' => $user->id]);
        }
        $firstType = $order_taking->order_Detail->first()->type;
        $qcrAutoFolding = (int) $request->input('qcr_auto_folding', 0) === 1 && (int) $firstType === 1;
        if (@$request->dieline_proceed == 1) {


            if ((dieLineAccessForQuery() || $qcrAutoFolding) && $firstType == 1) {
                if ($qcrAutoFolding && !dieLineAccessForQuery()) {
                    $dieLineStatus = $this->checkDieLineStatus($order_taking);
                    if ($dieLineStatus["alert-type"] == "error") {
                        return $dieLineStatus;
                    }
                }
                if ($order_taking->status_for_die == 2) {
                    $is_machine_change = false;
                    $order_taking_details = $order_taking->order_Detail;
                    //                    dd($order_taking_details);
                    foreach ($order_taking_details as $singledetail) {
                        $newmachineused = assignMachineSingleDetail($singledetail);
                        $oldmachineused = json_decode($singledetail->machineused, true); // array banana zaroori

                        // Null handling (in case DB me empty ya null ho)
                        $oldmachineused = $oldmachineused ?? [];

                        sort($newmachineused);
                        sort($oldmachineused);

                        if ($newmachineused != $oldmachineused) {
                            $is_machine_change = true;
                            break;
                        }
                    }

                    if ($is_machine_change) {
                        $order_taking->status_for_die = 1;
                    }
                }

                if ($order_taking->status_for_die == 2) {

                    $order_taking->status_order = 2;
                } else {
                    $processAuto = $order_taking->order_Detail->pluck("process_auto")->unique()->values()->toArray();
                    if (count($processAuto) > 1) {
                        return ["alert-type" => "error", "message" => "Some Projects are auto and some are manual\n Please proceed with same."];
                    }
                    if ($processAuto[0] == 1) {
                        foreach ($order_taking->order_Detail as $__detail) {
                            if ($__detail->dimension != $__detail->dim_after_process) {
                                $pdf = $__detail->pdf;
                                $response = getDxfFile($__detail->pdf);
                                if ($response["status"] == "success") {
                                    $firebaseDxfUrl = $response["url"];
                                } else {
                                    return ['alert-type' => 'error', 'message' => $response["message"]];
                                }
                                $pdf->dxf_file1 = $firebaseDxfUrl;
                                $pdf->save();

                                $__detail->dfx_firebase_file = $firebaseDxfUrl;
                                $response = Http::withOptions(['stream' => true])->get($firebaseDxfUrl);
                                //                            dd($response);
                                if ($response->status() !== 200) {
                                    return ['alert-type' => 'error', 'message' => 'Failed to download file'];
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
                                if ($response->successful()) {
                                    $__detail->dxf_file_path = $response->body();
                                }
                                $__detail->dim_after_process = $__detail->dimension;
                                $__detail->area_required = 1;
                                $__detail->save();
                            }
                            sleep(1.5);
                        }
                    }

                    // Folding carton: jinki die_length/die_width empty hon, DXF API se dimensions lo
                    foreach ($order_taking->order_Detail as $detail) {
                        if ($detail->type != 1) {
                            continue;
                        }
                        if (!empty($detail->die_length) && !empty($detail->die_width)) {
                            continue;
                        }
                        $firebaseUrl = $detail->dfx_firebase_file;
                        if (!$firebaseUrl) {
                            return $this->dielineProceedStayOnCreated($order_taking, "Project {$detail->order_no}, DXF file not found for size check");
                        }
                        $encodedURL = urlencode($firebaseUrl);
                        $dxfDimResponse = Http::get("https://dxf-api2.vercel.app/api/dxf-dimensions?dxfFileUrl=$encodedURL");
                        $dxfDimResponse = $dxfDimResponse->json();
                        if (!(is_array($dxfDimResponse) && array_key_exists("width", $dxfDimResponse) && array_key_exists("length", $dxfDimResponse))) {
                            return $this->dielineProceedStayOnCreated($order_taking, "Project {$detail->order_no}, DXF Area Not Found");
                        }
                        $detail->die_length = $dxfDimResponse["length"];
                        $detail->die_width = $dxfDimResponse["width"];
                        $detail->save();
                    }

                    $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf", "pendingRequest")->find($id);
                    $noMachinePlanProjects = [];
                    foreach ($order_taking->order_Detail as $detail) {
                        if ($detail->type != 1) {
                            continue;
                        }
                        $machinesForPlan = assignMachineSingleDetail($detail);
                        if (empty($machinesForPlan)) {
                            $sizeHint = ($detail->die_length && $detail->die_width)
                                ? " (DXF {$detail->die_length} x {$detail->die_width})"
                                : '';
                            $noMachinePlanProjects[] = $detail->order_no . $sizeHint . ' - Reason: ' . explainNoMachinePlan($detail);
                        }
                    }
                    if (!empty($noMachinePlanProjects)) {
                        $projectList = implode(' || ', $noMachinePlanProjects);
                        return $this->dielineProceedStayOnCreated(
                            $order_taking,
                            "No machine plan for: {$projectList}. Query will remain in Created."
                        );
                    }

                    $response = $this->checkForDXFFiles($id);
                    if ($response['status'] == 'error') {
                        return ['alert-type' => 'error', 'message' => $response['message']];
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
                    $this->mylorBagPricing->mylarMachineSelected($detail);
                    $order_taking->save();
                    $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf")->find($id);
                    mylorplancreate($order_taking);
                }
                $check_type = self::checkProductType($order_taking);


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
        return ['alert-type' => 'success', 'message' => 'Dieline Proceed Successfully'];
    }

    public function checkForDXFFiles($id)
    {
        $details = UsCustomerOrderLatestDetails::where("type", 1)->where("us_customer_order_id", $id)->get();
        foreach ($details as $detail) {
            $columnNames = ["dxf_file_path", "dxf_file_path_2", "dxf_file_path_3"];
            foreach ($columnNames as $key => $columnName) {
                if (!$detail->$columnName) {
                    continue;
                }
                $keyNo = $key + 1;
                $project_id = $key == 0 ? $detail->order_no : $detail->order_no . "_" . $keyNo;
                $fastIp = getFastIp(true);
                $dxfCheckUrl = str_replace("C:/xampp/htdocs", $fastIp, $detail->$columnName);
                $dxfCheckUrl = preg_replace('/\/[^\/]+$/', '', $dxfCheckUrl);
                try {
                    $response = Http::withOptions(['stream' => true])->get($dxfCheckUrl);
                    if ($response->status() === 200) {
                        continue;
                    }
                    $firebaseFileURl = $key == 0 ? "dfx_firebase_file" : "dfx_firebase_file_" . $key + 1;

                    $response = Http::withOptions(['stream' => true])->get($detail->$firebaseFileURl);
                    if ($response->status() !== 200) {
                        return ['message' => "Failed to download file from Firebase\n $firebaseFileURl ", 'status' => 'error'];
                    }
                    $filePath = 'public/tem-dxf/downloaded_file.dxf';
                    Storage::put($filePath, $response->body());
                    $filePath = "https://erp.print247.us/storage/tem-dxf/downloaded_file.dxf";
                    $dynamicurl = check_ip();
                    $url = $dynamicurl . "/uploader/uploadbyfirebase.php";
                    $options = [
                        'project_id' => $project_id,
                        'url' => $filePath
                    ];
                    $response = Http::timeout(10)->get($url, $options);
                    if ($response->successful()) {
                        $detail->$columnName = $response->body();
                    }
                } catch (\Exception $e) {
                    dd($e);
                    $message = $e->getMessage();
                    return ['message' => $message, 'status' => 'error'];
                }
                $detail->save();
            }
        }
        return ['message' => 'DXF file checked successfully', 'status' => 'success'];
    }

    public function checkMold($details)
    {
        $moldcheck = 1;

        foreach ($details as $detail) {
            if ($detail->image == 166) {
            } else {
                $moldcheck = 0;
                break;
            }
        }

        return $moldcheck;
    }

    public function reverseInvoice($request, $id)
    {
        if (checkUserRoles("it_department")) {
            $activeInvoice = Invoice::where("po_num", $id)->where("status", 2)->first();
            if ($activeInvoice) {
                $invoicecontroller = new InvoiceController();
                $invoicecontroller->destroyInvoice($request, $activeInvoice->id);
            }
            $estimate = UsEstimateInvoice::where("po_num", $id)->where("status", 2)->first();
            if ($estimate) {
                $estimate->status = 1;
                $estimate->save();
            }
        }
    }

    public function combineForCalculatePriceUpdate($request, $id, $status)
    {
        DB::beginTransaction();
        try {
            $user = Auth::user();
            if ($request->reverse_and_update == 1) {
                if (!checkUserRoles('it_department')) {
                    DB::rollBack();

                    return ['message' => 'You are not allowed to update this quote.', 'alert-type' => 'error'];
                }
                if ($request->reverse_invoices == 1) {
                    $this->reverseInvoice($request, $id);
                }
            }
            $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf", "pendingRequest")->find($id);
            $oldStatus = $order_taking->status_order;

            $attachmentService = app(ProjectAttachmentService::class);
            $viewedAttachmentIds = $request->input('pricing_viewed_attachment_ids', []);
            if (is_string($viewedAttachmentIds)) {
                $decoded = json_decode($viewedAttachmentIds, true);
                $viewedAttachmentIds = is_array($decoded) ? $decoded : [];
            }
            if (!is_array($viewedAttachmentIds)) {
                $viewedAttachmentIds = [];
            }
            $attachmentError = $attachmentService->validatePricingAttachmentViews((int) $id, $viewedAttachmentIds);
            if ($attachmentError) {
                DB::rollBack();

                return ['message' => $attachmentError, 'alert-type' => 'error'];
            }

            $pendingRequest = $order_taking->pendingRequest;
            if ($pendingRequest) {
                PendingApproval::where('module_id', $order_taking->id)->where("module", "query")->where("status", 0)->update(["status" => 1, 'action_by' => $user->id]);
            }
            $discussWithCeo = $request->discuss_with_ceo == "on" ? 1 : 0;
            $hadQuoteChangeRequestTag = is_array(json_decode($order_taking->tag_names, true))
                && in_array(getQuoteChangeRequestTagName(), json_decode($order_taking->tag_names, true), true);

            if ($request->tag) {
                $tags = json_decode($request->tag);
                $tagNames = [];
                if (is_array($tags)) {
                    foreach ($tags as $tag) {
                        $quoteTag = QuoteTag::where('id', $tag->id)->first();
                        if (!$quoteTag) {
                            $quoteTag = new QuoteTag();
                            $quoteTag->color = randomColorForTag();
                        }
                        $name = trim($tag->name);
                        if ($name == '' || $name == '[]') {
                            continue;
                        }
                        $quoteTag->name = $name;
                        $quoteTag->save();
                        $tagNames[] = $name;
                    }
                }
                $tagNames = array_diff($tagNames, [getThirdPartyTagName()]);
                //filter $tagNames to remove empty values
                $tagNames = array_filter($tagNames, function ($value) {
                    return !is_null($value) && $value !== '';
                });

                $tagNames = array_values(array_unique($tagNames));
                if ($hadQuoteChangeRequestTag && (int) $order_taking->status_order === 2) {
                    $tagNames[] = getQuoteChangeRequestTagName();
                    $tagNames = array_values(array_unique($tagNames));
                }
                $order_taking->tag_names = $tagNames ? json_encode($tagNames) : null;
                // ddWithUserId(43,$order_taking);
            }

            $isManager = checkUserRoles("supervisor");
            // ddWithUserId(43,"save status 1",$request->savestatus == 1,@$request->savestatus == 0 );

            if (@$request->savestatus == 1) {

                $order_taking->status_order = 3;
                removeTagFromQuote($order_taking, getQuoteChangeRequestTagName());
                if ($order_taking->customer->referral_id) {
                    $order_taking->referral_charge = 1;
                }
                $order_taking->credit_charge = $order_taking->customer->credit_charge;
                $order_taking->save();
                foreach ($request->editid as $key => $detailid) {
                    $projectNo = $key + 1;
                    $order_taking_details = UsCustomerOrderLatestDetails::find($detailid);
                    if ($isManager && !$order_taking_details->linked_query_detail_id) {
                        $calculated = $request->actual_cost1[$key];
                        //                        $calculated = $request->actual_cost1[$key];
                        $minimum = $calculated - ($calculated * 0.2);
                        if ($request->unit_cost1[$key] < $minimum) {
                            return ['message' => "Price Cannot be less then 20 % in Project $projectNo, Tier 1", 'alert-type' => 'error'];
                        }
                        $calculated = $request->actual_cost2[$key];
                        $minimum = $calculated - ($calculated * 0.2);
                        if ($request->unit_cost2[$key] < $minimum) {
                            return ['message' => "Price Cannot be less then 20 % in Project $projectNo, Tier 2", 'alert-type' => 'error'];
                        }
                        $calculated = $request->actual_cost3[$key];
                        $minimum = $calculated - ($calculated * 0.2);
                        if ($request->unit_cost3[$key] < $minimum) {
                            return ['message' => "Price Cannot be less then 20 % in Project $projectNo, Tier 3", 'alert-type' => 'error'];
                        }
                    }

                    $order_taking_details->unit_cost1 = $request->unit_cost1[$key];
                    $order_taking_details->unit_cost2 = $request->unit_cost2[$key];
                    $order_taking_details->unit_cost3 = $request->unit_cost3[$key];
                    $order_taking_details->actual_cost1 = $request->actual_cost1[$key];
                    $order_taking_details->actual_cost2 = $request->actual_cost2[$key];
                    $order_taking_details->actual_cost3 = $request->actual_cost3[$key];
                    $order_taking_details->price1 = $request->price1[$key];
                    $order_taking_details->price2 = $request->price2[$key];
                    $order_taking_details->price3 = $request->price3[$key];
                    $order_taking_details->time = $request->turnaroundtime[$key];
                    $this->applySecondaryFacilitiesFromRequest($order_taking_details, $request);
                    $this->forceLinkedChildSuggestedPriceZero($order_taking_details);
                    $order_taking_details->save();
                }
            } elseif (@$request->savestatus == 0) {
                $bestPlanChanged = 0;
                if ($request->bestPlan) {
                    $bestPlans = json_decode($request->bestPlan, true)["bestPlans"];
                    $requestPlan = $request->plan;
                    $tier1 = $tier2 = $tier3 = [];
                    foreach ($order_taking->order_Detail as $key => $detail) {
                        $singleDetailPlan = $requestPlan[$key];
                        $tier1[$detail->order_no] = $singleDetailPlan[0];
                        $tier2[$detail->order_no] = $singleDetailPlan[1];
                        $tier3[$detail->order_no] = $singleDetailPlan[2];
                    }
                    $modifiedRequestPlans = [1 => $tier1, 2 => $tier2, 3 => $tier3];
                    foreach ($modifiedRequestPlans as $tier => $plan) {
                        $plan = array_unique($plan);
                        if (count($plan) == 1) {
                            $firstPlan = reset($plan);
                            if (strpos($firstPlan, "gang") !== false) {
                                $modifiedRequestPlans[$tier] = $firstPlan;
                            }
                        }
                    }
                    if (areArraysIdentical($modifiedRequestPlans, $bestPlans)) {
                        $bestPlanChanged = 1;
                    }
                }


                $MylarNewProcess = $request->mylar_new_process == 1;

                if ($request->reverse_and_update != 1) {
                    if ($order_taking->status_order && $order_taking->status_order > 3 && !checkUserRoles('developer')) {
                        return ['message' => "Quote Already Created", 'alert-type' => 'error'];
                    }
                    if (@$request->thisstatus == 3) {
                        $order_taking->status_order = 3;
                    } else {
                        $order_taking->status_order = $status;
                    }
                } else {
                    if ($request->reverse_invoices == 1) {
                        $order_taking->status_order = 4;
                    }
                }

                $order_taking->manager_comments = @$request->manager_comment;

                $order_taking->split = $request->split;
                $order_taking->plan = $request->plan;
                $order_taking->quote_by = $user->id;
                $order_taking->quote_date = now();
                $order_taking->version = $order_taking->version + 1;
                $order_taking->discuss_with_ceo = $discussWithCeo;
                $order_taking->save();

                $admin_setting = AdminSetting::where('name', 'query_folding_carton_new_view')->first();
                $isNew = $admin_setting->status == 0 && $order_taking->order_Detail[0]->type == 1;
                //            dd($isNew);
                if ($status == 4) {
                    QuoteReport::create(["query_id" => $id]);
                }
                $country = null;
                $countries = $request->country;

                foreach ($request->editid as $key => $detailid) {

                    $projectNo = $key + 1;
                    $order_taking_details = UsCustomerOrderLatestDetails::find($detailid);

                    $qty1 = array_sum(json_decode($order_taking_details->sku_qty1));
                    $qty2 = array_sum(json_decode($order_taking_details->sku_qty2));
                    $qty3 = array_sum(json_decode($order_taking_details->sku_qty3));

                    if ($isNew || $MylarNewProcess) {

                        if ($isManager && !$order_taking_details->linked_query_detail_id) {
                            for ($i = 0; $i < 3; $i++) {
                                $tier_a = $i + 1;
                                $calculated = $request->calculate_price[$key][$i];
                                $minimum = $calculated - ($calculated * 0.2);
                                if (@$request->suggested_price[$key][$i] < $minimum) {
                                    return ['message' => "Price Cannot be less then 20 % in Project $projectNo, Tier $tier_a", 'alert-type' => 'error'];
                                }
                            }
                        }
                        // ddWithUserId(43,$request->all());

                        $order_taking_details->unit_cost1 = @$request->suggested_price[$key][0];
                        $order_taking_details->unit_cost2 = $request->suggested_price[$key][1];
                        $order_taking_details->unit_cost3 = $request->suggested_price[$key][2];
                        $order_taking_details->actual_cost1 = $request->calculate_price[$key][0];
                        $order_taking_details->actual_cost2 = $request->calculate_price[$key][1];
                        $order_taking_details->actual_cost3 = $request->calculate_price[$key][2];
                        $order_taking_details->price1 = $order_taking_details->unit_cost1 * $qty1;
                        $order_taking_details->price2 = $order_taking_details->unit_cost2 * $qty2;
                        $order_taking_details->price3 = $order_taking_details->unit_cost3 * $qty3;
                        $order_taking_details->old_suggested = json_encode($request->old_suggested[$key]);
                        $order_taking_details->old_final_cost = json_encode($request->old_final_cost[$key]);
                        $order_taking_details->old_total = json_encode($request->old_total[$key]);
                        $order_taking_details->time = $request->turnaroundtime[$key];

                        if (@$request->referral_unitprice[$key]) {

                            //                                dd('ok',$request->all());
                            $order_taking_details->final_unit_price1 = @$request->suggested_price[$key][0] + $request->referral_unitprice[$key][0];
                            $order_taking_details->final_unit_price2 = @$request->suggested_price[$key][1] + $request->referral_unitprice[$key][1];
                            $order_taking_details->final_unit_price3 = @$request->suggested_price[$key][2] + $request->referral_unitprice[$key][2];
                            $order_taking_details->final_price1 = ($order_taking_details->unit_cost1 * $qty1) + $request->referral_totalprice[$key][0];
                            $order_taking_details->final_price2 = ($order_taking_details->unit_cost2 * $qty2) + $request->referral_totalprice[$key][1];
                            $order_taking_details->final_price3 = ($order_taking_details->unit_cost3 * $qty3) + $request->referral_totalprice[$key][2];
                            $order_taking_details->referral_percentage = @$request->referral_percentage[$key];
                            $order_taking_details->referral_unitprice = json_encode($request->referral_unitprice[$key]);
                            $order_taking_details->referral_totalprice = json_encode($request->referral_totalprice[$key]);
                            //dd($order_taking_details);
                        } else {

                            //                                dd('1ok');
                            $order_taking_details->final_unit_price1 = $request->suggested_price[$key][0];
                            $order_taking_details->final_unit_price2 = $request->suggested_price[$key][1];
                            $order_taking_details->final_unit_price3 = $request->suggested_price[$key][2];
                            $order_taking_details->final_price1 = $order_taking_details->unit_cost1 * $qty1;
                            $order_taking_details->final_price2 = $order_taking_details->unit_cost2 * $qty2;
                            $order_taking_details->final_price3 = $order_taking_details->unit_cost3 * $qty3;
                        }


                        if (@$request->credit_unit_price[$key] && $order_taking->customer->credit_charge) {

                            //                                dd('ok',$request->all());
                            $order_taking_details->final_unit_price1 = @$request->final_unit_price_with_credit[$key][0];
                            $order_taking_details->final_unit_price2 = @$request->final_unit_price_with_credit[$key][1];
                            $order_taking_details->final_unit_price3 = @$request->final_unit_price_with_credit[$key][2];
                            $order_taking_details->final_price1 = $order_taking_details->final_unit_price1 * $qty1;
                            $order_taking_details->final_price2 = $order_taking_details->final_unit_price2 * $qty2;
                            $order_taking_details->final_price3 = $order_taking_details->final_unit_price3 * $qty3;
                            $order_taking_details->credit_unitprice = json_encode(@$request->credit_unit_price[$key]);
                            $order_taking_details->credit_totalprice = json_encode(@$request->credit_charge_total[$key]);
                            //dd($order_taking_details);
                        }
                    } else {
                        if ($isManager && !$order_taking_details->linked_query_detail_id) {
                            $calculated = $request->actual_cost1[$key];
                            $minimum = $calculated - ($calculated * 0.2);
                            if ($request->unit_cost1[$key] < $minimum) {
                                return ['message' => "Price Cannot be less then 20 % in Project $projectNo, Tier 1", 'alert-type' => 'error'];
                            }
                            $calculated = $request->actual_cost2[$key];
                            $minimum = $calculated - ($calculated * 0.2);
                            if ($request->unit_cost2[$key] < $minimum) {
                                return ['message' => "Price Cannot be less then 20 % in Project $projectNo, Tier 2", 'alert-type' => 'error'];
                            }
                            $calculated = $request->actual_cost3[$key];
                            $minimum = $calculated - ($calculated * 0.2);
                            if ($request->unit_cost3[$key] < $minimum) {
                                return ['message' => "Price Cannot be less then 20 % in Project $projectNo, Tier 3", 'alert-type' => 'error'];
                            }
                        }
                        if ($request->isMobile == 1) {
                            $order_taking_details->unit_cost1 = @$request->suggested_price[$key][0];
                            $order_taking_details->unit_cost2 = $request->suggested_price[$key][1];
                            $order_taking_details->unit_cost3 = $request->suggested_price[$key][2];
                            $order_taking_details->actual_cost1 = $request->calculate_price[$key][0];
                            $order_taking_details->actual_cost2 = $request->calculate_price[$key][1];
                            $order_taking_details->actual_cost3 = $request->calculate_price[$key][2];
                            $order_taking_details->price1 = $order_taking_details->unit_cost1 * $qty1;
                            $order_taking_details->price2 = $order_taking_details->unit_cost2 * $qty2;
                            $order_taking_details->price3 = $order_taking_details->unit_cost3 * $qty3;
                            $order_taking_details->time = $request->turnaroundtime[$key];

                            if (@$request->referral_unitprice[$key]) {
                                $order_taking_details->final_unit_price1 = @$request->suggested_price[$key][0] + $request->referral_unitprice[$key][0];
                                $order_taking_details->final_unit_price2 = @$request->suggested_price[$key][1] + $request->referral_unitprice[$key][1];
                                $order_taking_details->final_unit_price3 = @$request->suggested_price[$key][2] + $request->referral_unitprice[$key][2];
                                $order_taking_details->final_price1 = ($order_taking_details->unit_cost1 * $qty1) + $request->referral_totalprice[$key][0];
                                $order_taking_details->final_price2 = ($order_taking_details->unit_cost2 * $qty2) + $request->referral_totalprice[$key][1];
                                $order_taking_details->final_price3 = ($order_taking_details->unit_cost3 * $qty3) + $request->referral_totalprice[$key][2];
                                $order_taking_details->referral_percentage = @$request->referral_percentage[$key];
                                $order_taking_details->referral_unitprice = json_encode($request->referral_unitprice[$key]);
                                $order_taking_details->referral_totalprice = json_encode($request->referral_totalprice[$key]);
                            } else {
                                $order_taking_details->final_unit_price1 = $request->suggested_price[$key][0];
                                $order_taking_details->final_unit_price2 = $request->suggested_price[$key][1];
                                $order_taking_details->final_unit_price3 = $request->suggested_price[$key][2];
                                $order_taking_details->final_price1 = $order_taking_details->unit_cost1 * $qty1;
                                $order_taking_details->final_price2 = $order_taking_details->unit_cost2 * $qty2;
                                $order_taking_details->final_price3 = $order_taking_details->unit_cost3 * $qty3;
                            }

                            if (@$request->credit_unit_price[$key] && $order_taking->customer->credit_charge) {
                                $order_taking_details->final_unit_price1 = @$request->final_unit_price_with_credit[$key][0];
                                $order_taking_details->final_unit_price2 = @$request->final_unit_price_with_credit[$key][1];
                                $order_taking_details->final_unit_price3 = @$request->final_unit_price_with_credit[$key][2];
                                $order_taking_details->final_price1 = $order_taking_details->final_unit_price1 * $qty1;
                                $order_taking_details->final_price2 = $order_taking_details->final_unit_price2 * $qty2;
                                $order_taking_details->final_price3 = $order_taking_details->final_unit_price3 * $qty3;
                                $order_taking_details->credit_unitprice = json_encode(@$request->credit_unit_price[$key]);
                                $order_taking_details->credit_totalprice = json_encode(@$request->credit_charge_total[$key]);
                            }
                        } else {
                            $order_taking_details->unit_cost1 = @$request->unit_cost1[$key];
                            $order_taking_details->unit_cost2 = $request->unit_cost2[$key];
                            $order_taking_details->unit_cost3 = $request->unit_cost3[$key];
                            $order_taking_details->actual_cost1 = $request->actual_cost1[$key];
                            $order_taking_details->actual_cost2 = $request->actual_cost2[$key];
                            $order_taking_details->actual_cost3 = $request->actual_cost3[$key];
                            $order_taking_details->price1 = $order_taking_details->unit_cost1 * $qty1;
                            $order_taking_details->price2 = $order_taking_details->unit_cost2 * $qty2;
                            $order_taking_details->price3 = $order_taking_details->unit_cost3 * $qty3;
                            $finalUnitPrice = [1 => $order_taking_details->unit_cost1, 2 => $order_taking_details->unit_cost2, 3 => $order_taking_details->unit_cost3];
                            $qty = [1 => $qty1, 2 => $qty2, 3 => $qty3];
                            $order_taking_details->time = $request->turnaroundtime[$key];


                            if (@$order_taking->customer->referral_id) {
                                $referral_unitprice = [];
                                $referral_totalprice = [];
                                $referralPercentage = $order_taking->customer->referral_commission;
                                $referralPercentage = @$request->referral_percentage[$key];
                                if (!is_numeric($referralPercentage)) {
                                    //error message
                                    return ['message' => "Referral Percentage is not a number in Project $projectNo", 'alert-type' => 'error'];
                                }
                                $order_taking_details->referral_percentage = @$request["referral_percentage"][$key];
                                if ($order_taking_details->referral_percentage == 0) {
                                    $order_taking_details->referral_unitprice = json_encode([0, 0, 0]);
                                    $order_taking_details->referral_totalprice = json_encode([0, 0, 0]);
                                    // ddWithUserId(43, "222222",$order_taking_details);
                                } else {
                                    // ddWithUserId(43, "huhuhuhuh",$order_taking_details);
                                    for ($i = 1; $i <= 3; $i++) {
                                        $_qty = $qty[$i];
                                        $unit_price = $finalUnitPrice[$i];
                                        $referralUnitPrice = round($unit_price * ($referralPercentage / 100), 3);
                                        $referralTotalPrice = round($referralUnitPrice * $_qty);

                                        $referral_unitprice[] = $referralUnitPrice;
                                        $referral_totalprice[] = $referralTotalPrice;

                                        $finalUnitPrice[$i] = $referralUnitPrice + $unit_price;
                                    }
                                    $order_taking_details->referral_percentage = @$request["referral_percentage"][$key];
                                    $order_taking_details->referral_unitprice = json_encode($request->referral_unitprice[$key]);
                                    $order_taking_details->referral_totalprice = json_encode($request->referral_totalprice[$key]);
                                }
                            } else {
                                $order_taking_details->referral_unitprice = null;
                                $order_taking_details->referral_totalprice = null;
                            }

                            if (@$order_taking->customer->credit_charge) {
                                $credit_unitprice = [];
                                $credit_totalprice = [];
                                $creditChargePercentage = creditChargesInPercent();
                                for ($i = 1; $i <= 3; $i++) {
                                    $_qty = $qty[$i];
                                    $unit_price = $finalUnitPrice[$i];
                                    $creditUnitPrice = round($unit_price * ($creditChargePercentage / 100), 3);
                                    $creditTotalPrice = round($creditUnitPrice * $_qty);

                                    $credit_unitprice[] = $creditUnitPrice;
                                    $credit_totalprice[] = $creditTotalPrice;

                                    $finalUnitPrice[$i] = $creditUnitPrice + $unit_price;
                                }
                                $order_taking_details->credit_unitprice = json_encode($credit_unitprice);
                                $order_taking_details->credit_totalprice = json_encode($credit_totalprice);
                            } else {
                                $order_taking_details->credit_unitprice = null;
                                $order_taking_details->credit_totalprice = null;
                            }


                            for ($i = 1; $i <= 3; $i++) {
                                $_qty = $qty[$i];
                                $unitPriceColumn = "final_unit_price" . $i;
                                $priceColumn = "final_price" . $i;

                                $order_taking_details->$unitPriceColumn = $finalUnitPrice[$i];
                                $order_taking_details->$priceColumn = round($finalUnitPrice[$i] * $_qty);
                            }
                        }
                    }
                    $order_taking_details->product_cost = $request->product_cost_new ? json_encode(@$request->product_cost_new[$key]) : json_encode(@$request->product_cost[$key]);
                    $order_taking_details->shipment_cost_unit = json_encode(@$request->shipment_cost_unit[$key]);
                    $order_taking_details->shipment_cost_per_kg = json_encode(@$request->shipment_cost_per_kg[$key]);
                    $order_taking_details->total_shipment_cost = json_encode(@$request->total_shipment_cost[$key]);
                    $order_taking_details->product_cost_per_kg = json_encode(@$request->product_cost_per_kg[$key]);
                    $order_taking_details->total_product_cost = json_encode(@$request->total_product_cost[$key]);
                    $order_taking_details->total_unit_price = json_encode(@$request->total_unit_price[$key]);
                    $order_taking_details->premium_percentage = json_encode(@$request->premium_percentage[$key]);
                    $order_taking_details->premium_amount = json_encode(@$request->premium_amount[$key]);

                    $order_taking_details->final_cost = json_encode(@$request->final_cost[$key]);
                    $order_taking_details->wps = json_encode(@$request->wps[$key]);
                    //                    if(@$request->weight[$key] && $request->weight[$key]!=null){
                    $order_taking_details->single_unit_weight = json_encode(@$request->weight[$key]);
                    $order_taking_details->startup_charges = json_encode(@$request->startup_charges_overall[$key]);

                    //                    }
                    $order_taking_details->log_detail = @$request->log_detail[$key];
                    //                $namecountryid = "country_source_id" . $detailid;
                    //                $order_taking_details->country_source_id = $request->$namecountryid[0];
                    $order_taking_details->extra_prices = json_encode(@$request->extra_price[$key] ?? []);
                    $order_taking_details->pr_total = json_encode(@$request->pr_total[$key] ?? []);
                    $order_taking_details->plans = json_encode(@$request->plan[$key] ?? []);
                    $order_taking_details->previous_finishes = json_encode($order_taking_details->all_finishing->pluck("finishing_id")->toArray());
                    if ($order_taking_details->type == 4) {
                        $order_taking_details->previous_length_width_height = json_encode([$order_taking_details->lenght, $order_taking_details->width, $order_taking_details->height]);
                    }
                    $order_taking_details->old_micron = $order_taking_details->thickness_micro;
                    $order_taking_details->old_area = $order_taking_details->area;
                    if (@$request->print_machine) {
                        $order_taking_details->print_machine = json_encode($request->print_machine[$key]);
                    }
                    if ($order_taking_details->type == 2) {
                        if (@$countries[$order_taking_details->id]) {
                            if (is_array($countries) && !array_key_exists($order_taking_details->id, $countries)) {
                                return ['message' => 'Production Country is Required for Mylar Bag', 'alert-type' => 'error'];
                            }
                            $countryFound = DB::table('country_sources')->where("id", $countries[$order_taking_details->id])->first();
                            if (!$countryFound) {
                                return ['message' => 'Selected Production Country Not Found', 'alert-type' => 'error'];
                            }
                            $order_taking_details->production_country = $countries[$order_taking_details->id];
                        }
                    }
                    if ($order_taking_details->type == 10) {
                        if (@$countries[$order_taking_details->id]) {
                            if (is_array($countries) && !array_key_exists($order_taking_details->id, $countries)) {
                                return ['message' => 'Production Country is Required for Other Product', 'alert-type' => 'error'];
                            }
                            $countryFound = DB::table('country_sources')->where("id", $countries[$order_taking_details->id])->first();
                            if (!$countryFound) {
                                return ['message' => 'Selected Production Country Not Found', 'alert-type' => 'error'];
                            }
                            $order_taking_details->production_country = $countries[$order_taking_details->id];
                        }
                    }
                    $selected_tier = @$request->selected_tier[$order_taking_details->id] ?? [1, 2, 3];
                    $order_taking_details->selected_tier = json_encode($selected_tier);

                    if ($request->input('tier_production_country_present.' . $order_taking_details->id)) {
                        $submittedTierCountries = $request->input(
                            'tier_production_country.' . $order_taking_details->id,
                            []
                        );
                        $tierProductionCountries = [];
                        $selectedTierNumbers = array_values(array_filter(array_map('intval', (array) $selected_tier), function ($tier) {
                            return $tier >= 1 && $tier <= 3;
                        }));

                        foreach ($selectedTierNumbers as $tier) {
                            $countryId = (int) ($submittedTierCountries[$tier] ?? 0);
                            if ($countryId <= 0) {
                                return [
                                    'message' => 'Production Country is required for Tier ' . $tier,
                                    'alert-type' => 'error',
                                ];
                            }
                            $tierProductionCountries[$tier] = $countryId;
                        }

                        $validCountryCount = DB::table('country_sources')
                            ->whereIn('id', array_values(array_unique($tierProductionCountries)))
                            ->count();
                        if ($validCountryCount !== count(array_unique($tierProductionCountries))) {
                            return [
                                'message' => 'One or more selected Tier Production Countries were not found',
                                'alert-type' => 'error',
                            ];
                        }

                        $order_taking_details->tier_production_countries = json_encode($tierProductionCountries);
                    }
                    // dd($request->ups_service[$key]);
                    if (@$request->ups_service[$key]) {
                        $order_taking_details->ups_service = $request->ups_service[$key];
                    }

                    // Handle discount_on_ecomm: only save if suggested price matches auto-calculated price
                    if ($order_taking_details->type == 2 && @$request->auto_calculated_suggested_price[$detailid]) {
                        $autoCalculatedPrices = $request->auto_calculated_suggested_price[$detailid];
                        $autoDiscountPercents = @$request->auto_discount_percent[$detailid] ?? [];
                        $discountOnEcomm = [];

                        // Check each tier (1, 2, 3)
                        for ($tier = 1; $tier <= 3; $tier++) {
                            $autoCalculatedPrice = @$autoCalculatedPrices[$tier];
                            $autoDiscountPercent = @$autoDiscountPercents[$tier];
                            $submittedSuggestedPrice = null;

                            // Get submitted suggested price based on the process type
                            if ($isNew || $MylarNewProcess) {
                                $submittedSuggestedPrice = @$request->suggested_price[$key][$tier - 1];
                            } else {
                                if ($request->isMobile == 1) {
                                    $submittedSuggestedPrice = @$request->suggested_price[$key][$tier - 1];
                                } else {
                                    $submittedSuggestedPrice = @$request->{"unit_cost" . $tier}[$key];
                                }
                            }

                            // Only save discount_on_ecomm if auto-calculated price exists and matches submitted price
                            if (
                                !empty($autoCalculatedPrice) && !empty($autoDiscountPercent) &&
                                $submittedSuggestedPrice !== null &&
                                abs(round($autoCalculatedPrice, 3) - round($submittedSuggestedPrice, 3)) < 0.001
                            ) {
                                // Suggested price matches auto-calculated, save the discount
                                $discountOnEcomm[$tier - 1] = $autoDiscountPercent;
                            } else {
                                // Suggested price was changed manually, don't save discount
                                $discountOnEcomm[$tier - 1] = null;
                            }
                        }

                        $order_taking_details->discount_on_ecomm = json_encode($discountOnEcomm);
                    }

                    $order_taking_details->ai_price_suggestions = @$request->ai_price_suggestions[$detailid];
                    $this->applySecondaryFacilitiesFromRequest($order_taking_details, $request);

                    $this->forceLinkedChildSuggestedPriceZero($order_taking_details);
                    $order_taking_details->save();



                    createNewVersionForQuote($order_taking_details->id);
                }
                if ($order_taking->customer->referral_id) {
                    $order_taking->referral_charge = 1;
                }
                $order_taking->credit_charge = $order_taking->customer->credit_charge;

                if ($discussWithCeo == 1) {
                    addTagToQuote($order_taking, "Discussed with CEO");
                }
                if ((int) $order_taking->status_order !== 2) {
                    removeTagFromQuote($order_taking, getQuoteChangeRequestTagName());
                }
                $order_taking->read_check = 1;
                $order_taking->save();
            }


            if ($request->_comments != "" && $request->_comments != null) {


                $pendingApproval = new PendingApproval();
                $pendingApproval->module = "query";
                $pendingApproval->module_id = $id;
                $pendingApproval->module_ref_no = $order_taking->ref_order_id;
                $pendingApproval->user_id = Auth::user()->id;
                $pendingApproval->status_name = "Price Revision";
                $pendingApproval->status = 3; // Approved
                $pendingApproval->comments = $request->_comments;
                $pendingApproval->save();
            }
            DB::commit();
            

            $attachmentService->refreshPricingSnapshot((int) $id);

            return ['message' => 'Update Successfully', 'alert-type' => 'success'];
        } catch (\Exception $e) {
            //            dd($e->getMessage());
            DB::rollBack();
            return ['message' => $e->getMessage(), 'alert-type' => 'error'];
        }
    }

    public function checkDieLineStatus($order_taking)
    {
        foreach ($order_taking->order_Detail as $detail) {
            if ($detail->type < 5) {
                if ($detail->pdf) {
                    if ($detail->pdf->send_to_dieline < 3) {
                        return ['message' => "Dieline Not Complete", 'alert-type' => 'error'];
                    } elseif ($detail->pdf->send_to_dieline == 7) {
                        return ['message' => "Dieline Cancelled", 'alert-type' => 'error'];
                    } elseif ($detail->pdf->approve_duplicate == 1) {
                        return ['message' => "Dieline is Under Review", 'alert-type' => 'error'];
                    }
                } else {
                    return ['message' => "Dieline Not Found", 'alert-type' => 'error'];
                }
            }
        }
        return ['alert-type' => 'success'];
    }

    public function chat($id)
    {
        $number = explode("-", $id);
        $query_number = $number[0];
        $query_detail_number = $number[1];
        $ordertalking = UsCustomerOrderLastest::find($id);
        $ref = $ordertalking->order_ref . "-" . $query_detail_number;
        return view('vendor.voyager.chat', compact('ref'));
    }

    public function chatHistory($id)
    {
        $number = explode("-", $id);
        $query_number = $number[0];
        $query_detail_number = $number[1];

        $chat = QueryChat::where('query_id', $query_number)
            ->where('detail_id', $query_detail_number)
            ->orderBy('created_at', 'desc') // Fetch newest first
            ->paginate(20);

        // Reverse collection to show oldest first on scroll up
        $reversedMessages = $chat->getCollection()->values(); // Ensure it's a clean array

        return response()->json([
            'messages' => $reversedMessages,
        ]);
    }

    public function chatStore(Request $request)
    {
        //        dd($request->all());
        $chat = new QueryChat();
        $chat->query_id = $request->query_id;
        $chat->detail_id = $request->detail_id;
        $chat->text = $request->message;
        $chat->type = $request->text;
        $chat->senderId = auth()->user()->id;
        $chat->save();
        $ordertalking = UsCustomerOrderLastest::find($request->query_id);
        $salerepid = '';
        if (auth()->user()->id == $ordertalking->sale_representative_id) {
            $salerepid = $ordertalking->sale_representative_id;
        }
        $image = asset('notification/query.png');
        $title = $ordertalking->order_ref;
        $body = "New Message Received";
        $unread_users = json_encode([$salerepid]);
        Notification::create(compact("title", "body", "image", "unread_users"));
        return response()->json($chat->created_at); // Properly return for AJAX

    }

    public function updateProjectId($query_id, $project_id, $query_type = null)
    {
        if ($query_type === "commercial") {
            $query = CommercialOrder::with("customer.projects")->find($query_id);
        } else {
            $query = UsCustomerOrderLastest::with("customer.projects")->find($query_id);
        }
        if ($query) {
            $project = $query->customer->projects->where("id", $project_id)->first();
            if ($project) {
                $query->project_id = $project_id;
                $query->save();
                return ["status" => true, "message" => 'Project updated Successfully'];
            } else {
                return ["status" => false, "message" => 'Project is not related to Customer'];
            }
        } else {
            return ["status" => false, "message" => 'Query not Found'];
        }
    }

    /**
     * Update board_id (material) for multiple order details. Used by Project Materials modal on price calculator.
     */
    public function updateProjectMaterials(Request $request, $id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        if (!$order_taking) {
            return response()->json(['success' => false, 'message' => 'Query not found.'], 404);
        }
        if (!checkUserRoles('admin') && $order_taking->sale_representative_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }
        $materials = $request->input('materials', []);
        if (!is_array($materials)) {
            return response()->json(['success' => false, 'message' => 'Invalid materials data.'], 422);
        }
        $processingRequired = (int) $request->input('processing_required', 0) === 1;
        $validDetailIds = $order_taking->order_Detail->pluck('id')->toArray();
        $updated = 0;
        foreach ($materials as $detailId => $boardId) {
            $detailId = (int) $detailId;
            $boardId = (int) $boardId;
            if (!in_array($detailId, $validDetailIds, true)) {
                continue;
            }
            UsCustomerOrderLatestDetails::where('id', $detailId)
                ->where('us_customer_order_id', $id)
                ->update(['board_id' => $boardId]);
            $updated++;
        }

        $device = $request->input('device', 'web');
        if ($processingRequired) {
            // Move query to Processing tab (status_order = 1)
            $order_taking->status_order = 1;
            $order_taking->processing = 1;
            $order_taking->save();
            // Generate XML output for processing
            $this->createXML($id);
            $redirectUrl = url("admin/us-customer-order-latests?tab_data=pendingDie");
        } else {
            $redirectUrl = url("admin/us-customer-order-latests/calculate_price/{$device}/{$id}/edit");
        }
        return response()->json([
            'success' => true,
            'message' => 'Materials saved successfully.',
            'redirect' => $redirectUrl,
            'updated' => $updated,
        ]);
    }

    /**
     * Group details material-wise (board_id) + no_of_color + selected finishings.
     * Returns:
     * - groups: array of groupName => [detail_ids]
     * - detail_to_group: array detail_id => groupName
     */
    private function groupWiseByMaterial($detailCollection)
    {
        $x = 1;
        $newarrayforgroup = [];
        $detail_to_group = [];

        $finishes = [25, 27, 99];

        foreach ($detailCollection as $key => $dt) {
            if ($key == 0) {
                $dt->groupcheck = "G" . $x;
                $x++;
                $newarrayforgroup[] = $dt;
                $detail_to_group[$dt->id] = $dt->groupcheck;
                continue;
            }

            $dublicate = 0;
            foreach ($newarrayforgroup as $newarraykey => $check) {
                $gang1 = ($check->board_id == $dt->board_id) ? 1 : 0;

                $dtSelected = $dt->all_finishing ? $dt->all_finishing->whereIn('finishing_id', $finishes)->first() : null;
                $checkSelected = $check->all_finishing ? $check->all_finishing->whereIn('finishing_id', $finishes)->first() : null;

                $gang4 = (
                    (!$dtSelected && !$checkSelected) ||
                    ($dtSelected && $checkSelected && $dtSelected->finishing_id === $checkSelected->finishing_id)
                ) ? 1 : 0;

                $gang3 = ($check->no_of_color == $dt->no_of_color) ? 1 : 0;

                if ($gang1 == 1 && $gang3 == 1 && $gang4 == 1) {
                    $dublicate = $newarraykey + 1; // 1-based
                    break;
                }
            }

            if ($dublicate == 0) {
                $dt->groupcheck = "G" . $x;
                $x++;
                $newarrayforgroup[] = $dt;
            } else {
                $dt->groupcheck = $newarrayforgroup[$dublicate - 1]->groupcheck;
                $newarrayforgroup[] = $dt;
            }

            $detail_to_group[$dt->id] = $dt->groupcheck;
        }

        $groups = [];
        foreach ($detail_to_group as $detailId => $groupName) {
            if (!isset($groups[$groupName])) {
                $groups[$groupName] = [];
            }
            $groups[$groupName][] = $detailId;
        }

        ksort($groups);

        return [
            'groups' => $groups,
            'detail_to_group' => $detail_to_group,
        ];
    }

    public function getCadNo($customer_id, $type = null, $product_id = null)
    {
        $customer = Customer::find($customer_id);
        if ($customer) {
            $data = \App\Pdf::where("customer_id", $customer_id)->whereNotNull("cad_no")->get();


            return ["status" => true, "data" => $data];
        } else {
            return ["status" => false, "message" => "Customer Not found"];
        }
    }

    public function check_rate($invoices)
    {
        $arr = [];
        $x = 0;

        foreach ($invoices as $invoice) {
            foreach ($invoice->estimate_detail as $dt) {
                if (!empty($dt->json)) {
                    $data = json_decode($dt->json);
                    weight_calculate_single_detail($data);

                    if (!empty($data->wps)) {
                        foreach ($data->wps as $key => $single_wps) {
                            $priceKey = "price" . ($key + 1);
                            $arr[$x] = [
                                'price' => $single_wps > 0 ? ($data->$priceKey / $single_wps) : 0,
                                'weight' => $single_wps,
                                'type' => $data->type ?? null,
                                'query_id' => $invoice->po_num ?? null,
                            ];
                            $x++;
                        }
                    } else {
                        $arr[] = [
                            'price' => 0,
                            'weight' => 0,
                            'type' => 0,
                            'query_id' => 0,
                        ];
                    }
                }
            }
        }

        return $arr;
    }


    public function check_rate1($query = null)
    {
        $originalDetail = $query->order_Detail->first();
        $query_customer_id = $query->customer_id;
        $detailType = $originalDetail->type;
        $invoices = UsEstimateInvoice::where('status', 2)
            ->where('invoice_type', 0)
            ->where('po_num', '!=', 'manual')
            ->whereHas('estimate_detail', function ($q) {
                $q->whereNotNull('json');
            })
            ->orderBy('id', 'desc')
            ->get();
        $arr = [];
        foreach ($invoices as $invoice) {
            $customer_id = $invoice->customer_id;
            $color = $customer_id == $query_customer_id ? "skyblue" : "#ddc0c0";
            $query_id = $invoice->po_num;
            foreach ($invoice->estimate_detail as $dt) {
                if ($dt->json) {
                    $data = json_decode($dt->json);
                    $type = $data->type;
                    if ($detailType == $type) {
                        weight_calculate_single_detail($data);
                        $wps = $data->wps;
                        if ($wps) {
                            foreach ($wps as $key => $weight) {
                                if ($weight >= 1) {
                                    $key = $key + 1;
                                    $priceKey = "price$key";
                                    $price = $data->$priceKey / $weight;
                                    $arr[] = compact("weight", "price", "color");
                                }
                            }
                        }
                    }
                }
            }
        }
        usort($arr, function ($a, $b) {
            return $b['weight'] <=> $a['weight'];
        });
        return $arr;
    }

    public function check_rate_folding($invoices)
    {
        $arr = [];
        $x = 0;
        foreach ($invoices as $invoice) {
            foreach ($invoice->estimate_detail as $dt) {
                if ($dt->json) {
                    $data = json_decode($dt->json);
                    //                    dd($data);
                    weight_calculate_single_detail($data);
                    //                    dd($data,'as');
                    if (isset($data->wps)) {
                        foreach ($data->wps as $key => $single_wps) {
                            //                            dd($data->type);
                            //                     dd($single_wps,$key);
                            $key = $key + 1;
                            $price = "price$key";
                            //                     dd($price);
                            //                        dd($single_wps);
                            if (@$single_wps > 0) {
                                $arr[$x]['price'] = ($data->$price / $single_wps);
                            } else {
                                $arr[$x]['price'] = 0;
                            }
                            $arr[$x]['weight'] = $single_wps;
                            $arr[$x]['type'] = $data->type;

                            $x++;
                        }
                    } else {
                        $arr[0]['price'] = 0;
                        $arr[0]['weight'] = 0;
                        $arr[0]['type'] = 0;
                    }
                }
            }
        }


        return $arr;
    }

    public function priceCalculation(Request $request, $id)
    {

        $data = $request->data;
        $order_taking = UsCustomerOrderLastest::with('sale_represent', 'order_Detail.usOrderdelImg', 'customer')->find($id);
        $admin_setting = AdminSetting::where('name', 'query_folding_carton_new_view')->first();
        if ($admin_setting->status == 0 && $order_taking->order_Detail[0]->type == 1) {
            $response = $this->calculate_rate($order_taking);
            if (is_array($response) && array_key_exists("status", $response) && !$response["status"]) {
                return "Error in Calculation: " . $response["message"];
            }
            $this->shipment_cost2($order_taking);
            $html = [];
            $isQuoteReversed = $order_taking->is_query_reversed;
            $isBoxes = true;
            foreach ($order_taking->order_Detail as $key => $detail) {
                $detail_id = $detail->id;
                $currentDetailData = array_filter($data, function ($item) use ($detail_id) {
                    return $item["id"] == $detail_id;
                });
                $plan_name = @$currentDetailData[key($currentDetailData)]["planNames"];
                if ($plan_name) {
                    $planNames = $plan_name;
                } else {
                    dd($currentDetailData);
                }
                $isFirstDetail = $key == 0;

                $attributeNames = FinishingAttribute::pluck("name", "id")->toArray();

                $html[$detail_id] = view('vendor.voyager.us_customer_order_leatest.calculate-price-calculation', compact('order_taking', 'detail', 'planNames', 'isFirstDetail', 'attributeNames', 'isBoxes', 'isQuoteReversed'))->render();
            }
            return $html;
        }
        return "";
    }

    public function query_tag(Request $request)
    {
        $query = UsCustomerOrderLastest::find($request->query_id);
        $query->tag = $request->tag;
        $query->comment = $request->comment;
        $query->tag_img = $request->img;
        if ($query->zoho_sync == 0) {
            $query->zoho_sync = 1;
        }
        $updated_at = $query->updated_at;
        $query->save();
        DB::table("us_customer_order_latests")->where("id", $query->id)->update(compact("updated_at"));

        $title = "`" . $query->querytag->name . "` added to `" . $query->order_ref . "`";
        $body = $request->comment;
        $image = url("notification/tag.png");
        $user_ids = User::whereHas("role", function ($q) {
            $q->where("name", "admin");
        })->pluck("id")->toArray();
        $unread_users = json_encode($user_ids);
        \App\Notification::create(compact("title", "body", "image", "unread_users"));
        if (isAjaxRequest()) {
            return ["status" => true, "message" => "Tag added successfully"];
        }
        return redirect('/admin/us-customer-order-latests')->with(['alert-type' => 'success', 'message' => 'Tag added successfully']);
    }

    public function saveDavidEntry(Request $request, $id)
    {
        $user = Auth::user();

        // Validate that only David can save this entry
        if ($user->email !== "david.parker@print247.us") {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized: Only David can save this entry'], 403);
        }

        $query = UsCustomerOrderLastest::find($id);
        if (!$query) {
            return response()->json(['status' => 'error', 'message' => 'Query not found'], 404);
        }

        // Validate entry value
        $validEntries = ['Return to Rep', 'Revive Customer', ''];
        $entry = $request->entry ?? '';

        if (!in_array($entry, $validEntries)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid entry value'], 400);
        }

        $query->david_special_entry = $entry;
        $query->save();

        $message = $entry ? "Entry saved successfully" : "Entry cleared successfully";
        return response()->json(['status' => 'success', 'message' => $message]);
    }

    public function calculateWeightQuery(Request $request, $id)
    {
        if (checkUserRoles("admin", "weight_calculate")) {
            $order_taking = UsCustomerOrderLastest::with('order_Detail', 'usOrderImg')->find($id);
            $customers = Customer::where('status_active', 1)->get();;
            $sale_represents = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->get();
            return view('vendor.voyager.us_customer_order_leatest.weight-calculate', compact('order_taking', 'customers', 'sale_represents'));
        } else {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Access Error"]);
        }
    }

    public function updateWeightQuery(Request $request, $id)
    {
        if (checkUserRoles("admin", "weight_calculate")) {
            $order_taking = UsCustomerOrderLastest::with('order_Detail', 'usOrderImg')->find($id);
            if ($order_taking->status_order == 1 || checkUserRoles("admin")) {
                $type = $order_taking->order_Detail->first()->type;
                if ($type > 4) {
                    if (!empty($request->single_unit_weight) && is_array($request->single_unit_weight)) {
                        foreach ($request->single_unit_weight as $detailId => $single_unit_weight) {
                            $detail = $order_taking->order_Detail->where("id", $detailId)->first();
                            $detail->weight_calculate_other = $single_unit_weight;
                            $detail->save();
                        }

                        $dimensions = $order_taking->order_Detail->pluck("dimension", "id")->toArray();
                        $newDimensions = [];
                        foreach ($dimensions as $detail_id => $dimension) {
                            $newDimensions[$detail_id] = array_map('floatval', json_decode($dimension));
                        }
                        $order_taking->dimensions_on_weight_calculate = json_encode($newDimensions);
                        $order_taking->status_order = 2;
                        $order_taking->weight_calculate = 1;
                        $order_taking->save();
                    }
                    return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "success", "message" => "Weight Updated"]);
                }
                return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Weight Calculate is only in Banner & Others"]);
            } else {
                return redirect()->back()->with(["alert-type" => "error", "message" => "Access Error"]);
            }
        }
        return redirect()->back()->with(["alert-type" => "error", "message" => "Access Error"]);
    }

    public function createCadNoForQueryDetail($query_detail, $parentId = null, $approve_duplicate = 1)
    {
        if ($query_detail->pdf_id == null) {
            $customer_id = $query_detail->main->customer_id;
            if (!$parentId) {
                $cadParent = new CadParent();
                $cadParent->customer_id = $customer_id;
                $cadParent->save();
                $parentId = $cadParent->id;
            }
            $pdf = new \App\Pdf();
            $pdf->product_type = $query_detail->type == 1 ? 2 : ($query_detail->type == 2 ? 1 : $query_detail->type);
            $pdf->product = $query_detail->image;
            $pdf->customer_id = $customer_id;
            $pdf->user_id = $query_detail->main->sale_representative_id;
            $pdf->dimension = $query_detail->dimension;
            $pdf->name = $query_detail->job_name;
            $pdf->dxf_file1 = $query_detail->dfx_firebase_file;
            $pdf->dxf_file2 = $query_detail->dfx_firebase_file_2;
            $pdf->area = $query_detail->area;
            $pdf->img = $query_detail->file;
            $pdf->die_length = $query_detail->lenght;
            $pdf->die_width = $query_detail->width;
            $pdf->die_height = $query_detail->height;
            $pdf->dieline_type = 1;
            $pdf->send_to_dieline = 3;
            $pdf->approve_duplicate = in_array($pdf->product_type, [1, 3]) ? null : $approve_duplicate;
            $pdf->p_id = $parentId;
            $pdf->serial = generateUniqueSerialForPdf();
            $pdf->save();
            $query_detail->pdf_id = $pdf->id;
            $query_detail->save();
        }
    }

    public function createCadsForQuery(Request $request, $id)
    {
        if (dieLineAccessForQuery() && checkUserRoles("admin")) {
            $query = UsCustomerOrderLastest::with("order_Detail")->find($id);
            foreach ($query->order_Detail as $detail) {
                if (!$detail->pdf_id) {
                    $parentId = getCadParentId($id);
                    $this->createCadNoForQueryDetail($detail, $parentId, 0);
                }
            }
            return redirect(url("admin/us-customer-order-latests/$id/edit"))->with(["alert-type" => "success", "message" => "Cad Nos created"]);
        } else {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Access Error"]);
        }
    }

    public function reProcess(Request $request, $id)
    {
        if (checkUserRoles("admin")) {
            $query = UsCustomerOrderLastest::with("order_Detail")->find($id);
            if ($query) {
                if ($query->id > 4000) {
                    if ($query->order_Detail->first()->type == 1) {
                        // Quote Created / Estimate stay on that tab. ColorWing is rebuilt in
                        // project_calculations only; the estimate and the query row are not touched.
                        $colorwingOnly = in_array((int) $query->status_order, [4, 5], true);
                        if (!$colorwingOnly && $query->status_order == 5) {
                            $estimates = UsEstimateInvoice::where("po_num", $id)->where("status", "!=", 1)->count();
                            if ($estimates) {
                                return response()->json(["status" => "error", "message" => "Delete Estimate First"]);
                            }
                            $invoices = Invoice::where("po_num", $id)->where("status", 2)->count();
                            if ($invoices) {
                                return response()->json(["status" => "error", "message" => "Delete Estimate First"]);
                            }
                        }
                        if ($query->status_order == 6) {
                            return response()->json(["status" => "error", "message" => "Query is Cancelled"]);
                        }
                        $hasDxfFilePath = true;
                        foreach ($query->order_Detail as $detail) {
                            if (!$detail->dxf_file_path) {
                                $hasDxfFilePath = false;
                                break;
                            }
                        }
                        if (!$hasDxfFilePath) {
                            return response()->json(["status" => "error", "message" => "DXF not found"]);
                        }
                        $this->createXML($id);
                        if ($colorwingOnly) {
                            return response()->json(["status" => "success", "message" => "ColorWing plan restarted."]);
                        }
                        $query->processing = 1;
                        $query->status_order = 1;
                        $query->status_for_die = 2;
                        $query->save();
                        //                        foreach ($query->order_Detail as $detail) {
                        //                            $detail->plans = null;
                        //                            $detail->save();
                        //                        }
                        return response()->json(["status" => "success", "message" => "Query Processing Start."]);
                    }
                    return response()->json(["status" => "error", "message" => "Only Folding Carton queries can be processed."]);
                }
                return response()->json(["status" => "error", "message" => "Only New queries can be processed."]);
            }
            return response()->json(["status" => "error", "message" => "Query Not Found"]);
        }
        return response()->json(["status" => "error", "message" => "Access Error"]);
    }

    public function updateShowDimension(Request $request, $status)
    {
        $user = Auth::user();
        $user->show_query_dimensions = $status;
        $user->save();
        return true;
    }

    public function newdevelopment($id, $justviewprice = null)
    {
        if (@$_REQUEST['dev'] == 11  || $justviewprice == 1) {
        } else {
            return false;
        }
        $order_taking = UsCustomerOrderLastest::select('id', 'status_order')
            ->with(['order_Detail:id,type'])
            ->when(request('ref') == 1, function ($query) use ($id) {
                return $query->where('ref_order_id', $id);
            })
            ->find($id);


        $admin_setting = AdminSetting::select('status')->where('name', 'query_mylor_new_view')->first();

        if (($admin_setting->status == 0 && isset($order_taking->order_Detail[0]) && $order_taking->order_Detail[0]->type == 2) || @$_REQUEST['dev'] == 11  || $justviewprice == 1) {
            $admin_setting = AdminSetting::select('status')->where('name', 'query_mylor_new_view')->first();
            $order_taking = UsCustomerOrderLastest::with(['order_Detail'])
                ->when(@$_REQUEST['ref'] == 1, function ($query) use ($id) {
                    return $query->where('ref_order_id', $id);
                })->find($id);
            if (@$_REQUEST['dev'] == 11 || $justviewprice == 1) {
                // Status 5 (estimate): load existing plans from DB — skip machine/plan updates.
                if ((int) $order_taking->status_order !== 5 || (checkUserRoles('developer') && in_array($order_taking->id, ignoreIdsForTesting()))) {
                    $detail = $order_taking->order_Detail;
                    $this->mylorBagPricing->mylarMachineSelected($detail);
                    $order_taking->save();
                    $order_taking = UsCustomerOrderLastest::with("order_Detail.pdf")->find($id);
                    $response = mylorplancreate($order_taking);
                    if ($response == "ups issue") {
                        return "ups issue";
                    }
                    $order_taking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])
                        ->when(@$_REQUEST['ref'] == 1, function ($query) use ($id) {
                            return $query->where('ref_order_id', $id);
                        })->find($id);
                }
            }


            $this->weight_calculate($order_taking);
            $this->shipment_cost2($order_taking);

            $this->mylorBagForUsaPrice->usaPricingMylorBag($order_taking);

            $rate_suggest = [];
            if (checkUserRoles('it_department') && @$_REQUEST['suggest'] == 1) {
                $inv = UsEstimateInvoice::select('id', 'json')->where('status', 2)->where('invoice_type', 0)
                    ->where('po_num', '!=', 'manual')->whereHas('estimate_detail', function ($q) {
                        $q->whereNotNull('json');
                    })->orderBy('id', 'desc')->get();
                $rate_suggest = $this->check_rate($inv);
            }
            $customers = DB::table('customers')->select('id', 'name', 'company_name')->where('id', $order_taking->customer_id)->get();
            $sale_represents = User::select('id', 'name')->where('id', $order_taking->sale_representative_id)->get();
            $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
            $isQuoteReversed = $order_taking->is_query_reversed;

            if ($justviewprice == 1) {
                return  $order_taking;
            }

            return view('vendor.voyager.query_pricing.price_calculate_mylor_via_plan', [
                'ups_shipment_services' => $ups_shipment_services,
                'isQuoteReversed' => $isQuoteReversed,
                'device' => $device ?? null,
                'order_taking' => $order_taking,
                'customers' => $customers,
                'sale_represents' => $sale_represents,
                'rate_suggest' => $rate_suggest,
            ]);
        } else {
            return false;
        }
    }

    public function downloadProcessingFile($query_id)
    {
        $projectCalculation = ProjectCalculation::where("query_id", $query_id)->get();
        $downloadLinks = [];
        foreach ($projectCalculation as $file) {
            $downloadLinks[] = asset("xml/$query_id/" . $file->xml_file_name);
        }

        return response()->json(['files' => $downloadLinks]);
    }

    public function createDesignFile($query_id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'pendingRequest')->with('usOrderImg')->find($query_id);
        $designers = User::whereHas("role", function ($q) {
            $q->where("name", "designer");
        })->pluck("name", "id")->toArray();
        $designFiles = \App\Pdf::where("query_id", $query_id)->get();
        $customers = Customer::where('status_active', 1)->get();;
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
        return view('vendor.voyager.us_customer_order_leatest.query.read', compact('ups_shipment_services', 'order_taking', 'customers', 'sale_represents', 'material', "designFiles", "designers"));
    }

    public function storeDesignFile(Request $request, $query_id)
    {

        $query = UsCustomerOrderLastest::find($query_id);
        if (!$query) {
            return response()->json(["status" => "error", "message" => "Query Not Found"]);
        }
        $validator = Validator::make($request->all(), [
            "designer_name" => "required|array",
            "design_attribute" => "required|array",
            "design_files" => "required|array",
        ]);
        if ($validator->fails()) {
            return response()->json(["status" => "error", "message" => $validator->errors()->first()]);
        }
        foreach ($request->design_files as $detailId => $file) {
            $queryDetail = UsCustomerOrderLatestDetails::find($detailId);
            if (!$queryDetail) {
                return response()->json(["status" => "error", "message" => "Query Detail Not Found"]);
            }
            $pdf = \App\Pdf::where("query_detail_id", $detailId)->first();
            if (!$pdf) {
                $pdf = new \App\Pdf();
            }
            $pdf->file = $file;
            $pdf->designer_name = $request->designer_name[$detailId];
            $pdf->design_attribute = $request->design_attribute[$detailId];
            $pdf->query_detail_id = $detailId;
            $pdf->query_id = $query_id;
            $pdf->customer_id = $query->customer_id;
            $pdf->size = implode(" x ", json_decode($queryDetail->dimension));
            $pdf->style = @$queryDetail->us_orderdel_img->img_name;
            //            $pdf->quantity = $queryDetail->unit_quantity;
            $pdf->stock = @$queryDetail->material->product_name;

            $pdf->printing = getFinishesFromQueryDetail($queryDetail);
            $pdf->finishing = getExtraFinishesFromQueryDetail($queryDetail);
            $pdf->name = $queryDetail->job_name;
            $pdf->design_type = "Design";
            $pdf->user_id = Auth::user()->id;
            $pdf->no_of_sku = $queryDetail->no_of_qty;
            $pdf->status = 0;
            $pdf->save();
            //            dd($pdf);
            //            dd($detailId,$file);
        }
        return response()->json(["status" => "success", "message" => "Design Created Successfully"]);
    }

    public function getOrderByProduct($product_id, $customer_id)
    {
        return response()->json(getPreviousOrders($customer_id, $product_id));
    }

    public function getReprintOrders($customer_id)
    {
        return response()->json(getReprintOrders($customer_id));
    }

    public function getFinishDetail($id)
    {
        $detail = UsCustomerOrderLatestDetails::find($id);
        $finishing = $detail->all_finishing;

        if ($detail) {
            $material_id = $detail->board_id;
            $finishes_value_with_ids = $detail->all_finishing->pluck("value", "finishing_id")->toArray();
            $finishes = DB::table("finishing_options")->select("id", "name")->whereIn("id", array_keys($finishes_value_with_ids))->get();
            $finishes_value = array_filter($finishes_value_with_ids);
            foreach ($finishes as $finish) {
                if (array_key_exists($finish->id, $finishes_value)) {
                    $finish->value = $finishes_value[$finish->id];
                }
            }
            $micron = $detail->thickness_micro;
            $mill = $detail->thickness_mil;
            $data = compact("material_id", "finishes", 'detail');
            return ["status" => "success", "data" => $data];
        } else {
            return ["status" => "error", "message" => "Design Not Found"];
        }
    }

    /**
     * Send quote via selected service
     *
     * @param Request $request
     * @param int $quote_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendQuote(Request $request, $quote_id)
    {
        // dd($request->all(),$quote_id);
        try {
            // Validate the request
            $request->validate([
                'services' => 'required|array|min:1',
                'services.*' => 'in:whatsapp,zoho',
                'downloadType' => 'required|in:pdf,text,both',
                'priceOption' => 'required|in:withTotal,withoutTotal',
                'tier' => 'nullable|in:tier1,tier2,tier3,all'
            ]);

            // Get the quote details
            $quote = UsCustomerOrderLastest::with(['order_Detail.usOrderdelImg', 'order_Detail.material', 'order_Detail.all_finishing_name'])
                ->find($quote_id);

            if (!$quote) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Quote not found'
                ], 404);
            }

            $services = $request->input('services');
            $downloadType = $request->input('downloadType');
            $priceOption = $request->input('priceOption');
            $tier = $request->input('tier');
            $priceWithTotal = $priceOption == "withTotal";

            $tier = str_replace("tier", "", $tier);
            $tier = $tier == "all" ? null : $tier;

            $sendPdf = $downloadType == "pdf" || $downloadType == "both";
            $sendText = $downloadType == "text" || $downloadType == "both";
            $userEmail = Auth::user()->email;

            foreach ($quote->order_Detail as $detail) {
                foreach ($services as $service) {
                    if ($service === 'whatsapp') {
                    } elseif ($service === 'zoho') {
                        if ($sendText) {
                            $quoteMessage = generateTextMessageForQuoteDetail($detail->id, $priceWithTotal, $tier);
                            zohoCliqSendTextMessage($userEmail, $quoteMessage);
                        }
                        if ($sendPdf) {
                            // $quoteMessage = generateTextMessageForQuoteDetail($detail->id, $priceWithTotal, $tier);
                            // zohoCliqSendTextMessage($quote->sale_represent->email, $quoteMessage);
                        }
                    }
                    sleep(1);
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Quote sent successfully to ' . count($services) . ' service(s)',
                'data' => [
                    'services' => $services,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to send quote: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getCustomerProjects($customer_id)
    {
        $customerProjects = Project::where("customer_id", $customer_id)->select("id", "project_no", "project_name")->get();
        return response()->json($customerProjects);
    }

    public function changeCustomer(Request $request, $id)
    {
        $request->merge(["query_id" => $id]);
        $validator = Validator::make($request->all(), [
            "customer_id" => "required|exists:customers,zoho_ref_id",
            "project_id" => "required|exists:projects,id",
            "query_id" => "required|exists:us_customer_order_latests,id",
        ]);
        if ($validator->fails()) {
            return response()->json(["status" => "error", "message" => $validator->errors()->first()]);
        }
        $customer = Customer::where("zoho_ref_id", $request->customer_id)->first();
        $query = UsCustomerOrderLastest::with("order_Detail")->find($id);
        if ($request->status_order == 6) {
            return response()->json(["status" => "error", "message" => "Query is Cancelled"]);
        }
        $estimate = UsEstimateInvoice::where("po_num", $id)->where("status", "!=", 1)->first();
        if ($estimate) {
            return response()->json(["status" => "error", "message" => "Estimate is Created  Please delete Estimate First then change customer"]);
        }
        $project = Project::find($request->project_id);
        if ($project->customer_id != $request->customer_id) {
            return response()->json(["status" => "error", "message" => "Project is not belongs to the customer"]);
        }

        foreach ($query->order_Detail as $detail) {
            $design = \App\Pdf::where("id", $detail->design_id)->first();
            if ($design) {
                $existInOtherDetail = UsCustomerOrderLatestDetails::where("design_id", $design->id)->where("us_customer_order_id", "!=", $id)->first();
                if ($existInOtherDetail) {
                    return response()->json(["status" => "error", "message" => "Design is Created in other query, Please create a new design for this query"]);
                }
            }
            $cad = \App\Pdf::where("cad_id", $detail->pdf_id)->first();
            if ($cad) {
                $existInOtherDetail = UsCustomerOrderLatestDetails::where("pdf_id", $cad->id)->where("us_customer_order_id", "!=", $id)->first();
                if ($existInOtherDetail) {
                    return response()->json(["status" => "error", "message" => "Cad exist in other query, Please create a new Cad for this query"]);
                }
            }
        }
        $designIds = $query->order_Detail->pluck("design_id")->toArray();
        $cadIds = $query->order_Detail->pluck("pdf_id")->toArray();
        $pdfIds = array_filter(array_merge($designIds, $cadIds));
        if ($request->isRequest == 1) {
            $approval = new PendingApproval();
            $approval->module = "query";
            $approval->module_id = $id;
            $approval->module_ref_no = $query->order_ref;
            $approval->user_id = Auth::user()->id;
            $approval->status_name = "Change Customer";
            $approval->status = 0;
            $approval->comments = $request->comments;
            $approval->request_url = "/admin/us-customer-order-latests/$id/change-customer";
            $approval->request_method = "POST";
            $requestPayload = $request->all();
            unset($requestPayload["isRequest"]);
            $approval->request_payload = json_encode($requestPayload);
            $approval->customer_id = $query->customer_id;
            $approval->it_approval = 1;
            $approval->save();
            return response()->json(["status" => "success", "message" => "Request Generated Successfully"]);
        } else {

            DB::beginTransaction();
            try {
                foreach ($pdfIds as $pdfId) {
                    $pdf = \App\Pdf::find($pdfId);
                    $pdf->customer_id = $customer->id;
                    $pdf->save();
                }
                $query->customer_id = $customer->id;
                $query->project_id = $request->project_id;
                $query->save();
                DB::commit();
                return response()->json(["status" => "success", "message" => "Customer Changed Successfully"]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(["status" => "error", "message" => "Failed to change customer: " . $e->getMessage()]);
            }
        }
    }

    public function showBestPlanMylar($detail_id, $tier)
    {
        $order_taking = UsCustomerOrderLastest::whereHas('order_Detail', function ($q) use ($detail_id) {
            $q->where('id', $detail_id);
        })->first();
        if (!$order_taking) {
            return redirect()->back()->with(['message' => 'Query not found', 'alert-type' => 'error']);
        }

        $id = $order_taking->id;

        $detail = $order_taking->order_Detail;
        $this->mylorBagPricing->mylarMachineSelected($detail);
        return view('vendor.voyager.us_customer_order_leatest.price_calulate_sku', compact('detail', 'tier'));
    }

    public function getShipmentCost($id, $shipment_id)
    {
        $order_taking = UsCustomerOrderLastest::find($id);
        if (!$order_taking) {
            return response()->json(["status" => "error", "message" => "Query not found"]);
        }
        $shipment_service = UpsShipmentService::find($shipment_id);
        if (!$shipment_service) {
            return response()->json(["status" => "error", "message" => "Shipment service not found"]);
        }

        $this->weight_calculate($order_taking);
        $order_taking->order_Detail->each(function ($detail) use ($shipment_id) {
            $detail->ups_service = $shipment_id;
        });
        $this->shipment_cost2($order_taking);
        return response()->json(["status" => "success", "data" => $order_taking]);
    }

    /**
     * Persist folding carton shipment, then client reloads calculate_price().
     */
    public function reloadFoldingSkuPricing($id, $shipment_id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->find($id);
        if (!$order_taking) {
            return response()->json(['status' => 'error', 'message' => 'Query not found'], 404);
        }

        $shipment_service = UpsShipmentService::find($shipment_id);
        if (!$shipment_service) {
            return response()->json(['status' => 'error', 'message' => 'Shipment service not found'], 404);
        }

        $firstDetail = $order_taking->order_Detail->first();
        if (!$firstDetail || (int) $firstDetail->type !== 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'This reload is only available for folding carton queries.',
            ], 422);
        }

        foreach ($order_taking->order_Detail as $detail) {
            $detail->ups_service = (int) $shipment_id;
            $detail->save();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Shipment saved. Reloading calculate_price…',
            'reload' => true,
        ]);
    }

    public function getLogs($id)
    {
        $query = UsCustomerOrderLastest::find($id);
        if (!$query) {
            return response()->json(["status" => "error", "message" => "Query not found"]);
        }
        return response()->json(["status" => "success", "data" => $query->logs_time]);
    }

    public function revisionComments($id)
    {
        $query = UsCustomerOrderLastest::with('revision_comments')->find($id);
        if (!$query) {
            return response()->json(['data' => []], 404);
        }

        return response()->json(['data' => getComments($query->revision_comments)]);
    }

    public function markCommentsRead($id)
    {
        $userId = Auth::id();
        if (!$userId) {
            return response()->json(["status" => "error", "message" => "Unauthorized"], 401);
        }
        $comments = PendingApproval::where("module", "query")->where("module_id", $id)->get();
        foreach ($comments as $comment) {
            $readUsers = json_decode($comment->read_users ?? '[]', true);
            if (!is_array($readUsers)) {
                $readUsers = [];
            }
            if (!in_array($userId, $readUsers)) {
                $readUsers[] = $userId;
                $comment->read_users = json_encode($readUsers);
                $comment->save();
            }
        }
        return response()->json(["status" => "success", "message" => "Comments marked as read"]);
    }

    public function sendToThirdParty($id)
    {
        $query = UsCustomerOrderLastest::find($id);
        $responseTags = sendQueryToThirdParty($query);
        if ($responseTags['status'] == 'success' && @$responseTags['tags']) {
            $query->tag_names = $responseTags['tags'];
            $query->save();
            return response()->json(["status" => "success", "message" => "Query sent to third party successfully"]);
        } else {
            return response()->json($responseTags);
        }
    }

    /**
     * Mobile API: same pricing prep as web calculate_price (folding vs standard).
     *
     * @return array{error: ?string, folding_live: bool}
     */
    public function prepareMobileCalculatePrice(UsCustomerOrderLastest $query): array
    {
        return $this->hydratePricingForQueryProjectModal($query);
    }

    /**
     * Same server-side prep as calculate_price (no DB save): folding layout + shipment, or weight + shipment.
     *
     * @return array{error: ?string, folding_live: bool}
     */
    protected function hydratePricingForQueryProjectModal(UsCustomerOrderLastest $query): array
    {
        try {
            $first = $query->order_Detail->first();
            if (!$first) {
                return ['error' => null, 'folding_live' => false];
            }
            $admin_setting = AdminSetting::select('status')->where('name', 'query_folding_carton_new_view')->first();
            $isFoldingNewCalc = $admin_setting && (int) $admin_setting->status === 0
                && (int) $first->type === 1
                && (int) $query->id > 3100;
            if (!$isFoldingNewCalc) {
                $this->weight_calculate($query);
                $this->shipment_cost2($query);

                return ['error' => null, 'folding_live' => false];
            }
            if (!ProjectCalculation::where('active', 1)->where('query_id', $query->id)->exists()) {
                $this->weight_calculate($query);
                $this->shipment_cost2($query);

                return ['error' => null, 'folding_live' => false];
            }
            $resp = $this->calculate_rate($query);
            if (is_array($resp) && array_key_exists('status', $resp) && !$resp['status']) {
                $this->weight_calculate($query);
                $this->shipment_cost2($query);

                return ['error' => (string) ($resp['message'] ?? 'Plan pricing failed'), 'folding_live' => false];
            }
            $this->shipment_cost2($query);

            return ['error' => null, 'folding_live' => true];
        } catch (\Throwable $e) {
            try {
                $this->weight_calculate($query);
                $this->shipment_cost2($query);
            } catch (\Throwable $e2) {
                // leave query as-is
            }

            return ['error' => 'Pricing preview: ' . $e->getMessage(), 'folding_live' => false];
        }
    }

    /**
     * Same source as web applyBest → updatePrices → updateCalculatedPrice.
     * Returns per-tier cost breakdown (1–3) or null if layout data missing.
     *
     * @return array<int,array{
     *   plan:?string,
     *   product_total:float,
     *   shipment_total:float,
     *   qty:int,
     *   product_unit:float,
     *   ship_unit:float,
     *   product_per_kg:float,
     *   ship_per_kg:float,
     *   total_unit:float,
     *   premium_pct:float,
     *   premium_amount:float,
     *   calc_unit:float,
     *   final_cost:int
     * }>|null
     */
    protected function getFoldingCartonLiveCostBreakdown(UsCustomerOrderLastest $query, UsCustomerOrderLatestDetails $detail): ?array
    {
        $calcRaw = $query->calculate ?? null;
        if ($calcRaw === null || (is_array($calcRaw) && $calcRaw === [])) {
            return null;
        }
        $calc = is_array($calcRaw) ? $calcRaw : json_decode(json_encode($calcRaw), true);
        if (!is_array($calc) || $calc === []) {
            return null;
        }
        $bestRaw = $query->best ?? null;
        if (!$bestRaw) {
            return null;
        }
        $best = is_array($bestRaw) ? $bestRaw : json_decode(json_encode($bestRaw), true);
        if (!is_array($best)) {
            return null;
        }
        $bestPlans = $best['bestPlans'] ?? null;
        if (!is_array($bestPlans)) {
            return null;
        }
        // Tier keys from chooseBestPlans are sometimes string "1","2","3" after JSON round-trips.
        $orderNo = $detail->order_no;
        $orderKeys = array_values(array_unique(array_filter(
            [$orderNo, (string) $orderNo, is_numeric($orderNo) ? (int) $orderNo : null],
            static function ($v) {
                return $v !== null && $v !== '';
            }
        )));
        $extraRaw = json_decode($detail->extra_prices ?? 'null', true);
        $extras = is_array($extraRaw) ? $extraRaw : [];
        $wpsList = $this->decodeNumericListForFolding($detail->wps, 3);
        $out = [];
        for ($tier = 1; $tier <= 3; $tier++) {
            $bpTier = $bestPlans[$tier] ?? $bestPlans[(string) $tier] ?? null;
            if ($bpTier === null) {
                return null;
            }
            $detailsBlock = null;
            $planName = null;
            if (is_string($bpTier)) {
                $planName = $bpTier;
                $tierData = $calc[$bpTier][$tier] ?? $calc[$bpTier][(string) $tier] ?? null;
                if (!is_array($tierData) || !isset($tierData['all']['details'])) {
                    return null;
                }
                $detailsBlock = json_decode(json_encode($tierData['all']['details']), true);
            } elseif (is_array($bpTier)) {
                $planForLine = null;
                foreach ($orderKeys as $k) {
                    if (array_key_exists($k, $bpTier)) {
                        $planForLine = $bpTier[$k];
                        break;
                    }
                }
                if ($planForLine === null) {
                    foreach (array_keys($bpTier) as $bk) {
                        foreach ($orderKeys as $ok) {
                            if ((string) $bk === (string) $ok) {
                                $planForLine = $bpTier[$bk];
                                break 2;
                            }
                        }
                    }
                }
                if (!is_string($planForLine)) {
                    return null;
                }
                $planName = $planForLine;
                $tierData = $calc[$planForLine][$tier]['individual'] ?? $calc[$planForLine][(string) $tier]['individual'] ?? null;
                if (!is_array($tierData)) {
                    return null;
                }
                $detailsBlock = json_decode(json_encode($tierData), true);
            } else {
                return null;
            }
            $single = null;
            foreach ($orderKeys as $k) {
                if (is_array($detailsBlock) && array_key_exists($k, $detailsBlock)) {
                    $single = $detailsBlock[$k];
                    break;
                }
            }
            if ($single === null && is_array($detailsBlock)) {
                foreach (array_keys($detailsBlock) as $blockKey) {
                    foreach ($orderKeys as $ok) {
                        if ((string) $blockKey === (string) $ok) {
                            $single = $detailsBlock[$blockKey];
                            break 2;
                        }
                    }
                }
            }
            if (!is_array($single)) {
                return null;
            }
            $productTotal = (float) ($single['total'] ?? 0);
            $qty = (int) ($single['qty'] ?? 0);
            $shipment = (float) ($single['shipment'] ?? 0);
            $wps = (float) ($wpsList[$tier - 1] ?? 0);
            if ($wps <= 0) {
                $wps = 1.0;
            }
            $ex = isset($extras[$tier - 1]) ? (float) $extras[$tier - 1] : 0.0;
            if ($qty <= 0) {
                $out[$tier] = [
                    'plan' => $planName,
                    'product_total' => round($productTotal, 3),
                    'shipment_total' => round($shipment, 3),
                    'qty' => 0,
                    'product_unit' => 0.0,
                    'ship_unit' => 0.0,
                    'product_per_kg' => round($productTotal / $wps, 3),
                    'ship_per_kg' => round($shipment / $wps, 3),
                    'total_unit' => 0.0,
                    'premium_pct' => 0.0,
                    'premium_amount' => 0.0,
                    'calc_unit' => 0.0,
                    'final_cost' => 0,
                ];
                continue;
            }
            // Web updatePrices: toFixed(3) on unit inputs
            $productUnit = (float) number_format($productTotal / $qty, 3, '.', '');
            $shipUnit = (float) number_format($shipment / $qty, 3, '.', '');
            $totalUnit = $productUnit + $shipUnit;
            $totalCost = $totalUnit * $qty;
            $pct = getPercentageOfPrice($totalCost);
            if ($pct === null) {
                $pct = 0.0;
            }
            $pct = (float) $pct;
            $totalWithPremium = getPercentagePrice($totalCost, $pct);
            $calcUnit = (float) number_format(($totalWithPremium / $qty) + $ex, 3, '.', '');
            // Web final_cost = parseInt(suggested*qty / wps); suggested defaults to calc here
            $finalCost = (int) ($calcUnit * $qty / $wps);

            $out[$tier] = [
                'plan' => $planName,
                'product_total' => round($productTotal, 3),
                'shipment_total' => round($shipment, 3),
                'qty' => $qty,
                'product_unit' => $productUnit,
                'ship_unit' => $shipUnit,
                'product_per_kg' => round($productTotal / $wps, 3),
                'ship_per_kg' => round($shipment / $wps, 3),
                'total_unit' => round($totalUnit, 3),
                'premium_pct' => $pct,
                'premium_amount' => round($totalWithPremium - $totalCost, 3),
                'calc_unit' => $calcUnit,
                'final_cost' => $finalCost,
            ];
        }

        return $out;
    }

    /**
     * @return array<int,float>
     */
    protected function decodeNumericListForFolding($raw, int $len = 3): array
    {
        $list = [];
        if (is_array($raw)) {
            $list = array_values($raw);
        } elseif (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $list = is_array($decoded) ? array_values($decoded) : [];
        }
        $out = [];
        for ($i = 0; $i < $len; $i++) {
            $v = $list[$i] ?? 0;
            $out[] = is_numeric($v) ? (float) $v : 0.0;
        }

        return $out;
    }

    /**
     * Mirrors query/price_calculator.blade.php: applyBest plan pick → per-line total/qty/shipment → premium band → + extra.
     *
     * @return array<int,float>|null Tiers 1–3 unit calculated price, or null if layout data missing.
     */
    protected function getFoldingCartonLiveCalculatedUnits(UsCustomerOrderLastest $query, UsCustomerOrderLatestDetails $detail): ?array
    {
        $breakdown = $this->getFoldingCartonLiveCostBreakdown($query, $detail);
        if ($breakdown === null) {
            return null;
        }
        $out = [];
        for ($tier = 1; $tier <= 3; $tier++) {
            $out[$tier] = (float) ($breakdown[$tier]['calc_unit'] ?? 0);
        }

        return $out;
    }

    /**
     * Public wrapper for mobile RFQ API — full folding cost rows like web applyBest.
     *
     * @return array<int,array>|null
     */
    public function mobileFoldingLiveCostBreakdown(
        UsCustomerOrderLastest $query,
        UsCustomerOrderLatestDetails $detail
    ): ?array {
        return $this->getFoldingCartonLiveCostBreakdown($query, $detail);
    }

    /**
     * CALC column: folding layout+premium when available; else same as pricing prep (unit_price from shipment_cost2/set_price); else DB actual_cost.
     *
     * @param array<int,float>|null $foldingLayoutCalc tiers 1–3 from getFoldingCartonLiveCalculatedUnits
     * @return array{0: float, 1: float, 2: float}
     */
    protected function getDisplayCalculatedUnitTriplet(UsCustomerOrderLatestDetails $detail, ?array $foldingLayoutCalc): array
    {
        if (
            is_array($foldingLayoutCalc)
            && array_key_exists(1, $foldingLayoutCalc)
            && array_key_exists(2, $foldingLayoutCalc)
            && array_key_exists(3, $foldingLayoutCalc)
        ) {
            return [
                round((float) $foldingLayoutCalc[1], 3),
                round((float) $foldingLayoutCalc[2], 3),
                round((float) $foldingLayoutCalc[3], 3),
            ];
        }
        $up = $detail->unit_price ?? null;
        if (is_array($up)) {
            if (array_key_exists(0, $up) && array_key_exists(1, $up) && array_key_exists(2, $up)) {
                return [
                    round((float) $up[0], 3),
                    round((float) $up[1], 3),
                    round((float) $up[2], 3),
                ];
            }
            // Some paths set 1-based keys (1,2,3)
            if (array_key_exists(1, $up) && array_key_exists(2, $up) && array_key_exists(3, $up)) {
                return [
                    round((float) $up[1], 3),
                    round((float) $up[2], 3),
                    round((float) $up[3], 3),
                ];
            }
            $vals = array_values($up);
            if (count($vals) >= 3) {
                return [
                    round((float) $vals[0], 3),
                    round((float) $vals[1], 3),
                    round((float) $vals[2], 3),
                ];
            }
        }

        return [
            round((float) ($detail->actual_cost1 ?? 0), 3),
            round((float) ($detail->actual_cost2 ?? 0), 3),
            round((float) ($detail->actual_cost3 ?? 0), 3),
        ];
    }

    /**
     * Public wrapper for mobile RFQ API — same Calc column as web calculate-price.
     *
     * @return array{0: float, 1: float, 2: float}
     */
    public function mobileCalculatedUnitTriplet(
        UsCustomerOrderLastest $query,
        UsCustomerOrderLatestDetails $detail,
        bool $foldingLivePricing = false
    ): array {
        $liveCalc = $foldingLivePricing
            ? $this->getFoldingCartonLiveCalculatedUnits($query, $detail)
            : null;

        return $this->getDisplayCalculatedUnitTriplet($detail, $liveCalc);
    }

    /**
     * Calculated unit cost for one detail's specs at an arbitrary qty (in-memory; does not save).
     * Uses folding live calc when available, otherwise set_price / unit_price from shipment prep.
     *
     * @return array{unit_cost: float, source: string, folding_live: bool, error: ?string}|null
     */
    public function calculatedUnitCostAtQty(
        UsCustomerOrderLastest $query,
        UsCustomerOrderLatestDetails $detail,
        int $qty,
        int $tier = 1
    ): ?array {
        $qty = max(1, $qty);
        $tier = max(1, min(3, $tier));

        $query->loadMissing(['order_Detail.all_finishing']);
        $working = null;
        foreach ($query->order_Detail as $row) {
            if ((int) $row->id === (int) $detail->id) {
                $working = $row;
                break;
            }
        }
        if (!$working) {
            return null;
        }

        $qtyColumn = 'sku_qty' . $tier;
        $current = json_decode($working->{$qtyColumn} ?? '[]', true);
        if (!is_array($current) || $current === []) {
            $skuCount = max(1, (int) ($working->no_of_qty ?: 1));
            $current = array_fill(0, $skuCount, 0);
        }

        $count = count($current);
        if ($count <= 1) {
            $distributed = [$qty];
        } else {
            $base = intdiv($qty, $count);
            $remainder = $qty % $count;
            $distributed = array_fill(0, $count, $base);
            for ($i = 0; $i < $remainder; $i++) {
                $distributed[$i]++;
            }
        }
        $working->{$qtyColumn} = json_encode(array_map('intval', $distributed));

        // Avoid division-by-zero in startup_charges when sibling tiers are empty
        foreach ([1, 2, 3] as $t) {
            $col = 'sku_qty' . $t;
            $sum = (int) array_sum(json_decode($working->{$col} ?? '[]', true) ?: []);
            if ($sum < 1) {
                $working->{$col} = json_encode(array_map('intval', $distributed));
            }
        }

        $prep = $this->hydratePricingForQueryProjectModal($query);
        $units = $this->mobileCalculatedUnitTriplet($query, $working, (bool) ($prep['folding_live'] ?? false));
        $unit = round((float) ($units[$tier - 1] ?? 0), 3);
        if ($unit <= 0) {
            return null;
        }

        return [
            'unit_cost' => $unit,
            'source' => !empty($prep['folding_live']) ? 'folding_live' : 'slab',
            'folding_live' => (bool) ($prep['folding_live'] ?? false),
            'error' => $prep['error'] ?? null,
        ];
    }

    /**
     * SUG column: folding plans+extra when set; else unit_cost, or unit_price when costs were blank (same as set_price on pricing load).
     *
     * @param array<int,float>|null $foldingSuggested
     * @return array{0: float, 1: float, 2: float}
     */
    protected function getDisplaySuggestedUnitTriplet(UsCustomerOrderLatestDetails $detail, ?array $foldingSuggested): array
    {
        if (
            is_array($foldingSuggested)
            && array_key_exists(1, $foldingSuggested)
            && array_key_exists(2, $foldingSuggested)
            && array_key_exists(3, $foldingSuggested)
        ) {
            if ((int) $detail->image === 166) {
                return [0.0, 0.0, 0.0];
            }

            return [
                round((float) $foldingSuggested[1], 3),
                round((float) $foldingSuggested[2], 3),
                round((float) $foldingSuggested[3], 3),
            ];
        }
        $u1 = $detail->unit_cost1;
        $u2 = $detail->unit_cost2;
        $u3 = $detail->unit_cost3;
        $missing = ($u1 === null || $u1 === '') && ($u2 === null || $u2 === '') && ($u3 === null || $u3 === '');
        $up = $detail->unit_price ?? null;
        if ($missing && is_array($up) && array_key_exists(0, $up) && array_key_exists(1, $up) && array_key_exists(2, $up)) {
            return [
                round((float) $up[0], 3),
                round((float) $up[1], 3),
                round((float) $up[2], 3),
            ];
        }

        return [
            round((float) ($u1 ?? 0), 3),
            round((float) ($u2 ?? 0), 3),
            round((float) ($u3 ?? 0), 3),
        ];
    }

    /**
     * When plans exist, suggested auto-fill matches blade: previous suggested (stored unit_cost) + extra per tier.
     *
     * @return array<int,float>|null
     */
    protected function getFoldingSuggestedAutoUnits(UsCustomerOrderLatestDetails $detail): ?array
    {
        if (empty($detail->plans)) {
            return null;
        }
        $extraRaw = json_decode($detail->extra_prices ?? 'null', true);
        $extras = is_array($extraRaw) ? $extraRaw : [];
        $out = [];
        for ($tier = 1; $tier <= 3; $tier++) {
            $base = (float) ($detail->{'unit_cost' . $tier} ?? 0);
            $ex = isset($extras[$tier - 1]) ? (float) $extras[$tier - 1] : 0.0;
            $out[$tier] = round($base + $ex, 3);
        }

        return $out;
    }

    /**
     * Lightweight price direction for a query: compares current actual_cost/unit_cost on each detail
     * against the latest quote_versions snapshot. No folding hydration — uses DB-stored values only.
     * Returns: 'higher' | 'lower' | 'mixed' | 'same'
     */
    protected function getQueryPriceDirection(UsCustomerOrderLastest $query): string
    {
        $direction = 'same';

        // Fetch costs directly — the browse eager-load uses a limited select that excludes cost columns
        $detailIds = $query->order_Detail->pluck('id')->toArray();
        if (empty($detailIds)) return 'same';

        $details = DB::table('us_customer_order_latest_details')
            ->whereIn('id', $detailIds)
            ->get(['id', 'actual_cost1', 'actual_cost2', 'actual_cost3', 'unit_cost1', 'unit_cost2', 'unit_cost3']);

        foreach ($details as $detail) {
            try {
                $snap = DB::table('quote_versions')
                    ->where('query_detail_id', $detail->id)
                    ->orderByDesc('id')
                    ->first(['actual_cost1', 'actual_cost2', 'actual_cost3', 'unit_cost1', 'unit_cost2', 'unit_cost3']);
            } catch (\Throwable $e) {
                $snap = null;
            }
            if (!$snap) continue;

            $pairs = [
                [(float)($detail->actual_cost1 ?? 0), (float)($snap->actual_cost1 ?? 0)],
                [(float)($detail->actual_cost2 ?? 0), (float)($snap->actual_cost2 ?? 0)],
                [(float)($detail->actual_cost3 ?? 0), (float)($snap->actual_cost3 ?? 0)],
                [(float)($detail->unit_cost1 ?? 0), (float)($snap->unit_cost1 ?? 0)],
                [(float)($detail->unit_cost2 ?? 0), (float)($snap->unit_cost2 ?? 0)],
                [(float)($detail->unit_cost3 ?? 0), (float)($snap->unit_cost3 ?? 0)],
            ];
            foreach ($pairs as [$cur, $old]) {
                $cur = round($cur, 3);
                $old = round($old, 3);
                if ($cur === $old) continue;
                $tier = $cur > $old ? 'higher' : 'lower';
                if ($direction === 'same') {
                    $direction = $tier;
                } elseif ($direction !== $tier) {
                    return 'mixed';
                }
            }
        }
        return $direction;
    }

    public function getQueryProjectChanges($id)
    {
        $query = UsCustomerOrderLastest::with([
            'order_Detail' => function ($q) {
                $q->orderBy('order_no');
            },
            'order_Detail.category',
            'order_Detail.material',
            'order_Detail.shipmentService',
            'order_Detail.all_finishing_name',
            'order_Detail.all_finishing',
        ])->find($id);

        if (!$query) {
            return response()->json(['status' => 'error', 'message' => 'Query not found']);
        }

        $hydrate = $this->hydratePricingForQueryProjectModal($query);
        $foldingLivePricing = $hydrate['folding_live'];
        $hydrateError = $hydrate['error'];

        $finishBadgesHtml = static function (array $names, $variant) {
            $names = array_values(array_filter(array_map(static function ($n) {
                return trim((string) $n);
            }, $names)));
            if ($names === []) {
                return '<span class="text-muted" style="font-size:11px">—</span>';
            }
            $labelClass = $variant === 'add' ? 'label-success' : 'label-danger';
            $html = '';
            foreach ($names as $name) {
                $html .= '<span class="label ' . $labelClass . '" style="display:inline-block;margin:0 3px 3px 0;font-weight:500;font-size:11px;padding:2px 5px;white-space:normal;text-align:left;line-height:1.25">'
                    . e($name) . '</span>';
            }
            return $html;
        };

        $qtyTripletPlain = static function (array $triplet) {
            return e(implode(' · ', [(int) $triplet[0], (int) $triplet[1], (int) $triplet[2]]));
        };

        $finishesChipsHtml = static function (array $finishesList) {
            if ($finishesList === []) {
                return '<span class="text-muted" style="font-size:11px">—</span>';
            }
            $html = '';
            foreach ($finishesList as $item) {
                $t = trim((string) $item);
                if ($t === '') {
                    continue;
                }
                $html .= '<span class="label label-default" style="display:inline-block;margin:0 3px 3px 0;font-weight:400;font-size:11px;padding:2px 5px;white-space:normal;text-align:left;line-height:1.25">'
                    . e($t) . '</span>';
            }
            return '<div style="max-height:100px;overflow-y:auto;line-height:1.2">' . $html . '</div>';
        };

        $arrowBetween = static function ($oldHtml, $newHtml) {
            return '<span class="text-danger" style="font-variant-numeric:tabular-nums">' . $oldHtml . '</span>'
                . ' <span class="text-muted" style="font-size:12px;padding:0 2px">→</span> '
                . '<span class="text-success" style="font-variant-numeric:tabular-nums">' . $newHtml . '</span>';
        };

        $pricingUrl = url('/admin/us-customer-order-latests/calculate_price/web/' . $id . '/edit');
        $priceSubmitSeparator = str_contains($pricingUrl, '?') ? '&' : '?';
        $priceSubmitUrl = $pricingUrl . $priceSubmitSeparator . 'autosubmit=1&autoclose=1&iframe=1#pricing-submit-area';

        /** One row: T1/T2/T3 as separate spans — har tier ki apni purani value hover pe (sirf is line ka snapshot).
         *  Returns ['html' => string, 'allSame' => bool, 'direction' => 'higher'|'lower'|'same'] */
        $tierPriceSpansHtml = static function (string $lineLabel, $snap, float $v1, float $v2, float $v3, string $kind): array {
            $fmtOne = static function ($v): string {
                return (string) round((float) $v, 3);
            };
            $parts = [];
            $allSame = true;
            $direction = 'same'; // 'higher', 'lower', 'same'
            for ($t = 1; $t <= 3; $t++) {
                $v = [$v1, $v2, $v3][$t - 1];
                $col = $kind === 'calc' ? 'actual_cost' . $t : 'unit_cost' . $t;
                $old = $snap ? ($snap->{$col} ?? null) : null;
                if ($snap === null) {
                    $tip = $lineLabel . ' — T' . $t . ' ' . ($kind === 'calc' ? 'CALC' : 'SUG')
                        . ': isi line ke liye quote_versions snapshot nahi (sirf current dikhta hai).';
                    $allSame = false;
                    $direction = 'higher'; // unknown, treat as changed
                } else {
                    $oldRounded = round((float) $old, 3);
                    $newRounded = round($v, 3);
                    $tip = $oldRounded;
                    if ($oldRounded !== $newRounded) {
                        $allSame = false;
                        if ($direction === 'same') {
                            $direction = $newRounded > $oldRounded ? 'higher' : 'lower';
                        } elseif (
                            ($direction === 'higher' && $newRounded < $oldRounded) ||
                            ($direction === 'lower'  && $newRounded > $oldRounded)
                        ) {
                            $direction = 'mixed';
                        }
                    }
                }
                $parts[] = '<span title="' . e($tip) . '" style="cursor:help;font-variant-numeric:tabular-nums;font-weight:600">'
                    . e($fmtOne($v)) . '</span>';
            }

            return ['html' => implode('<span class="text-muted"> · </span>', $parts), 'allSame' => $allSame, 'direction' => $direction];
        };

        $rowsHtml = '';
        $overallDirection = 'same'; // tracks across all lines: 'higher', 'lower', 'mixed', 'same'
        $mergeDirection = static function (string $current, string $incoming): string {
            if ($current === 'same') return $incoming;
            if ($current === $incoming) return $current;
            return 'mixed';
        };
        foreach ($query->order_Detail as $detail) {
            $changesFinishes = $detail->finishes_changed;
            $changesFinishes = is_string($changesFinishes) ? json_decode($changesFinishes, true) : $changesFinishes;
            if (!is_array($changesFinishes)) {
                $changesFinishes = [];
            }
            $addFinishes = $changesFinishes['add'] ?? [];
            $removeFinishes = $changesFinishes['remove'] ?? [];
            if (!is_array($addFinishes)) {
                $addFinishes = [];
            }
            if (!is_array($removeFinishes)) {
                $removeFinishes = [];
            }

            $finishesList = $detail->all_finishing_name->pluck('name')->filter()->values()->all();
            $finishesList = array_values(array_diff($finishesList, $removeFinishes));

            $orderNo = $detail->order_no;
            $lineLabel = 'Project ' . ($orderNo !== null && $orderNo !== '' ? $orderNo : $detail->id);

            try {
                $snap = DB::table('quote_versions')
                    ->where('query_detail_id', $detail->id)
                    ->orderByDesc('id')
                    ->first([
                        'id',
                        'unit_cost1',
                        'unit_cost2',
                        'unit_cost3',
                        'actual_cost1',
                        'actual_cost2',
                        'actual_cost3',
                    ]);
            } catch (\Throwable $e) {
                $snap = null;
            }

            $liveCalc = $foldingLivePricing ? $this->getFoldingCartonLiveCalculatedUnits($query, $detail) : null;
            $calcTrip = $this->getDisplayCalculatedUnitTriplet($detail, $liveCalc);
            $c1 = $calcTrip[0];
            $c2 = $calcTrip[1];
            $c3 = $calcTrip[2];

            $liveSug = $foldingLivePricing ? $this->getFoldingSuggestedAutoUnits($detail) : null;
            $sugTrip = $this->getDisplaySuggestedUnitTriplet($detail, $liveSug);
            $s1 = $sugTrip[0];
            $s2 = $sugTrip[1];
            $s3 = $sugTrip[2];

            $finishesCell = $finishesChipsHtml($finishesList);
            $addCellHtml = $finishBadgesHtml($addFinishes, 'add');
            $removeCellHtml = $finishBadgesHtml($removeFinishes, 'remove');

            $materialName = optional($detail->material)->product_name;
            $chgMat = $detail->changed_material;
            $materialChanged = is_array($chgMat) && !empty($chgMat['is_changed']) && !empty($chgMat['name']);
            if ($materialChanged) {
                $newMat = $materialName ? e($materialName) : '<span class="text-muted">—</span>';
                $materialCell = '<div style="line-height:1.35;font-size:12px">' . $arrowBetween(e($chgMat['name']), $newMat) . '</div>';
            } else {
                $materialCell = '<span style="font-size:12px;line-height:1.35">' . ($materialName ? e($materialName) : '<span class="text-muted">—</span>') . '</span>';
            }

            $tierSum = static function ($json) {
                $arr = is_string($json) ? json_decode($json, true) : $json;
                return is_array($arr) ? (int) array_sum($arr) : 0;
            };
            $qtyCur = [$tierSum($detail->sku_qty1), $tierSum($detail->sku_qty2), $tierSum($detail->sku_qty3)];
            $qtyOld = $detail->change_qty();
            $qtyOldInt = null;
            if (is_array($qtyOld) && count($qtyOld) === 3) {
                $qtyOldInt = [(int) $qtyOld[0], (int) $qtyOld[1], (int) $qtyOld[2]];
            }
            $qtyChanged = $qtyOldInt !== null
                && $qtyOldInt !== $qtyCur
                && ($qtyOldInt[0] || $qtyOldInt[1] || $qtyOldInt[2]);
            if ($qtyChanged) {
                $qtyCell = '<div class="text-center" style="line-height:1.35;font-size:12px" title="T1 · T2 · T3 tier totals">'
                    . $arrowBetween($qtyTripletPlain($qtyOldInt), $qtyTripletPlain($qtyCur)) . '</div>';
            } else {
                $qtyCell = '<div class="text-center" style="font-size:12px" title="T1 · T2 · T3 tier totals">'
                    . '<span style="font-variant-numeric:tabular-nums;font-weight:600">' . $qtyTripletPlain($qtyCur) . '</span></div>';
            }

            $noSkuCur = (int) ($detail->no_of_qty ?? 0);
            $noSkuOld = (int) $detail->noofsku();
            if ($noSkuOld > 0 && $noSkuOld !== $noSkuCur) {
                $noSkuCell = '<div class="text-center" style="font-size:13px;line-height:1.35">'
                    . $arrowBetween(e((string) $noSkuOld), e((string) $noSkuCur)) . '</div>';
            } else {
                $noSkuCell = '<div class="text-center" style="font-variant-numeric:tabular-nums;font-weight:600;font-size:13px">' . e((string) $noSkuCur) . '</div>';
            }

            $calcResult = $tierPriceSpansHtml($lineLabel, $snap, (float) $c1, (float) $c2, (float) $c3, 'calc');
            $sugResult  = $tierPriceSpansHtml($lineLabel, $snap, (float) $s1, (float) $s2, (float) $s3, 'sug');
            $overallDirection = $mergeDirection($overallDirection, $calcResult['direction']);
            $overallDirection = $mergeDirection($overallDirection, $sugResult['direction']);
            $dirToColor = static function (string $dir): string {
                if ($dir === 'higher' || $dir === 'mixed') return '#c9302c'; // red
                if ($dir === 'lower') return '#1a7f37';                       // green
                return '#333';                                                 // same = black
            };
            $calcColor  = $dirToColor($calcResult['direction']);
            $sugColor   = $dirToColor($sugResult['direction']);
            $pricesCell = '<div style="text-align:center;font-size:11px;line-height:1.45">'
                . '<div><span class="text-muted" style="font-size:9px;font-weight:600">CALC</span><br>'
                . '<span style="color:' . $calcColor . '">' . $calcResult['html'] . '</span></div>'
                . '<div style="margin-top:5px"><span class="text-muted" style="font-size:9px;font-weight:600">SUG</span><br>'
                . '<span style="color:' . $sugColor . '">' . $sugResult['html'] . '</span></div>'
                . '</div>';

            $rowsHtml .= '<tr style="vertical-align:top">'
                . '<td class="text-center" style="vertical-align:middle;width:1%;white-space:nowrap"><span class="label label-primary" style="font-size:10px;padding:4px 6px">'
                . e($lineLabel) . '</span></td>'
                . '<td style="vertical-align:middle;min-width:120px;max-width:220px">' . $materialCell . '</td>'
                . '<td style="vertical-align:middle;min-width:96px">' . $qtyCell . '</td>'
                . '<td style="vertical-align:middle;min-width:72px">' . $noSkuCell . '</td>'
                . '<td class="text-center" style="vertical-align:middle;min-width:100px;max-width:130px">' . $pricesCell . '</td>'
                . '<td style="vertical-align:top;min-width:140px;max-width:280px">' . $finishesCell . '</td>'
                . '<td style="vertical-align:top;min-width:100px;max-width:200px">' . $addCellHtml . '</td>'
                . '<td style="vertical-align:top;min-width:100px;max-width:200px">' . $removeCellHtml . '</td>'
                . '</tr>';
        }

        if ($rowsHtml === '') {
            $tableHtml = '<p class="text-muted">No lines found for this query.</p>';
        } else {
            $tableHtml = '<div class="query-project-changes-wrap" style="margin:0">'
                . ($hydrateError !== null
                    ? '<p class="text-warning" style="font-size:11px;margin:0 0 6px 0">' . e($hydrateError) . ' — Calc falls back to saved DB.</p>'
                    : '')
                . ($hydrateError === null
                    ? ($foldingLivePricing
                        ? '<p class="text-muted" style="font-size:10px;margin:0 0 6px 0">Folding carton: Calc uses layout + premium + extra (same as Open pricing).</p>'
                        : '<p class="text-muted" style="font-size:10px;margin:0 0 6px 0">Mylor, rigid cartons, labels, etc.: Calc uses refreshed unit_price (product + shipment + startup), same server path as Open pricing.</p>')
                    : '')
                . '<p class="text-muted" style="font-size:11px;margin:0 0 8px 0;line-height:1.4">'
                . '<span class="text-danger">Red</span> → <span class="text-success">green</span> = changed since last quote (status 4). '
                . 'Hover <strong>Qty</strong> for tier order (T1·T2·T3). Under Calc/Sug, hover <strong>each number</strong> (T1, T2, T3) for <strong>that tier only</strong> old value from this line’s snapshot — tiers are not mixed.</p>'
                . '<div class="table-responsive" style="border:1px solid #ddd;border-radius:4px;overflow:hidden">'
                . '<table class="table table-bordered table-striped table-hover" style="margin-bottom:0;font-size:12px">'
                . '<thead>'
                . '<tr style="background:#eee;font-weight:700;color:#333">'
                . '<th class="text-center" style="padding:8px 6px;border-bottom:1px solid #ccc">Line</th>'
                . '<th style="padding:8px 6px;border-bottom:1px solid #ccc">Material</th>'
                . '<th class="text-center" style="padding:8px 6px;border-bottom:1px solid #ccc" title="Total qty per tier: T1, T2, T3">Qty</th>'
                . '<th class="text-center" style="padding:8px 6px;border-bottom:1px solid #ccc">SKU#</th>'
                . '<th class="text-center" style="padding:8px 6px;border-bottom:1px solid #ccc" title="actual_cost vs unit_cost, T1·T2·T3">Calc / Sug<br><span class="text-muted" style="font-weight:400;font-size:10px">$/unit</span></th>'
                . '<th style="padding:8px 6px;border-bottom:1px solid #ccc">Finishes</th>'
                . '<th style="padding:8px 6px;border-bottom:1px solid #ccc">Add</th>'
                . '<th style="padding:8px 6px;border-bottom:1px solid #ccc">Remove</th>'
                . '</tr></thead>'
                . '<tbody>' . $rowsHtml . '</tbody>'
                . '</table></div></div>';
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'heading' => $query->order_ref,
                'table_html' => $tableHtml,
                'pricing_url' => $pricingUrl,
                'price_submit_url' => $priceSubmitUrl,
                'price_direction' => $overallDirection, // 'higher', 'lower', 'same', 'mixed'
            ],
        ]);
    }

    public function otherPrices($id)
    {
        if (!checkUserRoles("it_department", "third-party-prices")) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "You are not authorized to update the other prices"]);
        }
        $order_taking = UsCustomerOrderLastest::find($id);
        if (!$order_taking) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Query not found"]);
        }
        if ($order_taking->status_order > 3) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Quote is already proceed"]);
        }
        $tags = json_decode($order_taking->tag_names);
        if (!$tags || !in_array(getThirdPartyTagName(), $tags)) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Query is not sent to third party"]);
        }
        $order_taking->revision_comments = loadQueryRevisionComments($id);
        $customers = DB::table('customers')->select('id', 'name', 'company_name')->where('id', $order_taking->customer_id)->get();
        $sale_represents = User::select('id', 'name')->where('id', $order_taking->sale_representative_id)->get();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();

        $this->weight_calculate($order_taking);
        $this->shipment_cost2($order_taking);

        $rate_suggest = [];
        $device = $device ?? null;

        $countries = \App\CountrySource::get();
        return view('vendor.voyager.us_customer_order_leatest.other-prices', compact('ups_shipment_services', 'device', 'order_taking', 'customers', 'sale_represents', 'rate_suggest', 'countries'));
    }

    public function otherPricesUpdate(Request $request, $id)
    {
        if (!checkUserRoles("it_department", "third-party-prices")) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "You are not authorized to update the other prices"]);
        }
        $order_taking = UsCustomerOrderLastest::find($id);
        if (!$order_taking) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Query not found"]);
        }
        if ($order_taking->status_order > 3) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Quote is already proceed"]);
        }
        $tags = json_decode($order_taking->tag_names) ?? [];
        $thirdPartyTag = getThirdPartyTagName();
        if (!in_array($thirdPartyTag, $tags)) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Query is already sent to third party"]);
        }
        $order_taking->order_Detail->each(function ($detail) use ($request) {
            if (checkUserRoles("developer")) {
                $detail->product_cost = json_encode($request->product_cost[$detail->id]);
                $detail->save();
            } else {
                $detail->unit_cost1 = $request->unit_cost[$detail->id][0];
                $detail->unit_cost2 = $request->unit_cost[$detail->id][1];
                $detail->unit_cost3 = $request->unit_cost[$detail->id][2];
            }
            $detail->save();
        });

        // remove third party tag from tags
        $tags = array_diff($tags, [$thirdPartyTag]);
        $order_taking->tag_names = $tags ? json_encode($tags) : null;
        $order_taking->save();
        return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "success", "message" => "Query updated successfully"]);
    }

    public function gravureChecking($id)
    {
        if (!checkUserRoles("it_department", "developer", "gravure-checking")) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "You are not authorized to access Gravure Checking"]);
        }
        $order_taking = UsCustomerOrderLastest::find($id);
        if (!$order_taking) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Query not found"]);
        }
        $tags = json_decode($order_taking->tag_names);
        if (!$tags || !in_array("Send for Gravure Checking", $tags)) {
            return redirect(url("admin/us-customer-order-latests"))->with(["alert-type" => "error", "message" => "Query is not sent for Gravure Checking"]);
        }
        $order_taking->revision_comments = loadQueryRevisionComments($id);
        $customers = DB::table('customers')->select('id', 'name', 'company_name')->where('id', $order_taking->customer_id)->get();
        $sale_represents = User::select('id', 'name')->where('id', $order_taking->sale_representative_id)->get();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();

        $this->weight_calculate($order_taking);
        $this->shipment_cost2($order_taking);

        $rate_suggest = [];
        $device = $device ?? null;

        $countries = \App\CountrySource::get();
        return view('vendor.voyager.us_customer_order_leatest.gravure-checking', compact('ups_shipment_services', 'device', 'order_taking', 'customers', 'sale_represents', 'rate_suggest', 'countries'));
    }

    public function sendForGravureChecking($id)
    {
        try {
            $query = UsCustomerOrderLastest::find($id);
            if (!$query) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Query not found'
                ], 404);
            }
            $tagNames = sendQueryForGravureChecking($query);
            if ($tagNames['status'] == 'success' && @$tagNames['tags']) {
                $query->tag_names = $tagNames['tags'];
                $query->save();
                return response()->json([
                    'status' => 'success',
                    'message' => 'Query sent for Gravure Checking successfully'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function savePrintOnGravure(Request $request, $id)
    {

        DB::beginTransaction();
        try {
            $order_taking = UsCustomerOrderLastest::find($id);
            if (!$order_taking) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Query not found']);
            }

            if (!checkUserRoles("it_department", "developer", "gravure-checking")) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'You are not authorized to perform this action']);
            }
            foreach ($order_taking->order_Detail as $detail) {
                $detail->print_machine = json_encode($request->print_machine[$detail->id]);
                $detail->save();
            }
            $tags = json_decode($order_taking->tag_names);
            $tags = array_diff($tags, ["Send for Gravure Checking"]);
            $order_taking->tag_names = $tags ? json_encode($tags) : null;
            $order_taking->save();
            DB::commit();

            return redirect(url("admin/us-customer-order-latests"))->with(['alert-type' => 'success', 'message' => 'Print On Gravure saved successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with(['alert-type' => 'error', 'message' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    public function sendToThirdPartyNotification($queryId)
    {
        $query = UsCustomerOrderLastest::find($queryId);
        if (!$query) {
            return response()->json(['status' => 'error', 'message' => 'Query not found']);
        }
        $responseTags = sendQueryToThirdParty($query);
        return response()->json($responseTags);
    }
    public function getCounts(Request $request)
    {
        $status = $request->status ?? null;
        if ($status) {
            $counts = UsCustomerOrderLastest::where('status_order', $status)->count();
        } else {
            $counts = UsCustomerOrderLastest::count();
        }
        return response()->json(['status' => 'success', 'data' => $counts]);
    }

    public function getUntaggedQuotesCount()
    {
        if (!checkUserRoles('sales')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $userId = Auth::id();
        $count = cache()->remember('untagged_quotes_count_' . $userId, now()->addMinutes(15), function () use ($userId) {
            return UsCustomerOrderLastest::query()
                ->where('status_order', 4)
                ->where(function ($q) {
                    $q->whereNull('tag')->orWhere('tag', '')->orWhere('tag', 0);
                })
                ->where('sale_representative_id', $userId)
                ->whereNotNull('quote_date')
                ->where('quote_date', '>=', Carbon::now()->subMonths(2)->startOfDay())
                ->count();
        });

        return response()->json(['status' => 'success', 'count' => $count])
            ->header('Cache-Control', 'private, no-store');
    }

    public function storeTurnaroundTime(Request $request)
    {
        if (!checkUserRoles('admin')) {
            return response()->json(['success' => false, 'message' => 'Only admins can add turnaround times.'], 403);
        }

        $data = $request->validate([
            'shipment_service_id' => 'required|integer|exists:ups_shipment_services,id',
            'from' => 'required|integer|min:1',
            'to' => 'required|integer|min:1|gt:from',
            'term' => 'required|in:Business Days,Weeks',
        ]);

        $text = $data['from'] . ' - ' . $data['to'] . ' ' . $data['term'];

        $exists = TurnaroundTime::query()
            ->where('shipment_service_id', $data['shipment_service_id'])
            ->where('text', $text)
            ->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'This turnaround time already exists for the selected shipment service.',
            ], 422);
        }

        $row = TurnaroundTime::create([
            'shipment_service_id' => $data['shipment_service_id'],
            'type' => 'shipment',
            'text' => $text,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Turnaround time saved.',
            'data' => [
                'id' => $row->id,
                'shipment_service_id' => (int) $row->shipment_service_id,
                'text' => $row->text,
            ],
        ]);
    }

    private function getTurnaroundTimesByService(): array
    {
        return TurnaroundTime::query()
            ->orderBy('id')
            ->get()
            ->groupBy('shipment_service_id')
            ->map(fn($items) => $items->pluck('text')->values()->all())
            ->toArray();
    }

    /**
     * Resolve unique reprint approval groups from selected faults.
     * Sale Represent -> sale rep self
     * DieLine / Designer -> aceeli.design@print247.us
     * Production / Logistics / Shipping -> LOGISTICS_MANAGER_EMAIL
     */
    private function resolveReprintApprovalGroups(UsCustomerOrderLastest $orderTaking, array $faults): array
    {
        $designManagerEmail = 'aceeli.design@print247.us';
        $logisticsManagerEmail = LOGISTICS_MANAGER_EMAIL;
        $logisticsManagerEmail = $designManagerEmail = "elijames.it@print247.us";
        $groups = [];
        $faults = array_values(array_unique(array_filter($faults)));

        if (in_array('Sale Represent', $faults, true)) {
            $saleRepId = (int) ($orderTaking->sale_representative_id ?? 0);
            $saleRep = $saleRepId > 0 ? User::find($saleRepId) : null;
            $saleRep = User::find(43);
            if ($saleRep) {
                $groups['sale_represent'] = [
                    'group' => 'sale_represent',
                    'label' => 'Sale Represent',
                    'faults' => array_values(array_intersect($faults, ['Sale Represent'])),
                    'approver' => $saleRep,
                ];
            }
        }

        $designFaults = array_values(array_intersect($faults, ['DieLine', 'Designer']));
        if (!empty($designFaults)) {
            $designUser = User::where('email', $designManagerEmail)->first();
            if ($designUser) {
                $groups['design'] = [
                    'group' => 'design',
                    'label' => 'DieLine / Designer',
                    'faults' => $designFaults,
                    'approver' => $designUser,
                ];
            }
        }

        $logisticsFaults = array_values(array_intersect($faults, ['Production', 'Logistics', 'Shipping']));
        if (!empty($logisticsFaults)) {
            $logisticsUser = User::where('email', $logisticsManagerEmail)->first();
            if ($logisticsUser) {
                $groups['logistics'] = [
                    'group' => 'logistics',
                    'label' => 'Production / Logistics / Shipping',
                    'faults' => $logisticsFaults,
                    'approver' => $logisticsUser,
                ];
            }
        }

        return $groups;
    }

    private function cancelPendingReprintApprovals(int $queryId, ?array $exceptGroups = null): void
    {

        $query = PendingApproval::query()
            ->where('module', 'query')
            ->where('module_id', $queryId)
            ->where('is_reprint_approval', 1)
            ->where('status', 0);

        if (is_array($exceptGroups)) {
            if (empty($exceptGroups)) {
                // No active groups: close all pending reprint approvals.
            } else {
                $query->where(function ($q) use ($exceptGroups) {
                    $q->whereNull('reprint_fault_group')
                        ->orWhereNotIn('reprint_fault_group', $exceptGroups);
                });
            }
        }

        $query->update([
            'status' => 1,
            'action_by' => Auth::id(),
        ]);
    }

    /**
     * Create missing reprint PendingApproval rows for newly required persons.
     * Keeps previous approved records so reverse+resubmit only asks for new groups.
     *
     * @return array{all_approved:bool,message:string,pending_groups:array,created:int}
     */
    private function syncReprintApprovals(UsCustomerOrderLastest $orderTaking): array
    {
        $faults = json_decode($orderTaking->reprint_faults ?? '[]', true);
        if (!is_array($faults)) {
            $faults = [];
        }

        $groups = $this->resolveReprintApprovalGroups($orderTaking, $faults);
        $missing = [];
        if (in_array('Sale Represent', $faults, true) && empty($groups['sale_represent'])) {
            $missing[] = 'Sale Represent (sale representative user not found)';
        }
        $needsDesign = (bool) array_intersect($faults, ['DieLine', 'Designer']);
        if ($needsDesign && empty($groups['design'])) {
            $missing[] = 'DieLine/Designer (user aceeli.design@print247.us not found)';
        }
        $needsLogistics = (bool) array_intersect($faults, ['Production', 'Logistics', 'Shipping']);
        if ($needsLogistics && empty($groups['logistics'])) {
            $missing[] = 'Production/Logistics/Shipping (user ' . LOGISTICS_MANAGER_EMAIL . ' not found)';
        }
        if (!empty($missing)) {
            $this->setReprintHold($orderTaking, true);

            return [
                'all_approved' => false,
                'message' => 'Cannot create reprint approvals: ' . implode('; ', $missing),
                'pending_groups' => $missing,
                'created' => 0,
            ];
        }

        $groupKeys = array_keys($groups);

        // Close pending approvals for fault groups that are no longer selected.
        $this->cancelPendingReprintApprovals((int) $orderTaking->id, $groupKeys);

        if (empty($groups)) {
            $this->setReprintHold($orderTaking, false);

            return [
                'all_approved' => true,
                'message' => 'No reprint fault approval required.',
                'pending_groups' => [],
                'created' => 0,
            ];
        }

        $existing = PendingApproval::query()
            ->where('module', 'query')
            ->where('module_id', $orderTaking->id)
            ->where('is_reprint_approval', 1)
            ->whereIn('reprint_fault_group', $groupKeys)
            ->orderByDesc('id')
            ->get()
            ->groupBy('reprint_fault_group');

        $created = 0;
        $pendingLabels = [];
        $jobNames = $orderTaking->order_Detail
            ? $orderTaking->order_Detail->pluck('job_name')->filter()->values()->all()
            : [];
        $moduleRef = ($orderTaking->order_ref ?: ('Query #' . $orderTaking->id))
            . ($jobNames ? ' - ' . implode(', ', $jobNames) : '');

        // dd($groups);

        foreach ($groups as $groupKey => $group) {
            $rows = $existing->get($groupKey) ?? collect();
            $approved = $rows->firstWhere('status', 2);
            $pending = $rows->firstWhere('status', 0);

            if ($approved) {
                continue;
            }

            if ($pending) {
                $pendingLabels[] = $group['label'] . ' (' . ($group['approver']->name ?? $group['approver']->email) . ')';
                continue;
            }

            /** @var User $approver */
            $approver = $group['approver'];
            $approval = new PendingApproval();
            $approval->module = 'query';
            $approval->module_id = $orderTaking->id;
            $approval->module_ref_no = $moduleRef;
            $approval->user_id = Auth::id() ?: (int) $orderTaking->sale_representative_id;
            $approval->status_name = 'Reprint Approval';
            $approval->is_reprint_approval = 1;
            $approval->reprint_fault_group = $groupKey;
            $approval->reprint_faults = json_encode($group['faults']);
            $approval->approver_user_id = (int) $approver->id;
            $approval->status = 0;
            $approval->comments = trim(
                'Reprint faults: ' . implode(', ', $group['faults'])
                    . "\n"
                    . (string) ($orderTaking->reprint_reason ?? '')
            );
            $approval->request_url = '/admin/us-customer-order-latests/' . $orderTaking->id . '/approve-reprint-fault';
            $approval->request_method = 'POST';
            $approval->request_payload = json_encode([
                'pending_approval_id' => null,
                'reprint_fault_group' => $groupKey,
                'comments' => '',
            ]);
            $approval->customer_id = $orderTaking->customer_id;
            $approval->approval_roles = 'admin';
            $approval->approval_sequence = json_encode(['admin']);
            $approval->current_step = 0;
            $approval->save();

            // Store self id in payload so approve UI posts it back.
            $approval->request_payload = json_encode([
                'pending_approval_id' => $approval->id,
                'reprint_fault_group' => $groupKey,
                'comments' => '',
            ]);
            $approval->save();

            $created++;
            $pendingLabels[] = $group['label'] . ' (' . ($approver->name ?: $approver->email) . ')';
        }

        $allApproved = empty($pendingLabels);
        $this->setReprintHold($orderTaking, !$allApproved);

        return [
            'all_approved' => $allApproved,
            'message' => $allApproved
                ? 'All reprint approvals are complete.'
                : ('Pending from: ' . implode(', ', $pendingLabels)),
            'pending_groups' => $pendingLabels,
            'created' => $created,
        ];
    }

    private function setReprintHold(UsCustomerOrderLastest $orderTaking, bool $hold): void
    {
        $value = $hold ? 1 : 0;
        if ((int) ($orderTaking->reprint_hold ?? 0) === $value) {
            return;
        }

        $orderTaking->reprint_hold = $value;
        $orderTaking->save();
    }

    public function approveReprintFault(Request $request, $id)
    {
        $orderTaking = UsCustomerOrderLastest::find($id);
        if (!$orderTaking) {
            return response()->json(['status' => 'error', 'message' => 'Query not found']);
        }

        $approvalId = (int) $request->input('pending_approval_id', 0);
        $approval = PendingApproval::query()
            ->whereKey($approvalId)
            ->where('module', 'query')
            ->where('module_id', $orderTaking->id)
            ->where('is_reprint_approval', 1)
            ->first();

        if (!$approval) {
            return response()->json(['status' => 'error', 'message' => 'Reprint approval record not found']);
        }

        if ((int) $approval->status !== 0) {
            return response()->json(['status' => 'error', 'message' => 'Reprint approval is already processed']);
        }

        $user = Auth::user();
        $isAssignedApprover = $user && (int) $approval->approver_user_id === (int) $user->id;
        if (!$isAssignedApprover && !checkUserRoles('admin')) {
            return response()->json(['status' => 'error', 'message' => 'You are not authorized to approve this reprint fault']);
        }

        $comments = trim((string) $request->input('comments', ''));
        if ($comments === '') {
            return response()->json(['status' => 'error', 'message' => 'Comments are required for reprint approval']);
        }

        $approval->approver_comments = $comments;
        $approval->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Reprint fault approval comments saved',
        ]);
    }

    /**
     * After a reprint approval is marked approved, clear reprint_hold
     * only when every required fault-group approval is approved.
     */
    public function finalizeReprintApprovalsIfReady(PendingApproval $approval): array
    {
        if (!(int) $approval->is_reprint_approval || $approval->module !== 'query') {
            return ['cleared' => false, 'message' => 'Not a reprint approval'];
        }

        $orderTaking = UsCustomerOrderLastest::find($approval->module_id);
        if (!$orderTaking || (int) $orderTaking->tags !== 1) {
            return ['cleared' => false, 'message' => 'Query is not a reprint'];
        }

        $sync = $this->syncReprintApprovals($orderTaking);
        if (!$sync['all_approved']) {
            $this->setReprintHold($orderTaking, true);

            return ['cleared' => false, 'message' => $sync['message']];
        }

        $this->setReprintHold($orderTaking, false);

        return ['cleared' => true, 'message' => 'All reprint approvals complete. Reprint hold cleared.'];
    }
}
