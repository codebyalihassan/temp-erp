<?php

namespace App\Http\Controllers;

use App\Audit;
use App\CalendarHoliday;
use App\DesignerPdfLog;
use App\FinishingAttribute;
use App\FinishingOption;
use App\LabelType;
use App\LogsPdf;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\PdfActivityLog;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsEstimateInvoiceDetails;
use App\Pdf;
use App\PdfFinishingOption;
use App\PendingApproval;
use App\QueryDirection;
use App\UserUser;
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
use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Database\Schema\Blueprint;
use PHPMailer\PHPMailer\PHPMailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use App\ArtworkRequestLog;
use App\OrderSkuName;

class PdfController extends Controller
{
    use CalculateTimeDuration;

    protected $custom_tabs;
    protected $columns;


    public function __construct()
    {

        $this->columns = [
            'representative' => 'Representative',
            'id' => 'ID',
            'invoice' => 'Invoice',
            'order_no' => 'Order No',
            'customer' => 'Customer',
            'job' => 'Job',
            'type' => 'Type',
            'preview' => 'Preview',
            'country' => 'Country',
            'created_at' => 'Created At',
            'spell_check' => 'Spell Check',
            'designer' => 'Designer',
            'status' => 'Status',
            'designer_progress' => 'Designer Progress',
        ];
        $this->custom_tabs = ["progress" => "In Progress", "pending" => "Pending Approval", "approve" => "Artwork Approval", "dieline" => "Dieline", "cancel" => "Cancel", "disp" => "Disp", "all" => "All"];
    }

    public function index()
    {
        // if (Auth::user()->id == 43) {
        $tabs = $this->custom_tabs;
        $columns = $this->columns;
        return view('vendor.voyager.pdf.browse-new', compact('tabs', 'columns'));

        $tabData = ["progress" => "In Progress", "pending" => "Pending Approval", "approve" => "Artwork Approval", "dieline" => "Dieline", "cancel" => "Cancel", "disp" => "Disp", "all" => "All"];
        return view('vendor.voyager.pdf.browse', compact('tabData'));
    }
    public function getPdfTabData(Request $request)
    {

        $dateFilters = dateFilters();
        $date = @$request->date_filter ?? array_key_first($dateFilters);
        $tab = $request->tab_data;

        $user = Auth::user();
        $user_id = $user->id;
        $dateRange = null;
        if ($date === 'custom') {
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            if ($fromDate && $toDate && strtotime($toDate) >= strtotime($fromDate)) {
                $dateRange = [Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'), Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s')];
            }
        }
        if ($dateRange === null && array_key_exists($date, $dateFilters)) {
            $dateRange = $dateFilters[$date];
        }
        if ($dateRange === null) {
            $dateRange = $dateFilters[array_key_first($dateFilters)];
        }

        $userIds = [];
        $saleRepCustomer_ids = [];
        $isSales = $user->hasRole(["sale-head", "sales"]);
        if ($isSales) {
            $userIds = DB::table("user_users")->where("parent_id", $user_id)->pluck("child_id")->toArray();
            $userIds[] = $user_id;
            $saleRepCustomer_ids = getSaleOrBdCustomerIds($userIds);
        }

        // Fetch the required PDFs based on status and design type
        $statusConditions = [
            'progress' => function ($query) {
                $query->whereIn('design_type', ['Design', 'Design_Manual'])->whereNull('file')
                    ->where('status', 0)
                    ->orWhere('status', 3);
            },
            'pending' => function ($query) {
                $query->whereNotNull('file')->where('status', 0)->whereIn('design_type', ['Design', 'Design_Manual']);
            },
            'approve' => function ($query) {
                $query->where('status', 1)->whereIn('design_type', ['Design', 'Design_Manual']);
            },
            'dieline' => function ($query) {
                $query->whereIn('status', [0, 1])->where('design_type', 'Dieline');
            },
            'cancel' => function ($query) {
                $query->where('status', 4);
            },
            'disp' => function ($query) {
                $query->where('status', 10);
            },
            'all' => function ($query) {}
        ];


        $pdfsQuery = Pdf::with(['usCustomerOrder', 'customer'])
            ->where('dieline_type', 0)
            // Role-based conditions
            ->when($user->hasRole('Designer'), function ($query) use ($user_id) {
                if (!checkUserRoles("design-manager")) {
                    $query->where('designer_name', $user_id)->where('is_approve', 1)->where('design_status', 1);
                }
            })
            ->when($isSales, function ($query) use ($userIds, $saleRepCustomer_ids) {
                $query->where(function ($q) use ($userIds, $saleRepCustomer_ids) {
                    $q->whereIn('user_id', $userIds)
                        ->orWhereIn('customer_id', $saleRepCustomer_ids);
                })
                    //                    ->where(function ($q){
                    //                        $q->where("design_type", "Design")->where('is_approve', 1);
                    //                    })
                    //                    ->where(function ($q) {
                    //                        $q->where('design_type', 'Design')
                    ////                            ->where('is_approve', 1)
                    //                            ->orWhere('design_type', '!=', 'Design');
                    //                    })
                ;
            })
            // ->where("style","Film Roll")
            ->whereBetween('created_at', $dateRange);
        $pdfs = $pdfsQuery->clone()->where($statusConditions[$tab])->orderBy('id', 'desc')->get();
        $counts = collect($statusConditions)->mapWithKeys(function ($condition, $key) use ($pdfsQuery) {
            return [$key => $pdfsQuery->clone()->where($condition)->count()];
        });

        $pending_approval_ids = getModulesPendingIds("pdf");

        $designers = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->pluck('name', 'id')->toArray();
        $isAdmin = checkUserRoles("admin");
        $isSale = checkUserRoles("sales");
        $canReverse = checkUserRoles("sales", "admin");
        $canDispatch = checkUserRoles("admin");
        $designerLastActivity = DesignerPdfLog::where("user_id", $user_id)->orderBy("created_at", "desc")->first();
        $html = view('vendor.voyager.pdf.tab-content-data', compact('designers', 'pdfs', 'user', 'tab', "pending_approval_ids", "canDispatch", "canReverse", "isSale", "designerLastActivity"))->render();
        return compact("html", "counts");
    }

    public function getDataTable(Request $request)
    {
        $dateFilters = dateFilters();
        $tab = $request->tab ?? 0;
        $date = $request->date_filter ?? array_key_first($dateFilters);
        $customer = $request->customer_filter ?? 'all';
        $saleRep = $request->sale_rep_filter;
        $designer = $request->designer_filter ?? 'all';
        $designType = $request->input('design_type_filter', 'all');
        if (!in_array($designType, ['all', 'Design', 'Design_Manual'], true)) {
            $designType = 'all';
        }
        $typeFilter = 'all';
        if (checkUserRoles('developer')) {
            $typeFilter = trim((string) $request->input('type_filter', 'all'));
            if ($typeFilter === '' || $typeFilter === 'all' || !DB::table('file_types')->where('type', $typeFilter)->exists()) {
                $typeFilter = 'all';
            }
        }
        $searchWithRefNo = $request->searchWithRefNo;
        if (!empty($searchWithRefNo)) {
            $customer = $saleRep = $date = $tab = "all";
            $typeFilter = 'all';
        }
        $user = Auth::user();
        $userIds = [];
        $designerLastActivity = null;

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

        $statusConditions = [
            'progress' => function ($query) {
                $query->whereIn('design_type', ['Design', 'Design_Manual'])->whereNull('file')
                    ->where('status', 0)
                    ->orWhere('status', 3);
            },
            'pending' => function ($query) {
                $query->whereNotNull('file')->where('status', 0)->whereIn('design_type', ['Design', 'Design_Manual']);
            },
            'approve' => function ($query) {
                $query->where('status', 1)->whereIn('design_type', ['Design', 'Design_Manual']);
            },
            'dieline' => function ($query) {
                $query->whereIn('status', [0, 1])->where('design_type', 'Dieline');
            },
            'cancel' => function ($query) {
                $query->where('status', 4);
            },
            'disp' => function ($query) {
                $query->where('status', 10);
            },
            'all' => function ($query) {}
        ];

        $customerSelect = ['id', 'company_name', 'sale_representative'];
        $customerSelect[] = 'bd_id';
        $customerSelect[] = 'bd_edit';


        $usCustomerOrderSelect = 'id,ref_order_id,job_date,pdf_id,new_status,qc_approve,is_delivered,ship_status,country';
        $usCustomerOrderSelect .= ',secondary_facility';


        $pdfs = Pdf::with([
            "customer:" . implode(',', $customerSelect),
            "usCustomerOrder:" . $usCustomerOrderSelect,
            "designer:id,name",
            "sale:id,name,color,whatsapp",
            "invoice_detail:id,pdf_id,expected_country",
            "invoice:id,date",
            "designerPdfLogLast:id,pdf_id,status",
            "lastRevisionLog:id,pdf_id,created_at,description",
            "approve:id,pdf_id,created_at",
            "designerPdfLogsAsc:id,pdf_id,status,created_at",
        ])
            ->withCount('spell_check_logs')
            ->where('dieline_type', 0);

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
            $customers = getSaleOrBdCustomerIds($userIds);
            $pdfs->where(function ($q) use ($userIds, $customers) {
                $q->whereIn('user_id', $userIds)
                    ->orWhereIn('customer_id', $customers)
                ;
            });
        }

        if (checkUserRoles('Designer')) {
            if (!checkUserRoles("design-manager")) {
                $pdfs->where('designer_name', $user->id)->where('is_approve', 1)->where('design_status', 1);
            }
            $designerLastActivity = DesignerPdfLog::where("user_id", $user->id)->orderBy("created_at", "desc")->first();
        }

        if ($customer != 'all') {
            $pdfs->where('customer_id', $customer);
        }
        $productId = (int) ($request->product_filter ?? 0);
        if ($productId > 0 && checkUserRoles('developer') && empty($searchWithRefNo)) {
            $pdfs->where('product', $productId);
        }

        if ($typeFilter !== 'all' && empty($searchWithRefNo)) {
            $pdfs->where(function ($query) use ($typeFilter) {
                $query->where('product_type', $typeFilter)
                    ->orWhereHas('invoice_detail', function ($detail) use ($typeFilter) {
                        $detail->where('type', $typeFilter);
                    });
            });
        }

        if ($designer && $designer != 'all') {
            $pdfs->where('designer_name', $designer);
        }

        if ($designType !== 'all') {
            $pdfs->where('design_type', $designType);
        }

        if ((!checkUserRoles('it_department') || (int) $request->input('hide_testing', 0) === 1) && $user->id != 10) {
            $pdfs->where('user_id', '!=', 10);
        }


        $counts = collect($statusConditions)->mapWithKeys(function ($condition, $key) use ($pdfs) {
            return [$key => (clone $pdfs)->where($condition)->count()];
        });


        $pdfs->where($statusConditions[$tab]);

        $searchValue = $request->search['value'];
        $totalRecords = $counts[$tab];
        if (!empty($searchValue)) {
            if (!empty($searchWithRefNo)) {
                $pdfs->where(function ($query) use ($searchValue) {
                    $query->where('serial', 'like', '%' . $searchValue . '%')
                        ->orWhereHas('usCustomerOrder', function ($q) use ($searchValue) {
                            $q = searchWithRefNo($q, 'ref_order_id', 'job_date', $searchValue);
                        });
                });
            } else {
                $pdfs->where(function ($query) use ($searchValue, $tab) {
                    $query->where('serial', 'like', '%' . $searchValue . '%')
                        ->orWhere('name', 'like', '%' . $searchValue . '%')
                        ->orWhere('design_type', 'like', '%' . $searchValue . '%')
                        ->orWhereHas('customer', function ($q) use ($searchValue) {
                            $q->where('company_name', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhereHas('designer', function ($q) use ($searchValue) {
                            $q->where('name', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhereHas('sale', function ($q) use ($searchValue) {
                            $q->where('name', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhereHas('usCustomerOrder', function ($q) use ($searchValue) {
                            $q = searchWithRefNo($q, 'ref_order_id', 'job_date', $searchValue);
                        })
                        ->orWhereHas('invoice', function ($q) use ($searchValue) {
                            $q = searchWithRefNo($q, 'id', 'date', $searchValue);
                        })
                        ->orWhereHas('invoice_detail', function ($q) use ($searchValue) {
                            $q->where('expected_country', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhere(function ($q) use ($searchValue) {
                            $statusMap = [
                                0 => 'Pending',
                                1 => 'Approved',
                                2 => 'Rejected',
                                3 => 'Revision',
                                4 => 'Canceled',
                                10 => 'Disp',
                            ];
                            $matching = [];
                            foreach ($statusMap as $id => $text) {
                                if (stripos($text, $searchValue) !== false) {
                                    $matching[] = $id;
                                }
                            }
                            if (!empty($matching)) {
                                $q->whereIn('status', $matching);
                            }
                        })
                        ->orWhere(function ($q) use ($searchValue, $tab) {
                            // Search for "Working" status
                            if (stripos($searchValue, 'Working') !== false && $tab == 'progress') {
                                $q->whereRaw('EXISTS (
                                    SELECT 1 FROM designer_pdf_logs dpl1
                                    WHERE dpl1.pdf_id = pdfs.id
                                    AND dpl1.status IN (?, ?)
                                    AND dpl1.id = (
                                        SELECT MAX(dpl2.id)
                                        FROM designer_pdf_logs dpl2
                                        WHERE dpl2.pdf_id = pdfs.id
                                    )
                                )', ['start', 'resume']);
                            }
                        });
                    if (stripos($searchValue, 'Artwork') !== false) {
                        $query->orWhere('design_type', 'Design');
                    }
                });
            }
        }
        $filteredRecords = (clone $pdfs)->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $adminOrSales = checkUserRoles('admin', 'sales');

        $pdfs = $pdfs->orderBy('id', 'desc')->skip($start)->take($length)->get()->map(function ($pdf) use ($adminOrSales) {
            $combineConditions = $adminOrSales && $pdf->file && !$pdf->status && hasRecordEditAccess($pdf->user_id, $pdf->customer);
            $pdf->showApproveBtn = $combineConditions && ($pdf->design_type == 'Design_Manual' || $pdf->sale_rep_approvel == 1);
            $pdf->showApproveSkuNameBtn = $combineConditions && $pdf->design_type == 'Design' && @$pdf->sale_rep_approvel != 1;
            $pdf->showRevisionButton = $combineConditions && $pdf->design_type == 'Design' && $pdf->ap_status != 2;
            return $pdf;
        });

        $pending_approval_ids = getModulesPendingIds("pdf");

        $designers = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->whereHas('roles', function ($q) {
            $q->where('name', '!=', 'dieline');
        })->pluck('name', 'id')->toArray();
        $isAdmin = checkUserRoles("admin");
        $isSale = checkUserRoles("sales");
        $canReverse = checkUserRoles("sales", "admin");
        $canDispatch = checkUserRoles("admin");
        $data = [];
        $countries = [
            "1" => "pakistan",
            "2" => "china",
            "3" => "usa",
        ];
        foreach ($pdfs as $pdf) {
            $singleRow = [
                "representative" => getUserProfileIcon($pdf->sale),
                "id" => "<button type='button' class='btn btn-sm copy-serial-btn' data-serial='{$pdf->serial}' title='Click to copy serial'>Copy</button>",
                "invoice" => @$pdf->invoice->inv_ref ?? '-',
                "order_no" => @$pdf->usCustomerOrder->order_ref ?? '-',
                "customer" => @$pdf->customer->company_name ?? '-',
                'job' => $pdf->name,
                'type' => $this->getTypeColumnHTML($pdf, $tab),
                'preview' => $this->getFilePreviewColumn($pdf),
                'country' => $this->getCountryColumn($pdf, $countries),
                'created_at' => $this->getDateColumnHTML($pdf, $tab),
                'spell_check' => $this->getSpellCheckColumnHTML($pdf),
                'designer' => $this->getDesignerHTML($pdf, $designers, checkUserRoles('admin', 'design-manager')),
                'status' => view('vendor.voyager.pdf.status', compact('pdf', 'tab', 'canReverse', 'canDispatch', 'pending_approval_ids', 'isSale', 'user'))->render(),
                'designer_progress' => view('vendor.voyager.pdf.designer-progress', compact('pdf', 'tab', 'user', 'designerLastActivity'))->render(),
                'actions' => view('vendor.voyager.pdf.action-buttons', compact('pdf', 'tab', 'user'))->render(),
            ];
            $data[] = $singleRow;
        }
        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
            'overAllCounts' => $counts
        ]);
    }

    public function getDesignerHTML($pdf, $designers, $canChangeDesigner)
    {

        $designerName = @$pdf->designer->name ?? '-';
        $designerId = $pdf->designer_name ?? '';
        $designerOptions = '';
        if ($canChangeDesigner) {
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

    public function getSpellCheckColumnHTML($pdf)
    {
        $spellCheckCount = @$pdf->spell_check_logs_count;
        $html = $spellCheckCount > 0
            ? "<span class='badge badge-warning' style='background-color: #ffc107; color: #000; font-size: 14px; padding: 5px 10px; border-radius: 4px; display: inline-block;'>" . $spellCheckCount . "</span>"
            : "<span style='color: #999;'>-</span>";
        return "<div style='text-align: center;'>$html</div>";
    }

    public function getDateColumnHTML($pdf, $tab)
    {
        $createdAtTimestamp = strtotime($pdf->created_at);
        $createdDate = date('m-d-Y', $createdAtTimestamp);
        $createdTime = date('h:i A', $createdAtTimestamp);
        $createdAt = "<span style='font-size: 12px; color: #666;'>" . $createdDate . "<br><span style='font-size: 11px; color: #999;'> " . $createdTime . "</span>";
        if ($tab == 'approve' && @$pdf->approve) {
            $approvedAtTimestamp = strtotime($pdf->approve->created_at);
            $approvedDate = date('m-d-Y', $approvedAtTimestamp);
            $approvedTime = date('h:i A', $approvedAtTimestamp);
            $createdAt .= "<br><span style='font-size: 12px; color: #28a745;'>" . $approvedDate . "<br><span style='font-size: 11px; color: #81c784;'> " . $approvedTime . "</span>";
        }
        return $createdAt;
    }

    public function getTypeColumnHTML($pdf, $tab)
    {
        $approvalPendingHTML = $pdf->is_approve == 0 ? "<span style='color: red'>/ Tayyab Approval Pending </span>" : "";
        $createdHTML = $pdf->design_status == 0 ? "<span style='color:blue;'>Created</span>" : "";
        $additional = "";
        $designTypeName = $pdf->design_type == "Design" ? "Artwork" : $pdf->design_type;
        if ($pdf->design_type == 'Design') {
            $additional = $approvalPendingHTML;
        } elseif ($pdf->design_type == 'Design_Manual') {
            $additional = $tab == 'progress' ? ($pdf->design_status == 0 ? $createdHTML : $approvalPendingHTML) : "";
        }
        return "<span style='color: green; font-weight: bold; font-style: italic;'> $designTypeName $additional </span>";
    }

    public function getStatusColumn($pdf)
    {
        $a = "";
        $uniqueStyle = "font-weight: bold; font-style: italic;display: flex;justify-content: center;";
        if ($pdf->status == 0) {
            $a .= "<span style='$uniqueStyle'>Pending</span>";
        } elseif ($pdf->status == 1) {
            $a .= "<span style='color: green;$uniqueStyle'>Approved</span>";
        } elseif ($pdf->status == 2) {
            $a .= "<span style='color: red;$uniqueStyle'>Rejected</span>";
        } elseif ($pdf->status == 4) {
            $a .= "<span style='color: red;$uniqueStyle'>Canceled</span>";
        } elseif ($pdf->status == 3) {
            $date = date("Y-m-d H:i", strtotime(@$pdf->lastRevisionLog->created_at));
            $description = @$pdf->lastRevisionLog->description ?? "Revision made without any comments.";
            $a .= "<span class='tooltips'>Revision <span class='tooltiptext'><span style='color: #38b0f1;display: flex;justify-content: center;'>$date</span>: $description</span></span>";
        }
        return $a;
    }


    public function getFilePreviewColumn($pdf)
    {
        $a = "";
        if ($pdf->file != null) {
            if ($pdf->status == 0 && $pdf->design_type == "Design" && $pdf->sale_rep_approvel != 1) {
                $a .= "<span style='color: red; font-weight: bold; font-style: italic;'>Sale Rep Approval Req!</span>";
            }
            if (($pdf->status == 1) || ($pdf->sale_rep_approvel == 1) || (checkUserRoles('admin') || $pdf->design_type == "Dieline" || $pdf->design_type == "Design_Manual")) {
                $url = url('admin/pdfs/' . $pdf->serial . '/preview');
                $a .= "<a type='button' class='btn btn-primary artwork-preview-button' href='{$url}' target='_blank'>Preview</a>";
            }
        }
        return $a;
    }

    public function getCountryColumn($pdf, $countries)
    {
        $country = @$pdf->usCustomerOrder->country;
        if ($country) {
            $country = $countries[$country];
        } else {
            $country = @$pdf->invoice_detail->expected_country ?? null;
        }
        $country = $country == "pakistan" ? "china" : $country;
        $countryImage = $country ? "/images/$country.png" : null;
        if (!$countryImage) {
            return '';
        }
        $html = "<img class='imgclassmain' data-id='1' src='$countryImage' width='50px' height='30px' style='border: 1px solid black;'>";
        if (!empty($pdf->usCustomerOrder->secondary_facility)) {
            $html .= "<div style='font-size:10px;font-weight:700;color:#0f766e;line-height:1;margin-top:2px;'>ColorWing</div>";
        }
        return $html;
    }

    public function create(Request $request)
    {
        $dieLineUsers = User::whereHas("roles", function ($q) {
            $q->where("name", "dieline");
        })->get(["id", "name"]);
        $customers = Customer::get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        return view('vendor.voyager.pdf.create_dieline', compact('users', 'customers', "dieLineUsers"));
    }

    public function store(Request $request)
    {
        $data = Pdf::find($request->record_id);
        if (!$data) {
            $data = new Pdf();
            $data->user_id = Auth::user()->id;
            $data->serial = generateUniqueSerialForPdf();
        }
        $data->customer_id = $request->customer_id;
        $data->size = $request->size;
        $data->style = $request->style;
        $data->name = $request->name;
        $data->design_attribute = $request->design_attribute;
        $data->is_approve = 1;
        $data->designer_name = $request->designer_name2;
        $data->design_type = $request->design_type;
        //        $data->design_status = 1;
        $data->save();
        $check = new LogsPdf();
        $check->pdf_id = $data->id;
        $check->user_id = Auth::user()->id;
        $check->user_type = Auth::user()->role->name;
        $check->status = "created";
        $check->save();
        return redirect(url('admin/pdfs'));
    }

    public function api(Request $request)
    {
        $str = substr($request->id, 3);
        $id = substr($str, 0, -3);
        $data = Pdf::find($id);

        return $data;
    }

    public function edit($serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        $customers = Customer::get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        if ($pdf->design_type == "Dieline") {
            return view('vendor.voyager.pdf.edit_dieline', compact('pdf', 'users', 'customers'));
        } elseif ($pdf->design_type == "Design_Manual") {
            return redirect('/admin/pending-designs/' . $pdf->serial . '/edit');
        } else {
            $invoice = Invoice::find($pdf->invoice_id);
            $sale_represents = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->get();
            if ($invoice->invoice_type == 1) {
                $estimate_detail_id = $pdf->invoice_detail->id;
                $editPDF = true;
                return view('vendor.voyager.commercial-orders.view-order', compact('estimate_detail_id', 'customers', 'sale_represents', 'invoice', "editPDF", "users"));
            }
            $material = UsOrderMaterial::all();

            return view('vendor.voyager.pdf.edit_artwork', compact('pdf', 'users', 'customers', 'sale_represents', 'material', 'invoice'));
        }
    }

    public function getViewOrder($id)
    {
        //        ddWithUserId(43,"okokokokok");
        $pdf = Pdf::with('invoice_detail.order')->where("serial", $id)->first();
        $orderNo = @$pdf->invoice_detail->order->order_ref;
        if (!$orderNo) {
            ddWithUserId(43, $pdf);
            return redirect()->back()->with(["alert-type" => "error", "message" => "Order No not Found"]);
        }
        $invoice = Invoice::find($pdf->invoice_id);
        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();
        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();

        // Duplicate order info
        $currentOrder = \App\Models\UsCustomerOrder::where('pdf_id', $pdf->id)->first();
        $sameCustomerProductOrders = collect();
        if ($currentOrder) {
            $sameCustomerProductOrders = \App\Models\UsCustomerOrder::where('customer_id', $currentOrder->customer_id)
                ->where('image', $currentOrder->image)
                ->where('id', '!=', $currentOrder->id)
                ->where('new_status', 3)
                ->whereNotNull('ref_order_id')
                ->orderBy('id', 'desc')
                ->get(['id', 'ref_order_id', 'job_date']);
        }

        return view('vendor.voyager.production.view-order', compact('pdf', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'invoice', 'orderNo', 'currentOrder', 'sameCustomerProductOrders'));
    }

    public function update(Request $request, $serial)
    {
        DB::beginTransaction();

        $user = Auth::user();
        try {
            $data = Pdf::where("serial", $serial)->first();
            if (!empty($request->checkboxcheck)) {
                $data->checkboxcheck = $request->checkboxcheck;
            }
            if (!empty($request->customer_id)) {
                $data->customer_id = $request->customer_id;
            }

            if (!empty($request->size)) {
                $data->size = $request->size;
            }
            if (!empty($request->style)) {
                $data->style = $request->style;
            }
            if (!empty($request->name)) {
                $data->name = $request->name;
            }
            if (!empty($request->design_attribute)) {
                $data->design_attribute = $request->design_attribute;
            }

            if (!empty($request->status_designer)) {
                $data->status_designer = 0;

                $check = new LogsPdf();
                $check->pdf_id = $data->id;
                $check->user_id = Auth::user()->id;
                $check->user_type = Auth::user()->role->name;
                $check->status = "revision";
                $check->save();
            }
            if (!empty($request->file)) {
                if (checkUserRoles("Designer")) {
                    if (!in_array(@$data->designerPdfLogLast->status, ["start", "resume"])) {
                        DB::rollBack();
                        return redirect()->back()->with(["alert-type" => "error", "message" => "Please Start this Job First"]);
                    }
                    $DesignerPdfLog = new DesignerPdfLog();
                    $DesignerPdfLog->user_id = $user->id;
                    $DesignerPdfLog->pdf_id = $data->id;
                    $DesignerPdfLog->status = "complete";
                    $DesignerPdfLog->save();
                }
                $data->file = $request->file;
                $data->status_designer = 1;

                $versionsCount = $data->file_versions ?? 0;
                $data->file_versions = $versionsCount + 1;

                $check = new LogsPdf();
                $check->pdf_id = $data->id;
                $check->user_id = $user->id;
                $check->user_type = $user->role->name;
                $check->status = "file_upload";
                $check->save();
                $check = new LogsPdf();
                $check->pdf_id = $data->id;
                $check->user_id = $user->id;
                $check->user_type = $user->role->name;
                $check->status = "end_job";
                $check->save();
                $data->status = 0;
                $data->job_status = 0;
            } else {
                $check = new LogsPdf();
                $check->pdf_id = $data->id;
                $check->user_id = $user->id;
                $check->user_type = $user->role->name;
                $check->status = "edit";
                $check->save();
            }
            if ($request->status == 1) {
                $data->status = $request->status;
                $data->end_date = new DateTime();
            }
            $data->save();


            DB::commit();
            if (!empty($request->file)) {
                notifyOnFileAttach($data);
            }
            return redirect(url('admin/pdfs'));
        } catch (\Exception $e) {
            DB::rollBack();
            return $e;
        }
    }


    public function api_update(Request $request)
    {
        try {
            $data = Pdf::find($request->id);
            $data->status = $request->status;
            $data->save();

            return "Successfully Change Status";
        } catch (\Exception $e) {
            return $e;
        }
    }

    public function startpdf(Request $request)
    {
        $data = Pdf::find($request->id);
        $check = new LogsPdf();
        $check->pdf_id = $request->id;
        $check->user_id = Auth::user()->id;
        $check->user_type = Auth::user()->role->name;
        $check->status = "start_job";
        $check->save();
        $data->job_status = 1;
        $data->save();
        return redirect(url('admin/pdfs'));
    }

    //

    public function calender()
    {
        $months = [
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
            11 => 'November',
            12 => 'December',
        ];
        return view('vendor.voyager.pdf.calender', get_defined_vars());
    }

    public function calender_store(Request $request)
    {
        $calenderHoliday = CalendarHoliday::where('month', $request->month)->where('year', $request->year)->first();
        if (!$calenderHoliday) {
            $calenderHoliday = new CalendarHoliday();
        }
        $calenderHoliday->month = $request->month;
        $calenderHoliday->year = $request->year;
        $holidays_dates = null;
        if (!empty($request->dates)) {
            $holidays_dates = json_encode(array_keys($request->dates));
        }
        $calenderHoliday->holidays_dates = $holidays_dates;
        $calenderHoliday->save();
        return redirect()->back();
    }

    public function get_calender_holidays(Request $request)
    {
        $calenderHoliday = CalendarHoliday::where('month', $request->month)->where('year', $request->year)->first();
        if ($calenderHoliday && $calenderHoliday->holidays_dates) {
            return response(json_decode($calenderHoliday->holidays_dates));
        }
        return response([]);
    }

    public function updateStatus(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $pdf = Pdf::with("usCustomerOrder")->find($id);
            if (!$pdf) {
                return ["status" => "error", "message" => "Pdf Not Found"];
            }
            if ($request->status == 3 && (($pdf->design_type === "Design_Manual" && $pdf->design_status == 3) || ($pdf->design_type === "Design" && $pdf->status == 3))) {
                return ["status" => "error", "message" => "Artwork Already Reversed"];
            }
            if ($request->status == 3 && $pdf->status == 1 && $pdf->usCustomerOrder && $pdf->usCustomerOrder->new_status == 3) {
                return ["status" => "error", "message" => "Order Sent In Production"];
            }
            if ($pdf->design_type != "Design_Manual") {
                $invoiceDetail = InvoiceDetail::where('pdf_id', $id)->first();
                if (!$invoiceDetail) {
                    return ["status" => "error", "message" => "Invoice Detail Not Found"];
                }
            }
            if ($request->isRequestFor == 1) {
                $approval = new PendingApproval();
                $approval->module = "pdf";
                $approval->module_id = $id;
                $approval->module_ref_no = @$pdf->usCustomerOrder->order_ref . " - " . $pdf->name;
                $approval->user_id = Auth::user()->id;
                $approval->status_name = "Reverse To Designer";
                $approval->status = 0;
                $approval->comments = $request->comments;
                $approval->request_url = "/admin/pdfs/$id/change-status";
                $approval->request_method = "post";
                $request_payload = $request->except("isRequestFor");
                $approval->request_payload = json_encode($request_payload);
                $approval->customer_id = $pdf->customer_id;
                $approval->approval_roles = "design-manager";
                $approval->approval_sequence = json_encode(["design-manager"]);
                $approval->current_step = 0;
                $approval->save();
                $message = "Request generated Successfully";
            } else {
                if ($request->status == 99) {
                    $pdf->sale_rep_approvel = 0;
                    $pdf->qr_verify = 0;
                    $pdf->save();
                } elseif ($request->status == 40) {
                    $query = UsCustomerOrderLastest::whereHas("order_Detail", function ($q) use ($id) {
                        $q->where("design_id", $id);
                    })->whereIn("status_order", [4, 5])->first();
                    if ($query) {
                        DB::rollBack();
                        return ["status" => "error", "message" => "Please Reverse Query # " . $query->order_ref . " First"];
                    }
                    $pdf->status = 0;
                    $pdf->status_designer = 0;
                    $pdf->design_status = 0;
                } else {
                    $pdf->status = $request->status;
                    if ($pdf->design_type == "Design_Manual" && $request->status == 3) {
                        $pdfDesignerLog = DesignerPdfLog::where("pdf_id", $pdf->id)->orderBy("created_at", "DESC")->first();
                        if ($pdfDesignerLog) {
                            if ($pdfDesignerLog->status == "start" || $pdfDesignerLog->status == "resume") {
                                $pdfDesignerLog->status = "hold";
                                $pdfDesignerLog->save();
                            }
                        }
                        $pdf->design_status = (int)$request->design_status;
                    }
                }
                if ($request->status == 3) {
                    $pdf->sale_rep_approvel = 0;
                    $order = UsCustomerOrder::where("pdf_id", $pdf->id)->first();
                    if ($order) {
                        $order->qc_approve = 0;
                        $order->save();
                    } else {
                        if ($pdf->design_type == "Design") {
                            DB::rollBack();
                            return ["status" => "error", "message" => "Order Not Found"];
                        }
                    }
                }
                $pdf->save();
                if ($request->status == 4 && (checkUserRoles("it_department") || $pdf->design_type == "Design_Manual")) {
                    $order = UsCustomerOrder::where("pdf_id", $pdf->id)->first();
                    if ($order) {
                        $order->new_status = 50;
                        $order->save();
                    }
                    $lastActivity = DesignerPdfLog::where("pdf_id", $pdf->id)->orderBy("created_at", "DESC")->first();
                    if ($lastActivity && in_array($lastActivity->status, ["start", "resume"])) {
                        $DesignerPdfLog = new DesignerPdfLog();
                        $DesignerPdfLog->pdf_id = $lastActivity->pdf_id;
                        $DesignerPdfLog->user_id = $lastActivity->user_id;
                        $DesignerPdfLog->status = "hold";
                        $DesignerPdfLog->save();
                    }
                    if ($pdf->design_type == "Design_Manual") {
                        $existInQueryDetail = UsCustomerOrderLatestDetails::where("design_id", $pdf->id)->first();
                        if ($existInQueryDetail) {
                            $queryNo = $existInQueryDetail->main->order_ref;
                            DB::rollBack();
                            return ["status" => "error", "message" => "Design Selected in Query: $queryNo"];
                        }
                    }
                }
                if (@$invoiceDetail) {
                    $invoiceDetail->pdf_status = 1;
                    $invoiceDetail->save();
                }
                $message = "Status Changed Successfully";
            }

            DB::commit();
            return ["status" => "success", "message" => $message];
        } catch (\Exception $e) {
            DB::rollBack();
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public function getShareApproveLog(Request $request)
    {
        $user_ip = $request->ip();
        $latitude = $request->latitude;
        $longitude = $request->longitude;
        $pdf = $request->pdf;
        $str = substr($pdf, 3);
        $id = substr($str, 0, -3);
        $count = 0;
        $pdf_record = PdfActivityLog::where('pdf_id', $id)->first();

        if ($pdf_record) {
            $count = PdfActivityLog::where('pdf_id', $id)->max('count');
        }


        $pdf_activity = new PdfActivityLog();
        $pdf_activity->latitude = $latitude;
        $pdf_activity->longitude = $longitude;
        $pdf_activity->pdf_id = $id;
        $pdf_activity->user_ip = $user_ip;
        $pdf_activity->count = $count + 1;
        $pdf_activity->save();
    }

    public function getSpellCheckLogs(Request $request, $id)
    {
        try {
            $artworkId = $request->input('artwork_id', $id);
            $artworkRef = $request->input('artwork_ref');

            // Check if table exists
            if (!Schema::hasTable('artwork_request_logs')) {
                return response()->json([
                    'success' => true,
                    'total_count' => 0,
                    'logs' => [],
                    'message' => 'Logs table does not exist yet. Please run migration.'
                ]);
            }

            $query = ArtworkRequestLog::query();

            if ($artworkId) {
                $query->where('artwork_id', $artworkId);
            }
            if ($artworkRef) {
                if ($artworkId) {
                    $query->orWhere('artwork_ref', $artworkRef);
                } else {
                    $query->where('artwork_ref', $artworkRef);
                }
            }

            $logs = $query->with('user:id,name,email')
                ->orderBy('created_at', 'desc')
                ->get();

            $formattedLogs = $logs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'artwork_id' => $log->artwork_id,
                    'artwork_ref' => $log->artwork_ref,
                    'image_url' => $log->image_url,
                    'extracted_text' => $log->extracted_text,
                    'words_count' => $log->words_count ?? 0,
                    'spell_errors_count' => $log->spell_errors_count ?? 0,
                    'grammar_errors_count' => $log->grammar_errors_count ?? 0,
                    'sentences_count' => $log->sentences_count ?? 0,
                    'status' => $log->status ?? 'unknown',
                    'error_message' => $log->error_message,
                    'ip_address' => $log->ip_address,
                    'user_agent' => $log->user_agent,
                    'created_at' => $log->created_at,
                    'created_at_formatted' => $log->created_at ? date('m-d-Y H:i:s', strtotime($log->created_at)) : 'N/A',
                    'user' => $log->user ? [
                        'id' => $log->user->id,
                        'name' => $log->user->name,
                        'email' => $log->user->email
                    ] : null
                ];
            });

            return response()->json([
                'success' => true,
                'total_count' => $logs->count(),
                'logs' => $formattedLogs
            ]);
        } catch (\Exception $e) {
            \Log::error('Spell Check Logs Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'artwork_id' => $request->input('artwork_id', $id),
                'artwork_ref' => $request->input('artwork_ref')
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching logs: ' . $e->getMessage(),
                'logs' => []
            ], 500);
        }
    }

    public function getSpellCheckLogDetail($logId)
    {
        try {
            if (!Schema::hasTable('artwork_request_logs')) {
                return redirect()->back()->with([
                    'alert-type' => 'error',
                    'message' => 'Logs table does not exist yet.'
                ]);
            }

            $log = ArtworkRequestLog::with(['user:id,name,email', 'artwork:id,serial,name'])
                ->find($logId);

            if (!$log) {
                return redirect()->back()->with([
                    'alert-type' => 'error',
                    'message' => 'Log not found.'
                ]);
            }

            return view('vendor.voyager.pdf.spell-check-log-detail', compact('log'));
        } catch (\Exception $e) {
            \Log::error('Spell Check Log Detail Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'log_id' => $logId
            ]);

            return redirect()->back()->with([
                'alert-type' => 'error',
                'message' => 'Error loading log details: ' . $e->getMessage()
            ]);
        }
    }

    public function sendDesigneChangeMail()
    {
        $pdf_id = 1251;
        $pdf = Pdf::find($pdf_id);

        $pre_dig = self::genrateRanDigit();
        $post_dig = self::genrateRanDigit();
        $new_id = $pre_dig . $pdf_id . $post_dig;
        $iv = '1234567887654321';
        $key = 'adlYRTiI245opIMORt@L';
        $encryptedData = base64_encode(openssl_encrypt($new_id, 'aes-256-cbc', $key, 0, $iv));
        $url = "https://approve.print247.us/test-pdf?id=$encryptedData";
        $url = "http://localerpprint247.us/test-pdf?id=$encryptedData";


        $email = 'javed@biztekapps.com';
        $password = config('sensitive.app.mail_test_password');
        $to = 'muhammad2295bilal@gmail.com';

        try {
            //                    $mail->SMTPDebug = SMTP::DEBUG_SERVER;
            //                    $mail->isSMTP();
            //                    $mail->Host = 'send.one.com';
            //                    $mail->SMTPAuth = true;
            //                    $mail->Username = $email;
            //                    $mail->Password = $password;
            //                    $mail->SMTPSecure =  PHPMailer::ENCRYPTION_STARTTLS;
            //                    $mail->Port = 587;


            $mail = new PHPMailer;  //don't use brackets here!
            $mail->IsSMTP();
            $mail->SMTPDebug = 2;
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = "tls";
            $mail->Host = "send.one.com";
            $mail->Port = 587;
            $mail->Username = $email;
            $mail->Password = $password;


            $mail->setFrom($email);
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = 'Quote Request On PRINT247 is Updated';

            $view = view('test.emailtemplate.designechanges', compact('url'))->render();
            $mail->Body = $view;

            if ($mail->send()) {

                echo 'Message has been sent.';
            } else {
                echo 'Message could not be sent. Mailer Error: ' . $mail->ErrorInfo;
            }
        } catch (\Exception $e) {
            echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
        dd('sd');
    }


    public function genrateRanDigit()
    {
        return rand(100, 999);
    }

    public function getApproveSkuName($serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        if (!$pdf) {
            return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'PDF not found']);
        }
        if (!checkUserRoles('admin') && !hasRecordEditAccess($pdf->user_id, $pdf->customer)) {
            return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'You are not authorized for this!']);
        }

        $invoice = Invoice::find($pdf->invoice_id);
        if (!$invoice) {
            return redirect()->back()->with('info', 'Invoice Not found against this pdf');
        }

        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $order_talking = json_decode($invoice->json);

        $invoice_detail = $invoice->estimate_detail->where('pdf_id', $pdf->id)->first();
        $order_detail = $invoice_detail->MainRfqQueryDetail;
        $cmykFinishIdsForMylar = [2, 3];
        $hasPrinting = count(array_filter($order_detail->all_finishing, function ($rec) use ($cmykFinishIdsForMylar) {
            return in_array($rec->finishing_id, $cmykFinishIdsForMylar);
        })) > 0;
        // ddWithUserId(43, "hasPrinting", $hasPrinting);

        $directions = \App\QueryDirection::where('film_roll', 1)->get();

        // Fetch past orders for same customer + same product (image), excluding current order
        $currentOrder = UsCustomerOrder::where('pdf_id', $pdf->id)->first();
        $sameCustomerProductOrders = collect();
        if ($currentOrder) {
            $sameCustomerProductOrders = UsCustomerOrder::where('customer_id', $currentOrder->customer_id)
                ->where('dimension', $currentOrder->dimension)
                ->where('image', $currentOrder->image)
                ->where('id', '!=', $currentOrder->id)
                ->where('new_status', 3)
                ->whereNotNull('ref_order_id')
                ->orderBy('id', 'desc')
                ->get(['id', 'ref_order_id', 'job_date']);
        }


        return view('vendor.voyager.pdf.editskuname', compact(
            'order_talking',
            'pdf',
            'users',
            'customers',
            'sale_represents',
            'invoice',
            'directions',
            'sameCustomerProductOrders',
            'currentOrder',
            'hasPrinting'
        ));
    }

    public function postApproveSkuName(Request $request, $serial)
    {
        $auth_user = Auth::user();

        if (checkUserRoles('admin', 'sales')) {
            DB::beginTransaction();
            try {
                $pdf = Pdf::where("serial", $serial)->first();
                if (!$pdf) {
                    return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'PDF not found']);
                }
                if (!checkUserRoles('admin')) {
                    if ($pdf->status == 4) {
                        return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'PDF Cancelled']);
                    }

                    if (!hasRecordEditAccess($pdf->user_id, $pdf->customer)) {
                        return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'You are not authorized for this!']);
                    }
                    if ($pdf->sale_rep_approvel == 1) {
                        return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'SKU names Already updated']);
                    }
                }
                $invoice = Invoice::find($pdf->invoice_id);
                if (!$invoice) {
                    return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'Invoice Not found against this pdf']);
                }
                $invoice_detail = $invoice->estimate_detail->where('pdf_id', $pdf->id)->first();
                $order_detail = $invoice_detail->MainRfqQueryDetail;
                $cmykFinishIdsForMylar = [2, 3];
                $hasPrinting = count(array_filter($order_detail->all_finishing, function ($rec) use ($cmykFinishIdsForMylar) {
                    return in_array($rec->finishing_id, $cmykFinishIdsForMylar);
                })) > 0;
                $printingValidation = [];

                if ($pdf->film_roll) {

                    if ($hasPrinting) {
                        $printingValidation = [
                            'roll_direction' => 'required|exists:query_directions,name2',
                            'ups_on_roll' => 'required|integer|min:1',
                            'eye_mark' => 'required|string',
                        ];
                    }
                    $validator = Validator::make($request->all(), array_merge($printingValidation, [
                        'outer_diameter' => 'required|numeric|min:0',
                        'core_diameter' => 'required|numeric|min:0',
                    ]));

                    if ($validator->fails()) {
                        return redirect()->back()->with(["alert-type" => "error", "message" => $validator->errors()->first()]);
                    }
                }




                $sku_name = $request->sku_name[0];
                $encoded_sku_names = json_encode($sku_name);


                $invoice_detail = InvoiceDetail::where('pdf_id', $pdf->id)->first();

                if (!$invoice_detail) {
                    DB::rollBack();
                    return redirect()->back()->with(["alert-type" => "error", "message" => "Invoice Detail Not Found"]);
                }

                if ($invoice_detail->invoice_main->id > maxInvIdForJson()) {
                    //handle with query detail table
                    $queryDetail = UsCustomerOrderLatestDetails::find($invoice_detail->query_detail_id);
                    $queryDetail->sku_name = $encoded_sku_names;
                    $queryDetail->save();
                } else {
                    // handle with json
                    $jsonData = json_decode($invoice_detail->json, true);
                    $jsonData['sku_name'] = $encoded_sku_names;
                    $updatedJson = json_encode($jsonData);
                    $invoice_detail->json = $updatedJson;
                    $invoice_detail->save();
                }



                $us_customer_order = UsCustomerOrder::where('pdf_id', $pdf->id)->first();
                if (!$us_customer_order) {
                    DB::rollBack();
                    return redirect()->back()->with(["alert-type" => "error", "message" => "Order Not Found"]);
                }
                $us_customer_order->sku_name = $encoded_sku_names;
                $us_customer_order->old_order_no = null;
                if ($request->filled('old_order_no')) {
                    if (!empty($request->old_order_no)) {
                        $oldOrder = UsCustomerOrder::where('ref_order_id', $request->old_order_no)->where("customer_id", $us_customer_order->customer_id)->where("new_status", 3)->first();
                        if (!$oldOrder) {
                            return redirect()->back()->with(["alert-type" => "error", "message" => "Old Order Not Found"]);
                        }
                        $us_customer_order->old_order_no = $request->old_order_no;
                    }
                }
                if ($request->filled('duplicate_remarks')) {
                    $us_customer_order->duplicate_remarks = $request->duplicate_remarks;
                }
                $us_customer_order->save();
                if ($pdf->film_roll) {

                    $pdf->outer_diameter = $request->outer_diameter;
                    $pdf->core_diameter = $request->core_diameter;
                    if ($hasPrinting) {
                        $pdf->ups_on_roll = $request->ups_on_roll;
                        $pdf->eye_mark = $request->eye_mark;
                        $pdf->roll_direction = $request->roll_direction;
                    }
                }
                $pdf->sale_rep_approvel = 1;
                $pdf->save();


                updateSkuNamesAndQty($us_customer_order);


                DB::commit();
                return redirect('/admin/pdfs')->with(['alert-type' => 'success', 'message' => 'SKU names updated successfully']);
            } catch (\Exception $e) {
                DB::rollBack();
                dd($e);
            }
        } else {
            return redirect('/admin/pdfs')->with(['alert-type' => 'error', 'message' => 'You are not authorized for this!']);
        }
    }

    public function approveArtwork(Request $request, $serial)
    {
        $validator = Validator::make($request->all(), [
            'proof' => 'required',
        ]);
        if ($validator->fails() && !checkUserRoles("developer")) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
            }
            return redirect()->back()->with(['alert-type' => 'error', 'message' => $validator->errors()->first()]);
        }
        $pdf = Pdf::where("serial", $serial)->first();
        if ($pdf) {
            if (!checkUserRoles('admin') && !hasRecordEditAccess($pdf->user_id, $pdf->customer)) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => 'You are not authorized for this!'], 403);
                }
                return redirect(url('admin/pdfs'))->with(['alert-type' => 'error', 'message' => 'You are not authorized for this!']);
            }
            $pdf->proof = $request->proof;
            $pdf->status = 1;
            $pdf->send_to_dieline = 6;
            $pdf->approved_at = now();
            $pdf->save();
            $order = UsCustomerOrder::where("pdf_id", $pdf->id)->first();
            if ($order) {
                $order->qc_approve = 1;
                $order->save();
            }

            // Sales rep approved -> OCR-scan the artwork for restricted keywords (hemp/THC/...).
            // Runs after the response is sent; QC sees the report on the Production browse page.
            try {
                app(\App\Services\ArtworkKeywordScanService::class)->queueScan($pdf);
            } catch (\Throwable $e) {
                \Log::error('Could not queue artwork keyword scan', ['pdf_id' => $pdf->id, 'error' => $e->getMessage()]);
            }

            $url = url("admin/pdfs");
            if ($request->is_dieline == "yes") {
                $url = url("admin/pending-dielines");
            }
            $log = new LogsPdf();
            $log->pdf_id = $pdf->id;
            $log->user_id = Auth::user()->id;
            $log->user_type = "Sale";
            $log->status = "approve";
            $log->save();


            $pendingApproval = PendingApproval::where('module', 'pdf')->where('module_id', $pdf->id)->where("status_name", "Reverse To Designer")->where('status', 0)->first();
            if ($pendingApproval) {
                $pendingApproval->status = 1;
                $pendingApproval->save();
            }
            if ($pdf->serial == "CHJJB6A340E2A832002L2087G114420260618") {
                zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), 'Peptide Script Artwork Approved and sent for QC');
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => 'Artwork Approved Successfully']);
            }
            return redirect($url)->with('success', "Artwork Approved Successfully");
        } else {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Artwork not found'], 404);
            }
            return redirect()->back()->with('error', "Artwork not found");
        }
    }

    public function pdfpiechart(Request $request)
    {
        if (@$request->start_date && $request->end_date) {
            $start_date = @$request->start_date;
            $end_date = $request->end_date;
            $start_date = $request->start_date;
            $end_date = $request->end_date;
            $pdf = Pdf::selectRaw('status, COUNT(*) as count')->where('design_type', $request->design_type)->whereBetween('created_at', [$start_date, $end_date])->groupBy('status')->get()->toArray();
        } else {
            $pdf = Pdf::selectRaw('status, COUNT(*) as count')->where('design_type', $request->design_type)->whereYear('created_at', Carbon::now()->year)
                ->whereMonth('created_at', Carbon::now()->month)->groupBy('status')
                ->get()->toArray();
        }


        foreach ($pdf as $key => $single) {
            if ($single['status'] == 0) {
                $pdf[$key]['name'] = "QUE";
            } elseif ($single['status'] == 1) {
                $pdf[$key]['name'] = "Approve";
            } elseif ($single['status'] == 3) {
                $pdf[$key]['name'] = "Revision";
            } elseif ($single['status'] == 2) {
                $pdf[$key]['name'] = "Rejected";
            } elseif ($single['status'] == 10) {
                $pdf[$key]['name'] = "Disp";
            } elseif ($single['status'] == 4) {
                $pdf[$key]['name'] = "Cancelled";
            }
        }
        return json_encode($pdf);
    }

    public function pdftopgraph(Request $request)
    {
        $datColumn = $request->design_type == 'Dieline' ? 'created_at' : 'approved_at';
        if (@$request->year) {
            $currentYear = $request->year;
            $pdf = DB::table('pdfs')
                ->selectRaw("designer_name, MONTH($datColumn) as month, COUNT(*) as count")
                ->whereYear('created_at', $currentYear)
                ->where('status', 1)->where('design_type', $request->design_type)
                ->where('design_type', 'Design')
                ->groupBy('designer_name', 'month')
                ->get();
        } else {
            $currentYear = Carbon::now()->year;
            $pdf = DB::table('pdfs')
                ->selectRaw("designer_name, MONTH($datColumn) as month, COUNT(*) as count")
                ->whereYear('created_at', $currentYear)->where('design_type', $request->design_type)
                ->where('status', 1)
                ->where('design_type', 'Design')
                ->groupBy('designer_name', 'month')
                ->get();


            //            dd($pdf);
        }
        $results = [
            'january' => [],
            'february' => [],
            'march' => [],
            'april' => [],
            'may' => [],
            'june' => [],
            'july' => [],
            'august' => [],
            'september' => [],
            'october' => [],
            'november' => [],
            'december' => []
        ];
        // Loop through the data and format it by month
        foreach ($pdf as $row) {
            //            $monthName = strtolower(Carbon::createFromFormat('m', 2)->format('F')); // Get the full month name

            $monthName = strtolower(date('F', mktime(0, 0, 0, $row->month, 1))); // Get the full month name
            $User = DB::table('users')->where('id', $row->designer_name)->first();
            $results[$monthName][@$User->name][] = $row->count; // Set designer name as key and count as value

        }
        //            dd($results);
        foreach ($results as $keymonth => $singleresult) {
            arsort($singleresult);
            $results[$keymonth] = $singleresult;
        }
        $keynname = [
            'january' => 'Jan',
            'february' => 'Feb',
            'march' => 'Mar',
            'april' => 'Apr',
            'may' => 'May',
            'june' => 'June',
            'july' => 'July',
            'august' => 'Aug',
            'september' => 'Sep',
            'october' => 'Oct',
            'november' => 'Nov',
            'december' => 'Dec'
        ];
        $newdata = [];
        foreach ($results as $keymonth => $singleresult) {
            $newkey = $keynname[$keymonth];
            $newdata[$newkey] = $singleresult;
        }
        $results = $newdata;
        return json_encode($results);
    }

    public function accuracy(Request $request)
    {
        $result = [];
        if ($request->from && $request->to) {
            $pdfs = Pdf::whereBetween('created_at', [$request->from, $request->to]) // Apply date range
                ->where('status', 1)->where('design_type', $request->design_type)
                ->orderBy('created_at', 'desc')
                ->get(['id', 'designer_name']) // Get the ID and designer name
                ->groupBy('designer_name') // Group by designer name
                ->map(function ($group) {
                    return $group->pluck('id'); // Pluck IDs for each designer
                })->toArray();
        } else {
            $pdfs = Pdf::where('created_at', '>=', now()->subDays(30))->where('status', 1)->where('design_type', $request->design_type)
                ->orderBy('created_at', 'desc')
                ->get(['id', 'designer_name']) // Get the ID and designer name
                ->groupBy('designer_name') // Group by designer name
                ->map(function ($group) {
                    return $group->pluck('id'); // Pluck IDs for each designer
                })->toArray();
        }

        foreach ($pdfs as $key11 => $singleuserids) {
            $logCounts = LogsPdf::whereIn('pdf_id', $singleuserids)->where('status', 'revision')
                ->selectRaw('pdf_id, COUNT(*) as log_count')
                ->groupBy('pdf_id')
                ->pluck('log_count', 'pdf_id')
                ->toArray();
            foreach ($singleuserids as $id) {
                if (!isset($logCounts[$id])) {
                    $logCounts[$id] = 0; // Set count to 0 for missing IDs
                }
            }
            foreach ($logCounts as $key => $logCount) {
                if ($logCount > 10) {
                    $logCounts[$key] = 10; // Set to 3 if greater than 3
                }
            }
            $arrused = [0 => 1, 1 => 0.5, 2 => 0, 3 => -0.5, 4 => -1, 5 => -1.5, 6 => -2, 7 => -2.5, 8 => -3, 9 => -3.5, 10 => -4];
            foreach ($logCounts as $key => $value) {
                $logCounts[$key] = $arrused[$value];
            }
            $total = count($logCounts);
            $resultsum = array_sum($logCounts);
            $totalval = ($resultsum * 100) / $total;
            $user = User::whereHas('roles', function ($q) {
                $q->where('name', 'active_designer');
            })->find($key11);

            if (@$user) {
                $result[$user->name] = round($totalval, 2);
            }
        }
        arsort($result);

        return json_encode($result);
        // Output the percentage results
        //        print_r($percentageResults);


    }

    public function updateDesigner(Request $request)
    {


        $pdf_serial = $request->query('serial');
        $new_designer_id = $request->query('status');

        $pdf = Pdf::where('serial', $pdf_serial)->first();
        if (!$pdf) {
            return response()->json([
                'data' => false,
                'message' => 'Pdf Not Found'
            ]);
        }
        DB::beginTransaction();
        try {

            $designerPdfLog = DesignerPdfLog::where('pdf_id', $pdf->id)->whereIn('status', ['start', 'resume'])->first();
            if ($designerPdfLog) {
                $newDesignerPdfLog = new DesignerPdfLog();
                $newDesignerPdfLog->pdf_id = $pdf->id;
                $newDesignerPdfLog->user_id = $pdf->designer_name;
                $newDesignerPdfLog->status = 'hold';
                $newDesignerPdfLog->save();
            }
            $pdf->designer_name = $new_designer_id;
            $pdf->send_to_dieline = 2;
            $pdf->save();
            //aslo hold designer progress if continue
            DB::commit();
            $designerChangeMessages = [
                "Designer swap complete! Let's see what magic the new artist brings!",
                "Voila! The canvas is ready for a fresh artistic touch!",
                "Designer change locked in! Prepare for a creative masterpiece!",
                "Out with the old, in with the bold! The new designer's on it!",
                "Switcheroo! The artwork just got a new creative mind at the helm!",
                "New designer, new vibes! The art’s about to get even better!",
                "Change is in the air! A fresh designer brings fresh flair!",
                "The designer shuffle is done! Let the creativity flow!",
                "Done! The artwork’s in good hands with a new designer!",
                "Artist update complete! Time to watch the creativity unfold!"
            ];

            $randomMessage = $designerChangeMessages[array_rand($designerChangeMessages)];

            return response()->json([
                'data' => true,
                'message' => $randomMessage
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'data' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function copySKUNames(Request $request, $serial)
    {
        $pdf = Pdf::whereHas("invoice_detail")->with("invoice_detail")->where("serial", $serial)->first();
        if ($pdf) {
            if (!checkUserRoles("admin") && $pdf->user_id != Auth::user()->id) {
                return redirect("admin/pdfs")->with(["alert-type" => "error", "message" => "Access Denied"]);
            }
            $detailJson = json_decode($pdf->invoice_detail->json);
            $no_of_sku = $detailJson->no_of_qty;
            $customer_id = $pdf->customer_id;
            $details = InvoiceDetail::whereHas("invoice_main", function ($q) use ($customer_id) {
                $q->where("customer_id", $customer_id);
            })
                ->where("pdf_id", "!=", $pdf->id)
                ->whereJsonContains("json->no_of_qty", $no_of_sku)->get();
            $skuNames = [];

            foreach ($details as $detail) {
                $json = json_decode($pdf->invoice_detail->json);
                $names = implode(",,, ", json_decode($json->sku_name));
                $skuNames[] = ["id" => $detail->id, "heading" => $detail->heading, "names" => $names];
            }
            return view("vendor.voyager.pdf.copy-sku-name", compact("skuNames", "pdf"));
        } else {
            return redirect("admin/pdfs")->with(["alert-type" => "error", "message" => "Order Not found"]);
        }
    }

    public function updateCopySKUNames(Request $request, $serial)
    {
        $pdf = Pdf::whereHas("invoice_detail")->with("invoice_detail")->where("serial", $serial)->first();

        if ($pdf) {
            $detailJson = json_decode($pdf->invoice_detail->json);
            $no_of_sku = $detailJson->no_of_qty;
            $customer_id = $pdf->customer_id;

            $detail_id = $request->detail_id;
            $detail = InvoiceDetail::whereHas("invoice_main", function ($q) use ($customer_id) {
                $q->where("customer_id", $customer_id);
            })
                ->where("pdf_id", "!=", $pdf->id)
                ->where("id", "!=", $detail_id)
                ->whereJsonContains("json->no_of_qty", $no_of_sku)->first();

            if ($detail) {
                $json = json_decode($detail->json);
                $skuNames = $json->sku_name;

                $pdfDetail = $pdf->invoice_detail;
                $pdfDetailJson = json_decode($pdfDetail->json, true);
                $pdfDetailJson["sku_name"] = $skuNames;
                $pdfDetail->json = json_encode($pdfDetailJson);
                $pdfDetail->save();

                return redirect("admin/pdfs")->with(["alert-type" => "success", "message" => "Sku Names Copied Successfully"]);
            } else {
                return redirect("admin/pdfs")->with(["alert-type" => "error", "message" => "Order Not found"]);
            }
        } else {
            return redirect("admin/pdfs")->with(["alert-type" => "error", "message" => "Order Not found"]);
        }
    }

    public function downloadFile($serial)
    {
        // try {
        $arr = explode('-', $serial);
        if (count($arr) > 2) {
            abort(404);
        }

        $serial = $arr[0];
        $pdf = Pdf::where('serial', $serial)->first();
        if (!$pdf) {
            abort(404);
        }

        $version = @$arr[1] ?? $pdf->file_versions;
        if ($version > $pdf->file_versions || $version == 0) {
            abort(404);
        }
        if ($version == $pdf->file_versions) {
            $url = $pdf->file;
        } else {
            $v = $version - 1;
            $audits = Audit::where('auditable_type', 'App\\Pdf')
                ->where('auditable_id', $pdf->id)
                ->where('new_values', 'like', '%file%')
                ->orderBy('id', 'asc')
                ->get();

            $files = [];
            foreach ($audits as $audit) {
                $newValues = json_decode($audit->new_values, true);
                if (isset($newValues['file'])) {
                    $files[] = $newValues['file'];
                }
            }

            if (!isset($files[$v])) {
                abort(404);
            }

            $url = $files[$v];
        }





        $response = Http::get($url);

        if ($response->failed()) {
            abort(500);
        }

        $name = $pdf->name ?? 'Untitled';
        $name = preg_replace('/[^a-zA-Z0-9]/', ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name);
        $fileName = "{$name} - V{$version}.pdf";

        // stream remote pdf
        return response()->streamDownload(function () use ($response) {
            echo $response->body();
        }, $fileName, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
        // } catch (\Throwable $e) {
        //     abort(500);
        // }
    }

    public function revision(Request $request, $serial)
    {
        $user = Auth::user();
        $pdf = Pdf::where("serial", $serial)->first();
        if ($pdf) {
            $log = new LogsPdf();
            $log->pdf_id = $pdf->id;
            $log->user_id = $user->id;
            $log->user_type = $user->role->name;
            $log->status = "revision";
            $log->description = $request->revision;
            $log->save();

            $pdf->status = 3;
            $pdf->save();

            $pendingApproval = PendingApproval::where('module', 'pdf')->where('module_id', $pdf->id)->where("status_name", "Reverse To Designer")->where('status', 0)->first();
            if ($pendingApproval) {
                $pendingApproval->status = 2;
                $pendingApproval->action_by = $user->id;
                $approvedBy = json_decode($pendingApproval->approved_by) ?? [];
                $approvedBy[] = $user->id;
                $pendingApproval->approved_by = json_encode($approvedBy);
                $pendingApproval->save();
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => 'Revision Requested Successfully']);
            }
            return redirect("admin/pdfs")->with(["alert-type" => "success", "message" => "Revision Requested Successfully"]);
        } else {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Pdf Not Found'], 404);
            }
            return redirect("admin/pdfs")->with(["alert-type" => "error", "message" => "Pdf Not Found"]);
        }
    }


    public function preview(Request $request, $serial)
    {
        $data = Pdf::with("invoice_detail", "usCustomerOrder")->withCount('revision')->where("serial", $serial)->first();
        if (!$data) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Artwork Not Found"]);
        }
        $user = Auth::user();
        $user_id = $user->id;
        $checkIds = [
            $data->user_id,
            optional($data->customer)->sale_representative,
            optional($data->customer)->bd_id,
            $data->designer_name,
        ];
        $parent = UserUser::where("child_id", $data->user_id)->first();
        if ($parent) {
            $checkIds[] = $parent->parent_id;
        }
        if (!checkUserRoles("sales", "Designer") || in_array($user_id, $checkIds)) {
            $ipAddress = $request->ip();
            return view('test.spec_sheet_old', compact('data', 'ipAddress'));
        }
        return redirect()->back()->with(["alert-type" => "error", "message" => "Access Denied"]);
    }

    public function designDetails($id)
    {
        $design = Pdf::find($id);
        if ($design) {
            $material_id = $design->material_id;
            $finishes_value_with_ids = $design->pdf_finishes->pluck("value", "finishing_option_id")->toArray();
            $finishes = DB::table("finishing_options")->select("id", "name")->whereIn("id", array_keys($finishes_value_with_ids))->get();
            $finishes_value = array_filter($finishes_value_with_ids);
            foreach ($finishes as $finish) {
                if (array_key_exists($finish->id, $finishes_value)) {
                    $finish->value = $finishes_value[$finish->id];
                }
            }
            $micron = $design->thickness_micron;
            $mill = $design->thickness_mill;
            $data = compact("material_id", "finishes", 'design');
            return ["status" => "success", "data" => $data];
        } else {
            return ["status" => "error", "message" => "Design Not Found"];
        }
    }

    public function changeJobStatus($serial, $status)
    {
        $user = Auth::user();
        if (checkUserRoles("Designer")) {
            $pdf = Pdf::where("serial", $serial)->first();
            if (!$pdf) {
                return response()->json(["status" => "error", "message" => "Artwork Not Found"]);
            }
            if ($pdf->status == 4) {
                return response()->json(["status" => "error", "message" => "Artwork has been cancelled"]);
            }
            if ($pdf->designer_name != $user->id) {
                return response()->json(["status" => "error", "message" => "Designer Not Found"]);
            }
            if ($pdf->design_type == "Design_Manual" && $pdf->design_status == 0) {
                return response()->json(["status" => "error", "message" => "Artwork Reversed to Rep"]);
            }

            $rules = [
                'start' => [
                    'same' => 'Job is already started',
                    'next' => ['hold', 'complete']
                ],
                'hold' => [
                    'same' => 'Job is already on hold',
                    'next' => ['resume']
                ],
                'resume' => [
                    'same' => 'Job is already In-Progress',
                    'next' => ['hold', 'complete']
                ],
                'complete' => [
                    'same' => 'Job is already Completed',
                    'next' => ['start']
                ],
            ];

            $pdfLastActivity = $pdf->designerPdfLogLast;
            //            dd($pdfLastActivity,$pdf);
            $pdfNextStatuses = ["start"];
            if ($pdfLastActivity) {
                $pdfNextStatuses = $rules[$pdfLastActivity->status]['next'];
                if (isset($rules[$status])) {
                    if ($pdfLastActivity->status == $status) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $rules[$status]['same']
                        ]);
                    }
                } else {
                    return response()->json(['status' => 'error', 'message' => 'In-Valid Status1']);
                }
            }
            if (!in_array($status, $pdfNextStatuses)) {
                return response()->json(["status" => "error", "message" => "In-Valid Status2"]);
            }

            $lastActivity = DesignerPdfLog::where("user_id", $user->id)->orderBy("created_at", "DESC")->first();
            $lastStatus = @$lastActivity->status ?? "complete";


            if ($status == "start" || $status == "resume") {
                if (in_array($lastStatus, ["complete", "hold"])) {
                    $DesignerPdfLog = new DesignerPdfLog();
                    $DesignerPdfLog->user_id = $user->id;
                    $DesignerPdfLog->pdf_id = $pdf->id;
                    $DesignerPdfLog->status = $status;
                    $DesignerPdfLog->save();
                    return response()->json(["status" => "success", "message" => "Job Started Successfully"]);
                } else {
                    $serial = $lastActivity->pdf->serial;
                    return response()->json(["status" => "error", "message" => "Another Job ($serial) is In-Progress\nPlease Hold that job and then start this"]);
                }
            } elseif ($status == "hold" || $status == "complete") {
                if (in_array($lastStatus, ["start", "resume"])) {
                    $DesignerPdfLog = new DesignerPdfLog();
                    $DesignerPdfLog->user_id = $user->id;
                    $DesignerPdfLog->pdf_id = $pdf->id;
                    $DesignerPdfLog->status = $status;
                    $DesignerPdfLog->save();
                    return response()->json(["status" => "success", "message" => "Job " . ucfirst($status) . " Successfully"]);
                } else {
                    return response()->json(["status" => "error", "message" => "Job isn't started yet, Please Start and then $status"]);
                }
            } else {
                return response()->json(["status" => "error", "message" => "In-Valid Status3"]);
            }
        } else {
            return response()->json(["status" => "error", "message" => "Access Error"]);
        }
    }
}
