@php
    $fl = $s['ecom_from_leads'] ?? [];
    $wl = $s['ecom_without_leads'] ?? [];
    $ov = $s['ecom_overall_new'] ?? [];
    $mp = $s['ecom_month_period_sale'] ?? [];
    $label = $s['selected_month_label'] ?? 'January 2025';
@endphp

<div class="panel panel-primary" style="margin-bottom: 20px; border-width: 2px;">
    <div class="panel-heading">
        <strong>{{ strtoupper($label) }} — E-COMM ONLY Sale Report</strong>
        <span class="pull-right">E-comm sale reps only</span>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-striped" style="margin-bottom: 0;">
            <thead>
            <tr style="background:#edf2f7;">
                <th style="width: 32%;">Metric (E-comm only)</th>
                <th style="width: 20%;">Count</th>
                <th style="width: 24%;">Eligible Invoice $</th>
                <th>Definition</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td><strong>Total Leads ({{ $label }})</strong></td>
                <td><strong style="color:#2c7be5; font-size:16px;">{{ number_format($s['total_leads']) }}</strong></td>
                <td>—</td>
                <td>All Excel rows whose <strong>Created Time</strong> is in this month/year.</td>
            </tr>
            <tr style="background:#e6fffa;">
                <td><strong>A. New e-comm customers FROM leads</strong></td>
                <td>
                    <strong>{{ number_format($fl['count'] ?? 0) }}</strong>
                    <br><small>Invoiced {{ number_format($fl['paid_count'] ?? 0) }}</small>
                </td>
                <td>
                    <strong style="color:#276749; font-size:16px;">${{ number_format($fl['invoice_total'] ?? 0, 2) }}</strong>
                    <br><small>Same-month ${{ number_format($fl['same_month_paid'] ?? 0, 2) }}</small>
                </td>
                <td>E-comm + new this month + in lead file. $ = first eligible invoice on/after this lead month (not payment).</td>
            </tr>
            <tr style="background:#fffaf0;">
                <td><strong>B. New e-comm customers WITHOUT leads</strong></td>
                <td>
                    <strong>{{ number_format($wl['count'] ?? 0) }}</strong>
                    <br><small>Invoiced {{ number_format($wl['paid_count'] ?? 0) }}</small>
                </td>
                <td>
                    <strong style="color:#c05621; font-size:16px;">${{ number_format($wl['invoice_total'] ?? 0, 2) }}</strong>
                    <br><small>Same-month ${{ number_format($wl['same_month_paid'] ?? 0, 2) }}</small>
                </td>
                <td>New e-comm this month not in lead file. $ = first eligible invoice on/after this month.</td>
            </tr>
            <tr style="background:#ebf8ff;">
                <td><strong>C. Overall e-comm NEW (A + B)</strong></td>
                <td>
                    <strong>{{ number_format($ov['count'] ?? 0) }}</strong>
                    <br><small>Invoiced {{ number_format($ov['paid_count'] ?? 0) }}</small>
                </td>
                <td>
                    <strong style="color:#2b6cb0; font-size:16px;">${{ number_format($ov['invoice_total'] ?? 0, 2) }}</strong>
                    <br><small>Same-month ${{ number_format($ov['same_month_paid'] ?? 0, 2) }}</small>
                </td>
                <td>A + B. Invoice $ only (paid manual OR production). Same-month $ ≈ list New Converted $.</td>
            </tr>
            <tr style="background:#faf5ff;">
                <td><strong>D. Overall e-comm MONTH sale</strong><br><small>(invoice date = this month)</small></td>
                <td>{{ number_format($mp['invoice_count'] ?? 0) }} invoices</td>
                <td>
                    <strong style="color:#6b46c1; font-size:16px;">${{ number_format($mp['invoice_total'] ?? 0, 2) }}</strong>
                    <br><small>Paid ${{ number_format($mp['payment_received'] ?? 0, 2) }}</small>
                </td>
                <td>E-comm sale this month = paid manual OR production invoices; paid = payments by <strong>payment date</strong> this month.</td>
            </tr>
            </tbody>
        </table>
    </div>
    <div class="panel-footer" style="font-size:12px;">
        This breakdown is <strong>e-comm only</strong> (from <code>user_ecom_role_periods</code> history for this month). Other sale reps are not included.
    </div>
</div>
