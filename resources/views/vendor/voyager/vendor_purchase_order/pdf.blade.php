<!DOCTYPE html>
<html lang="en">
<head>
    <title>Print247.us</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="icon" href="{{asset('images/icon247.png')}}" type="image/gif" >
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.0/css/bootstrap.min.css">


</head>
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


    .page-break {
        page-break-before: always;
    }



</style>

<body>

<div class=" container-fluid" style="margin-top: -40px">





    <div class="row">
        <div class="col-md-8 col-sm-8 col-xs-8">
            <img src="https://erp.print247.us/images/newlogo.jpeg" style="max-width: 100%;filter: contrast(100%);margin-top: 10px;width: 130px;">
            {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)">--}}
            @php
                $company=\App\CompanyDetail::find(1);
            @endphp
            {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)">--}}
            {{--            <p style="margin-bottom: 0px;font-weight: bold">{{"PRINT247 "}}</p>--}}
            {{--            <p style="margin-bottom: -5px">{{$company->address_line1}}</p>
                        <p style="margin-bottom: -5px">{{$company->address_line2}}</p>--}}
            <p style="margin-bottom: -5px">Phone: {{$company->phone}}</p>
            <p style="margin-bottom: -5px">Direct: {{$company->direct}}</p>
            <p style="margin-bottom: -5px">{{$company->website}}</p>

            <div class="row" style="margin-top: 30px">
                <center><h5 style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -25px;font-size: 18px;border-bottom: 1px solid black;">Vendor</h5></center>
                <ul style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">
{{--                    <li>{{$vendors->vendor_name->f_name}} {{$vendors->vendor_name->l_name}}</li>--}}
                    <li></li>
                    <li>{{$vendors->vendor_name->vendor_company}}</li>
                    <li></li>
                    <li></li>
{{--                    <li>{{$vendors->customer->city." ".$vendors->customer->state." ".$vendors->customer->zipcode}}</li>--}}
{{--                    <li>{{$vendors->customer->phone_no}}</li>--}}
                </ul>
            </div>
            <br>
            <div class="row" style="margin-top: 60px">
                <h5 style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -29px;font-size: 18px;border-bottom: 1px solid black;">Ship To</h5>
                <ul style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">
                        <li>{{$vendors->customer_ship_tos->name}}</li>
                        <li>{{$vendors->customer_ship_tos->company_name}}</li>
                        <li>{{$vendors->customer_ship_tos->address}}</li>
                        <li>{{$vendors->customer_ship_tos->city." ".$vendors->customer_ship_tos->state." ".$vendors->customer_ship_tos->zipcode}}</li>
                        <li>{{$vendors->customer_ship_tos->phone_no}}</li>
                </ul>

            </div>


        </div>
        <br>
        <div class="col-md-4 col-sm-4 col-xs-4" style="padding: 5px;margin-top: -25px">
            <center><h4 style="margin-bottom: -5px">Purchase Order</h4></center>

            <p>
                @php
                    echo /*'<img src="data:image/png;base64,' . */ DNS1D::getBarcodeHTML(sprintf("%04d",$vendors->id)."-".date('Y-m', strtotime($vendors->date)), 'C128',1.3,50)/*. '" alt="barcode"   />'*/;
                @endphp
            </p>
            <table style="border: 1px solid black;width: 100%;margin-top: 10px;"  >
                <tr style="margin-top: 30px;color: white;"><td style="padding-left: 10px"><p>PO #</p></td><td>{{$vendors->po_ref}}</td></tr>
                <tr style="margin-top: 30px"><td style="padding-left: 10px">PO #</td><td>{{$vendors->po_ref}}</td></tr>
                <tr style="margin-top: 30px"><td style="padding-left: 10px">Customer #</td><td>{{$vendors->customer_id}}</td></tr>
                <tr ><td style="padding-left: 10px">Date :</td><td>{{date('m-d-Y',strtotime($vendors->date))}}</td></tr>
{{--                <tr ><td style="padding-left: 10px">SalesPerson :</td><td>{{$vendors->sale_person}}</td></tr>--}}
                {{--
                                <tr ><td style="padding-left: 10px">P.O.#</td><td>{{$invoice->po_num}}</td></tr>
                --}}
                {{--                <tr ><td style="padding-left: 10px">Ship Via :</td><td>{{$invoice->ship_via}}</td></tr>--}}
                <tr style="margin-top: 30px;color: white"><td style="padding-left: 5px">PO #</td><td>{{$vendors->po_ref}}</td></tr>
                <tr style="margin-top: 30px;color: white"><td style="padding-left: 5px">PO #</td><td>{{$vendors->po_ref}}</td></tr>
                <tr style="margin-top: 30px;color: white"><td style="padding-left: 5px">PO #</td><td>{{$vendors->po_ref}}</td></tr>


            </table>
        </div>

    </div>



    <div style="height: 650px">
        <div class="row" style="margin-top: 60px;">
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
                    @php
                    $sum=0;
                    @endphp
                    @foreach($vendors->details as $key=> $detail)
                        <tr style="border-bottom: 1px solid #d9d6d6;">
                            <td>{{$key+1}}</td>
                            <td><p class="bold" style="margin-bottom: 0px;">@php print_r($detail->product->name) @endphp</p>
                                <p style="margin-left: 10px;margin-bottom: 0px;"> {{$detail->description}}</p>
                            </td>
                            <td>{{($detail->qty)}}</td>
                            <td>{{($detail->rate)}}</td>
                            <td>{{($detail->line_total)}}</td>
                        </tr>
                        @php
                            $sum=$sum+$detail->line_total;
                        @endphp

                    @endforeach

                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td>Sub Total</td>
                        <td>{{$sum}}</td>
                    </tr>
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td>Total</td>
                        <td>{{$sum}}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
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



