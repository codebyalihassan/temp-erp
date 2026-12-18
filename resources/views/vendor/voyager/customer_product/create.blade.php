@extends('voyager::master')
@php  $customerset=new App\Models\UsCustomer(); @endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        /*.color{*/
        /*    color: red;*/
        /*}*/
        /*.mb_7{*/
        /*    margin-bottom: 7px;*/
        /*}*/
        /*.pl_4{*/
        /*    padding-left: 4px;*/
        /*}*/
        /*.pl_0{*/
        /*    padding-left: 0px;*/
        /*}*/
        /*.pr_4{*/
        /*    padding-right: 4px;*/
        /*}*/
        /*.pr_0{*/
        /*    padding-right: 0px;*/
        /*}*/
        /*.p_0{*/
        /*    padding: 0px;*/
        /*}*/
        /*.form-control{*/
        /*    border: 1px solid #ccc;*/
        /*}*/
        /*.panel-body .select2-selection {*/
        /*    border: 1px solid #ccc;*/
        /*    border-radius: 2px;*/
        /*}.form-group {*/
        /*     margin-bottom: 12px;*/
        /* }*/
        /*input[type=number]::-webkit-inner-spin-button,*/
        /*input[type=number]::-webkit-outer-spin-button {*/
        /*    -webkit-appearance: none;*/
        /*    margin: 0;*/
        /*}.set_input{*/
        /*     background: none !important;*/
        /*     border: none;*/
        /*     font-size: 16px;*/
        /*     font-weight: bold;*/
        /* }.form-control {*/

        /*      border: none!important;*/
          .table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th {
               padding: 3px;
               line-height: 1.42857143;
               vertical-align: top;
           }
        /*.select2-container--default .select2-selection--single .select2-selection__arrow {*/
        /*    height: 28px;*/
        /*    right: 3px;*/
        /*}*/
        .panel-body .select2-selection {
             /*border: none;*/
         }
        th {
            background-color: black!important;
            color: white !important;
            width: 100px;
            border-radius: 7px;
        }
        td{
            color: black !important;
        }
        .form-control[disabled], .form-control[readonly], fieldset[disabled] .form-control {
            /*background-color: #cbe3ea9e;*/
            opacity: 1;
        }
        .row {
            margin-right: 0px;
            margin-left: 0px;
        }
        .row>[class*=col-] {
            margin-bottom: 0px;
        }
        /*.dtable{*/
        /*    width: 94%;*/
        /*    margin-left: 3%;*/
        /*    border-radius: 2500px;*/
        /*}*/
        /*input{*/
        /*    border: 1px solid black !important;*/
        /*}*/
        /*select{*/
        /*    border: 1px solid black !important;*/
        /*}*/
    </style>

@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Add New Customer Product
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/customer-products')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">
                        {{--<div class="alert alert-danger">--}}
                        {{--<ul>--}}
                        {{--<li></li>--}}
                        {{--</ul>--}}
                        {{--</div>--}}
                        <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Customer Product</legend>
                            {{--<div class="row">--}}

                            <div class="col-md-12">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>
                                    <select class="form-control select2" required name="cus_id" >
                                        <option readonly value="">Select One</option>
                                        @foreach($customer as $cur)
                                            <option value="{{$cur->id}}" >{{$cur->company_name}}   </option>
                                        @endforeach
                                    </select>                                </div>
                            </div>
{{--                            <div class="col-md-6">--}}
{{--                                <div class="form-group" >--}}
{{--                                    <label class="font-weight-bold" for="name">Image:<span class="color">*</span></label>--}}
{{--                                    <input type="file" name="image" accept="image/*">                              </div>--}}
{{--                            </div>--}}



                        <table id="acc_table">
                            <thead>
                            <tr>

                                <th style="width: 40px;text-align: center">#</th>
                                <th style="width: 300px;text-align: center">Name</th>
                                <th style="width: 400px;text-align: center"> Stain </th>
                                <th style="width: 400px;text-align: center">Flavour </th>
                                <th style="width: 400px;text-align: center">Type </th>
                                <th style="width: 200px;text-align: center">Image </th>
                                <th style="width: 50px;text-align: center">Action</th>

                                {{--                                                    <th style="width: 150px;">Action</th>--}}
                                {{--<th>Delete</th>--}}

                            </tr>
                            </thead>
                            <tbody id="acc_table" class="acc1">
                            @for($i=1; $i<=1;$i++ )

                                <tr>
                             <input type="hidden" class="findparent" value="acc_table{{$i}}" >
                                    <td>
                                        <input type="number" readonly value="{{$i}}" style="color: black !important;"  name="" placeholder=""  class="form-control serial">
                                    </td>
                            <td style="width: 800px;text-align: center">
                                <input type="text" step="any" required name="name[]" placeholder=""  class="form-control name">
                            </td>
                            <td style="width: 200px;text-align: center">
                                <input type="text" step="any" name="c1[]" placeholder=""  class="form-control ">
                            </td>
                            <td style="width: 200px;text-align: center">
                                <input type="text" step="any" name="c2[]" placeholder=""  class="form-control ">
                            </td>
                            <td style="width: 200px;text-align: center">
                                <input type="text" step="any" name="c3[]" placeholder=""  class="form-control ">
                            </td>
                            <td style="width: 200px;text-align: center"><input type="file" name="image[]" accept="image/*"></td>
                            <td style="width: 50px;text-align: center"></td>
                            </tr>
                            @endfor
                            </tbody>

                        </table>
                            <div class="col-md-12">
                                <button type="button" id="btn2" value="1" class="btn btn-success pull-right">Add New Item</button>
                            </div>
                            {{--</div>--}}


                        <!-- panel-body -->

                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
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
    $("#acc_table").on('click', '.btnDelete', function () {

        $(this).closest('tr').remove();

    });
    $("#addline").click(function(){


        $("#acc_table").append('<tr><td><div class="panel-body"><legend class="" style="">Add Ship To Details</legend> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label> <input type="text" required class="form-control" name="sname[]" placeholder="Enter Customer Name"> </div> </div> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label> <input type="text" required class="form-control" name="scompany_name[]" placeholder="Enter Company Name"> </div> </div> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label> <input type="text" required class="form-control" name="saddress[]" placeholder="Enter Customer Address"> </div> </div><div class="col-md-2"><div class="form-group" ><label class="font-weight-bold" for="name">City:<span class="color">*</span></label><input type="text" required class="form-control" name="scity[]" placeholder="Enter City"></div></div><div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name[]">State:<span class="color">*</span></label><input type="text" required class="form-control" name="sstate[]" placeholder="Enter State[]"></div></div> <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Postal Code:<span class="color">*</span></label> <input type="text" required class="form-control" name="szipcode[]" placeholder="Enter Postal Code"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Phone#:<span class="color">*</span></label> <input type="text" required class="form-control" name="sphone_no[]" placeholder="Enter Customer Phone NO"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Email:</label> <input type="email" class="form-control" name="semail[]" placeholder="Enter Customer Email"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Website:</label> <input type="text" class="form-control" name="swebsite[]" placeholder="Enter Customer Website"> </div> <div class="form-group" ><button type="button" class=\"btnDelete btn btn-danger pull-right \" style=\"margin-top: 0px; \" > <i class=\"voyager-trash\"></i>  </button></div></div></div></td><td> <button style="margin-top: 0px" type="button" class="active btn btn-danger btn4"> <i class="voyager-trash"></i>  </button></td><tr>');

        $('#acc_table tr:last').find('select').select2({ width: '200px' })
    });
    $("#btn2").click(function(){
        var i=0;
        var x=$('#acc_table').find('.count').length;
        x=parseInt(x)+1;
        // alert(x);
        for (i=0; i<=0;i++)
        {
            $("#acc_table").append('<tr> <td> <input type="number" readonly value="{{$i}}" style="color: black !important;"  name="" placeholder=""  class="form-control serial"> </td> <td style="width: 800px;text-align: center"> <input type="text" step="any" required name="name[]" placeholder=""  class="form-control name"> </td> <td style="width: 200px;text-align: center"> <input type="text" step="any" name="c1[]" placeholder=""  class="form-control "> </td> <td style="width: 200px;text-align: center"> <input type="text" step="any" name="c2[]" placeholder=""  class="form-control "> </td> <td style="width: 200px;text-align: center"> <input type="text" step="any" name="c3[]" placeholder=""  class="form-control "> </td> <td style="width: 200px;text-align: center"><input type="file" name="image[]" accept="image/*"></td><td style="width: 50px;text-align: center"> <button style="margin-top: 0px" type="button" class="active btn btn-danger btn4"> <i class="voyager-trash"></i>  </button></td> </tr>');
            var selectorParant = $('select').select2();
        }
        //
        var thiss=$('#count'+x).closest('tr').find('.commodity');
        asad(thiss);

    });
    $(document).on('click', '.btn4', function () {

        $(this).closest('tr').remove();

        // $('.btnDelete').click(function() {
        //     $(this).parent('div').remove();
    });


</script>
@stop
