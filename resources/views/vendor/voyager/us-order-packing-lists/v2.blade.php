@php
    $forPdf = $forPdf ?? false;
    $company_id = @$packing_list->customer->company_id ?? 1;
    $company = \App\Models\BusinessCompany::find($company_id);
    $logoImagePath = $company && $company->logo ? Storage::disk('public')->url($company->logo) : asset('images/print247_quote_logo.png');
    $shipTo = $packing_list->customer_ship_to ?: $packing_list->customer;
    $num = function ($n) {
        return number_format((float) $n, 0, '.', '');
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $packing_list->packing_ref }} - Packing List</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; background: {{ $forPdf ? '#fff' : '#d9e1e6' }}; color: #000; font-family: Helvetica, Arial, sans-serif; font-size: 12px; }
        .toolbar { background: #222; padding: 8px 16px; }
        .toolbar a, .toolbar button { display: inline-block; background: #fff; color: #222; border: 0; border-radius: 4px; padding: 6px 12px; font-weight: 700; font-size: 12px; cursor: pointer; text-decoration: none; margin-right: 6px; font-family: Arial, Helvetica, sans-serif; }
        @if($forPdf)
        .page { width: auto; margin: 0; background: #fff; padding: 36px 40px 30px; }
        @else
        .page { width: 794px; max-width: 100%; min-height: 1123px; margin: 16px auto; background: #fff; padding: 40px 48px 30px; }
        @endif
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }
        .logo img { max-width: 200px; max-height: 64px; }
        h1 { margin: 0; font-size: 24px; font-weight: bold; text-align: right; }
        hr { border: 0; border-top: 1px solid #000; margin: 10px 0 14px; }
        .lbl { font-weight: bold; font-size: 11px; margin: 0 0 4px; }
        .name { font-weight: bold; font-size: 13px; margin: 0 0 4px; }
        ul.addr { list-style: none; margin: 0; padding: 0; font-size: 12px; line-height: 1.45; }
        .right { text-align: right; }
        .right .val { font-weight: bold; font-size: 14px; margin: 0 0 10px; }
        .trk { margin: 0; padding-left: 16px; font-size: 11px; }
        .trk a { color: #000; text-decoration: none; }
        table.items { margin-top: 18px; border: 1px solid #cfcfcf; }
        table.items th { background: #e9e9e9; text-align: left; font-size: 11px; font-weight: bold; padding: 6px 6px; border: 1px solid #cfcfcf; }
        table.items td { padding: 6px; border: 1px solid #cfcfcf; font-size: 11.5px; }
        table.items ul { list-style: disc; margin: 0; padding-left: 12px; }
        table.items li { margin: 0 0 2px; white-space: nowrap; }
        table.items td.sku-no { white-space: nowrap; }
        .sec-title { font-weight: bold; font-size: 14px; margin: 22px 0 6px; }
        .sum-order { font-weight: bold; margin: 0 0 4px; }
        ol.sum { margin: 0 0 12px; padding-left: 18px; line-height: 1.5; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .page { margin: 0; width: auto; min-height: 0; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
@if(!$forPdf)
<div class="toolbar">
    <a href="{{ url('admin/us-order-packing-lists/'.$packing_list->id) }}">Back</a>
    <button type="button" onclick="window.print()">Print</button>
    <a href="{{ url('admin/us-order-packing-lists/'.$packing_list->id.'/v2/pdf') }}" target="_blank">Download PDF</a>
</div>
@endif
<div class="page">
    <table>
        <tr>
            <td class="logo" style="width:50%"><img src="{{ $logoImagePath }}" alt="Logo"></td>
            <td style="width:50%"><h1>Packing List</h1></td>
        </tr>
    </table>
    <hr>

    <table>
        <tr>
            <td style="width:42%">
                <div class="lbl">Ship To:</div>
                <div class="name">{{ $shipTo->company_name }}</div>
                <ul class="addr">
                    <li>{{ $shipTo->name }}</li>
                    <li>{{ $shipTo->address }}</li>
                    <li>{{ $shipTo->city }} {{ $shipTo->state }} {{ $shipTo->zipcode }}</li>
                    <li>{{ $shipTo->phone_no }}</li>
                </ul>
            </td>
            <td style="width:30%">
                <div class="lbl">Tracking ID:</div>
                @if(count($trackings) > 0)
                <ol class="trk">
                    @foreach($trackings as $tracking)
                        @php
                            $trackingNumber = str_replace(' ', '', $tracking);
                            $trackingLink = function_exists('trackCarrierUrl') ? trackCarrierUrl($trackingNumber) : '#';
                        @endphp
                        <li><a href="{{ $trackingLink }}">{{ $trackingNumber }}</a></li>
                    @endforeach
                </ol>
                @endif
            </td>
            <td class="right" style="width:28%">
                <div class="lbl">Packing List#:</div>
                <div class="val">{{ $packing_list->packing_ref }}</div>
                <div class="lbl">Date:</div>
                <div class="val">{{ $packing_list->date ? date('m-d-Y', strtotime($packing_list->date)) : '' }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
        <tr>
            <th style="width:22%">Sku #</th>
            <th>Sku Name</th>
            <th style="width:8%">No of Box</th>
            <th style="width:12%">Qty per Box</th>
            <th style="width:10%">Total Qty</th>
        </tr>
        </thead>
        <tbody>
        @foreach($cartonRows as $row)
        <tr>
            <td class="sku-no">
                @if(count($row['skus']) === 1)
                    {{ $row['skus'][0]['sku_no'] }}
                @else
                    <ul>
                        @foreach($row['skus'] as $sku)
                            <li>{{ $sku['sku_no'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </td>
            <td>
                @if(count($row['skus']) === 1)
                    {{ $row['skus'][0]['name'] }}
                @else
                    <ul>
                        @foreach($row['skus'] as $sku)
                            <li>{{ $sku['name'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </td>
            <td><b>{{ $row['no_of_ctn'] }}</b></td>
            <td>
                @if(count($row['skus']) === 1)
                    {{ $num($row['skus'][0]['qty']) }}
                @else
                    <ul>
                        @foreach($row['skus'] as $sku)
                            <li>{{ $num($sku['qty']) }}</li>
                        @endforeach
                    </ul>
                @endif
            </td>
            <td>{{ $num(array_sum(array_column($row['skus'], 'total_qty'))) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>

    @if(count($summary) > 0)
    <div class="sec-title">Summary:</div>
    @foreach($summary as $orderRef => $orderDetail)
        <div class="sum-order">Order No: {{ $orderRef }}</div>
        <ol class="sum">
            @foreach($orderDetail['skus'] as $sku)
                <li>{{ $sku['sku_id'] }} || {{ $sku['name'] }} || {{ $num($sku['qty']) }}</li>
            @endforeach
        </ol>
    @endforeach
    @endif

    <hr style="margin-top:24px">
</div>
</body>
</html>
