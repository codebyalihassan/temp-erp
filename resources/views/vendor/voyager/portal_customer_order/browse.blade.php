@extends('voyager::master')

@php $tab = str_contains(request()->url(), "customer-orders") ? "pending" : "complete"; @endphp
@php $access = $tab == "pending" ? new App\CustomerOrder() : new App\PortalCompleteOrder(); @endphp
@can('browse', @$access)

    @section('page_header')
        <style>
            /*.tooltip {*/
            /*    position: relative;*/
            /*    display: inline-block;*/
            /*    border-bottom: 1px dotted black;*/
            /*}*/
            :checked+label a:before {
                content: "✓";
                /*background-color: green;*/

                font-size: 220%;
                transform: scale(2);
                position: absolute;
                z-index: 1;
                margin-left: 57px;
                margin-top: 35px;
            }

            .tooltiptext {
                visibility: hidden;
                width: 120px;
                background-color: black;
                color: #fff;
                text-align: center;
                border-radius: 6px;
                padding: 5px 0;

                /* Position the tooltip */
                position: absolute;
                z-index: 1;
            }

            .toolmain:hover .tooltiptext {
                visibility: visible;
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

            #requestProceedWithoutPaymentModal .modal-dialog {
                max-width: 480px;
            }

            #requestProceedWithoutPaymentModal .modal-content {
                border: none;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 12px 40px rgba(15, 23, 42, 0.18);
            }

            #requestProceedWithoutPaymentModal .modal-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                background: #fff7ed;
                border-bottom: 1px solid #fed7aa;
                padding: 16px 20px;
            }

            #requestProceedWithoutPaymentModal .modal-title {
                margin: 0;
                font-size: 16px;
                font-weight: 700;
                color: #9a3412;
            }

            #requestProceedWithoutPaymentModal .modal-header .close {
                margin: 0;
                padding: 0;
                opacity: 0.55;
                font-size: 22px;
                line-height: 1;
            }

            #requestProceedWithoutPaymentModal .modal-body {
                padding: 20px;
            }

            #requestProceedWithoutPaymentModal .pwp-meta {
                display: flex;
                gap: 12px;
                margin-bottom: 18px;
            }

            #requestProceedWithoutPaymentModal .pwp-meta-item {
                flex: 1;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 12px 14px;
                min-width: 0;
            }

            #requestProceedWithoutPaymentModal .pwp-meta-item label {
                display: block;
                margin: 0 0 4px;
                font-size: 11px;
                font-weight: 600;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: #64748b;
            }

            #requestProceedWithoutPaymentModal .pwp-meta-item p {
                margin: 0;
                font-size: 14px;
                font-weight: 600;
                color: #0f172a;
                word-break: break-word;
            }

            #requestProceedWithoutPaymentModal .form-group {
                margin-bottom: 0;
            }

            #requestProceedWithoutPaymentModal .form-group>label {
                display: block;
                margin-bottom: 8px;
                font-size: 13px;
                font-weight: 600;
                color: #334155;
            }

            #requestProceedWithoutPaymentModal .form-control {
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                padding: 10px 12px;
                min-height: 110px;
                resize: vertical;
                color: #0f172a;
                box-shadow: none;
            }

            #requestProceedWithoutPaymentModal .form-control:focus {
                border-color: #f97316;
                outline: none;
                box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.15);
            }

            #requestProceedWithoutPaymentModal .modal-footer {
                border-top: 1px solid #e2e8f0;
                padding: 14px 20px;
                background: #f8fafc;
            }

            #requestProceedWithoutPaymentModal .modal-footer .btn {
                border-radius: 6px;
                padding: 7px 16px;
                font-weight: 600;
            }

            #requestProceedWithoutPaymentModal .btn-pwp-submit {
                background: #ea580c;
                border-color: #ea580c;
                color: #fff;
            }

            #requestProceedWithoutPaymentModal .btn-pwp-submit:hover,
            #requestProceedWithoutPaymentModal .btn-pwp-submit:focus {
                background: #c2410c;
                border-color: #c2410c;
                color: #fff;
            }

            @media (max-width: 520px) {
                #requestProceedWithoutPaymentModal .pwp-meta {
                    flex-direction: column;
                }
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

            input[type="number"]::-webkit-outer-spin-button,
            input[type="number"]::-webkit-inner-spin-button {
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

            .check_img>ul {
                list-style-type: none;
            }

            .check_img>ul>li {
                display: inline-block;
            }

            .check_img>ul>li>input[type="checkbox"][id^="cb"] {
                display: none;
            }

            .check_img>ul>li>label {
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

            :checked+label {
                border-color: #ddd;
            }

            :checked+label:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked+label img {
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

            .row>[class*=col-] {
                margin-bottom: 0px;
            }

            .image-container {
                position: relative;
            }

            .tick-overlay {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                opacity: 1;
            }

            .limain {

                margin: 34px;
                list-style-type: none;
                display: flex;
                margin-left: 0px;
            }

            img {
                margin-left: 7px;
            }

            table td,
            table th {
                font-size: 10px;
            }

            #orderTable,
            #orderTable th,
            #orderTable td {
                border: none !important;
            }

            #orderTable thead th {
                border-bottom: 1px solid #e5e7eb !important;
            }


            .tooltips {
                position: relative;
                /*display: inline-block;*/
                /*border-bottom: 1px dotted black;*/
                color: red;
                font-weight: bold;
                font-style: italic;
            }

            .tooltips-no {
                position: relative;
                /*display: inline-block;*/
                /*border-bottom: 1px dotted black;*/
                color: #3e8a0d;
                font-weight: bold;
                font-style: italic;
            }

            .tooltips .tooltiptext {
                visibility: hidden;
                width: 400px;
                background-color: #555;
                color: #fff;
                text-align: center;
                border-radius: 6px;
                padding: 5px;

                /* Position the tooltip */
                position: absolute;
                z-index: 1;
                top: 100%;
                right: 50%;
                margin-left: -60px;
            }

            .tooltips:hover .tooltiptext {
                visibility: visible;
            }


            .flag {
                display: flex;
                justify-content: center;
                align-items: center;
                position: relative;
            }

            .flag img {
                width: 150px;
                height: 100px;
                cursor: pointer;
            }

            .flag .tick-icon {
                position: absolute;
                color: green;
                font-weight: 900;
                font-size: 40px;
                cursor: pointer;
                display: none;
            }

            #orderTable_wrapper {
                position: relative;
                min-height: 180px;
            }

            #orderTable_wrapper.portal-table-loading table tbody {
                opacity: 0.42;
                pointer-events: none;
                transition: opacity 0.15s ease;
            }

            #orderTable_wrapper .dataTables_processing {
                position: absolute;
                z-index: 30;
                top: 95px;
                left: 50%;
                width: auto;
                height: auto;
                min-width: 190px;
                margin: 0;
                padding: 14px 20px;
                transform: translateX(-50%);
                border: 1px solid #d9e2ec;
                border-radius: 9px;
                background: rgba(255, 255, 255, 0.97);
                box-shadow: 0 8px 24px rgba(31, 45, 61, 0.16);
                color: #334e68;
                font-weight: 600;
                text-align: center;
            }

            #orderTable_wrapper .portal-table-loader i {
                margin-right: 8px;
                color: #22a7f0;
            }
        </style>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-7" style="margin-bottom: 0px">

                    <p class="page-title" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <span>
                            <i class="voyager-news"></i>
                            {{ ucfirst($tab) }} Orders
                        </span>
                        @if ($tab === 'pending' && checkUserRoles('admin'))
                            <a href="{{ route('admin.colorwing-pending') }}" class="btn btn-sm" style="background-color: #0f766e; color: #fff;">
                                Colorwing Pending
                            </a>
                        @endif
                    </p>

                </div>
                <div class="col-md-5" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>


            {{-- @include('voyager::partials.bulk-delete') --}}

            {{-- <a href="" class="btn btn-primary"> --}}
            {{-- <i class="voyager-list"></i> <span>{{ __('voyager::bread.order') }}</span> --}}
            {{-- </a> --}}

            {{-- @include('voyager::multilingual.language-selector') --}}
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            {{--        @dd('s'); --}}
            {{-- @include('voyager::alerts') --}}
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">

                        <div class="panel-body" style="padding-top: 5px;padding-bottom: 5px;">
                            @include('vendor.voyager.filters')
                        </div>
                        <div class="panel-body" style="padding-top:0px;">
                            @if (isset($tabs) && is_array($tabs) && count($tabs) > 0)
                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                    @foreach ($tabs as $__key => $_tab)
                                        <li class="browse-heading-tab" data-tab="{{ $__key }}"
                                            data-tabname="{{ $_tab }}" style="margin-right: 10px; cursor: pointer;"><a
                                                data-toggle="tab"
                                                style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">{{ ucwords(str_replace('_', ' ', $_tab)) }}
                                                <span class="counter" id="{{ $__key }}_count"
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">0</span></a>
                                        </li>
                                    @endforeach
                                    <li class="browse-heading-tab" data-tab="all"
                                        data-tabname="all" style="margin-right: 10px; cursor: pointer;"><a
                                            data-toggle="tab"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">All
                                            <span class="counter" id="all_count"
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">0</span></a>
                                    </li>
                                </ul>
                            @endif
                            <div class="table-responsive">
                                <table id="orderTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Representative</th>
                                            <th>Order</th>
                                            <th>Project</th>
                                            <th>Query</th>
                                            <th>Invoice</th>
                                            <th>Artwork</th>
                                            <th>Name</th>
                                            @if (checkUserRoles('developer'))
                                                <th>Dimensions</th>
                                                <th>Total Qty</th>
                                            @endif
                                            <th>Company</th>
                                            <th>Machine</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            @if ($tab == 'pending')
                                                <th>Shipment Status</th>
                                            @else
                                                <th>Country</th>
                                                @if (checkUserRoles('facility-select-on-order', 'admin', 'developer'))
                                                    <th>Facility</th>
                                                @endif
                                            @endif
                                            <th>Type</th>
                                            <th>Weight</th>
                                            <th>Approve By</th>
                                            <th>Odoo ID</th>
                                            <th data-key="actions" class="actions text-right">
                                                {{ __('voyager::generic.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableBody"></tbody>
                                </table>
                            </div>

                            <div class="modal fade" id="closeform" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title alert alert-warning"
                                                style="text-align: center;margin-bottom: 0px">

                                                <strong style="font-weight: bold">Note!</strong> .

                                            </h4>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-12" style="margin-bottom: 4px">
                                                    <h4 class="text-center">SHARE PDF ON WHATSPP</h4>
                                                </div>
                                            </div>
                                            <form action="{{ url('admin/us-customer-order/share_on_whatsapp/share') }}"
                                                method="post" enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                {{ method_field('post') }}
                                                <input type="hidden" id="order_id" name="order_id" value="">
                                                <div class="row">
                                                    <div class="col-md-12 number">

                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                        data-dismiss="modal">Close
                                                    </button>
                                                    <input type="submit" id="save" name="close" value="Send Email"
                                                        class="btn btn-primary">
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>

                            <div class="modal fade" id="approveByManagerModal" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title alert alert-warning" style="margin-bottom: 0px">

                                                <strong style="font-weight: bold">Approve</strong> .

                                            </h4>
                                        </div>

                                        <form id="approveByManageForm" method="post">
                                            <div class="modal-body">
                                                @csrf
                                                <div class="row">
                                                    <div class="col-md-12" style="margin-bottom: 4px">
                                                        <label>Comments</label>
                                                        <textarea class="form-control" name="approval_comments" cols="10"></textarea>
                                                    </div>
                                                </div>

                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-default pull-left"
                                                    data-dismiss="modal">Close
                                                </button>
                                                <button type="submit" value="Approve" class="btn btn-warning">Approve
                                                </button>
                                            </div>

                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="modal fade" id="send_to_production" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title alert alert-warning"
                                                style="text-align: center;margin-bottom: 0px">

                                                <strong style="font-weight: bold">Note!</strong> .

                                            </h4>
                                        </div>
                                        <div class="modal-body">

                                            <form action="{{ url('admin/send_for_production/6') }}" method="post"
                                                enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                {{ method_field('post') }}
                                                <input type="hidden" id="order_id" name="order_id" value="">
                                                <input type="hidden" id="imageid" required name="imageid" value="1">
                                                <div class="image-container">
                                                    <ul style="display: flex">
                                                        <li class="limain">
                                                            <input type="radio" checked name="image" data-id="1"
                                                                class="imgclass">
                                                            <img class="imgclassmain" data-id="1"
                                                                src="/images/pakistan.png" width="120px" height="100px">
                                                        </li>

                                                        <li class="limain">
                                                            <input type="radio" name="image" data-id="2"
                                                                class="imgclass">
                                                            <img class="imgclassmain" data-id="2" src="/images/china.png"
                                                                width="120px" height="100px">
                                                        </li>
                                                        <li class="limain">
                                                            <input type="radio" name="image" data-id="3"
                                                                class="imgclass">
                                                            <img class="imgclassmain" data-id="3" src="/images/usa.png"
                                                                width="120px" height="100px">
                                                        </li>
                                                    </ul>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                        data-dismiss="modal">Close
                                                    </button>
                                                    <input type="submit" id="save" name="close"
                                                        value="Send For Production" class="btn btn-primary">
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>

                            <div class="modal fade" id="del" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title alert alert-danger"
                                                style="text-align: center;margin-bottom: 0px">

                                                <strong style="font-weight: bold">Note!</strong> Are you sure you want
                                                to Send This Bill For Approval.

                                            </h4>
                                        </div>
                                        <div class="modal-body">
                                            <form action="{{ url('admin/us-customer-order/destroy') }}" method="post"
                                                enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                {{ method_field('delete') }}
                                                <input type="hidden" id="order_id" name="order_taking_id" value="">
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                        data-dismiss="modal">Close
                                                    </button>
                                                    <input type="submit" id="save" name="close"
                                                        value="yes Delete it." class="btn btn-danger">
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>
                            <div class="modal fade" id="create_us_customer" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-body">
                                            <form action="{{ url('admin/us-customer-order/create_order') }}" method="post"
                                                enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                <div class="modal-header">
                                                    <button type="button" class="close" data-dismiss="modal"
                                                        aria-label="Close">
                                                        <span aria-hidden="true"></span></button>
                                                    <h4 class="modal-title alert alert-danger"
                                                        style="text-align: center;margin-bottom: 0px">

                                                        <strong style="font-weight: bold">Note!</strong> Please Click
                                                        Any Image
                                                    </h4>

                                                    {{--                                                {{method_field('patch')}} --}}

                                                    <br>
                                                    <div class="row">
                                                        <div class="check_img">


                                                            <div class="col-md-6">

                                                                <input type="radio" style="display: none"
                                                                    class="input_img direction" name="img"
                                                                    value="{{ '1' }}" id="cb1" />
                                                                <label for="cb1"><img
                                                                        src="{{ asset('images/bag.jpg') }}" /></label>
                                                                <h3>Mylar Bag</h3>

                                                            </div>
                                                            <div class="col-md-6">

                                                                <input type="radio" style="display: none" class="input_img"
                                                                    name="img" value="{{ '2' }}"
                                                                    id="cb2" />
                                                                <label for="cb2"><img
                                                                        src="{{ asset('images/folder.jpg') }}" /></label>
                                                                <h3>Folding Carton</h3>
                                                            </div>


                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                        data-dismiss="modal">Close
                                                    </button>
                                                    <input type="submit" id="save" name="close" value="Submit"
                                                        class="btn btn-danger">
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>


                            <div class="modal fade" id="proforma_invoice" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title alert alert-warning"
                                                style="text-align: center;margin-bottom: 0px">

                                                <strong style="font-weight: bold">Note!</strong> Are you sure you want
                                                to Send This Bill For Approval.

                                            </h4>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-12" style="margin-bottom: 4px">
                                                    <h4 class="text-center">SEND PROFORMA INVOICE</h4>
                                                </div>
                                            </div>
                                            <form action="{{ url('admin/crm-proforma_invoice/send') }}" method="post"
                                                enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                {{ method_field('post') }}
                                                <input type="hidden" id="bill_id" name="quotation_id" value="">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <label class="font-weight-bold">Customer Emial Address</label>
                                                        <input type="email" class="form-control" required
                                                            id="customer_email" name="email">
                                                    </div>

                                                    <div class="col-md-12">
                                                        <label class="font-weight-bold">Cc</label>
                                                        <input type="email" class="form-control" required id="email"
                                                            name="email_cc">
                                                    </div>

                                                    <div class="col-md-12">
                                                        <label class="font-weight-bold">Bcc</label>
                                                        <input type="email" class="form-control" required
                                                            value="ceo@biotechprint.com" name="email_bcc">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                        data-dismiss="modal">Close
                                                    </button>
                                                    <input type="submit" id="save" name="close" value="Send Email"
                                                        class="btn btn-primary">
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>

                            <div class="modal fade" id="approve_by_customer" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title alert alert-warning"
                                                style="text-align: center;margin-bottom: 0px">

                                                <strong style="font-weight: bold">Note!</strong> Are you sure you want
                                                to Send This Bill For Approval.

                                            </h4>
                                        </div>
                                        <div class="modal-body">
                                            <form action="{{ url('admin/crm-quotations/approve_by_customer') }}"
                                                method="post" enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                {{ method_field('post') }}
                                                <input type="hidden" id="quotation_id" name="quotation_id" value="">

                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                        data-dismiss="modal">Close
                                                    </button>
                                                    <input type="submit" id="save" name="close" value="Yes I'm Sure"
                                                        class="btn btn-primary">
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>
                            <div class="modal fade" id="RequestFlagChangeModal">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title">
                                                Request Flag Change
                                            </h4>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row" style="margin-bottom: 20px">
                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Reason</label>
                                                    <input type="text" placeholder="Type Reason Here" class="form-control"
                                                        id="flagChangeReason">
                                                </div>
                                            </div>
                                            <div class="row" style="margin-bottom: 20px">
                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Change Flag To</label>
                                                </div>
                                            </div>

                                            <input type="hidden" id="changeToCountry">
                                            <div class="row" id="countryFlags">
                                                @foreach ($countries as $id => $name)
                                                    @if ($id != 0)
                                                        <div data-country="{{ $id }}"
                                                            class="col-md-6 text-center flag country-{{ $id }}">
                                                            <img src="{{ url("images/$name.png") }}"
                                                                alt="{{ strtoupper($name) }}">

                                                            <div class="tick-icon">✔</div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                            </button>
                                            <input type="submit" id="saveFlagChangeRequest" name="close" value="Save"
                                                class="btn btn-primary">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal fade" id="RequestChangeAddressModal">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title">
                                                Request For Change Address
                                            </h4>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row" style="margin-bottom: 20px">
                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Old Address</label>
                                                    <select readonly disabled id="oldAddressSelectBox"
                                                        class="form-control select2 address-select"></select>
                                                </div>
                                            </div>
                                            <div class="row" style="margin-bottom: 20px">
                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">New Address</label>
                                                    <select id="newAddressSelectBox"
                                                        class="form-control select2 address-select"></select>
                                                </div>
                                            </div>
                                            <div class="row" style="margin-bottom: 20px">
                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Reason</label>
                                                    <input type="text" placeholder="Type Reason Here" class="form-control"
                                                        id="addressChangeReason">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                            </button>
                                            <input type="submit" id="saveAddressChangeRequest" name="close"
                                                value="Save" class="btn btn-primary">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Shipment Address Modal -->
                            <div class="modal fade" id="shipmentAddressModal" tabindex="-1" role="dialog"
                                aria-labelledby="shipmentAddressModalLabel">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                            <h4 class="modal-title" id="shipmentAddressModalLabel">
                                                <i class="voyager-location"></i> Shipment Address
                                            </h4>
                                        </div>
                                        <div class="modal-body" id="shipmentAddressContent">
                                            <div class="text-center">
                                                <i class="voyager-refresh" style="font-size: 24px;"></i> Loading...
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default"
                                                data-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Multiple Shipment Addresses Modal -->
                            <div class="modal fade" id="multipleShipmentAddressesModal" tabindex="-1" role="dialog"
                                aria-labelledby="multipleShipmentAddressesModalLabel">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                            <h4 class="modal-title" id="multipleShipmentAddressesModalLabel">
                                                Add Multiple shipment options
                                            </h4>
                                        </div>
                                        <div class="modal-body">
                                            <p style="margin-bottom: 8px;">
                                                <strong>Order no:</strong>
                                                <span id="multipleShipmentOrderNo">-</span>
                                            </p>
                                            <p style="margin-bottom: 12px;">
                                                <strong>Order qty:</strong>
                                                <span id="multipleShipmentOrderQty">-</span>
                                                <span style="margin-left: 14px; color: #64748b;">
                                                    Percentage total:
                                                    <strong id="multipleShipmentPercentageTotal">0%</strong>
                                                    <span id="multipleShipmentPercentageHint" style="margin-left: 6px;"></span>
                                                </span>
                                            </p>
                                            <div class="table-responsive">
                                                <table class="table table-bordered" id="multipleShipmentAddressesTable"
                                                    style="margin-bottom: 0;">
                                                    <thead>
                                                        <tr>
                                                            <th style="width: 60px;">Sr.</th>
                                                            <th>Shipment address</th>
                                                            <th style="width: 120px;">Percentage</th>
                                                            <th style="width: 120px;">Qty</th>
                                                            <th style="width: 90px;">Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="multipleShipmentAddressesBody"></tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                            <button type="button" class="btn btn-primary" id="saveMultipleShipmentAddressesBtn">
                                                Save
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>



                            <!-- Inward Links Modal -->
                            <div class="modal fade" id="inwardLinksModal" tabindex="-1" role="dialog"
                                aria-labelledby="inwardLinksModalLabel">
                                <div class="modal-dialog" role="document" style="min-width: 1000px;">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="inwardLinksModalLabel">Inward Links For <span
                                                    id="inwardOrderRef"></span></h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form id="inwardLinksForm" method="POST">
                                            @csrf
                                            <div class="modal-body">
                                                <table class="table table-bordered">
                                                    <thead>
                                                        <tr>
                                                            <th>Inward No</th>
                                                            <th>Link</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="inward-details-container">
                                                        <tr class="inward-detail-item">
                                                            <td>
                                                                <input type="number" class="form-control inward-no"
                                                                    name="inward_no[]" required min="1"
                                                                    placeholder="Enter inward number" />
                                                            </td>
                                                            <td>
                                                                <input type="url" class="form-control inward-link"
                                                                    name="inward_links[]" required
                                                                    placeholder="Enter link URL" />
                                                            </td>
                                                            <td>
                                                                <button type="button"
                                                                    class="btn btn-success btn-block add-inward-btn"
                                                                    style="margin-top: 0;">
                                                                    <i class="voyager-plus"></i> Add
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Submit</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>


                            <div class="modal fade" id="reverseOrderModal" tabindex="-1" role="dialog"
                                aria-labelledby="reverseOrderModalLabel">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <form id="reverseOrderForm">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="reverseOrderModalLabel">Reverse Order For <span
                                                        id="reverseOrderRef"></span></h5>
                                                <button type="button" class="close" data-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <label class="font-weight-bold">Select Reason:</label>
                                                        <div class="form-group" style="margin-top: 15px;">
                                                            <div class="form-check" style="margin-bottom: 10px;">
                                                                <input class="form-check-input" type="radio" name="reason"
                                                                    id="reason1" value="change_design_file" required>
                                                                <label class="form-check-label" for="reason1">
                                                                    1. Change Design File
                                                                </label>
                                                            </div>
                                                            <div class="form-check" style="margin-bottom: 10px;">
                                                                <input class="form-check-input" type="radio" name="reason"
                                                                    id="reason2" value="invoice_cancel" required>
                                                                <label class="form-check-label" for="reason2">
                                                                    2. Change in Finishes, Qty (Invoice Cancel)
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <label class="font-weight-bold">Reason</label>
                                                        <textarea type="text" placeholder="Type Reason Here" class="form-control" id="reverseOrderReason"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="submit"
                                                    class="btn btn-primary request-reverse-order-btn">Submit</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="requestApproveShipmentModal" tabindex="-1" role="dialog"
                                aria-labelledby="requestApproveShipmentModalLabel">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <form id="requestApproveShipmentForm">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="requestApproveShipmentModalLabel">
                                                    Request Approve Shipment For <span id="approveShipmentOrderRef"></span>
                                                </h5>
                                                <button type="button" class="close" data-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" id="approveShipmentOrderId" value="">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Remarks / Reason <span
                                                            class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="approveShipmentRemarks" name="remarks" rows="4"
                                                        placeholder="Enter remarks / reason" required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="submit"
                                                    class="btn btn-primary request-approve-shipment-submit-btn">Submit</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="requestProceedWithoutPaymentModal" tabindex="-1" role="dialog"
                                aria-labelledby="requestProceedWithoutPaymentModalLabel">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <form id="requestProceedWithoutPaymentForm">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="requestProceedWithoutPaymentModalLabel">
                                                    Request Deferred Payment
                                                </h5>
                                                <button type="button" class="close" data-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" id="proceedWithoutPaymentOrderId" value="">
                                                <div class="pwp-meta">
                                                    <div class="pwp-meta-item">
                                                        <label>Order No</label>
                                                        <p id="proceedWithoutPaymentOrderRef"></p>
                                                    </div>
                                                    <div class="pwp-meta-item">
                                                        <label>Customer</label>
                                                        <p id="proceedWithoutPaymentCustomerName"></p>
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    <label for="proceedWithoutPaymentComment">
                                                        Reason for Proceed without payment <span class="text-danger">*</span>
                                                    </label>
                                                    <textarea class="form-control" id="proceedWithoutPaymentComment" name="comment" rows="4"
                                                        placeholder="Explain why this order should proceed without payment..." required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-default"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="submit"
                                                    class="btn btn-pwp-submit request-proceed-without-payment-submit-btn">
                                                    Submit for Approval
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="requestHoldOrderModal" tabindex="-1" role="dialog"
                                aria-labelledby="requestHoldOrderModalLabel">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <form id="requestHoldOrderForm">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="requestHoldOrderModalLabel">
                                                    Hold Order <span id="holdOrderRef"></span>
                                                </h5>
                                                <button type="button" class="close" data-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" id="holdOrderId" value="">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Reason <span
                                                            class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="holdOrderReason" name="reason" rows="3"
                                                        placeholder="Why should this order be put on hold?" required></textarea>
                                                    <p class="help-block"
                                                        style="margin-top:8px;color:#64748b;font-size:12px;">
                                                        Request goes to logistics. After approval, order moves to the Hold tab.
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="submit"
                                                    class="btn btn-warning request-hold-order-submit-btn">Submit Hold</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="requestUnholdOrderModal" tabindex="-1" role="dialog"
                                aria-labelledby="requestUnholdOrderModalLabel">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <form id="requestUnholdOrderForm">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="requestUnholdOrderModalLabel">
                                                    Unhold Order <span id="unholdOrderRef"></span>
                                                </h5>
                                                <button type="button" class="close" data-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" id="unholdOrderId" value="">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Reason <span
                                                            class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="unholdOrderReason" name="reason" rows="3"
                                                        placeholder="Why should this order be unhold?" required></textarea>
                                                    <p class="help-block"
                                                        style="margin-top:8px;color:#64748b;font-size:12px;">
                                                        Request goes to logistics. After approval, order leaves the Hold tab.
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="submit"
                                                    class="btn btn-success request-unhold-order-submit-btn">Submit
                                                    Unhold</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="requestProductionNotShipModal" tabindex="-1" role="dialog"
                                aria-labelledby="requestProductionNotShipModalLabel">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <form id="requestProductionNotShipForm">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="requestProductionNotShipModalLabel">
                                                    Produced – No Shipment <span id="prodNotShipOrderRef"></span>
                                                </h5>
                                                <button type="button" class="close" data-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" id="prodNotShipOrderId" value="">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Reason <span
                                                            class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="prodNotShipReason" name="reason" rows="3"
                                                        placeholder="Why is this produced with no shipment?" required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="submit"
                                                    class="btn btn-danger request-production-not-ship-submit-btn">Submit
                                                    Request</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Firebase Upload Modal -->
                            <div class="modal fade" id="firebaseUploadModal" role="dialog" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal"
                                                aria-label="Close">&times;</button>
                                            <h4 class="modal-title" id="firebaseUploadModalTitle">Upload NFC List to Cloud
                                                (Firebase)</h4>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" id="nfcOrderId" value="">
                                            <div class="fire" data-dir="nfc-files"
                                                data-options='{"disableSubmitBtn": false, "disableToastr": false}'>
                                                <div class="form-group">
                                                    <label for="firebaseFileInput">Select File(s):</label>
                                                    <input type="file" class="form-control" id="firebaseFileInput"
                                                        multiple accept=".zip,.rar,.7z,.tar,.gz,.bz2">
                                                    <small class="form-text text-muted">Allowed formats: ZIP, RAR, 7Z, TAR, GZ,
                                                        BZ2</small>
                                                </div>
                                                <div class="form-group" style="display: none;">
                                                    <input type="range" class="form-control" id="progressBar"
                                                        min="0" max="100" value="0" style="width: 100%;">
                                                </div>
                                                <div class="form-group" style="display: none;">
                                                    <input type="hidden" class="image-url-input" id="firebaseUrlInput">
                                                </div>
                                                <div id="fileList" class="mb-3"></div>
                                                <div id="uploadProgressContainer" style="display: none;">
                                                    <label>Upload Progress:</label>
                                                    <div class="progress">
                                                        <div class="progress-bar progress-bar-striped progress-bar-animated"
                                                            role="progressbar" style="width: 0%"
                                                            id="uploadProgressBarDisplay">
                                                            0%
                                                        </div>
                                                    </div>
                                                    <div id="uploadStatus" class="mt-2"></div>
                                                </div>
                                                <div id="uploadedFiles" class="mt-3"></div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default"
                                                data-dismiss="modal">Close</button>
                                            <button type="button" class="btn btn-success" id="startFirebaseUpload">Upload to
                                                Firebase</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @stop

    @if(checkUserRoles('developer'))
        <div class="modal fade" id="orderFlagModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-sm" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
                        <h4 class="modal-title">Change order flag</h4>
                    </div>
                    <div class="modal-body" style="display:flex;gap:16px;justify-content:center;">
                        <button type="button" class="btn btn-default order-flag-choice" data-country="2" style="padding:10px;">
                            <img src="/images/china.png" alt="China" width="70" height="42" style="border:1px solid #000;display:block;margin-bottom:6px;">
                            China
                        </button>
                        <button type="button" class="btn btn-default order-flag-choice" data-country="3" style="padding:10px;">
                            <img src="/images/usa.png" alt="USA" width="70" height="42" style="border:1px solid #000;display:block;margin-bottom:6px;">
                            USA
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        const activeTabKey = getUrlPrefix() + '_tab';

        function handleApproveByManager(id) {
            $("#approveByManageForm").attr("action", `${baseURL}/admin/customer-order-view/${id}/approve-by-manager`);
        }

        $(document).on('click', '.sendtopending', function() {
            var isConfirmed = confirm("Are you sure, you want to reverse the order?");
            if (isConfirmed) {
                let order_id = $(this).attr('data-browse');
                var url = "/admin/customer-orders/" + order_id + "/reverse-order";

                $.ajax({
                    type: 'get',
                    url: url,
                    data: '',
                    success: function(response) {
                        console.log(response);
                        if (response.code) {
                            alert(response.message)
                            refreshTable()
                        } else {
                            alert(response.message)
                        }
                    },
                    error: function(error) {

                        console.error('Error:', error);
                    }
                });
            }
        })
        $(document).on('click', '.ReverseToQC', function() {
            var isConfirmed = confirm("Are you sure, you want to reverse the order?");
            if (isConfirmed) {
                let order_id = $(this).attr('data-browse');
                var url = "/admin/customer-orders/" + order_id + "/reverse-order-to-qc";

                $.ajax({
                    type: 'get',
                    url: url,
                    data: '',
                    success: function(response) {
                        console.log(response);
                        if (response.code) {
                            alert(response.message)
                            refreshTable()
                        } else {
                            alert(response.message)
                        }
                    },
                    error: function(error) {

                        console.error('Error:', error);
                    }
                });
            }
        })

        // $(document).on('click', '.imgclassmain', function() {
        //     var img = $(this).data('id');
        //     alert(img);
        //     // $('.tick-overlay').css('opacity', 0);

        //     // Show the tick overlay for the clicked image
        //     var dataId = $(this).data('id');
        //     $(this).closest('li').find('.imgclass').prop("checked", true);
        //     // $('.imgclass').prop("checked", true);
        //     // $(this).closest('li').find('imgclass').attr('checked', 'checked');
        //     $('#imageid').val(img);

        // });

        $(document).on('click', '.view-pdf-order', function(e) {
            e.preventDefault();
            var orderId = $(this).data('order-id');
            var $facilitySelect = $('.facility-select[data-order-id="' + orderId + '"]');
            var selectedFacilityId = $facilitySelect.length ? $facilitySelect.val() : '';
            if ($facilitySelect.length && !selectedFacilityId) {
                toastr.error('Please select facility first');
                return;
            }
            var baseUrl = $(this).attr('href');
            var pdfUrl = baseUrl;
            if (selectedFacilityId) {
                var separator = baseUrl.indexOf('?') === -1 ? '?' : '&';
                pdfUrl = baseUrl + separator + 'facility_id=' + encodeURIComponent(selectedFacilityId);
            }
            window.open(pdfUrl, '_blank');
        });

        $(document).on('click', '.order-flag-btn', function(e) {
            e.preventDefault();
            var country = String($(this).data('country'));
            var orderId = $(this).data('order-id');
            var $modal = $('#orderFlagModal');
            $modal.data('order-id', orderId);
            $modal.find('.order-flag-choice').each(function() {
                var selected = String($(this).data('country')) === country;
                $(this).prop('disabled', selected);
                $(this).css('opacity', selected ? '0.45' : '1');
            });
            $modal.modal('show');
        });

        $(document).on('click', '.order-flag-choice', function() {
            if ($(this).prop('disabled')) {
                return;
            }
            var $modal = $('#orderFlagModal');
            var orderId = $modal.data('order-id');
            var country = $(this).data('country');
            if (!confirm('Are you sure you want to change the order flag?')) {
                return;
            }
            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/update-flag',
                type: 'POST',
                data: { country: country },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Order flag updated');
                        $modal.modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || 'Failed to update flag');
                    }
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Failed to update flag');
                }
            });
        });

        $(document).on('click', '.facility-display', function(e) {
            e.stopPropagation();
            var $editable = $(this).closest('.facility-editable');
            $editable.find('.facility-display').hide();
            $editable.find('.facility-select').show().focus();
        });

        $(document).on('click', function(e) {
            if ($(e.target).closest('.facility-editable').length) {
                return;
            }
            $('.facility-select:visible').each(function() {
                var $select = $(this);
                var $editable = $select.closest('.facility-editable');
                $select.hide();
                $editable.find('.facility-display').show();
            });
        });

        $(document).on('change', '.facility-select', function() {
            var orderId = $(this).data('order-id');
            var facilityId = $(this).val();
            var $select = $(this);
            var previousValue = String($select.attr('data-prev') || '');
            var selectedText = $.trim($select.find('option:selected').text());
            var facilityOptions = {};
            $select.find('option').each(function() {
                var val = String($(this).val() || '');
                var txt = $.trim($(this).text());
                if (val !== '') {
                    facilityOptions[val] = txt;
                }
            });
            if (!facilityId) {
                toastr.error('Please select facility');
                $select.val(previousValue);
                $select.hide();
                $select.closest('.facility-editable').find('.facility-display').show();
                return;
            }
            if (!confirm('Are you sure you want to change facility?')) {
                $select.val(previousValue);
                $select.hide();
                $select.closest('.facility-editable').find('.facility-display').show();
                return;
            }
            $select.prop('disabled', true);
            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/save-facility',
                type: 'POST',
                data: {
                    facility_id: facilityId
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Facility saved');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                        var facilityName = response.facility_name || selectedText;
                        var optionsHtml = '<option value="">Select Facility</option>';
                        Object.keys(facilityOptions).forEach(function(key) {
                            var selected = String(key) === String(facilityId) ? 'selected' : '';
                            optionsHtml += '<option value="' + key + '" ' + selected + '>' + facilityOptions[key] + '</option>';
                        });
                        var renderedHtml = `<div class="custom-style-select"><div class="designer-editable facility-editable" data-order-id="${orderId}" data-facility-id="${facilityId}"><span class="designer-display facility-display" title="Click to change facility"><span class="designer-name-text facility-name-text">${facilityName}</span></span><select class="designer-select facility-select" style="display:none;" data-order-id="${orderId}" data-prev="${facilityId}">${optionsHtml}</select></div></div>`;
                        $select.closest('td').html(renderedHtml);
                    } else {
                        toastr.error(response.message || 'Failed to save facility');
                        $select.val(previousValue);
                        $select.prop('disabled', false);
                    }
                },
                error: function(xhr) {
                    var errorMessage = xhr.responseJSON?.message || 'Failed to save facility';
                    toastr.error(errorMessage);
                    $select.val(previousValue);
                    $select.prop('disabled', false);
                }
            });
        });

        $(document).on('click', '.attach-nfc-file', function() {
            let order_id = $(this).data('order-id');
            const orderRef = $(this).data('order-ref');

            // Reset form
            $('#firebaseFileInput').val('');
            $('#fileList').empty();
            $('#uploadProgressContainer').hide();
            $('#uploadedFiles').empty();
            $('#uploadStatus').empty();
            $('#progressBar').val(0);
            $('#uploadProgressBarDisplay').css('width', '0%').text('0%');
            $('#firebaseUrlInput').val('');

            // Store order ID and update modal title
            $('#nfcOrderId').val(order_id);
            if (orderRef) {
                $('#firebaseUploadModalTitle').html('Upload NFC List to Cloud (Firebase) - <strong>Order Ref: ' +
                    orderRef + '</strong>');
            } else {
                $('#firebaseUploadModalTitle').text('Upload NFC List to Cloud (Firebase)');
            }

            // Show modal
            $('#firebaseUploadModal').modal('show');
        });

        // Handle Firebase upload button click
        $(document).on('click', '#startFirebaseUpload', function() {
            const fileInput = document.getElementById('firebaseFileInput');
            const btn = $(this);

            if (!fileInput.files || fileInput.files.length === 0) {
                toastr.error('Please select at least one file to upload');
                return;
            }

            // Disable button during upload
            btn.prop('disabled', true).html('<i class="voyager-refresh voyager-animate-spin"></i> Uploading...');

            // Show progress container
            $('#uploadProgressContainer').show();

            // Trigger Firebase upload
            if (typeof uploadFileToFireBase === 'function') {
                uploadFileToFireBase(fileInput)
                    .then(function(urls) {
                        // Upload successful - now submit to server
                        const orderId = $('#nfcOrderId').val();
                        const fileUrls = Array.isArray(urls) ? urls : [urls];
                        const urlString = fileUrls.join(',');

                        // Submit to server
                        $.ajax({
                            url: '/admin/portal-complete-orders/' + orderId + '/attach-nfc-file',
                            method: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                file_url: urlString,
                                file_urls: fileUrls
                            },
                            success: function(response) {
                                if (response.status === 'success' || response.code === 200) {
                                    toastr.success(response.message ||
                                        'NFC file attached successfully');
                                    $('#firebaseUploadModal').modal('hide');
                                    // Refresh table if refreshTable function exists
                                    if (typeof refreshTable === 'function') {
                                        refreshTable();
                                    }
                                } else {
                                    toastr.error(response.message || 'Failed to attach NFC file');
                                }
                                btn.prop('disabled', false).html('Upload to Firebase');
                            },
                            error: function(xhr) {
                                const errorMsg = xhr.responseJSON?.message ||
                                    'Failed to attach NFC file';
                                toastr.error(errorMsg);
                                btn.prop('disabled', false).html('Upload to Firebase');
                            }
                        });
                    })
                    .catch(function(error) {
                        console.error('Upload error:', error);
                        toastr.error('Failed to upload file. Please try again.');
                        btn.prop('disabled', false).html('Upload to Firebase');
                    });
            } else {
                toastr.error('Upload function not available');
                btn.prop('disabled', false).html('Upload to Firebase');
            }
        });

        // Reset modal when closed
        $('#firebaseUploadModal').on('hidden.bs.modal', function() {
            $('#firebaseFileInput').val('');
            $('#firebaseUrlInput').val('');
            $('#fileList').empty();
            $('#uploadedFiles').empty();
            $('#uploadStatus').empty();
            $('#uploadProgressContainer').hide();
            $('#progressBar').val(0);
            $('#uploadProgressBarDisplay').css('width', '0%').text('0%');
            $('#nfcOrderId').val('');
            $('#startFirebaseUpload').prop('disabled', false).html('Upload to Firebase');
        });

        $(document).on('show.bs.modal', '#closeform', function(event) {
            // console.log('model opened');
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var numbers = button.data('numbers'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Share this PDF on WhatApp ');
            modal.find('.modal-body #order_id').val(id);
            // console.log(numbers)
            $('.number').empty();
            $.each(numbers, function(index, value) {
                console.log(value)
                $('.number').append(`<div class="checkbox">` +
                    `<label><input type="checkbox" checked name="contact_id[]" value="${value.number.mobile_no}">${value.number.contact_name}</label>` +
                    `</div>`);
            });

            // modal.find('.modal-body #numbers').val(numbers);
        });
        $('#send_to_production').on('show.bs.modal', function(event) {
            // console.log('model opened');
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Send for Production');
            modal.find('.modal-body #order_id').val(id);
            // console.log(numbers)


            // modal.find('.modal-body #numbers').val(numbers);
        });

        $('#proforma_invoice').on('show.bs.modal', function(event) {
            // console.log('model opened');
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var email = button.data('email'); // Extract info from data-* attributes
            var customer_email = button.data('customer_email'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
            modal.find('.modal-body #bill_id').val(id);
            modal.find('.modal-body #email').val(email);
            modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#approve_by_customer').on('show.bs.modal', function(event) {
            // console.log('model opened');
            var button = $(event.relatedTarget); // Button that triggered the modal
            var quotation_id = button.data('quotation_id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var title = button.data('title'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure This ' + title + ' ' + ref_no +
                ' is approved by customer?');
            modal.find('.modal-body #quotation_id').val(quotation_id);
        });
        $(document).ready(function() {
            $('.deleteCustom').click(function() {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
        $(document).ready(function() {
            $('#create_us_customer').click(function() {
                $('#myModal').modal('show');
            });
        })
        $(document).ready(function() {
            let activeTab = localStorage.getItem(activeTabKey) ?? 'in_process';
            console.log("activeTab", activeTab);
            $('.browse-heading-tab').each(function(index, element) {
                const tabName = $(element).data('tabname');
                if (tabName === activeTab) {
                    $(element).addClass('active');
                } else {
                    $(element).removeClass('active');
                }
            });
            refreshTable();
        });
        jQuery('form').submit(function() {
            $(this).find(':submit').attr('disabled', 'disabled');
        });
        const countryFlags = document.getElementById("countryFlags");
        const changeToCountry = document.getElementById("changeToCountry")
        const saveFlagChangeRequest = document.getElementById("saveFlagChangeRequest")
        const RequestChangeAddressModal = document.getElementById("RequestChangeAddressModal")
        const oldAddressSelectBox = $("#oldAddressSelectBox")
        const newAddressSelectBox = $("#newAddressSelectBox")
        const addressSelectBox = $(".address-select")
        let orderIdForChangeAddress = 0

        function sendOrderInColorWing(element, id) {
            if (!confirm('Are you sure you want to send this order to Colorwing')) {
                return;
            }
            showCustomLoaderMaster();
            let dev = new URLSearchParams(window.location.search).get('dev');
            let url = `/admin/send-order-in-color-wing/${id}`;
            if (dev) {
                url += `?dev=${dev}`;
            }
            // alert(url);
            $.ajax({
                type: 'post',
                url: url,
                data: '',
                success: function(response) {
                    if (response.status === "success") {
                        toastr.success(response.message)
                        element.closest("tr").remove()
                    } else {
                        toastr.error(response.message)
                    }
                    hideCustomLoaderMaster()
                },
                error: function(error) {
                    console.error('Error:', error);
                }
            });
        }

        function sendOrderToColorwingFoldingAction($button, endpointUrl, confirmText, successText, errorText) {
            var orderId = $button.data('order-id');
            var originalHtml = $button.html();

            if (!confirm(confirmText)) {
                return;
            }

            $button.prop('disabled', true).html('<span>Sending...</span>');
            showCustomLoaderMaster();

            $.ajax({
                url: endpointUrl.replace('__ORDER_ID__', orderId),
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    hideCustomLoaderMaster();
                    if (response.status === 'success') {
                        toastr.success(response.message || successText);
                        $button.closest('li').siblings().find('.send-order-to-westcott-btn, .send-order-to-colorwing-folding-btn').closest('li').remove();
                        $button.closest('li').remove();
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || errorText);
                        $button.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function(xhr) {
                    hideCustomLoaderMaster();
                    var errorMessage = errorText;
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $button.prop('disabled', false).html(originalHtml);
                }
            });
        }

        $(document).on('click', '.send-order-to-westcott-btn', function(e) {
            e.preventDefault();
            sendOrderToColorwingFoldingAction(
                $(this),
                '/admin/combinations/__ORDER_ID__/send-order-to-westcott',
                'Send this folding carton order to Westcott?',
                'Order sent to Westcott',
                'Could not send order to Westcott'
            );
        });

        $(document).on('click', '.send-order-to-colorwing-folding-btn', function(e) {
            e.preventDefault();
            sendOrderToColorwingFoldingAction(
                $(this),
                '/admin/combinations/__ORDER_ID__/send-order-to-colorwing',
                'Send this folding carton order to Colorwing?',
                'Order sent to Colorwing Folding',
                'Could not send order to Colorwing Folding'
            );
        });

        function sendOrderToChinaProduction(element, id) {
            if (!confirm('Are you sure you want to send this order to China Production Flow System?')) {
                return;
            }
            showCustomLoaderMaster();
            $.ajax({
                type: 'post',
                url: `/admin/portal-complete-orders/${id}/send-to-china-production`,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === "success") {
                        toastr.success(response.message)
                        refreshTable()
                    } else {
                        toastr.error(response.message)
                    }
                    hideCustomLoaderMaster()
                },
                error: function(error) {
                    hideCustomLoaderMaster()
                    let message = error.responseJSON?.message || 'Something went wrong';
                    toastr.error(message)
                    console.error('Error:', error);
                }
            });
        }

        function handleRequestFlagChange(element) {
            const id = element.getAttribute("data-id");
            const country = element.getAttribute("data-country");
            const countries = countryFlags.querySelectorAll(`.flag`)
            saveFlagChangeRequest.setAttribute("data-id", id)
            countries.forEach(flag => {
                if (flag.classList.contains(country)) {
                    flag.classList.add("hide")
                } else {
                    flag.classList.remove("hide")
                }
            })
            $("#RequestFlagChangeModal").modal("show");
        }

        $(document).on("click", ".flag", function(event) {
            const element = event.currentTarget;
            changeToCountry.value = element.getAttribute("data-country");
            const countries = countryFlags.querySelectorAll(`.flag`)
            countries.forEach(flag => {
                flag.querySelector(".tick-icon").style.display = "none"
            })
            element.querySelector(".tick-icon").style.display = "block"
        })

        $(document).on("click", "#saveFlagChangeRequest", function(event) {
            const element = event.currentTarget;
            const id = saveFlagChangeRequest.getAttribute("data-id");
            const country = changeToCountry.value;
            const comments = $("#flagChangeReason").val()
            $.ajax({
                type: 'post',
                url: `/admin/portal-complete-orders/${id}/change-flag/${country}`,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    is_request: 1,
                    "comments": comments
                },
                success: function(response) {
                    console.log("response", response)
                    if (response.status === "success") {
                        toastr.success(response.message)
                        location.reload();
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function(error) {
                    console.error('Error:', error);
                }
            })
            changeToCountry.value = element.getAttribute("data-country");
        })

        $(document).on("click", ".request-address-change", function(event) {
            const customer_id = event.currentTarget.getAttribute("data-customer");
            const id = event.currentTarget.getAttribute("data-id");
            const ship_id = event.currentTarget.getAttribute("data-ship");
            orderIdForChangeAddress = id;
            $.ajax({
                type: 'GET',
                url: `/admin/get-customer-addresses/${customer_id}`,
                success: function(response) {
                    let optionsForNewAddress = optionsForOldAddress =
                        `<option value="">Please Select</option>`;
                    Object.entries(response.addresses).forEach(([shipping_id, address]) => {
                        if (shipping_id === ship_id) {
                            optionsForOldAddress +=
                                `<option value="${shipping_id}" selected >${address}</option>`
                        } else {
                            optionsForNewAddress +=
                                `<option value="${shipping_id}">${address}</option>`
                        }
                    });
                    addressSelectBox.select2("destroy");
                    newAddressSelectBox.html(optionsForNewAddress);
                    oldAddressSelectBox.html(optionsForOldAddress);
                    addressSelectBox.css("width", "100%")
                    addressSelectBox.select2();
                    $(RequestChangeAddressModal).modal("show")
                },
                error: function(error) {
                    console.error('Error:', error);
                }
            })
        })

        $(document).on("click", "#saveAddressChangeRequest", function(event) {
            if (orderIdForChangeAddress === 0) {
                $(RequestChangeAddressModal).modal("hide")
                toastr.error("Order id not found")
                return
            }
            const newAddressId = newAddressSelectBox.val()
            if (newAddressId === "") {
                toastr.error("Please select new address")
                return
            }
            const reason = $("#addressChangeReason").val()
            const data = {
                new_address_id: newAddressId,
                reason: reason
            }
            $.ajax({
                type: 'POST',
                url: `/admin/portal-complete-orders/${orderIdForChangeAddress}/request-address-change`,
                data: data,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === "success") {
                        toastr.success(response.message)
                        location.reload();
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function(error) {
                    console.error('Error:', error);
                }
            })
        })

        // View Shipment Address functionality
        $(document).on('click', '.view-shipment-address', function(e) {
            e.preventDefault();
            var orderId = $(this).data('order-id');
            var modal = $('#shipmentAddressModal');
            var content = $('#shipmentAddressContent');

            // Show modal and set loading state
            modal.modal('show');
            content.html(
                '<div class="text-center"><i class="voyager-refresh" style="font-size: 24px;"></i> Loading...</div>'
            );

            // Fetch shipment address via AJAX
            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/shipment-address',
                type: 'GET',
                success: function(response) {
                    if (response.status === 'success' && response.data) {
                        var address = response.data;
                        var html = '<div class="row" style="margin: 0;">';
                        html += '<div class="col-md-12">';

                        // Format address as: "Company Name - (Address, Street, City, State, Zipcode)"
                        var addressParts = [];
                        if (address.address) addressParts.push(address.address);
                        if (address.street) addressParts.push(address.street);
                        if (address.city) addressParts.push(address.city);
                        if (address.state) addressParts.push(address.state);
                        if (address.zipcode) addressParts.push(address.zipcode);

                        var formattedAddress = (address.company_name || 'N/A') + ' - (' + addressParts
                            .join(', ') + ')';

                        html +=
                            '<div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #007bff;">';
                        html +=
                            '<h4 style="margin-top: 0; color: #007bff; font-weight: bold;"><i class="voyager-location"></i> Shipment Address</h4>';
                        html +=
                            '<p style="margin: 10px 0; font-size: 16px; line-height: 1.6; color: #333;">' +
                            formattedAddress + '</p>';
                        html += '</div>';

                        // Contact Information
                        if (address.name || address.phone_no || address.mobile || address.email) {
                            html +=
                                '<div style="background: #fff; padding: 15px; border: 1px solid #ddd; border-radius: 5px; margin-top: 15px;">';
                            html +=
                                '<h5 style="margin-top: 0; color: #333; font-weight: bold;">Contact Information</h5>';
                            html += '<div style="line-height: 1.8;">';
                            if (address.name) html +=
                                '<p style="margin: 5px 0;"><strong>Contact Name:</strong> ' + address
                                .name + '</p>';
                            if (address.phone_no) html +=
                                '<p style="margin: 5px 0;"><strong>Phone:</strong> ' + address
                                .phone_no + '</p>';
                            if (address.mobile) html +=
                                '<p style="margin: 5px 0;"><strong>Mobile:</strong> ' + address.mobile +
                                '</p>';
                            if (address.email) html +=
                                '<p style="margin: 5px 0;"><strong>Email:</strong> ' + address.email +
                                '</p>';
                            html += '</div>';
                            html += '</div>';
                        }

                        html += '</div></div>';
                        content.html(html);
                    } else {
                        content.html(
                            '<div class="alert alert-warning">Shipment address not found for this order.</div>'
                        );
                    }
                },
                error: function(xhr) {
                    content.html(
                        '<div class="alert alert-danger">Error loading shipment address. Please try again.</div>'
                    );
                }
            });
        });

        // Multiple shipment addresses
        var multipleShipmentState = {
            orderId: null,
            primaryShipmentId: null,
            orderQty: 0,
            addresses: {},
        };

        function escapeHtmlMultipleShipment(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatMultipleShipmentQty(value) {
            var num = Number(value || 0);
            if (!isFinite(num)) {
                return '0';
            }
            if (Math.abs(num - Math.round(num)) < 0.0001) {
                return String(Math.round(num));
            }
            return num.toFixed(4).replace(/\.?0+$/, '');
        }

        function renumberMultipleShipmentRows() {
            $('#multipleShipmentAddressesBody tr').each(function(index) {
                $(this).find('.msa-sr').text(index + 1);
            });
        }

        function getSelectedMultipleShipmentIds() {
            var ids = [];
            var primaryId = multipleShipmentState.primaryShipmentId
                ? String(multipleShipmentState.primaryShipmentId)
                : '';
            if (primaryId) {
                ids.push(primaryId);
            }
            $('#multipleShipmentAddressesBody .msa-address-select').each(function() {
                var value = String($(this).val() || '');
                if (value && ids.indexOf(value) === -1) {
                    ids.push(value);
                }
            });
            return ids;
        }

        function recalculateMultipleShipmentQtys() {
            var orderQty = Number(multipleShipmentState.orderQty || 0);
            var $rows = $('#multipleShipmentAddressesBody tr');
            var percentages = [];
            var totalPercentage = 0;

            $rows.each(function() {
                var raw = String($(this).find('.msa-percentage-input').val() || '').trim();
                var pct = raw === '' ? 0 : Number(raw);
                if (!isFinite(pct) || pct < 0) {
                    pct = 0;
                }
                percentages.push(pct);
                totalPercentage += pct;
            });

            var allocated = 0;
            $rows.each(function(index) {
                var qty;
                if (index === $rows.length - 1) {
                    qty = Math.max(0, orderQty - allocated);
                } else {
                    qty = Math.round((orderQty * percentages[index] / 100) * 10000) / 10000;
                    allocated += qty;
                }
                $(this).find('.msa-qty-display').text(formatMultipleShipmentQty(qty));
                $(this).data('calculated-qty', qty);
            });

            totalPercentage = Math.round(totalPercentage * 100) / 100;
            $('#multipleShipmentPercentageTotal').text(totalPercentage + '%');
            var $hint = $('#multipleShipmentPercentageHint');
            if (Math.abs(totalPercentage - 100) < 0.01) {
                $hint.css('color', '#15803d').text('OK');
            } else {
                $hint.css('color', '#b91c1c').text('must equal 100%');
            }
        }

        function collectMultipleShipmentRows() {
            var rows = [];
            var hasEmptyAddress = false;
            var hasInvalidPercentage = false;

            $('#multipleShipmentAddressesBody tr').each(function() {
                var $row = $(this);
                var shipmentId = '';
                if ($row.hasClass('msa-primary-row')) {
                    shipmentId = String($row.find('.msa-primary-id').val() || $row.data('shipment-id') || '');
                } else {
                    shipmentId = String($row.find('.msa-address-select').val() || '');
                    if (!shipmentId) {
                        hasEmptyAddress = true;
                    }
                }

                var percentageRaw = String($row.find('.msa-percentage-input').val() || '').trim();
                var percentage = Number(percentageRaw);
                if (percentageRaw === '' || !isFinite(percentage) || percentage <= 0) {
                    hasInvalidPercentage = true;
                }

                rows.push({
                    shipment_id: shipmentId,
                    percentage: percentage,
                    qty: Number($row.data('calculated-qty') || 0),
                });
            });

            return {
                rows: rows,
                hasEmptyAddress: hasEmptyAddress,
                hasInvalidPercentage: hasInvalidPercentage,
            };
        }

        function buildMultipleShipmentOptions(selectedId, lockedIds) {
            lockedIds = lockedIds || [];
            var html = '<option value="">Please Select</option>';
            Object.keys(multipleShipmentState.addresses || {}).forEach(function(id) {
                if (lockedIds.indexOf(String(id)) !== -1 && String(id) !== String(selectedId || '')) {
                    return;
                }
                var selected = String(id) === String(selectedId || '') ? ' selected' : '';
                html += '<option value="' + escapeHtmlMultipleShipment(id) + '"' + selected + '>' +
                    escapeHtmlMultipleShipment(multipleShipmentState.addresses[id]) +
                    '</option>';
            });
            return html;
        }

        function buildMultipleShipmentPercentageCell(percentage) {
            var value = percentage == null || percentage === '' ? '' : percentage;
            return '<input type="number" min="0.01" max="100" step="0.01" class="form-control msa-percentage-input" ' +
                'placeholder="%" value="' + escapeHtmlMultipleShipment(value) + '">';
        }

        function appendMultipleShipmentExtraRow(selectedId, percentage) {
            var primaryId = multipleShipmentState.primaryShipmentId
                ? String(multipleShipmentState.primaryShipmentId)
                : '';
            var lockedIds = getSelectedMultipleShipmentIds();
            if (primaryId && lockedIds.indexOf(primaryId) === -1) {
                lockedIds.push(primaryId);
            }
            var rowHtml =
                '<tr class="msa-extra-row">' +
                    '<td class="msa-sr" style="vertical-align: middle;"></td>' +
                    '<td>' +
                        '<select class="form-control msa-address-select">' +
                            buildMultipleShipmentOptions(selectedId, lockedIds) +
                        '</select>' +
                    '</td>' +
                    '<td style="vertical-align: middle;">' + buildMultipleShipmentPercentageCell(percentage) + '</td>' +
                    '<td style="vertical-align: middle; text-align: right;">' +
                        '<span class="msa-qty-display">0</span>' +
                    '</td>' +
                    '<td style="vertical-align: middle; text-align: center;">' +
                        '<button type="button" class="btn btn-danger btn-sm msa-remove-row" title="Remove">-</button>' +
                    '</td>' +
                '</tr>';
            $('#multipleShipmentAddressesBody').append(rowHtml);
            renumberMultipleShipmentRows();
            recalculateMultipleShipmentQtys();
        }

        function renderMultipleShipmentTable(data) {
            multipleShipmentState.orderId = data.order_id;
            multipleShipmentState.primaryShipmentId = data.primary_shipment_id || null;
            multipleShipmentState.orderQty = Number(data.order_qty || 0);
            multipleShipmentState.addresses = data.addresses || {};

            $('#multipleShipmentOrderNo').text(data.order_no || '-');
            $('#multipleShipmentOrderQty').text(formatMultipleShipmentQty(multipleShipmentState.orderQty));

            var selectedMap = {};
            (Array.isArray(data.selected_shipments) ? data.selected_shipments : []).forEach(function(row) {
                if (!row || !row.shipment_id) {
                    return;
                }
                selectedMap[String(row.shipment_id)] = row;
            });

            var primaryId = String(data.primary_shipment_id || '');
            var primaryMeta = selectedMap[primaryId] || {};
            var primaryPercentage = primaryMeta.percentage != null
                ? primaryMeta.percentage
                : (Object.keys(selectedMap).length <= 1 ? 100 : '');

            var primaryLabel = data.primary_shipment_label || 'No primary shipment address';
            var body =
                '<tr class="msa-primary-row" data-shipment-id="' +
                    escapeHtmlMultipleShipment(data.primary_shipment_id || '') +
                '">' +
                    '<td class="msa-sr" style="vertical-align: middle;">1</td>' +
                    '<td style="vertical-align: middle;">' +
                        '<input type="hidden" class="msa-primary-id" value="' +
                            escapeHtmlMultipleShipment(data.primary_shipment_id || '') +
                        '">' +
                        '<div style="padding: 8px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px;">' +
                            escapeHtmlMultipleShipment(primaryLabel) +
                        '</div>' +
                    '</td>' +
                    '<td style="vertical-align: middle;">' + buildMultipleShipmentPercentageCell(primaryPercentage) + '</td>' +
                    '<td style="vertical-align: middle; text-align: right;">' +
                        '<span class="msa-qty-display">0</span>' +
                    '</td>' +
                    '<td style="vertical-align: middle; text-align: center;">' +
                        '<button type="button" class="btn btn-success btn-sm msa-add-row" title="Add">+</button>' +
                    '</td>' +
                '</tr>';

            $('#multipleShipmentAddressesBody').html(body);

            var selectedIds = Array.isArray(data.selected_shipment_ids) ? data.selected_shipment_ids : [];
            selectedIds.forEach(function(id) {
                if (!id || String(id) === String(data.primary_shipment_id || '')) {
                    return;
                }
                var meta = selectedMap[String(id)] || {};
                appendMultipleShipmentExtraRow(id, meta.percentage != null ? meta.percentage : '');
            });

            renumberMultipleShipmentRows();
            recalculateMultipleShipmentQtys();
        }

        $(document).on('click', '.add-multiple-shipment-addresses', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var orderId = $(this).data('order-id');
            if (!orderId) {
                toastr.error('Order id not found');
                return;
            }

            var $modal = $('#multipleShipmentAddressesModal');
            $('#multipleShipmentOrderNo').text($(this).data('order-no') || '-');
            $('#multipleShipmentOrderQty').text('-');
            $('#multipleShipmentPercentageTotal').text('0%');
            $('#multipleShipmentPercentageHint').text('');
            $('#multipleShipmentAddressesBody').html(
                '<tr><td colspan="5" class="text-center"><i class="voyager-refresh"></i> Loading...</td></tr>'
            );
            $modal.modal('show');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/multiple-shipment-addresses',
                type: 'GET',
                success: function(response) {
                    if (response.status === 'success' && response.data) {
                        renderMultipleShipmentTable(response.data);
                    } else {
                        $('#multipleShipmentAddressesBody').html(
                            '<tr><td colspan="5" class="text-center text-danger">' +
                            escapeHtmlMultipleShipment((response && response.message) || 'Unable to load addresses.') +
                            '</td></tr>'
                        );
                    }
                },
                error: function(xhr) {
                    var message = 'Unable to load addresses.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    $('#multipleShipmentAddressesBody').html(
                        '<tr><td colspan="5" class="text-center text-danger">' +
                        escapeHtmlMultipleShipment(message) +
                        '</td></tr>'
                    );
                }
            });
        });

        $(document).on('click', '#multipleShipmentAddressesModal .msa-add-row', function(e) {
            e.preventDefault();
            appendMultipleShipmentExtraRow('', '');
        });

        $(document).on('click', '#multipleShipmentAddressesModal .msa-remove-row', function(e) {
            e.preventDefault();
            $(this).closest('tr').remove();
            renumberMultipleShipmentRows();
            recalculateMultipleShipmentQtys();
        });

        $(document).on('input change', '#multipleShipmentAddressesModal .msa-percentage-input', function() {
            recalculateMultipleShipmentQtys();
        });

        $(document).on('click', '#saveMultipleShipmentAddressesBtn', function(e) {
            e.preventDefault();

            var orderId = multipleShipmentState.orderId;
            if (!orderId) {
                toastr.error('Order id not found');
                return;
            }

            if (Number(multipleShipmentState.orderQty || 0) <= 0) {
                toastr.error('Order quantity is missing or zero; cannot split by percentage.');
                return;
            }

            recalculateMultipleShipmentQtys();
            var collected = collectMultipleShipmentRows();
            if (collected.hasEmptyAddress) {
                toastr.error('Please select a shipment address for every row.');
                return;
            }
            if (collected.hasInvalidPercentage) {
                toastr.error('Please enter a percentage greater than 0 for every address.');
                return;
            }

            var percentageTotal = collected.rows.reduce(function(sum, row) {
                return sum + Number(row.percentage || 0);
            }, 0);
            percentageTotal = Math.round(percentageTotal * 100) / 100;
            if (Math.abs(percentageTotal - 100) > 0.01) {
                toastr.error('Shipment percentages must add up to exactly 100%. Current total: ' + percentageTotal + '%.');
                return;
            }

            if (collected.rows.length < 2) {
                toastr.error('Please add at least one extra shipment address.');
                return;
            }

            var $btn = $(this);
            var originalHtml = $btn.html();
            $btn.prop('disabled', true).html('Saving...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/multiple-shipment-addresses',
                type: 'POST',
                data: {
                    shipments: collected.rows,
                    shipment_ids: collected.rows.map(function(row) { return row.shipment_id; }),
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Shipment addresses saved successfully.');
                        $('#multipleShipmentAddressesModal').modal('hide');
                    } else {
                        toastr.error((response && response.message) || 'Unable to save shipment addresses.');
                    }
                },
                error: function(xhr) {
                    var message = 'Unable to save shipment addresses.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });





        function exportPortalOrdersCsv(button) {
            var $button = $(button);
            var originalHtml = $button.html();
            var rowNodes = $.fn.DataTable.isDataTable('#orderTable') ?
                $('#orderTable').DataTable().rows({
                    search: 'applied'
                }).nodes().toArray() :
                $('#tableBody tr').toArray();
            var rows = [
                ['Order No', 'Date', 'Job Name', 'Company', 'Country', 'Status']
            ];

            rowNodes.forEach(function(row) {
                if (!row.dataset.exportOrderNo) {
                    return;
                }
                rows.push([
                    row.dataset.exportOrderNo || '',
                    row.dataset.exportDate || '',
                    row.dataset.exportJobName || '',
                    row.dataset.exportCompany || '',
                    row.dataset.exportCountry || '',
                    row.dataset.exportStatus || ''
                ]);
            });

            if (rows.length === 1) {
                toastr.warning('No orders are available to export.');
                return;
            }

            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Exporting...');
            var csv = rows.map(function(row) {
                return row.map(function(value) {
                    return '"' + String(value).replace(/"/g, '""') + '"';
                }).join(',');
            }).join('\r\n');
            var blob = new Blob(['\uFEFF' + csv], {
                type: 'text/csv;charset=utf-8;'
            });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = 'portal-orders-' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            $button.prop('disabled', false).html(originalHtml);
        }

        const portalOrderColumns = [{
                data: 'representative',
                orderable: false
            },
            {
                data: 'order',
                orderable: true
            },
            {
                data: 'project',
                orderable: false
            },
            {
                data: 'query',
                orderable: false
            },
            {
                data: 'invoice',
                orderable: false
            },
            {
                data: 'artwork',
                orderable: false
            },
            {
                data: 'name',
                orderable: false
            },
            @if (checkUserRoles('developer'))
                {
                    data: 'dimensions',
                    orderable: false
                }, {
                    data: 'total_qty',
                    orderable: false
                },
            @endif {
                data: 'company',
                orderable: false
            },
            {
                data: 'machine',
                orderable: false
            },
            {
                data: 'date',
                orderable: true
            },
            {
                data: 'status',
                orderable: false
            },
            @if ($tab == 'pending')
                {
                    data: 'shipment_status',
                    orderable: false
                },
            @else
                {
                    data: 'country',
                    orderable: true
                },
                @if (checkUserRoles('facility-select-on-order', 'admin', 'developer'))
                    {
                        data: 'facility',
                        orderable: false
                    },
                @endif
            @endif {
                data: 'type',
                orderable: true
            },
            {
                data: 'weight',
                orderable: false
            },
            {
                data: 'approve_by',
                orderable: false
            },
            {
                data: 'odoo_id',
                orderable: false
            },
            {
                data: 'actions',
                orderable: false,
                searchable: false
            }
        ];
        let portalOrderTable = null;
        let portalTableCallback = null;

        function portalTableRequestData(data) {
            const activeTab = $('.browse-heading-tab.active').data('tab');
            const referenceInput = document.getElementById('ref_no_search');
            data.date_filter = localStorage.getItem(activeTabKey + 'date_filter');
            data.customer = localStorage.getItem(activeTabKey + 'customer_filter');
            data.sale_rep = localStorage.getItem(activeTabKey + 'representative_filter');
            data.product = localStorage.getItem(activeTabKey + 'products_filter');
            data.type_filter = localStorage.getItem(activeTabKey + 'type_filter') || 'all';
            data.facility = localStorage.getItem(activeTabKey + 'facility_filter') || 'all';
            data.country = localStorage.getItem(activeTabKey + 'country_filter');
            data.finishes_filter = typeof getStoredFilterArray === 'function' ? getStoredFilterArray('finishes_filter') :
        [];
            data.materials_filter = typeof getStoredFilterArray === 'function' ? getStoredFilterArray('materials_filter') :
                [];
            data.hide_testing = localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0';
            data.tab = '{{ $tab }}';
            data.subTab = activeTab;

            if (data.date_filter === 'custom') {
                data.from_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                data.to_date = localStorage.getItem(activeTabKey + 'custom_to_date');
            }
            if (referenceInput && referenceInput.value.trim() !== '') {
                data.searchWithRefNo = referenceInput.value.trim();
            }
        }

        function refreshTable(callback = null) {
            portalTableCallback = callback;
            if ($.fn.DataTable.isDataTable('#orderTable')) {
                portalOrderTable.ajax.reload(null, true);
                return;
            }

            const $orderTable = $('#orderTable');
            $orderTable
                .off('processing.dt.portalLoader')
                .on('processing.dt.portalLoader', function(event, settings, isProcessing) {
                    $(settings.nTableWrapper).toggleClass('portal-table-loading', isProcessing);
                });

            portalOrderTable = $orderTable.DataTable({
                processing: true,
                serverSide: true,
                deferRender: true,
                searchDelay: 400,
                pageLength: 50,
                lengthMenu: [10, 25, 50, 100],
                order: [],
                language: {
                    processing: '<span class="portal-table-loader" role="status" aria-live="polite"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Loading orders...</span>'
                },
                ajax: {
                    url: '/admin/portal-complete-orders/get/table-data',
                    type: 'GET',
                    data: portalTableRequestData,
                    dataSrc: function(response) {
                        (response.counts || []).forEach(function(count, index) {
                            $(`#${index}_count`).text(`(${count})`);
                        });
                        if (response.all_count !== undefined) {
                            $('#all_count').text(`(${response.all_count})`);
                        }
                        return response.data || [];
                    },
                    error: function(xhr) {
                        $('.browse-heading-tab').css('pointer-events', 'auto').removeClass('disabled');
                        portalTableCallback = null;
                        toastr.error('Error loading table data. Please try again.');
                        console.error('Error loading portal orders:', xhr.responseText || xhr.statusText);
                    }
                },
                columns: portalOrderColumns,
                drawCallback: function() {
                    $('.browse-heading-tab').css('pointer-events', 'auto').removeClass('disabled');
                    if (portalTableCallback && typeof portalTableCallback === 'function') {
                        const callback = portalTableCallback;
                        portalTableCallback = null;
                        callback();
                    }
                }
            });
        }


        $(document).on('click', '.browse-heading-tab', function() {
            const $tab = $(this);

            // Disable the clicked tab
            $tab.css('pointer-events', 'none').addClass('disabled');

            $('.browse-heading-tab').removeClass('active');
            $tab.addClass('active');

            localStorage.setItem(activeTabKey, $tab.data('tabname'));
            const searchWithRefNo = document.getElementById('ref_no_search')
            if (searchWithRefNo) {
                searchWithRefNo.value = "";
            }
            refreshTable();
        });

        function getHTMLForInwardLink(type, no = "", link = "") {
            return `
            <tr class="inward-detail-item">
                <td>
                    <input type="number" 
                            class="form-control inward-no" 
                            name="inward_no[]" 
                            required 
                            min="1"
                            placeholder="Enter inward number"
                            value="${no}"/>
                </td>
                <td>
                    <input type="url" 
                            class="form-control inward-link" 
                            name="inward_links[]" 
                            required 
                            placeholder="Enter link URL"
                            value="${link}"/>
                </td>
                <td>
                    <button type="button"
                            class="btn btn-${type == 'add' ? 'success' : 'danger'} btn-block ${type}-inward-btn" 
                            style="margin-top: 0;">
                                <i class="${type == 'add' ? 'voyager-plus' : 'voyager-minus'}"></i> ${type == 'add' ? 'Add' : 'Remove'}
                            </button>
                </td>
            </tr>
        `
        }

        // Handle modal show event
        $(document).on('click', '.inward-links', function() {
            var orderId = $(this).data('id');
            var orderRef = $(this).data('order');
            var inwardLinks = $(this).data('links');
            console.log("inwardLinks", inwardLinks);
            $('#inward_order_id').val(orderId);
            $('#inwardLinksForm').attr('action', `/admin/portal-complete-orders/${orderId}/save-inward-links`);

            let hrml = '';
            // Reset form - keep only first inward detail
            if (inwardLinks && typeof inwardLinks === 'object' && !Array.isArray(inwardLinks)) {
                Object.entries(inwardLinks).forEach(([inwardNo, inwardLink], index) => {
                    const type = index === 0 ? 'add' : 'remove';
                    hrml += getHTMLForInwardLink(type, inwardNo, inwardLink);
                });
            } else {
                hrml += getHTMLForInwardLink('add');
            }
            $('#inward-details-container').html(hrml);
            $('#inwardOrderRef').text(orderRef);
            $('#inwardLinksModal').modal('show');
        });

        // Add new inward detail
        $(document).on('click', '.add-inward-btn', function() {
            var newInwardHtml = getHTMLForInwardLink('remove');
            $('#inward-details-container').append(newInwardHtml);
        });

        // Remove inward detail (only for non-first inwards)
        $(document).on('click', '.remove-inward-btn', function() {
            const inwardDetails = $('#inward-details-container').find('.inward-detail-item');
            if (inwardDetails.length > 1) {
                $(this).closest('.inward-detail-item').remove();
            } else {
                toastr.error('At least one inward link is required');
            }
        });

        // Fix aria-hidden accessibility issue
        $('#inwardLinksModal').on('shown.bs.modal', function() {
            $(this).attr('aria-hidden', 'false');
        });

        $('#inwardLinksModal').on('hidden.bs.modal', function() {
            $(this).attr('aria-hidden', 'true');
        });

        // Handle form submission
        $('#inwardLinksForm').on('submit', function(e) {
            e.preventDefault();

            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            var originalText = submitBtn.html();

            submitBtn.prop('disabled', true).html(
                '<i class="voyager-refresh voyager-animate-spin"></i> Submitting...');

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#inwardLinksModal').modal('hide');
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Inward links saved successfully');
                        // Refresh table if needed
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        } else {
                            location.reload();
                        }
                    } else {
                        toastr.error(response.message || 'Error saving inward links');
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'An error occurred while saving inward links';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                },
                complete: function() {
                    submitBtn.prop('disabled', false).html(originalText);
                }
            });
        });

        // Handle Send to Odoo button click
        $(document).on('click', '.send-to-odoo-btn', function(e) {
            e.preventDefault();
            var orderId = $(this).data('order-id');
            var $button = $(this);
            var $row = $button.closest('tr');

            // Show confirmation dialog
            var isConfirmed = confirm('Are you sure you want to send this to Odoo?');
            if (!isConfirmed) {
                return;
            }

            // Disable button and show loading state
            $button.prop('disabled', true).html('<span>Sending...</span>');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/send-to-odoo',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Order sent to Odoo successfully');
                        // refreshTable();
                        // Hide the row with fade out animation
                        $row.fadeOut(400, function() {
                            $(this).remove();
                        });
                    } else {
                        toastr.error(response.message || 'Error sending order to Odoo');
                        $button.prop('disabled', false).html('<span>Send to Odoo</span>');
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'An error occurred while sending order to Odoo';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $button.prop('disabled', false).html('<span>Send to Odoo</span>');
                }
            });
        });

        $(document).on('click', '.create-combination-btn', function(e) {
            e.preventDefault();
            var orderId = $(this).data('order-id');
            var $button = $(this);

            if (!confirm('Are you sure you want to do this?')) {
                return;
            }

            $button.prop('disabled', true).html('<span>Creating...</span>');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/create-combination',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Combination created successfully');
                        refreshTable()
                    } else {
                        toastr.error(response.message || 'Could not create combination');
                        $button.prop('disabled', false).html('<span>Create Combination</span>');
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'An error occurred while creating the combination';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $button.prop('disabled', false).html('<span>Create Combination</span>');
                }
            });
        });

        let ReverseOrderId = 0;

        $(document).on('click', '.reverse-order', function(e) {
            e.preventDefault();
            const approvedorders = parseInt($(this).data('approvedorders'));
            ReverseOrderId = $(this).data('id');
            var orderRef = $(this).data('order');
            $('#reverseOrderRef').text(orderRef);

            // Disable invoice cancel option if approvedOrders > 0
            const $invoiceCancelRadio = $('#reason2');
            const $invoiceCancelLabel = $('label[for="reason2"]');

            if (approvedorders > 0) {
                $invoiceCancelRadio.prop('disabled', true);
                $invoiceCancelLabel.css('opacity', '0.5').css('cursor', 'not-allowed');
            } else {
                $invoiceCancelRadio.prop('disabled', false);
                $invoiceCancelLabel.css('opacity', '1').css('cursor', 'pointer');
            }

            $('#reverseOrderModal').modal('show');
        });

        // Reset form when modal is closed
        $('#reverseOrderModal').on('hidden.bs.modal', function() {
            // Reset form
            var $form = $('#reverseOrderForm');
            $form[0].reset();

            // Uncheck all radio buttons
            $form.find('input[name="reason"]').prop('checked', false);

            // Clear textarea
            $('#reverseOrderReason').val('');

            // Remove validation classes
            $form.removeClass('was-validated');
            $form.find('.form-check-input').removeClass('is-invalid');
            $('#reverseOrderReason').removeClass('is-invalid');

            // Clear any error messages
            $form.find('.invalid-feedback').remove();

            // Reset button state
            $form.find('.request-reverse-order-btn').prop('disabled', false).html('Submit');

            // Re-enable invoice cancel option (in case it was disabled)
            const $invoiceCancelRadio = $('#reason2');
            const $invoiceCancelLabel = $('label[for="reason2"]');
            $invoiceCancelRadio.prop('disabled', false);
            $invoiceCancelLabel.css('opacity', '1').css('cursor', 'pointer');
        });

        $(document).on('submit', '#reverseOrderForm', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $submitBtn = $form.find('.request-reverse-order-btn');
            var originalBtnText = $submitBtn.html();

            // Disable submit button and show loading
            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');

            console.log("submitBtn", $submitBtn);

            var orderId = ReverseOrderId
            console.log("orderId", orderId);
            var reason = $form.find("input[name='reason']:checked").val();
            var reasonText = $("#reverseOrderReason").val();

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/request-reverse-order',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    revision_reason: reason,
                    revision_comments: reasonText
                },
                success: function(response) {
                    console.log("response", response);
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Order sent to Odoo successfully');
                        // Close modal (form will reset automatically via hidden.bs.modal event)
                        $('#reverseOrderModal').modal('hide');
                    } else {
                        toastr.error(response.message || 'Error sending order to Odoo');
                        $submitBtn.prop('disabled', false).html(originalBtnText);
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'An error occurred while sending order to Odoo';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
        });

        $(document).on('click', '.request-approve-shipment-btn', function() {
            var orderId = $(this).data('id');
            var orderRef = $(this).data('order-ref');
            $('#approveShipmentOrderId').val(orderId);
            $('#approveShipmentOrderRef').text(orderRef || '');
            $('#approveShipmentRemarks').val('');
            $('#requestApproveShipmentModal').modal('show');
        });

        $(document).on('click', '.mark-as-delivered-btn', function() {
            if (!confirm('Are you sure you want to mark this order as delivered?')) {
                return;
            }

            var $button = $(this);
            var orderId = $button.data('order-id');
            var originalText = $button.html();

            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Updating...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/mark-as-delivered',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    toastr.success(response.message || 'Order marked as delivered successfully.');
                    refreshTable();
                },
                error: function(xhr) {
                    var message = xhr.responseJSON && xhr.responseJSON.message ?
                        xhr.responseJSON.message :
                        'Unable to mark the order as delivered.';
                    toastr.error(message);
                    $button.prop('disabled', false).html(originalText);
                }
            });
        });

        $(document).on('click', '.request-proceed-without-payment-btn', function() {
            var orderId = $(this).data('id');
            var orderRef = $(this).data('order-ref');
            var customerName = $(this).data('customer-name');
            $('#proceedWithoutPaymentOrderId').val(orderId);
            $('#proceedWithoutPaymentOrderRef').text(orderRef || '');
            $('#proceedWithoutPaymentCustomerName').text(customerName || '');
            $('#proceedWithoutPaymentComment').val('');
            $('#requestProceedWithoutPaymentModal').modal('show');
        });

        $('#requestProceedWithoutPaymentModal').on('hidden.bs.modal', function() {
            var $form = $('#requestProceedWithoutPaymentForm');
            $form[0].reset();
            $('#proceedWithoutPaymentOrderId').val('');
            $('#proceedWithoutPaymentOrderRef').text('');
            $('#proceedWithoutPaymentCustomerName').text('');
            $form.find('.request-proceed-without-payment-submit-btn').prop('disabled', false).html(
                'Submit for Approval');
        });

        $(document).on('submit', '#requestProceedWithoutPaymentForm', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $submitBtn = $form.find('.request-proceed-without-payment-submit-btn');
            var originalBtnText = $submitBtn.html();
            var orderId = $('#proceedWithoutPaymentOrderId').val();
            var comment = $.trim($('#proceedWithoutPaymentComment').val());

            if (!orderId) {
                toastr.error('Order not found');
                return;
            }
            if (!comment) {
                toastr.error('Reason / comment is required');
                return;
            }

            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');

            $.ajax({
                url: '/admin/proceed_without_payment_update/' + orderId,
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    comment: comment
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Request sent for approval');
                        $('#requestProceedWithoutPaymentModal').modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || 'Failed');
                        $submitBtn.prop('disabled', false).html(originalBtnText);
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'Request failed';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
        });

        $(document).on('click', '.request-hold-order', function() {
            var orderId = $(this).data('id');
            var orderRef = $(this).data('order');
            $('#holdOrderId').val(orderId);
            $('#holdOrderRef').text(orderRef || '');
            $('#holdOrderReason').val('');
            $('#requestHoldOrderModal').modal('show');
        });

        $('#requestHoldOrderModal').on('hidden.bs.modal', function() {
            var $form = $('#requestHoldOrderForm');
            $form[0].reset();
            $('#holdOrderId').val('');
            $('#holdOrderRef').text('');
            $form.find('.request-hold-order-submit-btn').prop('disabled', false).html('Submit Hold');
        });

        $(document).on('submit', '#requestHoldOrderForm', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $submitBtn = $form.find('.request-hold-order-submit-btn');
            var originalBtnText = $submitBtn.html();
            var orderId = $('#holdOrderId').val();
            var reason = $.trim($('#holdOrderReason').val());

            if (!orderId) {
                toastr.error('Order not found');
                return;
            }
            if (!reason) {
                toastr.error('Hold reason is required');
                return;
            }

            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/request-hold-order',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    reason: reason
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Hold request submitted');
                        $('#requestHoldOrderModal').modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || 'Failed');
                        $submitBtn.prop('disabled', false).html(originalBtnText);
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'Request failed';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
        });

        $(document).on('click', '.request-unhold-order', function() {
            var orderId = $(this).data('id');
            var orderRef = $(this).data('order');
            $('#unholdOrderId').val(orderId);
            $('#unholdOrderRef').text(orderRef || '');
            $('#unholdOrderReason').val('');
            $('#requestUnholdOrderModal').modal('show');
        });

        $('#requestUnholdOrderModal').on('hidden.bs.modal', function() {
            var $form = $('#requestUnholdOrderForm');
            $form[0].reset();
            $('#unholdOrderId').val('');
            $('#unholdOrderRef').text('');
            $form.find('.request-unhold-order-submit-btn').prop('disabled', false).html('Submit Unhold');
        });

        $(document).on('submit', '#requestUnholdOrderForm', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $submitBtn = $form.find('.request-unhold-order-submit-btn');
            var originalBtnText = $submitBtn.html();
            var orderId = $('#unholdOrderId').val();
            var reason = $.trim($('#unholdOrderReason').val());

            if (!orderId) {
                toastr.error('Order not found');
                return;
            }
            if (!reason) {
                toastr.error('Unhold reason is required');
                return;
            }

            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/request-unhold-order',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    reason: reason
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Unhold request submitted');
                        $('#requestUnholdOrderModal').modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || 'Failed');
                        $submitBtn.prop('disabled', false).html(originalBtnText);
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'Request failed';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
        });

        $(document).on('click', '.request-production-not-ship', function() {
            var orderId = $(this).data('id');
            var orderRef = $(this).data('order');
            $('#prodNotShipOrderId').val(orderId);
            $('#prodNotShipOrderRef').text(orderRef || '');
            $('#prodNotShipReason').val('');
            $('#requestProductionNotShipModal').modal('show');
        });

        $('#requestProductionNotShipModal').on('hidden.bs.modal', function() {
            var $form = $('#requestProductionNotShipForm');
            $form[0].reset();
            $('#prodNotShipOrderId').val('');
            $('#prodNotShipOrderRef').text('');
            $form.find('.request-production-not-ship-submit-btn').prop('disabled', false).html('Submit Request');
        });

        $(document).on('submit', '#requestProductionNotShipForm', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $submitBtn = $form.find('.request-production-not-ship-submit-btn');
            var originalBtnText = $submitBtn.html();
            var orderId = $('#prodNotShipOrderId').val();
            var reason = $.trim($('#prodNotShipReason').val());

            if (!orderId) {
                toastr.error('Order not found');
                return;
            }
            if (!reason) {
                toastr.error('Reason is required');
                return;
            }

            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/request-production-not-ship',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    reason: reason
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Request submitted');
                        $('#requestProductionNotShipModal').modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || 'Failed');
                        $submitBtn.prop('disabled', false).html(originalBtnText);
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'Request failed';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
        });

        $('#requestApproveShipmentModal').on('hidden.bs.modal', function() {
            var $form = $('#requestApproveShipmentForm');
            $form[0].reset();
            $('#approveShipmentOrderId').val('');
            $('#approveShipmentOrderRef').text('');
            $form.find('.request-approve-shipment-submit-btn').prop('disabled', false).html('Submit');
        });

        $(document).on('submit', '#requestApproveShipmentForm', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $submitBtn = $form.find('.request-approve-shipment-submit-btn');
            var originalBtnText = $submitBtn.html();
            var orderId = $('#approveShipmentOrderId').val();
            var remarks = $.trim($('#approveShipmentRemarks').val());

            if (!orderId) {
                toastr.error('Order not found');
                return;
            }
            if (!remarks) {
                toastr.error('Remarks are required');
                return;
            }

            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/request-approve-shipment',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    remarks: remarks
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Request submitted successfully');
                        $('#requestApproveShipmentModal').modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        } else {
                            location.reload();
                        }
                    } else {
                        toastr.error(response.message || 'Something went wrong');
                        $submitBtn.prop('disabled', false).html(originalBtnText);
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'An error occurred while submitting request';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
        });

        // Handle Send to We Chat button click
        $(document).on('click', '.send-to-we-chat-btn', function(e) {
            e.preventDefault();
            var $button = $(this);
            var orderId = $button.data('id');

            // Show confirmation
            if (!confirm('Are you sure to want to do this?')) {
                return;
            }

            // Disable button and show loading state
            var originalText = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/send-to-we-chat',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message ||
                            'Order marked as sent to We Chat successfully');
                        // Refresh table
                        refreshTable();
                    } else {
                        toastr.error(response.message || 'Error marking order as sent to We Chat');
                        $button.prop('disabled', false).html(originalText);
                    }
                },
                error: function(xhr) {
                    var errorMessage = 'An error occurred while processing the request';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $button.prop('disabled', false).html(originalText);
                }
            });
        });

        $(document).on('click', '.enable-reverse', function(e) {
            e.preventDefault();
            var $button = $(this);
            var orderId = $button.data('id');
            var orderRef = $button.data('order');
            if (confirm(`Are you sure to want to enable reverse for ${orderRef}?`)) {
                $.ajax({
                    url: '/admin/portal-complete-orders/' + orderId + '/enable-reverse',
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                });
            }
        });
    </script>

@stop
