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
        table thead tr th{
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
        .status .dropdown .dropdown-menu{
            padding: 0px;
        }
        .status .dropdown .dropdown-menu li a{
            padding: 0px;
        }
        .status .dropdown .dropdown-toggle{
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


        .sale_user .dropdown-menu li a:hover{
            color: white !important;
        }
        .sale_user .dropdown-menu li:hover {
            background-color: #28B7DC;
            border-radius: 12px;
            color: white;

        }
        .dropdown-menu>li:last-child>a {
             margin-bottom: 0px !important;
        }


        .status .dropdown .dropdown-menu{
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

        .dropdown span.caret{
            color: black;
        }
        .dropdown span.caret::before{
            color: black;
        }
        .srp::-webkit-scrollbar {
            /*display: none !important;*/
            width: 2px;

        }
        .srp .srp-user:nth-child(7) {
             border-right: none;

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
    <?php
    $unasigned_count = $exhibition->ex_visitors->where('assign_id',null)->count();
    $representative_count = [];
    $representativeCounts =[];
    foreach ($exhibition->ex_visitors as $visitor) {
        if ($visitor->assign_id!=null) {
            $representative = $visitor->assign_names->name;
        } else {
            $representative = 'Not Assigned';
        }
        if (!isset($representativeCounts[$representative])) {
            $representativeCounts[$representative] = 0;
        }
        $representativeCounts[$representative]++;
    }
    ?>

    <div class="page-content browse container">
        <div class="row exhibition-tab-parent">
            <div class="col-md-12 exhibition-tab-inner" style="width: 100%;padding: 15px;">
                <div class="lead-dropdown" style="width: 12.5%;display: flex;flex-direction: column;">
                    <div class="lead-dropdown-inner" style="height: 52px;background-color: #28B7DC;border-radius: 19px 19px 0px 0px;padding-top: 8px;">
                        <li class="dropdown">
                            <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
                               aria-haspopup="true" aria-expanded="false" style="color: white;font-weight: bold;font-size: 19px;" >
                                Total Leads<span class="caret" style="margin-left: 18px"></span>
                            </a>
{{--                            <ul class="dropdown-menu">--}}

{{--                                    <li>All</li>--}}
{{--                                    <li>Pending Whatsapp Group</li>--}}
{{--                                    <li>Not Whatsapp Group</li>--}}
{{--                                    <li>Not Assign</li>--}}
{{--                                    <li>Assign</li>--}}
{{--                                    <li>Reassign</li>--}}
{{--                            </ul>--}}
                        </li>
                    </div>
                    <div class="counter" style="height: 52px;background-color: white;border-radius: 0px 0px 19px 19px;padding-top: 5px;"><h3 style="margin-top: 7px;font-weight: bold">{{$exhibition->total_lead->count()}}</h3></div>
                </div>
                <div class="srp" style="width: 87.5%; display: flex;overflow-x: scroll">
                    @foreach($representativeCounts as $rep_key=> $representative)
{{--                        <button type="button" class="btn btn-default" style="background-color: #2c343c; color: #ffffff;"> {{$rep_key}} : {{$representative}}</button>--}}
                        <div class="srp-user" style="min-width: 160px;border-right: 1px solid black;padding: 15px">
                            <h4 style="font-weight: revert">{{$rep_key}}</h4>
                            <h2 style="font-weight: bold;margin: 0px">{{$representative}}</h2>
                            <p>Total</p>
                        </div>
                    @endforeach
                </div>
{{--                <div class="exhibition-tab">--}}
{{--                    <div class="lead-dropdown">--}}
{{--                        <li class="dropdown">--}}
{{--                            <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"--}}
{{--                               aria-haspopup="true" aria-expanded="false">--}}
{{--                                Logan Blake<span class="caret"></span>--}}
{{--                            </a>--}}
{{--                            <ul class="dropdown-menu">--}}
{{--                                @foreach($users as $user)--}}
{{--                                    <li>--}}
{{--                                        <a href="#" style="display: flex;align-items: center">--}}
{{--                                            <img src="{{$user->image}}" alt="Action" class="dropdown-menu-icon">--}}
{{--                                            {{$user->name}}--}}
{{--                                        </a>--}}
{{--                                    </li>--}}
{{--                                @endforeach--}}
{{--                            </ul>--}}
{{--                        </li>--}}
{{--                    </div>--}}
{{--                    <div class="lead-counts"></div>--}}

{{--                </div>--}}
{{--                <div class="exhibition-tab">--}}
{{--                    <h4>Active</h4>--}}
{{--                    <h4>Total</h4>--}}
{{--                    <p>01</p>--}}
{{--                </div>--}}
{{--                <div class="exhibition-tab">--}}
{{--                    <h4>Past</h4>--}}
{{--                    <h4>Total</h4>--}}
{{--                    <p>20</p>--}}
{{--                </div>--}}
{{--                <div class="exhibition-tab">--}}
{{--                    <h4>Upcoming</h4>--}}
{{--                    <h4>Total</h4>--}}
{{--                    <p>20</p>--}}
{{--                </div>--}}
            </div>
        </div>
{{--        @dd($status)--}}
        <div class="row exhibition-list">
           <div class="appendexhibition">
               @php
                   $data = $exhibition->total_lead;
               @endphp
               @include('voyager::all_exhibition.table')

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
    $(document).on('change','.status',function (){
        var status = $(this).val();
        var selection = $(this).find('option:selected');
        var id = selection.data('id');

        var settings = {
            "url": "https://erp.print247.us/admin/changestatusemployeeajax?id="+id+"&status="+status+"&change=1",
            "method": "GET",
            "timeout": 0,
            "headers": {
                "Cookie": "XSRF-TOKEN=eyJpdiI6Imt0MzlvVndpT1FLdWdLWU05Nm9NNFE9PSIsInZhbHVlIjoiZmxPYTR1K1RMaW9FdUhFRE1Oc0YvM1c5czBPSHFhekQ4cEhZN0FDZllTeVJvemRHZWd3b0JjQUF6ZjBEUE9lMk83aXZHQkJWN0wxcTlrbFlhaHUzT0pkNWxFQTIrVUMzNk1uSm5rMEFUTUtCYlJZK0hUY0hjVjZuM0RVc1pMalkiLCJtYWMiOiIxNjhhZWRkZTU2ZmI5OGNlZjIyNTA3YTlhZWI5Njk3MWMyYTNmZDQ1M2I1YWJhNTdkM2ZkMzc1ZmE3NjRhMWZkIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6IjV1cUExbkEzcy9iYzltRncxa0hER3c9PSIsInZhbHVlIjoiTWpXdXp5Nld4ZUowWVhGSytKaGJWMkU2K05VdmV2b1EwWnl1TzNLYUQwOWRUVTkwa2t0NFJNV0V3SzVwdERRMlBXYXRQa3lQK3FlcVZYREJPRGxqM29YRmtFTnRCOVJmYUJtQU1nN3J4MDBYVVhlUE1ZOUx3SVlWdk1UOXNFaWUiLCJtYWMiOiJlYzllYzljMDZkY2I0ZTFkMjIyYWFkYzQ4ZDlhNmEyODY1ZThhZDU1ZDMwYmUwNGVkNDVlMmM0M2VkZDVmYWQzIiwidGFnIjoiIn0%3D"
            },
        };

        $.ajax(settings).done(function (response) {
            $('.appendexhibition').empty();
            $('.appendexhibition').append(response);
            // var opentab=$("#opentab").val();
            // $("#collapse"+opentab).addClass("in");

        });


        // alert('ok');
    });
    $(document).on('click','.changestatus',function () {
        if (confirm("Are you sure you want to proceed?")) {
var position=$(this).offset().top;
var position=position-600;
// alert('as')
// alert(position);
            // alert('hello');
            var id = $(this).data('id');
            var userid = $(this).data('userid');
            // alert(id);
            //  alert('hello');
            var url = $('.url').val();
            // alert(url);
            var settings = {
                "url": "https://erp.print247.us/admin/changeassign?id=" + id + "&userid=" + userid,
                "method": "GET",
                "timeout": 0,
                "headers": {
                    "Cookie": "XSRF-TOKEN=eyJpdiI6ImIwY2hocVZFYjhGVndDb1Q2QWtGYVE9PSIsInZhbHVlIjoiWUJqRmp0NDRNUEZ2dXd2UFhNRDRjWDJBOEI5dzlhOUhweFlVUVlxMDlwNm9Zb25nN1JnRUlFRFhPd3FTTHVoVUlsOXZic2NaUVJzS29oRWZueHNJRFdid2tzM1p0dFM5eDM3eTlLUzRDdjZ1YmVMVlhTZkMxd1I3T0Fab20zUmoiLCJtYWMiOiIwNDg5NmVlNzFkZTAzMzcwZjUxZWI2YTg2MmUwYzAwMzM5MjQ3YjcwMGM5YjY5ZDE0MWI0YjA0YzlmNmYzMmExIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6ImN6UGt5OVR3VmNVanZ5bVBBRnpqcEE9PSIsInZhbHVlIjoiczA5dVJWSEozYVY4dXVKNUlSUVM1Q1ovTHUvbnpqamNsOTNmK0F3cjY3SlVLYlVZYTNZUUQzL20wYWFZWVM1ZXF0a0hUREl1SFVKU2Zla1dDTFBxRXc5RTlkQnFkV05BanFtUG00QTR5ZmhPaXUyeDZ5c3FPczVVb0t4N09JdTIiLCJtYWMiOiJjMmMyYTEyYmRiY2QwZTc4ZjYxNWNjYWNhOWUxMTUyYjVmZDc5ZDIzNGExNjM4ZTk3NTMyOWU1Nzc0MzEyNGNmIiwidGFnIjoiIn0%3D"
                },
            };

            $.ajax(settings).done(function (response) {
                $('.appendexhibition').empty();
                $('.appendexhibition').append(response);
                $('html, body').animate({
                    scrollTop: position
                }, 1000);
            });

        }
    });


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
                @stop

