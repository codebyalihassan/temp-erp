@extends('voyager::master')

@section('page_header')
    <div class="container-fluid pc-header">
        <div class="pc-header__left">
            <h1 class="page-title pc-title">
                <span class="pc-title__icon"><i class="voyager-truck"></i></span>
                Work Order Tracker
            </h1>
            <p class="pc-subtitle">From 1 Jan 2026 · business days (Sat/Sun off) · To be shipped from day 8 · Late after product limit</p>
        </div>
        <div class="pc-header__right">
            <form method="GET" action="{{ route('voyager.work-order-chases.index') }}" class="pc-filter">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="status">Filter</label>
                <select name="status" id="status" class="form-control pc-filter__select" onchange="this.form.submit()">
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Open</option>
{{--                    <option value="reason_hold" {{ $status === 'reason_hold' ? 'selected' : '' }}>Reason hold</option>--}}
                    <option value="escalated" {{ $status === 'escalated' ? 'selected' : '' }}>No response</option>
                    <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>Closed</option>
                </select>
            </form>
        </div>
    </div>
@stop

@section('css')
    <style>
        .pc-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }
        .pc-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 4px;
            font-weight: 700;
        }
        .pc-title__icon {
            display: inline-flex;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 18px;
        }
        .pc-subtitle {
            margin: 0;
            color: #64748b;
            font-size: 13px;
        }
        .pc-filter {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }
        .pc-filter label {
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .pc-filter__select {
            min-width: 160px;
            height: 36px;
            border-radius: 8px;
            border-color: #cbd5e1;
        }
        .pc-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }
        .pc-tab {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: background .12s ease, border-color .12s ease, color .12s ease;
        }
        .pc-tab:hover {
            background: #f8fafc;
            color: #334155;
            text-decoration: none;
        }
        .pc-tab.is-active {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
        }
        .pc-tab__count {
            display: inline-flex;
            min-width: 22px;
            height: 22px;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            font-size: 11px;
            font-weight: 800;
            padding: 0 6px;
        }
        .pc-tab.is-active .pc-tab__count {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .pc-tab--late.is-active {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
        }
        .pc-tab--late.is-active .pc-tab__count {
            background: #fee2e2;
            color: #b91c1c;
        }
        .pc-panel {
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            overflow: hidden;
            background: #fff;
        }
        .pc-panel .panel-body { padding: 0; }
        .pc-table { margin: 0; background: #fff; }
        .pc-table > thead > tr > th {
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            border-bottom: 1px solid #e2e8f0 !important;
            padding: 12px 14px;
            white-space: nowrap;
            vertical-align: middle;
        }
        .pc-table > tbody > tr > td {
            padding: 14px;
            vertical-align: middle;
            border-top: 1px solid #f1f5f9 !important;
            color: #0f172a;
            font-size: 13px;
        }
        .pc-table > tbody > tr:hover { background: #f8fafc; }
        .pc-order {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            font-weight: 700;
            background: #f1f5f9;
            color: #1e293b;
            padding: 4px 8px;
            border-radius: 6px;
            display: inline-block;
            white-space: nowrap;
        }
        .pc-customer { font-weight: 600; color: #0f172a; }
        .pc-muted { color: #94a3b8; }
        .pc-date {
            white-space: nowrap;
            color: #334155;
            font-variant-numeric: tabular-nums;
        }
        .pc-count {
            display: inline-flex;
            min-width: 28px;
            height: 28px;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            font-size: 12px;
        }
        .pc-count.is-warn { background: #fef3c7; color: #92400e; }
        .pc-count.is-danger { background: #fee2e2; color: #991b1b; }
        .pc-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
            line-height: 1.2;
        }
        .pc-badge::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }
        .pc-badge--open { background: #fff7ed; color: #c2410c; }
        .pc-badge--reason_hold { background: #eff6ff; color: #1d4ed8; }
        .pc-badge--escalated { background: #fef2f2; color: #b91c1c; }
        .pc-badge--closed { background: #ecfdf5; color: #047857; }
        .pc-pl {
            display: inline-flex;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            background: #fee2e2;
            color: #991b1b;
        }
        .pc-pl.is-ok { background: #ecfdf5; color: #047857; }
        .pc-type {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .02em;
            background: #f1f5f9;
            color: #334155;
            white-space: nowrap;
        }
        .pc-type--folding { background: #ecfeff; color: #0e7490; }
        .pc-type--mylor { background: #faf5ff; color: #7e22ce; }
        .pc-type--mylor_gravure,
        .pc-type--mylar_gravure { background: #fdf4ff; color: #a21caf; }
        .pc-type--label { background: #fff7ed; color: #c2410c; }
        .pc-type--rigid { background: #eff6ff; color: #1d4ed8; }
        .pc-type--other { background: #f1f5f9; color: #475569; }
        .pc-reason {
            max-width: 240px;
            font-size: 12px;
            color: #334155;
            white-space: normal;
            word-break: break-word;
            line-height: 1.35;
        }
        .pc-reason.is-empty { color: #94a3b8; }
        .pc-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            min-width: 220px;
        }
        .pc-btn {
            border: none;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
        }
        .pc-btn--reason { background: #e2e8f0; color: #334155; }
        .pc-btn--ship { background: #2563eb; color: #fff; }
        .pc-btn--not-ship { background: #fff7ed; color: #c2410c; border: 1px solid #fdba74; }
        .pc-closed { font-size: 12px; color: #64748b; font-weight: 600; }
        .pc-empty {
            text-align: center;
            padding: 48px 16px !important;
            color: #94a3b8;
        }
        .pc-empty__title {
            display: block;
            font-size: 15px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 4px;
        }
        .pc-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 12px 14px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .pc-pagination__meta {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
        }
        .pc-pagination .pagination {
            margin: 0;
        }
        .pc-pagination .page-item .page-link,
        .pc-pagination .pagination > li > a,
        .pc-pagination .pagination > li > span {
            border-radius: 6px;
            margin: 0 2px;
            color: #334155;
            border-color: #e2e8f0;
            min-width: 34px;
            text-align: center;
        }
        .pc-pagination .page-item.active .page-link,
        .pc-pagination .pagination > .active > span,
        .pc-pagination .pagination > .active > a {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }
        #shipDateModal .modal-content {
            border-radius: 12px;
            overflow: hidden;
            border: 0;
            box-shadow: 0 20px 40px rgba(15, 23, 42, .18);
        }
        #shipDateModal .modal-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        #shipDateModal .modal-title { font-weight: 700; }
    </style>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="pc-tabs">
            <a href="{{ route('voyager.work-order-chases.index', array_merge(request()->except('page'), ['tab' => 'to_be_shipped'])) }}"
               class="pc-tab {{ $tab === 'to_be_shipped' ? 'is-active' : '' }}">
                To be shipped
                <span class="pc-tab__count">{{ number_format($tabCounts['to_be_shipped'] ?? 0) }}</span>
            </a>
            <a href="{{ route('voyager.work-order-chases.index', array_merge(request()->except('page'), ['tab' => 'late'])) }}"
               class="pc-tab pc-tab--late {{ $tab === 'late' ? 'is-active' : '' }}">
                Late orders
                <span class="pc-tab__count">{{ number_format($tabCounts['late'] ?? 0) }}</span>
            </a>
        </div>

        <div class="panel panel-bordered pc-panel">
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table pc-table">
                        <thead>
                        <tr>
                            <th>Order Ref</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Biz days / Limit</th>
                            <th>Packing List</th>
                            <th>Status</th>
                            <th>Expected Ship</th>
                            <th>Next ask</th>
                            <th>Unanswered</th>
                            <th>Reason</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($chases as $chase)
                            @php
                                $order = $chase->order;
                                $isClosed = $chase->status === 'closed';
                                $statusClass = 'pc-badge--' . $chase->status;
                                $unanswered = (int) $chase->unanswered_chase_count;
                                $countClass = $unanswered >= 3 ? 'is-danger' : ($unanswered > 0 ? 'is-warn' : '');
                                $statusLabels = [
                                    'open' => 'Open',
                                    'reason_hold' => 'Reason hold',
                                    'escalated' => 'No response',
                                    'closed' => 'Closed',
                                ];
                                $statusLabel = $statusLabels[$chase->status] ?? str_replace('_', ' ', $chase->status);
                                $orderRef = $order ? $service->orderRef($order) : ('#' . $chase->order_id);
                                $daysInProd = $order ? $service->businessDaysSinceJobDate($order) : 0;
                                $hasPl = $order ? $service->hasPackingList((int) $order->id) : false;
                                $reason = trim((string) $chase->delay_reason);
                                $kindInfo = $order
                                    ? $service->resolveProductKind($order)
                                    : ['kind' => $chase->product_kind, 'days' => (int) $chase->threshold_days];
                                $kindKey = $kindInfo['kind'] ?? ($chase->product_kind ?: 'other');
                                $kindLabel = $service->kindLabel($kindKey);
                                $thresholdDays = (int) ($kindInfo['days'] ?? $chase->threshold_days);
                            @endphp
                            <tr data-chase-id="{{ $chase->id }}">
                                <td>
                                    <span class="pc-order">{{ $orderRef }}</span>
                                    @if($order && $order->facility)
                                        <div class="pc-muted" style="font-size:11px;margin-top:4px;">{{ $order->facility->name }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="pc-customer">
                                        {{ optional(optional($order)->customer)->company_name ?? optional(optional($order)->customer)->name ?? '—' }}
                                    </div>
                                </td>
                                <td>
                                    <span class="pc-type pc-type--{{ $kindKey }}">{{ $kindLabel }}</span>
                                </td>
                                <td class="pc-date">{{ $daysInProd }}d / {{ $thresholdDays }}</td>
                                <td>
                                    <span class="pc-pl {{ $hasPl ? 'is-ok' : '' }}">
                                        {{ $hasPl ? 'Created' : 'Missing' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="pc-badge status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="expected-ship pc-date">{{ optional($chase->expected_ship_date)->toDateString() ?? '—' }}</td>
                                <td class="next-ask pc-date">{{ optional($chase->next_ask_at)->toDateString() ?? '—' }}</td>
                                <td>
                                    <span class="unanswered pc-count {{ $countClass }}">{{ $unanswered }}</span>
                                </td>
                                <td>
                                    <div class="chase-note pc-reason {{ $reason === '' ? 'is-empty' : '' }}">
                                        {{ $reason !== '' ? $reason : '—' }}
                                    </div>
                                </td>
                                <td>
                                    @if(!$isClosed)
                                        <div class="pc-actions">
                                            <button type="button" class="pc-btn pc-btn--reason chase-reason">Reason</button>
                                            <button type="button" class="pc-btn pc-btn--ship chase-ship">Expected ship</button>
                                        </div>
                                    @else
                                        <span class="pc-closed">Closed · {{ $chase->close_reason }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="pc-empty">
                                    <span class="pc-empty__title">
                                        @if($tab === 'late')
                                            No late orders found
                                        @else
                                            No to-be-shipped orders found
                                        @endif
                                    </span>
                                    @if($tab === 'to_be_shipped')
                                        Orders appear here after 8 business days in production (no packing list).
                                    @else
                                        Late = past the product limit (e.g. 10 / 12 / 13 business days).
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pc-pagination">
                    <div class="pc-pagination__meta">
                        Showing {{ $chases->firstItem() ?? 0 }}–{{ $chases->lastItem() ?? 0 }}
                        of {{ $chases->total() }}
                    </div>
                    @if($chases->hasPages())
                        <div>{{ $chases->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="shipDateModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Expected ship date</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="ship_chase_id">
                    <div class="form-group">
                        <label>Expected ship date</label>
                        <input type="date" class="form-control" id="expected_ship_date" min="{{ date('Y-m-d') }}">
                    </div>
                    <div class="form-group">
                        <label>Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="ship_note" rows="2" required placeholder="e.g. Waiting for cartons / PL pending approval"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveShipDate">Save</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            const csrf = '{{ csrf_token() }}';

            function statusClass(status) {
                return 'pc-badge status-badge pc-badge--' + status;
            }

            function statusLabel(status) {
                const labels = {
                    open: 'Open',
                    reason_hold: 'Reason hold',
                    escalated: 'No response',
                    closed: 'Closed',
                };
                return labels[status] || String(status || '').replace(/_/g, ' ');
            }

            function askRequiredComment(title) {
                const note = prompt(title, '');
                if (note === null) {
                    return null;
                }
                const trimmed = String(note).trim();
                if (trimmed.length < 3) {
                    toastr.error('Reason is required (min 3 characters)');
                    return null;
                }
                return trimmed;
            }

            function postChase(url, data, row) {
                return $.ajax({
                    url: url,
                    method: 'POST',
                    data: Object.assign({_token: csrf}, data),
                }).done(function (res) {
                    if (res.status === 'success') {
                        toastr.success(res.message || 'Updated');
                        if (res.chase && row) {
                            row.find('.expected-ship').text(res.chase.expected_ship_date || '—');
                            row.find('.next-ask').text(res.chase.next_ask_at || '—');
                            row.find('.unanswered').text(res.chase.unanswered_chase_count);
                            const unanswered = parseInt(res.chase.unanswered_chase_count || 0, 10);
                            row.find('.unanswered')
                                .removeClass('is-warn is-danger')
                                .addClass(unanswered >= 3 ? 'is-danger' : (unanswered > 0 ? 'is-warn' : ''));
                            const label = statusLabel(res.chase.status);
                            row.find('.status-badge')
                                .attr('class', statusClass(res.chase.status))
                                .text(label);
                            if (res.chase.delay_reason) {
                                row.find('.chase-note')
                                    .removeClass('is-empty')
                                    .text(res.chase.delay_reason);
                            }
                        }
                    } else {
                        toastr.error(res.message || 'Failed');
                    }
                }).fail(function (xhr) {
                    let msg = 'Request failed';
                    if (xhr.responseJSON) {
                        if (xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        } else if (xhr.responseJSON.errors && xhr.responseJSON.errors.note) {
                            msg = xhr.responseJSON.errors.note[0];
                        }
                    }
                    toastr.error(msg);
                });
            }

            $(document).on('click', '.chase-reason', function () {
                const row = $(this).closest('tr');
                const id = row.data('chase-id');
                const note = askRequiredComment('Reason (why packing list not ready):');
                if (!note) {
                    return;
                }
                postChase('/admin/work-order-chases/' + id + '/reason', {note: note}, row);
            });

            $(document).on('click', '.chase-ship', function () {
                const row = $(this).closest('tr');
                $('#ship_chase_id').val(row.data('chase-id'));
                $('#expected_ship_date').val('');
                $('#ship_note').val('');
                $('#shipDateModal').data('row', row).modal('show');
            });

            $('#saveShipDate').on('click', function () {
                const id = $('#ship_chase_id').val();
                const date = $('#expected_ship_date').val();
                const note = String($('#ship_note').val() || '').trim();
                const row = $('#shipDateModal').data('row');
                if (!date) {
                    toastr.error('Select expected ship date');
                    return;
                }
                if (note.length < 3) {
                    toastr.error('Reason is required (min 3 characters)');
                    return;
                }
                postChase('/admin/work-order-chases/' + id + '/expected-ship', {
                    expected_ship_date: date,
                    note: note
                }, row).done(function () {
                    $('#shipDateModal').modal('hide');
                });
            });
        })();
    </script>
@stop
