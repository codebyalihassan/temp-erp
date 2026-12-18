@extends('voyager::master')
@php  $jobcardss=App\Models\UsShipmentTracking::first(); @endphp
@can('add',$jobcardss)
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

    {{--@dd('as');--}}

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add  SHIPMENT DETAIL
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-2"></div>
                <div class="col-md-8">

                    <div class="panel panel-bordered" >
                        <!-- form start -->
                        <form action="{{url('admin/us-shipment-tracking')}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            <div class="panel-body " >
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style="">Shipment Info</legend>
                                <div class="form-group  col-md-6" >

                                    <label class="control-label" for="name">Select Shipment Type</label>


                                    <select class="form-control select2 type" required name="type" >
                                        <option readonly value="">Select One</option>
                                        <option data-id="10" value="dhl">DHL Shipment Tracking</option>
                                        <option data-id="18" value="ups">UPS Shipment Tracking</option>
                                    </select>

                                </div>
{{--                                @dd('as');--}}

                                <div class="form-group  col-md-6" >

                                    <label class="control-label" for="name">Customer Name</label>
                                    <input type="hidden" value="multiple" name="check">

                                    {{--                                @dd($customer[0]->packing_list)--}}

                                    <select class="form-control select2 customer" required name="cname" disabled>
                                        <option readonly value="">Select One</option>

                                        @foreach($customer as $cust)
                                            <option value="{{$cust->id}}" @if($cust->id==$custid) selected @endif >{{$cust->company_name}}</option>
                                        @endforeach
                                    </select>

                                </div>

                                <input type="hidden" name="cname" value="{{$custid}}">

                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 1 #:<span class="color">*</span></label>

                                        <input  type="text" required id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>         <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 2 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>         <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 3 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>         <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 4 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 5 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>         <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 6 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>         <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 7 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>         <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 8 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>         <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 9 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 10 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div> <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 10 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div> <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 11 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div> <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 12 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div> <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 13 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 14 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Tracking 15 #:<span class="color">*</span></label>

                                        <input  type="text"  id="track"  class="form-control" name="tracking_number[]">
                                    </div>
                                </div>


                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Refrence:  (Optional)</label>
                                        <input  type="text"   class="form-control" name="refrence">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Expected Delivery Date <input type="checkbox" value="1" name="exp_date_check"></label>
                                        <input  type="date"   class="form-control" name="exp_date">

                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Packing List No.:<span class="color">*</span></label>
                                        <input type="text" value="{{$packing_ref}}" class="form-control" readonly>
                                        <input type="hidden" name="packing_id"  value="{{$id}}">
                                    </div>
                                </div>



                                <div class="col-md-12">
                                    <button id="save" type="submit" class="btn btn-primary save">{{ __('Generate') }}</button>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
{{--@dd('as');--}}

@section('javascript')


@stop
