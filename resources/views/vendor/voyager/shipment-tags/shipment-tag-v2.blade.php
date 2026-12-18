@php
    $shipmentAddresses = collect($order->shipment_addresses ?? []);
@endphp

@if ($shipmentAddresses->count() <= 1)
    {{-- Exact same single-address card as existing shipment tags --}}
    @include('vendor.voyager.shipment-tags.shipment-tag', compact('order'))
@else
    @once
        <style>
            .st-top { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; }
            .st-top .order-no { margin:0; flex:1; min-width:0; }
            .st-chips { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin:8px 0 6px; }
            .st-chip { display:inline-flex; align-items:center; height:24px; padding:0 9px; border-radius:999px; font-size:11px; font-weight:700; line-height:1; white-space:nowrap; color:#fff; }
            .st-chip--paid { background:#15803d; }
            .st-chip--partial { background:#d97706; }
            .st-chip--unpaid { background:#dc2626; }
            .st-chip--zero { background:#0f766e; }
            .st-chip--muted { background:#6b7280; }
            .st-chip--hold { background:#b91c1c; }
            .st-chip--warn { background:#ea580c; }
            .st-chip--info { background:#1d4ed8; }
            .st-chip--term { background:#334155; }
            .st-chip--delivered { background:#059669; }
        </style>
    @endonce
    <?php
    $isZeroInvoice = (float) ($order->total ?? 0) == 0;
    $isNoPaymentTerm = ($order->payment_term_type ?? '') === 'no_payment' || (int) ($order->terms ?? 0) === 1;
    $payChipClass = 'st-chip--unpaid';
    if ($isZeroInvoice || $isNoPaymentTerm) {
        $resultpayment = '0 Payment';
        $payChipClass = 'st-chip--zero';
    } elseif ((int) $order->payment_status === 0) {
        $resultpayment = 'Not Paid';
        $payChipClass = 'st-chip--unpaid';
    } elseif ((int) $order->payment_status === 1) {
        $resultpayment = 'Partially Paid';
        $payChipClass = 'st-chip--partial';
    } elseif ((int) $order->payment_status === 2) {
        $resultpayment = 'Fully Paid';
        $payChipClass = 'st-chip--paid';
    }

    $paymentTermLabel = trim((string) ($order->payment_term_name ?: $order->payment_term_display ?: ''));
    $unVerified = $order->is_verified !== null && (int) $order->is_verified === 0;

    $color = 'red';
    if ($order->change_shipment) {
        $color = 'green';
    }
    $name = $order->name;
    if ($order->company_name) {
        if ($name) {
            $name .= ', ';
        } else {
            $name = '';
        }
        $name .= $order->company_name;
    }

    $searchableShipmentNames = $shipmentAddresses->pluck('display_name')->filter()->implode(' ');

    $isCreditOrFree = \App\PaymentTerm::typeIsOpenAccount($order->payment_term_type ?? null)
        || (float) $order->total == 0;
    $managerApproved = (int) $order->approve_by_manager === 1;
    $isEnable = $managerApproved || (
        empty($order->payment_term_overdue) && (
            $isCreditOrFree
            || (!empty($order->shipment_payment_ok) && !$unVerified)
        )
    );
    $tagLocked = false;

    $showCustomerInfo = (int) ($order->order_country ?? 0) === 3;
    $logisticInfo = $logisticInfo ?? logisticInfo();
    ?>
    <div class="col-md-{{ @$columnClass ?? '3' }} order-detail shipment-tag-order">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <div class="st-top">
                    <h4 class="order-no" style="font-weight: bold">
                        {{ sprintf('%04d', $order->ref_order_id) . date('-Y-m', strtotime($order->job_date)) }}
                    </h4>
                    @if (checkUserRoles('admin'))
                        <label class="toggle-switch">
                            <input type="checkbox" class="order-toggle-shipment-tag" data-order-id="{{ $order->id }}"
                                {{ $isEnable ? 'checked' : '' }} {{ !empty($tagLocked) ? 'disabled' : '' }}>
                            <span class="slider"></span>
                        </label>
                    @endif
                </div>
                @if (!checkUserRoles('shipment_tag_china'))
                    <div class="st-chips">
                        <span class="st-chip {{ $payChipClass }}">{{ $resultpayment }}</span>
                        @if ((int) ($order->is_delivered ?? 0) === 1)
                            <span class="st-chip st-chip--delivered">Delivered</span>
                        @endif
                        @if ($unVerified)
                            <span class="st-chip st-chip--muted">Unverified</span>
                        @endif
                        @if ($paymentTermLabel !== '')
                            <span class="st-chip st-chip--term">Terms: {{ $order->payment_term_name }}</span>
                        @endif
                        @if (!empty($order->payment_term_overdue))
                            <span class="st-chip st-chip--hold">Account Hold</span>
                        @elseif (isset($order->shipment_payment_ok) && empty($order->shipment_payment_ok))
                            <span class="st-chip st-chip--warn">Payment needed</span>
                        @endif
                        @if ((int) $order->approve_by_manager === 1)
                            <span class="st-chip st-chip--info"
                                title="{{ $order->approve_by_name ? 'Approved by ' . $order->approve_by_name : 'Manager Approved' }}">
                                {{ $order->approve_by_name ? 'Approved: ' . $order->approve_by_name : 'Manager Approved' }}
                            </span>
                        @endif
                    </div>
                @endif
                <h5 class="name" style="height:40px;font-weight: bold">{{ $name }}</h5>
                @if ($showCustomerInfo && checkUserRoles('developer'))
                    @php
                        $primaryPhone = trim((string) ($order->customer_phone_no ?? ''));
                        $primaryEmail = trim((string) ($order->customer_email ?? ''));
                        $secondaryPhone = $logisticInfo['phone'];
                        $secondaryEmail = $logisticInfo['email'];
                    @endphp
                    <div class="tag-contact-grid">
                        <div class="tag-contact-col primary">
                            <div class="tag-contact-label">Primary</div>
                            <h5>{{ $primaryPhone !== '' ? $primaryPhone : '—' }}</h5>
                            <h5>{{ $primaryEmail !== '' ? $primaryEmail : '—' }}</h5>
                        </div>
                        <div class="tag-contact-col secondary">
                            <div class="tag-contact-label">Secondary</div>
                            <h5>{{ $secondaryPhone }}</h5>
                            <h5>{{ $secondaryEmail }}</h5>
                        </div>
                    </div>
                @else
                    <h5 style="font-weight: bold">{{ $logisticInfo['phone'] }}</h5>
                    <h5 style="font-weight: bold">{{ $logisticInfo['email'] }}</h5>
                @endif
                <h5 style="font-weight: bold; height: 30px">{{ $order->job_name }}</h5>
                <span class="shipment-name" style="display:none;">{{ $searchableShipmentNames }}</span>

                {{-- Same single-address markup, repeated for each shipment --}}
                @foreach ($shipmentAddresses as $shipAddress)
                    <div class="shipment-address-block">
                        <h5 class="shipment-name" style="font-weight: bold; height: 30px">
                            <spanp class="shipment-icon">s</spanp>{{ $shipAddress->display_name }}
                        </h5>
                        <div class="shipment-address-row">
                            <h6 class="shipment-address">{{ $shipAddress->formatted_address }}</h6>
                            <button type="button" class="btn btn-xs copy-address-btn" title="Copy address">
                                <i class="fa fa-copy"></i>
                            </button>
                        </div>
                        <input type="hidden" class="shipment-address-text" value="{{ $shipAddress->formatted_address }}">
                    </div>
                @endforeach

                <input type="hidden" class="shipmentAddress" value="{{ $order->change_shipment }}">
                <input type="hidden" class="order-date" value="{{ $order->job_date }}">
                <h5 style="font-weight: bold; height: 30px">Service: {{ $order->shipment_service_name }}</h5>
            </div>
        </div>
    </div>
@endif
