@php
    $broughtForward = $broughtForward ?? 0;
    $carriedForward = $carriedForward ?? 0;
    $totalCommission = $totalCommission ?? 0;
    $totalPayout = $totalPayout ?? 0;
    $remainingInPeriod = $remainingInPeriod ?? 0;
    $monthWise = $monthWise ?? [];
    $companyWise = $companyWise ?? [];
    $monthWiseByYear = collect($monthWise)->groupBy(function ($row) {
        return substr($row['month_start'] ?? '', 0, 4);
    })->sortKeysDesc();
    $yearWiseTotals = [];
    foreach ($monthWiseByYear as $year => $monthsCollection) {
        $monthsList = $monthsCollection->values();
        $first = $monthsList->first();
        $last = $monthsList->last();
        $yearWiseTotals[$year] = [
            'brought_forward' => $first['brought_forward'] ?? 0,
            'commission' => $monthsList->sum('commission'),
            'payout' => $monthsList->sum('payout'),
            'carried_forward' => $last['carried_forward'] ?? 0,
        ];
    }
@endphp

<style>
    .referral-ledger-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
        padding: 16px 20px;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }
    .referral-ledger-summary .summary-item {
        text-align: center;
        padding: 10px 12px;
        border-radius: 8px;
        background: #fff;
        border: 1px solid #e2e8f0;
    }
    .referral-ledger-summary .summary-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .referral-ledger-summary .summary-value {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
    }
    .referral-ledger-summary .summary-item.brought .summary-value { color: #0ea5e9; }
    .referral-ledger-summary .summary-item.commission .summary-value { color: #22c55e; }
    .referral-ledger-summary .summary-item.payout .summary-value { color: #ef4444; }
    .referral-ledger-summary .summary-item.carried .summary-value { color: #8b5cf6; }

    /* Ledger-style table */
    .referral-ledger-book {
        background: #fefefe;
        border: 1px solid #c9b896;
        border-radius: 4px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08), inset 0 0 0 1px rgba(201,184,150,0.2);
        overflow: hidden;
        font-size: 13px;
    }
    .referral-ledger-book .ledger-title-row {
        background: linear-gradient(180deg, #2c2416 0%, #3d3220 100%);
        color: #f5ecd8;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 10px 12px;
    }
    .referral-ledger-book .table {
        margin-bottom: 0;
        border-collapse: collapse;
    }
    .referral-ledger-book .table thead th {
        background: #3d3220;
        color: #b88f35;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 10px 12px;
        border: 1px solid #5c4d32;
        text-align: left;
    }
    .referral-ledger-book .table thead th.ledger-num {
        text-align: right;
    }
    .referral-ledger-book .table tbody td {
        padding: 8px 12px;
        border: 1px solid #e8e0d0;
        vertical-align: middle;
    }
    .referral-ledger-book .table tbody td.ledger-num {
        text-align: right;
        font-family: 'Consolas', 'Monaco', monospace;
    }
    .referral-ledger-book .table tbody tr:nth-child(even) {
        background: #fdfbf7;
    }
    .referral-ledger-book .table tbody tr:hover {
        background: #f8f4ec;
    }
    .referral-ledger-book .table .row-brought,
    .referral-ledger-book .table .row-carried {
        background: #f5f0e6 !important;
        font-weight: 600;
        border-top: 2px solid #c9b896;
    }
    .referral-ledger-book .table .row-brought td {
        color: #0e7490;
    }
    .referral-ledger-book .table .row-carried td {
        color: #6d28d9;
    }
    .referral-ledger-book .table .row-ledger-out {
        background: #fffaf0 !important;
    }
    .referral-ledger-book .table .narration-cell {
        max-width: 320px;
        color: #374151;
    }
    .referral-ledger-book .table .debit-cell {
        color: #15803d;
        font-weight: 600;
    }
    .referral-ledger-book .table .credit-cell {
        color: #b91c1c;
        font-weight: 600;
    }
    .referral-ledger-book .table .balance-cell {
        font-weight: 700;
        color: #1e293b;
    }
    .referral-ledger-book .table .ref-link {
        color: #2563eb;
        text-decoration: none;
    }
    .referral-ledger-book .table .ref-link:hover {
        text-decoration: underline;
    }
    .text-link, .payment-image{
        cursor: pointer;
        color: #b88f35;
    }

    /* Brought forward group sections */
    .referral-bf-group {
        margin-bottom: 24px;
    }
    .referral-bf-group .bf-group-title {
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #1e293b;
        margin-bottom: 0;
        padding: 12px 14px;
        border-bottom: none;
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        user-select: none;
        list-style: none;
        border-radius: 8px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
    }
    .referral-bf-group .bf-group-title::-webkit-details-marker,
    .referral-bf-group .bf-group-title::marker {
        display: none;
    }
    .referral-bf-group .bf-group-title .bf-toggle-icon {
        margin-left: auto;
        font-size: 10px;
        color: #64748b;
        transition: transform 0.2s ease;
    }
    .referral-bf-group[open] .bf-group-title .bf-toggle-icon {
        transform: rotate(90deg);
    }
    .referral-bf-group .bf-group-body {
        margin-top: 12px;
    }
    .referral-bf-group.referral-bf-year {
        margin-bottom: 10px;
    }
    .referral-bf-group.referral-bf-year .bf-year-title {
        font-size: 13px;
        font-weight: 600;
        padding: 10px 12px;
        background: #e2e8f0;
        border-color: #cbd5e1;
    }
    .referral-bf-group.referral-bf-year .bf-year-title .bf-year-summary-inline {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 8px 14px;
        font-size: 12px;
        font-weight: 500;
        margin-left: 12px;
    }
    .referral-bf-group.referral-bf-year .bf-year-title .bf-year-summary-inline .yr-bf { color: #0ea5e9; }
    .referral-bf-group.referral-bf-year .bf-year-title .bf-year-summary-inline .yr-comm { color: #16a34a; }
    .referral-bf-group.referral-bf-year .bf-year-title .bf-year-summary-inline .yr-pay { color: #dc2626; }
    .referral-bf-group.referral-bf-year .bf-year-title .bf-year-summary-inline .yr-cf { color: #7c3aed; }
    .referral-bf-group.referral-bf-year .bf-group-body {
        margin-top: 8px;
        margin-left: 12px;
    }
    .referral-bf-group.referral-bf-year .bf-year-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 14px 20px;
        font-size: 12px;
        padding: 8px 12px;
        margin-bottom: 10px;
        background: #f8fafc;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
    }
    .referral-bf-group.referral-bf-year .bf-year-summary span {
        white-space: nowrap;
    }
    .referral-bf-group.referral-bf-year .bf-year-summary .yr-bf { color: #0ea5e9; font-weight: 600; }
    .referral-bf-group.referral-bf-year .bf-year-summary .yr-comm { color: #16a34a; font-weight: 600; }
    .referral-bf-group.referral-bf-year .bf-year-summary .yr-pay { color: #dc2626; font-weight: 600; }
    .referral-bf-group.referral-bf-year .bf-year-summary .yr-cf { color: #7c3aed; font-weight: 600; }
    .referral-bf-group .bf-group-title .icon {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        background: linear-gradient(135deg, #3d3220 0%, #5c4d32 100%);
        color: #f5ecd8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }
    .referral-bf-group .bf-table-wrap {
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }
    .referral-bf-group .bf-table-wrap table {
        width: 100%;
        margin: 0;
        font-size: 13px;
        border-collapse: collapse;
    }
    .referral-bf-group .bf-table-wrap thead th {
        background: linear-gradient(180deg, #334155 0%, #475569 100%);
        color: #f8fafc;
        font-weight: 600;
        padding: 10px 14px;
        text-align: left;
    }
    .referral-bf-group .bf-table-wrap thead th.text-right {
        text-align: right;
    }
    .referral-bf-group .bf-table-wrap tbody td {
        padding: 10px 14px;
        border-bottom: 1px solid #f1f5f9;
    }
    .referral-bf-group .bf-table-wrap tbody tr:last-child td {
        border-bottom: none;
    }
    .referral-bf-group .bf-table-wrap tbody tr:nth-child(even) {
        background: #f8fafc;
    }
    .referral-bf-group .bf-table-wrap tbody tr:hover {
        background: #f1f5f9;
    }
    .referral-bf-group .bf-table-wrap .num {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }
    .referral-bf-group .bf-table-wrap .month-name {
        font-weight: 600;
        color: #334155;
    }
    .referral-bf-group .bf-table-wrap .company-name {
        font-weight: 500;
        color: #334155;
    }
    .referral-bf-group .bf-table-wrap .bf-val { color: #0ea5e9; font-weight: 600; }
    .referral-bf-group .bf-table-wrap .comm-val { color: #16a34a; font-weight: 600; }
    .referral-bf-group .bf-table-wrap .pay-val { color: #dc2626; font-weight: 600; }
    .referral-bf-group .bf-table-wrap .cf-val { color: #7c3aed; font-weight: 600; }
    .referral-bf-empty {
        text-align: center;
        padding: 20px;
        color: #64748b;
        font-size: 13px;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px dashed #e2e8f0;
    }
</style>

<div class="referral-ledger-summary">
    <div class="summary-item brought">
        <div class="summary-label">Brought forward</div>
        <div class="summary-value">{{ number_format($broughtForward) }}</div>
    </div>
    <div class="summary-item commission">
        <div class="summary-label">+ Commission (period)</div>
        <div class="summary-value">{{ number_format($totalCommission) }}</div>
    </div>
    <div class="summary-item payout">
        <div class="summary-label">− Payout (period)</div>
        <div class="summary-value">{{ number_format($totalPayout) }}</div>
    </div>
    <div class="summary-item carried">
        <div class="summary-label">Carried forward</div>
        <div class="summary-value">{{ number_format($carriedForward) }}</div>
    </div>
</div>

@if(count($monthWise) > 0)
<details class="referral-bf-group">
    <summary class="bf-group-title"><span class="icon">M</span> Brought Forward by Month <span class="bf-toggle-icon">▶</span></summary>
    <div class="bf-group-body">
        @foreach($monthWiseByYear as $year => $months)
        @php $yt = $yearWiseTotals[$year] ?? []; @endphp
        <details class="referral-bf-group referral-bf-year">
            <summary class="bf-group-title bf-year-title">
                <span>Year {{ $year }}</span>
                <span class="bf-year-summary-inline">
                    <span class="yr-bf">BF: {{ number_format($yt['brought_forward'] ?? 0) }}</span>
                    <span class="yr-comm">+{{ number_format($yt['commission'] ?? 0) }}</span>
                    <span class="yr-pay">−{{ number_format($yt['payout'] ?? 0) }}</span>
                    <span class="yr-cf">CF: {{ number_format($yt['carried_forward'] ?? 0) }}</span>
                </span>
                <span class="bf-toggle-icon">▶</span>
            </summary>
            <div class="bf-group-body">
                <div class="bf-year-summary">
                    <span class="yr-bf">Brought forward: {{ number_format($yt['brought_forward'] ?? 0) }}</span>
                    <span class="yr-comm">Commission: {{ number_format($yt['commission'] ?? 0) }}</span>
                    <span class="yr-pay">Payout: {{ number_format($yt['payout'] ?? 0) }}</span>
                    <span class="yr-cf">Carried forward: {{ number_format($yt['carried_forward'] ?? 0) }}</span>
                </div>
                <div class="bf-table-wrap table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="text-right">Brought Forward</th>
                                <th class="text-right">Commission</th>
                                <th class="text-right">Payout</th>
                                <th class="text-right">Carried Forward</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($months as $row)
                            <tr>
                                <td class="month-name">{{ $row['month_label'] }}</td>
                                <td class="num bf-val">{{ number_format($row['brought_forward']) }}</td>
                                <td class="num comm-val">{{ number_format($row['commission']) }}</td>
                                <td class="num pay-val">{{ number_format($row['payout']) }}</td>
                                <td class="num cf-val">{{ number_format($row['carried_forward']) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </details>
        @endforeach
    </div>
</details>
@endif

@if(count($companyWise) > 0)
<details class="referral-bf-group">
    <summary class="bf-group-title"><span class="icon">C</span> Brought Forward by Company (Customers) <span class="bf-toggle-icon">▶</span></summary>
    <div class="bf-group-body">
        <div class="bf-table-wrap table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Company</th>
                        <th class="text-right">Brought Forward</th>
                        <th class="text-right">Commission (this period)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($companyWise as $row)
                    <tr>
                        <td class="company-name">{{ $row['company_name'] }}</td>
                        <td class="num bf-val">{{ number_format($row['brought_forward']) }}</td>
                        <td class="num comm-val">{{ number_format($row['commission_in_period']) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</details>
@endif

<div class="referral-ledger-book table-responsive">
    <div class="ledger-title-row">Referral Commission Ledger</div>
    <table class="table table-hover tablemain" style="width:100%;">
        <thead>
            <tr>
                <th>Date</th>
                <th>Narration</th>
                <th class="ledger-num">Debit</th>
                <th class="ledger-num">Credit</th>
                <th class="ledger-num">Balance</th>
            </tr>
        </thead>
        <tbody>
            <tr class="row-brought">
                <td>—</td>
                <td class="narration-cell" style="font-style: italic;">Brought forward (opening balance)</td>
                <td class="ledger-num">—</td>
                <td class="ledger-num">—</td>
                <td class="ledger-num balance-cell">{{ number_format($broughtForward) }}</td>
            </tr>
            @php $runningLedger = $broughtForward; @endphp
            @foreach($commissionLogs as $commissionLog)
                @php
                    if ($commissionLog->type == 'out') {
                        $runningLedger -= $commissionLog->amount;
                    } else {
                        $runningLedger += $commissionLog->amount;
                    }
                @endphp
                <tr class="commission-log-row {{ $commissionLog->type == 'out' ? 'row-ledger-out' : '' }}"
                    data-created-at="{{ $commissionLog->created_at }}"
                    data-amount="{{ $commissionLog->amount }}">
                    <td>
                        <span>{{ date('d M Y', strtotime($commissionLog->date ?? $commissionLog->created_at)) }}</span>
                        <br><span style="font-size:11px; color:#94a3b8;">{{ date('h:i A', strtotime($commissionLog->date ?? $commissionLog->created_at)) }}</span>
                    </td>
                    <td class="narration-cell">
                        @if($commissionLog->type == 'out')
                            {{ $commissionLog->description ?: 'Payout / Ledger adjustment' }}
                        @else
                            @php
                                $inv = optional($commissionLog->payment)->invoice;
                                $invRef = $inv ? ($inv->inv_ref ?? null) : null;
                                $orderRef = $inv && $inv->querymain ? ($inv->querymain->order_ref ?? null) : null;
                                $customer = $inv && $inv->customer ? ($inv->customer->company_name ?? null) : null;
                                $invoiceTotal = $inv ? ($inv->total ?? null) : null;
                                $amountReceived = $commissionLog->payment ? ($commissionLog->payment->amount ?? null) : null;
                                $commissionPct = $commissionLog->commission ?? null;
                                $narration = 'Commission for';
                                if ($invRef || $orderRef) {
                                    $invTxt = '';
                                    if($invRef){
                                        $invLink = 'rfq-reports?type=ref&record_id=' . $inv->id . '&module=3';
                                        $invTxt = ' Invoice <span class="text-link" data-link="' . $invLink . '">' . $invRef . '</span>';
                                    }
                                    $narration .= $invTxt;
                                    if ($orderRef){
                                        $narration .= $invRef ? ' / ' : ' ';
                                        $orderLink = 'us-customer-order-latests/calculate_price/web/' . $inv->po_num . '/edit';
                                        $narration .= 'Order <span class="text-link" data-link="' . $orderLink . '">' . $orderRef . '</span>';
                                    }
                                }
                                if ($customer) $narration .= ' – ' . $customer;
                                if ($inv && $invoiceTotal !== null && $invoiceTotal !== '') {
                                    $gross = (float) ($inv->sub_total ?? 0);
                                    $commissionAmount = (float) ($inv->commission_amount ?? 0);
                                    $withoutCommission = $gross - $commissionAmount;
                                    $pct = $gross > 0 ? round(($commissionAmount / $withoutCommission) * 100,2) : 0;
                                    $totalInvoiceCommission = $commissionAmount;
                                    $paymentCommission = (float) $commissionLog->amount;
                                    $receivedText = ($amountReceived !== null && $amountReceived !== '')
                                        ? '<span class="payment-image" data-image="'.$commissionLog->payment->image.'">'. number_format((float) $amountReceived, 2) .'</span>'
                                        : '—';
                                    $narration .= '<br>Invoice Total: ' . number_format($gross, 2)
                                        . ' | Net Invoice: ' . number_format($withoutCommission, 2);
                                    $narration .= '<br>Payment Received: ' . $receivedText;
                                    $narration .= '<br>Commission: ' . rtrim(rtrim(number_format($pct, 2), '0'), '.') . '%'
                                        . ' | Total Commission: ' . number_format($totalInvoiceCommission, 2)
                                        . ' | Payment Commission: ' . number_format($paymentCommission, 2);
                                } elseif ($amountReceived !== null && $amountReceived !== '') {
                                    $narration .= '<br>Payment Received: <span class="payment-image" data-image="'.$commissionLog->payment->image.'">'. number_format((float) $amountReceived, 2) .'</span>';
                                }
                            @endphp
                            {!! $narration ?: 'Commission earned' !!}
                        @endif
                    </td>
                    @if($commissionLog->type == 'in')
                        <td class="ledger-num debit-cell">{{ number_format($commissionLog->amount) }}</td>
                        <td class="ledger-num">—</td>
                    @else
                        <td class="ledger-num">—</td>
                        <td class="ledger-num credit-cell">{{ number_format(abs($commissionLog->amount)) }}</td>
                    @endif
                    <td class="ledger-num balance-cell">{{ number_format($runningLedger) }}</td>
                </tr>
            @endforeach
            <tr class="row-carried">
                <td>—</td>
                <td class="narration-cell" style="font-style: italic;">Carried forward (closing balance)</td>
                <td class="ledger-num">—</td>
                <td class="ledger-num">—</td>
                <td class="ledger-num balance-cell">{{ number_format($carriedForward) }}</td>
            </tr>
        </tbody>
    </table>
</div>
<div class="customTransactionLoader" style="display: none;"><div class="spinner"></div></div>
