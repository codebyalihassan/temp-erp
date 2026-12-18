@extends('voyager::master')

@php($browse = new App\MylarLabourTime())
@can('browse',$browse)
    @section('page_header')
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
            /*.nav-tabs {*/
            /*    display: flex;*/
            /*    justify-content: center;*/
            /*    background-color: #f1f1f1;*/
            /*    padding: 10px;*/
            /*    flex-wrap: wrap;*/
            /*}*/


            .voyager .nav-tabs > li > a:hover {
                /*transform: scale(1.1);*/
                z-index: 100 !important;
                color: white !important;
                background-color: #62a8ea !important;
            }

            .nav-tabs > li > a {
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


            .voyager .nav-tabs > li.active > a:hover {
                background-color: #62a8ea;
                border-radius: 5px;
                cursor: pointer !important;
            }

            .nav-tabs > .li-web > a {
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

            #viewLogModal td, #viewLogModal th {
                font-size: 17px;
            }

            .ul-mobile {
                margin-top: 0px !important;
                width: 100% !important;;
                display: flex !important;;
                flex-wrap: wrap !important;;
                border-radius: 12px !important;;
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
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Mylar Labour Time
                </p>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">

                            <div class="panel-body">


                                <ul class="nav nav-tabs @if($isMobile) ul-mobile @else ul-web @endif">
                                    @foreach($tabData as $tabKey => $tab)
                                        <li class="data-tab-heading @if($isMobile) li-mobile @else li-web @endif"
                                            data-browse="{{$tabKey}}">
                                            <a class="@if($isMobile) a-mobile @endif"
                                               data-toggle="tab">{{$isMobile ? getInitialsOrName($tabKey) : ucwords(str_replace("_"," ",$tabKey))}}
                                                <span
                                                    class="span-count"></span></a>
                                        </li>

                                    @endforeach
{{--                                    @if(!$isMobile)--}}
{{--                                        <li>--}}
{{--                                            <select id="date_filter" style="color: #38b0f1; font-weight: bold;">--}}
{{--                                                @foreach(array_keys(dateFilters()) as $filter)--}}
{{--                                                    <option--}}
{{--                                                        value="{{$filter}}">{{ucwords(str_replace("_"," ",$filter))}}</option>--}}
{{--                                                @endforeach--}}
{{--                                            </select>--}}

{{--                                        </li>--}}
{{--                                    @endif--}}

                                </ul>
{{--                                @if($isMobile)--}}
{{--                                    <select id="date_filter"--}}
{{--                                            style="color: #38b0f1; font-weight: bold; width: 100%; min-height: 50px; margin-top: 10px;height:30px;border: 1px solid black">--}}
{{--                                        @foreach(array_keys(dateFilters()) as $filter)--}}
{{--                                            <option--}}
{{--                                                value="{{$filter}}">{{ucwords(str_replace("_"," ",$filter))}}</option>--}}
{{--                                        @endforeach--}}
{{--                                    </select>--}}
{{--                                @endif--}}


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
        </div>
    @endsection
    @section('javascript')
        <script>

            let current_tab;

            $(document).on('click', '.data-tab-heading', function () {
                if ($(this).hasClass('die-line')) {
                    //do nothing when user has die-line role
                } else {
                    let tab_data = $(this).attr('data-browse');
                    console.log("tab_data", tab_data)
                    console.log("current_tab", current_tab)
                    // if (tab_data !== current_tab) {
                    getTabData(tab_data, false)
                    // $('.data-tab-heading').css('pointer-events', 'none');
                    $('.tab-content').html('')
                    current_tab = tab_data;
                    // }
                }
            })

            function refreshTabMylarLabour() {
                let tab = $('div.panel-body').find('li.data-tab-heading.active').attr('data-browse')
                if(tab == undefined){
                    tab = "printing_labour_time"
                }
                getTabData(tab);
            }

            function getTabData(tab_data) {
                console.log("tab_data",tab_data)
                showLoader();
                $('.data-tab-heading').each(function (index, element) {
                    if ($(this).attr('data-browse') == tab_data) {
                        $(this).addClass('active')
                    } else {
                        $(this).removeClass('active')
                    }
                });
                let date_filter = $('#date_filter')?.val();

                console.log("tab_data after",tab_data)

                const urlParams = new URLSearchParams(window.location.search);
                let paramsArray = [];
                urlParams.forEach((value, key) => {
                    paramsArray.push(`${key}=${encodeURIComponent(value)}`);
                });
                let url = `${baseURL}/admin/mylar-labour-times/tab-data`;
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
            setTimeout(refreshTabMylarLabour, 1000);
        </script>
    @stop
@endcan
