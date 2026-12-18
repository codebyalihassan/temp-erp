@extends('voyager::master')
@php  $jobcardss=App\Models\UsPackingList::first(); @endphp
@can('add',$jobcardss)
@section('css')
    <style>
        .color{
            color: red;
        }
        .mb_7{
            margin-bottom: 7px;
        }
        .pl_4{
            padding-left: 4px;
        }
        .pl_0{
            padding-left: 0px;
        }
        .pr_4{
            padding-right: 4px;
        }
        .pr_0{
            padding-right: 0px;
        }
        .p_0{
            padding: 0px;
        }
        .form-control{
            border: 1px solid #ccc;
        }
        .panel-body .select2-selection {
            border: 1px solid #ccc;
            border-radius: 2px;
        }.form-group {
             margin-bottom: 12px;
         }
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }.set_input{
             background: none !important;
             border: none;
             font-size: 16px;
             font-weight: bold;
         }.form-control {

              border: none!important;
          }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th {
               padding: 3px;
               line-height: 1.42857143;
               vertical-align: top;
           }
        /*.select2-container--default .select2-selection--single .select2-selection__arrow {*/
        /*    height: 28px;*/
        /*    right: 3px;*/
        /*    display: none;*/
        /*}*/
        /*.panel-body .select2-selection {*/
        /*     border: none;*/
        /* }*/
        th {
            background-color: black!important;
            color: white !important;
        }
        .form-control[disabled], .form-control[readonly], fieldset[disabled] .form-control {
            background-color: #cbe3ea9e;
            opacity: 1;
        }.form-control {
             color: #76838f;
             background-color: #cbe3ea9e!important;
             background-image: none;
             border: 1px solid #e4eaec;
             font-weight: bolder;
         }
        .row {
            margin-right: 0px;
            margin-left: 0px;
        }
        .row>[class*=col-] {
            margin-bottom: 0px;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Packing List
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-lg-1 "></div>
            <div class="col-lg-10 col-md-12">

                <div class="panel panel-bordered" >
                    <!-- form start -->
                    <form action="{{url('admin/us-packing-lists/'.$packing_list->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        {{method_field('put')}}
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Us Packing List</legend>
                            {{--<div class="row">--}}
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Packing List#:<span class="color">*</span></label>


                                    <h4>{{$packing_list->packing_ref}}</h4>

                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                    <div>
                                        @php
                                            echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($packing_list->packing_ref  , "C128",2,50) . '" alt="barcode"   />';
                                        @endphp
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                    <select class="form-control select2 customer" required name="customer_id">
                                        <option readonly value="">Select One</option>
                                        @foreach($customers as $customer)
                                            <option @if($packing_list->customer_id == $customer->id) selected @endif data-customer_ship_to="{{$customer->customer_ship_to}}" value="{{$customer->id}}">{{$customer->company_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Select Ship To:<span class="color">*</span></label>
                                    &nbsp;&nbsp; <label style="margin-bottom: 0px"><input type="checkbox" @if(!$packing_list->ship_to) checked @endif class="same_as" value="">&nbsp;Same as</label>
                                    <select class="form-control select2 ship_to" required name="ship_to">
                                        <option readonly value="">Select One</option>
                                        @foreach($ship_tos as $ship_to)
                                            <option @if($packing_list->ship_to == $ship_to->id) selected @endif value="{{$ship_to->id}}">{{$ship_to->company_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Select Shipment:<span class="color"></span></label>
                                    <select class="form-control select2" name="shipment_id">
                                        <option value="">Select One</option>
                                        @foreach($shipments as $shipment)
                                        <option @if(@$packing_list->shipment_id == $shipment->id) selected @endif value="{{$shipment->id}}">{{$shipment->tracking_number}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Date:<span class="color">*</span></label>
                                    <input value="{{$packing_list->date}}" type="date" class="form-control" readonly name="date">
                                </div>
                            </div>
                            </div>
                            <div class="row">
                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Ship Via:<span class="color">*</span></label>
                                    <input value="{{$packing_list->ship_via}}" type="text" class="form-control"  name="ship_via">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">WayBill No:<span class="color">*</span></label>
                                    <input value="{{$packing_list->waybill_no}}" type="text" class="form-control"  name="waybill_no">
                                </div>
                            </div>
                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Inv No.<span class="color">*</span></label>
                                        <input value="{{$packing_list->inv_no}}" type="text" class="form-control"  name="inv_no">
                                    </div>
                                </div>

                            </div>


                            <table class="table table-striped bg-dark" id="myTable">
                                <thead>
                                <tr>
                                    <th style="width: 40px;text-align: center">Ctn#</th>
                                    <th style="width: 400px;text-align: center">Commodity</th>
                                    <th style="width: 80px;text-align: center">No of Ctn</th>
                                    <th style="width: 80px;text-align: center">Qty per Ctn</th>
                                    <th style="width: 80px;text-align: center">Unit</th>
                                    <th style="width: 80px;text-align: center">Wt per Ctn</th>
                                    <th style="width: 80px;text-align: center">Box Size</th>
                                    <th style="width: 50px;text-align: center"></th>
                                    <th style="width: 50px;text-align: center">Dims</th>
                                    <th style="width: 50px;text-align: center"></th>
                                </tr>
                                </thead>
                                <tbody id="acc_table">
                                @if(count($packing_list->packingDetail)>0)
                                    @foreach($packing_list->packingDetail as $key=> $detail)
                                        <tr>

                                            <td>
                                                <input type="number" readonly value="{{$key+1}}" name="" placeholder=""
                                                       class="form-control serial">
                                                <input type="hidden" name="packing_detail_id[]" value="{{$detail->id}}">
                                            </td>
                                            <td>
                                                <input type="text" name="commodity[]" placeholder="" value="{{$detail->commodity}}"
                                                       class="form-control commodity">
                                            </td>

                                            <td>
                                                <input type="number" step="any" name="no_of_ctn[]" placeholder="" value="{{$detail->no_of_ctn}}"
                                                       class="form-control no_of_ctn">
                                            </td>
                                            <td>
                                                <input type="number" step="any" name="qty_per_ctn[]" placeholder="" value="{{$detail->qty_per_ctn}}"
                                                       class="form-control qty_per_ctn">
                                            </td>
                                            <td>
                                                <select class="form-control" name="type[]" >
                                                    <option value="">Please Select</option>

                                                    <option  @if($detail->type=='Sets') selected @endif value="Sets">Sets</option>
                                                    <option @if($detail->type=='Pieces') selected @endif value="Pieces">Pieces</option>

                                                </select>

                                            </td>
                                            <td>
                                                <input type="number" step="any" name="wt_per_ctn[]" placeholder="" value="{{$detail->wt_per_ctn}}"
                                                       class="form-control wt_per_ctn">
                                            </td>
                                            <td>
                                                <select class="form-control size" name="box_type_id[]" >
                                                    <option value="">Please Select</option>
                                                    @foreach($box_size as $size)
                                                        <option @if($detail->box_type_id == $size->id) selected @endif value="{{$size->id}}" data-size="{{$size}}">{{$size->name}}</option>
                                                    @endforeach
                                                    <option @if($detail->box_type_id == "other") selected @endif value="other">Other</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" step="any" name="dimsL[]" placeholder="L" value="{{$detail->dimsL}}"
                                                       class="form-control length dims1">

                                            </td>
                                            <td>
                                                <input type="number" step="any" name="dimsW[]" placeholder="W" value="{{$detail->dimsW}}"
                                                       class="form-control width dims2">

                                            </td>
                                            <td>
                                                <input type="number" step="any" name="dimsH[]" placeholder="H" value="{{$detail->dimsH}}"
                                                       class="form-control height dims3">

                                            </td>


                                        </tr>

                                    @endforeach
                                @endif
                                @php
                                    $count = count($packing_list->packingDetail);

                                @endphp
                                @for($i=$count+1; $i<=10;$i++ )
                                    <tr>

                                        <td>
                                            <input type="number" readonly value="{{$i}}"  name="" placeholder=""  class="form-control serial">
                                            <input type="hidden" name="packing_detail_id[]" value="">
                                        </td>
                                        <td>
                                            <input type="text" name="commodity[]" placeholder=""  class="form-control commodity">
                                        </td>
                                        {{--                                    <td>--}}
                                        {{--                                        <input type="number" step="any"  name="hs_code[]" placeholder=""  class="form-control hs_code">--}}
                                        {{--                                    </td>--}}
                                        <td>
                                            <input type="number" step="any" name="no_of_ctn[]" placeholder=""  class="form-control no_of_ctn">
                                        </td>
                                        <td>
                                            <input type="number" step="any" name="qty_per_ctn[]" placeholder=""  class="form-control qty_per_ctn">
                                        </td>
                                        <td>
                                            <select class="form-control" name="type[]" >
                                                <option value="">Please Select</option>

                                                <option value="Sets">Sets</option>
                                                <option value="Pieces">Pieces</option>

                                            </select>

                                        </td>
                                        <td>
                                            <input type="number" step="any" name="wt_per_ctn[]" placeholder=""  class="form-control wt_per_ctn">
                                        </td>
                                        <td>
                                            <select class="form-control size" name="box_type_id[]" >
                                                <option value="">Please Select</option>
                                                @foreach($box_size as $size)
                                                    <option value="{{$size->id}}" data-size="{{$size}}">{{$size->name}}</option>
                                                @endforeach
                                                <option value="other">Other</option>
                                            </select>
                                        </td>

                                        <td>
                                            <input type="number" step="any" name="dimsL[]" placeholder="L"  class="form-control length dims1">

                                        </td>
                                        <td>
                                            <input type="number" step="any" name="dimsW[]" placeholder="W"  class="form-control width dims2">

                                        </td>
                                        <td>
                                            <input type="number" step="any" name="dimsH[]" placeholder="H"  class="form-control height dims3">

                                        </td>


                                    </tr>

                                @endfor



                                </tbody>
                            </table>

                            <div class="col-md-12">
                                <button type="button" id="btn1" value="1" class="btn btn-success pull-right">Add Further lines</button>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="font-weight-bold">Any Special Requirment:</label>
                                    <textarea class="form-control" name="special_requirement" rows="6">{{$packing_list->special_requirement}}</textarea>
                                </div>
                            </div>


                            <div class="col-md-12">
                                <button type="submit" id="save" {{--onClick="valthis()"--}} class="btn btn-primary generate save">{{'Update'}}</button>
                            </div>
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
            var i=0;
            for (i=0; i<=4;i++)
            {
                $("#acc_table").append("<tr>\n" +
                    "\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" readonly value=\"{{$i}}\"  name=\"\" placeholder=\"\"  class=\"form-control serial\">\n" +
                    "                                       <input type=\"hidden\" name=\"packing_detail_id[]\" value=\"\">\n"+
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"text\" name=\"commodity[]\" placeholder=\"\"  class=\"form-control commodity\">\n" +
                    "                                    </td>\n" +
                    // "                                    <td>\n" +
                    // "                                        <input type=\"number\" step=\"any\"  name=\"hs_code[]\" placeholder=\"\"  class=\"form-control hs_code\">\n" +
                    // "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"no_of_ctn[]\" placeholder=\"\"  class=\"form-control no_of_ctn\">\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"qty_per_ctn[]\" placeholder=\"\"  class=\"form-control qty_per_ctn\">\n" +
                    "                                    </td>\n" +
                    "                           <td>\n"+
                    "<select class=\"form-control\" name=\"type[]\" required><option value=\"\">Please Select</option>\n" +
                    " <option value='Sets'>Sets</option> <option value='Pieces'>Pieces</option> </select> \n"+
                    "</td>\n"+
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"wt_per_ctn[]\" placeholder=\"\"  class=\"form-control wt_per_ctn\">\n" +
                    "                                    </td>\n" +
                    `<td>` +
                    `<select class="form-control type size" name="box_type_id[]">`+
                    `<option value="">Please Select</option>` +
                    `@foreach($box_size as $size)` +
                    `<option value="{{$size->id}}" data-size="{{$size}}">{{$size->name}}</option>` +
                    `@endforeach` +
                    `<option value="other">Other</option>` +
                    `</select>` +

                    `</td>` +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"dimsL[]\" placeholder=\"L\"  class=\"form-control length dims1\">\n" +
                    "\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"dimsW[]\" placeholder=\"W\"  class=\"form-control width dims2\">\n" +
                    "\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"dimsH[]\" placeholder=\"H\"  class=\"form-control height dims3\">\n" +
                    "\n" +
                    "                                    </td>\n" +
                    "\n" +
                    "\n" +
                    "                                </tr>");
                // var selectorParant = $('select').select2();
                // $('.acc_table').append(selectorParant);

            }
            serial();

        });
        $(document).on('change','.size',function(){
            var value=$(this).val();
            console.log(value)
            var row=$(this).closest('tr');
            if (value == 'other'){
                row.find('.length').val('');
                row.find('.width').val('');
                row.find('.height').val('');
                row.find('.length').attr('readonly',false);
                row.find('.width').attr('readonly',false);
                row.find('.height').attr('readonly',false);
            }else {
                var selection = $(this).find(':selected');
                var box_size = selection.data('size');
                console.log(box_size)
                row.find('.length').val(box_size.length);
                row.find('.width').val(box_size.width);
                row.find('.height').val(box_size.height);
            }


        })
        function serial(){
            var i=0;
            $('tr').each(function () {
                $(this).find(".serial").val(i);
                i++;

            })
        }
        $('.same_as').on('click',(function () {
            if($(".same_as").is(':checked')){
                $('.ship_to').attr('disabled',true);
                $('.ship_to').empty();

            }else {
                $('.ship_to').attr('disabled',false);
                var selection = $('.customer option:selected');
                var customer_ship_to = selection.data('customer_ship_to');
                console.log(customer_ship_to)
                var div=$('.ship_to');
                div.empty();
                div.append('<option value="">Select One</option>');
                $.each(customer_ship_to, function( index, value ) {
                    div.append('<option value='+value.id+'>'+value.company_name+'</option>');
                });
            }
        }));

        $(document).ready(function (){
            if($(".same_as").is(':checked')){

                $('.ship_to').attr('disabled',true);
                $('.ship_to').empty();

            }else {
                $('.ship_to').attr('disabled',false);
            }
        });

        $('.customer').on('change',function (){
            var selection = $(this).find('option:selected');
            var customer_ship_to = selection.data('customer_ship_to');
            console.log(customer_ship_to)
            var div=$('.ship_to');
            div.empty();
            div.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option value='+value.id+'>'+value.company_name+'</option>');
            });
        });
        // $(document).ready(function (){
        //     var selection = $(this).find('.customer option:selected');
        //     var customer_ship_to = selection.data('customer_ship_to');
        //     console.log(customer_ship_to,selection.val())
        //     var div=$('.ship_to');
        //     div.empty();
        //     div.append('<option value="">Select One</option>');
        //     $.each(customer_ship_to, function( index, value ) {
        //         div.append('<option value='+value.id+'>'+value.company_name+'</option>');
        //     });
        // });

        function input_required() {

            $('tr').each(function () {
                // var desp="";
                //
                //     find the combat elements in the current row and sum it




                var commodity =$(this).find('.commodity').val();
                var hs_code =$(this).find('.hs_code').val();
                var no_of_ctn =$(this).find('.no_of_ctn').val();
                var qty_per_ctn =$(this).find('.qty_per_ctn').val();
                var wt_per_ctn =$(this).find('.wt_per_ctn').val();
                var dims1 =$(this).find('.dims1').val();
                var dims2 =$(this).find('.dims2').val();
                var dims3 =$(this).find('.dims3').val();

                console.log('a');
                if(commodity != ""){
                    // alert('a')
                    $(this).find('.commodity').prop('required',true);
                    $(this).find('.hs_code').prop('required',true);
                    $(this).find('.no_of_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.wt_per_ctn').prop('required',true);
                    $(this).find('.dims1').prop('required',true);
                    $(this).find('.dims2').prop('required',true);
                    $(this).find('.dims3').prop('required',true);
                }
                else if(commodity == "")
                {
                    $(this).find('.commodity').prop('required',false);
                    $(this).find('.hs_code').prop('required',false);
                    $(this).find('.no_of_ctn').prop('required',false);
                    $(this).find('.qty_per_ctn').prop('required',false);
                    $(this).find('.qty_per_ctn').prop('required',false);
                    $(this).find('.wt_per_ctn').prop('required',false);
                    $(this).find('.dims1').prop('required',false);
                    $(this).find('.dims2').prop('required',false);
                    $(this).find('.dims3').prop('required',false);
                }
                if(no_of_ctn != ""){
                    $(this).find('.commodity').prop('required',true);
                    $(this).find('.hs_code').prop('required',true);
                    $(this).find('.no_of_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.wt_per_ctn').prop('required',true);
                    $(this).find('.dims1').prop('required',true);
                    $(this).find('.dims2').prop('required',true);
                    $(this).find('.dims3').prop('required',true);
                }
                if(qty_per_ctn != ""){
                    $(this).find('.commodity').prop('required',true);
                    $(this).find('.hs_code').prop('required',true);
                    $(this).find('.no_of_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.wt_per_ctn').prop('required',true);
                    $(this).find('.dims1').prop('required',true);
                    $(this).find('.dims2').prop('required',true);
                    $(this).find('.dims3').prop('required',true);
                }


            });


        }

        $(document).keyup(function () {
            input_required();
        });

        $("#myTable").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();


            // $('.btnDelete').click(function() {
            //     $(this).parent('div').remove();
        });



    </script>

    {{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>--}}



    <script>
        document.querySelector("#today").valueAsDate = new Date();
        // var date = new Date();
        //
        // //   date.setDate(date.getDate() - 30);
        // document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 20);
    </script>
@stop
