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
            <div class="col-md-6 tab-title">
                <p class="page-title">
                    <i class="voyager-people"></i>Exhibitions
                </p>
            </div>
            <div class="col-md-6 tab-title">
                <div class="search">
                    <input type="text" name="query" placeholder="Search">
                </div>
                <div class="bell" style="width: 30%;text-align: right;padding-right: 32px;">
                    <i class="voyager-bell"></i>
                </div>
                <div class="add_btn">
                    <a href="{{url('admin/exhibitions/create')}}" class="btn btn-success btn-add-new">
                        <i class="voyager-plus"></i> <span>Add Exhibition</span>
                    </a>
                </div>
            </div>
        </div>
        <hr>

    </div>
@stop

@section('content')
    <?php
    $images = ['https://erp.print247.us/storage/users/May2023/ZTWQ8L3Oyq0HV0SKPIyt.jpg', 'https://erp.print247.us/storage/users/July2023/blkVI4BBijL8I44VOhrT.jpg', 'https://erp.print247.us/storage/users/July2023/h3PJPCjWWYWCSPMEghKo.png', 'https://erp.print247.us/storage/users/May2023/1bB5uTw86gJKFZvfzwVm.jpg'];
//
    $users = [
        (object)['id'=>1,'name'=>'Sophia Robert','image'=>'https://erp.print247.us/storage/users/May2023/jCq4AGT4nOudlAEBMHR1.png'],
        (object)['id'=>2,'name'=>'Sarah Paul','image'=>'https://erp.print247.us/storage/users/May2023/BOYu2WuAiqaLf6tfmQ0I.png'],
        (object)['id'=>3,'name'=>'Logan Blake','image'=>'https://erp.print247.us/storage/users/May2023/fNKvetWHMCZM7peZamoB.jpg'],
        (object)['id'=>4,'name'=>'Mike Williams','image'=>'https://erp.print247.us/storage/users/May2023/W3DifHr1LNIo50UUeACS.jpg'],
        (object)['id'=>5,'name'=>'Paul Smith','image'=>'https://erp.print247.us/storage/users/July2023/h3PJPCjWWYWCSPMEghKo.png']
    ];
    $lists = [
        (object)['status'=>'in_process','user_id'=>1],
        (object)['status'=>'on_hold','user_id'=>2],
        (object)['status'=>'close','user_id'=>3],
        (object)['status'=>'in_process','user_id'=>4],
        (object)['status'=>'on_hold','user_id'=>5],
    ];
    $status = [
        'in_process'=>'In-Process',
        'on_hold'=>'On Hold',
        'close'=>'Close',
    ];
    $colors = ['in_process'=>['color'=>'#00A45F','background'=>'#E2F4DB'],'on_hold'=>['color'=>'#E69B08','background'=>'#FBF1DC'],'close'=>['color'=>'#FC2222','background'=>'#ffd4d4']];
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
                            <ul class="dropdown-menu">
                                @foreach($users as $user)
                                    <li>
                                        <a href="#" style="display: flex;align-items: center">
                                            <img src="{{$user->image}}" alt="Action" class="dropdown-menu-icon">
                                            {{$user->name}}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    </div>
                    <div class="counter" style="height: 52px;background-color: white;border-radius: 0px 0px 19px 19px;padding-top: 5px;"><h3 style="margin-top: 7px;font-weight: bold">30</h3></div>
                </div>
                <div class="srp" style="width: 87.5%; display: flex;overflow-x: scroll">
                    @foreach([1,2] as $a)
                        @foreach($users as $user)
                        <div class="srp-user" style="min-width: 160px;border-right: 1px solid black;padding: 15px">
                            <h4 style="font-weight: revert">{{$user->name}}</h4>
                            <h2 style="font-weight: bold;margin: 0px">08</h2>
                            <p>Total</p>
                        </div>
                        @endforeach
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
        <div class="row exhibition-list">

            <div class="">
                <table id="example" class="table" style="color: black">
                    <thead style="background-color: #F5F5FA">
                    <tr>
                        <th>
                            Customer Name
                        </th>
                        <th>
                            Phone No.
                        </th>
                        <th>
                            Assign
                        </th>
                        <th>
                            Assign Date
                        </th>
                        <th>
                            Status
                        </th>
                        <th>
                            Last Follow Up
                        </th>
                        <th>
                            Comment
                        </th>

                    </tr>
                    </thead>
                    <tbody style="background-color: white">
                    @foreach($lists as $list)
                        <tr>
                            <td>
                                <div style="display: flex;align-items: center">
                                    <div style="margin-right: 10px">
                                        <img src="{{$images[3]}}" alt=""
                                             style="border-radius: 30px;width: 46px;height: 46px">
                                    </div>
                                    <div>
                                        <h4>John Vastola</h4>
                                        <h5>jvastola@kreatdaybotanicals.com</h5>
                                    </div>
                                </div>
                            </td>
                            <td>17133204773</td>
                            <td class="sale_user">
                                <li class="dropdown">
                                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
                                       aria-haspopup="true" aria-expanded="false">
                                        <img src="{{$images[3]}}" alt="User Icon" class="dropdown-menu-icon">
                                        <!-- Add your user image here -->
                                        Logan Blake<span class="caret"></span>
                                    </a>
                                    <ul class="dropdown-menu">
                                        @foreach($users as $user)
                                            <li>
                                                <a href="#" style="display: flex;align-items: center">
                                                    <img src="{{$user->image}}" alt="Action" class="dropdown-menu-icon">
                                                    {{$user->name}}
                                                    @if($user->id == $list->user_id)
                                                        <span style="margin-left: 20px" class="fa fa-check"></span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            </td>
                            <td>2023-07-16</td>
                            <td class="status">
                                <li class="dropdown">
                                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
                                       aria-haspopup="true" aria-expanded="false" style="color: {{$colors[$list->status]['color']}};background-color: {{$colors[$list->status]['background']}} ">
                                        {{ucwords(str_replace('_','-',$list->status))}}<span class="caret"></span>
                                    </a>
                                    <ul class="dropdown-menu">
                                        @foreach($status as $key=>$value)
                                            <?php $bg = 'transparent';if($key == $list->status){$bg = $colors[$key]['background'];} ?>
                                            <li>
                                                <a href="#" style="display: flex;align-items: center;color: {{$colors[$key]['color']}};background-color: {{$bg}}">
                                                    {{$value}}
                                                    @if($key == $list->status)
                                                        <span style="float: right;margin-left: 20px" class="fa fa-check"></span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            </td>
                            <td>2023-05-05 </br> 22:03:22</td>
                            <td>___</td>
                        </tr>

                    @endforeach
                    </tbody>
                </table>
            </div>


        </div>
    </div>
@stop


