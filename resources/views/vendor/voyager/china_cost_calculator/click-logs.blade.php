@extends('voyager::master')

@section('page_header')
    <h1 class="page-title">China Cost Calculator Logs</h1>
@stop

@section('css')
    <style>
        .ccc-log-filter {
            background: linear-gradient(180deg, #fff7ed 0%, #fff 100%);
            border: 1px solid #fed7aa;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 14px;
        }
        .ccc-top-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
        .ccc-top-actions .btn { border-radius: 8px; font-weight: 600; }
        .ccc-badge {
            display: inline-block; padding: 2px 8px; border-radius: 999px;
            font-size: 11px; font-weight: 700; color: #fff;
        }
        .ccc-badge-calculate { background: #0ea5e9; }
        .ccc-badge-share { background: #16a34a; }
        .ccc-badge-copy { background: #ca8a04; }
        .ccc-meta-pre {
            max-height: 160px; overflow: auto; font-size: 11px;
            background: #f8fafc; border-radius: 6px; padding: 6px; margin: 0;
        }
    </style>
@endsection

@section('content')
    <div class="ccc-top-actions">
        <a href="{{ route('china-cost-calculator.index') }}" class="btn btn-danger">Open Calculator</a>
        <a href="{{ route('china-cost-calculator.click-logs') }}" class="btn btn-default">Refresh</a>
    </div>

    <div class="ccc-log-filter">
        <form method="GET" action="{{ route('china-cost-calculator.click-logs') }}" class="row">
            <div class="col-md-2 form-group">
                <label>Log ID</label>
                <input type="number" name="id" class="form-control" value="{{ request('id') }}">
            </div>
            <div class="col-md-2 form-group">
                <label>User ID</label>
                <input type="number" name="user_id" class="form-control" value="{{ request('user_id') }}">
            </div>
            <div class="col-md-2 form-group">
                <label>Action</label>
                <select name="action" class="form-control">
                    <option value="">All</option>
                    @foreach(['calculate', 'share', 'copy'] as $action)
                        <option value="{{ $action }}" @if(request('action') === $action) selected @endif>{{ ucfirst($action) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group">
                <label>From</label>
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2 form-group">
                <label>To</label>
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-2 form-group" style="padding-top: 24px;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('china-cost-calculator.click-logs') }}" class="btn btn-default">Clear</a>
            </div>
        </form>
    </div>

    <div class="panel panel-bordered">
        <div class="panel-body" style="overflow-x:auto;">
            <table class="table table-hover table-striped">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>When</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Product</th>
                    <th>Material</th>
                    <th>Qty</th>
                    <th>Unit</th>
                    <th>Total</th>
                    <th>Message</th>
                </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->id }}</td>
                        <td>{{ optional($log->created_at)->format('Y-m-d H:i') }}</td>
                        <td>{{ optional($log->user)->name ?? ('#' . $log->user_id) }}</td>
                        <td>
                            <span class="ccc-badge ccc-badge-{{ $log->action }}">{{ $log->action }}</span>
                        </td>
                        <td>{{ optional($log->product)->img_name ?? $log->product_id }}</td>
                        <td>{{ optional($log->material)->product_name ?? $log->material_id }}</td>
                        <td>{{ $log->qty !== null ? number_format($log->qty, 0) : '—' }}</td>
                        <td>{{ $log->unit_cost !== null ? number_format($log->unit_cost, 4) : '—' }}</td>
                        <td>{{ $log->total_price !== null ? number_format($log->total_price, 2) : '—' }}</td>
                        <td style="max-width:280px;white-space:pre-wrap;font-size:12px;">{{ \Illuminate\Support\Str::limit($log->share_message, 180) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">No logs yet.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
            {{ $logs->links() }}
        </div>
    </div>
@endsection
