<?php

namespace App\Http\Controllers;

use App\AdminSetting;
use App\DesignerPdfLog;
use App\FinishingAttribute;
use App\FinishingOption;
use App\InvoiceAdjustment;
use App\InvoiceDiscount;
use App\InvoicePaymentHead;
use App\InvoicePlacedObject;
use App\LogsPdf;
use App\MergeInvoice;
use App\Models\ChangingInvoice;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\JobOrder;
use App\Models\Representative;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderMaterial;
use App\OrderSkuName;
use App\PendingApproval;
use App\RequestChangeShipment;
use App\Services\Zoho\ZohoCustomerService;
use App\Services\Zoho\ZohoEstimateService;
use App\Services\Zoho\ZohoProjectService;
use App\Traits\UpdateData;
use App\UpsShipmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Google\Service\ContainerAnalysis\Detail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\OrderFormService;

class InvoiceController extends Controller
{
    use UpdateData;
    public $orderFormService;
    public function __construct()
    {

        $this->orderFormService = new OrderFormService();
    }

    public function destroy(Request $request, $id)
    {
        return $this->destroyInvoice($request, $id);
    }

    public function destroyInvoice($request, $id)
    {
        // dd($request->all());
        $isAjaxRequest = isAjaxRequest();
        $statusKeyName = $isAjaxRequest ? "status" : "alert-type";
        if (!checkUserRoles("admin")) {
            // return ['message' => "You are not authorized to cancel this invoice", $statusKeyName => 'error'];
        }
        DB::beginTransaction();
        try {
            $invoice = Invoice::with('estimate_detail')->withTrashed()->find($id);
            if (!$invoice) {
                DB::rollBack();
                return ['message' => "Invoice Not Found", $statusKeyName => 'error'];
            }
            $payments = UsCustomerAccountPaymentStatusDetail::where("invoice_id", $id)->get();

            $pendingApproval = null;
            if ($request->is('admin/invoices/*')) {
                $pendingApproval = PendingApproval::where("module", "invoice")
                    ->where("module_id", $id)
                    ->where("status_name", "Cancel")
                    ->where("status", 0)->orderBy('created_at', 'desc')->first();
            } else if ($request->is('admin/portal-complete-orders/*/reverse-order-form')) {
                $orderId = $request->route('id');
                $order = UsCustomerOrder::find($id);
                $pendingApproval = PendingApproval::where("module", "order")
                    ->where("module_id", $orderId)
                    ->where("status_name", "Reverse Order")
                    ->where("status", 0)->orderBy('created_at', 'desc')->first();
            }

            if (!checkUserRoles("admin") && !$pendingApproval) {
                DB::rollBack();
                return ['message' => "You are not authorized to cancel this invoice", $statusKeyName => 'error'];
            }

            $seq = $pendingApproval ? (json_decode($pendingApproval->approval_sequence ?? '[]') ?: []) : [];
            $currentRole = $pendingApproval ? ($seq[$pendingApproval->current_step] ?? null) : null;
            $isAccountsApproving = in_array($currentRole, ['invoice_cancel_accounts', 'reverse-order-accountant'])
                && checkUserRoles('invoice_cancel_accounts', 'reverse-order-accountant', 'admin', 'accountant');
            $needsAccountsFollowup = ($invoice->odoo_id || $payments->count()) && !$isAccountsApproving;
            $alreadyCancelled = (int) $invoice->status === 1;

            if (!$needsAccountsFollowup) {
                foreach ($payments as $payment) {
                    $payment->delete();
                }
            }

            if ($alreadyCancelled) {
                // Cancelled invoice must not leave open adjustment approvals
                $this->rejectPendingInvoiceAdjustmentsOnCancel((int) $id);
                if ($needsAccountsFollowup) {
                    $pendingApproval = $this->forwardInvoiceCancelToAccounts($pendingApproval, $invoice, $id);
                } elseif ($pendingApproval) {
                    $pendingApproval->action_by = Auth::id();
                    $pendingApproval->status = 2;
                    $pendingApproval->save();
                }
                DB::commit();
                if ($needsAccountsFollowup) {
                    handleCliqMessageForPendingApproval($pendingApproval);
                    return [
                        'message' => 'Invoice cancelled',
                        $statusKeyName => 'error',
                        'key' => 'new_layer',
                        'new_message' => 'Invoice cancelled. Sent to Accounts Dept.',
                    ];
                }
                return ['message' => "Cancel Successfully", $statusKeyName => 'success'];
            }

            $invoice_pdf_ids = $invoice->estimate_detail ? $invoice->estimate_detail->pluck("pdf_id")->toArray() : [];
            $invoice_pdf_ids = array_filter($invoice_pdf_ids, function ($pdf_id) {
                return $pdf_id !== null;
            });
            $approveOrders = UsCustomerOrder::whereIn("pdf_id", $invoice_pdf_ids)->where("new_status", 3)->first();
            $canCancelProduction = checkUserRoles("admin", "accountant", "logistic") || $needsAccountsFollowup;

            if (!$approveOrders || $canCancelProduction) {
                $parentInvoice = null;
                if ($invoice->p_id != null) {
                    $parentInvoice = Invoice::find($invoice->p_id);
                }
                $invoice->inv_status = 4;
                $invoice->status = 1;
                $invoice->delete_status = 3;
                $invoice->save();
                foreach ($invoice->estimate_detail ?? [] as $detail) {
                    $order = UsCustomerOrder::where('invoice_detail_id', $detail->id)->first();
                    if ($order) {
                        if ($order->new_status == 3 && !$canCancelProduction) {
                            DB::rollBack();
                            return ['message' => "Orders In Production,,", $statusKeyName => 'error'];
                        }
                        $order->new_status = 50;
                        $order->save();
                        PendingApproval::where("module","order")
                        ->where("module_id", $order->id)
                        ->where('status',0)->get()->each(function ($pendingApproval) {
                            $pendingApproval->status = 1;
                            $pendingApproval->save();
                        });
                    }
                    $pdf = \App\Pdf::where('detail_id', $detail->id)->first();
                    if ($pdf) {
                        $pdf->status = 4;
                        $pdf->save();

                        $lastActivity = DesignerPdfLog::where("pdf_id", $pdf->id)->orderBy("created_at", "DESC")->first();
                        if ($lastActivity && in_array($lastActivity->status, ["start", "resume"])) {
                            $DesignerPdfLog = new DesignerPdfLog();
                            $DesignerPdfLog->pdf_id = $lastActivity->pdf_id;
                            $DesignerPdfLog->user_id = $lastActivity->user_id;
                            $DesignerPdfLog->status = "hold";
                            $DesignerPdfLog->save();
                        }
                        PendingApproval::where("module","pdf")
                        ->where("module_id", $pdf->id)
                        ->where('status',0)->get()->each(function ($pendingApproval) {
                            $pendingApproval->status = 1;
                            $pendingApproval->save();
                        });
                    }
                    $queryDetail = UsCustomerOrderLatestDetails::find($detail->query_detail_id);
                    if ($queryDetail) {
                        $queryDetail->design_id = null;
                        $queryDetail->save();
                    }
                    changeApprovedStatusInQuoteVersion($detail->query_detail_id, 0);
                }
                $discounts = InvoiceDiscount::where("invoice_id", $id)->where("status", 0)->get();
                foreach ($discounts as $discount) {
                    $discount->status = 1;
                    $discount->save();
                }
                // Reject any pending invoice adjustment + its pending_approvals row
                $this->rejectPendingInvoiceAdjustmentsOnCancel((int) $id);
                $estimate = UsEstimateInvoice::find($id);
                if ($estimate) {
                    $estimate->status = 1;
                    $estimate->save();
                }
                if ($needsAccountsFollowup) {
                    $pendingApproval = $this->forwardInvoiceCancelToAccounts($pendingApproval, $invoice, $id);
                } elseif ($request->request_for != 1) {
                    $pendingToClose = PendingApproval::where("module", "invoice")->where("module_id", $id)->where("status_name", "Cancel")->where("status", 0)->first();
                    if ($pendingToClose) {
                        $prevApprovedBy = json_decode($pendingToClose->approved_by ?? '[]', true);
                        $prevApprovedBy[] = Auth::user()->id;
                        $prevApprovedBy = array_values(array_unique($prevApprovedBy));
                        $pendingToClose->action_by = Auth::user()->id;
                        $pendingToClose->approved_by = json_encode($prevApprovedBy);
                        $pendingToClose->status = 2;
                        $pendingToClose->save();
                    }
                }
                if ($parentInvoice) {
                    $children = Invoice::where("p_id", $parentInvoice->id)->where("status", "!=", 1)->get();
                    $total = 0;
                    $childFound = false;
                    foreach ($children as $child) {
                        $childFound = true;
                        $total += $child->total;
                    }
                    $parentInvoice->total = $total;
                    $parentInvoice->sub_total = $total;
                    if (!$childFound) {
                        $parentInvoice->status = 1;
                        $parentInvoice->delete_status = 3;
                    }
                    $parentInvoice->save();
                }
                $invoice->children->each(function ($child) {
                    $child->p_id = null;
                    $child->save();
                });
                DB::commit();
                if ($needsAccountsFollowup) {
                    handleCliqMessageForPendingApproval($pendingApproval);
                    $responseArr = [
                        'message' => 'Invoice cancelled',
                        $statusKeyName => 'error',
                        'key' => 'new_layer',
                        'new_message' => 'Invoice cancelled. Sent to Accounts Dept.',
                    ];
                } else {
                    $responseArr = ['message' => "Cancel Successfully", $statusKeyName => 'success'];
                }
            } else {
                DB::rollBack();
                $responseArr = ['message' => "Orders In Production", $statusKeyName => 'error'];
            }
        } catch (\Exception $e) {
            DB::rollBack();
            $responseArr = ['message' => $e->getMessage(), $statusKeyName => 'error'];
        }
        return $isAjaxRequest ? $responseArr : redirect()->back()->with($responseArr);
    }

    /**
     * On invoice cancel: reject every pending Invoice Adjustment for this invoice
     * and close its matching pending_approvals record(s).
     */
    protected function rejectPendingInvoiceAdjustmentsOnCancel(int $invoiceId): void
    {
        $adjustments = InvoiceAdjustment::where('invoice_id', $invoiceId)
            ->where('status', InvoiceAdjustment::STATUS_PENDING)
            ->get();

        $actorId = Auth::id();
        $actorName = optional(Auth::user())->name ?? 'System';

        foreach ($adjustments as $adjustment) {
            $stepRole = $adjustment->currentRole();
            $step = (int) $adjustment->current_step;

            $adjustment->status = InvoiceAdjustment::STATUS_REJECTED;
            $adjustment->approved_by = $actorId;
            $adjustment->appendApprovalLog([
                'step' => $step,
                'role' => $stepRole ?: 'system',
                'action' => 'rejected',
                'reason' => 'invoice_cancelled',
                'user_id' => $actorId,
                'user_name' => $actorName,
                'at' => now()->toDateTimeString(),
                'note' => 'Auto-rejected because invoice was cancelled.',
            ]);
            $adjustment->save();

            $pendingRows = PendingApproval::where('status_name', 'Invoice Adjustment')
                ->where('module', 'invoice')
                ->where('module_id', $invoiceId)
                ->where('status', 0)
                ->where(function ($q) use ($adjustment) {
                    $adjId = (int) $adjustment->id;
                    $q->where('comments', 'like', '%#' . $adjId . '%')
                        ->orWhere('request_url', 'like', '%/invoice-adjustments/' . $adjId)
                        ->orWhere('request_url', 'like', '%/invoice-adjustments/' . $adjId . '/%')
                        ->orWhere('request_url', 'like', '%/invoice-adjustments/' . $adjId . '?%');
                })
                ->get();

            foreach ($pendingRows as $approval) {
                // Do not touch Cancel / other invoice pending approvals — only this adjustment
                $approvedIds = json_decode($approval->approved_by ?? '[]', true);
                if (!is_array($approvedIds)) {
                    $approvedIds = [];
                }
                if ($actorId) {
                    $approvedIds[] = $actorId;
                }
                $approval->approved_by = json_encode(array_values(array_unique(array_filter($approvedIds))));
                $approval->action_by = $actorId;
                $approval->current_step = $step;
                $approval->status = 1; // rejected (same as InvoiceAdjustment::STATUS_REJECTED)
                $approval->save();
            }
        }

        // Safety net: any leftover open "Invoice Adjustment" pending rows for this invoice
        PendingApproval::where('status_name', 'Invoice Adjustment')
            ->where('module', 'invoice')
            ->where('module_id', $invoiceId)
            ->where('status', 0)
            ->get()
            ->each(function (PendingApproval $approval) use ($actorId) {
                $approvedIds = json_decode($approval->approved_by ?? '[]', true);
                if (!is_array($approvedIds)) {
                    $approvedIds = [];
                }
                if ($actorId) {
                    $approvedIds[] = $actorId;
                }
                $approval->approved_by = json_encode(array_values(array_unique(array_filter($approvedIds))));
                $approval->action_by = $actorId;
                $approval->status = 1;
                $approval->save();
            });
    }

    protected function forwardInvoiceCancelToAccounts($pendingApproval, $invoice, $id)
    {
        if (!$pendingApproval) {
            $jobNames = $invoice->estimate_detail ? $invoice->estimate_detail->pluck("heading")->toArray() : [];
            $pendingApproval = new PendingApproval();
            $pendingApproval->module = "invoice";
            $pendingApproval->module_id = $id;
            $pendingApproval->module_ref_no = ($invoice->inv_ref ?: ('Invoice #' . $id)) . ($jobNames ? " - " . implode(", ", $jobNames) : '');
            $pendingApproval->user_id = Auth::id();
            $pendingApproval->status_name = "Cancel";
            $pendingApproval->status = 0;
            $pendingApproval->request_url = "/admin/invoices/$id";
            $pendingApproval->request_method = "DELETE";
            $pendingApproval->request_payload = json_encode(["request_for" => 1]);
            $pendingApproval->customer_id = $invoice->customer_id;
            $pendingApproval->approval_sequence = json_encode(["invoice_cancel_accounts"]);
            $pendingApproval->current_step = 0;
        } else {
            $approvalRoles = json_decode($pendingApproval->approval_sequence) ?? [];
            if (!in_array("invoice_cancel_accounts", $approvalRoles)) {
                $approvalRoles[] = "invoice_cancel_accounts";
                $approvalRoles[] = "developer";
                $pendingApproval->approval_sequence = json_encode($approvalRoles);
            }
            $seqNow = json_decode($pendingApproval->approval_sequence) ?? [];
            $accountsIdx = array_search("invoice_cancel_accounts", $seqNow);
            $pendingApproval->current_step = $accountsIdx !== false ? $accountsIdx : $pendingApproval->current_step + 1;
            $approvedIds = json_decode($pendingApproval->approved_by) ?? [];
            $approvedIds[] = Auth::id();
            $pendingApproval->approved_by = json_encode($approvedIds);
        }
        $pendingApproval->approval_roles = "invoice_cancel_accounts,admin,accountant";
        $headRefs = paymentHeadRefsForInvoice($invoice->id);
        $notes = ['Invoice cancelled at sale head/admin. Accounts reminder.'];
        if ($headRefs) {
            $notes[] = 'Payment heads: ' . implode(', ', array_values($headRefs));
        }
        $pendingApproval->comments = trim(($pendingApproval->comments ? $pendingApproval->comments . ' | ' : '') . implode(' ', $notes));
        $pendingApproval->saveQuietly();

        return $pendingApproval;
    }

    public function requestForCancel(Request $request, $id)
    {
        $request->validate([
            'comments' => ['required', 'string', 'min:1'],
        ], [
            'comments.required' => 'Reason for cancel is required.',
        ]);

        $comments = trim((string) $request->input('comments'));
        if ($comments === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Reason for cancel is required.',
            ], 422);
        }

        $invoice = Invoice::with("estimate_detail")->find($id);
        if (!$invoice) {
            return ["status" => "error", "message" => "Invoice Not Found"];
        }
        $jobNames = $invoice->estimate_detail->pluck("heading")->toArray();
        $approval = new PendingApproval();
        $approval->module = "invoice";
        $approval->module_id = $id;
        $approval->module_ref_no = $invoice->inv_ref . " - " . implode(", ", $jobNames);
        $approval->user_id = Auth::user()->id;
        $approval->status_name = "Cancel";
        $approval->status = 0;
        $approval->comments = $comments;
        $approval->request_url = "/admin/invoices/$id";
        $approval->request_method = "DELETE";
        $approval->request_payload = json_encode(["request_for" => 1]);
        $approval->customer_id = $invoice->customer_id;
        $approval->approval_roles = "supervisor,sale-head";
        $approval->approval_sequence = json_encode(["approve-sale-request"]);
        $approval->current_step = 0;
        $approval->save();
        return ["status" => "success", "message" => "Request Generated Successfully"];
    }

    /**
     * Developer-only: send invoice cancel straight to accounts approval queue.
     */
    public function requestCancelToAccounts(Request $request, $id)
    {
        if (!function_exists('checkUserRoles') || !checkUserRoles('developer')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'comments' => ['required', 'string', 'min:1'],
        ], [
            'comments.required' => 'Reason for cancel is required.',
        ]);

        $comments = trim((string) $request->input('comments'));
        if ($comments === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Reason for cancel is required.',
            ], 422);
        }

        $invoice = Invoice::with('estimate_detail')->find($id);
        if (!$invoice) {
            return ['status' => 'error', 'message' => 'Invoice Not Found'];
        }

        $existing = PendingApproval::where('module', 'invoice')
            ->where('module_id', $id)
            ->where('status_name', 'Cancel')
            ->where('status', 0)
            ->first();
        if ($existing) {
            return ['status' => 'error', 'message' => 'A cancel approval request is already pending for this invoice.'];
        }

        $jobNames = $invoice->estimate_detail ? $invoice->estimate_detail->pluck('heading')->toArray() : [];
        $approval = new PendingApproval();
        $approval->module = 'invoice';
        $approval->module_id = $id;
        $approval->module_ref_no = ($invoice->inv_ref ?: ('Invoice #' . $id)) . ($jobNames ? ' - ' . implode(', ', $jobNames) : '');
        $approval->user_id = Auth::id();
        $approval->status_name = 'Cancel';
        $approval->status = 0;
        $approval->comments = $comments;
        $approval->request_url = "/admin/invoices/$id";
        $approval->request_method = 'DELETE';
        $approval->request_payload = json_encode(['request_for' => 1]);
        $approval->customer_id = $invoice->customer_id;
        $approval->approval_roles = 'invoice_cancel_accounts,admin,accountant';
        $approval->approval_sequence = json_encode(['invoice_cancel_accounts']);
        $approval->current_step = 0;
        $approval->save();

        return ['status' => 'success', 'message' => 'Sent to accounts for cancel approval'];
    }

    public function requestChangeShipment($id)
    {
        $invoice = Invoice::with("estimate_detail")->find($id);
        if (!$invoice) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Invoice Not Found"]);
        }
        if ($invoice->ups_shipment_service_id != 10) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Shipment Should be Ex Factory to create Request"]);
        }
        return view("vendor.voyager.request-change-shipment.read", compact('invoice'));
    }

    // public function requestChangeShipmentStore(Request $request, $id)
    // {
    //     $invoice = Invoice::with("estimate_detail")->find($id);
    //     if (!$invoice) {
    //         return redirect()->back()->with(["alert-type" => "error", "message" => "Invoice Not Found"]);
    //     }
    //     if ($invoice->ups_shipment_service_id != 10) {
    //         return redirect()->back()->with(["alert-type" => "error", "message" => "Shipment Should be Ex Factory to create Request"]);
    //     }
    //     $requestChangeShipment = RequestChangeShipment::where("invoice", $id)->where("status", 0)->first();
    //     if ($requestChangeShipment) {
    //         return redirect()->back()->with(["alert-type" => "error", "message" => "Request Already Generated"]);
    //     }
    //     if (!is_array($request->details)) {
    //         return redirect()->back()->with(["alert-type" => "error", "message" => "Request Data is In-Valid"]);
    //     }
    //     $requestChangeShipment = new RequestChangeShipment();
    //     $requestChangeShipment->invoice_id = $invoice->id;
    //     $requestChangeShipment->json = json_encode($request->details);
    //     $requestChangeShipment->save();
    //     return redirect(url("admin/query-account"))->with(["alert-type" => "success", "message" => "Request Generated Successfully"]);
    // }

    public function proceedToQC(Request $request, $detail_id)
    {
        DB::beginTransaction();
        try {

            $invoice = Invoice::with('estimate_detail')->whereHas('estimate_detail', function ($query) use ($detail_id) {
                $query->where('id', $detail_id);
            })->first();
            if (!$invoice) {
                return redirect()->back()->with(['message' => 'Invoice Not Found', 'alert-type' => 'error']);
            }
            if (!checkUserRoles("admin")) {
                if ($invoice->sale_rep !== Auth::user()->id) {
                    return redirect()->back()->with(['message' => 'Access Error', 'alert-type' => 'error']);
                }
            }
            $errorMessage = null;
            foreach ($invoice->estimate_detail as $key => $detail) {
                if ($detail->id == $detail_id) {
                    if ($detail->pdf_id != null) {
                        return redirect()->back()->with(['message' => 'Already in QC', 'alert-type' => 'error']);
                    } else {
                        $json_detail = $detail->MainRfqQueryDetail;
                        $manualDesignId = @$json_detail->design_id;
                        if (!$manualDesignId) {
                            return redirect()->back()->with(['message' => 'Design_Manual ID Not Found', 'alert-type' => 'error']);
                        }

                        $manualDesign = \App\Pdf::with("usCustomerOrderImg", "material")->find($manualDesignId);
                        if (!$manualDesign) {
                            return redirect()->back()->with(['message' => 'Design_Manual Not Found', 'alert-type' => 'error']);
                        }

                        $manualDesign->design_type = "Design";
                        $manualDesign->invoice_id = $invoice->id;
                        $manualDesign->detail_id = $detail->id;
                        $manualDesign->sale_rep_approvel = 0;
                        $manualDesign->is_approve = 1;
                        $manualDesign->status = 0;
                        $manualDesign->save();


                        $detail->pdf_id = $manualDesign->id;
                        $detail->pdf_status = 0;
                        $detail->save();

                        $this->createUsCustomerOrderFromPdf($manualDesignId);
                        DB::commit();
                        return redirect(url("admin/query-account"))->with(['message' => 'Proceed to QC Successfully', 'alert-type' => 'success']);
                    }
                }
            }
            if ($errorMessage) {
                return redirect()->back()->with(['message' => $errorMessage, 'alert-type' => 'error']);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    public function fetchDesignsFromInvDetail(Request $request, $id)
    {
        $single_inv = InvoiceDetail::find($id);
        if (!$single_inv) {
            return response()->json([]);
        }
        $decoded = $single_inv->MainRfqQueryDetail;
        if ($decoded instanceof \Illuminate\Database\Eloquent\Model) {
            $decoded->loadMissing('all_finishing.finish_name');
        }
        $manualDesigns = \App\Pdf::manualDesignsMatch($decoded)->pluck("name", "id")->toArray();
        return response()->json($manualDesigns);
    }

    public function proceedWithManualDesign(Request $request, $detail_id)
    {
        DB::beginTransaction();
        try {

            $invoice = Invoice::whereHas("estimate_detail", function ($q) use ($detail_id) {
                $q->where("id", $detail_id);
            })->first();
            if (!$invoice) {
                return redirect()->back()->with(['message' => 'Invoice Not Found', 'alert-type' => 'error']);
            }
            if ($invoice->status == 1) {
                return redirect()->back()->with(['message' => 'Invoice is Cancelled', 'alert-type' => 'error']);
            }
            if (!checkUserRoles("admin")) {
                if ($invoice->sale_rep !== Auth::user()->id) {
                    return redirect()->back()->with(['message' => 'Access Error', 'alert-type' => 'error']);
                }
            }
            $manualDesignId = $request->manual_design_id;
            $manualDesign = \App\Pdf::with("usCustomerOrderImg", "material")->where("design_type", "Design_Manual")
                ->where("status", "!=", 4)
                ->find($manualDesignId);

            if (!$manualDesign) {
                return redirect()->back()->with(['message' => 'Design Not Found', 'alert-type' => 'error']);
            }
            $manualDesign->design_attribute = $request->comment;
            $manualDesign->save();
            $errorMessage = null;
            foreach ($invoice->estimate_detail as $key => $detail) {
                if ($detail->id == $detail_id) {
                    if ($detail->pdf_id != null) {
                        return redirect()->back()->with(['message' => 'Already in QC', 'alert-type' => 'error']);
                    } else {
                        $json_detail = $detail->MainRfqQueryDetail;
                        $json_detail->design_id = $manualDesign->id;
                        $json_detail->special_requirement = ($json_detail->special_requirement ?? '') . ' ' . $manualDesign->design_attribute;
                        $manualDesign->design_type = "Design";
                        $manualDesign->invoice_id = $invoice->id;
                        $manualDesign->detail_id = $detail->id;
                        $manualDesign->sale_rep_approvel = 0;
                        $manualDesign->is_approve = 1;
                        $manualDesign->status = 0;

                        $manualDesign->quantity = $detail->unit_quantity;
                        $manualDesign->save();


                        $detail->pdf_id = $manualDesign->id;
                        if ($detail->invoice_main->id > maxInvIdForJson()) {
                            $queryDetail = UsCustomerOrderLatestDetails::find($detail->query_detail_id);
                            $queryDetail->special_requirement = trim($json_detail->special_requirement) ?? '';
                            $queryDetail->save();
                        } else {
                            $detail->json = json_encode($json_detail);
                        }
                        $detail->pdf_status = 0;
                        $detail->save();
                        $this->createUsCustomerOrderFromPdf($manualDesignId);
                        DB::commit();

                        return redirect(url("admin/query-account"))->with(['message' => 'Manual Design Selected Successfully', 'alert-type' => 'success']);
                    }
                }
            }
            if ($errorMessage) {
                return redirect()->back()->with(['message' => $errorMessage, 'alert-type' => 'error']);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    public function createUsCustomerOrderFromPdf($pdfId)
    {
        $pdf = \App\Pdf::find($pdfId);

        $est_inv_detail = InvoiceDetail::with('invoice_main')->where('pdf_id', $pdf->id)->first();

        unlinkDesignFromQueryDetail($est_inv_detail->query_detail_id);

        $query = $est_inv_detail->invoice_main->MainRfqQuery;
        $query->detail = $est_inv_detail->MainRfqQueryDetail;

        $country = property_exists($query->detail, "production_country") ? $query->detail->production_country : null;

        $extra_finishes = $this->data_extra_finishes($query->detail);
        $finishes = $this->data_finishes($query->detail);


        $orderId = UsCustomerOrder::max('ref_order_id');

        $order_taking = new UsCustomerOrder();

        $sale_rep = Representative::Where('user_id', $query->sale_representative_id)->first();

        $orderform_id = $orderId + 1;
        $order_taking->ref_order_id = $orderform_id;
        $order_taking->job_date = date('Y-m-d');
        $order_taking->expected_delivery_date = $query->job_date;
        $order_taking->customer_id = $query->customer_id;
        $order_taking->sale_representative_id = @$sale_rep->id;
        $order_taking->sale_rep = @$query->sale_representative_id;
        $order_taking->special_requirement = $pdf->design_attribute;
        $order_taking->dimension = $query->detail->dimension;
        $order_taking->image = $query->detail->image;
        $order_taking->glass = $finishes;
        $order_taking->cut = $extra_finishes;


        $order_taking->country = $country;
        $order_taking->order_no = $est_inv_detail->order_no;
        $order_taking->type = 5;
        //            $order_taking->new_status =3;
        $order_taking->unit = "mm";
        $order_taking->sku_name = $query->detail->sku_name;
        if (array_sum(json_decode($query->detail->sku_qty1)) == $est_inv_detail->unit_quantity) {
            $order_taking->sku_qty = $query->detail->sku_qty1;
        }
        if (array_sum(json_decode($query->detail->sku_qty2)) == $est_inv_detail->unit_quantity) {
            $order_taking->sku_qty = $query->detail->sku_qty2;
        }
        if (array_sum(json_decode($query->detail->sku_qty3)) == $est_inv_detail->unit_quantity) {
            $order_taking->sku_qty = $query->detail->sku_qty3;
        }

        $order_taking->secondary_facility = $this->secondaryFacilityFromInvoiceDetail($est_inv_detail, $json_detail);


        $orderType = $query->detail->type;
        $__qtys = json_decode($order_taking->sku_qty);
        if ($orderType < 5) {
            $__qtys = array_map(function ($qty) {
                $usedqty = max(1, $qty * 0.02);  // Add 2% or minimum 1
                $addqty = min(100, $usedqty);         // Cap at 100
                return (int)($qty + $addqty);        // Add and cast to integer
            }, $__qtys);
        }
        $order_taking->sku_qty = json_encode($__qtys);




        $order_taking->thickness_micro = $query->detail->thickness_micro;
        $order_taking->thickness_mil = $query->detail->thickness_mil;
        $order_taking->direction = $query->detail->direction;
        $order_taking->core_dia = $query->detail->core_dia;
        $order_taking->no_of_label_per_roll = @$query->detail->no_of_label_per_roll;
        $order_taking->label_type = @$query->detail->label_type;

        $order_taking->blister_count = @$query->detail->blister_count;
        $order_taking->mold_count = @$query->detail->mold_count;

        $order_taking->pdf_id = $pdf->id;
        $order_taking->invoice_detail_id = $est_inv_detail->id;
        $order_taking->inv_no = $est_inv_detail->invoice_id;
        $order_taking->plan_id = $est_inv_detail->plan_id;

        $order_taking->shipping_id = $est_inv_detail->ship_to;
        $order_taking->change_shipment = 1;
        $order_taking->shipment_status = 1;


        $selectedtier = $est_inv_detail->selectedtier;
        $column = 'sku_qty' . $selectedtier;
        $order_taking->customer_qty = $query->detail->$column;
        $order_taking->save();

        $reprintOrderId = getReprintOrderId($order_taking->id);
        if ($reprintOrderId) {
            DB::table("us_customer_order")->where("id", $order_taking->id)->update(["reprint_order_id" => $reprintOrderId]);
        }
        $sku_all = @$query->detail->sku_all;
        if (!$sku_all || !is_array($sku_all)) {
            DB::rollBack();
            return;
        }
        foreach ($sku_all as $key => $sku) {
            $orderSkuName = new OrderSkuName();
            $orderSkuName->order_id = $order_taking->id;
            $orderSkuName->name = $sku->name;
            $orderSkuName->qty = $__qtys[$key];
            $orderSkuName->ComponentName = $sku->ComponentName;
            $orderSkuName->save();
            $idsku = $orderSkuName->id;
            $orderSkuName->id_ref = "P247-" . $order_taking->ref_order_id . "-" . $idsku;
            $orderSkuName->save();
            // $componentName = $sku->ComponentName;


            // InvoicePlacedObject::where("order_no", $order_taking->order_no)->where("ComponentName", $componentName)->update(['order_sku_id' => $orderSkuName->id]);


            $ComponentName = $sku->ComponentName;
            $parts = explode("_", $ComponentName);
            $sku_id = $parts[1];
            InvoicePlacedObject::where("order_no", $order_taking->order_no)->where("sku_id", $sku_id)->update(['order_sku_id' => $orderSkuName->id]);
        }

        $order_taking_details = new UsCustomerOrderDetails();
        $order_taking_details->job_name = $query->detail->job_name;
        $order_taking_details->us_customer_order_id = $order_taking->id;
        $order_taking_details->board_id = $query->detail->board_id;
        $order_taking_details->pdf_id = $pdf->id;
        $order_taking_details->invoice_detail_id = $est_inv_detail->id;

        $this->orderFormService->syncOrderFormDetailColumnSave($order_taking_details, $query->detail);
        $order_taking_details->save();
    }
}
