@extends('voyager::master')

@php $customerset = App\Models\UsCustomerOrderLastest::first(); @endphp
@can('browse', $customerset)
@section('page_header')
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

<div class="container-fluid">
    <div class="row" style="padding-bottom: 0px">
        <div class="col-md-6" style="margin-bottom: 0px">
            <p class="page-title">
                <i class="voyager-people"></i>
                RFQ
            </p>
            @if(!@$isMobile && checkUserRoles("admin"))
                <a href="{{url('admin/projects/DDDB1D1043G74202024/create/rfq')}}" class="btn btn-success"
                    style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                    <i class="voyager"></i> <span>RFQ Packaging</span>
                </a>
                <a href="{{url('admin/us-customer-order-latests/create?id=banner')}}" class="btn btn-success"
                    style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                    <i class="voyager"></i> <span>RFQ Banner and Other</span>
                </a>
                <a href="{{url('admin/commercial-orders/create')}}" class="btn btn-success" id="create-commercial-order"
                    style="background: #c5e2ff;color: black;font-weight: bold;font-size: 14px;">
                    <i class="voyager"></i> <span>RFQ Commercial</span>
                </a>
            @endif
        </div>
        <div class="col-md-6" style="margin-bottom: 0px">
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


</div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row justify-content-between">

            @if(checkUserRoles("it_department"))
                <div class="col-md-6 col-sm-6"></div>
                <div class="col-md-3 col-sm-3"
                     style="display: flex;flex-direction:column;">
                    <div style="display: flex;justify-content: end; align-items: center">
                        <h5 style="margin-right: 10px">Show Dimensions</h5>
                        <label class="switch" style="margin-right: 20px">
                            <input type="checkbox" @if(Auth::user()->show_query_dimensions) checked
                                   @endif onchange="handleShowDimensionChange(this)">
                            <span class="slider round"></span>
                        </label>
                    </div>
                    <div style="display: flex;justify-content: end; align-items: center">
                        <h5 style="margin-right: 10px">B Prices</h5>
                        <label class="switch" style="margin-right: 20px">
                            <input data-name="blur_prices_on_price_calculation" type="checkbox"
                                   @if(checkAdminSettings("blur_prices_on_price_calculation")) checked
                                   @endif onchange="handleAdminSettingChange(this)">
                            <span class="slider round"></span>
                        </label>
                    </div>
                </div>
            @endif
        </div>
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <ul class="nav nav-tabs" id="myTab"
                            style="display: flex; justify-content: center; gap:20px;background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                            @foreach ($tabs as $tab)
                                <li data-tab="{{ $tab }}" class="tab-filter @if ($tab == $selectedTab) active @endif">
                                    <a data-toggle="tab" href="#{{ $tab }}"
                                        style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">{{ ucwords(str_replace('_', ' ', $tab)) }}
                                        <span class="counter"
                                            style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span></a>
                                </li>
                            @endforeach
                        </ul>
                        <div id="filtered-tab-data" class="tab-content"
                            style="margin-top: 10px;margin: -13px;border-radius: 5px">
                            <div class="table-responsive">
                                <table id="customersTable" class="table table-hover table-custom">
                                    <thead>
                                        <tr>
                                            @foreach ($columns as $value)
                                                <th data-key="{{ $value }}"
                                                    class="{{ $value == 'actions' ? 'actions text-right' : '' }}">
                                                    {{ ucwords(str_replace('_', ' ', $value)) }}
                                                </th>
                                            @endforeach
                                        </tr>

                                    </thead>
                                    <tbody>
                                        <!-- Data will be loaded via AJAX -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="queryTagform" action="{{ url('/admin/query_tag') }}" method="POST" enctype="multipart/form-data">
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
                                @foreach($querytag as $singletag)
                                    <option value="{{ $singletag->id }}" data-req="{{ $singletag->attachment_req }}">
                                        {{ $singletag->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Comment Section -->
                        <div class="col-md-12 mt-3">
                            <label>Comment</label>
                            <textarea name="comment" id="comment" class="form-control" rows="3"
                                placeholder="Add your comment here..." required></textarea>
                        </div>

                        <!-- File Upload -->
                        <div class="col-md-12 mt-3" style="margin-bottom:40px">
                            <div style="padding: 0px ;margin-bottom: 0px;" class="fire" id="fire">
                                <div class="col-md-6">
                                    <label class="font-weight-bold" for="name">File:<span class="color">*</span></label>
                                </div>

                                <div class="col-sm-12" style="display: flex; position: relative;">
                                    <div>
                                        <input type="file" accept="image/jpeg,image/jpg" class="imageInput" id="file-input"
                                            name="">
                                        <progress value="0" max="100" id="progressBar"></progress>
                                    </div>
                                    <input type="hidden" class="image-url-input verifyimages" value="" name="img">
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
                                @foreach($customers as $customer)
                                    <option value="{{$customer->zoho_ref_id}}">{{$customer->company_name}} - {{$customer->name}}</option>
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
    <input type="hidden" id="usernamelogin" value="{{Auth::user()->name}}">
    <input type="hidden" id="userId" value="{{Auth::user()->id}}">
    <input type="hidden" id="hasWeightCalculateRole" value="{{checkUserRoles("weight_calculate")}}">

    @stop
@else
@include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')

<script>
    const isAdmin = parseInt('{{ checkUserRoles('admin') }}')
    let isRequestForChangeCustomer = false;
    $(document).ready(function () {
        console.log('Document ready, starting initialization...');
        try {
            // Initialize everything
            initializeDataTable();
        } catch (error) {
            console.error('Error during initialization:', error);
            console.error('Error stack:', error.stack);
        }
    });
    let dataTable;
    // Initialize DataTable
    function initializeDataTable() {
        console.log('Starting DataTable initialization...');
        // try {
        const tab = $(".tab-filter.active").data("tab");
        console.log('Active tab:', tab);

        const urlParams = new URLSearchParams(window.location.search);
        const urlParamsArray = [];
        urlParams.forEach((value, key) => {
            urlParamsArray.push(`${key}=${value}`);
        });
        const url = `/admin/us-customer-order-latests/filter/data-table`;
        console.log("url", url);

        console.log('Getting columns...');
        const columns = getDataTableColumns();
        console.log('Columns:', columns);

        console.log('About to create DataTable...');
        try {
            dataTable = $('#customersTable').DataTable({
                processing: true,
                serverSide: true, // Enable server-side processing for pagination
                ajax: {
                    url: url,
                    type: 'GET',
                    data: function (d) {
                        // Get the current active tab dynamically each time
                        const currentTab = $(".tab-filter.active").data("tab");
                        d.tab = currentTab;
                    },
                    error: function (xhr, error, thrown) {
                        console.error('DataTable AJAX Error:', error, thrown);
                        console.error('Response:', xhr.responseText);
                    }
                },
                columns: columns, // Use the stored columns variable
                order: [
                    [0, 'desc']
                ],
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, 100],
                    [10, 25, 50, 100]
                ],
                language: {
                    processing: '<div class="spinner-border spinner-border-sm" role="status"></div> Processing...',
                    emptyTable: "No customer found",
                    info: "Showing _START_ to _END_ of _TOTAL_ queries",
                    infoEmpty: "Showing 0 to 0 of 0 queries",
                    infoFiltered: "(filtered from _MAX_ total queries)",
                    lengthMenu: "Show _MENU_ queries per page",
                    search: "Search:",
                    zeroRecords: "No matching queries found"
                },
                // Clear table when processing starts
                preDrawCallback: function (settings) {
                    // Clear table when processing starts
                    if (settings.bProcessing || settings.ajax) {
                        $('#customersTable tbody').empty();
                    }
                },
                drawCallback: function (settings) {
                    // Reinitialize tooltips and other Bootstrap components
                    $('[data-bs-toggle="tooltip"]').tooltip();

                    // Debug: Log the data structure
                    console.log('DataTable settings:', settings);
                    if (settings.json && settings.json.data) {
                        const overAllCounts = settings.json.overAllCounts;
                        if (overAllCounts) {
                            $(".tab-filter").each(function (index, tab) {
                                const tabData = $(tab).data("tab");
                                const count = overAllCounts[tabData];
                                $(tab).find("span.counter").text(count);
                            });
                        }
                    }
                }
            });
            console.log('DataTable created successfully');
        } catch (error) {
            console.error('Error creating DataTable:', error);
            console.error('Error stack:', error.stack);
        }
    }
    // Refresh DataTable
    function refreshTable() {
        if (dataTable) {
            dataTable.ajax.reload();
        }
    }



    $(document).on('click', '.tab-filter', function (e) {
        refreshTable()
    })


    $(document).on('submit', '#queryTagform', function (e) {
        e.preventDefault()
        const form = $(this)
        const formData = form.serialize()

        // Show loader
        const submitBtn = form.find('button[type="submit"]')
        const originalText = submitBtn.text()
        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...')

        console.log("form", formData)
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            success: function (response) {
                toastr.success(response.message)
                refreshTable()

                // Hide modal and reset form
                $('#myModal').modal('hide')
                form[0].reset()

                // Reset button
                submitBtn.prop('disabled', false).text(originalText)
            },
            error: function (xhr, status, error) {
                toastr.error("An error occurred while processing your request")

                // Reset button on error
                submitBtn.prop('disabled', false).text(originalText)
            }
        })
    })


    $(document).on('click', '.open-modal', function () {
        // Get the ID from the button's data-id attribute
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
    });

    $(document).on("click", ".view-logs", function (e) {
        const queryRef = e.target.closest("tr").querySelector(".query-ref").textContent
        const logs = $(this).data("logs");
        let html = ''
        logs.forEach((log) => {
            html += `<tr>
                            <td>
                                <div class="singleLogColumn profile">
                                    <div class="profile-name-icon" style="background-color: ${log.color};">${log.user}</div>
                                    <div style="font-size: 12px">${log.complete_name}</div>
                                </div>
                            </td>
                            <td>${log.old_values}</td>
                            <td>${log.new_values}</td>
                            <td>${log.actual_dif}</td>
                        </tr>`
        })
        const modal = document.getElementById("viewLogModal")
        modal.querySelector("tbody").innerHTML = html
        modal.querySelector(".modal-title").textContent = `Query # ${queryRef}`
    })


    $(document).on("click", ".change-customer", function (e) {
        const queryId = $(this).data("id");
        const isRequest = $(this).data("is-request");
        console.log("this", this)
        console.log("isRequest", isRequest)
        isRequestForChangeCustomer = isRequest == "1";
        console.log("isRequestForChangeCustomer", isRequestForChangeCustomer)
        $("#query-id-for-customer-change").val(queryId);
    })




    $(document).on("change","#customer-select", async function(e){
        const customerId = $(this).val();
        const projectSelect = $("#project-select")
        projectSelect.select2("destroy")
        console.log("customerId", customerId)
        let options = "<option value=''>Select One</option>";
        const projects = await $.ajax({
            url: `/admin/get-customer-projects/${customerId}`,
            type: 'GET',
            success: function(response){
                response.forEach((project) => {
                    options += `<option value='${project.id}'>${project.project_no} - ${project.project_name}</option>`
                })
            }
        })
        projectSelect.html(options)
        projectSelect.select2()
    })

    $(document).on("click","#changeCustomerButton", function(e){
        console.log("isRequestForChangeCustomer", isRequestForChangeCustomer)
        const customerId = $("#customer-select").val();
        const projectId = $("#project-select").val();
        const comments = $("#comments-for-change-customer").val();
        const queryId = $("#query-id-for-customer-change").val();
        if(customerId === "" || projectId === ""){
            toastr.error("Please Select Customer and Project")
            // return
        }
        const data = {
            customer_id: customerId,
            project_id: projectId,
            comments: comments,
            isRequest: isRequestForChangeCustomer ? 1 : 0
        }
        console.log("customerId", customerId)
        console.log("projectId", projectId)
        $.ajax({
            url: `/admin/us-customer-order-latests/${queryId}/change-customer`,
            type: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            success: function(response){
                $("#changeCustomerModal").modal("hide")
                refreshTable()
                toastr.success(response.message)
            },
            error: function(xhr, status, error){
                toastr.error(xhr.responseJSON.message)
            }
        })
    })

    $(document).on('change', '.david-special-entry', function () {
        const queryId = $(this).data('id');
        const entry = $(this).val();
        const csrftoken = $('meta[name=csrf-token]').attr('content');

        $.ajax({
            url: '/admin/us-customer-order-latests/' + queryId + '/save-david-entry',
            type: 'POST',
            data: {
                entry: entry
            },
            headers: {
                'X-CSRF-TOKEN': csrftoken
            },
            success: function (response) {
                if (response.status === "success") {
                    toastr.success(response.message);
                    refreshTable();
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (xhr, status, error) {
                toastr.error("An error occurred while saving the entry");
            }
        });
    });

    $(document).on('change', '.changestatus', function () {
        let commercial_order = false;
        if ($(this).hasClass('commercial-order')) {
            commercial_order = true;
        }
        const request = $(this).find("option:selected").attr("data-request")
        const isRequestFor = request === "1" ? 1 : 0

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
                if (isRequestFor === 1) {
                    comments = prompt("Reason for Request");
                    console.log("comments", comments)
                    if (comments === null) {
                        // con
                        return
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
                    success: function (response) {
                        if (response.status === "success") {
                            toastr.success(response.message)
                            refreshTable()
                        } else {
                            toastr.error(response.message)
                        }
                    },
                    error: function (xhr, status, error) {

                    }
                });
            } else {
                $(this).val("");
                console.log("Cancel clicked");
            }
        }


    });

    $(document).on('click', '.open-modal', function () {
        // Get the ID from the button's data-id attribute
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
    });


    $(document).on("click", "#approveButton_A", function () {
        this.closest("form").submit();
        // alert("ok")
    })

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
            $.ajax({
                url: `${baseURL}/admin/us-customer-order-latests/${query_id}/update-project-id/${newValue}${queryType}`,
                type: 'POST',
                success: function (response) {
                    if (response.status) {
                        td.setAttribute("data-project_id", newValue)
                        button.classList.add("hide")
                        toastr.success(response.message)
                    } else {
                        toastr.error(response.message)
                    }
                    console.log('Success:', response);
                },
                error: function (xhr, status, error) {
                    console.error('Error:', error);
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

    document.getElementById('tag-select').addEventListener('change', function () {
        const selectedOption = this.options[this.selectedIndex];
        const fileInput = document.getElementById('file-input');

        // Check the data-req attribute of the selected option
        if (selectedOption.getAttribute('data-req') === 'yes') {
            // fileInput.setAttribute('required', 'required');
        } else {
            fileInput.removeAttribute('required');
        }
    });
    $(document).on("click", ".confirm-first", function (e) {
        e.preventDefault()
        const url = e.target.href
        const id = e.target.getAttribute("data-id")
        const status = e.target.getAttribute("data-status")
        const message = `You have made Request for ${status} against the query you proceed.\nDo you want to cancel that request?`
        if (confirm(message)) {
            $.ajax({
                url: `/admin/pending-approvals/${id}/rejected`,
                type: 'post',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function (response) {
                    if (response.status === "success") {
                        toastr.success(response.message)
                        window.location.href = url
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function (xhr, status, error) {
                    toastr.error("Some error in Request")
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
            success: function (response) {
                refreshTable()
            },
            error: function (xhr, status, error) {

            }
        });
    }

    function reprocessQuery(_button) {
        if (confirm('Are you sure you want to Re-process?')) {

            const queryId = $(_button).data('id');
            const button = event.target.closest('button');
            const originalText = button.innerHTML;

            // Show loading state
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';

            $.ajax({
                url: `/admin/us-customer-order-latests/${queryId}/re-process`,
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function (response) {
                    if (response.status === 'success') {
                        toastr.success(response.message || 'Query re-processed successfully');
                        refreshTable(); // Refresh the data table
                    } else {
                        toastr.error(response.message || 'Failed to re-process query');
                    }
                },
                error: function (xhr, status, error) {
                    toastr.error('An error occurred while re-processing the query');
                    console.error('Error:', error);
                },
                complete: function () {
                    // Reset button state
                    button.disabled = false;
                    button.innerHTML = originalText;
                }
            });
        }


    }
</script>

@stop
