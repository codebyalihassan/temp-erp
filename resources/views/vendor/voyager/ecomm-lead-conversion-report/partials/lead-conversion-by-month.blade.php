@php
    $by = $s['lead_conversion_by_month'] ?? null;
    $monthLabel = $s['selected_month_label'] ?? 'This month';
    $partsWith = $by['parts_with_lead'] ?? [];
    $partsWithout = $by['parts_without_lead'] ?? [];
    $withTotal = (int) ($by['converted_with_lead'] ?? 0);
    $withPaid = (float) ($by['converted_with_lead_amount'] ?? 0);
    $withoutTotal = (int) ($by['converted_without_lead'] ?? 0);
    $withoutPaid = (float) ($by['converted_without_lead_amount'] ?? 0);
@endphp
@if(!empty($by))
<div class="panel panel-info" style="margin-bottom: 20px;">
    <div class="panel-heading">
        <strong>{{ strtoupper($monthLabel) }} — Converted by invoice month</strong>
        <span class="pull-right" style="font-weight:normal;">
            Leads {{ number_format($by['total_leads'] ?? 0) }}
            · Matched {{ number_format($by['matched'] ?? 0) }}
            · Converted {{ number_format($by['converted_total'] ?? 0) }}
            · Not paid yet {{ number_format($by['not_converted'] ?? 0) }}
            · Unsuccessful {{ number_format($by['unsuccessful'] ?? 0) }}
        </span>
    </div>
    <div class="panel-body">
        <p class="text-muted" style="margin-top:0; font-size:12px;">
            Same as main list: customer <strong>created in this lead month+</strong>;
            <strong>first eligible invoice on/after</strong> lead month ({{ $s['year'] ?? 2025 }}).
            $ = invoice (not payment). Jan customer + Sep lead = not converted. Split: With Lead / Without Lead.
        </p>
        <div class="row">
            <div class="col-md-6">
                <div style="font-size:12px; font-weight:bold; color:#2b6cb0; margin-bottom:6px;">WITH LEAD</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0; font-size:12px;">
                        <thead>
                        <tr style="background:#ebf8ff;">
                            <th>Invoice in</th>
                            <th class="text-right">Cust</th>
                            <th class="text-right">Invoice $</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($partsWith as $row)
                            <tr>
                                <td><strong>{{ $row['label'] }}</strong></td>
                                <td class="text-right">{{ number_format($row['customers'] ?? $row['count'] ?? 0) }}</td>
                                <td class="text-right">${{ number_format((float) ($row['paid_amount'] ?? $row['amount'] ?? 0), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">No with-lead conversions yet.</td>
                            </tr>
                        @endforelse
                        </tbody>
                        <tfoot>
                        <tr style="background:#bee3f8; font-weight:bold;">
                            <td>Total</td>
                            <td class="text-right">{{ number_format($withTotal) }}</td>
                            <td class="text-right">${{ number_format($withPaid, 2) }}</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div style="font-size:12px; font-weight:bold; color:#c05621; margin-bottom:6px;">WITHOUT LEAD</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0; font-size:12px;">
                        <thead>
                        <tr style="background:#feebc8;">
                            <th>Invoice in</th>
                            <th class="text-right">Cust</th>
                            <th class="text-right">Invoice $</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($partsWithout as $row)
                            <tr>
                                <td><strong>{{ $row['label'] }}</strong></td>
                                <td class="text-right">{{ number_format($row['customers'] ?? $row['count'] ?? 0) }}</td>
                                <td class="text-right">${{ number_format((float) ($row['paid_amount'] ?? $row['amount'] ?? 0), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">No without-lead conversions yet.</td>
                            </tr>
                        @endforelse
                        </tbody>
                        <tfoot>
                        <tr style="background:#fbd38d; font-weight:bold;">
                            <td>Total</td>
                            <td class="text-right">{{ number_format($withoutTotal) }}</td>
                            <td class="text-right">${{ number_format($withoutPaid, 2) }}</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div style="margin-top:12px; padding:8px 12px; background:#c6f6d5; font-weight:bold; border-radius:3px;">
            Grand Total Converted:
            {{ number_format(($by['converted_total'] ?? 0)) }} cust
            · ${{ number_format($withPaid + $withoutPaid, 2) }}
        </div>
    </div>
</div>
@endif
