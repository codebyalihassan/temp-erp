<!DOCTYPE html>
<html>
<head>
    <title>Blister Double Tap Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 20px;
        }
        h1 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .generated-date {
            font-size: 10px;
            margin-bottom: 20px;
        }
        .month-section {
            margin-bottom: 30px;
            page-break-inside: avoid;
        }
        .month-header {
            background-color: #007CBA;
            color: white;
            font-weight: bold;
            font-size: 14px;
            padding: 10px;
            margin-bottom: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        thead th {
            background-color: #F0F0F0;
            font-weight: bold;
            padding: 8px;
            text-align: center;
            border: 1px solid #000;
        }
        tbody td {
            padding: 8px;
            border: 1px solid #000;
        }
        .size-col {
            text-align: left;
        }
        .orders-col {
            text-align: right;
        }
        .qty-col {
            text-align: right;
            font-weight: bold;
        }
        .total-row {
            background-color: #E8F4F8;
            font-weight: bold;
        }
        .total-row td {
            padding: 8px;
            border: 1px solid #000;
        }
        .total-row .size-col {
            text-align: left;
        }
        .total-row .orders-col,
        .total-row .qty-col {
            text-align: right;
        }
    </style>
</head>
<body>
    <h1>Blister Double Tap Report</h1>
    <div class="generated-date">Generated on: {{ date('Y-m-d H:i:s') }}</div>

    @if(empty($reportData))
        <p>No data found for Blister Double Tap Report.</p>
    @else
        @foreach($reportData as $month => $sizes)
            @php
                $monthFormatted = date('F Y', strtotime($month . '-01'));
                $monthTotal = 0;
                $monthOrderCount = 0;
                $sortedSizes = collect($sizes)->sortKeys();
            @endphp

            <div class="month-section">
                <div class="month-header">{{ $monthFormatted }}</div>
                <table>
                    <thead>
                        <tr>
                            <th>Size</th>
                            <th>No. of Orders</th>
                            <th>Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sortedSizes as $size => $data)
                            @php
                                $qty = $data['total'] ?? 0;
                                $orderCount = $data['count'] ?? 0;
                                $monthTotal += $qty;
                                $monthOrderCount += $orderCount;
                            @endphp
                            <tr>
                                <td class="size-col">{{ $size }}</td>
                                <td class="orders-col">{{ number_format($orderCount) }}</td>
                                <td class="qty-col">{{ number_format($qty) }}</td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td class="size-col">Total</td>
                            <td class="orders-col">{{ number_format($monthOrderCount) }}</td>
                            <td class="qty-col">{{ number_format($monthTotal) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif
</body>
</html>
