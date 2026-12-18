@extends('voyager::master')
@php  $jobcardss=App\Models\UsPackingList::first(); @endphp
@can('read',$jobcardss)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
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
            border: 1px solid #ccc;
        }
        .panel-body .select2-selection {
            border: 1px solid #ccc;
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
             border: none;
             font-size: 16px;
             font-weight: bold;
         }.form-control {

              border: none!important;
          }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th {
               padding: 3px;
               line-height: 1.42857143;
               vertical-align: top;
           }
        /*.select2-container--default .select2-selection--single .select2-selection__arrow {*/
        /*    height: 28px;*/
        /*    right: 3px;*/
        /*    display: none;*/
        /*}*/
        /*.panel-body .select2-selection {*/
        /*     border: none;*/
        /* }*/
        th {
            /*background-color:  rgb(0, 0, 0)!important;-webkit-print-color-adjust: exact;*/
            /*background-color: black!important;*/
            color: white !important;
        }
        .form-control[disabled], .form-control[readonly], fieldset[disabled] .form-control {
            background-color: #cbe3ea9e;
            opacity: 1;
        }.form-control {
             color: #76838f;
             background-color: #cbe3ea9e!important;
             background-image: none;
             border: 1px solid #e4eaec;
             font-weight: bolder;
            font-size: 11px;
            height: 40px;
         }
        .row {
            margin-right: 0px;
            margin-left: 0px;
        }.row>[class*=col-] {
             margin-bottom: 0px;
         }@media print {
            @page{margin: 0px  }
            html,body{margin: 0cm;
                /*width: 210mm;*/
                /* height: 297mm; */
                /*height: 282mm;*/
                font-size: 20px;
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
            }

        }
        ul{
            padding-left: 0;
            list-style: none;
        }
    </style>
@stop



@section('page_header')
    <h1 class="page-title">
        <i class=""></i>Us Packing List

        <a href='{{url("admin/us-packing-lists/{$packing_list->id}/download_pdf")}}' id="butna2" class="btn btn-warning des" >
            <i class="fas fa-download"></i> <span>Download Pdf With CBM</span>
        </a>
    </h1>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
{{--            <div class="col-lg-1 "></div>--}}
            <div class="col-lg-12 col-md-12">

                <div class="panel panel-bordered" >
                    <!-- form start -->

                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                    <div id="printpage">
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="row">
                            <div class="col-md-6">
                            <img src="{{asset('images/newlogo.jpeg')}}" style="max-width: 33%">

                            </div>
                            <div class="col-md-6">
                            <h1 class="pull-right" style="">Packing List</h1>

                            </div>
                            </div>
                            <div class="row">
                            <div class="col-md-12">
                            <hr>
                            </div>
                            </div>
                            <div class="row">
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Company Name:</label>
                                            <h4>{{$packing_list->customer->company_name}}</h4>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Ship To:</label>
                                            <h4>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name}}</h4>
                                        </div>
                                    </div>
                                </div>

                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Packing List#:</label>


                                    <h4>{{$packing_list->packing_ref}}</h4>

                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Date:</label>
                                    <h4>{{date('d-m-y',strtotime($packing_list->date))}}</h4>

                                </div>
                            </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <ul>
                                                <li>{{$packing_list->customer->name}}</li>
                                                <li>{{$packing_list->customer->company_name}}</li>
                                                <li>{{$packing_list->customer->address}}</li>
                                                <li>{{$packing_list->customer->city." ".$packing_list->customer->state." ".$packing_list->customer->zipcode}}</li>
                                                <li>{{$packing_list->customer->phone_no}}</li>
{{--                                                <li><b>Email</b>:{{$packing_list->customer->email}}</li>--}}
{{--                                                <li><b>Address</b>:{{$packing_list->customer->city}}</li>--}}
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <ul>
                                                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->name : $packing_list->customer->name}}</li>
                                                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name}}</li>
                                                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->address : $packing_list->customer->address}}</li>
                                                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->city : $packing_list->customer->city}} {{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->state : $packing_list->customer->state}} {{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->zipcode : $packing_list->customer->zipcode}}</li>
                                                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no}}</li>
                                            </ul>
                                        </div>
                                    </div>

{{--                                    <h5>{{$packing_list->customer->email}} , Address : {{$packing_list->customer->city}}</h5>--}}
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Tracking ID:</label>
                                        <div>
                                            @php
                                                echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($packing_list->packing_ref  , "C128",1,30) . '" alt="barcode"   />';
                                            @endphp
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">WayBill #:</label>
                                        <div>
                                            <h4>{{$packing_list->waybill_no}}</h4>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Ship Via:</label>
                                        <div>
                                            <h4>{{$packing_list->ship_via}}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>




                            <table class="table table-striped bg-dark" id="myTable">
                                <thead>
                                <tr>

                                    <th style="width: 20px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Ctn#</th>
                                    <th style="width: 220px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Commodity</th>
{{--                                    <th style="width: 70px;text-align: center;background-color: black!important;color:white;font-weight: bolder">HS Code</th>--}}
                                    <th style="width: 40px;text-align: center;background-color: black!important;color:white;font-weight: bolder">No of Ctn</th>
                                    <th style="width: 50px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Qty per Ctn</th>
                                    <th style="width: 50px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Qty</th>
                                        <th style="width: 50px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Unit</th>
                                    <th style="width: 70px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Wt per Ctn</th>
                                    <th style="width: 80px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Total Wt</th>
                                    <th style="width: 130px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Dims</th>
                                    <th style="width: 50px;text-align: center;background-color: black!important;color:white;font-weight: bolder">CBM</th>
                                    <th style="width: 70px;text-align: center;background-color: black!important;color:white;font-weight: bolder">Air Vol. Wt</th>
{{--                                    <th style="width: 50px;text-align: center">Air Wt</th>--}}

                                    {{--                                                    <th style="width: 150px;">Action</th>--}}
                                    {{--<th>Delete</th>--}}

                                </tr>
                                </thead>
                                <tbody id="acc_table">
                                @if(count($packing_list->packingDetail)>0)
                                    @foreach($packing_list->packingDetail as $key=> $detail)
                                    <tr>
                                        @php
                                            $volume1=($detail->dimsL)*($detail->dimsW)*($detail->dimsH);
                                            $volume2=$volume1* $detail->no_of_ctn ;
                                            $volume=$volume2 / 5000 ;
                                            $weight=$detail->no_of_ctn*$detail->wt_per_ctn;
                                        @endphp
                                        <td>
                                            <input type="number" readonly value="{{$key+1}}"  name="" placeholder=""  class="form-control serial">
                                        </td>
                                        <td>
                                            <input type="text" readonly name="commodity[]" placeholder="" value="{{$detail->commodity}}" class="form-control commodity">
                                        </td>
{{--                                        <td>--}}
{{--                                            <input type="number" readonly step="any" value="{{$detail->hs_code}}" name="hs_code[]" placeholder=""  class="form-control hs_code">--}}
{{--                                        </td>--}}
                                        <td>
                                            <input type="number" readonly step="any" value="{{$detail->no_of_ctn}}" name="no_of_ctn[]" placeholder=""  class="form-control no_of_ctn">
                                        </td>
                                        <td>
                                            <input type="number" readonly step="any" value="{{$detail->qty_per_ctn}}" name="qty_per_ctn[]" placeholder=""  class="form-control qty_per_ctn">
                                        </td>
                                        <td>
                                            <input type="number" readonly step="any" value="{{$detail->no_of_ctn*$detail->qty_per_ctn}}" name="qty[]" placeholder=""  class="form-control qty">
                                        </td>
                                        <td>
                                            <input type="text" readonly step="any" value="{{$detail->type}}"  placeholder=""  class="form-control ">
                                        </td>
                                        <td>
{{--                                            <input type="text" readonly step="any" value="{{$detail->wt_per_ctn}} KGs" name="wt_per_ctn[]" placeholder=""  class="form-control wt_per_ctn">--}}
                                            <div class="form-control">{{$detail->wt_per_ctn}} KGs <br> {{number_format($detail->wt_per_ctn*2.205,1)}} LBs</div>
                                        </td>
                                        <td>
                                            @php $lb=($detail->wt_per_ctn*2.205) * $detail->no_of_ctn @endphp
                                            @if($weight > $volume)
                                            <div class="form-control " style="color: black">{{$weight}} KGs <br> {{number_format($lb,1)}} LBs</div>
                                            @else
                                            <div class="form-control">{{$weight}} KGs <br> {{number_format($lb,1)}} LBs</div>
                                            @endif
                                        </td>
                                        <td>
{{--                                            <input type="text" readonly step="any" value="{{$detail->dimsL}} x {{$detail->dimsW}} x {{$detail->dimsH}} in " name="dims[]" placeholder=""  class="form-control dims">--}}
                                           <div class="form-control">{{$detail->dimsL}} x {{$detail->dimsW}} x {{$detail->dimsH}} cm <br> {{number_format($detail->dimsL/2.54,1)}} x {{number_format($detail->dimsW/2.54,1)}} x {{number_format($detail->dimsH/2.54,1)}} in </div>
                                        </td>
                                        <td>
                                            @php
                                                $cbm=($detail->dimsL/100)*($detail->dimsW/100)*($detail->dimsH/100);
                                                $total_cbm=$cbm* $detail->no_of_ctn;

                                            @endphp
                                            <input type="number" readonly step="any" value="{{number_format($total_cbm,3)}}" name="dims3[]" placeholder=""  class="form-control cbm">

                                        </td>
                                        <td>

                                            @if($weight < $volume)
                                            <div class="form-control" style="color: black">{{number_format($volume,1)}} KGs <br> {{number_format($volume*2.205,1)}} LBs </div>
                                            @else
                                            <div class="form-control">{{number_format($volume,1)}} KGs <br> {{number_format($volume*2.205,1)}} LBs </div>
                                            @endif
                                        </td>
{{--                                        <td>--}}
{{--                                            <input type="number" readonly step="any" value="{{$detail->commodity}}" name="dims3[]" placeholder=""  class="form-control air_wt">--}}

{{--                                        </td>--}}


                                    </tr>


                                @endforeach
                                @endif
                                @php
                                $count = count($packing_list->packingDetail);

                                @endphp
                                @for($i=$count;$i<10;$i++)
                                    <tr>

                                        <td>
                                            <input type="number" readonly value=""  name="" placeholder=""  class="form-control serial">
                                        </td>
                                        <td>
                                            <input type="text" readonly name="commodity[]" placeholder="" value="" class="form-control commodity">
                                        </td>
{{--                                        <td>--}}
{{--                                            <input type="number" readonly step="any" value="" name="hs_code[]" placeholder=""  class="form-control hs_code">--}}
{{--                                        </td>--}}
                                        <td>
                                            <input type="number" readonly step="any" value="" name="no_of_ctn[]" placeholder=""  class="form-control no_of_ctn">
                                        </td>
                                        <td>
                                            <input type="number" readonly step="any" value="" name="qty_per_ctn[]" placeholder=""  class="form-control qty_per_ctn">
                                        </td>
                                        <td>
                                            <input type="number" readonly step="any" value="" name="qty[]" placeholder=""  class="form-control qty">
                                        </td>
                                        <td>

                                            <div class="form-control"></div>
                                        </td>
                                        <td>

                                            <div class="form-control"></div>
                                        </td>
                                        <td>

                                            <div class="form-control"></div>
                                        </td>
                                        <td>

                                            <input type="number" readonly step="any" value="" name="dims3[]" placeholder=""  class="form-control cbm">

                                        </td>
                                        <td>


                                            <div class="form-control"> </div>
                                        </td>



                                    </tr>
                                @endfor
                                <tr>

                                    <td>

                                    </td>
                                    <td style="text-align: center;">
                                        <h3>Total</h3>
                                    </td>
{{--                                    <td>--}}

{{--                                    </td>--}}
                                    <td>
                                        @php
                                            $total_ctn=0;
                                            $total_wt_kg=0;
                                            $total_wt_lbs=0;
                                            $total_cbm1=0;
                                            $total_volume_kgs=0;
                                            $total_volume_lbs=0;
                                            foreach($packing_list->packingDetail as $key=> $detail)
                                            {
                                               $total_ctn=$total_ctn+$detail->no_of_ctn;
                                               $total_wt_kg=$total_wt_kg+($detail->wt_per_ctn*$detail->no_of_ctn);
                                               $total_wt_lbs=$total_wt_lbs+ (($detail->wt_per_ctn*2.205)*$detail->no_of_ctn);
                                                $cbm=($detail->dimsL/100)*($detail->dimsW/100)*($detail->dimsH/100);
                                                $total_cbm=$cbm* $detail->no_of_ctn;

                                                $total_cbm1=$total_cbm1+$total_cbm;

                                                 $volume1=($detail->dimsL)*($detail->dimsW)*($detail->dimsH);
                                                $volume2=$volume1* $detail->no_of_ctn ;
                                                $volume=$volume2 / 5000 ;

                                                $total_volume_kgs=$total_volume_kgs+$volume;

                                            }
                                        @endphp
                                        <input type="number" readonly step="any" value="{{$total_ctn}}" name="no_of_ctn[]" placeholder="" style="font-size: 13px" class="form-control no_of_ctn">
                                    </td>
                                    <td>
                                        <input type="text" readonly step="any" value="N/A" name="qty_per_ctn[]" placeholder=""  class="form-control qty_per_ctn">
                                    </td>
                                    <td>
                                        <input type="text" readonly step="any" value="N/A" name="qty[]" placeholder=""  class="form-control qty">
                                    </td>
                                    <td>
                                        <input type="text" readonly step="any" value="N/A" name="qty[]" placeholder=""  class="form-control qty">
                                    </td>
                                    <td>

                                        <input type="text" readonly step="any" value="N/A" name="qty[]" placeholder=""  class="form-control qty">
                                    </td>
                                    <td>

                                        <div class="form-control">{{number_format($total_wt_kg,1)}} KGs <br> {{number_format($total_wt_lbs,1)}} LBs</div>
                                    </td>
                                    <td>

                                        <input type="text" readonly step="any" value="N/A" name="qty[]" style="text-align: center" placeholder=""  class="form-control qty">
                                    </td>
                                    <td>

                                        <input type="number" readonly step="any" value="{{number_format($total_cbm1,3)}}" style="text-align: center" name="dims3[]" placeholder=""  class="form-control cbm">

                                    </td>
                                    <td>


                                        <div class="form-control"> {{number_format($total_volume_kgs,1)}} KGs <br> {{number_format($total_volume_kgs*2.205,1)}} LBs</div>
                                    </td>



                                </tr>

                                </tbody>
                            </table>
                            <table class="table table-striped bg-dark" id="myTable">

                                <tbody id="acc_table">

                                <tr>

                                    <td>

                                    </td>
                                    <td style="text-align: center;">
                                        <h3>Total Chargeable Weight : {{$packing_list->chargable_weight}}</h3>
                                    </td>
{{--                                    <td>--}}

{{--                                    </td>--}}




                                </tr>
                                </tbody>
                            </table>
                        </div>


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






    <script>
        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });


        document.addEventListener("mousewheel", function(event){
            if(document.activeElement.type === "number"){
                document.activeElement.blur();
            }
        });

        $('#save').on('click',(function () {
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
            for (i=0; i<=4;i++)
            {
                $("#acc_table").append("<tr>\n" +
                    "\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" readonly value=\"\"  name=\"\" placeholder=\"\"  class=\"form-control serial\">\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"text\" name=\"commodity[]\" placeholder=\"\"  class=\"form-control commodity\">\n" +
                    "                                    </td>\n" +
                    // "                                    <td>\n" +
                    // "                                        <input type=\"number\" step=\"any\"  name=\"hs_code[]\" placeholder=\"\"  class=\"form-control hs_code\">\n" +
                    // "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"no_of_ctn[]\" placeholder=\"\"  class=\"form-control no_of_ctn\">\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"qty_per_ctn[]\" placeholder=\"\"  class=\"form-control qty_per_ctn\">\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"wt_per_ctn[]\" placeholder=\"\"  class=\"form-control wt_per_ctn\">\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"dims1[]\" placeholder=\"\"  class=\"form-control dims1\">\n" +
                    "\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"dims2[]\" placeholder=\"\"  class=\"form-control dims2\">\n" +
                    "\n" +
                    "                                    </td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"number\" step=\"any\" name=\"dims3[]\" placeholder=\"\"  class=\"form-control dims3\">\n" +
                    "\n" +
                    "                                    </td>\n" +
                    "\n" +
                    "\n" +
                    "                                </tr>");
                var selectorParant = $('select').select2();
                $('.acc_table').append(selectorParant);

            }
            serial();

        });

        function serial(){
            var i=0;
            $('tr').each(function () {
                $(this).find(".serial").val(i);
                i++;

            })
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
                if(commodity != ""){
                    // alert('a')
                    $(this).find('.commodity').prop('required',true);
                    $(this).find('.hs_code').prop('required',true);
                    $(this).find('.no_of_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.wt_per_ctn').prop('required',true);
                    $(this).find('.dims1').prop('required',true);
                    $(this).find('.dims2').prop('required',true);
                    $(this).find('.dims3').prop('required',true);
                }
                else if(commodity == "")
                {
                    $(this).find('.commodity').prop('required',false);
                    $(this).find('.hs_code').prop('required',false);
                    $(this).find('.no_of_ctn').prop('required',false);
                    $(this).find('.qty_per_ctn').prop('required',false);
                    $(this).find('.qty_per_ctn').prop('required',false);
                    $(this).find('.wt_per_ctn').prop('required',false);
                    $(this).find('.dims1').prop('required',false);
                    $(this).find('.dims2').prop('required',false);
                    $(this).find('.dims3').prop('required',false);
                }
                if(no_of_ctn != ""){
                    $(this).find('.commodity').prop('required',true);
                    $(this).find('.hs_code').prop('required',true);
                    $(this).find('.no_of_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.wt_per_ctn').prop('required',true);
                    $(this).find('.dims1').prop('required',true);
                    $(this).find('.dims2').prop('required',true);
                    $(this).find('.dims3').prop('required',true);
                }
                if(qty_per_ctn != ""){
                    $(this).find('.commodity').prop('required',true);
                    $(this).find('.hs_code').prop('required',true);
                    $(this).find('.no_of_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.qty_per_ctn').prop('required',true);
                    $(this).find('.wt_per_ctn').prop('required',true);
                    $(this).find('.dims1').prop('required',true);
                    $(this).find('.dims2').prop('required',true);
                    $(this).find('.dims3').prop('required',true);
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



    </script>

    {{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>--}}



    <script>
        // document.querySelector("#today").valueAsDate = new Date();
        // var date = new Date();
        //
        // //   date.setDate(date.getDate() - 30);
        // document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 20);
    </script>
@stop
