<!DOCTYPE html>
<html lang="en">
<head>
    <title>Print247.us</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="icon" href="{{asset('images/icon247.png')}}" type="image/gif" >


</head>
<style>

    .container-fluid {
        width: 100%;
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
           margin-top:6px;
           margin-bottom: 0px;
           border: 0;
           border-top: 1px solid #000;
       }

    .maintable td{
        font-size: 14px !important;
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
    .para {
        margin-left: 37px;
        text-align: justify;
        font-size: larger;
        color: #000000;

    }



</style>

<body>
@php
    $companyId = @$order_taking->customer->company_id ?? 1;
    $businessCompany = \App\Models\BusinessCompany::find($companyId);
    $logoImagePath = @$businessCompany->logo ? Storage::disk('public')->url($businessCompany->logo) : 'https://erp.print247.us/images/newlogo.jpeg';
    $usaMemberLogoImagePath = @$businessCompany->usa_member_logo ? Storage::disk('public')->url($businessCompany->usa_member_logo) : null;
    $bbbMemberLogoImagePath = @$businessCompany->bbb_member_logo ? Storage::disk('public')->url($businessCompany->bbb_member_logo) : null;
@endphp
@foreach ($order_taking->order_Detail as $key => $detail)

<table width="100%" cellpadding="0" cellspacing="0" @if ($key != 0) style="page-break-before: always;" @endif>
<tr>
<td width="40" valign="top" align="center" style="font-weight: bold; font-size: 13px; line-height: 1.05; padding-top: 70px;">
    Q<br>U<br>O<br>T<br>E
    @if ($usaMemberLogoImagePath)
        <br><img src="{{ $usaMemberLogoImagePath }}" width="52" style="margin-top: 12px;">
    @endif
    @if ($bbbMemberLogoImagePath)
        <br><img src="{{ $bbbMemberLogoImagePath }}" width="52" style="margin-top: 8px;">
    @endif
</td>
<td valign="top" style="padding-left: 10px;">
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td style="padding-bottom: 8px;"><img src="{{ $logoImagePath }}" width="120"></td>
        </tr>
        <tr>
            <td style="font-size: 14px; font-weight: bold; padding-bottom: 4px;">Disclaimer:</td>
        </tr>
    </table>
    <p style="font-size: 11px; line-height: 1.35; margin: 0 0 8px 0; text-align: justify;">
        We want to emphasize that our estimate is comprehensive, encompassing all essential operations
        and materials in line with industry standards. If you have any queries, please don't hesitate to
        reach out. The estimate remains valid for 30 days from the specified date, and pricing
        adjustments may occur after a final artwork inspection. The countdown for delivery initiation
        starts upon design file approval and payment receipt. We value your business and eagerly
        anticipate the opportunity to serve you in the future. Feel free to contact us for any further
        information or clarification you may need. In addition; While we make every effort to adhere to the committed timelines, delays caused by
        unforeseen global circumstances or third-party carriers (such as UPS, FedEx, or DHL) are
        beyond our control.
    </p>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
            <tr>
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Query No:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ @$order_taking->order_ref }} / {{ $key + 1 }}
                            (Version {{ $order_taking->version }})
                            {!! payStatus($order_taking->id, 'quote') !!}
                            {!! generateTagLabelsForQuote($order_taking->tag_names) !!}
                        </p>
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Customer:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ @$order_taking->customer->company_name }}
                        </p>
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Job Name:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            @php print_r(@$detail->job_name) @endphp
                            @if (@$isNfc)
                                <span style="color:blue;">(Nfc Embedded)</span>
                            @endif
                        </p>
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">No of Sku's:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ @$detail->no_of_qty ?? 1 }}
                        </p>
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">{{ quoteTurnaroundTimeLabel(@$detail->ups_service) }}:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ $detail->time }} (*T&C Applies)
                        </p>
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Shipping:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        @if (@$detail->ups_service == 5 || @$detail->ups_service == 10)
                            @php
                                $shipmentService = \App\UpsShipmentService::find(@$detail->ups_service);
                            @endphp

                            <p>{{ @$shipmentService->service }}</p>
                        @elseif(@$detail->shipping == 'FREE SHIPPING (Your order is eligible for free shipping)')
                            <p>DAP (Delivered At Place)</p>
                        @else
                            <p>DAP (Delivered At Place)</p>
                            @endif
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Stock:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ @$detail->material->product_name }}
                        </p>
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Finished Size:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                        @php
                            $data = json_decode($detail->dimension);
                        @endphp

                        @if ($data)
                            <p>
                                @foreach ($data as $key1 => $dt)
                                    {{ round($dt, 4) . ' Inch' }} @if (count($data) - 1 > $key1)
                                        ×
                                    @endif
                                @endforeach
                            </p>
                        @else
                            <p></p>
                            @endif
                    </div>
                </td>

            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Finishing:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ $detail->finishes_data }}
                        </p>
                    </div>
                </td>
            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Extra Finishes:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ @$detail->extra_finishes_data }}
                        </p>
                    </div>
                </td>
            </tr>
            <tr style="line-height: 1.2;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Representative:</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p >
                            {{ @$order_taking->sale_represent->name }}
                        </p>
                    </div>
                </td>
            </tr>
        </table>
         <table width="100%" style="border-collapse: collapse; margin-bottom: 10px;font-size: 13px" class="maintable">
            <tr>
                <td style="padding: 5px; line-height: 1.3; font-weight: 800; color: black;">
                    @php

                        $calculatedUnitPrices = [
                            ['current' => $detail->actual_cost1, 'previous' => null],
                            ['current' => $detail->actual_cost2, 'previous' => null],
                            ['current' => $detail->actual_cost3, 'previous' => null],
                        ];
                        $suggestedUnitPrice = [
                            ['current' => $detail->unit_cost1, 'previous' => null],
                            ['current' => $detail->unit_cost2, 'previous' => null],
                            ['current' => $detail->unit_cost3, 'previous' => null],
                        ];

                        $finalUnitPrices = [
                            ['current' => $detail->final_unit_price1, 'previous' => null],
                            ['current' => $detail->final_unit_price2, 'previous' => null],
                            ['current' => $detail->final_unit_price3, 'previous' => null],
                        ];
                        $estimateTotals = [
                            ['current' => $detail->final_price1, 'previous' => null],
                            ['current' => $detail->final_price2, 'previous' => null],
                            ['current' => $detail->final_price3, 'previous' => null],
                        ];

                        $quantities = [
                            ['current' => array_sum(json_decode($detail->sku_qty1)), 'previous' => null],
                            ['current' => array_sum(json_decode($detail->sku_qty2)), 'previous' => null],
                            ['current' => array_sum(json_decode($detail->sku_qty3)), 'previous' => null],
                        ];
                        $product_cost = json_decode($detail->product_cost_per_kg) ?? [0, 0, 0];
                        $selected_tier = json_decode($detail->selected_tier) ?? [1, 2, 3];
                        $wps = [
                            ['current' => @$product_cost[0] ? round($product_cost[0], 2) : '', 'previous' => null],
                            ['current' => @$product_cost[1] ? round($product_cost[1], 2) : '', 'previous' => null],
                            ['current' => @$product_cost[2] ? round($product_cost[2], 2) : '', 'previous' => null],
                        ];

                        $referralUniPrice = $creditUnitPrice = [
                            ['current' => 0, 'previous' => 0],
                            ['current' => 0, 'previous' => 0],
                            ['current' => 0, 'previous' => 0],
                        ];
                        if (@$_REQUEST['dubug'] == 'true') {
                            if ($referral) {
                                $current = $detail->referral_unitprice
                                    ? json_decode($detail->referral_unitprice)
                                    : null;
                                if ($current) {
                                    $referralUniPrice = [
                                        ['current' => $current[0], 'previous' => null],
                                        ['current' => $current[1], 'previous' => null],
                                        ['current' => $current[2], 'previous' => null],
                                    ];
                                }
                            }

                            if ($credit) {
                                $current = $detail->credit_unitprice
                                    ? json_decode($detail->credit_unitprice)
                                    : null;
                                if ($current) {
                                    $creditUnitPrice = [
                                        ['current' => $current[0], 'previous' => null],
                                        ['current' => $current[1], 'previous' => null],
                                        ['current' => $current[2], 'previous' => null],
                                    ];
                                }
                            }
                        }

                        $calculationData = [
                            'calculatedUnitPrices' => $calculatedUnitPrices,
                            'suggestedUnitPrice' => $suggestedUnitPrice,
                            'referralUniPrice' => $referralUniPrice,
                            'creditUnitPrice' => $creditUnitPrice,
                            'finalUnitPrices' => $finalUnitPrices,
                            'estimateTotals' => $estimateTotals,
                            'quantities' => $quantities,
                            'wps' => $wps,
                            'is_referral' => @$order_taking->referral_charge,
                            'is_credit' => @$order_taking->credit_charge,
                            'selected_tier' => $selected_tier,
                            'has_linked_quote' => (bool) $detail->has_linked_quote,
                        ];
                    @endphp
                    <div style="margin-left: 18%; margin-top: 8px;">
                        @include('vendor.voyager.query-to-quotation.calculation-table')
                    </div>
                </td>
            </tr>
        </table>
        <table width="100%" style="margin-top: 20px; border-collapse: collapse;">

            <tr>
                <td width="10%"></td>
                <!-- Authorized By -->
                <td style="width: 40%; text-align: left; vertical-align: top;">
                    @php

                        $url =
                            'https://erp.print247.us/admin/us-customer-order-latests/calculate_price/' .
                            $order_taking->id;
                        $audit = App\Audit::where('auditable_type', 'App\Models\UsCustomerOrderLastest')
                            ->where('auditable_id', $order_taking->id)
                            ->where('url', $url)
                            ->get()
                            ->last();
                        $quoteBy = @$detail->quote_by ? $detail->quote_by : ($audit ? $audit->user_id : null);
                        $signature = $quoteBy == 1 ? 'H.E' : ($quoteBy == 17 ? 'S M.' : 'S M');
                    @endphp
                    <table cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="border-bottom: 2px solid #000; font-size: 16px; min-width: 160px; padding: 0 24px 2px 0;">{{ $signature }}</td>
                        </tr>
                        <tr>
                            <td style="padding-top: 4px; font-size: 11px;">Authorized By</td>
                        </tr>
                    </table>
                </td>

                <!-- Date -->
                <td style="width: 30%; text-align: center; vertical-align: top;">
                    <table cellpadding="0" cellspacing="0" align="center">
                        <tr>
                            <td style="border-bottom: 2px solid #000; font-size: 12px; padding: 0 20px 2px 20px;">{{ date('m-d-Y', strtotime($order_taking->job_date)) }}</td>
                        </tr>
                        <tr>
                            <td align="center" style="padding-top: 4px; font-size: 11px;">Date</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>


        {{--        <table width="100%" style="margin-top: 40px; border-collapse: collapse;">--}}
{{--            <tr>--}}
{{--                <!-- Authorized By -->--}}
{{--                <td width="50%" style="text-align: center; vertical-align: top;">--}}
{{--                    @php--}}

{{--                        $url =--}}
{{--                            'https://erp.print247.us/admin/us-customer-order-latests/calculate_price/' .--}}
{{--                            $order_taking->id;--}}
{{--                        $audit = App\Audit::where('auditable_type', 'App\Models\UsCustomerOrderLastest')--}}
{{--                            ->where('auditable_id', $order_taking->id)--}}
{{--                            ->where('url', $url)--}}
{{--                            ->get()--}}
{{--                            ->last();--}}
{{--                    @endphp--}}
{{--                    @if (@$audit->user_id == 1)--}}
{{--                        <div style="border-bottom: 2px solid #000; display: inline-block; width: 20%; font-family: 'Brush Script MT', cursive; font-size: 18px;">--}}
{{--                            {{ 'H.E' }}</div>--}}
{{--                    @else--}}
{{--                        <div style="border-bottom: 2px solid #000; display: inline-block; width: 20%; font-family: 'Brush Script MT', cursive; font-size: 18px;">--}}
{{--                            {{ 'S.A' }}</div>--}}
{{--                    @endif--}}

{{--                    <p style="margin: 5px 0 0 0;">Authorized By</p>--}}
{{--                </td>--}}

{{--                <!-- Date -->--}}
{{--                <td width="50%" style="text-align: center; vertical-align: top;">--}}
{{--                    <div style="border-bottom: 2px solid #000; display: inline-block; width: 30%;">--}}
{{--                        {{ date('m-d-Y', strtotime($order_taking->job_date)) }}--}}
{{--                    </div>--}}
{{--                    <p style="margin: 5px 0 0 0;">Date</p>--}}
{{--                </td>--}}
{{--            </tr>--}}
{{--        </table>--}}




</td>
</tr>
</table>





{{--    <div class="row">--}}
{{--        <div class="col-md-8 col-sm-8 col-xs-8">--}}
{{--            <img src="https://erp.print247.us/images/newlogo.jpeg" style="max-width: 100%;filter: contrast(100%);margin-top: 10px;width: 130px;">--}}

{{--            @php--}}
{{--                $company=\App\CompanyDetail::find(1);--}}
{{--            @endphp--}}

{{--            <p style="margin-bottom: -5px">Phone: {{$company->phone}}</p>--}}
{{--            <p style="margin-bottom: -5px">Direct: {{$company->direct}}</p>--}}
{{--            <p style="margin-bottom: -5px">{{$company->website}}</p>--}}

{{--            <div class="row" style="margin-top: 30px">--}}
{{--                <center><h5 style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -25px;font-size: 18px;border-bottom: 1px solid black;">Bill To</h5></center>--}}
{{--                <ul style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">--}}
{{--                    <li>{{$invoice->customer->name}}</li>--}}
{{--                    <li>{{$invoice->customer->company_name}}</li>--}}
{{--                    <li>{{$invoice->customer->address}}</li>--}}
{{--                    <li>{{$invoice->customer->city." ".$invoice->customer->state." ".$invoice->customer->zipcode}}</li>--}}
{{--                    <li>{{$invoice->customer->phone_no}}</li>--}}
{{--                </ul>--}}
{{--            </div>--}}
{{--            <br>--}}
{{--            <div class="row" style="margin-top: 60px">--}}
{{--                <h5 style="transform: rotate(-90deg);float: left;/* margin-top: -671px; */margin-left: -29px;font-size: 18px;border-bottom: 1px solid black;">Ship To</h5>--}}
{{--                <ul style="list-style-type:none;padding-left: 0px;font-size: 10px;margin-top: -10px;line-height: 1.10;margin-left: 29px;position: absolute;">--}}

{{--                    @if($invoice->ship_to == null)--}}
{{--                        <li>{{$invoice->customer->name}}</li>--}}
{{--                        <li>{{$invoice->customer->company_name}}</li>--}}
{{--                        <li>{{$invoice->customer->address}}</li>--}}
{{--                        <li>{{$invoice->customer->city." ".$invoice->customer->state." ".$invoice->customer->zipcode}}</li>--}}
{{--                        <li>{{$invoice->customer->phone_no}}</li>--}}
{{--                    @else--}}
{{--                        <li>{{$invoice->customer_ship_to->name}}</li>--}}
{{--                        <li>{{$invoice->customer_ship_to->company_name}}</li>--}}
{{--                        <li>{{$invoice->customer_ship_to->address}}</li>--}}
{{--                        <li>{{$invoice->customer_ship_to->city." ".$invoice->customer_ship_to->state." ".$invoice->customer_ship_to->zipcode}}</li>--}}
{{--                        <li>{{$invoice->customer_ship_to->phone_no}}</li>--}}

{{--                    @endif--}}
{{--                </ul>--}}

{{--            </div>--}}


{{--        </div>--}}
{{--        <br>--}}
{{--        <div class="col-md-4 col-sm-4 col-xs-4" style="padding: 5px;margin-top: -25px">--}}
{{--            <div style="display: flex; justify-content: space-between; width: 100%">--}}
{{--                <img src="{{asset('/images/print247usa.png')}}"  style="max-width: 100%;filter: contrast(100%);margin-top: 10px;width: 55px;margin-left: 65%;margin-top: 5%">--}}
{{--            </div>--}}
{{--            <center><h4 style="margin-bottom: -5px">Estimate Invoice</h4></center>--}}

{{--            <p>--}}
{{--                @php--}}
{{--                    echo /*'<img src="data:image/png;base64,' . */ DNS1D::getBarcodeHTML(sprintf("%04d",$invoice->id)."-".date('Y-m', strtotime($invoice->date)), 'C128',1.3,50)/*. '" alt="barcode"   />'*/;--}}
{{--                @endphp--}}
{{--            </p>--}}
{{--            <table style="border: 1px solid black;width: 100%;margin-top: 10px;"  >--}}
{{--                <tr style="margin-top: 30px;color: white;"><td style="padding-left: 10px"><p>Invoice #</p></td><td>{{$invoice->inv_ref}}</td></tr>--}}
{{--                <tr style="margin-top: 30px"><td style="padding-left: 10px">Invoice #</td><td>{{$invoice->inv_ref}}</td></tr>--}}
{{--                <tr style="margin-top: 30px"><td style="padding-left: 10px">Customer #</td><td>{{$invoice->customer_id}}</td></tr>--}}
{{--                <tr ><td style="padding-left: 10px">Date :</td><td>{{date('m-d-Y',strtotime($invoice->date))}}</td></tr>--}}
{{--                <tr ><td style="padding-left: 10px">SalesPerson :</td><td>{{$invoice->sale_person}}</td></tr>--}}
{{--                --}}{{----}}
{{--                                <tr ><td style="padding-left: 10px">P.O.#</td><td>{{$invoice->po_num}}</td></tr>--}}
{{--                --}}
{{--                --}}{{--                <tr ><td style="padding-left: 10px">Ship Via :</td><td>{{$invoice->ship_via}}</td></tr>--}}
{{--                --}}{{--                <tr style="margin-top: 30px;color: white"><td style="padding-left: 5px">Invoice #</td><td>{{$invoice->inv_ref}}</td></tr>--}}
{{--                --}}{{--                <tr style="margin-top: 30px;color: white"><td style="padding-left: 5px">Invoice #</td><td>{{$invoice->inv_ref}}</td></tr>--}}
{{--                <tr style="margin-top: 30px;color: white"><td style="padding-left: 5px">Invoice #</td><td>{{$invoice->inv_ref}}</td></tr>--}}


{{--            </table>--}}
{{--        </div>--}}

{{--    </div>--}}



{{--    <div style="height: 625px">--}}
{{--        <div class="row" style="margin-top: 20px;">--}}
{{--            <div class="col-md-12 col-sm-12 col-xs-12">--}}
{{--                <table class="table  maintable" style="width: 100%">--}}
{{--                    <thead>--}}
{{--                    <tr>--}}
{{--                        <th   style="color: white !important;">#</th>--}}
{{--                        <th width="400px;" style="color: white !important;">DESCRIPTION</th>--}}
{{--                        <th width="70px " style="color: white !important;">QTY</th>--}}
{{--                        <th width="70px"  style="color: white !important;">UNIT PRICE</th>--}}
{{--                        --}}{{--                        <th width="100px"  style="color: white !important;">Shipping</th>--}}
{{--                        <th width="70px"  style="color: white !important;">TOTAL</th>--}}
{{--                    </tr>--}}
{{--                    </thead>--}}
{{--                    <tbody>--}}
{{--                    @foreach($invoice->estimate_detail as $key=> $detail)--}}
{{--                        <tr style="border-bottom: 1px solid #d9d6d6;">--}}
{{--                            <td>{{$key+1}}</td>--}}
{{--                            <td><p class="bold" style="margin-bottom: 0px;">@php print_r($detail->heading) @endphp</p>--}}
{{--                                <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->detail) @endphp</p>--}}
{{--                                --}}{{--                                @if($detail->air>0)--}}
{{--                                --}}{{--                                <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air: 35%  </p>--}}
{{--                                --}}{{--                                @endif--}}
{{--                                --}}{{--                                @if($detail->occean>0)--}}
{{--                                --}}{{--                                <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean: 65%  </p>--}}
{{--                                --}}{{--                                @endif--}}
{{--                                @if($detail->air>0)--}}
{{--                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Air: {{$detail->air}}%  </p>--}}
{{--                                @endif--}}
{{--                                @if($detail->occean>0)--}}
{{--                                    <p style="margin-left: 10px;margin-bottom: 0px;">Shipping By Occean: {{$detail->occean}}%  </p>--}}
{{--                                @endif--}}
{{--                                @if($detail->shipping > 0)--}}
{{--                                    @if($detail->flat_ship == 0)--}}
{{--                                        <p style="margin-left: 10px;margin-bottom: 0px;">Flat Shipping</p>--}}
{{--                                    @elseif($detail->flat_ship == 1)--}}
{{--                                        <p style="margin-left: 10px;margin-bottom: 0px;">Ship By Volume</p>--}}
{{--                                    @endif--}}
{{--                                @endif--}}
{{--                            </td>--}}
{{--                            <td>{{($detail->unit_quantity)}}</td>--}}
{{--                            <td>{{($detail->unit_price)}}</td>--}}
{{--                            <td>{{round(($detail->line_total),0)}}</td>--}}
{{--                        </tr>--}}

{{--                    @endforeach--}}

{{--                    <tr>--}}
{{--                        <td></td>--}}
{{--                        <td></td>--}}
{{--                        <td colspan="2">Sub Total</td>--}}
{{--                        <td>{{$invoice->customer->currency->symbol}} {{round($invoice->sub_total,0)}}</td>--}}
{{--                    </tr>--}}
{{--                    @php--}}
{{--                        $byair=$invoice->estimate_detail->sum('air');--}}
{{--                        $byoccean=$invoice->estimate_detail->sum('occean');--}}
{{--                          $total = $byair + $byoccean;--}}
{{--                          if($total==0){--}}
{{--                              $total=1;--}}
{{--                          }--}}
{{--                          $airpercentage = floor(($byair * 100) / $total); // Floor to ensure it’s an integer--}}
{{--                          $occeanpercentage = floor(($byoccean * 100) / $total); // Floor to ensure it’s an integer--}}
{{--//                          dd($airpercentage,$occeanpercentage);--}}
{{--//                          $occeanpercentage = 100 - $airpercentage; // Adjust to make total 100%--}}
{{--                    @endphp--}}
{{--                    @if($invoice->estimate_detail->sum('air_shipment_price') > 0)--}}
{{--                        <tr>--}}
{{--                            <td></td>--}}
{{--                            <td></td>--}}
{{--                            <td colspan="2">Shipping Via Air </td>--}}
{{--                            --}}{{--                            <td colspan="2">Shipping Via Air ~{{$airpercentage}}%</td>--}}
{{--                            <td>${{round($invoice->estimate_detail->sum('air_shipment_price'))}}</td>--}}
{{--                        </tr>--}}
{{--                    @endif--}}
{{--                    @if($invoice->estimate_detail->sum('occean_shipment_price') > 0)--}}
{{--                        <tr>--}}
{{--                            <td></td>--}}
{{--                            <td></td>--}}
{{--                            <td colspan="2">Shipping Via Occean </td>--}}
{{--                            --}}{{--                            <td colspan="2">Shipping Via Occean ~{{$occeanpercentage}}%</td>--}}
{{--                            <td>${{round($invoice->estimate_detail->sum('occean_shipment_price'))}}</td>--}}
{{--                        </tr>--}}
{{--                    @endif--}}
{{--                    @if($invoice->discount_amount > 0)--}}
{{--                        <tr>--}}
{{--                            <td></td>--}}
{{--                            <td></td>--}}
{{--                            <td></td>--}}
{{--                            <td>Discount</td>--}}
{{--                            <td>{{$invoice->customer->currency->symbol}} {{$invoice->discount_amount}}</td>--}}
{{--                        </tr>--}}
{{--                    @endif--}}
{{--                    <tr>--}}
{{--                        <td></td>--}}
{{--                        <td></td>--}}
{{--                        <td colspan="2">Total</td>--}}
{{--                        <td>{{$invoice->customer->currency->symbol}} {{round($invoice->total,0)}}</td>--}}
{{--                    </tr>--}}
{{--                    </tbody>--}}
{{--                </table>--}}
{{--            </div>--}}
{{--        </div>--}}
{{--        <div class="row">--}}
{{--            @php--}}
{{--                $banks=\App\Bank::find($invoice->banks);--}}
{{--            @endphp--}}
{{--            <h5 >Banks Details :</h5>--}}

{{--            <div class="col-md-10 col-sm-10 col-xs-10" style="line-height: 0.7;">--}}
{{--                <p>Account Info ({{@$banks->name}})</p>--}}
{{--                <p>Account Title:{{@$banks->account_title}}</p>--}}
{{--                <p>Account Number: {{@$banks->account_number}}</p>--}}
{{--                <p>Routing Number ACH: {{@$banks->routing_number_ach}}</p>--}}
{{--                <p>Routing Number Wires : {{@$banks->routing_number_wire}}</p>--}}
{{--                <p>Address : {{@$banks->address}}</p>--}}
{{--            </div>--}}
{{--        </div>--}}
{{--        <div class="row">--}}

{{--            <h5 >Zelle :</h5>--}}

{{--            <div class="col-md-10 col-sm-10 col-xs-10" style="line-height: 0.7;">--}}
{{--                <p>Account Title: Print247us LLC</p>--}}
{{--                <p>Account No: 725 268 8276</p>--}}
{{--            </div>--}}
{{--        </div>--}}

{{--        @if(@$_REQUEST["dev"]!=1)--}}

{{--            <div class="row">--}}
{{--                --}}{{--        <b>Disclaimer</b>--}}
{{--                <div class="col-md-12 col-sm-12 col-xs-12" style="margin-bottom: 0px;font-weight: bold;margin-top: 10px">--}}
{{--                    <p >This estimate includes all necessary operations and materials per industry standards and is valid for 30 days. Prices may adjust after final artwork inspection. Delivery begins upon design approval and payment.Any additional tariff, duty, and taxes on goods at the time of arrival, if applicable, shall be paid by the receiver/customer.--}}

{{--                    <p >Note: We are not responsible for shipment delays due to customs or government policy changes.</p>--}}
{{--                    <p>For questions, contact us anytime.</p>--}}
{{--                </div>--}}
{{--            </div>--}}
{{--        @endif--}}
{{--    </div>--}}








</div>


@endforeach

</body>
</html>




{{-- Single delete modal --}}



