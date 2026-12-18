@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-bag"></i>
                    Mylar Bag — Sent to Production
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    China production mylar bags (country = 2, new_status = 3) — shape, finishes, UV, costs.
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
                        <form method="get" action="{{ route('admin.mylar-bag-production-report.index') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">Year</label>
                            <input type="number" name="year" value="{{ $year }}" min="2000" max="2100" class="form-control mr-3" style="width: 100px;">

                            <label class="mr-2">Months</label>
                            <input type="text" name="months" value="{{ implode(',', $months) }}" class="form-control mr-3" style="width: 100px;" title="Comma-separated, e.g. 6,7">

                            <button type="submit" class="btn btn-primary mr-2">Filter</button>
                            <a href="{{ route('admin.mylar-bag-production-report.export-csv', request()->query()) }}" class="btn btn-success">
                                <i class="voyager-download"></i> Export CSV
                            </a>
                        </form>

                        <div class="row" style="margin-bottom: 20px;">
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; font-size: 22px;">{{ number_format($summary['total_orders']) }}</h2>
                                        <small class="text-muted">Orders</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; font-size: 22px;">{{ number_format($summary['total_qty']) }}</h2>
                                        <small class="text-muted">Total Qty</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; font-size: 22px;">${{ number_format($summary['total_sale'], 2) }}</h2>
                                        <small class="text-muted">Total Sale Price</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; font-size: 22px;">${{ number_format($summary['total_product_cost'], 4) }}</h2>
                                        <small class="text-muted">Total Product Cost</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; font-size: 22px;">${{ number_format($summary['total_shipment'], 2) }}</h2>
                                        <small class="text-muted">Shipment Total</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; font-size: 22px;">${{ number_format($summary['total_cost_price'], 4) }}</h2>
                                        <small class="text-muted">Total Cost Amount</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead>
                                <tr>
                                    <th>Order No</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Shape</th>
                                    <th>Size</th>
                                    <th>Zipper</th>
                                    <th class="text-right">SKU</th>
                                    <th class="text-right">Qty</th>
                                    <th>Corner</th>
                                    <th>Spot UV / 3D Raised UV</th>
                                    <th>NFC</th>
                                    <th>Finish</th>
                                    <th>Custom Shape</th>
                                    <th class="text-right">Sale Price</th>
                                    <th class="text-right">Product Cost Price</th>
                                    <th class="text-right">Shipment / Unit</th>
                                    <th class="text-right">Total Cost Price</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($rows as $row)
                                    <tr>
                                        <td>{{ $row['order_no'] ?? $row['order_ref'] }}</td>
                                        <td>{{ $row['job_date'] }}</td>
                                        <td>{{ $row['customer'] }}</td>
                                        <td>{{ $row['shape'] }}</td>
                                        <td>{{ $row['size'] }}</td>
                                        <td>{{ $row['zipper'] ?: '—' }}</td>
                                        <td class="text-right">{{ $row['sku'] !== null ? number_format($row['sku']) : '—' }}</td>
                                        <td class="text-right">{{ $row['qty'] !== null ? number_format($row['qty']) : '—' }}</td>
                                        <td>{{ $row['corner'] ?: '—' }}</td>
                                        <td>{{ $row['spot_or_raised_uv'] ?? 'No' }}</td>
                                        <td>{{ $row['nfc'] ?? 'No' }}</td>
                                        <td>{{ $row['finish_type'] ?: '—' }}</td>
                                        <td>{{ $row['custom_shape'] ?? 'No' }}</td>
                                        <td class="text-right">{{ $row['sale_price'] !== null ? number_format($row['sale_price'], 4) : '—' }}</td>
                                        <td class="text-right">{{ ($row['product_cost_price'] ?? $row['cost_price']) !== null ? number_format($row['product_cost_price'] ?? $row['cost_price'], 4) : '—' }}</td>
                                        <td class="text-right">{{ $row['shipment'] !== null ? number_format($row['shipment'], 6) : '—' }}</td>
                                        <td class="text-right">{{ $row['total_cost_price'] !== null ? number_format($row['total_cost_price'], 6) : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="17" class="text-center text-muted">No mylar bags sent to production for this period.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                                @if($rows->isNotEmpty())
                                    <tfoot>
                                    <tr style="font-weight: 700; background: #f5f5f5;">
                                        <td colspan="7">TOTAL</td>
                                        <td class="text-right">{{ number_format($summary['total_qty']) }}</td>
                                        <td colspan="6"></td>
                                        <td></td>
                                        <td></td>
                                        <td class="text-right">${{ number_format($summary['total_cost_price'], 4) }}</td>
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
