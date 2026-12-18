@extends('voyager::master')

@php  $lfExp=App\Models\GeneralExpense::first();   if ($lfExp == null){
          $lfExp = App\Models\ExpenseHead::first();;
      } @endphp
@can('add',$lfExp)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .popover-title {
            text-align: center;
        }

        .custom-popover li {
            border: none!important;
            text-align: center;
        }

        .custom-popover li {
            border-bottom: 1px solid #ccc!important;
        }

        /*.custom-popover li:last-child {*/
        /*    border-top: 1px solid #ccc!important;*/
        /*}*/
        .color{
            color: red;
        }

        .main {
            position: relative;
            max-width: 525px;
            margin: 0 auto;
        }

        .main img {vertical-align: middle;}
        * {
            box-sizing: border-box;
        }
        .main .content {
            position: absolute;
            bottom: 0;
            background: rgb(0, 0, 0); /* Fallback color */
            background: rgba(255, 255, 255, 0.8); /* Black background with 0.5 opacity */
            color: #000000;
            width: 100%;
            padding: 20px;
        }
        .content {
            min-height: 40px;
        }
    </style>
@stop



@section('page_header')
    <div class="row">
        <div class="col-md-6">

            <p class="page-title">
                <i class=""></i>
                Add New General  Expense
            </p>
        </div>
        <div class="col-md-6">
            @if ($message = Session::get('info'))
                <div class="alert alert-success alert-block" style="opacity: 0.7">
                    <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                    <strong>{{ $message }}</strong>
                </div>
            @endif
        </div>
    </div>
    {{--{{date('d-M-Y')}}--}}
    <div class="col-md-12">
        <div class="btn-toolbar">
            @if(count($in)==0)
                <button type="button" disabled class="btn btn-danger pull-right" data-toggle="modal"
                        data-target="#closeform" >
                    <i class="voyager-sun"></i> <span>Submit Form</span>
                </button>
            @else
                <button type="button" class="btn btn-danger pull-right" data-toggle="modal"
                        data-target="#closeform" >
                    <i class="voyager-sun"></i> <span>Submit Form</span>
                </button>
            @endif
            <a href="{{url('admin/general-expenses')}}" class="btn pull-right btn-success">Return Back</a>

        </div>

        <div class="modal fade" id="closeform" style="display: none;">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Submit {{date('d-M-Y')}} form.<br>
                            Once Submited you'll no more able to change any thing.

                        </h4>
                    </div>
                    <div class="modal-body">
                        <form action="{{url('admin/general-expenses/'.$exp_id.'/edit_close_form')}}" method="post" enctype="multipart/form-data">
                            {{csrf_field()}}
                            {{method_field('post')}}
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label style="font-weight: bold">Remarks</label>
                                        <textarea class="form-control" name="remarks" rows="5" required></textarea>
                                    </div>
                                </div>

                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Yes I'm Sure!</button>
                            </div>
                        </form>
                    </div>

                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>
    </div>
@stop

@section('content')
    <style>

        element.style {
        }
        .voyager input[type=file]:active, .voyager input[type=file]:hover {
            background: #fcfcfc;
        }
        .voyager input[type=file] {
            padding: 0px;
            background: #fff;
            border-radius: 4px;
            border: 0px solid #f1f1f1;
            outline: 0;
            cursor: pointer;
            line-height: 16px;
            color: #aaa;
            font-weight: 500;
            font-size: 12px;
            transition: all .3s ease-in-out;
        }


        #myImg {
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        #myImg:hover {opacity: 0.7;}
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* The Modal (background) */

    </style>
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">


                <div class="panel panel-bordered">
                    <form action="{{url('admin/general-expenses')}}" method="POST" id="myform" enctype="multipart/form-data">
                        {{--<div class="col-md-3">--}}
                        {{--<div style="width: 60%;height: 179px;    padding-top: 12px;">--}}
                        {{--<img style="width: 88%;height: 150px;border-radius: 5px;" class="img-fluid" id="target" />--}}
                        {{--</div>--}}

                        {{--<input type="file" class="file" id="select_image" accept="image/jpeg,image/jpg" name="image" onchange="putImage1()" />--}}
                        {{--</div>--}}
                        <div class="col-md-9">
                            {{ csrf_field() }}
                            <div class="panel-body">




                                <legend class="" style="">Add Expense Info</legend>
                                {{--<div class="row">--}}





                                <div class="col-md-6 " style="border-top: 0px " >
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Expense Voucher #:<span class="color">*</span></label>

                                        <h4>GE-{{sprintf('%03d',$exp_id)}}</h4>

                                        <input type="hidden" name="liberty_factory_exp_id" value="{{$exp_id}}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Date:<span class="color">*</span></label>
                                        <input id="today" type="date" class="form-control" readonly name="lfp_date">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Expense Acccount:<span class="color">*</span></label>
                                        <input type="text" id="account" required class="form-control" name="account" placeholder="Enter Payments Details">
                                    </div>
                                </div>

                                <div class="col-md-9" style="padding-left: 0px;">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Expense Head<span class="color">*</span></label>
                                        <select class="form-control select2 expense_head" id="expense_head" name="expense_head">
                                            <option readonly value="">Select One</option>
                                            @foreach($expense_heads as $expese_head)
                                                <option value="{{$expese_head->account}}">{{$expese_head->expense_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <table class="table table-hover" id="myTable">
                                    <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Date</th>
                                        <th width="40%;">Narrations</th>
                                        <td></td>
                                        <th width="15%;">Add Amount</th>
                                        <th>Attachment</th>
                                        <th>Add</th>
                                    </tr>
                                    </thead>
                                    <tbody id="acc_table">
                                    <tr>
                                             <td><h4>GE-{{sprintf('%03d',$exp_id)}}-{{sprintf('%02d',$detailid)}}</h4></td>
                                             <td><input type="date" name="date[]" required class="form-control"></td>
                                        <td >

                                            <div class="form-group" >
                                                {{--                                                <label class="font-weight-bold" for="name">Narrations:<span class="color">*</span></label>--}}
                                                <input type="text" required class="form-control" name="lfe_narration[]" placeholder="Enter Item Name">
                                            </div>

                                        </td>
                                        <td style="text-align: right;">
                                            <div class="form-group" >
                                                {{--                                                <label class="font-weight-bold" for="name"><span class="color"></span></label>--}}
                                                <p style="font-weight: bold;margin-top: 12px;font-size: 15px;">USD.</p>
                                            </div>
                                        </td>


                                        <td >
                                            <div class="form-group" >
                                                {{--                                                <label class="font-weight-bold" for="name">Add Amount:<span class="color">*</span></label>--}}
                                                <input type="number" step="any" required class="form-control" name="lfe_amount[]" placeholder="0.00">
                                            </div>
                                        </td>
                                        <td >
                                            {{--<label class="font-weight-bold" for="name">Attachment<span class="color">*</span></label>--}}
                                            {{--                                            <p>Attachment</p>--}}
                                            <label  style="background-color: red; color: white; font-weight: bold; margin-top: 0px; " class="btn btn-default btn-file upload voyager-upload">
                                                Upload<input type="file"  id="filename" name="images[]" accept="image/*" class="filename"  onchange="example()" style="display: none">
                                            </label>
                                        </td>

                                        <td >
                                            <div class="form-group" >
                                                {{--                                                <p>Add</p>--}}
                                                <button id="addline" type="button" style="margin-top: 0px;" class="btn btn-info pull-right" ><span class="voyager-plus"></span></button>
                                            </div>

                                        </td>

                                    </tr>



                                    </tbody>
                                </table>


                            </div><!-- panel-body -->

                            {{--<div class="panel-footer">--}}
                            <button type="submit" id="submits" style="margin-left: 45%" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            {{--</div>--}}

                        </div>
                        <div class="col-md-3" style="text-align: center;font-weight: bold;margin-top: 6%;font-size: 17px;">



                            @if( count($in) > 1 )
                                Remaining Cash in Hand<p style="font-size: 25px;"> USD.&nbsp&nbsp{{(int)$balance - (int)$in[0]->total_in}}{{'.00'}}</p>
                                {{0}}{{'.00'}}
                            @else
                                Remaining Cash in Hand<p style="font-size: 25px;"> USD.&nbsp&nbsp{{@$balance}}{{'.00'}}</p>
                            @endif

                            Total Today Expenses<p style="font-size: 25px;color: red;">USD.&nbsp&nbsp
                                @if( count($in) < 1)
                                    {{0}}{{'.00'}}
                                @else
                                    @foreach($in as $ins)
                                        {{number_format(@$ins->total_in,2)}}
                                    @endforeach
                                @endif


                            </p>

                        </div>

                    </form>
                    {{--<form action="{{url('admin/liberty-factory-exps')}}" method="POST" enctype="multipart/form-data">--}}
                    {{--<div class="col-md-3" style="text-align: center;font-weight: bold;margin-top: 6%;font-size: 17px;">--}}



                    {{--@if( count($in) > 1 )--}}
                    {{--Remaining Cash in Hand<p style="font-size: 25px;"> USD.&nbsp&nbsp{{(int)$balance - (int)$in[0]->total_in}}{{'.00'}}</p>--}}
                    {{--{{0}}{{'.00'}}--}}
                    {{--@else--}}
                    {{--Remaining Cash in Hand<p style="font-size: 25px;"> USD.&nbsp&nbsp{{$balance}}{{'.00'}}</p>--}}
                    {{--@endif--}}

                    {{--Total Today Expenses<p style="font-size: 25px;color: red;">USD.&nbsp&nbsp--}}
                    {{--@if( count($in) < 1)--}}
                    {{--{{0}}{{'.00'}}--}}
                    {{--@else--}}
                    {{--@foreach($in as $ins)--}}
                    {{--{{$ins->total_in}}{{'.00'}}--}}
                    {{--@endforeach--}}
                    {{--@endif--}}


                    {{--</p>--}}

                    {{--</div>--}}
                    {{--<div class="col-md-6">--}}
                    {{--{{ csrf_field() }}--}}
                    {{--<div class="panel-body">--}}

                    {{--<legend class="" style="">Add Expense Info</legend>--}}
                    {{--<div class="row">--}}
                    {{--<div class="col-md-6">--}}
                    {{--<div class="form-group" >--}}
                    {{--<label class="font-weight-bold" for="name">Expense Voucher #:<span class="color">*</span></label>--}}

                    {{--<h4>LFE-{{sprintf('%03d',$exp_id)}}</h4>--}}

                    {{--<input type="hidden" name="liberty_factory_exp_id" value="{{$exp_id}}">--}}
                    {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="col-md-6">--}}
                    {{--<div class="form-group" >--}}
                    {{--<label class="font-weight-bold" for="name">Date:<span class="color">*</span></label>--}}
                    {{--<input id="today" type="date" class="form-control" readonly name="lfp_date">--}}
                    {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="col-md-8">--}}
                    {{--<div class="form-group" >--}}
                    {{--<label class="font-weight-bold" for="name">Narrations:<span class="color">*</span></label>--}}
                    {{--<input type="text" required class="form-control" name="lfe_narration" placeholder="Enter Payments Details">--}}
                    {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="col-md-1">--}}
                    {{--<div class="form-group" >--}}
                    {{--<label class="font-weight-bold" for="name"><span class="color"></span></label>--}}
                    {{--<p style="font-weight: bold;margin-top: 12px;font-size: 15px;">USD.</p>--}}
                    {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="col-md-3" style="padding-left: 0px;">--}}
                    {{--<div class="form-group" >--}}
                    {{--<label class="font-weight-bold" for="name">Add Amount:<span class="color">*</span></label>--}}
                    {{--<input type="number" required class="form-control" name="lfe_amount" placeholder="0.00">--}}
                    {{--</div>--}}
                    {{--</div>--}}


                    {{--</div>--}}


                    {{--</div><!-- panel-body -->--}}

                    {{--<div class="panel-footer">--}}
                    {{--<button type="submit" style="margin-left: 45%" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>--}}
                    {{--</div>--}}

                    {{--</div>--}}
                    {{--<div class="col-md-3">--}}
                    {{--<div style="width: 60%;height: 179px;    padding-top: 12px;">--}}
                    {{--<img style="width: 88%;height: 150px;border-radius: 5px;" class="img-fluid" id="target" />--}}
                    {{--</div>--}}

                    {{--<input type="file" class="file" accept="image/jpeg,image/jpg" id="select_image" name="image" onchange="putImage1()" />--}}
                    {{--</div>--}}
                    {{--</form>--}}
                    <div class="page-content browse container-fluid">
                        {{--@include('voyager::alerts')--}}
                        <div class="row" >
                            <div class="col-md-12">

                                <div class="panel panel-bordered">
                                    <div class="panel-body">

                                        <style>
                                            .dataTables_wrapper .dataTables_filter input{


                                            }
                                        </style>

                                        <div class="table-responsive">
                                            <table id="example" class="table table-hover"  >
                                                <thead>
                                                <tr>

                                                    <th>
                                                        <input type="checkbox" class="select_all">
                                                    </th>

                                                    <th>
                                                        Expense Voucher#
                                                    </th>
                                                    <th>
                                                        Expense Date
                                                    </th>
                                                    <th>
                                                        Account
                                                    </th>

                                                    <th>
                                                        Expense head
                                                    </th>
                                                    <th>
                                                        Narrations
                                                    </th>


                                                    <th>
                                                        Expense Amount
                                                    </th>

                                                    <th style="width: 110px">
                                                        Supporting Image
                                                    </th>


                                                    <th class="actions text-right" style="width: 13%;">{{ __('voyager::generic.actions') }}</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($general_detail)>0)
                                                    @foreach($general_detail as $general_details)
                                                        {{--{{dd($user)}}--}}
                                                        <tr id="myTable">

                                                            <td>
                                                                <input type="checkbox" name="row_id" id="checkbox" value="">
                                                            </td>

                                                            <td>
                                                                @php
                                                                    $id = (int) $general_details-> general_expense_id;

                                                                @endphp

                                                                <h4>GE-{{sprintf('%03d',$id)}}-{{sprintf('%02d',$general_details->id)}}</h4>
                                                            </td>
                                                            <td>{{date('m-d-Y',strtotime(@$general_details->date))}}</td>
                                                            <td>{{@$general_details->expense_id}}</td>
                                                            <td>{{@$general_details->expense_name}}</td>

                                                            <td>
                                                                {{@$general_details->narration}}
                                                            </td>



                                                            <td>
                                                                USD.&nbsp&nbsp{{number_format("$general_details->amount",2)}}
                                                            </td>

                                                            <td>

                                                                {{--<img id="myImg" src="{{asset('images/'.$general_details->image)}}" alt="Snow" style="width:30%;max-width: 40px;">--}}
                                                                {{--<button type="button" class="btn btn-info btn-lg" data-catid="{{$general_details->id}}" data-toggle="modal" data-target="#myModal1">Open Modal</button>--}}
                                                                <a href="#gardenImage" data-id="{{asset('images/'.$general_details->image)}}" detail="{{$general_details}}" class="openImageDialog thumbnail btn btn-info" style="width: 80%;text-decoration: none;padding: 5px 2px 5px 3px;font-size: 12px;" data-toggle="modal">
                                                                    View Document
                                                                </a>
                                                                <div class="modal fade" id="gardenImage" tabindex="-1" role="dialog" aria-labelledby="gardenImageLabel">
                                                                    <div class="modal-dialog modal-lg" role="document">
                                                                        <div class="modal-content" style="width: 70%;height: 500px;margin-left: 16%;">
                                                                            <div class="modal-body" style="text-align: -webkit-center;">


                                                                                <div class="main">
                                                                                    <img id="myImage" class="img-responsive lightense" src="" alt="" style="width: auto;height: 387px;">
                                                                                    <div class="content" style="font-size: 20px;" id="content">
                                                                                    </div>
                                                                                </div>

                                                                            </div>
                                                                            <div class="modal-footer">
                                                                                <button type="button" class="btn btn-danger center-block" data-dismiss="modal">close</button>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>


                                                            </td>



                                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                                <div class="btn-toolbar">
                                                                    <button dataid="{{$general_details->id}}" dataname="{{$general_details->narration}}" dataprice="{{$general_details->amount}}"  class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                        <i class="voyager-trash"></i> <span>Delete</span>
                                                                    </button>
                                                                    <div class="modal fade" id="myModal" role="dialog">
                                                                        <div class="modal-dialog">

                                                                            <!-- Modal content-->
                                                                            <div class="modal-content">
                                                                                <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                                    <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete Entry ?<br> <input style="border: none;background: none;color: black" type="text" readonly name="deleteid" id="name">
                                                                                        USD.  <input style="border: none;background: none;color: black" type="text" readonly name="deleteid" id="price"></h4>
                                                                                </div>
                                                                                <div class="modal-footer">

                                                                                    <form action="{{url('admin/general-expenses/destroy')}}" method="post">
                                                                                        {{csrf_field()}}
                                                                                        {{method_field('DELETE')}}
                                                                                        <input type="hidden" name="deleteid" id="deleteid">

                                                                                        <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Delete it!</button>
                                                                                        <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>

                                                                                    </form>
                                                                                </div>
                                                                            </div>

                                                                        </div>
                                                                    </div>
                                                                    <button type="button" class="btn btn-warning pull-right" data-toggle="modal" style="text-decoration: none; font-size: 12px;padding: 5px 7px"
                                                                            data-target="#edit" data-exp_id="{{$general_details->id}}" data-account="{{$general_details->expense_id}}" data-narration="{{$general_details->narration}}"
                                                                            data-amount="{{$general_details->amount}}" >
                                                                        <i class="voyager-edit"></i> <span>Edit</span>
                                                                    </button>
                                                                    {{--<button dataid="{{$general_details->id}}"  class="btn btn-warning pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
                                                                    {{--<i class="voyager-edit"></i> <span>Edit</span>--}}
                                                                    {{--</button>--}}
                                                                </div>

                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                @endif
                                                </tbody>
                                            </table>


                                            <div class="modal fade" id="edit" style="display: none;">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">×</span></button>
                                                            <h4 class="modal-title">Update Entry</h4>
                                                        </div>
                                                        <div class="modal-body">
                                                            <form action="{{url('admin/general-expenses/update')}}" method="post" enctype="multipart/form-data">
                                                                {{csrf_field()}}
                                                                {{method_field('put')}}
                                                                <input type="hidden" name="exp_id" id="exp_id" value="">
                                                                <div class="row">
                                                                    <div class="col-md-8">


                                                                        <div class="form-group" >
                                                                            <label class="font-weight-bold" for="name">Expense Acccount:<span class="color">*</span></label>
                                                                            <input type="text" id="account1" required class="form-control" name="account" placeholder="Enter Payments Details">
                                                                        </div>

                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold" for="name">Expense Head<span class="color">*</span></label>
                                                                            <select class="form-control select2  expense_head1" id="expense_head1" name="expense_head">
                                                                                <option readonly value="">Select One</option>
                                                                                @foreach($expense_heads as $expese_head)
                                                                                    <option value="{{$expese_head->account}}">{{$expese_head->expense_name}}</option>
                                                                                @endforeach
                                                                            </select>

                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label style="font-weight: bold">Narrations</label>
                                                                            <input type="text" class="form-control"  name="lfe_narration" id="narration" >

                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label style="font-weight: bold">Expense Amount</label>
                                                                            <input type="text" class="form-control"  name="lfe_amount" id="amount" >
                                                                        </div>

                                                                    </div>
                                                                    <div class="col-md-4">

                                                                        <div class="form-group">
                                                                            <div style="width: 100%;height: 179px;    padding-top: 12px;">
                                                                                <img style="width:100%;height: 150px;border-radius: 5px;" class="img-fluid" id="target1" />
                                                                            </div>
                                                                            <input style="width: 104%;" type="file" class="file" accept="image/*" id="select_image1" name="image" onchange="putImage()" />
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                                                </div>
                                                            </form>
                                                        </div>

                                                    </div>
                                                    <!-- /.modal-content -->
                                                </div>
                                                <!-- /.modal-dialog -->
                                            </div>

                                        </div>

{{--                                        <input type="hidden" value="{{$all_requisitions}}" id="all_requisitions">--}}
                                    </div>
                                </div>
                            </div>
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

    <script type="text/javascript">
        var y=parseInt(1);

        $(document).ready(function() {
            $('[data-toggle="popover"]').popover({
                html: true,
            });

            $(document).on('click',function (){
                $(document).find('.requisition').each(function (){
                    var index = $(this).closest('tr').index()
                    $(this).attr('name','requisition_id'+index+'[]');
                })

            })


            $(document).on('change','.requisition',function (){
                $('[data-toggle="popover"]').popover({
                    html: true,
                });
                $(this).closest('tr').find('ul li:not(:last-child)').hide();
                $(this).closest('tr').find('.content_list').empty()
                $(this).find('option:selected').each(function (){
                    console.log($(this).text())
                    console.log()


                    $(this).closest('tr').find('.content_list').append('<li >'+$(this).text()+'</li>')

                })
                $(this).closest('tr').find('.example-popover').attr('data-content',$(this).closest('tr').find('.content_list_div').html())
                $(this).closest('tr').find('.selected_requisition').text('Selected: '+$(this).find('option:selected').length)
            })

            // $(document).on('change','#requisition_edit',function (){
            //     $('[data-toggle="popover"]').popover({
            //         html: true,
            //     });
            //
            // $(this).closest('.form-group').find('ul li:not(:last-child)').hide();
            //     $(this).closest('.form-group').find('.content_list1').empty()
            //     $(this).find('option:selected').each(function (){
            //         console.log($(this).text())
            //         console.log()
            //
            //
            //         $(this).closest('.form-group').find('.content_list1').append('<li >'+$(this).text()+'</li>')
            //
            //     })
            //     $(this).closest('.form-group').find('.example-popover1').attr('data-content',$(this).closest('.form-group').find('.content_list_div1').html())
            //     $(this).closest('.form-group').find('.selected_requisition1').text('Selected: '+$(this).find('option:selected').length)
            // })
        });


        window.addEventListener('load', function () {
            var el = document.querySelectorAll('img.lightense');
            Lightense(el);
            $(document).find('.lightense-backdrop').remove()

        }, false);

        $( ".expense_head1" ) .change(function () {


            $('#account1').val($(this).val());
        });


        $( "#account1" ) .keyup(function () {

            var account = $(this).val();
            //  alert(account);

            if ( $("#expense_head1 option[value= '"+account+"']").length == 0 ){





            }
            else {
                if(account != "")
                {
                    $("#expense_head1").val(account).change();
                }

            }



        });



        $( ".expense_head" ) .change(function () {
            //  alert();

            $('#account').val($(this).val());
        });





        $( "#account" ) .keyup(function () {

            var account = $(this).val();
            //alert(account);

            if ( $("#expense_head option[value= '"+account+"']").length == 0 ){





            }
            else {
                if(account != "")
                {
                    $(".expense_head").val(account).change();
                }

            }



        });


        $("#myTable").on('click', '.btnDelete', function () {
            $(this).closest('tr').remove();
            var sum={{$detailid}}
                y=y-1;

            var z=-1;
            $('tr').each(function () {
                var sum={{$detailid}}+z;
                $(this).find('.detailid').text('GE-{{sprintf('%03d',$exp_id)}}-'+sum+'');
                z=z+1;
            });
        });
        $("#addline").click(function(){

var sum={{$detailid}}
    var x=sum+y;

            $("#acc_table").append("<tr>\n" +
                "                           <td><h4 class=\"detailid\">GE-{{sprintf('%03d',$exp_id)}}-"+x+"</h4></td>  <td><input type=\"date\" name=\"date[]\" required class=\"form-control\"></td> <td ><input type=\"text\" name=\"lfe_narration[]\" placeholder='Enter Item Name'  required class=\"form-control\"></td>\n" +

                "                            <td style=\"text-align:right;\">   <p style=\"font-weight: bold;margin-top: 12px;font-size: 15px;\">USD.</p></td>\n" +
                //                "                            <td><input readonly type=\"text\" name=\"item_qty[]\"  placeholder='Enter Qty' required class=\"form-control qtyss sumqty\"></td>\n" +
                //                    "                            <td> <select class=\" select2 form-control \" name=\"items[]\" >\n" +

                // "                            <td><input type=\"text\" name=\"board_type[]\"  required class=\"form-control\"></td>\n" +
                // "                            <td><input type=\"text\" name=\"board_type[]\"  required class=\"form-control\"></td>\n" +
                "                            <td ><input  id=\"bef_amount\"type=\"number\" step=\"any\" name=\"lfe_amount[]\" placeholder=\"0.00\" required placeholder='Enter Up' class=\"form-control ups sumup\"></td>\n" +

                "                            <td><label  style=\"background-color: red; color: white; font-weight: bold; margin-top: 0px; \" class=\"btn btn-default btn-file upload voyager-upload\">\n" +
                "                                                Upload<input id=\"filename\"  name=\"images[]\" class=\"filename\" accept='image/*' type=\"file\" onchange=\"example()\" style=\"display: none;\">\n" +
                "                                            </label>  </td>\n" +
                "\n" +
                "                     <td><button class=\"btnDelete btn btn-danger pull-right \" style=\"margin-top: 0px; \" > <i class=\"voyager-trash\"></i>  </button></td>    </tr>");

            $('#acc_table tr:last').find('select').select2({ width: '200px' })
            y=y+1;
        });

        $(".requisition").select2({ width: '200px' });


        jQuery("input:file").change(function () {

            upload();
        });

        function example(){
            upload();
        }


        function upload() {

            $('.upload').each(function () {


                var fileName = $(this).find('.filename').val();

                //   alert(fileName);

                if (fileName) {

                    $(this).css("background-color", 'green');
                    // $(this).text('Img Uploaded');

                } else { // no file was selected

                }

            });

        }







    </script>



    <script>
        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                var name = $(this).attr('dataname');
                var price = $(this).attr('dataprice');
                $('#name').val(name);
                $('#price').val(price);
                console.log(price);
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
        $(document).on("click", ".openImageDialog", function () {
            var myImageId = $(this).data('id');

            var details = JSON.parse($(this).attr('detail'));
            console.log(details);
            $('#content').empty();
            $('#content').append(
                '<p><strong>Expense: </strong> '+details.narration+'</p>' +
                '<p><strong>Amount: </strong> '+details.amount+'</p>');

            $(".modal-body #myImage").attr("src", myImageId);
        });
    </script>
    <script>
        $('#edit').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget) // Button that triggered the modal
            var narration = button.data('narration') // Extract info from data-* attributes
            var amount = button.data('amount') // Extract info from data-* attributes
            var exp_id = button.data('exp_id') // Extract info from data-* attributes
            var account = button.data('account')
// alert(account);
            // console.log(exp_id);




            var modal = $(this)

            modal.find('.modal-body #narration').val(narration)
            modal.find('.modal-body #amount').val(amount)
            modal.find('.modal-body #account1').val(account)
            $("#expense_head1").val(account).change();

            modal.find('.modal-body #exp_id').val(exp_id)
        });
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                // "order": false
                "order": false,
                "pageLength": 50
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>

    <script>
        document.querySelector("#today").valueAsDate = new Date();
    </script>
    <script>
        function showImage(src, target) {
            var fr = new FileReader();

            fr.onload = function(){
                target.src = fr.result;
            }
            fr.readAsDataURL(src.files[0]);

        }
        function putImage1() {
            var src = document.getElementById("select_image");
            var target = document.getElementById("target");
            showImage(src, target);
        }
    </script>
    <script>
        function showImage(src, target) {
            var fr = new FileReader();

            fr.onload = function(){
                target.src = fr.result;
            }
            fr.readAsDataURL(src.files[0]);

        }
        function putImage() {
            var src = document.getElementById("select_image1");
            var target = document.getElementById("target1");
            showImage(src, target);
        }
    </script>
    <script>
        $(document).ready(function(){



            $('.file').change(function(){

                var size = this.files[0].size;
                size=size/(1024 * 1024)

                if (this.files[0].size > 1000000) {
                    toastr.warning("Please Attach Maximum 1 MB File. Your file size is "+size.toFixed(1)+"MB");
                    this.value = "";
                    $('#target').hide();
                    $('#target1').hide();
                }else {
                    toastr.success("Your File Attach Successfully.");
                    $('#target').show();
                    $('#target1').show();
                }
            })

        });
    </script>
    <script>




        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });

    </script>
@stop
