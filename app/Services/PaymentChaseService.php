<?php

namespace App\Services;

use App\Adapters\WhatsAppAdapter;
use App\Models\Invoice;
use App\Models\InvoicePaymentChase;
use App\Models\InvoicePaymentChaseLog;
use App\Models\UsCustomerOrder;
use App\Models\User;
use App\PaymentTerm;
use App\Models\UsShipmentTracking;
use App\UsOrderPackingListOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentChaseService
{
    public const ESCALATE_AFTER = 3;

    /** Fallback static Cliq email when sale-rep mode is off. */
    public const CLIQ_NOTIFY_EMAIL = 'mikezane.it@print247.us';

    /** Daily pending report Cliq channel. */
    public const CLIQ_CHANNEL_ID = 'P5692462000006351018';

    /** Same daily report WhatsApp group. */
    public const WHATSAPP_GROUP_ID = '120363411382312746@g.us';

    /** 1 = send daily report to WhatsApp, 0 = skip. */
    public const SEND_WHATSAPP = 1;

    public const CLIQ_MAX_CHARS = 4500;

    /** Weekly pending-balance summary recipient (Mondays). */
    public const WEEKLY_SUMMARY_EMAIL = 'sean.archer@print247.us';

    /**
     * Test / internal customers — never chase.
     * Matched against customer company_name or name (case-insensitive).
     */
    public const EXCLUDED_CUSTOMER_NAMES = [
        'biztekapps',
        'print247',
        'print 24/7 new',
        'test customer linda james',
    ];

    /** Only chase invoices dated after January 2026. */
    public const MIN_INVOICE_DATE = '2026-02-01';

    /**
     * Create chase cases for shipped invoices with remaining balance.
     */
    public function syncOpenCases(): int
    {
        $created = 0;

        $invoices = Invoice::query()
            ->where('date', '>=', self::MIN_INVOICE_DATE)
            ->where(function ($q) {
                $q->whereNull('payment_status')->orWhere('payment_status', '!=', 2);
            })
            ->whereHas('customer', function ($q) {
                // Exclude "No Payment" customers (payment_type = no_payment, legacy id 1)
                $noPaymentIds = PaymentTerm::where('payment_type', PaymentTerm::TYPE_NO_PAYMENT)->pluck('id')->all();
                if (empty($noPaymentIds)) {
                    $noPaymentIds = [1];
                }
                $q->where(function ($inner) use ($noPaymentIds) {
                    $inner->whereNull('terms')->orWhereNotIn('terms', $noPaymentIds);
                });
                $this->applyExcludedCustomerFilter($q);
            })
            ->whereHas('orders', function ($q) {
                // 1=partial ship, 2=complete ship, 3=delivered
                $q->whereIn('ship_status', [1, 2, 3]);
            })
            ->whereDoesntHave('paymentChases', function ($q) {
                $q->whereIn('status', [
                    InvoicePaymentChase::STATUS_OPEN,
                    InvoicePaymentChase::STATUS_PROMISE_HOLD,
                    InvoicePaymentChase::STATUS_ESCALATED,
                ]);
            })
            ->with([
                'orders' => function ($q) {
                    $q->whereIn('ship_status', [1, 2, 3])->orderBy('id');
                },
                'customer_payment_status_detail',
                'customer',
            ])
            ->get();

        foreach ($invoices as $invoice) {
            if ($this->isNoPaymentCustomer($invoice) || $this->isExcludedCustomer($invoice)) {
                continue;
            }
            if (!$this->isInvoiceAfterCutoff($invoice)) {
                continue;
            }
            if ($this->remainingBalance($invoice) <= 0) {
                continue;
            }

            $order = $invoice->orders->first();
            $chase = InvoicePaymentChase::create([
                'invoice_id' => $invoice->id,
                'order_id' => $order ? $order->id : null,
                'sale_rep_id' => $invoice->sale_rep ?: optional($invoice->customer)->sale_representative,
                'status' => InvoicePaymentChase::STATUS_OPEN,
                'next_ask_at' => Carbon::today()->toDateString(),
                'unanswered_chase_count' => 0,
            ]);

            $this->log($chase, 'opened', [
                'remaining' => $this->remainingBalance($invoice),
                'order_id' => $chase->order_id,
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * Process due chases and send reports immediately (used by --sync).
     */
    public function runDailyChase(): array
    {
        if ($this->isTexasWeekend()) {
            Log::info('PaymentChase daily skipped: Saturday/Sunday holiday');

            return [
                'synced' => 0,
                'notified' => 0,
                'escalated' => 0,
                'closed' => 0,
                'reports' => 0,
                'skipped' => true,
            ];
        }
        $result = $this->processDailyChase();
        $reports = 0;

        foreach ($result['report_groups'] as $group) {
            if ($this->sendSaleRepReport($group)) {
                $reports++;
            }
        }

        return [
            'synced' => $result['synced'],
            'notified' => $result['notified'],
            'escalated' => $result['escalated'],
            'closed' => $result['closed'],
            'reports' => $reports,
        ];
    }

    /**
     * Sync + update chase cases. Returns serializable report groups (no Cliq send).
     */
    public function processDailyChase(): array
    {
        if ($this->isTexasWeekend()) {
            Log::info('PaymentChase process skipped: Saturday/Sunday holiday');

            return [
                'synced' => 0,
                'notified' => 0,
                'escalated' => 0,
                'closed' => 0,
                'report_groups' => [],
                'skipped' => true,
            ];
        }
        $synced = $this->syncOpenCases();
        $notified = 0;
        $escalated = 0;
        $closed = 0;

        $today = Carbon::today()->toDateString();

        $chases = InvoicePaymentChase::query()
            ->active()
            ->whereDate('next_ask_at', '<=', $today)
            ->with(['invoice.customer_payment_status_detail', 'invoice.customer', 'invoice.orders', 'order', 'saleRep'])
            ->get();

        // sale_rep_id => list of report line items
        $reportBySaleRep = [];

        foreach ($chases as $chase) {
            $invoice = $chase->invoice;
            if (!$invoice) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'invoice_missing']);
                $closed++;
                continue;
            }

            if ($this->remainingBalance($invoice) <= 0) {
                $this->closeChase($chase, 'paid');
                $closed++;
                continue;
            }

            if ($this->isNoPaymentCustomer($invoice)) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'customer_no_payment']);
                $closed++;
                continue;
            }

            if ($this->isExcludedCustomer($invoice)) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'excluded_customer']);
                $closed++;
                continue;
            }

            if (!$this->isInvoiceAfterCutoff($invoice)) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'before_jan_2026']);
                $closed++;
                continue;
            }

            // Resume from promise hold when promise date has arrived.
            if ($chase->status === InvoicePaymentChase::STATUS_PROMISE_HOLD) {
                $chase->status = InvoicePaymentChase::STATUS_OPEN;
            }

            $chase->unanswered_chase_count = (int) $chase->unanswered_chase_count + 1;
            $chase->last_notified_at = Carbon::now();
            $chase->next_ask_at = Carbon::tomorrow()->toDateString();
            $notified++;

            $justEscalated = false;
            if ($chase->unanswered_chase_count >= self::ESCALATE_AFTER) {
                $chase->status = InvoicePaymentChase::STATUS_ESCALATED;
                $justEscalated = true;
                $this->log($chase, 'escalated', [
                    'unanswered_chase_count' => $chase->unanswered_chase_count,
                ]);
                $escalated++;
            } else {
                $chase->status = InvoicePaymentChase::STATUS_OPEN;
                $this->log($chase, 'notified', [
                    'unanswered_chase_count' => $chase->unanswered_chase_count,
                    'remaining' => $this->remainingBalance($invoice),
                ]);
            }

            $chase->save();

            $saleRepId = (int) ($chase->sale_rep_id ?: $invoice->sale_rep ?: 0);
            $customer = $invoice->customer;
            $customerKey = $customer ? ('c' . $customer->id) : ('inv' . $invoice->id);
            $customerName = optional($customer)->company_name
                ?: optional($customer)->name
                ?: 'N/A';
            $remaining = $this->remainingBalance($invoice);

            if (!isset($reportBySaleRep[$saleRepId])) {
                $reportBySaleRep[$saleRepId] = [
                    'sale_rep_id' => $saleRepId,
                    'sale_rep_name' => optional($chase->saleRep)->name
                        ?: optional($invoice->sale_person_name)->name
                        ?: ($invoice->sale_person ?: 'Unassigned'),
                    'sale_rep_email' => optional($chase->saleRep)->email,
                    'customers' => [],
                ];
            }

            if (!isset($reportBySaleRep[$saleRepId]['customers'][$customerKey])) {
                $reportBySaleRep[$saleRepId]['customers'][$customerKey] = [
                    'name' => $customerName,
                    'total_outstanding' => 0.0,
                    'invoices' => [],
                ];
            }

            $reportBySaleRep[$saleRepId]['customers'][$customerKey]['total_outstanding'] += $remaining;
            $reportBySaleRep[$saleRepId]['customers'][$customerKey]['invoices'][] = [
                'inv_ref' => $invoice->inv_ref ?? ('INV-' . $invoice->id),
                'order_id' => $chase->order_id,
                'order_no' => $this->formatOrderNos($chase),
                'remaining' => $remaining,
                'invoice_total' => (float) $invoice->total,
                'status' => $chase->status,
                'escalated' => $justEscalated || $chase->status === InvoicePaymentChase::STATUS_ESCALATED,
            ];
        }

        // Re-index customers as lists for clean JSON serialization
        $reportGroups = [];
        foreach ($reportBySaleRep as $group) {
            $group['customers'] = array_values($group['customers']);
            $reportGroups[] = $group;
        }

        return [
            'synced' => $synced,
            'notified' => $notified,
            'escalated' => $escalated,
            'closed' => $closed,
            'report_groups' => $reportGroups,
        ];
    }

    public function isTexasWeekend(): bool
    {
        return Carbon::now('America/Chicago')->isWeekend();
    }

    /**
     * Pause daily chase until a promise date.
     */
    public function setPromise(InvoicePaymentChase $chase, Carbon $promiseDate, $user = null, ?string $note = null): InvoicePaymentChase
    {
        $limits = $this->getPromiseLimits($chase);
        $maxDate = Carbon::parse($limits['max_date'])->startOfDay();
        if ($promiseDate->gt($maxDate)) {
            throw new \InvalidArgumentException(
                $limits['past_thirty_after_delivery']
                    ? '30 days after delivery have passed. Promise can be max 2 days from today.'
                    : 'Promise date cannot exceed the allowed window (max 30 days after delivery).'
            );
        }

        $chase->promised_pay_date = $promiseDate->toDateString();
        $chase->next_ask_at = $promiseDate->toDateString();
        $chase->status = InvoicePaymentChase::STATUS_PROMISE_HOLD;
        $chase->unanswered_chase_count = 0;
        if ($note !== null && $note !== '') {
            $chase->last_sales_note = $note;
        }
        $chase->save();

        $this->log($chase, 'promise_set', [
            'promised_pay_date' => $chase->promised_pay_date->toDateString(),
            'note' => $note,
            'delivery_date' => $limits['delivery_date'],
            'max_days' => $limits['max_days'],
        ], $user ? $user->id : null);

        return $chase->fresh();
    }

    /**
     * Free AI review of sales reason — always stores a reply for admin browse.
     */
    public function reviewSalesReason(InvoicePaymentChase $chase, string $note, $user = null): array
    {
        $ai = app(PaymentChaseReasonAiService::class)->review($chase, $note, $this);
        $flagged = empty($ai['valid']);
        $message = trim((string) ($ai['message'] ?? ''));

        $chase->last_ai_flagged = $flagged;
        $chase->last_ai_response = $message !== '' ? $message : null;

        try {
            $chase->save();
        } catch (\Throwable $e) {
            Log::warning('PaymentChase AI save failed: ' . $e->getMessage(), [
                'chase_id' => $chase->id,
            ]);
        }

        try {
            $this->log($chase, 'ai_review', [
                'note' => $note,
                'valid' => !$flagged,
                'issue' => $ai['issue'] ?? null,
                'message' => $message !== '' ? $message : null,
                'provider' => $ai['provider'] ?? 'local',
                'delivery_key' => $ai['delivery_key'] ?? null,
                'delivery_date' => $ai['delivery_date'] ?? null,
                'sale_rep_id' => $chase->sale_rep_id,
                'sale_rep_name' => optional($chase->saleRep)->name,
            ], $user ? $user->id : null);
        } catch (\Throwable $e) {
            Log::warning('PaymentChase AI log failed: ' . $e->getMessage(), [
                'chase_id' => $chase->id,
            ]);
        }

        $ai['valid'] = !$flagged;
        $ai['message'] = $message !== '' ? $message : null;

        return $ai;
    }

    /**
     * Save a new sale-rep reason and always build a fresh AI reply.
     */
    public function updateSalesReason(InvoicePaymentChase $chase, string $note, $user = null): array
    {
        $note = trim($note);
        $chase->last_sales_note = $note;
        $chase->last_ai_response = null;
        $chase->last_ai_flagged = false;
        $chase->save();

        $this->log($chase, 'reason_updated', [
            'note' => $note,
        ], $user ? $user->id : null);

        return $this->reviewSalesReason($chase->fresh(['invoice.customer', 'invoice.customer_payment_status_detail', 'order', 'saleRep']) ?: $chase, $note, $user);
    }

    /**
     * Manual Cliq send: order info + sale-rep reason + AI reply.
     */
    public function sendAiReplyWithOrderInfo(InvoicePaymentChase $chase, $user = null): array
    {
        $chase->loadMissing(['invoice.customer', 'invoice.customer_payment_status_detail', 'order', 'saleRep']);
        $invoice = $chase->invoice;
        $saleRep = $chase->saleRep;
        $delivery = $this->getOrderDeliveryStatus($chase);
        $deliveryDate = $this->getDeliveryDate($chase);
        $remaining = $invoice ? $this->remainingBalance($invoice) : 0;

        $email = optional($saleRep)->email;
        if (!$email) {
            $email = $this->resolveCliqEmailForSaleRep(
                (int) ($chase->sale_rep_id ?: 0),
                null
            );
        }

        if (!$email) {
            return ['ok' => false, 'message' => 'Sale rep email not found'];
        }

        $aiMessage = trim((string) $chase->last_ai_response);
        if ($aiMessage === '') {
            return ['ok' => false, 'message' => 'Reply missing — generate reply first'];
        }

        $customer = optional(optional($invoice)->customer)->company_name
            ?? optional(optional($invoice)->customer)->name
            ?? 'Customer';
        $invRef = $invoice->inv_ref ?? ('#' . $chase->invoice_id);
        $orderNo = $this->formatOrderNos($chase);
        $saleRepName = optional($saleRep)->name ?? 'Sale Rep';

        $lines = [
            "──────────────────────",
            "📦 *PAYMENT CHASE — ORDER INFO*",
            "──────────────────────",
            "Sale Rep: *{$saleRepName}*",
            "Customer: *{$customer}*",
            "Invoice: *{$invRef}*",
            "Order: *" . ($orderNo ? "#{$orderNo}" : 'N/A') . "*",
            "Delivery: *" . ($delivery['label'] ?? 'Unknown') . "*"
                . ($deliveryDate ? " ({$deliveryDate->toDateString()})" : ''),
            "Outstanding: *\$" . number_format((float) $remaining, 2) . "*",
            "──────────────────────",
            "Sale rep reason:",
            '"' . trim((string) $chase->last_sales_note) . '"',
            "──────────────────────",
            "Reply:",
            $aiMessage,
            "──────────────────────",
            "Open: " . url('/admin/payment-chases'),
        ];

        try {
            zohoCliqSendTextMessage($email, implode("\n", $lines));
            $this->log($chase, 'ai_sent', [
                'email' => $email,
                'note' => $chase->last_sales_note,
                'ai_response' => $aiMessage,
                'order_id' => $chase->order_id,
                'order_no' => $orderNo,
                'invoice_ref' => $invRef,
                'remaining' => $remaining,
            ], $user ? $user->id : null);

            return [
                'ok' => true,
                'message' => "Sent to {$saleRepName} ({$email}) with order info + reply",
            ];
        } catch (\Throwable $e) {
            Log::error('PaymentChase send AI Cliq failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Cliq send failed'];
        }
    }

    /**
     * Promise day rules:
     * - From delivery date you get a 30-day window (promise capped at delivery + 30)
     * - If that 30-day window has already passed: max 2 days from today
     * - If no delivery date: max 30 days from today
     * Quick options: 5 / 10 (only if within max_days)
     */
    public function getPromiseLimits(InvoicePaymentChase $chase): array
    {
        $today = Carbon::today()->startOfDay();
        $delivery = $this->getDeliveryDate($chase);
        $windowEnd = $delivery ? $delivery->copy()->startOfDay()->addDays(30) : null;
        $pastThirtyWindow = $windowEnd ? $today->gt($windowEnd) : false;

        if ($pastThirtyWindow) {
            $maxDays = 2;
            $maxDate = $today->copy()->addDays(2);
        } elseif ($windowEnd) {
            // Still inside delivery + 30 window
            $maxDate = $today->copy()->addDays(30);
            if ($maxDate->gt($windowEnd)) {
                $maxDate = $windowEnd->copy();
            }
            $maxDays = max(0, $today->diffInDays($maxDate, false));
        } else {
            $maxDays = 30;
            $maxDate = $today->copy()->addDays(30);
        }

        if ($maxDate->lt($today)) {
            $maxDate = $today->copy();
            $maxDays = 0;
        }

        $allowedQuickDays = array_values(array_filter([5, 10], function ($days) use ($maxDays) {
            return $days <= $maxDays;
        }));

        // When only a short window remains (e.g. max 2 days), still offer a quick button.
        if (empty($allowedQuickDays) && $maxDays > 0) {
            $allowedQuickDays = [(int) $maxDays];
        }

        return [
            'delivery_date' => $delivery ? $delivery->toDateString() : null,
            'window_end' => $windowEnd ? $windowEnd->toDateString() : null,
            'past_delivery' => $pastThirtyWindow,
            'past_thirty_after_delivery' => $pastThirtyWindow,
            'max_days' => (int) $maxDays,
            'max_date' => $maxDate->toDateString(),
            'allowed_quick_days' => $allowedQuickDays,
        ];
    }

    /**
     * Customer-facing order number(s): us_customer_order.order_no, not the DB id.
     *
     * @return list<string>
     */
    public function displayOrderNumbers(InvoicePaymentChase $chase): array
    {
        $orders = collect();

        $invoice = $chase->invoice;
        if ($invoice && $invoice->relationLoaded('orders') && $invoice->orders->isNotEmpty()) {
            $orders = $invoice->orders;
        } else {
            $order = $chase->relationLoaded('order') ? $chase->order : null;
            if (!$order && $chase->order_id) {
                $order = UsCustomerOrder::find($chase->order_id);
            }
            if ($order) {
                $orders = collect([$order]);
            } elseif ($invoice) {
                $orders = $invoice->orders()->orderBy('id')->get();
            }
        }

        $nums = $orders->map(function ($order) {
            $refId = $order->ref_order_id ?? null;
            if ($refId !== null && $refId !== '') {
                return (string) $refId;
            }
            $orderRef = $order->order_ref ?? null;
            if ($orderRef !== null && $orderRef !== '') {
                return (string) $orderRef;
            }
            return null;
        })->filter()->unique()->values()->all();

        if (empty($nums) && $chase->order_id) {
            return [(string) $chase->order_id];
        }

        return $nums;
    }

    public function formatOrderNos(InvoicePaymentChase $chase): string
    {
        return implode(', ', $this->displayOrderNumbers($chase));
    }

    public function getDeliveryDate(InvoicePaymentChase $chase): ?Carbon
    {
        $order = $chase->relationLoaded('order') ? $chase->order : null;
        if (!$order && $chase->order_id) {
            $order = UsCustomerOrder::find($chase->order_id);
        }

        if ($order && !empty($order->delivery_date)) {
            try {
                return Carbon::parse($order->delivery_date)->startOfDay();
            } catch (\Throwable $e) {
                // fall through
            }
        }

        if (!$chase->order_id) {
            return null;
        }

        $packingIds = UsOrderPackingListOrder::where('order_id', $chase->order_id)->pluck('packing_list_id');
        if ($packingIds->isEmpty()) {
            return null;
        }

        $deliveryDate = UsShipmentTracking::forPackingLists($packingIds->all())
            ->where('status', 3)
            ->whereNotNull('delivery_date')
            ->max('delivery_date');

        if (!$deliveryDate) {
            return null;
        }

        try {
            return Carbon::parse($deliveryDate)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * UI label for order delivery: Delivered / Partial / Shipped (never "In Transit").
     * ship_status: 1=partial, 2=complete ship, 3=delivered
     * Future delivery_date is NOT treated as delivered.
     *
     * @return array{key:string,label:string}
     */
    public function getOrderDeliveryStatus(InvoicePaymentChase $chase): array
    {
        $order = $chase->relationLoaded('order') ? $chase->order : null;
        if (!$order && $chase->order_id) {
            $order = UsCustomerOrder::find($chase->order_id);
        }

        $shipStatus = (int) optional($order)->ship_status;
        $today = Carbon::today()->startOfDay();
        $deliveryDate = $this->getDeliveryDate($chase);

        // Scheduled / future delivery date → not delivered yet
        if ($deliveryDate && $deliveryDate->gt($today)) {
            if ($shipStatus === 1) {
                return ['key' => 'partial', 'label' => 'Partial'];
            }
            return ['key' => 'shipped', 'label' => 'Shipped'];
        }

        // Past or today delivery date → delivered
        if ($deliveryDate && !$deliveryDate->gt($today)) {
            return ['key' => 'delivered', 'label' => 'Delivered'];
        }

        if ($order && (!empty($order->is_delivered) || $shipStatus === 3)) {
            return ['key' => 'delivered', 'label' => 'Delivered'];
        }

        if ($shipStatus === 1) {
            return ['key' => 'partial', 'label' => 'Partial'];
        }

        // Complete shipped / unknown — show Shipped, never "In Transit"
        return ['key' => 'shipped', 'label' => 'Shipped'];
    }

    /**
     * True only when delivery has actually happened (date today/past, or explicit delivered flag without future date).
     */
    public function isActuallyDelivered(InvoicePaymentChase $chase): bool
    {
        return ($this->getOrderDeliveryStatus($chase)['key'] ?? '') === 'delivered';
    }

    /**
     * Sales snooze: ask again tomorrow.
     */
    public function snoozeUntilTomorrow(InvoicePaymentChase $chase, $user = null, ?string $note = null): InvoicePaymentChase
    {
        $chase->next_ask_at = Carbon::tomorrow()->toDateString();
        $chase->unanswered_chase_count = 0;
        if ($chase->status === InvoicePaymentChase::STATUS_ESCALATED) {
            $chase->status = InvoicePaymentChase::STATUS_OPEN;
        }
        if ($note !== null && $note !== '') {
            $chase->last_sales_note = $note;
        }
        $chase->save();

        $this->log($chase, 'snoozed', [
            'next_ask_at' => $chase->next_ask_at->toDateString(),
            'note' => $note,
        ], $user ? $user->id : null);

        return $chase->fresh();
    }

    /**
     * Close open chase cases when invoice is fully paid.
     */
    public function closeIfPaid(int $invoiceId): int
    {
        $invoice = Invoice::with('customer_payment_status_detail')->find($invoiceId);
        if (!$invoice) {
            return 0;
        }

        if ($invoice->payment_status != 2 && $this->remainingBalance($invoice) > 0) {
            return 0;
        }

        $closed = 0;
        $chases = InvoicePaymentChase::query()
            ->where('invoice_id', $invoiceId)
            ->active()
            ->get();

        foreach ($chases as $chase) {
            $this->closeChase($chase, 'paid');
            $closed++;
        }

        return $closed;
    }

    public function remainingBalance(Invoice $invoice): float
    {
        $paid = (float) $invoice->customer_payment_status_detail->sum('amount');
        return round((float) $invoice->total - $paid, 2);
    }

    /**
     * Customer payment term type = no_payment — do not chase.
     */
    public function isNoPaymentCustomer(Invoice $invoice): bool
    {
        $customer = $invoice->customer;
        if (!$customer) {
            return false;
        }

        $term = $customer->paymentTerm ?? PaymentTerm::find($customer->terms);
        if ($term) {
            return $term->isNoPayment();
        }

        return (int) $customer->terms === 1;
    }

    /**
     * Internal / test customers that should never be chased.
     */
    public function isExcludedCustomer(Invoice $invoice): bool
    {
        $customer = $invoice->customer;
        if (!$customer) {
            return false;
        }

        $names = array_filter([
            strtolower(trim((string) $customer->company_name)),
            strtolower(trim((string) $customer->name)),
        ]);

        foreach ($names as $name) {
            if (in_array($name, self::EXCLUDED_CUSTOMER_NAMES, true)) {
                return true;
            }
        }

        return false;
    }

    public function isInvoiceAfterCutoff(Invoice $invoice): bool
    {
        if (empty($invoice->date)) {
            return false;
        }

        return Carbon::parse($invoice->date)->toDateString() >= self::MIN_INVOICE_DATE;
    }

    public function applyExcludedCustomerFilter($customerQuery): void
    {
        $excluded = self::EXCLUDED_CUSTOMER_NAMES;
        $customerQuery->where(function ($q) use ($excluded) {
            foreach ($excluded as $name) {
                $q->whereRaw('LOWER(TRIM(COALESCE(company_name, ""))) != ?', [$name])
                    ->whereRaw('LOWER(TRIM(COALESCE(name, ""))) != ?', [$name]);
            }
        });
    }

    protected function closeChase(InvoicePaymentChase $chase, string $reason, $user = null, array $meta = []): void
    {
        $chase->status = InvoicePaymentChase::STATUS_CLOSED;
        $chase->closed_at = Carbon::now();
        $chase->close_reason = $reason;
        $chase->save();

        $this->log($chase, 'closed', array_merge(['close_reason' => $reason], $meta), $user ? $user->id : null);
    }

    /**
     * Build and send one consolidated report per sale rep.
     */
    public function sendSaleRepReport(array $group): bool
    {
        $customers = $group['customers'] ?? [];
        if (empty($customers)) {
            return false;
        }

        $message = $this->buildSaleRepReportMessage($group);
        $email = $this->resolveCliqEmailForSaleRep(
            (int) ($group['sale_rep_id'] ?? 0),
            $group['sale_rep_email'] ?? null
        );

        if (!$email) {
            Log::warning('PaymentChase report skipped: no recipient email', [
                'sale_rep_id' => $group['sale_rep_id'] ?? null,
            ]);
            return false;
        }

        try {
            zohoCliqSendTextMessage($email, $message);
            return true;
        } catch (\Throwable $e) {
            Log::error('PaymentChase report Cliq failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function buildSaleRepReportMessage(array $group): string
    {
        $customers = $group['customers'] ?? [];
        $link = url('/admin/payment-chases');
        $saleRepName = $group['sale_rep_name'] ?? 'Unassigned';
        $date = Carbon::today()->format('d M Y');
        $grandTotal = 0.0;
        $customerCount = count($customers);
        $invoiceCount = 0;
        $escalatedCount = 0;

        foreach ($customers as $customer) {
            $grandTotal += round((float) ($customer['total_outstanding'] ?? 0), 2);
            foreach ($customer['invoices'] ?? [] as $inv) {
                $invoiceCount++;
                if (!empty($inv['escalated'])) {
                    $escalatedCount++;
                }
            }
        }

        $divider = "──────────────────────";
        $lines = [];

        $lines[] = $divider;
        $lines[] = "💰 *PAYMENT CHASE REPORT*";
        $lines[] = $divider;
        $lines[] = "Sale Rep: *{$saleRepName}*";
        $lines[] = "Date: *{$date}*";
        $lines[] = "Customers: *{$customerCount}* | Invoices: *{$invoiceCount}*";
        if ($escalatedCount > 0) {
            $lines[] = "No response: *{$escalatedCount}* 🚨";
        }
        $lines[] = "Total Due: *\$" . number_format($grandTotal, 2) . "*";
        $lines[] = $divider;

        $i = 1;
        foreach ($customers as $customer) {
            $custTotal = round((float) ($customer['total_outstanding'] ?? 0), 2);
            $invList = $customer['invoices'] ?? [];

            $lines[] = "*{$i}) {$customer['name']}*";
            $lines[] = "Outstanding: *\$" . number_format($custTotal, 2) . "*";

            $j = 1;
            foreach ($invList as $inv) {
                $invTotal = (float) ($inv['invoice_total'] ?? 0);
                $due = (float) ($inv['remaining'] ?? 0);
                $paid = max(0, round($invTotal - $due, 2));
                $order = !empty($inv['order_no'])
                    ? "#{$inv['order_no']}"
                    : (!empty($inv['order_id']) ? "#{$inv['order_id']}" : "N/A");
                $tag = !empty($inv['escalated']) ? " 🚨" : "";

                $lines[] = "{$j}. *{$inv['inv_ref']}*{$tag} | Order {$order}";
                $lines[] = "Amt \$" . number_format($invTotal, 2)
                    . " | Paid \$" . number_format($paid, 2)
                    . " | Due *\$" . number_format($due, 2) . "*";
                $j++;
            }

            $lines[] = $divider;
            $i++;
        }

        $lines[] = "📊 *SUMMARY*: {$customerCount} customer(s), {$invoiceCount} invoice(s)";
        $lines[] = "Total Outstanding: *\$" . number_format($grandTotal, 2) . "*";
        $lines[] = "✅ Set promise: {$link}";

        return implode("\n", $lines);
    }

    /**
     * One daily Cliq channel report: compact summary + CSV detail (once).
     */
    public function sendDailyChannelReport(): bool
    {
        if ($this->isTexasWeekend()) {
            Log::info('PaymentChase channel report skipped: Saturday/Sunday holiday');

            return true;
        }
        $groups = $this->buildDailyChannelPendingGroups();
        $csv = $this->buildDailyChannelCsv($groups);
        $fileName = 'payment-chase-pending-' . Carbon::today()->format('Y-m-d') . '.csv';
        $csvUrl = $this->publishDailyChannelCsv($csv, $fileName);
        $message = $this->buildDailyChannelReportMessage($groups, $csvUrl);

        $textOk = $this->sendCliqChannelMessage($message);
        $whatsAppOk = $this->sendWhatsAppGroupMessage($message);
        $fileOk = $this->sendCliqChannelFile($csv, $fileName, $csvUrl);

        if (!$textOk) {
            Log::error('PaymentChase daily channel report failed', [
                'chars' => strlen($message),
                'channel_id' => self::CLIQ_CHANNEL_ID,
            ]);
        }
        if (!$fileOk) {
            Log::error('PaymentChase daily channel CSV failed', [
                'channel_id' => self::CLIQ_CHANNEL_ID,
                'file_name' => $fileName,
            ]);
        }

        Log::info('PaymentChase daily channel report sent', [
            'channel_id' => self::CLIQ_CHANNEL_ID,
            'sale_reps' => count($groups),
            'chars' => strlen($message),
            'text_ok' => $textOk,
            'csv_ok' => $fileOk,
            'csv_url' => $csvUrl,
            'whatsapp_ok' => $whatsAppOk,
        ]);

        return $textOk;
    }

    /**
     * Active chase outstanding grouped by sale rep, then customer.
     */
    public function buildDailyChannelPendingGroups(): array
    {
        $chases = InvoicePaymentChase::query()
            ->active()
            ->whereHas('invoice', function ($q) {
                $q->where('date', '>=', self::MIN_INVOICE_DATE);
            })
            ->with(['invoice.customer_payment_status_detail', 'invoice.customer', 'invoice.orders', 'order', 'saleRep'])
            ->get();

        $byRep = [];

        foreach ($chases as $chase) {
            $invoice = $chase->invoice;
            if (!$invoice) {
                continue;
            }
            if ($this->isNoPaymentCustomer($invoice) || $this->isExcludedCustomer($invoice)) {
                continue;
            }
            if (!$this->isInvoiceAfterCutoff($invoice)) {
                continue;
            }

            $remaining = $this->remainingBalance($invoice);
            if ($remaining <= 0) {
                continue;
            }

            $saleRepId = (int) ($chase->sale_rep_id ?: $invoice->sale_rep ?: 0);
            $saleRepName = optional($chase->saleRep)->name
                ?: optional($invoice->sale_person_name)->name
                ?: ($invoice->sale_person ?: 'Unassigned');
            $customer = $invoice->customer;
            $customerKey = $customer ? ('c' . $customer->id) : ('inv' . $invoice->id);
            $customerName = optional($customer)->company_name
                ?: optional($customer)->name
                ?: 'N/A';

            if (!isset($byRep[$saleRepId])) {
                $byRep[$saleRepId] = [
                    'sale_rep_id' => $saleRepId,
                    'sale_rep_name' => $saleRepName,
                    'total_outstanding' => 0.0,
                    'invoice_count' => 0,
                    'customers' => [],
                ];
            }

            if (!isset($byRep[$saleRepId]['customers'][$customerKey])) {
                $byRep[$saleRepId]['customers'][$customerKey] = [
                    'name' => $customerName,
                    'total_outstanding' => 0.0,
                    'invoice_count' => 0,
                    'invoices' => [],
                ];
            }

            $byRep[$saleRepId]['total_outstanding'] += $remaining;
            $byRep[$saleRepId]['invoice_count']++;
            $byRep[$saleRepId]['customers'][$customerKey]['total_outstanding'] += $remaining;
            $byRep[$saleRepId]['customers'][$customerKey]['invoice_count']++;
            $byRep[$saleRepId]['customers'][$customerKey]['invoices'][] = [
                'inv_ref' => $invoice->inv_ref ?? ('INV-' . $invoice->id),
                'order_id' => $chase->order_id,
                'order_no' => $this->formatOrderNos($chase),
                'remaining' => $remaining,
                'invoice_total' => (float) $invoice->total,
                'status' => $chase->status,
                'escalated' => $chase->status === InvoicePaymentChase::STATUS_ESCALATED,
            ];
        }

        $groups = [];
        foreach ($byRep as $group) {
            $customers = array_values($group['customers']);
            usort($customers, function ($a, $b) {
                return $b['total_outstanding'] <=> $a['total_outstanding'];
            });
            foreach ($customers as &$customer) {
                $customer['total_outstanding'] = round((float) $customer['total_outstanding'], 2);
            }
            unset($customer);

            $group['customers'] = $customers;
            $group['total_outstanding'] = round((float) $group['total_outstanding'], 2);
            $group['customer_count'] = count($customers);
            $groups[] = $group;
        }

        usort($groups, function ($a, $b) {
            return $b['total_outstanding'] <=> $a['total_outstanding'];
        });

        return $groups;
    }

    /**
     * Compact channel summary (sale-rep → customer totals). Invoice rows go in CSV.
     */
    public function buildDailyChannelReportMessage(array $groups, ?string $csvUrl = null): string
    {
        $divider = "──────────────────────";
        $date = Carbon::today()->format('d M Y');
        $grandTotal = 0.0;
        $invoiceCount = 0;
        $customerCount = 0;

        foreach ($groups as $group) {
            $grandTotal += (float) $group['total_outstanding'];
            $invoiceCount += (int) $group['invoice_count'];
            $customerCount += (int) ($group['customer_count'] ?? count($group['customers'] ?? []));
        }

        $lines = [];
        $lines[] = "💰 *PAYMENT CHASE — DAILY PENDING*";
        $lines[] = $divider;
        $lines[] = "Date: *{$date}*";
        $lines[] = "Sale Reps: *" . count($groups) . "*";
        $lines[] = "Customers: *{$customerCount}* | Invoices: *{$invoiceCount}*";
        $lines[] = "Total Pending: *\$" . number_format($grandTotal, 2) . "*";
        $lines[] = $divider;

        if (empty($groups)) {
            $lines[] = "No pending payment chases.";
            $lines[] = $divider;
            return implode("\n", $lines);
        }

        $i = 1;
        foreach ($groups as $group) {
            $lines[] = "{$i}) *{$group['sale_rep_name']}*";
            $lines[] = "Pending: *\$" . number_format((float) $group['total_outstanding'], 2) . "*"
                . " | Customers: {$group['customer_count']}"
                . " | Invoices: {$group['invoice_count']}";

            foreach ($group['customers'] as $customer) {
                $lines[] = "• {$customer['name']} — *\$"
                    . number_format((float) $customer['total_outstanding'], 2)
                    . "* ({$customer['invoice_count']} inv)";
            }

            $lines[] = $divider;
            $i++;
        }

        if ($csvUrl) {
            $lines[] = "📎 CSV: " . $csvUrl;
        }

        return implode("\n", $lines);
    }

    public function publishDailyChannelCsv(string $csv, string $fileName): ?string
    {
        $dir = storage_path('app/payment-chase');
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            Log::error('PaymentChase CSV storage folder create failed', ['dir' => $dir]);
            return null;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $fileName;
        if (file_put_contents($path, $csv) === false) {
            Log::error('PaymentChase CSV write failed', ['path' => $path]);
            return null;
        }

        $publicDir = public_path('payment-chase');
        if (is_dir($publicDir)) {
            $publicFile = $publicDir . DIRECTORY_SEPARATOR . $fileName;
            if (is_file($publicFile)) {
                @unlink($publicFile);
            }
        }

        return rtrim((string) config('app.url'), '/') . '/payment-chase/' . rawurlencode($fileName);
    }

    public function buildDailyChannelCsv(array $groups): string
    {
        $fh = fopen('php://temp', 'r+');
        fprintf($fh, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($fh, [
            'Sale Rep',
            'Customer',
            'Invoice',
            'Order',
            'Invoice Amount',
            'Paid',
            'Due',
        ]);

        foreach ($groups as $group) {
            $saleRep = $group['sale_rep_name'] ?? 'Unassigned';
            foreach ($group['customers'] ?? [] as $customer) {
                $customerName = $customer['name'] ?? 'N/A';
                foreach ($customer['invoices'] ?? [] as $inv) {
                    $invTotal = (float) ($inv['invoice_total'] ?? 0);
                    $due = (float) ($inv['remaining'] ?? 0);
                    $paid = max(0, round($invTotal - $due, 2));
                    fputcsv($fh, [
                        $saleRep,
                        $customerName,
                        $inv['inv_ref'] ?? '',
                        $inv['order_no'] ?? ($inv['order_id'] ?? ''),
                        number_format($invTotal, 2, '.', ''),
                        number_format($paid, 2, '.', ''),
                        number_format($due, 2, '.', ''),
                    ]);
                }
            }
        }

        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv === false ? '' : $csv;
    }

    protected function sendCliqChannelMessage(string $message): bool
    {
        $channelId = trim((string) self::CLIQ_CHANNEL_ID);
        if ($channelId === '') {
            Log::warning('PaymentChase Cliq skipped: CLIQ_CHANNEL_ID is empty');
            return false;
        }

        try {
            $payload = json_encode([
                'channelId' => $channelId,
                'message' => $message,
            ]);

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => 'https://zoho-chat-node-t3qv.vercel.app/api/send-channel-message',
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($payload),
                ],
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($errno) {
                Log::error('PaymentChase channel Cliq curl error', [
                    'channel_id' => $channelId,
                    'errno' => $errno,
                    'error' => $error,
                ]);
                return false;
            }

            $apiOk = false;
            if (is_string($body) && $body !== '') {
                $decoded = json_decode($body, true);
                if (is_array($decoded) && array_key_exists('success', $decoded)) {
                    $apiOk = (bool) $decoded['success'];
                } else {
                    $apiOk = $status >= 200 && $status < 300;
                }
            } else {
                $apiOk = $status >= 200 && $status < 300;
            }

            Log::info('PaymentChase channel Cliq response', [
                'channel_id' => $channelId,
                'http_status' => $status,
                'api_ok' => $apiOk,
                'chars' => strlen($message),
                'body' => is_string($body) ? substr($body, 0, 500) : null,
            ]);

            return $apiOk;
        } catch (\Throwable $e) {
            Log::error('PaymentChase channel Cliq failed: ' . $e->getMessage(), [
                'channel_id' => $channelId,
            ]);
            return false;
        }
    }

    protected function sendCliqChannelFile(string $csv, string $fileName, ?string $fileUrl = null): bool
    {
        $channelId = trim((string) self::CLIQ_CHANNEL_ID);
        if ($channelId === '' || $csv === '') {
            Log::warning('PaymentChase Cliq CSV skipped: missing channel or file');
            return false;
        }

        if ($fileUrl && $this->postCliqChannelFileUrl($channelId, $fileUrl, $fileName)) {
            return true;
        }

        $temp = tempnam(sys_get_temp_dir(), 'pcchase_');
        if ($temp === false) {
            return (bool) $fileUrl;
        }
        $tempCsv = $temp . '.csv';
        @rename($temp, $tempCsv);
        file_put_contents($tempCsv, $csv);

        try {
            if ($this->postCliqChannelFileMultipart($channelId, $tempCsv, $fileName)) {
                return true;
            }

            return $this->postCliqChannelFileZoho($channelId, $tempCsv, $fileName, 'Payment chase pending CSV');
        } finally {
            if (is_file($tempCsv)) {
                @unlink($tempCsv);
            }
        }
    }

    protected function postCliqChannelFileUrl(string $channelId, string $fileUrl, string $fileName): bool
    {
        $payload = json_encode([
            'channelId' => $channelId,
            'message' => 'Payment chase pending CSV: ' . $fileName,
            'fileUrl' => $fileUrl,
            'fileName' => $fileName,
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => 'https://zoho-chat-node-t3qv.vercel.app/api/send-channel-message',
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload),
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $apiOk = !$errno && $status >= 200 && $status < 300;
        if (is_string($body) && $body !== '') {
            $decoded = json_decode($body, true);
            if (is_array($decoded) && array_key_exists('success', $decoded)) {
                $apiOk = (bool) $decoded['success'];
            }
        }

        Log::info('PaymentChase channel CSV fileUrl response', [
            'channel_id' => $channelId,
            'http_status' => $status,
            'api_ok' => $apiOk,
            'file_url' => $fileUrl,
            'body' => is_string($body) ? substr($body, 0, 500) : null,
        ]);

        return $apiOk;
    }

    protected function postCliqChannelFileMultipart(string $channelId, string $path, string $fileName): bool
    {
        $ch = curl_init();
        $post = [
            'channelId' => $channelId,
            'message' => 'Payment chase pending CSV',
            'file' => new \CURLFile($path, 'text/csv', $fileName),
        ];
        curl_setopt_array($ch, [
            CURLOPT_URL => 'https://zoho-chat-node-t3qv.vercel.app/api/send-channel-message',
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $apiOk = false;
        if (!$errno && is_string($body) && $body !== '') {
            $decoded = json_decode($body, true);
            if (is_array($decoded) && array_key_exists('success', $decoded)) {
                $apiOk = (bool) $decoded['success'];
            } else {
                $apiOk = $status >= 200 && $status < 300;
            }
        } elseif (!$errno) {
            $apiOk = $status >= 200 && $status < 300;
        }

        Log::info('PaymentChase channel CSV multipart response', [
            'channel_id' => $channelId,
            'http_status' => $status,
            'api_ok' => $apiOk,
            'errno' => $errno,
            'error' => $error ?: null,
            'body' => is_string($body) ? substr($body, 0, 500) : null,
        ]);

        return $apiOk;
    }

    protected function postCliqChannelFileZoho(string $channelId, string $path, string $fileName, string $comment): bool
    {
        try {
            $tokenResponse = (new \App\Services\Zoho\ZohoAuthService())->getAccessToken();
            $token = $tokenResponse['token'] ?? null;
            if (!$token) {
                Log::warning('PaymentChase channel CSV Zoho skipped: no access token');
                return false;
            }

            $ch = curl_init();
            $post = [
                'file' => new \CURLFile($path, 'text/csv', $fileName),
                'comments' => json_encode([$comment]),
            ];
            curl_setopt_array($ch, [
                CURLOPT_URL => "https://cliq.zoho.com/api/v2/channelsbyuniqueid/{$channelId}/files",
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $post,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    "Authorization: Zoho-oauthtoken {$token}",
                ],
                CURLOPT_TIMEOUT => 60,
                CURLOPT_CONNECTTIMEOUT => 10,
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $ok = !$errno && ($status === 204 || ($status >= 200 && $status < 300));

            Log::info('PaymentChase channel CSV Zoho response', [
                'channel_id' => $channelId,
                'http_status' => $status,
                'ok' => $ok,
                'errno' => $errno,
                'error' => $error ?: null,
                'body' => is_string($body) ? substr($body, 0, 500) : null,
            ]);

            return $ok;
        } catch (\Throwable $e) {
            Log::error('PaymentChase channel CSV Zoho failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function sendWhatsAppGroupMessage(string $message): bool
    {
        if ((int) self::SEND_WHATSAPP !== 1) {
            Log::info('PaymentChase WhatsApp skipped: SEND_WHATSAPP is 0');
            return true;
        }

        $groupId = trim((string) self::WHATSAPP_GROUP_ID);
        if ($groupId === '') {
            Log::warning('PaymentChase WhatsApp skipped: WHATSAPP_GROUP_ID is empty');
            return false;
        }

        $message = trim($message) . "\n" . Carbon::now()->format('H:i:s');
        $chunks = $this->splitWhatsAppChunks($message);
        $allOk = true;

        try {
            foreach ($chunks as $index => $chunk) {
                if ($index > 0) {
                    usleep(500000);
                }

                $result = app(WhatsAppAdapter::class)->send([
                    'type' => WhatsAppAdapter::TYPE_TEXT,
                    'target' => WhatsAppAdapter::TARGET_GROUP,
                    'group_id' => $groupId,
                    'message' => $chunk,
                    'source' => 'payment-chase',
                ]);
                $ok = !empty($result['ok']);

                if (!$ok) {
                    usleep(800000);
                    $retryChunk = $chunk . "\n.";
                    $result = app(WhatsAppAdapter::class)->send([
                        'type' => WhatsAppAdapter::TYPE_TEXT,
                        'target' => WhatsAppAdapter::TARGET_GROUP,
                        'group_id' => $groupId,
                        'message' => $retryChunk,
                        'source' => 'payment-chase',
                    ]);
                    $ok = !empty($result['ok']);
                }

                Log::info('PaymentChase WhatsApp group response', [
                    'group_id' => $groupId,
                    'ok' => $ok,
                    'chunk' => $index + 1,
                    'total_chunks' => count($chunks),
                    'chars' => strlen($chunk),
                    'api_message' => $result['message'] ?? null,
                    'api_response' => isset($result['response']) ? substr(json_encode($result['response']), 0, 400) : null,
                ]);

                if (!$ok) {
                    $allOk = false;
                }
            }

            return $allOk;
        } catch (\Throwable $e) {
            Log::error('PaymentChase WhatsApp failed: ' . $e->getMessage(), [
                'group_id' => $groupId,
            ]);
            return false;
        }
    }

    /**
     * @return string[]
     */
    protected function splitWhatsAppChunks(string $message): array
    {
        $max = 3500;
        if (strlen($message) <= $max) {
            return [$message];
        }

        $parts = preg_split("/\n(?=\d+\) \*)/", $message) ?: [$message];
        $chunks = [];
        $current = '';

        foreach ($parts as $part) {
            $candidate = $current === '' ? $part : $current . "\n" . $part;
            if (strlen($candidate) > $max && $current !== '') {
                $chunks[] = $current;
                $current = $part;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * PAYMENT_CHASE_CLIQ_TO_SALE_REP=1 → that sale rep's email
     * PAYMENT_CHASE_CLIQ_TO_SALE_REP=0 → static mikezane email
     */
    protected function resolveCliqEmailForSaleRep(int $saleRepId, ?string $saleRepEmail = null): ?string
    {
        $toSaleRep = (int) env('PAYMENT_CHASE_CLIQ_TO_SALE_REP', 0) === 1;

        if ($toSaleRep) {
            $email = $saleRepEmail;
            if (!$email && $saleRepId > 0) {
                $email = optional(User::find($saleRepId))->email;
            }
            if ($email) {
                return $email;
            }
        }

        return env('PAYMENT_CHASE_CLIQ_STATIC_EMAIL', self::CLIQ_NOTIFY_EMAIL);
    }

    /**
     * Sync open cases then send Monday summary to manager (sale-rep pending totals).
     */
    public function sendWeeklyManagerSummary(): array
    {
        $synced = $this->syncOpenCases();
        $rows = $this->buildSaleRepPendingSummaryRows();
        $sent = $this->dispatchWeeklySummaryMessage($rows);

        return [
            'synced' => $synced,
            'sale_reps' => count($rows),
            'sent' => $sent,
            'total_outstanding' => array_sum(array_column($rows, 'total_outstanding')),
        ];
    }

    /**
     * Active chase outstanding grouped by sale rep (invoices from Jan 2026 onwards).
     */
    public function buildSaleRepPendingSummaryRows(): array
    {
        $fromDate = '2026-01-01';

        $chases = InvoicePaymentChase::query()
            ->active()
            ->whereHas('invoice', function ($q) use ($fromDate) {
                $q->where('date', '>=', $fromDate);
            })
            ->with(['invoice.customer_payment_status_detail', 'invoice.customer', 'invoice.orders', 'order', 'saleRep'])
            ->get();

        $byRep = [];

        foreach ($chases as $chase) {
            $invoice = $chase->invoice;
            if (!$invoice) {
                continue;
            }
            if ($this->isNoPaymentCustomer($invoice) || $this->isExcludedCustomer($invoice)) {
                continue;
            }
            if (empty($invoice->date) || Carbon::parse($invoice->date)->toDateString() < $fromDate) {
                continue;
            }

            $remaining = $this->remainingBalance($invoice);
            if ($remaining <= 0) {
                continue;
            }

            $saleRepId = (int) ($chase->sale_rep_id ?: $invoice->sale_rep ?: 0);
            $saleRepName = optional($chase->saleRep)->name
                ?: optional($invoice->sale_person_name)->name
                ?: ($invoice->sale_person ?: 'Unassigned');

            if (!isset($byRep[$saleRepId])) {
                $byRep[$saleRepId] = [
                    'sale_rep_id' => $saleRepId,
                    'sale_rep_name' => $saleRepName,
                    'total_outstanding' => 0.0,
                    'invoice_count' => 0,
                    'customer_ids' => [],
                ];
            }

            $byRep[$saleRepId]['total_outstanding'] += $remaining;
            $byRep[$saleRepId]['invoice_count']++;
            $customerId = optional($invoice->customer)->id;
            if ($customerId) {
                $byRep[$saleRepId]['customer_ids'][$customerId] = true;
            }
        }

        $rows = [];
        foreach ($byRep as $row) {
            $row['total_outstanding'] = round((float) $row['total_outstanding'], 2);
            $row['customer_count'] = count($row['customer_ids']);
            unset($row['customer_ids']);
            $rows[] = $row;
        }

        usort($rows, function ($a, $b) {
            return $b['total_outstanding'] <=> $a['total_outstanding'];
        });

        return $rows;
    }

    public function dispatchWeeklySummaryMessage(array $rows): bool
    {
        $email = env('PAYMENT_CHASE_WEEKLY_EMAIL', self::WEEKLY_SUMMARY_EMAIL);
        $message = $this->buildWeeklyManagerSummaryMessage($rows);

        try {
            zohoCliqSendTextMessage($email, $message);
            return true;
        } catch (\Throwable $e) {
            Log::error('PaymentChase weekly summary Cliq failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function buildWeeklyManagerSummaryMessage(array $rows): string
    {
        $divider = "──────────────────────";
        $date = Carbon::today()->format('d M Y');
        $grandTotal = 0.0;
        $invoiceCount = 0;
        $customerCount = 0;

        foreach ($rows as $row) {
            $grandTotal += (float) $row['total_outstanding'];
            $invoiceCount += (int) $row['invoice_count'];
            $customerCount += (int) $row['customer_count'];
        }

        $lines = [];
        $lines[] = $divider;
        $lines[] = "📊 *WEEKLY PAYMENT PENDING*";
        $lines[] = $divider;
        $lines[] = "Date: *{$date}*";
        $lines[] = "Period: *From Jan 2026*";
        $lines[] = "Sale Reps: *" . count($rows) . "*";
        $lines[] = "Customers: *{$customerCount}* | Invoices: *{$invoiceCount}*";
        $lines[] = "Total Pending: *\$" . number_format($grandTotal, 2) . "*";
        $lines[] = $divider;

        if (empty($rows)) {
            $lines[] = "No pending payment chases.";
            $lines[] = $divider;
            return implode("\n", $lines);
        }

        $i = 1;
        foreach ($rows as $row) {
            $lines[] = "{$i}. *{$row['sale_rep_name']}*";
            $lines[] = "Pending: *\$" . number_format((float) $row['total_outstanding'], 2) . "*"
                . " | Customers: {$row['customer_count']}"
                . " | Invoices: {$row['invoice_count']}";
            $i++;
        }

        $lines[] = $divider;
        $lines[] = "Total Pending: *\$" . number_format($grandTotal, 2) . "*";
        $lines[] = "Details: " . url('/admin/payment-chases');

        return implode("\n", $lines);
    }

    protected function log(InvoicePaymentChase $chase, string $action, array $meta = [], ?int $userId = null): void
    {
        InvoicePaymentChaseLog::create([
            'chase_id' => $chase->id,
            'action' => $action,
            'meta' => $meta,
            'user_id' => $userId,
        ]);
    }
}
