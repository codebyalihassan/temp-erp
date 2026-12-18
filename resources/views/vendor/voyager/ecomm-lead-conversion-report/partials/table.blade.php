@php
    $monthHdr = $monthLabel ?? 'Month';
@endphp
<div class="table-responsive">
    <table class="table table-striped table-bordered table-hover">
        <thead>
        <tr>
            <th>#</th>
            <th>Lead Name</th>
            <th>Lead Phone</th>
            <th>Lead Email</th>
            <th>Lead Source</th>
            <th>From Lead</th>
            <th>Customer ID</th>
            <th>Customer / Company</th>
            <th>Customer Phone</th>
            <th>Customer Created Date</th>
            <th>Sale Rep</th>
            @if(!empty($showFinancials))
                <th class="text-right">{{ $monthHdr }} Sale $</th>
                <th class="text-right">{{ $monthHdr }} Paid $</th>
                <th class="text-right">Lifetime Sale $</th>
                <th class="text-right">Lifetime Paid $</th>
                <th>Invoices</th>
                <th>Production Orders</th>
                <th>Production Amount</th>
            @else
                <th>Type</th>
            @endif
            <th>Match</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['lead_name'] }}</td>
                <td>{{ $row['lead_phone'] ?? '' }}</td>
                <td>{{ $row['lead_email'] }}</td>
                <td>{{ $row['lead_source'] }}</td>
                <td>
                    @if(($row['from_lead'] ?? 'Yes') === 'No')
                        <span class="label label-warning">No</span>
                    @else
                        <span class="label label-success">Yes</span>
                    @endif
                </td>
                <td>{{ $row['customer_id'] }}</td>
                <td>
                    {{ $row['customer_name'] }}
                    @if(!empty($row['company_name']))
                        <br><small class="text-muted">{{ $row['company_name'] }}</small>
                    @endif
                </td>
                <td>{{ $row['customer_phone'] ?? '' }}</td>
                <td>{{ $row['customer_created_at'] }}</td>
                <td>{{ $row['sale_rep_name'] }}</td>
                @if(!empty($showFinancials))
                    <td class="text-right"><strong>${{ number_format($row['month_invoice_total'] ?? 0, 2) }}</strong></td>
                    <td class="text-right"><strong>${{ number_format($row['month_payment_received'] ?? 0, 2) }}</strong></td>
                    <td class="text-right">${{ number_format($row['invoice_total'] ?? 0, 2) }}</td>
                    <td class="text-right">${{ number_format($row['payment_received'] ?? 0, 2) }}</td>
                    <td>{{ $row['invoice_count'] ?? 0 }} <small class="text-muted">({{ $row['month_invoice_count'] ?? 0 }} in {{ $monthHdr }})</small></td>
                    <td>{{ $row['production_order_count'] }}</td>
                    <td>${{ number_format($row['production_amount'], 2) }}</td>
                @else
                    <td><span class="label label-warning">Repeat</span></td>
                @endif
                <td>{{ $row['match_by'] }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ !empty($showFinancials) ? 19 : 13 }}" class="text-center text-muted">{{ $emptyMessage }}</td>
            </tr>
        @endforelse
        </tbody>
        @if(!empty($showFinancials) && count($rows) > 0)
            <tfoot>
            <tr style="background:#edf2f7; font-weight:bold;">
                <td colspan="11" class="text-right">Totals</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('month_invoice_total'), 2) }}</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('month_payment_received'), 2) }}</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('invoice_total'), 2) }}</td>
                <td class="text-right">${{ number_format(collect($rows)->sum('payment_received'), 2) }}</td>
                <td colspan="4"></td>
            </tr>
            </tfoot>
        @endif
    </table>
</div>
