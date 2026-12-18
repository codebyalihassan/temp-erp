<?php

namespace App\Http\Controllers;

use App\CommercialOrder;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\Http\Controllers\UsCustomers\UsOrderPackingListController;
use App\Models\ActiveScope;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderMaterial;
use App\Models\UsOrderPackingList;
use App\Pdf;
use App\Project;
use App\Services\Zoho\ZohoEstimateService;
use App\Services\Zoho\ZohoInvoiceService;
use App\Services\Zoho\ZohoProjectService;
use App\Traits\CommercialOrderTrait;
use App\UpsShipmentService;
use App\UserUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\UsCustomerOrder;

class ProjectController extends Controller
{
    use CommercialOrderTrait;

    public function index(Request $request)
    {
        $columns = ["representative", "project_name", "customer", "project_no", "po_no", "amount", "actions"];
        return view('vendor.voyager.projects.browse', compact('columns'));
    }

    /**
     * Get projects data for DataTable
     */
    public function getProjectsDataTable(Request $request)
    {
        $user = Auth::user();
        $userIds = [];

        if ($user->hasRole('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;

        // select() must come before withCount(), otherwise the count column is dropped.
        $query = Project::query()
            ->select('id', 'serial', 'project_name', 'project_no', 'po_no', 'amount', 'user_id', 'customer_id', 'created_at')
            ->with([
                'user' => function ($query) {
                    $query->withoutGlobalScope(ActiveScope::class)
                        ->select('id', 'name', 'color', 'whatsapp');
                },
                'customer' => function ($query) {
                    $query->withoutGlobalScope('is_dispute')
                        ->without('customer_ship_to')
                        ->select('id', 'company_name', 'name', 'zoho_ref_id', 'is_dispute', 'status_active');
                },
            ])
            ->withCount(['zohoCustomers as zoho_customers_count']);

        // Apply user role filtering
        if (checkUserRoles('sales', 'sale-head')) {
            $query->whereIn('user_id', $userIds);
        }
        // Get total records count
        $totalRecords = (clone $query)->count();


        // Apply search functionality
        if ($request->filled('search.value')) {
            $searchValue = $request->input('search.value');
            $query->where(function ($q) use ($searchValue) {
                $q->where('project_name', 'LIKE', "%{$searchValue}%")
                    ->orWhere('project_no', 'LIKE', "%{$searchValue}%")
                    ->orWhere('po_no', 'LIKE', "%{$searchValue}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($searchValue) {
                        $customerQuery->where('company_name', 'LIKE', "%{$searchValue}%");
                    })
                    ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                        $userQuery->where('name', 'LIKE', "%{$searchValue}%");
                    });
            });
        }

        $filteredRecords = (clone $query)->count();


        // Apply ordering
        $orderColumn = $request->input('order.0.column', 0);
        $orderDirection = $request->input('order.0.dir', 'desc');


        $columns = ['id', 'user_id', 'project_name', 'customer_id', 'project_no', 'po_no', 'amount'];
        if (isset($columns[$orderColumn])) {
            $query->orderBy($columns[$orderColumn], $orderDirection);
        } else {
            $query->orderBy('id', 'desc');
        }

        // Apply pagination
        $start = $request->input('start', 0);
        $length = $request->input('length', 25);
        $projects = $query->skip($start)->take($length)->get();

        // Prepare data for DataTable
        $data = [];
        foreach ($projects as $project) {
            // View is available only when exactly 1 matched Zoho customer exists.
            $isCustomerNotAvailable = (int) ($project->zoho_customers_count ?? 0) !== 1;
            $message = '';
            if ($isCustomerNotAvailable) {
                if (!$project->customer_id) {
                    $message = 'Customer is not selected in CRM Project';
                } elseif (!$project->customer) {
                    $message = 'Customer not sync from CRM';
                } elseif ((int) ($project->customer->status_active ?? 0) === 0) {
                    $message = 'Customer is not active';
                } elseif ((int) ($project->customer->is_dispute ?? 0) === 1) {
                    $message = "Customer's Email or Phone already exist";
                }
                if ($message !== '') {
                    $message = "<br><span style='color: red;'>" . $message . '</span>';
                }
            }
            $data[] = [
                // 'id' => $project->id,
                'representative' => $this->getProjectRepresentative($project),
                'project_name' => $project->project_name,
                'customer' => ($project->customer
                    ? (checkUserRoles('developer') ? "{$project->customer->id} - " : '') . $project->customer->name
                    : 'N/A') . $message,
                'project_no' => $project->project_no,
                'po_no' => $project->po_no,
                'amount' => number_format($project->amount, 2),
                // 'created_at' => $project->created_at->format('Y-m-d H:i:s'),
                'actions' => $this->getProjectActionButtons($project)
            ];
        }

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data
        ]);
    }

    /**
     * Get project representative display HTML
     */
    private function getProjectRepresentative($project)
    {
        return getUserProfileIcon($project->user);
    }

    /**
     * Get project action buttons HTML
     */
    private function getProjectActionButtons($project)
    {
        $buttons = '';
        if ($project->zoho_customers_count == 1) {
            $buttons .= "<a href='" . url("admin/projects/{$project->serial}") . "' class='btn btn-warning btn-sm' style='margin-right: 0;'>";
            $buttons .= "<span class='voyager-eye'></span> View";
            $buttons .= "</a>";
        }

        return $buttons;
    }

    public function show(Request $request, $serial)
    {
        $project = Project::where("serial", $serial)->first();

        if(!$project){
            return redirect(url("admin/projects"))->with(['message' => 'Project Not Found', 'alert-type' => 'error']);
        }
        if(!$project->customer){
            return redirect(url("admin/projects"))->with(['message' => 'Customer Not Found', 'alert-type' => 'error']);
        }

        if(!hasRecordEditAccess($project->user_id, $project->customer)){
            return redirect(url("admin/projects"))->with(['message' => 'You are not authorized to view this project', 'alert-type' => 'error']);
        }

        if ($project->customer->erp_update == 0) {
            return redirect('https://erp.print247.us/admin/us-customers/' . $project->customer->id . '/customer_edit?project=' . $serial)
                ->with(['message' => 'Please Confirm this Customers', 'alert-type' => 'success']);
        }

        $user = Auth::user();
        $customer_id = $project->customer->id;
        if ($user->hasRole('sale-head')) {
            $userids = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
            $userids[] = $user->id;
        } elseif (!$user->hasRole('admin') && $project->user_id != $user->id) {
            return redirect(url("admin/projects"));
        }
        $query_ids = DB::table("us_customer_order_latests")->where("project_id", $project->id)->pluck("id")->toArray();
        $commercials_ids = DB::table("commercial_orders")->where("project_id", $project->id)->pluck("id")->toArray();

        $queries = UsCustomerOrderLastest::with("sale_represent", "order_Detail", "customer")
            //            ->where("status_order", "!=", 5)
            ->whereIn("id", $query_ids)->orderBy("id", "DESC");
        if (!checkUserRoles("admin", "supervisor")) {
            $queries->where("sale_representative_id", $user->id);
        }

        $queries = $queries->get();

        $commercials = CommercialOrder::select('*', DB::raw('true as is_commercial,status as status_order,date as job_date'))
            ->with("sale_represent", "order_Detail", "customer")
            //                ->where("status", "!=", 5)
            ->whereIn("id", $commercials_ids)
            ->orderBy("id", "DESC")
            ->get();
        $queries = $queries->merge($commercials);


        $queriesGroupBy = (clone $queries)->groupBy("status_order");
        $queryStatuses = ["created", "processing", "pending_manger", "pending_ceo", "quote_created", "estimate", "cancel"];

        $updatedQueries = [];
        foreach ($queriesGroupBy as $key => $query) {
            $updatedQueries[$queryStatuses[$key]] = $query;
        }

        $updatedQueries["all"] = $queries;
        $statuses_All["query"] = $updatedQueries;

        $estimateStatuses = ["pending", "cancel", "approved"];
        $estimates = UsEstimateInvoice::with("estimate_detail", "querymain", "customer")->whereIn("po_num", $query_ids)->whereNotIn("status", [3, 4])->get();
        $groupByEstimates = (clone $estimates)->groupBy("status");
        $updatedEstimates = [];
        foreach ($groupByEstimates as $key => $estimate) {
            $updatedEstimates[$estimateStatuses[$key]] = $estimate;
        }
        $updatedEstimates["all"] = $estimates;
        $statuses_All["estimate"] = $updatedEstimates;

        $invoiceStatuses = ["pending", "approved", "", "", ""];
        $invoices = Invoice::with("estimate_detail", "querymain", "customer")->whereIn("po_num", $query_ids)->whereIn("inv_status", [0, 1, 4])->get();
        $groupByInvoices = (clone $invoices)->groupBy("inv_status");
        $updatedInvoices = [];
        foreach ($groupByInvoices as $key => $invoice) {
            $updatedInvoices[$invoiceStatuses[$key]] = $invoice;
        }
        $updatedInvoices["all"] = $invoices;
        $statuses_All["invoice"] = $updatedInvoices;

        $orderStatuses = ["pending", "", "", "completed"];
        $invoice_detail_ids = [];
        foreach ($invoices as $invoice) {
            $invoice_detail_ids = array_merge($invoice_detail_ids, $invoice->estimate_detail->pluck("id")->toArray());
        }
        $orders = UsCustomerOrder::with("sale_represent", "shareApprove", "inv_detail.invoice_main.querymain", "order_takingDetail")->whereIn("invoice_detail_id", $invoice_detail_ids)->whereIn("new_status", [0, 3])->get();
        $groupByOrders = (clone $orders)->groupBy("new_status");
        $updatedOrders = [];
        foreach ($groupByOrders as $key => $order) {
            $updatedOrders[$orderStatuses[$key]] = $order;
        }
        $updatedOrders["all"] = $orders;
        $statuses_All["order"] = $updatedOrders;
        //        if (is_dev()) {


        $packingListStatuses = ["pending", "pending_manager", "rejected", "approve", "gate_out_clear"];
        $orderIds = $orders->pluck("id")->toArray();
        $packing_lists = UsOrderPackingList::with("packingDetail")->where(function ($query) use ($orderIds) {
            if (count($orderIds)) {
                foreach ($orderIds as $order_id) {
                    $query->orWhere('order_id', 'LIKE', "%$order_id%");
                }
            } else {
                $query->where('id', 0);
            }
        })->get();
        $groupByPackingLists = (clone $packing_lists)->groupBy("inv_status");
        $updatedPackingList = [];
        if ($packing_lists->count()) {
            foreach ($groupByPackingLists as $key => $packing_list) {
                if (array_key_exists($key, $packingListStatuses)) {
                    $updatedPackingList[$packingListStatuses[$key]] = $packing_list;
                } else {
                    ddWithUserId(43, $packingListStatuses, $key, $groupByPackingLists);
                }
            }
        }
        $updatedPackingList["all"] = $packing_lists;
        $statuses_All["packing_list"] = $updatedPackingList;
        //        }

        $customer_ids_of_Sir_Haroon = DB::table("customers")->where("sale_representative", 19)->pluck("id")->toArray();

        $queryStatusForDuplicateQuery = [4,5];
        if (checkUserRoles("developer")) {
            $queryStatusForDuplicateQuery = range(0, 5);
        }

        $duplicateQueries = UsCustomerOrderLastest::with("order_Detail")
            //            ->where("status_order", 5)
            ->whereIn("status_order", $queryStatusForDuplicateQuery)
            ->where("customer_id", $customer_id)
            ->where("created_at", '>', "2024-08-01 00:00:00")
            ->orderBy("id", "DESC")->get();

        $duplicateCommercials = CommercialOrder::select('*', DB::raw('true as is_commercial'))
            ->with("order_Detail")->whereIn("status", $queryStatusForDuplicateQuery)
            ->where("customer_id", $customer_id)
            ->orderBy("id", "DESC")
            ->get();
        $duplicateQueries = $duplicateQueries->merge($duplicateCommercials);

        $bannersAndOthersQueries = $commercialQueries = $onlyQueries = [];

        $dateOfLiveNewCalculation = date("2024-08-01");
        foreach ($duplicateQueries as $query) {
            $isCommercial = isset($query->is_commercial);
            $column = $isCommercial ? "project_name" : "job_name";
            $jobNames = implode(", ", $query->order_Detail->pluck($column)->toArray());
            $jobNames = strlen($jobNames) > 50 ? substr($jobNames, 0, 50) . "..." : $jobNames;
            $name = $query->order_ref . " -- " . $jobNames;
            if ($isCommercial) {
                $name = "CO-$name";
                $commercialQueries[$query->id] = $name;
            } else {
                $type = $query->order_Detail->pluck("type")->toArray();
                if ($type) {
                    if ($type[0] < 5) {
                        $onlyQueries[$query->id] = $name;
                    } else {
                        $bannersAndOthersQueries[$query->id] = $name;
                    }
                }
            }
        }
        $duplicateQueriesData = [
            [
                "id" => "createRFQForm",
                "new_url" => url("admin/projects/{$project->serial}/create/rfq"),
                "title" => "RFQ Packaging",
                "queries" => $onlyQueries,
                "duplicateUrlPrefix" => "us-customer-order-latests"
            ],
            [
                "id" => "createRFQBannerAndOtherForm",
                "new_url" => url("admin/projects/{$project->serial}/create/rfq") . "?id=banner",
                "title" => "RFQ Banner and Other",
                "queries" => $bannersAndOthersQueries,
                "duplicateUrlPrefix" => "us-customer-order-latests"
            ],
            [
                "id" => "createRFQCommercial",
                "new_url" => url("admin/projects/{$project->serial}/create/commercial"),
                "title" => "RFQ Commercial",
                "queries" => $commercialQueries,
                "duplicateUrlPrefix" => "commercial-orders"
            ]
        ];

        return view('vendor.voyager.projects.read', compact('project', 'customer_ids_of_Sir_Haroon', 'updatedQueries', "updatedEstimates", 'updatedInvoices', 'statuses_All', 'duplicateQueriesData'));
    }

    public function create_query(Request $request, $serial, $query_type)
    {
        //        if (!checkUserRoles("admin")) {
        //            return redirect()->back()->with(["alert-type" => "error", "message" => "Under Development"]);
        //        }
        if (checkUserRoles("admin", "sales")) {
            $project = Project::with("customer")->where("serial", $serial)->first();
            if (!$project) {
                return abort(404);
            }
            
        if(!hasRecordEditAccess($project->user_id, $project->customer)){
            return redirect(url("admin/projects"))->with(['message' => 'You are not authorized to view this project', 'alert-type' => 'error']);
        }
            //            $cads = $project->customer->CADs;
            $cads = Pdf::with(["manual_design:id,cad_id,name"])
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
                ->where("customer_id", $project->customer->id)
                ->where("dieline_type", 1)
                ->whereNotNull("product_type")
                ->whereNotNull("product")
                ->get();
            $manual_design = DB::table("pdfs")->select("id", "cad_id", "name", "product")
                ->where("customer_id", $project->customer->id)
                ->where("design_type", 'Design_Manual')
                ->whereNotNull("product_type")
                ->whereNotNull("product")
                ->whereNotNull("file")
                ->get();
            if ($query_type == "rfq") {
                $allnew = UsCustomerOrderImg::where('status', 1)->get();
                $ups_shipment_services = UpsShipmentService::where("status", "active")->get();
                $sale_represents = User::whereHas('role', function ($q) {
                    $q->where('name', 'sales');
                })->get();
                $quotesCreated = UsCustomerOrderLastest::whereIn("status_order", [4, 5])->orderBy("id", "desc")->get();
                $createOrEditPage = true;
                return view('vendor.voyager.projects.create-rfq', compact(
                    'allnew',
                    'ups_shipment_services',
                    'sale_represents',
                    "serial",
                    "project",
                    "cads",
                    "quotesCreated",
                    "manual_design",
                    "createOrEditPage"
                ));
            } else if ($query_type == "commercial") {
                $customers = Customer::with("customer_ship_to")->get();
                $sale_represents = User::whereHas('role', function ($q) {
                    $q->where('name', 'sales');
                })->get();

                $categories = CommercialOrderCategory::with("detail")->get();
                $products = CommercialOrderProduct::all();
                return view("vendor.voyager.projects.create-commercial", compact('customers', "sale_represents", 'products', 'categories', 'project'));
            }
        }
        dd($serial, $query_type);
        $projectStages = Project::with("user")->get()->groupBy("stage");
        return view('vendor.voyager.projects.browse', compact('projectStages'));
    }

    public function queryViewOrderHTML(Request $request, $query_id)
    {
        if ($request->query_type == "commercial") {
            $commercial_order = CommercialOrder::with('customer', 'order_Detail', 'sale_represent')->find($query_id);
            if (!(checkUserRoles("admin") || $commercial_order->sale_represent_id == Auth::user()->id)) {
                return '';
            }
            $customers = Customer::all();
            $sale_represents = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->get();
            $categories = CommercialOrderCategory::with("detail")->get();
            $products = CommercialOrderProduct::all();
            $read = $proceed = true;
            return view("vendor.voyager.projects.html.commercial_View_Order", compact('read', 'proceed', 'commercial_order', 'customers', "sale_represents", 'products', 'categories'))->render();
        }
        $customers = Customer::where('status_active', 1)->get();;
        $order_taking = UsCustomerOrderLastest::with('order_Detail')->with('usOrderImg')->find($query_id);
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $ups_shipment_services = UpsShipmentService::where("status", "active")->get();


        return view("vendor.voyager.projects.html.query_View_Order", compact('ups_shipment_services', 'order_taking', 'customers', 'sale_represents', 'material'))->render();
    }

    public function quoteViewHTML(Request $request, $query_id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($query_id);
        return view('vendor.voyager.query-to-quotation.read', compact('order_taking'))->render();
    }

    public function detailquoteViewHTML(Request $request, $detailid)
    {
        if($request->new == 1){
            return $this->detailquoteViewHTMLNew($request, $detailid);
        }
        $version = $request->version;

        $detail = UsCustomerOrderLatestDetails::find($detailid);
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($detail->us_customer_order_id);
        $versions = $detail->priceversion();
        $detail->versions = $versions;


        if ($version == "old") {
            $order_taking->order_Detail = collect([$detail]);
            return view('vendor.voyager.query-to-quotation.read', compact('order_taking'))->render();
        }

        $data = $versions;
        $detailnew = json_decode($data[$version]);
        $obj = new \App\Traits\MyClass();
        $finishes = $obj->data_finishes($detailnew);
        $detailnew->finishes_data = $finishes;

        $obj = new \App\Traits\MyClass();
        $extra_finishes = $obj->data_extra_finishes($detailnew);
        $detailnew->extra_finishes_data = $extra_finishes;
        $material = UsOrderMaterial::find($detailnew->board_id);
        if (!is_object(@$detailnew->material)) {
            $detailnew->material = new UsOrderMaterial(); // Initialize as an empty object
        }

        $detailnew->material->product_name = $material->product_name ?? null;
        $detailnew->versions = $versions;


        $order_taking->order_Detail = collect([$detailnew]);

//        dd($order_taking->order_Detail);
        return view('vendor.voyager.query-to-quotation.read', compact('order_taking'))->render();
    }

    public function detailquoteViewHTMLNew(Request $request, $detailid)
    {
        $version = $request->version;

        $detail = UsCustomerOrderLatestDetails::with('versions.material')->find($detailid);
        $order_taking = UsCustomerOrderLastest::with('customer')
            ->find($detail->us_customer_order_id);

        $versionDetail = $version === 'old' ? $detail->versions->last() : ($detail->versions->find($version) ?? $detail->versions[$version] ?? null);

        $versionDetail->versions = $detail->versions;
        $order_taking->order_Detail = collect([$versionDetail]);
        return view('vendor.voyager.query-to-quotation.read', compact('order_taking'))->render();
    }

    public function createRFQ(Request $request, $serial)
    {
        $controllerL = app(UsCustomerOrderControllerl::class);
        return $controllerL->storeAndUpdate($request, null, $serial);
    }

    public function createCommercial(Request $request, $serial)
    {
        return response($this->storeAndUpdate($request, null, $serial));
    }
}
