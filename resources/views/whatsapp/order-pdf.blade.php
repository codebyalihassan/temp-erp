<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 10px; }
        p { margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <h1>Order {{ $order->order_ref }}</h1>
    <p><strong>Customer:</strong> {{ $customerName }}</p>
    <p><strong>Date:</strong> {{ $order->job_date }}</p>
    <p><strong>Status:</strong> {{ $status }}</p>
    @if (!empty($shipStatus))
        <p><strong>Shipment:</strong> {{ $shipStatus }}</p>
    @endif
    <table>
        <thead>
            <tr>
                <th>Job</th>
                <th>Qty</th>
                <th>Price</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lines as $line)
                <tr>
                    <td>{{ $line['name'] }}</td>
                    <td>{{ $line['qty'] }}</td>
                    <td>{{ $line['price'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">No job lines.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
