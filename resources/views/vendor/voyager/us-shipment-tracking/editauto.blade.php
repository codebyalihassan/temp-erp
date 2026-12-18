@extends('voyager::master')
@php  $jobcardss=App\Models\UsShipmentTracking::first(); @endphp
@can('add', $jobcardss)

    @section('css')
        <style>
            .new_item_error {
                border-color: red !important;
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

            .filter:focus~.placeholder,
            .filter:valid~.placeholder {
                display: none;
            }

            .changeInput {
                border: 1px inset #ccc;
            }

            .changeInput input {
                border: 0;
            }

            .color {
                color: red;
            }

            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;
            }

            label {
                color: black;
            }

            .chk {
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

            .btn_set {
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px 6px 7px;
            }

            #errmsg {
                color: red;
                position: absolute;
            }

            input[type="number"]::-webkit-outer-spin-button,
            input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Edit SHIPMENT DETAIL
        </p>




        {!! showColorWingTag(@$packing->customer->company_id) !!}

    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-2"></div>
                <div class="col-md-8">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{ url('/admin/tracking/' . $packing->id . '/update') }}" method="POST"
                            enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->

                            {{ csrf_field() }}
                            <div class="panel-body ">
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style="">Shipment Info</legend>
                                <div class="form-group  col-md-6">

                                    <label class="control-label" for="name">Select Shipment Type</label>


                                    <select class="form-control select2 type" required name="type">
                                        <option readonly value="">Select One</option>
                                        <option data-id="10" value="dhl" @if (@$packing->us_shipment[0]->type == 'dhl') selected @endif>
                                            DHL Shipment Tracking</option>
                                        <option data-id="18" value="ups" @if (@$packing->us_shipment[0]->type == 'ups') selected @endif>
                                            UPS Shipment Tracking</option>
                                        <option data-id="18" value="fadex" @if (@$packing->us_shipment[0]->type == 'ups') selected @endif>
                                            Fadex Tracking</option>
                                        <option data-id="18" value="daylight"
                                            @if (@$packing->us_shipment[0]->type == 'daylight') selected @endif>DayLight Tracking</option>
                                        <option data-id="18" value="odfl" @if (@$packing->us_shipment[0]->type == 'ups') selected @endif>
                                            ODFL Tracking</option>
                                    </select>
                                </div>

                                <div class="form-group  col-md-6">

                                    <label class="control-label" for="name">Customer Name</label>
                                    <input type="hidden" value="multiple" name="check">


                                    <select class="form-control select2 customer" name="cname" disabled>
                                                <option value="{{ $packing->customer_id }}" selected>
                                                    {{ @$packing->customer->company_name }}
                                                </option>
                                    </select>

                                </div>
                                <input type="hidden" name="cname" value="{{ $packing->customer_id }}">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Shipment Tracking Show<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="extra">
                                            <option readonly value="">Select One</option>
                                            <option value="0" @if ($packing->extra == 0) selected @endif>Shipment
                                                Show</option>
                                            <option value="1" @if ($packing->extra == 1) selected @endif>Shipment
                                                Hide</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Customer Pickup<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="customer_pickup">
                                            <option readonly value="">Select One</option>
                                            <option value="0" @if ($packing->customer_pickup == 0) selected @endif>Customer
                                                Not Pickup</option>
                                            <option value="1" @if ($packing->customer_pickup == 1) selected @endif>Customer
                                                Pickup</option>
                                            <option value="2" @if ($packing->customer_pickup == 2) selected @endif>Delivered
                                                By Truck</option>
                                        </select>
                                    </div>
                                </div>

                                <div id="tracking_fields_container">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 1 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[0]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 2 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[1]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 3 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[2]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 4 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[3]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 5 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[4]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 6 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[5]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 7 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[6]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 8 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[7]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 9 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[8]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 10 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[9]->tracking_number }}" class="form-control"
                                                name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 11 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[10]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 12 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[11]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 13 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[12]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 14 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[13]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 15 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[14]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 16 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[15]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 17 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[16]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 18 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[17]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 19 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[18]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking 20 #:<span
                                                    class="color">*</span></label>

                                            <input type="text" id="track"
                                                value="{{ @$packing->us_shipment[19]->tracking_number }}"
                                                class="form-control" name="tracking_number[]">
                                        </div>
                                    </div>
                                </div>




                                {{--                            <div class="col-md-4"> --}}
                                {{--                                <div class="form-group"> --}}
                                {{--                                    <label class="font-weight-bold">Refrence:  (Optional)</label> --}}
                                {{--                                    <input  type="text"   class="form-control" name="refrence"> --}}
                                {{--                                </div> --}}
                                {{--                            </div> --}}
                                {{--                            <div class="col-md-4"> --}}
                                {{--                                <div class="form-group"> --}}
                                {{--                                    <label class="font-weight-bold">Expected Delivery Date <input type="checkbox" value="1" name="exp_date_check"></label> --}}
                                {{--                                    <input  type="date"   class="form-control" name="exp_date"> --}}

                                {{--                                </div> --}}
                                {{--                            </div> --}}

                                <div class="col-md-4" id="ship_date_field">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Ship Date:</label>
                                        <input type="date" class="form-control" name="manual_ship_date"
                                            value="{{ @$packing->manual_ship_date ? date('Y-m-d', strtotime($packing->ship_date)) : '' }}">
                                    </div>
                                </div>

                                <div class="col-md-4" id="delivered_date_field">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Delivered Date:</label>
                                        <input type="date" class="form-control" name="manual_delivery_date"
                                            value="{{ @$packing->manual_delivery_date ? date('Y-m-d', strtotime($packing->delivery_date)) : '' }}">
                                    </div>
                                </div>

                                <div class="col-md-4" id="shipment_status_field">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Shipment Status:</label>
                                        <select class="form-control select2" name="manual_delivery_status">
                                            <option value="">Select One</option>
                                            <option value="0" @if (@$packing->manual_delivery_status == 0) selected @endif>On the
                                                Way</option>
                                            <option value="1" @if (@$packing->manual_delivery_status == 1) selected @endif>Partial
                                                Delivered</option>
                                            <option value="2" @if (@$packing->manual_delivery_status == 2) selected @endif>Dispute
                                            </option>
                                            <option value="3" @if (@$packing->manual_delivery_status == 3) selected @endif>
                                                Delivered</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Packing List No.:<span
                                                class="color">*</span></label>
                                        <input type="text" value="{{ $packing->packing_ref }}" class="form-control"
                                            readonly>
                                        <input type="hidden" name="packing_id" value="{{ $packing->id }}">
                                    </div>
                                </div>



                                <div class="col-md-12">
                                    <button id="save" type="submit"
                                        class="btn btn-primary save">{{ __('Generate') }}</button>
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

@section('javascript')

    <script>
        $(document).on('change', '.type', function() {
            $('#track').val("");
            var selection = $(this).find('option:selected');
            var id = selection.data('id');
            $('#track').attr({
                "maxlength": id
            });
        });

        // Handle Customer Pickup dropdown change
        $(document).on('change', 'select[name="customer_pickup"]', function() {
            var customerPickup = $(this).val();

            if (customerPickup == '0') {
                // Customer Pickup selected - Show tracking fields, Hide date/status fields
                $('#tracking_fields_container').show();
                $('#ship_date_field').hide();
                $('#delivered_date_field').hide();
                $('#shipment_status_field').hide();
            } else if (customerPickup == '1' || customerPickup == '2') {
                // Customer Not Pickup or Delivered By Truck - Hide tracking fields, Show date/status fields
                $('#tracking_fields_container').hide();
                $('#ship_date_field').show();
                $('#delivered_date_field').show();
                $('#shipment_status_field').show();
            } else {
                // No selection - Show all fields
                $('#tracking_fields_container').show();
                $('#ship_date_field').hide();
                $('#delivered_date_field').hide();
                $('#shipment_status_field').hide();
            }
        });

        // Check on page load if customer_pickup is already selected
        $(document).ready(function() {
            var customerPickup = $('select[name="customer_pickup"]').val();

            if (customerPickup == '0') {
                // Customer Pickup selected - Show tracking fields, Hide date/status fields
                $('#tracking_fields_container').show();
                $('#ship_date_field').hide();
                $('#delivered_date_field').hide();
                $('#shipment_status_field').hide();
            } else if (customerPickup == '1' || customerPickup == '2') {
                // Customer Not Pickup or Delivered By Truck - Hide tracking fields, Show date/status fields
                $('#tracking_fields_container').hide();
                $('#ship_date_field').show();
                $('#delivered_date_field').show();
                $('#shipment_status_field').show();
            }
        });
    </script>
@stop
