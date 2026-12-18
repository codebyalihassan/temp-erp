<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quote View</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f8;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            font-size: 13px;
        }
        .quote-box {
            width: 100%;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
            padding: 20px;
            margin: 10px;
        }
        .section-title {
            font-size: 15px;
            font-weight: 600;
            text-align: center;
            margin-bottom: 12px;
            color: #2c3e50;
        }
        .quote-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px dashed #e0e0e0;
        }
        .quote-key {
            color: #666;
        }
        .quote-val {
            font-weight: 600;
            color: #007bff;
            white-space: nowrap;
        }
    </style>
</head>
<body>

<div class="quote-box">
    <div class="section-title">📝 Quote</div>

    <div class="quote-row">
        <span class="quote-key">🛍️ Bag</span>
        <span class="quote-val">{{ $mainData['erp_box_type'] ?? '-' }}</span>
    </div>
    <div class="quote-row">
        <span class="quote-key">🔢 Qty</span>
        <span class="quote-val">{{ number_format($mainData['Order_Quantity'] ?? 0) }}</span>
    </div>
    <div class="quote-row">
        <span class="quote-key">🔢 No of Sku</span>
        <span class="quote-val">{{ number_format($mainData['Number_patterns'] ?? 0) }}</span>
    </div>
    <div class="quote-row">
        <span class="quote-key">🔢 Dimension</span>
        <span class="quote-val">
            W: {{ $mainData['bag_wide'] }} ||
            H: {{ $mainData['bag_long'] }}
            @if(@$mainData['Bottom_exhibition'])
                || G: {{ $mainData['Bottom_exhibition'] }}
            @endif
        </span>
    </div>
    <div class="quote-row">
        <span class="quote-key">🔢 Material</span>
        <span class="quote-val">{{ $mainData['erp_material'] }}</span>
    </div>
    <div class="quote-row">
        <span class="quote-key">🔢 Thickness</span>
        <span class="quote-val">{{ $mainData['z_Layer_thickness'] }}</span>
    </div>

    @if(@$mainData['part_number1'])
        <div class="quote-row">
            <span class="quote-key">💰 Spot Uv</span>
            <span class="quote-val text-success">UV-600</span>
        </div>
    @endif

    @if(@$mainData['zipper'])
        <div class="quote-row">
            <span class="quote-key">💰 Zipper</span>
            <span class="quote-val">{{ $mainData['zipper'] }}</span>
        </div>
    @endif

    <div class="section-title mt-3">💹 Pricing</div>

    @foreach($externalData as $key => $value)
        @if($key == 'Unit Price')
            @php
                $yuanPrice = $value;
                $dollarprice = round($yuanPrice / 6, 3);
                $total_unit_cost = round($dollarprice + $mainData['shipment'],3);
                $total_calculated_cost=round($mainData['Order_Quantity'] * $mainData['calculated'],3);
            @endphp

            <div class="quote-row">
                <span class="quote-key">Product Cost</span>
                <span class="quote-val">
                       ${{ $dollarprice }} / ${{ $dollarprice * $mainData['Order_Quantity'] }}
                </span>
            </div>
            <div class="quote-row">
                <span class="quote-key">Shipment Cost</span>
                <span class="quote-val">
                       ${{ $mainData['shipment'] }} / ${{ $mainData['shipment'] * $mainData['Order_Quantity'] }}
                </span>
            </div>
            <div class="quote-row">
                <span class="quote-key">Total Cost</span>
                <span class="quote-val">
                       ${{ $total_unit_cost }} / ${{ $total_unit_cost * $mainData['Order_Quantity'] }}
                </span>
            </div>
            <div class="quote-row">
                <span class="quote-key">Calculated Price</span>
                <span class="quote-val">${{ $mainData['calculated'] }} / ${{$total_calculated_cost }}</span>
            </div>

        @endif
    @endforeach
</div>

</body>
</html>
