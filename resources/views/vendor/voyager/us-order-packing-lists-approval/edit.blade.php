@extends('voyager::master')
@php  $jobcardss=App\CustomerProduct::first(); @endphp
@can('edit',$jobcardss)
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
            width: 100px;
            border-radius: 7px;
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
        .dtable{
            width: 94%;
            margin-left: 3%;
            border-radius: 2500px;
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
                    <form action="{{url('admin/us-order-packing-lists/'.$packing_list->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        @method('put')
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Edit Packing List</legend>
                            {{--<div class="row">--}}
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Packing List#:<span class="color">*</span></label>


                                    <h4>PL-{{sprintf('%04d',$list_id)}}{{'-'}}{{date('Y-m',strtotime($packing_list->date))}}</h4>

                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                    <div>
                                        @php
                                            echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$list_id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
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
                                                @if(Auth::user()->hasRole('director'))
                                                    <option data-customer_ship_to="{{$customer->customer_ship_to}}" @if($customer->id==$packing_list->customer_id) selected @endif data-order="{{$customer->customer_order}}" value="{{$customer->id}}">{{$customer->company_name}}</option>
                                                @else
                                                    <option data-customer_ship_to="{{$customer->customer_ship_to}}" @if($customer->id==$packing_list->customer_id) selected @endif data-order="{{$customer->customer_order2}}" value="{{$customer->id}}">{{$customer->company_name}}</option>
                                                @endif                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Select Ship To:<span class="color">*</span></label>
                                        &nbsp;&nbsp; <label style="margin-bottom: 0px"><input type="checkbox" class="same_as" value="">&nbsp;Same as</label>
                                        <select class="form-control select2 ship_to" required name="ship_to">
                                            <option readonly value="">Select One</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Us Order ID:<span class="color">*</span></label>
                                        @php
                                           $data= json_decode($packing_list->order_id)
                                        @endphp
{{--                                        @dd($data);--}}
                                        <select class="form-control select2 order" required name="order_id[]" multiple>
                                            <option readonly value="">Select One</option>

                                            @foreach($us as $customer_order)
                                                <option data-sku="{{$customer_order->sku_name}}"   data-sku2='{{$customer_order->sku_qty}}' {{is_array($data) && in_array(json_decode($customer_order->id),$data) ? 'selected' : '' }} value="{{$customer_order->id}}">{{sprintf('%04d',@$customer_order->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$customer_order->job_date))}} || {{$customer_order->order_takingDetail[0]->job_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Date:<span class="color">*</span></label>
                                        <input id="today" type="date" class="form-control" value="{{$packing_list->date}}" readonly name="date">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Ship VIA:<span class="color">*</span></label>
                                        <input type="text" class="form-control" value="{{$packing_list->ship_via}}"  name="ship_via">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Waybill #:<span class="color">*</span></label>
                                        <input type="text" class="form-control" value="{{$packing_list->waybill_no}}" name="waybill_no">
                                    </div>
                                </div>
                            </div>





                            <table class="table table-striped" id="myTable11">
                                {{--                                <thead>--}}

                                {{--                                </thead>--}}
                                <tbody id="acc_table11">
                                @foreach($packing_list->packingDetail as $key=>$dt)
                                <tr class="count"><td>
                                        <div class="col-md-10">
                                            {{--                                <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;background-color: black;color: white;margin-bottom: 1px">Carton # 1  <button type="button"   class="btn btn-success pull-right dublicate">Duplicate</button></h3>--}}
                                            <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;"><span class="combi">COMBINATION {{$key+1}}</span>  <span class="pull-right">No of Ctn</span></h3>
                                        </div>
                                        <div class="col-md-2 p_4">
                                            <input type="number" name="no_of_ctn[]" value="{{$dt->no_of_ctn}}" required="" class="form-control no_of_ctn" placeholder="Enter Number of Ctn">
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group" >
                                                <label class="font-weight-bold" for="name">Weight Per Ctn:<span class="color">*</span></label>
                                                <input type="text" class="form-control" value="{{$dt->wt_per_ctn}}"  name="wt_per_ctn[]">
                                                <input type="hidden" class="form-control" value="{{$dt->id}}"  name="detailid[]">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group" >
                                                <label class="font-weight-bold" for="name">BOX Size:<span class="color">*</span></label>
                                                <select class="form-control type size" name="box_type_id[]">
                                                    <option value="">Please Select</option>
                                                    @foreach($box_size as $size)
                                                        <option value="{{$size->id}}" @if($size->id==$dt->box_type_id) selected @endif data-size="{{$size}}">{{$size->name}}</option>
                                                    @endforeach
                                                    <option @if("other"==$dt->box_type_id) selected @endif value="other">Other</option>
                                                </select>                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group" >
                                                <label class="font-weight-bold" for="name">Dimension L:<span class="color">*</span></label>
                                                <input type="number" step="any" value="{{$dt->dimsL}}" readonly name="dimsL[]" placeholder="L(cm)"  class="form-control dims1">



                                            </div>
                                        </div>              <div class="col-md-2">
                                            <div class="form-group" >
                                                <label class="font-weight-bold" for="name">Dimension W:<span class="color">*</span></label>

                                                <input type="number" step="any" readonly value="{{$dt->dimsW}}"  name="dimsW[]" placeholder="W(cm)"  class="form-control dims2">



                                            </div>
                                        </div>              <div class="col-md-2">
                                            <div class="form-group" >
                                                <label class="font-weight-bold" readonly="" for="name">Dimension H:<span class="color">*</span></label>



                                                <input type="number" step="any" name="dimsH[]" value="{{$dt->dimsH}}"  placeholder="H(cm)"  class="form-control dims3">

                                            </div>
                                        </div>


                                        <table class="table table-striped bg-dark dtable" id="myTable">
                                            <thead>
                                            <tr>

                                                <th style="width: 40px;text-align: center">#</th>
                                                <th style="width: 800px;text-align: center">Commodity</th>
                                                <th style="width: 80px;text-align: center">Qty </th>
                                                <th style="width: 50px;text-align: center">Action</th>

                                                {{--                                                    <th style="width: 150px;">Action</th>--}}
                                                {{--<th>Delete</th>--}}

                                            </tr>
                                            </thead>
                                            <tbody id="acc_table" class="acc1">
                                            @php
                                            $commoditys=json_decode($dt->commodity);
                                            $qtys=json_decode($dt->qty);
                                            @endphp
                                            @foreach($commoditys as $x=>$commodity)
{{--@dd($commodity)--}}
{{--@if($key==1)--}}
{{--@dd($commodity);--}}
{{--@endif--}}
                                                @for($i=1; $i<=1;$i++ )

                                                <tr>
                                                    <input type="hidden" class="findparent" value="acc_table{{$i}}" >
                                                    <td>
                                                        <input type="number" readonly value="{{$i}}"  name="" placeholder=""  class="form-control serial">
                                                    </td>
                                                    <td>
                                                        {{--                                        <input type="text" name="commodity[]" placeholder=""  class="form-control commodity">--}}
                                                        <div class="slt2">
{{--                                                            @dd($option);--}}
                                                            <select class="form-control select2 commodity"   name="commodity[]" placeholder="Please Select" >

                                                                @foreach($option as $us)

                                                                    <option @if(str_replace("-"," ",$us['commodity'])==str_replace("-"," ",$commodity)) selected @endif>{{$us['commodity']}}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </td>
                                                    {{--                                    <td>--}}
                                                    {{--                                        <input type="number" step="any"  name="hs_code[]" placeholder=""  class="form-control hs_code">--}}
                                                    {{--                                    </td>--}}

                                                    <td>
                                                        <input type="number" step="any" name="qty[]" value="{{$qtys[$x]}}" placeholder=""  class="form-control qty">
                                                    </td>


                                                    <td>
                                                        @if($x==0)
                                                        <button type="button"  id="btn1" value="1" class="btn btn-success pull-right btn111">+</button>
                                                        @endif
                                                    </td>


                                                </tr>
                                            @endfor
                                            @endforeach
                                            </tbody>

                                        </table>
                                    </td></tr>
                                @endforeach

                                </tbody>
                            </table>

                            <div class="col-md-12">
                                <button type="button" id="btn2" value="1" class="btn btn-success pull-right">Add New Carton</button>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="font-weight-bold">Any Special Requirment:</label>
                                    <textarea class="form-control" name="special_requirement"  rows="6">{{$packing_list->special_requirement}}</textarea>
                                </div>
                            </div>


                            <div class="col-md-12">
                                <button type="submit" id="save" {{--onClick="valthis()"--}} class="btn btn-primary generate save">{{ __('Generate') }}</button>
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
            input_required();

//             var x=0;
//             $('tr').each(function () {
//
//                 $(this).closest('tr').find('.commodity').attr('name','commodity'+x+'[]');
//
// x++;
//             });
            // alert('as');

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



        $(document).on('click','.btn111',function (){
            // $(".btn111").click(function(){
            var i=0;
            var x=$('#acc_table11 tr').length;
            var z=$(this).closest('table').find('#acc_table tr').length;
            var rowindex=$(this).parent('table').index()
            console.log(rowindex);
            z=z+1;
            x=parseInt(x)+1;
            // alert(x);
            for (i=0; i<=0;i++)
            {
                $(this).closest('table').find(".acc1").append('<tr> <input type="hidden" class="findparent"  value="acc_table{{$i}}" > <td> <input type="number" readonly value="'+z+'"  name="" placeholder=""  class="form-control serial"> </td> <td> {{--                                        <input type="text" name="commodity[]" placeholder=""  class="form-control commodity">--}} <div class="slt2">                                        <select class="form-control select2 commodity" id="as'+x+'"   name="commodity[]" placeholder="Please Select" > </div> </td> {{--                                    <td>--}}{{--                                        <input type="number" step="any"  name="hs_code[]" placeholder=""  class="form-control hs_code">--}}{{--                                    </td>--}} <td> <input type="number" step="any" name="qty[]" placeholder=""  class="form-control qty"> </td>  </tr>');
                var selectorParant = $('select').select2();
                $('.acc_table11').append(selectorParant);
            }
            var thiss=$('#as'+x);
            asad(thiss);

        });
        $("#btn2").click(function(){
            var i=0;
            var x=$('#acc_table11').find('.count').length;
            x=parseInt(x)+1;
            // alert(x);
            for (i=0; i<=0;i++)
            {
                $("#acc_table11").append('<tr class="count"><td>          <div class="col-md-10"> {{--                                <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;background-color: black;color: white;margin-bottom: 1px">Carton # 1  <button type="button"   class="btn btn-success pull-right dublicate">Duplicate</button></h3>--}} <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;"><span class="combi">COMBINATION '+x+'</span>  <span class="pull-right">No of Ctn</span></h3> </div> <div class="col-md-2 p_4"> <input type="number" name="no_of_ctn[]" value="1" required="" class="form-control no_of_ctn" placeholder="Enter Number of Ctn"> </div> <div class="col-md-3"> <div class="form-group" > <label class="font-weight-bold" for="name">Weight Per Ctn:<span class="color">*</span></label> <input type="text" class="form-control"  name="wt_per_ctn[]"> <input type="hidden" class="form-control" value=""  name="detailid[]"></div> </div>            <div class="col-md-3"> <div class="form-group" > <label class="font-weight-bold" for="name">BOX Size:<span class="color">*</span></label><select class="form-control type size" name="box_type_id[]"><option value="">Please Select</option>@foreach($box_size as $size)<option value="{{$size->id}}" data-size="{{$size}}">{{$size->name}}</option>@endforeach<option value="other">Other</option></select>                                            </div> </div><div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold"  for="name">Dimension L:<span class="color">*</span></label> <input type="number" readonly step="any" name="dimsL[]" placeholder="L(cm)"  class="form-control dims1"> </div> </div>              <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Dimension W:<span class="color">*</span></label> <input type="number" step="any" name="dimsW[]" placeholder="W(cm)"  class="form-control dims2" readonly> </div> </div>              <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Dimension H:<span class="color">*</span></label> <input type="number" step="any" name="dimsH[]" readonly placeholder="H(cm)"  class="form-control dims3"> </div> </div> <table class="table table-striped bg-dark   dtable" id="myTable"> <thead> <tr> <th style="width: 40px;text-align: center">#</th> <th style="width: 800px;text-align: center">Commodity</th> <th style="width: 80px;text-align: center">Qty </th> <th style="width: 50px;text-align: center">Action</th> {{--                                                    <th style="width: 150px;">Action</th>--}}{{--<th>Delete</th>--}} </tr> </thead> <tbody id="acc_table" class="acc1"> @for($i=1; $i<=1;$i++ ) <tr> <input type="hidden" class="findparent" id="count'+x+'" value="acc_table{{$i}}" > <td> <input type="number" readonly value="{{$i}}"  name="" placeholder=""  class="form-control serial"> </td> <td> {{--                                        <input type="text" name="commodity[]" placeholder=""  class="form-control commodity">--}} <div class="slt2">                                        <select class="form-control select2 commodity"   name="commodity[]" placeholder="Please Select" > </div> </td> {{--                                    <td>--}}{{--                                        <input type="number" step="any"  name="hs_code[]" placeholder=""  class="form-control hs_code">--}}{{--                                    </td>--}} <td> <input type="number" step="any" name="qty[]" placeholder=""  class="form-control qty"> </td> <td> <button type="button" id="btn1" value="1" class="btn btn-success pull-right btn111">+</button> </td> </tr> @endfor </tbody> </table> </td></tr>');
                var selectorParant = $('select').select2();
            }
            //
            var thiss=$('#count'+x).closest('tr').find('.commodity');
            asad(thiss);

        });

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

        $('.customer').on('change',function (){
            var selection = $(this).find('option:selected');
            var customer_ship_to = selection.data('customer_ship_to');
            var order = selection.data('order');

            console.log(customer_ship_to)
            var div=$('.ship_to');
            var div2=$('.order');

            div.empty();
            div2.empty();

            div.append('<option value="">Select One</option>');
            div2.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option value='+value.id+'>'+value.company_name+'</option>');
            });
            $.each(order, function( index, value ) {
//                 var arr = Object.values(value);
// console.log(value);
                div2.append('<option data-sku='+value.sku_name.replaceAll(' ','-ali-')+'  data-sku2='+value.sku_qty+' value='+value.id+'>'+value.order_ref+' || '+value['order_taking_detail'][0].job_name+'</option>');
            })
        });


        $('.order').on('change',function (){
            var div=$('.commodity');

            div.empty();

            var data=[];
            asad(div);
            // console.log(data);
            //
            //
            // console.log(sku)
            //
            // div.append('<option value="">Select One</option>');
            //
            // div.append('<option value="-1">New Sku..?*</option>')

        });
        function asad(div){
            $('.order>option:selected').each(function () {
                var $this = $(this);
                var selection = $(this).find('option:selected');
                // alert('as');
                selection=selection['prevObject'];
                var sku = selection.data('sku');
                var sku2 = selection.data('sku2');
                console.log(sku,sku2);
                var new_sku=sku;
                var sku_qty=sku2;
                $('.new').remove();
                $.each(new_sku, function( index, value ) {
                    div.append('<option data-qty='+sku_qty[index]+' value='+value.replaceAll('-ali-','-')+'>'+value.replaceAll('-ali-',' ')+'</option>');
                });

            });
        }

        $('#myTable').on('change','.commodity',function () {
            var divname=$(this).closest('tr').find('.findparent').val();
            var div=$('#'+divname);
            var x=0;
            div.closest('tbody').find('.new').remove();

            $(this).closest('tr').find('.commodity>option:selected').each(function () {
                var selection = $(this).find('option:selected');
                // alert('as');
                selection=selection['prevObject'];
                console.log(selection);

                var selectorParant = $('select').select2();
                $('.acc_table').append(selectorParant);



            });
        });



        $('#acc_table').on('dblclick','.selectChange',function (){
            var td =  $(this).closest('td');
            var selection =$('.order').find('option:selected');
            var sku = selection.data('sku');
            console.log(selection);

            var new_sku=JSON.parse(sku.sku_name);
            var sku_qty=JSON.parse(sku.sku_qty);
// alert(sku);
            console.log(sku)
            $(this).closest('tr').find('.commodity option').remove();
            $(this).closest('tr').find('.commodity').append('<option value="-1">New Job..?*</option>')


            var div=$(this).closest('tr').find('.slt2');
            div.empty();
            console.log(div)
            var as='<select class="form-control select2 commodity"   name="commodity[]" placeholder="Please Select" multiple>';
            //  var div2=$(this).find('.commodity');
            // alert(div2);
            // console.log('as');
            // console.log(div2);
            // console.log('as');

            $.each(new_sku, function( index, value ) {
// alert(value);
                as=as+'<option data-qty='+sku_qty[index]+' value='+value.replaceAll(' ','-')+'>'+value.replaceAll(' ','-')+'</option>';
            });
            // alert(as);
            as=as+'<option value="-1">New Sku..?*</option></select>';
            div.append(as);

            {{--            var thiss = $(this)--}}
            {{--            $(this).closest('tr').find('.commodity option').remove();--}}
            {{--            // $(this).closest('tr').find('.commodity').append('<option value="">Select One:</option>')--}}
            {{--            $(this).closest('tr').find('.commodity').append('<option value="-1">New Job..?*</option>')--}}

            {{--            // jobnames();--}}
            {{--            // $(this).remove();--}}
            {{--            // $(this).closest('.selectChangeDiv').remove();--}}
            {{--            // td.empty();--}}
            {{--            // var idIndex = $(this).closest('tr').index()--}}
            {{--            // $('#newItem'+idIndex).append('<input type="text" id="" name="item_name[]" placeholder="Enter Item Name" required class="form-control item_name filter "><span  class="placeholder">Double Tap  </span>')--}}

            var selectorParant = $('select').select2();
            $('.acc_table').append(selectorParant);
            var selectorParant = $('select').select2({width:'100%'});


            $(this).closest('.selectChangeDiv').remove();
            // alert('"'+thisId+'"')
        })
        $('.qty_per_sku').keyup(function() {
            var thiss=$(this);
            total(thiss);
        });
        $('.no_of_sku').keyup(function() {
            var thiss=$(this);
            total(thiss);
        });

        function total(thiss){
            // $(this)=thiss;
            var qty = thiss.closest('tr').find('.qty_per_sku').val();
            var no = thiss.closest('tr').find('.no_of_sku').val();

            thiss.closest('tr').find('.total_sku').val(qty*no);
        }

        function input_required() {
            var x=0;
            // var y=$('#acc_table11 tr').length;
            // alert(y);
            $('#acc_table11').find('.count').each(function () {
                x++;
                // alert('a');
                // $('input[name="descricao"]').attr('name', 'title');
                $(this).closest('tr').find('.commodity').attr('name','commodity'+x+'[]');
                $(this).closest('tr').find('.qty').attr('name','qty'+x+'[]');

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

        $(document).on('change','.size',function(){
            // alert
            var value=$(this).val();
            console.log(value)
            var row=$(this).closest('tr');
            if (value == 'other'){
                row.find('.dims1').val('');
                row.find('.dims2').val('');
                row.find('.dims3').val('');
                row.find('.dims1').attr('readonly',false);
                row.find('.dims2').attr('readonly',false);
                row.find('.dims3').attr('readonly',false);
            }else {
                var selection = $(this).find(':selected');
                var box_size = selection.data('size');
                console.log(box_size)
                row.find('.dims1').val(box_size.length);
                row.find('.dims2').val(box_size.width);
                row.find('.dims3').val(box_size.height);
                row.find('.dims1').attr('readonly',true);
                row.find('.dims2').attr('readonly',true);
                row.find('.dims3').attr('readonly',true);
            }


        })

        $(".dublicate").click(function(){

            var $tr    = $(this).closest('.count');
            var $clone = $tr.clone();
            $clone.find(':text').val('');
            $tr.after($clone);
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
