@extends('voyager::master')

@section('page_title', 'Multiple Shipment Addresses')

@section('page_header')
    <div class="container-fluid">
        <h1 class="page-title">
            <i class="voyager-location"></i> Multiple Shipment Addresses
        </h1>
        <a href="{{ url('admin/pending-approvals') }}" class="btn btn-warning">
            <i class="voyager-angle-left"></i> Back to Pending Approvals
        </a>
    </div>
@stop

@section('content')
    <style>
        .msa-wrap { max-width: 1200px; margin: 0 auto; }
        .msa-hero {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 18px 20px;
            margin-bottom: 18px;
        }
        .msa-meta { margin: 0; color: #64748b; font-size: 13px; line-height: 1.7; }
        .msa-pill {
            display: inline-block;
            margin-right: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: #fff4e5;
            color: #b76a00;
        }
        .msa-pill.is-approved { background: #e6f6ec; color: #1e7e34; }
        .msa-pill.is-rejected { background: #fdecea; color: #c0392b; }
        .msa-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 18px;
        }
        @media (max-width: 900px) {
            .msa-grid { grid-template-columns: 1fr; }
        }
        .msa-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }
        .msa-card-head {
            padding: 12px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 700;
            color: #334155;
        }
        .msa-card-body { padding: 14px 16px; }
        .msa-address {
            padding: 10px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            margin-bottom: 10px;
            background: #fafafa;
        }
        .msa-address:last-child { margin-bottom: 0; }
        .msa-address.is-primary {
            border-color: #90caf9;
            background: #e8f1fb;
        }
        .msa-address-title {
            margin: 0 0 6px;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
        }
        .msa-badge {
            display: inline-block;
            margin-left: 6px;
            padding: 1px 7px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            background: #bbdefb;
            color: #1565c0;
            vertical-align: middle;
        }
        .msa-empty {
            margin: 0;
            color: #94a3b8;
            font-size: 13px;
        }
        .msa-meta-line {
            margin: 0;
            color: #475569;
            font-size: 12px;
            line-height: 1.6;
        }
        .msa-pricing-wrap {
            max-width: 560px;
            border: 1px solid #dbe4ee;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
        }
        .msa-pricing-table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
            background: #fff;
        }
        .msa-pricing-table th,
        .msa-pricing-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle !important;
        }
        .msa-pricing-table tr:last-child th,
        .msa-pricing-table tr:last-child td {
            border-bottom: 0;
        }
        .msa-pricing-table thead th {
            background: linear-gradient(90deg, #0f766e 0%, #115e59 100%);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .msa-pricing-table thead th:last-child {
            text-align: right;
        }
        .msa-pricing-table tbody th {
            width: 56%;
            background: #fbfcfe;
            color: #475569;
            font-size: 13px;
            font-weight: 600;
            text-align: left;
        }
        .msa-pricing-table tbody td {
            width: 44%;
            color: #0f172a;
            font-size: 14px;
            font-weight: 700;
            text-align: right;
            font-variant-numeric: tabular-nums;
            letter-spacing: .01em;
        }
        .msa-pricing-table tbody tr.is-muted th,
        .msa-pricing-table tbody tr.is-muted td {
            color: #64748b;
            font-weight: 600;
        }
        .msa-pricing-table tbody tr.is-subtotal th,
        .msa-pricing-table tbody tr.is-subtotal td {
            background: #f1f5f9;
            color: #0f172a;
        }
        .msa-pricing-table tbody tr.is-premium th,
        .msa-pricing-table tbody tr.is-premium td {
            background: #fff7ed;
            color: #9a3412;
        }
        .msa-pricing-table tbody tr.is-premium .msa-premium-pct {
            display: inline-block;
            margin-left: 6px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #ffedd5;
            color: #c2410c;
            font-size: 11px;
            font-weight: 700;
        }
        .msa-pricing-table tbody tr.is-calc th,
        .msa-pricing-table tbody tr.is-calc td {
            background: #ecfeff;
            color: #155e75;
        }
        .msa-pricing-table tbody tr.is-suggest th,
        .msa-pricing-table tbody tr.is-suggest td {
            background: #eef2ff;
            color: #3730a3;
        }
        .msa-pricing-table tbody tr.is-total th,
        .msa-pricing-table tbody tr.is-total td {
            background: #0f172a;
            color: #fff;
            font-size: 14px;
        }
        .msa-pricing-table tbody tr:hover th,
        .msa-pricing-table tbody tr:hover td {
            filter: brightness(0.985);
        }
        .msa-table { width: 100%; margin: 0; }
        .msa-table th,
        .msa-table td {
            vertical-align: middle !important;
        }
        .msa-price-input { max-width: 140px; }
        .msa-actions {
            position: sticky;
            bottom: 0;
            z-index: 20;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 14px 16px;
            background: rgba(255,255,255,.97);
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 -6px 16px rgba(16, 24, 40, .06);
        }
        .msa-actions .btn { min-width: 140px; font-weight: 600; }
    </style>

    @php
        $formatNumber = function ($value, $decimals = 2) {
            if ($value === null || $value === '') {
                return '—';
            }
            if (!is_numeric($value)) {
                return (string) $value;
            }
            $float = (float) $value;
            return abs($float - round($float)) < 0.0001
                ? number_format($float, 0)
                : number_format($float, $decimals);
        };
    @endphp

    <div class="page-content browse container-fluid">
        <div class="msa-wrap">
            <div class="msa-hero">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start;">
                    <div>
                        <h3 style="margin:0 0 8px;">Order {{ $order->order_ref }}</h3>
                        <p class="msa-meta">
                            Company: <strong>{{ optional($order->customer)->company_name ?: optional($approval->customer)->company_name ?: 'N/A' }}</strong><br>
                            Order qty: <strong>{{ $formatNumber($orderQty, 4) }}</strong><br>
                            Requested by: <strong>{{ optional($approval->user)->name ?: 'N/A' }}</strong>
                            @if($approval->created_at)
                                on {{ $approval->created_at->format('Y-m-d H:i') }}
                            @endif
                            <br>
                            Comments: {{ $approval->comments ?: '—' }}
                        </p>
                    </div>
                    <div>
                        @if ((int) $approval->status === 0)
                            <span class="msa-pill">Pending{{ $currentRole ? ' · ' . $currentRole : '' }}</span>
                        @elseif ((int) $approval->status === 2)
                            <span class="msa-pill is-approved">Approved</span>
                        @else
                            <span class="msa-pill is-rejected">Rejected</span>
                        @endif
                    </div>
                </div>
            </div>

            @if (!empty($showItDetails))
                <div class="msa-card" style="margin-bottom: 18px;">
                    <div class="msa-card-head">
                        Query Detail Pricing
                        @if (!empty($detailPricing['tier']))
                            <span class="msa-badge">Tier {{ $detailPricing['tier'] }}</span>
                        @endif
                    </div>
                    <div class="msa-card-body">
                        @if (!$queryDetail)
                            <p class="msa-empty">No linked us_customer_order_latest_details found for this order.</p>
                        @else
                            @php
                                $pricingRows = [
                                    [
                                        'label' => 'Single Unit Weight',
                                        'value' => $formatNumber($detailPricing['single_unit_weight'] ?? null, 4),
                                        'class' => 'is-muted',
                                    ],
                                    [
                                        'label' => 'Shipment Cost',
                                        'value' => $formatNumber($detailPricing['shipment_cost'] ?? null, 4),
                                        'class' => '',
                                    ],
                                    [
                                        'label' => 'Product Cost',
                                        'value' => $formatNumber($detailPricing['product_cost'] ?? null, 4),
                                        'class' => '',
                                    ],
                                    [
                                        'label' => 'Total Unit Cost',
                                        'value' => $formatNumber($detailPricing['total_unit_cost'] ?? null, 4),
                                        'class' => 'is-subtotal',
                                    ],
                                ];

                                if (!empty($detailPricing['has_premium'])) {
                                    $premiumValue = $formatNumber($detailPricing['premium_amount'] ?? null, 4);
                                    if ($detailPricing['premium_percentage'] !== null && $detailPricing['premium_percentage'] !== '') {
                                        $premiumValue .= ' <span class="msa-premium-pct">'
                                            . e($formatNumber($detailPricing['premium_percentage'], 2))
                                            . '%</span>';
                                    }
                                    $pricingRows[] = [
                                        'label' => 'Premium',
                                        'value' => $premiumValue,
                                        'class' => 'is-premium',
                                        'raw' => true,
                                    ];
                                }

                                $pricingRows[] = [
                                    'label' => 'Calculated Unit Cost',
                                    'value' => $formatNumber($detailPricing['calculated_unit_cost'] ?? null, 4),
                                    'class' => 'is-calc',
                                ];
                                $pricingRows[] = [
                                    'label' => 'Suggested Unit Cost',
                                    'value' => $formatNumber($detailPricing['suggested_unit_cost'] ?? null, 4),
                                    'class' => 'is-suggest',
                                ];
                                $pricingRows[] = [
                                    'label' => 'Total',
                                    'value' => $formatNumber($detailPricing['total'] ?? null, 4),
                                    'class' => 'is-total',
                                ];
                            @endphp
                            <div class="msa-pricing-wrap">
                                <table class="msa-pricing-table">
                                    <thead>
                                        <tr>
                                            <th>Heading</th>
                                            <th>Price / Value</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pricingRows as $row)
                                            <tr class="{{ $row['class'] ?? '' }}">
                                                <th scope="row">{{ $row['label'] }}</th>
                                                <td>
                                                    @if (!empty($row['raw']))
                                                        {!! $row['value'] !!}
                                                    @else
                                                        {{ $row['value'] }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="msa-grid">
                <div class="msa-card">
                    <div class="msa-card-head">Current Addresses</div>
                    <div class="msa-card-body">
                        @forelse ($currentAddresses as $address)
                            <div class="msa-address {{ $address->is_primary ? 'is-primary' : '' }}">
                                <p class="msa-address-title">
                                    #{{ $address->id }} {{ $address->label }}
                                    @if ($address->is_primary)
                                        <span class="msa-badge">Primary</span>
                                    @endif
                                </p>
                                <p class="msa-meta-line">
                                    Percentage: <strong>{{ $address->percentage !== null ? $formatNumber($address->percentage, 2) . '%' : '—' }}</strong>
                                    @if (!empty($showItDetails))
                                        · Qty: <strong>{{ $formatNumber($address->qty, 4) }}</strong>
                                        · Price: <strong>{{ $formatNumber($address->price, 4) }}</strong>
                                    @endif
                                </p>
                            </div>
                        @empty
                            <p class="msa-empty">No current shipment addresses.</p>
                        @endforelse
                    </div>
                </div>

                <div class="msa-card">
                    <div class="msa-card-head">Requested Addresses</div>
                    <div class="msa-card-body">
                        @if ($requestedAddresses->isEmpty())
                            <p class="msa-empty">No requested shipment addresses.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-bordered msa-table">
                                    <thead>
                                        <tr>
                                            <th>Address</th>
                                            <th style="width: 110px;">Percentage</th>
                                            @if (!empty($showItDetails))
                                                <th style="width: 110px;">Qty</th>
                                                <th style="width: 150px;">Price</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($requestedAddresses as $address)
                                            <tr class="{{ $address->is_primary ? 'info' : '' }}">
                                                <td>
                                                    #{{ $address->id }} {{ $address->label }}
                                                    @if ($address->is_primary)
                                                        <span class="msa-badge">Primary</span>
                                                    @endif
                                                </td>
                                                <td>{{ $address->percentage !== null ? $formatNumber($address->percentage, 2) . '%' : '—' }}</td>
                                                @if (!empty($showItDetails))
                                                    <td>{{ $formatNumber($address->qty, 4) }}</td>
                                                    <td>
                                                        @if ($canApprove && $currentRole === 'it_department')
                                                            <input type="number"
                                                                   min="0"
                                                                   step="0.0001"
                                                                   class="form-control msa-price-input msa-shipment-price"
                                                                   data-shipment-id="{{ $address->id }}"
                                                                   placeholder="Enter price"
                                                                   required>
                                                        @else
                                                            {{ $formatNumber($address->price, 4) }}
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @if ((int) $approval->status === 0)
                <div class="msa-actions">
                    @if ($canReject)
                        <button type="button" class="btn btn-danger" id="msaRejectBtn">
                            <i class="voyager-x"></i> Reject
                        </button>
                    @endif
                    @if ($canApprove)
                        <button type="button" class="btn btn-success" id="msaApproveBtn">
                            <i class="voyager-check"></i> Approve
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            const approvalId = {{ (int) $approval->id }};
            const orderId = {{ (int) $order->id }};
            const requestUrl = @json($approval->request_url);
            const requestMethod = @json($approval->request_method ?: 'POST');
            const shipmentIds = @json($requestedIds);
            const currentRole = @json($currentRole);
            const csrfToken = $('meta[name="csrf-token"]').attr('content');

            function finishAndRedirect(message, type) {
                if (typeof toastr !== 'undefined') {
                    type === 'error' ? toastr.error(message) : toastr.success(message);
                }
                setTimeout(function () {
                    window.location.href = '{{ url('admin/pending-approvals') }}';
                }, 700);
            }

            function collectShipmentPrices() {
                const prices = {};
                let missing = false;
                $('.msa-shipment-price').each(function () {
                    const shipmentId = String($(this).data('shipment-id') || '');
                    const value = String($(this).val() || '').trim();
                    if (!shipmentId) {
                        return;
                    }
                    if (value === '' || isNaN(Number(value)) || Number(value) < 0) {
                        missing = true;
                        return;
                    }
                    prices[shipmentId] = value;
                });
                return { prices: prices, missing: missing };
            }

            $('#msaApproveBtn').on('click', function () {
                if (!confirm('Approve this multiple shipment address request?')) {
                    return;
                }

                const payload = {
                    is_approve: 1,
                    shipment_ids: shipmentIds
                };

                if (currentRole === 'it_department') {
                    const collected = collectShipmentPrices();
                    if (collected.missing) {
                        if (typeof toastr !== 'undefined') {
                            toastr.error('Please enter a valid price for every shipment address.');
                        }
                        return;
                    }
                    payload.shipment_prices = collected.prices;
                }

                const $btn = $(this).prop('disabled', true);
                $('#msaRejectBtn').prop('disabled', true);

                $.ajax({
                    url: requestUrl,
                    type: requestMethod,
                    data: payload,
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    success: function (response) {
                        if (response.status === 'success') {
                            $.ajax({
                                url: `/admin/pending-approvals/${approvalId}/approved`,
                                type: 'post',
                                headers: { 'X-CSRF-TOKEN': csrfToken },
                                complete: function () {
                                    finishAndRedirect(response.message || 'Approved successfully', 'success');
                                }
                            });
                            return;
                        }

                        if (response.key === 'new_layer') {
                            finishAndRedirect(response.new_message || response.message || 'Moved to next approval step', 'success');
                            return;
                        }

                        $btn.prop('disabled', false);
                        $('#msaRejectBtn').prop('disabled', false);
                        if (typeof toastr !== 'undefined') {
                            toastr.error(response.message || 'Approval failed');
                        }
                    },
                    error: function (xhr) {
                        $btn.prop('disabled', false);
                        $('#msaRejectBtn').prop('disabled', false);
                        const message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Approval failed';
                        if (typeof toastr !== 'undefined') {
                            toastr.error(message);
                        }
                    }
                });
            });

            $('#msaRejectBtn').on('click', function () {
                if (!confirm('Reject this multiple shipment address request?')) {
                    return;
                }

                const $btn = $(this).prop('disabled', true);
                $('#msaApproveBtn').prop('disabled', true);

                $.ajax({
                    url: `/admin/pending-approvals/${approvalId}/rejected`,
                    type: 'post',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    success: function (response) {
                        if (response.status === 'success') {
                            finishAndRedirect(response.message || 'Rejected successfully', 'success');
                        } else {
                            $btn.prop('disabled', false);
                            $('#msaApproveBtn').prop('disabled', false);
                            if (typeof toastr !== 'undefined') {
                                toastr.error(response.message || 'Reject failed');
                            }
                        }
                    },
                    error: function (xhr) {
                        $btn.prop('disabled', false);
                        $('#msaApproveBtn').prop('disabled', false);
                        const message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Reject failed';
                        if (typeof toastr !== 'undefined') {
                            toastr.error(message);
                        }
                    }
                });
            });
        })();
    </script>
@stop
