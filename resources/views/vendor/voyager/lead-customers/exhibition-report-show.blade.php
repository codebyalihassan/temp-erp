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
        #ex-detail-table { width: 100% !important; background: #fff; }
        .customer-name { font-weight: 600; color: #22a7f0; }
        .customer-id { color: #889; font-size: 12px; }
    </style>
@stop

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    {{ $exhibition->name }}
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    {{ $exhibition->from ?: '-' }} to {{ $exhibition->end ?: '-' }}
                    · <a href="{{ route('admin.lead-customers.exhibitions') }}">All exhibitions</a>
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
                                <p class="n">{{ number_format($leadCount) }}</p>
                                <div class="l">Leads</div>
                            </div>
                            <div class="ex-stat-card">
                                <p class="n">{{ number_format($customers->count()) }}</p>
                                <div class="l">Customers</div>
                            </div>
                            <div class="ex-stat-card">
                                <p class="n">${{ number_format($customers->sum('total_sales'), 2) }}</p>
                                <div class="l">Sales</div>
                            </div>
                            <div class="ex-stat-card">
                                <p class="n">${{ number_format($customers->sum('total_revenue'), 2) }}</p>
                                <div class="l">Revenue</div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover" id="ex-detail-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer</th>
                                        <th>Created at</th>
                                        <th>Company</th>
                                        <th>Sales Person</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th class="text-right">Sales</th>
                                        <th class="text-right">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($customers as $index => $customer)
                                        @php
                                            $contact = $customer->contact_first;
                                            $email = $customer->email ?: optional($contact)->email;
                                            $phone = $customer->phone_no ?: optional($contact)->phone_no ?: optional($contact)->phone;
                                        @endphp
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <a class="customer-name" href="{{ url('admin/us-customers/' . $customer->id) }}" target="_blank" rel="noopener">
                                                    {{ $customer->name ?: 'N/A' }}
                                                </a>
                                                <div class="customer-id">ID {{ $customer->id }}</div>
                                            </td>
                                            <td data-order="{{ optional($customer->created_at)->timestamp ?: 0 }}">
                                                {{ optional($customer->created_at)->format('Y-m-d H:i') ?: '-' }}
                                            </td>
                                            <td>{{ $customer->company_name ?: '-' }}</td>
                                            <td>{{ optional($customer->representative_name)->name ?: '-' }}</td>
                                            <td>{{ $email ?: '-' }}</td>
                                            <td>{{ $phone ?: '-' }}</td>
                                            <td class="text-right" data-order="{{ (float) $customer->total_sales }}">
                                                <strong>${{ number_format($customer->total_sales, 2) }}</strong>
                                            </td>
                                            <td class="text-right" data-order="{{ (float) $customer->total_revenue }}">
                                                ${{ number_format($customer->total_revenue, 2) }}
                                            </td>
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
            if ($.fn.DataTable && $('#ex-detail-table tbody tr').length) {
                $('#ex-detail-table').DataTable({
                    order: [[7, 'desc']],
                    pageLength: 25,
                    lengthMenu: [10, 25, 50, 100],
                    searching: true
                });
            }
        });
    </script>
@stop
