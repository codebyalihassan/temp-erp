@extends('voyager::master')
@section('page_header')
    <style>
        body {
            background-color: #EFEFEF !important;
        }

        .tab-header {
            padding-bottom: 0px;
            display: flex;
            align-items: center;
            width: 100%;
            margin: auto;

        }

        .row > [class*=col-] {
            margin-bottom: 0px !important;
        }

        .page-title {
            color: black;
            /* color: #555; */
            display: inline-block;
            font-size: 18px;
            font-weight: 700;
            height: auto;
            height: 100px;
            line-height: 43px;
            margin-bottom: 0;
            margin-right: 20px;
            margin-top: 3px;
            /* padding-left: 75px; */
            padding-left: 0px !important;
            padding-top: 28px;
            position: relative;
            font-size: 38px;
        }

        .page-title > i {
            font-size: 36px;
            left: 25px;
            margin-right: 10px;
            position: absolute;
            top: 30px;
            display: none;
        }

        .tab-header .col-md-6:nth-child(2) {
            display: flex;
            align-items: center;
        }

        .tab-header .col-md-6:nth-child(2) .search {
            width: 100%;
        }

        .tab-header .col-md-6:nth-child(2) .search input {
            width: 382px;
            padding: 8px 10px;
            border-radius: 12px;
            border: 1px solid black;
        }

        .tab-header .col-md-6:nth-child(2) .bell {
            width: 30%;
            text-align: right;
            padding-right: 32px;
            color: #7FADFC;
        }

        .tab-header .col-md-6:nth-child(2) .add_btn {
            width: 20%;
        }

        .tab-header .col-md-6:nth-child(2) .add_btn a {
            border-radius: 15px;
            background-color: #28B7DC;
        }

        .tab-header + hr {
            border-bottom: 1px solid black;
            margin-top: 0px;
        }

        .voyager-bell:before {
            content: "^";
            font-size: 25px !important;
        }

        .btn {
            -webkit-font-smoothing: subpixel-antialiased;
            border-radius: 3px;
            font-size: 13px;
            line-height: 1.57142857;
            padding: 10px 14px;
            transition: border .2s linear, color .2s linear, width .2s linear, background-color .2s linear;
        }

        .exhibition-tab-parent {
            display: flex;
            justify-content: center;
            color: black;
            text-align: center;
            margin-bottom: 15px;
        }

        .exhibition-tab-parent .col-md-6 {
            border: 1px solid;
            border-radius: 10px;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
        }

        .exhibition-tab {
            width: 30%;
            border-radius: 10px;
            cursor: pointer;
            margin: 5px;
            padding-left: 10px;
            padding-right: 10px;
        }

        .exhibition-tab:hover {
            background-color: #F8DA9F;
        }

        .exhibition-tab h4:nth-child(2) {
            margin-bottom: 0px;
        }

        .exhibition-list {
            color: black;
        }

        .exhibition {
            width: 100%;
            border-radius: 20px;
            padding: 10px 20px;
            background-color: white;
        }

        .team-images img {
            width: 42px;
            height: 42px;
            margin-left: -20px;
            border-radius: 100%;
            border: 1px solid black;
        }

        .team-images img:first-child {
            margin-left: 0px;
        }

        .team-images + div {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #44DB9C;
        }

        .team-images + div span {
            font-weight: bold;
            margin-left: 10px;
        }

        .team-images + div input {
            width: 20px;
            height: 30px;
            accent-color: #2da774;;
        }

        .exhibition div:first-child, .exhibition hr + div {
            display: flex;
            justify-content: space-between;
        }

        .exhibition h5:nth-child(2) {
            margin-top: 0px;
        }

        .exhibition h5:first-child {
            font-weight: bold;
        }

        .exhibition-image img {
            width: 100%;
            height: 120px;
        }

        .exhibition hr {
            margin-bottom: 0px;
            border-bottom: 1px solid black;
        }

        .exhibition .view-details {
            text-align: center;
        }

        .exhibition .view-details button {
            width: 70%;
            border-radius: 10px;
            background-color: #EFEFEF;
            color: black;
        }
        .notification_data {
            position: absolute;
            top: 30px;
            left: -40%;
        }

        .wrapper {
            border: 1px solid #D2E0E6;
            max-width: 458px;
            min-height: 300px;
            font-family: 'Lato';
            overflow: visible;
        }

        .wrapper .nav-bar {
            height: 60px;
            border-bottom: 1px solid #D2E0E6;
        }

        .wrapper .nav-bar ul {
            list-style: none;
            padding-left: 10px;
            margin: 0;
            position: relative;
        }

        .wrapper .nav-bar ul li {
            vertical-align: middle;
            display: inline-block;
            padding: 13px 20px;
            border: 0;
            border-left-width: 3px;
            border-style: solid;
            border-image: -webkit-gradient(linear, 0 100%, 0 0, from(#E9F2F7), to(rgba(0, 0, 0, 0))) 1 20%;
            border-image: linear-gradient(to top, #E9F2F7 0%, rgba(0, 0, 0, 0)) 1 20%;
        }

        .wrapper .nav-bar .search-box {
            position: relative;
            display: inline;
        }

        .wrapper .nav-bar .search-box .search-icon {
            position: absolute;
            top: 2px;
            left: 8px;
            font-size: 18px;
            color: #9FB6C3;
        }

        .wrapper .nav-bar .search-box input {
            background: #E9F2F7;
            box-shadow: none;
            border: 0;
            width: 130px;
            padding: 8px 10px 8px 30px;
            border-radius: 30px;
            color: #747F8B;
            font-size: 14px;
            font-weight: bold;
        }

        /* Add styles for other elements as needed */

        /* Animation styles (animations need to be defined separately) */
        .animated {
            animation-duration: 500ms;
            animation-fill-mode: both;
        }

        /* Define your animation keyframes here */

        .fadeInDown {
            animation-name: fadeInDown;
        }
        .animated {
            animation-duration: 500ms;
            animation-fill-mode: both;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translate3d(0, -10%, 0);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .fadeInDown {
            animation-name: fadeInDown;
        }

        @keyframes fadeOutUp {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
                transform: translate3d(0, -10%, 0);
            }
        }

        .fadeOutUp {
            animation-name: fadeOutUp;
        }

        @keyframes fadeOut {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
            }
        }

        .fadeOut {
            animation-name: fadeOut;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .fadeIn {
            animation-name: fadeIn;
        }

        @keyframes zoomIn {
            from {
                opacity: 0;
                transform: scale3d(.3, .3, .3);
            }

            50% {
                opacity: 1;
            }
        }

        .zoomIn {
            animation-name: zoomIn;
        }

        @keyframes zoomOut {
            from {
                opacity: 1;
            }

            50% {
                opacity: 0;
                transform: scale3d(.3, .3, .3);
            }

            to {
                opacity: 0;
            }
        }

        .zoomOut {
            animation-name: zoomOut;
        }


    </style>

    <div class="container">
        <div class="row tab-header">
            <div class="col-md-9 tab-title">
                <p class="page-title">
                    <i class="voyager-people"></i>Exhibitions
                </p>
            </div>
            <div class="col-md-3 tab-title">


                <div class="add_btn">
                    <a href="{{url('admin/exhibitions/create')}}" class="btn btn-info btn-add-new">
                        <i class="voyager-plus"></i> <span>Add Exhibition</span>
                    </a>
                </div>
            </div>
        </div>
        <hr>

    </div>

@stop

@section('content')
    <div class="page-content browse container">
        <div class="row exhibition-tab-parent">
            <div class="col-md-6">
                <div class="exhibition-tab" style="background-color: #F8DA9F" data-id="">
                    <h4 style="font-weight: 800">All </h4>
                    <h2 style="font-weight: 800;margin-top: 0px">{{$filter[0]}}</h2>
                    <p style=" margin-top: -13px; font-weight: 600; ">Total</p>

                </div>
                <div class="exhibition-tab" data-id="active">
                    <h4 style="font-weight: 800">Active </h4>
                    <h2 style="font-weight: 800;margin-top: 0px">{{$filter[1]}}</h2>
                    <p style=" margin-top: -13px; font-weight: 600; ">Total</p>
                </div>
                <div class="exhibition-tab" data-id="past">
                    <h4 style="font-weight: 800">Past </h4>
                    <h2 style="font-weight: 800;margin-top: 0px">{{$filter[2]}}</h2>
                    <p style=" margin-top: -13px; font-weight: 600; ">Total</p>

                </div>
                <div class="exhibition-tab" data-id="upcoming">
                    <h4 style="font-weight: 800">Upcoming </h4>
                    <h2 style="font-weight: 800;margin-top: 0px">{{$filter[3]}}</h2>
                    <p style=" margin-top: -13px; font-weight: 600; ">Total</p>
                </div>
            </div>
        </div>
        <div class="row exhibition-list">
       <div class="appendexhibition">
           @include('voyager::all_exhibition.exhibition_table');
       </div>
        </div>
    </div>
@stop
@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif
                <script>



    $(document).on('click','.exhibition-tab',function (){
        $('.exhibition-tab').css('background-color','transparent');
        $(this).css('background-color','#F8DA9F');
var id = $(this).data('id');
        var settings = {
            "url": "https://erp.print247.us/admin/allexhibition?filter="+id,
            "method": "GET",
            "timeout": 0,
            "headers": {
                "Cookie": "XSRF-TOKEN=eyJpdiI6IlE4RENKRWJUNWtYWGkyOEpmNmZoUnc9PSIsInZhbHVlIjoiSjFZa2ErOUZJVWF3bXlGKytvbkRYQ0lrM0trY0ZJdXNvSWp0RHhZNGMyUkxET0Y4QlZGRTlLYVF5UHN5WEJhUS9Db09BbEgwblh6czBhc0t6OGxhdks3UFBMSVlXWEkxTGw0SGtoSnQ0YW9yS0o2Y0N5ZG9jRlBpY2R5YmNCaFAiLCJtYWMiOiIxMmVmZjQ2YWYzYTFkOTZjNDNkODZjYmQ5YjA4MzdjYmM1ZjIwY2IyMWE2Yzc4NzQwNGFkYWYwMmIzZjgyNTdjIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6InpCR0xHMUxKVWx0VFBxOHdKK3hzRWc9PSIsInZhbHVlIjoicnpNaFpMYVBFaXF2RlJoT2twaHgxdWVNY1VEaEl2MzN5ejhoVnhMR3pZR3NuMHNwcEdVOUxtVTVYSWJSVngrcEwxeGRiLy96ZTFRWEQ0ekxlbFZMVDFpNnByRXdzdmlzem5jNEZ3SXNpczQ4OElYUzZkM01OalBFcHh5Z2c0MDEiLCJtYWMiOiI1MTdjNTRmZWQwMjk1NzU4MjdlYTkxNTBiMjQ4YjRlYTc1MzE4OTViZDE0NDUzMThhODhkMDU0ZWRmZTliMjk3IiwidGFnIjoiIn0%3D"
            },
        };

        $.ajax(settings).done(function (response) {
            $('.appendexhibition').empty();
            $('.appendexhibition').html(response);
            // console.log(response);
        });


    });


</script>
@stop



