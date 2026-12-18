@extends('voyager::master')

@php  $jobcardss=App\Models\ShippingLabel::first(); @endphp
@can('read',$jobcardss)

@section('page_header')

    <div class="col-md-6 col-sm-6 col-xs-6" style="margin-bottom: 15px">
        <h1 class="page-title" id="page-title1">
            {{--<i class=""></i> {{ __('voyager::generic.viewing') }}--}}

            <a href="{!! URL::previous() !!}" id="butn" class="btn btn-warning customBtn">
                <span class="glyphicon glyphicon-list"></span>&nbsp;
                {{ __('voyager::generic.return_to_list') }}
            </a>

            <button class="btn btn-success" id="butna1" onclick="myFunction()">Print</button>
        </h1>
    </div>
    <div class="col-md-6 col-sm-6 col-xs-6" style="margin-bottom: 0px">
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
            /*@page{margin: 0px  }*/
            html,body{/*margin: 1.6cm;*/
                /*width: 235mm;*/
                /*border: 1px solid white;*/
                /*height: 99%;*/
                /*page-break-after: avoid;*/

                /*!*height: 282mm;*!*/
                /*!*font-size: 12px;*!*/
                /*background: #FFF;*/
                /*overflow:visible;*/
            }
            /*#bodyprint{*/
            /*width: 100% ;*/
            /*height: auto;*/
            /*margin-top: 0px;*/


            /*}*/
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
            .app-footer{
                display: none;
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
        @page { width: 100mm; height: 150mm; margin-left: -15px ;margin-right: 0px ;margin-top: 5px;margin-bottom: 0; } /* output size */
        body.receipt .sheet { width: 100mm; height: 140mm } /* sheet size */
        @media print { body.receipt { width: 95mm} }
     /* fix for Chrome */
        .for_border{
            background: white;
            border: 3px solid black;
            border-radius: 10px;
            width: 98mm;
            margin-left: 0px ;
            margin-top: 0px ;
            height:140mm;
            margin-bottom: 0px;
            /*padding-top: 0px;*/
        }
        .for_border13{
            background: white;
            border: 3px solid black;
            border-radius: 10px;
            width: 98mm;
            margin-left: 0px ;
            margin-top: 20px ;
            height:140mm;
            margin-bottom: 0px;
            /*padding-top: 0px;*/
        }
        .for_border14{
            background: white;
            border: 3px solid black;
            border-radius: 10px;
            width: 98mm;
            margin-left: 0px ;
            margin-top: 20px ;
            /*overflow: hidden;*/
            height:135mm;
            /*position: relative;*/
            margin-bottom: 0px;
            /*padding-top: 0px;*/
        }
        /*.for_border2 {*/
        /*    background: white;*/
        /*    border: 3px solid white;*/
        /*    border-radius: 10px;*/
        /*    width: 100mm;*/
        /*    height: 130mm;*/
        /*    margin-bottom: 0px;*/
        /*}*/
        .for_imgset{
            width: 70px;
            height: auto;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        .for_logoset {
            width: 147px;
            height: auto;
            /*display: block;*/
            /*margin-left: -25px;*/
            /*margin-right: 0px;*/
            margin-top: 10px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        .row>[class*=col-] {
            margin-bottom: 0px;
        }
        hr {
            margin-top: 4px;
            margin-bottom: 4px;
            border-top: 2px solid grey;
        }
        .barcode{
            width: 100%;
            height: auto;
        }
        .qrcode{
            width: 55%;
            height: auto;
            margin-bottom: 10px;
            margin-top: 10px;
            margin-left: 20%;
        }
        .border_left{
            border-right: 2px solid black;
        }
        .centerButtons {
            margin: 0 auto;
        }
        /*.img-responsive {*/
        /*display: block;*/
        /*max-width: 55%;*/
        /*height: auto;*/
        /*margin-bottom: 10px;*/
        /*}*/
        .mar_b{
            margin-top: 10px;
            margin-bottom: 10px;
        }
        .h4, .h5, .h6, h4, h5, h6 {
            margin-top: 9px;
            margin-bottom: 8px;
        }.box_id{
             margin-top: 0px;
             margin-bottom: 0px;
             text-align: center;
         }
        div{
            color: #000000;
        }.h3, h3 {
             font-size: 23px;
         }
    </style>
@stop

@section('content')
    <div class="page-content read container-fluid" >
        <div class="row" >
            <div class="col-md-12 col-sm-12 col-xs-12">
{{--                <div class="row mar_b" >--}}

{{--                    <div class="col-md-3 col-sm-3 col-xs-3"></div>--}}

{{--                    <div class="col-md-6 col-sm-6 col-xs-6 for_border2 ">--}}


{{--                    </div>--}}
{{--                    <div class="col-md-3 col-sm-3 col-xs-3"></div>--}}

{{--                </div>--}}

                {{--@if($order->delivery_type == 'jobcard')--}}
@php

$total=$data->total_box;
@endphp
                @for($i=0; $i < $total ;$i++)
@if($i==0)
                    <div class="row mar_b"  style="margin-top: -42px;position: absolute;">
                        <div class="col-md-6 col-sm-6 col-xs-6 for_border">

                        @elseif($i==1)
                            <div class="row mar_b"  style="margin-top: 150mm;">
                                <div class="col-md-6 col-sm-6 col-xs-6 for_border13">
                                    @elseif($i==($total-1))
                                        <div class="row mar_b ">
                                            <div class="col-md-6 col-sm-6 col-xs-6 for_border14">

                                @else
                                    <div class="row mar_b " >
                                        <div class="col-md-6 col-sm-6 col-xs-6 for_border13">

                                    @endif
{{--                        <div class="col-md-3 col-sm-3 col-xs-3"></div>--}}

                            <div class="row">
                                <div class="col-md-12 col-sm-12 col-xs-12">

                                    <img src="{{asset('images/print_label.jpg')}}" style="width: 100%;" class="for_logoset img-fluid pul">
                                </div>
                            </div>
                            <hr>
                            <div class="row">

                                <div class="col-md-12 col-sm-12 col-xs-12">
                                    <h6 style="font-weight: 900;font-size: 15px;margin-top: 10px;"><center>COMPANY NAME:</center></h6>
                                </div>

                                <div class="col-md-12 col-sm-12 col-xs-12">
                                    <h6 style="font-weight: 900;font-size: 20px;margin-top: 0px;margin-bottom: 8px"><center>{{$data->customer->company_name}}</center></h6>
                                </div>


                            </div>
                            <hr>
                            <div class="row">

                                <div class="col-md-12 col-sm-12 col-xs-12">
                                    <h6 style="font-weight: 900;font-size: 15px;margin-top: 10px;"><center>PRODUCT NAME:</center></h6>
                                </div>


                                <div class="col-md-12 col-sm-12 col-xs-12">
                                    <h6 style="font-weight: 900;font-size: 20px;margin-top: 0px;margin-bottom: 8px"><center>{{$data->product_name}}</center></h6>
                                </div>

                            </div>
                            <hr>
                            <div class="row">

                                <div class="col-md-8 col-sm-8 col-xs-8">
                                    <h3 style="font-weight: 900;font-size: 20px;margin-top: 16px;margin-bottom: 16px">SKU NUMBER:</h3>
                                </div>
                                <div class="col-md-1 col-sm-1 col-xs-1">
                                    {{--                                    <h6 style="font-weight: 800">COMPANY NAME</h6>--}}
                                </div>
                                <div class="col-md-3 col-sm-3 col-xs-3">
                                    <h3 style="font-weight: 900;font-size: 20px;margin-top: 16px;margin-bottom: 16px">{{$data->sku_number}}</h3>
                                </div>


                            </div>
                            <hr>
                            <div class="row">

                                <div class="col-md-7 col-sm-7 col-xs-7">
                                    <h3 style="font-weight: 900;font-size: 20px;margin-top:16px;margin-bottom: 16px">TOTAL QUANTITY:</h3>
                                </div>
                                <div class="col-md-1 col-sm-1 col-xs-1">
                                    {{--                                    <h6 style="font-weight: 800">COMPANY NAME</h6>--}}
                                </div>
                                <div class="col-md-4 col-sm-4 col-xs-4">
                                    <h3 style="font-weight: 900;font-size: 20px;margin-top: 16px;margin-bottom: 16px">{{$data->total_quantity}}</h3>
                                </div>


                            </div>
                            <hr>

                            <div class="row">
                                <div class="col-md-12 col-sm-12 col-xs-12 {{--border_left--}}">

                                    <h1 class="box_id" style="font-weight: 900;margin-top: 16px;margin-bottom: 16px"> BOX-{{$i+1}}/{{$total}}</h1>

                                </div>

                                {{--                                <div class="col-md-6 col-sm-6 col-xs-6">--}}
                                {{--                                    <h6> GatePass Number : <br> {{ sprintf("%03d",$shipping->delivergatepass->id + 25150) }}-{{date('m', strtotime($shipping->delivergatepass->updated_at)) }}</h6>--}}
                                {{--                                </div>--}}
                            </div>


{{--                            <div class="row">--}}
{{--                                <div class="col-md-12 col-sm-12 col-xs-12 ">--}}
{{--                                    <h4 class="pull-left">TNC-{{@$arr[$i][3]}}</h4><h4 class="text-center">Quantity: {{round(@$arr[$i][1])}} Pcs</h4>--}}

{{--                                    --}}{{--                                    <h4>Box# {{$arr[$i][2]}}/{{$arr[$i][3]}} </h4>--}}
{{--                                </div>--}}
{{--                                --}}{{--                                <div class="col-md-6 col-sm-6 col-xs-6">--}}
{{--                                --}}{{--                                    {!! QrCode::size(100)->generate($arr[$i][0]." Qty ".$arr[$i][1]." Pcs "." Box# ".$arr[$i][2]."/".$arr[$i][3]); !!}--}}
{{--                                --}}{{--                                    <img src="{{asset('images/qr2.jpg')}}" class="qrcode img-fluid " align="center">--}}

{{--                                --}}{{--                                </div>--}}
{{--                            </div>--}}

                        </div>
                        <div class="col-md-3 col-sm-3 col-xs-3"></div>

                    </div>
                    @if($i==($total-1))

                        @else
                        <p style="page-break-before: always;overflow:hidden;"></p>
                                                    @endif
                @endfor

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
            var tran=$('#transport').val();

            show(tran);
        });


        function show(aval)
        {
            if (aval ==1) {
                $('.vehiclediv_ed').prop( "disabled", true );
                $('.pickupdiv_ed').prop( "disabled", true );
                $('.otherdiv_ed').prop( "disabled", true );
                $('.addadiv_ed').prop( "disabled", false );
                $('#vehiclediv').hide();
                $('#pickupdiv').hide();
                $('#otherdiv').hide();
                $('#addadiv').show();

                console.log(aval);
            }

            else if(aval == 2)
            {
                $('.vehiclediv_ed').prop( "disabled", false );
                $('.pickupdiv_ed').prop( "disabled", true );
                $('.otherdiv_ed').prop( "disabled", true );
                $('.addadiv_ed').prop( "disabled", true );
                $('#addadiv').hide();
                $('#pickupdiv').hide();
                $('#otherdiv').hide();
                $('#vehiclediv').show();
                // $('.hiddenDiv1_ed').prop( "disabled", false );

            }
            else if(aval == 3)
            {
                $('.vehiclediv_ed').prop( "disabled", true );
                $('.pickupdiv_ed').prop( "disabled", false );
                $('.otherdiv_ed').prop( "disabled", true );
                $('.addadiv_ed').prop( "disabled", true );
                $('#addadiv').hide();
                $('#vehiclediv').hide();
                $('#otherdiv').hide();
                $('#pickupdiv').show();
                // $('.hiddenDiv1_ed').prop( "disabled", false );

            }
            else if(aval == 4)
            {
                $('.vehiclediv_ed').prop( "disabled", true );
                $('.pickupdiv_ed').prop( "disabled", true );
                $('.otherdiv_ed').prop( "disabled", false );
                $('.addadiv_ed').prop( "disabled", true );
                $('#addadiv').hide();
                $('#vehiclediv').hide();
                $('#pickupdiv').hide();
                $('#otherdiv').show();
                // $('.hiddenDiv1_ed').prop( "disabled", false );

            }
            else {
                // $('#hiddenDiv').show();
                // $('.hiddenDiv').prop( "disabled", false );
                $('#addadiv').hide();
                // Form.fileURL.focus();
                console.log(aval);
            }
        }
    </script>


@stop
