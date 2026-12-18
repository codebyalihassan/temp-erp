@extends('voyager::master')

@section('css')
    <style>
        .ex-report-wrap .panel-body { padding: 20px 22px 28px; }
        .ex-stat-row { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .ex-stat-card {
            flex: 1 1 160px;
            border: 1px solid #e2e6ea;
            border-radius: 8px;
            padding: 12px 14px;
            background: #fafbfc;
        }
        .ex-stat-card .n { font-size: 22px; font-weight: 700; margin: 0; }
        .ex-stat-card .l { color: #667; font-size: 12px; }
        #ex-report-table { width: 100% !important; background: #fff; }
        #ex-report-table thead th {
            background: #f7f8fa;
            font-weight: 700;
            white-space: nowrap;
        }
        .ex-name { font-weight: 600; color: #22a7f0; }
        .ex-dates { color: #889; font-size: 12px; margin-top: 2px; }
    </style>
@stop

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Exhibition Report
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Exhibitions from Jan 2025 to today. Sorted by sales, then revenue.
                    Leads from exhibition visitors. Customers = CRM assigned + converted visitors.
                    <a href="{{ route('admin.lead-customers.matches') }}">Back to matches</a>
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid ex-report-wrap">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <div class="ex-stat-row">
                            <div class="ex-stat-card">
                                <p class="n">{{ number_format($grandLeads) }}</p>
                                <div class="l">Total leads</div>
                            </div>
                            <div class="ex-stat-card">
                                <p class="n">{{ number_format($grandCustomers) }}</p>
                                <div class="l">Total customers</div>
                            </div>
                            <div class="ex-stat-card">
                                <p class="n">${{ number_format($grandSales, 2) }}</p>
                                <div class="l">Total sales</div>
                            </div>
                            <div class="ex-stat-card">
                                <p class="n">${{ number_format($grandRevenue, 2) }}</p>
                                <div class="l">Total revenue</div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover" id="ex-report-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Exhibition</th>
                                        <th class="text-center">Leads</th>
                                        <th class="text-center">Customers</th>
                                        <th class="text-right">Sales</th>
                                        <th class="text-right">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $index => $row)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td data-order="{{ $row['exhibition']->from ?: $row['exhibition']->end }}">
                                                <a class="ex-name" href="{{ route('admin.lead-customers.exhibitions.show', $row['exhibition']->id) }}">
                                                    {{ $row['exhibition']->name }}
                                                </a>
                                                <div class="ex-dates">
                                                    {{ $row['exhibition']->from ?: '-' }}
                                                    to
                                                    {{ $row['exhibition']->end ?: '-' }}
                                                </div>
                                            </td>
                                            <td class="text-center" data-order="{{ $row['leads'] }}">{{ number_format($row['leads']) }}</td>
                                            <td class="text-center" data-order="{{ $row['customers'] }}">{{ number_format($row['customers']) }}</td>
                                            <td class="text-right" data-order="{{ $row['sales'] }}"><strong>${{ number_format($row['sales'], 2) }}</strong></td>
                                            <td class="text-right" data-order="{{ $row['revenue'] }}">${{ number_format($row['revenue'], 2) }}</td>
                                        </tr>
                                    @endforeach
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
            if ($.fn.DataTable && $('#ex-report-table tbody tr').length) {
                $('#ex-report-table').DataTable({
                    order: [[4, 'desc']],
                    pageLength: 25,
                    lengthMenu: [10, 25, 50, 100],
                    searching: true
                });
            }
        });
    </script>
@stop
