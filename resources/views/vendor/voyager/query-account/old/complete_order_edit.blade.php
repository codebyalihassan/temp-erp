@php

    $enable=0;
@endphp
@extends('voyager::master')
@php  $queryaccount=new App\QueryAccount(); @endphp
@can('read',$queryaccount)
    @section('css')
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

            label2 {
                color: black;
            }

            .chk {
                width: 12%;
            }

            .panel-body .select2-selection {
                border: 1px solid black;
                background: #F7F7F9;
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

            .check_img > ul > li > label2 {
                border: 1px solid #fff;
                padding: 8px;
                display: block;
                position: relative;
                margin: 5px 20px;
                cursor: pointer;
            }

            label2:before {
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

            label2 img {
                height: 125px;
                width: 175px;
                transition-duration: 0.2s;
                transform-origin: 50% 50%;
            }

            :checked + label2 {
                border-color: #ddd;
            }

            :checked + label2:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked + label2 img {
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

            label2 {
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

            label2 {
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

            /*.col-md-1 {*/
            /*    width: 12%;*/
            /*}*/
        </style>
        <style>
            .form-control {
                background-color: #F7F7F9 !important;
            }

            .select2 {
                background-color: #F7F7F9 !important;
            }

            td {
                background: #F7F7F9 !important;
            }
            .selected-checkbox {
                /*background-color: yellow !important;*/
                /*opacity: 0.5;*/
                color: #0400ff !important;
                font-weight: bolder !important;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            View Order
        </p>

    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php
            $order_taking=json_decode($invoice->json);
        @endphp
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="MuiBox-root css-0">
                                <div class="MuiGrid-root css-1hp6q6g-MuiGrid-root">
                                    <div
                                        class="MuiGrid-root MuiGrid-item MuiGrid-grid-xs-12 MuiGrid-grid-md-6 css-13i4rnv-MuiGrid-root">
                                        <div
                                            style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                                            <div><h3
                                                    class="MuiTypography-root MuiTypography-h4 css-168jlij-MuiTypography-root">
                                                    View Order</h3><h4
                                                    class="MuiTypography-root MuiTypography-subtitle1 css-1ivw4cf-MuiTypography-root"
                                                    style="height:0px">Order # {{@$order_taking->order_ref}}</h4></div>
                                            <img src="/img/qr.png" alt="QR code"
                                                 style="margin-left:1rem;height:80px"></div>
                                    </div>
                                </div>
                                <hr class="MuiDivider-root MuiDivider-fullWidth css-15enno9-MuiDivider-root">
                            </div>
                            {{--<div class="row">--}}


                            <form action="{{url('admin/query-account/'.$invoice->id)}}" id="edit_form" method="POST" enctype="multipart/form-data">
                             @csrf
                                @method('put')
                            <h3>Company details</h3>

                            @include('vendor.voyager.us_customer_order_leatest.company_detail')


                            <table class="table table-striped fulltable" id="myTable">
                                <thead>

                                </thead>
                                <tbody id="acc_table">
                                {{--@dd($invoice)--}}
                                @foreach(($invoice->estimate_detail) as $key11=>$dt)
                                    @php
                                        $order_detail=json_decode($dt->json);
//                                            dd($order_detail->type);
//                                            $order_detail = collect()->make($order_detail);

//                                            dd($order_detail);
                                    @endphp
                                    {{--@dd($sku_qty[0]);--}}{{--@dd($sku_qty);--}}
                                                                            <tr class="count" data="{{$key11}}">
                                    <td>
                                        <div class="MuiBox-root css-1opm0co"
                                             style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                            <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                                <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                    Projects {{$key11+1}}</h5></div>

                                        </div>

                                        <div class="main_boxes opacity newOp main2" style="display: flex; margin: auto; justify-content: center; gap: 20px;">
                                            {{--@dd($order_detail['type']);--}}
                                            @if($order_detail->type==1)
                                                <div class="sub_selected" style="width: 100%">
                                                    <div
                                                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                                        <div class="opacity newOp  ">
                                                            <div  style="display: flex; gap: 30px;"><img class="gotomain" alt="abcd" src="/img/box1.png"
                                                                                                         style="width: 159px; height: 111px;">
                                                                <div class="headings"><p>Project</p><span>Boxes</span></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                            @if($order_detail->type==2)
                                                <div class="sub_selected" style="width: 100%">
                                                    <div
                                                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                                        <div class="opacity newOp">
                                                            <div  style="display: flex; gap: 30px;"><img  class="gotomain" alt="abcd" src="/img/box2.png"
                                                                                                          style="width: 159px; height: 111px;">
                                                                <div class="headings"><p>Project</p><span>Mylor Bags</span></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif    @if($order_detail->type==4)
                                                <div class="sub_selected" style="width: 100%">
                                                    <div
                                                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                                        <div class="opacity newOp">
                                                            <div  style="display: flex; gap: 30px;"><img  class="gotomain" alt="abcd" src="/img/box4.png"
                                                                                                          style="width: 159px; height: 111px;">
                                                                <div class="headings"><p>Project</p><span>Rigid Box</span></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                            @if($order_detail->type==3)
                                                <div class="sub_selected" style="width: 100%">
                                                    <div
                                                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                                        <div class="opacity newOp">
                                                            <div  style="display: flex; gap: 30px;"><img class="gotomain" alt="abcd" src="/img/box3.png"
                                                                                                         style="width: 159px; height: 111px;">
                                                                <div class="headings"><p>Project</p><span>Label</span></div>
                                                            </div>
                                                        </div>
                                                    </div>




                                                </div>

                                            @endif
                                            {{--    @dd($order_detail);--}}

                                            <div class="row" style="margin-left: 0px">

                                                    <div style="display: flex;align-items: center">
                                                        {{--@dd($order_detail->us_orderdel_img->id)--}}
                                                        <div class="sub_selected" style="width: 100%">
                                                            <div
                                                                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                                                <div class="opacity newOp">
                                                                    <div  style="display: flex; gap: 30px;"><img  class="gotomain" alt="abcd" src="https://erp.print247.us/storage/{{@$order_detail->us_orderdel_img->name}}"
                                                                                                                  style="width: 209px; height: 111px;">
                                                                        <div class="headings"><p>Project</p><span>{{@$order_detail->us_orderdel_img->img_name}}</span></div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>



                                                        <input type="hidden" class="imagesectionid" name="imageid[]" value="{{@$order_detail->us_orderdel_img->id}}">
                                                        <div class="dimension_append" style="display: block;margin-top: -43px">
                                                            @php
                                                                $dimension=json_decode(@$order_detail->us_orderdel_img->dimension_name);
                                                                $value=json_decode($order_detail->dimension);
                                                            @endphp
                                                            @foreach(@$dimension as $keydem=>$dt1)
                                                                {{--                                                                                            <label style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">Dimension {{$dt}} : {{$value[$keydem]}}</label>--}}
                                                                <div class="MuiBox-root css-2ghe9d">{{$dt1}} : <input style="width: 50px;margin: 8px;" type="number" step="any" value="{{$value[$keydem]}}" name="dimension[][]" class="dimensionall"> Inch</div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
                                        </div>

                                        <div class="col-md-12">
                                            <div class="row">

                                                <div class="col-md-6 col-xs-6 col-sm-6">
                                                    <label>Project Name</label>
                                                    <input type="text" class="form-control project_name" name="job_name[]" value="{{$order_detail->job_name}}"  >
                                                </div>
                                                <div class="col-md-2 col-xs-6 col-sm-6">
                                                    <label>Number of Sku</label>
                                                    <input type="number" class="form-control no_of_sku" value="{{$order_detail->no_of_qty}}" @if($enable==1)  @else disabled  @endif>
                                                </div>
{{--                                                @dd($dt)--}}
        <div class="col-md-2 col-xs-6 col-sm-6">
                                                    <label>Price</label>
                                                    <input type="number" class="form-control " value="{{$dt->unit_price}}">
                                                </div>        <div class="col-md-2 col-xs-6 col-sm-6">
                                                    <label>Line Total</label>
                                                    <input type="number" class="form-control " value="{{$dt->line_total}}">
                                                </div>


                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            {{--@dd($dt->unit_quantity)--}}
                                            <table style="width: 100%">
                                                <thead>
                                                <tr >
                                                    <th>
                                                        <div class="col-md-12">
                                                            <div class="row ">

                                                                <div class="col-md-6 col-xs-6 col-sm-6">
                                                                    <label>Sku Name</label>
                                                                </div>
                                                                <div class="col-md-6 col-xs-6 col-sm-6">
                                                                    <label>Quantity</label>
                                                                </div>



                                                            </div>
                                                        </div>

                                                    </th>

                                                </tr>

                                                </thead>
                                                <tbody class="appendsku">
                                                @php
                                                    $sku1=json_decode($order_detail->sku_qty1);
                                                    $sku2=json_decode($order_detail->sku_qty2);
                                                    $sku3=json_decode($order_detail->sku_qty3);
                                                    $sku_name=json_decode($order_detail->sku_name);
                                                @endphp
                                                @foreach($sku_name as $keysku=>$dt1)
                                                    <tr @if($keysku!=0) class="countsku" @endif><td><div class="col-md-12">

                                                                <div class="row">

                                                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                                                        <input type="text" class="form-control sku_name" name="sku_name[]" value="{{$sku_name[$keysku]}}" placeholder="Sku Name" >
                                                                    </div>
                                                                    @if($dt->unit_quantity==array_sum($sku1))
                                                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                                                            <input type="text"  class="form-control sku_qty1" value="{{$sku1[$keysku]}}" placeholder="Tier 1" >
                                                                        </div>
                                                                    @elseif($dt->unit_quantity==array_sum($sku2))
                                                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                                                            <input type="text"  class="form-control sku_qty1" value="{{$sku2[$keysku]}}" placeholder="Tier 1" >
                                                                        </div>
                                                                    @elseif($dt->unit_quantity==array_sum($sku3))
                                                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                                                            <input type="text"  class="form-control sku_qty1" value="{{$sku3[$keysku]}}" placeholder="Tier 1" >
                                                                        </div>
                                                                    @endif


                                                                </div>

                                                            </div></td></tr>
                                                @endforeach

                                                </tbody>
                                                <tr><td><div class="col-md-12">
                                                            <div class="row">

                                                                <div class="col-md-4 col-xs-4 col-sm-4">
                                                                </div>
                                                                <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                                                                    Total Qty
                                                                </div>
                                                                <div class="col-md-6 col-xs-6 col-sm-6">
                                                                    <input type="text"  class="form-control total_sku1" value="{{@$dt->unit_quantity}}" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                                                </div>

                                                            </div>
                                                        </div></td></tr>




                                            </table>

                                        </div>




@php
$enable=1;
@endphp
                        @include('vendor.voyager.us_customer_order_leatest.edit_processing')
@php
    $enable=0;
@endphp


                        </td>
                        </tr>

                        @endforeach



                        </tbody>
                        </table>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary save">{{ "Update" }}</button>
                        </div>

                        {{--                            <div class="col-md-12">--}}
                        {{--                                <div class="form-group">--}}
                        {{--                                    <label2 class="font-weight-bold">Any Special Requirment:</label2>--}}
                        {{--                                    <textarea class="form-control" name="special_requirement" rows="6">{{($order_taking->special_requirement)}}</textarea>--}}
                        {{--                                </div>--}}
                        {{--                            </div>--}}



                    </div>
                    </form>

                </div>
            </div>
        </div>
        </div>
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')


    <script>
        $('#edit_form').submit(function (event) {
            var checkdata=0;
            alert('ok');
            event.preventDefault();
            // return false;
// alert('ok');
            $('.error').empty();

            $(".fulltable").find(".count").each(function (index) {





                //Folding Carton
                $(this).find(".first").attr('name', 'first[' + index + '][]');
                $(this).find(".gloss").attr('name', 'gloss[' + index + '][]');
                $(this).find(".job_type").attr('name', 'job_type[' + index + '][]');
                $(this).find(".cut").attr('name', 'cut[' + index + '][]');
                $(this).find(".bossing").attr('name', 'bossing[' + index + '][]');
                $(this).find(".pasting").attr('name', 'pasting[' + index + '][]');
                // Mylor
                $(this).find(".hanghole_type").attr('name', 'hanghole_type[' + index + '][]');
                $(this).find(".hanghole").attr('name', 'hanghole[' + index + '][]');
                $(this).find(".tearnotch").attr('name', 'tearnotch[' + index + '][]');
                $(this).find(".micro").attr('name', 'micro[' + index + '][]');
                $(this).find(".mil").attr('name', 'mil[' + index + '][]');
                $(this).find(".zipper").attr('name', 'zipper[' + index + '][]');
                $(this).find(".dimensionall").attr('name', 'dimensionall[' + index + '][]');
                $(this).find(".sku_name").attr('name', 'sku_name[' + index + '][]');
                $(this).find(".sku_qty1").attr('name', 'sku_qty1[' + index + '][]');
                $(this).find(".sku_qty2").attr('name', 'sku_qty2[' + index + '][]');
                $(this).find(".sku_qty3").attr('name', 'sku_qty3[' + index + '][]');
                $(this).find(".color").attr('name', 'color[' + index + '][]');
                $(this).find(".core_dia").attr('name', 'core_dia[' + index + '][]');
                $(this).find(".direction").attr('name', 'direction[' + index + '][]');
                $(this).find(".barrier_material").attr('name', 'barrier_material[' + index + '][]');
                // $(this).find(".thickness_mil").attr('name', 'thickness_mil[' + index + '][]');
                // $(this).find(".thickness_micro").attr('name', 'thickness_micro[' + index + '][]');
                $(this).find(".printing_option_check").attr('name', 'printing_option_check[' + index + '][]');


                //Label
                $(this).find(".extra_finishes").attr('name', 'extra_finishes[' + index + '][]');


                $(this).find(".checkbox1").attr('name', 'checkbox' + index);
                //
                // $(this).find(".white").attr('name', 'first' + index + '[]');
                // $(this).find(".cmyk").attr('first' + index + '[]');
                // $(this).find(".pnclr").attr('first' + index + '[]');
                // $(this).find(".backsideprinter").attr('first' + index + '[]');
                // $(this).find(".glassuv").attr('name', 'glass' + index + '[]');
                // $(this).find(".glasslaminated").attr('name', 'glass' + index + '[]');
                // $(this).find(".dripoff").attr('name', 'glass' + index + '[]');
                // $(this).find(".spotglass").attr('name', 'glass' + index + '[]');
                // $(this).find(".mattlamination").attr('name', 'glass' + index + '[]');
                // $(this).find(".softtouchlamination").attr('name', 'glass' + index + '[]');
                // $(this).find(".embossing").attr('name', 'bossing' + index + '[]');
                // $(this).find(".deepembossing").attr('name', 'bossing' + index + '[]');
                // $(this).find(".diecutting").attr('name', 'cut' + index + '[]');
                // $(this).find(".gallutation").attr('name', 'cut' + index + '[]');
                // $(this).find(".nopasting").attr('name', 'past' + index + '[]');
                // $(this).find(".sidepasting").attr('name', 'past' + index + '[]');
                // $(this).find(".autolockbottom").attr('name', 'past' + index + '[]');
                // $(this).find(".snaplockbottom").attr('name', 'past' + index + '[]');
                // $(this).find(".sss").attr('name', 'img' + index + '[]');
                // $(this).find(".skun_name").attr('name', 'sku_name' + s + '[]');
                // $(this).find(".skun_qty1").attr('name', 'sku_qty1' + s + '[]');
                // $(this).find(".skun_qty2").attr('name', 'sku_qty2' + s + '[]');
                // $(this).find(".skun_qty3").attr('name', 'sku_qty3' + s + '[]');
                // $(this).find(".sku_qty1").attr('name', 'sku_qty' + index + '[]');
                // $(this).find(".sku_qty2").attr('name', 'sku_qty' + index + '[]');
                // $(this).find(".sku_qty3").attr('name', 'sku_qty' + index + '[]');
                // $(this).find(".order_urgency").attr('name', 'order_urgency' + index);
                // $(this).find(".child_resistant").attr('name', 'child_resistant' + index);
                // $(this).find(".tear_notch").attr('name', 'tear_notch' + index);
                // $(this).find(".zipper").attr('name', 'zipper' + index);
                // $(this).find(".hanghole").attr('name', 'hanghole' + index);
                // $(this).find(".typemf").attr('name', 'optradio' + index);
                // $(this).find(".glass").attr('name', 'glass' + index + '[]');
                // $(this).find(".hole").attr('name', 'hole' + index);


            });
            // $("#myForm").submit();
            event.preventDefault();
// alert('ok');
            if(checkdata==0){
                alert('congratulation')
                $(this).unbind('submit').submit();

            }else{
                alert('error')

            }

            // $(this).unbind('submit').submit();

        });
    </script>

    <script>
        // $(document).ready(function() {
        //
        //
        //     var checkboxes = document.querySelectorAll('input[type="checkbox"]');
        //
        //     checkboxes.forEach(function(checkbox) {
        //         if (checkbox.checked) {
        //             console.log('ok');
        //
        //             var label = checkbox.closest('label');
        //             if (label) {
        //                 label.classList.add('selected-checkbox');
        //             }
        //         }
        //     });
        //
        //
        // });
        $(document).on('keyup', '.no_of_sku', function () {
            $(this).closest('tr').find('.countsku').remove();
            var number = $(this).val();
            var text = $('#sku').html();
            var x = 1;
            while (x < number) {
                $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td>' + text + '</td></tr>');
                x = x + 1;
            }
            var text = $(this).closest('tr').find('.project_name').val();
            $(this).closest('tr').find('.sku_name').val(text);


        });

    </script>

@stop
