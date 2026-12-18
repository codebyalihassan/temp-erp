@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-bar-chart"></i>
                    Customer Channel Sales Report
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    @if (($metric ?? 'invoices') === 'payments')
                        Payment = dashboard <code>getSaleAnalysis</code>
                        (<code>invoice_payment_heads</code> by <code>commision_month</code>).
                        New/Recurring = pehli / 2nd+ <strong>payment</strong>.
                    @else
                        Invoice sale = dashboard <code>getInvoiceAnalysis</code>
                        (manual OR production, by <code>created_at</code>).
                        New/Recurring = pehli / 2nd+ <strong>invoice</strong>.
                    @endif
                    Channels (exclusive):
                    <strong>BD New</strong> ->
                    <strong>BD Recurring</strong> ->
                    <strong>E-comm New</strong> ->
                    <strong>E-comm Recurring</strong> ->
                    <strong>Sales</strong>.
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form method="get" action="{{ route('admin.customer-channel-sales-report.index') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">From</label>
                            <input type="date" name="from" value="{{ $from }}" class="form-control mr-3">

                            <label class="mr-2">To</label>
                            <input type="date" name="to" value="{{ $to }}" class="form-control mr-3">

                            <label class="mr-2">Type</label>
                            <select name="metric" id="metric_filter" class="form-control select2 mr-3" style="min-width: 140px;">
                                <option value="invoices" @if (($metric ?? 'invoices') === 'invoices') selected @endif>Invoices</option>
                                <option value="payments" @if (($metric ?? 'invoices') === 'payments') selected @endif>Payments</option>
                            </select>

                            <label class="mr-2">Sale Rep</label>
                            <select name="sale_rep[]" id="sale_rep_filter" class="form-control select2 mr-3" multiple style="min-width: 240px;">
                                @foreach (($saleRepOptions ?? []) as $repId => $repName)
                                    <option value="{{ $repId }}" @if (in_array((int) $repId, $saleReps ?? [], true)) selected @endif>{{ $repName }}</option>
                                @endforeach
                            </select>

                            <label class="mr-2">Channel</label>
                            <select name="channel" id="channel_filter" class="form-control select2 mr-3" style="min-width: 180px;">
                                <option value="all" @if ($channel === 'all') selected @endif>All</option>
                                <option value="sales" @if ($channel === 'sales') selected @endif>Sales</option>
                                <option value="ecomm_new" @if ($channel === 'ecomm_new') selected @endif>E-comm New</option>
                                <option value="ecomm_recurring" @if ($channel === 'ecomm_recurring') selected @endif>E-comm Recurring</option>
                                <option value="bd_new" @if ($channel === 'bd_new') selected @endif>BD New</option>
                                <option value="bd_recurring" @if ($channel === 'bd_recurring') selected @endif>BD Recurring</option>
                            </select>

                            <button type="submit" class="btn btn-primary mr-2">Apply</button>
                            <a href="{{ route('admin.customer-channel-sales-report.export-csv', ['from' => $from, 'to' => $to, 'channel' => $channel, 'metric' => $metric ?? 'invoices', 'sale_rep' => $saleReps ?? []]) }}"
                               class="btn btn-success">
                                <i class="voyager-download"></i> Export CSV
                            </a>
                        </form>

                        @if (empty($report['has_ecomm_column']) || empty($report['has_bd_column']))
                            <div class="alert alert-warning">
                                @if (empty($report['has_ecomm_column']))
                                    Column <code>customers.e-comm</code> missing -
                                @endif
                                @if (empty($report['has_bd_column']))
                                    Column <code>customers.bd_id</code> missing -
                                @endif
                                related channel(s) will show $0.
                            </div>
                        @endif

                        <div class="row" style="margin-bottom: 16px;">
                            @php
                                $cardStyles = [
                                    'sales' => ['#2c7be5', '#ebf2ff'],
                                    'ecomm_new' => ['#0987a0', '#e6f7fa'],
                                    'ecomm_recurring' => ['#0f766e', '#ecfdf5'],
                                    'bd_new' => ['#c05621', '#fff4eb'],
                                    'bd_recurring' => ['#9c4221', '#fff7ed'],
                                ];
                                $cardKeys = ['sales', 'ecomm_new', 'ecomm_recurring', 'bd_new', 'bd_recurring'];
                                $countShort = $report['count_short'] ?? 'inv';
                            @endphp
                            @foreach ($cardKeys as $key)
                                @php $ch = $report['channels'][$key]; @endphp
                                <div class="col-sm-6 col-md-2" style="width: 20%;">
                                    <a href="{{ route('admin.customer-channel-sales-report.index', ['from' => $from, 'to' => $to, 'channel' => $key, 'metric' => $metric ?? 'invoices', 'sale_rep' => $saleReps ?? []]) }}"
                                       style="text-decoration:none;">
                                        <div class="panel panel-default" style="margin-bottom: 12px; border-top: 3px solid {{ $cardStyles[$key][0] }}; {{ $channel === $key ? 'box-shadow:0 0 0 2px '.$cardStyles[$key][0].';' : '' }}">
                                            <div class="panel-body text-center" style="background: {{ $cardStyles[$key][1] }}; min-height: 130px;">
                                                <h4 style="margin: 0 0 8px; color: {{ $cardStyles[$key][0] }}; font-size: 14px;">{{ $ch['label'] }}</h4>
                                                <h2 style="margin: 0; color: {{ $cardStyles[$key][0] }}; font-size: 20px;">
                                                    ${{ number_format($ch['sale'], 2) }}
                                                </h2>
                                                <p style="margin: 8px 0 0; color: #555; font-size: 11px;">
                                                    {{ number_format($ch['customers']) }} customers
                                                    &middot; {{ number_format($ch['invoices']) }} {{ $countShort }}
                                                    &middot; {{ $ch['share'] }}%
                                                </p>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>

                        <div class="row" style="margin-bottom: 20px;">
                            <div class="col-md-12">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <strong>Type:</strong>
                                        {{ ($metric ?? 'invoices') === 'payments' ? 'Payments' : 'Invoices' }}
                                        &nbsp;|&nbsp;
                                        <strong>Total:</strong>
                                        ${{ number_format($report['totals']['sale'], 2) }}
                                        &nbsp;|&nbsp;
                                        <strong>Dashboard check:</strong>
                                        ${{ number_format($report['dashboard_total'], 2) }}
                                        @if (abs($report['totals']['sale'] - $report['dashboard_total']) > 0.01)
                                            <span class="text-danger">(mismatch)</span>
                                        @else
                                            <span class="text-success">(match)</span>
                                        @endif
                                        &nbsp;|&nbsp;
                                        <strong>Customers:</strong> {{ number_format($report['totals']['customers']) }}
                                        &nbsp;|&nbsp;
                                        <strong>{{ $report['count_label'] ?? 'Invoices' }}:</strong> {{ number_format($report['totals']['invoices']) }}
                                        &nbsp;|&nbsp;
                                        <span class="text-muted">{{ $from }} -> {{ $to }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h4 style="margin-top: 8px;">Monthly Breakdown</h4>
                        <div class="table-responsive" style="margin-bottom: 24px;">
                            <table class="table table-bordered table-striped" style="margin-bottom: 0;">
                                <thead>
                                <tr>
                                    <th>Month</th>
                                    <th class="text-right">Sales $</th>
                                    <th class="text-right">E-comm New $</th>
                                    <th class="text-right">E-comm Recurring $</th>
                                    <th class="text-right">BD New $</th>
                                    <th class="text-right">BD Recurring $</th>
                                    <th class="text-right">Total $</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse ($report['monthly'] as $m)
                                    <tr>
                                        <td>{{ $m['label'] }}</td>
                                        <td class="text-right">${{ number_format($m['sales'], 2) }}</td>
                                        <td class="text-right">${{ number_format($m['ecomm_new'], 2) }}</td>
                                        <td class="text-right">${{ number_format($m['ecomm_recurring'], 2) }}</td>
                                        <td class="text-right">${{ number_format($m['bd_new'], 2) }}</td>
                                        <td class="text-right">${{ number_format($m['bd_recurring'], 2) }}</td>
                                        <td class="text-right"><strong>${{ number_format($m['total'], 2) }}</strong></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No records in this range.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                                @if (!empty($report['monthly']))
                                    <tfoot>
                                    <tr>
                                        <th>Total</th>
                                        <th class="text-right">${{ number_format($report['channels']['sales']['sale'], 2) }}</th>
                                        <th class="text-right">${{ number_format($report['channels']['ecomm_new']['sale'], 2) }}</th>
                                        <th class="text-right">${{ number_format($report['channels']['ecomm_recurring']['sale'], 2) }}</th>
                                        <th class="text-right">${{ number_format($report['channels']['bd_new']['sale'], 2) }}</th>
                                        <th class="text-right">${{ number_format($report['channels']['bd_recurring']['sale'], 2) }}</th>
                                        <th class="text-right">${{ number_format($report['totals']['sale'], 2) }}</th>
                                    </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>

                        <h4>
                            Customers
                            <small class="text-muted">(click row to expand lifetime history)</small>
                            @if ($channel !== 'all')
                                <small class="text-muted">— {{ $report['channels'][$channel]['label'] ?? $channel }} only</small>
                            @endif
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-striped" style="margin-bottom: 0;" id="customer-channel-detail-table">
                                <thead>
                                <tr>
                                    <th style="width: 36px;"></th>
                                    <th>#</th>
                                    <th>Company Name</th>
                                    <th>Customer</th>
                                    <th>Channel</th>
                                    <th>First Owner</th>
                                    <th>Current Sale Rep</th>
                                    <th>{{ $report['txn_rep_label'] ?? 'Txn Sale Rep' }}</th>
                                    <th class="text-right">{{ $report['count_label'] ?? 'Invoices' }}</th>
                                    <th class="text-right">Sale $</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse ($report['details'] as $i => $d)
                                    @php $collapseId = 'cust-hist-' . $d['customer_id'] . '-' . $i; @endphp
                                    <tr class="customer-row" data-toggle="collapse" data-target="#{{ $collapseId }}" style="cursor: pointer;">
                                        <td class="text-center">
                                            <i class="voyager-angle-right customer-toggle-icon"></i>
                                        </td>
                                        <td>{{ $i + 1 }}</td>
                                        <td>
                                            <a href="{{ url('admin/us-customers/' . $d['customer_id']) }}" target="_blank" onclick="event.stopPropagation();">
                                                {{ $d['company_name'] }}
                                            </a>
                                        </td>
                                        <td>{{ $d['customer_name'] }}</td>
                                        <td>{{ $d['channel_label'] }}</td>
                                        <td>{{ $d['first_owner'] ?? '-' }}</td>
                                        <td>{{ $d['current_sale_rep'] ?? '-' }}</td>
                                        <td>{{ $d['txn_sale_reps'] ?? '-' }}</td>
                                        <td class="text-right">{{ number_format($d['invoices']) }}</td>
                                        <td class="text-right"><strong>${{ number_format($d['sale'], 2) }}</strong></td>
                                    </tr>
                                    <tr class="collapse-row">
                                        <td colspan="10" style="padding: 0; border-top: 0;">
                                            <div id="{{ $collapseId }}" class="collapse customer-history-panel">
                                                <div style="padding: 12px 16px; background: #fafafa; border-top: 1px solid #eee;">
                                                    <div class="row" style="margin-bottom: 10px;">
                                                        <div class="col-sm-3">
                                                            <div class="text-muted" style="font-size: 11px;">Ordering since</div>
                                                            <strong>{{ $d['first_order_label'] ?? '-' }}</strong>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <div class="text-muted" style="font-size: 11px;">Lifetime invoices</div>
                                                            <strong>{{ number_format($d['lifetime_invoice_count'] ?? 0) }}</strong>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <div class="text-muted" style="font-size: 11px;">Total revenue (paid/production)</div>
                                                            <strong>${{ number_format($d['lifetime_revenue'] ?? 0, 2) }}</strong>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <div class="text-muted" style="font-size: 11px;">Total paid</div>
                                                            <strong>${{ number_format($d['lifetime_paid'] ?? 0, 2) }}</strong>
                                                        </div>
                                                    </div>
                                                    <p class="text-muted" style="font-size: 11px; margin: 0 0 8px;">
                                                        Month-wise = paid manual (<code>payment_status=2</code>) OR production invoices only.
                                                    </p>
                                                    <div class="table-responsive">
                                                        <table class="table table-condensed table-bordered" style="margin: 0; background: #fff; max-width: 640px;">
                                                            <thead>
                                                            <tr>
                                                                <th>Month</th>
                                                                <th class="text-right">Invoices</th>
                                                                <th class="text-right">Revenue $</th>
                                                                <th class="text-right">Paid $</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody>
                                                            @forelse (($d['months'] ?? []) as $m)
                                                                <tr>
                                                                    <td>{{ $m['label'] }}</td>
                                                                    <td class="text-right">{{ number_format($m['invoices']) }}</td>
                                                                    <td class="text-right">${{ number_format($m['revenue'], 2) }}</td>
                                                                    <td class="text-right">${{ number_format($m['paid'], 2) }}</td>
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="4" class="text-center text-muted">No paid/production invoice history.</td>
                                                                </tr>
                                                            @endforelse
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted">No customers found.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                                @if (!empty($report['details']))
                                    @php
                                        $detailInvTotal = array_sum(array_column($report['details'], 'invoices'));
                                        $detailSaleTotal = array_sum(array_column($report['details'], 'sale'));
                                    @endphp
                                    <tfoot>
                                    <tr style="background: #f5f5f5; font-weight: bold;">
                                        <td colspan="8" class="text-right">Total</td>
                                        <td class="text-right">{{ number_format($detailInvTotal) }}</td>
                                        <td class="text-right">${{ number_format($detailSaleTotal, 2) }}</td>
                                    </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .page-content .select2-container {
            margin-right: 12px;
            margin-bottom: 8px;
            vertical-align: middle;
        }
        .page-content .select2-container--default .select2-selection--multiple {
            min-height: 34px;
        }
        #customer-channel-detail-table tr.customer-row:hover {
            background: #f0f7ff;
        }
        #customer-channel-detail-table tr.customer-row.open-row {
            background: #e8f1fb;
        }
        #customer-channel-detail-table .customer-toggle-icon {
            transition: transform 0.15s ease;
            display: inline-block;
        }
        #customer-channel-detail-table tr.customer-row.open-row .customer-toggle-icon {
            transform: rotate(90deg);
        }
        #customer-channel-detail-table tr.collapse-row > td {
            background: #fafafa;
        }
    </style>
@stop

@section('javascript')
    <script>
        $(function () {
            if ($.fn.select2) {
                $('#sale_rep_filter').select2({
                    placeholder: 'All sale reps',
                    allowClear: true,
                    width: '260px'
                });
                $('#metric_filter').select2({
                    minimumResultsForSearch: Infinity,
                    width: '150px'
                });
                $('#channel_filter').select2({
                    minimumResultsForSearch: Infinity,
                    width: '180px'
                });
            }

            $('#customer-channel-detail-table').on('shown.bs.collapse hidden.bs.collapse', '.customer-history-panel', function (e) {
                var $panel = $(this);
                var $row = $panel.closest('tr').prev('.customer-row');
                if (e.type === 'shown') {
                    $row.addClass('open-row');
                } else {
                    $row.removeClass('open-row');
                }
            });
        });
    </script>
@stop
