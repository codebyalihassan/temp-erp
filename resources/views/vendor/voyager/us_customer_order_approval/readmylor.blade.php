@extends('voyager::master')
@php  @$jobcardss=App\Models\UsCustomerOrder::first(); @endphp
@can('read',@$jobcardss)
{{--    @dd($order_taking)--}}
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
            height: 270px;
            width: 270px;
            transition-duration: 0.2s;
            transform-origin: 50% 50%;
            filter: contrast(100%);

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
        .qtyss{
            color: green;
        }
        .table-striped{
            background: #f7f7f7!important;
        }

        /*.bg-new{*/
        /*border-left: 6px solid red;*/
        /*background-color: lightgrey;*/
        /*}*/
        /*label{*/
        /*color: #0c0c0c;*/
        /*}*/
        .page-title {
            display: inline-block;
            font-size: 18px;
            line-height: 43px;
            margin-top: 3px;
            color: #555;
            position: relative;
            padding-left: 75px;
            font-weight: 700;
            margin-right: 20px;
        }

        .voyager .app-footer {
            opacity: .7;
            color: #353d47;
            width: 100%;
            text-align: right;
            padding: 10px 0;
            background: #fff;
            left: 0;
            display: none;
        }

        @media print {
            @page {
            margin: -20px;
                margin-top: -40px;
                /*padding-left: -20px;*/
            }

            html, body {
                margin: 0cm;
                /*width: 210mm;*/
                /* height: 297mm; */
                /*height: 282mm;*/
                font-size: 8px;
                background: #FFF;
                overflow: visible;
            }

            #bodyprint {
                width: 100%;
                height: auto;
                margin-top: 0px;


            }

            #butn {
                display: none;
                position: absolute;
            }

            #butna1 {
                display: none;
                position: absolute;
            }

            #butna2 {
                display: none;
                position: absolute;
            }

            #butna3 {
                display: none;
                position: absolute;
            }

            #butna4 {
                display: none;
                position: absolute;
            }

            #butna5 {
                display: none;
                position: absolute;
            }

            #butna6 {
                display: none;
                position: absolute;
            }

            .voyager .app-footer {
                opacity: .7;
                color: #353d47;
                width: 100%;
                text-align: right;
                padding: 10px 0;
                background: #fff;
                left: 0;
                display: none;
            }

            #page-title1 {
                padding-top: 0px;
                height: 0px;
                margin-top: 0px;
            }

            .real_reqdiv {
                position: absolute;
            }

            .print-visibility-hide {
                visibility: hidden !important;
            }

            .page-break {
                display: block;
                clear: both;
                page-break-after: always;
            }

            .br {
                display: block;
            }
        }
        .row{
            line-height: 1.6;

        }

    </style>

@section('page_header')
    <P class="page-title" id="page-title1">
        <i class=""></i>
        {{--{{ __('voyager::generic.viewing') }}--}}

        <a href="{{url('#')}}" onclick="myFunction()" id="butn" class="btn btn-info customBtn">
            <span class="glyphicon glyphicon-pencil"></span>&nbsp;
            {{ __('Print') }}
        </a>
<input type="hidden" value="Order # {{sprintf('%04d',$order_taking->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime($order_taking->job_date))}}"  id="as">

        <script>
            function myFunction() {
                $('.info').show();
                $('.special_req').show();
                $('.br').show();
                $('.infowithoutloop').hide();
                $('.real_reqdiv').hide();
                document.title =$('#as').val();

                window.print();
                $('.info').hide();
                $('.special_req').hide();
                $('.br').hide();
                $('.infowithoutloop').show();
                $('.real_reqdiv').show();
            }
        </script>


    </P>

@stop

@section('content')
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <div class="page-content read container">
        <div class="col-md-1"></div>

        <div class="col-md-10">
            <div class="panel panel-bordered">

                <div class="panel-body">
                    <div id="printpage">
                        <div class="row">
                            <center><img src="{{asset('images/newlogo.jpeg')}}" style="height: 50px;width: 30%">
                            </center>
                        </div>
                        <br>
                        <div class="row " style="text-align: center">
                            <div class="col-md-6 col-sm-6 col-xs-6" style="margin-bottom: 0px">
                                <p style="font-size: 25px;font-weight: bolder;margin-bottom: 10px;">Order #

                                    {{sprintf('%04d',$order_taking->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime($order_taking->job_date))}}
                                </p>
                            </div>

                            <div class="col-md-6 col-sm-6 col-xs-6" style="margin-bottom: 10px">
                                @php


                                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$order_taking->ref_order_id)."-".date('Y-m', strtotime($order_taking->job_date))  , "C128",2,50) . '" alt="barcode"   />';
                                @endphp
                            </div>
                        </div>

                        <div class="row">
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                                <div style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont">ORDER DATE</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;" class="form-control1"><p
                                        class="textfont">{{date('d-m-Y', strtotime($order_taking->job_date))}}</p>
                                </div>
                            </div>


                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-5 col-sm-5 col-xs-5">
                                <div style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont">Expected Order Delivery Date</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;" class="form-control-last"><p
                                        class="textfont">{{date('d-m-Y', strtotime($order_taking->expected_delivery_date))}}</p>
                                </div>
                            </div>
                        </div>

                        {{--                    <h4 class="order_detail">Order Detail</h4>--}}
                        @php
                            $num=count($order_taking->order_takingDetail)
                        @endphp
                        @foreach($order_taking->order_takingDetail as $key=>$order_detail)
                            @php
                                $var = NULL;
                            $first=json_decode($order_taking->first, true);
                              if(empty($first)){
                                  $first=array($var);
                              }

                            $glass=json_decode($order_taking->glass, true);
                               if(empty($glass)){
                                  $glass=array($var);
                              }                            $pasting=json_decode($order_taking->pasting, true);
                                   if(empty($pasting)){
                                  $pasting=array($var);
                              }
                            $bossing=array($order_taking->bossing);
                            $cut=array($order_taking->cut);
                            $a=array_merge($first,$glass,$pasting,$bossing,$cut);
                           $a=array_filter($a);
                           $a=array_values($a);

                           $count1=count($a);
                           $count2=count($a);
                           $sku_name=json_decode($order_taking->sku_name, true);
                              if(empty($sku_name)){
                                  $sku_name=array();
                              }
                           $sku_qty=json_decode($order_taking->sku_qty, true);
                              if(empty($sku_qty)){
                                  $sku_qty=array();
                              }

                            @endphp
                            {{--                        @dd($count1,$a);--}}

                            {{--                        <div class="row">--}}
                            {{--                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6"><div style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">Expected Order Delivery Date</p></div></div>--}}
                            {{--                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6"><div style="margin: 0px;" class="form-control-last1"><p class="textfontchk1">{{date('d-m-Y', strtotime($order_taking->expected_delivery_date))}}</p></div></div>--}}
                            {{--                        </div>--}}

                            <div class="row">
                                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                         class="form-control1"><p class="simplefont">CUSTOMER NAME</p></div>
                                </div>
                                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9">
                                    <div style="margin: 0px;" class="form-control-last"><p
                                            class="textfontchk1 as">{{@$order_taking->customer->company_name}}</p>
                                    </div>
                                </div>


                            </div>

                            {{--                            <div class="row">--}}
                            {{--                                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1a"><p class="simplefont">Dimension</p></div></div>--}}
                            {{--                                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9"><div style="margin: 0px;" class="form-control-bottom"><p class="textfontchk1">{{@$order_taking->dimension}}</p></div></div>--}}

                            {{--                            </div>--}}
                    </div>
                    {{--                        <br class="br" style="display: none;">--}}
                    {{--                        <h4 class="order_detail">Order Detail# {{$key+1}}</h4>--}}
                    <div class="row ">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1"><p class="simplefont">JOB NAME</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9">
                            <div style="margin: 0px;" class="form-control-last"><p
                                    class="textfontchk1">{{$order_detail->job_name}}</p></div>
                        </div>

                    </div>
                    <div class="row ">

                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                        <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                             class="form-control1"><p class="simplefont">Order Urgency</p></div>
                    </div>
                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                        <div style="margin: 0px;" class="form-control1"><p
                                class="textfontchk1">@if($order_taking->order_urgency==1) Standard @else Rush @endif</p></div>
                    </div>
                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                        <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                             class="form-control1"><p class="simplefont">Thickness</p></div>
                    </div>
                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                        <div style="margin: 0px;" class="form-control-last1"><p
                                class="textfont">{{$order_taking->thickness}} μm</p></div>
                    </div>
                    </div>

                    {{--                    <div class="row">--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">UNIT QUANTITY</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6"><div style="margin: 0px;" class="form-control1"><p class="textfont">{{$order_detail->unit_quantity}}</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">UNIT PRICE</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;" class="form-control-last1"><p class="textfont">--}}
                    {{--                                        {{$order_detail->unit_price}}--}}
                    {{--                                    </p></div></div>--}}

                    {{--                    </div>--}}
                    <div class="row">

                    </div>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-10 col-sm-10 col-xs-10"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">SKU NAME</p></div></div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control-last"><p class="simplefont">SKU QTY</p></div></div>

                    </div>
                    @foreach($sku_name as $key=>$name)
                        <div class="row">
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-10 col-sm-10 col-xs-10"><div style="margin: 0px;" class="form-control2"><p class="textfontchk1" style="@if(strlen($name)>65) font-size: 12px @else font-size: 14px @endif">{{$name}}</p></div></div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;" class="form-control-last"><p class="textfont">{{$sku_qty[$key]}}</p></div></div>

                        </div>
                    @endforeach

                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1"><p class="simplefont">Is Bench Mark</p></div>
                        </div>

                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-5 col-sm-5 col-xs-5">
                            <div style="margin: 0px;" class="form-control1"><p class="textfont">
                                    {{@$order_detail->benchMark_sample}}
                                </p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1"><p class="simplefont">Total Sku</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;" class="form-control-last"><p
                                    class="textfont">{{array_sum($sku_qty)}}</p></div>
                        </div>

                    </div>

                    {{--                    <div class="row">--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">SHEET AS ORDER</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;" class="form-control2"><p class="textfontchk1">{{'2000'}}</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">WASTE</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;" class="form-control-last"><p class="textfont">{{'200'}}</p></div></div>--}}

                    {{--                    </div>--}}
                    {{--                    <div class="row">--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">SHEET REQUIRED</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;background-color:  black!important;-webkit-print-color-adjust: exact;" class="form-control2"><p style="color:white!important;-webkit-print-color-adjust: exact;" class="textfontchk1">{{'2500'}}</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontremark">REMARKS</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6"><div style="margin: 0px;" class="form-control-last"><p class="textfont">{{'Remarks'}}</p></div></div>--}}
                    {{--                    </div>--}}
                    {{--                    <div class="row">--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">SHEET SIZE</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">WIDTH</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;" class="form-control2"><p class="textfontchk1">{{'625'}}</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">CUT OFF</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;" class="form-control2"><p class="textfontchk1">{{'440'}}</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control-last"><p class="textfontchk">SIZE IN MM</p></div></div>--}}

                    {{--                    </div>--}}

                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                            <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                                 class="form-control-fullcol"><p
                                    style="color:white!important;-webkit-print-color-adjust: exact;"
                                    class="simplefont text-uppercase">Pouch Making Detail</p></div>
                        </div>

                    </div>
                    <center>
                    <div class="row">

                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1"><p class="simplefont text-uppercase">Child Resistant</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1"><p class="simplefont text-uppercase">Tear Notch</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control-last"><p class="simplefont text-uppercase">Zipper</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-controlnew"><p class="simplefont text-uppercase">Hang Hole({{$order_taking->hole}})</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-controlnew"><p class="simplefont">Euro</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-controlnewl"><p class="simplefont">Round</p></div>
                        </div>


                </div>
                    <div class="row">

                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1">
                                @if($order_taking->child_resistant==1)

                                    <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                @else
                                    <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                    @endif


                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1">
                                @if($order_taking->tear_notch==1)

                                    <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                @else
                                    <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                @endif

                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control-last">
                                @if($order_taking->zipper==1)

                                    <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                @else
                                    <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                @endif
                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-controlnew">
                                @if($order_taking->hanghole==1)

                                    <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                @else
                                    <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                @endif
                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-controlnew">
                                @if($order_taking->hole=='euro')

                                    <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                @else
                                    <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                @endif
                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-controlnewl">
                                @if($order_taking->hole=='round')

                                    <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                @else
                                    <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                @endif
                            </div>
                        </div>


                    </div>
                    </center>

                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                            <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                                 class="form-control-fullcol"><p
                                    style="color:white!important;-webkit-print-color-adjust: exact;"
                                    class="simplefont text-uppercase">Pouch Finishing Details</p></div>
                        </div>

                    </div>

                    <center>
                        <div class="row">

                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">

                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont">Glass</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont">Matt</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont">Matt+SpotUV</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont">Softtouch</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont">Softtouch+SpotUV</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control-last"><p class="simplefont"></p></div>
                            </div>


                        </div>
                        <div class="row">

                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1">

                                    @php
                                        $check=array_search("Glass",$glass);

                                    @endphp
                                    @if($check!==false)

                                        <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                    @else
                                        <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                    @endif


                                </div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1">
                                        @php
                                            $check=array_search("Matt",$glass);

                                        @endphp
                                        @if($check!==false)
                                        <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                    @else
                                        <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                    @endif

                                </div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1">
                                    @php
                                        $check=array_search("Matt+SpotUV",$glass);

                                    @endphp
                                    @if($check!==false)
                                        <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                    @else
                                        <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                    @endif
                                </div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1">
                                    @php
                                        $check=array_search("Softtouch",$glass);

                                    @endphp
                                    @if($check!==false)
                                        <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                    @else
                                        <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                    @endif
                                </div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1">
                                    @php
                                        $check=array_search("Softtouch+SpotUV",$glass);

                                    @endphp
                                    @if($check!==false)
                                        <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>
                                    @else
                                        <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                                    @endif
                                </div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control-last">

                                </div>
                            </div>


                        </div>
                    </center>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                            <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                                 class="form-control-fullcol"><p
                                    style="color:white!important;-webkit-print-color-adjust: exact;"
                                    class="simplefont text-uppercase">Layer Composition({{$order_taking->layer_no}})</p></div>
                        </div>

                    </div>

                    <center>
                        <div class="row">

                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont text-uppercase">Layer 1</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont text-uppercase">Layer 2</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control1"><p class="simplefont text-uppercase">Layer 3</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                                <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                     class="form-control-last"><p class="simplefont text-uppercase">Layer 4</p></div>
                            </div>



                        </div>
                        @php

                            $layers=json_decode($order_taking->layer);
                        @endphp
                        <div class="row">
                            @php
                                $x=0;
                            @endphp
                            @foreach ($layers as $key=>$layer)



                                {{--                                    <input type="number" name="dimension[]" class="form-control m-input" value="{{$dem}}" readonly autocomplete="off">--}}
                                @if($x==3)
                                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                                        <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                             class="form-control-last"><p class="simplefont">{{$layer}}</p></div>
                                    </div>

                                @else

                                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                                        <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                             class="form-control1"><p class="simplefont">{{$layer}}</p></div>
                                    </div>
                                @endif
                                @php
                                    $x++;
                                @endphp
                            @endforeach

                            @while($x<4)

                                @if($x==3)
                                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                                        <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                             class="form-control-last"><p class="simplefont"></p></div>
                                    </div>
                                @else
                                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                                        <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                             class="form-control1"><p class="simplefont"></p></div>
                                    </div>
                                @endif

                                @php
                                    $x++;
                                @endphp
                            @endwhile

                        </div>
                    </center>


{{--                    <div class="row">--}}
{{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">--}}
{{--                            <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"--}}
{{--                                 class="form-control-fullcol"><p--}}
{{--                                    style="color:white!important;-webkit-print-color-adjust: exact;"--}}
{{--                                    class="simplefont">Layers Composition</p></div>--}}
{{--                        </div>--}}

{{--                    </div>--}}
{{--                    <div class="row">--}}
{{--                        @php--}}

{{--                            $layers=json_decode($order_taking->layer);--}}
{{--                                                    $x=0;--}}

{{--                        @endphp--}}
{{--                        @foreach($layers as $key=>$layer)--}}

{{--                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">--}}
{{--                                <div style="padding: 4px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"--}}
{{--                                     class="form-control12"><p class="textfontchk12">Layer {{$key+1}}:-> <span style="color: red">({{$layer}})</span>--}}
{{--                                        </p></div>--}}
{{--                            </div>--}}
{{--                            @php--}}
{{--                                $x++;--}}
{{--                            @endphp--}}
{{--                        @endforeach--}}
{{--                        @while($x<4)--}}

{{--                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">--}}
{{--                                <div style="padding: 4px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"--}}
{{--                                     class="form-control12"><p class="textfontchk12">--}}
{{--                                    </p></div>--}}
{{--                            </div>--}}
{{--                            @php--}}
{{--                                $x++;--}}
{{--                            @endphp--}}
{{--                        @endwhile--}}

{{--                    </div>--}}
{{--                    <div class="row">--}}
@php

$layers=json_decode($order_taking->layer);
@endphp
{{--                        @foreach($layers as $layer)--}}

{{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">--}}
{{--                        <div style="padding: 4px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"--}}
{{--                             class="form-control12"><p class="textfontchk12">--}}
{{--                               {{$layer}}</p></div>--}}
{{--                    </div>--}}
{{--                            @php--}}
{{--                                $x++;--}}
{{--                            @endphp--}}
{{--                        @endforeach--}}
{{--                        @while($x<4)--}}

{{--                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">--}}
{{--                                <div style="padding: 4px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"--}}
{{--                                     class="form-control12"><p class="textfontchk12">--}}
{{--                                        </p></div>--}}
{{--                            </div>--}}
{{--                            @php--}}
{{--                            $x++;--}}
{{--                            @endphp--}}
{{--                        @endwhile--}}

{{--                    </div>--}}

                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                            <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                                 class="form-control-fullcol"><p
                                    style="color:white!important;-webkit-print-color-adjust: exact;"
                                    class="simplefont text-uppercase">Image</p></div>
                        </div>
                    </div>
                    {{--                    <div class="row">--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk">EMBOSSING</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk">DIE CUTTING</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk">SIDE PASTING</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk">CRUSH BOTTOM</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk">LOCK BOTTOM</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk">WINDOW</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk">DEEP EMB</p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk"></p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk"></p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk"></p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-controlchk"><p class="textfontchk"></p></div></div>--}}
                    {{--                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"><div style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control-last"><p class="textfontchk"></p></div></div>--}}

                    {{--                    </div>--}}
                    @endforeach
                    <div class="row">

                        <div class="form-control-bottom2 form-control">
                            @php
                                $as=json_decode($order_taking->dimension);
                                $alphabet=json_decode($order_taking->usOrderImg->dimension_name);

                            @endphp
                            <div style="padding: 0px;" class="col-md-4 col-sm-4 col-xs-4">
                                <table class="table table-bordered" style="width: 100%">
                                    <thead>
                                    <tr >
                                        <th style="padding: 7px;text-align: center" colspan="2" scope="col">DIMENSIONS</th>
                                    </tr>
                                    <tr >
                                        <th style="font-size: 14px;padding: 5px;font-weight: bolder" scope="col">Dimension Name</th>
                                        <th style="font-size: 14px;padding: 5px;font-weight: bolder" scope="col">Value</th>
                                    </tr>
                                    <tbody>
                                    @foreach ($as as $key=>$dem)

                                        <tr>
                                            <td class="text-uppercase" style="font-size: 14px;padding: 5px">Dimension {{$alphabet[$key]}}</td>
                                            <td style="font-size: 14px;padding: 5px">{{$dem}} {{$order_taking->unit}}</td>
                                        </tr>
                                        {{--                                    <input type="number" name="dimension[]" class="form-control m-input" value="{{$dem}}" readonly autocomplete="off">--}}
                                    @endforeach
                                    </tbody></table>
                                {{--                            @foreach ($as as $key=>$dem)--}}
                                {{--                                --}}
                                {{--                                <div class="input-group mb-4"><input type="hidden" class="convert_unit_check" value="0">--}}
                                {{--                                    <label class="text-uppercase">Dimension {{$alphabet[$key]}} : {{$dem}}   </label> mm--}}
                                {{--                                    --}}{{--                                    <input type="number" name="dimension[]" class="form-control m-input" value="{{$dem}}" readonly autocomplete="off">--}}
                                {{--                                </div>--}}
                                {{--                            @endforeach--}}
                            </div>

{{--                            <div class="col-md-1 col-sm-1 col-xs-1"></div>--}}
                            <div class="col-md-2 col-sm-2 col-xs-2"></div>

                            <div style="padding: 0px;" class="col-md-5 col-sm-5 col-xs-5"><label><img
                                        style="filter: contrast(100%);"
                                        src="{{asset('storage/'.@$order_taking->usOrderImg->name)}}"></label></div>
                            <div class="col-md-1 col-sm-1 col-xs-1"></div>


                            {{--
                                                 @dd($as)--}}

{{--                            <div style="padding: 0px;" class="col-md-3 col-sm-3 col-xs-3">--}}
{{--                                    <table class="table table-bordered" style="width: 100%">--}}
{{--                                        <thead>--}}
{{--                                        <tr>--}}
{{--                                            <th colspan="2" style="font-size: 14px;padding: 5px;font-weight: bolder;text-align: center" scope="col">Layer Composition</th>--}}
{{--                                        </tr>--}}
{{--                                        <tr>--}}
{{--                                            <th style="font-size: 14px;padding: 5px;font-weight: bolder" scope="col">SR.</th>--}}
{{--                                            <th style="font-size: 14px;padding: 5px;font-weight: bolder" scope="col">Value</th>--}}
{{--                                        </tr>--}}
{{--                                        <tbody>--}}
{{--                            @foreach ($layers as $key=>$layer)--}}

{{--                                            <tr>--}}
{{--                                                <td style="font-size: 14px;padding: 5px">Layer {{$key+1}}</td>--}}
{{--                                                <td style="font-size: 14px;padding: 5px">{{$layer}}</td>--}}
{{--                                            </tr>--}}
{{--                                    --}}{{--                                    <input type="number" name="dimension[]" class="form-control m-input" value="{{$dem}}" readonly autocomplete="off">--}}
{{--                            @endforeach--}}
{{--                                        </tbody></table>--}}
{{--                                </div>--}}

                        </div>
                    </div>
                    <div class="row">

                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                            <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                                 class="form-control-fullcol"><p
                                    style="color:white!important;-webkit-print-color-adjust: exact;"
                                    class="simplefont text-uppercase">Any Special Requirement</p></div>
                        </div>

                    </div>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px" class="col-md-12 col-sm-12 col-xs-12"><textarea
                                class="form-control-bottom form-control"
                                rows="3">{{$order_taking->special_requirement}}</textarea></div>

                    </div>

                    {{--                    @dd($order_taking);--}}
                    <button dataid2="{{$order_taking->id}}" class="btn btn-success pull-right customBtn deleteCustom2" style="text-decoration: none; font-size: 12px;padding: 5px 7px;margin-right: 20px;margin-right: 13px">
                        <span>Approve</span>
                    </button>
                    <button dataid="{{$order_taking->id}}" class="btn btn-danger pull-right customBtn deleteCustom" style="margin-right: 7px;text-decoration: none; font-size: 12px;padding: 5px 7px">
                        <span>Reject</span>
                    </button>
                    <div class="modal fade" id="myModal" role="dialog">
                        <div class="modal-dialog">

                            <!-- Modal content-->
                            <div class="modal-content">
                                <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    <h4 class="modal-title" style="text-align: left">&nbsp;Are you sure you want to Reject this Order ?</h4>
                                </div>
                                <div class="modal-footer">

                                    <form action="{{url('admin/approve-customer-orders/'.$order_taking->id)}}" method="post">
                                        {{csrf_field()}}
                                        @method('put')
                                        <label style="float: left">Comment</label>
                                        <input type="text" required name="comment" class="form-control">
                                        <br>
                                        <input type="hidden" value="2" name="status">
                                        <input type="hidden" name="deleteid" id="deleteid">
                                        <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Reject it!</button>
                                        <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>

                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>
                    <div class="modal fade" id="myModal2" role="dialog">
                        <div class="modal-dialog">

                            <!-- Modal content-->
                            <div class="modal-content">
                                <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    <h4 class="modal-title" style="text-align: left">&nbsp;Are you sure you want to Approve this Order ?</h4>
                                </div>
                                <div class="modal-footer">

                                    <form action="{{url('admin/approve-customer-orders/'.$order_taking->id)}}" method="post">
                                        {{csrf_field()}}
                                        @method('put')

                                        <br>
                                        <input type="hidden" value="1" name="status">
                                        <input type="hidden" name="deleteid" id="deleteid2">
                                        <button type="submit" class="btn btn-success pull-right" style="background-color:green ; color:#fff; border-color:#FA2A00;">Yes, Approve it!</button>
                                        <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>

                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>







    {{-- Single delete modal --}}

    </div><!-- /.modal -->






    {{--    <div class="container" style="margin-top: 25px">--}}
    {{--        <div class="row">--}}
    {{--            <div class="col-md-12">--}}
    {{--                <div class="btn-toolbar">--}}
    {{--                    @if(Auth::user()->hasRole('ceo'))--}}
    {{--                        <button dataid="{{@$jobcard->id}}" id="butna1" class="btn btn-danger customBtn deleteCustom" >--}}
    {{--                            <i class="voyager-trash"></i> <span>Delete</span>--}}
    {{--                        </button>--}}
    {{--                    @elseif(Auth::user()->hasRole('admin'))--}}
    {{--                        <button dataid="{{@$jobcard->id}}" id="butna1" class="btn btn-danger customBtn deleteCustom" >--}}
    {{--                            <i class="voyager-trash"></i> <span>Delete</span>--}}
    {{--                        </button>--}}
    {{--                    @endif--}}
    {{--                    <div class="modal fade" id="myModal" role="dialog">--}}
    {{--                        <div class="modal-dialog">--}}

    {{--                            <!-- Modal content-->--}}
    {{--                            <div class="modal-content">--}}
    {{--                                <div class="modal-header" style="background-color:#FA2A00;color:#fff;">--}}
    {{--                                    <button type="button" class="close" data-dismiss="modal">&times;</button>--}}
    {{--                                    <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this Event ?</h4>--}}
    {{--                                </div>--}}
    {{--                                <div class="modal-footer">--}}

    {{--                                    <form action="{{url('admin/job-cards/destroy')}}" method="post">--}}
    {{--                                        {{csrf_field()}}--}}
    {{--                                        {{method_field('DELETE')}}--}}
    {{--                                        <input type="hidden" name="deleteid" id="deleteid">--}}
    {{--                                        <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Delete it!</button>--}}
    {{--                                        <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>--}}

    {{--                                    </form>--}}
    {{--                                </div>--}}
    {{--                            </div>--}}

    {{--                        </div>--}}
    {{--                    </div>--}}
    {{--                    @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('ceo') || Auth::user()->hasRole('marketing') )--}}
    {{--                        <a href='{{url("admin/job-cards/{@$jobcard->id}/edit")}}' id="butna2" class="btn btn-primary des" >--}}
    {{--                            <i class="voyager-edit"></i><span>Edit</span>--}}
    {{--                        </a>--}}
    {{--                    @endif--}}
    {{--                    @if(Auth::user()->hasRole('ceo'))--}}
    {{--                        <button dataid="{{@$jobcard->id}}" class="btn btn-warning customBtn approveCustom" >--}}
    {{--                            <i class="voyager-upload"></i> <span>Approval Required</span>--}}
    {{--                        </button>--}}

    {{--                        <div class="modal fade" id="myModalapp" role="dialog">--}}
    {{--                            <div class="modal-dialog">--}}

    {{--                                <!-- Modal content-->--}}
    {{--                                <div class="modal-content">--}}
    {{--                                    <div class="modal-header" style="background-color:#f39c12;color:#fff;">--}}
    {{--                                        <button type="button" class="close" data-dismiss="modal">&times;</button>--}}
    {{--                                        <h4 class="modal-title" style="text-align: left"><i class="voyager-upload"></i>&nbsp;Are you sure you want to Approve this?</h4>--}}
    {{--                                    </div>--}}
    {{--                                    <div class="modal-footer">--}}
    {{--                                        @if(@$jobcard->is_active == 0 )--}}
    {{--                                            <form action="{{url('admin/activation/activate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('patch')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Approve it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @else--}}
    {{--                                            <form action="{{url('admin/activation/deactivate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('PUT')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Delete it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @endif--}}
    {{--                                    </div>--}}
    {{--                                </div>--}}

    {{--                            </div>--}}
    {{--                        </div>--}}
    {{--                    @elseif(Auth::user()->hasRole('admin'))--}}

    {{--                        <button dataid="{{@$jobcard->id}}" class="btn btn-warning customBtn approveCustom" >--}}
    {{--                            <i class="voyager-upload"></i> <span>Approval Required</span>--}}
    {{--                        </button>--}}

    {{--                        <div class="modal fade" id="myModalapp" role="dialog">--}}
    {{--                            <div class="modal-dialog">--}}

    {{--                                <!-- Modal content-->--}}
    {{--                                <div class="modal-content">--}}
    {{--                                    <div class="modal-header" style="background-color:#f39c12;color:#fff;">--}}
    {{--                                        <button type="button" class="close" data-dismiss="modal">&times;</button>--}}
    {{--                                        <h4 class="modal-title" style="text-align: left"><i class="voyager-upload"></i>&nbsp;Are you sure you want to Approve this?</h4>--}}
    {{--                                    </div>--}}
    {{--                                    <div class="modal-footer">--}}
    {{--                                        @if(@$jobcard->is_active == 0 )--}}
    {{--                                            <form action="{{url('admin/activation/activate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('patch')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Approve it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @else--}}
    {{--                                            <form action="{{url('admin/activation/deactivate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('PUT')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Delete it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @endif--}}
    {{--                                    </div>--}}
    {{--                                </div>--}}

    {{--                            </div>--}}
    {{--                        </div>--}}

    {{--                    @endif--}}
    {{--                </div>--}}
    {{--            </div>--}}
    {{--        </div>--}}

    {{--    </div>--}}
    <style>
        .form-control1 {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-controlnew {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            /*border: 2px solid;*/

            border-top:2px solid;
            /*border-right: 2px solid;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-controlnewl {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            /*border: 2px solid;*/

            border-top:2px solid;
            border-right: 2px solid;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-control12 {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            /*padding: 9px 1px 1px 14px;*/
            /*padding: .375rem .75rem;*/
            font-size: 2rem;
            line-height: 1;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-control1a {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control2 {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .order_detail {
            margin-top: -4px;
            text-align: center;
            font-weight: bold;
        }

        .form-controlchk {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 3px 1px 1px 4px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-fullcol {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 7px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-right: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-last {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-last1 {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 5px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-bottom {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-bottom2 {
            display: block;
            width: 100%;
            height: calc(7.5cm + 11px);
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .textfont {
            font-size: 15px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontchk {
            font-size: 9px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontchk12 {
            font-size: 12px;
            margin: 0px;
            font-weight: 700;
        }
        .textfontremark {
            padding: 9px 5px 2px 3px;
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontremarknew {
            padding: 0px;
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .simplefont {
            font-weight: bold;
        }

        .textfontchk1 {
            font-size: 18px;
            font-weight: 600;
            margin-top: -4px;

        }

        .textcustomer {
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .form_customer {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 5px 1px 1px 14px;
            /* padding: .375rem .75rem; */
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /* border-radius: .25rem; */
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .as {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
    </script>

    <script>
        $(document).ready(function () {
            $('.approveCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#approveid').val(id);
                $('#myModalapp').modal('show');
            });
        })
    </script>
    <script>
        $(document).ready(function () {
            $('.side-body').multilingual();
        });
        $('#pnclr').click(function () {

            if ($(this).prop("checked") == true) {
                var html = '';
                html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                html += '<input type="text" name="color" class="form-control m-input" placeholder="Enter Colour" autocomplete="off">';
                html += '</div>';

                $('#pantonclr').append(html);
            } else {
                $("#pantonclr").empty();

            }
        });
        $('#glassuv').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glasslaminated").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#glasslaminated').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#dripoff').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#glasslaminated").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#spotglass').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#mattlamination').click(function () {
            if ($(this).prop("checked") == true) {

                $("#softtouchlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#softtouchlamination').click(function () {
            if ($(this).prop("checked") == true) {

                $("#mattlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#embossing').click(function () {
            if ($(this).prop("checked") == true) {
                $("#deepembossing").prop("checked", false);
            }

        });
        $('#deepembossing').click(function () {
            if ($(this).prop("checked") == true) {
                $("#embossing").prop("checked", false);
            }

        });
        $('#diecutting').click(function () {
            if ($(this).prop("checked") == true) {
                $("#gallutation").prop("checked", false);
            }

        });
        $('#gallutation').click(function () {
            if ($(this).prop("checked") == true) {
                $("#diecutting").prop("checked", false);
            }

        });
    </script>
    <script src="{{ voyager_asset('js/multilingual.js') }}"></script>

    <script>
        var deleteFormAction;
        $('.delete').on('click', function (e) {
            var form = $('#delete_form')[0];

            if (!deleteFormAction) {
                // Save form action initial value
                deleteFormAction = form.action;
            }

            form.action = deleteFormAction.match(/\/[0-9]+$/)
                ? deleteFormAction.replace(/([0-9]+$)/, $(this).data('id'))
                : deleteFormAction + '/' + $(this).data('id');

            $('#delete_modal').modal('show');
        });

    </script>
    <script>
        $('.deleteCustom2').click(function () {
            var id2 = $(this).attr('dataid2');
            $('#deleteid2').val(id2);
            $('#myModal2').modal('show');
        });
    </script>
    <script>
        $('.deleteCustom').click(function () {
            var id = $(this).attr('dataid');
            $('#deleteid').val(id);
            $('#myModal').modal('show');
        });
    </script>
@stop
