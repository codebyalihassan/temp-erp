<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\InvoicePaymentChase;
use App\Models\User;
use App\Services\PaymentChaseService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentChaseController extends Controller
{
    public function downloadDailyCsv(string $fileName)
    {
        if (!preg_match('/^payment-chase-pending-\d{4}-\d{2}-\d{2}\.csv$/', $fileName)) {
            abort(404);
        }

        $user = Auth::user();
        if (
            !$user
            || !(
                $user->hasRole('admin')
                || $user->hasRole('accountant')
                || $user->hasRole('supervisor')
            )
        ) {
            abort(403, 'Only admin, accountant and supervisor can download this report');
        }

        $path = storage_path('app/payment-chase/' . $fileName);
        if (!is_file($path)) {
            abort(404);
        }

        return response()->download($path, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $user = Auth::user();
        $status = $request->get('status', 'active');
        $canManageAll = $this->canManageAllChases($user);
        $selectedCustomerId = $request->get('customer_id');
        $selectedSaleRepId = $request->get('sale_rep_id');

        $baseQuery = $this->filteredChaseQuery($request, $user, $canManageAll, null);
        $query = $this->applyStatusFilter(clone $baseQuery, $status)
            ->with(['invoice.customer', 'invoice.orders', 'order', 'saleRep', 'logs' => function ($q) {
                $q->limit(8);
            }])
            ->orderByRaw("FIELD(status, 'escalated', 'open', 'promise_hold', 'closed')")
            ->orderBy('next_ask_at');

        $perPage = max(1, min(100, (int) $request->get('per_page', 20)));
        $chases = $query->paginate($perPage)->appends($request->query());
        $service = app(PaymentChaseService::class);

        // Backfill / refresh AI replies for admin browse only.
        if ($canManageAll) {
            foreach ($chases as $chase) {
                $note = trim((string) $chase->last_sales_note);
                if ($note === '') {
                    continue;
                }

                $existingAi = strtolower(trim((string) ($chase->last_ai_response ?? '')));
                $futureDeliveredClaim = false;
                if (
                    (stripos($existingAi, 'already delivered') !== false || stripos($existingAi, 'do not wait for delivery') !== false)
                    && preg_match('/\((\d{4}-\d{2}-\d{2})\)/', $existingAi, $m)
                ) {
                    $futureDeliveredClaim = $m[1] > date('Y-m-d');
                }

                $needsRefresh = $existingAi === ''
                    || $futureDeliveredClaim
                    || stripos($existingAi, 'do not wait for delivery') !== false
                    || (bool) preg_match('/\bchase\b/', $existingAi)
                    || (bool) preg_match('/\bescalate\b/i', $existingAi)
                    || (bool) preg_match('/\bpkr\b|\brs\.?\b|rupees?/i', $existingAi)
                    || (bool) preg_match('/^(follow\s+up|request)\s+(for\s+)?(the\s+)?remaining\s+(balance|payment)/i', $existingAi)
                    || (bool) preg_match('/payment\s+(processed|received|completed|cleared|done)|already\s+paid|fully\s+paid/', $existingAi)
                    || (
                        (bool) preg_match('/future\s+orders?|adjust.*(outstanding|balance)|against\s+future/i', $existingAi)
                        && !preg_match('/future\s+orders?|adjust.*(outstanding|balance)|against\s+(his|her|their|the)\s+future/i', $note)
                    )
                    || (
                        (bool) preg_match('/future\s+orders?|adjust.*(outstanding|balance)|not\s+to\s+push|customer\s+comes?\s+first|approved\s+the\s+file/i', $note)
                        && !preg_match('/future\s+order|adjust|do\s+not\s+push|sale-?rep\s+plan|relationship/i', $existingAi)
                    )
                    || (
                        (bool) preg_match('/compliance|instability|this\s+month|in\s+conversation/i', $note)
                        && !preg_match('/compliance|instab|this\s+month|month-?end|conversation/i', $existingAi)
                    )
                    || (
                        (bool) preg_match('/once|after|when|waiting|deliver/i', $note)
                        && stripos($existingAi, 'was delivered') === false
                        && stripos($existingAi, 'already delivered') === false
                        && stripos($existingAi, 'nothing left to wait') === false
                        && stripos($existingAi, 'scheduled') === false
                    );

                if (!$needsRefresh) {
                    continue;
                }

                try {
                    $chase->loadMissing(['invoice.customer', 'invoice.customer_payment_status_detail', 'order', 'saleRep']);
                    $service->reviewSalesReason($chase, $note, $user);
                    $chase->refresh();
                } catch (\Throwable $e) {
                    \Log::warning('PaymentChase AI backfill failed: ' . $e->getMessage(), [
                        'chase_id' => $chase->id,
                    ]);
                }
            }
        }

        $summary = $this->buildSummary($this->applyStatusFilter(clone $baseQuery, $status));
        $statusCounts = $this->buildStatusCounts($baseQuery);

        $customersQuery = Customer::query()
            ->select('id', 'company_name', 'name')
            ->whereIn('id', function ($q) {
                $q->select('customer_id')
                    ->from('invoices')
                    ->whereNull('deleted_at')
                    ->whereIn('id', function ($q2) {
                        $q2->select('invoice_id')->from('invoice_payment_chases');
                    });
            })
            ->orderBy('company_name');

        if (!$canManageAll) {
            $customersQuery->whereIn('id', function ($q) use ($user) {
                $q->select('customer_id')
                    ->from('invoices')
                    ->whereNull('deleted_at')
                    ->whereIn('id', function ($q2) use ($user) {
                        $q2->select('invoice_id')
                            ->from('invoice_payment_chases')
                            ->where('sale_rep_id', $user->id);
                    });
            });
        }

        $customers = $customersQuery->get();

        $saleReps = collect();
        if ($canManageAll) {
            $saleReps = User::query()
                ->select('id', 'name')
                ->whereIn('id', function ($q) {
                    $q->select('sale_rep_id')
                        ->from('invoice_payment_chases')
                        ->whereNotNull('sale_rep_id');
                })
                ->orderBy('name')
                ->get();
        }

        return view('vendor.voyager.payment-chases.browse', compact(
            'chases',
            'status',
            'service',
            'customers',
            'saleReps',
            'canManageAll',
            'selectedCustomerId',
            'selectedSaleRepId',
            'summary',
            'statusCounts'
        ));
    }

    protected function filteredChaseQuery(Request $request, $user, bool $canManageAll, ?string $status = null): Builder
    {
        $query = InvoicePaymentChase::query()
            ->whereHas('invoice', function ($q) {
                $q->where('date', '>=', PaymentChaseService::MIN_INVOICE_DATE);
            })
            ->whereHas('invoice.customer', function ($q) {
                app(PaymentChaseService::class)->applyExcludedCustomerFilter($q);
            });

        if ($status !== null) {
            $this->applyStatusFilter($query, $status);
        }

        if ($request->filled('customer_id')) {
            $query->whereHas('invoice', function ($q) use ($request) {
                $q->where('customer_id', $request->customer_id);
            });
        }

        if (!$canManageAll) {
            $query->where('sale_rep_id', $user->id);
        } elseif ($request->filled('sale_rep_id')) {
            $query->where('sale_rep_id', $request->sale_rep_id);
        }

        return $query;
    }

    protected function applyStatusFilter(Builder $query, string $status): Builder
    {
        $statusColumn = 'invoice_payment_chases.status';

        if ($status === 'active') {
            $query->whereIn($statusColumn, [
                InvoicePaymentChase::STATUS_OPEN,
                InvoicePaymentChase::STATUS_PROMISE_HOLD,
                InvoicePaymentChase::STATUS_ESCALATED,
            ]);
        } elseif ($status === 'closed') {
            $query->where($statusColumn, InvoicePaymentChase::STATUS_CLOSED);
        } elseif (in_array($status, [
            InvoicePaymentChase::STATUS_OPEN,
            InvoicePaymentChase::STATUS_PROMISE_HOLD,
            InvoicePaymentChase::STATUS_ESCALATED,
        ], true)) {
            $query->where($statusColumn, $status);
        }

        return $query;
    }

    protected function buildSummary(Builder $query): array
    {
        $row = (clone $query)
            ->reorder()
            ->toBase()
            ->join('invoices', 'invoices.id', '=', 'invoice_payment_chases.invoice_id')
            ->whereNull('invoices.deleted_at')
            ->leftJoin(DB::raw('(
                SELECT invoice_id, COALESCE(SUM(amount), 0) AS paid_amount
                FROM us_customer_account_payment_status_detail
                WHERE deleted_at IS NULL
                GROUP BY invoice_id
            ) AS payment_sums'), 'payment_sums.invoice_id', '=', 'invoices.id')
            ->selectRaw('COUNT(DISTINCT invoices.customer_id) AS customers_count')
            ->selectRaw('COUNT(DISTINCT invoice_payment_chases.invoice_id) AS invoices_count')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(invoices.total, 0) - COALESCE(payment_sums.paid_amount, 0), 0)), 0) AS pending_amount')
            ->first();

        return [
            'customers_count' => (int) ($row->customers_count ?? 0),
            'invoices_count' => (int) ($row->invoices_count ?? 0),
            'pending_amount' => round((float) ($row->pending_amount ?? 0), 2),
        ];
    }

    protected function buildStatusCounts(Builder $baseQuery): array
    {
        $rows = (clone $baseQuery)
            ->reorder()
            ->toBase()
            ->select('invoice_payment_chases.status', DB::raw('COUNT(*) as total'))
            ->groupBy('invoice_payment_chases.status')
            ->pluck('total', 'status');

        $open = (int) ($rows[InvoicePaymentChase::STATUS_OPEN] ?? 0);
        $promise = (int) ($rows[InvoicePaymentChase::STATUS_PROMISE_HOLD] ?? 0);
        $escalated = (int) ($rows[InvoicePaymentChase::STATUS_ESCALATED] ?? 0);
        $closed = (int) ($rows[InvoicePaymentChase::STATUS_CLOSED] ?? 0);

        return [
            'active' => $open + $promise + $escalated,
            'open' => $open,
            'promise_hold' => $promise,
            'escalated' => $escalated,
            'closed' => $closed,
        ];
    }

    public function setPromise(Request $request, $id, PaymentChaseService $service)
    {
        $this->authorizeAccess();
        $chase = InvoicePaymentChase::with(['invoice', 'order'])->findOrFail($id);
        $this->authorizeChase($chase);

        $limits = $service->getPromiseLimits($chase);

        $request->validate([
            'days' => 'nullable|integer|min:1|max:' . (int) $limits['max_days'],
            'promised_pay_date' => 'nullable|date|after_or_equal:today|before_or_equal:' . $limits['max_date'],
            'note' => 'required|string|min:3|max:1000',
        ]);

        if ($chase->status === InvoicePaymentChase::STATUS_CLOSED) {
            return response()->json(['status' => 'error', 'message' => 'Chase is already closed'], 422);
        }

        if ($request->filled('promised_pay_date')) {
            $promiseDate = Carbon::parse($request->promised_pay_date)->startOfDay();
        } elseif ($request->filled('days')) {
            $days = (int) $request->days;
            if (!in_array($days, $limits['allowed_quick_days'], true) && !in_array($days, [5, 10], true)) {
                // custom numeric days still allowed up to max_days via custom date preferred
            }
            if ($days > (int) $limits['max_days']) {
                return response()->json([
                    'status' => 'error',
                    'message' => !empty($limits['past_thirty_after_delivery'])
                        ? '30 days after delivery have passed. You can select max 2 days.'
                        : 'Promise cannot exceed 30 days after delivery.',
                ], 422);
            }
            $promiseDate = Carbon::today()->addDays($days);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Provide days or promised_pay_date'], 422);
        }

        try {
            $chase = $service->setPromise($chase, $promiseDate, Auth::user(), trim($request->note));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        $aiReview = $service->reviewSalesReason($chase, trim($request->note), Auth::user());
        $chase = $chase->fresh();

        $payload = [
            'status' => 'success',
            'message' => 'Promise date saved. Daily chase paused until ' . $promiseDate->toDateString(),
            'chase' => $this->chasePayloadForUser($chase, $service),
            'limits' => $limits,
        ];
        if ($this->canManageAllChases(Auth::user())) {
            $payload['ai_review'] = $aiReview;
            if (empty($aiReview['valid'])) {
                $payload['message'] = 'Promise saved — Reply: ' . ($aiReview['message'] ?? '');
            }
        }

        return response()->json($payload);
    }

    public function snooze(Request $request, $id, PaymentChaseService $service)
    {
        $this->authorizeAccess();
        $chase = InvoicePaymentChase::with(['invoice', 'order'])->findOrFail($id);
        $this->authorizeChase($chase);

        $request->validate([
            'note' => 'required|string|min:3|max:1000',
        ]);

        if ($chase->status === InvoicePaymentChase::STATUS_CLOSED) {
            return response()->json(['status' => 'error', 'message' => 'Chase is already closed'], 422);
        }

        $chase = $service->snoozeUntilTomorrow($chase, Auth::user(), trim($request->note));
        $aiReview = $service->reviewSalesReason($chase, trim($request->note), Auth::user());
        $chase = $chase->fresh();

        $payload = [
            'status' => 'success',
            'message' => 'Snoozed until tomorrow',
            'chase' => $this->chasePayloadForUser($chase, $service),
        ];
        if ($this->canManageAllChases(Auth::user())) {
            $payload['ai_review'] = $aiReview;
            if (empty($aiReview['valid'])) {
                $payload['message'] = 'Snoozed — Reply: ' . ($aiReview['message'] ?? '');
            }
        }

        return response()->json($payload);
    }

    /**
     * Admin only: regenerate reply for a sale-rep reason.
     */
    public function updateReason(Request $request, $id, PaymentChaseService $service)
    {
        $this->authorizeAccess();
        if (!$this->canManageAllChases(Auth::user())) {
            abort(403, 'Only admin can regenerate replies');
        }

        $chase = InvoicePaymentChase::with(['invoice.customer', 'invoice.customer_payment_status_detail', 'order', 'saleRep'])
            ->findOrFail($id);
        $this->authorizeChase($chase);

        $request->validate([
            'note' => 'required|string|min:3|max:1000',
        ]);

        if ($chase->status === InvoicePaymentChase::STATUS_CLOSED) {
            return response()->json(['status' => 'error', 'message' => 'Chase is already closed'], 422);
        }

        $note = trim($request->note);
        // Always wipe old AI so same note pe bhi dobara naya reply bane.
        $chase->last_ai_response = null;
        $chase->last_ai_flagged = false;
        $chase->save();

        $aiReview = $service->updateSalesReason($chase->fresh([
            'invoice.customer',
            'invoice.customer_payment_status_detail',
            'order',
            'saleRep',
        ]), $note, Auth::user());
        $chase = $chase->fresh();

        return response()->json([
            'status' => 'success',
            'message' => empty($aiReview['valid'])
                ? ('Reply regenerated (flagged): ' . ($aiReview['message'] ?? ''))
                : ('Reply regenerated'),
            'chase' => $this->chasePayload($chase, $service),
            'ai_review' => $aiReview,
        ]);
    }

    /**
     * Admin only: send order info + reply to sale rep.
     */
    public function sendAiReply(Request $request, $id, PaymentChaseService $service)
    {
        $this->authorizeAccess();
        if (!$this->canManageAllChases(Auth::user())) {
            abort(403, 'Only admin can send replies');
        }

        $chase = InvoicePaymentChase::with(['invoice.customer', 'invoice.customer_payment_status_detail', 'order', 'saleRep'])
            ->findOrFail($id);
        $this->authorizeChase($chase);

        if ($chase->status === InvoicePaymentChase::STATUS_CLOSED) {
            return response()->json(['status' => 'error', 'message' => 'Chase is already closed'], 422);
        }

        $note = trim((string) ($request->get('note') ?: $chase->last_sales_note));
        if ($note === '') {
            return response()->json(['status' => 'error', 'message' => 'Sale-rep reason is required before send'], 422);
        }

        // If note changed / missing AI, rebuild reply first.
        if ($note !== trim((string) $chase->last_sales_note) || trim((string) $chase->last_ai_response) === '') {
            $service->updateSalesReason($chase, $note, Auth::user());
            $chase = $chase->fresh(['invoice.customer', 'invoice.customer_payment_status_detail', 'order', 'saleRep']);
        }

        $sent = $service->sendAiReplyWithOrderInfo($chase, Auth::user());
        if (!$sent['ok']) {
            return response()->json([
                'status' => 'error',
                'message' => $sent['message'] ?? 'Failed to send',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => $sent['message'] ?? 'Sent to sale rep',
            'chase' => $this->chasePayload($chase->fresh(), $service),
            'ai_review' => [
                'valid' => !(bool) $chase->last_ai_flagged,
                'message' => $chase->last_ai_response,
            ],
        ]);
    }

    protected function authorizeAccess(): void
    {
        $user = Auth::user();
        if (!$user || !($user->hasRole('admin') || $user->hasRole('sales') || $user->hasRole('payment-chases-head'))) {
            abort(403, 'Only admin and sales can access payment chases');
        }
    }

    protected function authorizeChase(InvoicePaymentChase $chase): void
    {
        $user = Auth::user();
        if ($this->canManageAllChases($user)) {
            return;
        }
        if ((int) $chase->sale_rep_id !== (int) $user->id) {
            abort(403, 'You can only update your own payment chases');
        }
    }

    protected function canManageAllChases($user): bool
    {
        if (!$user) {
            return false;
        }
        // Admin sees all; sales users only see/update their own (via sale_rep_id).
        return $user->hasRole('admin') || $user->hasRole('payment-chases-head') || in_array((int) $user->id, [43, 54], true);
    }

    protected function chasePayload(InvoicePaymentChase $chase, PaymentChaseService $service): array
    {
        $invoice = $chase->invoice;
        return [
            'id' => $chase->id,
            'status' => $chase->status,
            'promised_pay_date' => optional($chase->promised_pay_date)->toDateString(),
            'next_ask_at' => optional($chase->next_ask_at)->toDateString(),
            'unanswered_chase_count' => $chase->unanswered_chase_count,
            'last_sales_note' => $chase->last_sales_note,
            'remaining' => $invoice ? $service->remainingBalance($invoice) : null,
            'last_ai_flagged' => (bool) $chase->last_ai_flagged,
            'last_ai_response' => $chase->last_ai_response,
        ];
    }

    protected function chasePayloadForUser(InvoicePaymentChase $chase, PaymentChaseService $service): array
    {
        $payload = $this->chasePayload($chase, $service);
        if (!$this->canManageAllChases(Auth::user())) {
            unset($payload['last_ai_flagged'], $payload['last_ai_response']);
        }
        return $payload;
    }
}
