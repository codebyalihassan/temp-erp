@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-dollar"></i>
                    Production Pending Ledger
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Company-wise pending balance for production invoices (and optional manual invoices with an Odoo id). Invoices with manual cancel tag are excluded.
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
                        @php
                            $ledgerQuery = array_filter([
                                'q' => $search !== '' ? $search : null,
                                'from' => $dateFrom,
                                'to' => $dateTo,
                                'payment' => $paymentFilter !== '' ? $paymentFilter : null,
                                'type' => $typeFilter !== 'production' ? $typeFilter : null,
                            ]);
                        @endphp
                        <form method="get" action="{{ url('admin/production-pending-ledger') }}" class="form-inline" style="margin-bottom: 16px;">
                            @if ($customerId > 0)
                                <input type="hidden" name="customer_id" value="{{ $customerId }}">
                            @endif
                            <label for="q">Company</label>
                            <input type="text" name="q" id="q" class="form-control" style="width: 220px; margin: 0 10px 8px 0;"
                                   value="{{ $search }}" placeholder="Search company name">
                            <label for="from">From</label>
                            <input type="date" name="from" id="from" class="form-control" style="margin: 0 10px 8px 6px;"
                                   value="{{ $dateFrom }}">
                            <label for="to">To</label>
                            <input type="date" name="to" id="to" class="form-control" style="margin: 0 10px 8px 6px;"
                                   value="{{ $dateTo }}">
                            <label for="payment">Payment</label>
                            <select name="payment" id="payment" class="form-control" style="margin: 0 10px 8px 6px;">
                                <option value="" @if ($paymentFilter === '') selected @endif>All pending</option>
                                <option value="unpaid" @if ($paymentFilter === 'unpaid') selected @endif>Unpaid</option>
                                <option value="partial" @if ($paymentFilter === 'partial') selected @endif>Partially paid</option>
                            </select>
                            <label for="type">Invoice type</label>
                            <select name="type" id="type" class="form-control" style="margin: 0 10px 8px 6px;">
                                <option value="production" @if ($typeFilter === 'production') selected @endif>Production only</option>
                                <option value="manual" @if ($typeFilter === 'manual') selected @endif>Manual only</option>
                                <option value="all" @if ($typeFilter === 'all') selected @endif>All (prod + manual)</option>
                            </select>
                            <button type="submit" class="btn btn-primary" style="margin-bottom: 8px;">Filter</button>
                            @if ($search !== '' || $dateFrom || $dateTo || $paymentFilter !== '' || $typeFilter !== 'production')
                                <a href="{{ url('admin/production-pending-ledger') }}" class="btn btn-default" style="margin-bottom: 8px;">Clear</a>
                            @endif
                        </form>

                        <div class="row" style="margin-bottom: 16px;">
                            <div class="col-sm-4">
                                <div class="well" style="margin-bottom: 0;">
                                    <div class="text-muted">Companies</div>
                                    <div style="font-size: 22px; font-weight: 600;">{{ $rows->count() }}</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="well" style="margin-bottom: 0; border-left: 4px solid #e67e22;">
                                    <div class="text-muted">Pending invoices</div>
                                    <div style="font-size: 22px; font-weight: 600;">{{ number_format($grandPendingInvoices) }}</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="well" style="margin-bottom: 0; border-left: 4px solid #c0392b;">
                                    <div class="text-muted">Pending balance</div>
                                    <div style="font-size: 22px; font-weight: 600;">${{ number_format($grandPending, 2) }}</div>
                                </div>
                            </div>
                        </div>

                        @if ($monthSummary->count())
                            <div class="well" style="margin-bottom: 16px; background: #f9f9f9; line-height: 1.7;">
                                <div class="text-muted" style="margin-bottom: 6px;">Month-wise pending</div>
                                @foreach ($monthSummary as $m)
                                    <div>
                                        <strong>{{ $m->label }}</strong>
                                        — Unpaid ${{ number_format((float) $m->unpaid, 2) }}
                                        ({{ number_format((int) $m->unpaid_count) }})
                                        · Partial ${{ number_format((float) $m->partial, 2) }}
                                        ({{ number_format((int) $m->partial_count) }})
                                        · Total ${{ number_format((float) $m->total, 2) }}
                                        ({{ number_format((int) $m->total_count) }})
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Company</th>
                                    <th class="text-right">Pending invoices</th>
                                    <th class="text-right">Pending balance</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse ($rows as $i => $row)
                                    <tr class="{{ (int) $customerId === (int) $row->customer_id ? 'info' : '' }}">
                                        <td>{{ $i + 1 }}</td>
                                        <td>
                                            <a href="{{ url('admin/production-pending-ledger') }}?{{ http_build_query($ledgerQuery + ['customer_id' => $row->customer_id]) }}">
                                                <strong>{{ strtoupper($row->company_name ?: '—') }}</strong>
                                            </a>
                                            @if ($row->name)
                                                <div class="text-muted">{{ $row->name }}</div>
                                            @endif
                                        </td>
                                        <td class="text-right">{{ number_format($row->pending_invoices) }}</td>
                                        <td class="text-right"><strong>${{ number_format($row->pending, 2) }}</strong></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center" style="padding: 24px;">No pending production balances.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                                @if ($rows->count())
                                    <tfoot>
                                    <tr>
                                        <th colspan="2">Total</th>
                                        <th class="text-right">{{ number_format($grandPendingInvoices) }}</th>
                                        <th class="text-right">${{ number_format($grandPending, 2) }}</th>
                                    </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>

                        @if ($customerId > 0)
                            <hr>
                            <h4>
                                Invoices —
                                {{ $selected ? strtoupper($selected->company_name) : ('Customer #' . $customerId) }}
                                <a href="{{ url('admin/customer-aging-report') }}?customer_id={{ $customerId }}" class="btn btn-sm btn-default" style="margin-left: 8px;">Aging statement</a>
                            </h4>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Date</th>
                                        <th class="text-right">Total</th>
                                        <th class="text-right">Paid</th>
                                        <th class="text-right">Pending</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse ($invoices as $inv)
                                        <tr>
                                            <td>
                                                <a href="{{ url('admin/invoices/' . $inv->id) }}" target="_blank">
                                                    {{ sprintf('%04d', $inv->id) }}{{ $inv->date ? date('-Y-m', strtotime($inv->date)) : '' }}
                                                </a>
                                                @if (($inv->po_num ?? '') === 'manual')
                                                    <span class="label label-info" style="margin-left: 6px;">Manual</span>
                                                @endif
                                            </td>
                                            <td>{{ $inv->date ? date('d M Y', strtotime($inv->date)) : '—' }}</td>
                                            <td class="text-right">${{ number_format($inv->total, 2) }}</td>
                                            <td class="text-right">${{ number_format($inv->paid, 2) }}</td>
                                            <td class="text-right"><strong>${{ number_format($inv->pending, 2) }}</strong></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center">No open production invoices for this company.</td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
