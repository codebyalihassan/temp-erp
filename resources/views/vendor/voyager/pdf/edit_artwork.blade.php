@php
    $enable = 0;
@endphp

@extends('voyager::master')
@php
    $jobcardss = new App\Pdf();
@endphp

@can('edit', $jobcardss)

    @section('css')
        <style>
            /* General Styling */
            .color {
                color: red;
            }

            .col-md-12 {
                background: #f7f7f9 !important;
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

            /* Select2 and Form Controls */
            .panel-body .select2-selection, .form-control {
                border: 1px solid black;
                background-color: #F7F7F9 !important;
            }

            .form-control {
                color: #76838f;
                border-radius: 0;
            }

            .select2 {
                background-color: #F7F7F9 !important;
            }

            /* Button Styling */
            .btn_set {
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px;
            }

            /* Error Message */
            #errmsg {
                color: red;
                position: absolute;
            }

            /* Input and Number Styling */
            input[type="number"]::-webkit-outer-spin-button,
            input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type="number"] {
                -moz-appearance: textfield;
            }

            /* Table Styling */
            .table {
                width: 100%;
                margin-bottom: 0;
            }

            .table-striped {
                background: #f7f7f7 !important;
            }

            td {
                background: #F7F7F9 !important;
            }

            /* Checkbox and Radio Button Styling */
            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="radio"][id^="cb"] {
                display: none;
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

            /* PMS Styling */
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

            /* Disabled Select2 Option */
            .select2-container--default .select2-results__option[aria-disabled=true] {
                color: white;
                background-color: #ccc;
            }

            /* Misc */
            .qtyss {
                color: green;
            }

            .font-weight-bold {
                font-weight: 500 !important;
                display: block;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            /* Custom Styling */
            .selected-checkbox {
                color: #0400ff !important;
                font-weight: bolder !important;
            }
        </style>
    @stop


    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add File in Artwork
        </p>
        {!! showColorWingTag(@$pdf->customer->company_id) !!}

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

                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="panel-body " id="main_body" style=" background-color: #F7F7F9; ">
                            <h3>Company details</h3>
                            @include('vendor.voyager.us_customer_order_leatest.company_detail')

                            <table class="table table-striped fulltable" id="myTable">
                                <tbody id="acc_table">
                                <tr>
                                    <td>
                                        @foreach(($invoice->estimate_detail) as $key11=>$dt)

                                            @if($dt->id==$pdf->detail_id)
                                                @php
                                                    $order_detail=$dt->MainRfqQueryDetail;
                                                    $order_detail->usOrderdelImg = $dt->us_orderdel_img;
                                                @endphp
                                                <div
                                                    style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;margin-bottom: 10px">
                                                    <p style="width: 199px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                                        Project no.{{$key11+1}}</p>
                                                </div>
                                                @include('vendor.voyager.us_customer_order_leatest.query.viewcontent')
                                                @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                                                @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
                                                <div class="col-md-12"
                                                     style="margin-top: 24px;height: 50px;background: #DEDEDE !important;display: flex;justify-content: space-between;margin-bottom: 10px;margin-left: -4px;">
                                                    <p style="width: 263px;background-color: #3E4041 !important;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                                        Work Order Details</p>
                                                </div>
                                                <form action="{{url("admin/pdfs/{$pdf->serial}")}}" method="POST" enctype="multipart/form-data">
                                                    <!-- PUT Method if we are editing -->
                                                    <!-- CSRF TOKEN -->
                                                    {{ csrf_field() }}
                                                    {{method_field('PUT')}}

                                                    @if(checkUserRoles('admin','Designer'))
                                                    @if(!checkUserRoles('Designer')  || in_array(@$pdf->designerPdfLogLast->status,["start","resume"]) )
                                                        <div class="col-md-12 fire" id="fire" data-dir="pdfs">
                                                            <label class="font-weight-bold col-md-5">File: </label>
                                                            <div class="progress  col-md-6 prog_set" id="" style="border: 1px solid;">
                                                                <progress style="width: 100%; margin-top: 0px;" value="0" max="100" id="progressBar"></progress>
                                                            </div>
                                                            <input id="po_attachment" type="file" max="1"
                                                                   class="form-control firebase-upload-file" accept="application/pdf" name="" style="border: 1px solid;">
                                                            <!-- Paste input field (like WhatsApp) -->
                                                            <input type="text" class="form-control file-text-input"
                                                                placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                                                autocomplete="off">
                                                            <input type="hidden" name="file" id="upic0" class="image-url-input">
                                                            <input type="hidden" name="type" value="2">
                                                        </div>
                                                        <div class="col-md-12">
                                                            <label><input type="checkbox" required @if($pdf->checkboxcheck==1) checked @endif value="1" name="checkboxcheck" > I can see the Dieline If
                                                                there is any mistake in the design, it will cost 5000 points</label>


                                                        </div>
                                                        <div class="col-md-12">
                                                            <div class="form-group">
                                                                <label class="font-weight-bold" for="name">Design Attributes:<span
                                                                        class="color">*</span></label>
                                                                <textarea rows="5" name="design_attribute" class="form-control" @if(Auth::user()->hasRole('Designer'))  @endif>
                                                                {!! $pdf->design_attribute !!}
                                                                 </textarea>
                                                            </div>
                                                        </div>
                                                        <div class="panel-footer" style="background: transparent">
                                                            <button type="submit"
                                                                    class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                                                        </div>
                                                    @endif
                                                    @endif
                                                </form>
                                            @endif
                                        @endforeach
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                            @if(is_dev())
                                <div class="col-md-12">
                                    {!! appendChat("App\Pdf",$pdf->id) !!}
                                </div>
                            @endif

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

    </script>

@stop
