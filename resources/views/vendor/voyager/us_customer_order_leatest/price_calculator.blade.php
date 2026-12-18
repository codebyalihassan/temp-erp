@php
    $enable = 0;
    $jobcardss = App\Models\UsCustomerOrderLastest::first();
@endphp

@extends('voyager::master')

@can('edit', $jobcardss)

    @section('page_header')
        <p class="page-title"><i class=""></i>Price Calculator</p>
    @stop
    @section('css')
        <style>
            .quotenew {
                margin: 20% !important;
            }
        </style>
        <style>
            /* Custom Confirmation Modal */
            .custom-modal-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.6);
                backdrop-filter: blur(4px);
                z-index: 99999;
                opacity: 0;
            }

            .custom-modal-overlay.active {
                display: flex !important;
                align-items: center;
                justify-content: center;
                opacity: 1;
                animation: opacity 0.3s ease;
            }

            .custom-modal {
                background: #fff;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                max-width: 500px;
                width: 90%;
                overflow: hidden;
                position: relative;
                margin: auto;
                opacity: 1;
                /* animation: fadeIn 0.3s ease; */
            }

            .custom-modal-header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 24px;
                text-align: center;
                position: relative;
            }

            .custom-modal-icon {
                width: 64px;
                height: 64px;
                background: rgba(255, 255, 255, 0.2);
                border-radius: 50%;
                margin: 0 auto 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 32px;
                animation: bounce 0.6s ease;
            }

            .custom-modal-title {
                color: #fff;
                font-size: 24px;
                font-weight: 700;
                margin: 0;
                text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .custom-modal-body {
                padding: 32px 24px;
            }

            .custom-modal-message {
                color: #374151;
                font-size: 16px;
                line-height: 1.6;
                margin-bottom: 20px;
                text-align: center;
            }

            .custom-modal-list {
                background: #f9fafb;
                border-radius: 8px;
                padding: 16px;
                margin: 16px 0;
                max-height: 200px;
                overflow-y: auto;
            }

            .custom-modal-list-item {
                padding: 8px 12px;
                background: #fff;
                border-left: 3px solid #f59e0b;
                margin-bottom: 8px;
                border-radius: 4px;
                font-size: 14px;
                color: #1f2937;
            }

            .custom-modal-list-item:last-child {
                margin-bottom: 0;
            }

            .custom-modal-footer {
                padding: 0 24px 24px;
                display: flex;
                gap: 12px;
                justify-content: center;
            }

            .custom-modal-btn {
                flex: 1;
                padding: 14px 24px;
                border: none;
                border-radius: 8px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .custom-modal-btn-confirm {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: #fff;
                box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            }

            .custom-modal-btn-confirm:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 16px rgba(102, 126, 234, 0.5);
            }

            .custom-modal-btn-cancel {
                background: #fff;
                color: #6b7280;
                border: 2px solid #e5e7eb;
            }

            .custom-modal-btn-cancel:hover {
                background: #f9fafb;
                border-color: #d1d5db;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                }

                to {
                    opacity: 1;
                }
            }

            @keyframes slideIn {
                from {
                    transform: scale(0.7);
                    opacity: 0;
                }

                to {
                    transform: scale(1);
                    opacity: 1;
                }
            }

            @keyframes bounce {

                0%,
                100% {
                    transform: translateY(0);
                }

                50% {
                    transform: translateY(-10px);
                }
            }

            .custom-modal-list::-webkit-scrollbar {
                width: 6px;
            }

            .custom-modal-list::-webkit-scrollbar-track {
                background: #f1f1f1;
                border-radius: 10px;
            }

            .custom-modal-list::-webkit-scrollbar-thumb {
                background: #888;
                border-radius: 10px;
            }

            .custom-modal-list::-webkit-scrollbar-thumb:hover {
                background: #555;
            }
        </style>
        @if (@$_REQUEST['iframe'] == 1)
            <style>
                .side-menu {
                    display: none !important;
                }

                .side-body {
                    margin-left: -5% !important;

                }

                .asad {
                    width: 100% !important;
                }

                .navbar {
                    display: none !important;
                }

                img {
                    width: 70px !important;
                    height: 50px !important;
                }
            </style>
        @endif
        {{-- <meta name="csrf-token" content="{{ csrf_token() }}"> --}}
        <style>
            .form {
                margin-top: -51px !important;
            }

            body {
                overflow-x: hidden;
            }

            .para {
                font-size: 10px !important;
            }

            .paras {
                margin-top: -25px !important;
            }

            .paras p {
                width: 116px !important;
            }

            .headlink h2 {
                margin-left: 34px !important;
            }

            .header {
                margin-top: 330px !important;
                margin-left: -30px !important;
            }

            .headlink img {
                width: 80px !important;
                margin-left: -27px !important;
            }

            .line p {
                margin-bottom: -3px !important;
                width: 100% !important;
            }

            .line {
                margin-bottom: 10px !important;
            }

            .tables {
                width: 75% !important;
                line-height: 2px !important;
                margin-top: -3px !important;
            }

            .headlink {
                margin-top: -17px !important;
                width: 65% !important;
            }

            .line-a {
                display: none !important;
            }

            .container-100vh {
                /*min-height: 50vh;*/
                /*max-height: 100vh;*/
                /*height: 100vh;*/
                display: flex;
                /*overflow: hidden;*/
            }

            .listing-container,
            .detail-container {
                transition: width 0.5s ease;
            }

            .listing-container {
                height: auto;
                width: 100%;
                overflow-y: auto;
            }

            .header h1 {
                margin-left: -82px !important;
                font-size: 73px !important;
            }

            tbody {
                line-height: 0px !important;
                ;
            }

            .detail-container {
                width: 0;
                overflow-y: auto;
                background-color: white;
                padding: 10px 20px;
                margin: 5px 10px;
                display: none;
                position: relative;
            }

            .container-expanded .listing-container {
                width: 100%;
            }

            .container-expanded .detail-container {
                width: 35%;
                display: block;
            }

            .close-icon {
                position: absolute;
                top: 3px;
                width: 30px;
                height: 30px;
                right: 19px;
                font-size: 30px;
                font-weight: 400;
                border: 1px solid red;
                border-radius: 5px;
                cursor: pointer;
                color: red;
                z-index: 2;
                text-align: center;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            object {
                width: 100%;
                height: 100vh
            }

            .dataTables_scrollBody {
                /*min-height: 30vh;*/
                max-height: 60vh;
            }

            span.status {
                font-weight: bold;
            }

            .listing-container::-webkit-scrollbar {
                display: none;
            }
        </style>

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

            .check_img>ul>li>input[type="radio"][id^="cb"] {}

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

            .table-striped {
                background: #f7f7f7 !important;
            }

            /*.col-md-1 {*/
            /*    width: 12%;*/
            /*}*/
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

            .g-blinking {
                animation: g-blink-animation 2s ease-in-out infinite;
                font-weight: 900;
                position: absolute;
                top: -13px;
                left: 50%;
                color: green;
            }

            @keyframes g-blink-animation {
                0% {
                    opacity: 1;
                }

                50% {
                    opacity: 0;
                }

                100% {
                    opacity: 1;
                }
            }
        </style>
        @include('vendor.voyager.us_customer_order_leatest.include.share-pricing-ui-styles')
    @stop

    @section('content')
        {!! showColorWingTag(@$order_taking->customer->company_id) !!}
        {!! payStatus($order_taking->id) !!}
        {!! aluFoilAlert($order_taking->id) !!}
        {!! alertCarrugated($order_taking->id) !!}
        {!! alert785mmJb(@$pricingusa) !!}
        {!! alertSpout(@$order_taking->order_Detail->pluck('id')->toArray()) !!}
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php

            // ddWithUserId(43,@$pricingusa,@$order_taking);
            $queryType = $order_taking->order_Detail->first()->type;

            if ($order_taking->status_order > 3) {
                $isReferral = $order_taking->referral_charge;
                $isCreditCharge = $order_taking->credit_charge;
            } else {
                $isReferral = @$order_taking->customer->referral_id != null ? 1 : 0;
                $isCreditCharge = @$order_taking->customer->credit_charge;
            }
        @endphp
        <div class="page-content edit-add container-fluid container-100vh container-main">
            <div class="listing-container p-3">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <form id="price-calculate" class="pricingForm"
                            action="{{ url('admin/us-customer-order-latests/calculate_price/' . $order_taking->id) }}"
                            method="POST" enctype="multipart/form-data">
                            <input type="hidden" id="_query_id" value="{{ $order_taking->id }}">
                            <input type="hidden" id="_price_calc_device" value="{{ $device ?? 'web' }}">
                            <input type="hidden" name="pricing_viewed_attachment_ids" id="pricing_viewed_attachment_ids" value="[]">
                            {{ csrf_field() }}
                            {{ method_field('put') }}
                            <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                                <div style="margin-bottom: 10px;">
                                    @php
                                        $lastQuoteMatchesRef = false;
                                        // if (checkUserRoles('developer')) {
                                        //     $lastCustomerQuote = \App\Models\UsCustomerOrderLastest::query()
                                        //         ->where('customer_id', @$order_taking->customer_id)
                                        //         ->whereIn('status_order', [4, 5])
                                        //         ->where('id', '!=', @$order_taking->id)
                                        //         ->orderByDesc('id')
                                        //         ->first(['id', 'ref_order_id', 'job_date', 'status_order']);
                                        //     $lastQuoteMatchesRef = $lastCustomerQuote
                                        //         && (int) @$order_taking->quote_ref_id === (int) $lastCustomerQuote->id;
                                        // }
                                    @endphp
                                    <div
                                        style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                        <div style="margin-right: 1rem;">
                                            <h4 style="height:0;margin:0;font-weight: bolder;">Query #
                                                {{ $order_taking->order_ref }}
                                                @if (checkUserRoles('admin'))
                                                    &nbsp;&nbsp;&nbsp;
                                                    <button type="button" class="btn btn-primary history-button "
                                                        onclick="toggleHistoryPanel(this)"
                                                        data-id="{{ $order_taking->id }}">History
                                                    </button>
                                                @endif
                                                &nbsp;&nbsp;&nbsp;
                                                {{-- Revision Comments Button --}}
                                                {{-- <button type="button" class="revision-btn" id="revisionCommentsBtn"
                                onclick="toggleRevisionPanel(this)" data-id="{{$order_taking->id}}">
                                <span class="btn-label">Revision Comments</span>
                            </button> --}}

                                                <button type="button" class="btn btn-warning "
                                                    onclick="toggleRevisionPanel(this)">Revision Comments
                                                </button>
                                                @if (checkUserRoles('it_department') && request('update_quote') != 2 && (int) $order_taking->status_order > 3 && (int) $order_taking->status_order !== 6)
                                                    <a class="btn btn-success"
                                                        href="{{ url('admin/us-customer-order-latests/calculate_price/web/' . $order_taking->id . '/edit?update_quote=2') }}"
                                                        onclick="return confirm('Are you sure you want to update quote prices?');">
                                                        Update Quote Prices
                                                    </a>
                                                @endif
                                                @if (auth()->user()->id == 54)
                                                    <button type="button" class="btn btn-info" id="openProjectMaterialsModal"
                                                        title="View and change materials per project">
                                                        Project Materials
                                                    </button>
                                                @endif
                                                @if ($order_taking->quoteRef)
                                                    <span>(Reference <a class="query-modal-button{{ checkUserRoles('developer') && $lastQuoteMatchesRef ? ' quote-ref-match' : '' }}" href="javascript:void(0);"
                                                            style="text-decoration: underline; cursor: pointer;"
                                                            onclick="openModalWithID('{{ $order_taking->quote_ref_id }}');">{{ $order_taking->quoteRef->order_ref }}</a>)</span>
                                                @endif
                                            </h4>

                                        </div>
                                        @php
                                            $isCanada =
                                                !empty($order_taking->customer->address) &&
                                                Str::contains(strtolower($order_taking->customer->address), 'canada');
                                        @endphp

                                        @if ($isCanada)
                                            <span>&#127464;&#127462;</span>
                                        @endif
                                        {{-- @if (checkUserRoles('developer'))
                                            <button type="button" class="btn btn-warning" data-id="{{ $order_taking->id }}"
                                                onclick="sendForGravureChecking(this)">Send for Gravure Checking</button>
                                        @endif --}}
                                        {{-- @include('vendor.voyager.us_customer_order_leatest.include.rfq-report-button')
                                        @include('vendor.voyager.us_customer_order_leatest.include.last-quote-button') --}}
                                        <img src="/img/qr.png" alt="QR code" style="height:50px;">
                                    </div>
                                    @include('vendor.voyager.us_customer_order_leatest.include.revision-comments-panel')
                                </div>
                                <hr style="margin-top: 0;">
                                @include('vendor.voyager.us_customer_order_leatest.include.logs-detail-table')
                                @php
                                    $pricesplit = 1;
                                    $enable = 1;
                                @endphp
                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                @include('vendor.voyager.us_customer_order_leatest.include.linked-qty-mismatch-page-alert')
                                @if (@$order_taking->customer && @$order_taking->customer->payments->isEmpty())
                                    @include('vendor.voyager.blinking-alert', [
                                        'title' => 'New Customer!',
                                        'message' => '',
                                        'color' => '#5cb35c',
                                        'left' => '20',
                                    ])
                                @endif
                                @php
                                    $enable = 0;
                                @endphp
                                <input type="hidden" id="orderType" value="{{ $order_taking->order_Detail->first()->type }}">
                                <input type="hidden" id="orderStatusForPricing" value="{{ $order_taking->status_order }}">
                                <table class="table table-striped fulltable" id="myTable">

                                    <tbody id="acc_table">
                                        @foreach ($order_taking->order_Detail as $key11 => $order_detail)
                                            <tr class="count " data="{{ $key11 }}" data-id="{{ $order_detail->id }}" data-linked-child="{{ $order_detail->linked_query_detail_id ? 1 : 0 }}">
                                                <td>
                                                    <div class="MuiBox-root css-1opm0co"
                                                        style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                                            <div class="MuiBox-root css-70qvj9"
                         style="height: 50px;width: 100%;display: flex;justify-content: space-between">
                                                            <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                                Projects {{ $key11 + 1 }}
                                                                @include('vendor.voyager.us_customer_order_leatest.include.share-project-pricing-dropdown', ['projectNumber' => $key11 + 1])
                                                                @include('vendor.voyager.us_customer_order_leatest.include.chatmodule')


                                                                @if (@$order_detail->old_detail_id != null)
                                                                    @include('vendor.voyager.us_customer_order_leatest.include.oldquotebutton')
                                                                @endif
                                                                @include('vendor.voyager.us_customer_order_leatest.include.quote-version')
                                                                @if (checkUserRoles('developer'))
                                                                    <button type="button"
                                                                        class="btn btn-sm btn-primary china-ledger-check-btn"
                                                                        data-detail-id="{{ $order_detail->id }}"
                                                                        data-project-number="{{ $key11 + 1 }}"
                                                                        data-project-name="{{ e($order_detail->job_name) }}"
                                                                        style="margin-left: 8px; vertical-align: middle;">
                                                                        <i class="voyager-book"></i> Check in China Ledger
                                                                    </button>
                                                                @endif

                                                            </h5>
                                                        </div>

                                                    </div>
                                                    @php
                                                        $response = $order_detail->sinalite_detail;
                                                    @endphp
                                                    @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                                                    <div class="project-linked-quotes-row hide-on-collapse"
                                                         style="display: flex; justify-content: flex-end; padding: 0 20px 8px;">
                                                        @include('vendor.voyager.us_customer_order_leatest.include.linked-quote-pricing-block')
                                                    </div>
                                                    {{-- @if(auth()->user()->id == 43 && checkUserRoles("developer"))
                                                        @include('vendor.voyager.us_customer_order_leatest.price_calulate_sku-ali')
                                                    @else --}}
                                                        @include('vendor.voyager.us_customer_order_leatest.price_calulate_sku')
                                                    {{-- @endif --}}
                                                    @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                                                </td>
                                            </tr>
                                        @endforeach

                                    </tbody>
                                </table>
                                @include('vendor.voyager.us_customer_order_leatest.include.special-requirement-read-checkbox')
                                @if (auth()->user()->id == 54 || auth()->user()->id == 17)
                                    <div class="col-md-12" style=" margin-bottom: 5%; ">
                                        <label>Quote Manager Comment </label>
                                        <input type="text" class="form-control" name="manager_comment"
                                            value="{{ $order_taking->manager_comments }}">
                                    </div>
                                @endif

                                @if (Auth::user()->hasRole('manager'))
                                    <input type="hidden" name="savestatus" value="1">
                                @endif


                                {{-- Tag Input Feature --}}
                                @include('vendor.voyager.us_customer_order_leatest.include.tag-input')
                                @include('vendor.voyager.projects.reprint-fields')
                                @include('vendor.voyager.us_customer_order_leatest.include.share-pricing-button')
                                @include('vendor.voyager.us_customer_order_leatest.include.submit-buttons')
                            </div>
                        </form>

                    </div>
                </div>

            </div>
            <div class="detail-container p-3" style="position: fixed;right: 0;top: 68px;">
                <span class="close-icon" onclick="hideDetails(this)">×</span>
                <div class="detail-content" style="margin-top: -35px">
                    <style>
                        * {
                            padding: 0px;
                            margin: 0px;
                            box-sizing: border-box;

                        }

                        .form {
                            width: 235mm;
                            margin: auto;
                            height: 297mm;
                            color: black;
                        }

                        .headlink {
                            display: flex;
                            justify-content: space-between;

                        }

                        .header h1 {
                            transform: rotate(-90deg);
                            float: left;
                            margin-top: -671px;
                            margin-left: -147px;
                            font-size: 130px;


                        }

                        .para {
                            margin-left: 37px;
                            text-align: justify;
                            font-size: larger;
                            color: #000000;

                        }

                        .line {
                            border-bottom: 1px solid black;
                            width: 80%;
                            font-weight: bold;
                            margin-top: 15px;

                        }

                        .info {
                            display: flex;
                            font-size: larger;

                        }

                        .paras p {
                            padding-left: 10px;
                            padding-top: 10px;
                        }

                        .tables {
                            width: 670px;
                            margin-top: 15px;
                            margin-left: 67px;
                            font-size: larger;
                            font-weight: bold;

                        }

                        .line-a {
                            display: flex;
                            width: 636px;
                            justify-content: space-between;
                            margin-top: 25px;
                        }

                        @media print {
                            body {
                                width: 210mm;
                            }

                            @page :blank {
                                display: none;
                            }
                        }

                        td,
                        th {
                            padding: 5px;
                        }
                    </style>


                </div>
            </div>
            @include('vendor.voyager.us_customer_order_leatest.include.sidebarchat')
        </div>



        @include('vendor.voyager.us_customer_order_leatest.dielinemodal')
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>

        <!-- Bootstrap Modal -->
        <div id="iframeModal" class="modal fade" tabindex="-1" role="dialog">
            <div class="modal-dialog"
                style="width: auto; min-width: 30%; height: 95%; margin: 0; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);">
                <div class="modal-content" style="height: 80%;">

                    <div class="modal-header" style="width: 100%">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Preview</h4>
                    </div>

                    <div class="modal-body" style="height: 90%; position: relative;">
                        <!-- Loader -->
                        <div id="iframeLoader"
                            style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 10;">
                            <span class="text-center">
                                <i class="glyphicon glyphicon-refresh glyphicon-spin"></i> Loading...
                            </span>
                        </div>

                        <!-- Iframe -->
                        <iframe id="previewFrame" src="" width="100%" height="100%" frameborder="0"
                            style="display: none;"></iframe>
                    </div>

                </div>
            </div>
        </div>


        <input type="hidden" id="credit_charge" value="{{ $isCreditCharge }}">
        <input type="hidden" id="is_referral" value="{{ $isReferral }}">

        <!-- Custom Confirmation Modal -->
        <div class="custom-modal-overlay" id="customConfirmModal">
            <div class="custom-modal">
                <div class="custom-modal-header">
                    <div class="custom-modal-icon">⚠️</div>
                    <h3 class="custom-modal-title">Price Confirmation Required</h3>
                </div>
                <div class="custom-modal-body">
                    <p class="custom-modal-message">The following projects have total prices less than or equal to
                        <strong>$400</strong>:
                    </p>
                    <div class="custom-modal-list" id="customModalList"></div>
                    <p class="custom-modal-message" style="margin-top: 16px; font-weight: 500;">Do you want to proceed with
                        creating the quote?</p>
                </div>
                <div class="custom-modal-footer">
                    <button class="custom-modal-btn custom-modal-btn-cancel" onclick="closeCustomModal(false)">Cancel</button>
                    <button class="custom-modal-btn custom-modal-btn-confirm" onclick="closeCustomModal(true)">Confirm &
                        Proceed</button>
                </div>
            </div>
        </div>

        @if (checkUserRoles('developer'))
        {{-- Markup only; price-calculator pin CSS/JS lives in china-ledger-match-modal-price-calculator-fix --}}
        <div class="modal fade" id="chinaLedgerMatchModal" tabindex="-1" role="dialog" aria-labelledby="chinaLedgerMatchModalLabel" aria-hidden="true">
            <div class="modal-dialog china-ledger-match-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <div class="china-ledger-match-heading">
                            <h4 class="modal-title" id="chinaLedgerMatchModalLabel">
                                <span class="china-ledger-match-icon"><i class="voyager-book"></i></span>
                                Check in China Ledger
                            </h4>
                            <p class="china-ledger-match-subtitle" id="china-ledger-match-subtitle"></p>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="china-ledger-match-filters">
                            <div class="china-ledger-match-filters-top">
                                <span class="china-ledger-match-section-label">Match options</span>
                                <button type="button" class="btn btn-primary btn-sm" id="china-ledger-match-search-btn">
                                    <i class="voyager-search"></i> Search
                                </button>
                            </div>
                            <div class="china-ledger-match-flags">
                                <label class="china-ledger-check">
                                    <input type="checkbox" class="china-ledger-match-flag" name="match_product" value="1" checked>
                                    <span>Product</span>
                                </label>
                                <label class="china-ledger-check">
                                    <input type="checkbox" class="china-ledger-match-flag" name="match_material" value="1" checked>
                                    <span>Material</span>
                                </label>
                                <label class="china-ledger-check">
                                    <input type="checkbox" class="china-ledger-match-flag" name="match_sizes" value="1" checked>
                                    <span>Sizes</span>
                                </label>
                                <label class="china-ledger-check">
                                    <input type="checkbox" class="china-ledger-match-flag" name="match_finishes" value="1" checked>
                                    <span>Finishes</span>
                                </label>
                                <label class="china-ledger-check">
                                    <input type="checkbox" class="china-ledger-match-flag" name="match_qty" id="china-ledger-match-qty" value="1" checked>
                                    <span>Qty</span>
                                </label>
                                <div class="china-ledger-match-qty-tiers" id="china-ledger-match-qty-tiers">
                                    <label class="china-ledger-check china-ledger-check-sm">
                                        <input type="checkbox" class="china-ledger-match-qty-tier" name="match_qty_tier1" value="1" checked>
                                        <span>Tier 1 (±2%)</span>
                                    </label>
                                    <label class="china-ledger-check china-ledger-check-sm">
                                        <input type="checkbox" class="china-ledger-match-qty-tier" name="match_qty_tier2" value="1">
                                        <span>Tier 2 (±2%)</span>
                                    </label>
                                    <label class="china-ledger-check china-ledger-check-sm">
                                        <input type="checkbox" class="china-ledger-match-qty-tier" name="match_qty_tier3" value="1">
                                        <span>Tier 3 (±2%)</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div id="china-ledger-match-target" class="china-ledger-match-target"></div>
                        <div id="china-ledger-match-flash" class="alert alert-danger china-ledger-match-flash" style="display:none;"></div>
                        <div class="china-ledger-match-results-head">
                            <span class="china-ledger-match-section-label">Results</span>
                            <span class="china-ledger-match-count-badge" id="china-ledger-match-count"></span>
                        </div>
                        <div class="china-ledger-match-table-wrap">
                            <div id="china-ledger-match-loading" class="china-ledger-match-loading" style="display:none;">
                                <i class="fa fa-spinner fa-spin"></i> Searching DULUX / China ledger matches…
                            </div>
                            <table class="table" id="china-ledger-match-table">
                                <thead>
                                    <tr>
                                        <th>Order No</th>
                                        <th>Product</th>
                                        <th>Material</th>
                                        <th>Dimensions</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">USD Unit Cost</th>
                                        <th>Finishes</th>
                                    </tr>
                                </thead>
                                <tbody id="china-ledger-match-tbody">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted china-ledger-empty">Choose match options and click Search.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Project Materials Modal -->
        <div class="modal fade" id="projectMaterialsModal" tabindex="-1" role="dialog" aria-labelledby="projectMaterialsModalLabel">
            <div class="modal-dialog modal-lg" role="document" style="max-width: 800px;margin-left: 0% !important;">
                <div class="modal-content">
                    <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 1;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="projectMaterialsModalLabel">Project-wise Materials</h4>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted" style="margin-bottom: 15px;">Current material per project. Select new material from dropdown to change.</p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">Project #</th>
                                        <th>Project Name</th>
                                        <th>Current Material</th>
                                        <th>New Material</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order_taking->order_Detail as $key11 => $order_detail)
                                        @php
                                            $subcategory = \App\Models\UsCustomerOrderImg::find($order_detail->image);
                                            $materialList = collect();
                                            $currentMaterialName = $order_detail->material ? $order_detail->material->product_name : '—';
                                            if ($order_detail->type == 5 && $order_detail->sanalite_category && $order_detail->sanalite_category->detail) {
                                                $materialList = $order_detail->sanalite_category->detail;
                                                $curr = collect($order_detail->sanalite_category->detail)->firstWhere('sinalite_id', $order_detail->board_id);
                                                $currentMaterialName = $curr ? $curr->name : '—';
                                            } elseif ($subcategory) {
                                                $materialList = \App\Models\UsOrderMaterial::where('active', 1)->where('type', $subcategory->type)->orderBy('product_name')->get();
                                            }
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $key11 + 1 }}</strong></td>
                                            <td>{{ $order_detail->job_name ?: '—' }}</td>
                                            <td>{{ $currentMaterialName }}</td>
                                            <td>
                                                <select class="form-control project-material-select" data-detail-id="{{ $order_detail->id }}">
                                                    @if ($order_detail->type == 5 && $order_detail->sanalite_category && $order_detail->sanalite_category->detail)
                                                        @foreach ($order_detail->sanalite_category->detail as $dt)
                                                            <option value="{{ $dt->sinalite_id }}" @if ($order_detail->board_id == $dt->sinalite_id) selected @endif>{{ $dt->name }}</option>
                                                        @endforeach
                                                    @else
                                                        @foreach ($materialList as $rec)
                                                            <option value="{{ $rec->id }}" @if ($order_detail->board_id == $rec->id) selected @endif>{{ $rec->product_name }}</option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="applyProjectMaterials">Save to DB & Reload</button>
                    </div>
                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    @include('vendor.voyager.partials.customer-summary-modal-price-calculator-fix')
    @if (checkUserRoles('developer'))
        @include('vendor.voyager.partials.customer-history-modal-price-calculator-fix')
        @include('vendor.voyager.partials.china-ledger-match-modal-price-calculator-fix')
    @endif
    @include('vendor.voyager.us_customer_order_leatest.query.project-attachments-assets')
    @include('vendor.voyager.us_customer_order_leatest.include.unique-for-pricing')
    @include('vendor.voyager.us_customer_order_leatest.include.share-pricing')
    @include('vendor.voyager.us_customer_order_leatest.include.linked-quote-widgets-js')
    @if (checkUserRoles('developer'))
        @include('vendor.voyager.us_customer_order_leatest.include.suggest-qty-modal')
    @endif

    <script>
        const quoteBy = @json($order_taking->quote_by) === null ? true : false;
        const orderType = parseInt(document.getElementById("orderType").value)
        try {
            window.__pricingAutocloseTab = (new URLSearchParams(window.location.search).get('autoclose') === '1');
        } catch (e) {
            window.__pricingAutocloseTab = false;
        }
        const userId = @json(auth()->user()->id);
        console.log("userId", userId);

        @if (checkUserRoles('developer'))
        (function initChinaLedgerMatchModal() {
            const matchUrl = @json(route('admin.dulux-order-pricing.china-ledger.match-specs'));
            const csrf = @json(csrf_token());
            let activeDetailId = null;

            const $modal = $('#chinaLedgerMatchModal');
            const $tbody = $('#china-ledger-match-tbody');
            const $loading = $('#china-ledger-match-loading');
            const $flash = $('#china-ledger-match-flash');
            const $count = $('#china-ledger-match-count');
            const $subtitle = $('#china-ledger-match-subtitle');
            const $target = $('#china-ledger-match-target');
            const $searchBtn = $('#china-ledger-match-search-btn');

            function escapeHtml(value) {
                return $('<div>').text(value == null ? '' : value).html();
            }

            function fmt(value, decimals) {
                if (value === null || value === undefined || value === '') return '—';
                const n = Number(value);
                if (Number.isNaN(n)) return escapeHtml(value);
                return n.toLocaleString(undefined, {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals,
                });
            }

            function showError(message) {
                $flash.text(message || 'Something went wrong.').show();
            }

            function clearError() {
                $flash.hide().text('');
            }

            function syncQtyTierVisibility() {
                const qtyOn = $modal.find('#china-ledger-match-qty').is(':checked');
                const $tiers = $modal.find('#china-ledger-match-qty-tiers');
                $tiers.toggleClass('is-hidden', !qtyOn);
                if (qtyOn) {
                    const anyTier = $modal.find('.china-ledger-match-qty-tier:checked').length > 0;
                    if (!anyTier) {
                        $modal.find('.china-ledger-match-qty-tier[name="match_qty_tier1"]').prop('checked', true);
                    }
                }
            }

            function matchFlags() {
                const flags = {};
                $modal.find('.china-ledger-match-flag').each(function () {
                    flags[this.name] = this.checked ? 1 : 0;
                });
                if (flags.match_qty) {
                    $modal.find('.china-ledger-match-qty-tier').each(function () {
                        flags[this.name] = this.checked ? 1 : 0;
                    });
                    if (!flags.match_qty_tier1 && !flags.match_qty_tier2 && !flags.match_qty_tier3) {
                        flags.match_qty_tier1 = 1;
                    }
                } else {
                    flags.match_qty_tier1 = 0;
                    flags.match_qty_tier2 = 0;
                    flags.match_qty_tier3 = 0;
                }
                return flags;
            }

            function normText(value) {
                return String(value == null ? '' : value).trim().toLowerCase().replace(/\s+/g, ' ');
            }

            function normFinishSet(value) {
                return String(value == null ? '' : value)
                    .split(/\s*,\s*/)
                    .map(function (part) { return normText(part); })
                    .filter(Boolean)
                    .sort()
                    .join('|');
            }

            function normDims(value) {
                return normText(value).replace(/×/g, 'x').replace(/\s*x\s*/g, ' x ');
            }

            function qtyInRanges(qty, ranges) {
                const n = Number(qty);
                if (!Number.isFinite(n) || !ranges || !ranges.length) {
                    return false;
                }
                return ranges.some(function (range) {
                    const min = Number(range.min);
                    const max = Number(range.max);
                    return Number.isFinite(min) && Number.isFinite(max) && n + 0.0001 >= min && n - 0.0001 <= max;
                });
            }

            function cellClass(classes) {
                const list = (classes || []).filter(Boolean);
                return list.length ? ' class="' + list.join(' ') + '"' : '';
            }

            function targetFinishTokens(finishesCsv) {
                const map = {};
                String(finishesCsv == null ? '' : finishesCsv)
                    .split(/\s*,\s*/)
                    .forEach(function (part) {
                        const raw = String(part || '').trim();
                        const key = normText(raw);
                        if (key) {
                            map[key] = true;
                        }
                    });
                return map;
            }

            function renderFinishesHtml(finishesCsv, targetFinishMap) {
                const raw = String(finishesCsv == null ? '' : finishesCsv).trim();
                if (!raw) {
                    return '—';
                }
                const parts = raw.split(/\s*,\s*/).filter(Boolean);
                if (!parts.length) {
                    return '—';
                }
                return parts.map(function (part) {
                    const text = String(part || '').trim();
                    const key = normText(text);
                    if (key && targetFinishMap[key]) {
                        return '<span class="china-ledger-finish-hit">' + escapeHtml(text) + '</span>';
                    }
                    return escapeHtml(text);
                }).join(', ');
            }

            function renderRows(rows, target) {
                if (!rows || !rows.length) {
                    $tbody.html('<tr><td colspan="7" class="text-center text-muted">No matching data found.</td></tr>');
                    return;
                }

                target = target || {};
                const targetProduct = normText(target.product);
                const targetMaterial = normText(target.material);
                const targetDims = normDims(target.dimensions);
                const targetFinishMap = targetFinishTokens(target.finishes);
                const qtyRanges = target.qty_ranges || [];
                // Fallback: ±2% of each target qty when ranges not returned
                const fallbackRanges = (!qtyRanges.length && Array.isArray(target.qtys))
                    ? target.qtys.map(function (q) {
                        const qty = Number(q);
                        return { min: qty * 0.98, max: qty * 1.02 };
                    })
                    : qtyRanges;

                $tbody.html(rows.map(function (row) {
                    const productHit = targetProduct !== '' && normText(row.product) === targetProduct;
                    const materialHit = targetMaterial !== '' && normText(row.material) === targetMaterial;
                    const sizesHit = targetDims !== '' && normDims(row.dimensions) === targetDims;
                    const qtyHit = qtyInRanges(row.quantity, fallbackRanges);

                    return '<tr>'
                        + '<td>' + escapeHtml(row.order_no) + '</td>'
                        + '<td' + cellClass([productHit ? 'china-ledger-hit' : '']) + '>' + escapeHtml(row.product || '—') + '</td>'
                        + '<td' + cellClass([materialHit ? 'china-ledger-hit' : '']) + '>' + escapeHtml(row.material || '—') + '</td>'
                        + '<td' + cellClass([sizesHit ? 'china-ledger-hit' : '']) + ' style="white-space:nowrap;">' + escapeHtml(row.dimensions || '—') + '</td>'
                        + '<td' + cellClass(['text-right', qtyHit ? 'china-ledger-hit' : '']) + '>' + fmt(row.quantity, 0) + '</td>'
                        + '<td class="text-right">' + fmt(row.unit_price, 6) + '</td>'
                        + '<td>' + renderFinishesHtml(row.finishes, targetFinishMap) + '</td>'
                        + '</tr>';
                }).join(''));
            }

            function runSearch() {
                if (!activeDetailId) {
                    showError('Project detail is missing.');
                    return;
                }

                clearError();
                $loading.show();
                $searchBtn.prop('disabled', true);
                $tbody.html('');
                $count.text('');

                const body = Object.assign({
                    _token: csrf,
                    detail_id: activeDetailId,
                }, matchFlags());

                $.ajax({
                    url: matchUrl,
                    method: 'POST',
                    data: body,
                    dataType: 'json',
                }).done(function (payload) {
                    if (!payload || payload.status !== 'ok') {
                        showError((payload && payload.message) || 'Unable to search matches.');
                        renderRows([], {});
                        return;
                    }

                    const target = payload.target || {};
                    const tierQtys = target.tier_qtys || {};
                    const qtyRanges = target.qty_ranges || [];
                    let qtyChips = '';
                    if (qtyRanges.length) {
                        qtyChips = qtyRanges.map(function (r) {
                            return '<span class="china-ledger-chip china-ledger-chip-qty">T' + r.tier + ': '
                                + escapeHtml(r.qty) + ' (' + escapeHtml(r.min) + '–' + escapeHtml(r.max) + ')</span>';
                        }).join('');
                    } else if (tierQtys && (tierQtys[1] || tierQtys[2] || tierQtys[3])) {
                        qtyChips = [1, 2, 3].filter(function (t) {
                            return tierQtys[t];
                        }).map(function (t) {
                            return '<span class="china-ledger-chip china-ledger-chip-qty">T' + t + ': '
                                + escapeHtml(tierQtys[t]) + '</span>';
                        }).join('');
                    } else if ((target.qtys || []).length) {
                        qtyChips = (target.qtys || []).map(function (q) {
                            return '<span class="china-ledger-chip china-ledger-chip-qty">' + escapeHtml(q) + '</span>';
                        }).join('');
                    } else {
                        qtyChips = '<span class="china-ledger-chip">—</span>';
                    }

                    const finishChips = String(target.finishes || '')
                        .split(/\s*,\s*/)
                        .filter(Boolean)
                        .map(function (f) {
                            return '<span class="china-ledger-chip">' + escapeHtml(f) + '</span>';
                        }).join('') || '<span class="china-ledger-chip">—</span>';

                    $target.html(
                        '<div class="china-ledger-target-row">'
                        + '<span class="china-ledger-target-label">Target</span>'
                        + '<span class="china-ledger-chip">' + escapeHtml(target.product || '—') + '</span>'
                        + '<span class="china-ledger-chip">' + escapeHtml(target.material || '—') + '</span>'
                        + '<span class="china-ledger-chip">' + escapeHtml(target.dimensions || '—') + '</span>'
                        + qtyChips
                        + '</div>'
                        + '<div class="china-ledger-target-row">'
                        + '<span class="china-ledger-target-label">Finishes</span>'
                        + finishChips
                        + '</div>'
                    );
                    renderRows(payload.rows || [], target);
                    $count.text((payload.count || 0) + ' match' + ((payload.count === 1) ? '' : 'es'));
                }).fail(function (xhr) {
                    const message = (xhr.responseJSON && xhr.responseJSON.message)
                        || 'Unable to search China ledger matches.';
                    showError(message);
                    renderRows([], {});
                }).always(function () {
                    $loading.hide();
                    $searchBtn.prop('disabled', false);
                });
            }

            $(document).on('click', '.china-ledger-check-btn', function () {
                const $btn = $(this);
                activeDetailId = $btn.data('detail-id');
                const projectNo = $btn.data('project-number');
                const projectName = $btn.data('project-name') || '';

                $modal.find('.china-ledger-match-flag').prop('checked', true);
                $modal.find('.china-ledger-match-qty-tier').prop('checked', false);
                $modal.find('.china-ledger-match-qty-tier[name="match_qty_tier1"]').prop('checked', true);
                syncQtyTierVisibility();
                $subtitle.text(
                    'Project ' + (projectNo || '') + (projectName ? ' — ' + projectName : '')
                    + ' (detail #' + activeDetailId + ')'
                );
                $target.text('');
                $count.text('');
                clearError();
                $tbody.html('<tr><td colspan="7" class="text-center text-muted">Searching…</td></tr>');
                $modal.modal('show');
                if (typeof window.pinChinaLedgerMatchModal === 'function') {
                    window.pinChinaLedgerMatchModal();
                }
                runSearch();
            });

            $modal.on('change', '#china-ledger-match-qty', function () {
                syncQtyTierVisibility();
            });

            $searchBtn.on('click', function () {
                runSearch();
            });

            syncQtyTierVisibility();
        })();
        @endif

        // Toggle revision comments panel (only update the label text so icon remains)



        function notifyOpenerLineChangesModal() {
            try {
                if (window.self === window.top && window.opener && !window.opener.closed) {
                    window.opener.postMessage({
                        type: 'queryPricingQuoteSubmitted',
                        source: 'us-pricing'
                    }, window.location.origin);
                    window.opener.focus();
                }
            } catch (e) {}
        }

        $(document).on('click', '.view-price', function(e) {
            const element = e.currentTarget;
            const TR = element.closest("tr.count")
            const detailId = element.getAttribute("data-id");
            const tier = element.getAttribute("data-tier");
            const shipment = TR.querySelector(`.shipment-per-unit-${tier}`).value
            const actualCost = TR.querySelector(`.total_sku${tier}`).value
            console.log("shipment", shipment)
            console.log("actualCost", actualCost)

            const src = `${baseURL}/quote-submit?id=${detailId}-${tier}-${shipment}-${actualCost}`;

            // Reset iframe + show loader
            $('#previewFrame').hide().attr('src', '');
            $('#iframeLoader').show();

            // Load iframe and show modal
            $('#previewFrame').attr('src', src).on('load', function() {
                $('#iframeLoader').hide();
                $(this).show();
            });

            $('#iframeModal').modal('show');
        });

        $(document).on('change', '.shipping_charges_select', function() {

            // alert('as')
            var name = $(this).val();
            if (name == 'The shipping charge will be applied separately.') {
                $(this).closest('tr').find('.shipping_charges').prop('readonly', false);
            } else {
                $(this).closest('tr').find('.shipping_charges').prop('readonly', true);
                $(this).closest('tr').find('.shipping_charges').val(0);
            }
        });

        $("#price-calculate").submit(function(event) {
            event.preventDefault();
            const submitter = (event.originalEvent && event.originalEvent.submitter) || window.__pricingAutosubmitButtonEl || null;
            const preButtonValue = submitter ? submitter.value : null;
            const preButtonName = submitter ? submitter.name : null;
            if (preButtonName === 'thisstatus' && preButtonValue === '4') {
                const ackSpecial = document.getElementById('ack_special_requirements_read');
                if (!ackSpecial || !ackSpecial.checked) {
                    toastr.error('Please confirm that you have read the special requirement(s) before submitting the quote.');
                    return;
                }
            }
            if (typeof window.hasUnviewedPricingAttachments === 'function' && window.hasUnviewedPricingAttachments()) {
                toastr.error('Please view all newly added project attachment(s) before submitting the quote.');
                const $firstNew = $('.project-attachment-item.is-new').not('.is-viewed').first();
                if ($firstNew.length) {
                    const $wrap = $firstNew.closest('.project-attachments-wrap');
                    if ($wrap.hasClass('is-collapsed')) {
                        $wrap.find('.project-attachments-toggle').trigger('click');
                    }
                    $('html, body').animate({ scrollTop: $firstNew.offset().top - 120 }, 300);
                }
                return;
            }
            let skipCommentsPrompt = false;
            try {
                if (window.__pricingAutosubmitPending) {
                    window.__pricingAutosubmitPending = false;
                    skipCommentsPrompt = true;
                } else if (new URLSearchParams(window.location.search).get('autosubmit') === '1') {
                    skipCommentsPrompt = true;
                }
            } catch (e) {}
            let comments = null;
            if (!skipCommentsPrompt) {
                comments = prompt("Please enter the comments");
                if (comments === null) {
                    return
                }
                comments = comments?.trim() == "" ? null : comments;
                if(comments){
                    const phoneNumber = document.getElementById("UserPhoneNumber").value;
                    const quoteRef = document.getElementById("QuoteRef").value;
                    const message = `Quote : *${quoteRef}*\n${comments}`;
                    openWhatsapp(phoneNumber, message);
                }
            }
            const commentsInput = document.getElementById("_comments");
            commentsInput.value = comments ?? "";
            const isMylarBag = orderType === 2;
            const isOtherJob = orderType === 10;

            // Determine which button was clicked
            const buttonValue = submitter ? submitter.value : null;
            const buttonName = submitter ? submitter.name : null;

            console.log('Button clicked:', buttonName, buttonValue); // For debugging

            let goOn = true;
            const TRs = $("#acc_table").find("tr.count");
            const pricesLaesThan300 = [];

            TRs.each(function(index, element) {
                if (isMylarBag) {
                    // const country = element.querySelector("input.country:checked");
                    // if (country === null) {
                    //     toastr.error("Production Country is required for Mylar bag");
                    //     goOn = false;
                    //     return false; // stop loop early
                    // }

                    const totalPrices = element.querySelectorAll("input.total-price");
                    totalPrices.forEach(function(input) {
                        const priceValue = parseFloat(input.value);
                        if (priceValue <= 400) {
                            const project = index + 1;
                            const tier = input.getAttribute("data-tier");
                            pricesLaesThan300.push({
                                project: project,
                                tier: tier,
                            });
                        }
                    });
                }
                if(isOtherJob){
                    // const country = element.querySelector("input.country:checked");
                    // if (country === null) {
                    //     toastr.error("Production Country is required for Other Category");
                    //     goOn = false;
                    //     return false; // stop loop early
                    // }

                }
            });
            if (pricesLaesThan300.length > 0) {
                const autoPricing = window.__pricingAutomatedSubmit === true || window.__pricingAutocloseTab === true;
                if (autoPricing && goOn) {
                    submitPriceForm(event);
                    if (window.__pricingAutosubmitButtonEl) {
                        window.__pricingAutosubmitButtonEl = null;
                    }
                    return;
                }
                // Show custom modal instead of default confirm
                showCustomConfirmModal(pricesLaesThan300).then(function(confirmed) {
                    if (confirmed) {
                        submitPriceForm(event);
                    }
                });
                return; // Stop execution here and wait for modal response
            }

            if (goOn) {
                submitPriceForm(event);
            }
            if (window.__pricingAutosubmitButtonEl) {
                window.__pricingAutosubmitButtonEl = null;
            }

        });

        // Function to handle form submission
        function submitPriceForm(event) {
            const form = $("#price-calculate");
            const submitter = (event.originalEvent && event.originalEvent.submitter) || window.__pricingAutosubmitButtonEl || null;
            const buttonValue = submitter ? submitter.value : null;
            const buttonName = submitter ? submitter.name : null;
            const shouldCloseWindow = submitter ? submitter.getAttribute('data-close-window') === 'true' : false;
            const shouldCloseAfterSubmit = shouldCloseWindow || (typeof window !== 'undefined' && window.__pricingAutocloseTab);

            if (buttonName === 'thisstatus' && buttonValue === '4') {
                const ackSpecial = document.getElementById('ack_special_requirements_read');
                if (!ackSpecial || !ackSpecial.checked) {
                    toastr.error('Please confirm that you have read the special requirement(s) before submitting the quote.');
                    window.__pricingAutomatedSubmit = false;
                    window.__pricingAutosubmitPending = false;
                    window.__pricingAutosubmitButtonEl = null;
                    return;
                }
            }

            if (typeof window.hasUnviewedPricingAttachments === 'function' && window.hasUnviewedPricingAttachments()) {
                toastr.error('Please view all newly added project attachment(s) before submitting the quote.');
                window.__pricingAutomatedSubmit = false;
                window.__pricingAutosubmitPending = false;
                window.__pricingAutosubmitButtonEl = null;
                return;
            }

            // Prepare data including the button information
            let formData = form.serialize();
            if (buttonName && buttonValue) {
                formData += '&' + encodeURIComponent(buttonName) + '=' + encodeURIComponent(buttonValue);
            }

            //submit form through ajax
            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response && (response.status == "success" || response.status === 'success')) {
                        toastr.success(response.message);
                        notifyOpenerLineChangesModal();

                        // If "Create & Close" button was clicked, try to close the window
                        if (shouldCloseAfterSubmit) {
                            if (window.self !== window.top) {
                                window.parent.postMessage({
                                    type: 'closeWindow',
                                    message: response.message
                                }, '*');
                                return;
                            } else {
                                setTimeout(function() {
                                    try {
                                        if (window.__pricingAutocloseTab) {
                                            window.close();
                                            return;
                                        }
                                        if (window.opener !== null || window.history.length <= 1) {
                                            window.close();
                                        } else {
                                            window.location.href = "/admin/us-customer-order-latests";
                                        }
                                    } catch (e) {
                                        if (!window.__pricingAutocloseTab) {
                                            window.location.href = "/admin/us-customer-order-latests";
                                        }
                                    }
                                }, 500);
                            }
                        } else {
                            // Check if form is submitted in an iframe
                            if (window.self !== window.top) {
                                console.log("iframe found")

                                // Pricing modal is in parent node, so communicate with parent
                                window.parent.postMessage({
                                    type: 'formSuccess',
                                    message: response.message,
                                    data: response.data || null
                                }, '*');
                            } else {
                                window.location.href = "/admin/us-customer-order-latests"
                            }
                        }
                    } else {
                        var failMsg = (response && response.message) ? response.message : 'Submit failed';
                        if (window.self !== window.top) {
                            try {
                                window.parent.postMessage({
                                    type: 'pricingSubmitError',
                                    message: failMsg
                                }, window.location.origin);
                            } catch (e) {}
                        } else {
                            toastr.error(failMsg);
                        }
                    }
                    window.__pricingAutomatedSubmit = false;
                    window.__pricingAutosubmitPending = false;
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    var errMsg = "An error occurred while submitting the form.";
                    try {
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errMsg = xhr.responseJSON.message;
                        }
                    } catch (e) {}
                    if (window.self !== window.top) {
                        try {
                            window.parent.postMessage({
                                type: 'pricingSubmitError',
                                message: errMsg
                            }, window.location.origin);
                        } catch (e2) {}
                    } else {
                        toastr.error(errMsg);
                    }
                    window.__pricingAutomatedSubmit = false;
                    window.__pricingAutosubmitPending = false;
                    window.__pricingAutosubmitButtonEl = null;
                },
                complete: function() {
                    window.__pricingAutosubmitButtonEl = null;
                }
            });

            // form.unbind('submit').submit();
        }

        $(document).ready(function() {
            (function scheduleClassicPricingUrlAutosubmit() {
                var stEl = document.getElementById('orderStatusForPricing');
                var delayMs = (stEl && parseInt(stEl.value, 10) < 4) ? 2800 : 1000;
                var ran = false;
                setTimeout(function() {
                    try {
                        var sp = new URLSearchParams(window.location.search);
                        if (sp.get('autosubmit') !== '1' || ran) {
                            return;
                        }
                        ran = true;
                        var form = document.getElementById('price-calculate');
                        if (!form) {
                            return;
                        }
                        var area = document.getElementById('pricing-submit-area');
                        var btn = area ? area.querySelector('button[type="submit"].save[name="thisstatus"]') : null;
                        if (!btn) {
                            btn = form.querySelector('button[type="submit"].save[name="thisstatus"][value="4"]');
                        }
                        if (!btn) {
                            return;
                        }
                        var ack = document.getElementById('ack_special_requirements_read');
                        if (ack) {
                            ack.checked = true;
                        }
                        sp.delete('autosubmit');
                        sp.delete('autoclose');
                        var qs = sp.toString();
                        window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
                        window.__pricingAutomatedSubmit = true;
                        window.__pricingAutosubmitPending = true;
                        window.__pricingAutosubmitButtonEl = btn;
                        if (form.requestSubmit) {
                            form.requestSubmit(btn);
                        } else {
                            btn.click();
                        }
                    } catch (e) {
                        console.error(e);
                    }
                }, delayMs);
            })();
        });

        // Custom Modal Functions
        let customModalResolve = null;

        function showCustomConfirmModal(pricesList) {
            return new Promise(function(resolve) {
                customModalResolve = resolve;

                // Populate the list
                const listContainer = document.getElementById('customModalList');
                listContainer.innerHTML = '';
                pricesList.forEach(function(item) {
                    const div = document.createElement('div');
                    div.className = 'custom-modal-list-item';
                    div.innerHTML = `<strong>Project ${item.project}</strong> - Tier: ${item.tier}`;
                    listContainer.appendChild(div);
                });

                // Show modal
                const modal = document.getElementById('customConfirmModal');
                modal.classList.add('active');
            });
        }

        function closeCustomModal(confirmed) {
            const modal = document.getElementById('customConfirmModal');
            modal.classList.remove('active');

            if (customModalResolve) {
                customModalResolve(confirmed);
                customModalResolve = null;
            }
        }

        // Close modal on overlay click
        document.getElementById('customConfirmModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCustomModal(false);
            }
        });

        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('customConfirmModal').classList.contains('active')) {
                closeCustomModal(false);
            }
        });

        // Project Materials Modal: open
        $('#openProjectMaterialsModal').on('click', function() {
            $('#projectMaterialsModal').modal('show');
        });

        // Project Materials Modal: save to DB and reload page
        $('#applyProjectMaterials').on('click', function() {
            var $btn = $(this);
            var materials = {};
            $('#projectMaterialsModal .project-material-select').each(function() {
                var detailId = $(this).data('detail-id');
                var boardId = $(this).val();
                if (detailId && boardId) {
                    materials[detailId] = boardId;
                }
            });
            if (Object.keys(materials).length === 0) {
                if (typeof toastr !== 'undefined') toastr.warning('No materials to save.');
                return;
            }
            var queryId = $('#_query_id').val();
            var device = $('#_price_calc_device').val() || 'web';
            var url = baseURL + '/admin/us-customer-order-latests/' + queryId + '/update-project-materials';
            $btn.prop('disabled', true).text('Saving...');
            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: $('input[name="_token"]').val(),
                    materials: materials,
                    device: device
                },
                success: function(res) {
                    if (res.success && res.redirect) {
                        if (typeof toastr !== 'undefined') toastr.success(res.message || 'Materials saved.');
                        window.location.href = res.redirect;
                    } else {
                        $btn.prop('disabled', false).text('Save to DB & Reload');
                        if (typeof toastr !== 'undefined') toastr.error(res.message || 'Failed to save.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).text('Save to DB & Reload');
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error saving materials.';
                    if (typeof toastr !== 'undefined') toastr.error(msg);
                }
            });
        });

        $('#dieline').on('shown.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var id = button.data('id');
            var file_A = button.data('file');
            var job_name = button.data('job_name');
            var area = button.data('area');
            let img =
                '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';
            img = img + '<a  href="' + file_A +
                '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' +
                file_A + '" ><div class="carousel-caption" > <h3 style="color: black">' + job_name +
                '</h3> <h3 style="color: black">Area: ' + area + '</h3> </a></div> </div>';
            img = img +
                '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            $("#asslide").html(img);
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);
        });

        $(document).ready(function() {
            let callReferralFn = false;
            console.log("quoteBy", quoteBy)
            if (quoteBy) {
                const samePrices = @json($samePrices);
                console.log("samePrices", samePrices)
                const TRs = $("#acc_table").find("tr.count");
                TRs.each(function(index, element) {
                    const id = element.getAttribute("data-id");
                    const detail = samePrices[id];
                    const weight = element.querySelector(".weight_single").value;
                    console.log("detail", detail)
                    if (detail) {
                        const suggestedInputs = element.querySelectorAll("input.sugested-main-price");
                        suggestedInputs.forEach(function(input) {
                            const qty = input.getAttribute("data-qty");
                            const suggested = detail[qty];
                            console.log("suggested", suggested)
                            if (suggested !== undefined && suggested !== null) {
                                const inputValue = parseFloat(input.value);
                                const suggestedValue = parseFloat(suggested);
                                if (inputValue > suggestedValue) {
                                    //change input background color to light orange and assign minimum value to input
                                    input.style.setProperty('background-color', 'orange',
                                        'important');
                                    input.value = suggestedValue;
                                    callReferralFn = true;
                                    console.log("input updated to suggested value", input);
                                    //also update final cost & total price
                                    const tier = input.getAttribute("data-tier");
                                    console.log("tier", tier)
                                    const finalCostInput = element.querySelector(
                                        `input.shipment_cost${tier}`);
                                    if (finalCostInput) {
                                        finalCostInput.value = (suggestedValue / weight * 1000)
                                            .toFixed(0);
                                    }
                                    const totalPriceInput = element.querySelector(
                                        `input.price${tier}_main`);
                                    if (totalPriceInput) {
                                        totalPriceInput.value = suggestedValue * qty;
                                    }
                                }
                            }
                        });
                    }
                });
            }
            console.log("callReferralFn", callReferralFn)
            if (callReferralFn) {
                updateReferralPrices();
            }
            var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(function(checkbox) {
                if (checkbox.checked) {
                    console.log('ok');
                    var label = checkbox.closest('label');
                    if (label) {
                        // label.classList.add('selected-checkbox');
                    }
                }
            });
        });
    </script>

    <script>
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

        $(document).on("change", "input.country", function(e) {
            const id = e.target.getAttribute("data-id")
            const detailId = e.target.getAttribute("data-detail_id")
            const detailCountries = document.querySelectorAll(".country-" + detailId)
            console.log("detailCountries", detailCountries)
            detailCountries.forEach((country) => {
                console.log("country-id", country.getAttribute("data-id"))
                console.log("element-id", e.target.getAttribute("data-id"))
                if (country.getAttribute("data-id") !== id) {
                    country.checked = false
                }
            })
        });



        function updateQueryPrices(QueryData, _TR = null) {
            const TRs = document.querySelectorAll('tr.count');
            TRs.forEach(function(TR) {
                const id = TR.getAttribute("data-id")
                if (_TR != null && _TR != undefined) {
                    const _id = _TR.getAttribute("data-id")
                    if (id != _id) {
                        return; //skip other IDs
                    }
                }
                let detailData = QueryData.order__detail.filter((_detail) => {
                    return _detail.id == id
                })
                if (detailData.length) {
                    detailData = detailData[0]
                    const shipmentCostUnitTR = TR.querySelector(".shipment-cost-unit-tr")
                    const firstShipCost = detailData?.ship_cost[0]
                    if (firstShipCost) {
                        shipmentCostUnitTR.style.display = firstShipCost ? '' : 'none'
                    }
                    updateInputValues(shipmentCostUnitTR.querySelectorAll("input.shipment-cost"), detailData
                        .ship_cost)
                    updateInputValues(TR.querySelectorAll("input.calculated-unit-price"), detailData.unit_price)
                    var weight = $(TR).find('table.asad').find('.weight_single').val();
                    const qtyTotals = detailData.qty
                    let suggestedUnitPrices = []
                    let totalPrices = []
                    let finalCostKG = []
                    for (let i = 1; i <= 3; i++) {
                        var key = "unit_cost" + i
                        var _price = detailData[key] ?? 0
                        if (_price == null || _price == 0) {
                            _price = detailData.unit_price[i - 1]
                        }
                        var finalCost = parseInt((_price / weight) * 1000)
                        finalCostKG.push(finalCost)
                        suggestedUnitPrices.push(_price)
                        totalPrices.push(_price * qtyTotals[i - 1])
                    }
                    updateInputValues(TR.querySelectorAll("input.sugested-main-price"), suggestedUnitPrices)
                    updateInputValues(TR.querySelectorAll("input.final-cost-kg"), finalCostKG)
                    updateInputValues(TR.querySelectorAll("input.total-price"), totalPrices, 0)
                    updateReferralPrices();
                } else {
                    toastr.error('Error in Calculation')
                }
            });
        }

        function updateInputValues(inputs, values, decimalPlaces = 3) {
            inputs.forEach((input, index) => {
                let __value = parseFloat(values[index])
                input.value = __value.toFixed(decimalPlaces)
                if (input.classList.contains('calculated-unit-price')) {
                    const oldValue = input.getAttribute("title")
                    input.style.color = color_change(input.value, oldValue)
                }
            })
        }

        $(document).on("change", ".shipping_service_select", function(e) {
            const TR = e.target.closest("tr.count")
            const shipmentId = e.target.value
            const id = document.getElementById("_query_id")?.value
            const fileType = e.target.getAttribute("data-type")
            const targetTRId = TR.getAttribute("data-id")

            // Select the same shipment service in all TRs
            const allTRs = document.querySelectorAll('tr.count');
            allTRs.forEach((otherTR) => {
                const otherTRId = otherTR.getAttribute("data-id")
                if (fileType == 4 || targetTRId == otherTRId) {
                    const shipmentSelect = otherTR.querySelector('.shipping_service_select');
                    if (shipmentSelect && shipmentSelect !== e.target) {
                        shipmentSelect.value = shipmentId;
                        if (typeof updateTurnaroundSelect === 'function') {
                            updateTurnaroundSelect(shipmentSelect, false);
                        }
                    }
                }
            });

            if (id != null && id != undefined && id != '') {
                if (shipmentId != null && shipmentId != undefined && shipmentId != '') {
                    // Show loader
                    if (typeof showCustomLoaderMaster === 'function') {
                        showCustomLoaderMaster();
                    }

                    $.ajax({
                        url: `/admin/us-customer-order-latests/${id}/get-shipment-cost/${shipmentId}`,
                        type: 'GET',
                        timeout: 30000, // 30 second timeout
                        success: function(response) {
                            try {
                                // Hide loader on success
                                if (typeof hideCustomLoaderMaster === 'function') {
                                    hideCustomLoaderMaster();
                                }

                                if (response.status == "success") {
                                    let __TR = fileType == 4 ? null : TR;
                                    updateQueryPrices(response.data, __TR)
                                    handleExWorkTag(TR, shipmentId)
                                } else {
                                    toastr.error(response.message ||
                                        "An error occurred while processing the request.")
                                }
                            } catch (e) {
                                // Hide loader if any error occurs during success handling
                                if (typeof hideCustomLoaderMaster === 'function') {
                                    hideCustomLoaderMaster();
                                }
                                console.error('Error processing response:', e);
                                toastr.error("An error occurred while processing the response: " + e
                                    .message);
                            }
                        },
                        error: function(xhr, status, error) {
                            // Always hide loader on error - use try-catch to ensure it executes
                            try {
                                if (typeof hideCustomLoaderMaster === 'function') {
                                    hideCustomLoaderMaster();
                                }
                            } catch (e) {
                                console.error('Error hiding loader:', e);
                            }

                            // Handle error response
                            console.error('AJAX Error:', error);
                            console.error('Status:', status);
                            console.error('Response:', xhr.responseText);

                            // Determine error type and message
                            let errorMessage = "An error occurred while fetching shipment cost.";

                            if (status === 'timeout') {
                                errorMessage =
                                    "Request timed out. Please check your connection and try again.";
                            } else if (status === 'abort') {
                                errorMessage = "Request was cancelled.";
                            } else if (status === 'parsererror') {
                                errorMessage = "Error parsing server response.";
                            } else if (xhr.status === 0) {
                                errorMessage = "Network error. Please check your internet connection.";
                            } else if (xhr.status === 404) {
                                errorMessage = "Requested resource not found (404).";
                            } else if (xhr.status === 500) {
                                errorMessage = "Internal server error (500). Please try again later.";
                            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            } else if (xhr.responseText) {
                                try {
                                    const parsed = JSON.parse(xhr.responseText);
                                    if (parsed.message) {
                                        errorMessage = parsed.message;
                                    }
                                } catch (e) {
                                    // If parsing fails, use the status-based message
                                    console.error('Error parsing response:', e);
                                }
                            }

                            toastr.error(errorMessage);
                        },
                        complete: function() {
                            // Final safety net - ensure loader is hidden no matter what
                            try {
                                if (typeof hideCustomLoaderMaster === 'function') {
                                    hideCustomLoaderMaster();
                                }
                            } catch (e) {
                                console.error('Error in complete callback:', e);
                            }
                        }
                    });
                }
            }
        })


        function handleExWorkTag(_TR, shipmentId) {
            const allTRs = document.querySelectorAll('tr.count');
            const _id = _TR.getAttribute("data-id")
            allTRs.forEach((TR) => {
                const id = TR.getAttribute("data-id")
                if (id != _id) {
                    // return; //skip other IDs
                }
                const tagsDivs = TR.querySelectorAll(`tr.suggested .tags-div`);
                tagsDivs.forEach((div) => {
                    const exWorkTag = div.querySelector(`span.exwork-tag`);
                    if (shipmentId == 5 || shipmentId == 10) {
                        div.classList.add('has-exwork-tag');
                        if (!exWorkTag) {
                            // Create and append ex-work tag
                            const span = document.createElement('span');
                            span.classList.add('exwork-tag');
                            span.textContent = 'Ex Work';
                            //append on first position
                            div.insertBefore(span, div.firstChild);
                        }
                    } else {
                        div.classList.remove('has-exwork-tag');
                        exWorkTag?.remove();
                    }
                });
            })

        }


        function color_change(val1, val2) {
            let color = "";

            if (val2 === 0 || val1 === 0) {
                // do nothing (same behavior as PHP)
            } else {
                if (val1 < val2) {
                    color = "green";
                } else if (val2 < val1) {
                    color = "red";
                }
            }

            return color;
        }

        function sendForGravureChecking(button) {
            const queryId = $(button).data('id');
            if (!queryId) {
                toastr.error('Query ID not found');
                return;
            }

            const originalText = $(button).html();
            const originalDisabled = $(button).prop('disabled');
            const csrfToken = $('meta[name=csrf-token]').attr('content') || (typeof csrfToken !== 'undefined' ? csrfToken :
                '');

            // Disable button and show loading state
            $(button).prop('disabled', true);
            $(button).html(
                '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');

            $.ajax({
                url: `${baseURL}/admin/us-customer-order-latests/${queryId}/send-for-gravure-checking`,
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Sent for Gravure Checking successfully');
                        window.location.href = "/admin/us-customer-order-latests";
                    } else {
                        toastr.error(response.message || 'Failed to send for Gravure Checking');
                        // Re-enable button on error
                        $(button).prop('disabled', originalDisabled);
                        $(button).html(originalText);
                    }
                },
                error: function(xhr, status, error) {
                    let errorMessage = 'An error occurred while sending for Gravure Checking';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    // Re-enable button on error
                    $(button).prop('disabled', originalDisabled);
                    $(button).html(originalText);
                }
            });
        }

        // Handle collapse icon rotation for Processing Options
        $('[id^="editProcessingCollapse"]').on('show.bs.collapse', function() {
            var collapseId = $(this).attr('id');
            var orderId = collapseId.replace('editProcessingCollapse', '');
            $('.collapse-icon-' + orderId).removeClass('voyager-angle-down').addClass('voyager-angle-up');
        });
        $('[id^="editProcessingCollapse"]').on('hide.bs.collapse', function() {
            var collapseId = $(this).attr('id');
            var orderId = collapseId.replace('editProcessingCollapse', '');
            $('.collapse-icon-' + orderId).removeClass('voyager-angle-up').addClass('voyager-angle-down');
        });
        $(".removeshowdiv").click(function () {
            alert('clickedabd');
            $(this).closest('tr').find('.showdiv1').addClass('hide');
            $(this).closest('tr').find('.showdiv2').addClass('hide');
            $(this).closest('tr').find('.showdiv3').addClass('hide');
        });
    </script>

@stop
