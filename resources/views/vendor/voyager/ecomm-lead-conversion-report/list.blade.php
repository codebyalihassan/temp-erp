@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first() ?? new App\Models\UsCustomer(); @endphp
@can('browse', $customerset)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-shop"></i>
                    Ecom Leads {{ $year ?? 2025 }} — Monthly Lead Funnel
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Leads by Excel <strong>Created Time</strong> (from 2025).
                    Converted = eligible invoice (not payment).
                    <strong>View</strong> = detail + conversion by month table.
                </p>
                @php $years = $availableYears ?? [2025, 2026]; @endphp
                <div style="margin-top: 8px;">
                    @foreach($years as $y)
                        <a href="{{ route('admin.ecomm-lead-conversion-report.index', ['year' => $y]) }}"
                           class="btn btn-sm {{ (int)($year ?? 2025) === (int)$y ? 'btn-primary' : 'btn-default' }}">
                            {{ $y }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    @php
        $months = $yearMonths['months'] ?? [];
        $ytd = $yearMonths['ytd'] ?? [];
        $full = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];
    @endphp
    <style>
        .ecomm-mini-tbl { margin: 0 !important; font-size: 10px !important; background: #fff; line-height: 1.15 !important; }
        .ecomm-mini-tbl > thead > tr > th,
        .ecomm-mini-tbl > tbody > tr > td,
        .ecomm-mini-tbl > tfoot > tr > td {
            padding: 1px 4px !important;
            line-height: 1.15 !important;
            vertical-align: middle !important;
            height: auto !important;
        }
        .ecomm-mini-tbl-tall { font-size: 11px !important; }
        .ecomm-mini-tbl-tall > thead > tr > th,
        .ecomm-mini-tbl-tall > tbody > tr > td,
        .ecomm-mini-tbl-tall > tfoot > tr > td {
            padding: 6px 8px !important;
            line-height: 1.35 !important;
            min-height: 28px;
        }
        .ecomm-mini-lbl { font-size: 9px; font-weight: bold; margin-bottom: 1px; line-height: 1.1; }
    </style>
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-heading" style="background:#1a365d; color:#fff;">
                        <strong>{{ $year ?? 2025 }} — LEADS BY MONTH</strong>
                    </div>
                    <div class="panel-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover" style="margin-bottom: 0; font-size: 12px;">
                                <thead>
                                <tr style="background:#edf2f7;">
                                    <th>#</th>
                                    <th>Month</th>
                                    <th class="text-right">Total Leads</th>
                                    <th class="text-right">Matched<br><small>ERP customer</small></th>
                                    <th class="text-right">New Converted<br><small>A+B count · Invoice this month $</small></th>
                                    <th style="min-width: 420px;">Converted<br><small>With Lead · Without Lead</small></th>
                                    <th style="min-width: 160px;">Quotes / Invoices / Unsuccessful<br><small>With Lead</small></th>
                                    <th class="text-right">Month Sale<br><small>e-comm invoice $</small></th>
                                    <th style="min-width: 220px;">Month Paid<br><small>e-comm payment $ by sale rep</small></th>
                                    <th class="text-center">Action</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($months as $i => $m)
                                    @php
                                        $isFuture = !empty($m['is_future']);
                                        $name = $full[$m['month']] ?? $m['label'];
                                        $convertedCount = (int) ($m['converted_paid'] ?? $m['converted'] ?? 0);
                                        $convertedPaid = (float) ($m['converted_paid_amount'] ?? 0);
                                        $matched = (int) ($m['matched_customers'] ?? 0);
                                        $partsWith = $m['converted_parts_with_lead'] ?? [];
                                        $partsWithout = $m['converted_parts_without_lead'] ?? [];
                                        $withLeadCount = (int) ($m['converted_with_lead'] ?? 0);
                                        $withLeadPaid = (float) ($m['converted_with_lead_amount'] ?? 0);
                                        $withoutLeadCount = (int) ($m['converted_without_lead'] ?? 0);
                                        $withoutLeadPaid = (float) ($m['converted_without_lead_amount'] ?? 0);
                                        $monthSale = (float) ($m['ecom_month_period_sale'] ?? 0);
                                        $monthPaid = (float) ($m['ecom_month_period_paid'] ?? 0);
                                        $monthPaidByRep = $m['ecom_month_period_paid_by_rep'] ?? [];
                                        $newConverted = (int) ($m['new_converted'] ?? 0);
                                        $newConvertedAmount = (float) ($m['new_converted_amount'] ?? 0);
                                        $quotesWith = (int) ($m['quotes_with_lead'] ?? $m['quotes_sent'] ?? 0);
                                        $invWith = (int) ($m['invoices_with_lead'] ?? $m['invoices_sent'] ?? 0);
                                        $unsuccessful = (int) ($m['unsuccessful'] ?? 0);
                                        $totalLeadsRow = (int) ($m['total_leads'] ?? 0);
                                    @endphp
                                    <tr style="{{ $isFuture ? 'opacity:0.5;' : '' }}{{ !empty($m['has_lead_file']) ? 'background:#ebf8ff;' : '' }}">
                                        <td>{{ $i + 1 }}</td>
                                        <td>
                                            <strong>{{ $name }}</strong>
                                            @if(!empty($m['has_lead_file']))
                                                <span class="label label-info">leads</span>
                                            @endif
                                        </td>
                                        <td class="text-right">{{ $isFuture ? '—' : number_format($m['total_leads'] ?? 0) }}</td>
                                        <td class="text-right">{{ $isFuture ? '—' : number_format($matched) }}</td>
                                        <td class="text-right">
                                            @if($isFuture)
                                                —
                                            @else
                                                <strong>{{ number_format($newConverted) }}</strong>
                                                <div style="font-size:11px; color:#2f855a;">${{ number_format($newConvertedAmount, 2) }}</div>
                                            @endif
                                        </td>
                                        <td style="padding: 4px 6px;">
                                            @if($isFuture)
                                                <span class="text-muted">—</span>
                                            @elseif(empty($partsWith) && empty($partsWithout))
                                                <span class="text-muted">0</span>
                                            @else
                                                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-start;">
                                                    <div style="flex:1; min-width:180px;">
                                                        <div class="ecomm-mini-lbl" style="color:#2b6cb0;">WITH LEAD</div>
                                                        @if(!empty($partsWith))
                                                            <table class="table table-condensed table-bordered ecomm-mini-tbl">
                                                                <thead>
                                                                <tr style="background:#ebf8ff;">
                                                                    <th>Invoice in</th>
                                                                    <th class="text-right">Cust</th>
                                                                    <th class="text-right">Invoice $</th>
                                                                </tr>
                                                                </thead>
                                                                <tbody>
                                                                @foreach($partsWith as $part)
                                                                    <tr>
                                                                        <td>{{ $part['label'] }}</td>
                                                                        <td class="text-right">{{ (int) $part['count'] }}</td>
                                                                        <td class="text-right">${{ number_format((float) ($part['amount'] ?? 0), 2) }}</td>
                                                                    </tr>
                                                                @endforeach
                                                                </tbody>
                                                                <tfoot>
                                                                <tr style="background:#bee3f8; font-weight:bold;">
                                                                    <td>Total</td>
                                                                    <td class="text-right">{{ $withLeadCount }}</td>
                                                                    <td class="text-right">${{ number_format($withLeadPaid, 2) }}</td>
                                                                </tr>
                                                                </tfoot>
                                                            </table>
                                                        @else
                                                            <span class="text-muted" style="font-size:11px;">0</span>
                                                        @endif
                                                    </div>
                                                    <div style="flex:1; min-width:180px;">
                                                        <div class="ecomm-mini-lbl" style="color:#c05621;">WITHOUT LEAD</div>
                                                        @if(!empty($partsWithout))
                                                            <table class="table table-condensed table-bordered ecomm-mini-tbl">
                                                                <thead>
                                                                <tr style="background:#feebc8;">
                                                                    <th>Invoice in</th>
                                                                    <th class="text-right">Cust</th>
                                                                    <th class="text-right">Invoice $</th>
                                                                </tr>
                                                                </thead>
                                                                <tbody>
                                                                @foreach($partsWithout as $part)
                                                                    <tr>
                                                                        <td>{{ $part['label'] }}</td>
                                                                        <td class="text-right">{{ (int) $part['count'] }}</td>
                                                                        <td class="text-right">${{ number_format((float) ($part['amount'] ?? 0), 2) }}</td>
                                                                    </tr>
                                                                @endforeach
                                                                </tbody>
                                                                <tfoot>
                                                                <tr style="background:#fbd38d; font-weight:bold;">
                                                                    <td>Total</td>
                                                                    <td class="text-right">{{ $withoutLeadCount }}</td>
                                                                    <td class="text-right">${{ number_format($withoutLeadPaid, 2) }}</td>
                                                                </tr>
                                                                </tfoot>
                                                            </table>
                                                        @else
                                                            <span class="text-muted" style="font-size:11px;">0</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding: 4px 6px;">
                                            @if($isFuture)
                                                <span class="text-muted">—</span>
                                            @else
                                                <table class="table table-condensed table-bordered ecomm-mini-tbl ecomm-mini-tbl-tall">
                                                    <thead>
                                                    <tr style="background:#edf2f7;">
                                                        <th>Metric</th>
                                                        <th class="text-right">Count</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    <tr>
                                                        <td>Quotes</td>
                                                        <td class="text-right"><strong>{{ number_format($quotesWith) }}</strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Invoices Sent</td>
                                                        <td class="text-right"><strong>{{ number_format($invWith) }}</strong></td>
                                                    </tr>
                                                    <tr style="background:#fff5f5;">
                                                        <td style="color:#c53030;">Unsuccessful</td>
                                                        <td class="text-right" style="color:#c53030; font-weight:bold;">{{ number_format($unsuccessful) }}</td>
                                                    </tr>
                                                    </tbody>
                                                </table>
                                                @if($totalLeadsRow > 0)
                                                    <div style="margin-top:2px; color:#c53030; font-size:9px; line-height:1.2;">
                                                        {{ number_format($unsuccessful) }} leads unsuccessful ({{ number_format(($unsuccessful / $totalLeadsRow) * 100, 1) }}%)
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-right">{{ $isFuture ? '—' : '$' . number_format($monthSale, 2) }}</td>
                                        <td style="padding: 4px 6px;">
                                            @if($isFuture)
                                                <span class="text-muted">—</span>
                                            @elseif(empty($monthPaidByRep))
                                                <span class="text-muted">$0.00</span>
                                            @else
                                                <table class="table table-condensed table-bordered ecomm-mini-tbl">
                                                    <thead>
                                                    <tr style="background:#e6fffa;">
                                                        <th>Sale Rep</th>
                                                        <th class="text-right">Pay #</th>
                                                        <th class="text-right">Paid $</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    @foreach($monthPaidByRep as $repPay)
                                                        <tr>
                                                            <td>{{ $repPay['sale_rep'] ?? '—' }}</td>
                                                            <td class="text-right">{{ (int) ($repPay['payment_count'] ?? 0) }}</td>
                                                            <td class="text-right">${{ number_format((float) ($repPay['payment_received'] ?? 0), 2) }}</td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                    <tfoot>
                                                    <tr style="background:#b2f5ea; font-weight:bold;">
                                                        <td>Total</td>
                                                        <td class="text-right">{{ (int) collect($monthPaidByRep)->sum('payment_count') }}</td>
                                                        <td class="text-right">${{ number_format($monthPaid, 2) }}</td>
                                                    </tr>
                                                    </tfoot>
                                                </table>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($isFuture)
                                                <button class="btn btn-default btn-sm" disabled>View</button>
                                            @else
                                                <a href="{{ route('admin.ecomm-lead-conversion-report.index', ['month' => $m['month'], 'year' => $year ?? 2025]) }}"
                                                   class="btn btn-primary btn-sm">View</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted" style="padding: 24px;">
                                            No month data. Check that <code>ecomm-lead.xlsx</code> is available.
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                                <tfoot>
                                <tr style="background:#c6f6d5; font-weight: bold;">
                                    <td></td>
                                    <td>YTD</td>
                                    <td class="text-right">{{ number_format($ytd['total_leads'] ?? 0) }}</td>
                                    <td class="text-right">{{ number_format($ytd['matched_customers'] ?? 0) }}</td>
                                    <td class="text-right">
                                        {{ number_format($ytd['new_converted'] ?? 0) }}
                                        <div style="font-size:11px;">${{ number_format($ytd['new_converted_amount'] ?? 0, 2) }}</div>
                                    </td>
                                    <td class="text-right" style="font-size:11px;">
                                        {{ number_format($ytd['converted_paid'] ?? $ytd['converted'] ?? 0) }} cust
                                        · ${{ number_format($ytd['converted_paid_amount'] ?? 0, 2) }}
                                    </td>
                                    <td style="font-size:10px; padding:4px 6px;">
                                        <div>Q {{ number_format($ytd['quotes_sent'] ?? 0) }}</div>
                                        <div>Inv {{ number_format($ytd['invoices_sent'] ?? 0) }}</div>
                                        <div style="color:#c53030;">Unsuc {{ number_format($ytd['unsuccessful'] ?? 0) }}</div>
                                    </td>
                                    <td class="text-right">${{ number_format($ytd['ecom_month_period_sale'] ?? 0, 2) }}</td>
                                    <td class="text-right">${{ number_format($ytd['ecom_month_period_paid'] ?? 0, 2) }}</td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="panel-footer text-muted" style="font-size: 12px;">
                        <strong>Total Leads</strong> = all Excel rows (Created Time in that month) &nbsp;|&nbsp;
                        <strong>Matched</strong> = email/phone found in ERP &nbsp;|&nbsp;
                        <strong>New Converted</strong> = A+B count; $ = Invoice in this month (With+Without) &nbsp;|&nbsp;
                        <strong>Converted</strong> = e-comm only; Sep lead + Sep customer → us month ki <strong>jitni bhi</strong> eligible invoices (2, 3, …) sab sum &nbsp;|&nbsp;
                        <strong>Quotes / Invoices / Unsuccessful</strong> = 1 table, With Lead only &nbsp;|&nbsp;
                        <strong>Month Sale</strong> = e-comm eligible invoice $ that month &nbsp;|&nbsp;
                        <strong>Month Paid</strong> = payment heads only (<code>sale_rep</code> + payment date), sale-rep wise — same as get-payments &nbsp;|&nbsp;
                        <strong>View</strong> = detail + conversion-by-month
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@else
@section('content')
    <div class="container-fluid">
        <div class="alert alert-danger">You do not have permission to browse this report.</div>
    </div>
@stop
@endcan
