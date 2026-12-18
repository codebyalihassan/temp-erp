@extends('voyager::master')

@section('page_header')
    <style>
        @media print {
            .print-line {
                page-break-inside: avoid;
                margin-bottom: 10px; /* Adjust as needed */
            }

            .print-line:after {
                content: "\A"; /* Add line break after each div */
                white-space: pre; /* Preserve white spaces */
            }
        }

        .simplefont {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: bold;
        }

        .form-control1 {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 9px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control2 {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 5px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-controlchk {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 3px 1px 1px 4px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-fullcol {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 9px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-right: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-last {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 9px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-last1 {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 5px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-bottom {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .textfont {
            font-size: 15px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontchk {
            font-size: 9px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontremark {
            padding: 9px 5px 2px 3px;
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontremarknew {
            padding: 0px;
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .simplefont {
            font-weight: bold;
        }

        .textfontchk1 {
            font-size: 18px;
            font-weight: 600;

        }

        .textcustomer {
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .form_customer {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 5px 1px 1px 14px;
            /* padding: .375rem .75rem; */
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /* border-radius: .25rem; */
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

    </style>

@stop

@section('content')
    @foreach($jobcard->combination_detail as $key=>$combination)
        @php
        $print247orderid="";
            $order=json_decode($jobcard->order_id);
                                       $orderall=\App\Models\UsCustomerOrder::wherein('id',$order)->get();
                                       foreach ($orderall as $sinleorder){
                                           $print247orderid=$print247orderid.",".$sinleorder->order_ref;

                                       }
                   $order_key=$key+1;
            @endphp
        <div class="print-line" id="append" style="margin-top: 50px;padding-bottom: 100px">

            <div class="col-md-8 col-md-offset-2">

                <div class="page-content read container">

                    <div id="printpage">
                        <div class="row" style="text-align: center">
                            <div class="col-md-12 col-sm-12 col-xs-12" style="margin-bottom: 0px">
                                <p style="font-size: 25px;font-weight: bolder;margin-bottom: 10px;">Job Ticket #
                                    {{$jobcard->combination_ref}}-{{$order_key}}
                                </p>
                            </div>

                        </div>
                        <div class="row" style="text-align: center">
                            <div class="col-md-12 col-sm-12 col-xs-12" style="margin-bottom: 10px">
                                <img
                                    src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAATgAAAAyAQMAAADyXVX7AAAABlBMVEX///8AAABVwtN+AAAAAXRSTlMAQObYZgAAAAlwSFlzAAAOxAAADsQBlSsOGwAAAEJJREFUOI3tyrEJACAMBEDBVsgqgq3wqwsZ4FcR0gbUMSy+u+JKmGcQdWQ6HWAD+maEoWE+nj5Wsujp6enp6el9+y5hEx3BeTBXIgAAAABJRU5ErkJggg=="
                                    alt="barcode"></div>
                        </div>

                        <div class="row">
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div
                                    style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                    class="form-control1"><p class="simplefont">JOB NUMBER #</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;" class="form-control1">


                                    <p style="font-weight: bold">{{$jobcard->combination_ref}}-{{$order_key}}</p>
                                    <p style="font-weight: bold">{{$jobcard->combination_ref}}-{{$order_key}}</p>
                                </div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div
                                    style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                    class="form-control1"><p class="simplefont">ORDER DATE</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;" class="form-control1"><p
                                        class="textfont"> {{date('m-d-Y',strtotime($jobcard->created_at))}}</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div
                                    style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                    class="form-control1"><p class="simplefont">Delivery Commitment Date:</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;" class="form-control-last"><p class="textfont"
                                                                                       style="color: red"> {{date('m-d-Y',strtotime($jobcard->created_at))}} </p>
                                </div>
                            </div>
                        </div>
                        <div class="row">

                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                                <div
                                    style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                    class="form-control1"><p class="simplefont">CUSTOMER NAME</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-4 col-sm-4 col-xs-4">
                                <div style="margin: 0px;display: flex" class="form-control1"><p
                                        class="textfontchk1">{{$jobcard->customer->company_name}}</p></div>
                            </div>


                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div
                                    style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                    class="form-control1"><p class="simplefont">PO Number</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                                <div style="margin: 0px;" class="form-control1"><p class="textfontchk1">{{$print247orderid}}</p></div>
                            </div>


                        </div>


                    </div>
                    @php
                        $order=json_decode($jobcard->order_id);
                        $orderid=$order[0];
                        $ordercustomer=\App\Models\UsCustomerOrderDetails::where('us_customer_order_id',$orderid)->first();
                        $finish=[];
                            $orderall=\App\Models\UsCustomerOrder::wherein('id',$order)->get();
                            foreach ($orderall as $singleorder){
//                                dd($singleorder->glass,$singleorder);
                                $glass=explode(" + ",$singleorder->glass);
                                $cut=explode(" + ",$singleorder->cut);
                                $bossing=explode(" + ",$singleorder->bossing);
                                if(is_array($glass)){
                                foreach ($glass as $dt){
                                  array_push($finish,$dt);
                                }}
                                if(is_array($cut)){
                                foreach ($cut as $dt){
                                  array_push($finish,$dt);
                                }
                                }
                               if(is_array($bossing)){
                                foreach ($bossing as $dt){
                                  array_push($finish,$dt);
                                }
                                }

                            }
                            $finish = array_filter($finish);
                            $finish = array_unique($finish);
                            $finish = array_values($finish);
                    @endphp
{{--                    @dd($finish)--}}
                    @if(@$_REQUEST['dev']==1)

                        {{--            dd($orderid);--}}
                        @dd($jobcard,$combination,$orderid,$order,)
                    @endif
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">Job NAME</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9">
                            <div style="margin: 0px;" class="form-control-last1"><p
                                    class="textfontchk1">{{$combination->combination_detail_item[0]->sku_name->name}}</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">Material;</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9">
                            <div style="margin: 0px;" class="form-control-last1"><p
                                    class="textfontchk1">{{$ordercustomer->material->product_name}}</p></div>
                        </div>

                    </div>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">ARTWORK INFO</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div style="margin: 0px;" class="form-control1"><p class="textfontmachine">ArtWork Ready</p>
                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">MACHINE</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div style="margin: 0px;" class="form-control-last"><p
                                    class="textfontmachine">{{@$combination->machine->name}} {{@$combination->machine->model}}</p>
                            </div>
                        </div>

                    </div>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">ARTWORK NOTE</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9">
                            <div style="margin: 0px;" class="form-control-last"><p class="textfont">Approved</p></div>
                        </div>
                    </div>


                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                            <div
                                style="font-size: 12px; margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">ITEM #</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-5 col-sm-5 col-xs-5">
                            <div
                                style="font-size: 12px; margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">ITEM NAME</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                            <div
                                style="font-size: 12px; margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">ITEM UP's</p></div>
                        </div>

                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                            <div
                                style="font-size: 12px; margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">ITEM QTY</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div
                                style="font-size: 12px; margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p style="margin: 6px" class="simplefont">ITEM PRICE</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div
                                style="font-size: 12px; margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control-last"><p class="simplefont">LINE TOTAL</p></div>
                        </div>

                    </div>
                    @foreach($combination->combination_detail_item as $key=>$singleitem)
                        <div class="row">
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                                <div style="margin: 0px;" class="form-control1"><p class="textfont">{{$key+1}}</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-5 col-sm-5 col-xs-5">
                                <div style="margin: 0px;" class="form-control1"><p style="font-size: 9px!important;"
                                                                                   class="textfont">{{$singleitem->sku_name->name}}</p>
                                </div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                                <div style="margin: 0px;" class="form-control1"><p
                                        class="textfont">{{$singleitem->ups}}</p></div>
                            </div>

                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                                <div style="margin: 0px;" class="form-control1"><p
                                        class="textfont">{{$singleitem->qty}}</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;" class="form-control1"><p style="margin: 6px" class="textfont">
                                        0</p></div>
                            </div>
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                                <div style="margin: 0px;" class="form-control-last"><p class="textfont">0</p></div>
                            </div>
                        </div>
                    @endforeach


                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">REMARKS</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-4 col-sm-4 col-xs-4">
                            <div style="margin: 0px;" class="form-control1"><p class="textfont"></p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                            <div style="margin: 0px;" class="form-control1"><p style="margin: 6px"
                                                                               class="textfont">{{$combination->total_ups}}</p>
                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                            <div style="margin: 0px;" class="form-control1"><p style="margin: 6px"
                                                                               class="textfont">{{$combination->combination_detail_item->sum('qty')}}</p>
                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;" class="form-control1"><p class="textfont"></p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;" class="form-control-last"><p class="textfont"></p></div>
                        </div>

                    </div>
                    @php
                        $sheet_used=$combination->combination_detail_item[0]->qty/$combination->combination_detail_item[0]->ups;
                    @endphp


                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">SHEET AS ORDER</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div style="margin: 0px;" class="form-control2"><p class="textfontchk1">{{$sheet_used}}</p>
                            </div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">WASTE</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div style="margin: 0px;" class="form-control-last"><p class="textfont">0</p></div>
                        </div>

                    </div>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">SHEET REQUIRED</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div
                                style="margin: 0px;background-color:  black!important;-webkit-print-color-adjust: exact;"
                                class="form-control2"><p
                                    style="color:white!important;-webkit-print-color-adjust: exact;"
                                    class="textfontchk1">{{$sheet_used}}</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-controlchk"><p class="textfontremark">REMARKS</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6">
                            <div style="margin: 0px;" class="form-control-last"><p class="textfont"></p></div>
                        </div>
                    </div>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">SHEET SIZE</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">WIDTH</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;" class="form-control2"><p
                                    class="textfontchk1">{{$combination->sheet_size_width}}</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control1"><p class="simplefont">CUT OFF</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                            <div style="margin: 0px;" class="form-control2"><p
                                    class="textfontchk1">{{$combination->sheet_size_cutoff}}</p></div>
                        </div>
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                            <div
                                style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                class="form-control-last"><p class="textfontchk">SIZE IN MM</p></div>
                        </div>

                    </div>
                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                            <div
                                style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                                class="form-control-fullcol"><p
                                    style="color:white!important;-webkit-print-color-adjust: exact;" class="simplefont">
                                    JOB PROCESSING DATA</p></div>
                        </div>

                    </div>
                    <div class="row">
                        @php
                        $key=0;
                        @endphp
                        @foreach($finish as $singlefinish)
                            @php
                                $key++;
                            @endphp
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                                <div
                                    style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;overflow: hidden;text-overflow: ellipsis;white-space:nowrap;"
                                    class="form-controlchk"><p class="textfontchk">{{$singlefinish}}</p></div>
                            </div>
                        @endforeach
                        @while($key<12)
                            @php
                                $key++;
                            @endphp
                            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1">
                                <div
                                    style="margin: 0px;background-color:rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;overflow: hidden;text-overflow: ellipsis;white-space:nowrap;"
                                    class="form-controlchk"><p class="textfontchk"></p></div>
                            </div>
                        @endwhile

                    </div>

                    <div class="row">
                        <div style="padding: 0px ;margin-bottom: 0px" class="col-md-12 col-sm-12 col-xs-12"><textarea
                                class="form-control-bottom form-control" rows="4">{{$combination->remarks}}</textarea></div>

                    </div>

                </div>
            </div>
        </div>
    @endforeach
@stop

@section('javascript')
    <script>function openModal() {
            document.getElementById('reasonModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('reasonModal').style.display = 'none';
        }

        document.getElementById('reasonForm').addEventListener('submit', function(event) {
            var reasonInput = document.getElementById('reason');
            if (reasonInput.value.trim() === '') {
                alert('Please provide a reason for rejection.');
                event.preventDefault();
                return;
            }
            closeModal(); // Call the function to close the modal
        });
        // If reason is provided, submit the form
        // This will submit the form to the action URL specified in the form tag
        // You can also perform AJAX submission if needed

    </script>
    {{--    <script>--}}
    {{--        console.log('asssss');--}}
    {{--        var html = $('#content').html(); // Fetch HTML content--}}
    {{--        $('#append').html(html);--}}
    {{--    </script>--}}
@stop
