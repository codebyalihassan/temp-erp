@extends('voyager::master')
@php @$UsShipmentTracking = App\Models\UsShipmentTracking::first(); @endphp
@can('read', $UsShipmentTracking)

@section('page_title', 'UPS Tracking Details')

@section('css')
    <style>
        .td-wrap {
            background: #fff;
            padding: 18px 20px 28px;
        }

        .td-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .td-title {
            margin: 0;
            font-size: 22px;
            font-weight: 700;
            color: #111;
        }

        .td-subtitle {
            margin: 6px 0 0;
            color: #555;
            font-size: 14px;
        }

        .td-meta {
            margin: 0 0 14px;
            font-size: 14px;
        }

        .td-meta strong {
            font-weight: 700;
        }

        .td-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }

        .td-table th,
        .td-table td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            vertical-align: top;
            font-size: 13px;
        }

        .td-table th {
            background: #f5f5f5;
            font-weight: 700;
            white-space: nowrap;
        }

        .td-table td:nth-child(1),
        .td-table th:nth-child(1) {
            width: 50px;
            text-align: center;
        }

        .td-table td:nth-child(2) {
            width: 26%;
        }

        .td-table td:nth-child(4) {
            width: 160px;
            white-space: nowrap;
        }

        .td-empty {
            padding: 24px;
            text-align: center;
            color: #777;
            border: 1px solid #ddd;
        }

        @media print {
            .app-container .navbar,
            .app-container .side-menu,
            .breadcrumb,
            .page-title,
            .td-actions,
            a[href]:after {
                display: none !important;
            }

            .td-wrap {
                padding: 0;
            }

            .td-table th,
            .td-table td {
                font-size: 11px;
                padding: 6px 8px;
            }
        }
    </style>
@stop

@section('page_header')
    <h1 class="page-title">
        <i class="voyager-truck"></i> UPS Tracking Details
    </h1>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="td-wrap">
            <div class="td-header">
                <div>
                    <h2 class="td-title">UPS Tracking Details</h2>
                    <p class="td-subtitle">
                        Complete shipment movement history
                        @if(count($events))
                            - {{ count($events) }} tracking event{{ count($events) === 1 ? '' : 's' }}
                        @endif
                    </p>
                </div>
                <div class="td-actions">
                    <a href="{{ url('admin/us-shipment-tracking') }}" class="btn btn-warning">Back</a>
                    <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
                </div>
            </div>

            <p class="td-meta">
                <strong>Tracking Number:</strong> {{ $tracking_number }}
            </p>

            @if(count($events))
                <div class="table-responsive">
                    <table class="td-table">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Address</th>
                            <th>Description</th>
                            <th>Time</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($events as $index => $event)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $event['address'] }}</td>
                                <td>{{ $event['description'] }}</td>
                                <td>{{ $event['time'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="td-empty">No tracking events found in stored data.</div>
            @endif
        </div>
    </div>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
