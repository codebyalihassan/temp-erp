@extends('voyager::master')
@php  $jobcardss=new App\Models\UsCustomerOrderLastest(); @endphp
{{--@dd($jobcardss)--}}
@can('browse',$jobcardss)

    @section('page_header')
        <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">

        <style>
            .mySlides {
                display: none;
            }


            .color {
                color: red;
            }

            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;
            }

            label {
                color: black;
            }

            .chk {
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

            .btn_set {
                margin-top: 25%;
                /*font-size: 12px;*/
                padding: 6px 7px 6px 7px;
            }

            #errmsg {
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

            .qtyss {
                color: green;
            }

            /*.font-weight-bold {*/
            /*    font-weight: 500 !important;*/
            /*    display: block;*/
            /*    !* font-size: 14px; *!*/
            /*    white-space: nowrap;*/
            /*    overflow: hidden;*/
            /*    text-overflow: ellipsis;*/
            /*}*/
            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="checkbox"][id^="cb"] {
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
            }

            .pms_input {
                width: 75%;
                display: inline;
                height: 28px;
                border-radius: 5px;
            }

            .pms_chk {
                width: 12%;
                display: inline;
            }

            .select2-container--default .select2-results__option[aria-disabled=true] {
                color: white;
                background-color: #ccc;
            }

            .table {
                width: 100%;
                max-width: 100%;
                margin-bottom: 0px;
            }

            .row {
                margin-right: 0px;
                margin-left: 0px;
            }

            .row > [class*=col-] {
                margin-bottom: 0px;
            }

            th {
                background: #efefef !important;
            }
        </style>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-7" style="margin-bottom: 0px">

                    <p class="page-title">
                        <i class="voyager-news"></i>
                        Actual Query Detail from Print247
                    </p>

                    {{--                @can('addnewbutton',@$jobcardss)--}}


                    {{--                    <a href="{{url('admin/us-customer-order-latests/create')}}" class="btn btn-success" id="ok" style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;"--}}
                    {{--                        --}}{{--                   data-toggle="modal"--}}
                    {{--                        --}}{{--                   data-target="#create_us_customer"--}}
                    {{--                    >--}}
                    {{--                        <i class="voyager"></i>  <span>Create Query Request</span>--}}
                    {{--                    </a>--}}
                    {{--                    @endcan--}}
                </div>


                <div class="col-md-5" style="margin-bottom: 0px;text-align: end">
                    <img src="https://erp.print247.us/images/qr.png" style="height: 100px;padding: 10px;">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-12">


                    <div class="panel panel-bordered">

                        <div class="panel-body">
                            @php
                                $data=$query->shopprint247_order_json;
                                $order=json_decode($data);
                            @endphp
                            @foreach($order->order_items as $item_key=> $item)
                                <div class="col-lg-4 col-lx-4">
                                    <div class="order-info">
                                        <h4 class="text-center pb-4">PRODUCT INFORMATION</h4>


                                        <table class="table">

                                            <tr class="">
                                                <td><b>Product:</b></td>
                                                <td style="display: flex;align-items: center; cursor: pointer;  justify-content: space-between">
                                                    <a href="#">  {{@$item->product->title}}   </a>
                                                    <img height="30px" width="30px" class="toggledetail" data-action="1"
                                                         src="https://print247.biztekapps.com/storage/photos/1/iconclosed.png"></img>
                                                </td>
                                            </tr>
                                            @if(isset($item->product->main_image))
                                            <tr class="">
                                                <td><b>Mian Image:</b></td>
                                                <td>
                                                    <img height="130px" width="100px" class="toggledetail"
                                                         data-action="1"
                                                         src="{{$item->product->main_image}}"></img>
                                                </td>
                                            </tr>
                                            @endif
                                            @if(isset($item->product->photo))
                                                <tr class="">
                                                    <td><b>Detail Images:</b></td>
                                                    <td>
                                                    @foreach($item->product->photo as $photo)

                                                            <img height="130px" width="100px" class="toggledetail"
                                                                 data-action="1"
                                                                 src="{{$photo}}"></img>

                                                    @endforeach
                                                    </td>

                                                </tr>
                                            @endif


                                            <tr class="product-detail">

                                                <td><b>Selected Attributes</b></td>
                                                <td>
                                                    <ul>

                                                        @foreach($item->order_item_option as $optkey=> $option)

                                                            <li>{{ucfirst($option->attr_slug)}}</li>


                                                            @php
                                                                $json=false;
                                                                $data = json_decode($option->attr_value);

                                                                if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
                                                                    $json=false;
                                                                } else {
                                                                    $json=true;
                                                                }
                                                            @endphp


                                                            <ul>

                                                                @if(!$json)
                                                                    @if($option->attr_slug =='note')

                                                                        <li>{{ucfirst($option->attr_value)}}
                                                                        </li>
                                                                    @elseif($option->attr_slug =='description')
                                                                        <li>{{ucfirst($option->attr_value)}}
                                                                        </li>
                                                                    @elseif($option->attr_slug =='core_dia')
                                                                        <li>{{ucfirst($option->attr_value)}}
                                                                        </li>
                                                                    @else

                                                                        <li>{{$option->attr_value}}

                                                                            @if(count($option->order_item_opt_detail)>0)
                                                                                @foreach($option->order_item_opt_detail as $optdetailkey=> $optdetail)
                                                                                    {{--                                                                                    @dd($optdetail->opt_detail_val,$option->attr_value)--}}
                                                                                    {{$optdetail->opt_detail_val}}
                                                                                    {{--                                                                                    :{{$admin_helper::getAttOptDetailName($optdetail->opt_detail_val,$option->attr_value)}}--}}
                                                                                @endforeach
                                                                            @endif
                                                                        </li>
                                                                    @endif
                                                                @else

                                                                    @if($option->attr_slug =='note')

                                                                        <li>{{ucfirst($option->attr_value)}}
                                                                        </li>
                                                                    @elseif($option->attr_slug =='description')
                                                                        <li>{{ucfirst($option->attr_value)}}
                                                                        </li>
                                                                    @elseif($option->attr_slug =='core_dia')
                                                                        <li>{{ucfirst($option->attr_value)}}
                                                                        </li>
                                                                    @else
                                                                        @foreach(json_decode($option->attr_value) as $valkey=> $val)

                                                                            @if($option->attr_slug=='dimensions')
                                                                                <li>{{ucfirst($valkey)}}
                                                                                    : {{$val}}   </li>
                                                                            @else

                                                                                <li>

                                                                                    {{$val}}

                                                                                    @if(count($option->order_item_opt_detail)>0 )

                                                                                        @foreach($option->order_item_opt_detail as $optdetailkey=> $optdetail)

                                                                                            @if($val==$optdetail->opt_detail_slug)
                                                                                                {{$optdetail->opt_detail_val}}
                                                                                                {{--                                                                                                :{{$admin_helper::getAttOptDetailName($optdetail->opt_detail_val)}}--}}
                                                                                            @endif
                                                                                        @endforeach
                                                                                    @endif

                                                                                </li>
                                                                            @endif
                                                                        @endforeach

                                                                    @endif
                                                                @endif


                                                            </ul>
                                                            {{--                                                            @if($item_key==2 )--}}
                                                            {{--                                                                @if($optkey=4)--}}
                                                            {{--                                                                    @dd($option,$item->orderItemOption )--}}
                                                            {{--                                                                @endif--}}
                                                            {{--                                                            @endif--}}
                                                        @endforeach

                                                    </ul>
                                                </td>
                                            </tr>


                                        </table>


                                    </div>
                                </div>

                            @endforeach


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


@stop
