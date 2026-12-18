<?php

namespace App\Http\Controllers\UsCustomers;

use App\DesignerPdfLog;
use App\Http\Controllers\Controller;
use App\InvoiceDiscount;
use App\Models\Invoice;
use App\Models\QuoteChangeRequest;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsEstimateInvoice;
use App\Pdf;
use App\PendingApproval;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuoteChangeRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $status = 'pending';
        }

        $requests = QuoteChangeRequest::with(['queryRecord.customer', 'submittedByUser', 'approvedByUser'])
            ->where('status', $status)
            ->orderByDesc('id')
            ->paginate(25)
            ->appends(['status' => $status]);

        $counts = [
            'pending' => QuoteChangeRequest::where('status', 'pending')->count(),
            'approved' => QuoteChangeRequest::where('status', 'approved')->count(),
            'rejected' => QuoteChangeRequest::where('status', 'rejected')->count(),
        ];

        return view('voyager::us-customers.quote-change-requests.index', compact('requests', 'status', 'counts'));
    }

    public function create($queryId)
    {
        $order = UsCustomerOrderLastest::with('customer')->find($queryId);
        if (!$order) {
            return redirect(url('admin/us-customer-order-latests'))->with([
                'message' => 'Quote not found',
                'alert-type' => 'error',
            ]);
        }
        if (!hasRecordEditAccess($order->sale_representative_id, optional($order->customer))) {
            return redirect(url('admin/us-customer-order-latests'))->with([
                'message' => 'Access Error',
                'alert-type' => 'error',
            ]);
        }
        $lockReason = QuoteChangeRequest::blockReasonForQuery($order->id);
        if ($lockReason) {
            return redirect()->back()->with([
                'message' => $lockReason,
                'alert-type' => 'error',
            ]);
        }
        if (QuoteChangeRequest::hasPendingForQuery($order->id)) {
            [$pendingType, $pendingId] = $this->resolveSource($order);
            return redirect($this->sourceRedirectUrl($pendingType, $pendingId, $order->id))->with([
                'message' => 'A pending Quote Change Request already exists for this quote.',
                'alert-type' => 'info',
            ]);
        }

        [$sourceType, $sourceId] = $this->resolveSource($order);

        $response = app(UsCustomerOrderControllerl::class)->edit($queryId);
        if ($response instanceof RedirectResponse) {
            return $response;
        }

        return $response->with([
            'quoteChangeRequestMode' => true,
            'quoteChangeRequestSourceType' => $sourceType,
            'quoteChangeRequestSourceId' => $sourceId,
        ]);
    }

    public function store(Request $request)
    {
        $queryId = (int) $request->input('query_id');
        $order = UsCustomerOrderLastest::with([
            'order_Detail.material',
            'order_Detail.sku_all',
            'order_Detail.all_finishing_name',
            'order_Detail.shipmentService',
            'customer',
        ])->find($queryId);
        if (!$order) {
            return redirect()->back()->with(['message' => 'Quote not found', 'alert-type' => 'error']);
        }
        if (!hasRecordEditAccess($order->sale_representative_id, optional($order->customer))) {
            ddWithUserId(41,"ok");
            return redirect()->back()->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }
        $lockReason = QuoteChangeRequest::blockReasonForQuery($order->id);
        if ($lockReason) {
            return redirect()->back()->with([
                'message' => $lockReason,
                'alert-type' => 'error',
            ]);
        }
        if (QuoteChangeRequest::hasPendingForQuery($order->id)) {
            [$pendingType, $pendingId] = $this->resolveSource($order);
            return redirect($this->sourceRedirectUrl($pendingType, $pendingId, $order->id))->with([
                'message' => 'A pending Quote Change Request already exists for this quote.',
                'alert-type' => 'info',
            ]);
        }

        [$sourceType, $sourceId] = $this->resolveSource($order);
        if ($request->filled('source_type')) {
            $sourceType = $request->input('source_type');
        }
        if ($request->filled('source_id')) {
            $sourceId = $request->input('source_id');
        }

        $payload = json_decode(json_encode($request->except(['_token', '_method'])), true) ?: [];
        $payload['save_type'] = 'save';
        unset($payload['save_and_proceed']);
        $payload = $this->lockQuoteChangeRestrictedFields($payload, $order);

        $changeRequest = QuoteChangeRequest::create([
            'query_id' => $order->id,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'submitted_by' => Auth::id(),
            'status' => 'pending',
            'request_payload' => $payload,
            'snapshot_before' => $this->buildSnapshot($order),
        ]);

        $this->createPendingApproval($changeRequest, $order);

        return redirect($this->sourceRedirectUrl($sourceType, $sourceId, $order->id))->with([
            'message' => 'Quote Change Request submitted. No changes will be applied until a manager approves.',
            'alert-type' => 'success',
        ]);
    }

    public function show($id)
    {
        $changeRequest = QuoteChangeRequest::with([
            'queryRecord.customer',
            'queryRecord.order_Detail.material',
            'queryRecord.order_Detail.sku_all',
            'queryRecord.order_Detail.all_finishing_name',
            'queryRecord.order_Detail.shipmentService',
            'submittedByUser',
            'approvedByUser',
        ])->findOrFail($id);

        $canDecide = $this->canDecide($changeRequest);
        $changeDiff = $this->buildChangeDiff($changeRequest);
        $fromPendingApprovals = request('from') === 'pending-approvals'
            || (strpos((string) url()->previous(), 'pending-approvals') !== false);

        return view('voyager::us-customers.quote-change-requests.show', compact('changeRequest', 'canDecide', 'changeDiff', 'fromPendingApprovals'));
    }

    public function approve(Request $request, $id)
    {
        $changeRequest = QuoteChangeRequest::pending()->findOrFail($id);
        if (!$this->canDecide($changeRequest)) {
            return $this->approvalResponse($request, false, 'You are not allowed to approve this request.');
        }

        $payload = $changeRequest->request_payload ?? [];
        if (!is_array($payload) || empty($payload)) {
            return $this->approvalResponse($request, false, 'Change request has no payload to apply.');
        }

        $payload['save_type'] = 'save';
        $payload['quote_change_request_apply'] = 1;
        unset($payload['save_and_proceed']);
        $payload = $this->preserveExistingCads($payload, $changeRequest);

        $order = UsCustomerOrderLastest::find($changeRequest->query_id);
        $previousStatus = $order ? (int) $order->status_order : null;
        if ($order) {
            $order->status_order = 0;
            $order->estimate_status = null;
            $order->processing = 0;
            $order->save();
        }

        $applyRequest = Request::create(
            url('admin/us-customer-order-latests/' . $changeRequest->query_id),
            'PUT',
            $payload
        );
        $applyRequest->headers->set('Accept', 'application/json');
        $applyRequest->setUserResolver(function () {
            return Auth::user();
        });
        $applyRequest->setLaravelSession($request->session());

        $orderController = app(UsCustomerOrderControllerl::class);
        $result = $orderController->storeAndUpdate($applyRequest, $changeRequest->query_id);

        $applyFailed = false;
        $failMessage = 'Failed to apply quote changes.';
        if ($result instanceof JsonResponse) {
            $data = $result->getData(true);
            if (empty($data['success'])) {
                $applyFailed = true;
                $failMessage = $data['message'] ?? $failMessage;
            }
        } elseif ($result instanceof RedirectResponse) {
            $alert = session('alert-type');
            $message = session('message');
            if ($alert === 'error') {
                $applyFailed = true;
                $failMessage = $message ?: $failMessage;
            }
        }

        if ($applyFailed) {
            if ($order && $previousStatus !== null) {
                $order->status_order = $previousStatus;
                $order->save();
            }
            return $this->approvalResponse($request, false, $failMessage);
        }

        $order = UsCustomerOrderLastest::with('order_Detail')->find($changeRequest->query_id);
        $sentInvoiceCancelToAccounts = false;
        if ($order) {
            $sentInvoiceCancelToAccounts = $this->cancelRelatedEstimatesAndInvoices($order, $changeRequest);
            ensureQuoteChangeRequestTag();
            addTagToQuote($order, getQuoteChangeRequestTagName());
            $order->status_order = 0;
            $order->estimate_status = null;
            $order->processing = 0;
            $order->save();
        }

        $changeRequest->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        $this->syncPendingApproval($changeRequest, 2);

        $dielineResult = ['alert-type' => 'success', 'message' => ''];
        if ($order && $order->order_Detail && $order->order_Detail->isNotEmpty()) {
            $firstType = (int) optional($order->order_Detail->first())->type;
            $dielineRequest = Request::create('/', 'POST', [
                'id' => $order->id,
                'dieline_proceed' => 1,
                'qcr_auto_folding' => $firstType === 1 ? 1 : 0,
            ]);
            $dielineRequest->setUserResolver(function () {
                return Auth::user();
            });
            try {
                $dielineResult = app(UsCustomerOrderControllerl::class)->dielineProceedFunctionality($dielineRequest, $order->id);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('QCR approve: proceed to dieline failed for query ' . $order->id . ': ' . $e->getMessage());
                $dielineResult = [
                    'alert-type' => 'error',
                    'message' => $e->getMessage(),
                ];
            }
        }

        $order = UsCustomerOrderLastest::find($changeRequest->query_id);
        $message = $this->approvedQuoteMessage($order, $dielineResult);
        if ($sentInvoiceCancelToAccounts) {
            $message .= ' Paid/Odoo invoice cancel sent to Accounts.';
        } else {
            $message .= ' Invoice, order and artwork cancelled.';
        }

        return $this->approvalResponse($request, true, $message);
    }

    public function reject(Request $request, $id)
    {
        $changeRequest = QuoteChangeRequest::pending()->findOrFail($id);
        if (!$this->canDecide($changeRequest)) {
            return $this->approvalResponse($request, false, 'You are not allowed to reject this request.');
        }

        $changeRequest->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'reject_reason' => $request->input('reject_reason'),
        ]);

        $this->syncPendingApproval($changeRequest, 1);

        return $this->approvalResponse($request, true, 'Quote Change Request rejected. Live quote and invoice were not changed.');
    }

    protected function canDecide(QuoteChangeRequest $changeRequest): bool
    {
        if ($changeRequest->status !== 'pending') {
            return false;
        }

        if (!checkUserRoles('admin', 'sale-head', 'supervisor', 'manager', 'developer', 'it_department')) {
            return false;
        }

        $isOwn = (int) $changeRequest->submitted_by === (int) Auth::id();
        if ($isOwn && !checkUserRoles('admin', 'developer', 'it_department')) {
            return false;
        }

        return true;
    }

    protected function createPendingApproval(QuoteChangeRequest $changeRequest, UsCustomerOrderLastest $order): void
    {
        $jobNames = $order->order_Detail ? $order->order_Detail->pluck('job_name')->filter()->toArray() : [];
        $moduleRef = $order->order_ref ?: $order->ref_order_id;
        if ($jobNames) {
            $moduleRef .= ' - ' . implode(', ', $jobNames);
        }

        $isInvoiceChange = $changeRequest->source_type === 'invoice';
        $statusName = $isInvoiceChange ? 'Invoice Change Request' : 'Quote Change Request';
        $label = $isInvoiceChange ? 'Invoice' : 'Quote';

        $approval = new PendingApproval();
        $approval->module = $isInvoiceChange ? 'invoice' : 'query';
        $approval->module_id = $isInvoiceChange ? $changeRequest->source_id : $order->id;
        $approval->module_ref_no = $moduleRef;
        $approval->user_id = $this->resolveSalesRepUserId($order, null, $changeRequest);
        $approval->customer_id = $order->customer_id;
        $approval->status_name = $statusName;
        $approval->status = 0;
        $approval->comments = $statusName . ' #' . $changeRequest->id . ' (' . $label . ')';
        $approval->request_url = url('admin/quote-change-requests/' . $changeRequest->id . '/approve');
        $approval->request_method = 'POST';
        $approval->request_payload = json_encode([]);
        $approval->approval_roles = 'supervisor,sale-head,manager,admin';
        $approval->approval_sequence = json_encode(['manager,sale-head,supervisor']);
        $approval->current_step = 0;
        $approval->save();
    }

    protected function syncPendingApproval(QuoteChangeRequest $changeRequest, int $status): void
    {
        $statusNames = ['Quote Change Request', 'Invoice Change Request'];

        $approval = PendingApproval::whereIn('status_name', $statusNames)
            ->where('status', 0)
            ->where('comments', 'like', '%#' . $changeRequest->id . '%')
            ->first();

        if (!$approval) {
            $approval = PendingApproval::whereIn('status_name', $statusNames)
                ->where('status', 0)
                ->where(function ($q) use ($changeRequest) {
                    $q->where(function ($inner) use ($changeRequest) {
                        $inner->where('module', 'query')->where('module_id', $changeRequest->query_id);
                    })->orWhere(function ($inner) use ($changeRequest) {
                        $inner->where('module', 'invoice')->where('module_id', $changeRequest->source_id);
                    });
                })
                ->orderByDesc('id')
                ->first();
        }

        if (!$approval) {
            return;
        }

        $approvedIds = json_decode($approval->approved_by) ?? [];
        $approvedIds[] = Auth::id();
        $approval->approved_by = json_encode($approvedIds);
        $approval->action_by = Auth::id();
        $approval->status = $status;
        $approval->save();
    }

    protected function approvalResponse(Request $request, bool $success, string $message)
    {
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'status' => $success ? 'success' : 'error',
                'message' => $message,
            ]);
        }

        return redirect($this->afterDecisionUrl($request))->with([
            'message' => $message,
            'alert-type' => $success ? 'success' : 'error',
        ]);
    }

    protected function afterDecisionUrl(Request $request): string
    {
        $from = $request->input('from', $request->query('from'));
        if ($from === 'pending-approvals' || strpos((string) url()->previous(), 'pending-approvals') !== false) {
            return url('admin/pending-approvals');
        }

        return url('admin/quote-change-requests');
    }

    protected function resolveSource(UsCustomerOrderLastest $order): array
    {
        $commercial = Invoice::withTrashed()
            ->where('po_num', $order->id)
            ->whereNull('superseded_at')
            ->orderByDesc('id')
            ->first();
        if ($commercial) {
            return ['invoice', $commercial->id];
        }

        $estimate = UsEstimateInvoice::where('po_num', $order->id)
            ->whereNull('superseded_at')
            ->orderByDesc('id')
            ->first();
        if ($estimate) {
            return ['estimate', $estimate->id];
        }

        return ['quote', $order->id];
    }

    protected function sourceRedirectUrl($sourceType, $sourceId, $queryId): string
    {
        return url('admin/quote-change-requests');
    }

    protected function lockQuoteChangeRestrictedFields(array $payload, UsCustomerOrderLastest $order): array
    {
        $allowedIds = $order->order_Detail->pluck('id')->map(function ($id) {
            return (string) $id;
        })->all();
        $submittedIds = array_values($payload['order_detail_ids'] ?? []);
        $keepIndexes = [];
        foreach ($submittedIds as $i => $id) {
            if ($id !== '' && $id !== null && in_array((string) $id, $allowedIds, true)) {
                $keepIndexes[] = $i;
            }
        }
        if ($keepIndexes === []) {
            return $payload;
        }

        $lineKeys = [
            'order_detail_ids', 'job_name', 'no_of_sku', 'sku_name', 'sku_qty1', 'sku_qty2', 'sku_qty3',
            'board_id', 'all_finishing', 'dimensionall', 'type', 'ups_service', 'time', 'special_requirement',
            'color', 'cad_no_id', 'design_id', 'imageid', 'image', 'micro', 'mil', 'barrier_material',
            'direction', 'core_dia', 'maximum_roll_dia', 'no_of_label_per_roll', 'label_type',
            'blister_count', 'mold_count', 'no_of_ups_peptide_strip', 'sample_create', 'rec_die',
        ];
        foreach ($lineKeys as $key) {
            if (!isset($payload[$key]) || !is_array($payload[$key])) {
                continue;
            }
            $filtered = [];
            foreach ($keepIndexes as $i) {
                if (array_key_exists($i, $payload[$key])) {
                    $filtered[] = $payload[$key][$i];
                }
            }
            $payload[$key] = $filtered;
        }

        $details = $order->order_Detail->keyBy('id');
        foreach ($payload['order_detail_ids'] as $i => $detailId) {
            $detail = $details->get($detailId);
            if (!$detail) {
                continue;
            }
            $payload['cad_no_id'][$i] = $detail->pdf_id;
            $payload['design_id'][$i] = $detail->design_id;
            $payload['dimensionall'][$i] = $this->decodeJsonValue($detail->dimension);
            $payload['type'][$i] = $detail->type;
            $payload['imageid'][$i] = $detail->image;
        }
        unset($payload['delete']);

        return $payload;
    }

    protected function preserveExistingCads(array $payload, QuoteChangeRequest $changeRequest): array
    {
        $order = $changeRequest->queryRecord;
        $snapById = collect($changeRequest->snapshot_before['details'] ?? [])->keyBy(function ($row) {
            return (string) ($row['id'] ?? '');
        });
        $ids = array_values($payload['order_detail_ids'] ?? []);
        $jobNames = array_values($payload['job_name'] ?? []);
        foreach ($jobNames as $i => $jobName) {
            $incoming = $this->firstNested($payload['cad_no_id'][$i] ?? null);
            if ($this->findPdf($incoming)) {
                continue;
            }
            $detailId = $ids[$i] ?? null;
            $snap = $detailId ? ($snapById->get((string) $detailId) ?: null) : null;
            $live = ($order && $detailId) ? $order->order_Detail->firstWhere('id', $detailId) : null;
            $existing = $snap['pdf_id'] ?? optional($live)->pdf_id;
            if ($this->findPdf($existing)) {
                $payload['cad_no_id'][$i] = $this->resolvePdfId($existing);
            }
        }

        return $payload;
    }

    protected function buildSnapshot(UsCustomerOrderLastest $order): array
    {
        $details = [];
        foreach ($order->order_Detail as $detail) {
            $details[] = [
                'id' => $detail->id,
                'job_name' => $detail->job_name,
                'no_of_sku' => $detail->no_of_qty ?? $detail->no_of_sku,
                'sku_name' => $this->detailSkuNames($detail),
                'sku_qty1' => $this->decodeJsonValue($detail->sku_qty1),
                'sku_qty2' => $this->decodeJsonValue($detail->sku_qty2),
                'sku_qty3' => $this->decodeJsonValue($detail->sku_qty3),
                'board_id' => $detail->board_id,
                'board_name' => optional($detail->material)->product_name ?? optional($detail->material)->name,
                'all_finishing' => $detail->all_finishing_name->pluck('name')->values()->all(),
                'dimension' => $this->decodeJsonValue($detail->dimension),
                'type' => $detail->type,
                'ups_service' => $detail->ups_service,
                'ups_service_name' => optional($detail->shipmentService)->service,
                'time' => $detail->time,
                'special_requirement' => $detail->special_requirement,
                'color' => $detail->color,
                'pdf_id' => $detail->pdf_id,
                'design_id' => $detail->design_id,
                'image' => $detail->image,
                'thickness_micro' => $detail->thickness_micro,
                'thickness_mil' => $detail->thickness_mil,
                'barrier_material' => $this->decodeJsonValue($detail->barrier_material),
                'direction' => $detail->direction,
                'core_dia' => $detail->core_dia,
                'maximum_roll_dia' => $detail->maximum_roll_dia,
                'no_of_label_per_roll' => $detail->no_of_label_per_roll,
                'label_type' => $detail->label_type,
                'blister_count' => $detail->blister_count,
                'mold_count' => $detail->mold_count,
                'no_of_ups_peptide_strip' => $detail->no_of_ups_peptide_strip,
                'sample_create' => $detail->sample_create,
                'rec_die' => $detail->rec_die,
            ];
        }

        return [
            'status_order' => $order->status_order,
            'ref' => $order->order_ref,
            'customer_id' => $order->customer_id,
            'sale_representative_id' => $order->sale_representative_id,
            'details' => $details,
        ];
    }

    protected function buildChangeDiff(QuoteChangeRequest $changeRequest): array
    {
        $payload = $changeRequest->request_payload ?? [];
        $snapshot = $changeRequest->snapshot_before ?? [];
        $snapById = collect($snapshot['details'] ?? [])->keyBy(function ($row) {
            return (string) ($row['id'] ?? '');
        });
        $order = $changeRequest->queryRecord;
        $liveById = $order ? $order->order_Detail->keyBy('id') : collect();

        $ids = array_values($payload['order_detail_ids'] ?? []);
        $jobNames = array_values($payload['job_name'] ?? []);
        $lines = [];

        foreach ($jobNames as $i => $jobName) {
            $detailId = $ids[$i] ?? null;
            $snap = $detailId ? ($snapById->get((string) $detailId) ?: null) : null;
            $live = $detailId ? $liveById->get($detailId) : null;
            $oldRow = $this->oldLineValues($snap, $live);
            $newRow = $this->newLineValues($payload, $i, $oldRow['pdf_id'] ?? optional($live)->pdf_id);
            if (!$this->findPdf($newRow['pdf_id'] ?? null) && $this->findPdf($oldRow['pdf_id'] ?? null)) {
                $newRow['pdf_id'] = $oldRow['pdf_id'];
            }
            $changes = $this->diffLineRows($oldRow, $newRow);
            $skuBefore = $this->skuRows($oldRow);
            $skuAfter = $this->skuRows($newRow);
            $skuChanged = json_encode($skuBefore) !== json_encode($skuAfter);
            $finishingDiff = $this->finishingDiff($oldRow['all_finishing'] ?? [], $newRow['all_finishing'] ?? []);
            $changes = array_values(array_filter($changes, function ($c) {
                return !in_array($c['field'] ?? '', ['sku_name', 'sku_qty1', 'sku_qty2', 'sku_qty3', 'all_finishing', 'pdf_id'], true);
            }));
            $lines[] = [
                'kind' => ($detailId && $oldRow) ? 'updated' : 'added',
                'project_no' => $i + 1,
                'detail_id' => $detailId,
                'job_name' => $newRow['job_name'] ?: ('Project ' . ($i + 1)),
                'changes' => $changes,
                'sku_before' => $skuBefore,
                'sku_after' => $skuAfter,
                'sku_changed' => $skuChanged,
                'finishing_diff' => $finishingDiff,
            ];
        }

        $payloadIdSet = array_filter(array_map('strval', $ids));
        $nextNo = count($jobNames);
        foreach ($snapById as $id => $snap) {
            if ($id === '' || in_array((string) $id, $payloadIdSet, true)) {
                continue;
            }
            $live = $liveById->get($id);
            $oldRow = $this->oldLineValues($snap, $live);
            $nextNo++;
            $lines[] = [
                'kind' => 'removed',
                'project_no' => $nextNo,
                'detail_id' => $id,
                'job_name' => $oldRow['job_name'] ?? ('Line #' . $id),
                'changes' => [],
                'sku_before' => $this->skuRows($oldRow),
                'sku_after' => [],
                'sku_changed' => false,
                'finishing_diff' => ['added' => [], 'removed' => []],
            ];
        }

        $changedCount = 0;
        foreach ($lines as $line) {
            $hasSku = !empty($line['sku_changed']);
            $hasFinish = !empty($line['finishing_diff']['added']) || !empty($line['finishing_diff']['removed']);
            if ($line['kind'] !== 'updated' || !empty($line['changes']) || $hasSku || $hasFinish) {
                $changedCount++;
            }
        }

        return [
            'lines' => $lines,
            'changed_count' => $changedCount,
            'project_count' => count($lines),
        ];
    }

    /**
     * Same project cards the desktop quote-change page renders.
     */
    public function mobileChangeLines(QuoteChangeRequest $changeRequest): array
    {
        $diff = $this->buildChangeDiff($changeRequest);
        $projectCount = (int) ($diff['project_count'] ?? count($diff['lines']));
        $lines = [];
        foreach ($diff['lines'] as $line) {
            $rows = [];
            foreach ($line['changes'] as $change) {
                $rows[] = [
                    'label' => (string) ($change['label'] ?? 'Field'),
                    'before' => (string) ($change['old'] ?? ''),
                    'after' => (string) ($change['new'] ?? ''),
                ];
            }
            $finish = $line['finishing_diff'] ?? ['added' => [], 'removed' => []];
            $kind = (string) ($line['kind'] ?? 'updated');
            $skuChanged = !empty($line['sku_changed']);
            $finishChanged = !empty($finish['added']) || !empty($finish['removed']);
            $lines[] = [
                'title' => (string) ($line['job_name'] ?? 'Project'),
                'kind' => $kind,
                'project_no' => (int) ($line['project_no'] ?? 0),
                'project_count' => $projectCount,
                'detail_id' => $line['detail_id'] ?? null,
                'has_changes' => $kind !== 'updated' || $rows || $skuChanged || $finishChanged,
                'rows' => $rows,
                'sku_changed' => $skuChanged,
                'sku_before' => $this->mobileSkuTable($line['sku_before'] ?? []),
                'sku_after' => $this->mobileSkuTable($line['sku_after'] ?? []),
                'finish_removed' => array_values(array_map('strval', $finish['removed'] ?? [])),
                'finish_added' => array_values(array_map('strval', $finish['added'] ?? [])),
            ];
        }

        return $lines;
    }

    protected function mobileSkuTable(array $rows): array
    {
        $out = [];
        foreach (array_values($rows) as $sku) {
            $out[] = [
                'sku' => (string) ($sku['sku'] ?? ''),
                'name' => (string) ($sku['name'] ?? ''),
                't1' => (string) ($sku['t1'] ?? '—'),
                't2' => (string) ($sku['t2'] ?? '—'),
                't3' => (string) ($sku['t3'] ?? '—'),
            ];
        }

        return $out;
    }

    protected function oldLineValues($snap, $live): array
    {
        $snap = is_array($snap) ? $snap : [];
        $row = [
            'job_name' => $snap['job_name'] ?? optional($live)->job_name,
            'no_of_sku' => $snap['no_of_sku'] ?? optional($live)->no_of_qty ?? optional($live)->no_of_sku,
            'sku_name' => $snap['sku_name'] ?? ($live ? $this->detailSkuNames($live) : []),
            'sku_qty1' => $snap['sku_qty1'] ?? ($live ? $this->decodeJsonValue($live->sku_qty1) : null),
            'sku_qty2' => $snap['sku_qty2'] ?? ($live ? $this->decodeJsonValue($live->sku_qty2) : null),
            'sku_qty3' => $snap['sku_qty3'] ?? ($live ? $this->decodeJsonValue($live->sku_qty3) : null),
            'board_id' => $snap['board_id'] ?? optional($live)->board_id,
            'all_finishing' => $snap['all_finishing'] ?? ($live ? $live->all_finishing_name->pluck('name')->values()->all() : []),
            'dimension' => $snap['dimension'] ?? ($live ? $this->decodeJsonValue($live->dimension) : null),
            'type' => $snap['type'] ?? optional($live)->type,
            'ups_service' => $snap['ups_service'] ?? optional($live)->ups_service,
            'time' => $snap['time'] ?? optional($live)->time,
            'special_requirement' => $snap['special_requirement'] ?? optional($live)->special_requirement,
            'color' => $snap['color'] ?? optional($live)->color,
            'pdf_id' => $this->resolvePdfId($snap['pdf_id'] ?? optional($live)->pdf_id),
            'design_id' => $snap['design_id'] ?? optional($live)->design_id,
            'image' => $snap['image'] ?? optional($live)->image,
            'thickness_micro' => $snap['thickness_micro'] ?? optional($live)->thickness_micro,
            'thickness_mil' => $snap['thickness_mil'] ?? optional($live)->thickness_mil,
            'barrier_material' => $snap['barrier_material'] ?? ($live ? $this->decodeJsonValue($live->barrier_material) : null),
            'direction' => $snap['direction'] ?? optional($live)->direction,
            'core_dia' => $snap['core_dia'] ?? optional($live)->core_dia,
            'maximum_roll_dia' => $snap['maximum_roll_dia'] ?? optional($live)->maximum_roll_dia,
            'no_of_label_per_roll' => $snap['no_of_label_per_roll'] ?? optional($live)->no_of_label_per_roll,
            'label_type' => $snap['label_type'] ?? optional($live)->label_type,
            'blister_count' => $snap['blister_count'] ?? optional($live)->blister_count,
            'mold_count' => $snap['mold_count'] ?? optional($live)->mold_count,
            'no_of_ups_peptide_strip' => $snap['no_of_ups_peptide_strip'] ?? optional($live)->no_of_ups_peptide_strip,
            'sample_create' => $snap['sample_create'] ?? optional($live)->sample_create,
            'rec_die' => $snap['rec_die'] ?? optional($live)->rec_die,
            'board_name' => $snap['board_name'] ?? optional(optional($live)->material)->product_name ?? optional(optional($live)->material)->name,
            'ups_service_name' => $snap['ups_service_name'] ?? optional(optional($live)->shipmentService)->service,
        ];

        return $row;
    }

    protected function newLineValues(array $payload, int $i, $oldPdfId = null): array
    {
        $color = $payload['color'][$i] ?? null;
        if (is_array($color)) {
            $color = $color[0] ?? implode(', ', $color);
        }

        $cadValue = $this->firstNested($payload['cad_no_id'][$i] ?? null);
        $resolvedCad = $this->resolvePdfId($cadValue);
        if ($resolvedCad === '') {
            $resolvedCad = $this->resolvePdfId($oldPdfId);
        }

        return [
            'job_name' => $payload['job_name'][$i] ?? null,
            'no_of_sku' => $payload['no_of_sku'][$i] ?? null,
            'sku_name' => $this->payloadSkuNames($payload, $i),
            'sku_qty1' => $payload['sku_qty1'][$i] ?? null,
            'sku_qty2' => $payload['sku_qty2'][$i] ?? null,
            'sku_qty3' => $payload['sku_qty3'][$i] ?? null,
            'board_id' => $payload['board_id'][$i] ?? null,
            'all_finishing' => $this->payloadFinishings($payload, $i),
            'dimension' => $payload['dimensionall'][$i] ?? null,
            'type' => $payload['type'][$i] ?? null,
            'ups_service' => $payload['ups_service'][$i] ?? null,
            'time' => $payload['time'][$i] ?? null,
            'special_requirement' => $payload['special_requirement'][$i] ?? null,
            'color' => $color,
            'pdf_id' => $resolvedCad,
            'design_id' => $payload['design_id'][$i] ?? null,
            'image' => $payload['imageid'][$i] ?? ($payload['image'][$i] ?? null),
            'thickness_micro' => $this->firstNested($payload['micro'][$i] ?? null),
            'thickness_mil' => $this->firstNested($payload['mil'][$i] ?? null),
            'barrier_material' => $payload['barrier_material'][$i] ?? null,
            'direction' => $this->firstNested($payload['direction'][$i] ?? null),
            'core_dia' => $this->firstNested($payload['core_dia'][$i] ?? null),
            'maximum_roll_dia' => $this->firstNested($payload['maximum_roll_dia'][$i] ?? null),
            'no_of_label_per_roll' => $this->firstNested($payload['no_of_label_per_roll'][$i] ?? null),
            'label_type' => $this->firstNested($payload['label_type'][$i] ?? null),
            'blister_count' => $payload['blister_count'][$i] ?? null,
            'mold_count' => $payload['mold_count'][$i] ?? null,
            'no_of_ups_peptide_strip' => $this->firstNested($payload['no_of_ups_peptide_strip'][$i] ?? null),
            'sample_create' => $payload['sample_create'][$i] ?? null,
            'rec_die' => $payload['rec_die'][$i] ?? null,
        ];
    }

    protected function diffLineRows(array $oldRow, array $newRow): array
    {
        $fields = [
            'job_name' => 'Project name',
            'no_of_sku' => 'No. of SKU',
            'board_id' => 'Board / Material',
            'dimension' => 'Dimension',
            'type' => 'Product type',
            'ups_service' => 'Shipment service',
            'time' => 'Turnaround',
            'special_requirement' => 'Special requirement',
            'color' => 'Color',
            'design_id' => 'Design',
            'image' => 'Product image',
            'thickness_micro' => 'Thickness (µm)',
            'thickness_mil' => 'Thickness (mil)',
            'barrier_material' => 'Barrier material',
            'direction' => 'Direction',
            'core_dia' => 'Core dia',
            'maximum_roll_dia' => 'Max roll dia',
            'no_of_label_per_roll' => 'Labels per roll',
            'label_type' => 'Label type',
            'blister_count' => 'Blister count',
            'mold_count' => 'Mold count',
            'no_of_ups_peptide_strip' => 'Peptide strip ups',
            'sample_create' => 'Sample',
            'rec_die' => 'Rec die',
        ];

        $changes = [];
        foreach ($fields as $key => $label) {
            $old = $oldRow[$key] ?? null;
            $new = $newRow[$key] ?? null;
            if ($key === 'all_finishing' && $this->finishingSetsEqual($old, $new)) {
                continue;
            }
            if ($key === 'pdf_id') {
                $oldPdf = $this->findPdf($old);
                $newPdf = $this->findPdf($new);
                if (!$oldPdf || !$newPdf || (int) $oldPdf->id === (int) $newPdf->id) {
                    continue;
                }
            }
            if (in_array($key, ['blister_count', 'mold_count'], true) && $this->isEmptyOrZero($old) && $this->isEmptyOrZero($new)) {
                continue;
            }
            if ($this->valuesEqual($old, $new)) {
                continue;
            }
            $oldDisplay = $this->formatDiffValue($key, $old, $oldRow);
            $newDisplay = $this->formatDiffValue($key, $new, $newRow);
            if ($oldDisplay === $newDisplay) {
                continue;
            }
            if ($key === 'pdf_id' && ($newDisplay === '—' || $oldDisplay === '—')) {
                continue;
            }
            $changes[] = [
                'field' => $key,
                'label' => $label,
                'old' => $oldDisplay,
                'new' => $newDisplay,
            ];
        }

        return $changes;
    }

    protected function valuesEqual($a, $b): bool
    {
        return $this->canonical($a) === $this->canonical($b);
    }

    protected function isEmptyOrZero($value): bool
    {
        $canon = $this->canonical($value);

        return $canon === '' || $canon === '0';
    }

    protected function canonical($value)
    {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }
        if (is_string($value)) {
            $trim = trim($value);
            if ($trim !== '' && ($trim[0] === '[' || $trim[0] === '{')) {
                $decoded = json_decode($trim, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $value = $decoded;
                }
            } else {
                return $trim;
            }
        }
        if (is_numeric($value) && !is_array($value)) {
            return (string) (0 + $value);
        }
        if (is_array($value)) {
            $flat = [];
            array_walk_recursive($value, function ($v) use (&$flat) {
                if ($v === null || $v === '') {
                    return;
                }
                $flat[] = is_numeric($v) ? (string) (0 + $v) : trim((string) $v);
            });
            return implode('|', $flat);
        }

        return trim((string) $value);
    }

    protected function formatDiffValue(string $key, $value, array $row): string
    {
        if ($key === 'board_id') {
            return $this->materialLabel($value, $row);
        }
        if ($key === 'ups_service') {
            $name = $row['ups_service_name'] ?? null;
            if ($name) {
                return $name;
            }
            if ($value) {
                $svc = \App\UpsShipmentService::find($value);
                return $svc ? ($svc->service ?? (string) $value) : (string) $value;
            }
            return '—';
        }

        if ($key === 'pdf_id') {
            $pdf = $this->findPdf($value);
            if ($pdf) {
                $cadNo = $pdf->cad_no ?: $pdf->id;
                return 'CAD# ' . $cadNo . ($pdf->name ? ' - ' . $pdf->name : '');
            }
            $cadNo = $this->extractCadNo($value);
            return $cadNo !== '' ? ('CAD# ' . $cadNo) : '—';
        }

        if ($key === 'thickness_micro' && $this->canonical($value) !== '') {
            return $this->canonical($value) . ' µm';
        }
        if ($key === 'thickness_mil' && $this->canonical($value) !== '') {
            return $this->canonical($value) . ' mil';
        }

        $canon = $this->canonical($value);
        if ($canon === '') {
            return '—';
        }

        return str_replace('|', ', ', $canon);
    }

    protected function materialLabel($value, array $row = []): string
    {
        $id = $this->firstNested($value);
        $name = trim((string) ($row['board_name'] ?? ''));
        if ($name === '' && $id) {
            $mat = \App\Models\UsOrderMaterial::find($id);
            $name = trim((string) ($mat->product_name ?? $mat->name ?? ''));
        }
        if ($name !== '') {
            return $name;
        }

        return $id ? ('#' . $id) : '—';
    }

    protected function payloadFinishings(array $payload, int $i)
    {
        $all = $payload['all_finishing'] ?? [];
        if (!is_array($all) || $all === []) {
            return [];
        }

        $jobCount = count(array_values($payload['job_name'] ?? []));
        $flatAll = $this->listValues($all);
        $indexed = (isset($all[$i]) && is_array($all[$i])) ? $this->listValues($all[$i]) : [];

        if ($jobCount <= 1) {
            return count($flatAll) >= count($indexed) ? $flatAll : $indexed;
        }

        if (count($indexed) > 1) {
            return $indexed;
        }

        if (isset($all[$i]) && !is_array($all[$i]) && trim((string) $all[$i]) !== '') {
            return [trim((string) $all[$i])];
        }

        return $indexed;
    }

    protected function finishingSetsEqual($a, $b): bool
    {
        $old = $this->finishingKeys($a);
        $new = $this->finishingKeys($b);
        sort($old);
        sort($new);

        return $old === $new;
    }

    protected function finishingDiff($old, $new): array
    {
        $oldSet = $this->finishingList($old);
        $newSet = $this->finishingList($new);
        $oldKeys = $this->finishingKeys($old);
        $newKeys = $this->finishingKeys($new);

        $removed = [];
        $added = [];
        foreach ($oldSet as $item) {
            if (!in_array($this->finishingNameKey($item), $newKeys, true)) {
                $removed[] = $this->finishingDisplayName($item);
            }
        }
        foreach ($newSet as $item) {
            if (!in_array($this->finishingNameKey($item), $oldKeys, true)) {
                $added[] = $this->finishingDisplayName($item);
            }
        }

        return ['removed' => $removed, 'added' => $added];
    }

    protected function finishingKeys($value): array
    {
        $keys = [];
        foreach ($this->finishingList($value) as $item) {
            $key = $this->finishingNameKey($item);
            if ($key !== '') {
                $keys[] = $key;
            }
        }

        return array_values(array_unique($keys));
    }

    protected function finishingDisplayName(string $item): string
    {
        $name = trim(explode('|', $item, 2)[0]);

        return $name !== '' ? $name : $item;
    }

    protected function finishingNameKey(string $item): string
    {
        $name = strtolower(preg_replace('/\s+/', ' ', $this->finishingDisplayName($item)));
        if ($name === '') {
            return '';
        }
        $aliases = $this->finishingAliasMap();

        return $aliases[$name] ?? $name;
    }

    protected function finishingAliasMap(): array
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }
        $map = [];
        try {
            $rows = \App\FinishingOption::query()->get(['name', 'old_name', 'display_name']);
        } catch (\Throwable $e) {
            return $map;
        }
        foreach ($rows as $row) {
            $canon = strtolower(preg_replace('/\s+/', ' ', trim((string) $row->name)));
            if ($canon === '') {
                continue;
            }
            foreach ([$row->name, $row->old_name, $row->display_name] as $alias) {
                $key = strtolower(preg_replace('/\s+/', ' ', trim((string) $alias)));
                if ($key !== '') {
                    $map[$key] = $canon;
                }
            }
        }

        return $map;
    }

    protected function finishingList($value): array
    {
        $items = [];
        if (is_array($value)) {
            array_walk_recursive($value, function ($v) use (&$items) {
                $t = trim((string) $v);
                if ($t !== '') {
                    $items[] = $t;
                }
            });
        } elseif (is_string($value) && $value !== '') {
            foreach (preg_split('/\s*,\s*/', $value) as $v) {
                $t = trim($v);
                if ($t !== '') {
                    $items[] = $t;
                }
            }
        }
        $unique = [];
        $seen = [];
        foreach ($items as $item) {
            $key = $this->finishingNameKey($item);
            if ($key === '' || isset($seen[$key]) || $this->isPricingOnlyFinish($item)) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $item;
        }

        return $unique;
    }

    protected function isPricingOnlyFinish(string $item): bool
    {
        $key = $this->finishingNameKey($item);
        $pricingNames = ['cip printing', 'die making', 'striping'];
        if (in_array($key, $pricingNames, true)) {
            return true;
        }

        return false;
    }

    protected function skuRows(array $row): array
    {
        $job = trim((string) ($row['job_name'] ?? ''));
        $t1 = $this->compactQtyList($row['sku_qty1'] ?? []);
        $t2 = $this->compactQtyList($row['sku_qty2'] ?? []);
        $t3 = $this->compactQtyList($row['sku_qty3'] ?? []);
        $qtyCount = max(count($t1), count($t2), count($t3));
        $names = $this->compactNameList($row['sku_name'] ?? [], $job, array_merge($t1, $t2, $t3), $qtyCount);
        $n = $qtyCount > 0 ? $qtyCount : count($names);
        $qtyPool = array_merge($t1, $t2, $t3);
        $rows = [];
        for ($i = 0; $i < $n; $i++) {
            $name = isset($names[$i]) ? trim((string) $names[$i]) : '';
            $rows[] = [
                'sku' => $i + 1,
                'name' => $this->cleanSkuName($name, $job, $i + 1, $qtyPool),
                't1' => $this->formatQty($t1[$i] ?? null),
                't2' => $this->formatQty($t2[$i] ?? null),
                't3' => $this->formatQty($t3[$i] ?? null),
            ];
        }

        return $rows;
    }

    protected function compactQtyList($value): array
    {
        $list = [];
        foreach ($this->listValues($value) as $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $list[] = $v;
        }
        while (!empty($list)) {
            $last = end($list);
            $rest = array_slice($list, 0, -1);
            if (empty($rest) || !is_numeric($last)) {
                break;
            }
            $sum = 0;
            $allNumeric = true;
            foreach ($rest as $v) {
                if (!is_numeric($v)) {
                    $allNumeric = false;
                    break;
                }
                $sum += (float) $v;
            }
            if ($allNumeric && $this->canonical($sum) === $this->canonical($last)) {
                array_pop($list);
                continue;
            }
            break;
        }

        return array_values($list);
    }

    protected function compactNameList($value, string $job, array $qtys, int $qtyCount): array
    {
        $names = [];
        foreach ($this->listValues($value) as $name) {
            $name = trim((string) $name);
            if ($name === '' || $this->looksLikeQtyOrProject($name, $job, $qtys)) {
                continue;
            }
            $names[] = $name;
        }
        if ($qtyCount > 0 && count($names) > $qtyCount) {
            $names = array_slice($names, 0, $qtyCount);
        }

        return $names;
    }

    protected function detailSkuNames($detail): array
    {
        $fromJson = $this->listValues($this->decodeJsonValue(optional($detail)->sku_name));
        if (!empty($fromJson)) {
            return $fromJson;
        }
        if ($detail && $detail->relationLoaded('sku_all')) {
            return $detail->sku_all->pluck('name')->values()->all();
        }

        return [];
    }

    protected function payloadSkuNames(array $payload, int $i): array
    {
        $raw = $payload['sku_name'][$i] ?? [];
        if (!is_array($raw)) {
            $raw = $raw !== null && $raw !== '' ? [$raw] : [];
        }
        $job = trim((string) ($payload['job_name'][$i] ?? ''));
        $t1 = $this->listValues($payload['sku_qty1'][$i] ?? []);
        $t2 = $this->listValues($payload['sku_qty2'][$i] ?? []);
        $t3 = $this->listValues($payload['sku_qty3'][$i] ?? []);
        $qtyPool = array_merge($t1, $t2, $t3);
        $names = [];
        foreach ($this->listValues($raw) as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            if ($this->looksLikeQtyOrProject($name, $job, $qtyPool)) {
                continue;
            }
            $names[] = $name;
        }

        return $names;
    }

    protected function looksLikeQtyOrProject(string $name, string $job, array $qtys): bool
    {
        $numeric = str_replace([',', ' '], '', $name);
        if (is_numeric($numeric)) {
            foreach ($qtys as $q) {
                if ($this->canonical($q) === $this->canonical($numeric)) {
                    return true;
                }
            }
            $sum = 0;
            foreach ($qtys as $q) {
                if (is_numeric($q)) {
                    $sum += (float) $q;
                }
            }
            if ($sum > 0 && $this->canonical($sum) === $this->canonical($numeric)) {
                return true;
            }
        }
        if ($job !== '' && strcasecmp(preg_replace('/\s+/', ' ', $name), preg_replace('/\s+/', ' ', $job)) === 0) {
            return true;
        }

        return false;
    }

    protected function firstNested($value)
    {
        $list = $this->listValues($value);

        return $list[0] ?? null;
    }

    protected function cleanSkuName(string $name, string $job, int $index, array $qtys = []): string
    {
        $name = trim($name);
        if ($name === '' || $this->looksLikeQtyOrProject($name, $job, $qtys)) {
            return 'SKU ' . $index;
        }
        if ($job !== '') {
            $jobNorm = preg_replace('/\s+/', ' ', $job);
            $nameNorm = preg_replace('/\s+/', ' ', $name);
            if (preg_match('/^' . preg_quote($jobNorm, '/') . '\s*[-_#]?\s*' . $index . '$/i', $nameNorm)) {
                return 'SKU ' . $index;
            }
        }

        return $name;
    }

    protected function formatQty($value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_numeric($value)) {
            return number_format((float) $value, 0, '.', ',');
        }

        return (string) $value;
    }

    protected function listValues($value): array
    {
        $out = [];
        if (is_array($value)) {
            array_walk_recursive($value, function ($v) use (&$out) {
                if ($v === null || $v === '') {
                    return;
                }
                $out[] = $v;
            });
            return $out;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $this->listValues($decoded);
            }
            return [$value];
        }
        if ($value !== null && $value !== '') {
            return [$value];
        }

        return [];
    }

    protected function sameCad($a, $b): bool
    {
        $pdfA = $this->findPdf($a);
        $pdfB = $this->findPdf($b);
        if ($pdfA && $pdfB) {
            return (int) $pdfA->id === (int) $pdfB->id;
        }

        $ka = strtolower(trim((string) ($pdfA->cad_no ?? $a ?? '')));
        $kb = strtolower(trim((string) ($pdfB->cad_no ?? $b ?? '')));

        return $ka !== '' && $ka === $kb;
    }

    protected function cadKey($value): string
    {
        $pdf = $this->findPdf($value);
        if ($pdf) {
            return 'id:' . $pdf->id;
        }
        return strtolower(trim((string) $value));
    }

    protected function extractCadNo($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_array($value)) {
            $value = implode(' ', $value);
        }
        $raw = trim((string) $value);
        if (preg_match('/CAD#?\s*([0-9]+(?:-[0-9]+)*)/i', $raw, $m)) {
            return $m[1];
        }
        if (preg_match('/^([0-9]+(?:-[0-9]+)*)$/', $raw, $m)) {
            return $m[1];
        }

        return $raw;
    }

    protected function resolvePdfId($value): string
    {
        $pdf = $this->findPdf($value);
        return $pdf ? (string) $pdf->id : '';
    }

    protected function findPdf($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $byId = \App\Pdf::find($value);
            if ($byId) {
                return $byId;
            }
        }

        $cadNo = $this->extractCadNo($value);
        if ($cadNo === '') {
            return null;
        }

        $byCad = \App\Pdf::where('cad_no', $cadNo)->first();
        if ($byCad) {
            return $byCad;
        }

        if (is_numeric($cadNo)) {
            return \App\Pdf::find($cadNo);
        }

        return null;
    }

    protected function decodeJsonValue($value)
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || $value === '') {
            return $value;
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    protected function approvedQuoteMessage(?UsCustomerOrderLastest $order, array $dielineResult): string
    {
        $base = 'Change request approved. Changes applied. Estimate cancelled.';
        $alert = $dielineResult['alert-type'] ?? 'success';
        $detail = trim((string) ($dielineResult['message'] ?? ''));
        $status = $order ? (int) $order->status_order : 0;
        $processing = $order ? (int) $order->processing : 0;

        $where = 'Quote is in Created.';
        if ($status === 1 && $processing === 1) {
            $where = 'Quote moved to Processing.';
        } elseif ($status === 2) {
            $where = 'Quote moved to Pending Manager.';
        } elseif ($status === 1) {
            $where = 'Quote moved to Dieline.';
        }

        if (in_array($alert, ['error', 'warning'], true)) {
            $reason = $detail !== '' ? ' ' . $detail : '';

            return $base . ' Proceed to Dieline did not complete. ' . $where . $reason;
        }

        return $base . ' Proceed to Dieline completed. ' . $where;
    }

    protected function sendApprovedQuoteToProcessingIfFolding(UsCustomerOrderLastest $order): bool
    {
        $order->load('order_Detail');
        $details = $order->order_Detail;
        if ($details->isEmpty()) {
            return false;
        }
        $firstType = (int) ($details->first()->type ?? 0);
        if ($firstType !== 1) {
            return false;
        }

        $allMold = $details->every(function ($detail) {
            return (int) $detail->image === 166;
        });
        if ($allMold) {
            return false;
        }

        $order->status_order = 1;
        $order->processing = 1;
        $order->status_for_die = 2;
        $order->estimate_status = null;
        $order->status_name = null;
        $order->save();

        try {
            app(UsCustomerOrderControllerl::class)->createXML($order->id);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('QCR approve: createXML failed for query ' . $order->id . ': ' . $e->getMessage());
        }

        return true;
    }

    protected function cancelRelatedEstimatesAndInvoices(UsCustomerOrderLastest $order, QuoteChangeRequest $changeRequest): bool
    {
        $now = now();
        $sentInvoiceCancelToAccounts = false;

        $estimates = UsEstimateInvoice::where('po_num', $order->id)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 1);
            })
            ->get();
        foreach ($estimates as $estimate) {
            $estimate->status = 1;
            $estimate->superseded_at = $now;
            $estimate->superseded_by_qcr_id = $changeRequest->id;
            $estimate->save();
        }

        $invoices = Invoice::withTrashed()
            ->with(['estimate_detail', 'customer_payment_status_detail'])
            ->where('po_num', $order->id)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 1);
            })
            ->get();
        foreach ($invoices as $invoice) {
            $isPaid = $invoice->customer_payment_status_detail && $invoice->customer_payment_status_detail->count() > 0;
            $needsAccounts = !empty($invoice->odoo_id) || $isPaid;

            $invoice->superseded_at = $now;
            $invoice->superseded_by_qcr_id = $changeRequest->id;

            if ($needsAccounts) {
                $this->sendInvoiceCancelToAccounts($invoice, $changeRequest);
                $invoice->status = 1;
                $invoice->inv_status = 4;
                $invoice->delete_status = 3;
                $invoice->save();
                $this->cancelInvoiceOrdersAndArtwork($invoice);
                $sentInvoiceCancelToAccounts = true;
                continue;
            }

            $this->sendDirectInvoiceCancelRequest($invoice, $changeRequest);
            $invoice->status = 1;
            $invoice->inv_status = 4;
            $invoice->delete_status = 3;
            $invoice->save();
            $this->cancelInvoiceOrdersAndArtwork($invoice);
        }

        return $sentInvoiceCancelToAccounts;
    }

    protected function sendInvoiceCancelToAccounts(Invoice $invoice, QuoteChangeRequest $changeRequest): void
    {
        $this->upsertInvoiceCancelRequest($invoice, $changeRequest, true);
    }

    protected function sendDirectInvoiceCancelRequest(Invoice $invoice, QuoteChangeRequest $changeRequest): void
    {
        $this->upsertInvoiceCancelRequest($invoice, $changeRequest, false);
    }

    protected function upsertInvoiceCancelRequest(Invoice $invoice, QuoteChangeRequest $changeRequest, bool $forAccounts): void
    {
        $invoice->loadMissing(['customer', 'estimate_detail']);
        $changeRequest->loadMissing('queryRecord.customer');

        $comment = $forAccounts
            ? 'Quote Change Request #' . $changeRequest->id . ' — paid/Odoo invoice cancel'
            : 'Quote Change Request #' . $changeRequest->id . ' — unpaid invoice cancel';

        if ($forAccounts) {
            $headRefs = paymentHeadRefsForInvoice($invoice->id);
            if ($headRefs) {
                $comment .= '. Payment heads: ' . implode(', ', array_values($headRefs));
            }
        }

        $pending = PendingApproval::where('module', 'invoice')
            ->where('module_id', $invoice->id)
            ->where('status_name', 'Cancel')
            ->where('status', 0)
            ->orderByDesc('id')
            ->first();

        if ($pending) {
            if ($forAccounts) {
                $sequence = json_decode($pending->approval_sequence) ?? [];
                if (!in_array('invoice_cancel_accounts', $sequence, true)) {
                    $sequence[] = 'invoice_cancel_accounts';
                    $pending->approval_sequence = json_encode($sequence);
                }
                $pending->current_step = count($sequence) - 1;
                $pending->approval_roles = 'invoice_cancel_accounts,admin,accountant';
            }
            $pending->comments = trim(($pending->comments ? $pending->comments . ' | ' : '') . $comment);
            $pending->user_id = $this->resolveSalesRepUserId($changeRequest->queryRecord, $invoice, $changeRequest);
            if (!$forAccounts) {
                $pending->status = 2;
                $pending->action_by = Auth::id();
                $approvedIds = json_decode($pending->approved_by) ?? [];
                $approvedIds[] = Auth::id();
                $pending->approved_by = json_encode($approvedIds);
            }
            $pending->save();
            return;
        }

        $jobNames = $invoice->estimate_detail ? $invoice->estimate_detail->pluck('heading')->filter()->toArray() : [];
        $approval = new PendingApproval();
        $approval->module = 'invoice';
        $approval->module_id = $invoice->id;
        $approval->module_ref_no = ($invoice->inv_ref ?: ('Invoice #' . $invoice->id)) . ($jobNames ? ' - ' . implode(', ', $jobNames) : '');
        $approval->user_id = $this->resolveSalesRepUserId($changeRequest->queryRecord, $invoice, $changeRequest);
        $approval->status_name = 'Cancel';
        $approval->comments = $comment;
        $approval->request_url = '/admin/invoices/' . $invoice->id;
        $approval->request_method = 'DELETE';
        $approval->request_payload = json_encode(['request_for' => 1]);
        $approval->customer_id = $invoice->customer_id;
        if ($forAccounts) {
            $approval->status = 0;
            $approval->approval_roles = 'invoice_cancel_accounts,admin,accountant';
            $approval->approval_sequence = json_encode(['invoice_cancel_accounts']);
            $approval->current_step = 0;
        } else {
            $approval->status = 2;
            $approval->action_by = Auth::id();
            $approval->approved_by = json_encode([Auth::id()]);
            $approval->approval_roles = 'supervisor,sale-head,manager,admin';
            $approval->approval_sequence = json_encode(['approve-sale-request']);
            $approval->current_step = 0;
        }
        $approval->save();
    }

    protected function cancelInvoiceOrdersAndArtwork(Invoice $invoice): void
    {
        $invoice->loadMissing('estimate_detail');
        foreach ($invoice->estimate_detail as $detail) {
            $order = UsCustomerOrder::where('invoice_detail_id', $detail->id)->first();
            if ($order) {
                $order->new_status = 50;
                $order->save();
            }
            $pdf = Pdf::where('detail_id', $detail->id)->first();
            if ($pdf) {
                $pdf->status = 4;
                $pdf->save();

                $lastActivity = DesignerPdfLog::where('pdf_id', $pdf->id)->orderBy('created_at', 'DESC')->first();
                if ($lastActivity && in_array($lastActivity->status, ['start', 'resume'], true)) {
                    $holdLog = new DesignerPdfLog();
                    $holdLog->pdf_id = $lastActivity->pdf_id;
                    $holdLog->user_id = $lastActivity->user_id;
                    $holdLog->status = 'hold';
                    $holdLog->save();
                }
            }
            $queryDetail = UsCustomerOrderLatestDetails::find($detail->query_detail_id);
            if ($queryDetail) {
                $queryDetail->design_id = null;
                $queryDetail->save();
            }
            changeApprovedStatusInQuoteVersion($detail->query_detail_id, 0);
        }

        $discounts = InvoiceDiscount::where('invoice_id', $invoice->id)->where('status', 0)->get();
        foreach ($discounts as $discount) {
            $discount->status = 1;
            $discount->save();
        }
    }

    protected function resolveSalesRepUserId($order = null, $invoice = null, ?QuoteChangeRequest $changeRequest = null): int
    {
        $customer = optional($invoice)->customer ?: optional($order)->customer;
        $candidates = [
            optional($customer)->sale_representative,
            optional($order)->sale_representative_id,
            optional($invoice)->sale_rep,
            optional($changeRequest)->submitted_by,
            Auth::id(),
        ];
        foreach ($candidates as $candidate) {
            $id = (int) $candidate;
            if ($id > 0 && \App\Models\User::whereKey($id)->exists()) {
                return $id;
            }
        }

        return (int) Auth::id();
    }
}
