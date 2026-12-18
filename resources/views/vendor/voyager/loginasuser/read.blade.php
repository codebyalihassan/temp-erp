{{--<!DOCTYPE html>--}}
{{--<html lang="en">--}}
{{--<head>--}}
{{--    <title>Vendor Purchase Order</title>--}}
{{--    <meta charset="utf-8">--}}
{{--    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>--}}
{{--        <meta name="viewport" content="width=device-width, initial-scale=1">--}}
{{--        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">--}}
{{--    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.0/css/bootstrap.min.css">--}}


{{--</head>--}}
{{--<body>--}}

{{--<style>--}}


{{--    /*@media print {*/--}}
{{--    /*    @page{margin: 0px  }*/--}}
{{--    /*    html,body{!*margin: 1.6cm;*!*/--}}
{{--    /*        width: 235mm;*/--}}
{{--    /*        height: 297mm;*/--}}
{{--    /*        !*height: 282mm;*!*/--}}
{{--    /*        !*font-size: 12px;*!*/--}}
{{--    /*        background: #FFF;*/--}}
{{--    /*        overflow:visible;*/--}}
{{--    /*    }*/--}}
{{--    /*    #bodyprint{*/--}}
{{--    /*        width: 100% ;*/--}}
{{--    /*        height: auto;*/--}}
{{--    /*        margin-top: 0px;*/--}}


{{--    /*    }*/--}}
{{--    /*    #butn{*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}
{{--    /*    #butna1{*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}
{{--    /*    #butna2{*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}
{{--    /*    #butna3{*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}
{{--    /*    #butna4{*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}
{{--    /*    #butna5{*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}
{{--    /*    #butna6{*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}
{{--    /*    .voyager .app-footer {*/--}}
{{--    /*        opacity: .7;*/--}}
{{--    /*        color: #353d47;*/--}}
{{--    /*        width: 100%;*/--}}
{{--    /*        text-align: right;*/--}}
{{--    /*        padding: 10px 0;*/--}}
{{--    /*        background: #fff;*/--}}
{{--    /*        left: 0;*/--}}
{{--    /*        display: none;*/--}}
{{--    /*    }*/--}}
{{--    /*    #page-title1 {*/--}}
{{--    /*        padding-top: 0px;*/--}}
{{--    /*        height: 0px;*/--}}
{{--    /*        margin-top: 0px;*/--}}
{{--    /*        display: none;*/--}}
{{--    /*        position: absolute;*/--}}
{{--    /*    }*/--}}

{{--    /*}*/--}}
{{--    .container-fluid {--}}
{{--        width: 600px;--}}
{{--        padding-right: 15px;--}}
{{--        padding-left: 15px;--}}
{{--        margin-right: 0px;--}}
{{--        margin-left: 0px;--}}
{{--    }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th {--}}
{{--         padding: 8px;--}}
{{--         line-height: 1.42857143;--}}
{{--         vertical-align: top;--}}
{{--         border-top: none;--}}
{{--     }--}}
{{--    ul,li{--}}
{{--        font-size: 10px;--}}
{{--    }--}}
{{--</style>--}}
{{--<div class=" container-fluid">--}}
{{--    <table class="table ">--}}

{{--        <tbody>--}}

{{--        <tr>--}}
{{--            <td style="width: 38px;">To,</td>--}}
{{--            <td>--}}

{{--            </td>--}}

{{--            <td style="width:228px;text-align: center;font-size: 21px;font-weight: bold" > <span style="text-align: center">Vendor Purchase Order</span></td>--}}
{{--        </tr>--}}

{{--        <tr>--}}
{{--            <td >--}}

{{--            </td>--}}
{{--            <td style="width: 320px;">--}}
{{--                {{$vendors->vendor_name->vendor_company}}--}}
{{--             </td>--}}

{{--             <td style="width:228px;text-align: center;">@php--}}
{{--                     echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG('CQ-'.sprintf("%04d",@$vendors->id)."-".date('m',strtotime(@$vendors->created_at)), "C128",2,30) . '"  alt="barcode"   />';--}}
{{--                 @endphp</td>--}}
{{--         </tr>--}}
{{--         <tr>--}}
{{--             <td ></td>--}}
{{--             <td>--}}

{{--             </td>--}}


{{--             <td style="width:228px ;text-align: center;">--}}
{{--                 PO-{{sprintf('%04d',$vendors->id)}}{{'-'}}{{date('Y-m')}}--}}
{{--            </td>--}}
{{--        </tr>--}}

{{--        <tr>--}}
{{--            <td></td>--}}
{{--            <td>--}}

{{--            </td>--}}

{{--            <td style="width:228px ;text-align: center;"> Date :{{date('d-M-Y',strtotime(@@$vendors->created_at))}} </td>--}}
{{--        </tr>--}}
{{--        <tr>--}}
{{--            <td ></td>--}}
{{--            <td>--}}

{{--            </td>--}}

{{--            <td style="width:228px ;text-align: center;">Sale Representative: {{@@$quotation->quotation_order_form->sale_represent->representative_name}}</td>--}}
{{--        </tr>--}}
{{--        </tbody>--}}
{{--    </table>--}}
{{--    <table class="table table-bordered">--}}
{{--        <thead>--}}
{{--        <tr>--}}
{{--            <th style="width: 38px">Sr #</th>--}}
{{--            <th style="width: 100px">Item Name</th>--}}

{{--            <th style="width: 260px">Description</th>--}}
{{--            <th style="width: 44px">QTY</th>--}}
{{--            <th style="width: 72px">Unit Price</th>--}}
{{--                            <th style="width: 72px">Line Total</th>--}}
{{--        </tr>--}}
{{--        </thead>--}}
{{--        <tbody>--}}
{{--        @foreach($vendors->details as $key=>$dt)--}}
{{--            <tr>--}}
{{--                <td style="width: 38px">{{$key +1}}</td>--}}
{{--                @php--}}
{{--                    $key2=$dt->venderitemfind->productsss->type;--}}
{{--                @endphp--}}
{{--                <td style="width: 38px">{{$dt->venderitemfind->productsss->$key2->item_name}}</td>--}}

{{--                <td style="width: 360px">{{@$dt->description}}--}}

{{--                </td>--}}
{{--                <td style="width: 44px">{{@$dt->qty}}</td>--}}

{{--                <td style="width: 72px">{{ @$dt->venderitemfind->productsss->rate}}</td>--}}


{{--                    <td style="width: 72px">{{ number_format(@$dt->line_total)}}</td>--}}
{{--            </tr>--}}
{{--        @endforeach--}}

{{--        </tbody>--}}
{{--    </table>--}}

{{--            <table class="table table-bordered">--}}
{{--                <tbody>--}}
{{--                <tr>--}}

{{--                    <td style="width: 398px;border: none" >--}}

{{--                    </td>--}}
{{--                    <td style="width: 116px"><span style="font-size: 14px;font-weight: bold;">SubTotal</span></td>--}}
{{--                    <td style="width: 72px"> {{ number_format(@$quotation->sub_quote_price)}}</td>--}}
{{--                </tr>--}}
{{--                @if(@$quotation->gst == 1)--}}
{{--                    <tr>--}}

{{--                        <td style="width: 398px;border: none"></td>--}}
{{--                        <td style="width: 116px"><span style="font-size: 14px;font-weight: bold;">GST 17%</span></td>--}}
{{--                        <td style="width: 72px">{{ number_format(@$quotation->gst_quote_price)}}</td>--}}
{{--                    </tr>--}}
{{--                @endif--}}
{{--                <tr>--}}

{{--                    <td style="width: 398px;border: none" ></td>--}}
{{--                    <td style="width: 116px"> <span style="font-size: 14px;font-weight: bold;">Total</span></td>--}}
{{--                    <td style="width: 72px">{{ number_format(@$quotation->total_quote_price)}}</td>--}}
{{--                </tr>--}}
{{--                </tbody>--}}
{{--                </table>--}}




{{--    <table>--}}
{{--        <thead>--}}
{{--        <tr>--}}
{{--            <th style="width: 38px"></th>--}}
{{--            <th style="width: 360px">Terms & Conditions</th>--}}
{{--            <th style="width: 44px"></th>--}}
{{--            <th style="width: 72px"></th>--}}
{{--            <th style="width: 72px"></th>--}}
{{--        </tr>--}}
{{--        </thead>--}}
{{--        <tbody>--}}
{{--        <tr>--}}
{{--            <td></td>--}}
{{--            <td>--}}
{{--                <ul class="b">--}}
{{--                   <li>{{$vendors->term1}}</li>--}}
{{--                </ul>--}}
{{--            </td>--}}
{{--            <td></td>--}}
{{--            <td><span style="font-size: 20px;font-weight: bold;"></span></td>--}}
{{--            <td></td>--}}
{{--        </tr>--}}
{{--        </tbody>--}}
{{--    </table>--}}
{{--</div>--}}





{{--</body>--}}
{{--</html>--}}




{{-- Single delete modal --}}



@extends('voyager::master')

@php  $role_check=App\VendorPurchaseOrder::first(); @endphp
@if($role_check==null)
    @php  $role_check=App\Vendor::first(); @endphp
@endif
@can('read',$role_check)

@section('page_header')

    <div class="col-md-6">
        <h1 class="page-title" id="page-title1">
            {{--<i class=""></i> {{ __('voyager::generic.viewing') }}--}}

            <a href="{{URL::previous()}}" id="butn" class="btn btn-warning customBtn">
                <span class="voyager-list"></span>&nbsp;
                {{ __('voyager::generic.return_to_list') }}
            </a>

            <button class="btn btn-success" id="butna1" onclick="myFunction()">Print</button>
        </h1>
    </div>
    <div class="col-md-6" style="margin-bottom: 0px">
        @if ($message = Session::get('danger'))
            <div class="alert alert-danger alert-block" style="opacity: 0.7">
                <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                <strong>{{ $message }}</strong>
            </div>
        @endif
    </div>
    <script>
        function myFunction() {
            window.print();
        }
    </script>

    <style>
        .bt0{
            border-bottom: 0px!important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .b_top0{
            border-top: 0px!important;
        }
        .bt0_tp0{
            border-bottom: 0px!important;
            border-top: 0px !important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .bttp0{
            border-bottom: 0px!important;
            border-top: 0px!important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .tp0{

            border-top: 0px!important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .all0{

            border: 0px!important;
            border: 2px solid;
            height: 5px;
            margin-bottom: 0px!important;
        }

        .allt0{

            border: 0px!important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
            background: #eee;
        }
        .allok{
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        @media print {
            @page{margin: 0px  }
            html,body{/*margin: 1.6cm;*/
                width: 235mm;
                height: 297mm;
                /*height: 282mm;*/
                /*font-size: 12px;*/
                background: #FFF;
                overflow:visible;
            }
            #bodyprint{
                width: 100% ;
                height: auto;
                margin-top: 0px;


            }
            #butn{
                display: none;
                position: absolute;
            }
            #butna1{
                display: none;
                position: absolute;
            }
            #butna2{
                display: none;
                position: absolute;
            }
            #butna3{
                display: none;
                position: absolute;
            }
            #butna4{
                display: none;
                position: absolute;
            }
            #butna5{
                display: none;
                position: absolute;
            }
            #butna6{
                display: none;
                position: absolute;
            }
            .voyager .app-footer {
                opacity: .7;
                color: #353d47;
                width: 100%;
                text-align: right;
                padding: 10px 0;
                background: #fff;
                left: 0;
                display: none;
            }
            #page-title1 {
                padding-top: 0px;
                height: 0px;
                margin-top: 0px;
                display: none;
                position: absolute;
            }

        }
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .btn_set{
            display: block;
            margin-left: auto;
            margin-right: auto;
            font-size: 11px;
            padding: 4px 8px;
        }
    </style>
@stop

@section('content')
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="panel panel-bordered">
                    <form action="{{url('admin/crm-quotations')}}" method="post" enctype="multipart/form-data">
                        {{csrf_field()}}
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-1 col-sm-1 col-xs-1"></div>
                                <div class="col-md-10 col-sm-10 col-xs-10" id="bodyprint" >
                                    {{--header--}}
                                    {{--<div class="row ">--}}


                                    <div class="col-md-7 col-sm-7 col-xs-7 allt0" style="border-right: 0px!important; ">
                                        <P style="font-weight: bold;padding: 6px;font-size: 20px">From,</P>
                                    </div>
                                    <div class="col-md-5 col-sm-5 col-xs-5 allt0">
                                        <P style="text-align: center;font-weight: bold;padding: 6px;font-size: 20px">Purchase Order</P>
                                    </div>
                                    <div class="col-md-7 col-sm-7 col-xs-7 allt0" style="border-right: 0px!important; ">
                                        <P style="font-weight: bold;padding-left:20px;padding-top: 6px;margin-left: 35px">
                                            {{$vendors->vendor_name->vendor_company}}
                                        </P>
                                    </div>
                                    <div class="col-md-5 col-sm-5 col-xs-5 allt0">
                                        <P style="text-align: center;font-weight: bold;padding-top: 6px">
                                            @php
                                                echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG('CQ-'.sprintf("%04d",$vendors->id)."-".date('m'), "C128",2,30) . '" alt="barcode"   />';
                                            @endphp
                                        </P>
                                    </div>
                                    <div class="col-md-7 col-sm-7 col-xs-7 allt0" style="border-right: 0px!important; ">
                                                                                <P style="font-weight: 500;padding-left:20px;padding-top: 6px;margin-left: 35px;text-transform: uppercase;" id="">  {{@$vendors->vendor_name->mobile_no}}</P>
                                    </div>
                                    <div class="col-md-5 col-sm-5 col-xs-5 allt0">
                                        {{--<P style="text-align: center;font-weight: bold; padding-top: 6px">Job Date :{{date('d-M-Y',strtotime(@$order->jobcard->job_date))}} D/O Date :{{date('d-M-Y',strtotime(@$order->created_at))}}</P>--}}
                                        <P style="text-align: center;font-weight: bold;padding-top: 6px"> PO-{{sprintf('%04d',$vendors->id)}}{{'-'}}{{date('m')}}</P>
                                    </div>
                                    <div class="col-md-7 col-sm-7 col-xs-7 allt0" style="border-right: 0px!important; ">
                                                                                <P style="font-weight: 500;padding-left:20px;padding-top: 6px;margin-left: 35px" id="">{{@$vendors->vendor_name->city}}</P>
                                    </div>
                                    <div class="col-md-5 col-sm-5 col-xs-5 allt0">
                                        {{--                            @if($order->jobcard->po_num)--}}
                                        <P style="text-align: center;font-weight: bold;padding-top: 6px"> Date: {{date('d-M-Y',strtotime(@$vendors->created_at))}}</P>
                                        {{--                            @else--}}
                                        {{--                                <p style="font-weight: bold;text-align: center">Job#:{{sprintf('%04d',$order->jobcard->id)}}-{{date('Y-m', strtotime($order->jobcard->job_date))}}</p>--}}
                                        {{--                            @endif--}}
                                    </div>
                                    <div class="col-md-7 col-sm-7 col-xs-7 allt0" style="border-right: 0px!important; ">

                                    </div>
                                    <div class="col-md-5 col-sm-5 col-xs-5 allt0" style="text-align: center">
                                        {{--                                        <span style="text-align: center;font-weight: bold;padding-top: 6px" >Sale Representative:</span>--}}
                                        {{--                                        <span style="text-align: center;font-weight: bold;padding-top: 6px" id="sale_represent">{{$crm_order_taking_form->sale_represent->representative_name}}</span>--}}
                                    </div>


                                    {{--Detail Discription --}}

                                    {{--number 1 for st and combi --}}
{{--                                    <div class="col-md-12 text-dark" style="padding-left: 0px;padding-right: 0px;color: black" >--}}
{{--                                        <div class="col-md-12 text-dark b" style="background-color:black;text-align:center;color: white;font-size: 25px;" >Item Details</div>--}}
{{--                                        <div class="table-responsive">--}}
                                            <table id="example" class="table table-hover table-bordered"  >
                                                <thead>
                                                <tr >
                                                    <th style="width: 38px;background-color: black;color: white;font-weight: bolder;font-size: 14px">Sr#</th>
                                                    <th style="width: 200px;background-color: black;color: white;font-weight: bolder;font-size: 14px">Item Name</th>

                                                    <th style="width: 200px;background-color: black;color: white;font-weight: bolder;font-size: 14px">Description</th>
                                                    <th style="width: 44px;background-color: black;color: white;font-weight: bolder;font-size: 14px">QTY</th>
                                                    <th style="width: 72px;background-color: black;color: white;font-weight: bolder;font-size: 14px;margin: 0px">Unit Price</th>
                                                    <th style="width: 72px;background-color: black;color: white;font-weight: bolder;font-size: 14px">Line Total</th>
                                                </tr>

                                                </thead>
                                                <tbody>
                                                @php
                                                $sum=0;
                                                @endphp
                                                @foreach($vendors->details as $key=>$dt)
                                                    <tr>
                                                        <td style="width: 38px">{{$key +1}}</td>
                                                        @php
                                                            $key2=$dt->venderitemfind->productsss->type;
                                                        @endphp
                                                        <td style="width: 200px">{{$dt->venderitemfind->productsss->$key2->item_name}}</td>

                                                        <td style="width: 200px">{{@$dt->description}}

                                                        </td>
                                                        <td style="width: 44px">{{@$dt->qty}}</td>
@if($dt->new_rate!=null)
                                                        <td style="width: 72px">{{ @$dt->new_rate}}</td>
                                                        @else
                                                            <td style="width: 72px">{{ @$dt->old_rate}}</td>

                                                        @endif


                                                        <td style="width: 72px">{{ number_format(@$dt->line_total)}}</td>
                                                    </tr>
                                                    @php
                                                        $sum=$sum+$dt->line_total;
                                                    @endphp
                                                @endforeach
                                                <tr>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td>-</td>
                                                    <td>-</td>
                                                </tr>
                                                <tr>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td>-</td>
                                                    <td>-</td>

                                                </tr>
{{--                                                <tr >--}}
{{--                                                    <th colspan="5" style="text-align: center;font-weight: bolder" >Total Amount</th>--}}

{{--                                                    <th >{{$sum}}</th>--}}
{{--                                                </tr>--}}
                                                </tbody>
                                            </table>

                                        <div class="row">
                                            <div class="col-md-6 col-sm-6 col-xs-6">
                                                <h4>Terms:</h4>
                                                <ul style="list-style-type:none;padding-left: 10px ">

                                                            <li>{{$vendors->term1}}</li>

                                                </ul>
                                            </div>
                                            <div class="col-md-6 col-sm-6 col-xs-6">
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <th><span contenteditable>Sub Total</span></th>
                                                        <td style="text-align: right"><h4>{{$sum}}</h4></td>
                                                    </tr>

{{--                                                        <tr>--}}
{{--                                                            <th><span contenteditable>GST </span></th>--}}
{{--                                                            <td style="text-align: right"><h4 contenteditable>0</h4></td>--}}
{{--                                                        </tr>--}}
                                                    <tr>
                                                        <th><span contenteditable>Total</span></th>
                                                        <td style="text-align: right"><h4>{{$sum}}</h4></td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>

                                    </div>
                                </div>


                                    {{--                                    <div class="col-md-12">--}}
                                    {{--                                        <button class="btn btn-success">Submit</button>--}}
                                    {{--                                    </div>--}}
                                </div>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
        {{-- Single delete modal --}}

        @stop
        @else
            @include('vendor.voyager.errors.authenticate_error')

        @endcan
        @section('javascript')
        @stop


