@extends('voyager::master')
@section('page_header')
    <style>
        body {
            background-color: #EFEFEF !important;
            color: black  !important;
        }
        .avatar {
            vertical-align: middle !important;
            width: 50px !important;
            height: 50px !important;
            border-radius: 50% !important;
        }
        .dropdown-menu-icon {
            width: 25px;
            height: 25px;
            margin-right: 10px;
            border-radius: 50%;
        }
        .status .dropdown .dropdown-menu{
            padding: 0px;
        }
        .status .dropdown .dropdown-menu li a{
            padding: 0px;
        }
        .dropdown-toggle{
            padding: 5px 8px;
            text-decoration: none;
            color: black;
            background-color: #F1F1F1;
            padding: 8px 10px;
            border-radius: 12px;
            margin: 10px;

        }
        .dropdown:hover .dropdown-menu {
            display: block;
            background-color: #F1F1F1;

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
            /*font-size: 18px;*/
            font-weight: 700;
            height: auto;
            /*height: 100px;*/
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
            margin-bottom: 20px;
            margin-top: 20px;
        }

        .exhibition-tab-parent .inner {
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
        }

        .exhibition-tab:hover {
            background-color: #28B7DC;
            color: white;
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

        #visitor_details{
            /*display: none;*/
        }

        #visitor_details .input-f, #visitor_details .contact{
            margin-top: 20px;
        }
        #visitor_details .input-f label{
            padding-left: 7px;
            font-size: 18px;
            color: black;
            font-weight: 600;
        }
        #visitor_details .input-f input{
            width: 90%;
            border-radius: 9px;
            border: none;
            background-color: #e6e6e6;
            color: #000000;
            padding: 7px;
        }

        #visitor_details .contact label{
             font-size: 18px;
             color: black;
             font-weight: 600;
            margin-bottom: 15px;
         }
        #visitor_details .contact-buttons button{
            border: none;
            padding: 6px 15px;
            font-size: 16px;
            font-weight: 400;
            border-radius: 28px;
            box-shadow: -1px 0px 2px 1px rgba(0, 0, 0, 0.1);
        }
        #whatsapp-btn{
            background-color: #4EE36A;
            color: white;
        }
        #email-btn{
            background-color: #4285F4;
            color: white;
            margin: 0px 10px 0px 10px;
        }
        #phone-btn{
            background-color: white;
            color: black;
        }


    </style>
    <div class="container">
        <div class="row tab-header">
            <div class="col-md-6 tab-title">
                <p class="page-title">
                    <i class="voyager-people"></i>Exhibitions
                </p>
            </div>
{{--            <div class="col-md-6 tab-title">--}}
{{--                <div class="search">--}}
{{--                    <input type="text" name="query" placeholder="Search">--}}
{{--                </div>--}}
{{--                <div class="bell" style="width: 30%;text-align: right;padding-right: 32px;">--}}
{{--                    <i class="voyager-bell"></i>--}}
{{--                </div>--}}
{{--                <div class="add_btn">--}}
{{--                    <a href="{{url('admin/exhibitions/create')}}" class="btn btn-success btn-add-new">--}}
{{--                        <i class="voyager-plus"></i> <span>Add Exhibition</span>--}}
{{--                    </a>--}}
{{--                </div>--}}
{{--            </div>--}}
        </div>
        <hr>

    </div>

@stop

@section('content')
    <div class="page-content browse container">
        <div class="row exhibition-tab-parent">
            <div class="col-md-6 inner">
                <div class="exhibition-tab" style="background-color: #28B7DC;color: white" data-id="visitor">
                    <h4>Visitor Details</h4>
                </div>
                <div class="exhibition-tab" data-id="follow">
                    <h4>Follow Up</h4>
                </div>
                <div class="exhibition-tab" data-id="sample">
                    <h4>Sample</h4>
                </div>
            </div>
        </div>

        <div class="append">
            @include('voyager::all_exhibition.visitor')
        </div>

    </div>
@stop
@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif

<script>
    $(document).ready(function (){
        // alert('hello');
        $(document).on('click', '.savedata', function (e) {
            // alert('test');
            e.preventDefault();
            var serializedData = $('#log_form').serialize();
            var data = $('#data').val();
            if (data !== "") {
                const post = $.ajax({
                    url: '/admin/save?id={{$exhibition->id}}&data='+serializedData,
                    type: 'POST',


                })
                post.done(function (data) {
                    if (data) {
                        var key = $('#bodyappend tr').length;
                        var key = key + 1;
                        var date = new Date(data.created_at);
                        var formattedDate = date.toLocaleString("en-US", {
                            month: "short",
                            day: "numeric",
                            year: "numeric"
                        });
                        var body=' <div class="chat1" style="margin-top: 45px"> <div style="text-align: center">'+formattedDate+'</div> <div style="justify-content:space-between; align-items: center; position: relative;margin-top: 7px"> <div class="" style="display: flex; align-items: center; position: relative; padding-right: 43px;"> <img class="view_image" src="{{asset('/storage/'.Auth::user()->avatar)}}" class="avatar" style="margin-left: 0px;margin-right: 20px;    vertical-align: middle !important; width: 50px !important; height: 50px !important; border-radius: 50% !important;"> <span style=" font-weight: 900; color: black; font-size: 20px; margin-top: -10px; margin-left: -6px; ">{{Auth::user()->name}}</span> </div> <span style="color: black !important;font-size: 17px;margin-top: -8px;margin-left: 61px;position: absolute;font-weight: 500;background: #ECEBEB;padding: 11px;border-radius: 16px;">' + data.value + '</span> </div> </div>'
                        $(".mainchat").append(body);
                        $('.mainchat').scrollTop($('.mainchat')[0].scrollHeight);

                    }
                });
                $('#data').val("");
            }

        });

        $(document).on('click','.exhibition-tab',function (){
            // alert('as');
            $('.exhibition-tab').css('background-color','transparent');
            $('.exhibition-tab').css('color','black');
            $(this).css('background-color','#28B7DC');
            $(this).css('color','white');
            var id= $(this).data('id');
            var exh_id=<?php echo $exhibition->id; ?>;


            var settings = {
                "url": "/admin/detailajax?filter="+id+"&id="+exh_id,
                "method": "GET",
                "timeout": 0,
                "headers": {
                    "Cookie": "XSRF-TOKEN=eyJpdiI6ImVSVXdYVFpPZnNHSEtEWEQ4VUxMNmc9PSIsInZhbHVlIjoiM25WL083dHRudmxRa0M5VVlPcUI5VkxUMGNIak5UY1RZU2RUK3d6bTc0VW9vOUgrVjY2cUJ1ODV5ckE1SW5mSjhMdGUrd29lYjIwNzQvSzRGLzh2VzQ2ZG5DMWk4Tk5KVDkxMW9YbGNYZExPZnkwWnAyZTMzT0UvVWFSNE93YTEiLCJtYWMiOiJhZjdkMDE4Mjk0YzhhMGZjYzhkYzBjZjU1ZTNkYjk1Y2E2MGQ1NjAwMmZlMWFiMzFkMmNmMGVlZWUyZmNmYmU4IiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6IkFoSG9oRUdQSnZHMjg1Y2MyTUtLaHc9PSIsInZhbHVlIjoiaCtjUGZtbG92T28zRHVYU0NqdGwvRHJnMEIzekVhMXdTdVN5ZWNLdFlaT2xLQkYwQjhRdDJpSlVTUFVkYkxxSFk0MFlDN1B0c3JpS256RmRKbTQyUG5xREhTUVdlYUVTeG41NTYwdFlCREk2TnFDcC9pV2Z5ZnhVeDBhNG9qU0ciLCJtYWMiOiIzZTc3MzlhYjgxYzMxYjA5MmFhYjRlZjM1NDcwYTQzNzg3ZDJjNTgzZDY2MzM2YTE3ZjcwZGNkMjMwZDlhZDBiIiwidGFnIjoiIn0%3D"
                },
            };

            $.ajax(settings).done(function (response) {
$('.append').empty();
                $('.append').html(response);
                if(id=="follow"){
                    $('.chat').scrollTop($('.chat')[0].scrollHeight);
                }
                console.log(response);
            });









        });



    });
</script>
                @stop


