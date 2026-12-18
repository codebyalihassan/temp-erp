
@php
    $enable=0;
@endphp
@extends('voyager::master1')
@php  $jobcardss=App\Models\UsCustomerOrderLastest::first(); @endphp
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
            label2{
                color: black;
            }
            .chk{
                width: 12%;
            }
            .panel-body .select2-selection {
                border: 1px solid black;
                background: #F7F7F9;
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

            .check_img > ul > li > label2 {
                border: 1px solid #fff;
                padding: 8px;
                display: block;
                position: relative;
                margin: 5px 20px;
                cursor: pointer;
            }

            label2:before {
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

            label2 img {
                height: 125px;
                width: 175px;
                transition-duration: 0.2s;
                transform-origin: 50% 50%;
            }

            :checked + label2 {
                border-color: #ddd;
            }

            :checked + label2:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked + label2 img {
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
            label2{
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
            label2{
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

            /*.col-md-1 {*/
            /*    width: 12%;*/
            /*}*/
        </style>
        <style>
            .form-control {
                background-color: #F7F7F9 !important;
            }    .select2 {
                     background-color: #F7F7F9 !important;
                 }
            td{
                background: #F7F7F9 !important;
            }
            .selected-checkbox {
                /*background-color: yellow !important;*/
                /*opacity: 0.5;*/
                color: #0400ff !important;
                font-weight: bolder !important;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Price Calculator 2
        </p>

    @stop

    @section('content')
        {{--        <div class="modal fade" id="dieline" style="display: none">--}}
        {{--            <div class="modal-dialog modal-lg">--}}
        {{--                <div class="modal-content">--}}
        {{--                    <div class="modal-body">--}}
        {{--                        <form action="{{url('admin/us-customer-order-latests/create_order')}}" method="post" enctype="multipart/form-data">--}}
        {{--                            {{ csrf_field() }}--}}
        {{--                            <div class="modal-header">--}}
        {{--                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">--}}
        {{--                                    <span aria-hidden="true"></span></button>--}}
        {{--                                <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">--}}

        {{--                                    <strong style="font-weight: bold">Note!</strong>  Check Dieline--}}
        {{--                                </h4>--}}

        {{--                            </div>--}}
        {{--                            <div id="asslide">--}}
        {{--                                --}}{{--                                            <div id="myCarousel" class="carousel slide" data-ride="carousel">--}}
        {{--                                --}}{{--                                                <ol class="carousel-indicators">--}}
        {{--                                --}}{{--                                                    <li data-target="#myCarousel" data-slide-to="0" class="active"></li>--}}
        {{--                                --}}{{--                                                    <li data-target="#myCarousel" data-slide-to="1"></li>--}}
        {{--                                --}}{{--                                                    <li data-target="#myCarousel" data-slide-to="2"></li>--}}
        {{--                                --}}{{--                                                </ol>--}}
        {{--                                --}}{{--                                                <div class="carousel-inner">--}}
        {{--                                --}}{{--                                                    <div class="item active">--}}
        {{--                                --}}{{--                                                        <img class="d-block w-100" src="https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/dylasis%2FMay_2022%2Fboxes%20jpegs-01.jpg?alt=media&token=c511c9cd-aa58-4c68-aeba-f0498a6e9bfc" alt="First slide">--}}
        {{--                                --}}{{--                                                        <div class="carousel-caption">--}}
        {{--                                --}}{{--                                                            <h3>New York</h3>--}}
        {{--                                --}}{{--                                                            <p>We love the Big Apple!</p>--}}
        {{--                                --}}{{--                                                        </div>--}}
        {{--                                --}}{{--                                                    </div>--}}
        {{--                                --}}{{--                                                    <div class="item">--}}
        {{--                                --}}{{--                                                        <img class="d-block w-100" src="https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/dylasis%2FMay_2022%2Fboxes%20jpegs-01.jpg?alt=media&token=c511c9cd-aa58-4c68-aeba-f0498a6e9bfc" alt="Second slide">--}}
        {{--                                --}}{{--                                                    </div>--}}
        {{--                                --}}{{--                                                    <div class="item">--}}
        {{--                                --}}{{--                                                        <img class="d-block w-100" src="https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/dylasis%2FMay_2022%2Fboxes%20jpegs-01.jpg?alt=media&token=c511c9cd-aa58-4c68-aeba-f0498a6e9bfc" alt="Third slide">--}}
        {{--                                --}}{{--                                                    </div>--}}
        {{--                                --}}{{--                                                </div>--}}
        {{--                                --}}{{--                                                <a class="left carousel-control" href="#myCarousel" data-slide="prev">--}}
        {{--                                --}}{{--                                                    <span class="glyphicon glyphicon-chevron-left"></span>--}}
        {{--                                --}}{{--                                                    <span class="sr-only">Previous</span>--}}
        {{--                                --}}{{--                                                </a>--}}
        {{--                                --}}{{--                                                <a class="right carousel-control" href="#myCarousel" data-slide="next">--}}
        {{--                                --}}{{--                                                    <span class="glyphicon glyphicon-chevron-right"></span>--}}
        {{--                                --}}{{--                                                    <span class="sr-only">Next</span>--}}
        {{--                                --}}{{--                                                </a>--}}
        {{--                                --}}{{--                                            </div>--}}
        {{--                            </div>--}}


        {{--                            <div class="modal-footer">--}}
        {{--                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>--}}

        {{--                            </div>--}}
        {{--                        </form>--}}
        {{--                    </div>--}}

        {{--                </div>--}}
        {{--                <!-- /.modal-content -->--}}
        {{--            </div>--}}
        {{--            <!-- /.modal-dialog -->--}}
        {{--        </div>--}}

        @include('vendor.voyager.us_customer_order_leatest.head')
        <div class="modal fade" id="dieline" style="display: none;width: 80%">
            <div class="modal-dialog modal-md">
                <div class="modal-content" style="width: 50%;">
                    <div class="modal-body">
                        <form action="{{url('admin/us-customer-order-latests/create_order')}}" method="post" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true"></span>
                                </button>
                                <h4 class="modal-title alert alert-danger" style="text-align: center; margin-bottom: 0px;">
                                    <strong style="font-weight: bold;">Note!</strong> Check Dieline
                                </h4>
                            </div>
                            <div id="asslide" >
                                <!-- Your carousel code goes here -->
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content edit-add container-fluid">

            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered" >
                        <!-- form start -->
                        <form action="{{url('admin/us-customer-order-latests/calculate_price/'.$order_taking->id)}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            {{ method_field('put') }}
                            <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <div class="MuiBox-root css-0">
                                    <div class="MuiGrid-root css-1hp6q6g-MuiGrid-root">
                                        <div
                                            class="MuiGrid-root MuiGrid-item MuiGrid-grid-xs-12 MuiGrid-grid-md-6 css-13i4rnv-MuiGrid-root">
                                            <div
                                                style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                                                <div><h3
                                                        class="MuiTypography-root MuiTypography-h4 css-168jlij-MuiTypography-root">
                                                        Price Calculator</h3><h4
                                                        class="MuiTypography-root MuiTypography-subtitle1 css-1ivw4cf-MuiTypography-root"
                                                        style="height:0px">Order # 0167-2023-04</h4></div>
                                                <img src="/img/qr.png" alt="QR code"
                                                     style="margin-left:1rem;height:80px"></div>
                                        </div>
                                    </div>
                                    <hr class="MuiDivider-root MuiDivider-fullWidth css-15enno9-MuiDivider-root">
                                </div>
                                {{--<div class="row">--}}
                                <h3>Company details</h3>
                                @php
                                    $pricesplit=1;
                                @endphp
                                @include('vendor.voyager.us_customer_order_leatest.company_detail', ['isMobileCalculator' => true])







                                <table class="table table-striped fulltable" id="myTable">
                                    <thead>

                                    </thead>
                                    <tbody id="acc_table" >

                                    @foreach(($order_taking->order_Detail) as $key11=>$order_detail)

                                        {{--@dd($sku_qty[0]);--}}{{--@dd($sku_qty);--}}
                                        <tr class="count" data="{{$key11}}">
                                            <td>
                                                <div class="MuiBox-root css-1opm0co"
                                                     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                                    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                                        <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                            Projects {{$key11+1}}</h5></div>

                                                </div>
                                                @php
                                                    $response=$order_detail->sinalite_detail;
  //                                                  dd($response);
                                                @endphp
{{--                                                @include('vendor.voyager.us_customer_order_leatest.viewcontent')--}}
                                                @include('vendor.voyager.us_customer_order_leatest.price_calulate_sku')
                                                @include('vendor.voyager.us_customer_order_leatest.edit_processing')






                                            </td>
                                        </tr>



                                    @endforeach

                                    </tbody>
                                </table>
                                {{--                            <div class="col-md-12">--}}
                                {{--                                <div class="form-group">--}}
                                {{--                                    <label2 class="font-weight-bold">Any Special Requirment:</label2>--}}
                                {{--                                    <textarea class="form-control" name="special_requirement" rows="6">{{($order_taking->special_requirement)}}</textarea>--}}
                                {{--                                </div>--}}
                                {{--                            </div>--}}



                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary save">{{ "Update" }}</button>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')






    <script>
        $(document).on('change', '.shipping_charges_select', function () {
            // alert('as')
            var name=$(this).val();
            if(name=='The shipping charge will be applied separately.'){
                $(this).closest('tr').find('.shipping_charges').prop('readonly', false);
            }else{
                $(this).closest('tr').find('.shipping_charges').prop('readonly', true);
                $(this).closest('tr').find('.shipping_charges').val(0);


            }



        });

        $('#dieline').on('shown.bs.modal', function (event) {

            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var val = button.data('img'); // Extract info from data-* attributes
            // console.log(vals,'ass')
            let img='<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';

            img = img + '<a  href="' + val.file + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + val.file + '" ><div class="carousel-caption" > <h3 style="color: black">'+val.job_name+'</h3> <h3 style="color: black">Area: '+val.area+'</h3> </a></div> </div>';


            img=img+'</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            // alert(img);
            // alert(slide);

            $("#asslide").html(img);


            // $(".text").html("Area= "+val.area+".");
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);

            // modal.find('.modal-body #customer_email').val(customer_email);
        });

        $(document).ready(function() {


            var checkboxes = document.querySelectorAll('input[type="checkbox"]');

            checkboxes.forEach(function(checkbox) {
                if (checkbox.checked) {
                    console.log('ok');

                    var label = checkbox.closest('label');
                    if (label) {
                        label.classList.add('selected-checkbox');
                    }
                }
            });


        });

    </script>

    <script>
        $(document).on('keyup', '.no_of_sku', function () {
            $(this).closest('tr').find('.countsku').remove();
            var number=$(this).val();
            var text = $('#sku').html();
            var x=1;
            while(x<number) {
                $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td>' + text + '</td></tr>');
                x=x+1;
            }
            var text=$(this).closest('tr').find('.project_name').val();
            $(this).closest('tr').find('.sku_name').val(text);


        });

    </script>



@stop
