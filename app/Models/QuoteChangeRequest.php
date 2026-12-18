<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuoteChangeRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'request_payload' => 'array',
        'snapshot_before' => 'array',
        'approved_at' => 'datetime',
    ];

    public function queryRecord()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'query_id');
    }

    public function submittedByUser()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public static function hasPendingForQuery($queryId): bool
    {
        return static::where('query_id', $queryId)->where('status', 'pending')->exists();
    }

    public static function canStartForQuery($queryId, $invoice = null): bool
    {
        return static::blockReasonForQuery($queryId, $invoice) === null;
    }

    public static function blockReasonForQuery($queryId, $invoice = null): ?string
    {
        $order = UsCustomerOrderLastest::find($queryId);
        if (!$order) {
            return 'Quote not found';
        }
        $commercial = Invoice::withTrashed()
            ->where('po_num', $order->id)
            ->whereNull('superseded_at')
            ->orderByDesc('id')
            ->first();
        if ($invoice) {
            $commercial = $invoice;
        }

        if ($commercial) {
            if (!in_array((int) $order->status_order, [4, 5], true)) {
                return 'Quote Change Request is only available for Created Quote or Invoice.';
            }
            if (!empty($commercial->p_id)) {
                return 'Quote Change Request is not available for a merge invoice child.';
            }
            if (static::invoiceHasProductionOrder($commercial)) {
                return 'Quote Change Request is not available because an order is already in production.';
            }

            return null;
        }

        if ((int) $order->status_order !== 4) {
            return 'Quote Change Request is only available for Created Quote.';
        }

        return null;
    }

    public static function invoiceHasProductionOrder($invoice): bool
    {
        if (!$invoice) {
            return false;
        }
        if (isset($invoice->production_orders_count)) {
            return (int) $invoice->production_orders_count > 0;
        }
        if (\App\Models\UsCustomerOrder::where('inv_no', $invoice->id)->where('new_status', 3)->exists()) {
            return true;
        }
        $detailIds = InvoiceDetail::where('invoice_id', $invoice->id)->pluck('id');
        if ($detailIds->isNotEmpty() && \App\Models\UsCustomerOrder::whereIn('invoice_detail_id', $detailIds)->where('new_status', 3)->exists()) {
            return true;
        }
        $pdfIds = InvoiceDetail::where('invoice_id', $invoice->id)->whereNotNull('pdf_id')->pluck('pdf_id');
        if ($pdfIds->isNotEmpty() && \App\Models\UsCustomerOrder::whereIn('pdf_id', $pdfIds)->where('new_status', 3)->exists()) {
            return true;
        }

        return false;
    }
}
