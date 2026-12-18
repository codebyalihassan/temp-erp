<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoicePaymentChase;
use App\Models\InvoicePaymentChaseLog;
use App\PaymentTerm;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI Payment Recovery Agent — replies to sale reps using full system context.
 */
class PaymentChaseReasonAiService
{
    public function review(InvoicePaymentChase $chase, string $note, PaymentChaseService $chaseService): array
    {
        $note = trim($note);
        $context = $this->buildRecoveryContext($chase, $note, $chaseService);

        // Hard safety first (delivery/payment contradictions).
        $local = $this->reviewHardRules($context);
        if ($local !== null) {
            return $this->finalize($local, $context);
        }

        $groq = $this->reviewWithGroq($context);
        if ($groq !== null
            && !$this->isUnsafeReply($groq, $context)
            && !$this->isVagueReply($groq, $context)
            && !$this->inventsUnauthorizedPlan((string) ($groq['message'] ?? ''), (string) $context['note'])
        ) {
            return $this->finalize($groq, $context);
        }

        return $this->finalize($this->localRecoveryReply($context), $context);
    }

    /**
     * Compact but complete recovery context from ERP data + sale-rep note.
     */
    public function buildRecoveryContext(InvoicePaymentChase $chase, string $note, PaymentChaseService $chaseService): array
    {
        $chase->loadMissing([
            'invoice.customer.paymentTerm',
            'invoice.customer_payment_status_detail',
            'order',
            'saleRep',
            'logs',
        ]);

        $invoice = $chase->invoice;
        $customer = optional($invoice)->customer;
        $order = $chase->order;
        $delivery = $chaseService->getOrderDeliveryStatus($chase);
        $deliveryDate = $chaseService->getDeliveryDate($chase);
        $today = Carbon::today()->startOfDay();
        $isFutureDelivery = $deliveryDate && $deliveryDate->gt($today);
        $isDelivered = ($delivery['key'] ?? '') === 'delivered' && !$isFutureDelivery;
        $remaining = $invoice ? $chaseService->remainingBalance($invoice) : null;
        $paid = $invoice
            ? (float) $invoice->customer_payment_status_detail->sum('amount')
            : 0.0;
        $total = $invoice ? (float) $invoice->total : 0.0;

        $term = null;
        if ($customer) {
            $term = $customer->paymentTerm ?? PaymentTerm::withTrashed()->find($customer->terms);
        }

        $hasCreditTerms = $term ? $term->hasDueDays() : false;
        $termLabel = $term
            ? trim(($term->name ?? '') . ($term->due_days ? " (Net {$term->due_days})" : ''))
            : 'Unknown';

        $productionStatus = $this->describeOrderProductionStatus($order);
        $paymentHistory = $this->customerPaymentHistorySummary($customer ? (int) $customer->id : null);
        $otherOpen = $this->customerOtherOpenBalances($customer ? (int) $customer->id : null, $invoice ? (int) $invoice->id : null);
        $history = $this->chaseHistorySummary($chase);

        return [
            'note' => $note,
            'customer' => optional($customer)->company_name ?? optional($customer)->name ?? 'Customer',
            'customer_id' => optional($customer)->id,
            'sale_rep' => optional($chase->saleRep)->name ?? 'Sale Rep',
            'invoice_ref' => $invoice->inv_ref ?? ('#' . $chase->invoice_id),
            'invoice_total' => $total,
            'invoice_paid' => $paid,
            'remaining' => $remaining,
            'outstanding_usd' => is_numeric($remaining) ? '$' . number_format((float) $remaining, 2) : null,
            'payment_term' => $termLabel,
            'payment_term_type' => $term->payment_type ?? null,
            'has_credit_terms' => $hasCreditTerms,
            'due_days' => $term->due_days ?? null,
            'order_id' => $chase->order_id ?: optional($order)->id,
            'order_production_status' => $productionStatus['label'],
            'order_in_production' => $productionStatus['in_production'],
            'delivery_key' => $isDelivered ? 'delivered' : ($delivery['key'] ?? 'shipped'),
            'delivery_label' => $isDelivered
                ? 'Delivered'
                : ($isFutureDelivery ? 'Scheduled' : ($delivery['label'] ?? 'Shipped')),
            'delivery_date' => $deliveryDate ? $deliveryDate->toDateString() : null,
            'is_future_delivery' => $isFutureDelivery,
            'is_delivered' => $isDelivered,
            'chase_status' => $chase->status,
            'unanswered_chase_count' => (int) $chase->unanswered_chase_count,
            'payment_history' => $paymentHistory,
            'other_open_balances' => $otherOpen,
            'chase_history' => $history,
        ];
    }

    protected function describeOrderProductionStatus($order): array
    {
        if (!$order) {
            return ['label' => 'Unknown', 'in_production' => false];
        }

        $newStatus = (int) ($order->new_status ?? -1);
        $shipStatus = (int) ($order->ship_status ?? 0);

        // new_status: 0 pending, 3 in production (common portal convention)
        if ($shipStatus > 0) {
            return ['label' => 'Shipped', 'in_production' => false];
        }
        if ($newStatus === 3) {
            return ['label' => 'In production', 'in_production' => true];
        }
        if ($newStatus === 0) {
            return ['label' => 'Pending production', 'in_production' => false];
        }

        return ['label' => 'Status code ' . $newStatus, 'in_production' => $newStatus === 3];
    }

    protected function customerPaymentHistorySummary(?int $customerId): array
    {
        if (!$customerId) {
            return [
                'paid_invoice_count' => 0,
                'avg_days_after_delivery' => null,
                'consistent_payer' => false,
                'summary' => 'No prior paid invoices found.',
            ];
        }

        $paidInvoices = Invoice::query()
            ->where('customer_id', $customerId)
            ->where(function ($q) {
                $q->where('payment_status', 2)
                    ->orWhereRaw(
                        '(SELECT COALESCE(SUM(amount),0) FROM us_customer_account_payment_status_detail d WHERE d.invoice_id = invoices.id AND d.deleted_at IS NULL) + 0.009 >= invoices.total'
                    );
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get(['id', 'date', 'total', 'created_at']);

        $lags = [];
        foreach ($paidInvoices as $inv) {
            $paidAt = DB::table('us_customer_account_payment_status_detail')
                ->where('invoice_id', $inv->id)
                ->whereNull('deleted_at')
                ->max('created_at');
            if (!$paidAt) {
                continue;
            }

            $deliveryQ = DB::table('us_order_packing_list_orders as plo');
            applyShipmentTrackingPackingJoin($deliveryQ, 'plo.packing_list_id', 't', 'inner');
            $deliveryAt = $deliveryQ
                ->join('us_customer_order as o', 'o.id', '=', 'plo.order_id')
                ->join('invoice_details as idt', 'idt.id', '=', 'o.invoice_detail_id')
                ->where('idt.invoice_id', $inv->id)
                ->where('t.status', 3)
                ->whereNotNull('t.delivery_date')
                ->max('t.delivery_date');

            if (!$deliveryAt) {
                continue;
            }

            try {
                $lags[] = Carbon::parse($deliveryAt)->startOfDay()
                    ->diffInDays(Carbon::parse($paidAt)->startOfDay(), false);
            } catch (\Throwable $e) {
                // skip bad dates
            }
        }

        $positiveLags = array_values(array_filter($lags, fn ($d) => $d >= 0));
        $avg = count($positiveLags) ? (int) round(array_sum($positiveLags) / count($positiveLags)) : null;
        $count = $paidInvoices->count();
        $consistent = $count >= 2 && $avg !== null && $avg <= 20;

        $summary = $count === 0
            ? 'No prior paid invoices found.'
            : (
                $avg !== null
                    ? "{$count} prior paid invoice(s); typically clears ~{$avg} day(s) after delivery."
                    : "{$count} prior paid invoice(s); delivery-to-pay lag unavailable."
            );

        return [
            'paid_invoice_count' => $count,
            'avg_days_after_delivery' => $avg,
            'consistent_payer' => $consistent,
            'summary' => $summary,
        ];
    }

    protected function customerOtherOpenBalances(?int $customerId, ?int $excludeInvoiceId): array
    {
        if (!$customerId) {
            return ['count' => 0, 'total_remaining' => 0, 'summary' => 'None'];
        }

        $rows = Invoice::query()
            ->where('customer_id', $customerId)
            ->when($excludeInvoiceId, fn ($q) => $q->where('id', '!=', $excludeInvoiceId))
            ->where(function ($q) {
                $q->whereNull('payment_status')->orWhere('payment_status', '!=', 2);
            })
            ->with('customer_payment_status_detail')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'date', 'total']);

        $open = [];
        $sum = 0.0;
        foreach ($rows as $inv) {
            $paid = (float) $inv->customer_payment_status_detail->sum('amount');
            $rem = round((float) $inv->total - $paid, 2);
            if ($rem <= 0.01) {
                continue;
            }
            $open[] = ($inv->inv_ref ?: ('#' . $inv->id)) . ' $' . number_format($rem, 2);
            $sum += $rem;
        }

        return [
            'count' => count($open),
            'total_remaining' => round($sum, 2),
            'summary' => empty($open) ? 'None' : implode('; ', $open),
        ];
    }

    protected function chaseHistorySummary(InvoicePaymentChase $chase): array
    {
        $logs = $chase->relationLoaded('logs')
            ? $chase->logs
            : InvoicePaymentChaseLog::where('chase_id', $chase->id)->orderByDesc('id')->limit(12)->get();

        $priorReasons = [];
        $priorAi = [];

        foreach ($logs as $log) {
            $meta = is_array($log->meta) ? $log->meta : [];
            if (in_array($log->action, ['reason_updated', 'ai_review'], true) && !empty($meta['note'])) {
                $priorReasons[] = trim((string) $meta['note']);
            }
            if ($log->action === 'ai_review' && !empty($meta['message'])) {
                $priorAi[] = trim((string) $meta['message']);
            }
            if (count($priorReasons) >= 5 && count($priorAi) >= 3) {
                break;
            }
        }

        $priorReasons = array_values(array_unique(array_filter($priorReasons)));
        // Drop the current note if it is the newest reason_updated duplicate.
        $priorReasons = array_values(array_filter($priorReasons, function ($r) use ($chase) {
            return strcasecmp($r, (string) $chase->last_sales_note) !== 0;
        }));

        return [
            'prior_sales_reasons' => array_slice($priorReasons, 0, 5),
            'prior_ai_replies' => array_slice(array_values(array_unique($priorAi)), 0, 3),
        ];
    }

    protected function finalize(array $result, array $context): array
    {
        if (empty($result['message'])) {
            $result['message'] = $this->localRecoveryReply($context)['message'];
        }

        $result['message'] = $this->normalizeCurrencyInMessage((string) $result['message'], $context);
        $result['message'] = $this->stripReplyPrefix($result['message']);
        $result['message'] = $this->rewriteEscalationLanguage($result['message']);
        $result['message'] = $this->applyCeoGuidance($result['message'], $context);
        $result['provider'] = $result['provider'] ?? 'local';
        $result['delivery_key'] = $context['delivery_key'];
        $result['delivery_date'] = $context['delivery_date'];
        $result['valid'] = array_key_exists('valid', $result) ? (bool) $result['valid'] : true;

        return $result;
    }

    protected function stripReplyPrefix(string $message): string
    {
        return trim(preg_replace('/^Reply:\s*/i', '', $message));
    }

    /**
     * Remove escalate wording; strip generic CEO lines (applied separately only on refusal).
     */
    protected function rewriteEscalationLanguage(string $message): string
    {
        $message = preg_replace('/\bDo not escalate\s*[—\-–:]\s*if\b/i', 'If', $message);
        $message = preg_replace('/\band do not escalate\s*[—\-–:]\s*if\b/i', 'and if', $message);
        $message = preg_replace('/\bDo not escalate\s*[—\-–:]?\s*/i', '', $message);
        $message = preg_replace('/\band do not escalate\s*[—\-–:]?\s*/i', 'and ', $message);
        $message = preg_replace('/\bEscalate only if\b[^.?!]*/i', '', $message);
        $message = preg_replace('/\band escalate only if\b[^.?!]*/i', '', $message);
        $message = preg_replace('/\bDo not escalate unless\b[^.?!]*/i', '', $message);
        $message = preg_replace(
            '/\bplease escalate\b|\bescalate (this|the) (account|matter|case|issue)\b|\bescalate the issue\b/i',
            '',
            $message
        );
        $message = preg_replace('/\bescalat(?:e|ed|ing|ion)?\b/i', '', $message);

        // Remove any existing CEO guidance; refusal-based line is added in applyCeoGuidance.
        $message = preg_replace('/[^.?!]*speak with the CEO[^.?!]*[.?!]?/i', '', $message);

        return trim(preg_replace('/\s+/', ' ', $message));
    }

    /**
     * CEO mention only when customer is refusing payment.
     */
    protected function applyCeoGuidance(string $message, array $context): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $message));
        $message = rtrim($message, " \t\n\r\0\x0B.");

        if ($this->noteClaimsPaymentRefusal(strtolower((string) ($context['note'] ?? '')))) {
            $message .= '. If the customer refuses to pay, speak with the CEO first';
        }

        if ($message !== '' && substr($message, -1) !== '.') {
            $message .= '.';
        }

        return $message;
    }

    protected function cleanStatusBit(array $context): string
    {
        if (!empty($context['is_delivered'])) {
            return !empty($context['delivery_date'])
                ? 'Delivered (' . $context['delivery_date'] . ')'
                : 'Delivered';
        }
        if (!empty($context['is_future_delivery']) && !empty($context['delivery_date'])) {
            return 'Scheduled (' . $context['delivery_date'] . ')';
        }

        $delivery = trim((string) ($context['delivery_label'] ?? ''));
        $prod = trim((string) ($context['order_production_status'] ?? ''));

        if ($prod !== '' && stripos($prod, 'ship') !== false) {
            return 'Shipped';
        }
        if ($prod !== '' && $prod !== 'Unknown') {
            return $prod;
        }
        if ($delivery !== '' && $delivery !== 'Unknown') {
            return $delivery;
        }

        return 'Unknown';
    }

    protected function normalizeCurrencyInMessage(string $message, array $context): string
    {
        $amount = is_numeric($context['remaining'] ?? null)
            ? number_format((float) $context['remaining'], 2)
            : null;

        $message = preg_replace_callback(
            '/\b(?:PKR|Rs\.?|Rupees?)\s*([0-9][0-9,]*(?:\.[0-9]+)?)/i',
            function ($m) use ($amount) {
                $num = $amount ?? number_format((float) str_replace(',', '', $m[1]), 2);
                return '$' . $num;
            },
            $message
        );

        $message = preg_replace('/\b(?:PKR|Rs\.?|Rupees?)\b/i', '$', $message);

        return trim(preg_replace('/\s+/', ' ', $message));
    }

    /**
     * Only block unsafe inventions / delivery contradictions.
     */
    protected function reviewHardRules(array $context): ?array
    {
        $note = strtolower((string) $context['note']);
        $waitingForDelivery = $this->noteClaimsWaitingForDelivery($note);
        $claimsNotDelivered = $this->noteClaimsNotDelivered($note);
        $money = $context['outstanding_usd'] ?? 'the remaining balance';

        if (!empty($context['is_future_delivery']) && ($waitingForDelivery || $claimsNotDelivered)) {
            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => "Delivery is scheduled for {$context['delivery_date']} (not delivered yet). "
                    . "Waiting for delivery is OK — do not pressure for payment until after that date, then follow up for {$money}.",
            ];
        }

        if (!empty($context['is_delivered']) && ($waitingForDelivery || $claimsNotDelivered)) {
            $onDate = !empty($context['delivery_date']) ? " on {$context['delivery_date']}" : '';
            return [
                'valid' => false,
                'issue' => 'already_delivered',
                'provider' => 'local',
                'message' => "Order was delivered{$onDate}. Do not wait for delivery. "
                    . "Follow up with {$context['customer']} now for {$money}, and lock a firm pay date.",
            ];
        }

        if (($context['delivery_key'] ?? '') === 'partial' && $waitingForDelivery) {
            return [
                'valid' => false,
                'issue' => 'partial_delivery',
                'provider' => 'local',
                'message' => "Order is only partially delivered. Collect payment on delivered goods now ({$money}); "
                    . "do not wait for full delivery.",
            ];
        }

        return null;
    }

    protected function localRecoveryReply(array $context): array
    {
        $note = strtolower((string) $context['note']);
        $money = $context['outstanding_usd'] ?? 'the remaining balance';
        $customer = $context['customer'];
        $inProduction = !empty($context['order_in_production']);
        $credit = !empty($context['has_credit_terms']);
        $history = $context['payment_history'] ?? [];
        $avgDays = $history['avg_days_after_delivery'] ?? null;
        $consistent = !empty($history['consistent_payer']);
        $statusBit = $this->cleanStatusBit($context);
        $prodBit = $context['order_production_status'] ?? 'Unknown';
        $hasFuturePlan = $this->noteClaimsFutureOrderAdjustment($note);

        // 1) Soft relationship / future-order plan — only what sale-rep said.
        if ($hasFuturePlan || $this->noteClaimsSoftRelationshipRecovery($note)) {
            $bits = [];
            if ($this->noteClaimsClientFaultOrApprovedFile($note)) {
                $bits[] = 'the issue was primarily the client\'s (file already approved)';
            }
            if (preg_match('/first\s+order|\$?\s*50\s*k|50000|50,?000/', $note)) {
                $bits[] = 'this was a first major order';
            }
            if (preg_match('/year|follow(ing)?\s+up|convert|relationship|customer\s+comes?\s+first/', $note)) {
                $bits[] = 'the long conversion/relationship was protected intentionally';
            }
            $why = $bits !== [] ? ('Because ' . implode(', and ', $bits) . ', ') : '';
            $noPush = ($why !== '' ? 'do' : 'Do') . ' not push hard for immediate payment';

            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => "Agreed — follow the sale-rep plan for {$customer}. "
                    . $why
                    . $noPush
                    . ". Keep {$money} tracked"
                    . ($hasFuturePlan
                        ? ' and adjust/recover it against future orders until the invoice is fully cleared'
                        : ' and continue soft monitoring per the remarks')
                    . ". Order status: {$statusBit}.",
            ];
        }

        // 2) Compliance / market delay + pay window / active conversation.
        if ($this->noteClaimsComplianceOrMarket($note) || $this->noteClaimsActiveConversation($note) || $this->noteClaimsPayThisMonth($note)) {
            $parts = ["Noted for {$customer}"];
            if ($this->noteClaimsComplianceOrMarket($note)) {
                $parts[] = 'compliance/market instability is affecting payment timing';
            }
            if ($this->noteClaimsPayThisMonth($note) || $this->noteClaimsCustomerWillPay($note)) {
                $parts[] = 'customer expects to try clearing within this month';
            }
            if ($this->noteClaimsActiveConversation($note)) {
                $parts[] = 'conversation is active to clear this ASAP';
            }

            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => implode('. ', $parts) . ". "
                    . "Keep {$money} tracked, stay on that conversation, and follow up if payment is not received by month-end. "
                    . "Order status: {$statusBit}.",
            ];
        }

        // 3) Product ban + partial clear across invoices.
        if ($this->noteClaimsProductBan($note) && $this->noteClaimsPartialClear($note)) {
            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => "Noted — product restriction/ban is affecting payment for {$customer}. "
                    . "They plan a partial clear tied to other invoices"
                    . (!empty($context['other_open_balances']['summary']) && $context['other_open_balances']['summary'] !== 'None'
                        ? " (other open: {$context['other_open_balances']['summary']})"
                        : '')
                    . ". Confirm which invoices are covered and keep {$money} tracked. Order status: {$statusBit}.",
            ];
        }

        if ($this->noteClaimsPartialClear($note)) {
            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => "Partial payment plan noted for {$customer}. "
                    . "Confirm the partial amount/date and which other invoices it covers"
                    . (!empty($context['other_open_balances']['summary']) && $context['other_open_balances']['summary'] !== 'None'
                        ? " (currently open: {$context['other_open_balances']['summary']})"
                        : '')
                    . ". Continue follow-up until {$money} is fully cleared. Order status: {$statusBit}.",
            ];
        }

        if ($this->noteClaimsCustomerWillPay($note)) {
            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => "Payment intent noted for {$customer} per sale-rep remarks. "
                    . "Keep {$money} tracked and continue the agreed follow-up"
                    . ($this->noteClaimsPayThisMonth($note)
                        ? '; check again if not received by month-end'
                        : '')
                    . ". Order status: {$statusBit}.",
            ];
        }

        // Supporting ERP context only when sale-rep did not give a specific plan.
        if ($inProduction && ($credit || $consistent)) {
            $cycle = $avgDays !== null ? "about {$avgDays} days after delivery" : 'their normal post-delivery cycle';
            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => "Please continue monitoring this account rather than pushing {$customer} for immediate payment. "
                    . "The order is still in production ({$prodBit}), and this client is on {$context['payment_term']}"
                    . ($consistent ? " with a consistent payment history ({$history['summary']})" : '')
                    . ". Outstanding {$money} should stay tracked. "
                    . "After delivery, follow up according to {$cycle}.",
            ];
        }

        if (!empty($context['is_delivered']) && ($credit || $consistent)) {
            $dueHint = $avgDays !== null
                ? "around {$avgDays} days after delivery"
                : (!empty($context['due_days']) ? "Net {$context['due_days']} terms" : 'the agreed credit terms');
            return [
                'valid' => true,
                'issue' => null,
                'provider' => 'local',
                'message' => "Order is delivered ({$context['delivery_date']}). "
                    . "{$customer} is on {$context['payment_term']}"
                    . ($consistent ? " and normally pays {$dueHint}" : '')
                    . ". Track outstanding {$money} and follow up politely if payment is not received within {$dueHint}. "
                    . "Sale-rep note: \"" . $this->shortReasonSnippet((string) $context['note']) . "\".",
            ];
        }

        // Default: stick to sale-rep remarks only — do not invent a recovery plan.
        $reason = $this->shortReasonSnippet((string) $context['note'], 180);
        return [
            'valid' => true,
            'issue' => null,
            'provider' => 'local',
            'message' => "Noted for {$customer}"
                . ($reason !== '' ? ": \"{$reason}\"" : '')
                . ". Keep {$money} tracked and proceed exactly as per the sale-rep remarks"
                . " (order status: {$statusBit}).",
        ];
    }

    /**
     * Reject AI text that invents recovery steps the sale-rep did not state.
     */
    protected function inventsUnauthorizedPlan(string $message, string $note): bool
    {
        $messageLower = strtolower($message);
        $noteLower = strtolower($note);
        if ($messageLower === '' || $noteLower === '') {
            return false;
        }

        if (preg_match('/future\s+orders?|adjust(?:\/recover)?(?:\s+it)?\s+against|against\s+future|recover\/adjust/i', $message)
            && !$this->noteClaimsFutureOrderAdjustment($noteLower)
        ) {
            return true;
        }

        if (preg_match('/do\s+not\s+push|not\s+push\s+hard|relationship\s+priority/i', $message)
            && !$this->noteClaimsSoftRelationshipRecovery($noteLower)
            && !$this->noteClaimsFutureOrderAdjustment($noteLower)
            && !$this->noteClaimsClientFaultOrApprovedFile($noteLower)
        ) {
            return true;
        }

        if (preg_match('/no\s+approved\s+credit|within\s+the\s+next\s+\d+\s+weeks?|ensure\s+timely\s+payment/i', $message)
            && (
                $this->noteClaimsSoftRelationshipRecovery($noteLower)
                || $this->noteClaimsFutureOrderAdjustment($noteLower)
                || $this->noteClaimsComplianceOrMarket($noteLower)
                || $this->noteClaimsActiveConversation($noteLower)
                || $this->noteClaimsPayThisMonth($noteLower)
            )
        ) {
            return true;
        }

        if (preg_match('/speak with the ceo/i', $message) && !$this->noteClaimsPaymentRefusal($noteLower)) {
            return true;
        }

        return false;
    }

    protected function isUnsafeReply(array $result, array $context): bool
    {
        $message = strtolower((string) ($result['message'] ?? ''));
        $remaining = (float) ($context['remaining'] ?? 0);

        if ($remaining > 0.01 && preg_match('/payment\s+(processed|received|completed|cleared|done)|already\s+paid|fully\s+paid|invoice\s+paid/', $message)) {
            return true;
        }

        if (!empty($context['is_future_delivery']) && preg_match('/already\s+delivered|do\s+not\s+wait\s+for\s+delivery/', $message)) {
            return true;
        }

        $note = strtolower((string) $context['note']);
        if (!empty($context['is_delivered']) && $this->noteClaimsWaitingForDelivery($note) && !empty($result['valid'])) {
            return true;
        }

        return false;
    }

    protected function isVagueReply(array $result, array $context): bool
    {
        $message = trim((string) ($result['message'] ?? ''));
        if ($message === '') {
            return true;
        }

        // Pure pressure dump with no guidance/context.
        if (preg_match('/^(reply:\s*)?(follow\s+up|request|chase)\s+(for\s+)?(the\s+)?remaining\s+(balance|payment)/i', $message)
            && strlen($message) < 120
        ) {
            return true;
        }

        $note = strtolower(trim((string) ($context['note'] ?? '')));

        // Sale-rep said recover via future orders — reply must reflect that plan, not invent a push timeline.
        if ($this->noteClaimsFutureOrderAdjustment($note)
            && !preg_match('/future\s+order|adjust|recover\/adjust|against\s+(his|her|their|the|future)/i', $message)
        ) {
            return true;
        }

        // Soft relationship / don't-push plan — reject pressure replies.
        if ($this->noteClaimsSoftRelationshipRecovery($note)
            && preg_match('/within\s+the\s+next\s+\d+\s+(day|week|month)|follow\s+up\s+on\s+the\s+outstanding|no\s+approved\s+credit|ensure\s+timely\s+payment|escalate\s+the\s+issue/i', $message)
            && !preg_match('/do\s+not\s+push|not\s+push|future\s+order|relationship|adjust|sale-?rep\s+plan/i', $message)
        ) {
            return true;
        }

        // Compliance / month / conversation remarks must be reflected.
        if (($this->noteClaimsComplianceOrMarket($note) || $this->noteClaimsPayThisMonth($note) || $this->noteClaimsActiveConversation($note))
            && !$this->messageTouchesReason($message, $note)
        ) {
            return true;
        }

        if ($note !== '' && !$this->messageTouchesReason($message, $note) && (
            strlen($message) < 140
            || $this->noteClaimsFutureOrderAdjustment($note)
            || $this->noteClaimsSoftRelationshipRecovery($note)
            || $this->noteClaimsPartialClear($note)
            || $this->noteClaimsProductBan($note)
            || $this->noteClaimsComplianceOrMarket($note)
            || $this->noteClaimsPayThisMonth($note)
            || $this->noteClaimsActiveConversation($note)
        )) {
            return true;
        }

        return false;
    }

    protected function messageTouchesReason(string $message, string $note): bool
    {
        $messageLower = strtolower($message);
        $noteLower = strtolower($note);
        $noteTokens = preg_split('/[^a-z0-9]+/i', $noteLower, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stop = [
            'the', 'and', 'for', 'with', 'will', 'his', 'her', 'their', 'this', 'that',
            'due', 'to', 'of', 'a', 'an', 'is', 'are', 'was', 'be', 'on', 'in', 'at',
            'by', 'from', 'customer', 'clear', 'payment', 'invoice', 'invoices', 'order',
            'had', 'been', 'him', 'her', 'around', 'worth', 'chose', 'issue', 'end', 'day',
            'comes', 'first', 'until', 'fully', 'i', 'll', 'he', 'she', 'as', 'saying',
            'try', 'trying', 'get', 'soon', 'possible', 'we', 'are',
        ];
        $meaningful = array_values(array_filter($noteTokens, function ($t) use ($stop) {
            return strlen($t) >= 4 && !in_array($t, $stop, true);
        }));

        $hits = 0;
        foreach (array_unique($meaningful) as $token) {
            if (strpos($messageLower, $token) !== false) {
                $hits++;
            }
        }
        if ($hits >= 2) {
            return true;
        }

        $themes = [
            '/partial/',
            '/ban|banned|restrict/',
            '/other\s+invoice|across\s+invoice|combine|batch/',
            '/7oh|product|sku|item/',
            '/promis|will\s+pay|try\s+to\s+pay|this\s+month|month-?end/',
            '/delay|more\s+time|next\s+week|hold/',
            '/deliver/',
            '/credit|net\s*\d+/',
            '/production|manufactur/',
            '/future\s+order|adjust/',
            '/approv(ed|al)?\s+(the\s+)?file|client.?s?\s+mistake|customer.?s?\s+mistake/',
            '/not\s+to\s+push|don.?t\s+push|customer\s+comes?\s+first|relationship|first\s+order/',
            '/compliance|market|instab/',
            '/conversation|discuss|talking|as\s+soon\s+as\s+possible|asap/',
        ];
        foreach ($themes as $pattern) {
            if (preg_match($pattern, $noteLower) && preg_match($pattern, $messageLower)) {
                return true;
            }
        }

        return false;
    }

    protected function reviewWithGroq(array $context): ?array
    {
        $apiKey = env('GROQ_API_KEY');
        if (!$apiKey) {
            return null;
        }

        $system = <<<'PROMPT'
You are an AI Payment Recovery Agent for Print247 ERP.

PRIMARY RULE: Your reply MUST follow ONLY the current sales_reason.
- Paraphrase and affirm the sale-rep remarks.
- Do NOT invent recovery plans that are not in sales_reason (especially "adjust against future orders", "do not push", "no credit terms / follow up in 2 weeks", promise dates).
- ERP fields are supporting context only; they must not override or replace the sale-rep plan.
- Ignore prior_ai_replies patterns; use only the current sales_reason.

Rules:
- Return ONLY JSON: {"valid":true|false,"issue":null|"already_delivered"|"partial_delivery"|"other","message":"..."}
- message = one professional message to the Sales Rep (no headings, no bullets, no options, no internal reasoning).
- Currency is ALWAYS USD ($). Never PKR/Rs.
- Hard fact exceptions only: if waiting-for-delivery is claimed but already delivered → valid=false, issue=already_delivered. If outstanding > 0 never say paid/cleared.
- Never use the words "chase" or "escalate" (any form). Prefer monitor / follow up / recover.
- Do NOT tell the sale rep to speak with the CEO for delays, quiet customers, or month-end without payment.
- ONLY if sales_reason clearly says the customer refuses / will not pay: add "If the customer refuses to pay, speak with the CEO first."
- Include status, why immediate recovery is/isn't required (from sales_reason), next action, and follow-up timing that matches the remarks.
- Order status: use one clean label (Delivered / Shipped / In production). Never write messy "Delivered/Shipped / shipping started".
- Do NOT mention promised_pay_date / next_ask_at.
- Keep message under 450 characters when possible, max 650.

If sales_reason = compliance/market delay + pay this month + conversation active:
Noted for the customer: compliance/market instability is affecting payment timing. They expect to try clearing within this month, and conversation is active to resolve ASAP. Keep the outstanding tracked, continue that dialogue, and follow up if payment is not received by month-end.
PROMPT;

        $userPayload = [
            'instruction' => 'Reply strictly according to sales_reason. Do not copy plans from examples or prior replies unless present in sales_reason.',
            'sales_reason' => $context['note'],
            'customer' => $context['customer'],
            'sale_rep' => $context['sale_rep'],
            'invoice' => $context['invoice_ref'],
            'invoice_total_usd' => '$' . number_format((float) ($context['invoice_total'] ?? 0), 2),
            'invoice_paid_usd' => '$' . number_format((float) ($context['invoice_paid'] ?? 0), 2),
            'outstanding_usd' => $context['outstanding_usd'],
            'payment_term' => $context['payment_term'],
            'has_credit_terms' => $context['has_credit_terms'],
            'order_id' => $context['order_id'],
            'order_production_status' => $context['order_production_status'],
            'order_in_production' => $context['order_in_production'],
            'delivery_status' => $context['delivery_key'],
            'delivery_label' => $context['delivery_label'],
            'delivery_date' => $context['delivery_date'],
            'chase_status' => $context['chase_status'],
            'unanswered_chase_count' => $context['unanswered_chase_count'],
            'customer_payment_history' => $context['payment_history'],
            'other_open_balances' => $context['other_open_balances'],
            'prior_sales_reasons' => $context['chase_history']['prior_sales_reasons'] ?? [],
            'currency' => 'USD',
        ];

        try {
            $response = Http::withToken($apiKey)
                ->timeout(18)
                ->acceptJson()
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => env('GROQ_MODEL', 'llama-3.1-8b-instant'),
                    'temperature' => 0.15,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => json_encode($userPayload)],
                    ],
                ]);

            if (!$response->successful()) {
                return null;
            }

            $content = data_get($response->json(), 'choices.0.message.content', '');
            $parsed = $this->parseJsonObject($content);
            if (!$parsed || !array_key_exists('valid', $parsed)) {
                return null;
            }

            $message = trim((string) ($parsed['message'] ?? ''));
            if ($message === '') {
                return null;
            }

            return [
                'valid' => (bool) $parsed['valid'],
                'issue' => $parsed['issue'] ?? null,
                'provider' => 'groq',
                'message' => $message,
            ];
        } catch (\Throwable $e) {
            Log::warning('PaymentChaseReasonAi Groq exception: ' . $e->getMessage());
            return null;
        }
    }

    protected function shortReasonSnippet(string $note, int $max = 100): string
    {
        $note = trim(preg_replace('/\s+/', ' ', $note));
        if ($note === '') {
            return '';
        }
        if (strlen($note) <= $max) {
            return $note;
        }

        return rtrim(substr($note, 0, $max - 1)) . '…';
    }

    protected function noteClaimsWaitingForDelivery(string $note): bool
    {
        $patterns = [
            '/once\s+(the\s+)?(order\s+)?(is\s+)?deliver/',
            '/after\s+(the\s+)?(order\s+)?(is\s+)?deliver/',
            '/when\s+(the\s+)?(order\s+)?(is\s+)?deliver/',
            '/upon\s+(the\s+)?(order\s+)?deliver/',
            '/waiting\s+(for\s+)?(the\s+)?(order\s+)?deliver/',
            '/wait\s+(for\s+)?(the\s+)?(order\s+)?deliver/',
            '/deliver\w*\s*,?\s*(then|before|and)\s+.*(pay|payment|process)/',
            '/(pay|payment|process)\w*\s+.*(after|once|when|upon)\s+.*deliver/',
            '/customer\s+will\s+.*(pay|process).*deliver/',
            '/then\s+customer\s+will\s+process\s+(the\s+)?payment/',
            '/after\s+ship/',
            '/once\s+ship/',
            '/jab\s+(order\s+)?deliver/',
            '/deliver\s+hone\s+ke\s+baad/',
            '/delivery\s+ke\s+baad/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $note)) {
                return true;
            }
        }

        return false;
    }

    protected function noteClaimsNotDelivered(string $note): bool
    {
        $patterns = [
            '/not\s+(yet\s+)?deliver/',
            '/still\s+in\s+transit/',
            '/hasn\'?t\s+been\s+deliver/',
            '/pending\s+deliver/',
            '/awaiting\s+deliver/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $note)) {
                return true;
            }
        }

        return false;
    }

    protected function noteClaimsCustomerWillPay(string $note): bool
    {
        if ($this->noteClaimsWaitingForDelivery($note)) {
            return false;
        }

        return (bool) preg_match('/(will\s+pay|try\s+to\s+pay|trying\s+to\s+pay|going\s+to\s+pay|promise[sd]?\s+to\s+pay|pay\s+on|pay\s+within|payment\s+on|send(ing)?\s+payment|wire|ach|check\s+in\s+mail)/', $note);
    }

    protected function noteClaimsPartialClear(string $note): bool
    {
        return (bool) preg_match('/(partial(ly)?|part\s+pay|clear\s+partial|partial\s+clear|with\s+(his|her|their|the)\s+other\s+invoice|across\s+invoice|other\s+invoices)/', $note);
    }

    protected function noteClaimsProductBan(string $note): bool
    {
        return (bool) preg_match('/(ban(ned)?|7oh|restrict(ed|ion)?|illegal|not\s+allow|prohibited|fda)/', $note);
    }

    protected function noteClaimsComplianceOrMarket(string $note): bool
    {
        return (bool) preg_match('/(compliance|market\s+instab|instability|regulatory)/', $note);
    }

    protected function noteClaimsPayThisMonth(string $note): bool
    {
        return (bool) preg_match('/(within\s+this\s+month|this\s+month|by\s+month\s*end|end\s+of\s+(the\s+)?month|month-?end)/', $note);
    }

    protected function noteClaimsActiveConversation(string $note): bool
    {
        return (bool) preg_match('/(in\s+conversation|talking\s+with|discussing|conversation\s+with|trying\s+to\s+get.*(clear|paid|payment)|as\s+soon\s+as\s+possible|asap)/', $note);
    }

    protected function noteClaimsFutureOrderAdjustment(string $note): bool
    {
        return (bool) preg_match(
            '/(future\s+orders?|next\s+orders?|upcoming\s+orders?|adjust.*(outstanding|balance|invoice)|(outstanding|balance).*(future|next\s+order)|recover.*(against|from).*order|against\s+(his|her|their|the)\s+future)/',
            $note
        );
    }

    protected function noteClaimsSoftRelationshipRecovery(string $note): bool
    {
        return (bool) preg_match(
            '/(customer\s+comes?\s+first|not\s+to\s+push|didn\'?t\s+push|chose\s+not\s+to\s+push|don\'?t\s+push|do\s+not\s+push|nearly\s+two\s+years|following\s+up.*years|convert(ing|ed)?\s+him|long[- ]term|first\s+order|relationship)/',
            $note
        );
    }

    protected function noteClaimsClientFaultOrApprovedFile(string $note): bool
    {
        return (bool) preg_match(
            '/(client\'?s?\s+mistake|customer\'?s?\s+mistake|primarily\s+the\s+client|approved\s+the\s+file|file\s+(was\s+)?approv|approv(ed|al)\s+file)/',
            $note
        );
    }

    protected function noteClaimsPaymentRefusal(string $note): bool
    {
        return (bool) preg_match(
            '/(refus(e|es|ed|ing)|won\'?t\s+pay|will\s+not\s+pay|not\s+(going\s+to|wanna|want\s+to)\s+pay|den(y|ies|ied)\s+pay|inkar|refuse\s+to\s+pay|doesn\'?t\s+want\s+to\s+pay|not\s+paying|no\s+intention\s+to\s+pay)/',
            $note
        );
    }

    protected function parseJsonObject(string $content): ?array
    {
        $content = trim($content);
        if ($content === '') {
            return null;
        }

        if (preg_match('/\{.*\}/s', $content, $m)) {
            $content = $m[0];
        }

        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : null;
    }
}
