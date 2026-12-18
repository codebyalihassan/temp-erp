@extends('voyager::master')
@php  @$UsShipmentTracking=App\Models\UsShipmentTracking::first(); @endphp
@can('read',$UsShipmentTracking)

@section('css')


    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        /*#headingTwo {*/
        /*    border: 1px solid;*/
        /*    padding: 10px;*/
        /*    box-shadow: 5px 10px;*/
        /*}*/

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

{{--    @dd($resp)--}}
@php
$x=$resp->Shipment->deliver_count;
    $total=$resp->Shipment->totalpackage;
$pending=$resp->Shipment->pending;
@endphp

{{--    @dd($x);--}}
        <div class="modal-dialog  modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                </button>

                <h3 class="modal-title alert alert-info" style="margin-bottom: 0px;font-weight: bold">Shipment Reference: @if(is_array(@$resp->Shipment->ReferenceNumber))  {{@$resp->Shipment->ReferenceNumber[1]->Value}} @else {{@$resp->Shipment->ReferenceNumber->Value}} @endif</h3>
            </div>
            <div class="modal-body" style="padding-top: 0px">
                    {{csrf_field()}}

                    <input type="hidden" name="id" id="id" value="">


                    <div class="row">
                        <div class="col-md-6">
                            <h4 style="color: black !important;font-weight: bold"><u>Customer Details</u></h4>
                            <h5>Customer Name : <span id="total_pices">{{@$us->customer_name}}</span></h5>
                            <h5>Invoice No: <span id="total_pices">{{@$us->inv_ref}}</span></h5>
                            <h5>Reference : <span id="total_pices">{{@$us->refrence}}</span></h5>
                            <h5>Total Packages : <span id="total_pices">{{$total}}</span></h5>
                            <h5>Pending Packages : <span id="total_pices">{{$pending}}</span></h5>

                        </div>
                        <div class="col-md-6">
{{--                            @dd($data->Shipment->ShipmentAddress->Address->StateProvinceCode)--}}
                            <h4 style="color: black !important;font-weight: bold"><u>Delivery Details</u></h4>
                            <h5>Delivery Address : <span id="status_address">{{@$resp->delivery_address}}</span></h5>
                            <h5>Total Weight : <span id="status"></span>{{@$resp->total_weight}} </h5>
                            <h5>Service Type : <span id="status_desp">{{@$resp->description}}</span></h5>
                            <h5>Pick up Date : <span id="status_remark">{{$resp->pick_up_date}}</span></h5>
                            <h5>@if(count($resp->Shipment->Package)==$x) Delivery Date: <span id="status_remark">{{$resp->Shipment->Package[0]->timestamp}} @else Expected Delivery Date: <span id="status_remark"> {{@$resp->exp_date}}  @endif </span></h5>
                            <h5>Status: <span id="status_remark">@if(count($resp->Shipment->Package)==$x) Delivered @elseif($x==0)  In Transit @else Partially Delivered @endif</span></h5>
                        </div>

                    </div>


                <div id="accordion">

                @foreach($resp->Shipment->Package as $key=>$dt)


                    <div class="card" style="margin-top: 20px;background: whitesmoke;box-shadow: 1px 0px 4px 0px;
">
                        <div class="card-header" id="heading{{$key}}" style="padding-left: 19px">
                            <div class="row">
                                <div class="col-md-12">
                                    {{--                            @dd($data->Shipment->ShipmentAddress->Address->StateProvinceCode)--}}
                                    <h5 >Tracking Number : <span id="status_address"><a href="{{asset('https://wwwapps.ups.com/WebTracking/track?track=yes&trackNums='.@$dt->TrackingNumber.'&loc=en_pk&requester=ST/trackdetails')}}" target="_blank">{{@$dt->TrackingNumber}}</a></span></h5>


                                    <h5>Total Weight : <span id="status"></span>{{@$dt->total_weight}}</h5>

                                    <h5> Date : <span id="status_remark">@if(@$dt->timestamp){{$dt->timestamp}} @endif</span></h5>
                                    @if($dt->description=='Delivered')
                                    <h5>Status : <span id="status_remark" style="color: green;font-weight: bolder">{{@$dt->description}}</span></h5>
                                    @else
                                        <h5>Status : <span id="status_remark" style="color: red;font-weight: bolder">{{@$dt->description}}</span></h5>

                                    @endif
                                    <button class="btn btn-link btn btn-info" style="color: whitesmoke;margin-bottom: -10px;float: right;margin-right: 15px" data-toggle="collapse" data-target="#collapse{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                        View Detail</button>
                                </div>
                                {{--                        <div class="col-md-6">--}}
                                {{--                            <h4><u>Material Detail</u></h4>--}}
                                {{--                            <h5>TotalNumberOfPieces : <span id="total_pices">{{@$data['details']['totalNumberOfPieces']}}</span></h5>--}}

                                {{--                        </div>--}}
                            </div>
                        </div>

                        <div id="collapse{{$key}}" class="collapse " aria-labelledby="heading{{$key}}" data-parent="#accordion">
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
                                            {{--                                    @dd(@$data)--}}
                                            @foreach(@$dt->Activity as $key11=>$detail)
                                                {{--                                    @dd($detail)--}}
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

                        </div>
                    </div>




                    @endforeach


</div>
{{--                @foreach($resp->Shipment->Package as $key=>$dt)--}}
{{--                <div class="modal-header sas" >--}}
{{--                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">--}}
{{--                    </button>--}}
{{--                    <h2 class="modal-title alert alert-success" ><center>PACKAGE # {{$key+1}}</center> </h2>--}}
{{--                </div>--}}
{{--                    <div class="as">--}}

{{--                    <div class="row">--}}
{{--                        <div class="col-md-12">--}}
{{--                            --}}{{--                            @dd($data->Shipment->ShipmentAddress->Address->StateProvinceCode)--}}
{{--                            <h4><u>Delivery Details</u></h4>--}}
{{--                            <h5>Tracking Number : <span id="status_address">{{@$dt->TrackingNumber}}</span></h5>--}}

{{--                            <h5>Delivery Address : <span id="status_address">{{@$dt->Activity[0]->ActivityLocation->Address->PostalCode}} {{@$dt->Activity[0]->ActivityLocation->Address->StateProvinceCode}} {{@$dt->Activity[0]->ActivityLocation->Address->City}} ,{{@$dt->Activity[0]->ActivityLocation->Address->CountryCode}}</span></h5>--}}
{{--                            <h5>Total Weight : <span id="status"></span>{{@$dt->PackageWeight->Weight}} {{@$dt->PackageWeight->UnitOfMeasurement->Code}}</h5>--}}
{{--                            <h5>Description : <span id="status_desp">{{@$dt->Activity[0]->ActivityLocation->Description}}</span></h5>--}}
{{--                            @php--}}
{{--                            $date=date('m-d-Y',strtotime($dt->Activity[0]->Date));--}}
{{--                            $time=date('H:i:s',strtotime($dt->Activity[0]->Time));--}}

{{--                            @endphp--}}

{{--                            <h5> Date : <span id="status_remark">@if(@$dt->Activity[0]->Date){{$date}} {{$time}}@endif</span></h5>--}}
{{--                            <h5>Status : <span id="status_remark">{{@$dt->Activity[0]->Status->Description}}</span></h5>--}}

{{--                        </div>--}}
{{--                        --}}{{--                        <div class="col-md-6">--}}
{{--                        --}}{{--                            <h4><u>Material Detail</u></h4>--}}
{{--                        --}}{{--                            <h5>TotalNumberOfPieces : <span id="total_pices">{{@$data['details']['totalNumberOfPieces']}}</span></h5>--}}

{{--                        --}}{{--                        </div>--}}
{{--                    </div>--}}


{{--                    <div class="row">--}}
{{--                        <div class="col-md-12">--}}
{{--                            <h2>Shipment Tracking History</h2>--}}

{{--                            <table class="table table-bordered" >--}}
{{--                                <thead>--}}
{{--                                <tr>--}}
{{--                                    <th>#</th>--}}
{{--                                    <th>Address</th>--}}
{{--                                    <th>Description</th>--}}
{{--                                    <th>Time</th>--}}
{{--                                    <th>Pieces</th>--}}
{{--                                </tr>--}}
{{--                                </thead>--}}
{{--                                <tbody id="acc_table">--}}
{{--                                --}}{{--                                    @dd(@$data)--}}
{{--                                @foreach(@$dt->Activity as $key11=>$detail)--}}
{{--                                    @dd($detail)--}}
{{--                                    <tr>--}}
{{--                                    <td>{{$key11+1}}</td>--}}
{{--                                    <td>{{@$detail->ActivityLocation->Address->City}},{{@$detail->ActivityLocation->Address->CountryCode}}</td>--}}
{{--                                <td>{{@$detail->Status->Description}}</td>--}}
{{--                                        @php--}}
{{--                                            $date=date('m-d-Y',strtotime($detail->Date));--}}
{{--                                            $time=date('H:i:s',strtotime($detail->Time));--}}

{{--                                        @endphp--}}

{{--                                        <td>{{$date}} {{$time}}</td>--}}
{{--                                <td></td>--}}
{{--                                </tr>--}}
{{--                                @endforeach--}}
{{--                                </tbody>--}}
{{--                            </table>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                    </div>--}}

{{--                @endforeach--}}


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
