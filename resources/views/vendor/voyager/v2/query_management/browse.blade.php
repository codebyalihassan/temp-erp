@extends('voyager::master')
@php  $access = new App\Models\UsCustomerOrderLastest(); @endphp
@can('browse', $access)
    @section('page_title', 'RFQ')
    @section('page_header')
        <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
        <style>
            .container-100vh {
                min-height: 50vh;
                max-height: 100vh;
                /*height: 100vh;*/
                display: flex;
                overflow: hidden;
            }

            .listing-container,
            .detail-container {
                transition: width 0.5s ease;
            }

            .listing-container {
                width: 100%;
                overflow-y: auto;
            }

            .listing-container::-webkit-scrollbar {
                width: 0px !important;
            }

            .detail-container {
                width: 28%;
                overflow-y: auto;
                background-color: white;
                padding: 10px 20px;
                margin: 5px 10px;
                right: -29%;

                display: block;
                position: absolute;
            }

            .container-expanded .listing-container {
                width: 100%;
            }

            .container-expanded .detail-container {
                width: 28%;
                right: -34px;
                transition: width 1s ease, right 1s ease;
                display: block;
                overflow: hidden;
            }

            .close-icon {
                position: absolute;
                top: 2px;
                right: 96%;
                font-size: 1.5rem;
                cursor: pointer;
                color: red;
            }
        </style>
        <style>
            #viewQueryImages {
                max-height: 70vh;
                overflow-y: auto;
            }

            .tag_style {
                position: absolute;
                background-color: #007bff;
                color: white;
                margin-left: 10px;
                margin-top: 30px;
                display: flex;
                justify-content: center;
                align-items: center;
                width: 20px;
                font-size: 0.95rem;
                border-radius: 0.25rem;
                transform: rotate(-45deg);
                transform-origin: 0 0;
                z-index: 1;
            }


            #viewQueryImages .single-image {
                margin: 15px 10px;
            }

            #viewQueryImages .single-image img {
                width: 100%;
            }

            #viewQueryImages .no-image {
                text-align: center;
                font-size: 25px;
                font-weight: bold;
                width: 100%;
            }

            .mySlides {
                display: none;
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

            .btn_set {
                margin-top: 25%;
                /*font-size: 12px;*/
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

            /*.font-weight-bold {*/
            /*    font-weight: 500 !important;*/
            /*    display: block;*/
            /*    !* font-size: 14px; *!*/
            /*    white-space: nowrap;*/
            /*    overflow: hidden;*/
            /*    text-overflow: ellipsis;*/
            /*}*/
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

            /* .table {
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

                        th {
                            background: #efefef !important;
                        } */


            /* For tablets and larger screens */
            @media (min-width: 768px) {
                .table-responsive {
                    overflow-x: auto;
                }
            }

            /* For large screens */
            @media (min-width: 1200px) {
                .table {
                    width: auto;
                }
            }


            .custom-loader {
                position: relative;
            }

            /* Larger and more attractive loader styles */
            .loader {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                border: 6px solid #22a7f0;
                /* Green border color */
                border-top: 6px solid transparent;
                /* Yellow border color for variety */
                border-radius: 50%;
                width: 60px;
                /* Larger size */
                height: 60px;
                /* Larger size */
                animation: spin 1s linear infinite;
            }

            .loader:after {
                background-color: transparent !important;
            }

            /* Improved keyframes for smoother rotation */
            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }

                100% {
                    transform: rotate(360deg);
                }
            }

            .active {
                cursor: pointer !important;
            }

            #date_filter {
                width: 200px;
                padding: 8px;
                font-size: 16px;
                border: 1px solid #ccc;
                border-radius: 5px;
                background-color: #f9f9f9;
                appearance: none;
                /* Removes default arrow icon in some browsers */
                -webkit-appearance: none;
                /* For older versions of Safari */
                -moz-appearance: none;
                /* For older versions of Firefox */
            }

            /* Style for the select dropdown options */
            #date_filter option {
                padding: 8px;
                font-size: 14px;
                background-color: #fff;
            }

            /* Hover effect for the options */
            #date_filter option:hover {
                background-color: #f0f0f0;
            }

            .tooltipp {
                position: relative;
                /*display: inline-block;*/
            }

            .tooltipp .tooltiptext {
                visibility: hidden;
                width: 120px;
                background-color: #555;
                color: #fff;
                text-align: center;
                border-radius: 6px;
                padding: 5px 0;
                position: absolute;
                z-index: 1;
                bottom: 125%;
                left: 50%;
                margin-left: -60px;
                opacity: 0;
                transition: opacity 0.3s;
            }

            .tooltipp:hover .tooltiptext {
                visibility: visible;
                opacity: 1;
            }

            .panel-bordered>.panel-body {
                overflow: hidden;
                padding: 0px 0px 0px !important;
            }


            /* new html */
            /*.nav-tabs {*/
            /*    display: flex;*/
            /*    justify-content: center;*/
            /*    background-color: #f1f1f1;*/
            /*    padding: 10px;*/
            /*    flex-wrap: wrap;*/
            /*}*/


            .voyager .nav-tabs>li>a:hover {
                /*transform: scale(1.1);*/
                z-index: 100 !important;
                color: white !important;
                background-color: #62a8ea !important;
            }

            .nav-tabs>li>a {
                text-decoration: none;
                cursor: pointer;
                color: #76838f;
                /*padding: 10px 20px;*/
                transition: .25s;
                background-color: #eaeaea;

                /*background-color: #fff;*/
                /*border: 1px solid #62a8ea;*/
                /*margin: 2px;*/
                border-radius: 5px;
            }


            .voyager .nav-tabs>li.active>a:hover {
                background-color: #62a8ea;
                border-radius: 5px;
                cursor: pointer !important;
            }

            .nav-tabs>.li-web>a {
                font-weight: bold;
                /*margin-right: 10px;*/
                /*margin-bottom: 10px;*/
                border: 1px solid #62a8ea !important;
                margin: 2px;
            }


            .data-tab-heading a:hover {
                background-color: #e0e0e0;
            }

            .li-web .span-count {
                background-color: #ccc;
                color: #fff;
                padding: 2px 5px;
                margin-left: 5px;
            }

            #date_filter {
                width: 100%;
                /*max-width: 200px;*/
                padding: 5px;
                font-size: 14px;
                border: 1px solid #ccc;
                margin-top: 10px;
            }

            @media (min-width: 768px) {
                .data-tab-heading {
                    margin-bottom: 0;
                }
            }

            .singleLogColumn {
                display: flex;
                flex-direction: column;
                align-items: center
            }

            #viewLogModal td,
            #viewLogModal th {
                font-size: 17px;
            }

            .ul-mobile {
                margin-top: 0px !important;
                width: 100% !important;
            ;
                display: flex !important;
            ;
                flex-wrap: wrap !important;
            ;
                border-radius: 12px !important;
            ;
            }

            .ul-web {
                display: flex !important;
                justify-content: center !important;
                background-color: #f1f1f1 !important;
                padding: 10px !important;
                flex-wrap: wrap;
            }


            .li-mobile {
                pointer-events: auto !important;
                flex: 0 0 auto !important;
            }

            .a-mobile {
                padding-left: 7px !important;
                padding-right: 7px !important;
            }


            .card.mobile-card {
                border: 1px solid #ddd;
                border-radius: 6px;
                padding: 20px;
                margin: 20px auto;
                max-width: 500px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
                background-color: #fff;
            }

            .mobile-card {
                border: 1px solid #ddd;
                border-radius: 6px;
                padding: 20px;
                margin: 20px auto;
                max-width: 500px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
                background-color: #fff;
            }

            .mobile-card .salesperson-wrapper {
                display: inline-block;
                text-align: center;
            }

            .mobile-card .salesperson-pic {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                display: flex;
                justify-content: center;
                align-items: center;
                font-weight: bold;
                font-size: 22px;
            }

            .mobile-card .salesperson-name {
                margin-top: 5px;
                font-weight: bold;
                font-size: 14px;
            }

            .mobile-card .card-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .mobile-card .card-info {
                margin-top: 20px;
            }

            .mobile-card .info-label {
                font-weight: bold;
            }

            .mobile-card .action-buttons {
                margin-top: 20px;
            }

            .mobile-card .action-buttons .btn {
                width: 100%;
                margin-bottom: 10px;
            }
        </style>
        @php
            $isMob = is_numeric(strpos(strtolower($_SERVER['HTTP_USER_AGENT']), 'mobile'));
        @endphp
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8 " style="margin-bottom: 0px">
                    <p class="page-title" @if ($isMob) style="font-size: 17px" @endif>
                        <i class="voyager-news"></i>
                        RFQ
                    </p>
                    @if (!$isMobile && checkUserRoles('admin'))
                        <a href="{{ url('admin/projects/DDDB1D1043G74202024/create/rfq') }}" class="btn btn-success"
                           style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                            <i class="voyager"></i> <span>RFQ Packagings</span>
                        </a>
                        <a href="{{ url('admin/projects/DDDB1D1043G74202024/create/rfq') }}?id=banner" class="btn btn-success"
                           style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                            <i class="voyager"></i> <span>RFQ Banner and Other</span>
                        </a>
                        <a href="{{ url('admin/commercial-orders/create') }}" class="btn btn-success"
                           id="create-commercial-order"
                           style="background: #c5e2ff;color: black;font-weight: bold;font-size: 14px;">
                            <i class="voyager"></i> <span>RFQ Commercial</span>
                        </a>
                    @endif
                </div>
                <div class="col-md-4">
                        <div style="display: flex;justify-content: end; align-items: center">
                            <h5 style="margin-right: 10px">Show Dimensions</h5>
                            <label class="switch" style="margin-right: 20px">
                                <input type="checkbox" @if ($user->show_query_dimensions) checked @endif
                                onchange="handleShowDimensionChange(this)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div style="display: flex;justify-content: end; align-items: center">
                            <h5 style="margin-right: 10px">B Prices</h5>
                            <label class="switch" style="margin-right: 20px">
                                <input data-name="blur_prices_on_price_calculation" type="checkbox"
                                       @if (checkAdminSettings('blur_prices_on_price_calculation')) checked @endif
                                       onchange="handleAdminSettingChange(this)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                    </div>
                </div>


        </div>
    @stop

    @section('content')

        <div id="viewQueryImagesModal" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Query Plan Images</h4>
                    </div>
                    <div class="modal-body">
                        <div id="viewQueryImages"></div>
                    </div>
                    <div class="modal-footer">
                        <form method="post">
                            @csrf
                            <button id="approveButton_A" type="button" class="btn btn-success">Approve</button>
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div id="viewLogModal" class="modal fade" role="dialog">
            <div class="modal-dialog" style="min-width: 1500px">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Query Logs</h4>
                    </div>
                    <div class="modal-body">
                        <table class="table table-striped table-bordered" style="width: 100%">
                            <thead>
                            <tr>
                                <th></th>
                                <th>To</th>
                                <th>From</th>
                                <th>Time Consumed (4d 16h 12m 29s)</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        <div id="viewTagModal" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">View Tag</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label><strong>Tag:</strong></label>
                                    <p id="view-tag-name"
                                       style="font-size: 16px; padding: 8px; background-color: #f5f5f5; border-radius: 4px;">
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label><strong>Comment:</strong></label>
                                    <p id="view-tag-comment"
                                       style="font-size: 14px; padding: 8px; background-color: #f9f9f9; border-radius: 4px; min-height: 50px; white-space: pre-wrap;">
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-12" id="view-tag-image-container" style="display: none;">
                                <div class="form-group">
                                    <label><strong>Image:</strong></label>
                                    <div style="text-align: center; margin-top: 10px;">
                                        <img id="view-tag-image" src="" alt="Tag Image"
                                             style="max-width: 100%; max-height: 400px; border: 1px solid #ddd; border-radius: 4px; padding: 5px;">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>


        <div class="row">
            <div class="col-12 container-100vh container-main"
                 @if ($isMobile) style="margin-top: -20px" @endif>
                <div class="listing-container p-3">


                    <div class="panel panel-bordered">
                        <div class="panel-body" style="padding-top: 5px;padding-bottom: 5px;">
                            @include('vendor.voyager.filters', ['__product_filter' => false])
                        </div>

                        <div class="panel-body">


                            <ul class="nav nav-tabs @if ($isMobile) ul-mobile @else ul-web @endif">
                                @foreach ($tabData as $tabKey => $tab)
                                    <li class="data-tab-heading @if ($isMobile) li-mobile @else li-web @endif"
                                        data-browse="{{ $tabKey }}">
                                        <a class="@if ($isMobile) a-mobile @endif"
                                           data-toggle="tab">{{ $isMobile ? getInitialsOrName($tab) : $tab }}<span
                                                    class="span-count"></span></a>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($isMobile)
                                <select id="date_filter"
                                        style="color: #38b0f1; font-weight: bold; width: 100%; min-height: 50px; margin-top: 10px;height:30px;border: 1px solid black">
                                    @foreach (array_keys(dateFilters()) as $filter)
                                        <option value="{{ $filter }}">{{ ucwords(str_replace('_', ' ', $filter)) }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif


                            <div id="loader-container" class="custom-loader" style="margin-top: 30px">
                                <!-- Loader will be appended here dynamically -->
                            </div>
                            <div class="tab-content" style="min-height: 100px">

                            </div>

                            <div class="modal fade" id="dieline" style="display: none;">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-body">
                                            <form action="{{ url('admin/us-customer-order-latests/create_order') }}"
                                                  method="post" enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                <div class="modal-header">
                                                    <button type="button" class="close" data-dismiss="modal"
                                                            aria-label="Close">
                                                        <span aria-hidden="true"></span></button>
                                                    <h4 class="modal-title alert alert-danger"
                                                        style="text-align: center;margin-bottom: 0px">

                                                        <strong style="font-weight: bold">Note!</strong> Check
                                                        Dieline
                                                    </h4>

                                                </div>

                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                            data-dismiss="modal">Close
                                                    </button>

                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>


                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div id="changeCustomerModal" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Change Customer</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12">
                                <label>Customer</label>
                                <input type="hidden" id="query-id-for-customer-change" value="">
                                <select class="form-control select2" id="customer-select">
                                    <option value="">Please Select</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->zoho_ref_id }}">{{ $customer->company_name }} -
                                            {{ $customer->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label>Select Project</label>
                                <select class="form-control select2" id="project-select">
                                    <option value="">Please Select</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label>Comments</label>
                                <textarea class="form-control" id="comments-for-change-customer" placeholder="Enter Comments"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="changeCustomerButton">Change Customer</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
             aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <form action="{{ url('/admin/query_tag') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="myModalLabel">Add Tag</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <div class="modal-body">
                            <input type="hidden" value="" name="query_id" id="modal-id">

                            <!-- Tag Selection -->
                            <div class="col-md-12">
                                <label>Select Tag</label>
                                <select name="tag" class="form-control" id="tag-select" required>
                                    <option value="">Please Select</option>
                                    @foreach ($querytag as $singletag)
                                        <option value="{{ $singletag->id }}" data-req="{{ $singletag->attachment_req }}">
                                            {{ $singletag->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Comment Section -->
                            <div class="col-md-12 mt-3">
                                <label>Comment</label>
                                <textarea name="comment" id="comment" class="form-control" rows="3" placeholder="Add your comment here..."
                                          required></textarea>
                            </div>

                            <!-- File Upload -->
                            <div class="col-md-12 mt-3" style="margin-bottom:40px">
                                <div style="padding: 0px ;margin-bottom: 0px;" class="fire" id="fire"
                                     data-dir="us-customer-order-latests">
                                    <div class="col-md-6">
                                        <label class="font-weight-bold" for="name">File:<span
                                                    class="color">*</span></label>
                                    </div>

                                    <div class="col-sm-12" style="display: flex; position: relative;">
                                        <div>
                                            <input type="file" accept="image/jpeg,image/jpg"
                                                   class="imageInput firebase-upload-file" id="file-input" name="">
                                            <!-- Paste input field (like WhatsApp) -->
                                            <input type="text" class="form-control file-text-input"
                                                   placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                                   autocomplete="off">
                                            <progress value="0" max="100" id="progressBar"></progress>
                                        </div>
                                        <input type="hidden" class="image-url-input verifyimages" value=""
                                               name="img">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <input type="hidden" id="usernamelogin" value="{{ $user->name }}">
        <input type="hidden" id="userId" value="{{ $user->id }}">
        <input type="hidden" id="hasWeightCalculateRole" value="{{ checkUserRoles('weight_calculate') }}">

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        window.enableRealtime = true;
        const hasWeightCalculateRole = document.getElementById("hasWeightCalculateRole").value === "1"
        const userId = document.getElementById("userId").value

        const activeTabKey = getUrlPrefix() + '_tab';

        $(document).on('click', '.open-modal', function() {
            // Check if this is for view tag modal or add tag modal
            const targetModal = $(this).data('target');

            if (targetModal === '#viewTagModal') {
                // Handle view tag modal
                var id = $(this).data('id');
                var comment = $(this).data('comment');
                var tag = $(this).data('tag');
                var tagName = $(this).data('tag-name');
                var image = $(this).data('image');

                // If tag name is not provided, try to get it from select options
                if (!tagName && tag) {
                    const tagOption = $('#tag-select option[value="' + tag + '"]');
                    if (tagOption.length) {
                        tagName = tagOption.text();
                    } else {
                        tagName = 'Tag ID: ' + tag;
                    }
                }

                // Populate view tag modal
                $('#view-tag-name').text(tagName || 'N/A');
                $('#view-tag-comment').text(comment || 'No comment provided');

                // Handle image
                if (image && image.trim() !== '') {
                    $('#view-tag-image').attr('src', image);
                    $('#view-tag-image-container').show();
                } else {
                    $('#view-tag-image-container').hide();
                }
            } else {
                // Handle add tag modal (existing functionality)
                var id = $(this).data('id');
                var comment = $(this).data('comment');
                var tag = $(this).data('tag');
                console.log(comment, tag);
                $("#tag-select").val(tag);
                $("#comment").val(comment);

                // Set the ID in the modal's content
                $('#modal-id').val(id);

                // Optionally, do something with the ID (e.g., make an AJAX call)
                console.log('ID passed to modal:', id);
            }
        });

        $(document).on("click", ".view-logs", function(e) {
            //show loader on start and hide loader on end
            const modal = document.getElementById("viewLogModal")
            const queryRef = e.target.closest("tr").querySelector(".query-ref").textContent
            modal.querySelector("tbody").innerHTML =
                `<tr><td colspan="4"><div class="text-center"><div class="spinner-border" role="status"><span class="sr-only">Loading...</span></div></div></td></tr>`
            modal.querySelector(".modal-title").textContent = `Logs for Query # ${queryRef}`
            const id = $(this).data("id");
            $.ajax({
                url: `/admin/us-customer-order-latests/${id}/logs`,
                type: 'GET',
                success: function(response) {
                    if (response.status == "success") {
                        const logs = response.data;
                        let html = '';
                        logs.forEach((log) => {
                            const user = {
                                name: log.complete_name,
                                color: log.color,
                                whatsapp: log.whatsapp
                            }
                            html += `<tr>
                                        <td>${getUserProfileIcon(user)}</td>
                                        <td>${log.old_values}</td>
                                        <td>${log.new_values}</td>
                                        <td>${log.actual_dif}</td>
                                    </tr>`
                        })
                        modal.querySelector("tbody").innerHTML = html
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function(xhr, status, error) {
                    toastr.error(xhr.responseJSON.message)
                },
                complete: function() {
                    // $("#viewLogModal").modal("show")
                }
            })
        })
        $(document).on("click", ".send-to-third-party", function(e) {
            const $button = $(this);
            const queryId = $button.data("id");
            const originalText = $button.html();
            const originalDisabled = $button.prop('disabled');

            // Disable button and show loading state
            $button.prop('disabled', true);
            $button.html(
                '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...'
            );

            showLoader()
            $.ajax({
                url: `/admin/us-customer-order-latests/${queryId}/send-to-third-party`,
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function(response) {
                    console.log("response", response)
                    hideLoader()
                    if (response.status == "success") {
                        toastr.success(response.message)
                        refreshTable()
                    } else {
                        toastr.error(response.message)
                        // refreshTable()
                    }
                },
                error: function(xhr, status, error) {
                    toastr.error(xhr.responseJSON.message)
                },
                complete: function() {
                    hideLoader()
                    // Re-enable button
                    $button.prop('disabled', originalDisabled);
                    $button.html(originalText);
                }
            })
        })
        $(document).on("click", ".change-customer", function(e) {
            const queryId = $(this).data("id");
            const isRequest = $(this).data("is-request");
            isRequestForChangeCustomer = isRequest == "1";
            console.log("isRequestForChangeCustomer", isRequestForChangeCustomer)
            $("#query-id-for-customer-change").val(queryId);
        })

        $(document).on("change", "#customer-select", async function(e) {
            const customerId = $(this).val();
            const projectSelect = $("#project-select")
            projectSelect.select2("destroy")
            console.log("customerId", customerId)
            let options = "<option value=''>Select One</option>";
            const projects = await $.ajax({
                url: `/admin/get-customer-projects/${customerId}`,
                type: 'GET',
                success: function(response) {
                    response.forEach((project) => {
                        options +=
                            `<option value='${project.id}'>${project.project_no} - ${project.project_name}</option>`
                    })
                }
            })
            projectSelect.html(options)
            projectSelect.select2()
        })

        $(document).on("click", "#changeCustomerButton", function(e) {
            const $button = $(this);
            console.log("isRequestForChangeCustomer", isRequestForChangeCustomer)
            const customerId = $("#customer-select").val();
            const projectId = $("#project-select").val();
            const comments = $("#comments-for-change-customer").val();
            const queryId = $("#query-id-for-customer-change").val();
            if (customerId === "" || projectId === "") {
                toastr.error("Please Select Customer and Project")
                return
            }

            const originalText = $button.html();
            const originalDisabled = $button.prop('disabled');

            // Disable button and show loading state
            $button.prop('disabled', true);
            $button.html(
                '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...'
            );

            const data = {
                customer_id: customerId,
                project_id: projectId,
                comments: comments,
                isRequest: isRequestForChangeCustomer ? 1 : 0
            }
            $.ajax({
                url: `/admin/us-customer-order-latests/${queryId}/change-customer`,
                type: 'POST',
                data: data,
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function(response) {
                    $("#changeCustomerModal").modal("hide")
                    refreshTable()
                    toastr.success(response.message)
                },
                error: function(xhr, status, error) {
                    toastr.error(xhr.responseJSON.message)
                },
                complete: function() {
                    // Re-enable button
                    $button.prop('disabled', originalDisabled);
                    $button.html(originalText);
                }
            })
        })

        $(document).on('change', '.changestatus', function() {
            let commercial_order = false;
            if ($(this).hasClass('commercial-order')) {
                commercial_order = true;
            }
            const selectedOption = $(this).find("option:selected");
            const request = selectedOption.attr("data-request")
            const isRequestFor = request === "1" ? 1 : 0
            const askComments = selectedOption.attr("data-ask-comments") === "1";

            console.log("isRequestFor", isRequestFor)

            var csrftoken = $('meta[name=csrf-token]').attr('content');
            var selection = $(this).find('option:selected');
            // var pasting = selection.data('pasting');
            var resourceId = selection.data('id');
            var newStatus = $(this).val();

            if (newStatus === "") {
                alert("Please Select Status");
            } else {
                if (confirm("Are you sure you want to proceed?")) {
                    console.log("isRequestFor", isRequestFor)
                    let comments = "";
                    if (isRequestFor === 1 || askComments) {
                        // Keep asking until user provides a valid comment or cancels
                        while (true) {
                            comments = prompt("Reason for Request (Required)");
                            console.log("comments", comments)

                            // If user clicked Cancel, stop the process
                            if (comments === null) {
                                return;
                            }

                            // If user clicked OK but left it empty, ask again
                            if (comments === "" || comments.trim() === "") {
                                alert("Comments are required. Please provide a reason for this request.");
                                continue; // Ask again
                            }

                            // Valid comment provided, break out of loop
                            break;
                        }
                    }
                    $.ajax({
                        url: '/admin/resource/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                            commercial_order: commercial_order,
                            isRequestFor: isRequestFor,
                            comments: comments
                        },
                        headers: {
                            'X-CSRF-TOKEN': csrftoken
                        },
                        success: function(response) {
                            if (response.status === "success") {
                                toastr.success(response.message)
                                refreshTab()
                            } else {
                                toastr.error(response.message)
                            }
                        },
                        error: function(xhr, status, error) {

                        }
                    });
                } else {
                    $(this).val("");
                    console.log("Cancel clicked");
                }
            }


        });

        $('#closeform').on('show.bs.modal', function(event) {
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
        $('#del').on('show.bs.modal', function(event) {
            // console.log('model opened');
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order ' + ref_no + '');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
            // modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#dieline').on('show.bs.modal', function(event) {

            var button = $(event.relatedTarget); // Button that triggered the modal
            var imageLinks = button.data('img').split('|');
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('img'); // Extract info from data-* attributes
            let img =
                '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';

            jQuery.each(imageLinks, function(i, val) {
                console.log(i);
                if (i == 0) {
                    img = img + '<a  href="' + val +
                        '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' +
                        val + '" ><div class="carousel-caption" >  </a></div> </div>';

                } else {
                    img = img + '<a  href="' + val +
                        '" target="_blank"><div class="item"> <img style="width: 100%;height: 100%;" src="' +
                        val + '" alt="..."><div class="carousel-caption">  </a></div> </div>';

                }


            });
            img = img +
                '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            // alert(img);
            // alert(slide);

            $("#asslide").html(img);


            // $(".text").html("Area= "+val.area+".");
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);

            // modal.find('.modal-body #customer_email').val(customer_email);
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
            $('.example-table').DataTable({});
        });
        $(document).ready(function() {
            $("#myInput").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });

        var slideIndex = 1;
        showDivs(slideIndex);

        function plusDivs(n) {

            showDivs(slideIndex += n);
        }

        function showDivs(n) {
            var i;
            var x = document.getElementsByClassName("mySlides");
            if (n > x.length) {
                slideIndex = 1
            }
            if (n < 1) {
                slideIndex = x.length
            }
            for (i = 0; i < x.length; i++) {
                x[i].style.display = "none";
            }
            let a = x[slideIndex - 1]
            a ? a.style.display = "block" : "";
            return false
        }
        $(document).on("click", "#approveButton_A", function() {
            this.closest("form").submit();
            // alert("ok")
        })
        let current_tab = localStorage.getItem(activeTabKey);;
        $(document).ready(function() {
            console.log("current_tab", current_tab)
            console.log("activeTabKey", activeTabKey)
            if (!current_tab) {
                current_tab = document.querySelector("li.data-tab-heading").getAttribute("data-browse");
                if (userId == "17" || userId == 43 || userId == 54) {
                    current_tab = 'pendingManager';
                }
            }
            getTabData();

        });

        function updateProjectId(button) {
            const tr = button.closest("tr");
            const td = button.closest("td");
            const input = td.querySelector("select");
            const actualVal = td.getAttribute("data-project_id");
            const query_id = td.getAttribute("data-id");
            if (input.value === actualVal) {
                toastr.error("Project Id is Same as Previous Project Id")
            } else {
                const newValue = input.value
                const queryType = tr.getAttribute("data-type")
                const originalText = button.innerHTML;
                const originalDisabled = button.disabled;

                // Disable button and show loading state
                button.disabled = true;
                button.innerHTML =
                    '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';

                $.ajax({
                    url: `${baseURL}/admin/us-customer-order-latests/${query_id}/update-project-id/${newValue}${queryType}`,
                    type: 'POST',
                    success: function(response) {
                        if (response.status) {
                            td.setAttribute("data-project_id", newValue)
                            button.classList.add("hide")
                            toastr.success(response.message)
                        } else {
                            toastr.error(response.message)
                            // Re-enable button if error
                            button.disabled = originalDisabled;
                            button.innerHTML = originalText;
                        }
                        console.log('Success:', response);
                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                        toastr.error('An error occurred while updating project ID');
                        // Re-enable button on error
                        button.disabled = originalDisabled;
                        button.innerHTML = originalText;
                    },
                    complete: function() {
                        // Re-enable button if not hidden
                        if (!button.classList.contains("hide")) {
                            button.disabled = originalDisabled;
                            button.innerHTML = originalText;
                        }
                    }
                });

            }
        }

        function showHideProjectSaveBtn(select) {
            const project_id = select.value
            const td = select.closest("td")
            const actualProject_id = td.getAttribute("data-project_id")
            const button = td.querySelector("button")
            if (project_id === actualProject_id) {
                button.classList.add("hide")
            } else {
                button.classList.remove("hide")
            }
        }


        function getTabData() {
            window.isQueryRefreshing = true;
            showLoader();
            const tab_data = localStorage.getItem(activeTabKey);
            $('.data-tab-heading').each(function(index, element) {
                if ($(this).attr('data-browse') == tab_data) {
                    $(this).addClass('active')
                } else {
                    $(this).removeClass('active')
                }
            });
            console.log("activeTabKey", activeTabKey)
            let date_filter = localStorage.getItem(activeTabKey + 'date_filter');
            let representative_filter = localStorage.getItem(activeTabKey + 'representative_filter');
            let customer_filter = localStorage.getItem(activeTabKey + 'customer_filter');

            console.log("date_filter", date_filter)
            console.log("representative_filter", representative_filter)
            console.log("customer_filter", customer_filter)


            const urlParams = new URLSearchParams(window.location.search);
            let paramsArray = [];
            urlParams.forEach((value, key) => {
                paramsArray.push(`${key}=${encodeURIComponent(value)}`);
            });
            let url = `${baseURL}/admin/us-customer-order-latests/data-table/get`;
            if (paramsArray.length > 0) {
                url += '?' + paramsArray.join('&');
            }
            var requestData = {
                tab_data: tab_data,
                date_filter: date_filter,
                representative_filter: representative_filter,
                customer_filter: customer_filter,
                hide_testing: localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0'
            };
            if (date_filter === 'custom') {
                requestData.from_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                requestData.to_date = localStorage.getItem(activeTabKey + 'custom_to_date');
            }
            $.ajax({
                type: 'GET',
                url: url,
                data: requestData,
                success: function(response) {
                    let content_tab = $('.tab-content');
                    content_tab.html(response.html)
                    updateQueryDataTable()
                    content_tab.find('div.tab-pane').addClass('active');
                    let count = response.count;
                    let tabs = $('ul.nav-tabs').find('li.data-tab-heading')
                    tabs.each(function(index, value) {
                        let tab_type = $(this).attr('data-browse');
                        const counter = count[tab_type] ? count[tab_type] : 0;
                        $(this).find('span.span-count').text(`(${counter})`)

                        // Hide/unhide pendingEstimateApproval tab based on count
                        if (tab_type === 'pendingEstimateApproval') {
                            if (counter === 0 || counter === '0') {
                                $(this).hide();
                            } else {
                                $(this).show();
                            }
                        }
                    })

                    window.pusherQueryReceive = false;
                    window.isQueryRefreshing = false;
                },
                error: function(error) {
                    console.error('Error:', error);
                },
                complete: function() {
                    hideLoader();
                    // Re-enable all tabs
                    $('.data-tab-heading').css('pointer-events', 'auto').removeClass('disabled');
                }
            });
        }

        $(document).on('click', '.data-tab-heading', function() {
            const $tab = $(this);

            // Disable the clicked tab
            $tab.css('pointer-events', 'none').addClass('disabled');

            let tab_data = $tab.attr('data-browse');
            localStorage.setItem(activeTabKey, tab_data);
            getTabData()
            $('.tab-content').html('')
            current_tab = tab_data;
        })

        function showLoader() {
            var loaderHtml = '<div class="loader"></div>';
            $("#loader-container").append(loaderHtml);
        }

        function hideLoader() {
            $("#loader-container").empty();
        }

        function updateQueryDataTable() {
            $('.querytable').DataTable({
                order: false,
                // order: [[5, 'desc']],
                pageLength: 25
            });
        }

        async function viewQueryImages(button) {
            const viewQueryImages = document.getElementById("viewQueryImages")
            const form = document.getElementById("viewQueryImagesModal").querySelector("form")
            const approveButton = form.querySelector("#approveButton_A")
            const images = await $.get(button.getAttribute("data-url"))
            let imagesHTML = "<div class='no-image'>No Images in this Query</div>";
            if (images.length) {
                imagesHTML = "";
                images.forEach((image) => {
                    imagesHTML += `<div class="single-image"><img src="${image}" alt=""></div>`;
                })
                form.action = button.getAttribute("data-approve-url")
                approveButton.style.display = "block"
            } else {
                form.action = ""
                approveButton.style.display = "none"
            }
            viewQueryImages.innerHTML = imagesHTML


        }

        function showDetails(button, details) {
            const container = button.closest(".container-fluid");
            const detailContent = container.querySelector('.detail-content');
            var customerOrderId = $(button).attr('data-id'); // Changed to .attr('data-id')
            $('#query_number').val(customerOrderId);
            hitthis();
            // alert(customerOrderId);
            // detailContent.textContent = details;
            // detailContent.style.display = 'block'; // Show the details
            container.classList.add('container-expanded');
        }

        function hideDetails(button) {
            const container = button.closest(".container-fluid");
            const detailContent = container.querySelector('.detail-content');
            // detailContent.style.display = 'none'; // Hide the details
            container.classList.remove('container-expanded');
        }

        document.getElementById('tag-select').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const fileInput = document.getElementById('file-input');

            // Check the data-req attribute of the selected option
            if (selectedOption.getAttribute('data-req') === 'yes') {
                fileInput.setAttribute('required', 'required');
            } else {
                fileInput.removeAttribute('required');
            }
        });
        $(document).on("click", ".confirm-first", function(e) {
            e.preventDefault()
            const $button = $(this);
            const url = e.target.href
            const id = e.target.getAttribute("data-id")
            const status = e.target.getAttribute("data-status")
            const message =
                `You have made Request for ${status} against the query you proceed.\nDo you want to cancel that request?`
            if (confirm(message)) {
                const originalText = $button.html();
                const originalDisabled = $button.prop('disabled');

                // Disable button and show loading state
                $button.prop('disabled', true);
                $button.html(
                    '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...'
                );

                $.ajax({
                    url: `/admin/pending-approvals/${id}/rejected`,
                    type: 'post',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    success: function(response) {
                        if (response.status === "success") {
                            toastr.success(response.message)
                            window.location.href = url
                        } else {
                            toastr.error(response.message)
                            // Re-enable button on error
                            $button.prop('disabled', originalDisabled);
                            $button.html(originalText);
                        }
                    },
                    error: function(xhr, status, error) {
                        toastr.error("Some error in Request")
                        // Re-enable button on error
                        $button.prop('disabled', originalDisabled);
                        $button.html(originalText);
                    },
                    complete: function() {
                        // Re-enable button if not redirecting
                        if (!window.location.href.includes(url.split('/').pop())) {
                            $button.prop('disabled', originalDisabled);
                            $button.html(originalText);
                        }
                    }
                });
            }
        })


        function handleShowDimensionChange(input) {
            const status = +input.checked
            console.log("check", status)
            $.ajax({
                url: `/admin/update-show-dimensions/${status}`,
                type: 'post',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function(response) {
                    refreshTab()
                },
                error: function(xhr, status, error) {

                }
            });
        }



        // Function to handle re-process request
        function reprocessQuery(_button) {
            if (confirm('Are you sure you want to Re-process?')) {

                const queryId = $(_button).data('id');
                const button = event.target.closest('button');
                const originalText = button.innerHTML;

                // Show loading state
                button.disabled = true;
                button.innerHTML =
                    '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';

                $.ajax({
                    url: `/admin/us-customer-order-latests/${queryId}/re-process`,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            toastr.success(response.message || 'Query re-processed successfully');
                            refreshTab(); // Refresh the data table
                        } else {
                            toastr.error(response.message || 'Failed to re-process query');
                        }
                    },
                    error: function(xhr, status, error) {
                        toastr.error('An error occurred while re-processing the query');
                        console.error('Error:', error);
                    },
                    complete: function() {
                        // Reset button state
                        button.disabled = false;
                        button.innerHTML = originalText;
                    }
                });
            }


        }

        // Track click timers to prevent single-click from firing on double-click
        let clickTimer = null;
        const CLICK_DELAY = 500; // Delay in milliseconds to detect double-click

        $(document).on("dblclick", ".badge.third-party", function(e) {
            e.preventDefault();
            e.stopPropagation();

            // Clear any pending single-click action
            if (clickTimer) {
                clearTimeout(clickTimer);
                clickTimer = null;
            }

            const queryId = $(this).data('id');
            // showLoader()
            //down page opacity and loading in circle
            document.body.style.opacity = '0.5';
            document.body.style.pointerEvents = 'none';
            $.ajax({
                url: `/admin/send-to-third-party-notification/${queryId}`,
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function(response) {
                    console.log("response", response)
                    if (response.status == "success") {
                        toastr.success(response.message)
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function(xhr, status, error) {
                    toastr.error("An error occurred while sending the notification")
                },
                complete: function() {
                    document.body.style.opacity = '1';
                    document.body.style.pointerEvents = 'auto';
                }
            })
        })

        $(document).on("click", ".badge.third-party", function(e) {
            const $element = $(this);

            // Clear any existing timer for this element
            if (clickTimer) {
                clearTimeout(clickTimer);
            }

            // Set a delay to check if this is actually a single-click
            clickTimer = setTimeout(function() {
                // This will only execute if double-click didn't happen
                const phoneNumber = "18323615772";
                if (phoneNumber) {
                    const whatsappUrl = 'whatsapp://send?phone=' + phoneNumber;
                    window.open(whatsappUrl, '_blank');
                }
                clickTimer = null;
            }, CLICK_DELAY);
        })

        // $(document).on("contextmenu", ".pricing-button a", function(e) {
        //     e.preventDefault()
        //     const url = $(this).attr("href");
        //     if (url) {
        //         window.open(url, '_blank');
        //     }
        // });
    </script>
@stop
