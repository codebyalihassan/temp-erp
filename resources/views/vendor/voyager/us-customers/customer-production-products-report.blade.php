@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-chart"></i>
                    Customer production — products per order
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    <strong>Job year {{ $reportYear }}</strong> only (<code>job_date</code>). Orders with <strong>new_status = 3</strong> (sent for production). Project price from invoice line (<code>invoice_details</code>). One product = same <strong>image_id</strong> + <strong>dimension</strong> (per SKU row, else order / order detail). SKU lines from <code>order_sku_names</code>.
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
                        <form method="get" action="{{ url('admin/customer-production-products-report') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">Customer ID</label>
                            <input type="number" name="customer_id" class="form-control mr-3" value="{{ $customerId }}" min="1" style="width: 120px;">
                            <label class="mr-2">Year</label>
                            <input type="number" name="year" class="form-control mr-3" value="{{ $reportYear }}" min="2000" max="2100" style="width: 100px;">
                            <label class="mr-3" style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="include_zero" value="1" {{ $includeZero ? 'checked' : '' }} style="margin-right: 4px;">
                                Include zero line total in price stats
                            </label>
                            <button type="submit" class="btn btn-primary">Load</button>
                            <a href="{{ url('admin/customer-production-products-report/export-csv') }}?customer_id={{ $customerId }}&year={{ $reportYear }}&include_zero={{ $includeZero ? '1' : '0' }}"
                               class="btn btn-success" style="margin-left: 10px;">
                                <i class="voyager-download"></i> Export CSV
                            </a>
                        </form>

                        @if ($customer)
                            <p>
                                <strong>{{ $customer->company_name ?? $customer->name }}</strong>
                                <span class="text-muted">(ID {{ $customer->id }})</span>
                            </p>
                        @else
                            <div class="alert alert-warning">No customer found for ID {{ $customerId }}.</div>
                        @endif

                        <div class="row" style="margin-top: 16px;">
                            <div class="col-md-12">
                                <div class="panel panel-default" style="margin-bottom: 16px; border-color: #dce4ec;">
                                    <div class="panel-heading" style="background: #f8fafc; border-bottom: 1px solid #dce4ec;">
                                        <strong><i class="voyager-pie-graph"></i> Summary</strong>
                                    </div>
                                    <div class="panel-body" style="padding: 14px 16px;">
                                        @php
                                            $avgUnitPrice = ($summary['total_qty'] > 0)
                                                ? $summary['sum_line_total'] / $summary['total_qty']
                                                : null;
                                        @endphp
                                        <div class="row text-center">
                                            <div class="col-xs-6 col-md-2">
                                                <div class="text-muted small" style="text-transform: uppercase;">Orders in production</div>
                                                <div style="font-size: 22px; font-weight: 600;">{{ $summary['order_count'] }}</div>
                                            </div>
                                            <div class="col-xs-6 col-md-2">
                                                <div class="text-muted small" style="text-transform: uppercase;">Total SKU lines</div>
                                                <div style="font-size: 22px; font-weight: 600;">{{ $summary['total_sku_lines'] }}</div>
                                            </div>
                                            <div class="col-xs-6 col-md-2">
                                                <div class="text-muted small" style="text-transform: uppercase;">Distinct products</div>
                                                <div style="font-size: 22px; font-weight: 600;">{{ $summary['total_unique_names_across_orders'] }}</div>
                                            </div>
                                            <div class="col-xs-4 col-md-2">
                                                <div class="text-muted small" style="text-transform: uppercase;">Σ Total Qty</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #1a6496;">{{ number_format($summary['total_qty']) }}</div>
                                            </div>
                                            <div class="col-xs-4 col-md-2">
                                                <div class="text-muted small" style="text-transform: uppercase;">Σ Line Total</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #276749;">{{ number_format($summary['sum_line_total'], 2) }}</div>
                                            </div>
                                            <div class="col-xs-4 col-md-2">
                                                <div class="text-muted small" style="text-transform: uppercase;">Avg Unit Price</div>
                                                <div style="font-size: 22px; font-weight: 600; color: #8a4d00;">
                                                    {{ $avgUnitPrice !== null ? number_format($avgUnitPrice, 4) : '—' }}
                                                </div>
                                                <div class="text-muted" style="font-size: 10px;">Line Total ÷ Qty</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel-body" style="padding-top: 0;">
                        <h4 style="margin-bottom: 12px;">By order</h4>
                        <div class="table-responsive" style="display: none">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Order ref</th>
                                        <th>Order ID</th>
                                        <th>Invoice</th>
                                        <th>Job date</th>
                                        <th>Job name</th>
                                        <th class="text-right">Unit price</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Line total</th>
                                        <th class="text-right">SKU lines</th>
                                        <th class="text-right">Unique products</th>
                                        <th>Products (grouped by img + dimension)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $r)
                                        <tr>
                                            <td>{{ $r['order_ref'] }}</td>
                                            <td>
                                                <a href="{{ url('admin/customer-orders-view/' . $r['order_id']) }}" target="_blank" rel="noopener">{{ $r['order_id'] }}</a>
                                            </td>
                                            <td>
                                                @if ($r['invoice_id'])
                                                    <a href="{{ url('admin/invoices/' . $r['invoice_id']) }}" target="_blank" rel="noopener"
                                                       style="white-space: nowrap;">
                                                        {{ $r['invoice_ref'] ?? $r['invoice_id'] }}
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>{{ $r['job_date'] ? \Carbon\Carbon::parse($r['job_date'])->toDateString() : '' }}</td>
                                            <td>{{ $r['job_name'] }}</td>
                                            <td class="text-right">
                                                @if ($r['unit_price'] !== null)
                                                    {{ number_format($r['unit_price'], 2) }}
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                @if ($r['unit_qty'] !== null)
                                                    {{ number_format($r['unit_qty']) }}
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                @if ($r['line_total'] !== null)
                                                    <strong>{{ number_format($r['line_total'], 2) }}</strong>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-right">{{ $r['sku_line_count'] }}</td>
                                            <td class="text-right">{{ $r['unique_product_count'] }}</td>
                                            <td style="max-width: 480px;">
                                                @if (count($r['product_groups']))
                                                    <div style="font-size: 12px;">
                                                        @foreach ($r['product_groups'] as $g)
                                                            <div style="margin-bottom: 10px; display: flex; align-items: flex-start; gap: 8px;">
                                                                @if (!empty($g['image_url']))
                                                                    <img src="{{ $g['image_url'] }}"
                                                                         alt="{{ $g['img_name'] ?? '' }}"
                                                                         style="width: 48px; height: 48px; object-fit: contain; border: 1px solid #e0e0e0; border-radius: 3px; flex-shrink: 0;"
                                                                         onerror="this.style.display='none'">
                                                                @endif
                                                                <div>
                                                                    @if (!empty($g['img_name']))
                                                                        <div style="font-weight: 600; font-size: 11px; color: #333; margin-bottom: 2px;">{{ $g['img_name'] }}</div>
                                                                    @endif
                                                                    <div class="text-muted" style="font-size: 11px; margin-bottom: 2px;">
                                                                        {{ $g['frequency_label'] }}
                                                                    </div>
                                                                    <ul class="list-unstyled" style="margin-bottom: 0;">
                                                                        @foreach ($g['lines'] as $p)
                                                                            <li>
                                                                                <strong>{{ $p['name'] }}</strong>
                                                                                @if ($p['qty'] !== null && $p['qty'] !== '')
                                                                                    <span class="text-muted">× {{ $p['qty'] }}</span>
                                                                                @endif
                                                                            </li>
                                                                        @endforeach
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="text-center text-muted">No production orders for this customer.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr style="background: #f8fafc; font-weight: 600;">
                                        <td colspan="5" class="text-right">Totals</td>
                                        <td class="text-right">
                                            {{ $avgUnitPrice !== null ? number_format($avgUnitPrice, 4) : '—' }}
                                        </td>
                                        <td class="text-right">{{ number_format($summary['total_qty']) }}</td>
                                        <td class="text-right">{{ number_format($summary['sum_line_total'], 2) }}</td>
                                        <td colspan="3"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        @if ($productFrequency->isNotEmpty())
                            <h4 style="margin: 24px 0 12px;">Unique products (grouped by img + dimension)</h4>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Image</th>
                                            <th>Product name</th>
                                            <th>Dimension</th>
                                            <th class="text-right" style="color:#276749;">Min Unit Price</th>
                                            <th class="text-right" style="color:#c0392b;">Max Unit Price</th>
                                            <th class="text-right">Avg Unit Price</th>
                                            <th class="text-right">Total Order</th>
                                            <th class="text-right">Total Qty</th>
                                            <th class="text-right">Total Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($productFrequency as $i => $freqRow)
                                            <tr>
                                                <td class="text-muted">{{ $i + 1 }}</td>
                                                <td style="width: 64px;">
                                                    @if (!empty($freqRow['image_url']))
                                                        <img src="{{ $freqRow['image_url'] }}"
                                                             alt="{{ $freqRow['img_name'] ?? '' }}"
                                                             style="width: 56px; height: 56px; object-fit: contain; border: 1px solid #e0e0e0; border-radius: 3px;"
                                                             onerror="this.style.display='none'">
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if (!empty($freqRow['img_name']))
                                                        <strong>{{ $freqRow['img_name'] }}</strong>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>{{ $freqRow['label'] }}</td>
                                                <td class="text-right" style="color:#276749;">
                                                    {{ $freqRow['min_price'] !== null ? number_format($freqRow['min_price'], 4) : '—' }}
                                                </td>
                                                <td class="text-right" style="color:#c0392b;">
                                                    {{ $freqRow['max_price'] !== null ? number_format($freqRow['max_price'], 4) : '—' }}
                                                </td>
                                                <td class="text-right">
                                                    @if ($freqRow['avg_price'] !== null)
                                                        <strong>{{ number_format($freqRow['avg_price'], 4) }}</strong>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-right">{{ $freqRow['orders'] }}</td>
                                                <td class="text-right">
                                                    {{ $freqRow['sum_qty'] !== null ? number_format($freqRow['sum_qty']) : '—' }}
                                                </td>
                                                <td class="text-right">
                                                    {{ $freqRow['sum_line'] !== null ? number_format($freqRow['sum_line'], 2) : '—' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                        <tr style="background: #f8fafc; font-weight: 600;">
                                            <td colspan="4"><strong>Total unique products: {{ $productFrequency->count() }}</strong></td>
                                            <td class="text-right" style="color:#276749;">
                                                @php $overallMin = $productFrequency->whereNotNull('min_price')->min('min_price'); @endphp
                                                <strong>{{ $overallMin !== null ? number_format($overallMin, 4) : '—' }}</strong>
                                            </td>
                                            <td class="text-right" style="color:#c0392b;">
                                                @php $overallMax = $productFrequency->whereNotNull('max_price')->max('max_price'); @endphp
                                                <strong>{{ $overallMax !== null ? number_format($overallMax, 4) : '—' }}</strong>
                                            </td>
                                            <td class="text-right">
                                                @if ($avgUnitPrice !== null)
                                                    <strong>{{ number_format($avgUnitPrice, 4) }}</strong>
                                                    <div class="text-muted" style="font-size: 10px; font-weight: normal;">Line Total ÷ Qty</div>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td></td>
                                            <td class="text-right"><strong>{{ number_format($summary['total_qty']) }}</strong></td>
                                            <td class="text-right"><strong>{{ number_format($summary['sum_line_total'], 2) }}</strong></td>
                                        </tr>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
