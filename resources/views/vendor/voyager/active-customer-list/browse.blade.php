@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first() ?? new App\Models\UsCustomer(); @endphp
@can('browse', $customerset)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    List No. 1 — Active Customer List (Smoothly Giving Business)
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Each sales person's clients with invoice in the last 3 completed months (current month excluded). E-commerce clients are excluded.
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
                        <form method="get" action="{{ route('admin.active-customer-list.index') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">Sales Person</label>
                            <select name="agent" class="form-control mr-3 select2" style="min-width: 200px;">
                                <option value="all" @if ($agentFilter === 'all') selected @endif>All Sales Persons</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" @if ((string) $agentFilter === (string) $agent->id) selected @endif>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                            <label class="mr-2">Period</label>
                            <select name="months" class="form-control mr-3" style="min-width: 160px;">
                                <option value="3" @if ((int) $months === 3) selected @endif>Last 3 months (excl. current)</option>
                                <option value="2" @if ((int) $months === 2) selected @endif>Last 2 months (excl. current)</option>
                            </select>
                            <button type="submit" class="btn btn-primary mr-2">Filter</button>
                        </form>
                        <button type="button" class="btn btn-success" id="exportActiveCustomerCsv" style="margin-bottom: 16px;">
                            <i class="voyager-download"></i> Export CSV
                        </button>

                        <p class="text-muted">
                            <strong>Months (excl. current):</strong> {{ implode(', ', $monthLabels) }}
                            &nbsp;·&nbsp;
                            <strong>Range:</strong> {{ $fromDate }} – {{ $toDate }}
                            &nbsp;·&nbsp;
                            <strong>Total:</strong> {{ $customers->count() }} clients with business
                        </p>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="active-customer-list-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Client Name</th>
                                        <th>Sales Person</th>
                                        <th>Company Name</th>
                                        <th>Contact Details</th>
                                        <th>Status of Business</th>
                                        <th>Active Months</th>
                                        @foreach ($monthLabels as $label)
                                            <th class="text-center">{{ $label }}</th>
                                        @endforeach
                                        <th class="text-right">Invoice Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if ($customers->count())
                                        @foreach ($customers as $index => $row)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <a href="{{ url('admin/us-customers/' . $row['id']) }}" target="_blank" rel="noopener">
                                                        {{ $row['client_name'] ?: 'N/A' }}
                                                    </a>
                                                </td>
                                                <td>{{ $row['agent_name'] }}</td>
                                                <td>{{ $row['company_name'] }}</td>
                                                <td style="max-width: 220px; word-break: break-word;">{{ $row['contact_details'] }}</td>
                                                <td>
                                                    <span style="font-weight: 600; color: #2d3748;">
                                                        {{ $row['business_status'] }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span style="font-weight: 600; color: #276749;">{{ $row['active_months_label'] }}</span>
                                                </td>
                                                @foreach ($row['month_activity'] as $activity)
                                                    <td class="text-center">
                                                        @if ($activity['has_business'])
                                                            <span style="color: #276749; font-weight: 600;" title="{{ $activity['invoice_count'] }} invoice(s), ${{ number_format($activity['invoice_total'], 2) }}">Yes</span>
                                                        @else
                                                            <span style="color: #c53030;">No</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td class="text-right">${{ number_format($row['period_invoice_total'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="{{ 8 + count($monthLabels) }}" class="text-center text-muted">No clients with invoices in the selected period.</td>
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
        const exportCsvUrl = @json(route('admin.active-customer-list.export-csv'));

        $(function () {
            $('#exportActiveCustomerCsv').on('click', function () {
                const params = new URLSearchParams({
                    agent: $('select[name="agent"]').val(),
                    months: $('select[name="months"]').val(),
                });
                window.location = exportCsvUrl + '?' + params.toString();
            });

            if ($.fn.DataTable && $('#active-customer-list-table tbody tr').length && !$('#active-customer-list-table tbody td.text-muted').length) {
                $('#active-customer-list-table').DataTable({
                    order: [[{{ 7 + count($monthLabels) }}, 'desc']],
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
