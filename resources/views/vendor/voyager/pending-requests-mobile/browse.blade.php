<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#152238">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Entity Requests</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        :root {
            --pr-bg: #f0f2f5;
            --pr-card: #ffffff;
            --pr-ink: #1a1a1a;
            --pr-muted: #6b7280;
            --pr-line: #e5e7eb;
            --pr-accent: #0d9488;
            --pr-navy: #152238;
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0; padding: 0;
            background: var(--pr-bg);
            overscroll-behavior-y: none;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 14px;
            color: var(--pr-ink);
            min-height: 100vh;
            min-height: 100dvh;
            -webkit-font-smoothing: antialiased;
        }
        .app-wrap {
            max-width: 640px;
            width: 100%;
            margin: 0 auto;
            padding: 8px 12px calc(20px + var(--safe-bottom));
        }
        .app-filter-bar {
            display: flex;
            gap: 4px;
            margin-bottom: 12px;
            padding: 4px;
            background: #e5e7eb;
            border-radius: 12px;
        }
        .app-filter-bar .tab-btn {
            flex: 1;
            border: none;
            background: transparent;
            color: #4b5563;
            padding: 9px 4px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 650;
            text-align: center;
        }
        .app-filter-bar .tab-btn.active {
            background: #fff;
            color: var(--pr-ink);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .app-filter-bar .tab-btn .counter {
            opacity: 0.65;
            font-size: 11px;
        }
        .search-wrap { margin-bottom: 12px; }
        .search-wrap input {
            width: 100%;
            border: 1px solid var(--pr-line);
            border-radius: 12px;
            padding: 11px 14px;
            font-size: 14px;
            background: #fff;
            outline: none;
        }
        .search-wrap input:focus {
            border-color: var(--pr-accent);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
        }
        .request-list { display: flex; flex-direction: column; gap: 10px; }
        .request-card {
            background: var(--pr-card);
            border-radius: 14px;
            padding: 14px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
            border: 1px solid rgba(0,0,0,0.04);
        }
        .request-card__top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }
        .request-card__top-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
            flex-shrink: 0;
        }
        .request-card__name {
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 4px;
            line-height: 1.3;
            word-break: break-word;
        }
        .request-card__meta {
            font-size: 12px;
            color: var(--pr-muted);
            margin: 0;
        }
        .badge-module {
            display: inline-block;
            font-size: 10px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 8px;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            flex-shrink: 0;
        }
        .badge-module.product { background: #f39c12; }
        .badge-module.finish { background: #2ecc71; }
        .badge-module.material { background: #fa2a00; }
        .status-pill {
            display: inline-block;
            margin-top: 8px;
            font-size: 11px;
            font-weight: 650;
            padding: 4px 9px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
        }
        .status-pill.s3 { background: #d1fae5; color: #065f46; }
        .status-pill.s4 { background: #fee2e2; color: #991b1b; }
        .status-pill.s6 { background: #dbeafe; color: #1e40af; }
        .status-pill.s2 { background: #e0e7ff; color: #3730a3; }
        .mobile-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 6px;
            margin: 0;
            list-style: none;
            padding: 0;
            justify-content: flex-end;
        }
        .mobile-actions li { list-style: none; margin: 0; padding: 0; }
        .mobile-actions a, .mobile-actions .custom-action-btn {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 650;
            text-decoration: none !important;
            color: #fff !important;
            background: #64748b;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .mobile-actions .custom-btn-gray { background: #475569 !important; }
        .empty-state {
            text-align: center;
            padding: 48px 16px;
            color: var(--pr-muted);
        }
        .empty-state strong { display: block; color: var(--pr-ink); margin-bottom: 6px; font-size: 16px; }
        .loading-state {
            text-align: center;
            padding: 32px;
            color: var(--pr-muted);
        }
        .spinner {
            width: 28px; height: 28px;
            border: 3px solid #e5e7eb;
            border-top-color: var(--pr-accent);
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            margin: 0 auto 10px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .modal-dialog { margin: 10px; width: auto !important; max-width: 100%; }
        .modal-content { border-radius: 14px; }
        .modal-header { border-radius: 14px 14px 0 0; }
        .modal-footer {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: flex-end;
        }
        .modal-footer .btn { margin: 0; }
        .image-preview-container img {
            max-width: 100%;
            max-height: 220px;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 4px;
        }
        /* Hide create/edit/save controls that come from shared view modals */
        .addRequestModal .modal-footer button[type="submit"],
        #saveFinishesBtn,
        .finish-select-type,
        .product-select-type { pointer-events: none; }
        body.mobile-approve-only #saveFinishesBtn { display: none !important; }
    </style>
</head>
<body class="mobile-approve-only">
<div class="app-wrap">
    <div class="app-filter-bar">
        @foreach (['pending', 'approved', 'rejected'] as $key => $status)
            <button type="button"
                    class="tab-btn {{ $status === 'pending' ? 'active' : '' }}"
                    data-tab="{{ $key }}"
                    onclick="handleTabs(this)">
                {{ ucfirst($status) }}
                <span class="counter">(0)</span>
            </button>
        @endforeach
    </div>

    <div class="search-wrap">
        <input type="search" id="mobileSearch" placeholder="Search by name…" autocomplete="off">
    </div>

    <div id="requestList" class="request-list">
        <div class="loading-state"><div class="spinner"></div>Loading…</div>
    </div>
</div>

<div id="pendingRequestsView"></div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    const BASE_URL = @json($baseUrl);
    let activeTab = 0;
    let searchTimer = null;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    toastr.options = {
        closeButton: true,
        progressBar: true,
        positionClass: 'toast-top-center',
        timeOut: 3000
    };

    function handleTabs(btn) {
        $('.tab-btn').removeClass('active');
        $(btn).addClass('active');
        activeTab = parseInt($(btn).data('tab'), 10);
        loadList();
    }

    function statusClass(code) {
        return 's' + code;
    }

    function renderCards(rows) {
        const $list = $('#requestList');
        if (!rows || !rows.length) {
            $list.html('<div class="empty-state"><strong>No requests</strong>Nothing to show in this tab.</div>');
            return;
        }
        let html = '';
        rows.forEach(function (row) {
            html += `
                <div class="request-card" data-id="${row.id}">
                    <div class="request-card__top">
                        <div>
                            <h3 class="request-card__name">${escapeHtml(row.name || '')}</h3>
                            <p class="request-card__meta">
                                <span style="color:${escapeHtml(row.file_type_color || '#333')};font-weight:700;">${escapeHtml(row.file_type || '')}</span>
                                · ${escapeHtml(row.requested_by || '')}
                                · ${escapeHtml(row.requested_date || '')}
                            </p>
                            <span class="status-pill ${statusClass(row.status_code)}">${escapeHtml(row.status || '')}</span>
                        </div>
                        <div class="request-card__top-right">
                            <span class="badge-module ${escapeHtml(row.module || '')}">${escapeHtml(row.module_label || '')}</span>
                            ${row.actions || ''}
                        </div>
                    </div>
                </div>`;
        });
        $list.html(html);
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function loadList() {
        $('#requestList').html('<div class="loading-state"><div class="spinner"></div>Loading…</div>');
        $.ajax({
            url: BASE_URL + '/get/data-tables',
            type: 'GET',
            data: {
                tab: activeTab,
                mobile: 1,
                start: 0,
                length: 100,
                search: { value: $('#mobileSearch').val() || '' },
                order: [{ column: 0, dir: 'desc' }],
                draw: 1
            },
            success: function (response) {
                if (response.overAllCounts) {
                    $('.tab-btn').each(function (index) {
                        const count = response.overAllCounts[index] ?? 0;
                        $(this).find('.counter').text('(' + count + ')');
                    });
                }
                let rows = response.data || [];
                const q = ($('#mobileSearch').val() || '').toLowerCase().trim();
                if (q) {
                    rows = rows.filter(function (r) {
                        return (r.name || '').toLowerCase().indexOf(q) !== -1
                            || (r.file_type || '').toLowerCase().indexOf(q) !== -1
                            || (r.requested_by || '').toLowerCase().indexOf(q) !== -1
                            || (r.status || '').toLowerCase().indexOf(q) !== -1;
                    });
                }
                renderCards(rows);
            },
            error: function (xhr) {
                $('#requestList').html('<div class="empty-state"><strong>Error</strong>Could not load requests.</div>');
                toastr.error(xhr.responseJSON?.message || 'Failed to load');
            }
        });
    }

    function loadModal(url) {
        $.ajax({
            url: url,
            type: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (response) {
                if (response.status === 'success') {
                    $('#pendingRequestsView').html(response.view);
                    $(document).find('.viewRequestModal').modal('show');
                } else {
                    toastr.error(response.message || 'Error');
                }
            },
            error: function (xhr) {
                toastr.error(xhr.responseText || 'Failed to open');
            }
        });
    }

    $(document).on('click', '.change-status-request', function (e) {
        e.preventDefault();
        const status = $(this).data('status');
        const id = $(this).data('id');
        const label = $(this).text().trim() || 'Continue';
        if (!confirm(label + ' — are you sure?')) return;

        const selectedProducts = [];
        $('.product-checkbox:checked').each(function () {
            selectedProducts.push({
                id: $(this).val(),
                select_type: $(this).closest('.checkbox-row').find('.product-select-type').val() || ''
            });
        });

        $.ajax({
            url: BASE_URL + '/status-update/' + id,
            type: 'POST',
            data: { status: status, selected_products: selectedProducts },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success(response.message);
                    $('.modal').modal('hide');
                    loadList();
                } else {
                    toastr.error(response.message || 'Failed');
                }
            },
            error: function (xhr) {
                toastr.error(xhr.responseJSON?.message || 'Request failed');
            }
        });
    });

    $(document).on('click', '.view-request-btn', function (e) {
        e.preventDefault();
        loadModal(BASE_URL + '/' + $(this).data('id'));
    });

    $('#mobileSearch').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadList, 280);
    });

    window.showCustomLoaderMaster = function () {};
    window.hideCustomLoaderMaster = function () {};

    loadList();
</script>
</body>
</html>
