@extends('voyager::master')

@section('page_title', 'Google Sheet → Finishing source prices')

@section('page_header')
    <div class="container-fluid">
        <h1 class="page-title">
            <i class="voyager-upload"></i>
            Sheet se finishing prices sync
        </h1>
        <p class="text-muted" style="margin-top: 8px;">
            Pehle <strong>Preview</strong> se dekho DB mein kya update hoga; phir <strong>Apply</strong> se save karo.
        </p>
    </div>
@stop

@section('content')
    <div class="container-fluid fps-sync-page">
        <style>
            .fps-sync-page {
                --fps-bg: #f6f8fb;
                --fps-card: #fff;
                --fps-border: #e2e8f0;
                --fps-accent: #2563eb;
                --fps-accent-hover: #1d4ed8;
                --fps-danger: #dc2626;
                --fps-success: #059669;
                --fps-warn-bg: #fffbeb;
                --fps-warn-border: #fcd34d;
            }
            .fps-sync-page .fps-card {
                background: var(--fps-card);
                border: 1px solid var(--fps-border);
                border-radius: 12px;
                padding: 1.25rem 1.5rem;
                margin-bottom: 1.25rem;
                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
            }
            .fps-sync-page .fps-card h4 {
                margin-top: 0;
                margin-bottom: 1rem;
                font-size: 1.05rem;
                font-weight: 600;
                color: #0f172a;
            }
            .fps-sync-page .form-group label {
                font-weight: 600;
                color: #334155;
                font-size: 13px;
            }
            .fps-sync-page .fps-hint {
                font-size: 12px;
                color: #64748b;
                margin-top: 4px;
            }
            .fps-sync-page .fps-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                align-items: center;
                margin-top: 0.5rem;
            }
            .fps-sync-page .btn-fps-primary {
                background: var(--fps-accent);
                border: none;
                color: #fff;
                padding: 10px 20px;
                border-radius: 8px;
                font-weight: 600;
            }
            .fps-sync-page .btn-fps-primary:hover {
                background: var(--fps-accent-hover);
                color: #fff;
            }
            .fps-sync-page .btn-fps-primary:disabled {
                opacity: 0.55;
                cursor: not-allowed;
            }
            .fps-sync-page .btn-fps-danger {
                background: var(--fps-success);
                border: none;
                color: #fff;
                padding: 10px 20px;
                border-radius: 8px;
                font-weight: 600;
            }
            .fps-sync-page .btn-fps-danger:hover {
                background: #047857;
                color: #fff;
            }
            .fps-sync-page .btn-fps-danger:disabled {
                opacity: 0.5;
                cursor: not-allowed;
            }
            .fps-sync-page .fps-table-wrap {
                overflow-x: auto;
                border-radius: 8px;
                border: 1px solid var(--fps-border);
            }
            .fps-sync-page table.fps-table {
                width: 100%;
                margin: 0;
                font-size: 13px;
                border-collapse: collapse;
            }
            .fps-sync-page table.fps-table thead th {
                background: #f1f5f9;
                color: #0f172a;
                font-weight: 600;
                padding: 10px 12px;
                text-align: left;
                border-bottom: 2px solid var(--fps-border);
                white-space: nowrap;
            }
            .fps-sync-page table.fps-table tbody td {
                padding: 10px 12px;
                border-bottom: 1px solid #eef2f7;
                vertical-align: top;
            }
            .fps-sync-page table.fps-table tbody tr:hover {
                background: #fafbfc;
            }
            .fps-sync-page .fps-old {
                color: var(--fps-danger);
                text-decoration: line-through;
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            }
            .fps-sync-page .fps-new {
                color: var(--fps-success);
                font-weight: 600;
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            }
            .fps-sync-page .fps-badge {
                display: inline-block;
                padding: 2px 8px;
                border-radius: 6px;
                font-size: 11px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.02em;
            }
            .fps-sync-page .fps-badge-finishes {
                background: #dbeafe;
                color: #1e40af;
            }
            .fps-sync-page .fps-badge-material {
                background: #ede9fe;
                color: #5b21b6;
            }
            .fps-sync-page .fps-summary {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-bottom: 1rem;
            }
            .fps-sync-page .fps-pill {
                background: #e0e7ff;
                color: #312e81;
                padding: 6px 12px;
                border-radius: 999px;
                font-size: 13px;
                font-weight: 600;
            }
            .fps-sync-page .fps-alert-warn {
                background: var(--fps-warn-bg);
                border: 1px solid var(--fps-warn-border);
                border-radius: 8px;
                padding: 12px 14px;
                margin-bottom: 1rem;
            }
            .fps-sync-page .fps-alert-warn strong {
                color: #92400e;
            }
            .fps-sync-page .fps-empty {
                text-align: center;
                padding: 2rem 1rem;
                color: #64748b;
            }
            .fps-sync-page .fps-loader {
                display: none;
                align-items: center;
                gap: 8px;
                color: #64748b;
                font-size: 14px;
            }
            .fps-sync-page .fps-loader.active {
                display: inline-flex;
            }
        </style>

        <div class="fps-card">
            <h4>1. Sheet options (optional)</h4>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="fps_spreadsheet_id">Spreadsheet ID</label>
                        <input type="text" class="form-control" id="fps_spreadsheet_id"
                               value="{{ $defaultSpreadsheetId }}"
                               placeholder="Google Sheet ID">
                        <div class="fps-hint">Khali chhoro to controller config wala ID use hoga.</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="fps_range">Range (A1)</label>
                        <input type="text" class="form-control" id="fps_range"
                               value="{{ $defaultRange }}"
                               placeholder="Sheet1!A1:Z10000">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="fps_finishing_id">Sirf ek Finishing / Material ID</label>
                        <input type="number" class="form-control" id="fps_finishing_id"
                               placeholder="optional — filter">
                    </div>
                </div>
            </div>
            <div class="fps-actions">
                <button type="button" class="btn btn-fps-primary" id="fps_btn_preview">
                    Preview changes
                </button>
                <span class="fps-loader" id="fps_loader_preview">
                    <i class="voyager-refresh"></i> Sheet read ho rahi hai…
                </span>
            </div>
        </div>

        <div class="fps-card" id="fps_result_section" style="display: none;">
            <h4>2. Preview — jo update hoga</h4>
            <div class="fps-summary" id="fps_summary"></div>
            <div id="fps_warnings"></div>
            <div class="fps-table-wrap">
                <table class="fps-table" id="fps_table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Machine</th>
                        <th>Field</th>
                        <th>Old → New</th>
                    </tr>
                    </thead>
                    <tbody id="fps_tbody"></tbody>
                </table>
            </div>
            <div class="fps-empty" id="fps_empty" style="display: none;">
                Koi change nahi mila — sheet aur DB values same hain (ya filter).
            </div>
            <div class="row" style="margin-top: 0.5rem;">
                <div class="col-md-4">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="fps_apply_password">Apply password (DB save)</label>
                        <input type="password" class="form-control" id="fps_apply_password" autocomplete="off"
                               placeholder="•••••">
                        <div class="fps-hint">Sirf authorized user — static password admin se milega.</div>
                    </div>
                </div>
            </div>
            <div class="fps-actions" style="margin-top: 1.25rem;">
                <button type="button" class="btn btn-fps-danger" id="fps_btn_apply" disabled>
                    Apply — DB mein save karo
                </button>
                <span class="fps-loader" id="fps_loader_apply">
                    <i class="voyager-refresh"></i> Saving…
                </span>
            </div>
        </div>

        <div class="fps-card" id="fps_done_section" style="display: none;">
            <h4 style="color: var(--fps-success);">Done</h4>
            <p id="fps_done_msg" style="margin: 0;"></p>
        </div>
    </div>

    <script>
        (function () {
            var previewUrl = @json($previewUrl);
            var applyUrl = @json($applyUrl);

            function qs() {
                var params = new URLSearchParams();
                var sid = document.getElementById('fps_spreadsheet_id').value.trim();
                var range = document.getElementById('fps_range').value.trim();
                var fid = document.getElementById('fps_finishing_id').value.trim();
                if (sid) params.set('spreadsheet_id', sid);
                if (range) params.set('range', range);
                if (fid) params.set('finishing_id', fid);
                return params.toString();
            }

            function buildBody() {
                var o = {};
                var sid = document.getElementById('fps_spreadsheet_id').value.trim();
                var range = document.getElementById('fps_range').value.trim();
                var fid = document.getElementById('fps_finishing_id').value.trim();
                if (sid) o.spreadsheet_id = sid;
                if (range) o.range = range;
                if (fid) o.finishing_id = parseInt(fid, 10);
                o.apply_password = document.getElementById('fps_apply_password').value;
                return o;
            }

            function updateApplyBtnState() {
                var changes = (window.__fpsLastPreview && window.__fpsLastPreview.changes) || [];
                var hasPwd = document.getElementById('fps_apply_password').value.length > 0;
                document.getElementById('fps_btn_apply').disabled = !changes.length || !hasPwd;
            }

            function fieldLabel(key) {
                if (key === 'startup_price') return 'Startup';
                if (key === 'sheet_price') return 'Per 1000 (sheet_price)';
                return key;
            }

            function formatFieldChange(f, key) {
                if (key === 'sheet_price') {
                    var o = f.per_1000_display_old != null ? f.per_1000_display_old : (parseFloat(f.old) * 1000);
                    var n = f.per_1000_display_new != null ? f.per_1000_display_new : (parseFloat(f.new) * 1000);
                    return '<span class="fps-old">' + o + '</span> → <span class="fps-new">' + n + '</span> <small>(per 1000)</small>';
                }
                return '<span class="fps-old">' + f.old + '</span> → <span class="fps-new">' + f.new + '</span>';
            }

            function renderPreview(data) {
                var section = document.getElementById('fps_result_section');
                var tbody = document.getElementById('fps_tbody');
                var summary = document.getElementById('fps_summary');
                var warnings = document.getElementById('fps_warnings');
                var empty = document.getElementById('fps_empty');
                var table = document.getElementById('fps_table');

                section.style.display = 'block';
                document.getElementById('fps_done_section').style.display = 'none';
                tbody.innerHTML = '';

                var summaryHtml = '';
                if (data.summary) {
                    summaryHtml += '<span class="fps-pill">' + (data.summary.change_groups || 0) + ' change group(s)</span>';
                    summaryHtml += '<span class="fps-pill">' + (data.summary.warnings || 0) + ' warning(s)</span>';
                }
                if (data.range_used) {
                    summaryHtml += '<span class="fps-pill" style="background:#e2e8f0;color:#334155;">' + data.range_used + '</span>';
                }
                summary.innerHTML = summaryHtml;

                warnings.innerHTML = '';
                if (data.warnings && data.warnings.length) {
                    var w = '<div class="fps-alert-warn"><strong>Warnings</strong><ul style="margin:8px 0 0 18px;padding:0;">';
                    data.warnings.forEach(function (x) {
                        w += '<li>ID ' + x.finishing_id + ' · ' + x.type + ' · ' + x.machine + ' — ' + (x.message || '') + '</li>';
                    });
                    w += '</ul></div>';
                    warnings.innerHTML = w;
                }

                var changes = data.changes || [];
                if (!changes.length) {
                    table.style.display = 'none';
                    empty.style.display = 'block';
                } else {
                    table.style.display = 'table';
                    empty.style.display = 'none';
                    changes.forEach(function (c) {
                        var typeClass = c.type === 'material' ? 'fps-badge-material' : 'fps-badge-finishes';
                        Object.keys(c.fields || {}).forEach(function (fk) {
                            var tr = document.createElement('tr');
                            var f = c.fields[fk];
                            tr.innerHTML =
                                '<td>' + c.finishing_id + '</td>' +
                                '<td><span class="fps-badge ' + typeClass + '">' + c.type + '</span></td>' +
                                '<td>' + (c.name || '' ) + '</td>' +
                                '<td>' + (c.machine || '') + '</td>' +
                                '<td>' + fieldLabel(fk) + '</td>' +
                                '<td>' + formatFieldChange(f, fk) + '</td>';
                            tbody.appendChild(tr);
                        });
                    });
                }

                updateApplyBtnState();
                window.__fpsLastPreview = data;
            }

            document.getElementById('fps_apply_password').addEventListener('input', updateApplyBtnState);

            document.getElementById('fps_btn_preview').addEventListener('click', function () {
                var loader = document.getElementById('fps_loader_preview');
                loader.classList.add('active');
                var url = previewUrl + (qs() ? ('?' + qs()) : '');
                fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        loader.classList.remove('active');
                        if (data.status !== 'success') {
                            alert(data.message || 'Preview failed');
                            return;
                        }
                        renderPreview(data);
                    })
                    .catch(function (e) {
                        loader.classList.remove('active');
                        alert('Request failed: ' + e.message);
                    });
            });

            document.getElementById('fps_btn_apply').addEventListener('click', function () {
                if (!window.__fpsLastPreview || !(window.__fpsLastPreview.changes || []).length) return;
                var pwd = document.getElementById('fps_apply_password').value;
                if (!pwd) {
                    alert('Pehle apply password dalo.');
                    return;
                }
                if (!confirm('Kya aap DB mein ye prices save karna chahte hain?')) return;

                var loader = document.getElementById('fps_loader_apply');
                loader.classList.add('active');
                var btn = document.getElementById('fps_btn_apply');
                btn.disabled = true;

                fetch(applyUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(buildBody())
                })
                    .then(function (r) {
                        return r.json().then(function (data) {
                            return { ok: r.ok, data: data };
                        });
                    })
                    .then(function (res) {
                        loader.classList.remove('active');
                        if (!res.ok || res.data.status !== 'success') {
                            btn.disabled = false;
                            updateApplyBtnState();
                            var msg = (res.data && res.data.message) ? res.data.message : ('HTTP ' + (res.status || 'error'));
                            if (res.data && res.data.errors) {
                                msg = JSON.stringify(res.data.errors);
                            }
                            alert(msg);
                            return;
                        }
                        var data = res.data;
                        var n = (data.summary && data.summary.db_rows_updated) || 0;
                        document.getElementById('fps_done_section').style.display = 'block';
                        document.getElementById('fps_done_msg').textContent =
                            'Successfully updated ' + n + ' finishing_source_price row(s).';
                        document.getElementById('fps_result_section').style.display = 'none';
                        document.getElementById('fps_apply_password').value = '';
                    })
                    .catch(function (e) {
                        loader.classList.remove('active');
                        btn.disabled = false;
                        updateApplyBtnState();
                        alert('Request failed: ' + e.message);
                    });
            });
        })();
    </script>
@endsection
