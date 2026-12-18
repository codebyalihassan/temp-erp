@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrderLastest::first(); @endphp
@can('edit',$jobcardss)
@section('css')
 @php

$enable=0;
@endphp


    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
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

        .check_img > ul > li > input[type="radio"][id^="cb"] {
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

        /*:checked + label:before {*/
        /*    content: "✓";*/
        /*    background-color: green;*/
        /*    transform: scale(1);*/
        /*}*/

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
            font-size: 9px;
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

        input[type="number"] {
            -moz-appearance: textfield;
        }
        .qtyss{
            color: green;
        }
        .table-striped{
            background: #f7f7f7!important;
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
            font-size: 9px;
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

        input[type="number"] {
            -moz-appearance: textfield;
        }
        .qtyss{
            color: green;
        }
        .table-striped{
            background: #f7f7f7!important;
        }

        .color{
            color: red;
        }   /*progress bar setting*/
        .prog_set{
            padding-left: 0px;
            padding-right: 0px;
            padding-top: 1px;
            margin-bottom: 0;
            margin-top: 4px;
        }
        .progress, .progress>.progress-bar, .progress .progress-bar, .progress>.progress-bar .progress-bar {
            border-radius: 7px;


        }
        .MuiBox-root{
            display: none;
        }
        /*#progress0{*/
        /*    background-color: grey;*/
        /*}*/

    </style>
@stop



@section('page_header')
    {{--    <p class="page-title">--}}
    {{--        <i class=""></i>--}}
    {{--        Edit Customer Order--}}
    {{--    </p>--}}

@stop

@section('content')
{{--    @dd($order_taking);--}}
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-1"></div>
            <div class="col-md-10">

                <div class="panel panel-bordered" style="margin-top: 10px">
                    <!-- form start -->
                    <form action="{{url('admin/create_estimate/'.@$order_taking->id)}}" method="POST" enctype="multipart/form-data" id="myform">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" >Create Estimate Invoice </legend>
                            {{--<div class="row">--}}
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Order#:<span class="color">*</span></label>

                                    <h4>{{sprintf('%04d',$order_taking->id)}}{{'-'}}{{date('Y-m')}}</h4>
                                </div>
                            </div>

                            <di class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                    <div> @php
                                            echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$order_taking->ref_order_id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                        @endphp
                                    </div>
                                </div>
                            </di>

                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                    <select class="form-control select2" disabled >
                                        <option readonly value="">Select One</option>
                                        @foreach($customers as $customer)
                                            <option @if($order_taking->customer_id == $customer->id) selected @endif value="{{$customer->id}}">{{$customer->company_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label for="name"> Date:<span class="color">*</span></label>
                                    <input  type="date" value="{{$order_taking->job_date}}" class="form-control" readonly name="job_date">
                                </div>
                            </div>




                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Sale Representative:<span class="color">*</span></label>
                                    <select class="form-control select2" disabled>
                                        <option readonly value="">Select One</option>
                                        @foreach($sale_represents as $sale_represent)
                                            <option @if($order_taking->sale_representative_id == $sale_represent->id) selected @endif value="{{$sale_represent->id}}">{{$sale_represent->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label for="name" class="font-weight-bold"> Expected Delivery Date:<span class="color">*</span></label>
                                    <input type="date" id="expected_date" value="{{$order_taking->expected_delivery_date}}" class="form-control" disabled>
                                </div>
                            </div>



                            <table class="table table-striped " id="myTable">
                                <thead>

                                </thead>
                                <tbody id="acc_table" class="table21">

                                @foreach(($order_taking->order_Detail) as $key11=>$order_detail)
                                    @php


                                        $sku_name=json_decode($order_detail->sku_name, true);
                                          if ($sku_name == null){
                                            $sku_name=[];
                                        }
//                                          dd($order_detail->sku_qty1);
                                        $sku_qty1=json_decode($order_detail->sku_qty1, true);
                                        $sku_qty2=json_decode($order_detail->sku_qty2, true);
                                        $sku_qty3=json_decode($order_detail->sku_qty3, true);



                                    @endphp
                                    {{--@dd($sku_qty[0]);--}}{{--@dd($sku_qty);--}}

                                    <tr class="count">
                                        {{--                                        {{dd($order_detail)}}--}}
                                        <td>
                                            <div class="col-md-12">
                                                <h3 class="text-center bg-success" style="padding: 15px;border-radius: 7px;background-color: black;color: white;margin-top: -20px">Product # <span class="findid">{{$key11+1}}</span>

                                                </h3>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">

                                                @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                                                </div>
                                            </div>
                                            <div id="new_block" class="new_block">

                                                <input type="hidden" name="detail_id[]" value="{{$order_detail->id}}">
{{--                                                <input type="hidden" name="id" value="{{$id}}">--}}

                                                <div class="col-md-12">
                                                    <div class="form-group" >

                                                        @if($order_taking->split==0)
                                                            <input style="color: white;width: 20px;height: 20px;float: left;display: none" type="checkbox" checked class="checkbox" name="checkbox0[]" value="{{$order_detail->id}}">

                                                            <span style="margin-top: -20px">
                                                <input style="color: white;width: 20px;height: 20px;float: left" type="checkbox" checked disabled>
                                                    </span>
                                                        @else
                                                            <span style="margin-top: -20px">
                                                <input style="color: white;width: 20px;height: 20px;float: left" type="checkbox" class="checkbox" name="checkbox0[]" value="{{$order_detail->id}}">
                                                    </span>
                                                        @endif



                                                        <label class="font-weight-bold" for="name" style="margin-left: 5px">Job Name:<span class="color">*</span></label>
                                                        <input type="text" id="job_name" required class="form-control" value="{{$order_detail->job_name}}" name="job_name[]" autocomplete="off" placeholder="Enter Job Name">
                                                        <input type="hidden"  value="{{$order_detail->id}}" name="editid[]" >
                                                    </div>
                                                </div>



                                                <table class="table table-striped myTable1" id="myTable1">
                                                    <thead>
                                                    <th>
                                                        <div class="col-md-2">

                                                        </div>
                                                        <div class="col-md-2">
                                                            Total Qty
                                                        </div>

                                                        <div class="col-md-3">
                                                            UnitPrice {{$order_taking->customer->currency->symbol}}
                                                        </div>
                                                        <div class="col-md-1">

                                                        </div>
                                                        <div class="col-md-4">{{--                                                            @dd($order_detail->sku_qty);--}}
                                                            Total Price {{$order_taking->customer->currency->symbol}}
                                                        </div>
                                                    </th>
                                                    </td>
                                                    </thead>
                                                    <tbody  class="acc_table1">

                                                    <tr>


                                                        <td>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    <input  type="checkbox" class="itemcheck" id="itemcheck1{{$key11}}" name="checkboxtier[]" value="1">

                                                                    <label for="itemcheck1{{$key11}}" style="color: maroon;font-size: 20px" class="font-weight-bold" for="name">Tier 1</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    <input type="number" value="{{array_sum($sku_qty1)}}"  required class="form-control total1"  disabled id="total" >
                                                                </div>
                                                            </div>

                                                            <div class="col-md-3">
                                                                <div class="form-group" >
                                                                    <input type="number" readonly  class="form-control price1"  value="{{$order_detail->price1/array_sum($sku_qty1)}}"  name="price1[]" id="price1" placeholder="Enter Price">

                                                                </div>
                                                            </div>
                                                            <div class="col-md-1">
                                                                <div class="form-group" >
                                                                    <label style="color: maroon;font-size: 20px;margin-top: 10px"  class="font-weight-bold" for="name"><center>=</center></label>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-4">{{--                                                            @dd($order_detail->sku_qty);--}}
                                                                <div class="form-group" >
                                                                    <input type="number" readonly  class="form-control price1"  value="{{$order_detail->price1}}"  name="price1[]" id="price1" placeholder="Enter Price">

                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr >


                                                        <td>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    <input  type="checkbox" class="itemcheck" id="itemcheck2{{$key11}}" name="checkboxtier[]" value="2">

                                                                    <label  for="itemcheck2{{$key11}}" style="color: maroon;font-size: 20px" class="font-weight-bold" for="name">Tier 2</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    <input type="number" value="{{array_sum($sku_qty2)}}"  required class="form-control total1"  disabled id="total" value="0">
                                                                </div>
                                                            </div>

                                                            <div class="col-md-3">
                                                                <div class="form-group" >

                                                                    <input type="number" readonly  class="form-control price2" value="{{$order_detail->price2/(array_sum($sku_qty2))}}"  name="price2[]"  placeholder="Enter Price">


                                                                </div>
                                                            </div>
                                                            <div class="col-md-1">
                                                                <div class="form-group" >
                                                                    <label style="color: maroon;font-size: 20px;" class="font-weight-bold" for="name"><center>=</center></label>
                                                                </div>
                                                            </div>      <div class="col-md-4">
                                                                <div class="form-group" >
                                                                    <input type="number" readonly  class="form-control price2" value="{{$order_detail->price2}}"  name="price2[]"  placeholder="Enter Price">
                                                                </div>
                                                            </div>

                                                        </td>
                                                    </tr>
                                                    <tr>


                                                        <td>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    <input  type="checkbox" id="itemcheck3{{$key11}}" class="itemcheck" name="checkboxtier[]" value="3">

                                                                    <label for="itemcheck3{{$key11}}" style="color: maroon;font-size: 20px" class="font-weight-bold" for="name">Tier 3</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group" >
                                                                    <input type="number" value="{{array_sum($sku_qty3)}}"  required class="form-control total1"  disabled id="total" value="0">
                                                                </div>
                                                            </div>

                                                            <div class="col-md-3">
                                                                <div class="form-group" >
                                                                    <input type="number" readonly  class="form-control price3" value="{{$order_detail->price3/(array_sum($sku_qty3))}}"  name="price3[]"  placeholder="Enter Price">


                                                                </div>
                                                            </div>
                                                            <div class="col-md-1">
                                                                <div class="form-group" >
                                                                    <label style="color: maroon;font-size: 20px" class="font-weight-bold" for="name"><center>=</center></label>
                                                                </div>
                                                            </div>      <div class="col-md-4">
                                                                <div class="form-group" >
                                                                    <input type="number" readonly  class="form-control price3" value="{{$order_detail->price3}}"  name="price3[]"  placeholder="Enter Price">

                                                                </div>
                                                            </div>

                                                        </td>
                                                    </tr>

                                                    </tbody>
                                                    {{--                                                @dd(json_encode($order_detail->sky_child));--}}


                                                </table>






<div>
    <h3 class="text-center bg-success" style="padding: 15px;border-radius: 7px;background-color: rgb(222, 222, 222);color: black;margin-top: -20px;font-weight: bold">Processing Detail
    </h3>
    @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

</div>


                                    </tr>


                                @endforeach

                                </tbody>
                            </table>
{{--                            <div class="col-md-12">--}}
{{--                                <div class="form-group">--}}
{{--                                    <label class="font-weight-bold">Any Special Requirment:</label>--}}
{{--                                    <textarea class="form-control" name="special_requirement" disabled rows="6">{{($order_taking->special_requirement)}}</textarea>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                            $order_detail--}}
@if($order_taking->estimate_id==null)
                            <div class="col-md-12">

                                <input type="hidden" name="type" value="create">
                                <button type="button" id="save" class="btn btn-primary save">{{ "Create" }}</button>
                            </div>
                            @else
                            <div class="col-md-12">
                                <input type="hidden" name="id" value="{{$order_taking->estimate_id}}">

                                <input type="hidden" name="type" value="update">

                                <button type="button" id="save" class="btn btn-primary save">{{ "Update" }}</button>
                            </div>
    @endif
                        </div>
                    </form>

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


        document.addEventListener("mousewheel", function(event){
            if(document.activeElement.type === "number"){
                document.activeElement.blur();
            }
        });
        // $('.add').click(function() {
        //     $('.block:last').before('<div class="block"><input type="text" /><span class="remove">Remove Option</span></div>');
        // });
        // $('.optionBox').on('click','.btnDelete',function() {
        //     $(this).parent().remove();
        // });

        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });
        $(document).keyup('.sku_qty',function (){

            total_sku();
        });
        // $(document).click('.btnDelete',function (){
        //
        //   total_sku();
        // });
        // $(document).ready(function (){
        //
        //   total_sku();
        // });

        // function total_sku(){
        //     var totalsum=0;
        //     $('.sku_qty').each(function(){
        //         var inputval=$(this).val();
        //         if ($.isNumeric(inputval)) {
        //             totalsum +=parseFloat(inputval)
        //         }
        //     });
        //
        //     $('.total_sku').val(totalsum);
        // }
        function total_sku(){
// alert('as');
            var totalsum=0;
            $(this).closest('table').find('.sku_qty').each(function(){
                var inputval=$(this).val();
                if ($.isNumeric(inputval)) {
                    totalsum +=parseFloat(inputval)
                    // alert(totalsum);
                }
            });

            $(this).closest('table').find('.total_sku').val(totalsum);
        };
        $(document).on('click', '.addline', function() {

            // $(".addline").click(function () {
            //     alert('mas');

            $(this).closest('table').find('.acc_table1').append("<tr>\n" +
                "\n" +
                "                                    <td>\n" +

                "                                            <div class=\"col-md-9\">\n" +
                "                                                <div class=\"form-group\" >\n" +
                // "                                                    <label class=\"font-weight-bold\" for=\"name\">Sku Name:<span class=\"color\">*</span></label>\n" +
                "                                                    <input type=\"text\" id=\"job_name\" required class=\"form-control\" name=\"sku_name[]\" autocomplete=\"off\" placeholder=\"Enter Sku Name\">\n" +
                "                                                </div>\n" +
                "                                            </div>\n" +
                "\n" +

                "\n" +

                "                                            <div class=\"col-md-2\">\n" +
                "                                                <div class=\"form-group\" >\n" +
                // "                                                    <label class=\"font-weight-bold\" for=\"name\">Sku Qty:<span class=\"color\">*</span></label>\n" +
                "                                                <input type=\"number\" id=\"gram\" required class=\"sku_qty form-control\" name=\"sku_qty[]\" value=\"\" placeholder=\"Enter Sku Quantity\">\n" +
                "                                                </div>\n" +
                "                                            </div>\n" +
                "                                            <div class=\"col-md-1\">\n" +
                // "                                                    <label class=\"font-weight-bold\" for=\"name\">Action:<span class=\"color\">*</span></label>\n" +
                "                                                <button type=\"button\" id=\"\" value=\"1\" class=\"btn btn-danger  btnDelete\"><i class=\"voyager-trash\"></i> </button>\n" +
                "                                            </div>\n" +
                "\n" +
                "\n" +
                "\n" +
                "                                    </td>\n" +
                "\n" +
                "\n" +
                "                                </tr>");
            var selectorParant = $('select').select2();
            // $('.acc_table1').append(selectorParant);
        });

        $("#btn1").click(function(){

            var btn_val=  parseInt($('#btn1').val());
            // alert(btn_val)

            // alert('a')

            var selectorParant = $('select').select2();
            $('.acc_table').append(selectorParant);
        });


        $("#myTable").on('click', '.btnDelete', function () {
// alert('as');
            $(this).closest('tr').remove();

        });

        $(document).ready(function(){
            $('tr').each(function (){
                if ($(this).find('.bench_mark').prop("checked") == true)
                {
                    $(this).find('.sample').show().prop('disabled',false);
                    $(this).find('.new_sample').prop('disabled',true);

                }else
                {
                    $(this).find('.sample').hide().prop('disabled',true);
                    $(this).find('.new_sample').prop('disabled',false);
                }
            });
        });



        function getObjects(obj, key, val) {
            var objects = [];
            for (var i in obj) {
                if (!obj.hasOwnProperty(i)) continue;
                if (typeof obj[i] == 'object') {
                    objects = objects.concat(getObjects(obj[i], key, val));
                } else if (i == key && obj[key] == val) {
                    objects.push(obj);
                }
            }
            return objects;
        }
        $(document).click(function(){
            $('tr').each(function (){
                if ($(this).find('.bench_mark').prop("checked") == true)
                {
                    $(this).find('.sample').show().prop('disabled',false);
                    $(this).find('.new_sample').prop('disabled',true);

                }else
                {
                    $(this).find('.sample').hide().prop('disabled',true);
                    $(this).find('.new_sample').prop('disabled',false);
                }
            });
        });

        $(document).click(function(){

            var i=0;
            $('tr').each(function () {

                $(this).find('.job_process').attr('name',i+'job_process[]');
                i++;
                //alert(  $(this).find('.job_process').attr('name'));
                //   $(this).attr('job_process', $(this).attr('job_process') + i);

            });
        });










    </script>




    <script>
        $(document).ready(function() {

            $('tr').each(function () {
                if( $(this).find('#dropdown').val() == "METALIZED") {
                    $(this).find('#textInput').prop( "disabled", false );
                    $(this).find('#pattern').prop( "disabled", true );
                } else {
                    $(this).find('#textInput').prop( "disabled", true );
                    $(this).find('#pattern').prop( "disabled", false );
                }
            });
        });


        $(document).ready(function() {
            $(document).change(function() {
                $('tr').each(function () {
                    if( $(this).find('#dropdown').val() == "METALIZED") {
                        $(this).find('#textInput').prop( "disabled", false );
                        $(this).find('#pattern').prop( "disabled", true );
                    } else {
                        $(this).find('#textInput').prop( "disabled", true );
                        $(this).find('#pattern').prop( "disabled", false );
                    }
                });
            });
        });
        $('#pnclr').click(function() {
            $("#pantonclrmv").empty();


            if ($(this).prop("checked") == true) {
                var html = '';
                html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                html += '<input type="text" name="color" class="form-control m-input" placeholder="Enter Colour" autocomplete="off">';
                html += '</div>';

                $('#pantonclr').append(html);
            }
            else{
                $("#pantonclr").empty();

            }
        });
        $(document).on('click', '.glassuv', function() {
            if ($(this).prop("checked") == true) {

                $(this).closest("tr").find('.glasslaminated').prop("checked", false);
                $(this).closest("tr").find('.dripoff').prop("checked", false);
                $(this).closest("tr").find('.spotglass').prop("checked", false);
                $(this).closest("tr").find('.mattlamination').prop("checked", false);
                $(this).closest("tr").find('.softtouchlamination').prop("checked", false);

            }

        });
        $(document).on('click', '.glasslaminated', function() {
            if ($(this).prop("checked") == true) {

                $(this).closest("tr").find('.glassuv').prop("checked", false);
                $(this).closest("tr").find('.dripoff').prop("checked", false);
                $(this).closest("tr").find('.spotglass').prop("checked", false);
                $(this).closest("tr").find('.mattlamination').prop("checked", false);
                $(this).closest("tr").find('.softtouchlamination').prop("checked", false);

            }

        });
        $(document).on('click', '.dripoff', function() {
            if ($(this).prop("checked") == true) {

                $(this).closest("tr").find('.glassuv').prop("checked", false);
                $(this).closest("tr").find('.glasslaminated').prop("checked", false);
                $(this).closest("tr").find('.spotglass').prop("checked", false);
                $(this).closest("tr").find('.mattlamination').prop("checked", false);
                $(this).closest("tr").find('.softtouchlamination').prop("checked", false);
            }

        });
        $(document).on('click', '.spotglass', function() {
            if ($(this).prop("checked") == true) {

                $(this).closest("tr").find('.glassuv').prop("checked", false);
                $(this).closest("tr").find('.dripoff').prop("checked", false);
                $(this).closest("tr").find('.glasslaminated').prop("checked", false);

            }

        });
        $(document).on('click', '.mattlamination', function() {
            if ($(this).prop("checked") == true) {


                $(this).closest("tr").find('.glassuv').prop("checked", false);
                $(this).closest("tr").find('.dripoff').prop("checked", false);
                $(this).closest("tr").find('.glasslaminated').prop("checked", false);
                $(this).closest("tr").find('.softtouchlamination').prop("checked", false);


            }

        });
        $(document).on('click', '.softtouchlamination', function() {
            if ($(this).prop("checked") == true) {


                $(this).closest("tr").find('.glassuv').prop("checked", false);
                $(this).closest("tr").find('.glasslaminated').prop("checked", false);
                $(this).closest("tr").find('.dripoff').prop("checked", false);
                $(this).closest("tr").find('.mattlamination').prop("checked", false);
            }

        });
        $(document).on('click', '.embossing', function() {
            if ($(this).prop("checked") == true) {
                $(this).closest("tr").find('.deepembossing').prop("checked", false);
            }
        });

        $(document).on('click', '.deepembossing', function() {
            if ($(this).prop("checked") == true) {
                $(this).closest("tr").find('.embossing').prop("checked", false);
            }

        });
        $(document).on('click', '.diecutting', function() {
            if ($(this).prop("checked") == true) {
                $(this).closest("tr").find('.gallutation').prop("checked", false);

            }

        });    $(document).on('click', '.gallutation', function() {

            if ($(this).prop("checked") == true) {
                $(this).closest("tr").find('.diecutting').prop("checked", false);

            }

        });
        $(document).on('change', '.sss', function() {
            // alert('as');
            // // alert('as');
            //
            // $(this).closest("li").find('.ms').attr('checked', true);
            // $(this).closest("li").find('.pasting').attr('checked', true);
            // $(this).closest("li").find('.dimension_name').attr('checked', true);
            //
            //
            //
            $(this).closest("tr").find('.sidepasting').prop("checked", false);
            $(this).closest("tr").find('.nopasting').prop("checked", false);
            $(this).closest("tr").find('.autolockbottom').prop("checked", false);
            $(this).closest("tr").find('.snaplockbottom').prop("checked", false);
            //



            // JSON.parse(first);




            var x = 1;
            var selection = $(this).find('option:selected');
            var radioValue =  selection.data('orderid');

            // var pasting = selection.data('pasting');
            var dimension_name = selection.data('demname');


            $(this).closest("tr").find('.newRow').empty();
            $(this).closest("tr").find('.delRow').empty();


            while (x<=radioValue){
                console.log(dimension_name);
// var dimension_name = $(this).closest("li").data(dimension_name);
                var myArr2 = dimension_name;
                var html = '';
                // html += '<div class="col-md-12">';
                // html += '<div id="inputFormRow">';
                // html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                // html += '<label class="text-uppercase">Dimension  '+myArr2[x-1]+'</label>';
                // html += '<input type="number"  required name="dimensionall[]" class="form-control m-input" placeholder="Enter Dimension" autocomplete="off">';
                // html += '</div>';
                // html += '</div>';
                // html += '</div>';
                html += '<div class="text-uppercase col-md-1"> Dimension '+myArr2[x-1]+'<label class="text-uppercase checkbox-inline"></label> <input style="margin-top:-15px" placeholder="Enter Dimension" type="text" name="dimensionall[]" value="" class="form-control"> </div>';

                $(this).closest("tr").find('.newRow').append(html);
                x++;

            }
// alert('m');
            var pasting = selection.data('pasting');
// alert(pasting);
            var myArr = pasting;
            // console.log(pasting);
            //     alert(pasting);
            if(myArr['sidepasting']=='sidepasting'){
                $(this).closest("tr").find('.sidepasting').prop("checked", true);
            }
            if(myArr['nopasting']=='nopasting'){
                $(this).closest("tr").find('.nopasting').prop("checked", true);

            } if(myArr['autolockbottom']=='autolockbottom'){
                $(this).closest("tr").find('.autolockbottom').prop("checked", true);

            } if(myArr['snaplockbottom']=='snaplockbottom'){
                $(this).closest("tr").find('.snaplockbottom').prop("checked", true);

            }

        });

    </script>
    {{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>--}}



    <script>
        // document.querySelector("#today").valueAsDate = new Date();
        var date = new Date();

        //   date.setDate(date.getDate() - 30);
        document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 6);
    </script>
    <script>
        function append_string1(rowCount){
            return ' <tr class="count"> <td> ' +
                ' <div class="col-md-12"> <h3 class="text-center bg-success asad" style="padding: 15px;border-radius: 10px;background-color: black;color: white">Order # <span class="findid">'+(rowCount+1)+'</span><span  style="float:right;margin-top:-10px"><button type="button" id="" value="1" class="btn btn-danger  btnDeleteall"><i class="voyager-trash"></i> </h3></button> </span></div></div><div id="new_block" class="new_block"> ' +
                '<div class="col-md-5"> <div class="form-group" ><input type="hidden" value="" name="detail_id[]"> <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label><input type="text" id="job_name" required class="form-control" name="job_name[]" autocomplete="off" placeholder="Enter Job Name"></div> </div><div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Job Material:<span class="color">*</span></label> <select class="form-control select2 board" required name="board_id[]"> <option readonly value="">Select One</option> @foreach($material as $materials) <option value="{{$materials->id}}">{{$materials->name}}</option> @endforeach </select> </div> </div><div class="col-md-3"> <div class="form-group" > <label class="font-weight-bold" for="name">Job Type:</label> <select class="form-control select2" id="dropdown" name="job_type[]"> <option value="METALIZED">METALIZED</option> <option value="OFFSET">OFFSET</option> </select> </div> </div>'+
                '<table class="table table-striped myTable1" id="myTable1"> <thead> </thead> <tbody  class="acc_table1"> <tr> <td> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Sku Name:<span class="color">*</span></label> <input type="text"  required class="form-control " name="sku_name[]" id="unit_quantity" placeholder="Enter Sku Name"> </div> </div> <div class="col-md-1"> <div class="form-group" > <label class="font-weight-bold" for="name">No. of Sku:<span class="color">*</span></label> <input type="number"  required class="form-control noofsku" name=no_of_sku[]" id="unit_quantity" placeholder="No. of sku"> </div> </div> <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Tier 1:<span class="color">*</span></label> <input type="number"  required class="form-control sku_qty1" name="sku_qty0[]" id="unit_quantity" placeholder="Enter Sku Quantity"> </div> </div>        <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Tier 2:<span class="color">*</span></label> <input type="number"  required class="form-control sku_qty2" name="sku_qty0[]" id="unit_quantity" placeholder="Enter Sku Quantity"> </div> </div>        <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Tier 3:<span class="color">*</span></label> <input type="number"   class="form-control sku_qty3" name="sku_qty0[]" id="unit_quantity" placeholder="Enter Sku Quantity"> </div> </div> <div class="col-md-1"> <div class="form-group" > <label class="font-weight-bold" for="name">Sku Qty:<span class="color">*</span></label> <input type="checkbox" class="checkbox1" name="checkbox'+(rowCount)+'" value="Bike"> </div> </div> </td> </tr> </tbody> <tbody class="acc_table2"></tbody> <tr> <td> <div class="col-md-5"> <h4 class="float-right">Total Sku Qty:</h4> </div> <div class="col-md-2"> <div class="form-group" > <input type="number"  required class="form-control total_sku1" name="" id="unit_quantity1" placeholder="Total Sku Quantity"> </div> </div> <div class="col-md-2"> <div class="form-group" > <input type="number"  required class="form-control total_sku2" name="" id="unit_quantity2" placeholder="Total Sku Quantity"> </div> </div> <div class="col-md-2"> <div class="form-group" > <input type="number"  required class="form-control total_sku3" name="" id="unit_quantity3" placeholder="Total Sku Quantity"> </div> </div> <div class="col-md-1"> </div> </td> </tr> </table>' +
                '<div class="col-md-12"> <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">Job Processing Data</h3> </div> <div class="col-md-5" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px"> <input type="checkbox" id="white" class="white" name="colour'+rowCount+'[]" value="white"> <label2 for="white">White&ensp;&ensp;</label2> <input type="checkbox" class="cmyk" id="cmyk"  name="colour'+rowCount+'[]" value="cmyk"> <label2 for="cmyk"> CMYK &ensp;&ensp;</label2> <input type="checkbox" class="backsideprinter" id="backsideprinter"  name="colour'+rowCount+'[]" value="back side printer"> <label2 for="backsideprinter">Back Side Printer&ensp;&ensp;</label2> <input type="checkbox" class="pnclr" id="pnclr" name="colour'+rowCount+'[]" value="Panton"> <label2 for="pnclr">Panton Colour&ensp;&ensp;</label2> <div id="pantonclr"></div> </div> <br> <div class="col-md-6" style="background-color: cornflowerblue;padding: 8px;border-radius: 7px;color: white;margin: 10px"> <input type="checkbox" id="glassuv" class="glassuv" name="glass'+rowCount+'[]" value="glassuv"> <label2 for="glassuv">Glass UV&ensp;&ensp;</label2> <input type="checkbox" id="glasslaminated" class="glasslaminated" name="glass'+rowCount+'[]" value="glass laminated"> <label2 for="glasslaminated">Glass Laminated&ensp;&ensp;</label2> <input type="checkbox" id="dripoff" class="dripoff" name="glass'+rowCount+'[]" value="dripoff"> <label2 for="dripoff">Drip off&ensp;&ensp;</label2> <input type="checkbox" id="spotglass" class="spotglass" name="glass'+rowCount+'[]" value="spotglass"> <label2 for="spotglass">Spot Glass&ensp;&ensp;</label2> <input type="checkbox" id="mattlamination" class="mattlamination" name="glass'+rowCount+'[]" value="matt lamination"> <label2 for="mattlamination">Matt Lamination&ensp;&ensp;</label2> <input type="checkbox" class="softtouchlamination" id="softtouchlamination" name="glass'+rowCount+'[]" value="soft touch lamination"> <label2 for="softtouchlamination">Softouch Lamination&ensp;&ensp;</label2> </div> <div class="col-md-3" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px"> <input type="checkbox" id="embossing" class="embossing" name="bossing'+rowCount+'[]" value="embossing"> <label2 for="embossing">Eembossing&ensp;&ensp;</label2> <input type="checkbox" id="deepembossing" class="deepembossing" name="bossing'+rowCount+'[]" value="deep embossing"> <label2 for="deepembossing">Deep Emborsing&ensp;&ensp;</label2> </div> <div class="col-md-3" style="background-color: cornflowerblue;padding: 8px;border-radius: 7px;color: white;margin: 10px"> <input type="checkbox" class="diecutting" id="diecutting" name="cut'+rowCount+'[]" value="die cutting"> <label2 for="diecutting">Die Cutting&ensp;&ensp;</label2> <input type="checkbox" class="gallutation" id="gallutation" name="cut'+rowCount+'[]" value="gallutation"> <label2 for="gallutation">Gallutation&ensp;&ensp;</label2> </div> <div class="col-md-5" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px"> <input type="checkbox" class="sidepasting" id="sidepasting" name="past'+rowCount+'[]" value="side pasting"> <label2 for="vehicle1">Side Pasting&ensp;&ensp;</label2> <input type="checkbox" class="nopasting" id="nopasting" name="past'+rowCount+'[]" value="no pasting"> <label2 for="vehicle2">No Pasting&ensp;&ensp;</label2> <input type="checkbox" class="autolockbottom" id="autolockbottom" name="past'+rowCount+'[]" value="auto lock bottom"> <label2 for="vehicle3">Auto Lock Bottom&ensp;&ensp;</label2> <input type="checkbox" class="snaplockbottom" id="snaplockbottom" name="past'+rowCount+'[]" value="snap lock bottom"> <label2 for="vehicle1">Snap Lock Bottom&ensp;&ensp;</label2> </div> <div class="col-md-12"> <hr> </div> <div class="col-md-12"> <div class="form-group"> {{--                                                    <label class="font-weight-bold">Is Bench Mark Sample Provided By Customer:</label>&nbsp;&nbsp;&nbsp;--}}{{--                                                    <label class="form-check-label chk" >--}}{{--                                                        <input type="checkbox" class="form-check-input bench_mark" value="deep-emb">--}}{{--                                                    </label>--}} <label class="checkbox-inline" style="padding-left: 0px"> <b>Is Bench Mark Sample Provided By Customer:</b> &nbsp; <input type="checkbox" style="position: relative;margin-left: 0px" class="form-check-input bench_mark" value="deep-emb"> </label> <input type="hidden" class="new_sample" name="benchMark_sample[]" value="" disabled="disabled"> <input type="text" class="form-control sample" name="benchMark_sample[]" id="sample" style="display: none" placeholder="Enter Sample"> </div> </div> </div> '+
                '<div class="form-group  col-md-3 "><label class="control-label sss">Select Type</label><select class="form-control select2 sss"  required name="img'+rowCount+'[]"><option readonly value="">Select One</option>@foreach($orderimg as $key=>$order)<option   data-pasting="{{$order->pasting}}"  data-demname="{{$order->dimension_name}}" data-orderid="{{$order->dimension}}" value="{{$order->id}}">{{$order->img_name}}</option>@endforeach</select></div>'+
                '<span id="newRow" class="newRow"></span> '
        }

        $("#addnewrow").click(function(){

            // var btn_val=  parseInt($('#btn2').val());
            var rowCount= $('#myTable tbody .count').length;
            console.log(rowCount);

            $("#acc_table").append(append_string1(rowCount));

            var selectorParant = $('select').select2();
            // $('.acc_table1').append(selectorParant);
        });
        $(document).on('click', '.checkbox1', function() {
            // alert('m');
            var thiss=$(this);
            // alert(thiss);

            append(thiss);
        });


        function append(thiss){
            // alert(thiss)

            //     this=thiss;
            // console.log($(this));
            if ($(thiss).closest("table").find('.checkbox1').prop("checked") == true) {
                var sku1=$(thiss).closest("table").find('.sku_qty1').val();
                var sku2=$(thiss).closest("table").find('.sku_qty2').val();
                var sku3=$(thiss).closest("table").find('.sku_qty3').val();

                //
                $(thiss).closest("table").find('.acc_table2').empty();
                $(thiss).closest("table").find('.acc_table3').empty();
                var s=$(thiss).parents().closest("tr").find('.findid').text();
                // alert(s);
                var y = 0;

                var radioValue = $(thiss).closest('tr').find('.noofsku').val();
                // alert(radioValue);

                var total1= sku1*radioValue;
                var total2= sku2*radioValue;
                var total3= sku3*radioValue;
                // alert(total1);

                $(thiss).closest('table').find('.total_sku1').val(total1);
                $(thiss).closest('table').find('.total_sku2').val(total2);
                $(thiss).closest('table').find('.total_sku3').val(total3);
                var rowCount=s;

                // alert('m');
                alert(radioValue);
                if (radioValue) {
                    while (y < radioValue) {

                        var html2 = '';
                        // html += '<div class="col-md-12">';
                        // html += '<div id="inputFormRow">';
                        // html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                        // html += '<label class="text-uppercase">Dimension  '+myArr2[x-1]+'</label>';
                        // html += '<input type="number"  required name="dimensionall[]" class="form-control m-input" placeholder="Enter Dimension" autocomplete="off">';
                        // html += '</div>';
                        // html += '</div>';
                        // html += '</div>';
                        html2 += '<tr><td><div class="col-md-4"><div class="form-group" ><input type="text"   class="form-control skun_name" name="sku_name'+rowCount+'[]" id="unit_quantity" placeholder="Enter Sku Name"></div></div><div class="col-md-1"><div class="form-group" ></div> </div> <div class="col-md-2"> <div class="form-group" >  <input type="number"  required class="form-control skun_qty1" name="sku_qty1'+rowCount+'[]" value="' + sku1 + '" id="unit_quantity" placeholder="Enter Sku Quantity"></div></div>        <div class="col-md-2"><div class="form-group" ><input type="number"   class="form-control skun_qty2" value="' + sku2 + '" name="sku_qty2'+rowCount+'[]" value="' + sku2 + '"></div></div>        <div class="col-md-2"><div class="form-group" ><input type="number" value="' + sku3 + '"  class="form-control skun_qty3" value="sku" name="sku_qty3'+rowCount+'[]" id="unit_quantity" placeholder="Enter Sku Quantity"></div></div></td></tr>';

                        $(thiss).closest("table").find('.acc_table2').append(html2);
                        y++;

                    }
                }
                else {
                    alert('Please Select Number of Sku');
                    $(thiss).prop("checked", false);
                    $(thiss).closest("table").find('.checkbox1').prop("checked", false);



                }
            }

            else{
// alert('as')
//                 total(thiss);

                $(thiss).closest("table").find('.acc_table2').empty();
                $(thiss).closest("table").find('.acc_table3').empty();


            }

        }
        function total(thiss){
            // alert('as');
            var sku1=$(thiss).closest("table").find('.sku_qty1').val();
            var sku2=$(thiss).closest("table").find('.sku_qty2').val();
            var sku3=$(thiss).closest("table").find('.sku_qty3').val();

            var radioValue = $(thiss).closest('tr').find('.noofsku').val();
            var total1= sku1*radioValue;
            var total2= sku2*radioValue;
            var total3= sku3*radioValue;
            // alert(total1);
            $(thiss).closest('table').find('.total_sku1').val(total1);
            $(thiss).closest('table').find('.total_sku2').val(total2);
            $(thiss).closest('table').find('.total_sku3').val(total3);
        }

        $(document).on('keyup', '.skun_qty1', function() {
            var sum=0;
            $(this).closest("tbody").find('.skun_qty1').each(function( index ) {
                var skun=$(this).val();
                sum=sum+parseInt(skun);
            });
            var sku1=$(this).closest("table").find('.sku_qty1').val();
            var radioValue = $(this).closest("table").find('.noofsku').val();
            // alert(radioValue);

            var total1= sku1*radioValue;
            // alert(total1);alert(sum);
            if(sum===total1){
                $(this).closest('table').find('.total_sku1').val(sum);
                $(this).closest('table').find('.total_sku1').css('border-color', '');

            }
            else{
                // toastr.error('Total('+total1+') not Equal to enter value('+sum+')');
                toastr.error('Please Enter Quantity Equal to '+total1+' But You can add '+sum);
                $(this).closest('table').find('.total_sku1').val(sum);
                $(this).closest('table').find('.total_sku1').css('border-color', 'red');

            }
        });
        $(document).on('keyup', '.skun_qty2', function() {
            var sum=0;
            $(this).closest("tbody").find('.skun_qty2').each(function( index ) {
                var skun=$(this).val();
                sum=sum+parseInt(skun);
            });
            var sku1=$(this).closest("table").find('.sku_qty2').val();
            var radioValue = $(this).closest("table").find('.noofsku').val();
            // alert(radioValue);

            var total1= sku1*radioValue;
            // alert(total1);alert(sum);
            if(sum===total1){
                $(this).closest('table').find('.total_sku2').val(sum);
                $(this).closest('table').find('.total_sku2').css('border-color', '');

            }
            else{
                toastr.error('Please Enter Quantity Equal to '+total1+' But You can add '+sum);
                $(this).closest('table').find('.total_sku1').val(sum);
                $(this).closest('table').find('.total_sku2').val(sum);
                $(this).closest('table').find('.total_sku2').css('border-color', 'red');

            }
        });
        $(document).on('keyup', '.skun_qty3', function() {
            var sum=0;
            $(this).closest("tbody").find('.skun_qty3').each(function( index ) {
                var skun=$(this).val();
                sum=sum+parseInt(skun);
            });
            var sku1=$(this).closest("table").find('.sku_qty3').val();
            var radioValue = $(this).closest("table").find('.noofsku').val();
            // alert(radioValue);

            var total1= sku1*radioValue;
            // alert(total1);alert(sum);
            if(sum===total1){
                toastr.error('Please Enter Quantity Equal to '+total1+' But You can add '+sum);
                $(this).closest('table').find('.total_sku1').val(sum);
                $(this).closest('table').find('.total_sku3').val(sum);
                $(this).closest('table').find('.total_sku3').css('border-color', '');

            }
            else{
                $(this).closest('table').find('.total_sku3').val(sum);
                $(this).closest('table').find('.total_sku3').css('border-color', 'red');

            }
        });
        $(document).on('keyup', '.noofsku', function() {
// alert('as');

            var inputval=$(this).val();
            if(inputval>20) {
                $(this).val('0');
                $(this).closest("table").find('.acc_table2').empty();

            }
                // elseif(inputval<0){
                //         $(this).val('0');
            //     }
            else
            {
                var thiss=$(this);
                append(thiss);
            }
        });

        // $(document).keyup('.sku_qty',function (){
        $(document).on('keyup', '.price1', function() {

            var totalsum1=0;
            var inputval=$(this).val();
            var inputval2=$(this).closest("tr").find(".qty1").val();
            totalsum1=inputval*inputval2;
            $(this).closest("tr").find(".total1").val(totalsum1);
        });
        $(document).on('keyup', '.price2', function() {
            var totalsum2=0;
            var inputval=$(this).val();
            var inputval2=$(this).closest("tr").find(".qty2").val();
            totalsum2=inputval*inputval2;
            $(this).closest("tr").find(".total2").val(totalsum2);
        });
        $(document).on('keyup', '.price3', function() {
// alert('as');
            var totalsum3=0;
            var inputval=$(this).val();
            var inputval2=$(this).closest("tr").find(".qty3").val();
            totalsum3=inputval*inputval2;
            $(this).closest("tr").find(".total3").val(totalsum3);
        });

        $("#save").click(function () {
            // alert('as');
            var checked = $("#myform .checkbox:checked").length > 0;
            var checked_length = $("#myform .checkbox:checked").length;
            let check=0;
            console.log(checked_length)
            if (checked) {
                var checked2 = $("#myform .itemcheck:checked").length == 1;
                $(".table21").find("tr .checkbox").each(function (index) {
                    if ($(this).prop("checked") == true) {
                        var checked2 = $(this).closest("tr").find(".itemcheck:checked").length == 1;
                        // alert(checked2);
                        if (checked2) {
                            // alert("All Success");

                            check++;
                        } else {
                            alert("Please Select Only One Tier");

                        }
                    }

                });
            } else {

                alert("Please check  Atleast One Product");
                return false;
            }

            console.log(check)
            if (check == checked_length){
                $("#save").attr('type', 'submit');
            }else {
                return  false
            }

        });
        $('.checkbox').on('click',function(){
            // alert('as');
            var checked1=$(this).is(':checked');
            if(checked1==true)
            {
                // alert('as')
                $(this).closest("tr").find('.itemcheck').attr('disabled',false);

            }
            else{
                $(this).closest("tr").find('.itemcheck').attr('disabled',true);

            }
        });
        // $('.itemcheck').on('click',function(){
        //     // alert('as');
        //     var checked3=$(this).is(':checked');
        //     if(checked3==true)
        //     {
        //         // alert('as')
        //         $(this).closest("table").find('.itemcheck').prop('checked',true);
        //
        //     }
        //     else{
        //         $(this).closest("table").find('.itemcheck').attr('disabled',false);
        //
        //     }
        // });

        $(document).ready(function() {
            @if($order_taking->split==0)

                @else
            $(".itemcheck").attr("disabled", true);
            @endif
        });

    </script>



@stop
