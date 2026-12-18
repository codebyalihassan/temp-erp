
@php
$company = $invoice->customer->company ?? \App\Models\BusinessCompany::find($invoice->customer->company_id ?? 1);
$logoImagePath = resolveCommercialInvoiceImagePath($company->logo ?? null);
$usaMemberLogoImagePath = resolveCommercialInvoiceImagePath($company->usa_member_logo ?? null);
$bbbMemberLogoImagePath = resolveCommercialInvoiceImagePath($company->bbb_member_logo ?? null);
$phone = @$company->phone_no;
$direct = @$company->direct_no;
$email = @$company->email;
$website = @$company->website;
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ucfirst($company->domain)}}</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    {{--    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script> --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
        integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

</head>

@if(@$company_id == 2)
    <style>
        @page {
            margin-top: 15px;
            margin-bottom: 15px;
        }
        body{
        padding: 50px;
        background-color: #eaeaea !important;
    }
    </style>
    @endif
<style>
    @page {
        margin-top: 15px;
        margin-bottom: 15px;
    }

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
         /*border-color: #eaeaea;*/
         /*background: #0a568c;*/
         /*background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;*/
         color: black!important;
         color: black;
         font-size: 10px;
         border: none;

     }b, optgroup, strong {
          font-weight: bold;
      }hr {
           margin-top: 0px;
           margin-bottom: 0px;
           border: 0;
           border-top: 1px solid #000;
       }

    .maintable td{
        font-size: 12px;
        line-height: 1!important;

    }
    th{
        border-bottom: 1px solid black !important;
        background-color: black ;
        color: white ;
        padding: 5px;
    }
    tr{
        line-height: 1;
    }
    p{
        font-size: 11px;
    }
    li{
        font-size: 11px;
    }
    td{
        font-size: 11px !important;
    }






</style>

<body>

<div class=" container-fluid">


    <div class="row">
        <div class="col-md-8 col-sm-8 col-xs-8">
            @if($logoImagePath)
            <img src="{{ $logoImagePath }}" style="max-width: 100%;filter: contrast(100%);margin-top: 10px;width: 130px;">
            @endif
{{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)">--}}

            {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)">--}}
            {{--            <p style="margin-bottom: 0px;font-weight: bold">{{"PRINT247 "}}</p>--}}
{{--            <p style="margin-bottom: -5px">{{$company->address_line1}}</p>--}}
{{--            <p style="margin-bottom: -5px">{{$company->address_line2}}</p>--}}
            @if($phone)<p style="margin-bottom: -5px">Phone: {{$phone}}</p>@endif
            @if($direct)<p style="margin-bottom: -5px">Direct: {{$direct}}</p>@endif
            @if($email)<p style="margin-bottom: -5px">Email: {{$email}}</p>@endif
            @if($website)<p style="margin-bottom: -5px">{{str_replace('https://', '', $website)}}</p>@endif

            @php
            $billAddressLin2 = $invoice->customer->city." ".$invoice->customer->state." ".$invoice->customer->zipcode.(trim($invoice->customer->street) ? ", ".$invoice->customer->street : "");
            @endphp

            <div class="row" style="margin-top: 30px">
               <center><h5 style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -25px;font-size: 18px;border-bottom: 1px solid black;">Bill To</h5></center>
                <ul style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">
                    <li>{{$invoice->customer->name}}</li>
                    <li>{{$invoice->customer->company_name}}</li>
                    <li>{{$invoice->customer->address}}</li>
                    @if($billAddressLin2)<li>{{$billAddressLin2}}</li>@endif
                    <li>{{$invoice->customer->phone_no}}</li>
                </ul>
            </div>
            <br>
            <div class="row" style="margin-top: 60px">
                <h5 style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -29px;font-size: 18px;border-bottom: 1px solid black;">Ship To</h5>
                <ul style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">

                @if($invoice->ship_to == null)
                    <li>{{$invoice->customer->name}}</li>
                    <li>{{$invoice->customer->company_name}}</li>
                    <li>{{$invoice->customer->address}}</li>
                    <li>{{$invoice->customer->city." ".$invoice->customer->state." ".$invoice->customer->zipcode.", ".$invoice->customer->street}}</li>
                    <li>{{$invoice->customer->phone_no}}</li>
                @else
                    <li>{{$invoice->customer_ship_to->name}}</li>
                    <li>{{$invoice->customer_ship_to->company_name}}</li>
                    <li>{{$invoice->customer_ship_to->address}}</li>
                    <li>{{$invoice->customer_ship_to->city." ".$invoice->customer_ship_to->state." ".$invoice->customer_ship_to->zipcode.", ".$invoice->customer_ship_to->street}}</li>
                    <li>{{$invoice->customer_ship_to->phone_no}}</li>

                @endif
                </ul>

            </div>


        </div>
        <br>
        <div class="col-md-4 col-sm-4 col-xs-4" style="padding: 5px;margin-top: -25px">
            <div style="display: flex; justify-content: space-between; width: 100%">
                @if($usaMemberLogoImagePath)
                    <img src="{{$usaMemberLogoImagePath}}"  style="max-width: 100%;filter: contrast(100%);margin-top: 20px;width: 55px;margin-left: 65%;">
                @endif
            </div>
            <center><h4 style="margin-bottom: -5px; @if(!$usaMemberLogoImagePath) margin-top: 78px @endif    ">Commercial Invoice</h4></center>

            <p>
            @php
                echo /*'<img src="data:image/png;base64,' . */ DNS1D::getBarcodeHTML(sprintf("%04d",$invoice->id)."-".date('Y-m', strtotime($invoice->date)), 'C128',1.3,50)/*. '" alt="barcode"   />'*/;
            @endphp
            </p>

            <div class="in-details" style="border: 1px solid black;margin-top: 10px; padding:10px">
                <table style="width: 100%"   >
                <tr><td style="padding-left: 10px">Invoice #</td><td>{{$invoice->inv_ref}}</td></tr>
                <tr><td style="padding-left: 10px">Customer #</td><td>{{$invoice->customer_id}}</td></tr>
                <tr ><td style="padding-left: 10px">Date :</td><td>{{date('m-d-Y',strtotime($invoice->date))}}</td></tr>
                @if(!@$hideSaleRep)
              <tr ><td style="padding-left: 10px">SalesPerson :</td><td>{{$invoice->sale_person}}</td></tr>
              @endif


            </table>
            </div>
        </div>

    </div>
<div style="height: 700px">
    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <table class="table  maintable" style="width: 100%">
                <thead>
                <tr>
                    <th   style="color: white !important;">#</th>
                    <th width="300px;" style="color: white !important;">DESCRIPTION</th>
                    <th width="70px " style="color: white !important;">QTY</th>
                    <th width="150px"  style="color: white !important;">UNIT PRICE</th>
                    <th width="100px"  style="color: white !important;">TOTAL</th>
                </tr>
                </thead>
                <tbody>
                    @for($i=0; $i<1; $i++)
                @if($invoice->children->count())
                    @foreach($invoice->children as $child)
                    @foreach($child->estimate_detail as $key=> $detail)
                        <tr style="border-bottom: 1px solid #d9d6d6;">
                            <td>{{$key+1}}</td>
                            <td><p class="bold" style="margin-bottom: 0px;">@php print_r($detail->heading) @endphp</p>
                                <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->detail) @endphp</p>
                                @if($detail->air>0)
                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air: {{$detail->air}}%  </p>
                                @endif
                                @if($detail->occean>0)
                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean: {{$detail->occean}}%  </p>
                                @endif
                                @if($detail->air > 0 && $detail->air_time)
                                    <div class="item-detail">Shipment (By Air): {{ $detail->air_time }} (*T&C Applies)</div>
                                @endif
                                @if($detail->occean > 0 && $detail->ocean_time)
                                    <div class="item-detail">Shipment (By Sea): {{ $detail->ocean_time }} (*T&C Applies)</div>
                                @endif
                            </td>


                            <td>{{($detail->unit_quantity)}}</td>
                            <td>
                                {{number_format($detail->unit_price,3)}}
                                @if(hasLinkedQuote($detail->query_detail_id))
                                    (Set Price)
                                @endif
                            </td>
                            <td>{{$child->customer->currency->symbol}} {{($detail->line_total)}}</td>
                        </tr>

                    @endforeach
                    @endforeach
                @else
                    @foreach($invoice->estimate_detail as $key=> $detail)
                        <tr style="border-bottom: 1px solid #d9d6d6;">
                            <td>{{$key+1}}</td>
                            <td><p class="bold" style="margin-bottom: 0px;">@php print_r($detail->heading) @endphp</p>
                                <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->detail) @endphp</p>
                                @if($detail->air>0)
                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air: {{$detail->air}}%  </p>
                                @endif
                                @if($detail->occean>0)
                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean: {{$detail->occean}}%  </p>
                                @endif
                            </td>
                            <td>{{($detail->unit_quantity)}}</td>
                            <td>
                                {{number_format($detail->unit_price,3)}}
                                @if(hasLinkedQuote($detail->query_detail_id))
                                    (Set Price)
                                @endif
                            </td>
                            <td>{{$invoice->customer->currency->symbol}} {{($detail->line_total)}}</td>
                        </tr>

                    @endforeach
                @endif
                @endfor


                <tr>
                    <td>@if(isset($invoice->payment_terms)) Payment Terms:@endif</td>
                    <td>@if(isset($invoice->payment_terms)){{$invoice->payment_terms}}@endif</td>
                    <td></td>
                    <td>Sub Total</td>
                    <td>{{$invoice->customer->currency->symbol}} {{$invoice->sub_total}}</td>
                </tr>
                @if($invoice->tax > 0)
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td>Shipping Charges</td>
                        <td>{{$invoice->customer->currency->symbol}} {{$invoice->tax}}</td>
                    </tr>
                @endif
                @if($invoice->shipping > 0)
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td>Shipping</td>
                        <td>{{$invoice->customer->currency->symbol}} {{round($invoice->shipping)}}</td>
                    </tr>
                @endif
                @if($invoice->discount_amount > 0)
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td>Discount</td>
                        <td>{{$invoice->customer->currency->symbol}} {{$invoice->discount_amount}}</td>
                    </tr>
                @endif
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Total</td>
                    <td>{{$invoice->customer->currency->symbol}} {{(int)$invoice->total}}</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="row">
        @php
            $banks= $invoice->bank;
        @endphp
        <h5 >Banks Details :</h5>

        <div class="col-md-10 col-sm-10 col-xs-10" style="line-height: 0.7;">

            {{-- @if(auth()->user()->id == 43)
                <p>Account Info (Test Bank)</p>
                <p>Account Title: Test Account</p>
                <p>Account Number: 1234567890</p>
                <p>Routing Number ACH: 1234567890</p>
                <p>Routing Number Wires : 1234567890</p>
                <p>Address : 1234567890</p>
            @else --}}
                <p>Account Info ({{@$banks->name}})</p>
                <p>Account Title: {{@$banks->account_title}}</p>
                <p>Account Number: {{@$banks->account_number}}</p>
                <p>Routing Number ACH: {{@$banks->routing_number_ach}}</p>
                <p>Routing Number Wires : {{@$banks->routing_number_wire}}</p>
                <p>Address : {{@$banks->address}}</p>
            {{-- @endif --}}

        </div>
    </div>
    @if($banks->company_id != 2)
    <div class="row">

        <h5 >Zelle :</h5>

        <div class="col-md-10 col-sm-10 col-xs-10" style="line-height: 0.7;">
            <p>Account Title: Print247us LLC</p>
            <p>Account No: 725 268 8276</p>
        </div>
    </div>
    @endif
    @if($bbbMemberLogoImagePath)
    <div class="row" style="margin-top: 15px; page-break-inside: avoid;">
        <div class="col-md-12 col-sm-12 col-xs-12" style="text-align: right;">
            <img src="{{$bbbMemberLogoImagePath}}" style="max-width: 100%;filter: contrast(100%);width: 55px;">
        </div>
    </div>
    @endif
</div>






{{--    <div class="row">--}}
{{--        <div class="col-md-12 col-sm-12 col-xs-12" style="margin-bottom: 0px;font-weight: bold">--}}
{{--            <p >The estimate provided encompasses all necessary operations and materials required to complete the work as outlined below, adhering to standard trade customs. Please do not hesitate to contact us if you have any inquiries regarding this estimate. The validity of this estimate is limited to 30 days from the date specified on the form, and pricing may be subject to change upon the inspection of final artwork. We value your business and look forward to the opportunity to serve you in the future.</p>--}}
{{--        </div>--}}
{{--    </div>--}}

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

{{--@dd('as');--}}


{{-- Single delete modal --}}



