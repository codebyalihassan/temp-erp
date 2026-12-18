@php

    $enable=0;
@endphp
@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrderLastest::first(); @endphp
@can('edit',$jobcardss)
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

            .selected-checkbox {
                /*background-color: yellow !important;*/
                /*opacity: 0.5;*/
                color: #0400ff !important;
                font-weight: bolder !important;
            }

            .form-control {
                background-color: #F7F7F9 !important;
            }

            .select2 {
                background-color: #F7F7F9 !important;
            }

            td {
                background: #F7F7F9 !important;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add Dieline
        </p>
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{url('admin/dieline/'.$order_taking->id)}}" method="POST"
                              enctype="multipart/form-data">
                            @csrf
                            @method("PUT")
                            <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                <table class="table table-striped fulltable" id="myTable">
                                    <tbody id="acc_table">
                                    @foreach(($order_taking->order_Detail) as $key11=>$order_detail)
                                        <tr class="count" id="{{$order_detail->id}}">
                                            <td>
                                                <div class="MuiBox-root css-1opm0co"
                                                     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                                    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                                        <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                            Projects {{$key11+1}}</h5></div>
                                                </div>
                                                @php
                                                    $response=$order_detail->sinalite_detail;
                                                @endphp
                                                @include('vendor.voyager.us_customer_order_leatest.query.viewcontent')
                                                @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                                                @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
                                                @php $enable=1;@endphp
                                                @include('vendor.voyager.us_customer_order_leatest.create.add_dieline')
                                                @php $enable=0;@endphp
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary save">{{ "Update" }}</button>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div
    @stop
@section('javascript')

    <script>

        $(document).ready(function () {
            var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(function (checkbox) {
                if (checkbox.checked) {
                    var label = checkbox.closest('label');
                    if (label) {
                        label.classList.add('selected-checkbox');
                    }
                }
            });
        });
        $(document).on('change', '.is_dxf_2', function () {
            const Tr = $(this).closest('tr.count');
            if ($(this).is(':checked')) {
                Tr.find("#dxf_2").css({display: "block"})
            } else {
                Tr.find("#dxf_2").css({display: "none"});
            }
        });
        $(document).on('keyup', '.input-area', function () {
            var area = $(this).val();
            var a_area = parseInt($(this).closest('tr').find('.area_a').text());
            var sa_area = parseInt($(this).closest('tr').find('.area_sa').text());
            if (area >= a_area * 0.95 && area <= a_area * 1.05) {
                $(this).closest('tr').find('.area_a').css('color', 'black');
            } else {
                $(this).closest('tr').find('.area_a').css('color', 'red');
            }
            if (area >= sa_area * 0.95 && area <= sa_area * 1.05) {
                $(this).closest('tr').find('.area_sa').css('color', 'black');
            } else {
                $(this).closest('tr').find('.area_sa').css('color', 'red');
            }


            $.each($(this).closest('div.row').find('.input-file-link'), function (index, value) {
                $(value).val('');
            });
            let firebase_attachment_input = $(this).closest('div.row').find('.po_attachment');
            if (firebase_attachment_input.attr('data-action') == 1) {
                firebase_attachment_input.attr('required', 'required');
            }
            console.log("area " + area, sa_area, a_area);
        });

    </script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan