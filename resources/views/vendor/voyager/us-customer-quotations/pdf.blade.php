<!DOCTYPE html>
<html lang="en">
<head>
    <title>Print247.us</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="icon" href="{{asset('images/icon247.png')}}" type="image/gif" >
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.0/css/bootstrap.min.css">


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
        <div class="col-md-6 col-sm-6 col-xs-6">
            <img src="./images/newlogo.jpeg" style="max-width: 100%;filter: contrast(100%)">
{{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)">--}}
            @php
                $company=\App\CompanyDetail::find(1);
            @endphp
            {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)">--}}
            {{--            <p style="margin-bottom: 0px;font-weight: bold">{{"PRINT247 "}}</p>--}}
            <p style="margin-bottom: 0px">{{$company->address_line1}}</p>
            <p style="margin-bottom: 0px">{{$company->address_line2}}</p>
            <p style="margin-bottom: 0px">Phone: {{$company->phone}}</p>
            <p style="margin-bottom: 0px">Direct: {{$company->direct}}</p>
            <p>Website: {{$company->website}}</p>
        </div>
        <div class="col-md-6 col-sm-6 col-xs-6" style="text-align: right">
            <div class="row">
                <div class="col-md-4"></div>
                <div class="col-md-7">
                    <div style="margin-top: 20px;">
                        @php


                            //   echo '<img src="data:image/jpg;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$quotation->id)."-".date('Y-m', strtotime($quotation->date))  , "C128",2,40) . '" alt="barcode"   />';
                               echo /*'<img src="data:image/png;base64,' . */ DNS1D::getBarcodeHTML(sprintf("%04d",$quotation->id)."-".date('Y-m', strtotime($quotation->date)), 'C128',2.1,50)/*. '" alt="barcode"   />'*/;
                        @endphp
                    </div>
                    <h4>
                        @if($quotation->inv_type == 'commercial')
                            <span class="font-weight-bold text-success">{{'COMMERCIAL INVOICE'}}</span>
                        @elseif(@$quotation->inv_type == 'estimate')
                            <span class="font-weight-bold text-success">{{'ESTIMATE INVOICE'}}</span>
                        @endif
                    </h4>
                    <div><b>Date</b> <span>{{date("m-d-Y",strtotime($quotation->date))}}</span></div>
                    <div><b>Invoice#</b> <span>{{$quotation->quot_ref}}</span></div>
                    <div><b>Customer ID</b> <span>{{sprintf('%05d',$quotation->customer->id)}}</span></div>
                </div>
                <div class="col-md-1"></div>
            </div>


        </div>

    </div>
    <div class="row">
        <div class="col-md-4 col-sm-4 col-xs-4">

            <div>
                <p style="font-size:15px;color: white!important; background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;">
                    Bill To</p></div>
            <ul style="list-style-type:none;padding-left: 0px ">
                <li>{{$quotation->customer->name}}</li>
                <li>{{$quotation->customer->company_name}}</li>
                <li>{{$quotation->customer->address}}</li>
                <li>{{$quotation->customer->city." ".$quotation->customer->state." ".$quotation->customer->zipcode}}</li>
                <li>{{$quotation->customer->phone_no}}</li>
            </ul>
        </div>
        <div class="col-md-1 col-sm-1 col-xs-1"></div>
        <div class="col-md-4 col-sm-4 col-xs-4">
            <div>
                <p style="font-size:15px; color: white!important;background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;color: white">
                    Ship To</p></div>
            <ul style="list-style-type:none;padding-left: 0px ">
                @if($quotation->ship_to == null)
                    <li>{{$quotation->customer->name}}</li>
                    <li>{{$quotation->customer->company_name}}</li>
                    <li>{{$quotation->customer->address}}</li>
                    <li>{{$quotation->customer->city." ".$quotation->customer->state." ".$quotation->customer->zipcode}}</li>
                    <li>{{$quotation->customer->phone_no}}</li>
                @else
                    <li>{{$quotation->customer_ship_to->name}}</li>
                    <li>{{$quotation->customer_ship_to->company_name}}</li>
                    <li>{{$quotation->customer_ship_to->address}}</li>
                    <li>{{$quotation->customer_ship_to->city." ".$quotation->customer_ship_to->state." ".$quotation->customer_ship_to->zipcode}}</li>
                    <li>{{$quotation->customer_ship_to->phone_no}}</li>
                @endif
            </ul>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <table class="table table-striped table-bordered">
                <thead>
                <tr>
                    <th width="150px">SALESPERSON</th>
                    <th width="150px">P.O.#</th>
                    <th width="150px">DELIVERY DATE</th>
                    <th width="170px">SHIP VIA</th>

                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>{{$quotation->sale_person}}</td>
                    <td>{{$quotation->po_num}}</td>
                    <td>{{date('m-d-Y',strtotime($quotation->expected_delivery_date))}}</td>
                    <td>{{$quotation->ship_via}}</td>
                </tr>

                </tbody>
            </table>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <table class="table table-striped table-bordered">
                <thead>
                <tr>
                    <th>#</th>
                    <th width="400px">DESCRIPTION</th>
                    <th width="70px">QTY</th>
                    <th width="70px">UNIT PRICE</th>
                    <th width="70px">TOTAL</th>
                </tr>
                </thead>
                <tbody>
                @foreach($quotation->quotation_detail as $key=> $detail)
                    <tr>
                        <td>{{$key+1}}</td>
                        <td><p class="bold" style="margin-bottom: 0px;">@php print_r($detail->s_heading) @endphp</p>
                            <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->s_detail) @endphp</p>
                        </td>
                        <td>{{($detail->unit_quantity)}}</td>
                        <td>{{($detail->unit_price)}}</td>
                        <td>{{$quotation->customer->currency->symbol}} {{($detail->line_total)}}</td>
                    </tr>
                @endforeach
                @for($i=0;$i<=1;$i++)
                    <tr>
                        <td></td>
                        <td>
                        </td>
                        <td></td>
                        <td></td>
                        <td>-</td>
                    </tr>
                @endfor

                </tbody>
            </table>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6 col-sm-6 col-xs-6">
            <h4>Terms:</h4>
            <ul style="list-style-type:none;padding-left: 10px;margin-bottom: 0px ">
                @if(is_null($quotation->terms) == false)
                    @foreach(json_decode(@$quotation->terms) as $term)
                        <li>{{$term}}</li>
                    @endforeach
                @endif
            </ul>
            <ul style="list-style-type:none;padding-left: 10px; ">
                    <li>{{"Due to variances in print runs, called “manufacturing tolerance”, you may receive slightly more or slightly less than your requested quantity. "}}</li>
                    <li>{{"While we aim to match your requested quantity, you can expect your final quantity and price to fall within the range of 10% plus or minus . "}}</li>
                    <li>{{"You will be billed for the actual quantity of your print run."}}</li>


            </ul>
        </div>
        <div class="col-md-6 col-sm-6 col-xs-6">
            <table class="table table-striped" style="margin-bottom: 0px!important;">
                <tr>
                    <th><span contenteditable>Sub Total</span></th>
                    <td style="text-align: right"><h4>{{$quotation->customer->currency->symbol}} {{$quotation->sub_total}}</h4></td>
                </tr>
                @if($quotation->tax > 0)
                <tr>
                    <th><span contenteditable>Tax {{$quotation->tax_per}}%</span></th>
                    <td style="text-align: right"><h4 contenteditable>{{$quotation->customer->currency->symbol}} {{$quotation->tax}}</h4></td>
                </tr>
                @endif
                @if($quotation->discount_amount > 0)
                <tr>
                    <th><span contenteditable>Discount </span></th>
                    <td style="text-align: right"><h4 contenteditable>{{$quotation->customer->currency->symbol}} {{$quotation->discount_amount}}</h4></td>
                </tr>
                @endif
                <tr>
                    <th><span contenteditable>Total</span></th>
                    <td style="text-align: right"><h4>{{$quotation->customer->currency->symbol}} {{$quotation->total}}</h4></td>
                </tr>
            </table>
        </div>
    </div>




    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <hr style="color: black">
        </div>
    </div>
    @php
        $banks=\App\Bank::find($quotation->banks);
    @endphp


    <div class="row">
        <div class="col-md-6 col-sm-6 col-xs-6">
            <h4>Account Info ({{@$banks->name}})</h4>
            <p>Account Title: <b>{{@$banks->account_title}}</b></p>
            <p>Account Number: <b>{{@$banks->account_number}}</b></p>
        </div>
        <div class="col-md-6 col-sm-6 col-xs-6">
            <h4>Routing Numbers:</h4>


            <p><b>{{@$banks->routing_number_ach}}</b> - Paper & Electric</p>

            <p><b>{{@$banks->routing_number_wire}}</b> - Wires</p>




        </div>
    </div>
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <h4 style="text-align: center">Thanks For Your Business</h4>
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



