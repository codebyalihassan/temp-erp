@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-dollar"></i>
                    Customer Aging Report
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Aging uses each customer's payment term: Net/credit days from ship date,
                    after-delivered from delivery date, and prepaid/COD/full terms due on ship date (same day).
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    @php
        $fmt = fn ($n) => number_format((float) $n, 2);
        $aging = $report['aging'];
        $totals = $report['totals'];
    @endphp
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form method="get" action="{{ url('admin/customer-aging-report') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2" for="customer_id">Customer</label>
                            <select name="customer_id" id="customer_id" class="form-control select2" required style="width: 320px; margin-right: 12px;">
                                <option value="">Select Customer</option>
                                @foreach ($customers as $c)
                                    <option value="{{ $c->id }}" {{ (int) $customerId === (int) $c->id ? 'selected' : '' }}>
                                        {{ strtoupper($c->company_name) }}{{ $c->name ? ' — ' . $c->name : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <label class="mr-2" for="as_of">As of</label>
                            <input type="date" name="as_of" id="as_of" class="form-control mr-3" value="{{ $asOf->format('Y-m-d') }}">
                            <button type="submit" class="btn btn-primary">Load</button>
                            @if ($customer)
                                <a href="{{ url('admin/customer-aging-report/print-pdf') }}?customer_id={{ $customerId }}&as_of={{ $asOf->format('Y-m-d') }}"
                                   class="btn btn-success" style="margin-left: 10px;">
                                    <i class="voyager-download"></i> Download Statement PDF
                                </a>
                            @endif
                        </form>

                        @if ($customerId < 1)
                            <div class="alert alert-info">Select a customer to load the aging statement.</div>
                        @elseif (!$customer)
                            <div class="alert alert-warning">No customer found for ID {{ $customerId }}.</div>
                        @else
                            <p>
                                <strong>{{ $customer->company_name ?? $customer->name }}</strong>
                                <span class="text-muted">(Cust # {{ $customer->id }})</span>
                                @if (!empty($report['payment_term']))
                                    <span class="text-muted"> · {{ $report['payment_term'] }}</span>
                                @endif
                            </p>
                            @if (!empty($report['clock_note']))
                                <p class="text-muted" style="margin-top: -6px;">{{ $report['clock_note'] }}</p>
                            @endif

                            <div class="row" style="margin-top: 12px; margin-bottom: 16px;">
                                <div class="col-md-12">
                                    <div class="panel panel-default" style="border-color: #dce4ec; margin-bottom: 0;">
                                        <div class="panel-heading" style="background: #f8fafc;">
                                            <strong>Aging summary</strong>
                                            <span class="text-muted" style="margin-left: 8px;">As of {{ $asOf->format('M j, Y') }}</span>
                                        </div>
                                        <div class="panel-body" style="padding: 14px 16px;">
                                            <div class="row text-center">
                                                <div class="col-xs-6 col-md-1">
                                                    <div class="text-muted small" style="text-transform: uppercase;">Current</div>
                                                    <div style="font-size: 18px; font-weight: 600;">{{ $fmt($aging['current']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-2">
                                                    <div class="text-muted small" style="text-transform: uppercase;">&lt; 15 Days</div>
                                                    <div style="font-size: 18px; font-weight: 600;">{{ $fmt($aging['under_15']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-2">
                                                    <div class="text-muted small" style="text-transform: uppercase;">&lt; 30 Days</div>
                                                    <div style="font-size: 18px; font-weight: 600;">{{ $fmt($aging['under_30']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-2">
                                                    <div class="text-muted small" style="text-transform: uppercase;">&lt; 45 Days</div>
                                                    <div style="font-size: 18px; font-weight: 600;">{{ $fmt($aging['under_45']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-1">
                                                    <div class="text-muted small" style="text-transform: uppercase;">&lt; 60 Days</div>
                                                    <div style="font-size: 18px; font-weight: 600;">{{ $fmt($aging['under_60']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-2">
                                                    <div class="text-muted small" style="text-transform: uppercase;">&gt; 60 Days</div>
                                                    <div style="font-size: 18px; font-weight: 600;">{{ $fmt($aging['over_60'] ?? 0) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-2">
                                                    <div class="text-muted small" style="text-transform: uppercase;">Balance Due</div>
                                                    <div style="font-size: 18px; font-weight: 700; color: #c53030;">{{ $fmt($report['balance_due']) }}</div>
                                                </div>
                                            </div>
                                            <div class="row text-center" style="margin-top: 12px;">
                                                <div class="col-xs-6 col-md-3">
                                                    <div class="text-muted small">Total Invoices</div>
                                                    <div>{{ $totals['invoice_count'] }} / {{ $fmt($totals['invoice_amt']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-3">
                                                    <div class="text-muted small">Payments</div>
                                                    <div>{{ $fmt($totals['amt_paid']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-3">
                                                    <div class="text-muted small">Credits</div>
                                                    <div>{{ $fmt($totals['credits']) }}</div>
                                                </div>
                                                <div class="col-xs-6 col-md-3">
                                                    <div class="text-muted small">Unapplied Payment</div>
                                                    <div>{{ $fmt($report['unapplied_payment']) }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover" style="font-size: 12px;">
                                    <thead>
                                    <tr>
                                        <th>Inv. No.</th>
                                        <th>Inv Date</th>
                                        <th>Due Date</th>
                                        <th>Days Late</th>
                                        <th>Basis</th>
                                        <th>Ship Date</th>
                                        <th>Delivery Date</th>
                                        <th class="text-right">Invoice Amt.</th>
                                        <th class="text-right">Amt. Paid</th>
                                        <th class="text-right">Credit</th>
                                        <th class="text-right">Late Fee</th>
                                        <th class="text-right">Amount Due</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse ($report['rows'] as $row)
                                        <tr>
                                            <td>{{ $row['inv_no'] }}</td>
                                            <td>{{ $row['inv_date']->format('n/j/Y') }}</td>
                                            <td>{{ $row['due_date'] ? $row['due_date']->format('n/j/Y') : '—' }}</td>
                                            <td>{{ (int) $row['days_late'] > 0 ? $row['days_late'] : '' }}</td>
                                            <td>{{ $row['basis_label'] ?? '—' }}</td>
                                            <td>{{ $row['ship_date'] ? $row['ship_date']->format('n/j/Y') : '—' }}</td>
                                            <td>{{ !empty($row['delivery_date']) ? $row['delivery_date']->format('n/j/Y') : '—' }}</td>
                                            <td class="text-right">{{ $fmt($row['invoice_amt']) }}</td>
                                            <td class="text-right">{{ $row['amt_paid'] > 0 ? $fmt($row['amt_paid']) : '' }}</td>
                                            <td class="text-right">{{ $row['credit'] > 0 ? $fmt($row['credit']) : '' }}</td>
                                            <td class="text-right">{{ $row['late_fee'] > 0 ? $fmt($row['late_fee']) : '' }}</td>
                                            <td class="text-right"><strong>{{ $fmt($row['amount_due']) }}</strong></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="12" class="text-center text-muted">
                                                No outstanding invoices with a ship or delivery date for this payment term.
                                            </td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                    @if ($report['rows']->isNotEmpty())
                                        <tfoot>
                                        <tr>
                                            <th colspan="7" class="text-right">Totals</th>
                                            <th class="text-right">{{ $fmt($totals['invoice_amt']) }}</th>
                                            <th class="text-right">{{ $fmt($totals['amt_paid']) }}</th>
                                            <th class="text-right">{{ $fmt($totals['credits']) }}</th>
                                            <th class="text-right">{{ $fmt($totals['late_fees']) }}</th>
                                            <th class="text-right">{{ $fmt($totals['amount_due']) }}</th>
                                        </tr>
                                        </tfoot>
                                    @endif
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(function () {
            $('#customer_id').select2({
                placeholder: 'Select Customer',
                allowClear: true,
                width: '320px'
            });
        });
    </script>
@stop
