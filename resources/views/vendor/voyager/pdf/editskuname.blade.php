@php
    $enable = 1;
@endphp

@extends('voyager::master')

@php
    $jobcardss = new App\Pdf();
@endphp

@can('edit', $jobcardss)
    @section('css')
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

            .form-control {
                color: #76838f;
                background-color: #F7F7F9;
                border: 1px solid black;
                border-radius: 0px;
            }

            .panel-body .select2-selection,
            .select2-container--default .select2-results__option[aria-disabled=true] {
                border: 1px solid black;
                background-color: #F7F7F9;
            }

            .btn_set {
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px;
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

            .table-striped,
            td {
                background: #F7F7F9 !important;
            }

            .font-weight-bold {
                font-weight: 500 !important;
                display: block;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .check_img>ul {
                list-style-type: none;
            }

            .check_img>ul>li {
                display: inline-block;
            }

            .check_img>ul>li>label2 {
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

            :checked+label2 {
                border-color: #ddd;
            }

            :checked+label2:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked+label2 img {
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

            .selected-checkbox {
                color: #0400ff !important;
                font-weight: bolder !important;
            }

            label {
                font-size: 15px;
            }

            .direction_img {
                position: relative;
                width: 150px;
                height: 150px;
            }

            /* Hide the default radio button circle */
            .direction_img input[type="radio"] {
                display: none;
                opacity: 0;
                position: absolute;
            }

            .direction_img label {
                cursor: pointer;
                display: block;
                position: relative;
                margin: 0;
            }

            .direction_img .tick {
                color: green;
                font-size: 30px;
                font-weight: bolder;
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
                z-index: 10;
                background: rgba(255, 255, 255, 0.9);
                width: 40px;
                height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            }

            /* Show tick when radio is checked */
            .direction_img input[type="radio"]:checked+label .tick {
                opacity: 1;
                visibility: visible;
                transform: translate(-50%, -50%) scale(1);
            }

            .direction_img img {
                width: 100%;
                border: 1px solid black;
                border-radius: 10px;
                transition: all 0.3s ease;
            }

            /* Add border highlight when selected */
            .direction_img input[type="radio"]:checked+label img {
                border: 3px solid green;
                box-shadow: 0 0 10px rgba(0, 128, 0, 0.5);
            }
        </style>
    @stop
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Update Sku Names
        </p>
        {!! showColorWingTag(@$pdf->customer->company_id) !!}
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php
            $order_taking = $invoice->MainRfqQuery;
        @endphp
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
                            <h3>Company details</h3>
                            @include('vendor.voyager.us_customer_order_leatest.company_detail')
                            <table class="table table-striped fulltable" id="myTable">

                                <tbody id="acc_table">
                                    <form id="editSkuForm" action="{{ url("admin/pdfs/{$pdf->serial}/update/skuName") }}"
                                        method="POST" enctype="multipart/form-data">
                                        @csrf
                                        @foreach ($invoice->estimate_detail as $key11 => $dt)
                                            @if ($dt->id == $pdf->detail_id)
                                                @php
                                                    $order_detail = $dt->MainRfqQueryDetail;
                                                    $order_detail->usOrderdelImg = $dt->us_orderdel_img;
                                                @endphp
                                                <tr class="count">
                                                    <td>
                                                        <div class="MuiBox-root css-1opm0co"
                                                            style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                                            <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                                                <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                                    Projects {{ $key11 + 1 }}</h5>
                                                            </div>

                                                        </div>

                                                        @include('vendor.voyager.us_customer_order_leatest.query.viewcontent')


                                                        @include('vendor.voyager.us_customer_order_leatest.query.editsku')

                                                        {{-- Old Order No & Duplicate Remark: only show when quote is a duplicate --}}
                                                        @if (
                                                            (isset($sameCustomerProductOrders) && $sameCustomerProductOrders->isNotEmpty()) ||
                                                                (isset($currentOrder) && ($currentOrder->old_order_no || $currentOrder->duplicate_remarks)))
                                                            <div class="col-md-12" style="margin-top: 15px;">
                                                                <div class="row">
                                                                    <div class="col-md-12">
                                                                        <h3
                                                                            style="padding: 8px; border-radius: 7px; background-color: rgb(222, 222, 222);">
                                                                            ReOrder Info
                                                                        </h3>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <div class="form-group">
                                                                            <label>Old Order No</label>
                                                                            @if (isset($sameCustomerProductOrders) && $sameCustomerProductOrders->isNotEmpty())
                                                                                <select name="old_order_no"
                                                                                    class="form-control select2">
                                                                                    <option value="">-- Select Old Order
                                                                                        --</option>
                                                                                    @foreach ($sameCustomerProductOrders as $prevOrder)
                                                                                        <option
                                                                                            value="{{ $prevOrder->ref_order_id }}"
                                                                                            {{ isset($currentOrder) && $currentOrder->old_order_no == $prevOrder->ref_order_id ? 'selected' : '' }}>
                                                                                            {{ $prevOrder->order_ref }}
                                                                                        </option>
                                                                                    @endforeach
                                                                                </select>
                                                                            @else
                                                                                <input type="text" name="old_order_no"
                                                                                    class="form-control"
                                                                                    placeholder="Old Order No"
                                                                                    value="{{ isset($currentOrder) ? $currentOrder->old_order_no : '' }}">
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <div class="form-group">
                                                                            <label>Remarks</label>
                                                                            <input type="text" name="duplicate_remarks"
                                                                                class="form-control"
                                                                                placeholder="Enter remark (optional)"
                                                                                value="{{ isset($currentOrder) ? $currentOrder->duplicate_remarks : '' }}">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endif

                                                        <div class="row">

                                                            @if (checkUserRoles('admin', 'sales') && $pdf->film_roll)
                                                                <div class="col-md-6">
                                                                    <div class="form-group">
                                                                        <label class="font-weight-bold" for="name">Outer
                                                                            Diameter (inches):<span
                                                                                class="color">*</span></label>
                                                                        <input type="number" step="any"
                                                                            name="outer_diameter"
                                                                            value="{{ $pdf->outer_diameter }}"
                                                                            class="form-control dimension" required>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="form-group">
                                                                        <label class="font-weight-bold" for="name">Core
                                                                            Diameter
                                                                            (inches)
                                                                            :<span class="color">*</span></label>
                                                                        <input type="number" step="any"
                                                                            name="core_diameter"
                                                                            value="{{ $pdf->core_diameter }}"
                                                                            class="form-control dimension" required>
                                                                    </div>
                                                                </div>
                                                                @if ($hasPrinting)
                                                                    <div class="col-md-6">
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold" for="name">Ups
                                                                                On
                                                                                Roll:<span class="color">*</span></label>
                                                                            <input type="number" min="1"
                                                                                name="ups_on_roll"
                                                                                value="{{ $pdf->ups_on_roll }}"
                                                                                class="form-control" required>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold" for="name">Eye
                                                                                Mark:<span class="color">*</span></label>
                                                                            <select name="eye_mark" class="form-control"
                                                                                required value="{{ $pdf->eye_mark }}">
                                                                                <option value="">Please Select</option>
                                                                                @foreach (['top_left', 'top_right', 'bottom_left', 'bottom_right'] as $eye_mark)
                                                                                    <option value="{{ $eye_mark }}"
                                                                                        {{ $pdf->eye_mark == $eye_mark ? 'selected' : '' }}>
                                                                                        {{ ucwords(str_replace('_', ' ', $eye_mark)) }}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-3">
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold"
                                                                                for="name">Direction:<span
                                                                                    class="color">*</span></label>
                                                                        </div>
                                                                    </div>
                                                                    @foreach ($directions as $direction)
                                                                        <div class="col-md-3">
                                                                            <div class="form-group direction_img">
                                                                                <input type="radio"
                                                                                    id="direction_{{ $direction->id }}"
                                                                                    name="roll_direction"
                                                                                    value="{{ $direction->name2 }}"
                                                                                    {{ $pdf->roll_direction == $direction->name2 ? 'checked' : '' }}>
                                                                                <label for="direction_{{ $direction->id }}">
                                                                                    <span class="tick">✔</span>
                                                                                    {{-- <img src="https://erp.print247.us/storage/query-directions/March2024/ufzR8lhpOR1CQKYdPrte.jpg"
                                                                        alt=""> --}}
                                                                                    <img src="{{ url("storage/$direction->img") }}"
                                                                                        alt="">
                                                                                </label>
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                @endif
                                                            @endif
                                                        </div>

                                                        <div class="panel-footer" style="background: transparent">
                                                            <button type="button" id="saveButton"
                                                                class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                                                        </div>
                                    </form>




                                    </td>
                                    </tr>
                                    {{-- @dd($order_detail); --}}
                                    @endif
                                    @endforeach


                                </tbody>
                            </table>

                            {{--                            <div class="col-md-12"> --}}
                            {{--                                <div class="form-group"> --}}
                            {{--                                    <label2 class="font-weight-bold">Any Special Requirment:</label2> --}}
                            {{--                                    <textarea class="form-control" name="special_requirement" rows="6">{{($order_taking->special_requirement)}}</textarea> --}}
                            {{--                                </div> --}}
                            {{--                            </div> --}}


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

            $(document).on("click", "#saveButton", async function(e) {
                e.preventDefault()
                const skuNames = $(this).find(".sku_name")
                const names = [];
                let isContinue = true;
                await $.each(skuNames, function(index, element) {
                    const name = element.value;
                    if (!names.includes(name)) {
                        names.push(name)
                    } else {
                        alert("Sku Name Should be Unique")
                        isContinue = false
                        return false
                    }
                })
                if (isContinue) {
                    const userConfirmed = confirm("Do you want to proceed?");
                    if (userConfirmed) {
                        $("#editSkuForm").submit();
                    }
                }
            })


        });
        $(document).on('keyup', '.no_of_sku', function() {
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
        $(".fulltable").find(".count").each(function(index) {
            $(this).find(".sku_name").attr('name', 'sku_name[' + index + '][]');
        });
    </script>

@stop
