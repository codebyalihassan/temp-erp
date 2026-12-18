@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrderImg::first(); @endphp
@can('edit',$jobcardss)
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
        Edit Sale Return
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form role="form"
                          class="form-edit-add"
                          action="{{url('admin/sale_return/'.$invoice->id)}}"
                          method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <input type="hidden" name="_method" value="POST">

                        <!-- CSRF TOKEN -->
                         @csrf
                        <div class="panel-body">

                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Customer  Name</label>


                                <select class="form-control select2" required name="cname">
                                    <option readonly value="">Select One</option>
                                    @foreach($customer as $cust)
                                        <option value="{{$cust->id}}" {{($cust->id == $invoice->customer_id) ? 'Selected' : ''}}>{{$cust->company_name}}</option>
                                    @endforeach
                                </select>

                            </div>
                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Invoice No</label>
                                <select name="inv_no" class="form-control" required>
                                    @foreach($invoice_filter as $filter)
                                        <option value="{{$filter->id}}" {{($filter->id == $invoice->parent_id) ? 'Selected' : ''}}>{{$filter->heading}}</option>
                                    @endforeach
                                </select>

                            </div>


                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Ammount</label><input  type="number" step="any" class="form-control" name="amount" placeholder="Enter Amount" value="{{$invoice->total}}">
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Date</label><input  type="date" class="form-control" name="date"  value="{{date('Y-m-d', strtotime($invoice->date))}}">
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Refrense Number</label><input  type="text" class="form-control" name="ref_no" placeholder="Enter Refrense Number" value="{{$invoice->Refrense_number}}">
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" for="name">Attach Proof</label>
                                <div data-field-name="name">
                                    <a href="#" class="voyager-x remove-single-image" style="position:absolute;"></a>
                                    <img src="{{asset('storage/'.$invoice->attach_proof)}}"
                                         style="max-width:200px; height:auto; clear:both; display:block; padding:2px; border:1px solid #ddd; margin-bottom:10px;">
                                </div><input    type="file" name="img" accept="image/*">
                            </div>


                        </div><!-- panel-body -->

                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">Save</button>
                        </div>
                    </form>



                </div>
            </div>
        </div>
    </div>

    <!-- End Delete File Modal -->


    <!-- Javascript Libs -->



    <!-- End Image Modal -->

    <!-- End Delete File Modal -->

    <!-- Move Files Modal -->

@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
{{--    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>--}}

<script type="text/javascript">
    $(document).ready(function() {
        var public_var='/app-print247/public'
        $('select[name="cname"]').on('change', function() {
            var cid = $(this).val();
            // console.log(cid);
            console.log(cid);

            if(cid) {
                $.ajax({
                    url: public_var+'/admin/myform/ajax/'+cid,
                    type: "GET",
                    dataType: "json",
                    success:function(data) {


                        $('select[name="inv_no"]').empty();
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

</script>

@stop
