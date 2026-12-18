@extends('voyager::master')

@section('page_header')
    <style>
        .dc-wrap { padding-bottom: 24px; }
        .dc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .dc-title {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
        }
        .dc-title i { color: #c2410c; }
        .dc-stat {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            border-radius: 999px;
            padding: 6px 14px;
            font-weight: 700;
            font-size: 13px;
        }
        .dc-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .dc-table { margin: 0; }
        .dc-table > thead > tr > th {
            background: #fff7ed;
            color: #9a3412;
            border-bottom: 1px solid #fed7aa !important;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
            padding: 12px 14px !important;
        }
        .dc-table > tbody > tr > td {
            vertical-align: middle !important;
            padding: 14px !important;
            border-color: #f3f4f6 !important;
        }
        .dc-company {
            font-weight: 700;
            color: #1d4ed8;
            text-decoration: none !important;
        }
        .dc-company:hover { text-decoration: underline !important; }
        .dc-muted { color: #6b7280; font-size: 12px; margin-top: 2px; }
        .dc-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            margin: 2px 2px 2px 0;
            border: none;
            cursor: pointer;
        }
        .dc-badge-email { background: #fef3c7; color: #b45309; }
        .dc-badge-phone { background: #fee2e2; color: #b91c1c; }
        .dc-badge-other { background: #e5e7eb; color: #374151; }
        .dc-badge:hover { filter: brightness(0.96); }
        .dc-ids {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .dc-id-chip {
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 6px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none !important;
        }
        .dc-btn-resolve {
            background: #059669;
            border-color: #059669;
            color: #fff;
            border-radius: 8px;
            font-weight: 600;
            padding: 6px 12px;
        }
        .dc-btn-resolve:hover { background: #047857; border-color: #047857; color: #fff; }
        .dc-btn-recheck {
            background: #2563eb !important;
            border: 1px solid #2563eb !important;
            color: #fff !important;
            border-radius: 8px;
            font-weight: 600;
            padding: 6px 12px;
            margin-right: 6px;
        }
        .dc-btn-recheck:hover,
        .dc-btn-recheck:focus {
            background: #1d4ed8 !important;
            border-color: #1d4ed8 !important;
            color: #fff !important;
        }
        .dc-btn-recheck:disabled { opacity: .65; cursor: wait; }
        .dc-btn-inactive {
            background: #b45309 !important;
            border: 1px solid #b45309 !important;
            color: #fff !important;
            border-radius: 8px;
            font-weight: 600;
            padding: 6px 12px;
            margin-right: 6px;
        }
        .dc-btn-inactive:hover,
        .dc-btn-inactive:focus {
            background: #92400e !important;
            border-color: #92400e !important;
            color: #fff !important;
        }
        .dc-actions { white-space: nowrap; }
        .dc-empty {
            padding: 40px 16px;
            text-align: center;
            color: #6b7280;
        }
        .dc-modal-header {
            background: linear-gradient(135deg, #c2410c 0%, #9a3412 100%);
            color: #fff;
            border: none;
        }
        .dc-match-card {
            border: 1px solid #fde68a;
            background: #fffbeb;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 10px;
        }
        .dc-match-card:last-child { margin-bottom: 0; }
        .dc-match-title { font-weight: 700; color: #1f2937; margin-bottom: 6px; }
        .dc-match-meta { font-size: 13px; color: #4b5563; line-height: 1.6; }
        .dc-match-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        .dc-stat-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 700;
        }
        .dc-stat-invoices { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .dc-stat-quotes { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .dc-quotes-box {
            margin-top: 10px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px 10px;
        }
        .dc-quotes-title {
            font-size: 12px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .dc-quote-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            color: #4b5563;
            padding: 4px 0;
            border-top: 1px dashed #f3f4f6;
        }
        .dc-quote-row:first-of-type { border-top: none; }
        .dc-quote-ref { font-weight: 700; color: #1f2937; }
        .dc-quote-empty { font-size: 12px; color: #9ca3af; }
    </style>

    <div class="container-fluid dc-wrap">
        <div class="dc-header">
            <h1 class="page-title dc-title">
                <i class="voyager-warning"></i> Dispute Customers
            </h1>
            <div class="dc-stat">{{ $total }} disputed</div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        @include('voyager::alerts')

        <div class="dc-card">
            <div class="table-responsive">
                <table class="table table-hover dc-table" id="dispute-customers-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Sale Rep</th>
                            <th>Matched IDs</th>
                            <th>Reasons</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $i => $row)
                            <tr data-row-id="{{ $row['id'] }}">
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>
                                    <a class="dc-company" href="{{ url('admin/us-customers/' . $row['id']) }}" target="_blank" rel="noopener">
                                        {{ $row['company_name'] ?: ('Customer #' . $row['id']) }}
                                    </a>
                                    <div class="dc-muted">ID: {{ $row['id'] }}</div>
                                    @if ($row['name'])
                                        <div class="dc-muted">{{ $row['name'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['email'])
                                        <div><i class="voyager-mail"></i> {{ $row['email'] }}</div>
                                    @endif
                                    @if ($row['phone'])
                                        <div class="dc-muted"><i class="voyager-telephone"></i> {{ $row['phone'] }}</div>
                                    @endif
                                    @if (!$row['email'] && !$row['phone'])
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $row['sale_rep'] }}</td>
                                <td>
                                    <div class="dc-ids">
                                        @forelse ($row['matched_ids'] as $mid)
                                            <a class="dc-id-chip" href="{{ url('admin/us-customers/' . $mid) }}" target="_blank" rel="noopener">#{{ $mid }}</a>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    @forelse ($row['reasons'] as $reason)
                                        @php
                                            $badgeClass = str_starts_with(strtolower($reason['raw']), 'email')
                                                ? 'dc-badge-email'
                                                : (str_starts_with(strtolower($reason['raw']), 'phone')
                                                    ? 'dc-badge-phone'
                                                    : 'dc-badge-other');
                                        @endphp
                                        <button type="button"
                                            class="dc-badge {{ $badgeClass }} dc-reason-btn"
                                            data-customer-id="{{ $row['id'] }}"
                                            data-company="{{ e($row['company_name'] ?: ('Customer #' . $row['id'])) }}"
                                            data-reason-label="{{ e($reason['label']) }}"
                                            data-matched='@json($row['matched_customers'])'>
                                            {{ $reason['label'] }}
                                        </button>
                                    @empty
                                        <button type="button"
                                            class="dc-badge dc-badge-other dc-reason-btn"
                                            data-customer-id="{{ $row['id'] }}"
                                            data-company="{{ e($row['company_name'] ?: ('Customer #' . $row['id'])) }}"
                                            data-reason-label="Matched customers"
                                            data-matched='@json($row['matched_customers'])'>
                                            View matches
                                        </button>
                                    @endforelse
                                </td>
                                <td class="text-right dc-actions">
                                    <button type="button"
                                        class="btn btn-sm dc-btn-recheck recheck-dispute-btn"
                                        data-customer-id="{{ $row['id'] }}"
                                        data-company="{{ e($row['company_name'] ?: ('Customer #' . $row['id'])) }}"
                                        title="Re-run duplicate check with current DB data">
                                        <i class="voyager-refresh"></i> Recheck
                                    </button>
                                    <button type="button"
                                        class="btn btn-sm dc-btn-inactive inactive-dispute-btn"
                                        data-customer-id="{{ $row['id'] }}"
                                        data-company="{{ e($row['company_name'] ?: ('Customer #' . $row['id'])) }}">
                                        <i class="voyager-x"></i> Inactive
                                    </button>
                                    <button type="button"
                                        class="btn btn-sm dc-btn-resolve resolve-dispute-btn"
                                        data-customer-id="{{ $row['id'] }}"
                                        data-company="{{ e($row['company_name'] ?: ('Customer #' . $row['id'])) }}">
                                        <i class="voyager-check"></i> Resolve
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="dc-empty">
                                        <i class="voyager-helm" style="font-size: 28px; display:block; margin-bottom: 8px;"></i>
                                        No dispute customers right now.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="dispute-reason-modal" tabindex="-1" role="dialog" aria-labelledby="disputeReasonModalLabel">
        <div class="modal-dialog" role="document" style="max-width: 560px;">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none;">
                <div class="modal-header dc-modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;opacity:1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="disputeReasonModalLabel" style="font-weight:700;margin:0;">Matched Customers</h4>
                    <div id="dispute-reason-subtitle" style="font-size:13px;opacity:.9;margin-top:4px;"></div>
                </div>
                <div class="modal-body" id="dispute-reason-body" style="padding: 18px;"></div>
                <div class="modal-footer" style="border-top: 1px solid #e5e7eb;">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
<script>
(function () {
    var resolveUrlBase = @json(url('admin/dispute-customers'));
    var usCustomersBase = @json(url('admin/us-customers'));
    var csrf = $('meta[name="csrf-token"]').attr('content');

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    $(document).on('click', '.dc-reason-btn', function () {
        var company = $(this).data('company') || '';
        var reasonLabel = $(this).data('reason-label') || 'Matched customers';
        var matched = $(this).data('matched') || [];
        if (typeof matched === 'string') {
            try { matched = JSON.parse(matched); } catch (e) { matched = []; }
        }

        $('#disputeReasonModalLabel').text(reasonLabel);
        $('#dispute-reason-subtitle').text('Matches for ' + company);

        if (!matched.length) {
            $('#dispute-reason-body').html('<div class="text-muted text-center" style="padding:16px;">No matched customers found.</div>');
        } else {
            var html = matched.map(function (m) {
                var invoiceCount = parseInt(m.active_invoices_count, 10) || 0;
                var quotes = Array.isArray(m.active_quotes) ? m.active_quotes : [];
                var quotesCount = parseInt(m.active_quotes_count, 10);
                if (isNaN(quotesCount)) {
                    quotesCount = quotes.length;
                }

                var quotesHtml = '';
                if (quotes.length) {
                    quotesHtml = '<div class="dc-quotes-box">'
                        + '<div class="dc-quotes-title">Active Quotes (status 4 / 5)</div>'
                        + quotes.map(function (q) {
                            return '<div class="dc-quote-row">'
                                + '<span class="dc-quote-ref">' + escapeHtml(q.quote_reference || ('#' + q.id)) + '</span>'
                                + '<span>' + escapeHtml(q.date || '—') + '</span>'
                                + '</div>';
                        }).join('')
                        + '</div>';
                } else {
                    quotesHtml = '<div class="dc-quote-empty" style="margin-top:8px;">No active quotes (status 4 / 5).</div>';
                }

                return ''
                    + '<div class="dc-match-card">'
                    +   '<div class="dc-match-title">'
                    +     '<a href="' + usCustomersBase + '/' + m.id + '" target="_blank" rel="noopener">'
                    +       escapeHtml(m.company_name || ('Customer #' + m.id))
                    +     '</a>'
                    +     ' <span class="dc-muted">#' + escapeHtml(m.id) + '</span>'
                    +   '</div>'
                    +   '<div class="dc-match-meta">'
                    +     '<div><strong>Name:</strong> ' + escapeHtml(m.name || '—') + '</div>'
                    +     '<div><strong>Email:</strong> ' + escapeHtml(m.email || '—') + '</div>'
                    +     '<div><strong>Phone:</strong> ' + escapeHtml(m.phone || '—') + '</div>'
                    +     '<div><strong>Sale Rep:</strong> ' + escapeHtml(m.sale_rep || '—') + '</div>'
                    +   '</div>'
                    +   '<div class="dc-match-stats">'
                    +     '<span class="dc-stat-chip dc-stat-invoices">Active Invoices: ' + invoiceCount + '</span>'
                    +     '<span class="dc-stat-chip dc-stat-quotes">Active Quotes: ' + quotesCount + '</span>'
                    +   '</div>'
                    +   quotesHtml
                    +   (m.missing ? '' : (
                        '<div style="margin-top:10px;text-align:right;">'
                        + '<button type="button" class="btn btn-sm dc-btn-inactive inactive-matched-btn"'
                        + ' data-customer-id="' + escapeHtml(m.id) + '"'
                        + ' data-company="' + escapeHtml(m.company_name || ('Customer #' + m.id)) + '">'
                        + '<i class="voyager-x"></i> Inactive</button></div>'
                    ))
                    + '</div>';
            }).join('');
            $('#dispute-reason-body').html(html);
        }

        $('#dispute-reason-modal').modal('show');
    });

    function removeDisputeRow($row) {
        $row.fadeOut(250, function () {
            $(this).remove();
            var left = $('#dispute-customers-table tbody tr[data-row-id]').length;
            $('.dc-stat').text(left + ' disputed');
            if (left === 0) {
                $('#dispute-customers-table tbody').html(
                    '<tr><td colspan="7"><div class="dc-empty">No dispute customers right now.</div></td></tr>'
                );
            }
        });
    }

    $(document).on('click', '.recheck-dispute-btn', function () {
        var customerId = $(this).data('customer-id');
        var company = $(this).data('company') || ('Customer #' + customerId);
        var $btn = $(this);
        var $row = $btn.closest('tr');

        if (!confirm('Recheck dispute for "' + company + '"?\n\nThis will re-match email/phone against current database data.')) {
            return;
        }

        $btn.prop('disabled', true).html('<i class="voyager-refresh"></i> Checking…');

        $.ajax({
            url: resolveUrlBase + '/' + customerId + '/recheck',
            type: 'POST',
            dataType: 'json',
            data: { _token: csrf },
            success: function (res) {
                if (!(res && res.success)) {
                    alert((res && res.message) || 'Recheck failed.');
                    $btn.prop('disabled', false).html('<i class="voyager-refresh"></i> Recheck');
                    return;
                }

                if (window.toastr) {
                    toastr.success(res.message || 'Recheck complete.');
                } else {
                    alert(res.message || 'Recheck complete.');
                }

                if (!res.still_disputed) {
                    removeDisputeRow($row);
                    return;
                }

                // Still disputed — reload so matched IDs / reasons reflect fresh data
                window.location.reload();
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Recheck failed.';
                alert(msg);
                $btn.prop('disabled', false).html('<i class="voyager-refresh"></i> Recheck');
            }
        });
    });

    $(document).on('click', '.inactive-matched-btn', function () {
        var customerId = $(this).data('customer-id');
        var company = $(this).data('company') || ('Customer #' + customerId);
        var $btn = $(this);
        var $card = $btn.closest('.dc-match-card');

        if (!confirm('Mark "' + company + '" as inactive?\n\nThis customer will no longer be active.')) {
            return;
        }

        $btn.prop('disabled', true).text('Saving…');

        $.ajax({
            url: resolveUrlBase + '/' + customerId + '/inactive',
            type: 'POST',
            dataType: 'json',
            data: { _token: csrf },
            success: function (res) {
                if (res && res.success) {
                    if (window.toastr) {
                        toastr.success(res.message || 'Customer marked inactive.');
                    } else {
                        alert(res.message || 'Customer marked inactive.');
                    }
                    $card.fadeOut(200, function () { $(this).remove(); });
                    var $row = $('#dispute-customers-table tbody tr[data-row-id="' + customerId + '"]');
                    if ($row.length) {
                        removeDisputeRow($row);
                    }
                } else {
                    alert((res && res.message) || 'Failed to mark customer inactive.');
                    $btn.prop('disabled', false).html('<i class="voyager-x"></i> Inactive');
                }
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to mark customer inactive.';
                alert(msg);
                $btn.prop('disabled', false).html('<i class="voyager-x"></i> Inactive');
            }
        });
    });

    $(document).on('click', '.inactive-dispute-btn', function () {
        var customerId = $(this).data('customer-id');
        var company = $(this).data('company') || ('Customer #' + customerId);
        var $btn = $(this);
        var $row = $btn.closest('tr');

        if (!confirm('Mark "' + company + '" as inactive?\n\nThis customer will no longer be active.')) {
            return;
        }

        $btn.prop('disabled', true).text('Saving…');

        $.ajax({
            url: resolveUrlBase + '/' + customerId + '/inactive',
            type: 'POST',
            dataType: 'json',
            data: { _token: csrf },
            success: function (res) {
                if (res && res.success) {
                    if (window.toastr) {
                        toastr.success(res.message || 'Customer marked inactive.');
                    } else {
                        alert(res.message || 'Customer marked inactive.');
                    }
                    removeDisputeRow($row);
                } else {
                    alert((res && res.message) || 'Failed to mark customer inactive.');
                    $btn.prop('disabled', false).html('<i class="voyager-x"></i> Inactive');
                }
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to mark customer inactive.';
                alert(msg);
                $btn.prop('disabled', false).html('<i class="voyager-x"></i> Inactive');
            }
        });
    });

    $(document).on('click', '.resolve-dispute-btn', function () {
        var customerId = $(this).data('customer-id');
        var company = $(this).data('company') || ('Customer #' + customerId);
        var $btn = $(this);
        var $row = $btn.closest('tr');

        if (!confirm('Resolve dispute for "' + company + '"?\n\nThis will set is_dispute = 0.')) {
            return;
        }

        $btn.prop('disabled', true).text('Resolving…');

        $.ajax({
            url: resolveUrlBase + '/' + customerId + '/resolve',
            type: 'POST',
            dataType: 'json',
            data: { _token: csrf },
            success: function (res) {
                if (res && res.success) {
                    if (window.toastr) {
                        toastr.success(res.message || 'Dispute resolved.');
                    } else {
                        alert(res.message || 'Dispute resolved.');
                    }
                    removeDisputeRow($row);
                } else {
                    alert((res && res.message) || 'Failed to resolve dispute.');
                    $btn.prop('disabled', false).html('<i class="voyager-check"></i> Resolve');
                }
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to resolve dispute.';
                alert(msg);
                $btn.prop('disabled', false).html('<i class="voyager-check"></i> Resolve');
            }
        });
    });
})();
</script>
@stop
