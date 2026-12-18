@extends('voyager::master')



    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <style>
            .dataTables_filter input{
                width: 200px;
                border-color:rgb(30, 30, 158);
                margin-bottom: 0px;
            }

            .mainth{

            }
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
                height: 190px !important;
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
            hr{
                background-color: black !important;
                color: black !important;
            }
            tr{
                background: none !important;
            }

        </style>
        <style>
            .container{
                width:1850px;
            }

            body {
                background-color: #EFEFEF !important;
                color: black !important;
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
                    <p style=" font-weight: 800; margin-top: -22px; font-size: 19px; ">{{$user->name}}</p>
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

  @php
$report=["Customer","No. of Sales","Revenue"];
$totallead=$user->total_lead->count();
$total_complete=$user->total_complete->count();
$total_customer=$user->total_customer->count();
$total_inv=$user->total_inv->count();
$total_amount=$user->total_inv->sum("total");
$report_value=[$total_customer,$total_inv,"....."];
$filter=[0,1,1,1];
$filterclass=["","dashfilter","dashfilter1"];
$filterappend=["","appendnoofsale","appendnoofsale1"];
for ($i = 0; $i <= 11; $i++) {
    $months[date("m-Y", strtotime( date( 'Y-m-01' )." -$i months"))]= date("M Y", strtotime( date( 'Y-m-01' )." -$i months"));
}
//dd($months);


//$report_percentage=["+ 20%","+ 20%","+ 20%","+ 20%","+ 20%","+ 20%"];
//$time=date

@endphp


                    <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px;padding: 6px">
                        <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">
                            <div style="display: flex;justify-content: space-between">
                                <h4 style="font-weight: 800">Leads</h4>
                            </div>

                            <div style="display: flex;justify-content: space-between">
                                <div >
                                    <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Total Lead = {{ $lead['total']}}</h5>
                                    <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Complete Lead = {{ $lead['complete']}}</h5>
                                    <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Processing Lead = {{ $lead['process']}}</h5>
                                    <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Pending Lead =  {{$lead['pending']}}</h5>
                                </div>
                                @if($lead['total'])
                                <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;"> {{round((@$lead['complete']*100)/@$lead['total'],0)}}%</h5>
                           @endif
                            </div>
                            <hr style="margin-top: 2px;">
                            <h6 style="font-weight: 800;font-size: 10px">Last updated: {{date('M d ,Y')}}</h6>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px;padding: 6px">
                        <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">
                            <div style="display: flex;justify-content: space-between">
                                <h4 style="font-weight: 800">Query</h4>
                            </div>
                            <div style="display: flex;justify-content: space-between">
                            <div >
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Total Query       {{$query['total']}}</h5>
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Quote Created     {{$query['quote']}}</h5>
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Estimate Created  {{$query['estimate']}}</h5>
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Quote Cancel      {{$query['cancel']}}</h5>
                            </div>
                                @if($query['total'])
                            <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;"> {{round(($query['estimate']*100)/$query['total'],0)}}%</h5>
                                    @endif
                            </div>

                            <hr style="margin-top: 2px;">
                            <h6 style="font-weight: 800;font-size: 10px">Last updated: {{date('M d ,Y')}}</h6>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px;padding: 6px">
                        <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">
                            <div style="display: flex;justify-content: space-between">
                                <h4 style="font-weight: 800">Invoice</h4>
                            </div>
                            <div style="display: flex;justify-content: space-between">
                            <div >
{{--                                @dd(\App\Models\Invoice::where('sale_person',$user->name)->whereHas('customer_payment_status_detail_count')->count());--}}
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Invoice Created      {{$invoice['created']}}</h5>
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Invoice Approved  {{$invoice['approved']}}</h5>
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Invoice Pay  {{$invoice['pay']}}</h5>
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Invoice Pending  {{$invoice['pending']}}</h5>
                                <h5 style="font-weight: 600;font-size: 12px;line-height: 0.5">Invoice Cancel    {{$invoice['cancel']}}</h5>
                            </div>
                            <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">@if($invoice['created']) {{round(($invoice['pay']*100)/$invoice['created'],0)}}@endif%</h5>
                            </div>

                            <hr style="margin-top: 2px;">
                            <h6 style="font-weight: 800;font-size: 10px">Last updated: {{date('M d ,Y')}}</h6>
                        </div>
                    </div>
@foreach($report as $key=>$dt)
                   <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px;padding: 6px">
                       <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">
                           <div style="display: flex;justify-content: space-between">

                       <h4 style="font-weight: 800">{{$dt}}</h4>
                               @if($filter[$key]==1)
                               <select class="{{$filterclass[$key]}}" style="width: 96px;height: 31px; /* UI Properties */text-align: left;font: normal normal normal 15px/21px  Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 4%;margin-left: -7%;border-radius: 11px;padding: 5px;font-weight: 500;">
                                   @foreach($months as $key1=>$dt)
                                       <option data-id="{{$user->id}}" value="{{$key1}}">{{$dt}}</option>
                                   @endforeach


                               </select>
                                 @endif

                           </div>
                           <div style="display: flex;justify-content: space-between">
                       <h1 style="font-weight: 800" class="{{$filterappend[$key]}}">{{$report_value[$key]}}</h1>
                       <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">+ 20%</h5>
                           </div>
                       <hr style="margin-top: 2px;">
                       <h6 style="font-weight: 800;font-size: 10px">Last updated: {{date('M d ,Y')}}</h6>
                       </div>
                   </div>
                    @endforeach

                    <div class="row" style="display: flex">
                    <p style="width: 367px;height: 25px; /* UI Properties */text-align: left;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 4%;margin-left: 2%;font-weight: 800;font-size: 22px">List of Successful Sales</p>
                    <select class="salefilter" style="width: 96px;height: 31px; /* UI Properties */text-align: left;font: normal normal normal 15px/21px  Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 4%;margin-left: -6%;border-radius: 11px;padding: 5px;font-weight: 500;">
                        @foreach($months as $key1=>$dt)
                            <option data-id="{{$user->id}}" value="{{$key1}}">{{$dt}}</option>
                        @endforeach

                    </select>
                    </div>
                    <div class="row" style="margin-top: 0px">
                        <div class="col-md-10 col-md-offset-1 appendtable">
                            @php
                            $data=$user->total_inv;
                               @endphp
                            @include('vendor.voyager.employee.saletable')
                        </div>
                    </div>
{{--                        <div class="row" >--}}
{{--                            <div class="col-md-10 col-md-offset-1"  style="background: white;height: 71px;display: flex;color: black;border-radius: 19px;">--}}
{{--                                <h2>Lead Assigned</h2>--}}
{{--                                <select style="width: 98px;height: 31px;text-align: center;font: normal normal normal 15px/21px  Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 2%;margin-left: 1%;border-radius: 11px;padding: 5px;font-weight: 500;">--}}
{{--                                    <option value="june">2023</option>--}}
{{--                                    <option value="july">2022</option>--}}
{{--                                    <option value="august">2021</option>--}}
{{--                                </select>--}}
{{--                                <select style="width: 98px;height: 31px;text-align: center;font: normal normal normal 15px/21px  Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 2%;margin-left: 1%;border-radius: 11px;padding: 5px;font-weight: 500;">--}}
{{--                                    <option value="june">All</option>--}}
{{--                                    <option value="july">2022</option>--}}
{{--                                    <option value="august">2021</option>--}}
{{--                                </select>--}}
{{--                                <select style="width: 98px;height: 31px;text-align: center;font: normal normal normal 15px/21px  Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 2%;margin-left: 1%;border-radius: 11px;padding: 5px;font-weight: 500;">--}}
{{--                                    <option value="june">All</option>--}}
{{--                                    <option value="july">2022</option>--}}
{{--                                    <option value="august">2021</option>--}}
{{--                                </select>--}}
{{--                                <h3 style="margin-left: 10px;height: 40px;margin-top: 20px;border-radius: 22px !important;color: white;font-weight: 600;" class="btn btn-success">Search</h3>--}}
{{--                            </div>--}}

{{--                        </div>--}}
  <div class="row" >

                            <div class="col-md-10 col-md-offset-1"  style="background: none;height: auto;color: black;border-radius: 19px;">
                                <h2 style="margin-bottom: 20px">Exhibitions leads</h2>

                            <div class="appendexhibition">
                                @include('voyager::employee.appendexhibition')
                            </div>




{{--                                <h2 style="margin-bottom: 20px">Customers leads</h2>--}}
{{--                                <div class="row" >--}}
{{--                                    <div class="col-md-12">--}}
{{--                                        <div class="card" style="height:65px;margin-top: -15px;background: #F5F5FA 0% 0% no-repeat padding-box; opacity: 1;">--}}
{{--                                            <div class="card-header" id="headings1" style="padding-left: 19px">--}}
{{--                                                <div class="row">--}}
{{--                                                    <div class="col-md-6">--}}
{{--                                                        <h2 style="font: normal normal normal 20px/28px  Bold; letter-spacing: 0px; color: #000000; opacity: 1;" >Email Campaign Leads</h2>--}}
{{--                                                    </div>--}}
{{--                                                    <div class="col-md-6" style="display: flex;background: white;height: 64px;border-radius: 15px 0px 0px 15px;">--}}
{{--                                                        <p style="font: normal normal normal 20px/28px  Medium; letter-spacing: 0px; color: #000000; opacity: 1;margin: 16px">Assign: 30</p>--}}
{{--                                                        <p style="font: normal normal normal 20px/28px  Medium;; letter-spacing: 0px; color: #00A45F; opacity: 1;margin: 16px">In Process: 30</p>--}}
{{--                                                        <p style="font: normal normal normal 20px/28px  Medium; letter-spacing: 0px; color: #E69B08; opacity: 1;margin: 16px">Hold: 30</p>--}}
{{--                                                        <p style="font: normal normal normal 20px/28px  Medium; letter-spacing: 0px; color: #FC2222; opacity: 1;margin: 16px">Close: 30</p>--}}
{{--                                                        <button class="btn btn-link " style="margin-bottom: -10px;float: right;color: black;font-size: 35px;margin-top: -15px;font-weight: 900;" data-toggle="collapse" data-target="#collapses1" aria-expanded="true" aria-controls="collapseOne">--}}
{{--                                                            +</button>--}}
{{--                                                    </div>--}}
{{--                                                </div>--}}

{{--                                            </div>--}}
{{--                                        </div>--}}

{{--                                        <div id="collapses1" class="collapse " aria-labelledby="headings1" data-parent="#accordion">--}}
{{--                                            <div class="card-body">--}}
{{--                                                <div class="row">--}}
{{--                                                    <div class="col-md-12">--}}
{{--                                                        <div class="row" style="margin-top: 0px">--}}
{{--                                                            <div class="col-md-12" style="margin-top: 10px">--}}

{{--                                                                <table class="table " id="example">--}}
{{--                                                                    <thead>--}}
{{--                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Customer Name</th>--}}
{{--                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Phone No.</th>--}}
{{--                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign</th>--}}
{{--                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign Date</th>--}}
{{--                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Status</th>--}}
{{--                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Last Follow up</th>--}}
{{--                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Comment</th>--}}
{{--                                                                    </thead>--}}
{{--                                                                    <tbody>--}}
{{--                                                                    @php--}}
{{--                                                                        $x=0;--}}
{{--                                                                    @endphp--}}

{{--                                                                    @while($x<10)--}}
{{--                                                                        <tr>--}}
{{--                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;display: flex" ><div><img class="view_image" src="https://erp.print247.us/storage/users/default.png" width="50px" style=" margin-top: -10px; margin-right: 12px; "></div><div> <p style=" font-weight: 600; ">John Vastola</p> <p style=" margin-top: -12px; ">test@gmail.com</p></div></td>--}}
{{--                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">03000000000</td>--}}
{{--                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>--}}
{{--                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">12-12-2020</td>--}}
{{--                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"><p style="background-color: #88FC22;border-radius: 13px;width: 65px;height: 30px;"><span style=" margin-top: 4px; margin-left: 13px; position: absolute; ">Sale</span></p></td>--}}
{{--                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>--}}
{{--                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">Good</td>--}}
{{--                                                                        </tr>--}}
{{--                                                                        @php--}}
{{--                                                                            $x++;--}}
{{--                                                                        @endphp--}}
{{--                                                                    @endwhile--}}
{{--                                                                    </tbody>--}}
{{--                                                                </table>--}}

{{--                                                            </div>--}}
{{--                                                        </div>--}}


{{--                                                    </div>--}}
{{--                                                </div>--}}

{{--                                            </div>--}}

{{--                                        </div>                                    </div>--}}
{{--                                </div>--}}




                            </div>

                        </div>
                </div>











                </div>
            </div>
        </div>
        </div>
        </div>
<input type="hidden" id="opentab">

    @stop

@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif
                <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>

                <script>
                    $(document).ready(function () {
                        $(document).on('change', '.salefilter', function () {
                            var selection = $(this).find('option:selected');
                            var id = selection.data('id');
                            var date = $(this).val();
                            var settings = {
                                "url": "https://erp.print247.us/admin/saletable?date=" + date + "&userid=" + id+"&sale=1",
                                "method": "GET",
                                "timeout": 0,
                                "headers": {
                                    "Cookie": "XSRF-TOKEN=eyJpdiI6Ii9vV3Bra0l1cXpqVSt0a1ZpNWtjSVE9PSIsInZhbHVlIjoiT1YyOStwcStBYTJZOVp1cFpFenBnR1dwVXAyZnYyTVJqRXJ5enVKTGZCaFhUcXNSMm0yUVhIOXBLVE44bk5wSndxUzlhQUowenhOVW9wcXJCWW1OdGN1VlFhSDdpSU9KL2I5NkZIRkdIY1g5WUd4cDNpdVRBamVEWXRidWFuc1ciLCJtYWMiOiIyNzYyOWNiYjdhYmMxODQzM2VjZWFlYTc0MDY2YTIwOTI2ODY1YzlhMzYxZWFjYTc1ZGNkMjljZjMyNTNhODAwIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6Ik5xdHFtZW1Lalphd3JpKzd2SmRPWmc9PSIsInZhbHVlIjoicGQzVm1FQnFBUHk4a2pzTEgvem42Z3lEOXRreVV2R1NSTTlnb0pnZU82YVNaYU1xaEU1Uldab0ZIbUZkZURvR3NsZUhXbEh4WXYxSFlXNTYwclVCRnh4a2doZDZOdU1BdUVrOTcvcVlndldBK1F0TG9DenlXVlQzWTcxcnR6T1oiLCJtYWMiOiIzNWI1YzA3YjA4YWFjOTI0OWNlNTNjYmU3NzEwZDU4MGJmNWM0MWZiODVmM2ViNTM0ZDg1OThjMTQ0ODQ4NzM2IiwidGFnIjoiIn0%3D"
                                },
                            };

                            $.ajax(settings).done(function (response) {

                               $('.appendtable').empty();
                                $('.appendtable').append(response);
                                // console.log(response);
                            });


                        });
                        $(document).on('change', '.dashfilter', function () {
                            var selection = $(this).find('option:selected');
                            var id = selection.data('id');
                            var date = $(this).val();
                            var settings = {
                                "url": "https://erp.print247.us/admin/saletable?date=" + date + "&userid=" + id+"&sale=2",
                                "method": "GET",
                                "timeout": 0,
                                "headers": {
                                    "Cookie": "XSRF-TOKEN=eyJpdiI6Ii9vV3Bra0l1cXpqVSt0a1ZpNWtjSVE9PSIsInZhbHVlIjoiT1YyOStwcStBYTJZOVp1cFpFenBnR1dwVXAyZnYyTVJqRXJ5enVKTGZCaFhUcXNSMm0yUVhIOXBLVE44bk5wSndxUzlhQUowenhOVW9wcXJCWW1OdGN1VlFhSDdpSU9KL2I5NkZIRkdIY1g5WUd4cDNpdVRBamVEWXRidWFuc1ciLCJtYWMiOiIyNzYyOWNiYjdhYmMxODQzM2VjZWFlYTc0MDY2YTIwOTI2ODY1YzlhMzYxZWFjYTc1ZGNkMjljZjMyNTNhODAwIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6Ik5xdHFtZW1Lalphd3JpKzd2SmRPWmc9PSIsInZhbHVlIjoicGQzVm1FQnFBUHk4a2pzTEgvem42Z3lEOXRreVV2R1NSTTlnb0pnZU82YVNaYU1xaEU1Uldab0ZIbUZkZURvR3NsZUhXbEh4WXYxSFlXNTYwclVCRnh4a2doZDZOdU1BdUVrOTcvcVlndldBK1F0TG9DenlXVlQzWTcxcnR6T1oiLCJtYWMiOiIzNWI1YzA3YjA4YWFjOTI0OWNlNTNjYmU3NzEwZDU4MGJmNWM0MWZiODVmM2ViNTM0ZDg1OThjMTQ0ODQ4NzM2IiwidGFnIjoiIn0%3D"
                                },
                            };

                            $.ajax(settings).done(function (response) {

                               $('.appendnoofsale').empty();
                                $('.appendnoofsale').append(response);
                                // console.log(response);
                            });


                        });                $(document).on('change', '.dashfilter1', function () {
                            var selection = $(this).find('option:selected');
                            var id = selection.data('id');
                            var date = $(this).val();
                            var settings = {
                                "url": "https://erp.print247.us/admin/saletable?date=" + date + "&userid=" + id+"&sale=3",
                                "method": "GET",
                                "timeout": 0,
                                "headers": {
                                    "Cookie": "XSRF-TOKEN=eyJpdiI6Ii9vV3Bra0l1cXpqVSt0a1ZpNWtjSVE9PSIsInZhbHVlIjoiT1YyOStwcStBYTJZOVp1cFpFenBnR1dwVXAyZnYyTVJqRXJ5enVKTGZCaFhUcXNSMm0yUVhIOXBLVE44bk5wSndxUzlhQUowenhOVW9wcXJCWW1OdGN1VlFhSDdpSU9KL2I5NkZIRkdIY1g5WUd4cDNpdVRBamVEWXRidWFuc1ciLCJtYWMiOiIyNzYyOWNiYjdhYmMxODQzM2VjZWFlYTc0MDY2YTIwOTI2ODY1YzlhMzYxZWFjYTc1ZGNkMjljZjMyNTNhODAwIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6Ik5xdHFtZW1Lalphd3JpKzd2SmRPWmc9PSIsInZhbHVlIjoicGQzVm1FQnFBUHk4a2pzTEgvem42Z3lEOXRreVV2R1NSTTlnb0pnZU82YVNaYU1xaEU1Uldab0ZIbUZkZURvR3NsZUhXbEh4WXYxSFlXNTYwclVCRnh4a2doZDZOdU1BdUVrOTcvcVlndldBK1F0TG9DenlXVlQzWTcxcnR6T1oiLCJtYWMiOiIzNWI1YzA3YjA4YWFjOTI0OWNlNTNjYmU3NzEwZDU4MGJmNWM0MWZiODVmM2ViNTM0ZDg1OThjMTQ0ODQ4NzM2IiwidGFnIjoiIn0%3D"
                                },
                            };

                            $.ajax(settings).done(function (response) {

                               $('.appendnoofsale1').empty();
                                $('.appendnoofsale1').append(response);
                                // console.log(response);
                            });


                        });

                    } );


                    $(document).on('click','.maincol',function (){
                        var data=$(this).data('id');
                        $("#opentab").val(data);
                     $('.collapse').removeClass('in');




                    });
                </script>




                <script>
                    $(document).on('change','.status',function (){
                     var status = $(this).val();
                        var selection = $(this).find('option:selected');
                        var id = selection.data('id');
                        var userid="{{$user->id}}";
                        var opentab=$("#opentab").val();

                        console.log(status,id,userid);
                        var settings = {
                            "url": "https://erp.print247.us/admin/changestatusemployeeajax?id="+id+"&user_id="+userid+"&status="+status+"&opentab="+opentab,
                            "method": "GET",
                            "timeout": 0,
                            "headers": {
                                "Cookie": "XSRF-TOKEN=eyJpdiI6Imt0MzlvVndpT1FLdWdLWU05Nm9NNFE9PSIsInZhbHVlIjoiZmxPYTR1K1RMaW9FdUhFRE1Oc0YvM1c5czBPSHFhekQ4cEhZN0FDZllTeVJvemRHZWd3b0JjQUF6ZjBEUE9lMk83aXZHQkJWN0wxcTlrbFlhaHUzT0pkNWxFQTIrVUMzNk1uSm5rMEFUTUtCYlJZK0hUY0hjVjZuM0RVc1pMalkiLCJtYWMiOiIxNjhhZWRkZTU2ZmI5OGNlZjIyNTA3YTlhZWI5Njk3MWMyYTNmZDQ1M2I1YWJhNTdkM2ZkMzc1ZmE3NjRhMWZkIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6IjV1cUExbkEzcy9iYzltRncxa0hER3c9PSIsInZhbHVlIjoiTWpXdXp5Nld4ZUowWVhGSytKaGJWMkU2K05VdmV2b1EwWnl1TzNLYUQwOWRUVTkwa2t0NFJNV0V3SzVwdERRMlBXYXRQa3lQK3FlcVZYREJPRGxqM29YRmtFTnRCOVJmYUJtQU1nN3J4MDBYVVhlUE1ZOUx3SVlWdk1UOXNFaWUiLCJtYWMiOiJlYzllYzljMDZkY2I0ZTFkMjIyYWFkYzQ4ZDlhNmEyODY1ZThhZDU1ZDMwYmUwNGVkNDVlMmM0M2VkZDVmYWQzIiwidGFnIjoiIn0%3D"
                            },
                        };

                        $.ajax(settings).done(function (response) {
                            $('.appendexhibition').empty();
                            $('.appendexhibition').append(response);
                            var opentab=$("#opentab").val();
                            $("#collapse"+opentab).addClass("in");

                        });


                        // alert('ok');
                    });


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


                    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
                    <script>

                        // Enable pusher logging - don't include this in production
                        Pusher.logToConsole = true;

                        var pusher = new Pusher('c5c02d57e64395e53e03', {
                            cluster: 'ap2'
                        });

                        var channel = pusher.subscribe('print247');
                        channel.bind('exhibition-update', function(data) {
                            // alert('as');
                            console.log(data);

                            var id = data.message[0];        // ID: 929
                            var user_id = data.message[1];   // User ID: 12
                            var status = data.message[2];    // Status: 2
                            var opentab = data.message[3];
                            // $("#opentab").val(opentab);
                            var settings = {
                                "url": "https://erp.print247.us/admin/changestatusemployeeajax?id="+id+"&user_id="+user_id+"&status="+status,
                                "method": "GET",
                                "timeout": 0,
                                "headers": {
                                    "Cookie": "XSRF-TOKEN=eyJpdiI6Imt0MzlvVndpT1FLdWdLWU05Nm9NNFE9PSIsInZhbHVlIjoiZmxPYTR1K1RMaW9FdUhFRE1Oc0YvM1c5czBPSHFhekQ4cEhZN0FDZllTeVJvemRHZWd3b0JjQUF6ZjBEUE9lMk83aXZHQkJWN0wxcTlrbFlhaHUzT0pkNWxFQTIrVUMzNk1uSm5rMEFUTUtCYlJZK0hUY0hjVjZuM0RVc1pMalkiLCJtYWMiOiIxNjhhZWRkZTU2ZmI5OGNlZjIyNTA3YTlhZWI5Njk3MWMyYTNmZDQ1M2I1YWJhNTdkM2ZkMzc1ZmE3NjRhMWZkIiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6IjV1cUExbkEzcy9iYzltRncxa0hER3c9PSIsInZhbHVlIjoiTWpXdXp5Nld4ZUowWVhGSytKaGJWMkU2K05VdmV2b1EwWnl1TzNLYUQwOWRUVTkwa2t0NFJNV0V3SzVwdERRMlBXYXRQa3lQK3FlcVZYREJPRGxqM29YRmtFTnRCOVJmYUJtQU1nN3J4MDBYVVhlUE1ZOUx3SVlWdk1UOXNFaWUiLCJtYWMiOiJlYzllYzljMDZkY2I0ZTFkMjIyYWFkYzQ4ZDlhNmEyODY1ZThhZDU1ZDMwYmUwNGVkNDVlMmM0M2VkZDVmYWQzIiwidGFnIjoiIn0%3D"
                                },
                            };

                            $.ajax(settings).done(function (response) {
                                $('.appendexhibition').empty();
                                $('.appendexhibition').append(response);
                                var opentab=$("#opentab").val();
                                $("#collapse"+opentab).addClass("in");

                            });

                        });
                    </script>


            @stop





