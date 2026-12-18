@php
    $monthHdr = $monthLabel ?? 'Month';
@endphp
<div class="table-responsive">
    <table class="table table-striped table-bordered table-hover">
        <thead>
        <tr>
            <th>#</th>
            <th>Customer ID</th>
            <th>Customer / Company</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Created Date</th>
            <th>{{ $saleRepLabel ?? 'Sale Rep' }}</th>
            <th>In Lead File</th>
            <th class="text-right">{{ $monthHdr }} Sale $</th>
            <th class="text-right">{{ $monthHdr }} Paid $</th>
            <th class="text-right">Lifetime Sale $</th>
            <th class="text-right">Lifetime Paid $</th>
            <th>Production Orders</th>
            <th>Production Amount</th>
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
                <td>{{ $row['sale_rep'] ?? ($row['ecom_user'] ?? '') }}</td>
                <td>
                    @if($row['in_lead_file'] === 'Yes')
                        <span class="label label-success">Yes</span>
                    @else
                        <span class="label label-default">No</span>
                    @endif
                </td>
                <td class="text-right"><strong>${{ number_format($row['month_invoice_total'] ?? 0, 2) }}</strong></td>
                <td class="text-right"><strong>${{ number_format($row['month_payment_received'] ?? 0, 2) }}</strong></td>
                <td class="text-right">${{ number_format($row['invoice_total'] ?? 0, 2) }}</td>
                <td class="text-right">${{ number_format($row['payment_received'] ?? 0, 2) }}</td>
                <td>{{ $row['production_order_count'] }}</td>
                <td>${{ number_format($row['production_amount'], 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="14" class="text-center text-muted">{{ $emptyMessage ?? 'No e-comm customers found.' }}</td>
            </tr>
        @endforelse
        </tbody>
        @if(count($rows) > 0)
            <tfoot>
            <tr style="background:#edf2f7; font-weight:bold;">
                <td colspan="8" class="text-right">Totals</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('month_invoice_total'), 2) }}</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('month_payment_received'), 2) }}</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('invoice_total'), 2) }}</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('payment_received'), 2) }}</td>
                <td colspan="2"></td>
            </tr>
            </tfoot>
        @endif
    </table>
</div>
