@extends('voyager::master')
@php  @$UsShipmentTracking=App\Models\UsShipmentTracking::first(); @endphp
@can('read',$UsShipmentTracking)

@section('css')
    <style>
        .new_item_error{
            border-color: red!important;
        }
        .filter {
            position: relative;
            width: 195px;
            height: 30px;
            border-radius: 5px;
            outline: none;
            padding: 5px;
            border: 1px solid lightblue;
        }

        .placeholder {
            position: absolute;
            left: 20px;
            top: 0px;
            background-color: white;
            padding: 0 20px;
        }

        .filter:focus ~ .placeholder,
        .filter:valid ~ .placeholder {
            display: none;
        }
        .changeInput {
            border: 1px inset #ccc;
        }
        .changeInput input {
            border: 0;
        }
        .color{
            color: red;
        }
        output {
            width: 100%;
            height: 34px;
            padding: 6px 12px;
            border: 1px solid;
            border-radius: 4px;
        }
        label{
            color: black;
        }
        .chk{
            width: 12%;
        }
        .panel-body .select2-selection {
            border: 1px solid black;
        }
        .form-control {
            color: #76838f;
            background-color: #fff;
            background-image: none;
            border: 1px solid black;
            border-radius: 0px;
        }
        .btn_set{
            margin-top: 25%;
            font-size: 12px;
            padding: 6px 7px 6px 7px;
        }
        #errmsg
        {
            color: red;
            position: absolute;
        }
        input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type="number"] {
            -moz-appearance: textfield;
        }
        .qtyss{
            color: green;
        }
        .delivered-status {
            color: green;
            font-weight: bolder;
        }
        .transit-status {
            color: orange;
            font-weight: bolder;
        }
        .error-status {
            color: red;
            font-weight: bolder;
        }
    </style>
@stop

@section('page_header')
    <p class="page-title">
        <i class=""></i>
        ODFL Shipment Detail
    </p>

    <a href="{{url('admin/us-shipment-tracking')}}" class="btn btn-warning customBtn">
        <span class="voyager-list"></span>&nbsp;
        {{ __('voyager::generic.return_to_list') }}
    </a>

@stop

@section('content')

@php
    $statusCode = $result['status'] ?? 0;
    $packageCount = $result['package_count'] ?? 1;
@endphp

<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"></button>
            <h3 class="modal-title alert alert-info" style="margin-bottom: 0px;font-weight: bold">
                ODFL Tracking Number: {{$tracking_number}}
            </h3>
        </div>
        <div class="modal-body" style="padding-top: 0px">
            {{csrf_field()}}

            <div class="row">
                <div class="col-md-6">
                    <h4 style="color: black !important;font-weight: bold"><u>Customer Details</u></h4>
                    <h5>Customer Name : <span>{{@$us->customer_name}}</span></h5>
                    <h5>Invoice No: <span>{{@$us->inv_ref}}</span></h5>
                    <h5>Reference : <span>{{@$us->refrence}}</span></h5>
                    <h5>Package Count : <span>{{$packageCount}}</span></h5>
                    <h5>Weight : <span>{{@$result['weight']['value']}} {{@$result['weight']['unit']}}</span></h5>
                </div>
                <div class="col-md-6">
                    <h4 style="color: black !important;font-weight: bold"><u>Delivery Details</u></h4>
                    <h5>Destination : <span>
                        {{@$result['destination']['city']}}, 
                        {{@$result['destination']['state']}} 
                        {{@$result['destination']['zipCode']}}
                    </span></h5>
                    <h5>Origin : <span>
                        {{@$result['origin']['city']}}, 
                        {{@$result['origin']['state']}} 
                        {{@$result['origin']['zipCode']}}
                    </span></h5>
                    <h5>Shipper : <span>
                        {{@$result['shipper']['city']}}, 
                        {{@$result['shipper']['state']}} 
                        {{@$result['shipper']['zipCode']}}
                    </span></h5>
                    <h5>Consignee : <span>
                        {{@$result['consignee']['city']}}, 
                        {{@$result['consignee']['state']}} 
                        {{@$result['consignee']['zipCode']}}
                    </span></h5>
                    <h5>Service Type : <span>{{@$result['service_type']}}</span></h5>
                    
                    @if($result['delivery_date'])
                        <h5>Delivery Date: <span>{{date('m-d-Y H:i', strtotime($result['delivery_date']))}}</span></h5>
                    @elseif($result['estimated_delivery'])
                        <h5>Estimated Delivery: <span>{{date('m-d-Y', strtotime($result['estimated_delivery']))}}</span></h5>
                    @endif

                    @if(@$result['appointment']['date'])
                        <h5>Appointment Date: <span>{{date('m-d-Y', strtotime($result['appointment']['date']))}}</span></h5>
                        <h5>Appointment Status: <span>{{@$result['appointment']['status']}}</span></h5>
                        @if(@$result['appointment']['begin_time'] && @$result['appointment']['end_time'])
                            <h5>Appointment Time: <span>{{date('H:i', strtotime($result['appointment']['begin_time']))}} - {{date('H:i', strtotime($result['appointment']['end_time']))}}</span></h5>
                        @endif
                    @endif

                    <h5>Status: <span class="
                        @if($statusCode == 3) delivered-status
                        @elseif($statusCode == -1) error-status
                        @else transit-status
                        @endif
                    ">
                        @if($statusCode == 3) 
                            Delivered
                        @elseif($statusCode == -1) 
                            Error/Exception
                        @else 
                            In Transit
                        @endif
                    </span></h5>
                    <h5>Latest Status: <span>{{@$result['status_description']}}</span></h5>
                </div>
            </div>

            <div id="accordion">
                <div class="card" style="margin-top: 20px;background: whitesmoke;box-shadow: 1px 0px 4px 0px;">
                    <div class="card-header" style="padding-left: 19px">
                        <div class="row">
                            <div class="col-md-12">
                                <h5>Tracking Number : <span>
                                    <a href="https://www.odfl.com/track-shipment?pro={{$tracking_number}}" target="_blank">
                                        {{$tracking_number}}
                                    </a>
                                </span></h5>
                                <h5>Service : <span>{{@$result['service_type']}}</span></h5>
                                <h5>Current Status : <span class="
                                    @if($statusCode == 3) delivered-status
                                    @elseif($statusCode == -1) error-status
                                    @else transit-status
                                    @endif
                                ">{{@$result['status_description']}}</span></h5>
                                
                                <button class="btn btn-link btn btn-info" 
                                        style="color: whitesmoke;margin-bottom: -10px;float: right;margin-right: 15px" 
                                        data-toggle="collapse" 
                                        data-target="#collapseEvents" 
                                        aria-expanded="true" 
                                        aria-controls="collapseEvents">
                                    View Tracking History
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="collapseEvents" class="collapse" aria-labelledby="headingEvents" data-parent="#accordion">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <h2>ODFL Shipment Tracking History</h2>

                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Date/Time</th>
                                                <th>Location</th>
                                                <th>Status</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if(isset($result['shipment_events']) && count($result['shipment_events']) > 0)
                                                @php
                                                    // Force latest event first so "DELIVERED" shows on top
                                                    $events = $result['shipment_events'];
                                                    usort($events, function ($a, $b) {
                                                        $dateA = isset($a['date']) && $a['date'] ? strtotime($a['date']) : 0;
                                                        $dateB = isset($b['date']) && $b['date'] ? strtotime($b['date']) : 0;
                                                        return $dateB <=> $dateA;
                                                    });
                                                @endphp
                                                @foreach($events as $index => $event)
                                                    <tr>
                                                        <td>{{$index + 1}}</td>
                                                        <td>
                                                            @if($event['date'])
                                                                {{date('m-d-Y H:i', strtotime($event['date']))}}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if(@$event['location']['city'] || @$event['location']['state'])
                                                                {{@$event['location']['city']}}, 
                                                                {{@$event['location']['state']}} 
                                                                {{@$event['location']['zipCode']}}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>{{@$event['status']}}</td>
                                                        <td>{{@$event['description']}}</td>
                                                    </tr>
                                                @endforeach
                                            @else
                                                <tr>
                                                    <td colspan="5" class="text-center">No tracking events available</td>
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

            <div class="modal-footer">
                <a href="{{url('admin/us-shipment-tracking')}}" class="btn btn-default">Close</a>
            </div>
        </div>
    </div>
</div>

@stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script>
        // Auto-expand tracking history on page load
        $(document).ready(function() {
            $('#collapseEvents').collapse('show');
        });
    </script>
@stop

