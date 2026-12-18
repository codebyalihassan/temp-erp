<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">

    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="icon" href="{{asset('images/icon247.png')}}" type="image/gif" >
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="stylesheet" href="http://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/css/bootstrap.min.css%22">
	  	<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/js/bootstrap.min.js"></script>
    <script src="http://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/js/bootstrap.min.js%22"></script>
		<title>Cetak Laplakgar</title>


</head>
<body>

<style>

    .container-fluid {
        width: 650px;
        padding-right: 10px;
        padding-left: 10px;
        margin-right: 0px;
        margin-left: 0px;
    }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th {
         padding: 8px;
         line-height: 1.42857143;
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
       }
</style>
<div class=" container-fluid">


    <div class="row">
            <table class="table ">

                <tbody>

                <tr>
                    <td style="width: 38px;">To,</td>
                    <td>

                    </td>

                    <td style="width:228px;text-align: center;font-size: 21px;font-weight: bold" > <span style="text-align: center">Vendor Purchase Order</span></td>
                </tr>

                <tr>
                    <td >

                    </td>
                    <td style="width: 320px;">
                        {{$vendors->vendor_name->vendor_company}}
                     </td>

                     <td style="width:228px;text-align: center;">@php
                             echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG('CQ-'.sprintf("%04d",@$vendors->id)."-".date('m',strtotime(@$vendors->created_at)), "C128",2,30) . '"  alt="barcode"   />';
                         @endphp</td>
                 </tr>
                 <tr>
                     <td ></td>
                     <td>
                          {{@$vendors->vendor_name->mobile_no}}
                     </td>


                     <td style="width:228px ;text-align: center;">
                         PO-{{sprintf('%04d',$vendors->id)}}{{'-'}}{{date('m')}}
                    </td>
                </tr>

                <tr>
                    <td></td>
                    <td>
               {{@$vendors->vendor_name->city}}

                    </td>

                    <td style="width:228px ;text-align: center;"> Date :{{date('d-M-Y',strtotime(@@$vendors->created_at))}} </td>
                </tr>

                </tbody>
            </table>

    </div>
    <br>
    <br>
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <table class="table table-striped table-bordered" style="margin: -20px;">
                        <thead>
                        <tr>
                            <th style="width: 38px;text-align: left">Sr #</th>
                            <th style="width: 200px;text-align: left">Item Name</th>

                            <th style="width: 200px;text-align: left">Description</th>
                            <th style="width: 44px;text-align: left">QTY</th>
                            <th style="width: 72px;text-align: left">Unit Price</th>
                                            <th style="width: 72px;text-align: left">Line Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php
                        $sum=0;
                        @endphp
                        @foreach($vendors->details as $key=>$dt)
                            <tr>
                                <td style="width: 38px;border: 1px solid black">{{$key +1}}</td>
                                @php
                                    $key2=$dt->venderitemfind->productsss->type;
                                @endphp
                                <td style="width: 200px;border: 1px solid black">{{$dt->venderitemfind->productsss->$key2->item_name}}</td>

                                <td style="width: 200px;border: 1px solid black">{{@$dt->description}}

                                </td>
                                <td style="width: 44px;border: 1px solid black">{{@$dt->qty}}</td>

                                <td style="width: 72px;border: 1px solid black">{{ @$dt->venderitemfind->productsss->rate}}</td>


                                    <td style="width: 72px;border: 1px solid black">{{ number_format(@$dt->line_total)}}</td>
                            </tr>
                            @php
                                $sum=$sum+$dt->line_total;
                            @endphp
                        @endforeach

                @for($i=0;$i<=1;$i++)
                    <tr>
                        <td style="border: 1px solid black"></td>
                        <td style="border: 1px solid black">
                        </td>
                        <td style="border: 1px solid black"></td>
                        <td style="border: 1px solid black"></td>
                        <td style="border: 1px solid black"></td>
                        <td style="border: 1px solid black">-</td>
                    </tr>
                @endfor

                </tbody>
            </table>
        </div>
    </div>
    <br>

    <div class="container" style="display: flex;float: left">

    <div style="width: 48%;margin-top: -15px">
        <h4>Terms:</h4>

        <ul style="list-style-type:none;padding-left: 10px;margin-bottom: 0px ">
{{--                @if(is_null($quotation->terms) == false)--}}
{{--                    @foreach(json_decode(@$quotation->terms) as $term)--}}
{{--                        <li>{{$term}}</li>--}}
{{--                    @endforeach--}}
{{--                @endif--}}
            </ul>
            <ul style="list-style-type:none;padding-left: 10px; ">
                <li>{{"Due to variances in print runs, called “manufacturing tolerance”, you may receive slightly more or slightly less than your requested quantity. "}}</li>
                <li>{{"While we aim to match your requested quantity, you can expect your final quantity and price to fall within the range of 10% plus or minus . "}}</li>
                <li>{{"You will be billed for the actual quantity of your print run."}}</li>


            </ul>
        </div>

        <div style="width: 48%;float: right;margin-right: -24px;margin-top: -15px">

            <table class="table table-striped" style="margin-bottom: 0px!important;width: 100%;margin-right: -50px">
                <tr >
                    <td style="border: 1px solid black">Sub Total</td>
                    <td style="border: 1px solid black">{{$sum}}</td>

                </tr>

                <tr>
                    <td style="border: 1px solid black">Total</td>
                    <td style="border: 1px solid black">{{$sum}}</td>

                </tr>
            </table>
        </div>
    </div>






    {{--                        <div class="row">--}}
    {{--                            <div class="col-md-12 col-sm-12 col-xs-12">--}}
    {{--                                <p style="margin: 0px">Please Detach the Portion below and return it with your Payment.</p>--}}
    {{--                                <div style="border-bottom: 2px dotted"></div>--}}
    {{--                            </div>--}}
    {{--                        </div>--}}
    {{--                        <div class="row">--}}
    {{--                            <div class="col-md-12 col-sm-12 col-xs-12">--}}

    {{--                                <h4 style="text-align: center;margin-top: 10px">Make All Checks Payable To <br> [Your Company name].</h4>--}}

    {{--                            </div>--}}
    {{--                        </div>--}}
    {{--                        <div class="row">--}}
    {{--                            <div class="col-md-6 col-sm-6 col-xs-6">--}}
    {{--                                <p>Company Name</p>--}}
    {{--                                <p>Company Address</p>--}}
    {{--                                <p>[City St Zip]</p>--}}
    {{--                                <p>Phone: [000 0000 0000]</p>--}}
    {{--                                <p>Website:</p>--}}
    {{--                            </div>--}}
    {{--                            <div class="col-md-6 col-sm-6 col-xs-6" style="text-align: right">--}}
    {{--                                <div>Date <span>23-12-2021</span></div>--}}
    {{--                                <div>Invoice <span>[03354]</span></div>--}}
    {{--                                <div>Customer ID <span>[12365]</span></div>--}}

    {{--                            </div>--}}

    {{--                        </div>--}}


</div>




</body>
</html>




{{-- Single delete modal --}}



