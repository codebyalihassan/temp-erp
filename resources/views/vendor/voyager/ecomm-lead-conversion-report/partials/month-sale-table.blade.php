@php
    $monthHdr = $monthLabel ?? 'Month';
@endphp
<p class="text-muted" style="margin-top:0;">
    Sale = <strong>paid manual invoice</strong> (<code>po_num=manual</code> + fully paid) <strong>OR</strong> invoice with order in <strong>production</strong> (<code>new_status=3</code>).
    Paid column = <code>invoice_payment_heads.total_amount</code> where <strong>payment date</strong> is in {{ $monthHdr }}.
</p>
<div class="table-responsive">
    <table class="table table-striped table-bordered table-hover">
        <thead>
        <tr style="background:#edf2f7;">
            <th>#</th>
            <th>Customer ID</th>
            <th>Customer / Company</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Created Date</th>
            <th>Sale Rep</th>
            <th class="text-right">{{ $monthHdr }} Sale $</th>
            <th class="text-right">Invoices</th>
            <th class="text-right">{{ $monthHdr }} Paid $</th>
            <th class="text-right">Payments</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['customer_id'] }}</td>
                <td>
                    {{ $row['customer_name'] }}
                    @if(!empty($row['company_name']))
                        <br><small class="text-muted">{{ $row['company_name'] }}</small>
                    @endif
                </td>
                <td>{{ $row['customer_email'] }}</td>
                <td>{{ $row['customer_phone'] }}</td>
                <td>{{ $row['customer_created_at'] }}</td>
                <td>{{ $row['sale_rep'] }}</td>
                <td class="text-right"><strong>${{ number_format($row['month_invoice_total'] ?? 0, 2) }}</strong></td>
                <td class="text-right">{{ number_format($row['month_invoice_count'] ?? 0) }}</td>
                <td class="text-right"><strong>${{ number_format($row['month_payment_received'] ?? 0, 2) }}</strong></td>
                <td class="text-right">{{ number_format($row['month_payment_count'] ?? 0) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="11" class="text-center text-muted">{{ $emptyMessage ?? 'No e-comm sale/payment for this month.' }}</td>
            </tr>
        @endforelse
        </tbody>
        @if(count($rows) > 0)
            <tfoot>
            <tr style="background:#c6f6d5; font-weight:bold;">
                <td colspan="7" class="text-right">Totals ({{ number_format(count($rows)) }} customers)</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('month_invoice_total'), 2) }}</td>
                <td class="text-right">{{ number_format(collect($rows)->sum('month_invoice_count')) }}</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('month_payment_received'), 2) }}</td>
                <td class="text-right">{{ number_format(collect($rows)->sum('month_payment_count')) }}</td>
            </tr>
            </tfoot>
        @endif
    </table>
</div>
