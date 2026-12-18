@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrder::first(); @endphp
@can('edit',$jobcardss)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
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

        .input[type="number"] {
            -moz-appearance: textfield;
        }
        .qtyss{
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
            display: none;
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

        :checked + label:before {
            content: "✓";
            background-color: green;
            transform: scale(1);
        }

        :checked + label img {
            transform: scale(0.9);
            box-shadow: 0 0 5px #333;
            z-index: -1;
        }.pms_input{
             width: 75%;
             display: inline;
             height: 28px;
             border-radius: 5px;
         }
        .pms_chk{
            width: 12%;
            display: inline;
        }
        .select2-container--default .select2-results__option[aria-disabled=true] {
            color: white;
            background-color: #ccc;
        }.table {
             width: 100%;
             max-width: 100%;
             margin-bottom: 0px;
         }.row {
              margin-right: 0px;
              margin-left: 0px;
          }.row>[class*=col-] {
               margin-bottom: 0px;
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
        .table-striped{
            background: #f7f7f7!important;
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
        .table-striped{
            background: #f7f7f7!important;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Customer Order
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-2"></div>
            <div class="col-md-8">

                <div class="panel panel-bordered" >
                    <!-- form start -->
                    <form action="{{url('admin/us-customer-order/'.$order_taking->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Edit Customer Order </legend>
                            {{--<div class="row">--}}
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Order#:<span class="color">*</span></label>

                                    <h4>{{sprintf('%04d',$order_taking->ref_order_id)}}{{'-'}}{{date('Y-m')}}</h4>
                                </div>
                            </div>

                            <di class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                    <div> @php
                                            echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$order_taking->ref_order_id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                        @endphp
                                    </div>
                                </div>
                            </di>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                    <select class="form-control select2 customer" required name="customer_id">
                                        <option readonly value="">Select One</option>
                                        @foreach($customers as $customer)
                                            <option @if($order_taking->customer_id == $customer->id) selected @endif data-product="{{$customer->product}}" value="{{$customer->id}}">{{$customer->company_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label for="name"> Date:<span class="color">*</span></label>
                                    <input  type="date" value="{{$order_taking->job_date}}" class="form-control" readonly name="job_date">
                                </div>
                            </div>




                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Sale Representative:<span class="color">*</span></label>
                                    <select class="form-control select2" required name="sale_representative_id">
                                        <option readonly value="">Select One</option>
                                        @foreach($sale_represents as $sale_represent)
                                            <option @if($order_taking->sale_representative_id == $sale_represent->id) selected @endif value="{{$sale_represent->id}}">{{$sale_represent->representative_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label for="name" class="font-weight-bold"> Expected Delivery Date:<span class="color">*</span></label>
                                    <input type="date" id="expected_date" value="{{$order_taking->expected_delivery_date}}" class="form-control" name="expected_delivery_date">
                                </div>
                            </div>






                            <table class="table table-striped" id="myTable">
                                <thead>

                                </thead>
                                <tbody id="acc_table">
                                @foreach(($order_taking->order_takingDetail) as $key=>$order_detail)
                                    @php

                                       $first=json_decode($order_taking->first, true);
                                       if ($first == null){
                                           $first=[];
                                       }
                                       $glass=json_decode($order_taking->glass, true);
                                        if ($glass == null){
                                           $glass=[];
                                       }
                                       $pasting=json_decode($order_taking->pasting, true);
                                         if ($pasting == null){
                                           $pasting=[];
                                       }
                                       $sku_name=json_decode($order_taking->sku_name, true);
                                         if ($sku_name == null){
                                           $sku_name=[];
                                       }
                                       $sku_qty=json_decode($order_taking->sku_qty, true);
                                         if ($sku_qty == null){
                                           $sku_qty=[];
                                       }


                                    @endphp
{{--@dd($first);--}}

                                <tr>
{{--                                        {{dd($order_detail)}}--}}
                                    <td>
                                        <div id="new_block" class="new_block">
                                            @if($key > 0)
                                             <div class="col-md-12">
                                                <button type="button" id="" value="1" class="btn btn-danger pull-right btnDelete"><i class="voyager-trash"></i> </button>
                                             </div>
                                            @endif
                                             <input type="hidden" name="detail_id[]" value="{{$order_detail->id}}">

                                            <div class="col-md-9">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label>
                                                    <input type="text" id="job_name" required class="form-control" value="{{$order_detail->job_name}}" name="job_name[]" autocomplete="off" placeholder="Enter Job Name">
                                                </div>
                                            </div>

                                            <div class="col-md-3">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Job Type:</label>
                                                    <select class="form-control select2" id="dropdown" name="job_type[]">
                                                        <option @if($order_detail->job_type == "METALIZED") selected @endif value="METALIZED">METALIZED</option>
                                                        <option @if($order_detail->job_type == "OFFSET") selected @endif value="OFFSET">OFFSET</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-5">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Board/Paper:<span class="color">*</span></label>
                                                    <select class="form-control select2 board" required name="board_id[]">
                                                        <option readonly value="">Select One</option>
                                                        @foreach($boards as $board)
                                                            <option @if($order_detail->board_id == $board->id) selected @endif  value="{{$board->id}}">{{$board->name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Gram:<span class="color">*</span></label>
                                                    <input type="hidden" id="gram" class="gram1" name="gram[]" value="" disabled="disabled">
                                                    <input type="number" step="any" name="gram[]" disabled="disabled" value="{{$order_detail->gram}}" required class="form-control gram" placeholder="Enter Grammage">
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Pattern/Film:<span class="color">*</span></label>
                                                    <input type="hidden" id="pattern" name="pattern_id[]" value="" disabled="disabled">
                                                    <select class="form-control select2" required id="textInput" name="pattern_id[]">
                                                        <option readonly value="">Select One</option>
                                                        @foreach($patterns as $pattern)
                                                            <option @if($order_detail->pattern_id == $pattern->id) selected @endif value="{{$pattern->id}}">{{$pattern->display_name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>


                                             <table class="table table-striped" id="myTable1">
                                                    <thead>

                                                    </thead>
                                                    <tbody id="acc_table1">
                                                    @foreach($sku_name as $key=> $name)
                                                    <tr>
                                                        <td>
                                                            <div class="col-md-9">
                                                                <div class="form-group" >
                                                                    @if($key == 0)
                                                                    <label class="font-weight-bold" for="name">Sku Name:<span class="color">*</span></label>
                                                                    @endif
                                                                        <select class="form-control select2" required name="sku_name[]">
                                                                            <option readonly value="">Select One</option>
                                                                    @foreach($product as $pro)
                                                                                <option @if($pro->product==$name) selected @endif value="{{$pro->product}}">{{$pro->product}}</option>

                                                                            @endforeach
                                                                        </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    @if($key == 0)
                                                                    <label class="font-weight-bold" for="name">Sku Qty:<span class="color">*</span></label>
                                                                    @endif
                                                                    <input type="number" step="any" required class="form-control sku_qty" value="{{$sku_qty[$key]}}" name="sku_qty[]" id="unit_quantity" placeholder="Enter Sku Quantity">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-1">
                                                                <div class="form-group" >
                                                                    @if($key == 0)
                                                                    <label class="font-weight-bold" for="name">Action:<span class="color">*</span></label>
                                                                    @endif
                                                                    @if($key == 0)
                                                                    <button style="margin-top: 0px" id="btn2" type="button" class="active btn btn-success " > <i class="voyager-plus"></i>  </button>
                                                                    @else
                                                                    <button style="margin-top: 0px" id="btn2" type="button" class="btnDelete btn btn-danger " > <i class="voyager-trash"></i>  </button>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    @endforeach

                                                    </tbody>
                                                    <tr>
                                                        <td>
                                                            <div class="col-md-9">
                                                                <h4 class="float-right">Total Sku Qty:</h4>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    {{--                                                                <label class="font-weight-bold" for="name">Total Sku Qty:<span class="color">*</span></label>--}}
                                                                    <input type="number" step="any" required class="form-control total_sku" name="" id="unit_quantity" placeholder="Total Sku Quantity">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-1">
                                                                {{--                                                            <div class="form-group" >--}}
                                                                {{--                                                                <label class="font-weight-bold " for="name">Action:<span class="color">*</span></label>--}}
                                                                {{--                                                                <button style="margin-top: 0px" class="active btn btn-success " > <i class="voyager-plus"></i>  </button>--}}
                                                                {{--                                                            </div>--}}
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </table>

{{--                                            <div class="col-md-12">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Unit Quantity:<span class="color">*</span></label>--}}
{{--                                                    <input type="number" step="any" required class="form-control hiddenDiv_ed" value="{{$order_detail->unit_quantity}}" name="unit_quantity[]" id="unit_quantity" placeholder="Enter Unit Quantity">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}




                                            <div class="col-md-12">
                                                <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">Job Processing Data</h3>
                                            </div>
                                                <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                    @php
                                                        $check=array_search("white",$first);

                                                    @endphp
{{--                                                    @dd($check,$first);--}}
                                                    <input type="checkbox" id="white" name="first[]" value="white"  {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="white">White&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("cmyk",$first);
                                                    @endphp
                                                    <input type="checkbox" id="cmyk"  name="first[]" value="cmyk" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="cmyk"> CMYK &ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("backsideprinter",$first);
                                                    @endphp
                                                    <input type="checkbox" id="backsideprinter"  name="first[]" value="backsideprinter" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="backsideprinter">Back Side Printer&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("Panton",$first);
                                                    @endphp
                                                    <input type="checkbox" id="pnclr" name="first[]" value="Panton" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="pnclr">Panton Colour&ensp;&ensp;</label2>
                                                    @if(!empty($order_taking->color))
                                                        <div id="pantonclrmv">
                                                        <input type="text"  name="color" style="color:red " value="{{$order_taking->color}}">
                                                </div>
                                                        @endif
{{--                                                    @dd($order_taking->color);--}}
                                                    <div id="pantonclr"></div>


                                                </div>
                                                <br>
                                                <div class="col-md-12" style="background-color: cornflowerblue;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                    @php
                                                        $check=array_search("glassuv",$glass);

                                                    @endphp
                                                    {{--                                                    @dd($check,$first);--}}
                                                    <input type="checkbox" id="glassuv"  name="glass[]" value="glassuv" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="glassuv">Glass UV&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("glass laminated",$glass);

                                                    @endphp
                                                    <input type="checkbox" id="glasslaminated" name="glass[]" value="glass laminated" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="glasslaminated">Glass Laminated&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("dripoff",$glass);

                                                    @endphp
                                                    <input type="checkbox" id="dripoff" name="glass[]" value="dripoff" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="dripoff">Drip off&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("spot glass",$glass);

                                                    @endphp
                                                    <input type="checkbox" id="spotglass" name="glass[]" value="spotglass" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="spotglass">Spot Glass&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("matt lamination",$glass);

                                                    @endphp
                                                    <input type="checkbox" id="mattlamination" name="glass[]" value="matt lamination" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="mattlamination">Matt Lamination&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("soft touch lamination",$glass);

                                                    @endphp
                                                    <input type="checkbox" id="softtouchlamination" name="glass[]" value="soft touch lamination" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="softtouchlamination">Softouch Lamination&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("water varnish",$glass);

                                                    @endphp
                                                    <input type="checkbox" id="watervarnish" name="glass[]" value="water varnish" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="watervarnish">Water Varnish&ensp;&ensp;</label2>

                                                    @php
                                                        $check=array_search("mattuv to laminate",$glass);

                                                    @endphp

                                                    <input type="checkbox" id="mattuvtolaminate" name="glass[]" value="mattuv to laminate" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="mattuvtolaminate">Matt UV to Laminatate&ensp;</label2>
                                                </div>
                                                <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                    <input type="checkbox" id="embossing" name="bossing" value="embossing" {{ $order_taking->bossing == 'embossing' ? 'checked' : '' }} >
                                                    <label2 for="embossing">Eembossing&ensp;&ensp;</label2>
                                                    <input type="checkbox" id="deepembossing" name="bossing" value="deep embossing" {{ $order_taking->bossing == 'deepembossing' ? 'checked' : '' }}>
                                                    <label2 for="deepembossing">Deep Emborsing&ensp;&ensp;</label2>
                                                </div>
                                                <div class="col-md-12" style="background-color: cornflowerblue;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                    <input type="checkbox" id="diecutting" name="cut" value="die cutting" {{ $order_taking->cut == 'die cutting' ? 'checked' : '' }}>
                                                    <label2 for="diecutting">Die Cutting&ensp;&ensp;</label2>
                                                    <input type="checkbox" id="gallutation" name="cut" value="gallutation" {{ $order_taking->cut == 'gallutation' ? 'checked' : '' }}>
                                                    <label2 for="gallutation">Gallutation&ensp;&ensp;</label2>
                                                </div>
                                                <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                    @php
                                                        $check=array_search("silver",$first);

                                                    @endphp
                                                    <input type="checkbox" id="silver"  name="first[]" value="silver"  {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="silver">Silver Foiling</label2>
                                                    @php
                                                        $check=array_search("gold",$first);

                                                    @endphp
                                                    <input type="checkbox" id="gold" name="first[]" value="gold"  {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="gold">Gold Foiling</label2>
                                                </div>
                                                <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                    @php
                                                        $check=array_search("side pasting",$pasting);

                                                    @endphp
                                                    <input type="checkbox" id="sidepasting" name="past[]" value="side pasting" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="vehicle1">Side Pasting&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("no pasting",$pasting);

                                                    @endphp
                                                    <input type="checkbox" id="nopasting" name="past[]" value="no pasting" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="vehicle2">No Pasting&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("auto lock bottom",$pasting);

                                                    @endphp
                                                    <input type="checkbox" id="autolockbottom" name="past[]" value="auto lock bottom" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="vehicle3">Auto Lock Bottom&ensp;&ensp;</label2>
                                                    @php
                                                        $check=array_search("snap lock bottom",$pasting);

                                                    @endphp
                                                    <input type="checkbox" id="snaplockbottom" name="past[]" value="snap lock bottom" {{ $check !== false ? 'checked' : ''}}>
                                                    <label2 for="vehicle1">Snap Lock Bottom&ensp;&ensp;</label2>


                                                </div>





                                            <div class="col-md-12">
                                                <hr>
                                            </div>



                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Is Bench Mark Sample Provided By Customer:&nbsp;&nbsp;&nbsp;

                                                    @if($order_detail->benchMark_sample)
{{--                                                        <label class="form-check-label chk" >--}}

                                                            <input type="checkbox" checked class="form-check-input bench_mark" value="deep-emb">

                                                        </label>

                                                        <input type="hidden" class="new_sample" name="benchMark_sample[]" value="" disabled="disabled">
                                                        <input type="text" class="form-control sample" value="{{$order_detail->benchMark_sample}}" name="benchMark_sample[]" id="sample" style="display: none" placeholder="Enter Sample">
                                                    @else
{{--                                                        <label class="form-check-label chk" >--}}

                                                            <input type="checkbox"  class="form-check-input bench_mark" value="deep-emb">

                                                        </label>

                                                        <input type="hidden" class="new_sample" name="benchMark_sample[]" value="" disabled="disabled">
                                                        <input type="text" class="form-control sample"  name="benchMark_sample[]" id="sample" style="display: none" placeholder="Enter Sample">
                                                    @endif

                                                </div>
                                            </div>
                                                @if(!empty($orderimg))
                                                    <div class="col-md-12">
                                                        <div class="check_img">



                                                            <ul>

                                                                @foreach($orderimg as $key=>$order)
                                                                    <li class="act">
                                                                        <h4><center>{{$order->img_name}}</center></h4>

                                                                        <input type="radio" class="ms" name="img2" style="display: none" value="{{$order->id}}"  {{ $order->id == $order_taking->image ? 'checked' : ''}}/>

                                                                        <input type="radio" class="sss"  name="dimension" value="{{$order->dimension}}" id="cb{{$key}}" /{{ $order->id == $order_taking->image ? 'checked' : ''}}>

                                                                        <label for="cb{{$key}}"><img  src="{{asset('storage/'.$order->name)}}" /></label>

                                                                    </li>
                                                                @endforeach



                                                            </ul>
                                                        </div>
                                                    </div>

                                                @else

                                                @endif
                                                <label class="radio-inline"><!--<input type="radio" class="in_inch" value="inch" name="radio" ><b style="font-size: 10px" >In Inch</b>--></label> <label class="radio-inline ml_0"><input type="radio" class="in_mm" value="mm" name="radio" checked><b style="font-size: 10px" >In mm</b> </label>

                                                <div id="newRow"></div>
                                                <div id="delRow">

                                                    @php
                                                    $as=json_decode($order_taking->dimension);
                                                    $alphabet=json_decode($order_taking->usOrderImg->dimension_name);

                                                    @endphp
{{--                                                    @dd($as);--}}
                                                    @foreach ($as as $key=>$dem)
{{--                                                        @dd($dem);--}}
                                                        <div class="col-md-12">
                                                        <div class="input-group mb-3">
                                                            <input type="hidden" class="convert_unit_check" value="0">
                                                            <label class="text-uppercase">Dimension {{$alphabet[$key]}}</label>
                                                            <input type="text" style="color: red" name="dimensionall[]" class="form-control" value="{{$dem}}" >
                                                        </div>
                                                        </div>
                                                    @endforeach

                                                </div>


                                        </div>
                                    </td>


                                </tr>


                                @endforeach
                                </tbody>
                            </table>

{{--                            <div class="col-md-12">--}}
{{--                                <button type="button" id="btn1" value="1" class="btn btn-success pull-right">Add Further Order</button>--}}
{{--                            </div>--}}
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="font-weight-bold">Any Special Requirment:</label>
                                    <textarea class="form-control" name="special_requirement" rows="6">{{($order_taking->special_requirement)}}</textarea>
                                </div>
                            </div>


                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary save">{{ "Update" }}</button>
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


        document.addEventListener("mousewheel", function(event){
            if(document.activeElement.type === "number"){
                document.activeElement.blur();
            }
        });
        // $('.add').click(function() {
        //     $('.block:last').before('<div class="block"><input type="text" /><span class="remove">Remove Option</span></div>');
        // });
        // $('.optionBox').on('click','.btnDelete',function() {
        //     $(this).parent().remove();
        // });

        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });
        $(document).keyup('.sku_qty',function (){

          total_sku();
        });
        $(document).click('.btnDelete',function (){

          total_sku();
        });
        $(document).ready(function (){

          total_sku();
        });

        function total_sku(){
            var totalsum=0;
            $('.sku_qty').each(function(){
                var inputval=$(this).val();
                if ($.isNumeric(inputval)) {
                    totalsum +=parseFloat(inputval)
                }
            });

            $('.total_sku').val(totalsum);
        }

        $("#btn2").click(function(){

            var btn_val=  parseInt($('#btn2').val());

            var x=$('#acc_table1 tr').length;
            $("#acc_table1").append("<tr> \n" +
                "\n" +
                "                                    <td><input type=\"hidden\" id=\"as"+x+"\">\n" +

                "                                            <div class=\"col-md-9\">\n" +
                "                                                <div class=\"form-group\" >\n" +
                // "                                                    <label class=\"font-weight-bold\" for=\"name\">Sku Name:<span class=\"color\">*</span></label>\n" +
                "                                                            <select class=\"form-control select2\" required name=\"sku_name[]\"> <option readonly value=\"\">Select One</option> </select>    \n" +
                "                                                </div>\n" +
                "                                            </div>\n" +
                "\n" +

                "\n" +

                "                                            <div class=\"col-md-2\">\n" +
                "                                                <div class=\"form-group\" >\n" +
                // "                                                    <label class=\"font-weight-bold\" for=\"name\">Sku Qty:<span class=\"color\">*</span></label>\n" +
                "                                                <input type=\"number\" id=\"gram\" required class=\"sku_qty form-control\" name=\"sku_qty[]\" value=\"\" placeholder=\"Enter Sku Quantity\">\n" +
                "                                                </div>\n" +
                "                                            </div>\n" +
                "                                            <div class=\"col-md-1\">\n" +
                // "                                                    <label class=\"font-weight-bold\" for=\"name\">Action:<span class=\"color\">*</span></label>\n" +
                "                                                <button type=\"button\" id=\"\" value=\"1\" class=\"btn btn-danger  btnDelete\"><i class=\"voyager-trash\"></i> </button>\n" +
                "                                            </div>\n" +
                "\n" +
                "\n" +
                "\n" +
                "                                    </td>\n" +
                "\n" +
                "\n" +
                "                                </tr>");
            var selectorParant = $('select').select2();
            $('.acc_table1').append(selectorParant);
            var selection = $('.customer').find('option:selected');
            var product = selection.data('product');
            console.log(product);
            $.each(product, function(key, value) {
                $('#as'+x).closest('tr').find('select[name="sku_name[]"]').append('<option value="'+ value.product +'">'+ value.product + '</option>');
            });
        });
        $("#btn1").click(function(){

            var btn_val=  parseInt($('#btn1').val());
            // alert(btn_val)

            // alert('a')

            var selectorParant = $('select').select2();
            $('.acc_table').append(selectorParant);
        });


        $("#myTable").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();

        });

        $(document).ready(function(){
            $('tr').each(function (){
                if ($(this).find('.bench_mark').prop("checked") == true)
                {
                    $(this).find('.sample').show().prop('disabled',false);
                    $(this).find('.new_sample').prop('disabled',true);

                }else
                {
                    $(this).find('.sample').hide().prop('disabled',true);
                    $(this).find('.new_sample').prop('disabled',false);
                }
            });
        });
        $("#myTable").on('change', '.board', function () {



            var item =$(this).val();

            // console.log(item)
            var boards = '<?php echo json_encode($boards); ?>';



            var obj = JSON.parse(boards);

            var  data=  getObjects(obj, 'id', item);

            var weight_in_gram=parseInt(data[0].exclude_from_gram);


            $('#exclude_from_gram').val(weight_in_gram);

            // console.log(weight_in_gram)

            if (weight_in_gram == 1)
            {
                $(this).closest("tr").find('.gram').prop('disabled',true);
                $(this).closest('tr').find('.gram1').prop('disabled',false);

            }else
            {
                $(this).closest("tr").find('.gram').prop('disabled',false);
                $(this).closest('tr').find('.gram1').prop('disabled',true);
            }


        });

        $(document).ready(function () {


            $('#myTable tr').each(function () {



            var item1 =$(this).find('.board').val();

            console.log(item1)
            var boards1 = '<?php echo json_encode($boards); ?>';



            var obj1 = JSON.parse(boards1);

            var  data1=  getObjects(obj1, 'id', item1);
             console.log(data1[0])
            var weight_in_gram=parseInt(data1[0].exclude_from_gram);

            console.log(weight_in_gram)
            //
            if (weight_in_gram == 1)
            {
                $(this).closest("tr").find('.gram').prop('disabled',true);
                $(this).closest('tr').find('.gram1').prop('disabled',false);

            }else
            {
                $(this).closest("tr").find('.gram').prop('disabled',false);
                $(this).closest('tr').find('.gram1').prop('disabled',true);
            }


        });
        });


        function getObjects(obj, key, val) {
            var objects = [];
            for (var i in obj) {
                if (!obj.hasOwnProperty(i)) continue;
                if (typeof obj[i] == 'object') {
                    objects = objects.concat(getObjects(obj[i], key, val));
                } else if (i == key && obj[key] == val) {
                    objects.push(obj);
                }
            }
            return objects;
        }
        $(document).click(function(){
            $('tr').each(function (){
                if ($(this).find('.bench_mark').prop("checked") == true)
                {
                    $(this).find('.sample').show().prop('disabled',false);
                    $(this).find('.new_sample').prop('disabled',true);

                }else
                {
                    $(this).find('.sample').hide().prop('disabled',true);
                    $(this).find('.new_sample').prop('disabled',false);
                }
            });
        });

        $(document).click(function(){

            var i=0;
            $('tr').each(function () {

                $(this).find('.job_process').attr('name',i+'job_process[]');
                i++;
                //alert(  $(this).find('.job_process').attr('name'));
                //   $(this).attr('job_process', $(this).attr('job_process') + i);

            });
        });










    </script>




    <script>
        $(document).ready(function() {

                $('tr').each(function () {
                    if( $(this).find('#dropdown').val() == "METALIZED") {
                        $(this).find('#textInput').prop( "disabled", false );
                        $(this).find('#pattern').prop( "disabled", true );
                    } else {
                        $(this).find('#textInput').prop( "disabled", true );
                        $(this).find('#pattern').prop( "disabled", false );
                    }
                });
            });


            $(document).ready(function() {
                $(document).change(function() {
                    $('tr').each(function () {
                        if( $(this).find('#dropdown').val() == "METALIZED") {
                            $(this).find('#textInput').prop( "disabled", false );
                            $(this).find('#pattern').prop( "disabled", true );
                        } else {
                            $(this).find('#textInput').prop( "disabled", true );
                            $(this).find('#pattern').prop( "disabled", false );
                        }
                    });
                });
            });
        $('#pnclr').click(function() {
            $("#pantonclrmv").empty();


            if ($(this).prop("checked") == true) {
                var html = '';
                html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                html += '<input type="text" name="color" class="form-control m-input" placeholder="Enter Colour" autocomplete="off">';
                html += '</div>';

                $('#pantonclr').append(html);
            }
            else{
                $("#pantonclr").empty();

            }
        });
        $('#glassuv').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glasslaminated").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#glasslaminated').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#dripoff').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#glasslaminated").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#spotglass').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#mattlamination').click(function() {
            if ($(this).prop("checked") == true) {

                $("#softtouchlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#softtouchlamination').click(function() {
            if ($(this).prop("checked") == true) {

                $("#mattlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#embossing').click(function() {
            if ($(this).prop("checked") == true) {
                $("#deepembossing").prop("checked", false);
            }

        });        $('#deepembossing').click(function() {
            if ($(this).prop("checked") == true) {
                $("#embossing").prop("checked", false);
            }

        });
        $('#diecutting').click(function() {
            if ($(this).prop("checked") == true) {
                $("#gallutation").prop("checked", false);
            }

        });        $('#gallutation').click(function() {
            if ($(this).prop("checked") == true) {
                $("#diecutting").prop("checked", false);
            }

        });
        $(document).ready(function() {
            $('input[name="dimension"]').click(function () {
                if ($(this).prop("checked") == true) {

                    $(this).closest("li").find('.ms').attr('checked', true);
                    $("img.hover").attr('class', '');
                    // $("li.hover").attr('class', '');

                    $(this).toggleClass("hover");
                    var x = 1;
                    var radioValue = $("input[name='dimension']:checked").val();

                    // alert(radioValue);
                    $("#newRow").empty();
                    $("#delRow").empty();


                    while (x <= radioValue) {
                        var letter = " " + (x + 9).toString(36);
                        // if(x=='1'){
                        //     var m=" A";
                        // }
                        // if(x=='2'){
                        //     var m=" B";
                        // }
                        // if(x=='3'){
                        //     var m=" C";
                        // }
                        // if(x=='4'){
                        //     var m=" D";
                        // }  if(x=='5'){
                        //     var m=" E";
                        // }
                        // if(x=='6'){
                        //     var m=" F";
                        // }
                        var html = '';
                        // html += '<div class="col-md-12">';
                        // html += '<div id="inputFormRow">';
                        // html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                        // html += '<label class="text-uppercase">Dimension' + letter + '</label>';
                        // html += '<input type="number" step="any" name="dimensionall[]" class="form-control m-input" placeholder="Enter Dimension" autocomplete="off">';
                        // html += '</div>';
                        // html += '</div>';
                        // html += '</div>';
                        html += '<div class="text-uppercase col-md-2"> Dimension '+ letter +'  <input placeholder="Enter Dimension" style="margin-top:3px" type="text" name="dimensionall[]" value="" class="form-control"> </div>';

                        $('#newRow').append(html);
                        x++;

                    }
                } else if ($(this).prop("checked") == false) {
                    console.log("Checkbox is unchecked.");
                }
            });
        });
    </script>
    {{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>--}}



    <script>
        // document.querySelector("#today").valueAsDate = new Date();
        var date = new Date();

        //   date.setDate(date.getDate() - 30);
        document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 6);
    </script>


    <script>
        $('select[name="customer_id"]').on('change',function (){
            var selection = $(this).find('option:selected');
            var product = selection.data('product');
            $('select[name="sku_name[]"]').empty();
            $.each(product, function(key, value) {
                $('select[name="sku_name[]"]').append('<option value="'+ value.product +'">'+ value.product + '</option>');
            });
        });
        $(document ).ready(function() {
            var customer_iddd = $('#customer_id').val();

            $.ajax({
                url:'http://127.0.0.1:8000/admin/us-customer-order/customer-productss/'+customer_iddd,
                type: 'GET',
                success: function (response){
                    console.log(response);

                    var dataLengh = response.length
                    if (dataLengh>0){

                        $('.customer_products').append('<option value="">Select One:</option>')
                        $('.customer_products').append('<option value="-1">New Item..?</option>')
                        for (var i=0; i<dataLengh;i++){
                            $('.customer_products').append($(`<option value="${response[i].id}">${response[i].item_name} </option>`))
                        }

                    }else {
                        $('.customer_products').find('option').remove();
                        $('.customer_products').append('<option value="">No Item Available:</option>')
                        $('.customer_products').append('<option value="-1">New Item..?</option>')
                        toastr.error('no record Found')
                    }
                }
            })
            console.log( "ready!" );
        });

        $('#customer_id').on('change',function (){
            var customer_iddd = $('#customer_id').val();
            get_customer_products(customer_iddd)
        })

        function get_customer_products(customer_idd){

            $.ajax({
                url:'http://127.0.0.1:8000/admin/us-customer-order/customer-productss/'+customer_idd,
                type: 'GET',
                success: function (response){
                    console.log(response);

                    var dataLengh = response.length
                    if (dataLengh>0){
                        $('.customer_products').find('option').remove();
                        $('.customer_products').append('<option value="">Select One:</option>')
                        $('.customer_products').append('<option value="-1">New Item..?</option>')
                        for (var i=0; i<dataLengh;i++){
                            $('.customer_products').append('<option value='+ (response[i].id)+'>'+response[i].item_name+'</option>')
                        }

                    }else {
                        $('.customer_products').find('option').remove();
                        $('.customer_products').append('<option value="">No Item Available:</option>')
                        $('.customer_products').append('<option value="-1">New Item..?</option>')
                        toastr.error('no record Found')
                    }
                }
            })
        }

        // Add new item in select
        $('#acc_table1').on('change','.customer_products',function (){
            var newItem = $(this).val()
            var myinput= $(this).closest('.myinput');
            if(newItem== -1 ) {

                var idIndex = $(this).closest('tr').index()
                myinput.empty();
                myinput.append($(`<input type="hidden" class="type" name="mytype[]" value="input">`))

                // $('#newItem'+idIndex).append('<input type="text" id="" name="item_name[]" placeholder="Enter Item Name" required class="form-control item_name filter "><span  class="placeholder">Double Tap  </span>')
                myinput.append('<div class="input-group selectChangeDiv ">\n' +
                    '      <input type="text" id="unit_quantity" name="sku_name[]"  style="border-right: 0px;" placeholder="Enter Item Name" required class="form-control item_name ">\n' +
                    '      <span style=" color: blue;background: transparent; border: 1px solid black; border-left: 0px;" class="input-group-addon selectChange">Double Click Here</span>\n' +
                    '    </div>')


            }
        })

        // Input to select Convert
        $('#acc_table1').on('dblclick','.selectChange',function (){
            var myinput =  $(this).closest('.myinput');
            var thiss = $(this)
            // $(this).remove();
            // $(this).closest('.selectChangeDiv').remove();
            myinput.empty();
            myinput.append($(`<input type="hidden" class="type" name="mytype[]" value="select">`))
            var idIndex = $(this).closest('tr').index()
            // $('#newItem'+idIndex).append('<input type="text" id="" name="item_name[]" placeholder="Enter Item Name" required class="form-control item_name filter "><span  class="placeholder">Double Tap  </span>')
            myinput.append('<select name="sku_name[]" required id="" class="form-control select2 customer_products" >\n' +
                '                                                <option value="">Select One:<span class="color">*</span></option>\n' +
                '                                            </select>')



            var customer_id = $('#customer_id').val();


            if(customer_id){
                $.ajax({
                    url: 'http://127.0.0.1:8000/admin/us-customer-order/customer-productss/'+customer_id,
                    type: 'GET',
                    success: function (response){


                        var dataLengh = response.length
                        if (dataLengh>0){
                            myinput.closest('tr').find('.customer_products option').remove();
                            myinput.find('.customer_products').append('<option value="">Select One:</option>')
                            myinput.closest('tr').find('.customer_products').append('<option value="-1">New Item..?</option>')

                            for (var i=0; i<dataLengh;i++){
                                myinput.find('.customer_products').append('<option value='+response[i].id+'>'+response[i].item_name+'</option>')
                            }

                        }else {
                            $('.customer_products').find('option').remove();
                            $('.customer_products').append('<option value="">No Item Available:</option>')
                            $('.customer_products').append('<option value="-1">New Item..?</option>')
                            // $('.customer_products').append('<option value="">Select Customer:</option>')
                            // toastr.error('no record Found')
                        }
                    }
                })
            }


            var selectorParant = $('select').select2();
            $('.acc_table1').append(selectorParant);
            var selectorParant = $('select').select2({width:'100%'});


            $(this).closest('.selectChangeDiv').remove();
            // alert('"'+thisId+'"')
        })


        // it ads select -> input functionality on add line
        function ajaxCall(){
            var customer_id = $('#customer_id').val();
            if(customer_id){
                $.ajax({
                    url: 'http://127.0.0.1:8000/admin/us-customer-order/customer-productss/'+customer_id,
                    type: 'GET',
                    success: function (response){
                        console.log(response);

                        var dataLengh = response.length
                        if (dataLengh>0){
                            $('#acc_table1 tr:last').find('.customer_products option').remove();
                            $('#acc_table1 tr:last').find('.customer_products').append('<option value="">Select One:</option>')
                            $('#acc_table1 tr:last').find('.customer_products').append('<option value="-1">New Item..?</option>')

                            for (var i=0; i<dataLengh;i++){
                                $('#acc_table1 tr:last').find('.customer_products').append('<option value='+response[i].id+'>'+response[i].item_name+'</option>')
                            }

                        }else {
                            $('.customer_products').find('option').remove();
                            $('.customer_products').append('<option value="">No Item Available:</option>')
                            $('.customer_products').append('<option value="-1">New Item..?</option>')
                            // $('.customer_products').append('<option value="">Select Customer:</option>')
                            // toastr.error('no record Found')
                        }
                    }
                })
            }
        }
        $('#silver').click(function() {
            // alert('as');
            if ($(this).prop("checked") == true) {
                $("#gold").prop("checked", false);
            }

        });        $('#gold').click(function() {
            if ($(this).prop("checked") == true) {
                $("#silver").prop("checked", false);
            }

        });
    </script>
@stop
