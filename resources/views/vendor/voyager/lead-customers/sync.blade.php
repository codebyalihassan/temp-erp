@extends('voyager::master')

@section('css')
    <style>
        .sync-log-box {
            background: #111;
            color: #d6f5d6;
            font-family: Consolas, Monaco, monospace;
            font-size: 13px;
            padding: 14px 16px;
            border-radius: 6px;
            max-height: 420px;
            overflow-y: auto;
            white-space: pre-wrap;
        }
        .sync-log-box .time { color: #8ecae6; }
        .sync-stat { margin-right: 18px; }
        .countdown { font-size: 22px; font-weight: 700; color: #0b74b8; }
    </style>
@stop

@section('page_header')
    <div class="container-fluid">
        <p class="page-title"><i class="voyager-refresh"></i> CRM Match Sync</p>
        <p class="text-muted" style="margin-top:-6px;">One batch (200) per hit. Then wait 1 minute and hit again. E-comm users skipped.</p>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <p>
                    <span class="sync-stat"><strong>Batch:</strong> {{ $batchNo }}</span>
                    <span class="sync-stat"><strong>Processed:</strong> {{ $totalProcessed }}</span>
                    <span class="sync-stat"><strong>Tagged:</strong> {{ $totalSaved }}</span>
                    <span class="sync-stat"><strong>Remaining:</strong> {{ $remaining }}</span>
                </p>

                @if ($error)
                    <div class="alert alert-danger">{{ $error }}</div>
                @elseif ($done)
                    <div class="alert alert-success">Sync complete. No pending customers.</div>
                @elseif ($autoReload)
                    <div class="alert alert-info">
                        Batch saved. Next API hit in <span class="countdown" id="countdown">{{ $waitSeconds }}</span> seconds.
                    </div>
                @endif

                <p>
                    <a href="{{ route('admin.lead-customers.index') }}" class="btn btn-primary">Hit now</a>
                    <a href="{{ route('admin.lead-customers.index', ['resync' => 1]) }}" class="btn btn-warning">Re-sync from start</a>
                    <a href="{{ route('admin.lead-customers.index', ['reset' => 1]) }}" class="btn btn-default">Reset logs</a>
                    <a href="{{ route('admin.lead-customers.matches') }}" class="btn btn-success">Open matches list</a>
                    <a href="{{ route('admin.lead-customers.exhibitions') }}" class="btn btn-info">Exhibition report</a>
                </p>

                <h4>Logs</h4>
                <div class="sync-log-box" id="sync-logs">
@forelse ($logs as $log)
<span class="time">[{{ $log['time'] }}]</span> {{ $log['message'] }}

@empty
No logs yet.
@endforelse
                </div>

                @if (!empty($savedThisBatch))
                    <h4 style="margin-top:18px;">This batch tagged ({{ count($savedThisBatch) }})</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Customer ID</th>
                                    <th>Match Count</th>
                                    <th>Tags</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($savedThisBatch as $row)
                                    <tr>
                                        <td>{{ $row['customer_id'] }}</td>
                                        <td>{{ $row['crm_match_count'] }}</td>
                                        <td>{{ count($row['tags']) ? implode(', ', $row['tags']) : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@stop

@section('javascript')
    @parent
    @if ($autoReload)
    <script>
        (function () {
            var seconds = {{ (int) $waitSeconds }};
            var el = document.getElementById('countdown');
            var timer = setInterval(function () {
                seconds--;
                if (el) el.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(timer);
                    window.location.href = @json(route('admin.lead-customers.index'));
                }
            }, 1000);
            var box = document.getElementById('sync-logs');
            if (box) box.scrollTop = box.scrollHeight;
        })();
    </script>
    @endif
@stop
