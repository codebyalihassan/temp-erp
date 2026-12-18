@extends('voyager::master')
@php  @$UsShipmentTracking=App\Models\UsShipmentTracking::first(); @endphp
@can('read',$UsShipmentTracking)

@section('css')


    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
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
            border-radius: 4px;}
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
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Shipment Detail
    </p>

    <a href="{{url('admin/us-shipment-tracking')}}" class="btn btn-warning customBtn">
        <span class="voyager-list"></span>&nbsp;
        {{ __('voyager::generic.return_to_list') }}
    </a>

@stop

@section('content')
        <div class="modal-dialog  modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        </button>
                    <h3 class="modal-title alert alert-info" style="margin-bottom: 0px;font-weight: bold">Tracking Number: {{$tracking_number}} </h3>
                </div>
                <div class="modal-body" style="padding-top: 0px">

                        <input type="hidden" name="id" id="id" value="">
                        <div class="row">
                            <div class="col-md-6">
                                <h4 style="color: black !important;font-weight: bold"><u>Customer Details</u></h4>
                                <h5>Customer Name : <span id="total_pices">{{@$us->customer_name}}</span></h5>
                                <h5>Invoice No: <span id="total_pices">{{@$us->inv_ref}}</span></h5>
                                <h5>Reference : <span id="total_pices">{{@$us->refrence}}</span></h5>
                                <h5>Total Packages : <span id="total_pices">{{$data['details']['totalNumberOfPieces']}}</span></h5>


                            </div>
                            <div class="col-md-6">
                                {{--                            @dd($data->Shipment->ShipmentAddress->Address->StateProvinceCode)--}}
                                <h4 style="color: black !important;font-weight: bold"><u>Delivery Details</u></h4>
                                <h5>Delivery Address : <span id="status_address">{{$data['destination']['address']['addressLocality']}}</span></h5>
{{--                                <h5>Total Weight : <span id="status"></span>{{@$resp->total_weight}} </h5>--}}
                                <h5>Service Type : <span id="status_desp" class="text-capitalize"> {{$data['service']}} </span></h5>
{{--                                <h5>Pick up Date : <span id="status_remark">{{$resp->pick_up_date}}</span></h5>--}}
{{--                                <h5>@if(count($resp->Shipment->Package)==$x) Delivery Date: <span id="status_remark">{{$resp->Shipment->Package[0]->timestamp}} @else Expected Delivery Date: <span id="status_remark"> {{@$resp->exp_date}}  @endif </span></h5>--}}
                                <h5>Status: <span id="status_remark" class="text-capitalize">{{@$data['status']['status']}}</span></h5>
                            </div>

                        </div>



                        <div class="card" style="margin-top: 20px;background: whitesmoke;box-shadow: 1px 0px 4px 0px;">
                            <div class="card-header" id="heading" style="padding-left: 19px">
                                <div class="row">
                                    <div class="col-md-12">
                                        <h5 >Tracking Number : <span id="status_address"><a href="{{asset('https://www.dhl.com/pk-en/home/tracking/tracking-express.html?submit=1&tracking-id='.$tracking_number)}}" target="_blank">{{$tracking_number}}</a></span></h5>


{{--                                        <h5>Total Weight : <span id="status"></span>{{@$dt->total_weight}}</h5>--}}

                                        <h5> Date : <span id="status_remark">{{$data['status']['timestamp']}}</span></h5>
                                        @if(@$data['status']['status'])
                                        @if(@$data['status']['status']=='delivered')
                                            <h5>Status : <span id="status_remark" style="color: green;font-weight: bolder">{{'Delivered'}}</span></h5>
                                        @else
                                            <h5>Status : <span id="status_remark" style="color: red;font-weight: bolder">{{'Transit'}}</span></h5>

                                        @endif
                                        @else
                                            <h5>Status : <span id="status_remark" style="color: red;font-weight: bolder">{{ $data['status']['description']}}</span></h5>

                                           @endif
                                        <button class="btn btn-link btn btn-info" style="color: whitesmoke;margin-bottom: -10px;float: right;margin-right: 15px" data-toggle="collapse" data-target="#collapse" aria-expanded="true" aria-controls="collapseOne">
                                            View Detail</button>
                                    </div>

                                </div>
                            </div>

                            <div id="collapse" class="collapse " aria-labelledby="heading" data-parent="#accordion">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <h2>Shipment Tracking History</h2>

                                            <table class="table table-bordered" >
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
                                                @foreach($data['events'] as $key=>$dt)                                    <tr>
                                                    <td>{{$key}}</td>
                                                    <td>{{$dt['location']['address']['addressLocality']}}</td>
                                                    <td>{{$dt['description']}}</td>
                                                    <td>{{$dt['timestamp']}}</td>
                                                    <td>@if(@$dt['pieceIds']){{count($dt['pieceIds'])}}@endif</td>
                                                </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                </div>

                            </div>
                        </div>








                        <div class="modal-footer">

                        </div>
                    </form>
                </div>

            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>




@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>


        $(".sas").click(function() {
            alert('as')
            $(this).closest('div').find('.as').toggle();
        });
    </script>

@stop
