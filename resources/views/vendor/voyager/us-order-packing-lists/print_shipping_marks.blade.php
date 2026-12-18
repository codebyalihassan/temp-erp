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
{{--            <a href="{{asset('/admin/us-order-packing-lists/2685/print')}}" id="butn" class="btn btn-warning customBtn">--}}
{{--               View Label Name Wise --}}
{{--            </a>--}}
{{--            <a href="{{asset('/admin/us-order-packing-lists/2685/print?dev=1')}}" id="butn" class="btn btn-warning customBtn">--}}
{{--               View Packing Name Wise --}}
{{--            </a>--}}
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
        .collapse{
            visibility: visible !important;
        }
        .bt0 {
            border-bottom: 0px !important;
            border: 2px solid;
            height: 30px;
            margin-bottom: 0px !important;
        }

        .bttp0 {
            border-bottom: 0px !important;
            border-top: 0px !important;
            border: 2px solid;
            height: 30px;
            margin-bottom: 0px !important;
        }

        .tp0 {

            border-top: 0px !important;
            border: 2px solid;
            height: 30px;
            margin-bottom: 0px !important;
        }

        .all0 {

            border: 0px !important;
            border: 2px solid;
            height: 5px;
            margin-bottom: 0px !important;
        }

        .allok {
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px !important;
        }

        .allok1 {
            border: 2px solid;
            height: 35px;
            margin-bottom: 0px !important;
            border-bottom: 0px;
        }

        .allok2 {
            border: 2px solid;
            height: 35px;
            margin-bottom: 0px !important;
            border-top: 0px;
        }

        .allok3 {
            border: 2px solid;
            height: 35px;
            margin-bottom: 0px !important;
            border-top: 0px;
            border-bottom: 0px;
        }

        @media print {
            /*@page{margin: 0px  }*/
            html, body { /*margin: 1.6cm;*/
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
            #butn {
                display: none;
                position: absolute;
            }

            #butna1 {
                display: none;
                position: absolute;
            }

            #butna2 {
                display: none;
                position: absolute;
            }

            #butna3 {
                display: none;
                position: absolute;
            }

            #butna4 {
                display: none;
                position: absolute;
            }

            #butna5 {
                display: none;
                position: absolute;
            }

            #butna6 {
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

            .page-header,
            .navbar,
            .side-menu,
            .breadcrumb-container {
                display: none !important;
            }

            .content-container,
            .side-body,
            .container-fluid {
                margin-top: 0 !important;
                padding-top: 0 !important;
            }

            .shipping-label {
                margin-top: 0 !important;
                margin-bottom: 0 !important;
                page-break-after: always;
                break-after: page;
                page-break-inside: avoid;
                break-inside: avoid;
                page-break-before: auto;
                break-before: auto;
            }

            .shipping-label:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }

            .shipping-label:first-of-type {
                page-break-before: auto;
                break-before: auto;
            }

            .mar_b {
                margin-top: 0 !important;
                margin-bottom: 0 !important;
            }

            .page-content {
                margin-top: 0 !important;
                padding-top: 0 !important;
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

        @page {
            width: 100mm;
            height: 150mm;
            margin: 0;
        }

        /* output size */
        body.receipt .sheet {
            width: 95mm;
            height: 140mm
        }

        /* sheet size */
        @media print {
            body.receipt {
                width: 100mm
            }
        }

        /* fix for Chrome */
        .for_border {
            background: white;
            /*border: 3px solid black;*/
            border-radius: 10px;
            width: 95mm;
            margin-left: 0px;
            margin-top: 0px;
            height: 140mm;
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

        .for_imgset {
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

        .row > [class*=col-] {
            margin-bottom: 0px;
        }

        hr {
            margin-top: 4px;
            margin-bottom: 4px;
            border-top: 2px solid grey;
        }

        .barcode {
            width: 100%;
            height: auto;
        }

        .qrcode {
            width: 55%;
            height: auto;
            margin-bottom: 10px;
            margin-top: 10px;
            margin-left: 20%;
        }

        .border_left {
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
        .mar_b {
            margin-top: 50px;
            margin-bottom: 80px;
        }

        .h4, .h5, .h6, h4, h5, h6 {
            margin-top: 9px;
            margin-bottom: 8px;
        }

        .box_id {
            margin-top: 0px;
            margin-bottom: 0px;
            text-align: center;
        }

        div {
            color: #000000;
        }

        .h3, h3 {
            font-size: 23px;
        }

    </style>
@stop

@section('content')

    @php
        $company_id = @$packing_list->customer->company_id ?? 1;
        $company = \App\Models\BusinessCompany::find($company_id);
        $logoImagePath = Storage::disk('public')->url($company->logo);
    @endphp
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                {{--@if($order->delivery_type == 'jobcard')--}}
                {{--@dd($total_ctn);--}}

                {{--                    @endphp--}}

                @php

                    $rowcount=1;
                @endphp
                @foreach($packing_list->packingDetail as $key=>$dt)
                    @php
                        $new=0;
                    @endphp
                    {{--                        @dd($dt->no_of_ctn)--}}
                    @while($new<$dt->no_of_ctn)
                        {{--                        @dd($packing_list);--}}

                        <div class="row mar_b shipping-label">
                            <div class="col-md-3 col-sm-3 col-xs-3"></div>

                            <div class="col-md-6 col-sm-6 col-xs-6 for_border ">

                                <div class="flex justify-between pt-[20px]" style="border: none">
                                    <div>
                                        <img src="{{$logoImagePath}}" alt="" width="150px;"
                                             style="margin-top: 10px;margin-left: -6px">
                                    </div>
                                    <div class=" text-[8px] mt-[10px]" style="border: none">
                                        <p class="font-bold"><span
                                                class="font-bold">Packing List #</span> {{$packing_list->packing_ref}}
                                        </p>
                                        <div class="flex justify-center gap-4" style="border: none">
                                            <div>

                                                <p class="font-bold">Order #</p>
                                            </div>
                                            <div>
                                                <p class="font-bold">{{implode(", ", $packing_list->order_ref)}}</p>

                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class=" mt-[20px]">
                                    <p class="text-[15px] font-bold text-center">Item Wise Packaging Details</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[12px]" style="font-weight: 400"><span class="text-[9px] font-bold">Customer Name :</span> {{$packing_list->customer->company_name}}
                                    </p>
                                </div>
                                <!-- table -->

                                <div class="h-[300px] mt-[5px]" style="border: none">
                                    <div class="flex justify-between text-[14px] font-bold" style="border: none">
                                        <div class="flex gap-8" style="border: none">
                                            <div><p>#</p></div>
                                            <div><p>Item Name</p></div>
                                        </div>
                                        <div style="border: none">
                                            <p>Quantity</p>
                                        </div>
                                    </div>
                                    @php
                                        $commodity=json_decode($dt->commodity);
                                        $qty=json_decode($dt->qty);
                                    @endphp

                                    @if(@$_REQUEST['dev']==1)
                                        @foreach($dt->skus as $key111=>$singlesku)
                                            <div class="flex justify-between text-[8px]" style="border: none">

                                                <div class="flex gap-8" style="border: none">
                                                    <div><p class="font-black  text-[12px]"> {{$key111+1}}</p></div>
                                                    <div class="uppercase w-[230px] font-black"><p> {{$singlesku->sku->id_ref}}</p></div>
                                                </div>
                                                <div class="text-center" style="border: none">
                                                    <p class="text-center font-black  text-[12px]"
                                                       style="margin-left: -61px">{{$singlesku->qty}}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        @foreach($dt->skus as $key111=>$singlesku)
                                            <div class="flex justify-between text-[8px]" style="border: none">

                                                <div class="flex gap-8" style="border: none">
                                                    <div><p class="font-black  text-[12px]"> {{$key111+1}}</p></div>
                                                    <div class="uppercase w-[230px] font-black"><p>{{$singlesku->sku->id}} - {{$singlesku->sku->name}}</p></div>
                                                </div>
                                                <div class="text-center" style="border: none">
                                                    <p class="text-center font-black  text-[12px]"
                                                       style="margin-left: -61px">{{$singlesku->qty}}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                </div>

                                {{--                                    <div class="flex flex-col" style="border: none">--}}
                                {{--                                    <div class="overflow-x-auto sm:-mx-6 lg:-mx-8" style="border: none">--}}
                                {{--                                        <div class="py-2 inline-block min-w-full sm:px-6 lg:px-8" style="border: none">--}}
                                {{--                                            <div class="overflow-hidden">--}}
                                {{--                                                <table class="min-w-full border-2 border-black text-center bor">--}}
                                {{--                                                    <thead class="border-b border-black">--}}
                                {{--                                                    <tr>--}}
                                {{--                                                        <th scope="col" class="text-[14px]   px-2 py-2 border-r border-black">--}}
                                {{--                                                            #--}}
                                {{--                                                        </th>--}}


                                {{--                                                        <th   scope="col" class="text-[14px] text-left w-[200px] text-center  px-2 py-2 border-r border-black">--}}
                                {{--                                                            Item Name--}}
                                {{--                                                        </th>--}}


                                {{--                                                        <th scope="col" class="text-[14px]   px-2 py-2">--}}
                                {{--                                                            Quantity--}}
                                {{--                                                        </th>--}}
                                {{--                                                    </tr>--}}
                                {{--                                                    </thead>--}}
                                {{--                                                    <tbody>--}}
                                {{--                                                    <!-- <tr class="border-b">--}}
                                {{--                                                      <td class="px-2 py-2 whitespace-nowrap text-[8px]   border-r">1</td>--}}
                                {{--                                                      <td class="text-[8px]  font-light px-2 w-[200px] py-2 whitespace-nowrap border-r">--}}
                                {{--                                                        Mark--}}
                                {{--                                                      </td>--}}

                                {{--                                                      <td class="text-[8px]  font-light px-2 py-2 whitespace-nowrap">--}}
                                {{--                                                        @mdo--}}
                                {{--                                                      </td>--}}
                                {{--                                                    </tr>--}}
                                {{--                                                    <tr class=" border-b">--}}
                                {{--                                                      <td class="px-2 py-2 whitespace-nowrap text-[8px]   border-r">2</td>--}}
                                {{--                                                      <td class="text-[8px]  font-light px-2 py-2 whitespace-nowrap border-r">--}}
                                {{--                                                        Jacob--}}
                                {{--                                                      </td>--}}

                                {{--                                                      <td class="text-[8px]  font-light px-2 py-2 whitespace-nowrap">--}}
                                {{--                                                        @fat--}}
                                {{--                                                      </td>--}}
                                {{--                                                    </tr> -->--}}
                                {{--                                                    @php--}}
                                {{--$commodity=json_decode($dt->commodity);--}}
                                {{--$qty=json_decode($dt->qty);--}}
                                {{--                                                @endphp--}}
                                {{--@foreach($commodity as $key111=>$commoditys)--}}
                                {{--                                                    <tr class="border-b border-black">--}}
                                {{--                                                        <td scope="col" class="text-[8px]   px-2 py-2 border-r border-black font-bold">--}}
                                {{--                                                            {{$key111+1}}--}}
                                {{--                                                        </td>--}}


                                {{--                                                        <td   scope="col" class="text-[8px] text-left w-[200px]   px-2 py-2 border-r border-black font-bold">--}}
                                {{--                                                            {{$commoditys}}--}}
                                {{--                                                        </td>--}}


                                {{--                                                        <td scope="col" class="text-[8px]   px-2 py-2 font-bold">--}}
                                {{--                                                            {{$qty[$key111]}}--}}
                                {{--                                                        </td>--}}
                                {{--                                                    </tr>--}}
                                {{--@endforeach--}}
                                {{--                                                    <tr>--}}
                                {{--                                                        <th scope="col" class="text-[14px]   px-2 py-2 border-r border-black">--}}
                                {{--                                                            Total--}}
                                {{--                                                        </th>--}}


                                {{--                                                        <th   scope="col" class="text-[14px] text-left w-[200px]  text-center px-2 py-2 border-r border-black">--}}
                                {{--                                                            {{$key111+1}}--}}
                                {{--                                                        </th>--}}


                                {{--                                                        <th scope="col" class="text-[14px]   px-2 py-2">--}}
                                {{--                                                            {{$dt->qtytotal}}--}}
                                {{--                                                        </th>--}}
                                {{--                                                    </tr>--}}
                                {{--                                                    </tbody>--}}
                                {{--                                                </table>--}}
                                {{--                                            </div>--}}
                                {{--                                        </div>--}}
                                {{--                                    </div>--}}
                                {{--                                </div>--}}
                                <!-- barcode -->
                                <div class="flex justify-between mt-[23px] items-center" style="border: none">
                                    <div class="text-[15px] font-bold">
                                        <p>BOX - {{$rowcount}}/{{$total_ctn}}</p>
                                    </div>
                                    <div>
                                        @php
                                            $carton = $new + 1;
                                            $url = $packing_list->id.'-'.$dt->id.'-'.$carton;
                                                echo '<img src="data:image/png;base64,' . DNS2D::getBarcodePNG($url, "QRCODE",2,2) . '" alt="barcode"   />';
                                        @endphp
                                        <input type="hidden" value="{{$url}}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        @php
                            $new++;
                            $rowcount++;
                        @endphp
                    @endwhile
                @endforeach


            </div>
        </div>
    </div>

    {{-- Single delete modal --}}

@stop

@section('javascript')
{{--    <script>--}}

{{--        $(document).ready(function () {--}}
{{--            var tran = $('#transport').val();--}}

{{--            show(tran);--}}
{{--        });--}}


{{--        function show(aval) {--}}
{{--            if (aval == 1) {--}}
{{--                $('.vehiclediv_ed').prop("disabled", true);--}}
{{--                $('.pickupdiv_ed').prop("disabled", true);--}}
{{--                $('.otherdiv_ed').prop("disabled", true);--}}
{{--                $('.addadiv_ed').prop("disabled", false);--}}
{{--                $('#vehiclediv').hide();--}}
{{--                $('#pickupdiv').hide();--}}
{{--                $('#otherdiv').hide();--}}
{{--                $('#addadiv').show();--}}

{{--                console.log(aval);--}}
{{--            } else if (aval == 2) {--}}
{{--                $('.vehiclediv_ed').prop("disabled", false);--}}
{{--                $('.pickupdiv_ed').prop("disabled", true);--}}
{{--                $('.otherdiv_ed').prop("disabled", true);--}}
{{--                $('.addadiv_ed').prop("disabled", true);--}}
{{--                $('#addadiv').hide();--}}
{{--                $('#pickupdiv').hide();--}}
{{--                $('#otherdiv').hide();--}}
{{--                $('#vehiclediv').show();--}}
{{--                // $('.hiddenDiv1_ed').prop( "disabled", false );--}}

{{--            } else if (aval == 3) {--}}
{{--                $('.vehiclediv_ed').prop("disabled", true);--}}
{{--                $('.pickupdiv_ed').prop("disabled", false);--}}
{{--                $('.otherdiv_ed').prop("disabled", true);--}}
{{--                $('.addadiv_ed').prop("disabled", true);--}}
{{--                $('#addadiv').hide();--}}
{{--                $('#vehiclediv').hide();--}}
{{--                $('#otherdiv').hide();--}}
{{--                $('#pickupdiv').show();--}}
{{--                // $('.hiddenDiv1_ed').prop( "disabled", false );--}}

{{--            } else if (aval == 4) {--}}
{{--                $('.vehiclediv_ed').prop("disabled", true);--}}
{{--                $('.pickupdiv_ed').prop("disabled", true);--}}
{{--                $('.otherdiv_ed').prop("disabled", false);--}}
{{--                $('.addadiv_ed').prop("disabled", true);--}}
{{--                $('#addadiv').hide();--}}
{{--                $('#vehiclediv').hide();--}}
{{--                $('#pickupdiv').hide();--}}
{{--                $('#otherdiv').show();--}}
{{--                // $('.hiddenDiv1_ed').prop( "disabled", false );--}}

{{--            } else {--}}
{{--                // $('#hiddenDiv').show();--}}
{{--                // $('.hiddenDiv').prop( "disabled", false );--}}
{{--                $('#addadiv').hide();--}}
{{--                // Form.fileURL.focus();--}}
{{--                console.log(aval);--}}
{{--            }--}}
{{--        }--}}
{{--    </script>--}}

@stop
