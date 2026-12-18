<?php

namespace App\Http\Controllers;

use App\Audit;
use App\CadParent;
use App\CalendarHoliday;
use App\Comment;
use App\LogsPdf;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\PdfActivityLog;
use App\Models\Product;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsEstimateInvoiceDetails;
use App\Pdf;
use App\UserUser;
use App\XmlMachine;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use mysql_xdevapi\Exception;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use DateTime;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderMaterial;
use App\Models\UsCustomerOrderImg;
use App\CalculateTimeDuration;
use PHPMailer\PHPMailer\PHPMailer;
use Illuminate\Support\Facades\DB;

class PendingDielineController extends Controller
{
    use CalculateTimeDuration;
    protected $columns;

    public function __construct()
    {
        $this->columns = [
            'representative' => 'Representative',
            'id' => 'ID',
            'p_id' => 'PID',
            'queries' => 'Queries',
            'cad' => 'CAD',
            'customer' => 'Customer',
            'job' => 'Job',
            'url' => 'URL',
            'created_at' => 'Created At',
            'designer' => 'Designer',
            'status' => 'Status',
        ];
    }



    public function index()
    {
        // if (Auth::user()->id == 43) {
            $columns = $this->columns;
            $tabs = [0 => 'Pending', 1 => 'Pending for Assign', 2 => 'Pending for Dieline', 3 => 'Dieline Complete', 5 => 'Approval Pending', 6 => 'Approved', 7 => 'Cancel', 'all' => 'All'];
            return view('vendor.voyager.dieline.browse-new', compact('tabs', 'columns'));
        // }
        if (@$_REQUEST['query']) {
            $user = Auth::user();

            $id = $_REQUEST['query'];
            $query = UsCustomerOrderLastest::find($id);
            $detail = UsCustomerOrderLatestDetails::where('us_customer_order_id', $id)->get()->pluck('pdf_id')->toArray();
            $pdfs = Pdf::wherein('id', $detail)->get()->groupBy("send_to_dieline");
            foreach ($pdfs as $pdf) {
                $refs = implode(",", DB::table("us_customer_order_latests")->whereIn("id", $pdf->first()->queryDetails->pluck("us_customer_order_id")->toArray())->pluck("ref_order_id")->toArray());
                //                ddWithUserId(43,$refs);
            }
            //            ddWithUserId(43,$pdfs);
            //            dd($pdfs);
            return view('vendor.voyager.dieline.querywisebrowse', compact('pdfs', 'user', 'query'));
        }
        if (Auth::user()->id == 43) {
            //            $data =
        }

        $statusNames = [
            'Pending',
            'Pending for Assign',
            'Pending for Dieline',
            'Dieline Complete',
            'Waiting for pdf',
            'Approval Pending',
            'Approved',
            'Cancel',
            'all' => 'All'
        ];

        return view('vendor.voyager.dieline.browse', compact('statusNames'));
    }

    public function getDataTable(Request $request)
    {
        $dateFilters = dateFilters();
        $tab = $request->tab ?? 0;
        $date = $request->date_filter ?? array_key_first($dateFilters);
        $customer = $request->customer_filter ?? 'all';
        $saleRep = $request->sale_rep_filter;
        $designer = $request->designer_filter ?? 'all';
        $productFilter = $request->product_filter ?? 'all';
        if (is_string($productFilter) && substr(trim($productFilter), 0, 1) === '[') {
            $decoded = json_decode($productFilter, true);
            $productFilter = is_array($decoded) ? ($decoded[0] ?? 'all') : $productFilter;
        }
        $user = Auth::user();
        $userIds = [];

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

        $pdfs = Pdf::with([
            'designer:id,name',
            'sale:id,name,color,whatsapp',
            'customer:id,company_name',
            'queries:id,status_order,ref_order_id',
            'queryDetails.main:id,ref_order_id',
            'file_type:id,name'
        ])->where('dieline_type', 1)
            ->where('design_type', '!=', 'Design_Manual');

        if ($dateRange !== null) {
            $pdfs->whereBetween('created_at', $dateRange);
        }

        if ($saleRep && $saleRep != 'all' && (!checkUserRoles('sales') || checkUserRoles('sale-head'))) {
            $userIds[] = $saleRep;
        } else {
            if (checkUserRoles('sale-head')) {
                $childIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
                $userIds = array_merge($userIds, $childIds);
            }
            if (checkUserRoles('sales')) {
                $userIds[] = $user->id;
            }
        }

        if ($userIds) {
            $customers = Customer::whereIn('sale_representative', $userIds)->pluck('id')->toArray();
            $pdfs->where(function ($q) use ($userIds, $customers) {
                $q->whereIn('user_id', $userIds)->orWhereIn('customer_id', $customers);
            });
        }
        

        if (checkUserRoles('Designer') && !checkUserRoles('dieline_supervisor')) {
            $pdfs->where('designer_name', $user->id);
        }

        if ($customer != 'all') {
            $pdfs->where('customer_id', $customer);
        }

        if ($designer && $designer != 'all') {
            $pdfs->where('designer_name', $designer);
        }

        if ($productFilter && $productFilter != 'all' && $productFilter != '') {
            $pdfs->where('product', $productFilter);
        }

        if ((!checkUserRoles('it_department') || (int) $request->input('hide_testing', 0) === 1) && $user->id != 10) {
            $pdfs->where('user_id', '!=', 10);
        }

        $counts = (clone $pdfs)->get()->countBy('send_to_dieline')->toArray();
        $counts["all"] = array_sum($counts);
        if ($tab != "all") {
            $pdfs->where('send_to_dieline', $tab);
        }
        $searchValue = $request->search['value'];
        $totalRecords = (clone $pdfs)->count();
        if (!empty($searchValue)) {
            $pdfs->where(function($query) use ($searchValue) {
                // Search in serial
                $query->where('serial', 'like', '%' . $searchValue . '%')
                    // Search in p_id
                    ->orWhere('p_id', 'like', '%' . $searchValue . '%')
                    // Search in cad_no
                    ->orWhere('cad_no', 'like', '%' . $searchValue . '%')
                    // Search in job name
                    ->orWhere('name', 'like', '%' . $searchValue . '%')
                    // Search in customer company_name
                    ->orWhereHas('customer', function($q) use ($searchValue) {
                        $q->where('company_name', 'like', '%' . $searchValue . '%');
                    })
                    // Search in designer name
                    ->orWhereHas('designer', function($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%');
                    })
                    // Search in sale representative name
                    ->orWhereHas('sale', function($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%');
                    })
                    // Search in sale representative name
                    ->orWhereHas('file_type', function($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%');
                    })
                    // Search in query ref_order_id (through queryDetails->main relationship)
                    ->orWhereHas('queryDetails.main', function($q) use ($searchValue) {
                        $q->where('ref_order_id', 'like', '%' . $searchValue . '%');
                    })
                    // Search in status text (based on send_to_dieline value)
                    ->orWhere(function($q) use ($searchValue) {
                        $statusMap = [
                            0 => 'Pending',
                            1 => 'Pending for Assign Designer',
                            2 => 'Pending for Dieline',
                            3 => 'Dieline Complete',
                            4 => 'Waiting for pdf',
                            5 => 'Approval Pending',
                            6 => 'Approved',
                            7 => 'Cancel'
                        ];
                        $matchingStatuses = [];
                        foreach ($statusMap as $statusId => $statusText) {
                            if (stripos($statusText, $searchValue) !== false) {
                                $matchingStatuses[] = $statusId;
                            }
                        }
                        if (!empty($matchingStatuses)) {
                            $q->whereIn('send_to_dieline', $matchingStatuses);
                        }
                    });
            });
        }
        $filteredRecords = (clone $pdfs)->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        $pdfs = $pdfs->orderBy('id', 'desc')->skip($start)->take($length)->get();

        $designers = User::whereHas('roles', function ($q) {
            $q->where('name', 'dieline');
        })->pluck('name', 'id');

        $data = [];

        $statuses = [
            "Pending",
            "Pending for Assign Designer",
            "Pending for Dieline",
            "Dieline Complete",
            "Waiting for pdf",
            "Approval Pending",
            "Approved",
            "Cancel",
        ];
        foreach ($pdfs as $pdf) {
            $singleRow = [
                "representative" => getUserProfileIcon($pdf->sale),
                "id" => "<button type='button' class='btn btn-sm copy-serial-btn' data-serial='{$pdf->serial}' title='Click to copy serial'>Copy</button>",
                "p_id" => $pdf->p_id,
                "queries" => optional($pdf->queries)->pluck('ref_order_id')->implode("<br>"),
                "cad" => $pdf->cad_no,
                "customer" => @$pdf->customer->company_name,
                "job" => $pdf->name,
                "url" => $this->getPreviewButtonHTML($pdf),
                "created_at" => date('Y-m-d H:i:s', strtotime($pdf->created_at)),
                "designer" => $this->getDesignerHTML($pdf, $designers, checkUserRoles('admin', 'dieline_supervisor')),
                "status" => $this->getStatusHTML($pdf, $statuses),
                "actions" => view('vendor.voyager.dieline.action-buttons', compact('pdf'))->render(),
            ];
            $data[] = $singleRow;
        }


        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
            'overAllCounts' => $counts,
            'designers' => $designers
        ]);
    }

    public function getDesignerHTML($pdf, $designers, $canChangeDesigner)
    {

        $designerName = @$pdf->designer->name ?? '-';
        $designerId = $pdf->designer_name ?? '';
        $designerOptions = '';
        if($canChangeDesigner){
        foreach ($designers as $id => $name) {
                $selected = ($id == $pdf->designer_name) ? 'selected' : '';
                $designerOptions .= "<option value='{$id}' {$selected}>{$name}</option>";
            }
        }
        $addtionalAttr = $canChangeDesigner ? "class='designer-editable' data-serial='{$pdf->serial}' data-designer-id='{$designerId}'" : "";

        $html = "<div $addtionalAttr  >";
        $html .= "<span class='designer-display'>";
        $html .= "<span class='designer-name-text'>{$designerName}</span>";
        $html .= "</span>";
        if ($canChangeDesigner) {
            $html .= "<select class='designer-select' style='display: none;'>";
            $html .= "<option value=''>Select Designer</option>";
            $html .= $designerOptions;
            $html .= "</select>";
        }
        $html .= "</div>";
        return $html;
    }


    public function getPreviewButtonHTML($pdf)
    {
        if (!$pdf->file) return "";
        $url = url("admin/pdfs/{$pdf->serial}/preview");
        return "<a class='btn btn-primary artwork-preview-button' href='$url' target='_blank'><i class='voyager-eye'></i> Preview</a>";
    }
    public function getStatusHTML($pdf, $statuses)
    {
        $currentStatus = $statuses[$pdf->send_to_dieline];
        $statusText = $currentStatus;
        if ($pdf->approve_duplicate == 1) {
            $statusText .= " / Under Review";
        }

        // Check if user can change status
        $canChangeStatus = checkUserRoles('admin', 'sales', 'dieline_supervisor');
        
        // Get query statuses to determine available options
        $queryStatuses = $pdf->queries->pluck('status_order')->unique()->all();
        // ddWithUserId(43,$queryStatuses);

        $cadCanBeCancel = empty(array_filter($queryStatuses, function($status) {
            return $status != 6 && $status != 0;
        }));
        $canChange = (checkUserRoles('admin') || $pdf->send_to_dieline != 7) && $cadCanBeCancel;

        // ddWithUserId(43,$canChange);

        $statusOptions = '';
        if ($canChangeStatus && $canChange) {
            $statusOptions = '<option value="">Change Status</option>';
            
            if ($cadCanBeCancel) {
                if (checkUserRoles('admin', 'sales')) {
                    if ($pdf->send_to_dieline > 0) {
                        $statusOptions .= '<option value="0">Return to Pending</option>';
                    }
                    if ($pdf->send_to_dieline > 2) {
                        $statusOptions .= '<option value="2">Return to Pending Dieline</option>';
                    }
                    if ($pdf->send_to_dieline != 7) {
                        $statusOptions .= '<option value="7">Cancel</option>';
                    }
                } elseif (checkUserRoles('dieline_supervisor')) {
                    if ($pdf->send_to_dieline > 0) {
                        $statusOptions .= '<option value="0">Return to Salerep</option>';
                    }
                }
            }

            if ($pdf->send_to_dieline > 2 && checkUserRoles('dieline_supervisor')) {
                $statusOptions .= '<option value="2" data-check="comment">Reverse</option>';
            }
        }

        $statusId = $pdf->send_to_dieline ?? '';
        
        $html = "<div ";
        if ($canChangeStatus && $canChange) {
            $html .= "class='status-editable' data-serial='{$pdf->serial}' data-status-id='{$statusId}' data-requires-comment='false'";
        }
        $html .= ">";
        $html .= "<span class='status-display'>";
        $html .= "<span class='status-name-text'>{$statusText}</span>";
        $html .= "</span>";
        
        if ($canChangeStatus && $canChange) {
            $html .= "<select class='status-select' style='display: none;'>";
            $html .= $statusOptions;
            $html .= "</select>";
        }
        
        $html .= "</div>";
        return $html;
    }


    public function create()
    {
        $dieLineUsers = User::whereHas("roles", function ($q) {
            $q->where("name", "dieline");
        })->get(["id", "name"]);
        $customers = Customer::query();
        if (checkUserRoles("sales")) {
            $childSaleRepIds = getChildSaleRepIds();
            $customers = $customers->whereIn("sale_representative", $childSaleRepIds);
        }
        $customers = $customers->where("erp_update", 1)->where("status_active", 1)->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $product_type = FileType::all();


        return view('vendor.voyager.dieline.create', compact('users', 'customers', "dieLineUsers", 'product_type'));
    }


    public function getPdfTabData(Request $request)
    {
        $user = Auth::user();
        $user_id = $user->id;
        $date = $request->date_filter ?? null;
        $tab = $request->tab_data;
        $dateFilters = dateFilters();

        $dateRange = null;
        if ($date === 'custom') {
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            if ($fromDate && $toDate && strtotime($toDate) >= strtotime($fromDate)) {
                $dateRange = [Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'), Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s')];
            }
        } elseif ($date && array_key_exists($date, $dateFilters)) {
            $dateRange = $dateFilters[$date];
        }

        $pdfs = Pdf::with([
            'designer:id,name',
            'sale:id,name',
            'customer:id,company_name',
            'queries:id,status_order',
            'queryDetails.main:id,ref_order_id'
        ])->where('dieline_type', 1)
            ->where('design_type', '!=', 'Design_Manual');

        if ($dateRange !== null) {
            $pdfs->whereBetween('created_at', $dateRange);
        }

        if (auth()->user()->hasRole('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
            $userIds[] = $user->id;
            $pdfs->wherein('user_id', $userIds);
        } elseif (auth()->user()->hasRole('dieline_supervisor')) {
        } elseif ($user->hasRole('Designer')) {
            $pdfs = $pdfs->where('designer_name', $user_id);
        } elseif ($user->hasRole('sales')) {
            $pdfs->where('user_id', $user_id);
        }

        $all = (clone $pdfs)->count();
        $groupByStatuses = (clone $pdfs)->get()->groupBy("send_to_dieline");
        $availableStatuses = $groupByStatuses->keys()->toArray();
        $counts = [];

        foreach (range(0, 7) as $status) {
            $counts[$status] = in_array($status, $availableStatuses) ? $groupByStatuses[$status]->count() : 0;
        }

        $counts["all"] = $all;

        if ($tab != "all") {
            $pdfs->where('send_to_dieline', $tab);
        }

        $pdfs = $pdfs->orderBy('p_id', 'desc')->get()->groupBy("p_id");

        $designers = User::whereHas('roles', function ($q) {
            $q->where('name', 'dieline');
        })->pluck('name', 'id');

        $html = view('vendor.voyager.dieline.tab-content-data', compact('designers', 'pdfs', 'user', 'tab'))->render();

        return compact("html", "counts");
    }


    public function store(Request $request)
    {


        $cadparent = new CadParent();
        $cadparent->customer_id = $request->customer_id;
        $cadparent->save();
        $pid = $cadparent->id;
        $user = Auth::user();
        foreach ($request->product_type as $key => $singleproducttype) {

            $data = new Pdf();
            $data->user_id = $user->id;
            $data->customer_id = $request->customer_id;
            $product = UsCustomerOrderImg::find($request->product[$key]);
            $data->style = $product->img_name;
            $data->name = $request->job_name[$key];
            $data->is_approve = 1;
            $data->design_type = "Dieline";
            $data->product = $request->product[$key];
            $data->product_type = $request->product_type[$key];
            $data->dieline_type = 1;
            $data->p_id = $pid;
            if (@$request->status == "dieline") {
                $data->send_to_dieline = 1;
            }
            $data->save();
            $check = new LogsPdf();
            $check->pdf_id = $data->id;
            $check->user_type = $user->role->name;
            $check->status = "created";
            $check->save();


            $check->save();
            $commentText = $request->comment[$key];

            if (!empty($commentText) && $commentText != "") {
                $comment = new Comment();

                $comment->message = $commentText;
                $comment->module_id = $data->id;
                $comment->module_type = "App\Pdf";
                $comment->sender_id = $user->id;
                $comment->file_type = "text";
                $comment->save();
            }
        }


        return redirect(url('admin/pending-dielines'));
    }


    public function show($serial)
    {
        if (@$_REQUEST['dieline'] == 1) {
            $pdf = Pdf::find($serial);
        } else {
            $pdf = Pdf::where("serial", $serial)->first();
        }
        //        if(checkUserRoles("it_department")){
        //            $response=getDxfFile($pdf);
        //            dd($response);
        //        }
        $customers = Customer::get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $product_type = FileType::get();
        $products = UsCustomerOrderImg::where('type', $pdf->product_type)->get();
        $productname = UsCustomerOrderImg::find($pdf->product);
        return view('vendor.voyager.dieline.dielineview', compact('pdf', 'users', 'customers', 'product_type', 'products', 'productname'));
    }

    public function edit($serial)
    {

        $cad_no = Pdf::where('serial', '!=', $serial)->pluck('cad_no')->toArray();


        $pdf = Pdf::where("serial", $serial)->where("dieline_type", 1)->first();
        if (!$pdf) {
            return redirect(url("admin/pending-dielines"))->with(["alert" => "error", "message" => "Dieline Not Found"]);
        }
        if (checkUserRoles("sales") && $pdf->send_to_dieline != 0) {
            return redirect(url("admin/pending-dielines"))->with(["alert" => "error", "message" => "Access error"]);
        } elseif (checkUserRoles("dieline") && $pdf->send_to_dieline > 2) {
            return redirect(url("admin/pending-dielines"))->with(["alert" => "error", "message" => "Access error"]);
        }

        $customers = Customer::get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $product_type = FileType::all();
        $products = UsCustomerOrderImg::where('type', $pdf->product_type)->get();
        $productname = UsCustomerOrderImg::find($pdf->product);

        if (@$productname) {
            return view('vendor.voyager.dieline.edit', compact('pdf', 'users', 'customers', 'product_type', 'products', 'productname', 'cad_no'));
        }
    }

    public function die_pdf($serial)
    {


        $pdf = Pdf::where("serial", $serial)->first();
        if (!$pdf) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Dieline Not Found"]);
        }
        if ($pdf->approve_duplicate == 1) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Dieline is in Under Review"]);
        }

        $customers = Customer::get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $product_type = FileType::wherein('id', [1, 2, 3, 4])->get();
        $products = UsCustomerOrderImg::where('type', $pdf->product_type)->get();
        $productname = UsCustomerOrderImg::find($pdf->product);

        if (@$productname) {
            return view('vendor.voyager.dieline.add_die_pdf', compact('pdf', 'users', 'customers', 'product_type', 'products', 'productname'));
        }
        dd("Product Not Found");
    }

    public function update(Request $request, $serial)
    {
        DB::beginTransaction();
        try {
            $data = Pdf::where("serial", $serial)->where("dieline_type", 1)->first();
            if (!$data) {
                return redirect(url("admin/pending-dielines"))->with(["alert" => "error", "message" => "Dieline Not Found"]);
            }
            $validator = Validator::make($request->all(), [
                "cad_no" => "unique:pdfs,cad_no," . $data->id
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with(["alert" => "error", "message" => $validator->errors()->first()]);
            }
            if (checkUserRoles("sales") && $data->send_to_dieline != 0) {
                return redirect(url("admin/pending-dielines"))->with(["alert" => "error", "message" => "Access error"]);
            } elseif (checkUserRoles("dieline") && $data->send_to_dieline > 2) {
                return redirect(url("admin/pending-dielines"))->with(["alert" => "error", "message" => "Access error"]);
            }
            $pdf_id = $data->id;
            $query = UsCustomerOrderLastest::with("order_Detail")->whereHas("order_Detail", function ($query) use ($pdf_id) {
                $query->where("pdf_id", $pdf_id);
            })->first();
            $queryDetail = null;
            if ($query) {
                //                if(Auth::user()->id == 43){
                //                    dd($query->status_order);
                //                }
                if ($query->status_order == 0 || $query->status_order == 6) {
                    $queryDetail = $query->order_Detail->where("pdf_id", $pdf_id)->first();
                } else {
                    return redirect()->back()->with(["alert" => "error", "message" => "Please Reverse Query {$query->order_ref} First"]);
                }
            } else {
                if ($request->customer_id) {
                    $data->customer_id = $request->customer_id;
                }
                if ($request->product) {
                    $product = UsCustomerOrderImg::find($request->product);
                    $data->style = $product->img_name;
                    $data->product = $request->product;
                }
                if ($request->product_type) {
                    $data->product_type = $request->product_type;
                }

                if ($request->job_name) {
                    $data->name = $request->job_name;
                }
            }
            if ($request->cad_no) {
                $data->cad_no = $request->cad_no;
                if ($queryDetail) {
                    $queryDetail->cad_no = $request->cad_no;
                }
            }

            $dimensionsChanged = $dxfChanged = false;

            $data->is_approve = 1;
            if ($request->dimension) {
                if ($data->dimension != json_encode($request->dimension)) {
                    $dimensionsChanged = true;
                }
                $data->dimension = json_encode($request->dimension);
                $productname = UsCustomerOrderImg::find($data->product);
                $dims = json_decode($productname->dimension_name);
                $text = "";
                foreach ($dims as $key => $value) {

                    $text = $text . $request->dimension[$key] . $value;
                    if ($key !== array_key_last($dims)) {
                        $text = $text . " x ";
                    }
                }
                $data->size = $text;
                if ($queryDetail) {
                    $queryDetail->dimension = json_encode($request->dimension);
                }
            }
            //    dd($request->all());
            if ($request->die_length) {
                $data->die_length = $request->die_length;
                if ($queryDetail) {
                    $queryDetail->lenght = $request->die_length;
                }
            }
            if ($request->die_width) {
                $data->die_width = $request->die_width;
                if ($queryDetail) {
                    $queryDetail->width = $request->die_width;
                }
            }
            if ($request->die_height) {
                $data->die_height = $request->die_height;
                if ($queryDetail) {
                    $queryDetail->height = $request->die_height;
                }
            }
            if ($request->area) {
                $data->area = $request->area;
                if ($data->send_to_dieline == 2) {
                    $data->send_to_dieline = 3;
                }

                if ($queryDetail) {
                    $queryDetail->area = $request->area;
                }
            }
            if ($request->img) {
                if ($data->send_to_dieline == 2) {
                    $data->send_to_dieline = 3;
                }
                $data->img = $request->img;

                if ($queryDetail) {
                    $queryDetail->file = $request->img;
                }
            }
            $dxfFiles = [$request->dxf_file1, $request->dxf_file2, $request->dxf_file3];
            foreach ($dxfFiles as $dxfKey => $dxf) {
                $dxfKey += 1;
                $column = "dxf_file" . $dxfKey;
                $data->$column = $dxf;
                if ($dxf) {
                    //                    ddWithUserId(43,$data->$column != $dxf);
                    if ($data->$column != $dxf || checkUserRoles("developer")) {
                        if ($queryDetail) {
                            $columnForFireBaseFile = "dfx_firebase_file";
                            if ($dxfKey != 1) {
                                $columnForFireBaseFile .= "_" . $dxfKey;
                            }
                            $queryDetail->$columnForFireBaseFile = $dxf;
                            $queryDetail->save();
                            $response = $this->updateDxfFileInServer($queryDetail, $dxfKey);
                            if (!@$response["status"]) {
                                return redirect(url('admin/pending-dielines'))->with(["alert" => "error", "message" => $response["message"]]);
                            }
                        }
                        $dxfChanged = true;
                    }
                    $data->$column = $dxf;
                }
            }
            if ($request->designer_name) {
                $data->designer_name = $request->designer_name;
            }
            if ($request->sampleCheck) {
                $data->sampleCheck = $request->sampleCheck;
            }
            if ($query && ($dimensionsChanged || $dxfChanged)) {
                $query->status_for_die = 1;
                $query->save();
            }
            if ($queryDetail) {
                $queryDetail->process_auto = 0;
                $queryDetail->area_required = 0;
                $queryDetail->save();
            }
            $data->save();

            $check = new LogsPdf();
            $check->pdf_id = $data->id;
            $check->user_id = Auth::user()->id;
            $check->user_type = Auth::user()->role->name;
            $check->status = "created";
            $check->save();
            DB::commit();
            return redirect(url('admin/pending-dielines'))->with(["alert-type" => "success", "message" => "Dieline Update"]);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with(["alert-type" => "error", "message" => $e->getMessage()]);
        }
    }

    public function send_to_dieline(Request $request, $serial)
    {
        $pdf = Pdf::where('serial', $serial)->first();
        $pdf->send_to_dieline = 1;
        $pdf->save();
        $user = User::whereHas('roles', function ($q) {
            $q->where('name', 'dieline_supervisor');
        })->first();
        if ($user) {
            $company_name = $pdf->customer ? $pdf->customer->company_name : "Unknown Company";
            $product = @$pdf->usCustomerOrderImg->img_name ?? "Unknown Product";
            $saleRep = $pdf->sale ? $pdf->sale->name : "Unknown Sale Representative";
            $message = "Dieline Pending for Assign\nRepresentative: $saleRep\nCompany Name: $company_name\nProduct: $product";
            zohoCliqSendTextMessage($user->email, $message);
        }
        return redirect('/admin/pending-dielines');
    }

    public function add_diepdf(Request $request, $serial)
    {
        $pdf = Pdf::where('serial', $serial)->first();
        if (!$pdf) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Dieline Not Found"]);
        }
        $validator = Validator::make($request->all(), [
            "cad_no" => "required|unique:pdfs,cad_no," . $pdf->id
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with(["alert-type" => "error", "message" => $validator->errors()->first()]);
        }


        if ($pdf->approve_duplicate == 1) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Dieline is in Under Review"]);
        }
        $pdf->file = $request->file;
        $pdf->send_to_dieline = 5;
        $pdf->cad_no = $request->cad_no;
        $pdf->save();
        return redirect(url('admin/pending-dielines'));
    }


    function updateDxfFileInServer($query_detail, $fileNumber)
    {
        if ($fileNumber == 1) {
            $firebaseUrl = $query_detail->dfx_firebase_file;
            $encodedURL = urlencode($firebaseUrl);
            $url = "https://dxf-api2.vercel.app/api/dxf-dimensions?dxfFileUrl=$encodedURL";
            $response = Http::get($url);
            $response = $response->json();
            if (!(array_key_exists("width", $response) && array_key_exists("length", $response))) {
                return ['status' => false, "message" => "DXF Area Not Found"];
            }
            $length = $response["length"];
            $width = $response["width"];
            $query_detail->die_length = $length;
            $query_detail->die_width = $width;
            $query_detail->save();
            $xmlMachines = XmlMachine::where("file_type", 2)->where("status", 1)->get();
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
                return ['status' => false, "message" => "DXF size is greater than Machine Size"];
            }
        }
        return $this->sendDxfFileInServer($query_detail, $fileNumber);
    }

    function sendDxfFileInServer($query_detail, $fileNumber)
    {
        $orderNo = $query_detail->order_no;
        $columnForFireBaseFile = "dfx_firebase_file";
        $columnForFilePath = "dxf_file_path";
        if ($fileNumber != 1) {
            $columnForFireBaseFile .= "_" . $fileNumber;
            $orderNo .= "_" . $fileNumber;
            $columnForFilePath .= "_" . $fileNumber;
        }
        $firebaseUrl = $query_detail->$columnForFireBaseFile;

        try {
            $dynamicurl = check_ip();
            $url = $dynamicurl . "/uploader/uploadbyfirebase.php";
            $options = [
                'project_id' => $orderNo,
                'url' => $firebaseUrl
            ];
            $response = Http::timeout(10)->get($url, $options);
            if ($response->successful()) {
                $query_detail->$columnForFilePath = $response->body();
                $query_detail->save();
            }
            return ['message' => "Send Successfully", 'status' => true];
        } catch (\Exception $e) {
            return ['message' => $e->getMessage(), 'status' => false];
        }
    }


    function changeStatus(Request $request, $serial)
    {
        $pdf = Pdf::with("queries")->where("serial", $serial)->where("dieline_type", 1)->first();
        if ($pdf) {
            $previousStatus = $pdf->send_to_dieline;
            $newStatus = $request->status;

            $queryStatuses = $pdf->queries->pluck("status_order")->unique()->values()->toArray();
            $cadCanBeCancel = count($queryStatuses) === 0 || (count($queryStatuses) === 1 && $queryStatuses[0] === 6);
            $cadCanReverse = (checkUserRoles("admin") || $previousStatus != 7) && !(count(array_intersect([1, 2, 3, 4, 5], $queryStatuses)) > 0);

            if ($previousStatus == 7 && !in_array($newStatus, [0, 2])) {
                return response(["status" => "error", "message" => "You can only reverse to Pending or Pending For Assign Tab"]);
            }
            if (in_array($newStatus, [0, 2, 7])) {
                if ($newStatus == 7 && !$cadCanBeCancel) {
                    return response(["status" => "error", "message" => "You can only cancel dielines that are linked to canceled RFQs"]);
                }
                if (in_array($newStatus, [0, 2]) && !$cadCanReverse) {
                    return response(["status" => "error", "message" => "You can only reverse dielines that are linked to RFQs in Created Tab"]);
                }
                if ($newStatus == 7) {
                    if ($pdf->cad_no) {
                        $updated_cad_no = "C" . $pdf->cad_no;
                        for ($i = 1; $i < 10; $i++) {
                            $cadFound = DB::table("pdfs")->where("cad_no", $updated_cad_no)->first();
                            if (!$cadFound) {
                                break;
                            } else {
                                $updated_cad_no = "C" . $updated_cad_no;
                            }
                        }
                        $pdf->cad_no = $updated_cad_no;
                    }
                }
                $pdf->send_to_dieline = $newStatus;
                $pdf->save();

                if (!empty($request->comments)) {
                    $comment = new Comment();
                    $comment->message = "Reverse Comment -- " . $request->comments;
                    $comment->module_id = $pdf->id;
                    $comment->module_type = "App\Pdf";
                    $comment->sender_id = auth()->user()->id;
                    $comment->file_type = "text";
                    $comment->save();
                }
                return response(["status" => "success", "message" => "Status Update successfully"]);
            } else {
                return response(["status" => "error", "message" => "Access denied for status update"]);
            }
        } else {
            return response(["status" => "error", "message" => "Dieline not found"]);
        }
    }

    public function updateCadNo(Request $request, $serial)
    {
        $pdf = Pdf::where("serial", $serial)->where("dieline_type", 1)->first();
        if (!$pdf) {
            return response(["status" => false, "message" => "Dieline Not Found"]);
        }
        $validator = Validator::make($request->all(), [
            "cad_no" => "unique:pdfs,cad_no," . $pdf->id
        ]);
        if ($validator->fails()) {
            return response(["status" => false, "message" => $validator->errors()->first()]);
        }
        $pdf->cad_no = $request->cad_no;
        $pdf->save();
        return response(["status" => true, "message" => "Cad No Update"]);
    }

    public function approveDuplicateCadNo(Request $request, $serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        if (!$pdf) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Dieline Not Found"]);
        }
        $validator = Validator::make($request->all(), [
            "cad_no" => "unique:pdfs,cad_no," . $pdf->id
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with(["alert-type" => "error", "message" => $validator->errors()->first()]);
        }
        $pdf->cad_no = $request->cad_no;
        $pdf->approve_duplicate = 2;
        $pdf->save();
        return redirect(url("admin/pending-dielines"))->with(["alert-type" => "success", "message" => "Approved Successfully"]);
    }

    public function createManualDesign($id)
    {
        $pdf = Pdf::where("serial", $id)->first();
        $checkfind = Pdf::where('cad_no_for_design', $pdf->id)->first();
        if ($checkfind) {
            return redirect(url("admin/pending-dielines"))->with(["alert-type" => "success", "message" => "Already Create Request"]);
        }
        $dieLineUsers = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->pluck('name', 'id')->toArray();
        $product_type = FileType::wherein('id', [1, 2, 3, 4])->get();
        $products = UsCustomerOrderImg::where('type', $pdf->product_type)->get();
        return view('vendor.voyager.pdf.create_design_manual', compact('pdf', 'dieLineUsers', 'product_type', 'products'));
    }
    public function downloadDxf($serial, $dxf)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        if (!$pdf) {
            return redirect(url("admin/pending-dielines"))->with(["alert-type" => "error", "message" => "Dieline Not Found"]);
        }
        $alph = ['', 'a', 'b', 'c'];
        $dxfKey = $alph[$dxf];
        $cadNo = $pdf->cad_no;
        $dimensions = json_decode($pdf->dimension);
        $dimensions = implode(" x ", $dimensions);
        $fileName = "$cadNo - $dimensions ($dxfKey).dxf";
        $dxfFile = $pdf->dxf_file1;
        if ($dxf == 2) {
            $dxfFile = $pdf->dxf_file2;
        } elseif ($dxf == 3) {
            $dxfFile = $pdf->dxf_file3;
        }

        if ($dxfFile == null) {
            return redirect(url("admin/pending-dielines"))->with(["alert-type" => "error", "message" => "DXF File Not Found"]);
        }

        // Fetch the file contents from Firebase
        $response = Http::get($dxfFile);

        if (!$response->successful()) {
            return redirect(url("admin/pending-dielines"))->with(["alert-type" => "error", "message" => "Unable to download DXF file"]);
        }

        // Return it as a download
        return response($response->body(), 200)
            ->header('Content-Type', 'application/dxf')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }
}
