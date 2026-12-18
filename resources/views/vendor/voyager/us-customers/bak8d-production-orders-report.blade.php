@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-chart"></i>
                    Bak8d — production orders report
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Orders sent to production (<code>new_status = 3</code>) in the last
                    <strong>{{ $months }} months</strong>
                    (<code>job_date</code> from {{ $fromDate }} to {{ $toDate }}).
                    Shared invoices merge <strong>Invoice No</strong> and <strong>Total Invoice</strong> cells.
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
                        <form method="get" action="{{ url('admin/bak8d-production-orders-report') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">Company</label>
                            <input type="text" name="company" class="form-control mr-3" value="{{ $companySearch }}" style="width: 160px;" placeholder="Bak8d">
                            <label class="mr-2">Customer ID</label>
                            <input type="number" name="customer_id" class="form-control mr-3" value="{{ $customerId ?: '' }}" min="1" style="width: 120px;" placeholder="optional">
                            <label class="mr-2">Months</label>
                            <input type="number" name="months" class="form-control mr-3" value="{{ $months }}" min="1" max="60" style="width: 80px;">
                            <button type="submit" class="btn btn-primary">Load</button>
                            <a href="{{ url('admin/bak8d-production-orders-report/export-excel') }}?company={{ urlencode($companySearch) }}&customer_id={{ $customerId }}&months={{ $months }}"
                               class="btn btn-success" style="margin-left: 10px;">
                                <i class="voyager-download"></i> Export Excel
                            </a>
                            <a href="{{ url('admin/bak8d-production-orders-report/export-csv') }}?company={{ urlencode($companySearch) }}&customer_id={{ $customerId }}&months={{ $months }}"
                               class="btn btn-default" style="margin-left: 6px;">
                                CSV
                            </a>
                        </form>

                        @if ($customer)
                            <p>
                                <strong>{{ $customer->company_name ?? $customer->name }}</strong>
                                <span class="text-muted">(ID {{ $customer->id }})</span>
                            </p>
                        @else
                            <div class="alert alert-warning">
                                No customer found for
                                @if ($customerId)
                                    ID {{ $customerId }}.
                                @else
                                    company “{{ $companySearch }}”.
                                @endif
                            </div>
                        @endif

                        <div class="row" style="margin-top: 12px; margin-bottom: 16px;">
                            <div class="col-md-12">
                                <div class="panel panel-default" style="margin-bottom: 0; border-color: #dce4ec;">
                                    <div class="panel-heading" style="background: #f8fafc; border-bottom: 1px solid #dce4ec;">
                                        <strong><i class="voyager-pie-graph"></i> Summary</strong>
                                    </div>
                                    <div class="panel-body" style="padding: 14px 16px;">
                                        <div class="row text-center">
                                            <div class="col-xs-6 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase;">Orders in production</div>
                                                <div style="font-size: 22px; font-weight: 600;">{{ $summary['order_count'] }}</div>
                                            </div>
                                            <div class="col-xs-6 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase;">Distinct invoices</div>
                                                <div style="font-size: 22px; font-weight: 600;">{{ $summary['invoice_count'] }}</div>
                                            </div>
                                            <div class="col-xs-6 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase;">Σ Order amount</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #276749;">{{ number_format($summary['sum_order_amount'], 2) }}</div>
                                            </div>
                                            <div class="col-xs-6 col-md-3">
                                                <div class="text-muted small" style="text-transform: uppercase;">Σ Invoice total</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #1a6496;">{{ number_format($summary['sum_invoice_total'], 2) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" style="vertical-align: middle;">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;">#</th>
                                        <th>SR</th>
                                        <th>Order No</th>
                                        <th>Specification</th>
                                        <th>Invoice No</th>
                                        <th class="text-right">Order Amount</th>
                                        <th class="text-right">Total Invoice</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $i => $r)
                                        <tr>
                                            <td class="text-muted">{{ $i + 1 }}</td>
                                            <td>{{ $r['sr_name'] }}</td>
                                            <td>
                                                <a href="{{ url('admin/customer-orders-view/' . $r['order_id']) }}" target="_blank" rel="noopener">
                                                    {{ $r['order_ref'] }}
                                                </a>
                                                @if ($r['job_date'])
                                                    <div class="text-muted" style="font-size: 11px;">{{ \Carbon\Carbon::parse($r['job_date'])->toDateString() }}</div>
                                                @endif
                                            </td>
                                            <td style="max-width: 360px; font-size: 12px; line-height: 1.4;">
                                                @if (($r['specification'] ?? '') !== '')
                                                    @if (($r['product'] ?? '') !== '')
                                                        <div><strong>{{ $r['product'] }}</strong></div>
                                                    @endif
                                                    @if (($r['job_name'] ?? '') !== '')
                                                        <div class="text-muted">{{ $r['job_name'] }}</div>
                                                    @endif
                                                    @if (($r['material'] ?? '') !== '')
                                                        <div><span class="text-muted">Material:</span> {{ $r['material'] }}</div>
                                                    @endif
                                                    @if (($r['dimension'] ?? '') !== '')
                                                        <div><span class="text-muted">Size:</span> {{ $r['dimension'] }}</div>
                                                    @endif
                                                    @if (($r['finishes'] ?? '') !== '')
                                                        <div><span class="text-muted">Finishes:</span> {{ $r['finishes'] }}</div>
                                                    @endif
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            @if ($r['show_invoice_cells'])
                                                <td rowspan="{{ $r['invoice_rowspan'] }}" style="vertical-align: middle; {{ $r['invoice_rowspan'] > 1 ? 'background:#f0f7fb;' : '' }}">
                                                    @if ($r['invoice_id'])
                                                        <a href="{{ url('admin/invoices/' . $r['invoice_id']) }}" target="_blank" rel="noopener" style="white-space: nowrap;">
                                                            {{ $r['invoice_ref'] ?? $r['invoice_id'] }}
                                                        </a>
                                                        @if ($r['invoice_rowspan'] > 1)
                                                            <div class="text-muted" style="font-size: 11px;">{{ $r['invoice_rowspan'] }} orders</div>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            @endif
                                            <td class="text-right">
                                                @if ($r['order_amount'] !== null)
                                                    {{ number_format($r['order_amount'], 2) }}
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            @if ($r['show_invoice_cells'])
                                                <td rowspan="{{ $r['invoice_rowspan'] }}" class="text-right" style="vertical-align: middle; {{ $r['invoice_rowspan'] > 1 ? 'background:#f0f7fb;' : '' }}">
                                                    @if ($r['invoice_total'] !== null)
                                                        <strong>{{ number_format($r['invoice_total'], 2) }}</strong>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">
                                                No production orders in the last {{ $months }} months
                                                @if ($customer)
                                                    for {{ $customer->company_name ?? $customer->name }}.
                                                @else
                                                    .
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if ($rows->isNotEmpty())
                                    <tfoot>
                                        <tr style="background: #f8fafc; font-weight: 600;">
                                            <td colspan="5" class="text-right">Totals</td>
                                            <td class="text-right">{{ number_format($summary['sum_order_amount'], 2) }}</td>
                                            <td class="text-right">{{ number_format($summary['sum_invoice_total'], 2) }}</td>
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
@endsection
