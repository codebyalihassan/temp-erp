@extends('voyager::master')

@php
    $sample = new App\Models\UsOrderPackingList();
@endphp
@can('browse', $sample)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-list"></i>
                    Orders by packing list month
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Packing lists dated in the selected month. Each order appears <strong>once</strong> (if it is on multiple lists, the first list by date / ref is shown). Shipment weights are <strong>total line weights</strong> (<code>wps</code> / tier qty). Price from invoice line.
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
                        <form method="get" action="{{ url('admin/packing-list-orders-by-month') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">Year</label>
                            <input type="number" name="year" class="form-control mr-3" value="{{ $year }}" min="2000" max="2100" style="width: 100px;">
                            <label class="mr-2">Month</label>
                            <select name="month" class="form-control mr-3" style="min-width: 140px;">
                                @for ($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" @if ((int) $month === $m) selected @endif>
                                        {{ \Carbon\Carbon::createFromDate(2000, $m, 1)->format('F') }}
                                    </option>
                                @endfor
                            </select>
                            <label class="mr-2">Region</label>
                            <select name="region" class="form-control mr-3" style="min-width: 150px;">
                                <option value="all" @if ($region === 'all') selected @endif>All</option>
                                <option value="pak" @if ($region === 'pak') selected @endif>Pakistan</option>
                                <option value="china" @if ($region === 'china') selected @endif>China</option>
                                <option value="usa" @if ($region === 'usa') selected @endif>USA</option>
                            </select>
                            <button type="submit" class="btn btn-primary">Apply</button>
                        </form>
                        <p>
                            <strong>Range:</strong> {{ $start->toDateString() }} &ndash; {{ $end->toDateString() }} ({{ $labelMonth }})
                            @if ($region === 'all')
                                <span class="text-muted">· Region: <strong>all</strong></span>
                            @elseif ($region === 'pak')
                                <span class="text-muted">· Region: <strong>Pakistan</strong> packing lists only</span>
                            @elseif ($region === 'china')
                                <span class="text-muted">· Region: <strong>China</strong> packing lists only</span>
                            @else
                                <span class="text-muted">· Region: <strong>USA</strong> packing lists only</span>
                            @endif
                        </p>

                        <div class="row" style="margin-top: 16px;">
                            <div class="col-md-12">
                                <div class="panel panel-default" style="margin-bottom: 0; border-color: #dce4ec;">
                                    <div class="panel-heading" style="background: #f8fafc; border-bottom: 1px solid #dce4ec;">
                                        <strong><i class="voyager-pie-graph"></i> Overall summary</strong>
                                        <span class="text-muted small">(unique orders in table)</span>
                                    </div>
                                    <div class="panel-body" style="padding: 14px 16px;">
                                        <div class="row text-center">
                                            <div class="col-xs-6 col-sm-3 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase; letter-spacing: 0.03em;">Packing lists</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #1a202c;">{{ $summary['packing_lists_in_range'] }}</div>
                                            </div>
                                            <div class="col-xs-6 col-sm-3 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase; letter-spacing: 0.03em;">Unique orders</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #1a202c;">{{ $summary['order_count'] }}</div>
                                            </div>
                                            <div class="col-xs-6 col-sm-3 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase; letter-spacing: 0.03em;">Σ Weight (kg)</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #2b6cb0;">{{ number_format($summary['sum_actual_kg'], 3) }}</div>
                                            </div>
                                            <div class="col-xs-6 col-sm-3 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase; letter-spacing: 0.03em;">Σ Line total</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #276749;">{{ number_format($summary['sum_line_total'], 2) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body" style="padding-top: 0;">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="pl-orders-table">
                                <thead>
                                    <tr>
                                        <th>Packing list</th>
                                        <th>PL date</th>
                                        <th>Order</th>
                                        <th>Query price</th>
                                        <th>Customer</th>
                                        <th class="text-right">Total weight (kg)</th>
                                        <th class="text-right">Unit price</th>
                                        <th class="text-right">Line total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $r)
                                        <tr>
                                            <td>
                                                <a href="{{ url('admin/us-order-packing-lists/' . $r['packing_list_id']) }}" target="_blank" rel="noopener">
                                                    {{ $r['packing_ref'] }}
                                                </a>
                                            </td>
                                            <td>{{ $r['packing_list_date'] }}</td>
                                            <td>
                                                @if ($r['order_ref'])
                                                    <a href="{{ url('admin/us-customer-order/' . $r['order_id']) }}" target="_blank" rel="noopener">
                                                        {{ $r['order_ref'] }}
                                                    </a>
                                                @else
                                                    #{{ $r['order_id'] }}
                                                @endif
                                            </td>
                                            <td>
                                                @if (!empty($r['query_calculate_id']))
                                                    <a href="{{ url('admin/us-customer-order-latests/calculate_price/web/' . $r['query_calculate_id'] . '/edit') }}"
                                                       target="_blank" rel="noopener"
                                                       class="btn btn-xs btn-warning" style="white-space: nowrap;">
                                                        <i class="voyager-calculator"></i> Calculate
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>{{ $r['company'] ?? '—' }}</td>
                                            <td class="text-right">{{ $r['shipment_actual_kg'] !== null ? number_format((float) $r['shipment_actual_kg'], 3) : '—' }}</td>
                                            <td class="text-right">{{ $r['unit_price'] !== null ? number_format((float) $r['unit_price'], 2) : '—' }}</td>
                                            <td class="text-right">{{ $r['line_total'] !== null ? number_format((float) $r['line_total'], 2) : '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">No packing lists in this month, or no orders linked.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    @parent
    <script>
        $(function () {
            if ($.fn.DataTable && $('#pl-orders-table tbody tr').length && !$('td.text-muted').length) {
                $('#pl-orders-table').DataTable({
                    order: [[1, 'asc'], [0, 'asc']],
                    paging: false,
                    info: true,
                    searching: true,
                });
            }
        });
    </script>
@stop

@endcan
