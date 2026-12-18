@extends('voyager::master')
@section('page_header')
@section("css")

    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.25/css/jquery.dataTables.min.css">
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

        .tab-header .tab-title:nth-child(2) {
            display: flex;
            align-items: center;
        }

        .tab-header .tab-title:nth-child(2) .search {
            width: 100%;
        }

        .tab-header .tab-title:nth-child(2) .search input {
            width: 382px;
            padding: 8px 10px;
            border-radius: 12px;
            border: 1px solid black;
        }

        .tab-header .tab-title:nth-child(2) .bell {
            width: 30%;
            text-align: right;
            padding-right: 32px;
            color: #7FADFC;
        }

        .tab-header .tab-title:nth-child(2) .add_btn {
            width: 20%;
        }

        .tab-header .tab-title:nth-child(2) .add_btn a {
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

        .exhibition-tab-parent .exhibition-tab-inner {
            border: 1px solid;
            border-radius: 10px;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .exhibition-tab {
            width: 14.28%;
            border-radius: 10px;
            cursor: pointer;
        }

        /*.exhibition-tab:first-child {*/
        /*    width: 30%;*/
        /*    border-radius: 10px;*/
        /*    cursor: pointer;*/
        /*}*/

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

        /*table ------------------------*/
        .table a {
            text-decoration: none;
            color: black;
            background-color: #F1F1F1;
            padding: 8px 10px;
            border-radius: 12px;

        }

        table thead tr th {
            padding: 20px !important;
            background-color: #F5F5FA !important;
        }

        .dropdown-menu > li > a {
            border-radius: 3px;
            padding: 3px 15px 3px 5px;
            transition: background-color .25s;
        }

        .dropdown-menu {
            width: 100%;
            display: none;
            position: absolute;

            border: 1px solid #ccc;
            padding: 5px;
            border-radius: 12px;
        }

        .status .dropdown .dropdown-menu {
            padding: 0px;
        }

        .status .dropdown .dropdown-menu li a {
            padding: 0px;
        }

        .status .dropdown .dropdown-toggle {
            padding: 5px 8px;
        }

        .dropdown:hover .dropdown-menu {
            display: block;
            background-color: #F1F1F1;

        }

        .dropdown {
            list-style: none;


        }

        .dropdown-menu li {
            list-style: none;

            margin: 0;

        }


        .sale_user .dropdown-menu li a:hover {
            color: white !important;
        }

        .sale_user .dropdown-menu li:hover {
            background-color: #28B7DC;
            border-radius: 12px;
            color: white;

        }

        .dropdown-menu > li:last-child > a {
            margin-bottom: 0px !important;
        }


        .status .dropdown .dropdown-menu {
            min-width: 100px !important;
        }

        .table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th, .table > thead > tr > td, .table > thead > tr > th {
            border-top: 1px solid #ddd;
            line-height: 1.428571429;
            padding: 8px;
            vertical-align: baseline !important;
        }

        .dropdown-menu-icon {
            width: 25px;
            height: 25px;
            margin-right: 10px;
            border-radius: 50%;
        }

        .dropdown span.caret {
            color: black;
        }

        .dropdown span.caret::before {
            color: black;
        }

        .srp::-webkit-scrollbar {
            /*display: none !important;*/
            /*width: 500px;*/
            /*height: 2px;*/
        }

        .srp .srp-user:nth-child(7) {
            border-right: none;
        }
        .show-lead{
            cursor: pointer;
        }
    </style>

    @stop
    <div class="container">
        <div class="row tab-header">
            <div class="col-md-6 tab-title">
                <p class="page-title">
                    <i class="voyager-people"></i>Leads Report
                </p>
            </div>
            <div class="col-md-6 tab-title">
                <div class="search">
                    <input type="text" name="query" placeholder="Search">
                </div>
                <div class="bell" style="width: 30%;text-align: right;padding-right: 32px;">
                    <i class="voyager-bell"></i>
                </div>
                {{--                <div class="add_btn">--}}
                {{--                    <a href="{{url('admin/exhibitions/create')}}" class="btn btn-success btn-add-new">--}}
                {{--                        <i class="voyager-plus"></i> <span>Add Exhibition</span>--}}
                {{--                    </a>--}}
                {{--                </div>--}}
            </div>
        </div>
        <hr>

    </div>
@stop

@section('content')

    <div class="page-content browse container">
        <div class="row exhibition-tab-parent">
            <div class="col-md-12 " style="width: 100%;padding: 15px;position: relative;overflow: hidden;height: 270px"
                 id="navMask">


                <div class="srp" style="width: 100%; display: flex;user-select: none;position: absolute"
                     id="itemsWrapper">
                    <div class="srp-user" data-id="main"
                         style="min-width: 128px;height: 250px;background: #27B0DE 0% 0% no-repeat padding-box;color: white">
                        <h3 style="font-weight: revert;margin-top: 127px">All leads</h3>
                        <h6 style="font-weight: bold;margin: 0px">No. of leads</h6>
                        <h4 style="font-weight: 800">{{$totallead}}</h4>
                        <div class="" style="background:#f9f9f9 ">
                            <div class="main"
                                 style="clip-path: polygon(0 0, 47% 100%, 100% 0);background: #27B0DE;color:#27B0DE;width: 30px;margin-top: 28px;position: relative;margin-left: 47px;">
                                .
                            </div>
                        </div>
                    </div>


                    @php
                        $x=0;
                        $y=0;
                    @endphp
                    @foreach($salerep as $dt)
                        {{--@dd($dt)--}}

                        <div class="srp-user" data-id="{{$dt->id}}"
                             style="min-width: 230px;height: 250px;padding: 15px;@if($x==0) background: #FFFFFF 0% 0% no-repeat padding-box; @else background: #F5F5FA 0% 0% no-repeat padding-box; @endif ">
                            <center><img src="https://erp.print247.us/storage/{{$dt->avatar}}"
                                         style="width: 86px;height: 86px;" alt="Contact Image"></center>
                            <center><h4 style="font-weight: 600">{{$dt->name}}</h4></center>
                            <center><h6 style="margin-top: -7px;">Sales Representative</h6></center>
                            <center>
                                <h6 style="font: normal normal normal 14px/20px Circular Std Medium;color: black;margin-top: -6px">
                                    Close: {{$dt->total_close->count()}}</h6></center>
                            <center>
                                <h6 style="font: normal normal normal 14px/20px Circular Std Medium;color: black;margin-top: -6px">
                                    Complete Lead: {{$dt->total_complete->count()}}</h6></center>
                            <center>
                                <h6 style="font: normal normal normal 14px/20px Circular Std Medium;color: black;margin-top: -6px">
                                    Processing Leads: {{$dt->total_process->count()}}</h6></center>
                            {{--                                <center><h6 style="font: normal normal normal 14px/20px Circular Std Medium;color: black;margin-top: -6px">Pending Leads: {{$dt->total_pending->count()}}</h6></center>--}}
                            {{--                                <center><h6 style="font: normal normal normal 14px/20px Circular Std Medium;color: black;margin-top: -6px">Total Customer: {{$dt->total_customer->count()}}</h6></center>--}}
                            <div class="" style="background:#f9f9f9;/* width: 204px; */margin: -15px;margin-top: 0px;">

                                <div class="child"
                                     style="clip-path: polygon(0 0, 47% 100%, 100% 0);background: #27B0DE;color:#27B0DE;width: 30px;margin-top: 14px;position: relative;margin-left: 92px;">
                                    .
                                </div>
                            </div>
                        </div>

                        <?php
                            $y++;
                            $x = $x == 1 ? 0: 1;
                        ?>

                    @endforeach
                </div>

            </div>
        </div>
        <input type="hidden" class="url" value="https://erp.print247.us/admin/t1?id=main">

        <div class="append">
            @include('voyager::exhibition-reports.t1')
        </div>
    </div>
@stop
    @section('javascript')
        <script src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/plug-ins/1.10.25/i18n/English.json"></script>
        <script src="https://cdn.datatables.net/buttons/1.7.1/js/dataTables.buttons.min.js"></script>
        <script>
            $(document).ready(function() {
                $('.example').DataTable( {
                    "order": false,
                    "lengthChange": false,
                    "info": false,


                    "pageLength": 10,
                    language: {
                        searchPlaceholder: "Search records",
                        search: "",
                    },

                    // "order": [[ 1, "asc" ]]
                } );
            } );
        </script>

        <script>
    $( document ).ready(function() {
        console.log( "ready!" );
        $('.child').css('background','#f9f9f9');

    });

    $(document).on('click','.srp-user',function () {
        var id = $(this).data('id');

        $('.child').css('background','#f9f9f9');
        $('.main').css('background','#f9f9f9');
        $(this).closest('div').find('.child').css('background','#27B0DE');
        $(this).closest('div').find('.main').css('background','#27B0DE');
        // alert(id);

        var settings = {
            "url": "https://erp.print247.us/admin/t1?id="+id,
            "method": "GET",
            "timeout": 0,
            "headers": {
                "Cookie": "XSRF-TOKEN=eyJpdiI6Imt0MzlvVndpT1FLdWdLWU05Nm9NNFE9PSIsInZhbHVlIjoiZmxPYTR1K1RMaW9FdUhFRE1Oc0YvM1c5czBPSHFhekQ4cEhZN0FDZllTeVJvemRHZWd3b0JjQUF6ZjBEUE9lMk83aXZHQkJWN0wxcTlrbFlhaHUzT0pkNWxFQTIrVUMzNk1uSm5rMEFUTUtCYlJZK0hUY0hjVjZuM0RVc1pMalkiLCJtYWMiOiIxNjhhZWRkZTU2ZmI5OGNlZjIyNTA3YTlhZWI5Njk3MWMyYTNmZDQ1M2I1YWJhNTdkM2ZkMzc1ZmE3NjRhMWZkIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6IjV1cUExbkEzcy9iYzltRncxa0hER3c9PSIsInZhbHVlIjoiTWpXdXp5Nld4ZUowWVhGSytKaGJWMkU2K05VdmV2b1EwWnl1TzNLYUQwOWRUVTkwa2t0NFJNV0V3SzVwdERRMlBXYXRQa3lQK3FlcVZYREJPRGxqM29YRmtFTnRCOVJmYUJtQU1nN3J4MDBYVVhlUE1ZOUx3SVlWdk1UOXNFaWUiLCJtYWMiOiJlYzllYzljMDZkY2I0ZTFkMjIyYWFkYzQ4ZDlhNmEyODY1ZThhZDU1ZDMwYmUwNGVkNDVlMmM0M2VkZDVmYWQzIiwidGFnIjoiIn0%3D"
            },
        };
        var url="https://erp.print247.us/admin/t1?id="+id;
        $('.url').val(url);
        $.ajax(settings).done(function (response) {
            $('.append').empty();
            $('.append').html(response);
            console.log(response);
        });

    });




    document.addEventListener('DOMContentLoaded', function() {
        var navMask = document.getElementById('navMask');
        var itemsWrapper = document.getElementById('itemsWrapper');
        var isDragging = false; // Flag to track whether mouse is being dragged
        var startX = 0; // Initial X position of the mouse

        if (navMask && itemsWrapper) {
            navMask.addEventListener('mousedown', function(e) {
                isDragging = true;
                startX = e.clientX - itemsWrapper.offsetLeft;
            });

            document.addEventListener('mousemove', function(e) {
                if (isDragging) {
                 if(e.clientX - startX > 0) {
                     itemsWrapper.style.left = 0 + 'px';
                     return;
                 }


                    var movement = e.clientX - startX;
                    itemsWrapper.style.left = movement + 'px';

                    console.log(navMask.offsetWidth + ' - ' + navMask.scrollWidth);
                }
            });

            document.addEventListener('mouseup', function() {
                isDragging = false;
            });
        } else {
            console.log("Couldn't find the required elements.");
        }
    });
</script>
                <script>

                    $(document).on('click','.changestatus',function () {
                        if (confirm("Are you sure you want to proceed?")) {

                            // alert('hello');
                            var id = $(this).data('id');
                            var userid = $(this).data('userid');
                            var deleteuser = $(this).data('deleteuser');

                            // alert(id);
                            //  alert('hello');
                            var url = $('.url').val();
                            // alert(url);
                            var settings = {
                                "url": "https://erp.print247.us/admin/changestatusexhibitionreportajax?id=" + id + "&userid=" + userid + "&url=" + url + "&delete=" + deleteuser,
                                "method": "GET",
                                "timeout": 0,
                                "headers": {
                                    "Cookie": "XSRF-TOKEN=eyJpdiI6ImIwY2hocVZFYjhGVndDb1Q2QWtGYVE9PSIsInZhbHVlIjoiWUJqRmp0NDRNUEZ2dXd2UFhNRDRjWDJBOEI5dzlhOUhweFlVUVlxMDlwNm9Zb25nN1JnRUlFRFhPd3FTTHVoVUlsOXZic2NaUVJzS29oRWZueHNJRFdid2tzM1p0dFM5eDM3eTlLUzRDdjZ1YmVMVlhTZkMxd1I3T0Fab20zUmoiLCJtYWMiOiIwNDg5NmVlNzFkZTAzMzcwZjUxZWI2YTg2MmUwYzAwMzM5MjQ3YjcwMGM5YjY5ZDE0MWI0YjA0YzlmNmYzMmExIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6ImN6UGt5OVR3VmNVanZ5bVBBRnpqcEE9PSIsInZhbHVlIjoiczA5dVJWSEozYVY4dXVKNUlSUVM1Q1ovTHUvbnpqamNsOTNmK0F3cjY3SlVLYlVZYTNZUUQzL20wYWFZWVM1ZXF0a0hUREl1SFVKU2Zla1dDTFBxRXc5RTlkQnFkV05BanFtUG00QTR5ZmhPaXUyeDZ5c3FPczVVb0t4N09JdTIiLCJtYWMiOiJjMmMyYTEyYmRiY2QwZTc4ZjYxNWNjYWNhOWUxMTUyYjVmZDc5ZDIzNGExNjM4ZTk3NTMyOWU1Nzc0MzEyNGNmIiwidGFnIjoiIn0%3D"
                                },
                            };

                            $.ajax(settings).done(function (response) {
                                $('.append').empty();
                                $('.append').html(response);
                            });

                        }
                    });
                    document.addEventListener("click",function(e){
                        if(e.target.classList.contains("show-lead")){
                            const id = e.target.getAttribute("data-id")
                            window.location.href = `/admin/all-exhibitions/${id}/edit`;
                        }
                    })

                </script>
@stop
