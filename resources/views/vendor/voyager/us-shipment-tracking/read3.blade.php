@extends('voyager::master')
@php  @$UsShipmentTracking=App\Models\UsShipmentTracking::first(); @endphp
@can('read',$UsShipmentTracking)

@section('css')
    <style>
        /* Screen layout: keep Voyager look, just cleaner spacing */
        .st-print-actions {
            margin: 10px 0 0;
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            align-items: center;
            flex-wrap: wrap;
        }

        .st-sheet {
            background: #fff;
        }

        .st-title {
            margin: 0;
            font-weight: 700;
        }

        .st-subtitle {
            margin: 6px 0 0;
            opacity: 0.9;
        }

        .st-section-title {
            margin: 0 0 8px 0;
            font-weight: 700;
            color: #000;
        }

        .st-kv h5 {
            margin: 0 0 6px 0;
            line-height: 1.35;
        }

        .st-kv span {
            font-weight: 600;
        }

        .st-card {
            margin-top: 14px;
            border: 1px solid #e5e5e5;
            border-radius: 4px;
            background: #fff;
        }

        .st-card-hd {
            padding: 12px 14px;
            border-bottom: 1px solid #eee;
            background: #fafafa;
        }

        .st-card-bd {
            padding: 12px 14px;
        }

        .st-muted {
            color: #333;
        }

        .st-status-delivered {
            color: #1e7e34;
            font-weight: 700;
        }

        .st-status-other {
            color: #c82333;
            font-weight: 700;
        }

        /* PRINT */
        @media print {
            @page {
                size: portrait;
                margin: 10mm;
            }

            html, body {
                height: auto !important;
            }

            body {
                font-size: 11px;
                line-height: 1.25;
                color: #000;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Hide Voyager UI */
            .app-container .navbar,
            .app-container .side-menu,
            .breadcrumb,
            .page-title,
            .st-print-actions,
            .modal-header button.close,
            .btn,
            a[href]:after {
                display: none !important;
            }

            /* Use full page width */
            .container-fluid,
            .page-content.browse.container-fluid {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }

            /* Remove modal styling constraints */
            .modal-dialog,
            .modal-content {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }

            .modal-header {
                padding: 0 0 6px 0 !important;
                border-bottom: 1px solid #ddd !important;
            }

            .modal-body {
                padding: 8px 0 0 0 !important;
            }

            .alert {
                padding: 8px 10px !important;
                margin: 0 !important;
                border: 1px solid #ddd !important;
            }

            .st-title {
                font-size: 14px !important;
                line-height: 1.2 !important;
            }

            .st-subtitle {
                margin-top: 4px !important;
                font-size: 11px !important;
            }

            .st-section-title {
                margin: 0 0 6px 0 !important;
                font-size: 12px !important;
            }

            .st-kv h5 {
                margin: 0 0 4px 0 !important;
                font-size: 11px !important;
            }

            .st-kv {
                margin-top: 6px !important;
                margin-bottom: 6px !important;
            }

            /* Customer + Delivery: keep two columns in one row when printing */
            .row.st-kv {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: nowrap !important;
                align-items: flex-start !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
            }

            .row.st-kv .col-md-6 {
                float: none !important;
                width: 50% !important;
                max-width: 50% !important;
                flex: 0 0 50% !important;
                box-sizing: border-box !important;
                padding-left: 8px !important;
                padding-right: 8px !important;
            }

            .row.st-kv .col-md-6:first-child {
                padding-left: 0 !important;
            }

            .row.st-kv .col-md-6:last-child {
                padding-right: 0 !important;
            }

            #accordion {
                margin-top: 4px !important;
            }

            /* Force collapses open for print (except tracking history — hidden below) */
            .collapse {
                display: block !important;
                height: auto !important;
                visibility: visible !important;
            }

            .st-card .collapse.st-print-hide {
                display: none !important;
                height: 0 !important;
                visibility: hidden !important;
                overflow: hidden !important;
            }

            .st-card {
                margin-top: 8px !important;
                /* Avoid huge blank gaps: allow cards to split if needed */
                page-break-inside: auto !important;
                break-inside: auto !important;
            }

            .st-card-hd,
            .st-card-bd {
                padding: 8px 10px !important;
            }

            .st-card-hd {
                page-break-after: avoid !important;
            }

            .st-card-hd h5 {
                margin: 0 0 4px 0 !important;
                font-size: 11px !important;
            }

            .st-card-bd h4 {
                margin: 0 0 8px 0 !important;
                font-size: 12px !important;
            }

            .table {
                margin-bottom: 0 !important;
            }

            .table > thead > tr > th,
            .table > tbody > tr > td {
                padding: 5px 6px !important;
                font-size: 10px !important;
                line-height: 1.2 !important;
            }

            /* Avoid giant empty footer spacing */
            .modal-footer {
                padding: 0 !important;
                margin: 0 !important;
                border: none !important;
                min-height: 0 !important;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }
    </style>
@stop

@section('page_header')
    <p class="page-title">
        Shipment Detail
    </p>

    <div class="st-print-actions">
        <a href="{{url('admin/us-shipment-tracking')}}" class="btn btn-warning customBtn">
            <span class="voyager-list"></span>&nbsp;
            {{ __('voyager::generic.return_to_list') }}
        </a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
    </div>
@stop

@section('content')
    @php
        $x = $resp->Shipment->deliver_count;
        $total = $resp->Shipment->totalpackage;
        $pending = $resp->Shipment->pending;
    @endphp

    <div class="page-content browse container-fluid st-sheet">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title alert alert-info st-title" style="margin-bottom: 0px;">
                        Shipment Reference:
                        @if(is_array(@$resp->Shipment->ReferenceNumber))
                            {{@$resp->Shipment->ReferenceNumber[1]->Value}}
                        @else
                            {{@$resp->Shipment->ReferenceNumber->Value}}
                        @endif
                    </h3>
                    <p class="st-subtitle st-muted" style="margin: 8px 0 0;">
                        Printed: {{ date('m-d-Y H:i') }}
                    </p>
                </div>

                <div class="modal-body" style="padding-top: 0px">
                    {{csrf_field()}}

                    <div class="row st-kv" style="margin-top: 6px;">
                        <div class="col-md-6">
                            <h4 class="st-section-title"><u>Customer Details</u></h4>
                            <h5>Customer Name : <span>{{@$us->customer_name}}</span></h5>
                            <h5>Invoice No: <span>{{@$us->inv_ref}}</span></h5>
                            <h5>Reference : <span>{{@$us->refrence}}</span></h5>
                            <h5>Total Packages : <span>{{$total}}</span></h5>
                            <h5>Pending Packages : <span>{{$pending}}</span></h5>
                        </div>
                        <div class="col-md-6">
                            <h4 class="st-section-title"><u>Delivery Details</u></h4>
                            <h5>Delivery Address : <span>{{@$resp->delivery_address}}</span></h5>
                            <h5>Total Weight : <span>{{@$resp->total_weight}}</span></h5>
                            <h5>Service Type : <span>{{@$resp->description}}</span></h5>
                            <h5>Pick up Date : <span>{{$resp->pick_up_date}}</span></h5>
                            <h5>
                                @if(count($resp->Shipment->Package)==$x)
                                    Delivery Date:
                                    <span>{{$resp->Shipment->Package[0]->timestamp}}</span>
                                @else
                                    Expected Delivery Date:
                                    <span>{{@$resp->exp_date}}</span>
                                @endif
                            </h5>
                            <h5>
                                Status:
                                <span>
                                    @if(count($resp->Shipment->Package)==$x)
                                        Delivered
                                    @elseif($x==0)
                                        In Transit
                                    @else
                                        Partially Delivered
                                    @endif
                                </span>
                            </h5>
                        </div>
                    </div>

                    <div id="accordion">
                        @foreach($resp->Shipment->Package as $key=>$dt)
                            <div class="st-card">
                                <div class="st-card-hd" id="heading{{$key}}">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <h5 style="margin: 0 0 6px 0;">
                                                Tracking Number :
                                                <span>
                                                    <a href="{{asset('https://wwwapps.ups.com/WebTracking/track?track=yes&trackNums='.@$dt->TrackingNumber.'&loc=en_pk&requester=ST/trackdetails')}}"
                                                       target="_blank">{{@$dt->TrackingNumber}}</a>
                                                </span>
                                            </h5>
                                            <h5 style="margin: 0 0 6px 0;">Total Weight : <span>{{@$dt->total_weight}}</span></h5>
                                            <h5 style="margin: 0 0 6px 0;">Date : <span>@if(@$dt->timestamp){{$dt->timestamp}} @endif</span></h5>

                                            @if($dt->description=='Delivered')
                                                <h5 style="margin: 0;">
                                                    Status :
                                                    <span class="st-status-delivered">{{@$dt->description}}</span>
                                                </h5>
                                            @else
                                                <h5 style="margin: 0;">
                                                    Status :
                                                    <span class="st-status-other">{{@$dt->description}}</span>
                                                </h5>
                                            @endif

                                            <div style="margin-top: 10px;">
                                                <button class="btn btn-info"
                                                        style="color: #fff;"
                                                        data-toggle="collapse"
                                                        data-target="#collapse{{$key}}"
                                                        aria-expanded="true"
                                                        aria-controls="collapse{{$key}}">
                                                    View Detail
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="collapse{{$key}}" class="collapse st-print-hide" aria-labelledby="heading{{$key}}" data-parent="#accordion">
                                    <div class="st-card-bd">
                                        <h4 style="margin: 0 0 10px 0; font-weight: 700;">Shipment Tracking History</h4>

                                        <table class="table table-bordered">
                                            <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Address</th>
                                                <th>Description</th>
                                                <th>Time</th>
                                                <th>Pieces</th>
                                            </tr>
                                            </thead>
                                            <tbody id="acc_table">
                                            @foreach(@$dt->Activity as $key11=>$detail)
                                                <tr>
                                                    <td>{{$key11+1}}</td>
                                                    <td>{{@$detail->full_address}}</td>
                                                    <td>{{@$detail->description}}</td>
                                                    <td>@if(@$detail->timestamp){{$detail->timestamp}} @endif</td>
                                                    <td></td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="modal-footer"></div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        // Print view: no data changes. Collapses are forced open via @media print.
    </script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

