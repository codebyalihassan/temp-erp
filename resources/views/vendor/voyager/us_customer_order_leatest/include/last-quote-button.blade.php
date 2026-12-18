@if (checkUserRoles('developer'))
    @php
        if (!isset($lastCustomerQuote)) {
            $lastCustomerQuote = \App\Models\UsCustomerOrderLastest::query()
                ->where('customer_id', @$order_taking->customer_id)
                ->whereIn('status_order', [4, 5])
                ->where('id', '!=', @$order_taking->id)
                ->orderByDesc('id')
                ->first(['id', 'ref_order_id', 'job_date', 'status_order']);
        }
        $lastQuoteMatchesRef = $lastCustomerQuote
            && (int) @$order_taking->quote_ref_id === (int) $lastCustomerQuote->id;
    @endphp
    @if ($lastCustomerQuote)
        <a target="_blank"
            href="{{ url('admin/us-customer-order-latests/calculate_price/web/' . $lastCustomerQuote->id . '/edit') }}"
            class="last-quote-btn{{ $lastQuoteMatchesRef ? ' last-quote-btn--match' : '' }}"
            title="Open last quote for this customer">
            <i class="voyager-file-text"></i>
            <span>Quote</span>
            <span class="last-quote-btn__ref">{{ $lastCustomerQuote->order_ref }}</span>
        </a>
        <style>
            .last-quote-btn {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 7px 14px;
                border-radius: 8px;
                background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%);
                color: #1d4ed8 !important;
                border: 1px solid #93c5fd;
                font-size: 13px;
                font-weight: 700;
                text-decoration: none !important;
                box-shadow: 0 1px 3px rgba(29, 78, 216, 0.12);
                transition: all 0.15s ease;
                line-height: 1.2;
                margin-right: 8px;
                vertical-align: middle;
            }

            .last-quote-btn:hover {
                background: linear-gradient(180deg, #dbeafe 0%, #bfdbfe 100%);
                color: #1e40af !important;
                border-color: #60a5fa;
                box-shadow: 0 2px 8px rgba(29, 78, 216, 0.18);
                transform: translateY(-1px);
            }

            .last-quote-btn i {
                font-size: 14px;
            }

            .last-quote-btn__ref {
                font-weight: 800;
                padding: 1px 6px;
                border-radius: 4px;
                background: rgba(255, 255, 255, 0.55);
            }

            .last-quote-btn--match {
                background: linear-gradient(180deg, #ecfdf5 0%, #d1fae5 100%);
                color: #047857 !important;
                border-color: #6ee7b7;
                box-shadow: 0 1px 3px rgba(4, 120, 87, 0.12);
            }

            .last-quote-btn--match:hover {
                background: linear-gradient(180deg, #d1fae5 0%, #a7f3d0 100%);
                color: #065f46 !important;
                border-color: #34d399;
                box-shadow: 0 2px 8px rgba(4, 120, 87, 0.18);
            }

            .last-quote-btn--match .last-quote-btn__ref {
                color: #047857;
                background: #bbf7d0;
            }

            .quote-ref-match {
                color: #047857 !important;
                font-weight: 800;
                background: #d1fae5;
                padding: 1px 6px;
                border-radius: 4px;
            }
        </style>
    @endif
@endif
