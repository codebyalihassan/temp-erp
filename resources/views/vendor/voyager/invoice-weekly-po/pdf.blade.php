@php
    $company_id = @$invoice->customer->company_id ?? 1;
    $company = \App\Models\BusinessCompany::find($company_id);
    $logoImagePath = Storage::disk('public')->url($company->logo);
    $usaMemberLogoImagePath = $company->usa_member_logo
        ? Storage::disk('public')->url($company->usa_member_logo)
        : null;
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
            margin: 0;
        }

        body {
            padding: 50px;
            background-color: #eaeaea !important;
        }
    </style>
@endif
<style>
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
</style>

<body>

    <div class=" container-fluid" style="margin-top: -40px">


        <div class="row" style="margin-bottom: 30px;">
            <div class="col-md-8 col-sm-8 col-xs-8">
                <img src="{{ $logoImagePath }}"
                    style="max-width: 100%;filter: contrast(100%);margin-top: 10px;width: 130px;">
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
                        <li>Print247 LLC</li>
                        <li>1274 San Fernando Rd, Bldg 2</li>
                        <li>Sylmar, CA 91342,USA</li>
                        <li>+1 (832) 807-3429</li>
                    </ul>
                </div>
                <br>
                <div class="row" style="margin-top: 60px">
                    <h5
                        style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -29px;font-size: 18px;border-bottom: 1px solid black;">
                        Order To</h5>
                    <ul
                        style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">
                        <li>Colorwing LLC</li>
                        <li>1631 Cottonwood School Rd</li>
                        <li>Rosenberg, TX 77471,USA</li>
                        <li>+1 (713) 832-0935</li>
                    </ul>

                </div>


            </div>
            <br>
            <div class="col-md-4 col-sm-4 col-xs-4" style="padding: 5px;margin-top: 25px">
                <center>
                    <h4 style="margin-bottom: -5px; @if (!$usaMemberLogoImagePath) margin-top: 78px @endif    ">
                        Purchase Order</h4>
                </center>
                <p>
                    @php
                        echo /*'<img src="data:image/png;base64,' . */ DNS1D::getBarcodeHTML(
                                sprintf('%04d', @$weeklyPo->id) . '-' . date('Y-m', strtotime(@$weeklyPo->date)),
                                'C128',
                                1.3,
                                50,
                            ) /*. '" alt="barcode"   />'*/
                    @endphp
                </p>

                <div class="in-details" style="border: 1px solid black;margin-top: 10px; padding:10px">
                    <table style="width: 100%">
                        <tr>
                            <td style="padding-left: 10px">P.O #</td>
                            <td>{{ @$weeklyPo->ref_no }}</td>
                        </tr>
                        <tr>
                            <td style="padding-left: 10px">Date :</td>
                            <td>{{ date('m-d-Y', strtotime(@$weeklyPo->date)) }}</td>
                        </tr>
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
                                <th style="color: white !important;">#</th>
                                <th width="300px;" style="color: white !important;">DESCRIPTION</th>
                                <th width="70px " style="color: white !important;">QTY</th>
                                <th width="150px" style="color: white !important;">UNIT PRICE</th>
                                <th width="100px" style="color: white !important;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (@$weeklyPo->details as $key => $detail)
                                <tr style="border-bottom: 1px solid #d9d6d6;">
                                    <td>{{ $key + 1 }}</td>
                                    <td>
                                        <p class="bold" style="margin-bottom: 0px;">{{$detail->type }}</p>
                                        <p style="margin-left: 10px;margin-bottom: 0px;">{{$detail->invoice_id}} - {{$detail->detail}}</p>
                                    </td>
                                    <td>{{ $detail->qty }}</td>
                                    <td>{{ number_format($detail->unit_cost, 3) }}</td>
                                    <td>$ {{ number_format($detail->line_total, 2) }}</td>
                                </tr>
                            @endforeach


                            <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td>Sub Total</td>
                                <td>$ {{ number_format($weeklyPo->details->sum('line_total')) }}</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td>Total</td>
                                <td>$ {{ number_format($weeklyPo->details->sum('line_total')) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</body>

</html>
