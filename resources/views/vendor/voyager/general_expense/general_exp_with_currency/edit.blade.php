@extends('voyager::master')
@php  $lfExp=App\Models\GeneralExpense::first(); @endphp
@can('edit',$lfExp)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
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

        /*progress bar setting*/
        .prog_set{
            padding-left: 0px;
            padding-right: 0px;
            padding-top: 1px;
            margin-bottom: 0;
            margin-top: 4px;
            margin-right: 2px;
        }
        .progress, .progress>.progress-bar, .progress .progress-bar, .progress>.progress-bar .progress-bar {
            border-radius: 7px;

    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Unit-2 Payments
    </p>
    {{--{{date('d-M-Y')}}--}}
    <div class="col-md-12">
        <button type="button" class="btn btn-warning pull-right" data-toggle="modal"
                data-target="#closeform" data-remarks="{{$lfes->remarks}}">
            <i class="voyager-sun"></i> <span>Close Form</span>
        </button>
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
                        <form action="{{url('admin/general-expenses/'.$lfes->id.'/edit_close_form')}}" method="post" enctype="multipart/form-data">
                            {{csrf_field()}}
                            {{method_field('post')}}
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label style="font-weight: bold">Remarks</label>
                                        <textarea class="form-control" name="remarks" id="remarks" rows="5" required></textarea>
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

        /* The Modal (background) */

    </style>
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">


                <div class="panel panel-bordered">
                    @if(Auth::user()->hasrole('admin') )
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

                                            <h4>GE-{{sprintf('%03d',$lfes->id)}}</h4>

                                            <input type="hidden" name="liberty_factory_exp_id" value="{{$lfes->id}}">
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

                                    <div class="col-md-6" style="padding-left: 0px;">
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
                                    <div class="col-md-3" style="padding-left: 0px;">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Bank Name<span class="color">*</span></label>
{{--                                            <select class="form-control select2 " id="" name="bank_account_id">--}}
{{--                                                <option readonly value="">Select One</option>--}}


{{--                                                @foreach($accounts as $account)--}}
{{--                                                    <option value="{{$account->id}}"  @if(@$account_id->account_id==$account->id) selected  @endif >{{$account->bank_name}}</option>--}}
{{--                                                @endforeach--}}
{{--                                                --}}
{{--                                            </select>--}}

                                            @foreach($accounts as $account)
                                                @if(@$account_id==$account->id)
                                                    <input type="text" class="form-control" value="{{$account->bank_name}}" readonly>
                                                    <input type="hidden" class="form-control" name="bank_account_id" value="{{$account->id}}" id="my_bank_account_id">
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>


                                    <table class="table table-hover" id="myTable">

                                        <tbody id="acc_table">
                                        <tr>
                                            <td>ID
                                            <h4>GE-{{sprintf('%03d',$lfes->id)}}-{{sprintf('%02d',$detailid)}}</h4></td>

                                            <td style="width: 400px">

                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Narrations:<span class="color">*</span></label>
                                                    <input type="text" required class="form-control" name="lfe_narration[]" placeholder="Enter Payments Details">
                                                </div>

                                            </td>
                                            <td>

                                            </td>


                                            <td style="width: 200px">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Add Amount in <span id="show_currency">@if(@$account_id!=null) {{$currency->symbol}} @endif</span></label>
                                                    <input type="number" step="any" required class="form-control" name="lfe_amount[]" placeholder="0.00">
                                                </div>
                                            </td>

                                            <td>
                                                {{--<label class="font-weight-bold" for="name">Attachment<span class="color">*</span></label>--}}

                                                <label  style="background-color: red; color: white; font-weight: bold; margin-top: 25px !important; " class="btn btn-default btn-file upload voyager-upload" >
                                                    <span class="upload_text">Upload Image</span> <input type="file"  id="filename"  class="filename"  onclick="fget(this)" style="display: none">

                                                </label>
                                                <input type="hidden" name="images[]" class="upic" id="upic" value="">
                                            </td>
                                            <td>
                                                <div class="form-group" >
                                                    <p>Add</p>
                                                    <button id="addline" type="button"  class="btn btn-info" style="margin-top: -6px; margin-left: -44px;">Add Line<span class="voyager-plus"></span></button>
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

                                @if($account_id)

                                @if( count($in) > 1 )
                                    Remaining Cash in Hand<p style="font-size: 25px;"> {{$currency->symbol}} &nbsp&nbsp{{(int)$balance - (int)$in[0]->total_in}}{{'.00'}}</p>
                                    {{0}}{{'.00'}}
                                @else
                                    Remaining Cash in Hand<p style="font-size: 25px;"> {{$currency->symbol}} &nbsp&nbsp{{@$balance}}{{'.00'}}</p>
                                @endif

                                Total Today Expenses<p style="font-size: 25px;color: red;">{{$currency->symbol}} &nbsp&nbsp
                                    @if( count($in) < 1)
                                        {{0}}{{'.00'}}
                                    @else
                                        @foreach($in as $ins)
                                            {{@$ins->total_in}}{{'.00'}}
                                        @endforeach
                                    @endif



                                        @endif


                                </p>

                            </div>

                        </form>
                    @endif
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
                                                @if(count($daywise)>0)
                                                    @foreach($daywise as $lfe_daywises)
                                                        {{--{{dd($user)}}--}}
                                                        <tr id="myTable">

                                                            <td>
                                                                <input type="checkbox" name="row_id" id="checkbox" value="">
                                                            </td>

                                                            <td>
                                                                @php
                                                                    $id = (int) $lfe_daywises-> general_expense_id;

                                                                @endphp
                                                                <h4>GE-{{sprintf('%03d',$id)}}-{{sprintf('%03d',$lfe_daywises->id)}}</h4>
                                                            </td>
                                                            <td>{{@$lfe_daywises->expense_id}}</td>
                                                            <td>{{@$lfe_daywises->expense_name}}</td>


                                                            <td>
                                                                {{$lfe_daywises->narration}}
                                                            </td>




                                                            <td>
                                                                {{number_format("$lfe_daywises->amount",2)}} {{$currency->symbol}}
                                                            </td>
                                                            <td>

                                                                <a href="#gardenImage" data-id="{{$lfe_daywises->image}}" data-id="{{$lfe_daywises->image}}" detail="{{$lfe_daywises}}" onclick="controlmodal(this)" class="openImageDialog thumbnail btn btn-info" style="width: 80%;text-decoration: none;padding: 5px 2px 5px 3px;font-size: 12px;" data-toggle="modal">
                                                                    View Document
                                                                </a>
                                                                <div class="modal fade" id="gardenImage" tabindex="-1" role="dialog" aria-labelledby="gardenImageLabel">
                                                                    <div class="modal-dialog modal-lg" role="document">
                                                                        <div class="modal-content" style="width: 70%;height: 500px;margin-left: 16%;">
                                                                            <div class="modal-body" style="text-align: -webkit-center;">


                                                                                <div class="main">
                                                                                    <img src="{{asset("load/loader.gif")}}" class="loader" style="padding: 15% ">
                                                                                    <img id="myImage" class="img-responsive myImage lightense" src="" alt="" style="width: auto;height: 387px;">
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
                                                                    <button dataid="{{$lfe_daywises->id}}" dataname="{{$lfe_daywises->lfe_narration}}" dataprice="{{$lfe_daywises->lfe_amount}}"  class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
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
                                                                    <button type="button" class="btn btn-warning" data-toggle="modal" style="text-decoration: none; font-size: 12px;padding: 5px 7px"
                                                                            data-target="#edit" data-lfe_id="{{$lfe_daywises->id}}" data-account="{{$lfe_daywises->expense_id}}"  data-img="{{$lfe_daywises->image}}" data-account_id="{{$lfe_daywises->account_id}}" data-narration="{{$lfe_daywises->narration}}"
                                                                            data-amount="{{$lfe_daywises->amount}}"
                                                                           >
                                                                        <i class="voyager-edit"></i> <span>Edit</span>
                                                                    </button>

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
                                                                        <div class="form-group" >
                                                                            <label class="font-weight-bold" for="name">Bank Name<span class="color">*</span></label>
                                                                            <select class="form-control select2 " id="bank_account_id" name="bank_account_id">
                                                                                <option readonly value="">Select One</option>


                                                                                @foreach($accounts as $account)
                                                                                    <option value="{{$account->id}}"  >{{$account->bank_name}}</option>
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
                                                                    <div class="col-md-4 fire">

                                                                        <div class="form-group">
                                                                            <div style="width: 100%;height: 179px;    padding-top: 12px;">
                                                                                <img style="width:100%;height: 150px;border-radius: 5px;" class="img-fluid" id="target1" />
                                                                            </div>
                                                                            {{--                                                                            <input style="width: 104%;" type="file" class="file" accept="image/jpeg,image/jpg" id="select_image1" name="image" onchange="putImage()" />--}}
                                                                            <input style="width: 104%;" type="file"  id="select_image1"  class="file"  accept="image/jpeg,image/jpg"  onclick="modalfget(this, ok)">
                                                                            <div class="progress  col-md-12 prog_set" id="" style="float: right">
                                                                                <div class="progress-bar progress0" role="progressbar"
                                                                                     aria-valuemin="0" aria-valuemax="100" >
                                                                                </div>
                                                                            </div>
                                                                            <input type="hidden" name="image"  class="upic0">
                                                                        </div>
                                                                </div>

                                                                <div class="modal-footer">
{{--                                                                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>--}}
                                                                    <button type="submit" id="save" class="btn btn-primary">Save changes</button>
                                                                </div>
                                                            </form>
                                                        </div>

                                                    </div>
                                                    <!-- /.modal-content -->
                                                </div>
                                                <!-- /.modal-dialog -->
                                            </div>
                                                <!-- /.modal-dialog -->
                                            </div>
{{--                                            <input type="hidden" value="{{$all_requisitions}}" id="all_requisitions">--}}

                                        </div>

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

var z=0;
$('tr').each(function () {
               var sum={{$detailid}}+z;
                $(this).find('.detailid').text('GE-{{sprintf('%03d',$lfes->id)}}-'+sum+'');

z=z+1;
            });
        });

        $("#addline").click(function(){

            var sum={{$detailid}}
                var x=sum+y;

            $("#acc_table").append("<tr>\n" +
                "                            <td><h4 class=\"detailid\">GE-{{sprintf('%03d',$lfes->id)}}-"+x+"</h4></td><td style='width: 400px'><input type=\"text\" name=\"lfe_narration[]\" placeholder='Enter Item Name'  required class=\"form-control\"></td>\n" +
                "                            <td>   <p style=\"font-weight: bold;margin-top: 12px;font-size: 15px;\"></p></td>\n" +
                //                "                            <td><input readonly type=\"text\" name=\"item_qty[]\"  placeholder='Enter Qty' required class=\"form-control qtyss sumqty\"></td>\n" +
                //                    "                            <td> <select class=\" select2 form-control \" name=\"items[]\" >\n" +

                // "                            <td><input type=\"text\" name=\"board_type[]\"  required class=\"form-control\"></td>\n" +
                // "                            <td><input type=\"text\" name=\"board_type[]\"  required class=\"form-control\"></td>\n" +
                "                            <td style='width: 200px'><input  id=\"bef_amount\" step='any' type=\"number\" name=\"lfe_amount[]\" placeholder=\"0.00\" required placeholder='Enter Up' class=\"form-control ups sumup\"></td>\n" +
                "                            <td><label  style=\"background-color: red; color: white; font-weight: bold; margin-top: -2px; \" class=\"btn btn-default btn-file upload voyager-upload\">\n" +
                "                                               <span class=\"upload_text\"> Upload Image </span>  <input id=\"filename\"   class=\"filename\" type=\"file\" onclick=\"fget(this)\" style=\"display: none;\">\n" +
                "                                            </label> " +
                "                                             <input type=\"hidden\" id=\"upic\" class=\"upic\" name=\"images[]\">   </td>\n" +
                "\n" +
                "                     <td><button style=\"margin-top: 0px\" class=\"btnDelete btn btn-danger\" > <i class=\"voyager-trash\"></i>  </button></td>    </tr>");
            y=y+1;

        });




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
        window.addEventListener('load', function () {
            var el = document.querySelectorAll('img.lightense');
            Lightense(el);
            $(document).find('.lightense-backdrop').remove()

        }, false);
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
            var lfe_id = button.data('lfe_id') // Extract info from data-* attributes
            var account = button.data('account')
            var account_id = button.data('account_id')
            var src = button.data('img')
            var modal = $(this)

            modal.find('.progress0').width(`0%`);
            modal.find('.progress0').css({ 'background': 'LightBlue' });
            modal.find(`.modal-body #bank_account_id option[value=${account_id}]`).prop('selected', 'selected').change();
            modal.find('.modal-body #narration').val(narration)
            modal.find('.modal-body #amount').val(amount)
            modal.find('.modal-body #account1').val(account)
            modal.find('.modal-body #target1').attr("src", src);
            $("#expense_head1").val(account).change();


            modal.find('.modal-body #exp_id').val(lfe_id)
        });
    </script>
    <script>
        $('#closeform').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget) // Button that triggered the modal
            var remarks = button.data('remarks') // Extract info from data-* attributes

            console.log(remarks);

            var modal = $(this)

            modal.find('.modal-body #remarks').val(remarks)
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
                   // toastr.success("Your File Attach Successfully.");
                    $('#target').show();
                    $('#target1').show();
                }
            })

        });

        function controlmodal(e){
            // $(e).closest('td').find('.loader').show();
            //     let  loader=$(e).closest('tr').find('.loader');
            //
            //      let myimg= $(e).closest('tr').find('.myImage');
            // $('.myImage')
            //     .on('load', function() { $('.loader').hide(); $('.myImage').show(); console.log('ok') })
            //     .on('error', function() { console.log("error loading image"); });
            $('.loader').show();
            $('.myImage').hide();
            setTimeout(display, 2000);
            function display(){
                $('.loader').hide();
                $('.myImage').show();
            }
        }
    </script>

    <script src="{{asset('firebasejs/general_exp/fget.js')}}" ></script>
    <script src="{{asset('firebasejs/general_exp/modalfget.js')}}" ></script>
@stop
