@extends('voyager::master')

@section('page_title', 'Blister Double Tap Report')
@section('page_header')
    <div class="row" style="padding-bottom: 0px">
        <div class="col-md-7" style="margin-bottom: 0px">
            <p class="page-title">
                <i class="voyager-bar-chart"></i>
                Blister Double Tap Report
            </p>
        </div>
        <div class="col-md-5" style="margin-bottom: 0px; text-align: right;">
            <a href="{{ url('admin/blister-double-tap-report/export-sales-rep-customer-csv') }}" class="btn btn-success" style="margin-right: 8px;">
                <i class="voyager-download"></i> Export Sales Rep/Customer CSV
            </a>
            <a href="{{ url('admin/blister-double-tap-report/export-pdf') }}" class="btn btn-primary" target="_blank">
                <i class="voyager-file-text"></i> Export to PDF
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="page-content browse container-fluid">
            @if(empty($reportData))
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <i class="voyager-info-circled"></i> No data found for Blister Double Tap Report.
                        </div>
                    </div>
                </div>
            @else
                @foreach($reportData as $month => $sizes)
                    @php
                        $monthFormatted = date('F Y', strtotime($month . '-01'));
                        $monthTotal = 0;
                        $monthOrderCount = 0;
                    @endphp
                    <div class="row" style="margin-bottom: 30px;">
                        <div class="col-md-12">
                            <div class="panel panel-bordered">
                                <div class="panel-heading" style="background-color: #007cba; color: white; padding: 15px;">
                                    <h3 style="margin: 0; font-weight: bold;">
                                        <i class="voyager-calendar"></i> {{ $monthFormatted }}
                                    </h3>
                                </div>
                                <div class="panel-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover month-table" style="width: 100%; margin-bottom: 0;">
                                            <thead>
                                                <tr style="background-color: #f0f0f0;">
                                                    <th style="text-align: center; font-weight: bold; padding: 12px;">Size</th>
                                                    <th style="text-align: center; font-weight: bold; padding: 12px;">No. of Orders</th>
                                                    <th style="text-align: center; font-weight: bold; padding: 12px;">Qty</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $sortedSizes = collect($sizes)->sortKeys();
                                                @endphp
                                                @foreach($sortedSizes as $size => $data)
                                                    @php
                                                        $qty = $data['total'] ?? 0;
                                                        $orderCount = $data['count'] ?? 0;
                                                        $monthTotal += $qty;
                                                        $monthOrderCount += $orderCount;
                                                    @endphp
                                                    <tr>
                                                        <td style="text-align: center; padding: 10px; font-weight: 500;">
                                                            {{ $size }}
                                                        </td>
                                                        <td style="text-align: center; padding: 10px;">
                                                            <span style="font-weight: 600; color: #007cba;">{{ number_format($orderCount) }}</span>
                                                        </td>
                                                        <td style="text-align: center; padding: 10px;">
                                                            <span style="font-weight: 600; color: #28a745;">{{ number_format($qty) }}</span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                <tr style="background-color: #e8f4f8; font-weight: bold;">
                                                    <td style="text-align: center; padding: 12px;">
                                                        <strong>Total</strong>
                                                    </td>
                                                    <td style="text-align: center; padding: 12px;">
                                                        <strong>{{ number_format($monthOrderCount) }}</strong>
                                                    </td>
                                                    <td style="text-align: center; padding: 12px;">
                                                        <strong style="color: #28a745;">{{ number_format($monthTotal) }}</strong>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="row" style="margin-bottom: 30px;">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-heading" style="background-color: #28a745; color: white; padding: 15px;">
                                <h3 style="margin: 0; font-weight: bold;">
                                    <i class="voyager-group"></i> Sales Rep / Customer Production Summary
                                </h3>
                            </div>
                            <div class="panel-body">
                                @if(empty($salesRepCustomerData))
                                    <div class="alert alert-info" style="margin-bottom: 0;">
                                        <i class="voyager-info-circled"></i> No production data found for sales rep and customer summary.
                                    </div>
                                @else
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover month-table" style="width: 100%; margin-bottom: 0;">
                                            <thead>
                                            <tr style="background-color: #f0f0f0;">
                                                <th style="text-align: center; font-weight: bold; padding: 12px;">Sales Rep</th>
                                                <th style="text-align: center; font-weight: bold; padding: 12px;">Customer</th>
                                                <th style="text-align: center; font-weight: bold; padding: 12px;">Orders in Production</th>
                                                <th style="text-align: center; font-weight: bold; padding: 12px;">Total Qty</th>
                                                <th style="text-align: center; font-weight: bold; padding: 12px;">Order Detail</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @php
                                                $summaryTotalOrders = 0;
                                                $summaryTotalQty = 0;
                                            @endphp
                                            @foreach($salesRepCustomerData as $summaryRow)
                                                @php
                                                    $summaryTotalOrders += $summaryRow['orders_count'];
                                                    $summaryTotalQty += $summaryRow['total_qty'];
                                                    $rowId = 'orders-' . $loop->index;
                                                @endphp
                                                <tr>
                                                    <td style="text-align: center; padding: 10px;">{{ $summaryRow['sale_rep'] }}</td>
                                                    <td style="text-align: center; padding: 10px;">{{ $summaryRow['customer'] }}</td>
                                                    <td style="text-align: center; padding: 10px;">
                                                        <span style="font-weight: 600; color: #007cba;">{{ number_format($summaryRow['orders_count']) }}</span>
                                                    </td>
                                                    <td style="text-align: center; padding: 10px;">
                                                        <span style="font-weight: 600; color: #28a745;">{{ number_format($summaryRow['total_qty']) }}</span>
                                                    </td>
                                                    <td style="text-align: center; padding: 10px;">
                                                        <button class="btn btn-xs btn-default" type="button"
                                                            onclick="var el=document.getElementById('{{ $rowId }}');el.style.display=el.style.display==='none'?'table-row':'none'">
                                                            <i class="fa fa-list"></i> View
                                                        </button>
                                                    </td>
                                                </tr>
                                                <tr id="{{ $rowId }}" style="display:none;background:#f9f9f9">
                                                    <td colspan="5" style="padding:0">
                                                        <table class="table table-condensed" style="margin:0;font-size:12px">
                                                            <thead>
                                                                <tr style="background:#e8e8e8">
                                                                    <th style="padding:6px 10px">#</th>
                                                                    <th style="padding:6px 10px">Order Ref</th>
                                                                    <th style="padding:6px 10px">Job Name</th>
                                                                    <th style="padding:6px 10px">CT</th>
                                                                    <th style="padding:6px 10px">Size</th>
                                                                    <th style="padding:6px 10px">Date</th>
                                                                    <th style="padding:6px 10px;text-align:center">Qty</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($summaryRow['orders'] as $i => $ord)
                                                                <tr>
                                                                    <td style="padding:5px 10px">{{ $i + 1 }}</td>
                                                                    <td style="padding:5px 10px">{{ $ord['order_ref'] }}</td>
                                                                    <td style="padding:5px 10px">{{ $ord['job_name'] }}</td>
                                                                    <td style="padding:5px 10px;font-weight:600;color:#007cba">{{ $ord['ct'] }}</td>
                                                                    <td style="padding:5px 10px">{{ $ord['size'] }}</td>
                                                                    <td style="padding:5px 10px">{{ $ord['job_date'] }}</td>
                                                                    <td style="padding:5px 10px;text-align:center;font-weight:600;color:#28a745">{{ number_format($ord['qty']) }}</td>
                                                                </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            <tr style="background-color: #e8f4f8; font-weight: bold;">
                                                <td colspan="2" style="text-align: center; padding: 12px;">Total</td>
                                                <td style="text-align: center; padding: 12px;">{{ number_format($summaryTotalOrders) }}</td>
                                                <td style="text-align: center; padding: 12px;">{{ number_format($summaryTotalQty) }}</td>
                                                <td></td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('javascript')
    <script>
        $(document).ready(function() {});
    </script>
    <style>
        .month-table { margin-bottom: 0; }
        .month-table tbody tr:hover { background-color: #f5f5f5; }
        .month-table thead tr { background-color: #f0f0f0 !important; }
        .panel-heading h3 { font-size: 18px; }
        .panel { margin-bottom: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .panel-body { padding: 20px; }
    </style>
@stop
