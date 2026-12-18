@php

    $enable=0;
@endphp
@extends('voyager::master')
@php  $queryaccount=new App\QueryAccount(); @endphp
@can('edit',$queryaccount)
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
            Create Work Order
        </p>

    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-2"></div>
                <div class="col-md-8">
                    <div class="row" style="margin-top: 50px">
                        <form action="{{url('admin/oddo_update/'.$invoice->id)}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
{{--                            {{ method_field('put') }}--}}
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Create Invoice </legend>
                            {{--                            @dd($order_taking);--}}
                            <div class="col-md-6">
                                <label>Invoice Ref No#</label>
                                <input type="text" required class="form-control" name="inv_ref" >
                            </div>
                            <div class="col-md-6">
                                <label>Amount</label>
                                <input type="number" required step="any"  class="form-control" name="inv_amount" >
                            </div>

                            <div class="col-md-12 fire" id="fire" data-dir="oddo-invoices">
                                <label class="font-weight-bold col-md-5" >Attach Proof:  </label>
                                <div class="progress  col-md-6 prog_set" id="">
                                        <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                                                  id='progressBar'></progress>  
                                </div>
                                <input id="po_attachment" type="file" class="form-control firebase-upload-file" required accept="image/jpeg,image/jpg"  name="">
                                <!-- Paste input field (like WhatsApp) -->
                                <input type="text" class="form-control file-text-input"
                                    placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                    autocomplete="off">
                                <input type="hidden"  name="img" id="upic0" class="image-url-input">
                            </div>

                            <div class="col-md-12" style="margin-top: 30px">
                                <center> <button type="submit" class="btn btn-primary save">{{ "Save" }}</button></center>
                            </div>


                    </div>

                        <!-- form start -->
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->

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
        $(document).ready(function() {


            var checkboxes = document.querySelectorAll('input[type="checkbox"]');

            checkboxes.forEach(function(checkbox) {
                if (checkbox.checked) {
                    console.log('ok');

                    var label = checkbox.closest('label');
                    if (label) {
                        label.classList.add('selected-checkbox');
                    }
                }
            });


        });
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
