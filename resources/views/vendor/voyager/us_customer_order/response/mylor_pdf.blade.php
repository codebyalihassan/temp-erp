<!DOCTYPE html>
<html lang="en">
<head>
    <title>Print247.us</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css" integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        .container-fluid {
            width: 650px;
            padding-right: 10px;
            padding-left: 10px;
            margin-right: 0px;
            margin-left: 0px;
        }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th {
             padding: 8px;
             line-height: 0.8;
             vertical-align: top;
             border-top: none;
         }

        .row>[class*=col-] {
            margin-bottom: 0px!important;
        }.table>thead>tr>th {
             border-color: #eaeaea;
             /*background: #0a568c;*/
             background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;
             color: white!important;
             color: white;
         }b, optgroup, strong {
              font-weight: bold;
          }hr {
               margin-top: 0px;
               margin-bottom: 0px;
               border: 0;
               border-top: 1px solid #000;
           }.set_icon{
                font-size: 21px;
                font-weight: 900;
                color: green;
            }

    </style>
    <style>

        .form-control1 {
            display: block;

            height: 34px;
            padding: 3px 1px 2px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 10px;
            line-height: 1.4;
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
        .form-controlnew {
            display: block;

            height: 34px;
            padding: 3px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            /*border: 2px solid;*/

            border-top:2px solid;
            /*border-right: 2px solid;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-controlnewl {
            display: block;

            height: 34px;
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            /*border: 2px solid;*/

            border-top:2px solid;
            border-right: 2px solid;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-control12 {
            display: block;

            height: 34px;
            /*padding: 9px 1px 1px 14px;*/
            /*padding: .375rem .75rem;*/
            font-size: 2rem;
            line-height: 1;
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
        .form-control1a {
            display: block;

            height: 34px;
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control2 {
            display: block;

            height: 34px;
            padding: 7px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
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

        .order_detail {
            margin-top: -4px;
            text-align: center;
            font-weight: bold;
        }

        .form-controlchk {
            display: block;

            height: 34px;
            padding: 3px 1px 1px 4px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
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

            height: 34px;
            padding: 7px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 14px;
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

            height: 34px;
            padding: 3px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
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

            height: 34px;
            padding: 5px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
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

            height: 34px;
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-bottom2 {
            display: block;

            height: 201px;
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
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

        .textfontchk12 {
            font-size: 12px;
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
            margin-top: -4px;

        }

        .textcustomer {
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .form_customer {
            display: block;

            height: 33px;
            padding: 5px 1px 1px 14px;
            /* padding: .375rem .75rem; */
            font-size: 0.9rem;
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
        .as {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

    </style>
</head>
<body>


<div class="container-fluid">
<div class="row">
    <div id="customer-order" class="modal fade" role="dialog">
        <div class="modal-dialog modal-lg">

            <!-- Modal content-->
            <div class="modal-content p-5">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Modal Header</h4>
                </div>
                <div class="modal-body">

            <div class="row">
                <div class="col-md-12 col-sm-12 col-xs-12">
                <center><img src="{{asset('images/newlogo.jpeg')}}" style="height: 50px;width: 30%">
                </center>
                </div>
            </div>
            <br>
            <div class="row " style="text-align: center">
                <div class="col-md-6 col-sm-6 col-xs-6" style="margin-bottom: 0px">
                    <p style="font-size: 25px;font-weight: bolder;margin-bottom: 10px;">Order #

                        {{sprintf('%04d',$customer_order->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime($customer_order->job_date))}}
                    </p>
                </div>

                <div class="col-md-6 col-sm-6 col-xs-6" style="margin-bottom: 10px">
                    @php
                        echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$customer_order->ref_order_id)."-".date('Y-m', strtotime($customer_order->job_date))  , "C128",1.5,40) . '" alt="barcode"   />';
                    @endphp
                </div>
            </div>

            <div class="row">
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                    <div style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont">ORDER DATE</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;" class="form-control1"><p
                            class="textfont">{{date('d-m-Y', strtotime($customer_order->job_date))}}</p>
                    </div>
                </div>


                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-5 col-sm-5 col-xs-5">
                    <div style="margin: 0px; background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont">Expected Order Delivery Date</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;" class="form-control-last"><p
                            class="textfont">{{date('d-m-Y', strtotime($customer_order->expected_delivery_date))}}</p>
                    </div>
                </div>
            </div>

            @php
                $num=count($customer_order->order_takingDetail)
            @endphp
            @foreach($customer_order->order_takingDetail as $key=>$order_detail)
                @php
                    $var = NULL;
                $first=json_decode($customer_order->first, true);
                  if(empty($first)){
                      $first=array($var);
                  }

                $glass=json_decode($customer_order->glass, true);
                   if(empty($glass)){
                      $glass=array($var);
                  }                            $pasting=json_decode($customer_order->pasting, true);
                       if(empty($pasting)){
                      $pasting=array($var);
                  }
                $bossing=array($customer_order->bossing);
                $cut=array($customer_order->cut);
                $a=array_merge($first,$glass,$pasting,$bossing,$cut);
               $a=array_filter($a);
               $a=array_values($a);

               $count1=count($a);
               $count2=count($a);
               $sku_name=json_decode($customer_order->sku_name, true);
                  if(empty($sku_name)){
                      $sku_name=array();
                  }
               $sku_qty=json_decode($customer_order->sku_qty, true);
                  if(empty($sku_qty)){
                      $sku_qty=array();
                  }

                @endphp

                <div class="row">
                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                        <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                             class="form-control1"><p class="simplefont">CUSTOMER NAME</p></div>
                    </div>
                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9">
                        <div style="margin: 0px;" class="form-control-last"><p
                                class="textfontchk1 as">{{@$customer_order->customer->company_name}}</p>
                        </div>
                    </div>


                </div>



        <div class="row ">
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                     class="form-control1"><p class="simplefont">JOB NAME</p></div>
            </div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-9 col-sm-9 col-xs-9">
                <div style="margin: 0px;" class="form-control-last"><p
                        class="textfontchk1">{{$order_detail->job_name}}</p></div>
            </div>

        </div>
        <div class="row ">

            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                     class="form-control1"><p class="simplefont">Order Urgency</p></div>
            </div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <div style="margin: 0px;" class="form-control1"><p
                        class="textfontchk1">@if($customer_order->order_urgency==1) Standard @else Rush @endif</p></div>
            </div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                     class="form-control1"><p class="simplefont">Thickness</p></div>
            </div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <div style="margin: 0px;" class="form-control-last1"><p
                        class="textfont">{{$customer_order->thickness}} μm</p></div>
            </div>
        </div>

        <div class="row">
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-10 col-sm-10 col-xs-10"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control1"><p class="simplefont">SKU NAME</p></div></div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;" class="form-control-last"><p class="simplefont">SKU QTY</p></div></div>

        </div>
        @foreach($sku_name as $key=>$name)
            <div class="row">
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-10 col-sm-10 col-xs-10"><div style="margin: 0px;" class="form-control2"><p class="textfontchk1" style="@if(strlen($name)>65) font-size: 12px @else font-size: 14px @endif">{{$name}}</p></div></div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2"><div style="margin: 0px;" class="form-control-last"><p class="textfont" >{{$sku_qty[$key]}}</p></div></div>

            </div>
        @endforeach

        <div class="row">
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                     class="form-control1"><p class="simplefont">Is Bench Mark</p></div>
            </div>

            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-5 col-sm-5 col-xs-5">
                <div style="margin: 0px;" class="form-control1"><p class="textfont">
                        {{@$order_detail->benchMark_sample}}
                    </p></div>
            </div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                     class="form-control1"><p class="simplefont">Total Sku</p></div>
            </div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                <div style="margin: 0px;" class="form-control-last"><p
                        class="textfont">{{array_sum($sku_qty)}}</p></div>
            </div>

        </div>


        <div class="row">
            <div style="padding: 0px ;" class="col-md-12 col-sm-12 col-xs-12">
                <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                     class="form-control-fullcol"><p style="color:white!important;-webkit-print-color-adjust: exact;">Pouch Making Detail</p></div>
            </div>

        </div>
        <center>
            <div class="row">

                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont text-uppercase">Child Resistant</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont text-uppercase">Tear Notch</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control-last"><p class="simplefont text-uppercase">Zipper</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-controlnew"><p class="simplefont text-uppercase">Hang Hole({{$customer_order->hole}})</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-controlnew"><p class="simplefont">Euro</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-controlnewl"><p class="simplefont">Round</p></div>
                </div>


            </div>
            <div class="row">

                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1">
                        @if($customer_order->child_resistant==1)
                        <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif


                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1">
                        @if($customer_order->tear_notch==1)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif

                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control-last">
                        @if($customer_order->zipper==1)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif
                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-controlnew">
                        @if($customer_order->hanghole==1)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif
                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-controlnew">
                        @if($customer_order->hole=='euro')
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif
                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-controlnewl">
                        @if($customer_order->hole=='round')
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif
                    </div>
                </div>


            </div>
        </center>

        <div class="row">
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                     class="form-control-fullcol"><p
                        style="color:white!important;-webkit-print-color-adjust: exact;"
                        class="simplefont text-uppercase">Pouch Finishing Details</p></div>
            </div>

        </div>

        <center>
            <div class="row">

                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">

                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont">Glass</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont">Matt</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont">Matt+SpotUV</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont">Softtouch</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont">Softtouch+SpotUV</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control-last"><p class="simplefont"></p></div>
                </div>


            </div>
            <div class="row">

                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1">

                        @php
                            $check=array_search("Glass",$glass);

                        @endphp
                        @if($check!==false)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif


                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1">
                        @php
                            $check=array_search("Matt",$glass);

                        @endphp
                        @if($check!==false)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif

                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1">
                        @php
                            $check=array_search("Matt+SpotUV",$glass);

                        @endphp
                        @if($check!==false)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif
                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1">
                        @php
                            $check=array_search("Softtouch",$glass);

                        @endphp
                        @if($check!==false)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif
                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1">
                        @php
                            $check=array_search("Softtouch+SpotUV",$glass);

                        @endphp
                        @if($check!==false)
                            <i class="fa-solid fa-circle-check set_icon"></i>
{{--                            <i style="color: green;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="material-icons" >check_circle</i>--}}
                        @else
                            <i style="color: red;font-size: 23px;margin-left: -20px;margin-top: -4px;" class="glyphicon glyphicon-remove-circle"></i>
                        @endif
                    </div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-2 col-sm-2 col-xs-2">
                    <div style="margin: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control-last">

                    </div>
                </div>


            </div>
        </center>
        <div class="row">
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                     class="form-control-fullcol"><p
                        style="color:white!important;-webkit-print-color-adjust: exact;"
                        class="simplefont text-uppercase">Layer Composition({{$customer_order->layer_no}})</p></div>
            </div>

        </div>

        <center>
            <div class="row">

                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont text-uppercase">Layer 1</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont text-uppercase">Layer 2</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control1"><p class="simplefont text-uppercase">Layer 3</p></div>
                </div>
                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                    <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                         class="form-control-last"><p class="simplefont text-uppercase">Layer 4</p></div>
                </div>



            </div>
            @php

                $layers=json_decode($customer_order->layer);
            @endphp
            <div class="row">
                @php
                    $x=0;
                @endphp
                @foreach ($layers as $key=>$layer)



                    {{--                                    <input type="number" name="dimension[]" class="form-control m-input" value="{{$dem}}" readonly autocomplete="off">--}}
                    @if($x==3)
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control-last"><p class="simplefont">{{$layer}}</p></div>
                        </div>

                    @else

                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1"><p class="simplefont">{{$layer}}</p></div>
                        </div>
                    @endif
                    @php
                        $x++;
                    @endphp
                @endforeach

                @while($x<4)

                    @if($x==3)
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control-last"><p class="simplefont"></p></div>
                        </div>
                    @else
                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">

                            <div style="padding-left: 0px;background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;"
                                 class="form-control1"><p class="simplefont"></p></div>
                        </div>
                    @endif

                    @php
                        $x++;
                    @endphp
                @endwhile

            </div>
        </center>


        @php

            $layers=json_decode($customer_order->layer);
        @endphp

        <div class="row">
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                     class="form-control-fullcol"><p
                        style="color:white!important;-webkit-print-color-adjust: exact;"
                        class="simplefont text-uppercase">Image</p></div>
            </div>
        </div>

        @endforeach
        <div class="row">

            <div class="form-control-bottom2 form-control">
                @php
                    $as=json_decode($customer_order->dimension);
                    $alphabet=json_decode($customer_order->usOrderImg->dimension_name);

                @endphp
                <div style="padding: 0px;" class="col-md-4 col-sm-4 col-xs-4">
                    <table class="table table-bordered" style="width: 100%">
                        <thead>
                        <tr >
                            <th style="padding: 7px;text-align: center" colspan="2" scope="col">DIMENSIONS</th>
                        </tr>
                        <tr >
                            <th style="font-size: 14px;padding: 5px;font-weight: bolder" scope="col">Dimension Name</th>
                            <th style="font-size: 14px;padding: 5px;font-weight: bolder" scope="col">Value</th>
                        </tr>
                        <tbody>
                        @foreach ($as as $key=>$dem)

                            <tr>
                                <td class="text-uppercase" style="font-size: 14px;padding: 5px">Dimension {{$alphabet[$key]}}</td>
                                <td style="font-size: 14px;padding: 5px">{{$dem}} {{$customer_order->unit}}</td>
                            </tr>
                            {{--                                    <input type="number" name="dimension[]" class="form-control m-input" value="{{$dem}}" readonly autocomplete="off">--}}
                        @endforeach
                        </tbody></table>

                </div>

                {{--                            <div class="col-md-1 col-sm-1 col-xs-1"></div>--}}
                <div class="col-md-2 col-sm-2 col-xs-2"></div>

                <div style="padding: 0px;" class="col-md-5 col-sm-5 col-xs-5"><label><img
                            style="filter: contrast(100%);width: 100%"
                            src="{{asset('storage/'.@$customer_order->usOrderImg->name)}}"></label></div>
                <div class="col-md-1 col-sm-1 col-xs-1"></div>



            </div>
        </div>
        <div class="row">

            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                     class="form-control-fullcol"><p
                        style="color:white!important;-webkit-print-color-adjust: exact;"
                        class="simplefont text-uppercase">Any Special Requirement</p></div>
            </div>

        </div>
        <div class="row">
            <div style="padding: 0px ;margin-bottom: 0px" class="col-md-12 col-sm-12 col-xs-12"><textarea
                    class="form-control-bottom form-control"
                    rows="3">{{$customer_order->special_requirement}}</textarea></div>

        </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>

        </div>
    </div>


</div>

</div>


<script>
    $(document).ready(function(){
        $('#customer-order').modal('show');
    })
</script>

</body>
</html>
