@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrderLastest::first(); @endphp
@can('edit',$jobcardss)
    @section('css')
        @php

            $enable=0;
        @endphp


        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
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

            input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            .input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }

            .font-weight-bold {
                font-weight: 500 !important;
                display: block;
                /* font-size: 14px; */
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="radio"][id^="cb"] {
            }

            .check_img > ul > li > label {
                border: 1px solid #fff;
                padding: 8px;
                display: block;
                position: relative;
                margin: 5px 20px;
                cursor: pointer;
            }

            label:before {
                background-color: white;
                color: white;
                content: " ";
                display: block;
                border-radius: 50%;
                border: 1px solid grey;
                position: absolute;
                top: -5px;
                left: -5px;
                width: 25px;
                height: 25px;
                text-align: center;
                line-height: 28px;
                transition-duration: 0.4s;
                transform: scale(0);
            }

            label img {
                height: 125px;
                width: 175px;
                transition-duration: 0.2s;
                transform-origin: 50% 50%;
            }

            :checked + label {
                border-color: #ddd;
            }

            /*:checked + label:before {*/
            /*    content: "✓";*/
            /*    background-color: green;*/
            /*    transform: scale(1);*/
            /*}*/

            :checked + label img {
                transform: scale(0.9);
                box-shadow: 0 0 5px #333;
                z-index: -1;
            }

            .pms_input {
                width: 75%;
                display: inline;
                height: 28px;
                border-radius: 5px;
            }

            .pms_chk {
                width: 12%;
                display: inline;
            }

            .select2-container--default .select2-results__option[aria-disabled=true] {
                color: white;
                background-color: #ccc;
            }

            .table {
                width: 100%;
                max-width: 100%;
                margin-bottom: 0px;
            }

            .row {
                margin-right: 0px;
                margin-left: 0px;
            }

            .row > [class*=col-] {
                margin-bottom: 0px;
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
                font-size: 9px;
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

            input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }

            .table-striped {
                background: #f7f7f7 !important;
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
                font-size: 9px;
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

            input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }

            .table-striped {
                background: #f7f7f7 !important;
            }

            .color {
                color: red;
            }

            /*progress bar setting*/
            .prog_set {
                padding-left: 0px;
                padding-right: 0px;
                padding-top: 1px;
                margin-bottom: 0;
                margin-top: 4px;
            }

            .progress, .progress > .progress-bar, .progress .progress-bar, .progress > .progress-bar .progress-bar {
                border-radius: 7px;


            }

            .MuiBox-root {
                display: none;
            }

            /*#progress0{*/
            /*    background-color: grey;*/
            /*}*/

        </style>
    @stop



    @section('page_header')
    {!! showColorWingTag(@$order_taking->customer->company_id) !!}

    @stop

    @section('content')
        {{--    @dd($order_taking);--}}
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered" style="margin-top: 10px">
                        <!-- form start -->
                        <form action="{{url('admin/create_estimate/'.@$order_taking->id)}}" method="POST"
                              enctype="multipart/form-data" id="myForm">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            {{ method_field('put') }}
                            <div class="panel-body " id="main_body">
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="">Create Estimate Invoice</legend>
                                {{--<div class="row">--}}
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Order#:<span
                                                class="color">*</span></label>

                                        <h4>{{sprintf('%04d',$order_taking->id)}}{{'-'}}{{date('Y-m')}}</h4>
                                    </div>
                                </div>

                                <di class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Tracking iD:<span
                                                class="color">*</span></label>
                                        <div> @php
                                                echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$order_taking->ref_order_id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                            @endphp
                                        </div>
                                    </div>
                                </di>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Company Name:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" disabled>
                                            <option readonly value="">Select One</option>
                                            @foreach($customers as $customer)
                                                <option @if($order_taking->customer_id == $customer->id) selected
                                                        @endif value="{{$customer->id}}">{{$customer->company_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="name"> Date:<span class="color">*</span></label>
                                        <input type="date" value="{{$order_taking->job_date}}" class="form-control"
                                               readonly name="job_date">
                                    </div>
                                </div>


                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Sale Representative:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" disabled>
                                            <option readonly value="">Select One</option>
                                            @foreach($sale_represents as $sale_represent)
                                                <option
                                                    @if($order_taking->sale_representative_id == $sale_represent->id) selected
                                                    @endif value="{{$sale_represent->id}}">{{$sale_represent->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="name" class="font-weight-bold"> Expected Delivery Date:<span
                                                class="color">*</span></label>
                                        <input type="date" id="expected_date"
                                               value="{{$order_taking->expected_delivery_date}}" class="form-control"
                                               disabled>
                                    </div>
                                </div>


                                <table class="table table-striped " id="myTable">
                                    <thead>

                                    </thead>
                                    <tbody id="acc_table" class="table21">

                                    @foreach(($order_taking->order_Detail) as $key11=>$order_detail)
                                        @php


                                            $sku_name=json_decode($order_detail->sku_name, true);
                                              if ($sku_name == null){
                                                $sku_name=[];
                                            }
    //                                          dd($order_detail->sku_qty1);
                                            $sku_qty1=json_decode($order_detail->sku_qty1, true);
                                            $sku_qty2=json_decode($order_detail->sku_qty2, true);
                                            $sku_qty3=json_decode($order_detail->sku_qty3, true);

                                            $quantities = [array_sum($sku_qty1),array_sum($sku_qty2),array_sum($sku_qty3)];

                                            $unit_prices = [$order_detail->final_unit_price1,$order_detail->final_unit_price2,$order_detail->final_unit_price3];
                                            $selectedTiers = @$order_detail->selected_tier ? json_decode($order_detail->selected_tier) : [1,2,3];
                                            $firstTier = reset($selectedTiers);
//                                            $unit_prices = [$order_detail->unit_cost1,$order_detail->unit_cost2,$order_detail->unit_cost3];


                                        @endphp
                                        {{--@dd($sku_qty[0]);--}}{{--@dd($sku_qty);--}}

                                        <tr class="count product-row" data-product-row="{{ $key11 }}">
                                            {{--                                        {{dd($order_detail)}}--}}
                                            <th>
                                                <div class="col-md-12">
                                                    <h3 class="text-center bg-success"
                                                        style="padding: 15px;border-radius: 7px;background-color: black;color: white;margin-top: -20px">
                                                        Product # <span class="findid">{{$key11+1}}</span>

                                                    </h3>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">

                                                        @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                                                    </div>
                                                </div>
                                                <div id="new_block" class="new_block">

                                                    <input type="hidden" name="detail_id[]"
                                                           value="{{$order_detail->id}}">
                                                    {{--                                                <input type="hidden" name="id" value="{{$id}}">--}}

                                                    <div class="col-md-12">
                                                        <div class="form-group">
{{--                                                            @if(auth()->user()->id==54)--}}
{{--                                                                @dd($order_taking->split )--}}
{{--                                                            @endif--}}



                                                            @if($order_taking->split==0 )
                                                                <input
                                                                    style="color: white;width: 20px;height: 20px;float: left;display: none"
                                                                    type="checkbox" checked class="checkbox"
                                                                    name="checkbox0[]" value="{{$order_detail->id}}">

                                                                <span style="margin-top: -20px">
                                                <input style="color: white;width: 20px;height: 20px;float: left"
                                                       type="checkbox" checked disabled>
                                                    </span>
                                                            @else
                                                                <span style="margin-top: -20px">
                                                <input style="color: white;width: 20px;height: 20px;float: left"
                                                       type="checkbox" class="checkbox product-checkbox" name="checkbox0[]"
                                                       value="{{$order_detail->id}}" checked>
                                                    </span>
                                                            @endif


                                                            <label class="font-weight-bold" for="name"
                                                                   style="margin-left: 5px">Job Name:<span
                                                                    class="color">*</span></label>
                                                            <input type="text" id="job_name" readonly
                                                                   class="form-control"
                                                                   value="{{$order_detail->job_name}}" name="job_name[]"
                                                                   autocomplete="off" placeholder="Enter Job Name">
                                                            <input type="hidden" value="{{$order_detail->id}}"
                                                                   name="editid[]">
                                                        </div>
                                                    </div>


                                                    <table class="table table-striped myTable1" id="myTable1">
                                                        <thead>
                                                        <tr>
                                                            <th>
                                                                <div class="col-md-2">

                                                                </div>
                                                                <div class="col-md-2">
                                                                    Total Qty
                                                                </div>

                                                                <div class="col-md-3">
                                                                    UnitPrice {{$order_taking->customer->currency->symbol}}
                                                                </div>
                                                                <div class="col-md-1">

                                                                </div>
                                                                <div
                                                                    class="col-md-4">{{--                                                            @dd($order_detail->sku_qty);--}}
                                                                    Total
                                                                    Price {{$order_taking->customer->currency->symbol}}
                                                                </div>

                                                            </th>
                                                        </tr>
                                                        </thead>
                                                        <tbody class="acc_table1">
                                                        {{-- One tier per product: hidden holds submitted value; checkboxes are visual only (mutual exclusion) --}}
                                                        <input type="hidden" name="checkboxtier[]" class="tier-hidden" value="{{$firstTier}}" data-product-row="{{ $key11 }}">
                                                        @foreach($selectedTiers as $tier)
                                                        @php
                                                        $unit_price = $unit_prices[$tier-1];
                                                        $quantity = $quantities[$tier-1];

                                                        @endphp
                                                            <tr>
                                                                <td>
                                                                    <div class="col-md-2">
                                                                        <div class="form-group">
                                                                            <input type="checkbox" class="itemcheck tier-checkbox"
                                                                                   id="itemcheck{{$tier}}{{$key11}}"
                                                                                   data-tier="{{$tier}}" data-product-row="{{ $key11 }}" {{ $tier == $firstTier ? 'checked' : '' }}>

                                                                            <label for="itemcheck{{$tier}}{{$key11}}"
                                                                                   style="color: maroon;font-size: 20px"
                                                                                   class="font-weight-bold" for="name">Tier {{$tier}}</label>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <div class="form-group">
                                                                            <input type="number"
                                                                                   value="{{$quantity}}" required
                                                                                   class="form-control total{{$tier}}" disabled
                                                                                   id="total">
                                                                        </div>
                                                                    </div>

                                                                    <div class="col-md-3">
                                                                        <div class="form-group">
                                                                            <input type="number" readonly
                                                                                   class="form-control price{{$tier}}"
                                                                                   value="{{$unit_price}}"
                                                                                   name="price{{$tier}}[]" id="price{{$tier}}"
                                                                                   placeholder="Enter Price">
                                                                            @if($order_detail->has_linked_quote)
                                                                                <small class="text-muted">(Set Price)</small>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-1">
                                                                        <div class="form-group">
                                                                            <label
                                                                                style="color: maroon;font-size: 20px;margin-top: 10px"
                                                                                class="font-weight-bold" for="name">
                                                                                <center>=</center>
                                                                            </label>
                                                                        </div>
                                                                    </div>
                                                                    <div
                                                                        class="col-md-4">{{--                                                            @dd($order_detail->sku_qty);--}}
                                                                        <div class="form-group">
                                                                            <input type="number" readonly
                                                                                   class="form-control price{{$tier}}"
                                                                                   value="{{$unit_price * $quantity}}"
                                                                                   name="price{{$tier}}[]" id="price{{$tier}}"
                                                                                   placeholder="Enter Price">

                                                                        </div>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                    </table>


                                                    <div>
                                                        <h3 class="text-center bg-success"
                                                            style="padding: 15px;border-radius: 7px;background-color: rgb(222, 222, 222);color: black;margin-top: -20px;font-weight: bold">
                                                            Processing Detail
                                                        </h3>
                                                        @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                                                    </div>

</td>
                                        </tr>

                                    @endforeach

                                    </tbody>
                                </table>
                                {{--                            <div class="col-md-12">--}}
                                {{--                                <div class="form-group">--}}
                                {{--                                    <label class="font-weight-bold">Any Special Requirment:</label>--}}
                                {{--                                    <textarea class="form-control" name="special_requirement" disabled rows="6">{{($order_taking->special_requirement)}}</textarea>--}}
                                {{--                                </div>--}}
                                {{--                            </div>--}}
                                {{--                            $order_detail--}}
                                @if($order_taking->estimate_id==null)
                                    <div class="col-md-12">

                                        <input type="hidden" name="type" value="create">
                                        <button type="button" id="save"
                                                class="btn btn-primary save">{{ "Create" }}</button>
                                    </div>
                                @else
                                    <div class="col-md-12">
                                        <input type="hidden" name="id" value="{{$order_taking->estimate_id}}">

                                        <input type="hidden" name="type" value="update">

                                        <button type="button" id="save"
                                                class="btn btn-primary save">{{ "Update" }}</button>
                                    </div>
                                @endif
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


        // document.addEventListener("mousewheel", function (event) {
        //     if (document.activeElement.type === "number") {
        //         document.activeElement.blur();
        //     }
        // });
        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });

        $(".materialDropdown").prop('disabled', true);


        var date = new Date();

        document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 6);


        // One tier per product: when a tier checkbox is checked, uncheck the other tiers in the same product row and update hidden
        $(document).on("change", ".tier-checkbox", function () {
            var row = $(this).closest(".product-row");
            var productRow = row.data("product-row");
            var tier = $(this).data("tier");
            row.find(".tier-checkbox").prop("checked", false);
            $(this).prop("checked", true);
            row.find(".tier-hidden").val(tier);
        });

        // When product checkbox is unchecked, disable tier hidden so it is not submitted (order must match checkbox0[])
        $(document).on("change", ".product-checkbox", function () {
            var row = $(this).closest(".product-row");
            var tierHidden = row.find(".tier-hidden");
            if (this.checked) {
                tierHidden.prop("disabled", false);
            } else {
                tierHidden.prop("disabled", true);
            }
        });

        document.getElementById("save").addEventListener("click", function (e) {
            e.preventDefault();
            var form = document.getElementById("myForm");
            var productCheckboxes = form.querySelectorAll(".product-checkbox");
            if (productCheckboxes.length > 0) {
                var allChecked = true;
                for (var i = 0; i < productCheckboxes.length; i++) {
                    if (!productCheckboxes[i].checked) {
                        allChecked = false;
                        break;
                    }
                }
                if (!allChecked) {
                    alert("Please select all products. Every product must be included.");
                    return;
                }
            }
            var rows = form.querySelectorAll(".product-row");
            for (var r = 0; r < rows.length; r++) {
                var row = rows[r];
                var hidden = row.querySelector(".tier-hidden");
                if (!hidden || hidden.disabled) continue;
                var val = hidden.value;
                if (val !== "1" && val !== "2" && val !== "3") {
                    alert("Please select exactly one tier (1, 2, or 3) for each product.");
                    return;
                }
            }
            form.submit();
        });

        $(document).on('change','.all_finishing', function () {
            this.checked = !this.checked;
        });


    </script>

@stop
