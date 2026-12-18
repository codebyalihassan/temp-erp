@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrder::first(); @endphp
@can('add',$jobcardss)
@section('css')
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
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Add Customer order
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-2"></div>
            <div class="col-md-8">

                <div class="panel panel-bordered" >
                    <!-- form start -->
                    <form action="{{url('admin/us-customer-order')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Customer Order</legend>
                            {{--<div class="row">--}}
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Order#:<span class="color">*</span></label>

                                    <input type="hidden" value="{{@$customer_query->id}}" name="cus_query_id">
                                    <h4>{{sprintf('%04d',$orderId+1)}}{{'-'}}{{date('Y-m')}}</h4>
                                    <input type="hidden" name="type" value="{{$type}}">

                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                   <div>
                                       @php
                                        echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$orderId+1)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                    @endphp
                                </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                    <select class="form-control select2 customer" required name="customer_id">
                                        <option readonly value="">Select One</option>
                                        @foreach($customers as $customer)
                                            <option @if(@$check_customer->id == $customer->id ) selected @endif value="{{$customer->id}}"  data-product="{{$customer->product}}">{{$customer->company_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer Invoices:<span class="color">*</span></label>
                                    <select class="form-control select2 inv_no" required name="inv_no">
                                        <option readonly value="">Select One</option>

                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="font-weight-bold" for="name">View Invoice:<span class="color">*</span></label>

                                <a href="javascript:void(0);"  id="viewinv" data-href="" class="openPopup">View</a>

                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label for="name"> Date:<span class="color">*</span></label>
                                    <input id="today" type="date" class="form-control" readonly name="job_date">
                                </div>
                            </div>




                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Sale Representative:<span class="color">*</span></label>
                                    <select class="form-control select2" required name="sale_representative_id">
                                        <option readonly value="">Select One</option>
                                        @foreach($sale_represents as $sale_represent)
                                            <option @if(@$customer_query->representative_id == $sale_represent->id) selected @endif value="{{$sale_represent->id}}">{{$sale_represent->representative_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label for="name" class="font-weight-bold"> Expected Delivery Date:<span class="color">*</span></label>
                                    <input type="date" id="expected_date" class="form-control" name="expected_delivery_date">
                                </div>
                            </div>






                            <table class="table table-striped" id="myTable">
                                <thead>

                                </thead>
                                <tbody id="acc_table">
                                <tr>

                                    <td>
                                        <div id="new_block" class="new_block">





                                            <div class="col-md-9">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label>
                                                    <input type="text" id="job_name" required class="form-control" name="job_name[]" autocomplete="off" placeholder="Enter Job Name">
                                                </div>
                                            </div>

                                            <div class="col-md-3">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Job Type:</label>
                                                    <select class="form-control select2" id="dropdown" name="job_type[]">
                                                        <option value="METALIZED">METALIZED</option>
                                                        <option value="OFFSET">OFFSET</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-5">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Board/Paper:<span class="color">*</span></label>
                                                    <select class="form-control select2 board" required name="board_id[]">
                                                        <option readonly value="">Select One</option>
                                                        @foreach($boards as $board)
                                                            <option value="{{$board->id}}">{{$board->name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-2">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Gram:<span class="color">*</span></label>
                                                    <input type="hidden" id="gram" class="gram1" name="gram[]" value="" disabled="disabled">
                                                    <input type="number" step="any" name="gram[]" required class="form-control gram" placeholder="Enter Grammage">
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Pattern/Film:<span class="color">*</span></label>
                                                    <input type="hidden" id="pattern" name="pattern_id[]" value="" disabled="disabled">
                                                    <select class="form-control select2" required id="textInput" name="pattern_id[]">
                                                        <option readonly value="">Select One</option>
                                                        @foreach($patterns as $pattern)
                                                            <option value="{{$pattern->id}}">{{$pattern->display_name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>


                                            <table class="table table-striped" id="myTable1">
                                                <thead>

                                                </thead>
                                                <tbody id="acc_table1">
                                                <tr>
                                                    <td>
                                                        <div class="col-md-9">
                                                            <div class="form-group" >
                                                                <label class="font-weight-bold" for="name">Sku Name:<span class="color">*</span></label>
                                                                <select class="form-control select2" required name="sku_name[]">
                                                                    <option readonly value="">Select One</option>

                                                                </select>                                                            </div>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <div class="form-group" >
                                                                <label class="font-weight-bold" for="name">Sku Qty:<span class="color">*</span></label>
                                                                <input type="number" step="any" required class="form-control sku_qty" name="sku_qty[]" id="unit_quantity" placeholder="Enter Sku Quantity">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-1">
                                                            <div class="form-group" >
                                                                <label class="font-weight-bold " for="name">Action:<span class="color">*</span></label>
                                                                <button style="margin-top: 0px" id="btn2" type="button" class="active btn btn-success " > <i class="voyager-plus"></i>  </button>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>


                                                </tbody>
                                                <tr>
                                                    <td>
                                                        <div class="col-md-9">
                                                            <h4 class="float-right">Total Sku Qty:</h4>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <div class="form-group" >
                                                                {{--                                                                <label class="font-weight-bold" for="name">Total Sku Qty:<span class="color">*</span></label>--}}
                                                                <input type="number" step="any" required class="form-control total_sku" name="" id="unit_quantity" placeholder="Total Sku Quantity">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-1">
                                                            {{--                                                            <div class="form-group" >--}}
                                                            {{--                                                                <label class="font-weight-bold " for="name">Action:<span class="color">*</span></label>--}}
                                                            {{--                                                                <button style="margin-top: 0px" class="active btn btn-success " > <i class="voyager-plus"></i>  </button>--}}
                                                            {{--                                                            </div>--}}
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>

{{--                                            <div class="col-md-12">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Unit Quantity:<span class="color">*</span></label>--}}
{{--                                                    <input type="number" step="any" required class="form-control hiddenDiv_ed" name="unit_quantity[]" id="unit_quantity" placeholder="Enter Unit Quantity">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}

{{--                                            <div class="col-md-6">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Unit Price:<span class="color">*</span></label>--}}
{{--                                                    <input type="number" step="any" required class="form-control hiddenDiv_ed" name="unit_price[]" id="unit_price" placeholder="Enter Unit Price">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}


                                            <div class="col-md-12">
                                                <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">Job Processing Data</h3>
                                            </div>
                                         <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                             <input type="checkbox" id="white" name="first[]" value="white">
                                             <label2 for="white">White&ensp;&ensp;</label2>
                                             <input type="checkbox" id="cmyk"  name="first[]" value="cmyk">
                                             <label2 for="cmyk"> CMYK &ensp;&ensp;</label2>
                                             <input type="checkbox" id="backsideprinter"  name="first[]" value="back side printer">
                                             <label2 for="backsideprinter">Back Side Printer&ensp;&ensp;</label2>
                                             <input type="checkbox" id="pnclr" name="first[]" value="Panton">
                                             <label2 for="pnclr">Panton Colour&ensp;&ensp;</label2>
                                             <div id="pantonclr"></div>


                                         </div>
                                            <br>
                                            <div class="col-md-12" style="background-color: cornflowerblue;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                <input type="checkbox" id="glassuv"  name="glass[]" value="glassuv">
                                                <label2 for="glassuv">Glass UV&ensp;&ensp;</label2>

                                                <input type="checkbox" id="glasslaminated" name="glass[]" value="glass laminated">
                                                <label2 for="glasslaminated">Glass Laminated&ensp;&ensp;</label2>
                                                <input type="checkbox" id="dripoff" name="glass[]" value="dripoff">
                                                <label2 for="dripoff">Drip off&ensp;&ensp;</label2>
                                                <input type="checkbox" id="spotglass" name="glass[]" value="spotglass">
                                                <label2 for="spotglass">Spot Glass&ensp;&ensp;</label2>

                                                <input type="checkbox" id="mattlamination" name="glass[]" value="matt lamination">
                                                <label2 for="mattlamination">Matt Lamination&ensp;&ensp;</label2>
                                                <input type="checkbox" id="softtouchlamination" name="glass[]" value="soft touch lamination">
                                                <label2 for="softtouchlamination">Softouch Lamination&ensp;&ensp;</label2>
                                                <input type="checkbox" id="watervarnish" name="glass[]" value="water varnish">
                                                <label2 for="watervarnish">Water Varnish&ensp;&ensp;</label2>
                                                <input type="checkbox" id="mattuvtolaminate" name="glass[]" value="mattuv to laminate">
                                                <label2 for="mattuvtolaminate">Matt UV to Laminatate&ensp;</label2>
                                            </div>
                                            <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                <input type="checkbox" id="embossing" name="bossing" value="embossing">
                                                <label2 for="embossing">Eembossing&ensp;&ensp;</label2>
                                                <input type="checkbox" id="deepembossing" name="bossing" value="deep embossing">
                                                <label2 for="deepembossing">Deep Emborsing&ensp;&ensp;</label2>
                                                </div> <div class="col-md-12" style="background-color: cornflowerblue;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                <input type="checkbox" id="diecutting" name="cut" value="die cutting">
                                                <label2 for="diecutting">Die Cutting&ensp;&ensp;</label2>
                                                <input type="checkbox" id="gallutation" name="cut" value="gallutation">
                                                <label2 for="gallutation">Gallutation&ensp;&ensp;</label2>
                                                                                </div>
                                            <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                <input type="checkbox" id="silver"  name="first[]" value="silver">
                                                    <label2 for="silver">Silver Foiling</label2>
                                                <input type="checkbox" id="gold" name="first[]" value="gold">
                                                <label2 for="gold">Gold Foiling</label2>
                                            </div>

                                            <div class="col-md-12" style="background-color: #0a568c;padding: 8px;border-radius: 7px;color: white;margin: 10px">
                                                <input type="checkbox" id="sidepasting" name="past[]" value="side pasting">
                                                <label2 for="vehicle1">Side Pasting&ensp;&ensp;</label2>
                                                <input type="checkbox" id="nopasting" name="past[]" value="no pasting">
                                                <label2 for="vehicle2">No Pasting&ensp;&ensp;</label2>
                                                <input type="checkbox" id="autolockbottom" name="past[]" value="auto lock bottom">
                                                <label2 for="vehicle3">Auto Lock Bottom&ensp;&ensp;</label2>
                                                <input type="checkbox" id="snaplockbottom" name="past[]" value="snap lock bottom">
                                                <label2 for="vehicle1">Snap Lock Bottom&ensp;&ensp;</label2>


                                            </div>


                                            <div class="col-md-12">
                                                <hr>
                                            </div>



                                            <div class="col-md-12">
                                                <div class="form-group">
{{--                                                    <label class="font-weight-bold">Is Bench Mark Sample Provided By Customer:</label>&nbsp;&nbsp;&nbsp;--}}
{{--                                                    <label class="form-check-label chk" >--}}
{{--                                                        <input type="checkbox" class="form-check-input bench_mark" value="deep-emb">--}}
{{--                                                    </label>--}}
                                                    <label class="checkbox-inline" style="padding-left: 0px">
                                                        <b>Is Bench Mark Sample Provided By Customer:</b> &nbsp; <input type="checkbox" style="position: relative;margin-left: 0px" class="form-check-input bench_mark" value="deep-emb">
                                                    </label>
                                                    <input type="hidden" class="new_sample" name="benchMark_sample[]" value="" disabled="disabled">
                                                    <input type="text" class="form-control sample" name="benchMark_sample[]" id="sample" style="display: none" placeholder="Enter Sample">
                                                </div>
                                            </div>




                                        </div>
                                    </td>


                                </tr>



                                </tbody>
                            </table>

{{--                            <div class="col-md-12">--}}
{{--                                <button type="button" id="btn1" value="1" class="btn btn-success pull-right">Add Further Order</button>--}}
{{--                            </div>--}}
{{--                            @dd($orderimg);--}}
                            @if(!empty($orderimg))
                                <div class="col-md-12">
                                    <div class="check_img">



                                        <ul>

                                            @foreach($orderimg as $key=>$order)
                                                <li class="act">
                                                    <h4><center>{{$order->img_name}}</center></h4>
                                                    <input type="radio" class="pasting"  style="display: none" value="{{$order->pasting}}"  />
                                                    <input type="radio" class="dimension_name"  style="display: none" value="{{$order->dimension_name}}"  />


                                                    <input type="radio" class="ms" name="img2" style="display: none" value="{{$order->id}}"  />

                                                    <input type="radio" class="sss" required name="dimension" value="{{$order->dimension}}" id="cb{{$key}}" />

                                                    <label for="cb{{$key}}"><img  src="{{asset('storage/'.$order->name)}}" /></label>

                                                </li>
                                            @endforeach



                                        </ul>
                                    </div>
                                </div>

                            @else

                                @endif
                            <label class="radio-inline"><!--<input type="radio" class="in_inch" value="inch" name="radio" checked><b style="font-size: 10px">In Inch</b>--></label> <label class="radio-inline ml_0"><input type="radio" class="in_mm" value="mm" name="radio" checked><b style="font-size: 10px">In mm</b> </label>
                            <div id="newRow"></div>

                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="font-weight-bold">Any Special Requirment:</label>
                                    <textarea class="form-control" name="special_requirement" rows="6"></textarea>
                                </div>
                            </div>


                            <div class="col-md-12">
                                <input type="hidden" id="check" name="order_query_quote" value="">
                                <button type="submit" id="save" {{--onClick="valthis()"--}} class="btn btn-primary generate save">{{ __('Generate') }}</button>
{{--                                <button type="submit" id="get_quote" --}}{{--onClick="valthis()"--}}{{-- class="btn btn-success save">{{ 'Get a Quote' }}</button>--}}
{{--                                <button type="submit" id="get_proforma_invoice" --}}{{--onClick="valthis()"--}}{{-- class="btn btn-success save">{{ 'Get a PROFORMA INVOICE' }}</button>--}}
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="myModal" role="dialog">
        <div class="modal-dialog">

            <!-- Modal content-->
            <div class="modal-content" style="width: 111%">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Bootstrap Modal with Dynamic Content</h4>
                </div>
                <div class="modal-body">
.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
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
        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });


        document.addEventListener("mousewheel", function(event){
            if(document.activeElement.type === "number"){
                document.activeElement.blur();
            }
        });

        $('#save').on('click',(function () {
            var check=$('#check').val(0);
            // alert(check)
        }));
        $('#get_quote').on('click',(function () {
            var check=$('#check').val(1);
            // alert(check)
        }));
        $('#get_proforma_invoice').on('click',(function () {
            var check=$('#check').val(2);
            // alert(check)
        }));




        $("#btn1").click(function(){

          var btn_val=  parseInt($('#btn1').val());
          // alert(btn_val)

            // alert('a')

            var selectorParant = $('select').select2();
            $('.acc_table').append(selectorParant);
        });


        $("#btn2").click(function(){

          var btn_val=  parseInt($('#btn2').val());
            var x=$('#acc_table1 tr').length;
            $("#acc_table1").append("<tr> \n" +
                "\n" +
                "                                    <td><input type=\"hidden\" id=\"as"+x+"\">\n" +

                "                                            <div class=\"col-md-9\">\n" +
                "                                                <div class=\"form-group\" >\n" +
                // "                                                    <label class=\"font-weight-bold\" for=\"name\">Sku Name:<span class=\"color\">*</span></label>\n" +
                "                                                            <select class=\"form-control select2\" required name=\"sku_name[]\"> <option readonly value=\"\">Select One</option> </select>    \n" +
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
            $('.acc_table1').append(selectorParant);
            var selection = $('.customer').find('option:selected');
            var product = selection.data('product');
            $.each(product, function(key, value) {
                $('#as'+x).closest('tr').find('select[name="sku_name[]"]').append('<option value="'+ value.product +'">'+ value.product + '</option>');
            });        });


        $(document).keyup('.sku_qty',function (){

            var totalsum=0;
            $('.sku_qty').each(function(){
                var inputval=$(this).val();
                if ($.isNumeric(inputval)) {
                    totalsum +=parseFloat(inputval)
                }
            });

            $('.total_sku').val(totalsum);
        });

        $( document ).ready(function() {



            $("#myTable").on('change', '.uv_drip', function () {
                // $('.cut_off').on('change', function() {
                var checkedValue = $(this).prop('checked');
                // uncheck sibling checkboxes (checkboxes on the same row)
                var i=0;
                $(this).closest('tr').find('.uv_drip').each(function(){

                        $(this).prop('checked',false);

                });
                $(this).prop("checked",checkedValue);

            });
            $("#myTable").on('change', '.soft_rigid', function () {
                // $('.cut_off').on('change', function() {
                var checkedValue = $(this).prop('checked');
                // uncheck sibling checkboxes (checkboxes on the same row)
                var i=0;
                $(this).closest('tr').find('.soft_rigid').each(function(){

                        $(this).prop('checked',false);

                });
                $(this).prop("checked",checkedValue);

            });
            $("#myTable").on('change', '.embosse', function () {
                // $('.cut_off').on('change', function() {
                var checkedValue = $(this).prop('checked');
                // uncheck sibling checkboxes (checkboxes on the same row)
                var i=0;
                $(this).closest('tr').find('.embosse').each(function(){

                        $(this).prop('checked',false);

                });
                $(this).prop("checked",checkedValue);

            });
        });
        $("#myTable").on('change', '.board', function () {



            var item =$(this).val();

            console.log(item)
            var boards = '<?php echo json_encode($boards); ?>';



            var obj = JSON.parse(boards);

            var  data=  getObjects(obj, 'id', item);

            var weight_in_gram=parseInt(data[0].exclude_from_gram);


            $('#exclude_from_gram').val(weight_in_gram);

            console.log(weight_in_gram)

            if (weight_in_gram == 1)
            {
                $(this).closest("tr").find('.gram').prop('disabled',true);
                $(this).closest('tr').find('.gram1').prop('disabled',false);

            }else
            {
                $(this).closest("tr").find('.gram').prop('disabled',false);
                $(this).closest('tr').find('.gram1').prop('disabled',true);
            }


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
        $("#myTable").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();


        // $('.btnDelete').click(function() {
        //     $(this).parent('div').remove();
        });

        // $(document).ready(function(){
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

                 $(this).find('.job_process').attr('name',i+'job_process[]')
                 i++;
                 //alert(  $(this).find('.job_process').attr('name'));
              //   $(this).attr('job_process', $(this).attr('job_process') + i);

                 });
                });









    </script>




    <script>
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



    </script>
    {{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>--}}



    <script>
        document.querySelector("#today").valueAsDate = new Date();
        var date = new Date();

        //   date.setDate(date.getDate() - 30);
        document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 6);
    </script>
    <script>

        // $("img").click(function() {
        //     $("img.hover").attr('class', '');
        //     $(this).toggleClass("hover");
        //     var x = 1;
        //     var radioValue = $("input[name='dimension']:checked").val();
        //
        //     alert(radioValue);
        //     $("#newRow").empty();
        //
        //
        //     while (x<=radioValue){
        //         var html = '';
        //         html += '<div id="inputFormRow">';
        //         html += '<div class="input-group mb-3">';
        //         html += '<input type="text" name="title[]" class="form-control m-input" placeholder="Enter Dimension" autocomplete="off">';
        //         html += '</div>';
        //         html += '</div>';
        //
        //         $('#newRow').append(html);
        //         x++;
        //
        //     }
        //
        //
        // });
        $(document).ready(function(){
            $('input[name="dimension"]').click(function(){
                if($(this).prop("checked") == true){
                    $(this).closest("li").find('.ms').attr('checked', true);
                    $(this).closest("li").find('.pasting').attr('checked', true);
                    $(this).closest("li").find('.dimension_name').attr('checked', true);


                    $("#snaplockbottom").prop("checked", false);
                    $("#autolockbottom").prop("checked", false);
                    $("#nopasting").prop("checked", false);
                    $("#sidepasting").prop("checked", false);




                    // JSON.parse(first);




                                   $("img.hover").attr('class', '');
                    // $("li.hover").attr('class', '');

                    $(this).toggleClass("hover");
                        var x = 1;
                        var radioValue = $("input[name='dimension']:checked").val();

                        // alert(radioValue);
                        $("#newRow").empty();


                        while (x<=radioValue){
                            var letter=" "+ (x+9).toString(36);
                            // if(x=='1'){
                            //     var m=" A";
                            // }
                            // if(x=='2'){
                            //     var m=" B";
                            // }
                            // if(x=='3'){
                            //     var m=" C";
                            // }
                            // if(x=='4'){
                            //     var m=" D";
                            // }  if(x=='5'){
                            //     var m=" E";
                            // }
                            // if(x=='6'){
                            //     var m=" F";
                            // }
                            var dimension_name = $(this).closest("li").find('.dimension_name').val();
                            var myArr2 = jQuery.parseJSON(dimension_name);
                            var html = '';
                            // html += '<div class="col-md-12">';
                            // html += '<div id="inputFormRow">';
                            // html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                            // html += '<label class="text-uppercase">Dimension  '+myArr2[x-1]+'</label>';
                            // html += '<input type="number" step="any" required name="dimension[]" class="form-control m-input" placeholder="Enter Dimension" autocomplete="off">';
                            // html += '</div>';
                            // html += '</div>';
                            // html += '</div>';
                            html += '<div class="text-uppercase col-md-2"> Dimension '+myArr2[x-1] +'  <input placeholder="Enter Dimension" style="margin-top:3px" type="text" name="dimensionall[]" value="" class="form-control"> </div>';

                            $('#newRow').append(html);
                            x++;

                        }

                    var pasting = $(this).closest("li").find('.pasting').val();
                    var myArr = jQuery.parseJSON(pasting);
                    if(myArr['sidepasting']=='sidepasting'){
                        $("#sidepasting").prop("checked", true);
                    }
                    if(myArr['nopasting']=='nopasting'){
                        $("#nopasting").prop("checked", true);
                    } if(myArr['autolockbottom']=='autolockbottom'){
                        $("#autolockbottom").prop("checked", true);
                    } if(myArr['snaplockbottom']=='snaplockbottom'){
                        $("#snaplockbottom").prop("checked", true);
                    }
                }
                else if($(this).prop("checked") == false){
                    console.log("Checkbox is unchecked.");
                }
            });
            $('#pnclr').click(function() {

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
            $('#glassuv').click(function() {
                if ($(this).prop("checked") == true) {

                    $("#glasslaminated").prop("checked", false);
                    $("#dripoff").prop("checked", false);
                    $("#spotglass").prop("checked", false);
                    $("#mattlamination").prop("checked", false);
                    $("#softtouchlamination").prop("checked", false);

                }

                });
            $('#glasslaminated').click(function() {
                if ($(this).prop("checked") == true) {

                    $("#glassuv").prop("checked", false);
                    $("#dripoff").prop("checked", false);
                    $("#spotglass").prop("checked", false);
                    $("#mattlamination").prop("checked", false);
                    $("#softtouchlamination").prop("checked", false);

                }

            });
            $('#dripoff').click(function() {
                if ($(this).prop("checked") == true) {

                    $("#glassuv").prop("checked", false);
                    $("#spotglass").prop("checked", false);
                    $("#glasslaminated").prop("checked", false);
                    $("#mattlamination").prop("checked", false);
                    $("#softtouchlamination").prop("checked", false);

                }

            });
            $('#spotglass').click(function() {
                if ($(this).prop("checked") == true) {

                    $("#glassuv").prop("checked", false);
                    $("#dripoff").prop("checked", false);
                    $("#glasslaminated").prop("checked", false);


                }

            });
            $('#mattlamination').click(function() {
                if ($(this).prop("checked") == true) {

                    $("#softtouchlamination").prop("checked", false);
                    $("#glassuv").prop("checked", false);
                    $("#dripoff").prop("checked", false);
                    $("#glasslaminated").prop("checked", false);


                }

            });
            $('#softtouchlamination').click(function() {
                if ($(this).prop("checked") == true) {

                    $("#mattlamination").prop("checked", false);
                    $("#glassuv").prop("checked", false);
                    $("#dripoff").prop("checked", false);
                    $("#glasslaminated").prop("checked", false);


                }

            });
            $('#embossing').click(function() {
                if ($(this).prop("checked") == true) {
                    $("#deepembossing").prop("checked", false);
                }

            });        $('#deepembossing').click(function() {
                if ($(this).prop("checked") == true) {
                    $("#embossing").prop("checked", false);
                }

            });
            $('#diecutting').click(function() {
                if ($(this).prop("checked") == true) {
                    $("#gallutation").prop("checked", false);
                }

            });        $('#gallutation').click(function() {
                if ($(this).prop("checked") == true) {
                    $("#diecutting").prop("checked", false);
                }

            });
                $("#newRow").on('click', '.in_mm', function () {


                var convert_unit_check =$(this).find('.convert_unit_check').val();
                // alert(convert_unit_check);

                var thiss=$(this);
            setvalue(thiss);
            if(convert_unit_check == 0)
            {
                var inch =$(this).closest('tr').find('.width').val();

                var convert=inch*25.4;

                if(Number.isInteger(convert))
                {
                    $(this).closest('tr').find('.width').val((convert));
                }else {
                    $(this).closest('tr').find('.width').val((convert.toFixed(1)));
                }

                $(this).closest('tr').find('.convert_unit_check').val(1);
            }


        });
        });
        $('#silver').click(function() {
            // alert('as');
            if ($(this).prop("checked") == true) {
                $("#gold").prop("checked", false);
            }

        });        $('#gold').click(function() {
            if ($(this).prop("checked") == true) {
                $("#silver").prop("checked", false);
            }

        });

    </script>
    <script type="text/javascript">
        var public_var=''
        $(document).ready(function() {
            $('select[name="customer_id"]').on('change',function (){
                 var selection = $(this).find('option:selected');
                   var product = selection.data('product');
                $('select[name="sku_name[]"]').empty();
                $.each(product, function(key, value) {
                    $('select[name="sku_name[]"]').append('<option value="'+ value.product +'">'+ value.product + '</option>');
                });
            });


            $('select[name="customer_id"]').on('change', function() {
                var cid = $(this).val();
                // console.log(cid);
                console.log(cid);
                // var selection = $(this).find('option:selected');
                // var currency = selection.data('currency');
                // //console.log(currency.symbol)
                // let symbol=currency.symbol;
                // let mysymbol="in "+symbol;
                // $('#symbol').html(mysymbol)

                if(cid) {
                    $.ajax({
                        url: public_var+'/admin/myform/ajax/'+cid,
                        type: "GET",
                        dataType: "json",
                        success:function(data) {


                            $('select[name="inv_no"]').empty();

                            $('select[name="inv_no"]').append('<option value="">Select One</option>');
                            $('select[name="inv_no"]').append('<option value="358">0358-2022-12 || Sample</option>');
                            $.each(data, function(key, value) {
                                $('select[name="inv_no"]').append('<option value="'+ value.id +'">'+ value.inv_ref + '        !!   '+ value.heading + '</option>');
                            });


                        }
                    });

                }else{
                    $('select[name="inv_no"]').empty();
                }

            });
        });

    </script>
    <script>
        $('select[name="inv_no"]').on('change', function() {
          var id=$(this).val();

          var path="https://erp.print247.us/admin/us-customer-invoice/"+id+"?type=1";

            $('#viewinv').attr("data-href",path);
        });



            $(document).ready(function(){
            $('.openPopup').on('click',function(){
                var dataURL = $(this).attr('data-href');
                $('.modal-body').load(dataURL,function(){
                    $('#myModal').modal({show:true});
                });
            });
        });
    </script>
@stop
