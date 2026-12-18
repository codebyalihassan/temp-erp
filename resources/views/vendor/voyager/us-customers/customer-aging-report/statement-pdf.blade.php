@php
    $print247 = \App\Models\BusinessCompany::find(1);
    $company = $customer->company ?? $print247;
    // Always use Print247 logo on statement
    $logoCompany = $print247 ?? $company;
    $logoImagePath = resolveCommercialInvoiceImagePath($logoCompany->logo ?? null);
    $companyName = $logoCompany->name ?? 'Print247';
    $phone = $logoCompany->phone_no ?? '';
    $email = $logoCompany->email ?? '';
    $website = $logoCompany->website ?? '';
    $contact = $customer->contact_first;
    $attn = $contact->name ?? ($customer->name ?? '');
    $country = optional($customer->country)->name ?? 'USA';
    $symbol = optional($customer->currency)->symbol ?? '$';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $aging = $report['aging'];
    $totals = $report['totals'];
    $asOfLabel = $asOf->format('F j, Y');
    $asOfShort = $asOf->format('M j, Y');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>STATEMENT — {{ $customer->company_name ?? $customer->name }}</title>
    <style>
        @page { margin: 28px 32px; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #111;
            margin: 0;
            padding: 0;
        }
        .header-top {
            width: 100%;
            border-bottom: 2px solid #222;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-top td { vertical-align: top; }
        .date-line { font-size: 11px; }
        .logo-img {
            max-width: 140px;
            max-height: 55px;
            width: auto;
            height: auto;
        }
        .statement-title {
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
        }
        .company-line {
            text-align: center;
            font-size: 10px;
            margin-top: 4px;
            color: #333;
        }
        .meta-table { width: 100%; margin-bottom: 14px; }
        .meta-table td { vertical-align: top; }
        .cust-block { line-height: 1.45; }
        .cust-block .label { font-weight: bold; }
        .cust-num { text-align: right; font-size: 11px; }
        .lines {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .lines th {
            border-top: 1px solid #222;
            border-bottom: 1px solid #222;
            padding: 5px 3px;
            font-size: 9px;
            text-align: left;
            white-space: nowrap;
        }
        .lines td {
            padding: 4px 3px;
            border-bottom: 1px solid #ddd;
            font-size: 9px;
            vertical-align: top;
        }
        .lines .num { text-align: right; }
        .lines .center { text-align: center; }
        .footer-wrap {
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .aging-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .aging-table th, .aging-table td {
            border: 1px solid #333;
            padding: 6px 4px;
            text-align: center;
            font-size: 9px;
        }
        .aging-table th { background: #f0f0f0; }
        .summary-row { width: 100%; margin-top: 8px; }
        .summary-row td { vertical-align: top; }
        .totals-box {
            border: 1px solid #333;
            padding: 8px 10px;
            width: 220px;
            float: right;
        }
        .totals-box .row-line { margin-bottom: 3px; }
        .totals-box .bal {
            font-size: 14px;
            font-weight: bold;
            margin-top: 6px;
            border-top: 1px solid #333;
            padding-top: 6px;
        }
        .remit {
            font-size: 10px;
            line-height: 1.4;
        }
        .page-foot {
            margin-top: 16px;
            font-size: 9px;
            color: #555;
            border-top: 1px solid #ccc;
            padding-top: 6px;
        }
        .clear { clear: both; }
    </style>
</head>
<body>
    <table class="header-top">
        <tr>
            <td style="width: 28%;" class="date-line">
                @if ($logoImagePath)
                    <img src="{{ $logoImagePath }}" class="logo-img" alt="Print247"><br>
                @endif
                Date: {{ $asOfLabel }}
            </td>
            <td style="width: 44%;">
                <div class="statement-title">STATEMENT</div>
                <div class="company-line">
                    {{ $companyName }}
                    @if ($phone) &bull; Phone: {{ $phone }} @endif
                    @if ($email) &bull; {{ $email }} @endif
                </div>
            </td>
            <td style="width: 28%;"></td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td style="width: 70%;" class="cust-block">
                <div><span class="label">For:</span> {{ $customer->company_name ?? $customer->name }}</div>
                @if (!empty($customer->address))
                    <div>{{ $customer->address }}</div>
                @endif
                @if (!empty($customer->street))
                    <div>{{ $customer->street }}</div>
                @endif
                @if ($attn)
                    <div>Attn: {{ $attn }}</div>
                @endif
                <div>
                    {{ trim(($customer->city ?? '') . ' ' . ($customer->state ?? '') . ' ' . ($customer->zipcode ?? '')) }}
                </div>
                <div>{{ $country }}</div>
                @if (!empty($customer->phone_no))
                    <div>Phone: {{ $customer->phone_no }}</div>
                @endif
            </td>
            <td style="width: 30%;" class="cust-num">
                <div><strong>Cust #</strong></div>
                <div style="font-size: 16px; font-weight: bold;">{{ $customer->id }}</div>
                @if (!empty($report['payment_term']))
                    <div style="margin-top: 8px;">{{ $report['payment_term'] }}</div>
                @endif
                @if (!empty($report['clock_note']))
                    <div style="margin-top: 2px; font-size: 9px;">{{ $report['clock_note'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="lines">
        <thead>
        <tr>
            <th>Inv. No.</th>
            <th>Inv Date</th>
            <th>Due Date</th>
            <th class="center">Days Late</th>
            <th>Basis</th>
            <th>Ship Date</th>
            <th>Delivered</th>
            <th class="num">Invoice Amt.</th>
            <th class="num">Amt. Paid</th>
            <th class="num">Credit</th>
            <th class="num">Late Fee</th>
            <th class="num">Amount Due</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($report['rows'] as $row)
            <tr>
                <td>{{ $row['inv_no'] }}</td>
                <td>{{ $row['inv_date']->format('n/j/Y') }}</td>
                <td>{{ $row['due_date'] ? $row['due_date']->format('n/j/Y') : '' }}</td>
                <td class="center">{{ (int) $row['days_late'] > 0 ? $row['days_late'] : '' }}</td>
                <td>{{ $row['basis_label'] ?? '' }}</td>
                <td>{{ $row['ship_date'] ? $row['ship_date']->format('n/j/Y') : '' }}</td>
                <td>{{ !empty($row['delivery_date']) ? $row['delivery_date']->format('n/j/Y') : '' }}</td>
                <td class="num">{{ $symbol }}{{ $fmt($row['invoice_amt']) }}</td>
                <td class="num">{{ $row['amt_paid'] > 0 ? $symbol . $fmt($row['amt_paid']) : '' }}</td>
                <td class="num">{{ $row['credit'] > 0 ? $fmt($row['credit']) : '' }}</td>
                <td class="num">{{ $row['late_fee'] > 0 ? $fmt($row['late_fee']) : '' }}</td>
                <td class="num">{{ $fmt($row['amount_due']) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="12" style="text-align: center; padding: 16px;">No outstanding invoices with a ship or delivery date for this payment term.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer-wrap">
        <table class="aging-table">
            <thead>
            <tr>
                <th>Current</th>
                <th>&lt; 15 Days</th>
                <th>&lt; 30 Days</th>
                <th>&lt; 45 Days</th>
                <th>&lt; 60 Days</th>
                <th>&gt; 60 Days</th>
                <th>Outstanding Balance</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>{{ $fmt($aging['current']) }}</td>
                <td>{{ $fmt($aging['under_15']) }}</td>
                <td>{{ $fmt($aging['under_30']) }}</td>
                <td>{{ $fmt($aging['under_45']) }}</td>
                <td>{{ $fmt($aging['under_60']) }}</td>
                <td>{{ $fmt($aging['over_60'] ?? 0) }}</td>
                <td><strong>{{ $fmt($totals['amount_due']) }}</strong></td>
            </tr>
            </tbody>
        </table>

        <table class="summary-row">
            <tr>
                <td style="width: 55%;" class="remit">
                    <strong>Please remit payment to:</strong><br>
                    {{ $companyName }}<br>
                    @if ($phone) Phone: {{ $phone }}<br> @endif
                    @if ($email) {{ $email }}<br> @endif
                    @if ($website) {{ $website }} @endif
                    <div style="margin-top: 10px;">
                        Total Invoices: {{ $totals['invoice_count'] }} &nbsp;|&nbsp;
                        Payments: {{ $symbol }}{{ $fmt($totals['amt_paid']) }} &nbsp;|&nbsp;
                        Credits: {{ $symbol }}{{ $fmt($totals['credits']) }} &nbsp;|&nbsp;
                        Late Fees: {{ $symbol }}{{ $fmt($totals['late_fees']) }}
                    </div>
                    <div>Unapplied Payment: {{ $symbol }}{{ $fmt($report['unapplied_payment']) }}</div>
                </td>
                <td style="width: 45%;">
                    <div class="totals-box">
                        <div class="row-line">Outstanding Balance: <strong>{{ $symbol }}{{ $fmt($totals['amount_due']) }}</strong></div>
                        <div class="row-line">Unapplied: {{ $symbol }}{{ $fmt($report['unapplied_payment']) }}</div>
                        <div class="bal">BALANCE DUE: {{ $symbol }}{{ $fmt($report['balance_due']) }}</div>
                    </div>
                    <div class="clear"></div>
                </td>
            </tr>
        </table>
    </div>

    <div class="page-foot">
        STATEMENT &nbsp;&nbsp; Today’s Date: {{ $asOfShort }}
    </div>
</body>
</html>
