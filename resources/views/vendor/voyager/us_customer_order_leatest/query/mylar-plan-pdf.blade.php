<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <style>
        @page {
            margin: 12mm 10mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #000;
            margin: 0;
            padding: 0;
        }

        h1 {
            font-size: 16px;
            text-align: center;
            margin: 8px 0;
        }

        h3 {
            font-size: 13px;
            text-align: center;
            margin: 0;
            padding: 6px;
            border: 1px solid #000;
            background: #f2f2f2;
        }

        h4 {
            font-size: 11px;
            margin: 0;
            padding: 5px 8px;
            border: 1px solid #000;
            border-bottom: none;
            background: #fff;
        }

        .header {
            width: 100%;
            border-bottom: 1px solid #000;
            margin-bottom: 8px;
            padding-bottom: 4px;
        }

        .header td {
            border: none;
            padding: 2px 0;
            vertical-align: middle;
        }

        .header .brand {
            font-size: 14px;
            font-weight: bold;
        }

        .header .ref {
            text-align: center;
        }

        .header .date {
            text-align: right;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.data th,
        table.data td {
            border: 1px solid #000;
            padding: 3px 5px;
            font-size: 9px;
            vertical-align: top;
            word-wrap: break-word;
        }

        table.data th {
            text-align: left;
            background: #fafafa;
            font-weight: bold;
        }

        table.roll-data th {
            width: 45%;
        }

        table.skus th,
        table.skus td {
            text-align: center;
        }

        table.skus th.col-name,
        table.skus td.col-name {
            width: 58%;
            text-align: left;
        }

        table.skus th.col-ups,
        table.skus td.col-ups {
            width: 12%;
        }

        table.skus th.col-req,
        table.skus td.col-req {
            width: 15%;
        }

        table.skus th.col-out,
        table.skus td.col-out {
            width: 15%;
        }

        .two-col {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .two-col td.col-roll,
        .two-col td.col-skus {
            border: none;
            padding: 0;
            vertical-align: top;
        }

        .two-col td.col-roll {
            width: 35%;
            padding-right: 8px;
        }

        .two-col td.col-skus {
            width: 65%;
        }

        .two-col h4 {
            margin: 0;
            padding: 5px 8px;
            height: auto;
            line-height: normal;
        }

        .dieline {
            text-align: center;
            margin: 10px 0 6px;
        }

        .dieline img {
            max-width: 520px;
            max-height: 280px;
            width: auto;
            height: auto;
        }

        .section {
            page-break-after: always;
        }

        .section:last-of-type {
            page-break-after: auto;
        }

        .summary-wrap {
            width: 70%;
            margin: 0 auto;
        }

        .summary-wrap table th,
        .summary-wrap table td {
            font-size: 9px;
            padding: 4px 6px;
        }

        .summary-wrap table th {
            width: auto;
            text-align: center;
        }

        .num {
            text-align: right;
        }
    </style>
</head>
<body>
@php
    $tierIndex = max(0, (int) $plan->tier - 1);
    $machineName = optional($plan->machine_name)->name;
    $summary = $pricingData[$plan->query_detail_id][$machineName]['summary'][$tierIndex] ?? [];
    $data = $pricingData[$plan->query_detail_id][$machineName] ?? [];

    $fmt = function ($value, $decimals = 3) {
        if ($value === null || $value === '') {
            return '';
        }
        $raw = is_string($value) ? trim($value) : $value;
        $prefix = '';
        if (is_string($raw) && isset($raw[0]) && $raw[0] === '$') {
            $prefix = '$';
            $raw = substr($raw, 1);
        }
        if (!is_numeric($raw)) {
            return $value;
        }
        $formatted = number_format((float) $raw, $decimals, '.', '');
        if ($decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $prefix . $formatted;
    };
@endphp

@foreach($plan->layouts as $key => $layout)
    <div class="section">
        <table class="header">
            <tr>
                <td class="brand" width="30%">Print247</td>
                <td class="ref" width="40%">{{ $plan->plan_ref }}</td>
                <td class="date" width="30%">{{ date('F j, Y', strtotime($layout->created_at)) }}</td>
            </tr>
        </table>

        <h1>Form {{ $key + 1 }}</h1>

        <table class="two-col" width="100%" cellspacing="0" cellpadding="0">
            <tr>
                <td class="col-roll" width="35%" valign="top">
                    <h4>Roll</h4>
                    <table class="data roll-data">
                        <tr>
                            <th>No of Ups</th>
                            <td>{{ $plan->total_ups_on_roll }}</td>
                        </tr>
                        <tr>
                            <th>Shape</th>
                            <td>{{ optional(optional($plan->details)->usOrderdelImg)->img_name }}</td>
                        </tr>
                        <tr>
                            <th>Size</th>
                            <td>{{ $plan->width }} mm X {{ $plan->lenght }} mm</td>
                        </tr>
                        <tr>
                            <th>Roll Width</th>
                            <td>{{ $plan->size_used }} mm</td>
                        </tr>
                        <tr>
                            <th>Press</th>
                            <td>{{ $machineName }}</td>
                        </tr>
                        <tr>
                            <th>Running Meter</th>
                            <td>{{ round($layout->running_meter) }} Meter</td>
                        </tr>
                        <tr>
                            <th>Waste</th>
                            <td>{{ $layout->waste }} Meter</td>
                        </tr>
                        <tr>
                            <th>Total Running Meter</th>
                            <td>{{ $layout->total_running_meter }}</td>
                        </tr>
                        <tr>
                            <th>Total Sqm</th>
                            <td>{{ $layout->sqm }}</td>
                        </tr>
                        <tr>
                            <th>Ups Per Click</th>
                            <td>{{ $layout->total_ups_on_click }}</td>
                        </tr>
                        <tr>
                            <th>Total Click</th>
                            <td>{{ $layout->click }}</td>
                        </tr>
                        <tr>
                            <th>Total Quantity</th>
                            <td>{{ $layout->impression * $plan->total_ups_on_roll }}</td>
                        </tr>
                        <tr>
                            <th>Total Impression</th>
                            <td>{{ $layout->impression }}</td>
                        </tr>
                    </table>
                </td>
                <td class="col-skus" width="65%" valign="top">
                    <h4>Skus</h4>
                    <table class="data skus" width="100%">
                        <tr>
                            <th class="col-name">Name</th>
                            <th class="col-ups">Ups</th>
                            <th class="col-req">Required Qty</th>
                            <th class="col-out">Output Qty</th>
                        </tr>
                        @foreach($layout->layout_details as $layoutDetail)
                            <tr>
                                <td class="col-name">{{ $layoutDetail->sku_name }}</td>
                                <td class="col-ups">{{ $layout->no_of_ups }}</td>
                                <td class="col-req">{{ $layoutDetail->qty }}</td>
                                <td class="col-out">{{ $layout->impression * $layout->no_of_ups }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        </table>

        @php
            $detail = $plan->details;
            $dimensionsArr = [];
            foreach (($detail->dimensions_as_array ?? []) as $dimension) {
                $dimensionsArr[$dimension['name']] = $dimension['inch'];
            }

            $w = ($dimensionsArr['W'] ?? ($dimensionsArr['w'] ?? 0)) * 25.4;
            $h = ($dimensionsArr['H'] ?? ($dimensionsArr['h'] ?? 0)) * 25.4;
            $g = ($dimensionsArr['G'] ?? ($dimensionsArr['g'] ?? 0)) * 25.4;
            $ups = $plan->total_ups_on_roll;
            $sizeUsed = $plan->size_used;
            $length = $plan->width_with_gripper;
            $width = $plan->impression_size;

            if ((int) optional($detail)->image === 51) {
                $w = $w / 2;
                $url = "https://mylar-dieline-api.vercel.app/api/data?x=$w&y=$h&ups=$ups&z=$g&canvas_size=$sizeUsed&imp_length=$length&imp_width=$width";
            } else {
                $url = "https://mylar-dieline-api.vercel.app/api/data?x=$h&y=$w&ups=$ups&z=$g&canvas_size=$sizeUsed&imp_length=$length&imp_width=$width";
            }

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            $response = curl_exec($ch);
            curl_close($ch);
        @endphp

        @if(!empty($response) && strpos((string) $response, 'data:image') === 0)
            <div class="dieline">
                <img src="{{ $response }}" alt="Dieline">
            </div>
        @endif
    </div>
@endforeach

@if(empty($hidePricing))
<div class="summary-wrap">
    <h3>SUMMARY</h3>
    <table class="data">
        <tr>
            <th style="width:28%;">Narration</th>
            <th style="width:18%;">QTY</th>
            <th style="width:18%;">Unit</th>
            <th style="width:18%;">Cost</th>
            <th style="width:18%;">Total Price</th>
        </tr>
        @foreach($summary as $singlesummary)
            <tr>
                <td>{{ $singlesummary['narration'] ?? '' }}</td>
                <td class="num">{{ $fmt($singlesummary['qty'] ?? '') }}</td>
                <td class="num">{{ $fmt($singlesummary['unit'] ?? '') }}</td>
                <td class="num">{{ $fmt($singlesummary['cost'] ?? '', !empty($roundPlanMoney) ? 2 : 3) }}</td>
                <td class="num">{{ $fmt($singlesummary['total_price'] ?? '', !empty($roundPlanMoney) ? 0 : 3) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="4">Product Cost</td>
            <td class="num">{{ $fmt($data['product_cost'][$tierIndex] ?? '', !empty($roundPlanMoney) ? 0 : 3) }}</td>
        </tr>
        <tr>
            <td colspan="4">Shipment Cost</td>
            <td class="num">{{ $fmt($data['shipment_cost'][$tierIndex] ?? '', !empty($roundPlanMoney) ? 0 : 3) }}</td>
        </tr>
        <tr>
            <td colspan="4"><strong>Final Total</strong></td>
            <td class="num"><strong>{{ $fmt($data['final_cost'][$tierIndex] ?? '', !empty($roundPlanMoney) ? 0 : 3) }}</strong></td>
        </tr>
    </table>
</div>
@endif
</body>
</html>
