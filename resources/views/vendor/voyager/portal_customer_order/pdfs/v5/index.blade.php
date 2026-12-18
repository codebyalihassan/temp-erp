<!DOCTYPE html>
<html lang="en">

<head>
    @php
        $orignal_total_qty = 0;
        $company_id = @$data->customer->company_id ?? 1;
        $company = \App\Models\BusinessCompany::find($company_id);
        $logoImagePath = Storage::disk('public')->url($company->logo);
    @endphp
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ucfirst($company->domain) }}</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    {{--    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script> --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
        integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        @page {
            margin-top: 22mm;
            margin-bottom: 20mm;
            margin-left: 12mm;
            margin-right: 12mm;

            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-family: Arial, sans-serif;
                font-size: 11px;
                color: #222;
            }
        }

        body {
            margin: 0;
        }

        .form-control-bottom {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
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

        .form-control body {
            font-family: Arial, sans-serif;
        }

        table {
            width: 90%;
            margin: auto;
            page-break-inside: auto;
        }

        table.processing-detail {
            width: 90%;
            margin: 6px auto 8px;
            page-break-inside: auto;
        }

        table.processing-detail td {
            width: auto;
            padding: 2px 6px 2px 0;
            vertical-align: middle;
            white-space: normal;
        }

        table.processing-detail table.tablenew {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }

        table.processing-detail table.tablenew td {
            width: auto;
            padding: 3px 12px 3px 0;
            vertical-align: middle;
        }

        table.processing-detail table.tablenew td[colspan="1"],
        table.processing-detail > tbody > tr > td[colspan="1"] {
            width: 108px;
            white-space: normal;
            padding-right: 6px;
            vertical-align: middle;
        }

        table.processing-detail table.tablenew h6,
        table.processing-detail table.tablenew p.bg-gray {
            white-space: normal;
        }

        table.processing-detail table.tablenew .row {
            display: inline;
            width: auto;
            white-space: normal;
            word-wrap: break-word;
            margin: 0 0 0 6px !important;
        }

        table.processing-detail table.tablenew input.form-control {
            width: 100% !important;
            margin: 0 0 0 4px !important;
            height: auto;
            box-sizing: border-box;
        }

        table.processing-detail a.pdf-source-link {
            display: inline-block;
            width: auto !important;
            margin: 0 0 0 4px !important;
            padding: 8px 18px !important;
        }

        table.processing-detail tr.half-row td {
            width: 50%;
            padding: 4px 16px 4px 0;
            vertical-align: top;
        }

        table.processing-split {
            width: 100%;
            table-layout: fixed;
            margin: 0;
            page-break-inside: auto;
        }

        table.processing-split td {
            width: 50%;
            padding: 3px 10px 3px 0;
            vertical-align: middle;
            white-space: normal;
        }

        table.processing-detail .proc-pill,
        table.processing-split .proc-pill {
            display: inline-block;
            min-width: 108px;
            margin: 0 8px 0 0;
            padding: 8px 6px;
            text-align: center;
            border-radius: 10px;
            vertical-align: middle;
        }

        table.processing-detail .proc-val,
        table.processing-split .proc-val {
            display: inline;
            font-weight: bold;
            vertical-align: middle;
        }

        table.processing-split input.form-control {
            display: inline-block;
            width: 58%;
            margin: 0;
            vertical-align: middle;
        }

        table.processing-split tr.full-row td {
            width: 100%;
        }

        table.processing-split input.proc-material {
            display: block;
            width: 100%;
            box-sizing: border-box;
            margin: 4px 0 0 0;
            height: auto;
        }

        h2 {
            font-weight: 700;
            margin: 0;
        }

        h4 {
            margin: 0;
        }

        h5 {
            margin: 0;
        }

        h6 {
            margin: 0;
        }

        hr {
            border: none;
            border-top: 1px solid #000;
        }

        td {
            width: 10%;
            line-height: 1;
        }

        label {
            font-size: 15px;
        }

        img {
            width: 100%;
            max-width: 150px;
        }

        select,
        input[type="text"] {
            width: 100%;
            height: 20px;

            margin-top: 10px;
            outline: none;
            border: 1px solid #ccc;
            gap: "30px"
                padding: 5px;
            border-radius: 5px;
        }


        .flex-container {
            display: flex;
            gap: 20px;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            align-items: center;
        }

        .flex-container p {
            margin: 0;
        }

        .flex-container>div {
            display: flex;
            align-items: center;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            gap: 20px;
        }

        .checkbox-label {
            display: flex;
            gap: 4px;
        }

        .checkbox-label p {
            margin: 0;
        }

        .checkbox-label input[type="checkbox"] {
            margin-top: 2px;
        }

        .section-heading {
            text-align: center;
            color: white;
            padding: 10px;
            page-break-inside: avoid;
            page-break-after: avoid;
        }

        .section-heading h4 {
            margin: 0;
        }

        .section-heading + tr td {
            padding-top: 10px;
            vertical-align: middle;
        }

        td h6,
        td p {
            margin: 0;
        }

        td input.form-control {
            margin-top: 0;
            height: auto;
        }

        .section-heading-black {
            background-color: black;
            border-radius: 20px;
        }

        .section-heading-black h4 {
            color: white;
        }

        .bg-gray {
            background-color: rgb(218, 218, 218);
        }

        .flex-container {
            display: flex;
            gap: 20px;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            align-items: center;
        }

        .flex-container p {
            margin: 0;
        }

        .flex-container>div {
            display: flex;
            align-items: center;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            gap: 20px;
        }

        .checkbox-label {
            display: flex;
            gap: 4px;
        }

        .checkbox-label p {
            margin: 0;
        }

        .checkbox-label input[type="checkbox"] {
            margin-top: 2px;
        }

        .input-group {
            display: flex;
            gap: 20px;
        }

        span.bg-gray {
            display: inline-block;
            padding: 2px 5px;
            /*width: 120px;*/
            text-align: center;
            border-radius: 10px;
        }

        span.bg-gray:nth-child(1) {
            /*margin-right: 70px;*/
        }

        span.bg-gray:nth-child(2) {
            /*margin-right: 70px;*/
        }
    </style>
</head>

<body>

    @foreach ($invoice->estimate_detail as $key11 => $dt)

        @if ($dt->id == $pdf->detail_id)
            @php
                $order_detail = $dt->MainRfqQueryDetail;
            @endphp

            <table>
                {{-- @dd($data); --}}
                <!-- FIRST HEADING -->
                <tr style="margin-top: -30px">
                    <td colspan="4">
                        <h2>Order Form</h2>
                        <h5>Order #{{ @$data->order_ref }}</h5>
                    </td>
                    <td>
                        <img style="height:50px;margin-left: 11px" src="{{ $logoImagePath }}" alt="scan Image">
                    </td>
                </tr>
                <tr>
                    <td colspan="5">
                        <hr>
                    </td>
                </tr>


                <!-- FIRST SELECT OPTION SECTIONS -->
                <tr>
                    <td colspan="1" style="width: 24%; vertical-align: top;">
                        <h6>Date</h6>
                        <input
                            style="display: block; width: 78%; box-sizing: border-box; margin: 4px 0 0 0; padding: 3px 6px; font-size: 12px; line-height: 1.4; border-radius: 0.2rem;"
                            type="text" value="{{ date('m-d-Y', strtotime($data->job_date)) }}">
                    </td>
                    <td colspan="2" style="width: 38%; vertical-align: top;">
                        <h6>Representative</h6>
                        <input type="text" value="{{ $data->sale_represent->name }}"
                            style="display: block; width: 88%; box-sizing: border-box; margin: 4px 0 0 0; padding: 3px 6px; font-size: 12px; line-height: 1.4; border-radius: 0.2rem;">
                    </td>
                    <td colspan="2" style="width: 38%; vertical-align: top;">
                        <h6>Company Name</h6>
                        <input type="text" value="{{ $data->customer->company_name }}"
                            style="display: block; width: 100%; box-sizing: border-box; margin: 4px 0 0 0; padding: 3px 6px; font-size: 12px; line-height: 1.4; border-radius: 0.2rem;">
                    </td>
                </tr>
                {{--    <td  colspan="3" style="padding-right: 20px"> --}}
                {{--        <h6>Customer Name</h6> --}}
                {{--        <input type="text" value="{{$data->customer->name}}" style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;" --}}
                {{--               name="" id=""></input> --}}
                {{--    </td>     <td  colspan="2" style="padding-right: 20px"> --}}
                {{--        <h6>Phone</h6> --}}
                {{--        <input type="text" value="{{$data->customer->phone_no}}" style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;" --}}
                {{--               name="" id=""></input> --}}
                {{--    </td> --}}

                {{--    <tr> --}}
                {{--        <!-- COMPANY NAME --> --}}
                {{--        <td colspan="5" style="padding-right: 20px"> --}}
                {{--            <h6>Shipping Adddress</h6> --}}
                {{--            <input type="text" value="{{@$data->shipment_address->company_name}}, {{@$data->shipment_address->address}}, {{@$data->shipment_address->street}}, {{@$data->shipment_address->city}}, {{@$data->shipment_address->state}}, {{@$data->shipment_address->zipcode}},  +1 (469) 990-9878"  style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;" --}}
                {{--                   name="" id=""></input> --}}
                {{--        </td> --}}
                {{--        <!-- SALE REPRESENTATIVE --> --}}

                {{--    </tr> --}}
                <!-- PROJECT 1 HEADING -->
                <tr>
                    <td colspan="5" style="height: 8px; padding: 0; border: none; font-size: 0; line-height: 0;">&nbsp;</td>
                </tr>
                <tr class="section-heading section-heading-black">
                    <td colspan="5">
                        <h4 style="padding: 10px 0px; ">Project 1</h4>
                    </td>
                </tr>
                @php
                    $filetype = \App\Models\FileType::find($order_detail->type);
                @endphp

                <!-- PROJECT 1 DATA -->
                <tr style="margin-top: 10px;padding: 10px ">
                    <!-- LEFT SECTION -->
                    @if ($order_detail->type == 1)
                        <td colspan="1">
                            <img style="width:100px" src="https://erp.print247.us/img/img/box1.jpg" alt="">
                        </td>
                        <td colspan="1">
                            <p style="font-weight: bolder">Category:</p>
                            <p>Boxes</p>
                        </td>
                    @elseif($order_detail->type == 2)
                        <td colspan="1">
                            <img style="width:100px" src="https://erp.print247.us/img/img/box2.jpg" alt="">
                        </td>
                        <td colspan="1">
                            <p style="font-weight: bolder">Category:</p>
                            <p>Myler Bag</p>
                        </td>
                    @else
                        <td colspan="1">
                            <img style="width:100px" src="{{ asset('storage/' . @$filetype->image) }}" alt="">
                        </td>
                        <td colspan="1">
                            <p style="font-weight: bolder">Category:</p>
                            <p>{{ $filetype->name }}</p>
                        </td>
                    @endif

                    @php
                        $text = $order_detail->us_orderdel_img->name;
                        $text = str_replace(' ', '%20', $text);
                        $finishingIds = @$order_detail->all_finishing ? array_column($order_detail->all_finishing,'finishing_id') ?? [] : [];
                        $nfcFinishIds = @$nfcFinishIds ?? [];
                        $isNfc = array_intersect($finishingIds, $nfcFinishIds) || @$order_detail->image == 180;
                    @endphp


                    <td colspan="1" style="padding: 20px">
                        <img style="width:100px" src="{{ asset('storage/' . @$text) }}" alt="">
                    </td>
                    <td style="">
                        <p style="font-weight: bolder">Type:</p>
                        <p>
                            {{ @$order_detail->us_orderdel_img->img_name }}
                            @if ($isNfc)
                                <span style="color:blue;">(Nfc Embedded)</span>
                            @endif
                        </p>
                    </td>
                    <td>

                        <p>
                            @php
                                $dimension = json_decode(@$order_detail->us_orderdel_img->dimension_name);
                                $value = json_decode($order_detail->dimension);
                                $filmRollWidth = null;
                                $filmRollHeight = null;
                                $showFilmRollSizes = @$order_detail->image == 51 && (int) @$dt->pdf_id > 19188;
                                if ($showFilmRollSizes && $dimension) {
                                    foreach ($dimension as $dimKey => $dimName) {
                                        $dimLower = strtolower(trim((string) $dimName));
                                        if ($filmRollWidth === null && str_contains($dimLower, 'w')) {
                                            $filmRollWidth = (float) ($value[$dimKey] ?? 0);
                                        }
                                        if ($filmRollHeight === null && str_contains($dimLower, 'h') && !str_contains($dimLower, 'w')) {
                                            $filmRollHeight = (float) ($value[$dimKey] ?? 0);
                                        }
                                    }
                                }
                                $upsOnRollSize = (int) (@$pdf->ups_on_roll ?? 0);
                                $impressionWidth = ($filmRollWidth && $upsOnRollSize) ? $filmRollWidth * $upsOnRollSize : null;
                            @endphp
                            @if ($showFilmRollSizes && $impressionWidth)
                                <span class="bg-gray"
                                    style="display: inline-block; padding: 2px 5px; text-align: center; border-radius: 10px; margin-bottom: 10px; white-space: nowrap;">Impression W:
                                    {{ $impressionWidth }} Inch ({{ $impressionWidth * 25.4 }} mm)</span><br>
                                @if ($filmRollHeight)
                                    <span class="bg-gray"
                                        style="display: inline-block; padding: 2px 5px; text-align: center; border-radius: 10px; margin-bottom: 10px; white-space: nowrap;">Impression H:
                                        {{ $filmRollHeight }} Inch ({{ $filmRollHeight * 25.4 }} mm)</span><br>
                                @endif
                                <span class="bg-gray"
                                    style="display: inline-block; padding: 2px 5px; text-align: center; border-radius: 10px; margin-bottom: 10px; white-space: nowrap;">Up W:
                                    {{ $filmRollWidth }} Inch ({{ $filmRollWidth * 25.4 }} mm)</span><br>
                                @if ($filmRollHeight)
                                    <span class="bg-gray"
                                        style="display: inline-block; padding: 2px 5px; text-align: center; border-radius: 10px; margin-bottom: 10px; white-space: nowrap;">Up H:
                                        {{ $filmRollHeight }} Inch ({{ $filmRollHeight * 25.4 }} mm)</span><br>
                                @endif
                            @elseif ($dimension)
                                @foreach (@$dimension as $keydem => $dt1)
                                    <span class="bg-gray"
                                        style=" padding: 2px 5px; width: 160px; text-align: center; border-radius: 10px;margin-bottom: 10px">{{ $dt1 }}:
                                        {{ $value[$keydem] }} Inch ({{ $value[$keydem] * 25.4 }} mm)</span>
                                @endforeach
                            @endif


                        </p>

                    </td>
                </tr>

                <!-- PROJECT DETAIL -->
                <tr class="section-heading section-heading-black">
                    <td colspan="5">
                        <h4 style="padding: 10px 0px; ">Project Detail</h4>
                    </td>
                </tr>
                <tr>
                    <td colspan="5" style="height: 8px; padding: 0; border: none; font-size: 0; line-height: 0;">&nbsp;</td>
                </tr>
                <!-- PROJECT NAME AND SKU NAME -->
                <tr style="margin-top: 10px;">
                    <td colspan="3" style="padding-right:15px;padding-bottom: 10px">
                        <h6>Project Name</h6>
                        <input type="text"
                            style="width:103%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                            value="{{ $order_detail->job_name }}">
                    </td>
                    <td colspan="2" style="padding-right:15px;padding-bottom: 10px">
                        <h6>Number of Sku</h6>
                        <input type="text"
                            style="padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                            value="{{ $order_detail->no_of_qty }}">
                    </td>
                </tr>
                <!-- SKU NAME AND QUANTITY -->

                <tr>
                    <td colspan="3" style="padding-right:15px;">
                        <h6>Sku Name </h6>
                    </td>

                    @php
                        $isFilmRollOrder = @$order_detail->image == 51 && (int) @$dt->pdf_id > 19188;
                        $upsOnRoll = (int) (@$pdf->ups_on_roll ?? 0);
                    @endphp
                    @if ($isFilmRollOrder)
                        <td colspan="2">
                            <h6>Impression</h6>
                        </td>
                    @else
                        <td>
                            <h6>Customer Quantity</h6>
                        </td>
                        <td>
                            <h6>Order Quantity</h6>
                        </td>
                    @endif
                </tr>
                @php
                    $sku1 = json_decode($order_detail->sku_qty1);
                    $sku2 = json_decode($order_detail->sku_qty2);
                    $sku3 = json_decode($order_detail->sku_qty3);
                    $sku_name = json_decode($order_detail->sku_name);
                    $updated_sku = json_decode($data->sku_qty);

                    $orignal_total_qty += $dt->unit_quantity;

                @endphp

                @foreach ($sku_name as $keysku => $dt1)
                    <tr>
                        @php
                            $orderSkuName = \App\OrderSkuName::where('order_id', $dt->order->id)
                                ->where('name', $sku_name[$keysku])
                                ->first();
                            $addedText = '';
                            if (checkUserRoles('developer') && $orderSkuName) {
                                $addedText = $orderSkuName->ComponentName . ' - ';
                            }
                            $productQty = (int) (@$updated_sku[$keysku] ?? 0);
                            $skuLabel = (@$orderSkuName ? $addedText . $orderSkuName->id : ' ') . ' - ' . $sku_name[$keysku];
                            if ($isFilmRollOrder) {
                                $skuLabel .= ' - ' . $productQty;
                            }
                        @endphp
                        <td colspan="3" style="padding: 2px 15px 2px 0; vertical-align: middle;">
                            <div
                                style="width: 100%; margin: 0; padding: 2px 6px; font-size: 12px; line-height: 14px; border: 1px solid #ccc; border-radius: 0.2rem; word-wrap: break-word;">
                                {{ $skuLabel }}
                            </div>
                        </td>

                        @if ($isFilmRollOrder)
                            <td colspan="2" style="padding: 2px 15px 2px 0; vertical-align: middle;">
                                <div
                                    style="width: 100%; margin: 0; padding: 2px 6px; font-size: 12px; line-height: 14px; border: 1px solid #ccc; border-radius: 0.2rem;">
                                    {{ $upsOnRoll > 0 ? $productQty / $upsOnRoll : '' }}
                                </div>
                            </td>
                        @elseif ($dt->unit_quantity == array_sum($sku1))
                            <td style="padding: 2px 15px 2px 0; vertical-align: middle;">
                                <input
                                    style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                    type="text" value="{{ $sku1[$keysku] }}">
                            </td>
                            <td style="padding: 2px 15px 2px 0; vertical-align: middle;">
                                <input
                                    style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                    type="text" value="{{ $updated_sku[$keysku] }}">
                            </td>
                        @elseif($dt->unit_quantity == array_sum($sku2))
                            <td style="padding: 2px 15px 2px 0; vertical-align: middle;">
                                <input
                                    style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                    type="text" value="{{ $sku2[$keysku] }}">
                            </td>
                            <td style="padding: 2px 15px 2px 0; vertical-align: middle;">
                                <input
                                    style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                    type="text" value="{{ $updated_sku[$keysku] }}">
                            </td>
                        @elseif($dt->unit_quantity == array_sum($sku3))
                            <td style="padding: 2px 15px 2px 0; vertical-align: middle;">
                                <input
                                    style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                    type="text" value="{{ $sku3[$keysku] }}">
                            </td>
                            <td style="padding: 2px 15px 2px 0; vertical-align: middle;">
                                <input
                                    style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                    type="text" value="{{ $updated_sku[$keysku] }}">
                            </td>
                        @endif

                    </tr>
                @endforeach
                {{--    @dd($weight) --}}
                <tr>
                    <td colspan="3" style="padding-right:15px;">
                        Total Qty
                    </td>
                    @if ($isFilmRollOrder)
                        <td colspan="2" style="padding-right:15px;">
                            <input
                                style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                type="text" value="{{ $upsOnRoll > 0 ? array_sum((array) $updated_sku) / $upsOnRoll : '' }}">
                        </td>
                    @else
                        <td style="padding-right:15px;">
                            <input
                                style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                type="text" value="{{ $orignal_total_qty }}">
                        </td>
                        <td style="padding-right:15px;">
                            <input
                                style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                type="text" value="{{ array_sum(json_decode($data->sku_qty)) }}">
                        </td>
                    @endif


                </tr>
                <tr>
                    <td colspan="3" style="padding-right:15px;">
                        Expected Weight (Unit Weight: {{ round(@$single_weight, 2) }})
                    </td>
                    <td colspan="2" style="padding-right:15px;">
                        <input
                            style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                            type="text"
                            value="{{ round((array_sum(json_decode($data->sku_qty)) * @$single_weight ?? 1) / 1000, 0) }} kg">
                    </td>

                </tr>

                @if (!empty($data->old_order_no))
                {{-- show heading re order info,  old order no and  remarks --}}
                {{-- old order no: $data->old_order_no --}}
                {{-- remarks: $data->special_requirement --}}
                <tr class="section-heading section-heading-black" style="page-break-after: avoid; page-break-inside: avoid;">
                    <td colspan="5">
                        <h4 style="padding: 10px 0px; margin: 0;">Re Order Info</h4>
                    </td>
                </tr>
                <tr style="page-break-before: avoid;">
                    <td style="padding-top: 10px; vertical-align: middle;">
                        <p class="bg-gray"
                            style="margin: 0; padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                            Old Order No:</p>
                    </td>
                    <td colspan="4" style="padding-top: 10px; vertical-align: middle;">
                        <input type="text"
                            value="{{ @$data->old_order_no }}"
                            class="form-control" id=""
                            style="width:90%; margin: 0 0 0 10px; padding: 0.25rem 0.5rem; font-weight: bold; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;">
                    </td>
                </tr>
                @if (!empty($data->duplicate_remarks))
                    <tr>
                        <td>
                            <p class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                Remarks:</p>
                        </td>
                        <td colspan="4">
                            <div class="row" style="margin-left: 10px">
                                {{ $data->duplicate_remarks }}
                            </div>
                        </td>
                    </tr>
                @endif
            @endif
                <!-- PROCESSING -->
                <tr class="section-heading section-heading-black" style="page-break-after: avoid; page-break-inside: avoid;">
                    <td colspan="5">
                        <h4 style="padding: 10px 0px; ">Processing Detail</h4>
                    </td>
                </tr>
            </table>
                @php
                    $enable = 1;
                @endphp
            <table class="processing-detail">
                @include('vendor.voyager.portal_customer_order.pdfs.v5.processing_read')
            </table>
            <table>
                @if (@$data->special_requirement)
                    <tr class="section-heading section-heading-black">
                        <td colspan="5">
                            <h4 style="padding: 10px 0px; ">Any Special Requirement</h4>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5">

                            <textarea style="width: 99%;margin-top: 10px;font-size: 12px" class="form-control-bottom form-control"
                                rows="5">{{ $data->special_requirement }}</textarea>

                        </td>
                    </tr>
                @endif
                

                @if (checkUserRoles('developer') && @$order_detail->ups_service == 5)
                    <tr class="section-heading section-heading-black">
                        <td colspan="5">
                            <h4 style="padding: 10px 0px; ">Shipping Information</h4>
                        </td>
                    </tr>
                    <tr>

                        <td colspan="5">
                            <table class="tablenew" style="width:100%;">
                                @php
                                    $air = $dt->air . '%';
                                    $ocean = $dt->ocean . '%';
                                @endphp
                                <tr>
                                    <td>
                                        <input
                                            style="font-weight: bold; padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                                            type="text" value="Air:">
                                    </td>
                                    <td>
                                        <input
                                            style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                            type="text" value="{{ $air }}">

                                    </td>
                                    <td>
                                        <input
                                            style="font-weight: bold; padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                                            type="text" value="Ocean:">
                                    </td>
                                    <td>
                                        <input
                                            style="margin-top: 0; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem;"
                                            type="text" value="{{ $ocean }}">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                @endif


            </table>


            {{--    <tr> --}}
            {{--        <td colspan="2"> --}}
            {{--            <table> --}}
            {{--                <tr> --}}
            {{--                    <td colspan="1"><p class="bg-gray" style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;"> --}}
            {{--                            Material:</p></td> --}}
            {{--                    <td colspan="1"><input   type="text" value="{{@$data->order_takingDetail[0]->material->product_name}}" class="form-control" id="" style="margin-left: 10px;width:220% !important;padding: 4px;margin-top: 1px"></td> --}}
            {{--                </tr> --}}
            {{--                <tr> --}}
            {{--                    <td colspan="1"><p class="bg-gray" style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;"> --}}
            {{--                            Material:</p></td> --}}
            {{--                    <td colspan="1"><input  type="text" value="{{@$data->order_takingDetail[0]->material->product_name}}" class="form-control" id="" style="margin-left: 10px;width: 220% !important;padding: 4px;margin-top: 1px"></td> --}}
            {{--                </tr> --}}
            {{--            </table> --}}

            {{--        </td> --}}
            {{--        <td></td> --}}
            {{--        <td colspan="2"> --}}
            {{--            <table> --}}
            {{--                <tr> --}}
            {{--                    <td> --}}
            {{--                        <p class="bg-gray" style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">Tear --}}
            {{--                            Notch:</p></td> --}}
            {{--                    <td style="width: fit-content"> --}}
            {{--                        <input type="checkbox" name="" id=""> --}}
            {{--                    </td> --}}
            {{--                    <td> --}}
            {{--                        <p>Yes</p> --}}
            {{--                    </td> --}}


            {{--                </tr> --}}
            {{--            </table> --}}


            {{--        </td> --}}
            {{--    </tr> --}}
        @endif
    @endforeach
</body>

</html>
