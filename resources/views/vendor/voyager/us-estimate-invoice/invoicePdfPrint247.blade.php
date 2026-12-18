@php
    $company_id = @$invoice->customer->company_id ?? 1;
    $company = \App\Models\BusinessCompany::find($company_id);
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
    <title>{{ ucfirst($company->domain) }}</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="icon" href="{{ asset('images/icon247.png') }}" type="image/gif">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.0/css/bootstrap.min.css">


</head>


@if (@$company_id == 2)
    <style>
        @page {
            margin-top: 15px;
            margin-bottom: 15px;
        }

        body {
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
    }

    .table>tbody>tr>td,
    .table>tbody>tr>th,
    .table>tfoot>tr>td,
    .table>tfoot>tr>th,
    .table>thead>tr>td,
    .table>thead>tr>th {
        padding: 8px;
        line-height: 1.42857143;
        vertical-align: top;
        border-top: none;
    }

    .row>[class*=col-] {
        margin-bottom: 0px !important;
    }

    .table>thead>tr>th {
        /*border-color: #eaeaea;*/
        /*background: #0a568c;*/
        /*background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;*/
        color: black !important;
        color: black;
        font-size: 10px;
        border: none;

    }

    b,
    optgroup,
    strong {
        font-weight: bold;
    }

    hr {
        margin-top: 0px;
        margin-bottom: 0px;
        border: 0;
        border-top: 1px solid #000;
    }

    .maintable td {
        font-size: 12px;
        line-height: 1 !important;

    }

    th {
        border-bottom: 1px solid black !important;
        background-color: black;
        color: white;
        padding: 5px;
    }

    tr {
        line-height: 1;
    }

    p {
        font-size: 11px;
    }

    li {
        font-size: 11px;
    }

    td {
        font-size: 11px !important;
    }


    .page-break {
        page-break-before: always;
    }
</style>

<body>

    <div class=" container-fluid">




        <div class="row">
            <div class="col-md-8 col-sm-8 col-xs-8">
                <img src="{{ $logoImagePath }}"
                    style="max-width: 100%;filter: contrast(100%);margin-top: 10px;width: 130px;">

                {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)"> --}}

                {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)"> --}}
                {{--            <p style="margin-bottom: 0px;font-weight: bold">{{"PRINT247 "}}</p> --}}
                {{--            <p style="margin-bottom: -5px">{{$company->address_line1}}</p>
            <p style="margin-bottom: -5px">{{$company->address_line2}}</p> --}}
                @if ($phone)
                    <p style="margin-bottom: -5px">Phone: {{ $phone }}</p>
                @endif
                @if ($direct)
                    <p style="margin-bottom: -5px">Direct: {{ $direct }}</p>
                @endif
                @if ($email)
                    <p style="margin-bottom: -5px">Email: {{ $email }}</p>
                @endif
                @if ($website)
                    <p style="margin-bottom: -5px">{{ str_replace('https://', '', $website) }}</p>
                @endif

                <div class="row" style="margin-top: 30px">
                    <center>
                        <h5
                            style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -25px;font-size: 18px;border-bottom: 1px solid black;">
                            Bill To</h5>
                    </center>
                    <ul
                        style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">
                        <li>{{ $invoice->customer->name }}</li>
                        <li>{{ $invoice->customer->company_name }}</li>
                        <li>{{ $invoice->customer->address }}</li>
                        <li>{{ $invoice->customer->city . ' ' . $invoice->customer->state . ' ' . $invoice->customer->zipcode }}
                        </li>
                        <li>{{ $invoice->customer->phone_no }}</li>
                    </ul>
                </div>
                <br>
                <div class="row" style="margin-top: 60px">
                    <h5
                        style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -29px;font-size: 18px;border-bottom: 1px solid black;">
                        Ship To</h5>
                    <ul
                        style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">

                        @if ($invoice->ship_to == null)
                            <li>{{ $invoice->customer->name }}</li>
                            <li>{{ $invoice->customer->company_name }}</li>
                            <li>{{ $invoice->customer->address }}</li>
                            <li>{{ $invoice->customer->city . ' ' . $invoice->customer->state . ' ' . $invoice->customer->zipcode }}
                            </li>
                            <li>{{ $invoice->customer->phone_no }}</li>
                        @else
                            <li>{{ $invoice->customer_ship_to->name }}</li>
                            <li>{{ $invoice->customer_ship_to->company_name }}</li>
                            <li>{{ $invoice->customer_ship_to->address }}</li>
                            <li>{{ $invoice->customer_ship_to->city . ' ' . $invoice->customer_ship_to->state . ' ' . $invoice->customer_ship_to->zipcode }}
                            </li>
                            <li>{{ $invoice->customer_ship_to->phone_no }}</li>
                        @endif
                    </ul>

                </div>


            </div>
            <br>
            <div class="col-md-4 col-sm-4 col-xs-4" style="padding: 5px;margin-top: -25px">
                <div style="display: flex; justify-content: space-between; width: 100%">
                    @if ($usaMemberLogoImagePath)
                        <img src="{{ $usaMemberLogoImagePath }}"
                            style="max-width: 100%;filter: contrast(100%);margin-top: 20px;width: 55px;margin-left: 65%;">
                    @endif
                </div>
                <center>
                    <h4 style="margin-bottom: -5px; @if (!$usaMemberLogoImagePath) margin-top: 78px @endif    ">
                        Estimate Invoice</h4>
                </center>

                <p>
                    @php
                        echo /*'<img src="data:image/png;base64,' . */ DNS1D::getBarcodeHTML(
                                sprintf('%04d', $invoice->id) . '-' . date('Y-m', strtotime($invoice->date)),
                                'C128',
                                1.3,
                                50,
                            ) /*. '" alt="barcode"   />'*/
                    @endphp
                </p>
                <div class="in-details" style="border: 1px solid black;margin-top: 10px; padding:10px">
                    <table style="width: 100%;">
                        <tr>
                            <td style="padding-left: 10px">Invoice #</td>
                            <td>{{ $invoice->inv_ref }}</td>
                        </tr>
                        <tr>
                            <td style="padding-left: 10px">Customer #</td>
                            <td>{{ $invoice->customer_id }}</td>
                        </tr>
                        <tr>
                            <td style="padding-left: 10px">Date :</td>
                            <td>{{ date('m-d-Y', strtotime($invoice->date)) }}</td>
                        </tr>
                        <tr>
                            <td style="padding-left: 10px">SalesPerson :</td>
                            <td>{{ $invoice->sale_person }}</td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>



        <div style="height: 625px">
            <div class="row" style="margin-top: 20px;">
                <div class="col-md-12 col-sm-12 col-xs-12">
                    <table class="table  maintable" style="width: 100%">
                        <thead>
                            <tr>
                                <th style="color: white !important;">#</th>
                                <th width="400px;" style="color: white !important;">DESCRIPTION</th>
                                <th width="70px " style="color: white !important;">QTY</th>
                                <th width="70px" style="color: white !important;">UNIT PRICE</th>
                                {{--                        <th width="100px"  style="color: white !important;">Shipping</th> --}}
                                <th width="70px" style="color: white !important;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoice->estimate_detail as $key => $detail)
                                <tr style="border-bottom: 1px solid #d9d6d6;">
                                    <td>{{ $key + 1 }}</td>
                                    <td>
                                        <p class="bold" style="margin-bottom: 0px;">@php print_r($detail->heading) @endphp</p>
                                        <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->detail) @endphp</p>
                                        {{--                                @if ($detail->air > 0) --}}
                                        {{--                                <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air: 35%  </p> --}}
                                        {{--                                @endif --}}
                                        {{--                                @if ($detail->occean > 0) --}}
                                        {{--                                <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean: 65%  </p> --}}
                                        {{--                                @endif --}}
                                        @if ($detail->air > 0)
                                            <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air:
                                                {{ $detail->air }}% </p>
                                        @endif
                                        @if ($detail->occean > 0)
                                            <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean:
                                                {{ $detail->occean }}% </p>
                                        @endif
                                        @if ($detail->air > 0 && $detail->air_time)
                                            <p style="margin-left: 10px;margin-bottom: 0px;">Shipment (By Air):
                                                {{ $detail->air_time }} (*T&C Applies)</p>
                                        @endif
                                        @if ($detail->occean > 0 && $detail->ocean_time)
                                            <p style="margin-left: 10px;margin-bottom: 0px;">Shipment (By Sea):
                                                {{ $detail->ocean_time }} (*T&C Applies)</p>
                                        @endif
                                        @if ($detail->shipping > 0)
                                            @if ($detail->flat_ship == 1)
                                                <p style="margin-left: 10px;margin-bottom: 0px;">Flat Shipping</p>
                                            @elseif($detail->flat_ship == 0)
                                                <p style="margin-left: 10px;margin-bottom: 0px;">Ship By Volume</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td>{{ $detail->unit_quantity }}</td>
                                    <td>
                                        {{ $detail->unit_price }}
                                        @if(hasLinkedQuote($detail->query_detail_id))
                                            (Set Price)
                                        @endif
                                    </td>
                                    <td>{{ round($detail->line_total, 0) }}</td>
                                </tr>
                            @endforeach

                            <tr>
                                <td></td>
                                <td></td>
                                <td colspan="2">Sub Total</td>
                                <td>{{ $invoice->customer->currency->symbol }} {{ round($invoice->sub_total, 0) }}</td>
                            </tr>
                            @php
                                $byair = $invoice->estimate_detail->sum('air');
                                $byoccean = $invoice->estimate_detail->sum('occean');
                                $total = $byair + $byoccean;
                                if ($total == 0) {
                                    $total = 1;
                                }
                                $airpercentage = floor(($byair * 100) / $total); // Floor to ensure it’s an integer
                                $occeanpercentage = floor(($byoccean * 100) / $total); // Floor to ensure it’s an integer
                                //                          dd($airpercentage,$occeanpercentage);
                                //                          $occeanpercentage = 100 - $airpercentage; // Adjust to make total 100%
                            @endphp
                            @if ($invoice->estimate_detail->sum('air_shipment_price') > 0)
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td colspan="2">Shipping Via Air </td>
                                    {{--                            <td colspan="2">Shipping Via Air ~{{$airpercentage}}%</td> --}}
                                    <td>${{ round($invoice->estimate_detail->sum('air_shipment_price')) }}</td>
                                </tr>
                            @endif
                            @if ($invoice->estimate_detail->sum('occean_shipment_price') > 0)
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td colspan="2">Shipping Via Occean </td>
                                    {{--                            <td colspan="2">Shipping Via Occean ~{{$occeanpercentage}}%</td> --}}
                                    <td>${{ round($invoice->estimate_detail->sum('occean_shipment_price')) }}</td>
                                </tr>
                            @endif
                            @if ($invoice->discount_amount > 0)
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td>Discount</td>
                                    <td>{{ $invoice->customer->currency->symbol }} {{ $invoice->discount_amount }}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td></td>
                                <td></td>
                                <td colspan="2">Total</td>
                                <td>{{ $invoice->customer->currency->symbol }} {{ round($invoice->total, 0) }}
                                    @if (@$invoice->customer->country_id == 3)
                                        (USD)
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                @php
                    $banks = \App\Bank::find($invoice->banks);
                @endphp
                <h5>Banks Details :</h5>

                <div class="col-md-10 col-sm-10 col-xs-10" style="line-height: 0.7;">
                    <p>Account Info ({{ @$banks->name }})</p>
                    <p>Account Title:{{ @$banks->account_title }}</p>
                    <p>Account Number: {{ @$banks->account_number }}</p>
                    <p>Routing Number ACH: {{ @$banks->routing_number_ach }}</p>
                    <p>Routing Number Wires : {{ @$banks->routing_number_wire }}</p>
                    <p>Address : {{ @$banks->address }}</p>
                </div>
            </div>
            @if ($company_id != 2)
                <div class="row">

                    <h5>Zelle :</h5>

                    <div class="col-md-10 col-sm-10 col-xs-10" style="line-height: 0.7;">
                        <p>Account Title: Print247us LLC</p>
                        <p>Account No: 725 268 8276</p>
                    </div>
                </div>
            @endif
            @if (@$_REQUEST['dev'] != 1)

                <div class="row">
                    {{--        <b>Disclaimer</b> --}}
                    <div class="col-md-12 col-sm-12 col-xs-12"
                        style="margin-bottom: 0px;font-weight: bold;margin-top: 10px">
                            <p>Disclaimer:<br>
                                This estimate covers all essential operations and materials in accordance with industry
                                standards. It is valid for a period of 30 days from the date issued and may be subject
                                to revision upon final artwork approval. Production and delivery timelines (12–15
                                business days) will commence only after design approval and receipt of payment
                                confirmation.
                            </p>
                            <p>While we make every effort to adhere to the committed timelines, delays caused by
                                unforeseen global circumstances or third-party carriers (such as UPS, FedEx, or DHL) are
                                beyond our control.</p>
                            <p>We are not responsible for shipment delays due to customs or government policy changes.</p>
                            <p>For any questions or further clarification, please feel free to contact us.</p>
                    </div>
                </div>
            @endif
            @if ($bbbMemberLogoImagePath)
                <div class="row" style="margin-top: 15px; page-break-inside: avoid;">
                    <div class="col-md-12 col-sm-12 col-xs-12" style="text-align: right;">
                        <img src="{{ $bbbMemberLogoImagePath }}"
                            style="max-width: 100%;filter: contrast(100%);width: 55px;">
                    </div>
                </div>
            @endif
        </div>






        {{--                        <div class="row"> --}}
        {{--                            <div class="col-md-12 col-sm-12 col-xs-12"> --}}
        {{--                                <p style="margin: 0px">Please Detach the Portion below and return it with your Payment.</p> --}}
        {{--                                <div style="border-bottom: 2px dotted"></div> --}}
        {{--                            </div> --}}
        {{--                        </div> --}}
        {{--                        <div class="row"> --}}
        {{--                            <div class="col-md-12 col-sm-12 col-xs-12"> --}}

        {{--                                <h4 style="text-align: center;margin-top: 10px">Make All Checks Payable To <br> [Your Company name].</h4> --}}

        {{--                            </div> --}}
        {{--                        </div> --}}
        {{--                        <div class="row"> --}}
        {{--                            <div class="col-md-6 col-sm-6 col-xs-6"> --}}
        {{--                                <p>Company Name</p> --}}
        {{--                                <p>Company Address</p> --}}
        {{--                                <p>[City St Zip]</p> --}}
        {{--                                <p>Phone: [000 0000 0000]</p> --}}
        {{--                                <p>Website:</p> --}}
        {{--                            </div> --}}
        {{--                            <div class="col-md-6 col-sm-6 col-xs-6" style="text-align: right"> --}}
        {{--                                <div>Date <span>23-12-2021</span></div> --}}
        {{--                                <div>Invoice <span>[03354]</span></div> --}}
        {{--                                <div>Customer ID <span>[12365]</span></div> --}}

        {{--                            </div> --}}

        {{--                        </div> --}}


    </div>




</body>

</html>




{{-- Single delete modal --}}
