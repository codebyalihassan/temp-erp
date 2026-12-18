@php
    $company_id = @$invoice->customer->company_id ?? 1;
    $company = $invoice->customer->company ?? \App\Models\BusinessCompany::find($company_id);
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
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    {{--    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script> --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
        integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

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

    .in-details table {
        line-height: 1.1;
    }

    .in-details table td {
        padding: 3px 8px !important;
        line-height: 1.1 !important;
    }

    .page-break {
        page-break-before: always;
    }

    .noto-sans-khudawadi-regular {
        font-family: "Noto Sans Khudawadi", sans-serif;
        font-weight: 400;
        font-style: normal;
    }
</style>

<body>

    <div class=" container-fluid">


        <div class="row">
            <div class="col-md-6 col-sm-6 col-xs-6">
                @if ($logoImagePath)
                    <img src="{{ $logoImagePath }}"
                        style="max-width: 100%;filter: contrast(100%);margin-top: 10px;width: 130px;">
                @endif
                {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)"> --}}

                {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)"> --}}
                {{--            <p style="margin-bottom: 0px;font-weight: bold">{{"PRINT247 "}}</p> --}}
                {{--            <p style="margin-bottom: -5px">{{$company->address_line1}}</p> --}}
                {{--            <p style="margin-bottom: -5px">{{$company->address_line2}}</p> --}}
                {{-- company address --}}
                <div style="padding-top: 18px;">
                    <p style="margin-bottom: -5px">1631 Cottonwood School Rd</p>
                    <p style="margin-bottom: -5px">Rosenberg, TX 77471, USA</p>
                </div>
                {{-- @if ($phone)<p style="margin-bottom: -5px">Phone: {{$phone}}</p>@endif
            @if ($direct)<p style="margin-bottom: -5px">Direct: {{$direct}}</p>@endif
            @if ($email)<p style="margin-bottom: -5px">Email: {{$email}}</p>@endif
            @if ($website)<p style="margin-bottom: -5px">{{str_replace('https://', '', $website)}}</p>@endif --}}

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
                        <li>{{ $invoice->customer->city . ' ' . $invoice->customer->state . ' ' . $invoice->customer->zipcode . ', ' . $invoice->customer->street }}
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
                            <li>{{ $invoice->customer->city . ' ' . $invoice->customer->state . ' ' . $invoice->customer->zipcode . ', ' . $invoice->customer->street }}
                            </li>
                            <li>{{ $invoice->customer->phone_no }}</li>
                        @else
                            <li>{{ $invoice->customer_ship_to->name }}</li>
                            <li>{{ $invoice->customer_ship_to->company_name }}</li>
                            <li>{{ $invoice->customer_ship_to->address }}</li>
                            <li>{{ $invoice->customer_ship_to->city . ' ' . $invoice->customer_ship_to->state . ' ' . $invoice->customer_ship_to->zipcode . ', ' . $invoice->customer_ship_to->street }}
                            </li>
                            <li>{{ $invoice->customer_ship_to->phone_no }}</li>
                        @endif
                    </ul>

                </div>


            </div>
            <br>
            <div class="col-md-6 col-sm-6 col-xs-6" style="padding: 5px;margin-top: -25px">
                <div style="display: flex; justify-content: space-between; width: 100%">
                    @if ($usaMemberLogoImagePath)
                        <img src="{{ $usaMemberLogoImagePath }}"
                            style="max-width: 100%;filter: contrast(100%);margin-top: 20px;width: 55px;margin-left: 65%;">
                    @endif
                </div>
                <center>
                    <h4 style="margin-bottom: -5px; @if (!$usaMemberLogoImagePath) margin-top: 78px @endif    ">
                        Commercial Invoice</h4>
                </center>

                {{-- <p>
                    @php
                        echo /*'<img src="data:image/png;base64,' . */ DNS1D::getBarcodeHTML(
                                sprintf('%04d', $invoice->id) . '-' . date('Y-m', strtotime($invoice->date)),
                                'C128',
                                1.3,
                                50,
                            ) /*. '" alt="barcode"   />'*/
                    @endphp
                </p> --}}

                <div class="in-details" style="margin-top: 10px;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 11px; line-height: 1.1;">
                        <tr>
                            <td style="padding: 3px 8px; width: 45%; border: 1px solid black; font-weight: 600; line-height: 1.1;">Date
                            </td>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: bold; line-height: 1.1;">
                                {{ date('n/j/Y', strtotime($invoice->date)) }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 8px; width: 45%; border: 1px solid black; font-weight: 600; line-height: 1.1;">
                                Invoice #</td>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: bold; line-height: 1.1;">
                                {{ $invoice->inv_ref }}</td>
                        </tr>
                        @php
                            $paymentTerm = resolveInvoicePaymentTerm($invoice) ?? @$invoice->customer->paymentTerm;
                            $shipmentService = $invoice->querymain->order_Detail->first()->shipmentService;
                        @endphp
                        <tr>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: 600; line-height: 1.1;">
                                Terms</td>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: bold; line-height: 1.1;">
                                {{ @$paymentTerm->customer_display_name ?? (@$paymentTerm->name ?? '') }}
                            </td>
                        </tr>
                        @if (!@$hideSaleRep)
                            <tr>
                                <td
                                    style="padding: 3px 8px; border: 1px solid black; font-weight: 600; line-height: 1.1;">
                                    SalesPerson
                                </td>
                                <td
                                    style="padding: 3px 8px; border: 1px solid black; font-weight: bold; line-height: 1.1;">
                                    {{ $invoice->sale_person }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: 600; line-height: 1.1;">
                                Shipping Method
                            </td>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: bold; line-height: 1.1;">
                                {{ @$shipmentService->customer_display_name ?? (@$shipmentService->service ?? '') }}
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: 600; line-height: 1.1;">Customer Ref #
                            </td>
                            <td style="padding: 3px 8px; border: 1px solid black; font-weight: bold; line-height: 1.1;">
                                {{ $invoice->customer_id }}</td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>
        <div style="height: 700px">
            <div class="row" style="margin-top: 20px;">
                <div class="col-md-12 col-sm-12 col-xs-12" style="padding-left:0px;padding-right:0px;">
                    <table class="table  maintable" style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="color: white !important;">#</th>
                                <th width="300px;" style="color: white !important;">DESCRIPTION</th>
                                <th width="70px " style="color: white !important;">QTY</th>
                                <th width="150px" style="color: white !important;">UNIT PRICE</th>
                                <th width="100px" style="color: white !important;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($invoice->children->count())
                                @foreach ($invoice->children as $child)
                                    @foreach ($child->estimate_detail as $key => $detail)
                                        <tr style="border-bottom: 1px solid;">
                                            <td>{{ $key + 1 }}</td>
                                            <td>
                                                <p class="bold" style="margin-bottom: 0px;">@php print_r($detail->heading) @endphp</p>
                                                <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->detail) @endphp</p>
                                                @if ($detail->air > 0)
                                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air:
                                                        {{ $detail->air }}% </p>
                                                @endif
                                                @if ($detail->occean > 0)
                                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean:
                                                        {{ $detail->occean }}% </p>
                                                @endif
                                                @if ($detail->air > 0 && $detail->air_time)
                                                    <div class="item-detail">Shipment (By Air): {{ $detail->air_time }}
                                                        (*T&C Applies)
                                                    </div>
                                                @endif
                                                @if ($detail->occean > 0 && $detail->ocean_time)
                                                    <div class="item-detail">Shipment (By Sea):
                                                        {{ $detail->ocean_time }} (*T&C Applies)</div>
                                                @endif
                                            </td>


                                            <td>{{ $detail->unit_quantity }}</td>
                                            <td>{{ number_format($detail->unit_price, 3) }}</td>
                                            <td>{{ $child->customer->currency->symbol }} {{ $detail->line_total }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            @else
                                @foreach ($invoice->estimate_detail as $key => $detail)
                                    <tr style="border-bottom: 1px solid;">
                                        <td>{{ $key + 1 }}</td>
                                        <td>
                                            <p class="bold" style="margin-bottom: 0px;">@php print_r($detail->heading) @endphp</p>
                                            <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->detail) @endphp</p>
                                            @if ($detail->air > 0)
                                                <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air:
                                                    {{ $detail->air }}% </p>
                                            @endif
                                            @if ($detail->occean > 0)
                                                <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean:
                                                    {{ $detail->occean }}% </p>
                                            @endif
                                        </td>
                                        <td>{{ $detail->unit_quantity }}</td>
                                        <td>{{ number_format($detail->unit_price, 3) }}</td>
                                        <td>{{ $invoice->customer->currency->symbol }} {{ $detail->line_total }}
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                    <div style="width: 100%;">

                        <table class="table  maintable" style="width: 30%;border: 1px solid; float: right;margin-right:-28px;">
                            <tbody>
                                <tr>
                                    <td style="text-align: right;font-weight: bold">Sub Total</td>
                                    <td>{{ $invoice->customer->currency->symbol }} {{ $invoice->sub_total }}</td>
                                </tr>
                                @if ($invoice->tax > 0)
                                    <tr>
                                        <td style="text-align: right;font-weight: bold;">Shipping Charges</td>
                                        <td>{{ $invoice->customer->currency->symbol }} {{ $invoice->tax }}</td>
                                    </tr>
                                @endif
                                @if ($invoice->discount_amount > 0)
                                    <tr>
                                        <td style="text-align: right;font-weight: bold;">Discount</td>
                                        <td>{{ $invoice->customer->currency->symbol }} {{ $invoice->discount_amount }}
                                        </td>
                                    </tr>
                                @endif
                                @if ($invoice->shipping > 0)
                                    <tr>
                                        <td style="text-align: right;font-weight: bold;">Shipping</td>
                                        <td>{{ $invoice->customer->currency->symbol }} {{ round($invoice->shipping) }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="text-align: right;font-weight: bold;">Total</td>
                                    <td>{{ $invoice->customer->currency->symbol }} {{ (int) $invoice->total }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="row">
                @php
                    $banks = $invoice->bank ?? \App\Bank::find($invoice->banks);
                    $remitEmail = 'ar@print247.us';
                    $accountPhone = '1-346-279-9617';
                @endphp

                <p class="noto-sans-khudawadi-regular" style="margin: 0 0 2px;"><strong>Our Preferred Payment
                        Methods:</strong></p>

                <p class="noto-sans-khudawadi-regular" style="margin: 4px 0 0;"><strong>Remit Check Payments:</strong>
                </p>
                <p class="noto-sans-khudawadi-regular" style="margin: 0; line-height: 1;">
                    Print247us<br>
                    1631 Cottonwood School Rd<br>
                    Rosenberg Texas, 77471
                    {{-- ***Please don't mail checks to Sarasota, FL*** --}}
                </p>

                <p class="noto-sans-khudawadi-regular" style="margin: 4px 0 0;"><strong>ACH/Wire Payments:</strong></p>
                <p class="noto-sans-khudawadi-regular" style="margin: 0; line-height: 1;">
                    Bank Name: {{ @$banks->name }}<br>
                    Bank Address: {{ @$banks->address }}<br>
                    ABA/Routing #: {{ @$banks->routing_number_ach }}<br>
                    Wire SWIFT Code: {{ @$banks->routing_number_wire }}<br>
                    Acct Name: {{ @$banks->account_title }}<br>
                    Account#: {{ @$banks->account_number }}<br>
                    ACH/Wires- Please Email Advice:<br>
                    {{ $remitEmail }}
                </p>


                <p class="noto-sans-khudawadi-regular" style="margin: 4px 0 0;"><strong>Zelle:</strong></p>
                <p class="noto-sans-khudawadi-regular" style="margin: 0 0 10px; line-height: 1;">
                    Account Title: Print247us LLC<br>
                    Account No: 725 268 8276
                </p>

                <p class="noto-sans-khudawadi-regular" style="margin: 10px 0 0; line-height: 1.35;">
                    If you have any questions regarding your account, please call us at {{ $accountPhone }}.
                </p>
                @if ($bbbMemberLogoImagePath)
                    <div style="text-align: right; margin-top: 15px; page-break-inside: avoid;">
                        <img src="{{ $bbbMemberLogoImagePath }}"
                            style="max-width: 100%;filter: contrast(100%);width: 55px;">
                    </div>
                @endif
            </div>
        </div>


    </div>




</body>

</html>

{{-- @dd('as'); --}}


{{-- Single delete modal --}}
