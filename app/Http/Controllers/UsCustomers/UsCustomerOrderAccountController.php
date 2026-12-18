<?php

namespace App\Http\Controllers\UsCustomers;

use App\AdminSetting;
use App\Audit;
use App\CountrySource;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OdooController;
use App\LogsPdf;
use App\MergeInvoice;
use App\Models\ChangingInvoice;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\InvoiceDiscount;
use App\InvoiceAdjustment;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use App\PackingListsCarton;
use App\ReferralCommissionLog;
use App\Services\Odoo\AccountMoveService;
use App\Traits\Notification;
use App\Traits\ShipmentTracking;
use App\Traits\UpdateData;
use App\Traits\Whatsapp;
use App\UpsShipmentService;
use App\UserUser;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Facility;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Models\UsCustomerOrderImg;
use Illuminate\Support\Facades\Auth;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\Representative;
use App\Traits\ChatMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use App\Exports\InvoiceExport;
use App\Models\ActiveScope;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Cache;
use App\PendingApproval;

class UsCustomerOrderAccountController extends Controller
{
    use UpdateData, Notification, Whatsapp, ShipmentTracking;

    public $invoiceController;

    public function __construct()
    {
        $this->invoiceController = new InvoiceController();
    }


    public function index(Request $request)
    {
        $tabs = ["manual_invoices"];
        if (checkUserRoles("sales", "supervisor", "admin")) {
            $tabs[] = "merge_invoices";
        }
        $tabs[] = "pending_order_invoices";
        if (checkUserRoles("admin", "accountant")) {
            $tabs[] = "pending_odoo";
        }
        $tabs[] = "complete_order_invoices";
        if(checkUserRoles("developer")) {
            $tabs[] = "cancelled_invoices";
            $tabs[] = "all";
        }

        // if(Auth::user()->id == 43){
        return view('vendor.voyager.query-account.browse', compact('tabs'));
        // }
        $dateFilters = dateFilters();
        $date = $request->date_filter ?? array_key_first($dateFilters);

        $allInvoices = Invoice::with([
            'customer_payment_status_detail',
            'estimate_detail.pdf_main',
            'customer',
            'customer_ship_to',
            'querymain',
            'children',
            'parent',
        ])
            ->orderBy('id', 'desc')
            ->where('inv_type', 'estimate')
            ->where('status', 2)
            ->whereNull('superseded_at')
            ->whereNull("p_id");
        if (array_key_exists($date, $dateFilters)) {
            $allInvoices = $allInvoices->whereBetween("date", $dateFilters[$date]);
        }

        $user = Auth::user();
        $user_id = $user->id;
        if ($user->hasRole('sale-head')) {
            $userids = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
            $userids[] = auth()->user()->id;
            $saleRepCustomer_ids = getSaleOrBdCustomerIds($userids);
            $allInvoices = $allInvoices->where(function ($query) use ($userids, $saleRepCustomer_ids) {
                $query->wherein('sale_rep', $userids)
                    ->orWhereIn('customer_id', $saleRepCustomer_ids);
            });
        } elseif ($user->hasRole('sales')) {
            $saleRepCustomer_ids = getSaleOrBdCustomerIds([$user_id]);
            $allInvoices = $allInvoices->where(function ($query) use ($user_id, $saleRepCustomer_ids) {
                $query->where('sale_rep', $user_id)
                    ->orWhereIn('customer_id', $saleRepCustomer_ids);
            });
        }

        $allInvoices = $allInvoices->get();

        $approvePDF_IDs = UsCustomerOrder::where('new_status', 3)->whereNotNull("pdf_id")->pluck("pdf_id")->toArray();

        foreach ($allInvoices as $invoice) {
            if ($invoice->po_num != "merge") {
                $this->handelInvoiceCompletePendingTab($invoice, $approvePDF_IDs);
            } else {
                foreach ($invoice->children as $child_inv) {
                    $this->handelInvoiceCompletePendingTab($child_inv, $approvePDF_IDs, true);
                }
                $statuses = $invoice->children->pluck("invoice_status")->toArray();
                $invoice->invoice_status = in_array("complete", $statuses) ? "complete" : "pending";
            }
        }
        $allInvoices = $allInvoices->groupBy("invoice_status");
        $pending_approval_ids = getModulesPendingIds("invoice");

        $shipmentServices = UpsShipmentService::where("status", "active")->get();

        $canChangeShipmentOption = checkUserRoles("it_department") && is_dev();

        $disCountRequestIds = InvoiceDiscount::whereIn("status", [0, 2])->pluck("invoice_id")->toArray();
        $invoiceAdjustmentMeta = $this->invoiceAdjustmentMeta();
        $adjustmentMaxedInvoiceIds = array_keys(array_filter($invoiceAdjustmentMeta, function ($meta) {
            return !empty($meta['has_pending']);
        }));
        return view('vendor.voyager.query-account.index', compact('allInvoices', "user_id", "pending_approval_ids", "shipmentServices", "canChangeShipmentOption", "disCountRequestIds", "adjustmentMaxedInvoiceIds", "invoiceAdjustmentMeta"));
    }

    public function getTableData(Request $request)
    {
        $tab = $request->tab;
        $searchWithRefNo = $request->searchWithRefNo;

        $customer = (int)$request->input('customer', 0);
        $saleRep = (int)$request->input('sale_rep', 0);
        $paymentStatus = $request->input('payment_status', 'all');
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
        $user = Auth::user();
        $dateFilters = dateFilters();
        $date = $request->date_filter ?? array_key_first($dateFilters);
        if (!empty($searchWithRefNo)) {
            $customer = $saleRep = 0;
            $paymentStatus = 'all';
            $departmentFilter = 'all';
            $typeFilter = 'all';
            $date = $tab = "all";
        }
        // dd($searchWithRefNo,$tab,$customer,$saleRep,$date);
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

        $invoices = Invoice::with([
            'sale_person_name:id,name,color,whatsapp',
            'querymain:id,ref_order_id,job_date,project_id',
            'querymain.project:id,project_no,serial',
            'customer:id,company_name,currency_id,sale_representative',
            'customer.currency:id,code',
            'customer_ship_to:id,state',
            'customer_payment_status_detail:id,invoice_id,amount,payment_head_id',
            'customer_payment_status_detail.paymentHead:id,manually_paid,is_verified',
            'parent:id,p_id',
            'estimate_detail:id,invoice_id,heading,expected_country,json,pdf_id,type',
            'estimate_detail.pdf_main:id',
            'estimate_detail.order:id,ref_order_id,new_status,invoice_detail_id,country'
        ])
            ->select("id", "tags", "ship_to", "status", "sale_rep", "sale_person", "customer_id", "date", "po_num", "total", "payment_status", "odoo_id", "odoo_status", "invoice_type", "p_id", "last_production_time","manual_cancel_tag")
            ->where('inv_type', 'estimate')
            // ->whereNull('superseded_at')
            // ->where('status', 2)
            ->whereHas('customer', function ($query) {
                $query->whereIn('company_id', getCompanyIdForAccountantRole());
            })
            ->withCount([
                'estimate_detail as total_orders_count',
                'estimate_detail as production_orders_count' => function ($q) {
                    $q->whereHas('order', function ($qq) {
                        $qq->where('new_status', 3);
                    });
                },
                'estimate_detail as work_orders_count' => function ($q) {
                    $q->whereHas('pdf_main');
                },
                'customer_payment_status_detail as customer_payment_status_detail_count',
                'children as children_count',
            ]);

        // Soft-deleted successors stay hidden unless developer ref-search,
        // or when browsing Cancelled / All (those tabs should still surface them).
        $skipStatusGate = !empty($searchWithRefNo) && checkUserRoles('developer');
        if (!$skipStatusGate && !in_array($tab, ['cancelled_invoices', 'all'], true)) {
            $invoices = $invoices->whereNull('superseded_at');
        }


        if (isset($dateRange)) {
            $invoices = $invoices->whereBetween("date", $dateRange);
        }

        
        if ($customer > 0) {
            $invoices = $invoices->where('customer_id', $customer);
        }
        if ($saleRep > 0) {
            $invoices = $invoices->where('sale_rep', $saleRep);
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
            $invoices = $invoices->whereIn('sale_rep', $departmentSaleRepIds ?: [0]);
        }

        if ($paymentStatus === 'not_paid') {
            $invoices = $invoices->where(function ($query) {
                $query->where('payment_status', 0)->orWhereNull('payment_status');
            });
        } elseif ($paymentStatus === 'partially_paid') {
            $invoices = $invoices->where('payment_status', 1);
        } else        if ($paymentStatus === 'fully_paid') {
            $invoices = $invoices->where('payment_status', 2);
        }

        $productId = (int) $request->input('product_filter', 0);
        if ($productId > 0 && checkUserRoles('developer') && empty($searchWithRefNo)) {
            $invoices = $invoices->whereHas('querymain.order_Detail', function ($detail) use ($productId) {
                $detail->where('image', $productId);
            });
        }

        if ($typeFilter !== 'all' && empty($searchWithRefNo)) {
            $invoices = $invoices->whereHas('querymain.order_Detail', function ($detail) use ($typeFilter) {
                $detail->where('type', $typeFilter);
            });
        }

        if ((!checkUserRoles('it_department') || (int) $request->input('hide_testing', 0) === 1) && $user->id != 10) {
            $invoices = $invoices->where('sale_rep', '!=', 10);
        }

        $user_id = $user->id;
        if ($user->hasRole('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
            $userIds[] = $user_id;
            $saleRepCustomer_ids = getSaleOrBdCustomerIds($userIds);
            $invoices = $invoices->where(function ($query) use ($userIds, $saleRepCustomer_ids) {
                $query->whereIn('sale_rep', $userIds)
                    ->orWhereIn('customer_id', $saleRepCustomer_ids);
            });
        } elseif ($user->hasRole('sales')) {
            $saleRepCustomer_ids = getSaleOrBdCustomerIds([$user_id]);
            $invoices = $invoices->where(function ($query) use ($user_id, $saleRepCustomer_ids) {
                $query->where('sale_rep', $user_id)
                    ->orWhereIn('customer_id', $saleRepCustomer_ids);
            });
        }

        $pendingOdooQuery = function ($query) {
            $query->where('po_num', '!=', 'merge')->whereNull('odoo_id')->where("total", ">", 0)
                ->where(function ($q) {
                    $q->where('po_num', 'manual')
                        ->orWhere(function ($qq) {
                            $qq->where('po_num', '!=', 'manual')
                                ->whereNotNull('last_production_time')
                                ->where('last_production_time', '<=', now()->subHours(24));
                        });
                });
        };

        // status: 2 = approved/active tabs, 1 = cancelled, all = both
        // cancelled + all: hide merge parents only (po_num=merge); children still show
        $approvedInvoices = (clone $invoices)->where('status', 2);
        $cancelledInvoices = (clone $invoices)->where('status', 1)->where('po_num', '!=', 'merge');
        $allInvoicesQuery = (clone $invoices)->whereIn('status', [1, 2])->where('po_num', '!=', 'merge');

        if (!empty($searchWithRefNo)) {
            $counts = [
                "pending_order_invoices" => $request->tab == "pending_order_invoices" ? 1 : 0,
                "complete_order_invoices" => $request->tab == "complete_order_invoices" ? 1 : 0,
                "pending_odoo" => $request->tab == "pending_odoo" ? 1 : 0,
                "manual_invoices" => $request->tab == "manual_invoices" ? 1 : 0,
                "merge_invoices" => $request->tab == "merge_invoices" ? 1 : 0,
                "cancelled_invoices" => $request->tab == "cancelled_invoices" ? 1 : 0,
                "all" => 1,
            ];
        } else {
            $counts = [
                "pending_order_invoices" => (clone $approvedInvoices)->whereNotIn("po_num", ["merge", "manual"])->havingRaw("total_orders_count != production_orders_count")->count(),
                "complete_order_invoices" => (clone $approvedInvoices)->whereNotIn("po_num", ["merge", "manual"])->havingRaw("total_orders_count = production_orders_count")->count(),
                "pending_odoo" => (clone $approvedInvoices)->where($pendingOdooQuery)->count(),
                "manual_invoices" => (clone $approvedInvoices)->where("po_num", "manual")->count(),
                "merge_invoices" => (clone $approvedInvoices)->where("po_num", "merge")->count(),
                "cancelled_invoices" => (clone $cancelledInvoices)->count(),
                "all" => (clone $allInvoicesQuery)->count(),
            ];
        }


        switch ($tab) {
            case "pending_order_invoices":
                $invoices = $skipStatusGate
                    ? $invoices->whereNotIn("po_num", ["merge", "manual"])->havingRaw("total_orders_count != production_orders_count")
                    : $approvedInvoices->whereNotIn("po_num", ["merge", "manual"])->havingRaw("total_orders_count != production_orders_count");
                break;
            case "complete_order_invoices":
                $invoices = $skipStatusGate
                    ? $invoices->whereNotIn("po_num", ["merge", "manual"])->havingRaw("total_orders_count = production_orders_count")
                    : $approvedInvoices->whereNotIn("po_num", ["merge", "manual"])->havingRaw("total_orders_count = production_orders_count");
                break;
            case "pending_odoo":
                $invoices = $skipStatusGate
                    ? $invoices->where($pendingOdooQuery)
                    : $approvedInvoices->where($pendingOdooQuery);
                break;
            case "manual_invoices":
                $invoices = $skipStatusGate
                    ? $invoices->where("po_num", "manual")
                    : $approvedInvoices->where("po_num", "manual");
                break;
            case "merge_invoices":
                $invoices = $skipStatusGate
                    ? $invoices->where("po_num", "merge")
                    : $approvedInvoices->where("po_num", "merge");
                break;
            case "cancelled_invoices":
                $invoices = $skipStatusGate
                    ? $invoices->where('status', 1)->where('po_num', '!=', 'merge')
                    : $cancelledInvoices;
                break;
            case "all":
                $invoices = $skipStatusGate
                    ? $invoices->where('po_num', '!=', 'merge')
                    : $allInvoicesQuery;
                break;
            default:
                $invoices = $invoices->where("id", 0);
                break;
        }
        if (!empty($searchWithRefNo)) {
            $invoices = $invoices->where(function ($query) use ($searchWithRefNo) {
                $query = searchWithRefNo($query, 'id', 'date', $searchWithRefNo);
            });
        }
        $invoices = $invoices->orderBy('id', 'desc')->get();

        // On cancelled/all: do not load merge parents so children render as normal rows
        $parentInvoices = collect();
        if (!in_array($tab, ['cancelled_invoices', 'all'], true)) {
            $parentIds = $invoices->pluck("p_id")->filter()->toArray();

            $parentInvoices = Invoice::with([
                'sale_person_name:id,name,color,whatsapp',
                'querymain:id,ref_order_id,job_date,project_id',
                'querymain.project:id,project_no,serial',
                'customer:id,company_name,currency_id,sale_representative',
                'customer.currency:id,code',
                'customer_ship_to:id,state',
                'customer_payment_status_detail:id,invoice_id,amount',
                'parent:id,p_id',
                'estimate_detail:id,invoice_id,heading,expected_country,json,pdf_id',
                'estimate_detail.pdf_main:id',
                'estimate_detail.order:id,ref_order_id,new_status,invoice_detail_id'
            ])
                ->select("id", "tags", "ship_to", "status", "sale_rep", "sale_person", "customer_id", "date", "po_num", "total", "payment_status", "odoo_id", "odoo_status", "invoice_type", "p_id", "last_production_time")
                ->where('inv_type', 'estimate')
                ->whereNull('superseded_at')
                ->where('status', 2)
                ->whereIn("id", $parentIds)
                ->where("po_num", "merge")
                ->withCount([
                    'estimate_detail as total_orders_count',
                    'estimate_detail as production_orders_count' => function ($q) {
                        $q->whereHas('order', function ($qq) {
                            $qq->where('new_status', 3);
                        });
                    },
                    'estimate_detail as work_orders_count' => function ($q) {
                        $q->whereHas('pdf_main');
                    },
                    'customer_payment_status_detail as customer_payment_status_detail_count',
                    'children as children_count',
                ])
                ->orderBy('id', 'desc')->get();
        }
        // ddWithUserId(43,$invoices->sum('total'));


        $approvePDF_IDs = UsCustomerOrder::where('new_status', 3)->whereNotNull("pdf_id")->pluck("pdf_id")->toArray();

        $pending_approval_ids = getModulesPendingIds("invoice");
        $html = "";
        $disCountRequestIds = InvoiceDiscount::whereIn("status", [0, 2])->pluck("invoice_id")->toArray();
        $invoiceAdjustmentMeta = $this->invoiceAdjustmentMeta();
        $adjustmentMaxedInvoiceIds = array_keys(array_filter($invoiceAdjustmentMeta, function ($meta) {
            return !empty($meta['has_pending']);
        }));
        $html = view('vendor.voyager.query-account.table', compact('invoices', "user_id", "pending_approval_ids", "disCountRequestIds", "adjustmentMaxedInvoiceIds", "invoiceAdjustmentMeta", "tab", "parentInvoices"))->render();
        return response()->json([
            'status' => 'success',
            'html' => $html,
            'counts' => $counts,
        ]);
        return response()->json(["html" => $html, "counts" => $allInvoices->count()]);
        return view('vendor.voyager.query-account.table', compact('allInvoices', "user_id", "pending_approval_ids", "discountRequestIds"));
    }

    public function handelInvoiceCompletePendingTab($invoice, $approvePDF_IDs)
    {
        $total = $invoice->estimate_detail->count();
        $completeOrders = 0;
        foreach ($invoice->estimate_detail as $detail) {
            $pdf_id = $detail->pdf_id ?? 0;
            if (in_array($pdf_id, $approvePDF_IDs)) {
                $completeOrders++;
            }
        }
        $complete_job = false;
        $status = "pending";
        if ($completeOrders) {
            $status = "complete";
            if ($completeOrders == $total) {
                $complete_job = true;
            }
        }
        $invoice->invoice_status = $status;
        $invoice->complete_job = $complete_job;
        $invoice->total_complete = "$completeOrders/$total";
        $completedWorkOrder = $invoice->estimate_detail->where('pdf_main.status', 1)->count();
        $invoice->work_order = "$completedWorkOrder/$total";
    }


    //    public function changePaymentStatus($invoice_id)
    //    {
    //
    //        $invoice = Invoice::find($invoice_id);
    //        $payment_detail = DB::table('us_customer_account_payment_status_detail')
    //            ->select(DB::raw("DATE_FORMAT(payment_date, '%d-%m-%Y') as formatted_created_at,amount as amount,payment_status,id"))
    //            ->where('invoice_id', $invoice_id)
    //            ->whereNull('deleted_at')
    //            ->orderBy('created_at', 'desc')
    //            ->get();
    //
    //        return view('vendor.voyager.query-account.change_payment_status', compact('invoice', 'payment_detail'))->render();
    //    }

    public function updatePaymentStatus(Request $request)
    {

        return ["status" => "error", "message" => "This action will be handle from different module"];


        //        dd($request->all());

        // Validate payment date
        $validator = Validator::make($request->all(), [
            'payment_date' => 'required|date|after_or_equal:' . date('Y-m-01', strtotime('first day of last month')),
            'amount' => 'required|numeric|min:0',
            'invoice_id' => 'required|exists:invoices,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                "status" => "error",
                "message" => $validator->errors()
            ]);
        }

        DB::beginTransaction();
        try {

            $invoice = Invoice::with("customer")->find($request->invoice_id);
            if (!$invoice) {
                return ["status" => "error", "message" => "Invoice not found"];
            }
            $customer = $invoice->customer;
            if (!$customer) {
                return ["status" => "error", "message" => "Customer not found"];
            }
            $referralCommission = $invoice->referral_percentage;
            $amount_received = $request->amount;


            $us_customer_account_payment_status_detail = new UsCustomerAccountPaymentStatusDetail();
            $us_customer_account_payment_status_detail->invoice_id = $request->invoice_id;
            $us_customer_account_payment_status_detail->amount = $request->amount;
            $us_customer_account_payment_status_detail->image = $request->file;
            $us_customer_account_payment_status_detail->user_id = $request->userid;
            $us_customer_account_payment_status_detail->customer_id = $invoice->customer_id;
            $us_customer_account_payment_status_detail->payment_date = $request->payment_date;
            $us_customer_account_payment_status_detail->save();
            if ($referralCommission && $customer->referral_id) {
                $commissionAmount = $amount_received * ($referralCommission / 100);

                ReferralCommissionLog::create([
                    "referral_id" => $customer->referral_id,
                    "amount" => $commissionAmount,
                    "payment_id" => $us_customer_account_payment_status_detail->id,
                    "commission" => $referralCommission
                ]);
            }
            $sum = 0;
            foreach ($invoice->customer_payment_status_detail as $singlepayment) {
                $sum = $sum + $singlepayment->amount;
            }
            if ($invoice->total <= $sum) {
                $status = 2;
            } elseif ($invoice->total > $sum && $sum != 0) {
                $status = 1;
            } else {
                $status = 0;
            }

            $invoice->payment_status_detail_id = @$us_customer_account_payment_status_detail->id;
            $invoice->payment_status = $status;
            $invoice->save();
            if ((int) $status === 2) {
                try {
                    app(\App\Services\PaymentChaseService::class)->closeIfPaid($invoice->id);
                } catch (\Throwable $e) {
                    \Log::error('Payment chase closeIfPaid failed: ' . $e->getMessage());
                }
            }
            DB::commit();
            return ["status" => "success", "message" => "Payment Added Successfully"];
        } catch (\Exception $e) {
            DB::rollback();
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public function deleteInvoiceDetailPayment(Request $request)
    {
        return ["status" => "error", "message" => "This action will be handle from different module"];

        DB::beginTransaction();
        try {

            $payment_detail = UsCustomerAccountPaymentStatusDetail::with("referralTransaction")->find($request->id);
            $payment_detail->delete();

            $sum = 0;
            $invoice = Invoice::find($payment_detail->invoice_id);

            foreach ($invoice->customer_payment_status_detail as $singlepayment) {
                $sum = $sum + $singlepayment->amount;
            }
            if ($invoice->total <= $sum) {
                $status = 2;
            } elseif ($invoice->total > $sum && $sum != 0) {
                $status = 1;
            } else {
                $status = 0;
            }
            $invoice->payment_status = $status;
            $invoice->save();

            DB::commit();
            return ['status' => "success", 'message' => 'Payment detail deleted successfully'];
        } catch (\Exception $e) {
            DB::rollback();
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public function checkInvoiceReceipt($invoice_id)
    {

        $invoices = UsCustomerAccountPaymentStatusDetail::where('invoice_id', $invoice_id)->orderBy('created_at', 'desc')->get();

        return view('vendor.voyager.query-account.chk_invoices', compact('invoices'));
    }

    //    public function edit($id)
    //    {
    //
    //
    //        $invoice = Invoice::find($id);
    //        $customers = Customer::all();
    //
    //        $sale_represents = User::whereHas('role', function ($q) {
    //            $q->where('name', 'sales');
    //        })->get();
    //        $material = UsOrderMaterial::all();
    //        $orders = UsCustomerOrderImg::where('type', 2)->get();
    //        $mylor = UsCustomerOrderImg::where('type', 1)->get();
    //        $material1 = UsOrderMaterial::where('type', 1)->get();
    //        $material2 = UsOrderMaterial::where('type', 2)->get();
    //        $material3 = UsOrderMaterial::where('type', 3)->get();
    //        $material4 = UsOrderMaterial::where('type', 4)->get();
    //        $material10 = UsOrderMaterial::where('type', 10)->get();
    //        if (auth()->user()->hasRole('admin') || auth()->user()->hasRole('supervisor')) {
    //            if (@$_REQUEST['type'] == "new") {
    //                return view('vendor.voyager.query-account.edit_invoice_user', compact('orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'material10', 'invoice'));
    //            }
    //            return view('vendor.voyager.query-account.editinvoice', compact('orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'material10', 'invoice'));
    //        } elseif (auth()->user()->name == $invoice->sale_person_name->name) {
    //            if (@$_REQUEST['type'] == "new") {
    //                return view('vendor.voyager.query-account.edit_invoice_user', compact('orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'material10', 'invoice'));
    //            }
    //            return view('vendor.voyager.query-account.editinvoice', compact('orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'material10', 'invoice'));
    //        } else {
    //            return redirect('/admin/query-account');
    //        }
    //    }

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

    public function viewOrder($id)
    {

        $invoice = Invoice::find($id);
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

    public function show(Request $request, $id)
    {
        // ddWithUserId(152,'wait ......');
        $user = Auth::user();

        $invoice = Invoice::withCommercialInvoiceRelations()->find($id);
        if (!$invoice) {
            return redirect('/admin/query-account')->with(['message' => 'Invoice not found', 'alert-type' => 'error']);
        }

        Invoice::prepareForCommercialInvoicePdf($invoice);
        foreach ($invoice->estimate_detail as $detail) {
            $s_heading = ($this->makeBoldText($detail->heading));
            $s_detail = ($this->makeBoldText($detail->detail));
            $detail->s_heading = $s_heading;
            $detail->s_detail = $s_detail;
        }
        $pdf = makeCommercialInvoicePdf($invoice);

        $user_id = $user->id;
        $checkIds = [$invoice->sale_rep, $invoice->customer->sale_representative, $invoice->customer->bd_id];
        $childIds = [];
        if (checkUserRoles('sale-head')) {
            $childIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }

        $canView = checkUserRoles('admin', 'supervisor', 'accountant', 'invoices_view')
            || in_array($user_id, $checkIds)
            || in_array($invoice->sale_rep, $childIds)
            || in_array($invoice->customer->bd_id, $childIds);

        if (!$canView) {
            // ddWithUserId(134, $checkIds,$childIds,$user_id,$invoice->sale_rep,$invoice->customer->sale_representative);
            return redirect('/admin/query-account')->with(['message' => 'You are not authorized to view this invoice', 'alert-type' => 'error']);
        }

        $pdfFileName = 'Inv-' . $invoice->inv_ref . '.pdf';

        if (@$_REQUEST['view'] == '1') {
            return $pdf;
        }

        return $pdf->stream($pdfFileName);
    }

    //    public function update(Request $request, $id)
    //    {
    //        $detail = InvoiceDetail::where('invoice_id', $id)->get();
    //        foreach ($detail as $key => $dt) {
    //            $order_taking_details = json_decode($dt->json);
    //            //        dd($order_taking_details);
    //            $order_taking_details->job_name = $request->job_name[$key];
    //            $order_taking_details->board_id = @$request->board_id[$key];
    //            $order_taking_details->dimension = json_encode(@$request->dimensionall[$key]);
    //            $order_taking_details->special_requirement = @$request->special_requirement[$key];
    //            if (!empty(@$request->gloss[$key])) {
    //                $order_taking_details->glass = json_encode(@$request->gloss[$key]);
    //            }
    //            if (!empty(@$request->cut[$key])) {
    //                $order_taking_details->cut = json_encode(@$request->cut[$key]);
    //            }
    //            //            if (!empty(@$request->bossing[$key])) {
    //            $order_taking_details->bossing = json_encode(@$request->bossing[$key]);
    //            //            }
    //            if (!empty(@$request->pasting[$key])) {
    //                $order_taking_details->pasting = json_encode(@$request->pasting[$key]);
    //            }
    //            if (!empty(@$request->first[$key])) {
    //                $order_taking_details->first = json_encode(@$request->first[$key]);
    //            }
    //            $order_taking_details->color = @$request->color[$key][0];
    //            if (@$request->tearnotch[$key][0] == "Yes") {
    //                $order_taking_details->tear_notch = 1;
    //            } else {
    //                $order_taking_details->tear_notch = 0;
    //            }
    //            if (@$request->hanghole[$key][0] == "Yes") {
    //                $order_taking_details->hanghole = 1;
    //                $order_taking_details->hole = @$request->hanghole_type[$key][0];
    //            } else {
    //                $order_taking_details->hanghole = 0;
    //                $order_taking_details->hole = "";
    //            }
    //            $order_taking_details->zipper = @$request->zipper[$key][0];
    //            $order_taking_details->unit = "mm";
    //            $order_taking_details->sku_name = json_encode(@$request->sku_name[$key]);
    //            $order_taking_details->extra_finishes = json_encode(@$request->extra_finishes[$key]);
    //            $order_taking_details->barrier_material = json_encode(@$request->barrier_material[$key]);
    //            $order_taking_details->thickness_micro = @$request->micro[$key][0];
    //            $order_taking_details->thickness_mil = @$request->mil[$key][0];
    //            $order_taking_details->direction = @$request->direction[$key][0];
    //            $order_taking_details->core_dia = @$request->core_dia[$key][0];
    //            $order_taking_details->material = UsOrderMaterial::find(@$request->board_id[$key]);
    //            $dt->json = json_encode($order_taking_details);
    //            $dt->save();
    //        }
    //
    //
    //        $detail = InvoiceDetail::where('invoice_id', $id)->get();
    //        $this->update_invoice($detail);
    //
    //        $this->update_pdf($detail);
    //        $this->order_update($detail);
    //        //        dd($detail);
    //        return redirect(url('admin/query-account/'));
    //    }

    public function create_work_order($id)
    {
        $invoice = Invoice::with('estimate_detail')->find($id);
        if (!hasRecordEditAccess($invoice->sale_rep, optional($invoice)->customer)) {
            return redirect(url("admin/query-account"))->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->whereHas('roles', function ($q) {
            $q->where('name', '!=', 'dieline');
        });

        if ($invoice->invoice_type == 1) {
            $users->whereIn('id', [30, 31, 33, 37]);
        }
        $users = $users->get();

        if ($invoice->invoice_type == 1) {
            $createWorkOrder = true;
            return view('vendor.voyager.commercial-orders.view-order', compact('customers', 'sale_represents', 'invoice', "createWorkOrder", "users"));
        }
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
        return view('vendor.voyager.query-account.createWorkOrder', compact('order_taking', 'ups_shipment_services', 'users', 'customers', 'sale_represents', 'material', 'invoice'));
    }

    //    public function add_dieline_qc($id)
    //    {
    //
    //        $invoice = Invoice::with("estimate_detail")->find($id);
    //        $customers = Customer::all();
    //
    //        $sale_represents = User::whereHas('role', function ($q) {
    //            $q->where('name', 'sales');
    //        })->get();
    //        $users = User::whereHas('role', function ($q) {
    //            $q->where('name', 'designer');
    //        });
    //
    //        if ($invoice->invoice_type == 1) {
    //            $users->whereIn('id', [30, 31, 33, 37]);
    //        }
    //        $users = $users->get();
    //
    //
    //        $material = UsOrderMaterial::all();
    //        $orders = UsCustomerOrderImg::where('type', 2)->get();
    //        $mylor = UsCustomerOrderImg::where('type', 1)->get();
    //        $material1 = UsOrderMaterial::where('type', 1)->get();
    //        $material2 = UsOrderMaterial::where('type', 2)->get();
    //        $material3 = UsOrderMaterial::where('type', 3)->get();
    //        $material4 = UsOrderMaterial::where('type', 4)->get();
    //        $material10 = UsOrderMaterial::where('type', 10)->get();
    //
    //        $order_taking = json_decode($invoice->json);
    //        $all_order_detail = array();
    //        $qty = array();
    //        foreach ($invoice->estimate_detail as $key => $single_inv) {
    //            $all_order_detail[$key] = json_decode($single_inv->json);
    //            $qty[$key] = $single_inv->unit_quantity;
    //        }
    //
    //        $order_taking = json_decode($invoice->json);
    //        $order_taking->order_Detail = collect($all_order_detail);
    //        foreach ($order_taking->order_Detail as $keynew => $dt) {
    //            $dt->usOrderdelImg = $dt->us_orderdel_img;
    //            $dt->qtyselect = $qty[$keynew];
    //        }
    //        //        dd($order_taking);
    //        $ups_shipment_services = UpsShipmentService::all();
    //        return view('vendor.voyager.query-account.qc_approved', compact('order_taking', 'ups_shipment_services', 'material10', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'invoice'));
    //    }

    public function pdf_submit(Request $request, $id)
    {
        DB::beginTransaction();
        try {

            $invoice = Invoice::with('estimate_detail')->find($id);
            if (!hasRecordEditAccess($invoice->sale_rep, optional($invoice)->customer)) {
                return redirect(url("admin/query-account"))->with(['message' => 'Access Denied', 'alert-type' => 'error']);
            }

            //        dd($id,$request->all());
            $invoice = Invoice::find($id);
            $order_talking = $invoice->MainRfqQuery;
            $detail = InvoiceDetail::find($request->editid);
            $json_detail = $detail->MainRfqQueryDetail;

            $data = \App\Pdf::where('detail_id', $request->editid)->first();
            if ($data) {
                $new = 0;
            } else {
                $data = new \App\Pdf();
                $data->serial = generateUniqueSerialForPdf($request->editid);
                $new = 1;
            }
            $dims = json_decode($json_detail->dimension);
            $dims_text = "";
            if ($dims) {
                foreach ($dims as $key => $dtdims) {
                    if ($key == 0) {
                        $dims_text = $dtdims . '"';
                    } else {
                        $dims_text = $dims_text . " × " . $dtdims . '"';
                    }
                }
            }

            $data->customer_id = $order_talking->customer_id;
            $data->size = $dims_text;
            $data->style = $json_detail->us_orderdel_img->img_name;
            $data->quantity = $detail->unit_quantity;
            $data->stock = @$json_detail->material->product_name;

            $data->printing = $this->data_finishes($json_detail);
            $data->finishing = $this->data_extra_finishes($json_detail);
            //        $data->shipped = $request->shipped;
            $data->name = $json_detail->job_name;
            $data->design_attribute = $request->design_attribute;
            $data->designer_name = $request->designer_name;
            $data->design_type = "Design";
            $data->user_id = $invoice->sale_rep;
            $data->no_of_sku = $json_detail->no_of_qty;
            $data->invoice_id = $id;
            $data->detail_id = $request->editid;
            $data->design_status = 1;
            $data->status = 0;
            $data->save();

            $check = new LogsPdf();
            $check->pdf_id = $data->id;
            $check->user_id = Auth::user()->id;
            $check->user_type = Auth::user()->role->name;
            $check->status = "created";
            $check->save();

            $detail->pdf_id = $data->id;
            $detail->pdf_status = 0;
            $detail->save();
            if ($new == 1) {
                $this->invoiceController->createUsCustomerOrderFromPdf($data->id);
            }
            DB::commit();
            return redirect('admin/create_work_order/' . $id)->with(['message' => 'Work Order Create Successfully', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    public function destroy(Request $request, $id)
    {
        return $this->invoiceController->destroyInvoice($request, $request->invoice_id);
    }

    public function data_finishes($detail)
    {
        return getFinishesFromQueryDetail($detail);
    }

    public function data_extra_finishes($detail)
    {

        return getExtraFinishesFromQueryDetail($detail);
    }



    public function customer_invoice_in_oddo($id)
    {
        return redirect('admin/query-account')->with(sendInvoiceInOdoo($id));
    }

    public function add_discount($id)
    {
        if (!checkUserRoles("admin")) {
            return redirect('/admin/query-account');
        }
        $invoice = Invoice::find($id);
        return view('vendor.voyager.query-account.create_discount_invoice', compact('invoice'));
    }

    public function update_discount(Request $request, $id)
    {
        $inv = Invoice::find($id);
        $inv->discount_amount = $request->discount_amount;
        $inv->total = $request->total;
        $inv->sub_total = $request->sub_total;
        $inv->save();
        $detail = InvoiceDetail::where('invoice_id', $id)->get();
        foreach ($detail as $key => $dt) {
            if ($dt->id == $request->invoice_detail_id[$key]) {
                $dt->unit_price = $request->unit_price[$key];
                $dt->line_total = $request->line_total[$key];
                $dt->save();
            }
        }
        return redirect('admin/add_discount/' . $id)->with(['message' => 'Invoice  Edit Successfully', 'alert-type' => 'success']);
        return redirect('admin/query-account')->with(['message' => 'Invoice  Edit Successfully', 'alert-type' => 'success']);
    }

    protected function makeCsv($csvFilePath, $data, $header)
    {
        $file = fopen($csvFilePath, 'w');
        fputcsv($file, $header);
        foreach ($data as $row) {
            fputcsv($file, (array)$row);
        }
        fclose($file);
    }

    protected function getOdooPendingInvoiceIds(): array
    {
        $jsonFilePath = storage_path('app/public/odoo-invoices.json');
        if (File::exists($jsonFilePath)) {
            $jsonContents = file_get_contents($jsonFilePath);
            $jsonData = json_decode($jsonContents, true);
            $ids = [];
            foreach ($jsonData as $key => $data) {
                if (strpos($data['name'], '-') !== false) {
                    $parts = explode('-', $data['name']);
                    $ids[] = (int)$parts[0];
                }
            }
            $valueCounts = array_count_values($ids);
            $duplicates = array_filter($valueCounts, function ($count) {
                return $count > 1;
            });
            $duplicateInvoices = array_keys($duplicates);
            $ids = array_unique($ids);
            //            $data = DB::table('invoices')->select('id', 'sale_person', 'total')->whereNotIn('id', $ids)->get();
            //            $csvFilePath = storage_path('app/public/invoices.csv');
            //            $header = ['id', 'sale_person', 'total'];
            //            $this->makeCsv($csvFilePath, $data, $header);
        } else {
            $ids = [];
            //            echo "The JSON file does not exist.";
        }
        return $ids;
    }


    public function pdf_submit_second(Request $request, $id)
    {
        //dd($request->all());
        $invoice = Invoice::find($id);
        $order_talking = json_decode($invoice->json);
        $detail = InvoiceDetail::find($request->estimate_detail_id);
        $json_detail = json_decode($detail->json);

        $data = \App\Pdf::where('detail_id', $request->estimate_detail_id)->first();
        if ($data) {
            $new = 0;
        } else {
            $data = new \App\Pdf();
            $data->serial = generateUniqueSerialForPdf($request->estimate_detail_id);
            $data->password = \Illuminate\Support\Facades\Hash::make(generateSecurePassword());
            $new = 1;
        }
        $extra = $detail->finishes;
        unset($extra['Dimensions']);
        unset($extra['Stock']);
        unset($extra['Turnaround']);
        $finishes = "";
        foreach ($extra as $keyfinishes => $single) {
            $finishes = $finishes . " ," . $keyfinishes . " : " . $single['name'];
        }

        $data->customer_id = $order_talking->customer_id;
        $data->size = @$detail->finishes['Dimensions']['name'];
        $data->style = $json_detail->subcategory->name;
        $data->quantity = $detail->unit_quantity;
        $data->stock = @$detail->finishes["Stock"]["name"];

        $data->printing = null;
        $data->finishing = $finishes;
        $data->name = $json_detail->project_name;
        $data->design_attribute = $request->design_attribute;
        $data->designer_name = $request->designer_name;
        $data->design_type = "Design";
        $data->design_status = 1;
        $data->user_id = Auth::user()->id;
        $data->no_of_sku = 1;
        $data->invoice_id = $id;
        $data->detail_id = $request->estimate_detail_id;
        $data->status = 0;
        $data->invoice_type = 1;
        $data->sale_rep_approvel = 1;
        $data->save();
        //        dd($id,$request->all(),$json_detail,$detail->finishes,$extra,$data);


        $check = new LogsPdf();
        $check->pdf_id = $data->id;
        $check->user_id = Auth::user()->id;
        $check->user_type = Auth::user()->role->name;
        $check->status = "created";
        $check->save();

        $detail->pdf_id = $data->id;
        $detail->pdf_status = 0;
        $detail->save();
        $orderNo = null;
        if ($new == 1) {
            $pdf = \App\Pdf::find($data->id);

            $est_inv_detail = InvoiceDetail::with('invoice_main')->where('pdf_id', $pdf->id)->first();

            //        dd($est_inv_detail,$pdf);
            $query = json_decode($est_inv_detail->invoice_main->json);

            $orderId = UsCustomerOrder::max('ref_order_id');

            $order_taking = new UsCustomerOrder();

            $sale_rep = Representative::Where('user_id', $query->sale_represent_id)->first();
            //dd($sale_rep,$query->sale_representative_id,$query);

            $orderform_id = $orderId + 1;
            $order_taking->ref_order_id = $orderform_id;
            $order_taking->job_date = $query->date;
            $order_taking->expected_delivery_date = $query->date;
            $order_taking->customer_id = $query->customer_id;
            $order_taking->sale_representative_id = @$sale_rep->id;
            $order_taking->special_requirement = $pdf->design_attribute;
            $order_taking->type = 5;
            $order_taking->invoice_type = 1;
            $order_taking->pdf_id = $pdf->id;
            $order_taking->invoice_detail_id = $est_inv_detail->id;
            $order_taking->secondary_facility = $this->secondaryFacilityFromInvoiceDetail($est_inv_detail, $json_detail);
            $order_taking->save();
            $orderNo = $order_taking->order_ref;

            $order_taking_details = new UsCustomerOrderDetails();
            $order_taking_details->job_name = $json_detail->project_name;
            $order_taking_details->us_customer_order_id = $order_taking->id;
            $order_taking_details->board_id = $json_detail->board_id;
            $order_taking_details->pdf_id = $pdf->id;
            $order_taking_details->invoice_detail_id = $est_inv_detail->id;
            $order_taking_details->inv_no = $est_inv_detail->invoice_id;
            $order_taking_details->save();
        }
        $user = User::find(31); // Tayyab

        if ($user) {
            $company_name = $pdf->customer ? $pdf->customer->company_name : "Unknown Company";
            $product = @$pdf->usCustomerOrderImg->img_name ?? "Unknown Product";
            $saleRep = $pdf->sale ? $pdf->sale->name : "Unknown Sale Representative";
            $orderText = $orderNo ? "\nOrder No: $orderNo" : "";
            $message = "Work Order Pending for Assign\nRepresentative: $saleRep\nCompany Name: $company_name\nProduct: $product" . $orderText;
            zohoCliqSendTextMessage($user->email, $message);
        }

        return redirect('admin/create_work_order/' . $id)->with(['message' => 'Work Order Create Successfully', 'alert-type' => 'success']);
    }

    private function secondaryFacilityFromInvoiceDetail($detail, $jsonDetail): string
    {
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

        return (($list[$tier - 1] ?? '') === 'colorwing') ? 'colorwing' : '';
    }

    public function export_csv_report()
    {

        return Excel::download(new InvoiceExport, 'invoices.xlsx');
    }

    public function changeAddress(Request $request, $type, $id)
    {
        $user = Auth::user();
        if ($type == "order") {
            $data = UsCustomerOrder::with("customer.customer_ship_to")->find($id);
            if (checkUserRoles("admin") || (checkUserRoles("sales") && $user->id == $data->sale_represent->user_id && $data->new_status == 0)) {
                $refNo = $data->order_ref;
                $address_id = $data->shipping_id;
            } else {
                return redirect(url("admin/customer-orders"))->with(['message' => 'Access Denied', 'alert-type' => 'error']);
            }
        } else {
            if (checkUserRoles("admin")) {
                $data = Invoice::with("customer.customer_ship_to")->find($id);
                $refNo = $data->inv_ref;
                $address_id = $data->ship_to;
            } else {
                return redirect(url("admin/query-account"))->with(['message' => 'Access Denied', 'alert-type' => 'error']);
            }
        }
        if (@$data) {

            $addresses = $data->customer->customer_ship_to;
            //            dd($data);
            return view('vendor.voyager.query-account.change-address', compact('data', 'type', 'id', 'refNo', 'address_id', 'addresses'));
        } else {

            return redirect()->back()->with(['message' => 'Data Not Found', 'alert-type' => 'error']);
        }
    }

    public function changeAddressPost(Request $request, $type, $id)
    {
        if ($type == "order") {
            $user = Auth::user();
            $status = 'success';
            $message = "Address Changed Successfully";
            $data = UsCustomerOrder::with("customer.customer_ship_to", "sale_represent")->find($id);
            if ($data) {
                $country = $data->country;

                if (checkUserRoles("admin") || ($country == 3 && checkUserRoles("approve-usa-address-change")) || ($country == 2 && checkUserRoles("approve-china-address-change")) || (checkUserRoles("approve-china-address-change"))) {
                    $data->shipping_id = $request->address_id;
                    $data->save();
                    $url = "admin/customer-orders";
                    $message = "Address Changed Successfully";
                } else {
                    $status = 'error';
                    $message = 'Access Denied';
                }
            } else {
                $status = 'error';
                $message = 'Order Not Found';
            }
        } else {
            $status = 'error';
            $message = 'Type Not Found';
        }
        if ($request->ajax()) {
            return response()->json([
                'status' => $status,
                'message' => $message,
            ]);
        }

        return redirect($url)->with(['message' => $message, 'alert-type' => $status]);
    }

    public function destroyProtect($id)
    {
        $data = Invoice::find($id);
        return view('vendor.voyager.query-account.change-address', compact('data', 'type', 'id', 'refNo', 'address_id', 'addresses'));
    }

    public function merge_invoice()
    {

        $customers = Customer::all();

        $user = Auth::user();
        $userIds = [];

        if ($user->hasRole('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;

        $customers = Customer::select('id', DB::raw("CONCAT(company_name, ' -- ', name) as name"))
            ->when(checkUserRoles('sales', 'sale-head'), function ($query) use ($userIds) {
                return $query->where(function ($q) use ($userIds) {
                    $q->whereIn('sale_representative', $userIds)
                        ->orWhereIn('bd_id', $userIds);
                });
            })
            ->where('status_active', 1)
            ->get();
        $maxId = UsEstimateInvoice::max('id');
        if (auth()->user()->hasRole('admin') || auth()->user()->hasRole('sales')) {
            return view('vendor.voyager.query-account.create_merge_invoices', compact('maxId', 'customers'));
        } else {
            return redirect('/admin/query-account');
        }
    }

    public function merge_submit(Request $request)
    {
        $customerid = null;
        //dd($request);
        foreach ($request->invoiceid as $invid) {
            $invoice = Invoice::find($invid);
            if ($customerid == null) {
                $customerid = $invoice->customer_id;
            }
            if ($customerid == $invoice->customer_id) {
            } else {
                dd('duplicate');
                return redirect('admin/query-account/create')->with(['message' => 'Both Invoice has Change Customers ', 'alert-type' => 'success']);
            }
        }
        $allinv = Invoice::wherein('id', $request->invoiceid)->get();
        //        dd($request->all());


        $us_customer_inv = new UsEstimateInvoice();
        $us_customer_inv->inv_type = "estimate";
        $us_customer_inv->invoice_type = 3;
        $us_customer_inv->status = 2;
        $us_customer_inv->sale_rep = @$invoice->sale_representative_id;
        $us_customer_inv->customer_id = $invoice->customer_id;
        $us_customer_inv->banks = $invoice->banks;
        $us_customer_inv->ship_to = $invoice->ship_to;
        $time = date('H:i:s');
        $date = $request->date;
        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $us_customer_inv->date = $combinedDT;
        $us_customer_inv->sale_person = $invoice->sale_person;
        $us_customer_inv->po_num = "merge";
        $us_customer_inv->ship_via = $invoice->ship_via;
        $us_customer_inv->sub_total = $allinv->sum('sub_total');
        $us_customer_inv->tax_per = 0;
        $us_customer_inv->tax = $allinv->sum('tax');
        $us_customer_inv->discount_amount = $allinv->sum('discount_amount');
        $us_customer_inv->shipping = $allinv->sum('shipping');
        $us_customer_inv->total = $allinv->sum('total');
        $us_customer_inv->save();
        $estimateid = $us_customer_inv->id;

        $us_customer_inv = new Invoice();
        $us_customer_inv->id = $estimateid;
        $us_customer_inv->inv_type = "estimate";
        $us_customer_inv->invoice_type = 3;
        $us_customer_inv->status = 2;
        $us_customer_inv->sale_rep = $invoice->sale_rep;
        $us_customer_inv->customer_id = $invoice->customer_id;
        $us_customer_inv->banks = $invoice->banks;
        $us_customer_inv->ship_to = $invoice->ship_to;
        $time = date('H:i:s');
        $date = $request->date;
        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $us_customer_inv->date = $combinedDT;
        $us_customer_inv->sale_person = $invoice->sale_person;
        $us_customer_inv->po_num = "merge";
        $us_customer_inv->ship_via = $invoice->ship_via;
        $us_customer_inv->sub_total = $allinv->sum('sub_total');
        $us_customer_inv->shipping = $allinv->sum('shipping');
        $us_customer_inv->tax_per = 0;
        $us_customer_inv->tax = $allinv->sum('tax');
        $us_customer_inv->discount_amount = $allinv->sum('discount_amount');
        $us_customer_inv->total = $allinv->sum('total');
        $us_customer_inv->inv_status = 2;
        $us_customer_inv->save();
        foreach ($request->invoiceid as $invid) {
            $mergeinv = new MergeInvoice();
            $mergeinv->invoice_id = $invid;
            $mergeinv->p_id = $estimateid;
            $mergeinv->save();
            $invnew = Invoice::find($invid);
            $invnew->p_id = $estimateid;
            $invnew->inv_status = 3;
            $invnew->save();
        }

        return redirect('admin/query-account')->with(['message' => 'Successfully Saved', 'alert-type' => 'success']);
    }



    public function approveMergeInvoice(Request $request, $id)
    {
        $invoice = Invoice::find($id);
        if ($invoice) {
            $invoice->status = 2;
            $invoice->save();
            return redirect('admin/query-account')->with(['message' => 'Approve Successfully', 'alert-type' => 'success']);
        }
        return redirect('admin/query-account')->with(['message' => 'Invoice Not found', 'alert-type' => 'error']);
    }

    public function cancelMergeInvoice(Request $request, $id)
    {
        $invoice = Invoice::find($id);
        if ($invoice) {
            $childIds = $invoice->children->pluck("id")->toArray();
            Invoice::whereIn("id", $childIds)->update(["p_id" => null]);
            $invoice->delete();
            return redirect('admin/query-account')->with(['message' => 'Cancel Successfully', 'alert-type' => 'success']);
        }
        return redirect('admin/query-account')->with(['message' => 'Invoice Not found', 'alert-type' => 'error']);
    }

    public function updateInvoiceShipmentService($invoice_id, $shipment_service_id, $invoice_type)
    {
        try {
            if ($invoice_type == "estimate") {
                $invoice = UsEstimateInvoice::find($invoice_id);
            } else {
                $invoice = Invoice::find($invoice_id);
            }
            $invoice->ups_shipment_service_id = $shipment_service_id;
            $invoice->save();
            return ["status" => true, "message" => "Shipment Service Updated Successfully"];
        } catch (\Exception $e) {
            return ["status" => false, "message" => $e->getMessage()];
        }
    }

    /**
     * Add discount factor to invoice
     */
    public function addDiscount(Request $request, $id)
    {
        try {
            // Validate the request
            $request->validate([
                'discount_amount' => 'required|numeric|min:0',
                'comments' => 'required|string|max:500',
                'attachment' => 'nullable|string|max:2000',
            ]);

            // Check if user has it_department role
            if (!checkUserRoles('admin', 'sales')) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'You do not have permission to add discounts.']);
            }

            // Find the invoice
            $invoice = Invoice::find($id);
            if (!$invoice) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Invoice not found.']);
            }

            // Check if discount amount is not greater than invoice total
            if ($request->discount_amount > $invoice->total) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Discount amount cannot be greater than invoice total (' . number_format($invoice->total, 2) . ').']);
            }

            $requestFound = InvoiceDiscount::where('invoice_id', $invoice->id)->whereIn("status", [0, 2])->first();
            if ($requestFound) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'A request already exists for this invoice.']);
            }
            $user = Auth::user();

            // Create discount record
            $invoiceDiscount = new InvoiceDiscount();
            $invoiceDiscount->invoice_id = $invoice->id;
            $invoiceDiscount->discount_amount = $request->discount_amount;
            $invoiceDiscount->remaining = $invoice->total - $request->discount_amount;
            $invoiceDiscount->total = $invoice->total;
            $invoiceDiscount->comments = $request->comments;
            if ($request->filled('attachment')){
                $invoiceDiscount->attachment = $request->attachment;
            }
            $invoiceDiscount->created_by = $user->id;
            $invoiceDiscount->save();
            $userName = $user->name;

            $email = IT_MANAGER_EMAIL;
            $message = "📥 Discount Request Received\nInvoice: *" . $invoice->inv_ref . "*\nRequestd By: *" . $userName  . "*";
            zohoCliqSendTextMessage($email, $message);


            return redirect()->back()->with(['alert-type' => 'success', 'message' => 'Discount factor added successfully.']);
        } catch (\Exception $e) {
            return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Error adding discount: ' . $e->getMessage()]);
        }
    }

    /**
     * Store invoice adjustments. The same invoice can have more than one adjustment of each type.
     */
    public function addAdjustments(Request $request, $id)
    {
        try {
            if (!checkUserRoles('admin', 'sales')) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'You do not have permission to add invoice adjustments.']);
            }

            $request->validate([
                'adjustments' => 'required|array|min:1|max:2',
                'adjustments.*.adjustment_type' => 'required|integer|in:1,2',
                'adjustments.*.amount' => 'required|numeric|min:0.01',
                'adjustments.*.comments' => 'required|string|max:1000',
                'adjustments.*.attachment' => 'required|string|max:2000',
            ], [
                'adjustments.*.attachment.required' => 'Attachment is required for each adjustment.',
            ]);

            $invoice = Invoice::find($id);
            if (!$invoice) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Invoice not found.']);
            }

            $hasPendingRequest = InvoiceAdjustment::where('invoice_id', $invoice->id)
                ->where('status', InvoiceAdjustment::STATUS_PENDING)
                ->exists();
            if ($hasPendingRequest) {
                return redirect()->back()->with([
                    'alert-type' => 'error',
                    'message' => 'This invoice already has a pending adjustment request in the approval chain.',
                ]);
            }

            $rows = array_values($request->input('adjustments', []));
            $lineItems = [];
            $submittedTypes = [];
            $invoiceTotal = (float) $invoice->total;
            $discountAmount = 0.0;
            $shipmentAmount = 0.0;
            $commentParts = [];
            $firstAttachment = null;

            foreach ($rows as $row) {
                $type = (int) ($row['adjustment_type'] ?? 0);
                $amount = abs((float) ($row['amount'] ?? 0));

                if ($amount <= 0) {
                    return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Adjustment amount must be greater than 0.']);
                }
                if (in_array($type, $submittedTypes, true)) {
                    return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Each adjustment type can only be added once in this request.']);
                }
                if ($type === InvoiceAdjustment::TYPE_DISCOUNT && $amount > $invoiceTotal) {
                    return redirect()->back()->with([
                        'alert-type' => 'error',
                        'message' => 'Discount amount cannot be greater than invoice total (' . number_format($invoiceTotal, 2) . ').',
                    ]);
                }

                $submittedTypes[] = $type;
                $label = InvoiceAdjustment::typeLabels()[$type] ?? 'Adjustment';
                $comment = trim((string) ($row['comments'] ?? ''));
                $attachment = trim((string) ($row['attachment'] ?? ''));
                if ($attachment === '') {
                    return redirect()->back()->with([
                        'alert-type' => 'error',
                        'message' => 'Attachment is required for each adjustment.',
                    ])->withInput();
                }

                $lineItems[] = [
                    'adjustment_type' => $type,
                    'amount' => $amount,
                    'comments' => $comment,
                    'attachment' => $attachment,
                ];

                if ($type === InvoiceAdjustment::TYPE_DISCOUNT) {
                    $discountAmount = $amount;
                } else {
                    $shipmentAmount = $amount;
                }

                if ($comment !== '') {
                    $commentParts[] = $label . ': ' . $comment;
                }
                if ($firstAttachment === null && $attachment) {
                    $firstAttachment = $attachment;
                }
            }

            if (count($lineItems) < 1) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Please add at least one adjustment.']);
            }

            $user = Auth::user();
            $resolvedType = InvoiceAdjustment::resolveTypeFromItems($submittedTypes);
            $applyDiscount = in_array(InvoiceAdjustment::TYPE_DISCOUNT, $submittedTypes, true);
            $applyShipping = in_array(InvoiceAdjustment::TYPE_EXPEDITE_SHIPMENT, $submittedTypes, true);
            $remaining = InvoiceAdjustment::projectInvoiceTotal(
                $invoiceTotal,
                (float) ($invoice->discount_amount ?? 0),
                (float) ($invoice->shipping ?? 0),
                $discountAmount,
                $shipmentAmount,
                $applyDiscount,
                $applyShipping
            );
            // Sequence depends on invoice sale_rep role (not the auth user).
            $approvalSequence = InvoiceAdjustment::sequenceForInvoice($invoice);

            DB::beginTransaction();

            $adjustment = new InvoiceAdjustment();
            $adjustment->invoice_id = $invoice->id;
            $adjustment->adjustment_type = $resolvedType;
            $adjustment->line_items = json_encode($lineItems);
            $adjustment->amount = round($discountAmount + $shipmentAmount, 2);
            $adjustment->total = $invoiceTotal;
            $adjustment->remaining = $remaining;
            $adjustment->comments = implode("\n", $commentParts);
            $adjustment->attachment = $firstAttachment;
            $adjustment->created_by = $user->id;
            $adjustment->status = InvoiceAdjustment::STATUS_PENDING;
            $adjustment->approval_sequence = json_encode($approvalSequence);
            $adjustment->current_step = 0;
            $adjustment->approval_log = json_encode([]);
            $adjustment->save();

            // One request → one approval-chain entry
            $this->createInvoiceAdjustmentPendingApproval($adjustment, $invoice, $user, $approvalSequence);

            DB::commit();

            $email = IT_MANAGER_EMAIL;
            $message = "📥 Invoice Adjustment Request\nInvoice: *" . $invoice->inv_ref . "*\nType: *" . $adjustment->typeLabel() . "*\nRequested By: *" . $user->name . "*";
            zohoCliqSendTextMessage($email, $message);

            return redirect()->back()->with(['alert-type' => 'success', 'message' => 'Invoice adjustment request submitted successfully for approval.']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Error adding adjustments: ' . $e->getMessage()]);
        }
    }

    protected function createInvoiceAdjustmentPendingApproval(InvoiceAdjustment $adjustment, Invoice $invoice, $user, ?array $approvalSequence = null): void
    {
        $sequence = $approvalSequence ?: $adjustment->sequence();

        $approval = new PendingApproval();
        $approval->module = 'invoice';
        $approval->module_id = $invoice->id;
        $approval->module_ref_no = trim(($invoice->inv_ref ?? ('#' . $invoice->id)) . ' - ' . $adjustment->typeLabel());
        $approval->user_id = $user->id;
        $approval->customer_id = $invoice->customer_id;
        $approval->status_name = 'Invoice Adjustment';
        $approval->status = 0;
        $approval->comments = 'Invoice Adjustment #' . $adjustment->id . ' (' . $adjustment->typeLabel() . ')';
        $approval->request_url = url('admin/invoice-adjustments/' . $adjustment->id);
        $approval->request_method = 'PUT';
        $approval->request_payload = json_encode([]);
        $approval->approval_roles = implode(',', $sequence);
        $approval->approval_sequence = json_encode($sequence);
        $approval->current_step = 0;
        $approval->save();
    }

    protected function invoiceIdsWithMaxAdjustments(): array
    {
        $meta = $this->invoiceAdjustmentMeta();
        return array_keys(array_filter($meta, function ($row) {
            return !empty($row['has_pending']);
        }));
    }

    /**
     * @return array<int, array{count:int,types:int[],has_pending:bool,items:array<int,array<string,mixed>>}>
     */
    protected function invoiceAdjustmentMeta(): array
    {
        $rows = InvoiceAdjustment::whereIn('status', [
            InvoiceAdjustment::STATUS_PENDING,
            InvoiceAdjustment::STATUS_APPROVED,
        ])->orderBy('id')->get();

        $meta = [];
        foreach ($rows as $row) {
            $invoiceId = (int) $row->invoice_id;
            if (!isset($meta[$invoiceId])) {
                $meta[$invoiceId] = ['count' => 0, 'types' => [], 'has_pending' => false, 'items' => []];
            }

            $status = (int) $row->status;
            if ($status === InvoiceAdjustment::STATUS_PENDING) {
                $meta[$invoiceId]['has_pending'] = true;
            }

            foreach ($row->includedTypes() as $type) {
                if (!in_array($type, $meta[$invoiceId]['types'], true)) {
                    $meta[$invoiceId]['types'][] = $type;
                }
            }
            $meta[$invoiceId]['count'] = count($meta[$invoiceId]['types']);
            $meta[$invoiceId]['items'][] = [
                'id' => (int) $row->id,
                'status' => $status,
                'status_label' => $status === InvoiceAdjustment::STATUS_PENDING ? 'Pending' : 'Approved',
                'type_label' => $row->typeLabel(),
                'amount' => (float) $row->amount,
                'discount_amount' => (float) ($row->discountAmount() ?? 0),
                'shipment_amount' => (float) ($row->shipmentAmount() ?? 0),
                'created_at' => optional($row->created_at)->format('Y-m-d H:i') ?? '',
            ];
        }

        return $meta;
    }

    public function saveOdooNumber(Request $request, $id)
    {
        try {
            // Validate the request
            $request->validate([
                'odoo_id' => 'required|integer|min:1',
                'inv_ref' => 'required|string'
            ]);

            // Check if user has permission
            if (!checkUserRoles('admin', 'manager', 'accountant')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to add Odoo Number.'
                ], 403);
            }

            // Find the invoice
            $invoice = Invoice::find($id);
            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found.'
                ], 404);
            }

            // Check if odoo_id already exists
            if ($invoice->odoo_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Odoo Number already exists for this invoice.'
                ], 400);
            }

            // Save odoo_id
            $invoice->odoo_id = $request->odoo_id;
            $invoice->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Odoo Number saved successfully.'
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error saving Odoo Number: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getCustomerInvoices($id)
    {
        $customer = Customer::find($id);
        $invoices = Invoice::with('estimate_detail:id,invoice_id,heading')
            ->where('customer_id', $customer->id)
            // ->where('sale_rep', $customer->sale_representative)
            // ->whereDoesntHave('customer_payment_status_detail')
            ->whereNull('p_id')
            ->where('invoice_type', 0)
            ->where('status', 2)
            ->get();
        $data = [];

        foreach ($invoices as $invoice) {
            $invRef = $invoice->inv_ref;
            $data[$invoice->id] = $invRef . ' - ' . $invoice->estimate_detail->pluck('heading')->implode(', ');
        }
        return response()->json($data);
        // dd($data);
    }

    public function getFiltersData(Request $request)
    {
        try {
            $userId = auth()->id() ?? 0;
            $includeProducts = $request->boolean('include_products');

            // global version (file cache compatible)
            $version = Cache::get('filters-data:version', 1);

            $cacheKey = "filters-data:v{$version}:user:{$userId}:bd";

            $data = Cache::remember($cacheKey, now()->addMinutes(10), function () {

                $saleRepIds = getChildSaleRepIds();
                $customerUserIds = $saleRepIds;
                if (checkUserRoles('bd') && !checkUserRoles('sales', 'sale-head', 'admin', 'supervisor', 'accountant', 'order_view')) {
                    $customerUserIds = [auth()->id()];
                }

                $customers = DB::table("customers")
                    ->leftJoin("users", "users.id", "=", "customers.sale_representative")
                    ->where(function ($q) use ($customerUserIds) {
                        $q->whereIn("customers.sale_representative", $customerUserIds)
                            ->orWhereIn("customers.bd_id", $customerUserIds);
                    })
                    ->where("erp_update", 1)
                    ->select("erp_update", "sale_representative", "company_name", "customers.id", "users.name as sale_representative_name")
                    ->get();

                $representatives = DB::table("users")
                    ->where("role_id", 8)
                    ->whereIn("id", $saleRepIds)
                    ->select("id", "name")
                    ->get();

                return [
                    'customers' => $customers,
                    'representatives' => $representatives
                ];
            });

            $response = [
                'status' => 'success',
                'customers' => $data['customers'],
                'representatives' => $data['representatives'],
                'countries' => Cache::remember("filters-data:countries:v{$version}", now()->addMinutes(10), function () {
                    return DB::table('country_sources')->select('id', 'name')->orderBy('name')->get();
                }),
            ];

            if ($includeProducts) {
                $productsCacheKey = "filters-data:products:v{$version}";
                $response['products'] = Cache::remember($productsCacheKey, now()->addMinutes(10), function () {
                    return DB::table('us_customer_order_img')
                        ->where('status', 1)
                        ->select('id', 'img_name as name')
                        ->orderBy('img_name')
                        ->get();
                });
            }

            if ($request->boolean('include_facilities')) {
                $response['facilities'] = Cache::remember("filters-data:facilities:v{$version}", now()->addMinutes(10), function () {
                    return Facility::query()
                        ->where('is_active', 1)
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->get(['id', 'name']);
                });
            }

            if ($request->boolean('include_finishes_materials')) {
                $response['finishes'] = Cache::remember("filters-data:finishes:v{$version}", now()->addMinutes(10), function () {
                    return DB::table('finishing_options')
                        ->select('id', 'name')
                        ->where(function ($statusQuery) {
                            $statusQuery->where('status_active', 1)->orWhereNull('status_active');
                        })
                        ->orderBy('name')
                        ->get();
                });
                $response['materials'] = Cache::remember("filters-data:materials:v{$version}", now()->addMinutes(10), function () {
                    return DB::table('us_order_materials')
                        ->select('id', 'product_name as name')
                        ->where('active', 1)
                        ->orderBy('product_name')
                        ->get();
                });
            }

            if ($request->boolean('include_designers')) {
                $designerRole = $request->get('designer_role') === 'dieline' ? 'dieline' : 'designer';
                $designersCacheKey = "filters-data:designers:{$designerRole}:v{$version}";
                $response['designers'] = Cache::remember($designersCacheKey, now()->addMinutes(10), function () use ($designerRole) {
                    $query = User::query()->select('id', 'name')->orderBy('name');
                    if ($designerRole === 'dieline') {
                        $query->whereHas('roles', function ($q) {
                            $q->where('name', 'dieline');
                        });
                    } else {
                        $query->whereHas('role', function ($q) {
                            $q->where('name', 'designer');
                        })->whereHas('roles', function ($q) {
                            $q->where('name', '!=', 'dieline');
                        });
                    }

                    return $query->get();
                });
            }
            $response['countries'] = CountrySource::all();

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error loading customers: ' . $e->getMessage()
            ], 500);
        }
    }

    public function viewInvoice($id)
    {
        $decodedId = base64_decode($id);
        $id = (($decodedId / 39) + 452) / 19;
        $invoice = Invoice::withCommercialInvoiceRelations()->find($id);
        Invoice::prepareForCommercialInvoicePdf($invoice);
        foreach ($invoice->estimate_detail as $detail) {
            $s_heading = ($this->makeBoldText($detail->heading));
            $s_detail = ($this->makeBoldText($detail->detail));
            $detail->s_heading = $s_heading;
            $detail->s_detail = $s_detail;
        }
        $customers = Customer::where('type', 'usa')->find($invoice->customer_id);
        $pdf = makeCommercialInvoicePdf($invoice);

        return $pdf->stream("Inv-" . $invoice->inv_ref . '.pdf');
    }

    public function getOrdersForRemoval($id)
    {
        if (!checkUserRoles('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access Denied'
            ], 403);
        }

        try {
            $invoice = Invoice::with([
                'estimate_detail.order',
                'estimate_detail.pdf_main',
                'customer.currency'
            ])->find($id);

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found'
                ], 404);
            }

            $orders = [];
            foreach ($invoice->estimate_detail as $detail) {
                // dd($detail);
                $orders[] = [
                    'id' => $detail->id,
                    'heading' => $detail->heading,
                    'unit_quantity' => $detail->unit_quantity,
                    'unit_price' => $detail->unit_price,
                    'line_total' => $detail->line_total,
                    'order' => $detail->order ? [
                        'id' => $detail->order->id,
                        'order_ref' => $detail->order->order_ref,
                        'new_status' => $detail->order->new_status
                    ] : null,
                    'pdf_main' => $detail->pdf_main ? ['id' => $detail->pdf_main->id] : null
                ];
            }
            // dd($orders);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'orders' => $orders,
                    'invoice' => [
                        'sub_total' => $invoice->sub_total,
                        'shipping' => $invoice->shipping,
                        'discount_amount' => $invoice->discount_amount,
                        'tax' => $invoice->tax,
                        'total' => $invoice->total
                    ],
                    'currency_symbol' => $invoice->customer->currency->symbol ?? '$'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error loading orders: ' . $e->getMessage()
            ], 500);
        }
    }

    public function removeOrders(Request $request, $id)
    {


        $invoice = Invoice::with('estimate_detail.order', 'estimate_detail.pdf_main')->find($id);

        if (!$invoice) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invoice not found'
            ], 404);
        }

        if (!checkUserRoles('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access Denied'
            ], 403);
        }

        $removedDetails = explode(',', $request->removed_order_details);
        $removedDetails = array_filter(array_map('trim', $removedDetails));

        if (empty($removedDetails)) {
            return response()->json([
                'status' => 'error',
                'message' => 'No orders selected for removal'
            ], 400);
        }

        // Check if any selected orders are in production (new_status == 3)
        $ordersInProduction = [];
        foreach ($invoice->estimate_detail as $detail) {
            if (in_array($detail->id, $removedDetails)) {
                if ($detail->order && $detail->order->new_status == 3) {
                    $ordersInProduction[] = $detail->order->order_ref ?? $detail->heading;
                }
            }
        }

        if (!empty($ordersInProduction)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot remove orders that are in production: ' . implode(', ', $ordersInProduction)
            ], 400);
        }

        $totalOrders = $invoice->estimate_detail->where('status', 1)->count();
        if ($totalOrders == count($removedDetails)) {
            return response()->json([
                'status' => 'error',
                'message' => 'You cant delete all orders from this invoice'
            ], 400);
        }
        if (checkUserRoles('admin')) {
            return $this->executeRemoveOrders($invoice, $removedDetails);
        }
        return response()->json([
            'status' => 'error',
            'message' => 'Access Denied'
        ], 500);
    }

    /**
     * Execute the actual removal of orders.
     */
    public function executeRemoveOrders($invoice, $removedDetails)
    {
        DB::beginTransaction();
        try {

            $newSubTotal = 0;
            $removedLineTotal = 0;

            // Process each invoice detail
            foreach ($invoice->estimate_detail as $detail) {
                if (in_array($detail->id, $removedDetails)) {
                    changeApprovedStatusInQuoteVersion($detail->query_detail_id, 0);
                    // Mark invoice detail as removed (status = 0)
                    $detail->status = 0;
                    $detail->save();

                    // Update PDF status to 4 (Canceled)
                    if ($detail->pdf_main) {
                        $detail->pdf_main->status = 4;
                        $detail->pdf_main->save();
                    }

                    // Update order status to 50
                    if ($detail->order) {
                        $detail->order->new_status = 50;
                        $detail->order->save();
                    }

                    $removedLineTotal += $detail->line_total;
                } else {
                    // Add to new subtotal if not removed
                    $newSubTotal += $detail->line_total;
                }
            }

            // Update invoice totals
            $invoice->sub_total = $newSubTotal;
            $invoice->total = $newSubTotal + $invoice->tax + $invoice->shipping - $invoice->discount_amount;


            $invDetailIds = InvoiceDetail::where('invoice_id', $invoice->id)->where('status', 1)->pluck('id')->toArray();

            $pendingOrder = UsCustomerOrder::whereIn('invoice_detail_id', $invDetailIds)->where("new_status", "!=", 3)->first();

            if ($invDetailIds && !$pendingOrder) {
                $invoice->last_production_time = now();
            } else {
                $invoice->last_production_time = null;
            }
            $invoice->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Orders removed successfully. Invoice totals updated.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Error removing orders: ' . $e->getMessage()
            ], 500);
        }
    }
}
