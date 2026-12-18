@php
    $company = $invoice->customer->company ?? \App\Models\BusinessCompany::find($invoice->customer->company_id ?? 1);
    $company_id = $invoice->customer->company_id ?? 1;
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
    <title>{{ ucfirst($company->domain) }} - Invoice</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    {{--    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script> --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
        integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>

<style>
    @page {
        margin: 10mm;
        size: A4 portrait;
    }

    body {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 12px;
        color: #000000;
        background: #ffffff;
        margin: 0;
        padding: 0;
    }

    .container-fluid {
        width: 100%;
        padding: 5px;
        margin: 0 auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        margin: 0;
        padding: 0;
    }

    tr {
        margin: 0;
        padding: 0;
    }

    td,
    th {
        margin: 0;
    }

    .header-table {
        width: 100%;
        margin: 0 0 10px 0;
        border-bottom: 1px solid #000000;
        padding: 5px 0;
        border-spacing: 0;
        border-collapse: collapse;
    }

    .header-table td {
        vertical-align: top;
        padding: 5px;
    }

    .company-info {
        font-size: 11px;
    }

    .company-info p {
        margin: 2px 0;
        line-height: 1.3;
        padding: 0;
    }

    .invoice-title {
        font-size: 24px;
        font-weight: bold;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        margin: 0 0 5px 0;
        padding: 0;
        line-height: 1.2;
    }

    .invoice-number {
        background: #000000;
        color: #ffffff;
        padding: 5px 10px;
        font-weight: bold;
        font-size: 12px;
        margin-top: 5px;
    }

    .invoice-meta {
        font-size: 11px;
        margin: 0;
        padding: 0;
    }

    .invoice-meta div {
        margin: 2px 0;
        padding: 0;
        line-height: 1.3;
    }

    .client-box {
        border: none;
        padding: 0;
        background: #fafafa;
        margin-bottom: 5px;
    }

    .client-label {
        font-size: 12px;
        font-weight: bold;
        text-transform: uppercase;
        padding: 5px 3px;
        margin: 0;
        letter-spacing: 0;
        border-right: 1px solid #000000;
        text-align: center;
        width: 20px;
        vertical-align: top;
        color: #333;
    }

    .client-label-char {
        display: block;
        line-height: 1.1;
        margin: 0;
        padding: 0;
    }

    .client-content {
        padding: 5px 8px;
        vertical-align: top;
    }

    .client-box p {
        margin: 1px 0;
        padding: 0;
        font-size: 11px;
        line-height: 1.3;
        color: #333;
    }

    .client-name {
        font-weight: bold;
        font-size: 11px;
        margin: 0 0 1px 0;
        padding: 0;
        color: #333;
    }

    .items-table {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        margin: 10px 0;
        padding: 0;
    }

    .items-table th {
        background-color: #000000;
        color: #ffffff;
        padding: 8px 5px;
        font-weight: bold;
        font-size: 12px;
        text-transform: uppercase;
        border: 1px solid #000000;
        text-align: left;
        line-height: 1.3;
    }

    .items-table th.text-center {
        text-align: center;
    }

    .items-table th.text-right {
        text-align: right;
    }

    .items-table td {
        padding: 6px 5px;
        font-size: 11px;
        border: 1px solid #e0e0e0;
        vertical-align: top;
        line-height: 1.4;
    }

    .items-table tbody tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    .item-heading {
        font-weight: 600;
        font-size: 12px;
        margin: 0 0 3px 0;
        padding: 0;
        line-height: 1.3;
    }

    .item-detail {
        font-size: 11px;
        color: black;
        margin: 2px 0 2px 10px;
        padding: 0;
        line-height: 1.3;
    }

    .text-center {
        text-align: center;
    }

    .text-right {
        text-align: right;
    }

    .totals-row {
        border-top: 1px solid #000000;
    }

    .total-row {
        background-color: #000000;
        color: #ffffff;
        font-weight: bold;
        font-size: 13px;
    }

    .total-row td {
        padding: 8px 5px;
        color: #ffffff !important;
        line-height: 1.3;
    }

    .footer-section {
        margin: 15px 0 0 0;
        border-top: 1px solid #000000;
        padding-top: 10px;
    }

    .footer-section h5 {
        font-size: 13px;
        font-weight: bold;
        text-transform: uppercase;
        border-bottom: 1px solid #000000;
        padding: 0 0 5px 0;
        margin: 0 0 8px 0;
        line-height: 1.3;
    }

    .footer-section p {
        margin: 3px 0;
        padding: 0;
        font-size: 11px;
        line-height: 1.4;
    }

    .disclaimer-box {
        background: #f9f9f9;
        padding: 8px;
        border: 1px solid #000000;
        margin: 10px 0 0 0;
    }

    .disclaimer-box p {
        margin: 3px 0;
        padding: 0;
        line-height: 1.4;
        font-size: 11px;
    }

    .barcode {
        text-align: center;
        margin: 2px 0;
    }

    /* Ultra compact spacing */
    br {
        line-height: 0;
        margin: 0;
        padding: 0;
    }

    /* Dompdf compatibility */
    img {
        max-width: 100%;
        height: auto;
    }
</style>

<body>

    <div class="container-fluid">

        <!-- Header Section -->
        <table class="header-table" cellpadding="0" cellspacing="0">
            <tr>
                <td width="65%">
                    @if ($logoImagePath)
                        <img src="{{ $logoImagePath }}" style="width: 120px; height: auto; margin: 0; padding: 0;">
                    @endif
                    <div class="company-info">
                        @if ($phone)
                            <p><strong>Phone:</strong> {{ $phone }}</p>
                        @endif
                        @if ($direct)
                            <p><strong>Direct:</strong> {{ $direct }}</p>
                        @endif
                        @if ($email)
                            <p><strong>Email:</strong> {{ $email }}</p>
                        @endif
                        @if ($website)
                            <p><strong>Web:</strong> {{ str_replace(['https://', 'http://'], '', $website) }}</p>
                        @endif
                    </div>
                </td>
                <td width="35%" style="text-align: right; padding-left: 10px;">
                    {{-- @if ($usaMemberLogoImagePath || $bbbMemberLogoImagePath)
                        <div style="text-align: right; margin: 0; padding: 0;">
                            @if ($usaMemberLogoImagePath)
                                <img src="{{ $usaMemberLogoImagePath }}"
                                    style="width: 30px; height: auto; margin: 0 4px 0 0; padding: 0;">
                            @endif
                            @if ($bbbMemberLogoImagePath)
                                <img src="{{ $bbbMemberLogoImagePath }}"
                                    style="width: 30px; height: auto; margin: 0; padding: 0;">
                            @endif
                        </div>
                    @endif --}}
                    <div class="invoice-title">INVOICE</div>
                    <div class="invoice-meta">
                        <div><strong>Date:</strong> {{ date('m-d-Y', strtotime($invoice->date)) }}</div>
                        <div><strong>Invoice #:</strong> {{ $invoice->inv_ref }}</div>
                        <div><strong>Customer #:</strong> {{ sprintf('%05d', $invoice->customer_id) }}</div>
                        @if (!@$hideSaleRep)
                            @if ($invoice->sale_person)
                                <div><strong>Salesperson:</strong> {{ $invoice->sale_person }}</div>
                            @endif
                        @endif
                    </div>
                </td>
            </tr>
        </table>
        <!-- Client Information -->
        <table width="100%" cellpadding="0" cellspacing="0"
            style="margin: 0 0 5px 0; border-spacing: 0; border-collapse: collapse; padding: 0;">
            <tr>
                <td width="50%" style="padding: 0 5px 0 0; vertical-align: top; margin: 0;">
                    <div class="client-box">
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            <tr>
                                <td class="client-label" style="width: 20px; vertical-align: top;">
                                    <span class="client-label-char">B</span>
                                    <span class="client-label-char">I</span>
                                    <span class="client-label-char">L</span>
                                    <span class="client-label-char">L</span>
                                    <span class="client-label-char" style="margin-top: 2px;">T</span>
                                    <span class="client-label-char">O</span>
                                </td>
                                <td class="client-content">
                                    <p class="client-name">{{ $invoice->customer->name }}</p>
                                    @if ($invoice->customer->company_name)
                                        <p>{{ $invoice->customer->company_name }}</p>
                                    @endif
                                    @if ($invoice->customer->address)
                                        <p>{{ $invoice->customer->address }}</p>
                                    @endif
                                    <p>{{ $invoice->customer->city }} {{ $invoice->customer->state }}
                                        {{ $invoice->customer->zipcode }}</p>
                                    @if ($invoice->customer->phone_no)
                                        <p style="margin: 1px 0 0 0;"><strong>Phone:</strong>
                                            {{ $invoice->customer->phone_no }}</p>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td width="50%" style="padding: 0 0 0 5px; vertical-align: top; margin: 0;">
                    <div class="client-box">
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            <tr>
                                <td class="client-label" style="width: 20px; vertical-align: top;">
                                    <span class="client-label-char">S</span>
                                    <span class="client-label-char">H</span>
                                    <span class="client-label-char">I</span>
                                    <span class="client-label-char">P</span>
                                    <span class="client-label-char" style="margin-top: 2px;">T</span>
                                    <span class="client-label-char">O</span>
                                </td>
                                <td class="client-content">
                                    @if ($invoice->ship_to == null)
                                        <p class="client-name">{{ $invoice->customer->name }}</p>
                                        @if ($invoice->customer->company_name)
                                            <p>{{ $invoice->customer->company_name }}</p>
                                        @endif
                                        @if ($invoice->customer->address)
                                            <p>{{ $invoice->customer->address }}</p>
                                        @endif
                                        <p>{{ $invoice->customer->city }} {{ $invoice->customer->state }}
                                            {{ $invoice->customer->zipcode }}</p>
                                        @if ($invoice->customer->phone_no)
                                            <p style="margin: 1px 0 0 0;"><strong>Phone:</strong>
                                                {{ $invoice->customer->phone_no }}</p>
                                        @endif
                                    @else
                                        <p class="client-name">{{ $invoice->customer_ship_to->name }}</p>
                                        @if ($invoice->customer_ship_to->company_name)
                                            <p>{{ $invoice->customer_ship_to->company_name }}</p>
                                        @endif
                                        @if ($invoice->customer_ship_to->address)
                                            <p>{{ $invoice->customer_ship_to->address }}</p>
                                        @endif
                                        <p>{{ $invoice->customer_ship_to->city }}
                                            {{ $invoice->customer_ship_to->state }}
                                            {{ $invoice->customer_ship_to->zipcode }}</p>
                                        @if ($invoice->customer_ship_to->phone_no)
                                            <p style="margin: 1px 0 0 0;"><strong>Phone:</strong>
                                                {{ $invoice->customer_ship_to->phone_no }}</p>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>
        <!-- Items Table -->
        <table class="items-table" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th width="5%" class="text-center">#</th>
                    <th width="50%">DESCRIPTION</th>
                    <th width="10%" class="text-center">QTY</th>
                    <th width="15%" class="text-right">UNIT PRICE</th>
                    <th width="20%" class="text-right">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @if ($invoice->children->count())
                @php $childTotal = 1; @endphp
                    @foreach ($invoice->children as $child)
                        @foreach ($child->estimate_detail as $key => $detail)
                            <tr>
                                <td class="text-center" style="font-weight: bold;">{{ $childTotal++ }}</td>
                                <td style="line-height: 1.4; padding: 6px 5px;">
                                    <div class="item-heading">@php print_r($detail->heading) @endphp</div>
                                    <div class="item-detail">@php print_r($detail->detail) @endphp</div>
                                    @if ($detail->air > 0)
                                        <div class="item-detail">Air: {{ $detail->air }}%</div>
                                    @endif
                                    @if ($detail->occean > 0)
                                        <div class="item-detail">Ocean: {{ $detail->occean }}%</div>
                                    @endif

                                    @if ($detail->air > 0 && $detail->air_time)
                                        <div class="item-detail">Shipment (By Air): {{ $detail->air_time }} (*T&C
                                            Applies)</div>
                                    @endif
                                    @if ($detail->occean > 0 && $detail->ocean_time)
                                        <div class="item-detail">Shipment (By Sea): {{ $detail->ocean_time }} (*T&C
                                            Applies)</div>
                                    @endif
                                    @if ($detail->shipping > 0)
                                        @if ($detail->flat_ship == 1)
                                            <div class="item-detail">Flat Ship</div>
                                        @elseif($detail->flat_ship == 0)
                                            <div class="item-detail">By Volume</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">{{ $detail->unit_quantity }}</td>
                                <td class="text-right">{{ $invoice->customer->currency->symbol ?? '$' }}
                                    {{ number_format($detail->unit_price, 2) }}</td>
                                <td class="text-right" style="font-weight: bold;">
                                    {{ $invoice->customer->currency->symbol ?? '$' }}
                                    {{ number_format($detail->line_total, 0) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                @endif
                @foreach ($invoice->estimate_detail as $key => $detail)
                    <tr>
                        <td class="text-center" style="font-weight: bold;">{{ $key + 1 }}</td>
                        <td style="line-height: 1.4; padding: 6px 5px;">
                            <div class="item-heading">@php print_r($detail->heading) @endphp</div>
                            <div class="item-detail">@php print_r($detail->detail) @endphp</div>
                            @if ($detail->air > 0)
                                <div class="item-detail">Air: {{ $detail->air }}%</div>
                            @endif
                            @if ($detail->occean > 0)
                                <div class="item-detail">Ocean: {{ $detail->occean }}%</div>
                            @endif

                            @if ($detail->air > 0 && $detail->air_time)
                                <div class="item-detail">Shipment (By Air): {{ $detail->air_time }} (*T&C Applies)
                                </div>
                            @endif
                            @if ($detail->occean > 0 && $detail->ocean_time)
                                <div class="item-detail">Shipment (By Sea): {{ $detail->ocean_time }} (*T&C Applies)
                                </div>
                            @endif
                            @if ($detail->shipping > 0)
                                @if ($detail->flat_ship == 1)
                                    <div class="item-detail">Flat Ship</div>
                                @elseif($detail->flat_ship == 0)
                                    <div class="item-detail">By Volume</div>
                                @endif
                            @endif
                        </td>
                        <td class="text-center">{{ $detail->unit_quantity }}</td>
                        <td class="text-right">{{ $invoice->customer->currency->symbol ?? '$' }}
                            {{ number_format($detail->unit_price, 2) }}</td>
                        <td class="text-right" style="font-weight: bold;">
                            {{ $invoice->customer->currency->symbol ?? '$' }}
                            {{ number_format($detail->line_total, 0) }}</td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="3" class="text-right" style="font-weight: bold; padding: 8px 5px;">Sub Total</td>
                    <td colspan="2" class="text-right" style="font-weight: bold; padding: 8px 5px;">
                        {{ $invoice->customer->currency->symbol }} {{ round($invoice->sub_total, 0) }}</td>
                </tr>
                @php
                    $byair = $invoice->estimate_detail->sum('air');
                    $byoccean = $invoice->estimate_detail->sum('occean');
                    $total = $byair + $byoccean;
                    if ($total == 0) {
                        $total = 1;
                    }
                @endphp
                @if ($invoice->estimate_detail->sum('air_shipment_price') > 0)
                    <tr>
                        <td colspan="3" class="text-right" style="padding: 6px 5px;">Shipping Via Air</td>
                        <td colspan="2" class="text-right" style="padding: 6px 5px;">
                            ${{ round($invoice->estimate_detail->sum('air_shipment_price')) }}</td>
                    </tr>
                @endif
                @if ($invoice->estimate_detail->sum('occean_shipment_price') > 0)
                    <tr>
                        <td colspan="3" class="text-right" style="padding: 6px 5px;">Shipping Via Ocean</td>
                        <td colspan="2" class="text-right" style="padding: 6px 5px;">
                            ${{ round($invoice->estimate_detail->sum('occean_shipment_price')) }}</td>
                    </tr>
                @endif
                @if ($invoice->discount_amount > 0)
                    <tr>
                        <td colspan="3" class="text-right" style="padding: 6px 5px;">Discount</td>
                        <td colspan="2" class="text-right" style="padding: 6px 5px;">
                            {{ $invoice->customer->currency->symbol }}
                            {{ number_format($invoice->discount_amount, 2) }}</td>
                    </tr>
                @endif
                <tr class="total-row">
                    <td colspan="3" class="text-right" style="color: white !important;">TOTAL</td>
                    <td colspan="2" class="text-right" style="color: white !important;">
                        {{ $invoice->customer->currency->symbol }} {{ round($invoice->total, 0) }} @if (@$invoice->customer->country_id == 3)
                            (USD)
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
        <!-- Footer Section -->
        <div class="footer-section">
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <td width="50%" style="padding-right: 3px; vertical-align: top;">
                        <h5>Bank Details</h5>
                        @php
                            $banks = $invoice->bank ?? \App\Bank::find($invoice->banks);
                        @endphp
                        @if ($banks)
                            <p><strong>Account Info:</strong> {{ @$banks->name }}</p>
                            <p><strong>Account Title:</strong> {{ @$banks->account_title }}</p>
                            <p><strong>Account Number:</strong> {{ @$banks->account_number }}</p>
                            <p><strong>Routing ACH:</strong> {{ @$banks->routing_number_ach }}</p>
                            <p><strong>Routing Wire:</strong> {{ @$banks->routing_number_wire }}</p>
                            @if (@$banks->address)
                                <p><strong>Address:</strong> {{ @$banks->address }}</p>
                            @endif
                        @endif
                    </td>
                    @if ($company_id != 2)
                        <td width="50%" style="padding-left: 3px; vertical-align: top;">
                            <h5>Zelle</h5>
                            <p><strong>Account Title:</strong> Print247us LLC</p>
                            <p><strong>Account No:</strong> 725 268 8276</p>
                        </td>
                    @endif
                </tr>
            </table>

            @if (@$_REQUEST['dev'] != 1)
                <div class="disclaimer-box">
                    <p><strong>Disclaimer:</strong> Valid for 30 days. Prices may adjust after artwork inspection.
                        Delivery begins upon approval and payment. Additional tariffs/duties paid by customer. Not
                        responsible for customs delays.</p>
                </div>
            @endif
        </div>

    </div>

</body>

</html>
