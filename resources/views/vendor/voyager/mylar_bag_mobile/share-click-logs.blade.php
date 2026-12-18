@extends('voyager::master')

@section('css')
    <style>
        .side-menu,
        .side-menu-container,
        nav.navbar.navbar-default.navbar-fixed-top {
            display: none !important;
        }
        .app-container .content-container,
        .app-container.expanded .content-container {
            margin-left: 0 !important;
            width: 100% !important;
            padding-top: 4px !important;
        }
        .container-fluid {
            padding-left: 6px !important;
            padding-right: 6px !important;
        }
        .page-content.browse.container-fluid {
            margin-top: 0 !important;
            padding-top: 0 !important;
        }
        .page-content .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .page-content .row > [class*='col-'] {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        .panel {
            margin-bottom: 8px !important;
        }
        .panel-body {
            padding: 8px !important;
        }
        /* Hide Voyager history/revision controls only on this page */
        .page-header a[href*="history"],
        .page-header a[href*="revision"],
        .page-header .btn-warning,
        .page-header .history,
        .page-header .history-btn {
            display: none !important;
        }
        .mylar-log-card { border-radius: 12px; overflow: hidden; }
        .mylar-top-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }
        .mylar-top-actions .btn {
            border-radius: 8px;
            font-weight: 600;
        }
        .mylar-filter-wrap {
            background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
            border: 1px solid #e8eef6;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 14px;
        }
        .mylar-filter-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .mylar-filter-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 2px;
        }
        .mylar-log-filter .form-group { margin-bottom: 10px; }
        .mylar-log-filter label { font-size: 12px; font-weight: 600; color: #52606d; margin-bottom: 4px; }
        .mylar-log-filter .btn { margin-right: 6px; margin-bottom: 6px; }
        .mylar-log-filter input[type="date"]::-webkit-clear-button,
        .mylar-log-filter input[type="date"]::-webkit-inner-spin-button,
        .mylar-log-filter input[type="number"]::-webkit-clear-button {
            display: none;
            -webkit-appearance: none;
        }
        .mylar-log-card .close,
        .mylar-log-card button.close {
            display: none !important;
        }
        .mylar-log-table thead th { white-space: nowrap; font-size: 12px; text-transform: uppercase; letter-spacing: 0.02em; }
        .mylar-log-table tbody td { vertical-align: top; font-size: 13px; }
        .mylar-log-meta { color: #7a8793; font-size: 12px; }
        .mylar-log-pre {
            white-space: pre-wrap;
            margin-top: 8px;
            max-height: 220px;
            overflow: auto;
            background: #f8fafc;
            border: 1px solid #e6edf2;
            border-radius: 6px;
            padding: 10px;
            font-size: 12px;
            line-height: 1.45;
        }
        .mylar-chip {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .mylar-chip-china { background: #fff4d6; color: #8a6d1d; }
        .mylar-chip-usa { background: #e8f1ff; color: #1f4f93; }
        .mylar-chip-na { background: #f1f3f5; color: #6b7280; }
        .mylar-log-open-btn { white-space: nowrap; }
        .mylar-mobile-list { display: none; }
        .mylar-mobile-item {
            border: 1px solid #e7ebf3;
            border-radius: 12px;
            background: #fff;
            padding: 12px;
            margin-bottom: 11px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
        }
        .mylar-mobile-item summary {
            list-style: none;
            cursor: pointer;
            outline: none;
        }
        .mylar-mobile-item summary::-webkit-details-marker { display: none; }
        .mylar-mobile-item summary::after {
            content: '+';
            font-size: 18px;
            font-weight: 700;
            color: #2563eb;
            line-height: 1;
        }
        .mylar-mobile-item[open] summary::after { content: '-'; }
        .mylar-mobile-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }
        .mylar-mobile-item:not([open]) .mylar-mobile-head { margin-bottom: 0; }
        .mylar-mobile-id { font-weight: 700; font-size: 13px; color: #1f2937; }
        .mylar-mobile-sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .mylar-mobile-body { margin-top: 8px; }
        .mylar-mobile-details {
            margin-bottom: 8px;
            border: 1px solid #edf1f7;
            border-radius: 9px;
            background: #fbfdff;
            overflow: hidden;
        }
        .mylar-mobile-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 7px 8px;
            border-bottom: 1px solid #edf1f7;
        }
        .mylar-mobile-detail-row:last-child { border-bottom: 0; }
        .mylar-mobile-detail-row .k {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
            flex: 0 0 auto;
        }
        .mylar-mobile-detail-row .v {
            font-size: 12px;
            color: #111827;
            font-weight: 600;
            text-align: right;
            word-break: break-word;
            flex: 1;
        }
        .mylar-mobile-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 2px; }
        .mylar-mobile-actions .btn {
            border-radius: 8px;
            font-weight: 600;
            min-width: 110px;
        }
        .mylar-mobile-message summary {
            cursor: pointer;
            color: #2563eb;
            font-weight: 600;
        }
        .mylar-mobile-message summary:focus { outline: none; }
        .mylar-mobile-sticky-actions { display: none; }
        @media (max-width: 767px) {
            .mylar-log-table-wrap { display: none; }
            .mylar-mobile-list { display: block; }
            .mylar-log-filter .form-group { margin-bottom: 8px; }
            .mylar-top-actions .btn { width: 100%; }
            .mylar-filter-wrap { padding: 6px; margin-bottom: 8px; }
            .mylar-filter-title { margin-bottom: 8px; }
            .page-content { padding: 0 0 70px 0 !important; }
            .page-header .container-fluid { padding-top: 0 !important; padding-bottom: 0 !important; }
            .page-header .row { margin: 0 !important; }
            .page-header .col-md-8,
            .page-header .col-md-4 {
                padding: 0 !important;
            }
            .page-title { margin: 4px 0 6px !important; font-size: 18px !important; }
            .mylar-mobile-sticky-actions {
                display: flex;
                gap: 8px;
                position: fixed;
                left: 6px;
                right: 6px;
                bottom: 6px;
                z-index: 1000;
                background: rgba(255, 255, 255, 0.96);
                border: 1px solid #e5e7eb;
                border-radius: 10px;
                padding: 6px;
                box-shadow: 0 6px 18px rgba(15, 23, 42, 0.15);
            }
            .mylar-mobile-sticky-actions .btn {
                flex: 1;
                border-radius: 8px;
                font-weight: 600;
            }
        }
        .close-btn{
            display: none !important;
        }
        .history-header{
            display: none !important;
        }
    </style>
@stop

@section('javascript')
<script>
    (function () {
        var form = document.querySelector('.mylar-log-filter');
        if (!form) return;

        // Mobile-safe fallback: always build query string manually.
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var action = form.getAttribute('action') || window.location.pathname;
            var fd = new FormData(form);
            var params = new URLSearchParams();
            fd.forEach(function (value, key) {
                if (value !== null && value !== undefined && String(value).trim() !== '') {
                    params.append(key, String(value).trim());
                }
            });
            var target = params.toString() ? (action + '?' + params.toString()) : action;
            window.location.href = target;
        });
    })();
</script>
@stop

@section('page_header')

@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered mylar-log-card" style="margin-top:-50px;">
                    <div class="panel-body">

                        <div class="mylar-filter-wrap">
                            <div class="mylar-filter-title">Filter by Log ID</div>
                            <form method="GET" action="{{ route('mylar-bag-mobile.share-click-logs') }}" class="row mylar-log-filter" style="margin-bottom: 0;">
                                <div style="display: flex">
                                <div class="col-md-4 col-sm-6 col-xs-12 form-group">
                                    <label>Log ID</label>
                                    <input type="number" name="id" class="form-control input-sm" value="{{ request('id') }}" placeholder="e.g. 25">
                                </div>
                                <div class="col-md-4 col-sm-6 col-xs-12 form-group" style="padding-top: 22px;">
                                    <div class="mylar-filter-toolbar">
                                        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                                    </div>
                                </div>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive mylar-log-table-wrap">
                            <table class="table table-hover table-striped mylar-log-table">
                                <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>ID</th>
                                    <th>Query</th>
                                    <th>Detail</th>
                                    <th>User</th>
                                    <th>Region</th>
                                    <th>Qty</th>
                                    <th>Unit Cost</th>
                                    <th>Total Price</th>
                                    <th>Phone</th>
                                    <th>Created At</th>
                                    <th>Message</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td>
                                            <a class="btn btn-success btn-xs mylar-log-open-btn"
                                               href="{{ route('mylar-bag-mobile.index', ['id' => $log->query_id, 'log_id' => $log->id, 'detail_id' => $log->detail_id]) }}">
                                                Open
                                            </a>
                                        </td>
                                        <td>{{ $log->id }}</td>
                                        <td>
                                            {{ $log->query_id }}
                                            @if(optional($log->order)->order_ref)
                                                <div class="mylar-log-meta">{{ $log->order->order_ref }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $log->detail_id }}</td>
                                        <td>
                                            {{ $log->user_id ?? '-' }}
                                            @if(optional($log->user)->name)
                                                <div class="mylar-log-meta">{{ $log->user->name }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($log->share_region === 'china')
                                                <span class="mylar-chip mylar-chip-china">China</span>
                                            @elseif($log->share_region === 'usa')
                                                <span class="mylar-chip mylar-chip-usa">USA</span>
                                            @else
                                                <span class="mylar-chip mylar-chip-na">N/A</span>
                                            @endif
                                        </td>
                                        <td>{{ $log->qty !== null ? number_format((float) $log->qty, 3) : '-' }}</td>
                                        <td>{{ $log->unit_cost !== null ? number_format((float) $log->unit_cost, 3) : '-' }}</td>
                                        <td>{{ $log->total_price !== null ? number_format((float) $log->total_price, 3) : '-' }}</td>
                                        <td>{{ $log->share_phone ?: '-' }}</td>
                                        <td>{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                                        <td style="min-width: 280px;">
                                            @if($log->share_message)
                                                <details>
                                                    <summary>View message</summary>
                                                    <pre class="mylar-log-pre">{{ $log->share_message }}</pre>
                                                </details>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" class="text-center">No records found.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mylar-mobile-list">
                            @forelse($logs as $log)
                                <details class="mylar-mobile-item">
                                    <summary>
                                        <div class="mylar-mobile-head">
                                            <div class="mylar-mobile-id">
                                                Log #{{ $log->id }}
                                                    <div class="mylar-mobile-sub">{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</div>
                                            </div>
                                            @if($log->share_region === 'china')
                                                <span class="mylar-chip mylar-chip-china">China</span>
                                            @elseif($log->share_region === 'usa')
                                                <span class="mylar-chip mylar-chip-usa">USA</span>
                                            @else
                                                <span class="mylar-chip mylar-chip-na">N/A</span>
                                            @endif
                                        </div>
                                    </summary>

                                    <div class="mylar-mobile-body">
                                        <div class="mylar-mobile-details">
{{--                                            <div class="mylar-mobile-detail-row"><span class="k">Query</span><span class="v">{{ $log->query_id }}</span></div>--}}
{{--                                            <div class="mylar-mobile-detail-row"><span class="k">Detail</span><span class="v">{{ $log->detail_id }}</span></div>--}}
                                            <div class="mylar-mobile-detail-row"><span class="k">User</span><span class="v">{{ optional($log->user)->name ?: ($log->user_id ?: '-') }}</span></div>
                                            <div class="mylar-mobile-detail-row"><span class="k">Qty</span><span class="v">{{ $log->qty !== null ? number_format((float) $log->qty, 3) : '-' }}</span></div>
                                            <div class="mylar-mobile-detail-row"><span class="k">Unit Cost</span><span class="v">{{ $log->unit_cost !== null ? number_format((float) $log->unit_cost, 3) : '-' }}</span></div>
                                            <div class="mylar-mobile-detail-row"><span class="k">Total Price</span><span class="v">{{ $log->total_price !== null ? number_format((float) $log->total_price, 3) : '-' }}</span></div>
                                            <div class="mylar-mobile-detail-row"><span class="k">Phone</span><span class="v">{{ $log->share_phone ?: '-' }}</span></div>
                                            <div class="mylar-mobile-detail-row"><span class="k">Created</span><span class="v">{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</span></div>
                                        </div>

                                        <div class="mylar-mobile-actions">
                                            <a class="btn btn-success btn-xs"
                                               href="{{ route('mylar-bag-mobile.index', ['id' => $log->query_id, 'log_id' => $log->id, 'detail_id' => $log->detail_id]) }}">
                                                Open This Log
                                            </a>
                                        </div>

                                        @if($log->share_message)
                                            <details class="mylar-mobile-message" style="margin-top:8px;">
                                                <summary>View message</summary>
                                                <pre class="mylar-log-pre">{{ $log->share_message }}</pre>
                                            </details>
                                        @endif
                                    </div>
                                </details>
                            @empty
                                <div class="text-center" style="padding: 12px 0;">No records found.</div>
                            @endforelse
                        </div>

                        <div>
                            {{ $logs->links() }}
                        </div>
                        <div class="mylar-mobile-sticky-actions">
                            <a href="{{ url('mylar-bag-mobile/15749') }}" class="btn btn-success btn-sm">New Price</a>
                            <a href="{{ route('mylar-bag-mobile.share-click-logs') }}" class="btn btn-default btn-sm">Refresh</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

