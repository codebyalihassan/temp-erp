@php
$usQueryToQuotationURL =
        strpos(request()->url(), 'us-query-to-quotation') !== false ||
        (strpos(request()->url(), 'us-customer-order-latests') !== false &&
            strpos(request()->url(), 'quote') !== false);
@endphp
@php $returnButtonShow = $usQueryToQuotationURL && @$_REQUEST["type"] !== "report"; @endphp
{{-- @dd($data) --}}
@if ($usQueryToQuotationURL)
    <link rel="stylesheet" href="{{ voyager_asset('css/app.css') }}">
    <script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>
    <div class="col-md-12 as" style="margin-top: -100px">
        @if ($returnButtonShow)
            <h1 class="page-title" id="page-title1">
                <a href="/admin/us-customer-order-latests" id="butn" class="btn btn-warning customBtn">
                    <span class="voyager-list"></span>&nbsp;
                    {{ __('voyager::generic.return_to_list') }}
                </a>
            </h1>
        @endif
        <button class="btn btn-success" id="butna1" onclick="window.print()">Print</button>
    </div>
@endif

<head>
    <title>{{ @$data['ref_no'] }} </title>
</head>


@if (@$_REQUEST['iframe'] == 1)
    <style>
        img {
            width: 110px !important;
        }

        h2 {
            margin-left: 85px !important;
        }

        h1 {
            font-size: 80px !important;
            margin-left: -68px !important;
        }

        .headlink {
            width: 10px !important;
        }
    </style>
@endif
<style>
    * {
        /*padding: 0px;*/
        margin: 0px;
        box-sizing: border-box;

    }

    .form {
        /* margin-left: -35% !important; */
        width: 235mm;
        margin: auto;
        /*height: 297mm;*/
        color: black;
    }

    .headlink {
        display: flex;
        justify-content: space-between;

    }

    .header h1 {
        transform: rotate(-90deg);
        float: left;
        margin-top: -671px;
        margin-left: -147px;
        font-size: 130px;


    }


    .para {
        margin-left: 37px;
        text-align: justify;
        font-size: larger;
        color: #000000;

    }

    .line {
        border-bottom: 1px solid black;
        width: 80%;
        font-weight: bold;
        margin-top: 15px;

    }

    .info {
        display: flex;
        font-size: larger;
        line-height: 8px
    }

    .paras p {
        padding-left: 10px;
        padding-top: 10px;
    }

    .tables {
        width: 670px;
        margin-top: 15px;
        margin-left: 67px;
        font-size: larger;
        font-weight: bold;

    }

    .line-a {
        display: flex;
        width: 636px;
        justify-content: space-between;
        margin-top: 15px;
    }

    @media print {
        body {
            width: 210mm;
            /*margin-top: -20px;*/
        }

        @page :blank {
            display: none;
        }
    }

    td,
    th {
        padding: 3px;
    }
</style>



@php $isNfc = false;

 $versionCheck = request()->query('versioncheck');

if ($versionCheck || $versionCheck == 0) {
   $versioncount=$versionCheck+1;
} else {
    // version check enabled
}
 @endphp
<div class="page-content read container-fluid quotenew" style="margin-top: 80px;">
    <div class="form">
        <div class="print-container">
            <button class="btn" style="background-color: transparent"></button>
        </div>

        <div class="headlink">
            <img src="{{ asset('./images/newlogo.jpeg') }}"
                style="width: 182px;margin-top: -0px;margin-left: 5px;position: absolute">
            <h2 style="margin-left: 170px"></h2>
            <div>
                <b style="font-size: 20px;margin-left: 36px;font-weight: 600"> Disclaimer:</b>
                <p class="para" style="color: black;font-size: 16px">
                    We want to emphasize that our estimate is comprehensive, encompassing all essential operations
                    and materials in line with industry standards. If you have any queries, please don't hesitate to
                    reach out. The estimate remains valid for 30 days from the specified date, and pricing
                    adjustments may occur after a final artwork inspection. The countdown for delivery initiation
                    starts upon design file approval and payment receipt. We value your business and eagerly
                    anticipate the opportunity to serve you in the future. Feel free to contact us for any further
                    information or clarification you may need.Any additional tariff, duty, and taxes on goods at the
                    time of arrival, if applicable, shall be paid by the receiver/customer.
                </p>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Query No:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p> {{ @$data['ref_no'] }} @if(@$versioncount)    (Version
                            {{ $versioncount }}) @endif
                        </p>
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Customer:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p> {{ @$data['customer_name'] }}
                        </p>
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Job Name::</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p> {{ @$data['job_name'] }}
                            @if (@$isNfc)
                                <span style="color:blue;">(Nfc Embedded)</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">No of Sku's:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p>{{ @$data['no_of_qty'] }}
                        </p>
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">{{ quoteTurnaroundTimeLabel($data['ups_service'] ?? null) }}:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p>{{ $data['time'] }} (*T&C Applies)
                        </p>
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Shipping :</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">

                        @if ($data['ups_service'] == 5 || $data['ups_service'] == 10)
                            @php
                                $shipmentService = \App\UpsShipmentService::find(@$data['ups_service']);
                            @endphp

                            <p>{{ @$shipmentService->service }}</p>
                        @elseif(@$data['shipping'] == 'FREE SHIPPING (Your order is eligible for free shipping)')
                            <p>DAP (Delivered At Place)</p>
                        @else
                            <p>DAP (Delivered At Place)</p>
                        @endif
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Stock:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p> {{ @$data['material'] }}
                        </p>
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px; width: 161px">Finished Size:</p>

                    @php
                        $current = $data['dimension'] ?? [];
                        $previousdimension = $previous['dimension'] ?? [];

                        $count = max(count($current), count($previousdimension));

                    @endphp

                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p>
                            @for ($i = 0; $i < $count; $i++)
                                @php
                                    $curVal = $current[$i] ?? null;
                                    $prevVal = $previousdimension[$i] ?? null;
                                    $style = 'color: black;';
                                    $title = '';

                                    if ($prevVal !== null && $curVal !== null) {
                                        if ($curVal > $prevVal) {
                                            $style = 'color: red;';
                                        } elseif ($curVal < $prevVal) {
                                            $style = 'color: green;';
                                        }
                                        $title = 'Prev: ' . round($prevVal, 4) . ' Inch';
                                    }
                                @endphp

                                <span style="{{ $style }}" title="{{ $title }}">
                                    {{ round($curVal, 4) }} Inch
                                </span>

                                @if ($i < $count - 1)
                                    ×
                                @endif
                            @endfor
                        </p>
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Area:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        @php
                            $areaColor = '';
                            if (isset($previous['area'])) {
                                if ($data['area'] > $previous['area']) {
                                    $areaColor = 'red';
                                } elseif ($data['area'] < $previous['area']) {
                                    $areaColor = 'green';
                                } else {
                                    $areaColor = 'black';
                                }
                            }
                        @endphp
                        <p style="color: {{ $areaColor }};">{{ $data['area'] }}</p>
                    </div>
                </div>

                @php
                    function compareFinishesPlusWise($newString, $oldString)
                    {
                        $newFinishes = array_map('trim', explode('+', $newString));
                        $oldFinishes = array_map('trim', explode('+', $oldString));

                        $common = array_intersect($newFinishes, $oldFinishes);
                        $added = array_diff($newFinishes, $oldFinishes);
                        $removed = array_diff($oldFinishes, $newFinishes);

                        $displayFinishes = [];

                        foreach ($newFinishes as $finish) {
                            if (in_array($finish, $common)) {
                                $displayFinishes[] = "<span style='color:black'>{$finish}</span>";
                            } elseif (in_array($finish, $added)) {
                                $displayFinishes[] = "<span style='color:green'>{$finish}</span>";
                            }
                        }

                        foreach ($removed as $finish) {
                            $displayFinishes[] = "<span style='color:red'>{$finish}</span>";
                        }

                        return implode(' + ', $displayFinishes);
                    }
                @endphp
                <div class="info paras" style="line-height: 20px !important;">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Finishing:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p class="text-uppercase" title="{{ $previous['finishes_all'] }}">
                            {!! compareFinishesPlusWise($data['finishes_all'], $previous['finishes_all']) !!}
                        </p>
                    </div>
                </div>


                <div class="info paras" style="line-height: 20px !important;">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Extra Finishes:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p class="text-uppercase" title="{{ $previous['extra_finishes_all'] }}">
                            {!! compareFinishesPlusWise($data['extra_finishes_all'], $previous['extra_finishes_all']) !!}
                    </div>
                </div>
                <div class="info paras">
                    <p style="margin-top: 16px; margin-left: 22px;width: 161px">Representative:</p>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                        <p> {{ @$data['rep_name'] }}
                        </p>
                    </div>
                </div>
                @php
                    $referralUniPrice = $creditUnitPrice = [
                        ['current' => 0, 'previous' => 0],
                        ['current' => 0, 'previous' => 0],
                        ['current' => 0, 'previous' => 0],
                    ];
                    $calculatedUnitPrices = [
                        ['current' => $data['actual_cost1'], 'previous' => $previous['actual_cost1']],
                        ['current' => $data['actual_cost2'], 'previous' => $previous['actual_cost2']],
                        ['current' => $data['actual_cost3'], 'previous' => $previous['actual_cost3']],
                    ];
                    $suggestedUnitPrice = [
                        ['current' => $data['unit_cost1'], 'previous' => $previous['unit_cost1']],
                        ['current' => $data['unit_cost2'], 'previous' => $previous['unit_cost2']],
                        ['current' => $data['unit_cost3'], 'previous' => $previous['unit_cost3']],
                    ];
                    if (@$data['referral_charge']) {
                        $current = $data['referral_unitprice'];
                        $current = is_array($current) ? $current : [0, 0, 0];
                        $__previous = is_array($previous['referral_unitprice'])
                            ? $previous['referral_unitprice']
                            : [null, null, null];
                        $referralUniPrice = [
                            ['current' => $current[0], 'previous' => $__previous[0]],
                            ['current' => $current[1], 'previous' => $__previous[1]],
                            ['current' => $current[2], 'previous' => $__previous[2]],
                        ];
                    }
                    if (@$data['credit_charge']) {
                        $current = $data['credit_unitprice'];
                        $current = is_array($current) ? $current : [0, 0, 0];
                        $__previous = is_array($previous['credit_unitprice'])
                            ? $previous['credit_unitprice']
                            : [null, null, null];
                        $creditUnitPrice = [
                            ['current' => $current[0], 'previous' => $__previous[0]],
                            ['current' => $current[1], 'previous' => $__previous[1]],
                            ['current' => $current[2], 'previous' => $__previous[2]],
                        ];
                    }

                    if (
                        $data['final_unit_price1'] == 0 &&
                        $data['final_unit_price2'] == 0 &&
                        $data['final_unit_price3'] == 0
                    ) {
                        $finalUnitPrices = $suggestedUnitPrice;
                    } else {
                        $finalUnitPrices = [
                            ['current' => $data['final_unit_price1'], 'previous' => $previous['final_unit_price1']],
                            ['current' => $data['final_unit_price2'], 'previous' => $previous['final_unit_price2']],
                            ['current' => $data['final_unit_price3'], 'previous' => $previous['final_unit_price3']],
                        ];
                    }
                    $totalPriceColumnKey = 'price';

                    if (!($data['final_price1'] == 0 && $data['final_price1'] == 0 && $data['final_price1'] == 0)) {
                        $totalPriceColumnKey = 'final_price';
                    }
                    $estimateTotals = [
                        [
                            'current' => $data[$totalPriceColumnKey . '1'],
                            'previous' => $previous[$totalPriceColumnKey . '1'],
                        ],
                        [
                            'current' => $data[$totalPriceColumnKey . '2'],
                            'previous' => $previous[$totalPriceColumnKey . '2'],
                        ],
                        [
                            'current' => $data[$totalPriceColumnKey . '3'],
                            'previous' => $previous[$totalPriceColumnKey . '3'],
                        ],
                    ];

                    $quantities = [
                        ['current' => array_sum($data['sku_qty1']), 'previous' => array_sum($previous['sku_qty1'])],
                        ['current' => array_sum($data['sku_qty2']), 'previous' => array_sum($previous['sku_qty2'])],
                        ['current' => array_sum($data['sku_qty3']), 'previous' => array_sum($previous['sku_qty3'])],
                    ];
                    if (request()->is('admin/quote-version/*')) {
                        $wps = $data['wps'];
                        $finalCost = [$data['final_price1'], $data['final_price2'], $data['final_price3']];
                        $finalCostPerKg = [];
                        foreach ($finalCost as $keykg => $cost) {
                            $finalCostPerKg[] = !empty($cost) && !empty($wps[$keykg]) ? $cost / $wps[$keykg] : 0;
                        }
                    }

                    //                    ddWithUserId(43,$quantities);
                    $calculationData = [
                        'calculatedUnitPrices' => $calculatedUnitPrices,
                        'suggestedUnitPrice' => $suggestedUnitPrice,
                        'referralUniPrice' => $referralUniPrice,
                        'creditUnitPrice' => $creditUnitPrice,
                        'finalUnitPrices' => $finalUnitPrices,
                        'estimateTotals' => $estimateTotals,
                        'quantities' => $quantities,
                        'is_referral' => @$data['referral_charge'],
                        'is_credit' => @$data['credit_charge'],
                        'selected_tier' => @$data['selected_tier'] ? (!is_array($data['selected_tier']) ? json_decode($data['selected_tier']) : $data['selected_tier']) : [1,2,3]
                    ];
                    // ddWithUserId(43,$calculationData);
                @endphp
                @include('vendor.voyager.query-to-quotation.calculation-table')

                @if (request()->is('admin/quote-version/*'))
                    <div style="margin-left: 66px">
                        @php
                            $versioncheck = request()->query('versioncheck');
                        @endphp
                        <a onclick="showDetails(this)"
                            data-action="{{ url("admin/projects/detail-quote-view-HTML/{$data['query_detail_id']}?version=$versioncheck") }}"
                            class="btn btn-primary btn-sm version-btn " style="margin-right: 0;">
                            <span class="voyager-eye"></span>Audit Quote
                            V{{ $versioncheck + 1 }}
                        </a>
                    </div>
                @endif


            </div>

        </div>
        <div class="header">
            <div>
                <h1>QUOTE</h1>
            </div>
        </div>
        <div>


        </div>
    </div>
</div>
