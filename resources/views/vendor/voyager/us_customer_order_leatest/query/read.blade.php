@php
    $enable = @$enable ? $enable : 0;
@endphp
@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrderLastest::first(); @endphp
@can('read',$jobcardss)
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
        <p class="page-title"><i class="fa fa-file-invoice"></i>View Order Form</p>
        @php $customer = @$order_taking->customer ?? @$invoice->customer; @endphp
        {!! showColorWingTag(@$customer->company_id) !!}
    @stop

    @section('content')
        @if(@$_REQUEST['iframe']==1)
            <style>
                .side-menu {
                    display: none !important;
                }

                .navbar {
                    display: none !important;
                }
            </style>
        @endif
        @include('vendor.voyager.us_customer_order_leatest.head')

        @php
            $locations = DB::table('xml_machines')
->join('country_sources', 'xml_machines.production_country', '=', 'country_sources.id')
->pluck('country_sources.name', 'xml_machines.machine_inflow_name')
->toArray();
            $isShowCadOption = dieLineAccessForQuery() && $order_taking->order_Detail->first()->type <= 4 && $order_taking->id > 4828;
        @endphp
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
                            @include('vendor.voyager.us_customer_order_leatest.company_detail')
                            <table class="table table-striped fulltable" id="myTable">
                                <tbody id="acc_table">
                                @foreach(($order_taking->order_Detail) as $key11=>$order_detail)
                                    <tr class="count">
                                        <td>
                                            <div
                                                style="height: 50px;background: #DEDEDE;display: flex;margin-bottom: 10px">
                                                <p style="width: 199px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                                    Project no.{{$key11+1}}</p>
                                                <p style=" margin-left: 10px; margin-top: 7px; ">
                                                    @include('vendor.voyager.us_customer_order_leatest.include.chatmodule')
                                                </p>
                                            </div>
                                            @include('vendor.voyager.us_customer_order_leatest.query.viewcontent')
                                            @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                                            @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                                            @if(@$designFiles)
                                                @include('vendor.voyager.us_customer_order_leatest.create-design-file')
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            <div style="display: flex;margin: 20px;margin-left: 45%;padding: 11px;">

                                @php $confirm = @$order_taking->pendingRequest ? "There is a Request found against this query. Do you want to Reject all Requests for this query?" : "Are you sure to want proceed this?";@endphp
                                @if($order_taking->status_order == 0 && checkUserRoles('admin','sales'))
                                    <form onsubmit="return confirm('{{$confirm}}');"
                                        action="{{url('admin/us-customer-order-latests/'.$order_taking->id.'/dieline-proceed')}}"
                                        method="POST" enctype="multipart/form-data">
                                        @csrf
                                        <input type="hidden" name="dieline_proceed" value="1">
                                        <center>
                                            <button type="submit" class="btn btn-success">Proceed to Dieline
                                            </button>
                                        </center>
                                    </form>
                                @endif
                                @if((int) (@$order_taking->status_order) === 4 && checkUserRoles('admin','sales') && hasRecordEditAccess(@$order_taking->sale_representative_id, optional(optional($order_taking)->customer)) && \App\Models\QuoteChangeRequest::canStartForQuery($order_taking->id))
                                    @include('voyager::us-customers.quote-change-requests.entry-button', ['qcrQueryId' => $order_taking->id])
                                @endif

                                @if(@$designFiles)
                                    <button type="button" class="btn btn-primary save-design-files">Submit</button>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            @include('vendor.voyager.us_customer_order_leatest.include.sidebarchat')
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')

    <script>
        const checkboxes = document.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(function (checkbox) {
            checkbox.addEventListener("change", function (event) {
                checkbox.checked = !checkbox.checked
            })
        })

    $(document).on("click", ".save-design-files", function(e) {
        e.preventDefault();

        const myTable           = document.getElementById("myTable");
        const designers         = myTable.querySelectorAll(".designers");
        const files             = myTable.querySelectorAll(".design-files");
        const designAttributes  = myTable.querySelectorAll(".design_attribute");

        let formData = new FormData();

        // 1. Append designer values keyed by data-id
        designers.forEach(el => {
            const id = el.getAttribute("data-id");
            formData.append(`designer_name[${id}]`, el.value);
        });

        // 2. Append design attribute values keyed by data-id
        designAttributes.forEach(el => {
            const id = el.getAttribute("data-id");
            formData.append(`design_attribute[${id}]`, el.value);
        });

        // 3. Append files keyed by data-id and index
        files.forEach(el => {
            const id = el.getAttribute("data-id");
            formData.append(`design_files[${id}]`, el.value);
        });

        // 4. Add Laravel CSRF token
        formData.append('_token', '{{ csrf_token() }}');

        // 5. Send via AJAX
        $.ajax({
            url: "/admin/us-customer-order-latests/8480/store-design-file",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('✅ Success:', response);
                if(response.status === "success"){
                    toastr.success(response.message);
                    window.location.reload();
                }else{
                    toastr.error(response.message);
                }
                // TODO: update UI or show success message
            },
            error: function(xhr) {
                console.error('❌ Error:', xhr.responseText);
                // TODO: show validation errors
            }
        });
    });
    </script>
@stop
