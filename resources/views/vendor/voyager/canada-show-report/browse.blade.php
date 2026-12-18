@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first() ?? new App\Models\UsCustomer(); @endphp
@can('browse', $customerset)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    List No. 2 — Canadian Customers Report
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    All customers whose country is Canada, with total business received.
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
                        <form method="get" action="{{ route('admin.canada-show-report.index') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">Agent</label>
                            <select name="agent" class="form-control mr-3 select2" style="min-width: 200px;">
                                <option value="all" @if ($agentFilter === 'all') selected @endif>All Agents</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" @if ((string) $agentFilter === (string) $agent->id) selected @endif>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary mr-2">Filter</button>
                            <button type="button" class="btn btn-success" id="exportCanadaShowCsv">
                                <i class="voyager-download"></i> Export CSV
                            </button>
                        </form>

                        <div class="row" style="margin-bottom: 20px;">
                            <div class="col-md-4">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #2c7be5;">{{ number_format($report['total_customers']) }}</h2>
                                        <small class="text-muted">Canadian Customers</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #276749;">{{ number_format($report['customers_with_business']) }}</h2>
                                        <small class="text-muted">Customers With Business</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #c05621;">${{ number_format($report['total_business'], 2) }}</h2>
                                        <small class="text-muted">Total Business</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="canada-show-report-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer ID</th>
                                        <th>Client Name</th>
                                        <th>Company Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Country</th>
                                        <th>Agent Name</th>
                                        <th class="text-right">Total Business</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if ($report['rows']->count())
                                        @foreach ($report['rows'] as $index => $row)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <a href="{{ url('admin/us-customers/' . $row['customer_id']) }}" target="_blank" rel="noopener">
                                                        {{ $row['customer_id'] }}
                                                    </a>
                                                </td>
                                                <td>{{ $row['client_name'] }}</td>
                                                <td>{{ $row['company_name'] }}</td>
                                                <td>{{ $row['email'] }}</td>
                                                <td>{{ $row['phone'] }}</td>
                                                <td>{{ $row['country_name'] }}</td>
                                                <td>{{ $row['agent_name'] }}</td>
                                                <td class="text-right">${{ number_format($row['total_business'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">No Canadian customers found.</td>
                                        </tr>
                                    @endif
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
        const exportCsvUrl = @json(route('admin.canada-show-report.export-csv'));

        $(function () {
            $('#exportCanadaShowCsv').on('click', function () {
                const params = new URLSearchParams({
                    agent: $('select[name="agent"]').val()
                });
                window.location = exportCsvUrl + '?' + params.toString();
            });

            if ($.fn.DataTable && $('#canada-show-report-table tbody tr').length && !$('#canada-show-report-table tbody td.text-muted').length) {
                $('#canada-show-report-table').DataTable({
                    order: [[8, 'desc']],
                    pageLength: 25,
                    searching: true,
                });
            }
        });
    </script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
