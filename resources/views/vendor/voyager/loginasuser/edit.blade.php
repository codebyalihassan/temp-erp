@extends('voyager::master')
@php  $role_check=App\VendorPurchaseOrder::first(); @endphp
@if($role_check==null)
    @php  $role_check=App\Vendor::first(); @endphp
@endif
@can('edit',$role_check)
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
            border: 1px solid black !important;
        }
        .panel-body .select2-selection {
            border: 1px solid black;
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
             border: 1px solid black;
             font-size: 16px;
             font-weight: bold;
         }.form-control {

              border:  1px solid  !important
          }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th {
               padding: 3px;
               line-height: 1.42857143;
               vertical-align: top;
               /*width: 185px;*/
           }
        /* .product{*/
        /*    width: 500px !important;*/
        /*}*/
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
            /*background-color: #cbe3ea9e;*/
            opacity: 1;
        }.form-control {
             color: #76838f;
             /*border: 1px solid black;*/
             /*background-color: #cbe3ea9e!important;*/
             /*background-image: none;*/
             border: 1px solid black;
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
        Edit The Talent Space
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-lg-1 "></div>
            <div class="col-lg-10 col-md-12">

                <div class="panel panel-bordered" >
                    <!-- form start -->
                    <form action="{{url('admin/the-talent-spaces/'.$data->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                    {{ csrf_field() }}
                    {{method_field('PUT')}}                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style=""> Edit The Talent Space</legend>
                            {{--<div class="row">--}}

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Company_name:<span class="color">*</span></label>
                                        <input  type="text" class="form-control" value="{{$data->company_name}}"  name="name">


                                    </div>
                                </div>


                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Email:<span class="color">*</span></label>
                                        <input  type="email" class="form-control" value="{{$data->email}}"  name="email">
                                    </div>
                                </div>       <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Phone Number:<span class="color">*</span></label>
                                        <input  type="tel" class="form-control" value="{{$data->phone_number}}"  name="phone_number">
                                    </div>
                                </div>       <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label>
                                        <input  type="text" class="form-control" value="{{$data->address}}"  name="address">
                                    </div>
                                </div>
                            </div>  <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Time Start:<span class="color">*</span></label>
                                        <input  type="time" class="form-control" value="{{$data->time}}"  name="time">
                                    </div>
                                </div>
                            </div>








                            <table class="table table-striped bg-dark" id="myTable">
                                <thead>
                                <tr>

                                    <th style="width: 20px" >No#</th>

                                    <th >Name</th>
                                    <th >Action</th>
                                    {{--<th>Delete</th>--}}

                                </tr>
                                </thead>
{{--                                @dd($data);--}}
                                <tbody id="acc_table">
@foreach($data->detail as $key=>$dt)
    <tr>

                                        <td>
                                            <input type="number" readonly value="{{$key+1}}"  name="" placeholder=""  class="form-control serial">
                                            <input type="hidden" readonly value="{{$dt->id}}"  name="deleteid[]" placeholder=""  class="form-control">
                                        </td>
                                        <td>
                                            <select name="ep_code[]" class="form-control select2">
                                                @foreach($employe as $dts)
                                                    <option value="{{$dts->id}}" @if($dt->ep_code==$dts->id) selected @endif >{{$dts->full_name}}</option>

                                                @endforeach
                                            </select>
                                        </td>
        @if($key==0)
                                        <td><button style="margin-top: 0px"  type="button" class="active btn btn-success " id="btn1"> + </button></td>
        @else
            <td><button style="margin-top: 0px"  type="button" class="active btn btn-danger btn3" > <i class="voyager-trash"></i>  </button></td>
        @endif


                                    </tr>

                                @endforeach



                                </tbody>
                            </table>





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
        $(document).on('click','.checknew',function(){
            if($(this).prop('checked')) {
                $(this).closest('tr').find('.new_rate').removeAttr('readonly');
            } else {
                $(this).closest('tr').find('.new_rate').attr('readonly', true);
                $(this).closest('tr').find('.new_rate').val('');
                $(this).closest('tr').find('.qty').val(0);
                $(this).closest('tr').find('.line_total').val(0);

            }
        });

        $(document).on('click', '.btn3', function () {
            // alert('as');
            $(this).closest('tr').remove();
            serial();


            // $('.btnDelete').click(function() {
            //     $(this).parent('div').remove();
        });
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

            var x=0;
            $('tr').each(function () {

                $(this).closest('tr').find('.commodity').attr('name','commodity'+x+'[]');

                x++;
            });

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

        $("#btn1").click(function(){
            var i=0;
            for (i=0; i<=0;i++)
            {
                $("#acc_table").append('<tr>                                              <input type="hidden" readonly value=""  name="deleteid[]" placeholder=""  class="form-control"> <td> <input type="number" readonly value="{{$key+1}}"  name="" placeholder=""  class="form-control serial"> </td> <td> <select name="ep_code[]" class="form-control select2"> @foreach($employe as $dt) <option value="{{$dt->id}}">{{$dt->full_name}}</option> @endforeach </select> </td> <td><button style="margin-top: 0px"  type="button" class="active btn btn-danger btn3" > <i class="voyager-trash"></i>  </button></td></tr>');
                $('#acc_table .select2').select2(
                    {

                        //-^^^^^^^^--- update here
                        tags: true,
                        placeholder: "Select an Option",
                        allowClear: true,
                        width: '100%'
                    });                // $('.acc_table').append(selectorParant);

            }
            var selection = $('.vendor').find('option:selected');
            console.log(selection);
            var vendor = selection.val();
            // alert(selection);
            board_ajax($(this),vendor);
            serial();

        });



        {{--$("#btn1").click(function(){--}}
        {{--    var i=0;--}}
        {{--    for (i=0; i<=0;i++)--}}
        {{--    {--}}
        {{--        $("#acc_table").append('<tr> <input type="hidden"  value=""  name="detaildelete[]" placeholder=""  class="form-control "> <td> <input type="number" readonly value="{{$key}}"  name="" placeholder=""  class="form-control serial"> </td> <td ><select class="form-control select2 product"   name="product[]" placeholder="Please Select" ><option>Please Select</option>@foreach($product as $itemvendor) @php $key=$itemvendor->productsss->type; @endphp <option  value="{{$itemvendor->id}}" data-price="{{$itemvendor->productsss->rate}}">{{$itemvendor->productsss->$key->item_name}}</option> @endforeach </select> </td> <td> <input type="number" step="any" name="qty[]"  placeholder=""  class="form-control qty"> </td><td> <input type="text" step="any" name="description[]" placeholder=""  class="form-control description"> </td> <td> <input type="number" step="any" name="old_rate[]" placeholder=""  class="form-control old_rate" readonly> </td> <td> <input type="number" step="any" name="new_rate[]" readonly placeholder=""  class="form-control new_rate"> </td>   <td> <input type="checkbox" style="font-size: 20px" class="checknew"  name="checked{{$key}}" value="1"> </td>  <td> <input type="number" step="any" name="line_total[]" readonly placeholder=""  class="form-control line_total"> </td><td><button style="margin-top: 0px"  type="button" class="active btn btn-danger btn3" > <i class="voyager-trash"></i>  </button></td></tr>');--}}
        {{--        $('#acc_table .select2').select2(--}}
        {{--            {--}}

        {{--                //-^^^^^^^^--- update here--}}
        {{--                tags: true,--}}
        {{--                placeholder: "Select an Option",--}}
        {{--                allowClear: true,--}}
        {{--                width: '100%'--}}
        {{--            });                // $('.acc_table').append(selectorParant);--}}

        {{--    }--}}
        {{--    var selection = $('.vendor').find('option:selected');--}}
        {{--    console.log(selection);--}}
        {{--    var vendor = selection.val();--}}
        {{--    // alert(selection);--}}
        {{--    // board_ajax($(this),vendor);--}}
        {{--    serial();--}}

        {{--});--}}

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
            console.log(customer_ship_to)
            var div=$('.ship_to');
            div.empty();
            div.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option value='+value.id+'>'+value.company_name+'</option>');
            });
        });


        $('.vendor').on('change',function (){
            var vendor = $(this).val();
            // alert(selection);
            board_ajax($(this),vendor)

        });
        $(document).on('change','.product',function () {
            var selection = $(this).find('option:selected');
            // console.log(selection);
            var price = selection.data('price');
/*
            alert(price);
*/

            // console.log(price);
// alert(price);            // alert(selection);
            $(this).closest('tr').find('.old_rate').val(price);
// alert('as');
        });
        $('#acc_table').on('change','.commodity',function (){
// alert('a');
            var newItem = $(this).val();
            var selection = $(this).find('option:selected');
            var val = [];

            $(this).find('option:selected').each(function(i){
                val[i] = $(this).data('qty');
            });
            var sum = val.reduce(function(a, b){
                return a + b;
            }, 0);

// console.log(sum);
            $(this).closest('tr').find('.no_of_sku').val(sum);
            if(sum>0){
                $(this).closest('tr').find('.no_of_sku').attr('readonly', true);

            }
            // var thiss=
            total($(this));

            var td= $(this).closest('td');
            if(newItem== -1 ) {
                $(this).closest('tr').find('.no_of_sku').val('0');

                $(this).closest('tr').find('.no_of_sku').attr('readonly', false);

                // var idIndex = $(this).closest('tr').index()

                $(this).closest('tr').find('.slt2').empty();
                // td.append('ass')

                // $('#newItem'+idIndex).append('<input type="text" id="" name="item_name[]" placeholder="Enter Item Name" required class="form-control item_name filter "><span  class="placeholder">Double Tap  </span>')
                td.append('<div class="input-group selectChangeDiv ">\n' +
                    '      <input type="text" list="jobitems"  name="commodity[]"  style="border-right: 0px;" placeholder="Enter Item Name" required class="form-control commodity jn">\n' +

                    '      <span style=" color: blue;background: transparent; border: 1px solid black; border-left: 0px;" class="input-group-addon selectChange"  >Double Click Here</span>\n' +
                    '    </div>');


                // $("#jobitems").empty();

                // getitems();



            }
//             var newItem = $(this).val()
//             var td= $(this).closest('td');
//             // alert('as');
//             if(newItem== -1 ) {
// // alert('as');
//                 var idIndex = $(this).closest('tr').index()
//
//                 $(this).closest('tr').find('.commodity').empty();
//
//                 // $('#newItem'+idIndex).append('<input type="text" id="" name="item_name[]" placeholder="Enter Item Name" required class="form-control item_name filter "><span  class="placeholder">Double Tap  </span>')
//                 $('.commodity').append('<div class="input-group selectChangeDiv ">\n' +
//                     '      <input type="text" list="jobitems"  name="job_name[]"  style="border-right: 0px;" placeholder="Enter Item Name" required class="form-control job_name jn">\n' +
//                     ' <datalist id="jobitems" >   </datalist> \n' +
//
//                     '      <span style=" color: blue;background: transparent; border: 1px solid black; border-left: 0px;" class="input-group-addon selectChange"  >Double Click Here</span>\n' +
//                     '    </div>')
//
//                 // $(this).closest('tr').find('.slt').empty();
//
//                 // $("#jobitems").empty();
//
//
//
//
//             }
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
            // var selectorParant = $('select').select2({width:'100%'});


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
                // if(commodity != ""){
                //     // alert('a')
                //     $(this).find('.commodity').prop('required',true);
                //     $(this).find('.hs_code').prop('required',true);
                //     $(this).find('.no_of_ctn').prop('required',true);
                //     $(this).find('.qty_per_ctn').prop('required',true);
                //     $(this).find('.qty_per_ctn').prop('required',true);
                //     $(this).closest('tr').find('.no_of_sku').prop('required',true);
                //     $(this).closest('tr').find('.qty_per_sku').prop('required',true);
                //     $(this).closest('tr').find('.total_sku').prop('required',true);                    $(this).find('.wt_per_ctn').prop('required',false);
                //     $(this).find('.wt_per_ctn').prop('required',true);
                //     $(this).find('.dims1').prop('required',true);
                //     $(this).find('.dims2').prop('required',true);
                //     $(this).find('.dims3').prop('required',true);
                // }
                // else if(commodity == "")
                // {
                //     $(this).find('.commodity').prop('required',false);
                //     $(this).find('.hs_code').prop('required',false);
                //     $(this).find('.no_of_ctn').prop('required',false);
                //     $(this).find('.qty_per_ctn').prop('required',false);
                //     $(this).closest('tr').find('.no_of_sku').prop('required',true);
                //     $(this).closest('tr').find('.qty_per_sku').prop('required',true);
                //     $(this).closest('tr').find('.total_sku').prop('required',true);                    $(this).find('.wt_per_ctn').prop('required',false);
                //     $(this).find('.dims1').prop('required',false);
                //     $(this).find('.dims2').prop('required',false);
                //     $(this).find('.dims3').prop('required',false);
                // }
                if(no_of_ctn != ""){
                    $(this).find('.qty_per_ctn').prop('required',false);

                    $(this).closest('tr').find('.commodity').prop('required',true);
                    $(this).closest('tr').find('.hs_code').prop('required',true);
                    $(this).closest('tr').find('.no_of_ctn').prop('required',true);
                    $(this).closest('tr').find('.no_of_sku').prop('required',true);
                    $(this).closest('tr').find('.qty_per_sku').prop('required',true);
                    $(this).closest('tr').find('.total_sku').prop('required',true);
                    $(this).closest('tr').find('.wt_per_ctn').prop('required',true);
                    $(this).closest('tr').find('.dims1').prop('required',true);
                    $(this).closest('tr').find('.dims2').prop('required',true);
                    $(this).closest('tr').find('.dims3').prop('required',true);
                }
                if(commodity != ""){
                    $(this).closest('tr').find('.commodity').prop('required',true);
                    $(this).closest('tr').find('.hs_code').prop('required',true);
                    $(this).closest('tr').find('.no_of_ctn').prop('required',true);
                    $(this).closest('tr').find('.no_of_sku').prop('required',true);
                    $(this).closest('tr').find('.qty_per_sku').prop('required',true);
                    $(this).closest('tr').find('.total_sku').prop('required',true);

                    $(this).closest('tr').find('.wt_per_ctn').prop('required',true);
                    $(this).closest('tr').find('.dims1').prop('required',true);
                    $(this).closest('tr').find('.dims2').prop('required',true);
                    $(this).closest('tr').find('.dims3').prop('required',true);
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

        $(document).on('keyup','.qty',function () {
            var qty = $(this).val();
            var old_rate = $(this).closest('tr').find('.old_rate').val();
            var new_rate = $(this).closest('tr').find('.new_rate').val();
            // alert(new_rate);

            if (new_rate == "") {
                $(this).closest('tr').find('.line_total').val(old_rate * qty);
            } else {
                $(this).closest('tr').find('.line_total').val(new_rate * qty);

            }
        });
        $(document).on('keyup','.new_rate',function () {
            var new_rate = $(this).val();
            var old_rate = $(this).closest('tr').find('.old_rate').val();
            var qty = $(this).closest('tr').find('.qty').val();
            // alert(new_rate);

            if (new_rate == "") {
                $(this).closest('tr').find('.line_total').val(old_rate * qty);
            } else {
                $(this).closest('tr').find('.line_total').val(new_rate * qty);

            }
        });
        function board_ajax(thiss,vendor)
        {
            $.ajax({

                url: public_var+'/admin/vendorajax/'+vendor,
                type: "GET",
                dataType: "json",

                success: function(data){
// alert(data);
                    // $('.required_material1').attr({
                    //     "max":'28',
                    // });

                    //var opts = $.parseJSON(data);

                    $(".old_rate").val(0);
                    $(".new_rate").val();
                    $(".qty").val(0);
                    $(".product option").remove();
                    $('.product').append('<option value="">Select here</option>');
                    $.each(data, function(i, d) {
                        console.log(d);                        // You will need to alter the below to get the right values from your json object.  Guessing that d.id / d.modelName are columns in your carModels data

                        $('.product').append('<option value="' + d.id + '"  data-price="' + d.price + '">'+ d.name + '</option>');


                    });


                }


            });
        }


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
