@extends('voyager::master')

@php  @$jobcardss=App\Models\UsCustomerOrder::first(); @endphp
@can('browse',@$jobcardss)

@section('page_header')
    <style>
        /*.tooltip {*/
        /*    position: relative;*/
        /*    display: inline-block;*/
        /*    border-bottom: 1px dotted black;*/
        /*}*/
        :checked + label a:before {
            content: "✓";
            /*background-color: green;*/

            font-size: 220%;
            transform: scale(2);
            position: absolute;
            z-index: 1;
            margin-left: 57px;
            margin-top: 35px;
        }

        .tooltiptext {
            visibility: hidden;
            width: 120px;
            background-color: black;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px 0;

            /* Position the tooltip */
            position: absolute;
            z-index: 1;
        }

        .toolmain:hover .tooltiptext {
            visibility: visible;
        }

        .color{
            color: red;
        }
        output {
            width: 100%;
            height: 34px;
            padding: 6px 12px;
            border: 1px solid;
            border-radius: 4px;}
        label{
            color: black;
        }
        .chk{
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
        .btn_set{
            margin-top: 25%;
            font-size: 12px;
            padding: 6px 7px 6px 7px;
        }
        #errmsg
        {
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
        .qtyss{
            color: green;
        }
        .font-weight-bold {
            font-weight: 500 !important;
            display: block;
            /* font-size: 14px; */
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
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
        }.pms_input{
             width: 75%;
             display: inline;
             height: 28px;
             border-radius: 5px;
         }
        .pms_chk{
            width: 12%;
            display: inline;
        }
        .select2-container--default .select2-results__option[aria-disabled=true] {
            color: white;
            background-color: #ccc;
        }.table {
             width: 100%;
             max-width: 100%;
             margin-bottom: 0px;
         }.row {
              margin-right: 0px;
              margin-left: 0px;
          }.row>[class*=col-] {
               margin-bottom: 0px;
           }
        .image-container {
            position: relative;
        }

        .tick-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 1;
        }
        .limain{

            margin: 34px;
            list-style-type: none;
            display: flex;
            margin-left:0px ;
        }
        img{
            margin-left: 7px;
        }
    </style>
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                    <p class="page-title">
                        <i class="voyager-news"></i>
                            US Customer Order
                    </p>
                @if(Auth::user()->hasRole('director'))

@else
                <a href="" class="btn btn-success" id="ok" data-toggle="modal"
                   data-target="#create_us_customer" >
                    <i class="voyager"></i>  <span>Create US Customer Order</span>
                </a>
                @endif
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>


        {{--@include('voyager::partials.bulk-delete')--}}

        {{--<a href="" class="btn btn-primary">--}}
        {{--<i class="voyager-list"></i> <span>{{ __('voyager::bread.order') }}</span>--}}
        {{--</a>--}}

        {{--@include('voyager::multilingual.language-selector')--}}
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
{{--        @dd('s');--}}
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">


                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th style="width: 85px;">
                                        Order No
                                    </th>
                                    <th>
                                        Job Name
                                    </th>
                                    <th>
                                        Company Name
                                    </th>



                                    <th>
                                        Sale Representative
                                    </th>
                                    <th>
                                        Order Date
                                    </th>
                                    <th>
                                        Expected Delivery Date
                                    </th>

                                    <th>
                                       Type
                                    </th>
                                    <th>
                                        Status
                                    </th>
                                    <th>
                                        Status
                                    </th>

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($order_takings)>0)
                                    @foreach($order_takings as $order_taking)

{{--@dd($order_taking->new_status);--}}


                                        <tr id="myTable">

                                            <td>

                                                <p style="font-weight: bold">{{sprintf('%04d',@$order_taking->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$order_taking->job_date))}}</p>
                                            </td>




                                            <td>
{{--                                                @dd($order_taking->order_takingDetail);--}}
                                                @foreach($order_taking->order_takingDetail as $key=>$order_detail)
                                                    @if($key < 2)
                                                    {{($order_detail->job_name)}}
                                                    @endif
                                                @endforeach
                                                    @if(count($order_taking->order_takingDetail) > 1)
                                                        etc...
                                                    @endif

                                            </td>
                                            <td>

                                                {{@$order_taking->customer->company_name}}
                                            </td>


                                            <td>
                                                {{@$order_taking->sale_represent->representative_name}}
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$order_taking->job_date))}}</span>
                                            </td>
                                            <td>
                                               <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$order_taking->expected_delivery_date))}}</span>
                                            </td>

                                            <td>
                                                @if($order_taking->type == 1)
                                                    <span class="font-weight-bold text-danger">{{'Mylor Bag'}}</span>
                                                @else
                                                    <span class="font-weight-bold text-success">{{'Folding Carton'}}</span>

                                                @endif
                                            </td>

                                            <td>
                                                @if($order_taking->new_status == 0)
                                               <span class="font-weight-bold text-danger">{{'Pending'}}</span>
                                                @elseif($order_taking->new_status == 1)
                                                    <span class="font-weight-bold text-danger">{{'Send for Production'}}</span>
                                                @elseif($order_taking->new_status == 2)
                                                    <span class="font-weight-bold text-success">{{'Approved'}}</span>
                                                @elseif($order_taking->new_status == 3 )
                                                    <span class="font-weight-bold text-success">{{'Invoice Post'}}</span>
                                                @elseif($order_taking->new_status == 4 )
                                                    <span class="font-weight-bold text-success">{{'Complete Order'}}</span>

                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $status2=implode(" / ",($order_taking->new_status2));
                                                      $data=strpos($status2, "Pending");
                                                 @endphp
                                                @if(count($order_taking->new_status2)>0)
                                                @if($data==true)
                                                    <div  class="toolmain" >Partiallly Pending
                                                    <span class="tooltiptext">{{$status2}}</span>
                                                </div>
                                                @endif
                                                @if($data==false)
                                                    Ready for Order
                                                @endif
                                                @if($data==false)

                                                @if($order_taking->new_status == 1)
                                                    Order Send
                                                @endif
                                                @endif
                                                @endif


                                            </td>




                                            <td class="no-sort no-click text-right" id="bread-actions">



                                                <div class="dropdown">
                                                    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                                                        <span class="caret"></span></button>
                                                    @if($order_taking->type==5)
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a href='{{url("admin/us-customer-order/".$order_taking->id)}}' style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-eye"></i> <span>View Order</span>
                                                            </a>
                                                        </li>
                                                        <li>
{{--                                                            @if($order_taking->new_status==0)--}}
                                                                @if(count($order_taking->new_status2)>0)
                                                                    @if($data==true)

                                                                        <a {{--href='{{url("admin/us-customer-order/{$order_taking->id}/share_on_whatsapp")}}'--}} data-toggle="modal"
                                                                           data-target="#send_to_production" data-id="{{$order_taking->id}}"  style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                                                            <i class="fa-solid fa-share-from-square"></i><span>Send to Production</span>
                                                                        </a>
                                                                    @endif
                                                                @endif
{{--                                                            @endif--}}

                                                        </li>

                                                    </ul>
                                                    @else
                                                        <ul class="dropdown-menu">
                                                            <li>

                                                                <a href='{{url("admin/us-customer-order/".$order_taking->id)}}' style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>View Order</span>
                                                                </a>
                                                            </li>
                                                            <li>

                                                                @php

                                                                    $refid=sprintf('%04d',@$order_taking->ref_order_id)."-".date("Y-m", strtotime(@$order_taking->job_date));
                                                                    $user=Auth::user()->uuid;

                                                                @endphp
                                                                <a href='{{url("admin/chat?id=".$refid."&send=",$user)}}' style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>View Chat</span>
                                                                </a>
                                                            </li>



                                                            <li>
                                                                @if(Auth::user()->hasRole('director'))

                                                                @else

                                                                    {{--                                                            @if(@$order_taking->order_quotation->status == 1 && @$order_taking->order_quotation->approve_by_cus == 0 && $order_taking->quotation_status == 1)--}}
                                                                    @if(@$order_taking->order_quotation->approve_by_cus == 0)
                                                                        <a href='{{url("admin/us-customer-order/{$order_taking->id}/edit")}}' style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                                                                            <i class="voyager-edit"></i> <span>Edit Order Form</span>
                                                                        </a>
                                                                    @endif
                                                                @endif

                                                            </li>

                                                            <li>
                                                                @if(Auth::user()->hasRole('director'))

                                                                @else
                                                                    @if($order_taking->new_status==2)

                                                                        <a {{--href='{{url("admin/us-customer-order/{$order_taking->id}/share_on_whatsapp")}}'--}} data-toggle="modal"
                                                                           data-target="#closeform" data-id="{{$order_taking->id}}" data-numbers="{{$numbers}}" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                                                            <i class="fa-solid fa-share-from-square"></i><span>Share On Whatsapp</span>
                                                                        </a>
                                                                    @endif
                                                                @endif

                                                            </li>
                                                            <li>
                                                                @if(Auth::user()->hasRole('admin'))
                                                                    <a href='{{url("admin/us-customer-order/{$order_taking->id}/download_pdf")}}' target="_blank" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                                                        <i class="fa-solid fa-download"></i><span>Download PDF</span>
                                                                    </a>
                                                                @endif
                                                            </li>
                                                            <li>
                                                                @if(Auth::user()->hasRole('director'))

                                                                @else
                                                                    @if(Auth::user()->hasRole('admin'))

                                                                        @if($order_taking->quotation_status == 0 || @$order_taking->order_quotation->approve_by_cus == 0)
                                                                            <a href="" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f9212a;font-size: 12px;" id="ok" data-toggle="modal"
                                                                               data-target="#del" data-id="{{$order_taking->id}}" data-ref_no="{{sprintf('%04d',@$order_taking->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$order_taking->job_date))}}" >
                                                                                <i class="voyager-trash"></i>  <span>Delete </span>
                                                                            </a>
                                                                        @endif
                                                                    @endif
                                                                @endif

                                                            </li>
                                                            <li>
                                                                @if($order_taking->new_status==0)

                                                                    <a href='{{url("admin/send_for_approval/{$order_taking->id}")}}' style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                                                                        <span>Send for Approvqal</span>
                                                                    </a>
                                                                @endif

                                                            </li>
                                                        </ul>
                                                    @endif
                                                </div>



                                            </td>
                                        </tr>


                                    @endforeach
                                @endif
                                </tbody>
                            </table>
                        </div>

                        <div class="modal fade" id="closeform" style="display: none;">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  .

                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-12" style="margin-bottom: 4px"><h4 class="text-center">SHARE PDF ON WHATSPP</h4></div>
                                        </div>
                                        <form action="{{url('admin/us-customer-order/share_on_whatsapp/share')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="order_id" name="order_id" value="">
                                            <div class="row">
                                                <div class="col-md-12 number">

                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="Send Email" class="btn btn-primary">
                                            </div>
                                        </form>
                                    </div>

                                </div>
                                <!-- /.modal-content -->
                            </div>
                            <!-- /.modal-dialog -->
                        </div>
                        <div class="modal fade" id="send_to_production" style="display: none;">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  .

                                        </h4>
                                    </div>
                                    <div class="modal-body">

                                        <form action="{{url("admin/send_for_production/{$order_taking->id}")}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="order_id" name="order_id" value="">
                                            <input type="hidden" id="imageid" required name="imageid" value="1">
                                            <div class="image-container">
                                                <ul style="display: flex">
                                                    <li class="limain">
                                                        <input type="radio" checked name="image" data-id="1"  class="imgclass">
                                                        <img  class="imgclassmain"  data-id="1" src="/images/pakistan.png" width="120px" height="100px" >
                                                    </li>

                                                    <li class="limain">
                                                <input type="radio" name="image" data-id="2" class="imgclass">
                                                <img class="imgclassmain" data-id="2" src="/images/china.png" width="120px" height="100px" >
                                                    </li>
                                                    <li class="limain">
                                                <input type="radio" name="image" data-id="3" class="imgclass">
                                                <img class="imgclassmain"  data-id="3"  src="/images/usa.png" width="120px" height="100px">
                                                    </li>
                                                </ul>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="Send For Production" class="btn btn-primary">
                                            </div>
                                        </form>
                                    </div>

                                </div>
                                <!-- /.modal-content -->
                            </div>
                            <!-- /.modal-dialog -->
                        </div>

                        <div class="modal fade" id="del" style="display: none;">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Send This Bill For Approval.

                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <form action="{{url('admin/us-customer-order/destroy')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('delete')}}
                                            <input type="hidden" id="order_id" name="order_taking_id" value="">
                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="yes Delete it." class="btn btn-danger">
                                            </div>
                                        </form>
                                    </div>

                                </div>
                                <!-- /.modal-content -->
                            </div>
                            <!-- /.modal-dialog -->
                        </div>
                        <div class="modal fade" id="create_us_customer" style="display: none;">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-body">
                                        <form action="{{url('admin/us-customer-order/create_order')}}" method="post" enctype="multipart/form-data">
                                            {{ csrf_field() }}
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  Please Click Any Image
                                        </h4>

{{--                                                {{method_field('patch')}}--}}

<br>
                                                <div class="row">
                                            <div class="check_img">




                                                <div class="col-md-6">

                                                        <input type="radio" style="display: none" class="input_img direction" name="img" value="{{'1'}}" id="cb1" />
                                                        <label  for="cb1"><img src="{{asset('images/bag.jpg')}}" /></label>
                                                    <h3>Mylar Bag</h3>

                                                </div>
                                                <div class="col-md-6">

                                                        <input type="radio" style="display: none" class="input_img" name="img" value="{{'2'}}" id="cb2" />
                                                        <label  for="cb2"><img src="{{asset('images/folder.jpg')}}" /></label>
                                                    <h3>Folding Carton</h3>
                                                </div>


                                            </div>
                                        </div>
                                    </div>

                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                    <input type="submit" id="save" name="close" value="Submit" class="btn btn-danger">
                                            </div>
                                        </form>
                                    </div>

                                </div>
                                <!-- /.modal-content -->
                            </div>
                            <!-- /.modal-dialog -->
                        </div>


                        <div class="modal fade" id="proforma_invoice" style="display: none;">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Send This Bill For Approval.

                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-12" style="margin-bottom: 4px"><h4 class="text-center">SEND PROFORMA INVOICE</h4></div>
                                        </div>
                                        <form action="{{url('admin/crm-proforma_invoice/send')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="bill_id" name="quotation_id" value="">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Customer Emial Address</label>
                                                    <input type="email" class="form-control" required id="customer_email" name="email">
                                                </div>

                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Cc</label>
                                                    <input type="email" class="form-control" required id="email" name="email_cc">
                                                </div>

                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Bcc</label>
                                                    <input type="email" class="form-control" required value="ceo@biotechprint.com"  name="email_bcc">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="Send Email" class="btn btn-primary">
                                            </div>
                                        </form>
                                    </div>

                                </div>
                                <!-- /.modal-content -->
                            </div>
                            <!-- /.modal-dialog -->
                        </div>

                        <div class="modal fade" id="approve_by_customer" style="display: none;">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Send This Bill For Approval.

                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <form action="{{url('admin/crm-quotations/approve_by_customer')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="quotation_id" name="quotation_id" value="">

                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="Yes I'm Sure" class="btn btn-primary">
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

@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>

        $('.imgclassmain').click(function(){
            var img=$(this).data('id');
alert(img);
            // $('.tick-overlay').css('opacity', 0);

            // Show the tick overlay for the clicked image
            var dataId = $(this).data('id');
            $(this).closest('li').find('.imgclass').prop("checked", true);
          // $('.imgclass').prop("checked", true);
            // $(this).closest('li').find('imgclass').attr('checked', 'checked');
 $('#imageid').val(img);

        });




        $('#closeform').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var numbers = button.data('numbers'); // Extract info from data-* attributes





            var modal = $(this);
            modal.find('.modal-title').text('Share this PDF on WhatApp ');
            modal.find('.modal-body #order_id').val(id);
            // console.log(numbers)
            $('.number').empty();
            $.each( numbers, function( index, value ){
                console.log(value)
                $('.number').append(`<div class="checkbox">`+
                    `<label><input type="checkbox" checked name="contact_id[]" value="${value.number.mobile_no}">${value.number.contact_name}</label>`+
                    `</div>`);
            });

            // modal.find('.modal-body #numbers').val(numbers);
        });      $('#send_to_production').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes





            var modal = $(this);
            modal.find('.modal-title').text('Send for Production');
            modal.find('.modal-body #order_id').val(id);
            // console.log(numbers)


            // modal.find('.modal-body #numbers').val(numbers);
        });
        $('#del').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes






            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order ' + ref_no +'');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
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
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no +' For Approval');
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
            modal.find('.modal-title').text('Are you sure This '+title +' ' + ref_no +' is approved by customer?');
            modal.find('.modal-body #quotation_id').val(quotation_id);
          });
        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
        $(document).ready(function() {
            $('#create_us_customer').click(function () {
                $('#myModal').modal('show');
            });})
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                "order": false,
                "pageLength": 100
//                "order": [[ 3, "desc" ]]
            } );
        } );
    </script>
    <script>
        $(document).ready(function(){
            $("#myInput").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });
            jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });

    </script>


@stop
