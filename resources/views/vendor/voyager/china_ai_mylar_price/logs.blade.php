<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat Mylar Costs</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f6f0ff; margin: 0; color: #3b0764; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 16px; }
        h1 { font-size: 1.2rem; }
        a { color: #7c3aed; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; }
        th, td { padding: 8px 10px; border-bottom: 1px solid #ede9fe; font-size: 13px; text-align: left; vertical-align: top; }
        th { background: #6b21a8; color: #fff; }
        pre { max-height: 120px; overflow: auto; background: #1e1b4b; color: #e9d5ff; padding: 6px; border-radius: 6px; font-size: 10px; margin: 0; }
        .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pager { margin-top: 12px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>chat_mylar_costs</h1>
    <p><a href="{{ route('china-ai-mylar-price.test') }}">← Test page</a></p>
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Chat ID</th>
            <th>When</th>
            <th>Product / Material</th>
            <th>Qty</th>
            <th>Unit</th>
            <th>Ship</th>
            <th>Final</th>
            <th>Total</th>
            <th>Payload</th>
        </tr>
        </thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td>{{ $log->id }}</td>
                <td>{{ $log->chat_id }}</td>
                <td>{{ $log->created_at }}</td>
                <td>
                    {{ optional($log->product)->img_name ?? $log->product_id }}<br>
                    <small>{{ optional($log->material)->product_name ?? $log->material_id }}</small>
                </td>
                <td class="num">{{ $log->qty }} × {{ $log->no_of_sku }}</td>
                <td class="num">{{ $log->unit_cost }}</td>
                <td class="num">{{ $log->shipment_cost }}</td>
                <td class="num"><strong>{{ $log->final_unit_cost }}</strong></td>
                <td class="num">{{ $log->total_price }}</td>
                <td>
                    <pre>{{ json_encode($log->ai_payload ?: $log->request_payload, JSON_PRETTY_PRINT) }}</pre>
                </td>
            </tr>
        @empty
            <tr><td colspan="10">No rows yet. Run a price on the test page.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pager">{{ $logs->links() }}</div>
</div>
</body>
</html>
