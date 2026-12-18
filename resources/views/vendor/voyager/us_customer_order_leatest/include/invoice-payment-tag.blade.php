@php
    $invoicePaymentStatus = null;
    if ($query->relationLoaded('activeInvoices') && $query->activeInvoices->isNotEmpty()) {
        $invoicePaymentStatus = (int) $query->activeInvoices->max('payment_status');
    } elseif ($query->relationLoaded('activeInvoice') && $query->activeInvoice) {
        $invoicePaymentStatus = (int) $query->activeInvoice->payment_status;
    }
@endphp
@if ($invoicePaymentStatus === 2)
    <span class="badge query-tag-style invoice-payment-tag invoice-payment-tag--paid"
        title="Invoice fully paid">Paid</span>
@elseif ($invoicePaymentStatus === 1)
    <span class="badge query-tag-style invoice-payment-tag invoice-payment-tag--partial"
        title="Invoice partially paid">Partially Paid</span>
@endif
@once
    <style>
        .invoice-payment-tag {
            display: inline-block;
            margin: 2px 0 0 0;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
            color: #fff !important;
            vertical-align: middle;
        }

        .invoice-payment-tag--paid {
            background-color: #115400 !important;
        }

        .invoice-payment-tag--partial {
            background-color: #ffac00 !important;
            color: #1c1917 !important;
        }
    </style>
@endonce
