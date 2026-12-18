@extends('voyager::master')

@section('page_header')
    <style>
        .dot1{
            height: 10px;
            width: 10px;
            background-color: #91bb61;
            border-radius: 50%;
            display: inline-block;
        }  .dot2{
            height: 10px;
            width: 10px;
            background-color: #242424;
            border-radius: 50%;
            display: inline-block;
        }

        .contact-card {
            width: 300px;
            border: 1px solid #ccc;
            border-radius: 5px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .contact-card img {
            max-width: 100%;
            border-radius: 50%;
        }

        .contact-card h2 {
            margin-top: 10px;
            font-size: 1.5rem;
        }

        .contact-card p {
            margin: 8px 0;
        }

        .contact-card a {
            color: #007bff;
            text-decoration: none;
        }

        .contact-card a:hover {
            text-decoration: underline;
        }

    </style>

    <style>
        .container{
            width:1650px;
        }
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
            /*width: 500px;*/
            /*height: 2px;*/

        }
        .srp .srp-user:nth-child(7) {
            border-right: none;

        }
    </style>

    <div class="container">
        <div class="row tab-header">
            <div class="col-md-6 tab-title">
                <p class="page-title">
                    <i class="voyager-people"></i>Agent Report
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
    <div style="margin-top: 50px"></div>
{{--    @dd('as');--}}
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-12">

{{--                <div class="panel panel-bordered">--}}
{{--                    <div class="panel-body">--}}
               <div class="row">
                   <div class="col-md-12" style="display: flex;justify-content: space-between">
                   <h3 style=" margin: 0%; margin-left: 20px; margin-bottom: -11px; ">{{count($salerep)}} Agents</h3>
                       @if(Auth::user()->hasRole('admin'))
                       <a href="https://erp.print247.us/admin/users/create">
                  <center> <h3 style=" margin: 0%; margin-right: 38px; margin-bottom: 11px;background: #28B7DC 0% 0% no-repeat padding-box;border-radius: 10px;font: normal normal normal 18px/26px  Book" class="btn btn-success">+   Add Candidate</h3></center>

                       </a>

                   @endif
                   </div>
               </div>





                      @foreach($salerep as $dt)
{{--                          @dd($dt)--}}
                    <div class="col-lg-3 col-md-4 col-sm-6" style="margin-top: 10px">
                        <a href="{{url('admin/employee-reports/'.$dt->id)}}">

                        <div class="contact-card" style="background-color: white;width: 100%;border-radius: 24px;height: auto">
                                <div style="display: flex">
                                    <h3 style="background: #41C532 0% 0% no-repeat padding-box; margin-top: -7px; padding: 2px; font-weight: bolder; font-size: 18px; padding-left: 6px; padding-right: 6px; border-radius: 8px;font: normal normal normal 16px/22px  Book;color: #FFFFFF ">Active</h3>
                                </div>
                                <center><img src="https://erp.print247.us/storage/{{$dt->avatar}}" style="width: 75px;height: 75px;border: 1px solid grey;" alt="Contact Image"></center>
                                <center><h2>{{$dt->name}}</h2></center>
                                <center><h6 style="margin-top: -7px;">Sales Representative</h6></center>
                                <div style="background-color: #f6d78b;height: 100%;border-radius: 10px;width: 100%;display: flex">
                                    <div  style="margin-top: 10px;width: 100%">
                                        {{--
                                                                                  <canvas class="myChart" style="width: 100%;max-width: 100%;display: block;margin: -25px;margin-top: -29px;margin-left: -73px;" width="125" height="62"></canvas>
                                        --}}
                                        <center style="display: flex;margin: auto;justify-content: center">
                                            <div style="background-color: white;position: absolute;border-radius: 50%;width: 100px;height: 80px;width: 80px;margin-top: 7px;margin-left: auto;align-items: center;justify-content: center">
                                                <h3 style="font-weight: 800;align-items: center"><center>10</center></h3>
                                                <p style="font-weight: 800;font-size: 12px !important;margin-top: -16px;"><center style="font-weight: 800;font-size: 12px !important;">Total Leads</center></p>
                                            </div>
                                        </center>
                                    </div>
                                    <div   style="margin-top: 10px;width: 100%">
                                        <h5 style=" font-size: 14px; font-weight: 800; margin: 5px; ">Mature Leads</h5>
                                        <h5 style=" font-size: 14px; font-weight: 800; margin: 5px; "><span class="dot1" ></span> {{$dt->total_complete->count()}}</h5>
                                        @php
                                        $x=0;
                                        $x=$x+$dt->total_pending->count();
                                        $x=$x+$dt->total_process->count();


                                        @endphp
                                        <h5 style=" font-size: 14px; font-weight: 800; margin: 5px; ">Inmature Leads</h5>
                                        <h5 style=" font-size: 14px; font-weight: 800; margin: 5px; "><span class="dot2"></span><span></span> {{$x}}</h5>
                                        <h5 style=" font-size: 14px; font-weight: 800; margin: 5px; ">Total Leads: {{$dt->total_lead->count()}}</h5>
                                        <h5 style=" font-size: 14px; font-weight: 800; margin: 5px; ">Total Quote: {{$dt->total_query->count()}}</h5>
                                        <h5 style=" font-size: 14px; font-weight: 800; margin: 5px; ">Total Invoice: {{$dt->total_inv_all->count()}}</h5>
                                    </div>
                                </div>

                                <div class="row" >
                                    <div class="col-lg-12 col-md-12 col-sm-12 col-sm-12"  style="margin-top: 0px;">
                                        <h3 style="font-weight: 800;font-size: 12px;margin-right: 0px"><i class="fa fa-envelope" style="margin-right: 10px"></i> {{$dt->email}}</h3>
                                        <h3 style="font-weight: 800;font-size: 12px;margin-top: 2px;margin-bottom: -28px;"><i class="fa fa-phone" style="margin-right: 10px"></i>  {{$dt->phone}}</h3>
                                    </div>
                                    <div class="col-lg-12 col-md-12 col-sm-12 col-sm-12"  style="margin-top: 0px;">
                                        <h5 style="font-size: 13px;font-weight: 800;margin-top: 0px;display: flex;justify-content: end;">Date Hired</h5>
                                        <h5 style="font-size: 13px;font-weight: 800;margin-top: -7px;display: flex;justify-content: end;margin-bottom: 0px;">{{date("M j, Y",strtotime($dt->created_at))}}</h5>

                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                           @endforeach



                    </div>
                </div>
            </div>
        </div>
    </div>


@stop

@if(1)
@section('javascript')
    @else
@section('javascript1')
    @endif
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
        <script>
            var xValues = ["Italy", "France"];
            var yValues = [55, 65];
            var barColors = [
            "#91bb61",
            "#242424",
            ];

            new Chart("myChart", {
            type: "doughnut",
            data: {
            // labels: xValues,
            datasets: [{
            backgroundColor: barColors,
            data: yValues,
            borderWidth: 0, // Set the border width to 0 to remove the border
            borderColor: 'black' // Set border color to transparent
        }]
        },
            options: {
            tooltips: {
            enabled: false
        },
            hover: {
            mode: null
        },                cutoutPercentage: 80 // Adjust this value to control the size of the segments

            }
        });
    </script>
    </script>
    <script>

        $(document).ready(function() {

            $(document).on('click','.view_item',function (){
                var id = $(this).attr('customer-id');

                $.ajax({
                    url: public_var+'/admin/customer-products/'+id,
                    type: 'get',
                    success: function (response){
                        $('#acc_table tr').remove();
                        var product_count = response.length
                        if (product_count>0){
                            for (var j=0; j<product_count; j++){
                                $('#acc_table').append('<tr><td>' +
                                    response[j].id +
                                    '</td><td>' +
                                    response[j].item_name +
                                    '</td>' +
                                    '<td class="action "> <div> <input type="checkbox" style="float:left;" name="child_item[]" value='+response[j].id +' > <input type="radio" value='+response[j].id +' style="float:right;" name="parent_item"></div>  </td>' +
                                    '</tr>')
                            }
                        }else {
                            $('#acc_table').append('<tr>' +
                                '<td>' +
                                '<h1>No Product Found</h1>' +
                                '</td>' +

                                '</tr>')
                        }

                    }
                })

                $('#customerItem').modal('show');
            })

            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                // "order": false
                "order": [[ 1, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
