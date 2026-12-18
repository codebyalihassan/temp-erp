@extends('voyager::master')
@php  $jobcardss=App\CommercialOrder::first(); @endphp
@can('edit',$jobcardss)
    @section('css')
        @php
            $enable=0;
        @endphp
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
        {{--    <p class="page-title">--}}
        {{--        <i class=""></i>--}}
        {{--        Edit Customer Order--}}
        {{--    </p>--}}

    @stop

    @section('content')
        {{--    @dd($order_taking);--}}
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered" style="margin-top: 10px">
                        <!-- form start -->
                        <form action="{{url("admin/commercial-orders/{$query->id}/create-estimate-invoice")}}"
                              method="POST"
                              enctype="multipart/form-data" id="myForm">
                            {{ csrf_field() }}
                            <div class="panel-body " id="main_body">
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="">Create Estimate Invoice</legend>
                                {{--<div class="row">--}}
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Order#:<span
                                                class="color">*</span></label>
                                        <h4>{{sprintf('%04d',$query->id)}}{{'-'}}{{date('Y-m')}}</h4>
                                    </div>
                                </div>

                                <di class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Tracking iD:<span
                                                class="color">*</span></label>
                                        <div> @php
                                                echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$query->id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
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
                                                <option @if($query->customer_id == $customer->id) selected
                                                        @endif value="{{$customer->id}}">{{$customer->company_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="name"> Date:<span class="color">*</span></label>
                                        <input type="date" value="{{$query->date}}" class="form-control" readonly
                                               name="job_date">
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
                                                    @if($query->sale_representative_id == $sale_represent->id) selected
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
                                               value="{{'$query->expected_delivery_date'}}" class="form-control"
                                               disabled>
                                    </div>
                                </div>


                                @foreach(($query->order_Detail) as $key => $order)
                                    <div class="col-md-12">
                                        <h3 class="text-center bg-success"
                                            style="padding: 15px;border-radius: 7px;background-color: black;color: white;margin-top: -20px">
                                            Product # <span class="findid">{{$key+1}}</span>

                                        </h3>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12">


                                            <div class="main_boxes opacity newOp main2"
                                                 style="display: flex; margin: auto; justify-content: center; gap: 20px;">


                                                <div class="sub_selected" style="width: 50%">
                                                    <div
                                                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                                        <div class="opacity newOp  ">
                                                            <div style="display: flex; gap: 30px;"><img
                                                                    class="gotomain" alt="abcd"
                                                                    src="/img/sinalite.png"
                                                                    style="width: 159px; height: 111px;">
                                                                <div class="headings"><p>Category</p><span>Commercial Order</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row" style="margin-left: 0px">

                                                    <div style="display: flex;align-items: center">

                                                        <div class="sub_selected" style="width: 100%">
                                                            <div
                                                                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                                                <div class="opacity newOp">

                                                                    <div style="display: flex; gap: 30px;">
                                                                        <img class="gotomain" alt="abcd"
                                                                             src="/storage/{{@$order->subcategory->img}}"
                                                                             style="width: 209px; height: 111px;">
                                                                        <div class="headings"><p>Project</p>
                                                                            <span>{{@$order->usOrderdelImg->img_name}}</span>
                                                                        </div>
                                                                    </div>

                                                                </div>
                                                            </div>
                                                        </div>


                                                        <div class="dimension_append"
                                                             style="display: block;margin-top: -43px;margin-left: -150px">

                                                            <div class="form-group" style="display: flex">
                                                                <div>
                                                                    <h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px;  margin: 0px; border-radius: 10px;">
                                                                        Type:</h4>
                                                                </div>
                                                                <select
                                                                    class="form-control sinalite_material_option"
                                                                    required="" name="board_id[]"
                                                                    style="margin-left: 10px">

                                                                    @if(@$order->subcategory->detail && $order->subcategory->detail->count())
                                                                        @foreach($order->subcategory->detail->pluck("name","sinalite_id")->toArray() as $sinalite_category_id => $sinalite_category_name)
                                                                            @if($order->board_id == $sinalite_category_id)
                                                                                <option
                                                                                    selected>{{$sinalite_category_name}}</option>
                                                                            @endif
                                                                        @endforeach
                                                                    @endif
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="new_block">

                                        <input type="hidden" name="detail_id[]" value="{{$order->id}}">

                                        <div class="col-md-12">
                                            <div class="form-group">
                                                                <span style="margin-top: -20px">
                                                                    <input
                                                                        style="color: white;width: 20px;height: 20px;float: left"
                                                                        type="checkbox" class="checkbox"
                                                                        name="checkbox0[]"
                                                                        value="{{$order->id}}">
                                                                </span>


                                                <label class="font-weight-bold" for="name"
                                                       style="margin-left: 5px">Job Name:<span
                                                        class="color">*</span></label>
                                                <input type="text" id="job_name" required
                                                       class="form-control"
                                                       value="{{$order->project_name}}" name="job_name[]"
                                                       autocomplete="off" placeholder="Enter Job Name">
                                                <input type="hidden" value="{{$order->id}}"
                                                       name="editid[]">
                                            </div>
                                        </div>


                                        <table class="table table-striped myTable1" id="myTable1">
                                            <thead>
                                            <th>
                                                <div class="col-md-2">

                                                </div>
                                                <div class="col-md-2">
                                                    Total Qty
                                                </div>

                                                <div class="col-md-3">
                                                    UnitPrice {{$query->customer->currency->symbol}}
                                                </div>
                                                <div class="col-md-1">

                                                </div>
                                                <div
                                                    class="col-md-4">{{--                                                            @dd($order_detail->sku_qty);--}}
                                                    Total
                                                    Price {{$query->customer->currency->symbol}}
                                                </div>
                                            </th>
                                            </thead>
                                            <tbody class="acc_table1">

                                                <?php

                                                $printingCheckOptions = json_decode($order->printing_option_check);
                                                $productCost = json_decode($order->product_cost);
                                                $shipmentCost = json_decode($order->shipment_cost);
                                                $productData = json_decode($order->product_data);
                                                $productData = get_object_vars($productData);
                                                $qty = get_object_vars($productData["qty"]);
                                                $sku_qty = json_decode($order->sku_qty);
                                                $markUp = json_decode($order->markup);

                                                $tiers = [];
                                                foreach ($productCost as $productCostKey => $cost) {
                                                    $quantity = (int)$qty[$sku_qty[$productCostKey]];
                                                    $p_cost = (float)$cost;
                                                    $ship_cost = (float)$shipmentCost[$productCostKey];
                                                    $totalCost = $p_cost + $ship_cost;
                                                    $markUp_percent = $markUp[$productCostKey];
                                                    $totalCostAfterMarkUp = (((float)$markUp_percent * $totalCost) / 100) + $totalCost;
                                                    $unitCost = $totalCostAfterMarkUp / $quantity;
                                                    $tiers[] = ["qty" => $quantity, "unitCost" => $unitCost, "totalCost" => $totalCostAfterMarkUp];
                                                }

                                                $finishes = [];
                                                foreach ($printingCheckOptions as $printingOption) {
                                                    foreach ($productData as $productDataKey => $pr_data) {
                                                        $pr_data = get_object_vars($pr_data);
                                                        foreach ($pr_data as $pr_data_key => $pr_data_val) {
                                                            if ($printingOption == $pr_data_key) {
                                                                $finishes[ucfirst($productDataKey)] = $pr_data_val;
                                                            }
                                                        }
                                                    }
                                                }
                                                ?>
                                            @foreach($tiers as $tierKey => $tier)
                                                <tr>
                                                    <td>
                                                        <div class="col-md-2">
                                                            <div class="form-group">
                                                                <input type="checkbox" class="itemcheck"
                                                                       id="itemcheck{{$tierKey+1}}{{$key}}"
                                                                       name="checkboxtier[]"
                                                                       value="{{$tierKey+1}}" disabled>

                                                                <label for="itemcheck{{$tierKey+1}}{{$key}}"
                                                                       style="color: maroon;font-size: 20px"
                                                                       class="font-weight-bold"
                                                                       for=itemcheck{{$tierKey+1}}{{$key}}">Tier {{$tierKey+1}}</label>
                                                            </div>
                                                        </div>

                                                        <div class="col-md-2">
                                                            <div class="form-group">
                                                                <input type="number"
                                                                       value="{{$tier["qty"]}}" required
                                                                       class="form-control total{{$tierKey+1}}"
                                                                       disabled
                                                                       id="total">
                                                            </div>
                                                        </div>

                                                        <div class="col-md-3">
                                                            <div class="form-group">
                                                                <input type="number" readonly
                                                                       class="form-control price1"
                                                                       value="{{$tier["unitCost"]}}"
                                                                       name="price{{$tierKey+1}}[]"
                                                                       id="price{{$tierKey+1}}"
                                                                       placeholder="Enter Price">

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
                                                                       class="form-control price1"
                                                                       value="{{$tier["totalCost"]}}"
                                                                       name="price{{$tierKey+1}}[]"
                                                                       id="price{{$tierKey+1}}"
                                                                       placeholder="Enter Price">

                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div>
                                        <h3 class="text-center bg-success"
                                            style="padding: 15px;border-radius: 7px;background-color: rgb(222, 222, 222);color: black;margin-top: -20px;font-weight: bold">
                                            Processing Detail
                                        </h3>
                                        <div class="col-md-12 all_append">
                                            <div class="row">
                                                @foreach($finishes as $finishesKey => $finishesVal)
                                                    <div class="form-group row">
                                                        <div class="col-md-6 col-sm-12">
                                                            <div class="form-group" style="display: flex;">
                                                                <div>
                                                                    <h4 style="text-transform: capitalize; background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">{{$finishesKey}}
                                                                        :</h4>
                                                                </div>
                                                                <select name="printing_option[]"
                                                                        class="form-control printing_option_check "
                                                                        required
                                                                        style="margin-left: 10px" disabled>
                                                                    <option>{{$finishesVal}}</option>
                                                                </select>

                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 col-sm-12">
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                @endforeach
                                <div class="col-md-12">

                                    <button type="submit" id="save"
                                            class="btn btn-primary save">{{ "Create" }}</button>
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
        $("#myForm").submit(function (event) {
            event.preventDefault()
            let submit = true;
            const newBlocks = $(".new_block")
            let projectsCount = 0;
            $.each(newBlocks,function (index,element){
                const jobName = element.querySelector(".checkbox")
                if(jobName.checked){
                    projectsCount++;
                    const tiers = element.querySelectorAll(".itemcheck")
                    let checkedTiers = 0
                    tiers.forEach(function (tier){
                        if(tier.checked){
                            checkedTiers++
                        }
                    })
                    if(checkedTiers !== 1){
                        if(checkedTiers < 1){
                            alert("Please Select At least One Tier");
                            submit = false
                        }else{
                            alert("Please Select Only One Tier");
                            submit = false
                        }
                    }
                }
            })
            if(projectsCount === 0){
                alert("Please check  At least One Product");
                submit = false
            }
            if(submit){
                const proceed = confirm("Are you sure you want to proceed?");
                if(proceed){
                    $(this).unbind('submit').submit();
                }
            }
        });
        $('.checkbox').on('click', function () {
            const checked = !$(this).is(':checked');
            $(this).closest(".new_block").find('.itemcheck').attr('disabled', checked);
        });

    </script>
@stop

