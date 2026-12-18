@extends('voyager::master')

@php  $gatepass=App\Models\GeneralGatePass::first(); @endphp
@can('read',$gatepass)

@section('page_header')

    <div class="col-md-6">
        <h1 class="page-title" id="page-title1">
            {{--<i class=""></i> {{ __('voyager::generic.viewing') }}--}}

            <a href="{{URL::previous()}}" id="butn" class="btn btn-warning customBtn">
                <span class="voayger-list"></span>&nbsp;
                {{ __('voyager::generic.return_to_list') }}
            </a>

            <button class="btn btn-success" id="butna1" onclick="document.title='LOCAL GATEPASS {{$general_gate_pass->id}}{{'-'}}{{date('m',strtotime(@$general_gate_pass->date))}}';myFunction()">Print</button>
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
            $('.date').show();
            var gatepass_id =$('#gatepass_id').val();
            $.ajax({

                url:'/public/admin/general-gate-passes/'+gatepass_id+'/duplicate',
                type: "POST",
                dataType: "json",
                success: function(data){

                    if (data.print_times > 0)
                    {
                       $('#duplicate').text('DUPLICATE');
                       $('#duplicate1').text('DUPLICATE').css({'border':'2px solid','border-radius':'5px'});
                    }
                }

            });
            window.print();
            $('.date').hide();




        }

    </script>

    <style>
        .bt0{
            border-bottom: 0px!important;
            border: 2px solid;
            height: 30px;
            margin-bottom: 0px!important;
        }
        .bttp0{
            border-bottom: 0px!important;
            border-top: 0px!important;
            border: 2px solid;
            height: 30px;
            margin-bottom: 0px!important;
        }
        .tp0{

            border-top: 0px!important;
            border: 2px solid;
            height: 30px;
            margin-bottom: 0px!important;
        }
        .all0{

            border: 0px!important;
            border: 2px solid;
            height: 5px;
            margin-bottom: 0px!important;
        }
        .allok{
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .allok1{
            border: 2px solid;
            height: 35px;
            margin-bottom: 0px!important;
            border-bottom: 0px;
        }
        .allok2{
            border: 2px solid;
            height: 35px;
            margin-bottom: 0px!important;
            border-top: 0px;
        }
        .allok3{
            border: 2px solid;
            height: 35px;
            margin-bottom: 0px!important;
            border-top: 0px;
            border-bottom: 0px;
        }
        @media print {
            @page{margin: 0px  }
            html,body{/*margin: 1.6cm;*/
                width: 80mm;
                height: 297mm;
                /*height: 282mm;*/
                /*font-size: 12px;*/
                background: #FFF;
                overflow:visible;
            }
            #bodyprint{
                width: 120% ;
                height: auto;
                margin-top: -80px;
                margin-left:  -35px;
                /*margin-right:  -20px;*/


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
            #date {
                padding-top: 0px;
                height: 0px;
                margin-top: 0px;
                display: block;
                /*position: absolute;*/
            }

            .br{
                display: block;
            }
        }
        .select2-container--default .select2-selection--single {
            border: 1px solid black;
            border-right: 1px solid black;
            border-radius: 0;
            height: 34px;
            padding: 3px;
        }
        .form-control {
            color: #76838f;
            background-color: #fff;
            background-image: none;
            border: 1px solid #353d47;
        }
        p {
            margin: 0px 0 0px;
        }
      .duplicate {
            position: absolute;
            left: 65px;
            top: 200px;
            font-size: 60px;
            z-index: -1;
            opacity: 0.5;
            -ms-transform: skewY(20deg); /* IE 9 */
            transform: skewY(-45deg);
        }
    </style>
@stop

@section('content')

    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">

                <div class="row">
                    <div class="col-md-5 col-sm-5 col-xs-5"></div>

                    {{--                    <div id="date" style="display: none;" class="pull-right date">--}}
                    {{--                       <p style="font-weight: bold">{{date('d-M-Y h:i a')}}</p>--}}
                    {{--                    </div>--}}

                    <div class="col-md-3 col-sm-3 col-xs-3" id="bodyprint" >
                        {{--header--}}
                        {{--<div class="row ">--}}




                        {{--                        @include('vendor.voyager.gate-passes.gatepass_content')--}}


                        <input type="hidden" value="{{$general_gate_pass->id}}" id="gatepass_id">

                        <div class="col-md-12 col-sm-12 col-xs-12 " style="border-right: 0px!important; ">
                            <P style="font-weight: bold;padding: 6px;font-size: 20px;text-align: center;" id="duplicate1" > </P>
                        </div>

                        <div class="col-md-12 col-sm-12 col-xs-12 " style="border-right: 0px!important; ">
                            <P style="font-weight: bold;padding: 6px;font-size: 30px;text-align: center" id="duplicate" class="duplicate"> </P>
                        </div>

                        <div class="col-md-12 col-sm-12 col-xs-12 " style="border-right: 0px!important; ">
                            <P style="font-weight: bold;padding: 6px;font-size: 20px;text-align: center">    {{$general_gate_pass->id}}{{'-'}}{{date('m',strtotime(@$general_gate_pass->date))}} # لوکل گیٹ پا س    </P>
                        </div>



                        <div class="col-md-12 col-sm-12 col-xs-12" style="margin-bottom: 10px;">
                            @php


                                echo '<img src="data:image/png;base64,' . @DNS1D::getBarcodePNG(sprintf($general_gate_pass->id)."-".date('m', strtotime($general_gate_pass->date))  , "C128",2,40) . '" alt="barcode" style="display: block;margin-left: auto;margin-right: auto;width: 50%;"  />';
                            @endphp
                        </div>
                        <div class="col-md-12 col-sm-12 col-xs-12 ">
                            <P style="text-align: center;font-weight: bold;padding-top: 6px;font-size: 12px">Date :{{date('d-M-Y',strtotime(@$general_gate_pass->date))}}</P>
                        </div>

                        <div class="col-md-12 col-sm-12 col-xs-12 " style="border-left: 0px"  value="Discription">
                            <p style="border-bottom: dotted;margin-top: 10px;margin-bottom: 10px;" ></p>
                        </div>

                        <div class="col-md-12 col-sm-12 col-xs-12 ">
                            <P style="font-weight: bold;padding-top: 6px"> <span style="font-weight: bold;font-size: 18px">Ship To:</span>  {{@$general_gate_pass->to_name}}</P>
                        </div>
                        <div class="col-md-12 col-sm-12 col-xs-12 " style="border-left: 0px"  value="Discription">
                            <p style="border-bottom: dotted;margin-top: 10px;margin-bottom: 10px;" ></p>
                        </div>



                        <div class="col-md-12 col-sm-12 col-xs-12 ">
                            <P style="font-weight: bold;text-align: center;font-size: 20px;padding-top: 6px">سامان کی تفصیل</P>
                        </div>

                        @php

                            $total=0;

                        @endphp
                        @foreach($general_gate_pass->detail as $key => $item)

                            <div class="col-md-10 col-sm-10 col-xs-10 " style="border-right: 0px;border-top: 0px">

                                <span style="font-weight: bold;font-size: 12px">{{$item->item_name}}</span>


                            </div>
                            <div class="col-md-2 col-sm-2 col-xs-2 " style="border-top: 0px">



                                <p style="text-align: center;font-size:14px;font-weight: bold;">
                                    {{  $item->cart_qty}}
                                </p>

                                @php

                                    $total=$total+$item->cart_qty;

                                @endphp

                            </div>


                            <div class="col-md-10 col-sm-10 col-xs-10 " style="border-top: 0px">





                                <p style="font-size:10px;font-weight: bold;">
                                    ({{$item->item_detail}})
                                </p>




                            </div>
                            <div class="col-md-2 col-sm-2 col-xs-2 " style="border-top: 0px">



                                @if($item->unit == 'pcs')
                                    <p style="text-align: center;font-size:12px;font-weight: bold;">
                                        عدد
                                    </p>

                                @elseif($item->unit == 'ctn')
                                    <p style="text-align: center;font-size:12px;font-weight: bold;">
                                        کارٹن
                                    </p>

                                @elseif($item->unit == 'kg')
                                    <p style="text-align: center;font-size:12px;font-weight: bold;">
                                        کلوگرام
                                    </p>

                                @endif



                            </div>




                        @endforeach
                        <div class="col-md-12 col-sm-12 col-xs-12 " style="border-left: 0px"  value="Discription">
                            <p style="border-bottom: dotted;margin-top: 10px;margin-bottom: 10px;" ></p>
                        </div>

                        <div class="col-md-6 col-sm-6 col-xs-6 " style="border-top: 0px">



                            <p style="font-size:20px;font-weight: bold;">
                                کل تعداد
                            </p>




                        </div>

                        <div class="col-md-6 col-sm-6 col-xs-6 " style="border-top: 0px">



                            <p style="font-size:20px;font-weight: bold;float: right">
                                {{$total}}
                            </p>



                        </div>

                        <div class="col-md-12 col-sm-12 col-xs-12 " style="border-left: 0px"  value="Discription">
                            <p style="border-bottom: dotted;margin-top: 10px;margin-bottom: 10px;" ></p>
                        </div>
                        @if(1)

                         <div class="col-md-12 col-sm-12 col-xs-12 " style="border-right:0px; " value="Discription">
                                <p style="font-size: 12px;font-weight: bold;">Created By:&nbsp;  &nbsp; {{$general_gate_pass->user->name}}

                                </p>
                            </div>

                            <div class="col-md-12 col-sm-12 col-xs-12 " style="border-right:0px; " value="Discription">
                                <p style="font-size: 12px;font-weight: bold;">Driver Name:&nbsp;  &nbsp; {{$general_gate_pass->driver_name}}

                                </p>
                            </div>

                            <div class="col-md-12 col-sm-12 col-xs-12 " style="border-right:0px; " value="Discription">
                                <p style="font-size: 12px;font-weight: bold;">Driver Mobile: &nbsp; {{$general_gate_pass->mobile}}

                                </p>
                            </div>

                            <div class="col-md-12 col-sm-12 col-xs-12 " style="border-right:0px; " value="Discription">
                                <p style="font-size: 12px;font-weight: bold;">Remarks : &nbsp; {{$general_gate_pass->remarks}}

                                </p>
                            </div>

                            {{--                            <div class="col-md-12 col-sm-12 col-xs-12 " style="border-left: 0px"  value="Discription">--}}
                            {{--                                <p style="font-size: 12px;font-weight: bold;">Driver Mobile # :&nbsp;&nbsp;{{@$order->delivergatepass->adda_name}}--}}
                            {{--                                </p>--}}
                            {{--                            </div>--}}

                            {{--                            <div class="col-md-12 col-sm-12 col-xs-12 " style="border-left: 0px"  value="Discription">--}}
                            {{--                                <p style="font-size: 12px;font-weight: bold;">Remarks :&nbsp;&nbsp;{{@$order->delivergatepass->adda_name}}--}}
                            {{--                                </p>--}}
                            {{--                            </div>--}}

                        @endif













                        {{-----------------------------------------------------------------end new design-----}}






                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Single delete modal --}}

@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>


        $(document).ready(function () {

            var gatepass_id =$('#gatepass_id').val();

            $.ajax({



                url:'/public/admin/general-gate-passes/'+gatepass_id+'/duplicate',
                type: "GET",
                dataType: "json",
                success: function(data){

                    if (data.print_times > 0 )
                    {
                       $('#duplicate').text('DUPLICATE');
                       $('#duplicate1').text('DUPLICATE').css({'border':'2px solid','border-radius':'5px'});
                    }
                }



            })
        })
    </script>


@stop
