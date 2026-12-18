<?php

namespace App\Http\Controllers;

use App\InvoiceAdjustment;
use App\Models\Invoice;
use App\Models\User;
use App\PendingApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        if (!$this->canBrowseApprovals()) {
            abort(403);
        }

        $adjustments = InvoiceAdjustment::with('createdBy', 'approvedBy', 'invoice')
            ->visibleToCurrentUser()
            ->get()
            ->groupBy('status');

        $statuses = [
            '0' => 'Pending',
            '1' => 'Rejected',
            '2' => 'Approved',
        ];

        return view('vendor.voyager.adjustment-approvals.browse', compact('adjustments', 'statuses'));
    }

    public function create()
    {
        return redirect()->route('voyager.invoice-adjustments.index');
    }

    public function store(Request $request)
    {
        return redirect()->route('voyager.invoice-adjustments.index')
            ->with(['alert-type' => 'info', 'message' => 'Create adjustments from Query Account → Invoice Adjustments.']);
    }

    public function show(Request $request, $invoice_adjustment)
    {
        $wantsJson = $request->ajax() || $request->wantsJson();

        try {
            if (!$this->canBrowseApprovals()) {
                return $wantsJson
                    ? response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403)
                    : abort(403);
            }

            $id = $invoice_adjustment instanceof InvoiceAdjustment
                ? $invoice_adjustment->id
                : $invoice_adjustment;

            $invoiceAdjustment = InvoiceAdjustment::with([
                'invoice',
                'invoice.customer',
                'invoice.sale_person_name',
                'invoice.customer_payment_status_detail',
                'createdBy',
                'approvedBy',
            ])->find($id);

            if (!$invoiceAdjustment) {
                return $wantsJson
                    ? response()->json(['status' => 'error', 'message' => 'Invoice Adjustment Not Found'])
                    : abort(404, 'Invoice Adjustment Not Found');
            }

            if (!$invoiceAdjustment->canUserView()) {
                return $wantsJson
                    ? response()->json([
                        'status' => 'error',
                        'message' => 'You are not allowed to view this adjustment request.',
                    ], 403)
                    : abort(403, 'You are not allowed to view this adjustment request.');
            }

            // Pricing breakdown is restricted to it_department only (do not load for other roles)
            $canViewPricing = checkUserRoles('it_department');
            if ($canViewPricing) {
                $invoiceAdjustment->load(['invoice.estimate_detail']);
            }

            $invoice = $invoiceAdjustment->invoice;
            if (!$invoice) {
                return $wantsJson
                    ? response()->json(['status' => 'error', 'message' => 'Associated Invoice Not Found'])
                    : abort(404, 'Associated Invoice Not Found');
            }

            // Skip Manager/Accounts when unpaid and not in Odoo.
            $this->advancePastSkippedManagerStep($invoiceAdjustment, $invoice);
            $this->finalizeIfAccountsStepSkipped($invoiceAdjustment, $invoice);
            $invoiceAdjustment->refresh();

            $viewData = $this->buildAdjustmentShowViewData($invoiceAdjustment, $invoice, $canViewPricing);

            // Full page for normal browser navigation; JSON fragment for browse modal AJAX.
            if (!$wantsJson) {
                return view('vendor.voyager.adjustment-approvals.show', array_merge($viewData, [
                    'fromPendingApprovals' => $request->query('from') === 'pending-approvals',
                ]));
            }

            $html = view('vendor.voyager.adjustment-approvals.adjustment-details-modal', $viewData)->render();

            return response()->json([
                'status' => 'success',
                'html' => $html,
                'data' => $this->buildAdjustmentShowJsonData($viewData),
            ]);
        } catch (\Exception $e) {
            if ($wantsJson) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Error: ' . $e->getMessage(),
                ]);
            }
            throw $e;
        }
    }

    /**
     * Shared view vars for modal fragment and full show page.
     */
    protected function buildAdjustmentShowViewData(InvoiceAdjustment $invoiceAdjustment, Invoice $invoice, bool $canViewPricing): array
    {
        $invoiceTotal = (float) ($invoiceAdjustment->total ?? $invoice->total ?? 0);
        $adjustmentAmount = (float) ($invoiceAdjustment->amount ?? 0);
        $discountAmount = $invoiceAdjustment->discountAmount();
        $shipmentAmount = $invoiceAdjustment->shipmentAmount();
        $invoiceExistingDiscount = (float) ($invoice->discount_amount ?? 0);
        $invoiceExistingShipping = (float) ($invoice->shipping ?? 0);
        $invoiceSubtotal = (float) ($invoice->sub_total ?? 0);
        if ($invoiceSubtotal <= 0) {
            $invoiceSubtotal = max(0, $invoiceTotal + abs($invoiceExistingDiscount) - abs($invoiceExistingShipping));
        }
        $invoiceCurrentTotal = (float) ($invoice->total ?? $invoiceTotal);
        $totalAfterAdjustment = (int) $invoiceAdjustment->status === InvoiceAdjustment::STATUS_APPROVED
            ? $invoiceCurrentTotal
            : $invoiceAdjustment->projectedTotalForInvoice($invoice);

        $amountPaid = $invoice->customer_payment_status_detail->sum('amount') ?? 0;
        $paymentStatus = $invoice->payment_status ?? 0;
        $paymentStatusMap = [
            0 => 'Not Paid',
            1 => 'Partially Paid',
            2 => 'Fully Paid',
        ];
        $paymentStatusText = $paymentStatusMap[$paymentStatus] ?? 'Unknown';
        $paymentStatusColors = [
            0 => '#e74c3c',
            1 => '#f39c12',
            2 => '#27ae60',
        ];
        $paymentStatusColor = $paymentStatusColors[$paymentStatus] ?? '#95a5a6';

        if ((int) $invoiceAdjustment->status === InvoiceAdjustment::STATUS_APPROVED) {
            $remainingAmount = max(0, $invoiceCurrentTotal - $amountPaid);
        } else {
            $remainingAmount = max(0, $totalAfterAdjustment - $amountPaid);
        }

        return [
            'invoiceAdjustment' => $invoiceAdjustment,
            'invoice' => $invoice,
            'invoiceTotal' => $invoiceTotal,
            'invoiceSubtotal' => $invoiceSubtotal,
            'invoiceCurrentTotal' => $invoiceCurrentTotal,
            'adjustmentAmount' => $adjustmentAmount,
            'discountAmount' => $discountAmount,
            'shipmentAmount' => $shipmentAmount,
            'invoiceExistingDiscount' => $invoiceExistingDiscount,
            'invoiceExistingShipping' => $invoiceExistingShipping,
            'totalAfterAdjustment' => $totalAfterAdjustment,
            'amountPaid' => $amountPaid,
            'paymentStatus' => $paymentStatus,
            'paymentStatusText' => $paymentStatusText,
            'paymentStatusColor' => $paymentStatusColor,
            'remainingAmount' => $remainingAmount,
            'canAct' => $invoiceAdjustment->canUserAct(),
            'canViewPricing' => $canViewPricing,
        ];
    }

    protected function buildAdjustmentShowJsonData(array $viewData): array
    {
        /** @var InvoiceAdjustment $invoiceAdjustment */
        $invoiceAdjustment = $viewData['invoiceAdjustment'];

        return [
            'invoice_total' => $viewData['invoiceTotal'],
            'invoice_subtotal' => $viewData['invoiceSubtotal'],
            'invoice_current_total' => $viewData['invoiceCurrentTotal'],
            'adjustment_amount' => $viewData['adjustmentAmount'],
            'discount_amount' => $viewData['discountAmount'],
            'shipment_amount' => $viewData['shipmentAmount'],
            'invoice_existing_discount' => $viewData['invoiceExistingDiscount'],
            'invoice_existing_shipping' => $viewData['invoiceExistingShipping'],
            'includes_discount' => $invoiceAdjustment->includesDiscount(),
            'includes_shipment' => $invoiceAdjustment->includesShipment(),
            'total_after_adjustment' => $viewData['totalAfterAdjustment'],
            'amount_paid' => $viewData['amountPaid'],
            'payment_status' => $viewData['paymentStatus'],
            'payment_status_text' => $viewData['paymentStatusText'],
            'remaining_amount' => $viewData['remainingAmount'],
            'adjustment_type' => (int) $invoiceAdjustment->adjustment_type,
            'current_role' => $invoiceAdjustment->currentRole(),
            'can_act' => $viewData['canAct'],
            'can_view_pricing' => $viewData['canViewPricing'],
        ];
    }

    public function edit($invoice_adjustment)
    {
        return redirect()->route('voyager.invoice-adjustments.index');
    }

    public function update(Request $request, $invoice_adjustment)
    {
        DB::beginTransaction();
        try {
            $id = $invoice_adjustment instanceof InvoiceAdjustment
                ? $invoice_adjustment->id
                : $invoice_adjustment;

            $invoiceAdjustment = InvoiceAdjustment::with('invoice')->find($id);
            if (!$invoiceAdjustment) {
                return response()->json(['status' => 'error', 'message' => 'Invoice Adjustment Not Found']);
            }
            if ((int) $invoiceAdjustment->status !== InvoiceAdjustment::STATUS_PENDING) {
                return response()->json(['status' => 'error', 'message' => 'This request has already been processed.']);
            }

            $invoice = $invoiceAdjustment->invoice ?: Invoice::find($invoiceAdjustment->invoice_id);
            if (!$invoice) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Associated Invoice Not Found']);
            }

            // Skip Manager/Accounts when unpaid and not in Odoo.
            $this->advancePastSkippedManagerStep($invoiceAdjustment, $invoice);
            if ($this->finalizeIfAccountsStepSkipped($invoiceAdjustment, $invoice)) {
                DB::commit();
                return response()->json([
                    'status' => 'success',
                    'message' => 'Invoice adjustment fully approved (Manager/Accounts not required).',
                ]);
            }

            $stepRole = $invoiceAdjustment->currentRole();
            $stepRoleLabel = $invoiceAdjustment->currentRoleLabel();

            // Strict role match: supervisor / it_department / accounts-manager only for their step
            if (!$invoiceAdjustment->canUserAct() || !$stepRole || !checkUserRoles($stepRole)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Only {$stepRoleLabel} can approve or reject this request right now.",
                ], 403);
            }

            $actionStatus = (int) $request->input('status');
            if (!in_array($actionStatus, [InvoiceAdjustment::STATUS_REJECTED, InvoiceAdjustment::STATUS_APPROVED], true)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid action.']);
            }

            // Amounts may be edited by current approver, except Accounts Manager (view-only amounts).
            $canEditAmounts = $stepRole && $stepRole !== 'accounts-manager';
            if ($canEditAmounts && ($request->has('discount_amount') || $request->has('shipment_amount') || $request->has('amount'))) {
                $updated = $this->applyAmountEditsFromRequest($request, $invoiceAdjustment);
                if ($updated !== true) {
                    return $updated;
                }
            }

            $authUser = Auth::user();

            $requester = User::find($invoiceAdjustment->created_by);
            $email = $requester ? $requester->email : null;
            $message = null;
            $responseMessage = 'Invoice Adjustment Updated Successfully';

            if ($actionStatus === InvoiceAdjustment::STATUS_REJECTED) {
                $invoiceAdjustment->status = InvoiceAdjustment::STATUS_REJECTED;
                $invoiceAdjustment->approved_by = $authUser->id;
                $invoiceAdjustment->appendApprovalLog([
                    'step' => (int) $invoiceAdjustment->current_step,
                    'role' => $stepRole,
                    'action' => 'rejected',
                    'user_id' => $authUser->id,
                    'user_name' => $authUser->name,
                    'at' => now()->toDateTimeString(),
                ]);
                $invoiceAdjustment->save();
                $this->syncPendingApproval($invoiceAdjustment, InvoiceAdjustment::STATUS_REJECTED);

                $message = "❌ Invoice Adjustment Rejected\nInvoice: *{$invoice->inv_ref}*\nType: *{$invoiceAdjustment->typeLabel()}*\nRejected By: *{$authUser->name}* ({$stepRoleLabel})";
                $responseMessage = 'Invoice adjustment rejected.';
            } else {
                $invoiceAdjustment->appendApprovalLog([
                    'step' => (int) $invoiceAdjustment->current_step,
                    'role' => $stepRole,
                    'action' => 'approved',
                    'user_id' => $authUser->id,
                    'user_name' => $authUser->name,
                    'at' => now()->toDateTimeString(),
                ]);

                // Manager/Accounts only if invoice is paid or has odoo_id;
                // otherwise IT Manager approval applies immediately.
                if ($invoiceAdjustment->shouldFinalizeAfterCurrentApproval($invoice)) {
                    $invoiceAdjustment->status = InvoiceAdjustment::STATUS_APPROVED;
                    $invoiceAdjustment->approved_by = $authUser->id;
                    $invoiceAdjustment->save();

                    $this->applyAdjustmentToInvoice($invoice, $invoiceAdjustment);
                    $this->syncPendingApproval($invoiceAdjustment, InvoiceAdjustment::STATUS_APPROVED);

                    $message = "✅ Invoice Adjustment Fully Approved\nInvoice: *{$invoice->inv_ref}*\nType: *{$invoiceAdjustment->typeLabel()}*\nFinal Approver: *{$authUser->name}* ({$stepRoleLabel})";
                    $responseMessage = 'Invoice adjustment fully approved.';
                } else {
                    $invoiceAdjustment->current_step = (int) $invoiceAdjustment->current_step + 1;
                    $invoiceAdjustment->status = InvoiceAdjustment::STATUS_PENDING;
                    $invoiceAdjustment->save();
                    $this->syncPendingApproval($invoiceAdjustment, InvoiceAdjustment::STATUS_PENDING);

                    $nextLabel = $invoiceAdjustment->currentRoleLabel();
                    $message = "✅ Invoice Adjustment Step Approved\nInvoice: *{$invoice->inv_ref}*\nType: *{$invoiceAdjustment->typeLabel()}*\nApproved By: *{$authUser->name}* ({$stepRoleLabel})\nNext: *{$nextLabel}*";
                    $responseMessage = "Step approved. Waiting for {$nextLabel}.";
                }
            }

            DB::commit();
            if (!empty($message) && $email) {
                zohoCliqSendTextMessage($email, $message);
            }

            return response()->json(['status' => 'success', 'message' => $responseMessage]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function destroy($invoice_adjustment)
    {
        return redirect()->route('voyager.invoice-adjustments.index');
    }

    /**
     * Remove one or more adjustments from an invoice (Query Account).
     * Pending → cancel request (no invoice money change).
     * Approved → reverse discount/shipping impact on invoice, then mark removed.
     */
    public function removeFromInvoice(Request $request, $invoiceId)
    {
        try {
            if (!checkUserRoles('admin', 'sales')) {
                return redirect()->back()->with([
                    'alert-type' => 'error',
                    'message' => 'You do not have permission to remove invoice adjustments.',
                ]);
            }

            $request->validate([
                'adjustment_ids' => 'required|array|min:1',
                'adjustment_ids.*' => 'required|integer|min:1',
                'comments' => 'nullable|string|max:1000',
            ]);

            $invoice = Invoice::with('customer_payment_status_detail', 'children')->find($invoiceId);
            if (!$invoice) {
                return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Invoice not found.']);
            }

            if (!(checkUserRoles('admin') || (checkUserRoles('sales') && hasRecordAccess($invoice->sale_rep, optional($invoice)->customer)))) {
                return redirect()->back()->with([
                    'alert-type' => 'error',
                    'message' => 'You do not have access to this invoice.',
                ]);
            }

            $ids = array_values(array_unique(array_map('intval', $request->input('adjustment_ids', []))));
            $adjustments = InvoiceAdjustment::where('invoice_id', $invoice->id)
                ->whereIn('id', $ids)
                ->whereIn('status', [
                    InvoiceAdjustment::STATUS_PENDING,
                    InvoiceAdjustment::STATUS_APPROVED,
                ])
                ->orderBy('id')
                ->get();

            if ($adjustments->isEmpty()) {
                return redirect()->back()->with([
                    'alert-type' => 'error',
                    'message' => 'No removable adjustments found for this invoice.',
                ]);
            }

            $removeComment = trim((string) $request->input('comments', ''));
            $authUser = Auth::user();
            $removedLabels = [];
            $reversedApproved = 0;
            $cancelledPending = 0;

            DB::beginTransaction();

            foreach ($adjustments as $adjustment) {
                $status = (int) $adjustment->status;

                if ($status === InvoiceAdjustment::STATUS_APPROVED) {
                    $this->revertAdjustmentOnInvoice($invoice, $adjustment);
                    $reversedApproved++;
                } elseif ($status === InvoiceAdjustment::STATUS_PENDING) {
                    $this->cancelPendingApprovalForAdjustment($adjustment);
                    $cancelledPending++;
                }

                $adjustment->appendApprovalLog([
                    'step' => (int) $adjustment->current_step,
                    'role' => 'requester',
                    'action' => 'removed',
                    'previous_status' => $status,
                    'user_id' => $authUser->id,
                    'user_name' => $authUser->name,
                    'comments' => $removeComment !== '' ? $removeComment : null,
                    'at' => now()->toDateTimeString(),
                ]);
                $adjustment->status = InvoiceAdjustment::STATUS_REMOVED;
                $adjustment->approved_by = $authUser->id;
                $adjustment->save();

                $removedLabels[] = '#' . $adjustment->id . ' ' . $adjustment->typeLabel();
            }

            // Refresh parent rollup / payment after any approved reversals
            if ($reversedApproved > 0) {
                $invoice->refresh();
                $this->refreshInvoicePaymentStatus($invoice);
                $this->refreshParentInvoiceRollup($invoice);
            }

            DB::commit();

            $email = defined('IT_MANAGER_EMAIL') ? IT_MANAGER_EMAIL : null;
            if ($email) {
                $message = "🗑️ Invoice Adjustment Removed\nInvoice: *{$invoice->inv_ref}*\nRemoved: *"
                    . implode(', ', $removedLabels)
                    . "*\nBy: *{$authUser->name}*";
                if ($removeComment !== '') {
                    $message .= "\nNote: {$removeComment}";
                }
                zohoCliqSendTextMessage($email, $message);
            }

            $parts = [];
            if ($cancelledPending > 0) {
                $parts[] = "{$cancelledPending} pending cancelled";
            }
            if ($reversedApproved > 0) {
                $parts[] = "{$reversedApproved} approved reversed on invoice";
            }

            return redirect()->back()->with([
                'alert-type' => 'success',
                'message' => 'Adjustment(s) removed successfully'
                    . (!empty($parts) ? ' (' . implode(', ', $parts) . ').' : '.'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with([
                'alert-type' => 'error',
                'message' => 'Error removing adjustments: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Undo an approved adjustment's additive discount/shipping effect on the invoice.
     */
    protected function revertAdjustmentOnInvoice(Invoice $invoice, InvoiceAdjustment $invoiceAdjustment): void
    {
        $existingDiscount = (float) ($invoice->discount_amount ?? 0);
        $existingShipping = (float) ($invoice->shipping ?? 0);
        $applyDiscount = $invoiceAdjustment->includesDiscount();
        $applyShipping = $invoiceAdjustment->includesShipment();
        $requestedDiscount = abs((float) ($invoiceAdjustment->discountAmount() ?? 0));
        $requestedShipping = abs((float) ($invoiceAdjustment->shipmentAmount() ?? 0));

        // Inverse of applyAdjustmentToInvoice (which added these amounts).
        $newDiscount = $applyDiscount
            ? max(0, $existingDiscount - $requestedDiscount)
            : $existingDiscount;
        $newShipping = $applyShipping
            ? max(0, $existingShipping - $requestedShipping)
            : $existingShipping;

        $newTotal = (float) $invoice->total;
        if ($applyDiscount) {
            $newTotal += $requestedDiscount; // discount had reduced total
        }
        if ($applyShipping) {
            $newTotal -= $requestedShipping; // shipping had increased total
        }

        $invoice->discount_amount = $newDiscount;
        $invoice->shipping = $newShipping;
        $invoice->total = max(0, $newTotal);
        $invoice->save();
    }

    protected function refreshInvoicePaymentStatus(Invoice $invoice): void
    {
        $invoice->loadMissing('customer_payment_status_detail');
        $paymentReceived = (float) $invoice->customer_payment_status_detail->sum('amount');
        if ($paymentReceived >= (float) $invoice->total && (float) $invoice->total > 0) {
            $paymentStatus = 2;
        } elseif ($paymentReceived > 0) {
            $paymentStatus = 1;
        } else {
            $paymentStatus = 0;
        }
        $invoice->payment_status = $paymentStatus;
        $invoice->save();

        if ((int) $paymentStatus === 2) {
            try {
                app(\App\Services\PaymentChaseService::class)->closeIfPaid($invoice->id);
            } catch (\Throwable $e) {
                \Log::error('Payment chase closeIfPaid failed after adjustment remove: ' . $e->getMessage());
            }
        }
    }

    protected function refreshParentInvoiceRollup(Invoice $invoice): void
    {
        if (!$invoice->p_id) {
            return;
        }

        $parentInv = Invoice::find($invoice->p_id);
        if (!$parentInv) {
            return;
        }

        $children = $parentInv->children;
        if ($children->isEmpty()) {
            return;
        }

        $parentInv->sub_total = $children->sum('sub_total');
        $parentInv->tax = $children->sum('tax');
        $parentInv->shipping = $children->sum('shipping');
        $parentInv->discount_amount = $children->sum('discount_amount');
        $parentInv->total = $children->sum('total');
        $parentInv->save();
    }

    protected function cancelPendingApprovalForAdjustment(InvoiceAdjustment $adjustment): void
    {
        $approval = PendingApproval::where('status_name', 'Invoice Adjustment')
            ->where('status', 0)
            ->where(function ($q) use ($adjustment) {
                $q->where('comments', 'like', '%#' . $adjustment->id . '%')
                    ->orWhere(function ($q2) use ($adjustment) {
                        $q2->where('module', 'invoice')
                            ->where('module_id', $adjustment->invoice_id)
                            ->where(function ($q3) use ($adjustment) {
                                $q3->where('request_url', 'like', '%/invoice-adjustments/' . $adjustment->id)
                                    ->orWhere('request_url', 'like', '%/invoice-adjustments/' . $adjustment->id . '%');
                            });
                    });
            })
            ->orderByDesc('id')
            ->first();

        if (!$approval) {
            return;
        }

        $approvedIds = json_decode($approval->approved_by) ?? [];
        $approvedIds[] = Auth::id();
        $approval->approved_by = json_encode(array_values(array_unique(array_filter($approvedIds))));
        $approval->action_by = Auth::id();
        $approval->status = InvoiceAdjustment::STATUS_REJECTED; // close as cancelled/rejected in pending list
        $approval->approver_comments = 'Adjustment request removed by user before final approval.';
        $approval->save();
    }

    public function getTableData(Request $request)
    {
        try {
            if (!$this->canBrowseApprovals()) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            $status = $request->input('status', '0');

            $approvals = InvoiceAdjustment::with(['createdBy', 'invoice.sale_person_name', 'invoice.customer'])
                ->visibleToCurrentUser()
                ->where('status', $status)
                ->orderBy('created_at', 'desc')
                ->get();

            $html = view('vendor.voyager.adjustment-approvals.table', [
                'approvals' => $approvals,
            ])->render();

            return response()->json([
                'status' => 'success',
                'html' => $html,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    protected function canBrowseApprovals(): bool
    {
        // Sales/creators need browse access; approver roles also need it
        return checkUserRoles('admin', 'sales', 'supervisor', 'ecom-sales-supervisor', 'it_department', 'accounts-manager');
    }

    /**
     * If pending on Manager but Manager is not required (unpaid + no odoo_id),
     * jump current_step forward to IT Manager.
     */
    protected function advancePastSkippedManagerStep(InvoiceAdjustment $invoiceAdjustment, Invoice $invoice): bool
    {
        if ((int) $invoiceAdjustment->status !== InvoiceAdjustment::STATUS_PENDING) {
            return false;
        }

        if (InvoiceAdjustment::invoiceRequiresManagerAndAccounts($invoice)) {
            return false;
        }

        $rawRole = $invoiceAdjustment->rawCurrentRole();
        if (!in_array($rawRole, InvoiceAdjustment::MANAGER_ROLES, true)) {
            return false;
        }

        $rawSeq = json_decode($invoiceAdjustment->approval_sequence ?? '[]', true);
        if (!is_array($rawSeq) || empty($rawSeq)) {
            $rawSeq = InvoiceAdjustment::DEFAULT_SEQUENCE;
        }

        $itIndex = array_search('it_manager', $rawSeq, true);
        if ($itIndex === false) {
            return false;
        }

        $invoiceAdjustment->current_step = (int) $itIndex;
        $invoiceAdjustment->save();
        $this->syncPendingApproval($invoiceAdjustment, InvoiceAdjustment::STATUS_PENDING);

        return true;
    }

    /**
     * If pending on Accounts but Accounts is not required (unpaid + no odoo_id),
     * finalize and apply immediately.
     */
    protected function finalizeIfAccountsStepSkipped(InvoiceAdjustment $invoiceAdjustment, Invoice $invoice): bool
    {
        if ((int) $invoiceAdjustment->status !== InvoiceAdjustment::STATUS_PENDING) {
            return false;
        }

        if (InvoiceAdjustment::invoiceRequiresManagerAndAccounts($invoice)) {
            return false;
        }

        if ($invoiceAdjustment->rawCurrentRole() !== 'accounts-manager') {
            return false;
        }

        $invoiceAdjustment->status = InvoiceAdjustment::STATUS_APPROVED;
        if (!$invoiceAdjustment->approved_by) {
            $lastIt = collect($invoiceAdjustment->approvalLog())->last(function ($entry) {
                return ($entry['role'] ?? '') === 'it_manager' && ($entry['action'] ?? '') === 'approved';
            });
            $invoiceAdjustment->approved_by = $lastIt['user_id'] ?? Auth::id();
        }
        $invoiceAdjustment->save();

        $this->applyAdjustmentToInvoice($invoice, $invoiceAdjustment);
        $this->syncPendingApproval($invoiceAdjustment, InvoiceAdjustment::STATUS_APPROVED);

        return true;
    }

    protected function applyAdjustmentToInvoice(Invoice $invoice, InvoiceAdjustment $invoiceAdjustment): void
    {
        $existingDiscount = (float) ($invoice->discount_amount ?? 0);
        $existingShipping = (float) ($invoice->shipping ?? 0);
        $applyDiscount = $invoiceAdjustment->includesDiscount();
        $applyShipping = $invoiceAdjustment->includesShipment();
        $requestedDiscount = abs((float) ($invoiceAdjustment->discountAmount() ?? 0));
        $requestedShipping = abs((float) ($invoiceAdjustment->shipmentAmount() ?? 0));

        // Additive: requested amounts stack on top of what's already on the invoice.
        // Types not in this request keep their existing invoice values.
        $newDiscount = $applyDiscount
            ? $existingDiscount + $requestedDiscount
            : $existingDiscount;
        $newShipping = $applyShipping
            ? $existingShipping + $requestedShipping
            : $existingShipping;

        $invoice->total = InvoiceAdjustment::projectInvoiceTotal(
            (float) $invoice->total,
            $existingDiscount,
            $existingShipping,
            $requestedDiscount,
            $requestedShipping,
            $applyDiscount,
            $applyShipping
        );
        $invoice->discount_amount = $newDiscount;
        $invoice->shipping = $newShipping;
        $invoice->save();

        if ($invoice->p_id) {
            $parentInv = Invoice::find($invoice->p_id);
            if ($parentInv) {
                $children = $parentInv->children;
                if ($children->isNotEmpty()) {
                    $parentInv->sub_total = $children->sum('sub_total');
                    $parentInv->tax = $children->sum('tax');
                    $parentInv->shipping = $children->sum('shipping');
                    $parentInv->discount_amount = $children->sum('discount_amount');
                    $parentInv->total = $children->sum('total');
                    $parentInv->save();
                }
            }
        }

        $paymentReceived = $invoice->customer_payment_status_detail->sum('amount');
        if ($paymentReceived >= $invoice->total) {
            $paymentStatus = 2;
        } elseif ($paymentReceived > 0) {
            $paymentStatus = 1;
        } else {
            $paymentStatus = 0;
        }
        $invoice->payment_status = $paymentStatus;
        $invoice->save();

        if ((int) $paymentStatus === 2) {
            try {
                app(\App\Services\PaymentChaseService::class)->closeIfPaid($invoice->id);
            } catch (\Throwable $e) {
                \Log::error('Payment chase closeIfPaid failed: ' . $e->getMessage());
            }
        }
    }

    protected function totalAfterAdjustment(float $invoiceTotal, InvoiceAdjustment $adjustment): float
    {
        return $adjustment->projectedTotalForInvoice($adjustment->invoice);
    }

    /**
     * @return true|\Illuminate\Http\JsonResponse
     */
    protected function applyAmountEditsFromRequest(Request $request, InvoiceAdjustment $invoiceAdjustment)
    {
        $invoiceTotal = (float) ($invoiceAdjustment->total ?? 0);
        $items = $invoiceAdjustment->lineItems();
        if (empty($items)) {
            return response()->json(['status' => 'error', 'message' => 'No adjustment lines found on this request.']);
        }

        $hasSplitInputs = $request->has('discount_amount') || $request->has('shipment_amount');
        if ($hasSplitInputs) {
            $discount = $request->has('discount_amount')
                ? (float) $request->input('discount_amount')
                : $invoiceAdjustment->discountAmount();
            $shipment = $request->has('shipment_amount')
                ? (float) $request->input('shipment_amount')
                : $invoiceAdjustment->shipmentAmount();
        } else {
            $amount = $request->input('amount');
            if ($amount === null || !is_numeric($amount) || $amount < 0) {
                return response()->json(['status' => 'error', 'message' => 'Invalid adjustment amount provided']);
            }
            $type = (int) $invoiceAdjustment->adjustment_type;
            $discount = $type === InvoiceAdjustment::TYPE_DISCOUNT ? (float) $amount : $invoiceAdjustment->discountAmount();
            $shipment = $type === InvoiceAdjustment::TYPE_EXPEDITE_SHIPMENT ? (float) $amount : $invoiceAdjustment->shipmentAmount();
            if ($type === InvoiceAdjustment::TYPE_BOTH) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Please provide discount and shipment amounts separately for this request.',
                ]);
            }
        }

        // Single-type requests leave the other amount null — coerce before float-typed helpers.
        $discount = (float) ($discount ?? 0);
        $shipment = (float) ($shipment ?? 0);

        if ($discount < 0 || $shipment < 0) {
            return response()->json(['status' => 'error', 'message' => 'Adjustment amounts cannot be negative.']);
        }
        if ($discount > $invoiceTotal) {
            return response()->json([
                'status' => 'error',
                'message' => 'Discount amount cannot be greater than invoice total (' . number_format($invoiceTotal, 2) . ').',
            ]);
        }

        $updatedItems = [];
        foreach ($items as $item) {
            $type = (int) $item['adjustment_type'];
            if ($type === InvoiceAdjustment::TYPE_DISCOUNT) {
                if ($discount <= 0) {
                    continue;
                }
                $item['amount'] = $discount;
            }
            if ($type === InvoiceAdjustment::TYPE_EXPEDITE_SHIPMENT) {
                if ($shipment <= 0) {
                    continue;
                }
                $item['amount'] = $shipment;
            }
            $updatedItems[] = $item;
        }

        if (empty($updatedItems)) {
            return response()->json(['status' => 'error', 'message' => 'At least one adjustment amount must be greater than 0.']);
        }

        $types = array_map(function ($item) {
            return (int) $item['adjustment_type'];
        }, $updatedItems);

        $invoiceAdjustment->line_items = json_encode($updatedItems);
        $invoiceAdjustment->adjustment_type = InvoiceAdjustment::resolveTypeFromItems($types);
        $invoiceAdjustment->amount = round(
            ($invoiceAdjustment->includesDiscount() ? $discount : 0)
            + ($invoiceAdjustment->includesShipment() ? $shipment : 0),
            2
        );

        $invoice = $invoiceAdjustment->invoice;
        $invoiceAdjustment->remaining = InvoiceAdjustment::projectInvoiceTotal(
            $invoiceTotal,
            (float) (optional($invoice)->discount_amount ?? 0),
            (float) (optional($invoice)->shipping ?? 0),
            $discount,
            $shipment,
            $invoiceAdjustment->includesDiscount(),
            $invoiceAdjustment->includesShipment()
        );

        return true;
    }

    /**
     * Keep matching pending_approvals row in sync (Pending Approvals tab).
     * status 0 = advance step; 1 = rejected; 2 = fully approved.
     */
    protected function syncPendingApproval(InvoiceAdjustment $adjustment, int $status): void
    {
        $approval = PendingApproval::where('status_name', 'Invoice Adjustment')
            ->where('status', 0)
            ->where('comments', 'like', '%#' . $adjustment->id . '%')
            ->first();

        if (!$approval) {
            $approval = PendingApproval::where('status_name', 'Invoice Adjustment')
                ->where('module', 'invoice')
                ->where('module_id', $adjustment->invoice_id)
                ->where('status', 0)
                ->where(function ($q) use ($adjustment) {
                    $q->where('request_url', 'like', '%/invoice-adjustments/' . $adjustment->id)
                        ->orWhere('request_url', 'like', '%/invoice-adjustments/' . $adjustment->id . '%');
                })
                ->orderByDesc('id')
                ->first();
        }

        if (!$approval) {
            return;
        }

        $approvedIds = json_decode($approval->approved_by) ?? [];
        $approvedIds[] = Auth::id();
        $approval->approved_by = json_encode(array_values(array_unique(array_filter($approvedIds))));
        $approval->action_by = Auth::id();
        $approval->current_step = (int) $adjustment->current_step;

        if ($status === InvoiceAdjustment::STATUS_PENDING) {
            $approval->status = 0;
        } else {
            $approval->status = $status; // 1 rejected, 2 approved
        }

        $approval->save();
    }
}
