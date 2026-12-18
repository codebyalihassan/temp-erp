@extends('voyager::master')



@section('page_header')

    <div class="col-md-6 col-sm-6 col-xs-6">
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
    <script src="https://cdn.tailwindcss.com"></script>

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
                /*height: 297mm;*/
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
        @page { width: 100mm; height: 150mm; margin-left: -15px ;margin-right: 0px ;margin-top: 40px;margin-bottom: -10px; } /* output size */
        body.receipt .sheet { width: 95mm; height: auto } /* sheet size */
        @media print { body.receipt { width: 100mm } } /* fix for Chrome */
        .for_border{
            background: white;
            /*border: 3px solid black;*/
            border-radius: 10px;
            width: 95mm;
            margin-left: 0px ;
            margin-top: 0px ;
            height: auto;
            margin-bottom: 0px;
        }
        .for_border2 {
            background: white;
            border: 3px solid white;
            border-radius: 10px;
            width: 100mm;
            height: 92mm;
            margin-bottom: 95px;
        }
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
            margin-top: 50px;
            margin-bottom: 80px;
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
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">


                <div class="row mar_b">
                    <div class="col-md-3 col-sm-3 col-xs-3"></div>

                    <div class="col-md-6 col-sm-6 col-xs-6 for_border " >

                        <div class="flex justify-between pt-[20px]" style="border: none">
                            <div>
                                <img src="{{asset('./images/newlogo.jpeg')}}" alt="" width="150px;" style="margin-top: 10px;margin-left: -6px">
                            </div>
                            <div class=" text-[8px] mt-[10px]" style="border: none">
                                <p class="font-bold"> <span class="font-bold">Packing List #</span> {{$packing_list->packing_ref}}</p>
                                <div class="flex justify-center gap-4" style="border: none">
                                    <div>

                                        <p class="font-bold">Order #</p>
                                    </div>
                                    @php
                                        $order_id=json_decode($packing_list->order_id);
                                    @endphp
                                    <div>
                                        <p class="font-bold">
                                            @foreach($order_id as $order)
                                                {{$order}},
                                            @endforeach
                                        </p>

                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-[12px]" style="font-weight: 400"> <span class="text-[9px] font-bold">Customer Name :</span>  {{$packing_list->customer->company_name}}</p>
                        </div>
                        <div class=" mt-[6px]">
                            <p class="text-[15px] font-bold text-center">Gatepass Details</p>
                        </div>
                        <table class="table table-striped table-bordered">
                            <thead>
                            <tr>
                                <th width="15px">Ctn#</th>
                                <th width="220px">Commodity</th>
                                <th width="15px">CTN</th>


                            </tr>
                            </thead>
                            <tbody>

                            <tr>
                                @php
                                    $qty=0;
                                    $weight=0;
                                @endphp
                                @foreach ($packing_list->packingDetail as $key=>$dt)

                            <tr>
                                <td>{{$key+1}}</td>
                                <td>
                                    <ol >
                                        @php
                                            $commodity=json_decode($dt->commodity);
                                            $qty=json_decode($dt->qty);
//                                            dd($qty,$commodity);
                                        @endphp
                                        @foreach($commodity as $key111=>$commoditys)
                                            <div class="flex justify-between text-[10px]" style="border: none">

                                                <div class="flex gap-3" style="border: none">
                                                    <div ><p class="font-black  text-[12px]"> {{@$key111+1}}</p></div>
                                                    <div class="uppercase w-[150px] font-black"><p>{{@$commoditys}}</p></div>
                                                </div>
                                                <div class="text-center" style="border: none">
                                                    <p class="text-center font-black  text-[12px]" style="margin-left: -61px">{{@$qty[$key111]}}</p>
                                                </div>
                                            </div>
                                        @endforeach

                                    </ol>

                                </td>
                                <td>{{$dt->no_of_ctn}}</td>


                            </tr>
                            @endforeach
{{--                            @dd('as');--}}
                            <tr>

                                <td>

                                </td>
                                <td style="text-align: center;">
                                    <h3>Total</h3>
                                </td>

                                <td>

                                    {{$total_ctn}}
                                </td>


                            </tr>
                            </tbody>
                        </table>

                        <div class="flex justify-between mt-[23px] items-center" style="border: none">
                            <div class="text-[15px] font-bold">
                                <p>No of CTN - {{$total_ctn}}</p>
                            </div>
                            <div >
                                @php
                                    echo '<img src="data:image/png;base64,' . DNS2D::getBarcodePNG('https://erp.print247.us/admin/us-order-packing-lists/'.$packing_list->id, "QRCODE",2,2) . '" alt="barcode"   />';

                                @endphp
                            </div>
                        </div>
                    </div>
                </div>




            </div>
        </div>
    </div>

    {{-- Single delete modal --}}

@stop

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
