@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-bar-chart"></i>
                    Mylor Bag — Price Variance Report
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Actual calculated unit price (actual_cost) vs quoted unit price (unit_cost) — % UP / DOWN.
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
                        <form method="get" action="{{ route('admin.mylor-bag-price-variance-report.index') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">From</label>
                            <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control mr-3">

                            <label class="mr-2">To</label>
                            <input type="date" name="to_date" value="{{ $toDate }}" class="form-control mr-3">

                            <label class="mr-2">Department</label>
                            <select name="department" class="form-control mr-3">
                                <option value="all" @if($department === 'all') selected @endif>All</option>
                                <option value="sales" @if($department === 'sales') selected @endif>Sales (excl EW / J&S / Modus)</option>
                                <option value="ecommerce" @if($department === 'ecommerce') selected @endif>Ecommerce</option>
                                <option value="sales_excluded" @if($department === 'sales_excluded') selected @endif>Sales Excluded (EW / J&S / Modus)</option>
                            </select>

                            <button type="submit" class="btn btn-primary mr-2">Filter</button>
                            <a href="{{ route('admin.mylor-bag-price-variance-report.export-csv', request()->query()) }}" class="btn btn-success">
                                <i class="voyager-download"></i> Export CSV
                            </a>
                        </form>

                        <div class="row" style="margin-bottom: 20px;">
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0;">{{ number_format($summary['total_rows']) }}</h2>
                                        <small class="text-muted">Tier Rows</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #276749;">{{ number_format($summary['up']) }}</h2>
                                        <small class="text-muted">Quoted UP</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #c53030;">{{ number_format($summary['down']) }}</h2>
                                        <small class="text-muted">Quoted DOWN</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0;">{{ number_format($summary['same']) }}</h2>
                                        <small class="text-muted">Same</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #2c7be5;">
                                            {{ $summary['avg_variance_percent'] !== null ? number_format($summary['avg_variance_percent'], 2) . '%' : '—' }}
                                        </h2>
                                        <small class="text-muted">Avg Variance % (Quoted vs Actual)</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 70vh; overflow: auto;">
                            <table class="table table-striped table-bordered table-hover" style="font-size: 12px;">
                                <thead style="position: sticky; top: 0; background: #fff; z-index: 1;">
                                    <tr>
                                        <th>#</th>
                                        <th>Quote</th>
                                        <th>Date</th>
                                        <th>Dept</th>
                                        <th>Sale Rep</th>
                                        <th>Company</th>
                                        <th>Tier</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Tier Total $</th>
                                        <th class="text-right">Actual Unit $</th>
                                        <th class="text-right">Quoted Unit $</th>
                                        <th class="text-right">Diff</th>
                                        <th class="text-right">Variance %</th>
                                        <th>Direction</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($rows as $index => $row)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <a href="{{ url('admin/us-customer-order-latests/' . $row['quote_id']) }}" target="_blank" rel="noopener">
                                                    {{ $row['quote_id'] }}
                                                </a>
                                            </td>
                                            <td>{{ $row['job_date'] }}</td>
                                            <td>{{ $row['department'] }}</td>
                                            <td>{{ $row['sale_rep_name'] }}</td>
                                            <td>{{ $row['company_name'] }}</td>
                                            <td>{{ $row['tier'] }}</td>
                                            <td class="text-right">{{ number_format($row['qty']) }}</td>
                                            <td class="text-right">{{ $row['tier_total_price'] !== null ? number_format($row['tier_total_price'], 2) : '—' }}</td>
                                            <td class="text-right">{{ $row['actual_calculated_unit_price'] !== null ? number_format($row['actual_calculated_unit_price'], 4) : '—' }}</td>
                                            <td class="text-right">{{ $row['quoted_unit_price'] !== null ? number_format($row['quoted_unit_price'], 4) : '—' }}</td>
                                            <td class="text-right">{{ $row['unit_price_difference'] !== null ? number_format($row['unit_price_difference'], 4) : '—' }}</td>
                                            <td class="text-right" style="@if($row['variance_direction'] === 'UP') color:#276749; font-weight:bold; @elseif($row['variance_direction'] === 'DOWN') color:#c53030; font-weight:bold; @endif">
                                                @if($row['variance_percent'] !== null)
                                                    {{ $row['variance_percent'] > 0 ? '+' : '' }}{{ number_format($row['variance_percent'], 2) }}%
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                @if($row['variance_direction'] === 'UP')
                                                    <span class="label label-success">UP</span>
                                                @elseif($row['variance_direction'] === 'DOWN')
                                                    <span class="label label-danger">DOWN</span>
                                                @elseif($row['variance_direction'] === 'same')
                                                    <span class="label label-default">SAME</span>
                                                @else
                                                    <span class="label label-warning">N/A</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="14" class="text-center">No records found for selected filters.</td>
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
