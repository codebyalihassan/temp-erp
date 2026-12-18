@extends('voyager::master')

@section('page_header')
    <div class="container-fluid pc-header">
        <div class="pc-header__left">
            <h1 class="page-title pc-title">
                <span class="pc-title__icon"><i class="voyager-dollar"></i></span>
                Payment Chases
            </h1>
            <p class="pc-subtitle">Unpaid / partial balance after ship or delivery — set a promise or snooze follow-up</p>
        </div>
        <div class="pc-header__right">
            <form method="GET" action="{{ route('voyager.payment-chases.index') }}" class="pc-filter" id="pcFilterForm">
                <input type="hidden" name="status" id="status" value="{{ $status }}">
                <div class="pc-filter__group">
                    <label for="customer_id">Customer</label>
                    <select name="customer_id" id="customer_id" class="form-control pc-filter__select select2">
                        <option value="">All customers</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ (string) $selectedCustomerId === (string) $customer->id ? 'selected' : '' }}>
                                {{ $customer->company_name ?: $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if(!empty($canManageAll))
                    <div class="pc-filter__group">
                        <label for="sale_rep_id">Sale rep</label>
                        <select name="sale_rep_id" id="sale_rep_id" class="form-control pc-filter__select select2">
                            <option value="">All sale reps</option>
                            @foreach($saleReps as $saleRep)
                                <option value="{{ $saleRep->id }}" {{ (string) $selectedSaleRepId === (string) $saleRep->id ? 'selected' : '' }}>
                                    {{ $saleRep->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if($selectedCustomerId || ($canManageAll && $selectedSaleRepId) || $status !== 'active')
                    <a href="{{ route('voyager.payment-chases.index') }}" class="pc-filter__clear" title="Clear filters">Clear</a>
                @endif
            </form>
        </div>
    </div>
@stop

@section('css')
    <style>
        .pc-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }
        .pc-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 4px;
            font-weight: 700;
        }
        .pc-title__icon {
            display: inline-flex;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            align-items: center;
            justify-content: center;
            background: #ecfdf5;
            color: #047857;
            font-size: 18px;
        }
        .pc-subtitle {
            margin: 0;
            color: #64748b;
            font-size: 13px;
        }
        .pc-filter {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            margin: 0;
            flex-wrap: wrap;
        }
        .pc-filter__group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .pc-filter label {
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .pc-filter__select {
            min-width: 160px;
            height: 36px;
            border-radius: 8px;
            border-color: #cbd5e1;
        }
        .pc-filter__group .select2-container {
            min-width: 200px;
        }
        .pc-filter__group .select2-container .select2-selection--single {
            height: 36px;
            border-radius: 8px;
            border-color: #cbd5e1;
        }
        .pc-filter__group .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 34px;
            padding-left: 10px;
        }
        .pc-filter__group .select2-container .select2-selection--single .select2-selection__arrow {
            height: 34px;
        }
        .pc-filter__clear {
            display: inline-flex;
            align-items: center;
            height: 36px;
            padding: 0 12px;
            border-radius: 8px;
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .pc-filter__clear:hover {
            background: #e2e8f0;
            color: #334155;
            text-decoration: none;
        }

        .pc-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }
        @media (max-width: 768px) {
            .pc-summary {
                grid-template-columns: 1fr;
            }
        }
        .pc-summary__card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }
        .pc-summary__label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 6px;
        }
        .pc-summary__value {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }
        .pc-summary__card--customers .pc-summary__value { color: #1d4ed8; }
        .pc-summary__card--invoices .pc-summary__value { color: #0f766e; }
        .pc-summary__card--pending .pc-summary__value { color: #b45309; }
        .pc-summary__hint {
            margin-top: 4px;
            font-size: 11px;
            color: #94a3b8;
        }

        .pc-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }
        .pc-tab {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: background .12s ease, border-color .12s ease, color .12s ease;
        }
        .pc-tab:hover {
            background: #f8fafc;
            color: #334155;
            text-decoration: none;
        }
        .pc-tab.is-active {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
        }
        .pc-tab__count {
            display: inline-flex;
            min-width: 22px;
            height: 22px;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            font-size: 11px;
            font-weight: 800;
            padding: 0 6px;
        }
        .pc-tab.is-active .pc-tab__count {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .pc-tab--escalated.is-active {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
        }
        .pc-tab--escalated.is-active .pc-tab__count {
            background: #fee2e2;
            color: #b91c1c;
        }

        .pc-panel {
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            overflow: hidden;
            background: #fff;
        }
        .pc-panel .panel-body {
            padding: 0;
        }

        .pc-table {
            margin: 0;
            background: #fff;
        }
        .pc-table > thead > tr > th {
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            border-bottom: 1px solid #e2e8f0 !important;
            padding: 12px 14px;
            white-space: nowrap;
            vertical-align: middle;
        }
        .pc-table > tbody > tr > td {
            padding: 14px;
            vertical-align: middle;
            border-top: 1px solid #f1f5f9 !important;
            color: #0f172a;
            font-size: 13px;
        }
        .pc-table > tbody > tr:hover {
            background: #f8fafc;
        }

        .pc-inv {
            font-weight: 700;
            color: #2563eb;
            text-decoration: none;
        }
        .pc-inv:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }
        .pc-customer {
            font-weight: 600;
            color: #0f172a;
        }
        .pc-muted {
            color: #94a3b8;
        }
        .pc-order {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            background: #f1f5f9;
            color: #334155;
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-block;
            margin: 0 4px 4px 0;
        }
        .pc-balance {
            font-weight: 700;
            color: #b45309;
            white-space: nowrap;
        }
        .pc-date {
            white-space: nowrap;
            color: #334155;
            font-variant-numeric: tabular-nums;
        }
        .pc-count {
            display: inline-flex;
            min-width: 28px;
            height: 28px;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            font-size: 12px;
        }
        .pc-count.is-warn {
            background: #fef3c7;
            color: #92400e;
        }
        .pc-count.is-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .pc-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
            line-height: 1.2;
        }
        .pc-badge::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }
        .pc-badge--open {
            background: #fff7ed;
            color: #c2410c;
        }
        .pc-badge--promise_hold {
            background: #eff6ff;
            color: #1d4ed8;
        }
        .pc-badge--escalated {
            background: #fef2f2;
            color: #b91c1c;
        }
        .pc-badge--closed {
            background: #ecfdf5;
            color: #047857;
        }
        .pc-ship {
            display: inline-flex;
            align-items: center;
            margin-top: 6px;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
            line-height: 1.2;
        }
        .pc-ship--delivered {
            background: #ecfdf5;
            color: #047857;
        }
        .pc-ship--partial {
            background: #fff7ed;
            color: #c2410c;
        }
        .pc-ship--shipped {
            background: #eff6ff;
            color: #1d4ed8;
        }
        .pc-reason {
            max-width: 260px;
            font-size: 12px;
            color: #334155;
            white-space: normal;
            word-break: break-word;
            line-height: 1.35;
        }
        .pc-reason.is-empty {
            color: #94a3b8;
        }
        .pc-ai {
            margin-top: 8px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            font-size: 11px;
            line-height: 1.4;
            max-width: 280px;
            white-space: normal;
            word-break: break-word;
        }
        .pc-ai.is-ok {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #047857;
        }
        .pc-ai.is-flagged {
            background: #fff7ed;
            border-color: #fed7aa;
            color: #9a3412;
        }
        .pc-ai__label {
            display: block;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: 3px;
            font-size: 10px;
        }
        .pc-reason-tools {
            margin-top: 8px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            max-width: 280px;
        }
        .pc-reason-tools__btns {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .pc-btn--ai {
            background: #0f766e;
            color: #fff;
        }
        .pc-btn--send {
            background: #7c3aed;
            color: #fff;
        }

        .pc-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            min-width: 220px;
        }
        .pc-btn {
            display: inline-block;
            border: none;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
            transition: transform .08s ease, box-shadow .12s ease, opacity .12s ease;
        }
        .pc-btn:hover {
            opacity: .92;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .12);
        }
        .pc-btn:active {
            transform: translateY(1px);
        }
        .pc-btn--10,
        .pc-btn--30 {
            background: #2563eb;
            color: #fff;
        }
        .pc-btn--custom {
            background: #e2e8f0;
            color: #334155;
        }
        .pc-btn--snooze {
            background: #f59e0b;
            color: #fff;
        }
        .pc-note {
            margin-top: 6px;
            font-size: 11px;
            color: #64748b;
            max-width: 280px;
        }
        .pc-closed {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
        }

        .pc-empty {
            text-align: center;
            padding: 48px 16px !important;
            color: #94a3b8;
        }
        .pc-empty__title {
            display: block;
            font-size: 15px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 4px;
        }

        .pc-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 12px 14px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .pc-pagination__meta {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
        }
        .pc-pagination .pagination {
            margin: 0;
        }
        .pc-pagination .page-item .page-link,
        .pc-pagination .pagination > li > a,
        .pc-pagination .pagination > li > span {
            border-radius: 6px;
            margin: 0 2px;
            color: #334155;
            border-color: #e2e8f0;
            min-width: 34px;
            text-align: center;
        }
        .pc-pagination .page-item.active .page-link,
        .pc-pagination .pagination > .active > span,
        .pc-pagination .pagination > .active > a {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        #customPromiseModal .modal-content {
            border-radius: 12px;
            overflow: hidden;
            border: 0;
            box-shadow: 0 20px 40px rgba(15, 23, 42, .18);
        }
        #customPromiseModal .modal-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        #customPromiseModal .modal-title {
            font-weight: 700;
        }
    </style>
@stop

@section('content')
    @php
        $summary = $summary ?? ['customers_count' => 0, 'invoices_count' => 0, 'pending_amount' => 0];
        $statusCounts = $statusCounts ?? ['active' => 0, 'open' => 0, 'promise_hold' => 0, 'escalated' => 0, 'closed' => 0];
        $statusTabs = [
            'active' => 'Active',
            'open' => 'Open',
            'promise_hold' => 'Promise hold',
            'escalated' => 'No response',
            'closed' => 'Closed',
        ];
        $tabQuery = array_filter([
            'customer_id' => $selectedCustomerId,
            'sale_rep_id' => !empty($canManageAll) ? $selectedSaleRepId : null,
        ], function ($v) {
            return $v !== null && $v !== '';
        });
    @endphp
    <div class="page-content browse container-fluid">
        <div class="pc-summary">
            <div class="pc-summary__card pc-summary__card--customers">
                <span class="pc-summary__label">Customers</span>
                <div class="pc-summary__value">{{ number_format($summary['customers_count']) }}</div>
                <div class="pc-summary__hint">Distinct customers in current filters</div>
            </div>
            <div class="pc-summary__card pc-summary__card--invoices">
                <span class="pc-summary__label">Invoices</span>
                <div class="pc-summary__value">{{ number_format($summary['invoices_count']) }}</div>
                <div class="pc-summary__hint">Chase invoices in current filters</div>
            </div>
            <div class="pc-summary__card pc-summary__card--pending">
                <span class="pc-summary__label">Payment pending</span>
                <div class="pc-summary__value">${{ number_format($summary['pending_amount'], 2) }}</div>
                <div class="pc-summary__hint">Remaining balance to collect</div>
            </div>
        </div>

        <div class="pc-tabs">
            @foreach($statusTabs as $tabKey => $tabLabel)
                <a href="{{ route('voyager.payment-chases.index', array_merge($tabQuery, ['status' => $tabKey])) }}"
                   class="pc-tab {{ $tabKey === 'escalated' ? 'pc-tab--escalated' : '' }} {{ $status === $tabKey ? 'is-active' : '' }}">
                    {{ $tabLabel }}
                    <span class="pc-tab__count">{{ number_format($statusCounts[$tabKey] ?? 0) }}</span>
                </a>
            @endforeach
        </div>

        <div class="panel panel-bordered pc-panel">
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table pc-table">
                        <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Order</th>
                            <th>Sales</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Promise</th>
                            <th>Next ask</th>
                            <th>Unanswered</th>
                            <th>Sales reason</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($chases as $chase)
                            @php
                                $invoice = $chase->invoice;
                                $remaining = $invoice ? $service->remainingBalance($invoice) : 0;
                                $isClosed = $chase->status === 'closed';
                                $statusClass = 'pc-badge--' . $chase->status;
                                $unanswered = (int) $chase->unanswered_chase_count;
                                $countClass = $unanswered >= 3 ? 'is-danger' : ($unanswered > 0 ? 'is-warn' : '');
                                $statusLabels = [
                                    'open' => 'Open',
                                    'promise_hold' => 'Promise hold',
                                    'escalated' => 'No response',
                                    'closed' => 'Closed',
                                ];
                                $statusLabel = $statusLabels[$chase->status] ?? str_replace('_', ' ', $chase->status);
                                $limits = $isClosed ? null : $service->getPromiseLimits($chase);
                                $maxDays = $limits['max_days'] ?? 30;
                                $maxDate = $limits['max_date'] ?? date('Y-m-d', strtotime('+30 days'));
                                $allowedDays = $limits['allowed_quick_days'] ?? [5, 10];
                                $pastDelivery = !empty($limits['past_delivery']);
                                $deliveryStatus = $service->getOrderDeliveryStatus($chase);
                                $salesNote = trim((string) $chase->last_sales_note);
                                $aiFlagged = false;
                                $aiMessage = '';
                                if (!empty($canManageAll)) {
                                    $aiFlagged = (bool) $chase->last_ai_flagged;
                                    $aiMessage = trim((string) ($chase->last_ai_response ?? ''));
                                    if ($aiMessage === '' && $salesNote !== '') {
                                        try {
                                            $aiLive = $service->reviewSalesReason($chase, $salesNote);
                                            $aiMessage = trim((string) ($aiLive['message'] ?? ''));
                                            $aiFlagged = empty($aiLive['valid']);
                                        } catch (\Throwable $e) {
                                            $aiMessage = '';
                                        }
                                    } elseif ($aiMessage === '') {
                                        $aiLog = collect($chase->logs)->firstWhere('action', 'ai_review');
                                        $aiMeta = is_array(optional($aiLog)->meta) ? $aiLog->meta : null;
                                        if ($aiMeta) {
                                            $aiMessage = trim((string) ($aiMeta['message'] ?? ''));
                                            $aiFlagged = array_key_exists('valid', $aiMeta) && !$aiMeta['valid'];
                                        }
                                    }
                                }
                            @endphp
                            <tr data-chase-id="{{ $chase->id }}"
                                data-max-days="{{ $maxDays }}"
                                data-max-date="{{ $maxDate }}"
                                data-past-delivery="{{ $pastDelivery ? '1' : '0' }}"
                                data-delivery-date="{{ $limits['delivery_date'] ?? '' }}">
                                <td>
                                    @if($invoice)
                                        <a class="pc-inv" href="{{ url('/admin/query-account/'.$invoice->id) }}" target="_blank">
                                            {{ $invoice->inv_ref }}
                                        </a>
                                    @else
                                        <span class="pc-muted">#{{ $chase->invoice_id }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="pc-customer">
                                        {{ optional(optional($invoice)->customer)->company_name ?? optional(optional($invoice)->customer)->name ?? '—' }}
                                    </div>
                                </td>
                                <td>
                                    @php $orderNos = $service->displayOrderNumbers($chase); @endphp
                                    @if(!empty($orderNos))
                                        @foreach($orderNos as $orderNo)
                                            <span class="pc-order">#{{ $orderNo }}</span>
                                        @endforeach
                                        <div>
                                            <span class="pc-ship pc-ship--{{ $deliveryStatus['key'] }}">{{ $deliveryStatus['label'] }}</span>
                                        </div>
                                        @if(!empty($limits['delivery_date']) && $deliveryStatus['key'] === 'delivered')
                                            <div class="pc-muted" style="font-size:11px;margin-top:4px;">{{ $limits['delivery_date'] }}</div>
                                        @endif
                                    @else
                                        <span class="pc-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ optional($chase->saleRep)->name ?? '—' }}</td>
                                <td class="pc-balance">${{ number_format($remaining, 2) }}</td>
                                <td>
                                    <span class="pc-badge status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="promise-date pc-date">{{ optional($chase->promised_pay_date)->toDateString() ?? '—' }}</td>
                                <td class="next-ask pc-date">{{ optional($chase->next_ask_at)->toDateString() ?? '—' }}</td>
                                <td>
                                    <span class="unanswered pc-count {{ $countClass }}">{{ $unanswered }}</span>
                                </td>
                                <td>
                                    <div class="chase-note pc-reason {{ $salesNote === '' ? 'is-empty' : '' }}">
                                        <strong style="display:block;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:#64748b;margin-bottom:3px;">Sale rep reason</strong>
                                        <span class="chase-note-text">{{ $salesNote !== '' ? $salesNote : '—' }}</span>
                                    </div>
                                    @if(!empty($canManageAll))
                                        <div class="chase-ai pc-ai {{ $aiFlagged ? 'is-flagged' : 'is-ok' }}" @if($aiMessage === '') style="display:none;" @endif>
                                            <span class="pc-ai__label">Reply</span>
                                            <span class="chase-ai-msg">{{ $aiMessage }}</span>
                                        </div>
                                        @if(!$isClosed)
                                            <div class="pc-reason-tools">
                                                <div class="pc-reason-tools__btns">
                                                    <button type="button" class="pc-btn pc-btn--ai chase-ai-regen" title="Clear old reply and generate a new one">
                                                        Regenerate reply
                                                    </button>
                                                    <button type="button" class="pc-btn pc-btn--send chase-ai-send">
                                                        Send + order info
                                                    </button>
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @if(!$isClosed)
                                        <div class="pc-actions">
                                            @foreach($allowedDays as $dayOpt)
                                                <button type="button" class="pc-btn pc-btn--10 chase-promise" data-days="{{ $dayOpt }}">{{ $dayOpt }} days</button>
                                            @endforeach
                                            <button type="button" class="pc-btn pc-btn--custom chase-custom">Custom</button>
                                            <button type="button" class="pc-btn pc-btn--snooze chase-snooze">Tomorrow</button>
                                        </div>
                                        <div class="pc-limit-hint text-muted" style="font-size:11px;margin-top:4px;">
                                            @if($pastDelivery)
                                                30 days after delivery passed{{ !empty($limits['delivery_date']) ? ' ('.$limits['delivery_date'].')' : '' }} — max 2 days
                                            @elseif(!empty($limits['delivery_date']))
                                                Promise window until {{ $maxDate }}
                                            @else
                                                Max {{ $maxDays }} days
                                            @endif
                                        </div>
                                    @else
                                        <span class="pc-closed">Closed · {{ $chase->close_reason }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="pc-empty">
                                    <span class="pc-empty__title">No payment chases found</span>
                                    Try another status filter, or wait for the daily chase job.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pc-pagination">
                    <div class="pc-pagination__meta">
                        Showing {{ $chases->firstItem() ?? 0 }}–{{ $chases->lastItem() ?? 0 }}
                        of {{ $chases->total() }}
                    </div>
                    @if($chases->hasPages())
                        <div>{{ $chases->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="customPromiseModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Custom promise date</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="custom_chase_id">
                    <div class="form-group">
                        <label>Promised pay date</label>
                        <input type="date" class="form-control" id="custom_promised_pay_date" min="{{ date('Y-m-d') }}">
                        <small class="text-muted" id="custom_max_hint"></small>
                    </div>
                    <div class="form-group">
                        <label>Comment <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="custom_note" rows="2" required placeholder="e.g. Customer said Net 15"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveCustomPromise">Save promise</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            if ($.fn.select2) {
                $('#customer_id, #sale_rep_id').select2({
                    width: 'style',
                    placeholder: 'All',
                    allowClear: true
                }).on('change', function () {
                    this.form.submit();
                });
            }

            const csrf = '{{ csrf_token() }}';
            const canManageAll = {{ !empty($canManageAll) ? 'true' : 'false' }};

            function statusClass(status) {
                return 'pc-badge status-badge pc-badge--' + status;
            }

            function statusLabel(status) {
                const labels = {
                    open: 'Open',
                    promise_hold: 'Promise hold',
                    escalated: 'No response',
                    closed: 'Closed',
                };
                return labels[status] || String(status || '').replace(/_/g, ' ');
            }

            function askRequiredComment(title) {
                const note = prompt(title, '');
                if (note === null) {
                    return null; // cancelled
                }
                const trimmed = String(note).trim();
                if (trimmed.length < 3) {
                    toastr.error('Comment is required (min 3 characters)');
                    return null;
                }
                return trimmed;
            }

            function postChase(url, data, row) {
                return $.ajax({
                    url: url,
                    method: 'POST',
                    data: Object.assign({_token: csrf}, data),
                }).done(function (res) {
                    if (res.status === 'success') {
                        if (canManageAll && res.ai_review && res.ai_review.valid === false) {
                            toastr.warning(res.ai_review.message || res.message || 'Reply flagged');
                        } else {
                            toastr.success(res.message || 'Updated');
                        }
                        if (res.chase && row) {
                            row.find('.promise-date').text(res.chase.promised_pay_date || '—');
                            row.find('.next-ask').text(res.chase.next_ask_at || '—');
                            row.find('.unanswered').text(res.chase.unanswered_chase_count);
                            const unanswered = parseInt(res.chase.unanswered_chase_count || 0, 10);
                            row.find('.unanswered')
                                .removeClass('is-warn is-danger')
                                .addClass(unanswered >= 3 ? 'is-danger' : (unanswered > 0 ? 'is-warn' : ''));
                            const label = statusLabel(res.chase.status);
                            row.find('.status-badge')
                                .attr('class', statusClass(res.chase.status))
                                .text(label);
                            if (res.chase.last_sales_note) {
                                row.find('.chase-note').removeClass('is-empty');
                                row.find('.chase-note-text').text(res.chase.last_sales_note);
                            }
                            if (canManageAll) {
                                applyAiToRow(row, res);
                            }
                        }
                    } else {
                        toastr.error(res.message || 'Failed');
                    }
                }).fail(function (xhr) {
                    let msg = 'Request failed';
                    if (xhr.responseJSON) {
                        if (xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        } else if (xhr.responseJSON.errors && xhr.responseJSON.errors.note) {
                            msg = xhr.responseJSON.errors.note[0];
                        }
                    }
                    toastr.error(msg);
                });
            }

            function applyAiToRow(row, res) {
                const aiMsg = (res.ai_review && res.ai_review.message)
                    || (res.chase && res.chase.last_ai_response)
                    || '';
                const aiFlagged = (res.ai_review && res.ai_review.valid === false)
                    || !!(res.chase && res.chase.last_ai_flagged);
                if (aiMsg) {
                    row.find('.chase-ai')
                        .removeClass('is-ok is-flagged')
                        .addClass(aiFlagged ? 'is-flagged' : 'is-ok')
                        .show();
                    row.find('.chase-ai .pc-ai__label').text('Reply');
                    row.find('.chase-ai-msg').text(aiMsg);
                } else {
                    row.find('.chase-ai').hide();
                    row.find('.chase-ai-msg').text('');
                }
            }

            function rowNote(row) {
                let note = String(row.find('.chase-note-text').text() || '').trim();
                if (note === '—') {
                    note = '';
                }
                return note;
            }

            $(document).on('click', '.chase-ai-regen', function () {
                const btn = $(this);
                const row = btn.closest('tr');
                const id = row.data('chase-id');
                const note = rowNote(row);
                if (note.length < 3) {
                    toastr.error('Sale-rep reason is required (min 3 characters)');
                    return;
                }
                btn.prop('disabled', true).text('Generating...');
                postChase('/admin/payment-chases/' + id + '/reason', {note: note, force: 1}, row)
                    .always(function () {
                        btn.prop('disabled', false).text('Regenerate reply');
                    });
            });

            $(document).on('click', '.chase-ai-send', function () {
                const btn = $(this);
                const row = btn.closest('tr');
                const id = row.data('chase-id');
                const note = rowNote(row);
                if (note.length < 3) {
                    toastr.error('Sale-rep reason is required (min 3 characters)');
                    return;
                }
                if (!confirm('Send order info + reply to sale rep?')) {
                    return;
                }
                btn.prop('disabled', true).text('Sending...');
                postChase('/admin/payment-chases/' + id + '/send-ai', {note: note}, row)
                    .always(function () {
                        btn.prop('disabled', false).text('Send + order info');
                    });
            });

            $(document).on('click', '.chase-promise', function () {
                const row = $(this).closest('tr');
                const id = row.data('chase-id');
                const days = parseInt($(this).data('days'), 10);
                const maxDays = parseInt(row.data('max-days'), 10) || 30;
                if (days > maxDays) {
                    toastr.error(row.data('past-delivery') == '1'
                        ? '30 days after delivery have passed. Max 2 days allowed.'
                        : 'Cannot exceed 30 days after delivery.');
                    return;
                }
                const note = askRequiredComment('Comment required for ' + days + ' day promise:');
                if (!note) {
                    return;
                }
                postChase('/admin/payment-chases/' + id + '/promise', {days: days, note: note}, row);
            });

            $(document).on('click', '.chase-snooze', function () {
                const row = $(this).closest('tr');
                const id = row.data('chase-id');
                const note = askRequiredComment('Comment required to snooze until tomorrow:');
                if (!note) {
                    return;
                }
                postChase('/admin/payment-chases/' + id + '/snooze', {note: note}, row);
            });

            $(document).on('click', '.chase-custom', function () {
                const row = $(this).closest('tr');
                const maxDate = row.data('max-date');
                const maxDays = row.data('max-days');
                const past = row.data('past-delivery') == '1';
                $('#custom_chase_id').val(row.data('chase-id'));
                $('#custom_promised_pay_date').attr('max', maxDate).val('');
                $('#custom_note').val('');
                $('#custom_max_hint').text(
                    past
                        ? '30 days after delivery passed — max 2 days (until ' + maxDate + ')'
                        : 'Promise allowed until ' + maxDate
                );
                $('#customPromiseModal').data('row', row).modal('show');
            });

            $('#saveCustomPromise').on('click', function () {
                const id = $('#custom_chase_id').val();
                const date = $('#custom_promised_pay_date').val();
                const note = String($('#custom_note').val() || '').trim();
                const row = $('#customPromiseModal').data('row');
                const maxDate = row ? row.data('max-date') : null;
                if (!date) {
                    toastr.error('Select a date');
                    return;
                }
                if (maxDate && date > maxDate) {
                    toastr.error('Date exceeds allowed max (' + maxDate + ')');
                    return;
                }
                if (note.length < 3) {
                    toastr.error('Comment is required (min 3 characters)');
                    return;
                }
                postChase('/admin/payment-chases/' + id + '/promise', {
                    promised_pay_date: date,
                    note: note
                }, row).done(function () {
                    $('#customPromiseModal').modal('hide');
                });
            });
        })();
    </script>
@stop
