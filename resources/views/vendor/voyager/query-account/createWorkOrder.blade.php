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
            Create Work Orders
        </p>
        {!! showColorWingTag(@$invoice->customer->company_id) !!}
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')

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

                            {{--<div class="row">--}}

                            @include('vendor.voyager.us_customer_order_leatest.company_detail')


                            <table class="table table-striped fulltable" id="myTable">
                                <thead>

                                </thead>
                                <tbody id="acc_table">
                                {{--@dd($invoice)--}}
                                @foreach($order_taking->order_Detail as $key11=>$order_detail)

                                    <td>
                                        <div
                                            style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;margin-bottom: 10px">
                                            <p style="width: 199px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                                Project no.{{$key11+1}}</p>
                                        </div>
                                        @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                                        @include('vendor.voyager.us_customer_order_leatest.editsku')
                                        @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
                                        <div class="col-md-12">
                                            <h3 class=" "
                                                style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">
                                                Work Order Detail</h3>
                                        </div>
                                        @php
                                            $invDetail = $invoice->estimate_detail[$key11];
                                            $designId = @$order_detail->design_id;
                                        @endphp
                                        @if($invDetail->dieline_status==0)
                                            Dieline QC Pending
                                        @else
                                            @if($invDetail->pdf_id==null)
                                                <form
                                                    onsubmit="return confirm('Are you sure to want to create work order?')"
                                                    action="{{url('admin/pdf_submit/'.$invoice->id)}}" method="POST"
                                                    enctype="multipart/form-data">
                                                    <!-- PUT Method if we are editing -->
                                                    <!-- CSRF TOKEN -->
                                                    {{ csrf_field() }}
                                                    {{ method_field('put') }}
                                                    <input type="hidden"
                                                           value="{{$invoice->id}}"
                                                           name="invoice_id">
                                                    <input type="hidden"
                                                           value="{{$invDetail->id}}"
                                                           name="editid">
                                                           
                                                    <input type="hidden"
                                                    value="31"
                                                    name="designer_name">
                                                    {{-- <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="font-weight-bold" for="name">Designer:<span
                                                                    class="color">*</span></label>
                                                            <select class="form-control " required name="designer_name">
                                                                <option value="">Select Designer</option>

                                                                @foreach($users as $user)
                                                                    <option
                                                                        value="{{$user->id}}">{{$user->name}}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div> --}}
                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label class="font-weight-bold" for="name">Design
                                                                Attributes:<span class="color">*</span></label>
                                                            <textarea rows="5" required name="design_attribute"
                                                                      class="form-control">
                                 </textarea>
                                                        </div>
                                                    </div>
                                                    <center>
                                                        <button class="btn btn-success">Submit</button>
                                                        @if(checkUserRoles("it_department","sales") && @$designId)
                                                            <button data-id="{{$invDetail->id}}" type="button"
                                                                    class="btn btn-success proceed-to-qc"
                                                                    style="margin-left: 20px;background-color: mediumpurple">
                                                                Proceed To Artwork QC
                                                            </button>
                                                        @else
                                                            @if(checkUserRoles("it_department","sales"))
                                                                <button type="button" class="btn btn-primary" data-id="{{$invDetail->id}}" style="margin-left: 20px;" onclick="handleDesignSelect(this)">Select Manual Design</button>
                                                            @endif
                                                        @endif
                                                    </center>
                                                </form>
                                            @else
                                                @if($invDetail->pdf_status==1)

                                                    {{--                                                    <form action="{{url('admin/pdf_submit/'.$invoice->id)}}"--}}
                                                    {{--                                                          method="POST"--}}
                                                    {{--                                                          enctype="multipart/form-data">--}}
                                                    {{--                                                        <!-- PUT Method if we are editing -->--}}
                                                    {{--                                                        <!-- CSRF TOKEN -->--}}
                                                    {{--                                                        {{ csrf_field() }}--}}
                                                    {{--                                                        {{ method_field('put') }}--}}
                                                    {{--                                                        <input type="hidden" value="{{$order_detail->id}}"--}}
                                                    {{--                                                               name="editid">--}}
                                                    {{--                                                        <div class="col-md-3">--}}
                                                    {{--                                                            <div class="form-group">--}}
                                                    {{--                                                                <label class="font-weight-bold"--}}
                                                    {{--                                                                       for="name">Designer:<span class="color">*</span></label>--}}
                                                    {{--                                                                <select class="form-control " required--}}
                                                    {{--                                                                        name="designer_name">--}}
                                                    {{--                                                                    <option value="">Select Designer</option>--}}

                                                    {{--                                                                    @foreach($users as $user)--}}
                                                    {{--                                                                        <option--}}
                                                    {{--                                                                            @if($invoice->estimate_detail[$key11]->pdf_main->designer_name==$user->id) selected--}}
                                                    {{--                                                                            @endif value="{{$user->id}}">{{$user->name}}</option>--}}
                                                    {{--                                                                    @endforeach--}}
                                                    {{--                                                                </select>--}}
                                                    {{--                                                            </div>--}}
                                                    {{--                                                        </div>--}}
                                                    {{--                                                        <div class="col-md-9">--}}
                                                    {{--                                                            <div class="form-group">--}}
                                                    {{--                                                                <label class="font-weight-bold" for="name">Design--}}
                                                    {{--                                                                    Attributes:<span class="color">*</span></label>--}}
                                                    {{--                                                                <textarea rows="5" required name="design_attribute"--}}
                                                    {{--                                                                          class="form-control">--}}
                                                    {{--                                                {{$invoice->estimate_detail[$key11]->pdf_main->design_attribute}}--}}
                                                    {{--                                 </textarea>--}}
                                                    {{--                                                            </div>--}}
                                                    {{--                                                        </div>--}}
                                                    {{--                                                        <center>--}}
                                                    {{--                                                            <button class="btn btn-success">Submit</button>--}}
                                                    {{--                                                        </center>--}}
                                                    {{--                                                    </form>--}}
                                                @else
                                                    <h1 style=" color: green; text-align: center; font-size: 23px; ">
                                                        Work Order Created Succesfully</h1>
                                                    {{--@dd($dt);--}}
                                                    <center><a href="{{url("admin/pdfs")}}" class="btn btn-success">View
                                                            Work Order</a></center>
                                                @endif
                                            @endif
                                        @endif


                                    </td>
                                    </tr>
                                    {{--@dd($order_detail);--}}
                                @endforeach


                                </tbody>
                            </table>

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

        <div class="modal fade" id="manualDesignModal" tabindex="-1" role="dialog" aria-labelledby="manualDesignModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document" style="margin: 0;transform: translate(-50%)">
                <div class="modal-content">
                    <form action="" method="post">
                        @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="manualDesignModalLabel">Select Manual Design</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label for="manualDesignSelect">Manual Design</label>
                                <select class="form-control" id="manualDesignSelect" name="manual_design_id">
                                    <option value="">Please Select</option>
                                </select>
                            </div>

                            <div class="form-group col-md-12">
                                <label for="comment">Comment</label>
                                <input type="text" class="form-control" name="comment" id="comment" placeholder="Enter Comment">
                            </div>
                        </div>

                        <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Submit</button>
                    </div>
                    </form>
                </div>
            </div>
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')


    <script>
        $(document).ready(function () {


            var checkboxes = document.querySelectorAll('input[type="checkbox"]');

            checkboxes.forEach(function (checkbox) {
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
        $(document).on('click', '.proceed-to-qc', function (e) {
            e.preventDefault()
            const id = $(this).data('id');
            if(confirm('Are you sure to want to proceed to Artwork QC?')){
                const form = document.createElement("form");
                form.method = "POST";
                form.action = `${baseURL}/admin/invoice-detail/${id}/proceed-to-qc`;
                form.innerHTML = `<input type="hidden" name="_token" value="${csrfToken}">`;
                document.body.appendChild(form);
                form.submit();
            }
        });


        function handleDesignSelect(element) {
            const detailId = $(element).data('id');
            $.ajax({
                url: `/admin/query-account/designs-from-inv-detail/${detailId}`,
                type: 'GET',
                success: function(response) {
                    var select = $('#manualDesignSelect');
                    if (select.hasClass('select2-hidden-accessible')) {
                        select.select2('destroy');
                    }
                    select.empty();
                    select.append('<option value="">Please Select</option>');
                    $.each(response, function(id, name) {
                        select.append(`<option value="${id}">${id} -  ${name}</option>`);
                    });
                    select.select2({
                        dropdownParent: $('#manualDesignModal'),
                        width: '100%'
                    });
                    $('#manualDesignModal').modal('show');
                    $('#manualDesignModal').find('form').attr('action', '/admin/query-account/proceed-with-manual-design/' + detailId);                },
                error: function() {
                    alert('Failed to fetch manual designs.');
                }
            });
        }

    </script>

@stop
