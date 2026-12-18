@extends('voyager::master')
@php  $access = new App\Models\UsCustomerOrderLastest(); @endphp
@can('browse',$access)
    @section('page_title','RFQ')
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

            .listing-container, .detail-container {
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

            /*.font-weight-bold {*/
            /*    font-weight: 500 !important;*/
            /*    display: block;*/
            /*    !* font-size: 14px; *!*/
            /*    white-space: nowrap;*/
            /*    overflow: hidden;*/
            /*    text-overflow: ellipsis;*/
            /*}*/
            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="checkbox"][id^="cb"] {
                display: none;
            }

            .check_img > ul > li > label {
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

            :checked + label {
                border-color: #ddd;
            }

            :checked + label:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked + label img {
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
                border: 6px solid #22a7f0; /* Green border color */
                border-top: 6px solid transparent; /* Yellow border color for variety */
                border-radius: 50%;
                width: 60px; /* Larger size */
                height: 60px; /* Larger size */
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
                appearance: none; /* Removes default arrow icon in some browsers */
                -webkit-appearance: none; /* For older versions of Safari */
                -moz-appearance: none; /* For older versions of Firefox */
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

            .panel-bordered > .panel-body {
                overflow: hidden;
                padding: 0px 0px 0px !important;
            }


            /* new html */
            .nav-tabs {
                display: flex;
                justify-content: center;
                background-color: #f1f1f1;
                padding: 10px;
                flex-wrap: wrap;
            }

            .data-tab-heading {
                margin-right: 10px;
                margin-bottom: 10px;
            }

            .voyager .nav-tabs > li > a:hover {
                background-color: #22a6ef;
                transform: scale(1.1);
            }

            .nav-tabs > li > a {
                color: #76838f;
                padding: 10px 20px;
                transition: .25s;
                background-color: #eaeaea;
                border: 1px solid #62a8ea;
                margin: 2px;
                border-radius: 5px;
            }

            .voyager .nav-tabs > li.active > a:hover {
                background-color: #62a8ea;
                border-radius: 5px;
            }

            .data-tab-heading a {
                color: #333;
                border-radius: 10px;
                font-weight: bold;
                text-decoration: none;
                padding: 10px;
                border-radius: 5px;
                display: block;
                background-color: #fff;
                border: 1px solid #ccc;
            }

            .data-tab-heading a:hover {
                background-color: #e0e0e0;
            }

            .span-count {
                background-color: #ccc;
                color: #fff;
                padding: 2px 5px;
                margin-left: 5px;
            }

            #date_filter {
                width: 100%;
                max-width: 200px;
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
            .singleLogColumn{
                display: flex;flex-direction: column;align-items: center
            }
            #viewLogModal td, #viewLogModal th{
                font-size: 17px;
            }

        </style>
        @php
            $isMob = is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "mobile"));
    //        $isMob = Auth::user()->hasRole('admin');
        @endphp
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-12 c" style="margin-bottom: 0px">
                    <p class="page-title" @if($isMob) style="font-size: 17px" @endif>
                        <i class="voyager-news"></i>
                        RFQ
                    </p>
                    @if($isMob)

                    @else
                        @if(@$user->hasRole("admin"))
                            <a href="{{url('admin/projects/DDDB1D1043G74202024/create/rfq')}}" class="btn btn-success"
                               style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;"
                            >
                                <i class="voyager"></i> <span>RFQ Packaging</span>
                            </a>
                            <a href="{{url('admin/us-customer-order-latests/create?id=banner')}}"
                               class="btn btn-success"
                               style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                                <i class="voyager"></i> <span>RFQ Banner and Other</span>
                            </a>
                            <a href="{{url('admin/commercial-orders/create')}}" class="btn btn-success"
                               id="create-commercial-order"
                               style="background: #c5e2ff;color: black;font-weight: bold;font-size: 14px;">
                                <i class="voyager"></i> <span>RFQ Commercial</span>
                            </a>
                        @endif
                    @endif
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
        <div class="page-content browse container-fluid">

            {{--@include('voyager::alerts')--}}
            <div class="row justify-content-between">
                <div class="col-md-3">
                    <p>
                        <emp style="font-weight: bold ;font-family:Montserrat">Average Time/query <span
                                style="color: #000000">{{$avg}}</span></emp>
                    </p>
                </div>
                @if(checkUserRoles("it_department"))
                    <div class="col-md-6"></div>
                    <div class="col-md-3"
                         style="display: flex;flex-direction:column;">
                        <div style="display: flex;justify-content: end; align-items: center">
                            <h5 style="margin-right: 10px">Show Dimensions</h5>
                            <label class="switch" style="margin-right: 20px">
                                <input type="checkbox" @if($user->show_query_dimensions) checked
                                       @endif onchange="handleShowDimensionChange(this)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div style="display: flex;justify-content: end; align-items: center">
                            <h5 style="margin-right: 10px">B Prices</h5>
                            <label class="switch" style="margin-right: 20px">
                                <input data-name="blur_prices_on_price_calculation" type="checkbox" @if(checkAdminSettings("blur_prices_on_price_calculation")) checked
                                       @endif onchange="handleAdminSettingChange(this)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="row">
            <div class="col-12 container-100vh container-main">
                <div class="listing-container p-3">


                    <div class="panel panel-bordered">

                        <div class="panel-body">


                            @if(Auth::user()->hasRole('dieline'))
                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                    <li class="data-tab-heading die-line" data-browse="pendingDie"
                                        data-action="dieline-browse"
                                        style="margin-right: 10px;"><a data-toggle="tab" href="#die"
                                                                       style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">Pending
                                            Dieline <span class="span-count"
                                                          style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span></a>
                                    </li>


                                </ul>

                            @else
                                <ul class="nav nav-tabs" id="myTab">
                                    @if(checkUserRoles("admin","sales","supervisor",'accountant','assistant-sales-manager'))
                                        <li class="active data-tab-heading" data-browse="pendingSup">
                                            <a data-toggle="tab" href="#sup">Pending Supervisor<span
                                                    class="span-count"></span></a>
                                        </li>
                                        {{--                                        @dd(auth()->user()->id)--}}
                                        <li class="data-tab-heading" data-browse="pendingManager">
                                            <a data-toggle="tab" href="#manager">Pending Manager<span
                                                    class="span-count"></span></a>
                                        </li>
                                    @endif

                                    @if(checkUserRoles("admin","sales","supervisor","weight_calculate",'assistant-sales-manager'))
                                        <li class="data-tab-heading" data-browse="pendingDie">
                                            <a data-toggle="tab" href="#die">Pending Dieline<span
                                                    class="span-count"></span></a>
                                        </li>
                                    @endif
                                    @if(checkUserRoles("admin","sales","supervisor",'assistant-sales-manager'))
                                        <li class="data-tab-heading" data-browse="created">
                                            <a data-toggle="tab" href="#created">Created<span class="span-count"></span></a>
                                        </li>
                                        <li class="data-tab-heading" data-browse="estimateCreated">
                                            <a data-toggle="tab" href="#est">Estimate Created<span
                                                    class="span-count"></span></a>
                                        </li>
                                        <li class="data-tab-heading" data-browse="quoteCreated">
                                            <a data-toggle="tab" href="#qcreated">Quote Created<span
                                                    class="span-count"></span></a>
                                        </li>
                                        <li class="data-tab-heading" data-browse="all">
                                            <a data-toggle="tab" href="#all">All<span class="span-count"></span></a>
                                        </li>
                                        <li class="data-tab-heading" data-browse="cancel">
                                            <a data-toggle="tab" href="#cancel">Cancel<span
                                                    class="span-count"></span></a>
                                        </li>
                                    @endif

                                    <select id="date_filter" style="color: #38b0f1;  font-weight: bold;">
                                        @foreach(array_keys(dateFilters()) as $filter)
                                        <option value="{{$filter}}">{{ucwords(str_replace("_"," ",$filter))}}</option>
                                        @endforeach
                                    </select>
                                </ul>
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
                                            <form action="{{url('admin/us-customer-order-latests/create_order')}}"
                                                  method="post"
                                                  enctype="multipart/form-data">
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
                                    @foreach($querytag as $singletag)
                                        <option value="{{ $singletag->id }}"
                                                data-req="{{ $singletag->attachment_req }}">{{ $singletag->name }}</option>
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
                                        <label class="font-weight-bold" for="name">File:<span
                                                class="color">*</span></label>
                                    </div>

                                    <div class="col-sm-12" style="display: flex; position: relative;">
                                        <div>
                                            <input type="file" accept="image/jpeg,image/jpg" class="imageInput"
                                                   id="file-input" name="">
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
        <input type="hidden" id="usernamelogin" value="{{Auth::user()->name}}">
        <input type="hidden" id="hasWeightCalculateRole" value="{{checkUserRoles("weight_calculate")}}">

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')

    <script>
        const hasWeightCalculateRole = document.getElementById("hasWeightCalculateRole").value === "1"
        console.log("hasWeightCalculateRole", hasWeightCalculateRole)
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

        $(document).on("click",".view-logs",function(e){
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
        $(document).on('change', '.changestatus', function () {
            let commercial_order = false;
            if ($(this).hasClass('commercial-order')) {
                commercial_order = true;
            }
            const request = $(this).find("option:selected").attr("data-request")
            const isRequestFor = request === "1" ? 1 : 0

            console.log("isRequestFor", isRequestFor)

            let current_tab = $(this).closest('div.panel-body').find('li.data-tab-heading.active').attr('data-browse')
            var csrftoken = $('meta[name=csrf-token]').attr('content');
            var selection = $(this).find('option:selected');
            var name = $('#usernamelogin').val();
            // var pasting = selection.data('pasting');
            var resourceId = selection.data('id');
            var newStatus = $(this).val();

            if (newStatus == "") {
                alert("Please Select Status");
            } else {
                if (confirm("Are you sure you want to proceed?")) {
                    // User clicked "OK"
                    // Perform the desired action

                    $.ajax({
                        url: '/admin/resource/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                            commercial_order: commercial_order,
                            isRequestFor: isRequestFor
                        },
                        headers: {
                            'X-CSRF-TOKEN': csrftoken
                        },
                        success: function (response) {
                            if (response.status === "success") {
                                toastr.success(response.message)
                                refreshTab()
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

        $('#closeform').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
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
        $('#del').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order ' + ref_no + '');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
            // modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#dieline').on('show.bs.modal', function (event) {

            var button = $(event.relatedTarget);// Button that triggered the modal
            var imageLinks = button.data('img').split('|');
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('img'); // Extract info from data-* attributes
            let img = '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';

            jQuery.each(imageLinks, function (i, val) {
                console.log(i);
                if (i == 0) {
                    img = img + '<a  href="' + val + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + val + '" ><div class="carousel-caption" >  </a></div> </div>';

                } else {
                    img = img + '<a  href="' + val + '" target="_blank"><div class="item"> <img style="width: 100%;height: 100%;" src="' + val + '" alt="..."><div class="carousel-caption">  </a></div> </div>';

                }


            });
            img = img + '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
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
        $('#proforma_invoice').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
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
        $('#approve_by_customer').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var quotation_id = button.data('quotation_id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var title = button.data('title'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure This ' + title + ' ' + ref_no + ' is approved by customer?');
            modal.find('.modal-body #quotation_id').val(quotation_id);
        });
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
        $(document).ready(function () {
            $('#create_us_customer').click(function () {
                $('#myModal').modal('show');
            });
        })
        // /*        $(document).ready(function() {
        //             $('#dieline').click(function () {
        //                 var button = $(event.relatedTarget);// Button that triggered the modal
        //                 var id=$(this).attr("data-id");
        //                 var ref_no = button.data('ref_no'); // Extract info from data-* attributes
        //                 alert(id);
        //                 var modal = $(this);
        //                 modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no +' For Approval');
        //                 modal.find('.modal-body #cid').val(id);
        //                 modal.find('.modal-body #ref_no').val(ref_no);
        //                 $('#myModal').modal('show');
        //             });})*/
    </script>

    <script>
        $(document).ready(function () {
            $('.example-table').DataTable({});
        });
    </script>
    <script>
        $(document).ready(function () {
            $("#myInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });


    </script>
    <script>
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
    </script>



    <script>
        $(document).on("click", "#approveButton_A", function () {
            this.closest("form").submit();
            // alert("ok")
        })
        var current_tab;
        $(document).ready(function () {
            @if(auth()->user()->id==17)
            getTabData('pendingManager', false);
            current_tab = 'pendingManager';
            @else
            if ($('li.data-tab-heading[data-action="dieline-browse"]').length > 0 || hasWeightCalculateRole) {
                getTabData('pendingDie', false);
                current_tab = 'pendingDie'
            } else {
                getTabData('pendingSup', false);
                current_tab = 'pendingSup';
            }
            @endif

        });
        $(document).on('change', '#date_filter', function () {
            refreshTab()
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


        function getTabData(tab_data, from_pusher) {
            showLoader();
            $('.data-tab-heading').each(function (index, element) {
                if ($(this).attr('data-browse') == tab_data) {
                    $(this).addClass('active')
                } else {
                    $(this).removeClass('active')
                }
            });
            let date_filter = $('#date_filter').val();


            const urlParams = new URLSearchParams(window.location.search);
            let paramsArray = [];
            urlParams.forEach((value, key) => {
                paramsArray.push(`${key}=${encodeURIComponent(value)}`);
            });
            let url = `${baseURL}/admin/us-customer-order-latest/tab-data`;
            if (paramsArray.length > 0) {
                url += '?' + paramsArray.join('&');
            }
            $.ajax({
                type: 'POST',
                url: url,
                data: {
                    tab_data: tab_data,
                    date_filter: date_filter
                },
                success: function (response) {
                    let content_tab = $('.tab-content');
                    content_tab.html(response.html)
                    updateQueryDataTable()
                    content_tab.find('div.tab-pane').addClass('active');
                    let count = response.count;
                    let tabs = $('ul.nav-tabs').find('li.data-tab-heading')
                    tabs.each(function (index, value) {
                        let tab_type = $(this).attr('data-browse');
                        $(this).find('span.span-count').text(`(${count[tab_type]})`)
                    })
                },
                error: function (error) {
                    console.error('Error:', error);
                },
                complete: function () {
                    hideLoader();
                    $('.data-tab-heading').css('pointer-events', 'auto');
                }
            });
        }

        $(document).on('click', '.data-tab-heading', function () {
            if ($(this).hasClass('die-line')) {
                //do nothing when user has die-line role
            } else {
                let tab_data = $(this).attr('data-browse');
                if (tab_data !== current_tab) {
                    getTabData(tab_data, false)
                    $('.data-tab-heading').css('pointer-events', 'none');
                    $('.tab-content').html('')
                    current_tab = tab_data;
                }
            }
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
    </script>
    <script>
        function showDetails(button, details) {
            const container = button.closest(".container-fluid");
            const detailContent = container.querySelector('.detail-content');
            var customerOrderId = $(button).attr('data-id');  // Changed to .attr('data-id')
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

    </script>
    <script>
        document.getElementById('tag-select').addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const fileInput = document.getElementById('file-input');

            // Check the data-req attribute of the selected option
            if (selectedOption.getAttribute('data-req') === 'yes') {
                fileInput.setAttribute('required', 'required');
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

        let inactivityTimer;
        const queryRefreshTimeLimit = 300

        function trackCursorActivity() {
            resetInactivityTimer();
            document.addEventListener('mousemove', resetInactivityTimer);
        }

        function resetInactivityTimer() {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                refreshTab()
                resetInactivityTimer();
            }, queryRefreshTimeLimit * 1000);
        }


        function refreshTab() {
            getTabData($('div.panel-body').find('li.data-tab-heading.active').attr('data-browse'), false);
        }

        // trackCursorActivity();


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
                    refreshTab()
                },
                error: function (xhr, status, error) {

                }
            });
        }


    </script>
@stop
