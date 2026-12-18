@php
    $et = $s['ecom_totals'] ?? [];
    $ot = $s['other_rep_totals'] ?? [];
    $ym = $s['year_months'] ?? null;
    $year = $s['year'] ?? 2025;
@endphp

@if(!empty($ym['months']))
<div class="panel panel-default" style="margin-bottom: 20px;">
    <div class="panel-heading" style="background:#1a365d; color:#fff;">
        <strong>{{ $year }} Complete Year — Monthly Leads → Customers</strong>
        <span class="pull-right" style="opacity:.85;">Sept leads → September column only</span>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-condensed" style="margin-bottom: 0; font-size: 12px;">
            <thead>
            <tr style="background:#edf2f7;">
                <th style="min-width: 200px;">Metric</th>
                @foreach($ym['months'] as $m)
                    @php $isSelected = (int)($selectedMonth ?? 9) === (int)$m['month']; @endphp
                    <th class="text-center" style="{{ $m['is_future'] ? 'opacity:0.45;' : '' }}{{ $isSelected ? 'background:#2b6cb0;color:#fff;' : ($m['month'] === 9 ? 'background:#bee3f8;' : '') }}">
                        <a href="{{ route('admin.ecomm-lead-conversion-report.index', ['month' => $m['month']]) }}"
                           style="{{ $isSelected ? 'color:#fff;text-decoration:underline;' : 'color:inherit;' }}">
                            {{ $m['label'] }}
                        </a>
                        @if($m['month'] === 9)<br><small>leads</small>@endif
                    </th>
                @endforeach
                <th class="text-center" style="background:#c6f6d5;"><strong>YTD</strong></th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td><strong>Total Leads</strong></td>
                @foreach($ym['months'] as $m)
                    <td class="text-center {{ $m['month'] === 9 ? 'info' : '' }}">
                        @if($m['is_future'])
                            —
                        @elseif($m['has_lead_file'] || $m['total_leads'] > 0)
                            <strong>{{ number_format($m['total_leads']) }}</strong>
                        @else
                            <span class="text-muted">0</span>
                        @endif
                    </td>
                @endforeach
                <td class="text-center"><strong>{{ number_format($ym['ytd']['total_leads']) }}</strong></td>
            </tr>
            <tr>
                <td><strong>Lead → Customer (matched)</strong></td>
                @foreach($ym['months'] as $m)
                    <td class="text-center {{ $m['month'] === 9 ? 'info' : '' }}">
                        {{ $m['is_future'] ? '—' : number_format($m['matched_customers']) }}
                    </td>
                @endforeach
                <td class="text-center"><strong>{{ number_format($ym['ytd']['matched_customers']) }}</strong></td>
            </tr>
            <tr>
                <td><strong>Lead → E-comm Customer</strong></td>
                @foreach($ym['months'] as $m)
                    <td class="text-center {{ $m['month'] === 9 ? 'info' : '' }}">
                        {{ $m['is_future'] ? '—' : number_format($m['matched_ecom']) }}
                    </td>
                @endforeach
                <td class="text-center"><strong>{{ number_format($ym['ytd']['matched_ecom']) }}</strong></td>
            </tr>
            <tr style="background:#f0fff4;">
                <td><strong>New Customers from Leads (Converted)</strong></td>
                @foreach($ym['months'] as $m)
                    <td class="text-center {{ $m['month'] === 9 ? 'info' : '' }}">
                        {{ $m['is_future'] ? '—' : number_format($m['converted']) }}
                    </td>
                @endforeach
                <td class="text-center"><strong>{{ number_format($ym['ytd']['converted']) }}</strong></td>
            </tr>
            <tr>
                <td><strong>E-comm Customers Created (month)</strong></td>
                @foreach($ym['months'] as $m)
                    <td class="text-center {{ $m['month'] === 9 ? 'info' : '' }}">
                        @if($m['is_future'])
                            —
                        @else
                            <strong style="color:#0987a0;">{{ number_format($m['ecom_customers_created']) }}</strong>
                        @endif
                    </td>
                @endforeach
                <td class="text-center"><strong style="color:#0987a0;">{{ number_format($ym['ytd']['ecom_customers_created']) }}</strong></td>
            </tr>
            <tr>
                <td><strong>E-comm Sale (Invoice $)</strong></td>
                @foreach($ym['months'] as $m)
                    <td class="text-center {{ $m['month'] === 9 ? 'info' : '' }}">
                        @if($m['is_future'])
                            —
                        @else
                            ${{ number_format($m['ecom_invoice_total'], 0) }}
                        @endif
                    </td>
                @endforeach
                <td class="text-center"><strong>${{ number_format($ym['ytd']['ecom_invoice_total'], 0) }}</strong></td>
            </tr>
            <tr>
                <td><strong>E-comm Payment Received ($)</strong></td>
                @foreach($ym['months'] as $m)
                    <td class="text-center {{ $m['month'] === 9 ? 'info' : '' }}">
                        @if($m['is_future'])
                            —
                        @else
                            ${{ number_format($m['ecom_payment_received'], 0) }}
                        @endif
                    </td>
                @endforeach
                <td class="text-center"><strong>${{ number_format($ym['ytd']['ecom_payment_received'], 0) }}</strong></td>
            </tr>
            </tbody>
        </table>
    </div>
    <div class="panel-footer" style="font-size: 12px;">
        <strong>Definitions:</strong>
        Total Leads = lead Excel for that month (Sept file → Sep column only).
        Lead → Customer = email/phone match.
        Lead → E-comm = matched customer’s sale rep is e-comm.
        E-comm Customers Created = new customers that month under an e-comm sale rep.
        Lead file: <code>storage/ecomm-lead.xlsx</code> — each month uses rows whose <strong>Created Time</strong> is in that month.
    </div>
</div>
@endif

@if(empty($yearOnly))
<div class="panel panel-default" style="margin-bottom: 20px;">
    <div class="panel-heading" style="background:#2c5282; color:#fff;">
        <strong>{{ $s['selected_month_label'] ?? 'September' }} Detail — Leads → Customers</strong>
        <span class="pull-right" style="opacity:.85;">Open month: {{ $s['period'] ?? 'January 2025' }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-striped" style="margin-bottom: 0;">
            <thead>
            <tr style="background:#edf2f7;">
                <th style="width: 28%;">Metric</th>
                <th style="width: 18%;">Count / Amount</th>
                <th>Definition</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td><strong>1. Total {{ $s['selected_month_label'] ?? 'September' }} Leads</strong></td>
                <td><strong style="color:#2c7be5; font-size:18px;">{{ number_format($s['total_leads']) }}</strong></td>
                <td>Lead Excel for the open month — this detail report is for that month.</td>
            </tr>
            <tr>
                <td><strong>2. Matched from Leads</strong></td>
                <td><strong>{{ number_format($s['matched_from_leads'] ?? 0) }}</strong></td>
                <td>Lead email/phone matched to an ERP customer.</td>
            </tr>
            <tr>
                <td><strong>3. New Customers from Leads (Converted)</strong></td>
                <td><strong style="color:#276749; font-size:18px;">{{ number_format($s['converted_customers']) }}</strong></td>
                <td>Lead match + customer created this month.</td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
@endif
